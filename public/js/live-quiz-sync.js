/**
 * LiveQuizSync — klien sinkronisasi state kuis live (Kuis Individu & Kuis Kelompok).
 *
 * Server (/game/{room}/quiz-state) adalah sumber kebenaran tunggal untuk nomor soal,
 * fase, dan deadline timer. Klien ini:
 *  - menarik state lewat polling (cepat saat WebSocket mati, jarang saat tersambung),
 *  - menunggu window.Echo siap (app.js dimuat sebagai <script type="module"> yang
 *    dieksekusi SETELAH script inline), lalu berlangganan event QuizControlEvent,
 *  - menghitung offset jam server agar timer semua layar identik,
 *  - untuk mode demo (DEMO99) menjalankan reducer state lokal di browser.
 */
(function (global) {
  'use strict';

  const POLL_FAST_MS = 1500;
  const POLL_SLOW_MS = 4000;
  const ECHO_WAIT_MS = 20000;

  function LiveQuizSync(opts) {
    this.roomCode = opts.roomCode;
    this.isHost = !!opts.isHost;
    this.isDemo = !!opts.isDemo;
    this.csrf = opts.csrf || '';
    this.questions = opts.questions || [];
    this.onState = opts.onState || function () {};
    this.onSessionEnd = opts.onSessionEnd || function () {};
    this.onError = opts.onError || function () {};

    this.offsetMs = 0;
    this.bestRtt = Infinity;
    this.state = null;
    this.pollTimer = null;
    this.inflight = null;
    this.refreshQueued = false;
    this.echoChannel = null;
    this.socketLive = false;
    this.stopped = false;

    // Demo lokal
    this.demoState = null;
    this.demoAnswers = {};
    this.bc = (typeof BroadcastChannel !== 'undefined') ? new BroadcastChannel('live_quiz_' + this.roomCode) : null;
  }

  LiveQuizSync.prototype.serverNow = function () {
    return Date.now() + this.offsetMs;
  };

  LiveQuizSync.prototype.start = function () {
    if (this.isDemo) {
      this._startDemo();
      return;
    }
    this.refresh();
    this._schedulePoll();
    this._waitForEcho();

    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) this.refresh();
    });
    global.addEventListener('online', () => this.refresh());
  };

  LiveQuizSync.prototype._schedulePoll = function () {
    if (this.stopped) return;
    clearTimeout(this.pollTimer);
    const delay = this.socketLive ? POLL_SLOW_MS : POLL_FAST_MS;
    this.pollTimer = setTimeout(() => {
      this.refresh().finally(() => this._schedulePoll());
    }, delay);
  };

  LiveQuizSync.prototype.refresh = function () {
    if (this.isDemo) {
      this._emitDemo();
      return Promise.resolve(this.state);
    }
    if (this.inflight) {
      this.refreshQueued = true;
      return this.inflight;
    }

    const t0 = Date.now();
    this.inflight = fetch('/game/' + encodeURIComponent(this.roomCode) + '/quiz-state', {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
      cache: 'no-store'
    })
      .then((res) => res.json().then((data) => ({ ok: res.ok, status: res.status, data })))
      .then(({ ok, status, data }) => {
        if (!ok || !data || !data.success) {
          this.onError({ status, message: data && data.message });
          return this.state;
        }
        if (data.is_demo || !data.state) return this.state;
        this._absorbClock(data.state.server_now_ms, t0, Date.now());
        this._setState(data.state);
        return this.state;
      })
      .catch(() => this.state)
      .finally(() => {
        this.inflight = null;
        if (this.refreshQueued) {
          this.refreshQueued = false;
          this.refresh();
        }
      });

    return this.inflight;
  };

  LiveQuizSync.prototype._absorbClock = function (serverNowMs, t0, t1) {
    if (!serverNowMs) return;
    const rtt = t1 - t0;
    // Pakai sampel dengan RTT terkecil (paling akurat); sampel lama perlahan "kedaluwarsa".
    this.bestRtt = Math.min(this.bestRtt * 1.05 + 5, Infinity);
    if (rtt <= this.bestRtt) {
      this.bestRtt = rtt;
      this.offsetMs = serverNowMs - (t0 + rtt / 2);
    }
  };

  LiveQuizSync.prototype._setState = function (state) {
    this.state = state;
    if (state && state.session_status === 'finished' && !this.isHost) {
      this.onSessionEnd();
    }
    this.onState(state);
    this._scheduleTransitionRefresh(state);
  };

  /**
   * Tarik state tepat setelah momen transisi yang sudah diketahui (deadline soal,
   * akhir jeda pembahasan) agar perpindahan soal tidak menunggu siklus polling berikutnya.
   */
  LiveQuizSync.prototype._scheduleTransitionRefresh = function (state) {
    if (this.isDemo || !state) return;
    let at = null;
    if (state.phase === 'question' && state.deadline_ms) at = state.deadline_ms + 400;
    else if (state.phase === 'revealed' && state.revealed_at_ms) at = state.revealed_at_ms + (state.reveal_hold_ms || 4000) + 600;
    if (!at) return;

    const key = state.version + ':' + state.phase;
    if (this.transitionKey === key) return;
    this.transitionKey = key;
    clearTimeout(this.transitionTimer);
    const delay = Math.max(50, at - this.serverNow());
    if (delay > 5 * 60 * 1000) return;
    this.transitionTimer = setTimeout(() => this.refresh(), delay);
    if (state.phase === 'revealed') {
      // Host butuh sedikit waktu memproses next_question; ulangi sekali lagi.
      this.transitionTimer2 = setTimeout(() => this.refresh(), delay + 900);
    }
  };

  /** Kirim aksi kontrol host. Mengembalikan state terbaru dari server. */
  LiveQuizSync.prototype.control = function (action, payload) {
    payload = payload || {};
    if (this.isDemo) {
      this._demoReduce(action, payload);
      return Promise.resolve(this.state);
    }
    if (!this.isHost) return Promise.resolve(this.state);

    const t0 = Date.now();
    return fetch('/session/' + encodeURIComponent(this.roomCode) + '/quiz-control', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': this.csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      credentials: 'same-origin',
      body: JSON.stringify({ action: action, payload: payload })
    })
      .then((res) => res.json())
      .then((data) => {
        if (data && data.state) {
          this._absorbClock(data.state.server_now_ms, t0, Date.now());
          this._setState(data.state);
        }
        return this.state;
      })
      .catch(() => this.refresh());
  };

  /** Kirim jawaban murid. Resolve: { ok, data }. */
  LiveQuizSync.prototype.submitAnswer = function (index, optionIndex) {
    if (this.isDemo) {
      const q = this.questions[index] || {};
      const isCorrect = optionIndex === q.answer;
      if (!this.demoAnswers[index]) this.demoAnswers[index] = { option_index: optionIndex, is_correct: isCorrect };
      this._emitDemo();
      return Promise.resolve({ ok: true, data: { success: true, is_correct: isCorrect, correct_index: q.answer, explanation: q.explanation || '' } });
    }

    return fetch('/game/' + encodeURIComponent(this.roomCode) + '/submit-task', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': this.csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      credentials: 'same-origin',
      body: JSON.stringify({ task_id: 'q_' + index, option_index: optionIndex })
    })
      .then((res) => res.json().then((data) => ({ ok: res.ok && data && data.success, data: data || {} })))
      .catch(() => ({ ok: false, data: { message: 'Koneksi terputus, jawaban belum terkirim. Coba lagi.' } }))
      .finally(() => this.refresh());
  };

  LiveQuizSync.prototype._waitForEcho = function () {
    const startedAt = Date.now();
    const tryJoin = () => {
      if (this.stopped) return;
      if (global.Echo && typeof global.Echo.join === 'function') {
        this._joinEcho();
        return;
      }
      if (Date.now() - startedAt < ECHO_WAIT_MS) setTimeout(tryJoin, 250);
    };
    tryJoin();
  };

  LiveQuizSync.prototype._joinEcho = function () {
    try {
      const ch = global.Echo.join('game.' + this.roomCode);
      this.echoChannel = ch;

      ch.listen('.QuizControlEvent', () => this.refresh());
      ch.listen('.GameSessionFinished', () => { if (!this.isHost) this.onSessionEnd(); });
      ch.listenForWhisper('game-ended', () => { if (!this.isHost) this.onSessionEnd(); });
      ch.here(() => { this.socketLive = true; this.refresh(); this._schedulePoll(); });
      if (typeof ch.error === 'function') {
        ch.error(() => { this.socketLive = false; this._schedulePoll(); });
      }

      const conn = global.Echo.connector && global.Echo.connector.pusher && global.Echo.connector.pusher.connection;
      if (conn && typeof conn.bind === 'function') {
        conn.bind('state_change', (s) => {
          const live = s.current === 'connected';
          if (live !== this.socketLive) {
            this.socketLive = live;
            if (live) this.refresh(); // Tarik state terbaru setelah reconnect
            this._schedulePoll();
          }
        });
      }
    } catch (e) {
      this.socketLive = false;
    }
  };

  /* ===================== Mode Demo (DEMO99) ===================== */

  LiveQuizSync.prototype._startDemo = function () {
    this.demoState = { version: 0, phase: 'idle', index: -1, duration: 0, started_at_ms: null, deadline_ms: null, revealed_at_ms: null };
    if (this.bc) {
      this.bc.onmessage = (ev) => {
        const msg = ev.data || {};
        if (msg.type === 'state' && msg.state && msg.state.version > (this.demoState.version || 0)) {
          this.demoState = msg.state;
          this._emitDemo();
        }
      };
    }
    this._emitDemo();
  };

  LiveQuizSync.prototype._demoReduce = function (action, payload) {
    const s = Object.assign({}, this.demoState);
    const now = Date.now();
    const total = this.questions.length;
    const req = (typeof payload.questionIndex === 'number') ? payload.questionIndex : null;
    const startQ = (idx) => {
      const dur = Math.max(5, Math.min(300, parseInt((this.questions[idx] || {}).duration, 10) || 20));
      Object.assign(s, { phase: 'question', index: idx, duration: dur, started_at_ms: now, deadline_ms: now + dur * 1000, revealed_at_ms: null });
    };
    let changed = false;

    if (action === 'next_question') {
      const target = req !== null ? req : s.index + 1;
      if (!(target === s.index && s.phase === 'question')) {
        if (target >= total) Object.assign(s, { phase: 'finished' }); else startQ(Math.max(0, target));
        changed = true;
      }
    } else if (action === 'reset_question') {
      startQ(Math.max(0, s.index)); changed = true;
    } else if (action === 'reveal_answer') {
      if (s.phase === 'question') { s.phase = 'revealed'; s.revealed_at_ms = now; changed = true; }
    } else if (action === 'quiz_finished') {
      if (s.phase !== 'finished') { s.phase = 'finished'; changed = true; }
    }

    if (changed) {
      s.version = (s.version || 0) + 1;
      this.demoState = s;
      if (this.bc) this.bc.postMessage({ type: 'state', state: s });
    }
    this._emitDemo();
  };

  LiveQuizSync.prototype._emitDemo = function () {
    const s = this.demoState;
    if (!s) return;
    let phase = s.phase;
    if (phase === 'question' && s.deadline_ms && Date.now() > s.deadline_ms) phase = 'locked';
    const revealed = phase === 'revealed' || phase === 'finished';
    const mine = this.demoAnswers[s.index] || null;

    this._setState(Object.assign({}, s, {
      phase: phase,
      total: this.questions.length,
      server_now_ms: Date.now(),
      reveal_hold_ms: 4000,
      is_demo: true,
      answered_count: mine ? 1 : 0,
      total_participants: 1,
      me: {
        id: 0,
        rank: 1,
        score: Object.values(this.demoAnswers).filter((a) => a.is_correct).length * 100,
        is_my_turn: true,
        responder: null,
        answer: mine ? { option_index: mine.option_index, is_correct: revealed ? mine.is_correct : null } : null,
        team_answer: null
      }
    }));
  };

  global.LiveQuizSync = LiveQuizSync;
})(window);
