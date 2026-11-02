/*
 * Klien game "Tebak Angka + Kuis" (vanilla JS, tanpa dependensi).
 *
 * Klien HANYA menampilkan state dari server dan mengirim aksi (tebak / jawab).
 * Jadwal soal 20 detik dihitung server; klien memakai selisih jam server untuk
 * hitung mundur, lalu menarik state baru begitu hitungannya habis.
 *
 * Lapisan 3D (Three.js) cukup berlangganan: game.on('state', (state) => ...)
 */
(function (global) {
  'use strict';

  var OUTCOME_TEXT = { higher: 'terlalu kecil', lower: 'terlalu besar', correct: 'TEPAT!' };

  function h(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text; // textContent: aman dari XSS (soal berasal dari guru)
    return e;
  }

  function GuessQuiz(opts) {
    this.root = opts.root;
    this.urls = opts.urls; // { state, guess, answer }
    this.csrf = opts.csrf || null;
    this.pollMs = opts.pollMs || 1000;
    this.state = null;
    this.clockOffset = 0; // detik: jam server - jam browser
    this.handlers = {};
    this.questionKey = null;
    this.lastDue = null;
    this.pending = false;
    this.pollTimer = null;
    this.clockTimer = null;
    this.toastTimer = null;
    this.cells = [];
    this._build();
  }

  GuessQuiz.prototype.on = function (evt, fn) {
    (this.handlers[evt] = this.handlers[evt] || []).push(fn);
    return this;
  };

  GuessQuiz.prototype.serverNow = function () {
    return Date.now() / 1000 + this.clockOffset;
  };

  GuessQuiz.prototype.start = function () {
    var self = this;
    this.refresh().then(function () { self._schedule(); });
    this.clockTimer = setInterval(function () { self._renderTimers(); }, 200);
    return this;
  };

  GuessQuiz.prototype.stop = function () {
    clearTimeout(this.pollTimer);
    clearInterval(this.clockTimer);
  };

  // ------------------------------------------------------------ jaringan

  GuessQuiz.prototype._fetch = function (method, url, body) {
    var headers = { Accept: 'application/json' };
    if (body) headers['Content-Type'] = 'application/json';
    if (this.csrf) headers['X-CSRF-TOKEN'] = this.csrf;
    return fetch(url, {
      method: method,
      headers: headers,
      credentials: 'same-origin',
      body: body ? JSON.stringify(body) : undefined
    }).then(function (res) {
      return res.json().catch(function () { return null; }).then(function (data) {
        return { ok: res.ok, status: res.status, data: data };
      });
    });
  };

  GuessQuiz.prototype.refresh = function () {
    var self = this;
    return this._fetch('GET', this.urls.state).then(function (r) {
      if (r.ok && r.data && r.data.state) self._apply(r.data.state);
      else if (r.ok && r.data && r.data.waiting) self._showLobby(r.data.code);
    }).catch(function () { /* jaringan putus sesaat: coba lagi di poll berikutnya */ });
  };

  GuessQuiz.prototype._schedule = function () {
    var self = this;
    clearTimeout(this.pollTimer);
    if (this.state && this.state.status === 'finished') return;
    this.pollTimer = setTimeout(function () {
      self.refresh().then(function () { self._schedule(); });
    }, this.pollMs);
  };

  GuessQuiz.prototype._act = function (url, body, onOk) {
    var self = this;
    if (this.pending) return Promise.resolve();
    this.pending = true;
    return this._fetch('POST', url, body).then(function (r) {
      if (r.ok && r.data && r.data.state) {
        self._apply(r.data.state);
        if (onOk) onOk(r.data.result || {});
      } else {
        self.toast((r.data && r.data.error) || 'Aksi gagal, coba lagi.');
        return self.refresh();
      }
    }).catch(function () {
      self.toast('Koneksi bermasalah.');
    }).then(function () {
      self.pending = false;
    });
  };

  GuessQuiz.prototype.guess = function (n) {
    var self = this;
    return this._act(this.urls.guess, { value: n }, function (res) {
      if (res.outcome === 'correct') self.toast('Tebakanmu tepat!');
    });
  };

  GuessQuiz.prototype.answer = function (slot, optionId) {
    var self = this;
    return this._act(this.urls.answer, { slot: slot, option_id: optionId }, function (res) {
      if (res.correct) {
        self.toast('Benar! +' + res.points + ' poin, ' + res.hint.length + ' angka dicoret dari papanmu.');
      } else {
        self.toast('Jawabanmu kurang tepat.');
      }
    });
  };

  // ------------------------------------------------------------ tampilan

  GuessQuiz.prototype._build = function () {
    var r = this.root;
    r.textContent = '';
    r.classList.add('gq');
    this.ui = {
      lobby: h('div', 'gq-lobby'),
      status: h('div', 'gq-status'),
      next: h('div', 'gq-next'),
      scores: h('div', 'gq-scores'),
      question: h('div', 'gq-question'),
      review: h('div', 'gq-review'),
      boardInfo: h('div', 'gq-board-info'),
      board: h('div', 'gq-board'),
      history: h('ol', 'gq-history'),
      toast: h('div', 'gq-toast')
    };
    this.ui.question.hidden = true;
    this.ui.review.hidden = true;
    this.ui.lobby.hidden = true;
    this.ui.toast.setAttribute('role', 'status');
    this.ui.toast.setAttribute('aria-live', 'polite');
    var head = h('div', 'gq-head');
    head.appendChild(this.ui.status);
    head.appendChild(this.ui.next);
    r.appendChild(this.ui.lobby);
    r.appendChild(head);
    r.appendChild(this.ui.scores);
    r.appendChild(this.ui.question);
    r.appendChild(this.ui.review);
    r.appendChild(this.ui.boardInfo);
    r.appendChild(this.ui.board);
    r.appendChild(this.ui.history);
    r.appendChild(this.ui.toast);
  };

  // ruang tunggu: host sudah membuat ruangan, lawan belum bergabung
  GuessQuiz.prototype._showLobby = function (code) {
    var l = this.ui.lobby;
    if (l.dataset.code !== String(code)) {
      l.dataset.code = String(code);
      l.textContent = '';
      l.appendChild(h('div', 'gq-lobby-title', 'Menunggu lawan bergabung…'));
      l.appendChild(h('div', 'gq-lobby-code', String(code)));
      l.appendChild(h('div', 'gq-lobby-hint', 'Beri tahu temanmu kode ini, atau kirim link halaman ini. Game mulai begitu dia masuk.'));
    }
    l.hidden = false;
    this.ui.status.textContent = '';
    this.ui.next.textContent = '';
  };

  GuessQuiz.prototype._ensureBoard = function (range) {
    if (this.cells.length) return;
    var self = this;
    for (var n = range.min; n <= range.max; n++) {
      (function (num) {
        var b = h('button', 'gq-cell', String(num));
        b.type = 'button';
        b.addEventListener('click', function () { self.guess(num); });
        self.ui.board.appendChild(b);
        self.cells.push({ n: num, el: b });
      })(n);
    }
  };

  GuessQuiz.prototype._apply = function (state) {
    this.ui.lobby.hidden = true;
    this.clockOffset = state.now - Date.now() / 1000;
    this.state = state;
    this._ensureBoard(state.range);
    this._render();
    (this.handlers.state || []).forEach(function (fn) { fn(state); });
  };

  GuessQuiz.prototype._render = function () {
    var s = this.state;
    var ui = this.ui;
    var finished = s.status === 'finished';
    var myTurn = !finished && s.turn === s.you.id;

    if (finished) {
      ui.status.textContent = s.winner === s.you.id
        ? 'Kamu menang! 🎉'
        : s.opponent.name + ' menang. Angkanya ' + s.opponent.secret + '.';
    } else if (myTurn) {
      ui.status.textContent = 'Giliranmu menebak angka ' + s.opponent.name;
    } else {
      ui.status.textContent = s.opponent.name + ' sedang menebak…';
    }
    ui.status.className = 'gq-status' + (myTurn ? ' gq-turn-me' : '');

    ui.scores.textContent = s.you.name + ' (kamu): ' + s.you.score + ' poin  ·  ' +
      s.opponent.name + ': ' + s.opponent.score + ' poin  ·  Angkamu: ' + s.you.secret;

    ui.boardInfo.textContent = 'Angka ' + s.opponent.name + ': ' + s.board.min + '–' + s.board.max +
      ' · ' + s.board.remaining + ' tersisa  |  ' + s.opponent.name + ' tahu angkamu (' + s.you.secret +
      ') ada di ' + s.opponent_knows.min + '–' + s.opponent_knows.max;

    var elim = {};
    s.board.eliminated.forEach(function (n) { elim[n] = true; });
    this.cells.forEach(function (c) {
      var out = c.n < s.board.min || c.n > s.board.max || elim[c.n];
      c.el.className = 'gq-cell ' + (out ? 'gq-out' : 'gq-live');
      c.el.disabled = out || !myTurn;
      c.el.setAttribute('aria-label', out ? c.n + ' (dicoret)' : 'Tebak ' + c.n);
    });

    this._renderQuestion();
    this._renderReview();
    this._renderHistory();
    this._renderTimers();
  };

  GuessQuiz.prototype._renderQuestion = function () {
    var s = this.state;
    var ui = this.ui;
    var self = this;
    var q = s.question;

    if (!q) {
      if (this.questionKey !== null) {
        ui.question.hidden = true;
        ui.question.textContent = '';
        this.questionKey = null;
      }
      return;
    }
    var key = q.slot + ':' + (q.answered ? q.answered.option_id : '-');
    if (key === this.questionKey) return;
    this.questionKey = key;

    ui.question.hidden = false;
    ui.question.textContent = '';
    ui.question.appendChild(h('div', 'gq-q-title', 'Soal #' + q.slot + ' — jawab benar untuk mencoret 5 angka!'));
    ui.question.appendChild(h('div', 'gq-q-body', q.body));

    var bar = h('div', 'gq-q-bar');
    this.ui.barFill = h('div', 'gq-q-fill');
    bar.appendChild(this.ui.barFill);
    ui.question.appendChild(bar);

    var list = h('div', 'gq-q-options');
    q.options.forEach(function (o) {
      var b = h('button', 'gq-q-option', o.body);
      b.type = 'button';
      if (q.answered) {
        b.disabled = true;
        if (q.answered.option_id === o.id) b.className += q.answered.correct ? ' gq-right' : ' gq-wrong';
      } else {
        b.addEventListener('click', function () { self.answer(q.slot, o.id); });
      }
      list.appendChild(b);
    });
    ui.question.appendChild(list);
    if (q.answered) {
      ui.question.appendChild(h('div', 'gq-q-note', q.answered.correct ? 'Jawaban benar!' : 'Jawabanmu kurang tepat.'));
    }
  };

  GuessQuiz.prototype._renderReview = function () {
    var rv = this.state.review;
    var ui = this.ui;
    if (!rv || this.state.question) {
      ui.review.hidden = true;
      return;
    }
    var who = rv.correct === true ? 'kamu menjawab benar' : (rv.correct === false ? 'jawabanmu salah' : 'kamu tidak menjawab');
    ui.review.textContent = 'Soal #' + rv.slot + ': ' + rv.body + ' → jawaban benar: ' + rv.correct_text + ' (' + who + ')';
    ui.review.hidden = false;
  };

  GuessQuiz.prototype._renderHistory = function () {
    var s = this.state;
    var ui = this.ui;
    ui.history.textContent = '';
    s.history.slice(-8).reverse().forEach(function (hItem) {
      var who = hItem.player_id === s.you.id ? 'Kamu' : s.opponent.name;
      ui.history.appendChild(h('li', null, who + ' menebak ' + hItem.value + ' — ' + OUTCOME_TEXT[hItem.result]));
    });
  };

  GuessQuiz.prototype._renderTimers = function () {
    var s = this.state;
    if (!s) return;
    var ui = this.ui;
    if (s.status === 'finished') {
      ui.next.textContent = '';
      return;
    }
    var now = this.serverNow();
    var due;
    if (s.question) {
      due = s.question.closes_at;
      ui.next.textContent = 'Soal ditutup dalam ' + Math.max(0, Math.ceil(due - now)) + ' dtk';
      if (ui.barFill) {
        var total = s.question.closes_at - s.question.opens_at;
        var pct = Math.max(0, Math.min(100, ((due - now) / total) * 100));
        ui.barFill.style.width = pct + '%';
      }
    } else {
      due = s.next_question_at;
      ui.next.textContent = 'Soal berikutnya dalam ' + Math.max(0, Math.ceil(due - now)) + ' dtk';
    }
    // hitungan habis -> langsung minta state baru (tidak menunggu poll berikutnya)
    if (now >= due && this.lastDue !== due) {
      this.lastDue = due;
      this.refresh();
    }
  };

  GuessQuiz.prototype.toast = function (msg) {
    var t = this.ui.toast;
    t.textContent = msg;
    t.classList.add('gq-toast-show');
    clearTimeout(this.toastTimer);
    this.toastTimer = setTimeout(function () { t.classList.remove('gq-toast-show'); }, 3500);
  };

  global.GuessQuiz = GuessQuiz;
})(window);
