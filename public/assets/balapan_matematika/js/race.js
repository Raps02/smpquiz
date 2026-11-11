// Balapan Matematika di smpquiz: murid menjawab soal guru untuk memajukan mobil ke garis finis.
// Server (Laravel) adalah wasit: kunci jawaban, poin, dan waktu finis dihitung server.
// Kunci jawaban tidak dikirim ke HP murid; kunci soal dibuka server setelah murid menjawabnya.
//
// Mode (window.MR_CONFIG.mode):
//   'player' — HP murid di sesi kelas
//   'host'   — layar proyektor guru (lintasan semua murid + klasemen)
//   'demo'   — preview lokal melawan 3 mobil bot
(() => {
  'use strict';

  const CFG = window.MR_CONFIG || {};
  const MODE = CFG.mode || 'demo';
  const ROOM = CFG.roomCode || '';
  const POLL_MS = 2000;
  const PLAYER_LANES = 5;            // HP murid: lintasan hanya 5 teratas + dirinya
  const FEEDBACK_OK_MS = 700, FEEDBACK_NO_MS = 1100;
  const LABELS = 'ABCDEF';

  // ---------------------------------------------------------------- SOAL
  function normalize(raw, i) {
    const pilihan = Array.isArray(raw.pilihan) ? raw.pilihan : [];
    let options = pilihan.map((p) => (typeof p === 'string' ? p : (p.teks || p.text || '')));
    if (!options.length && Array.isArray(raw.options)) options = raw.options.map(String);
    let answer = null;   // hanya ada di mode demo (preview memakai soal contoh)
    const flagged = pilihan.findIndex((p) => p && p.benar === true);
    if (flagged !== -1) answer = flagged;
    else if (Number.isInteger(raw.jawaban)) answer = raw.jawaban;
    return {
      idx: i,
      text: raw.pertanyaan || raw.question || 'Pertanyaan',
      image: raw.gambar || raw.image || '',
      options,
      answer,
      explanation: raw.pembahasan || raw.explanation || '',
    };
  }
  const QUESTIONS = (CFG.questions || []).map(normalize);

  // Urutan pilihan diacak per murid & per soal, tetap sama setelah halaman dimuat ulang.
  function seededRandom(seedText) {
    let h = 1779033703 ^ seedText.length;
    for (let i = 0; i < seedText.length; i++) {
      h = Math.imul(h ^ seedText.charCodeAt(i), 3432918353);
      h = (h << 13) | (h >>> 19);
    }
    let a = h >>> 0;
    return () => {
      a = (a + 0x6D2B79F5) | 0;
      let t = Math.imul(a ^ (a >>> 15), 1 | a);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }
  function optionOrder(q) {
    const rand = seededRandom(`mr:${ROOM}:${CFG.participantId || 0}:${q.idx}`);
    const order = q.options.map((_, i) => i);
    for (let i = order.length - 1; i > 0; i--) {
      const j = Math.floor(rand() * (i + 1));
      [order[i], order[j]] = [order[j], order[i]];
    }
    return order;
  }

  // ---------------------------------------------------------------- JAM
  // Jam disamakan dengan server agar stopwatch & hitung mundur serempak di semua HP.
  const clock = { offset: 0, now() { return Date.now() + this.offset; } };

  // Klasemen: sudah finis dulu -> poin tertinggi -> waktu tercepat -> soal terbanyak.
  function rankPlayers(list) {
    const sorted = list.slice().sort((a, b) => {
      if (a.finished !== b.finished) return a.finished ? -1 : 1;
      if (b.points !== a.points) return b.points - a.points;
      if (a.finished && a.finishMs !== b.finishMs) return a.finishMs - b.finishMs;
      if (b.index !== a.index) return b.index - a.index;
      return a.id - b.id;
    });
    return sorted.map((p, i) => ({ ...p, rank: i + 1 }));
  }

  // ---------------------------------------------------------------- UI DASAR
  const track = new Track($('#track'), { compact: MODE !== 'host' && innerWidth < 900 });
  bindMute($('#mute'));
  let state = null;
  let resultShown = false;
  let countdownStarted = false;

  function toast(msg) {
    const t = document.createElement('div');
    t.className = 'toast';
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 2600);
  }
  function show(id) {
    for (const s of ['scrIntro', 'scrRace', 'scrResult']) {
      const el = $('#' + s);
      if (el) el.classList.toggle('hidden', s !== id);
    }
    const tw = $('#trackWrap');
    if (tw) tw.classList.toggle('hidden', id === 'scrIntro' || id === 'scrResult');
  }
  function setConn(ok) { $('#conn').classList.toggle('hidden', ok); }

  function raceStarted(s) { return !s.startAt || clock.now() >= s.startAt; }

  function maybeCountdown(s, onGo) {
    if (countdownStarted || !s.startAt || s.status !== 'playing') return;
    if (clock.now() >= s.startAt) return;      // datang terlambat: langsung main, tanpa hitung mundur
    countdownStarted = true;
    runCountdown(clock, s.startAt, onGo);
  }

  // Stopwatch: berjalan sejak GO; berhenti di waktu finis (murid) atau finis terakhir (guru).
  function elapsedMs(s, mine) {
    if (!s || !s.startAt) return 0;
    if (mine && mine.finished) return mine.finishMs;
    if (s.allFinished || s.status === 'finished') {
      const fin = s.players.filter((p) => p.finished).map((p) => p.finishMs);
      if (fin.length) return Math.max(...fin);
      if (s.status === 'finished') return 0;
    }
    return Math.max(0, clock.now() - s.startAt);
  }
  (function tick() {
    if (state) {
      const mine = MODE === 'host' ? null : state.players.find((p) => p.id === state.me);
      const w = $('#watch');
      if (w) w.textContent = fmtTime(elapsedMs(state, mine));
    }
    requestAnimationFrame(tick);
  })();

  // ---------------------------------------------------------------- HASIL
  function reviewHTML(s, answers) {
    if (!QUESTIONS.length) return '';
    const rows = QUESTIONS.map((q) => {
      const a = answers.get(q.idx);
      if (!a) {
        return `<div class="rv-item skip"><b>${q.idx + 1}. ${esc(q.text)}</b><div class="muted">Belum dijawab</div></div>`;
      }
      const mineTxt = a.answer_index === null ? 'Tidak menjawab' : (q.options[a.answer_index] ?? '-');
      return `<div class="rv-item ${a.is_correct ? 'ok' : 'no'}">
        <b>${q.idx + 1}. ${esc(q.text)}</b>
        <div>${a.is_correct ? '✅' : '❌'} Jawabanmu: <span>${esc(mineTxt)}</span></div>
        ${a.is_correct ? '' : `<div>🔑 Kunci: <span>${esc(q.options[a.correct_index] ?? '-')}</span></div>`}
        ${!a.is_correct && q.explanation ? `<div class="muted">💡 ${esc(q.explanation)}</div>` : ''}
      </div>`;
    }).join('');
    return `<details class="review"><summary>📋 Tinjau Pembahasan Soal (${QUESTIONS.length} soal)</summary>${rows}</details>`;
  }

  function renderResults(s, myId, answers) {
    show('scrResult');
    if (!resultShown) {
      $('#podium').innerHTML = podiumHTML(s);
      const mine = s.players.find((p) => p.id === myId);
      if (mine && mine.rank <= 3) { confetti(); Sound.finish(); }
      resultShown = true;
    }
    const mine = s.players.find((p) => p.id === myId);
    if (mine) {
      const grade = s.total ? Math.round((mine.correct / s.total) * 100) : 0;
      $('#resultMe').textContent = `Kamu peringkat #${mine.rank} · ${mine.points} poin · ` +
        `${mine.finished ? fmtTime(mine.finishMs) : 'tidak finis'}`;
      $('#resultGrade').textContent = `Nilai kuis: ${grade} (${mine.correct}/${s.total} benar)`;
    }
    $('#stats').innerHTML = statsHTML(s);
    $('#board').innerHTML = leaderboardHTML(s, myId);
    if (answers && !$('#review').dataset.done) {
      $('#review').innerHTML = reviewHTML(s, answers);
      if (s.status === 'finished' || answers.size >= s.total) $('#review').dataset.done = '1';
    }
    $('#resultWait').textContent = MODE === 'demo' ? 'Balapan uji coba selesai.'
      : (s.status === 'finished'
        ? 'Sesi sudah ditutup guru. Nilaimu tersimpan di rekap kelas.'
        : 'Semua murid sudah finis. Nilaimu tersimpan di rekap kelas.');
  }

  // Lintasan di HP: 5 teratas + diri sendiri, agar tidak memanjang saat kelas berisi 30-40 murid.
  function laneSubset(s, myId) {
    const top = s.players.slice(0, PLAYER_LANES);
    const mine = s.players.find((p) => p.id === myId);
    const list = mine && !top.includes(mine) ? [...top.slice(0, PLAYER_LANES - 1), mine] : top;
    const more = s.players.length - list.length;
    $('#trackMore').textContent = more > 0 ? `+${more} pembalap lain · lihat klasemen di layar guru` : '';
    return { ...s, players: list };
  }

  // ================================================================ MODE MURID & DEMO
  // Keduanya memakai alur yang sama; bedanya sumber state (server vs simulasi lokal).
  const answers = new Map();       // question_index -> {answer_index, is_correct, correct_index}
  let busy = false;
  let renderedIndex = -1;

  const myIndex = () => answers.size;

  function renderQuestion(force = false) {
    if (!state) return;
    const idx = myIndex();
    const q = QUESTIONS[idx];
    if (!q) return;
    if (!raceStarted(state)) {
      $('#qNum').textContent = 'Bersiap…';
      const left = Math.ceil((state.startAt - clock.now()) / 1000);
      $('#qText').textContent = left > 0 ? `🚦 Mulai dalam ${left} detik` : '🚦';
      $('#qText').className = 'q-text long';
      $('#qImg').classList.add('hidden');
      $('#options').classList.add('hidden');
      renderedIndex = -1;
      return;
    }
    if (!force && renderedIndex === idx) return;
    renderedIndex = idx;
    $('#qNum').textContent = `Soal ${idx + 1} dari ${QUESTIONS.length}`;
    $('#qText').textContent = q.text;
    $('#qText').className = 'q-text' + (q.text.length > 110 ? ' xlong' : (q.text.length > 40 ? ' long' : ''));
    $('#qImg').classList.toggle('hidden', !q.image);
    if (q.image) $('#qImg').src = q.image; else $('#qImg').removeAttribute('src');

    const opts = $('#options');
    const order = optionOrder(q);
    const longOpts = q.options.some((o) => String(o).length > 18);
    opts.className = 'options' + (longOpts ? ' long' : '');
    opts.innerHTML = '';
    order.forEach((orig, pos) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'btn';
      b.innerHTML = `<span class="opt-key">${LABELS[pos]}</span><span class="opt-text"></span>`;
      b.querySelector('.opt-text').textContent = q.options[orig];
      b.addEventListener('click', () => submit(q, orig));
      opts.appendChild(b);
    });
  }

  function setOptionsDisabled(disabled) {
    $('#options').querySelectorAll('button').forEach((b) => { b.disabled = disabled; });
  }

  function showFeedback(ok, correctText) {
    const fb = $('#feedback');
    fb.className = 'feedback';
    void fb.offsetWidth;
    if (ok) {
      fb.innerHTML = `Benar! 🎉<small>+${state.pointsPerCorrect} poin</small>`;
      fb.className = 'feedback ok';
      Sound.correct();
    } else {
      fb.innerHTML = `Salah 😅<small>Jawaban: ${esc(correctText)}</small>`;
      fb.className = 'feedback no';
      Sound.wrong();
      const card = $('#qCard');
      card.classList.remove('shake'); void card.offsetWidth; card.classList.add('shake');
    }
  }

  async function submit(q, orig) {
    if (busy || !state || !raceStarted(state) || answers.has(q.idx)) return;
    busy = true;
    setOptionsDisabled(true);
    const r = MODE === 'demo' ? demoAnswer(q, orig) : await postAnswer(q.idx, orig);

    if (!r || r.status !== 200) {
      // 409: belum GO / soal tidak berurutan (mis. dibuka di dua tab) -> samakan dengan server.
      if (r && r.data && r.data.message) toast(r.data.message);
      else if (!r) toast('Jawaban gagal terkirim. Periksa koneksi lalu coba lagi.');
      busy = false;
      if (MODE !== 'demo') await refresh();
      renderQuestion(true);
      return;
    }

    const d = r.data;
    answers.set(q.idx, {
      question_index: q.idx,
      answer_index: orig,
      is_correct: !!d.is_correct,
      correct_index: d.correct_index,
    });
    showFeedback(!!d.is_correct, q.options[d.correct_index] ?? '');
    const done = myIndex() >= QUESTIONS.length;
    if (done) Sound.finish();
    if (MODE !== 'demo') refresh();
    setTimeout(() => {
      busy = false;
      if (done) { renderPlayer(); return; }
      renderQuestion(true);
      // Jawaban salah: soal berikutnya terkunci 3 detik agar dibaca dulu (tidak menebak asal).
      if (!d.is_correct && window.QMWrongLock) window.QMWrongLock.lock($('#options'), 3);
    }, d.is_correct ? FEEDBACK_OK_MS : FEEDBACK_NO_MS);
    if (MODE === 'demo') renderPlayer();
  }

  // Kirim jawaban; diulang otomatis bila koneksi putus (1, 2, 4, 8 detik).
  // Server menolak jawaban ganda, jadi pengulangan aman.
  async function postAnswer(questionIndex, answerIndex) {
    for (let attempt = 0; attempt < 5; attempt++) {
      try {
        const res = await fetch(URLS.submit, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CFG.csrf || '' },
          // Format API yang berlaku: task_id "q_{nomor soal}" + pilihan; nilai dihitung server.
          body: JSON.stringify({ task_id: `q_${questionIndex}`, option_index: answerIndex, answer_index: answerIndex }),
        });
        if (res.status < 500 && res.status !== 429) {
          setConn(true);
          let data = {};
          try { data = await res.json(); } catch (e) { /* respons kosong */ }
          return { status: res.status, data };
        }
      } catch (e) { /* jaringan putus: coba lagi */ }
      setConn(false);
      await new Promise((r) => setTimeout(r, 1000 * 2 ** attempt));
    }
    return null;
  }

  function renderPlayer() {
    const s = state;
    if (!s) return;
    const mine = s.players.find((p) => p.id === s.me);
    if (!mine) return;

    $('#roomTitle').textContent = `${s.title} · PIN ${s.code}`;
    track.update(laneSubset(s, s.me), s.me);
    $('#myPoints').textContent = `⭐ ${mine.points}`;
    $('#qCounter').textContent = `Soal ${Math.min(myIndex() + 1, s.total)}/${s.total}`;
    $('#qCounter').classList.toggle('hidden', myIndex() >= s.total || s.status !== 'playing');

    // Saat umpan balik jawaban terakhir masih tampil (busy), layar hasil/finis menunggu sebentar.
    if (s.status === 'finished' || (s.allFinished && !busy)) {
      renderResults(s, s.me, answers);
      return;
    }
    show('scrRace');
    maybeCountdown(s, () => renderQuestion(true));
    const finished = myIndex() >= s.total && !busy;
    $('#qCard').classList.toggle('hidden', finished);
    $('#doneCard').classList.toggle('hidden', !finished);
    if (finished) {
      $('#doneInfo').textContent = `Waktu ${mine.finished ? fmtTime(mine.finishMs) : '…'} · ` +
        `${mine.correct}/${s.total} benar · ${mine.points} poin`;
      const left = s.players.filter((p) => !p.finished).length;
      $('#doneWait').textContent = left > 0
        ? `Tunggu ${left} teman lagi menyelesaikan semua soal…`
        : 'Semua sudah finis!';
    } else if (!busy) {
      renderQuestion();
    }
  }

  // ---------------------------------------------------------------- SERVER
  // Alamat dari Laravel (route()), agar tetap benar bila aplikasi dibuka lewat subfolder / IP.
  const URLS = {
    state: (CFG.urls && CFG.urls.state) || `/game/${encodeURIComponent(ROOM)}/race-state`,
    submit: (CFG.urls && CFG.urls.submit) || `/game/${encodeURIComponent(ROOM)}/submit-task`,
  };

  async function fetchState() {
    let res;
    try {
      res = await fetch(URLS.state, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
    } catch (e) {
      throw Object.assign(new Error('tidak ada koneksi ke server'), { code: 'NET' });
    }
    if (!res.ok) throw Object.assign(new Error(`server menjawab ${res.status}`), { code: res.status });
    let s;
    try {
      s = JSON.parse(await res.text());
    } catch (e) {
      throw Object.assign(new Error('respons server tidak terbaca'), { code: 'JSON' });
    }
    clock.offset = s.serverNow - Date.now();
    return s;
  }

  // Gagal memuat berturut-turut -> pesan jelas di layar (bukan "Memuat…" selamanya).
  let failures = 0;
  let stopPolling = false;
  function showLoadError(err) {
    const gone = err.code === 404;
    const msg = gone
      ? 'Sesi balapan tidak ditemukan atau sudah dihapus guru.'
      : `Gagal memuat balapan (${err.message}). Periksa koneksi; halaman mencoba lagi otomatis.`;
    if (MODE === 'host') {
      $('#aStatus').textContent = gone ? 'Sesi tidak ditemukan' : 'Gagal memuat';
      $('#noPlayers').classList.remove('hidden');
      $('#noPlayers').querySelector('h2').textContent = '⚠️ Balapan belum bisa dimuat';
      $('#noPlayers').querySelector('p').textContent = msg;
    } else if (!state) {
      $('#qNum').textContent = '⚠️ Balapan belum bisa dimuat';
      $('#qText').textContent = msg;
      $('#qText').className = 'q-text xlong';
    }
    $('#conn').textContent = gone ? 'Sesi tidak ditemukan' : 'Menyambung ulang…';
  }

  async function refresh() {
    let s;
    try {
      s = await fetchState();
    } catch (e) {
      failures += 1;
      setConn(false);
      if (e.code === 404) stopPolling = true;
      if (failures >= 3 || e.code === 404) showLoadError(e);
      return;
    }
    failures = 0;
    setConn(true);
    $('#conn').textContent = 'Menyambung ulang…';
    try {
      onServerState(s);
    } catch (e) {
      // Kesalahan tampilan tidak boleh tersamar sebagai masalah koneksi.
      console.error('Balapan: gagal menampilkan status', e);
    }
  }

  function onServerState(s) {
    if (MODE === 'host') {
      state = s;
      renderHost();
      return;
    }
    if (!s.me) {
      // Murid dikeluarkan guru / sesi lain: kembali ke beranda.
      alert('Kamu tidak lagi terdaftar di sesi balapan ini.');
      window.location.href = CFG.homeUrl || '/';
      return;
    }
    // Jawaban dari server = sumber kebenaran (lanjut setelah refresh / pindah HP).
    s.myAnswers.forEach((a) => { if (!answers.has(a.question_index)) answers.set(a.question_index, a); });
    state = s;
    renderPlayer();
  }

  function startPolling() {
    const loop = async () => {
      await refresh();
      const done = stopPolling || (state && state.status === 'finished');
      if (!done) setTimeout(loop, POLL_MS);
    };
    loop();
  }

  // ================================================================ MODE GURU
  function renderHost() {
    const s = state;
    $('#aCode').textContent = s.code;
    $('#aTitle').textContent = s.title;
    const fin = s.players.filter((p) => p.finished).length;
    const status = s.status === 'finished' ? 'Sesi ditutup'
      : (!s.players.length ? 'Menunggu murid'
        : (s.allFinished ? 'Semua finis' : (raceStarted(s) ? 'Balapan berjalan' : 'Hitung mundur')));
    $('#aStatus').textContent = status;
    $('#aCountInfo').textContent = `${fin}/${s.players.length} finis`;
    $('#noPlayers').classList.toggle('hidden', s.players.length > 0);
    maybeCountdown(s, () => {});
    track.update(s, null);
    $('#aBoard').innerHTML = s.players.length ? leaderboardHTML(s, null) : '<p class="muted">Belum ada murid.</p>';

    const over = s.status === 'finished' || s.allFinished;
    $('#resultBox').classList.toggle('hidden', !over || !s.players.length);
    if (over && s.players.length) {
      if (!resultShown) { $('#aPodium').innerHTML = podiumHTML(s); confetti(); Sound.finish(); resultShown = true; }
      $('#aStats').innerHTML = statsHTML(s);
    }
    $('#endBtn').classList.toggle('hidden', s.status === 'finished');
  }

  // ================================================================ MODE DEMO
  // Preview tanpa server: murid melawan 3 mobil bot dengan soal contoh.
  const BOT_NAMES = ['Bot Kilat', 'Bot Turbo', 'Bot Santai'];
  const BOT_SPEED = [[3500, 6500, 0.8], [4500, 8000, 0.7], [5500, 10000, 0.6]]; // jeda min/maks, akurasi
  let demo = null;

  function demoState() {
    const total = QUESTIONS.length;
    const players = demo.players.map((p) => ({
      ...p,
      finished: p.finishMs !== null,
      progress: total ? p.index / total : 0,
    }));
    const ranked = rankPlayers(players);
    return {
      status: 'playing', title: 'Uji Coba Balapan Matematika', code: 'DEMO',
      total, pointsPerCorrect: 100, startAt: demo.startAt, serverNow: Date.now(), me: 1,
      players: ranked, allFinished: ranked.every((p) => p.finished), myAnswers: [],
    };
  }

  function demoAnswer(q, orig) {
    const me = demo.players[0];
    const ok = orig === q.answer;
    me.index += 1;
    if (ok) { me.correct += 1; me.points += 100; }
    if (me.index >= QUESTIONS.length) me.finishMs = Date.now() - demo.startAt;
    state = demoState();
    return { status: 200, data: { is_correct: ok, correct_index: q.answer } };
  }

  function demoBots() {
    demo.players.slice(1).forEach((bot, i) => {
      const [min, max, acc] = BOT_SPEED[i];
      const step = () => {
        if (bot.index >= QUESTIONS.length) return;
        bot.index += 1;
        if (Math.random() < acc) { bot.correct += 1; bot.points += 100; }
        if (bot.index >= QUESTIONS.length) bot.finishMs = Date.now() - demo.startAt;
        state = demoState();
        if (!busy) renderPlayer();
        setTimeout(step, min + Math.random() * (max - min));
      };
      setTimeout(step, demo.startAt - Date.now() + min + Math.random() * (max - min));
    });
  }

  function startDemo() {
    const name = ($('#demoName').value || '').trim().slice(0, 20) || 'Kamu';
    const blank = (id, n) => ({ id, name: n, car: id - 1, index: 0, correct: 0, points: 0, finishMs: null });
    demo = {
      startAt: Date.now() + 3500,
      players: [blank(1, name), ...BOT_NAMES.map((n, i) => blank(i + 2, n))],
    };
    state = demoState();
    renderPlayer();
    demoBots();
    // Hitung mundur & render ulang berkala (bot bergerak walau murid diam).
    setInterval(() => { if (!busy && state) { state = demoState(); renderPlayer(); } }, 1000);
  }

  // ================================================================ MULAI
  // Angka "Mulai dalam X detik" diperbarui tiap setengah detik sebelum GO.
  setInterval(() => {
    if (MODE !== 'host' && state && !busy && !raceStarted(state)) renderQuestion();
  }, 500);

  if (MODE === 'host') {
    $('#endBtn').addEventListener('click', (e) => {
      if (!confirm('Akhiri balapan dan tutup sesi? Murid yang belum finis tercatat tidak finis.')) e.preventDefault();
    });
    startPolling();
  } else if (MODE === 'player') {
    if (!QUESTIONS.length) {
      $('#qText').textContent = 'Guru belum menyiapkan soal untuk balapan ini.';
    }
    startPolling();
  } else {
    show('scrIntro');
    $('#heroCar').innerHTML = carSVG(Math.floor(Math.random() * 8));
    $('#demoForm').addEventListener('submit', (e) => { e.preventDefault(); startDemo(); });
  }
})();
