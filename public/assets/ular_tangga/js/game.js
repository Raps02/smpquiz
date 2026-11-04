/*
 * Ular Tangga Kuis — HTML5 Canvas, tanpa library.
 * Aturan inti:
 *   - Soal ditaruh di KOTAK SOAL acak (bertanda nomor soal). Berhenti tepat di kotak itu -> muncul
 *     soal tersebut. Benar = bonus maju 2 kotak, salah/waktu habis = tetap.
 *   - Berhenti di dasar TANGGA  -> langsung naik.
 *   - Berhenti di kepala ULAR   -> langsung turun.
 *
 * Dua mode (diatur window.UT_CONFIG dari halaman Blade):
 *   - Sesi kelas (sync): satu murid satu HP. Letak kotak soal diacak dari PIN, jadi sama untuk
 *     semua murid di sesi itu. Jawaban dikirim ke server (nilai dihitung server), tiap soal sekali.
 *     Sampai kotak 100 dengan soal tersisa -> soal penutup, lalu hasil belajar tampil.
 *     Progres lanjut otomatis saat halaman dimuat ulang.
 *   - Lokal (preview / layar guru): 1-4 pemain bergantian di satu layar seperti game aslinya.
 */
(() => {
  'use strict';

  const CONFIG = window.UT_CONFIG || {};
  const ASSET = CONFIG.assetBase || 'assets/';
  const SYNC = !!CONFIG.sync;
  const ROOM = CONFIG.roomCode || '';
  // Per peserta, agar progres sesi lama dengan PIN yang sama tidak ikut terbawa.
  const STATE_KEY = `ular_tangga_state_${ROOM}_${CONFIG.participantId || 0}`;

  // ------------------------------------------------------------ KONFIGURASI
  const CELL = 64, N = 10, SIZE = CELL * N;
  const LADDERS = { 3: 22, 8: 30, 28: 84, 51: 67, 58: 77, 71: 92 }; // dasar -> puncak
  const SNAKES  = { 17: 7, 54: 34, 62: 19, 87: 24, 93: 73, 99: 78 }; // kepala -> ekor
  const PLAYER_COLORS = ['red', 'blue', 'green', 'yellow'];
  const HEX = { red: '#e74c3c', blue: '#3498db', green: '#2ecc71', yellow: '#f1c40f' };
  const SNAKE_COLORS = ['green', 'red', 'purple', 'orange', 'blue', 'teal'];
  const T = { LIGHT: 0, DARK: 1, START: 2, FINISH: 3, LADDER: 4, SNAKE: 5, HILITE: 6, STONE: 7 };
  const OFFS = [[-12, -8], [12, -8], [-12, 10], [12, 10]];   // posisi pion jika satu kotak
  const PAWN_SCALE = 0.7;
  const QUIZ_SECONDS = 20;
  const QUIZ_BONUS_STEPS = 2;     // jawaban benar di kotak soal = maju 2 kotak
  const DEMO_QUIZ_TILES = 10;     // jumlah kotak soal di mode preview
  const LABELS = 'ABCDEF';
  // Jeda sebelum soal otomatis ditutup (jawaban salah lebih lama agar pembahasan terbaca).
  const AUTO_NEXT_OK_MS = 1600, AUTO_NEXT_FAIL_MS = 4000;

  // Hook untuk testing: window.SL.forceDice = [3, 5, ...] memaksa hasil dadu.
  const dbg = (window.SL = { forceDice: null });

  // ----------------------------------------------------------------- UTIL
  const $ = (id) => document.getElementById(id);
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const ease = (t) => t * t * (3 - 2 * t);
  const shuffle = (arr, rand = Math.random) => {
    const a = arr.slice();
    for (let i = a.length - 1; i > 0; i--) {
      const j = Math.floor(rand() * (i + 1));
      [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
  };
  // Pengacak dengan seed (mulberry32): seed sama -> urutan acak sama di semua HP.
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
  function tween(ms, fn) {
    return new Promise((res) => {
      const t0 = performance.now();
      (function step(now) {
        const t = Math.min(1, (now - t0) / ms);
        fn(t);
        t < 1 ? requestAnimationFrame(step) : res();
      })(t0);
    });
  }

  // ------------------------------------------------------------ BANK SOAL
  // Soal sesi (format QuizQuestions) -> { idx, k, q, o, a, img, exp, dur }.
  function normalizeQuestion(raw, i) {
    let o = [], a = 0;
    if (Array.isArray(raw.pilihan)) {
      o = raw.pilihan.map((p) => (typeof p === 'string' ? p : (p.teks || p.text || '')));
      const flagged = raw.pilihan.findIndex((p) => p && p.benar === true);
      if (flagged !== -1) a = flagged;
      else if (Number.isInteger(raw.jawaban)) a = raw.jawaban;
    } else if (Array.isArray(raw.options)) {
      o = raw.options.map(String);
      a = Number.isInteger(raw.answer) ? raw.answer : 0;
    }
    return {
      idx: i,
      k: '',
      q: raw.pertanyaan || raw.question || 'Pertanyaan',
      o: o.length ? o : ['Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D'],
      a: Math.max(0, Math.min(a, Math.max(0, o.length - 1))),
      img: raw.gambar || raw.image || '',
      exp: raw.pembahasan || raw.explanation || '',
      dur: parseInt(raw.durasi || raw.duration, 10) || QUIZ_SECONDS,
    };
  }
  const SESSION_QS = (Array.isArray(CONFIG.questions) ? CONFIG.questions : []).map(normalizeQuestion);
  // Sesi kelas & layar guru memakai soal guru; preview memakai bank soal bawaan (questions.js).
  const BANK = SESSION_QS.length ? SESSION_QS : (window.QUESTIONS || []).map((q) => ({ ...q, dur: QUIZ_SECONDS }));
  const TOTAL = SYNC ? SESSION_QS.length : 0;

  // ----------------------------------------------------------------- SUARA
  let soundOn = true, actx = null;
  function tone(freq, dur = 0.12, type = 'sine', vol = 0.12, delay = 0, slideTo = null) {
    if (!soundOn) return;
    try {
      actx = actx || new (window.AudioContext || window.webkitAudioContext)();
      if (actx.state === 'suspended') actx.resume();
      const o = actx.createOscillator(), g = actx.createGain();
      const t0 = actx.currentTime + delay;
      o.type = type;
      o.frequency.setValueAtTime(freq, t0);
      if (slideTo) o.frequency.exponentialRampToValueAtTime(slideTo, t0 + dur);
      g.gain.setValueAtTime(vol, t0);
      g.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
      o.connect(g); g.connect(actx.destination);
      o.start(t0); o.stop(t0 + dur + 0.02);
    } catch (e) { /* abaikan jika audio tidak tersedia */ }
  }
  const sfx = {
    tick:  () => tone(520, 0.05, 'square', 0.04),
    hop:   () => tone(380, 0.07, 'triangle', 0.08, 0, 520),
    good:  () => [523, 659, 784, 1047].forEach((f, i) => tone(f, 0.14, 'triangle', 0.12, i * 0.09)),
    bad:   () => tone(200, 0.35, 'sawtooth', 0.1, 0, 90),
    climb: () => tone(300, 0.9, 'triangle', 0.1, 0, 900),
    slide: () => tone(700, 1.1, 'sawtooth', 0.07, 0, 120),
    win:   () => [523, 659, 784, 1047, 784, 1047, 1319].forEach((f, i) => tone(f, 0.2, 'square', 0.08, i * 0.13)),
  };

  // ----------------------------------------------------------------- ASSET
  const IMG = {};
  function loadImg(key, src) {
    return new Promise((res, rej) => {
      const i = new Image();
      i.onload = () => { IMG[key] = i; res(); };
      i.onerror = () => rej(new Error('Gagal memuat ' + src));
      i.src = src;
    });
  }
  async function loadAll() {
    const list = [
      ['tiles', ASSET + 'tileset.png'],
      ['ladder', ASSET + 'sprites/ladder_segment.png'],
      ['dice', ASSET + 'sprites/dice.png'],
    ];
    PLAYER_COLORS.forEach((c) => list.push(['pawn_' + c, `${ASSET}sprites/pawn_${c}.png`]));
    SNAKE_COLORS.forEach((c) => {
      list.push(['head_' + c, `${ASSET}sprites/snakes/head_${c}.png`]);
      ['a', 'b'].forEach((v) => list.push([`body_${c}_${v}`, `${ASSET}sprites/snakes/body_${c}_${v}.png`]));
    });
    await Promise.all(list.map(([k, s]) => loadImg(k, s)));
  }

  // ----------------------------------------------------------------- PAPAN
  function cellXY(n) {
    const i = n - 1, row = Math.floor(i / N), c = i % N;
    const col = row % 2 === 0 ? c : N - 1 - c;       // zig-zag: baris genap ke kanan
    return { x: col * CELL + CELL / 2, y: (N - 1 - row) * CELL + CELL / 2, col, row };
  }

  // Jalur ular (dipakai untuk menggambar sekaligus untuk meluncurkan pion)
  const SNAKE_LIST = Object.entries(SNAKES).map(([h, t], i) => {
    const a = cellXY(+h), b = cellXY(t);
    const len = Math.hypot(b.x - a.x, b.y - a.y);
    return {
      head: +h, tail: t, a, b, len,
      color: SNAKE_COLORS[i % SNAKE_COLORS.length],
      waves: Math.max(2, Math.round(len / 95)),
      amp: (i % 2 ? -1 : 1) * Math.min(26, 12 + len / 14),
    };
  });
  const SNAKE_BY_HEAD = {};
  SNAKE_LIST.forEach((s) => (SNAKE_BY_HEAD[s.head] = s));

  // ------------------------------------------------------------ KOTAK SOAL
  // Soal ke-i ditaruh di satu kotak acak (bukan start/finish, ujung tangga, atau ujung ular).
  // Sesi kelas & layar guru: soal guru, letak diacak dari PIN. Preview: 10 soal acak dari bank bawaan.
  const BLOCKED = new Set([1, 100]);
  Object.entries(LADDERS).forEach(([f, t]) => { BLOCKED.add(+f); BLOCKED.add(t); });
  Object.entries(SNAKES).forEach(([h, t]) => { BLOCKED.add(+h); BLOCKED.add(t); });
  const FREE_CELLS = [];
  for (let n = 2; n < 100; n++) if (!BLOCKED.has(n)) FREE_CELLS.push(n);

  const TILE_QUESTIONS = SESSION_QS.length
    ? SESSION_QS
    : shuffle(BANK).slice(0, DEMO_QUIZ_TILES).map((q, i) => ({ ...q, idx: i }));
  const tileRandom = SESSION_QS.length && ROOM ? seededRandom(`ular_tangga:${ROOM}`) : Math.random;
  const tileCells = shuffle(FREE_CELLS, tileRandom);
  const QUIZ_TILES = {};   // nomor kotak -> soal
  TILE_QUESTIONS.slice(0, tileCells.length).forEach((q, i) => {
    q.no = q.idx + 1;
    QUIZ_TILES[tileCells[i]] = q;
  });
  dbg.quizCells = Object.keys(QUIZ_TILES).map(Number);   // hook testing: letak kotak soal

  function snakePoint(s, t) {
    const dx = s.b.x - s.a.x, dy = s.b.y - s.a.y;
    const nx = -dy / s.len, ny = dx / s.len;
    const env = Math.min(1, Math.sin(Math.PI * t) * 1.8);
    const off = s.amp * Math.sin(2 * Math.PI * s.waves * t) * env;
    return { x: s.a.x + dx * t + nx * off, y: s.a.y + dy * t + ny * off };
  }

  function drawLadder(ctx, from, to) {
    const a = cellXY(from), b = cellXY(to);
    const dx = b.x - a.x, dy = b.y - a.y, len0 = Math.hypot(dx, dy);
    const trim = 10, len = len0 - trim * 2;
    const n = Math.max(3, Math.round(len / 30)), segH = len / n, w = 44;
    ctx.save();
    ctx.translate(a.x + (dx / len0) * trim, a.y + (dy / len0) * trim);
    ctx.rotate(Math.atan2(dy, dx) + Math.PI / 2);   // sprite "atas" menghadap tujuan
    ctx.shadowColor = 'rgba(0,0,0,.4)';
    ctx.shadowBlur = 5; ctx.shadowOffsetX = 3; ctx.shadowOffsetY = 3;
    for (let i = 0; i < n; i++) ctx.drawImage(IMG.ladder, -w / 2, -(i + 1) * segH, w, segH + 0.6);
    ctx.restore();
  }

  function drawSnake(ctx, s) {
    const K = Math.max(10, Math.floor(s.len / 7));
    ctx.save();
    ctx.shadowColor = 'rgba(0,0,0,.35)';
    ctx.shadowBlur = 4; ctx.shadowOffsetX = 2; ctx.shadowOffsetY = 3;
    for (let i = K; i >= 1; i--) {                    // dari ekor menuju kepala
      const t = i / K, p = snakePoint(s, t);
      const r = 6.5 + (17 - 6.5) * (1 - t);
      const img = IMG[`body_${s.color}_${Math.floor(i / 2) % 2 ? 'b' : 'a'}`];
      ctx.drawImage(img, p.x - r, p.y - r, r * 2, r * 2);
    }
    const p0 = snakePoint(s, 0), p1 = snakePoint(s, 0.05);
    ctx.translate(p0.x, p0.y);
    ctx.rotate(Math.atan2(p0.y - p1.y, p0.x - p1.x) + Math.PI / 2);
    ctx.drawImage(IMG['head_' + s.color], -24, -24, 48, 48);
    ctx.restore();
  }

  function tileFrame(ctx, idx, x, y) {
    ctx.drawImage(IMG.tiles, (idx % 4) * CELL, Math.floor(idx / 4) * CELL, CELL, CELL, x, y, CELL, CELL);
  }

  let boardLayer = null;
  function buildBoardLayer() {
    const c = document.createElement('canvas');
    c.width = c.height = SIZE;
    const ctx = c.getContext('2d');
    for (let n = 1; n <= 100; n++) {
      const { x, y, col, row } = cellXY(n);
      const tx = x - CELL / 2, ty = y - CELL / 2;
      let f = (row + col) % 2 ? T.DARK : T.LIGHT;
      if (n === 1) f = T.START;
      if (n === 100) f = T.FINISH;
      tileFrame(ctx, f, tx, ty);
      if (LADDERS[n]) tileFrame(ctx, T.LADDER, tx, ty);
      if (SNAKES[n]) tileFrame(ctx, T.SNAKE, tx, ty);
      if (n !== 1 && n !== 100) {
        ctx.font = 'bold 14px "Segoe UI", Arial, sans-serif';
        ctx.textAlign = 'left'; ctx.textBaseline = 'top';
        ctx.lineWidth = 3; ctx.strokeStyle = 'rgba(20,50,20,.75)'; ctx.fillStyle = '#fff';
        ctx.strokeText(n, tx + 5, ty + 4);
        ctx.fillText(n, tx + 5, ty + 4);
      }
    }
    Object.entries(LADDERS).forEach(([f, t]) => drawLadder(ctx, +f, t));
    SNAKE_LIST.forEach((s) => drawSnake(ctx, s));
    boardLayer = c;
  }

  // ------------------------------------------------------------ STATE GAME
  let players = [], current = 0, busy = false, gameOver = false, hl = 0;
  let optExtra = true, optTimer = true;
  const canvas = $('board'), ctx = canvas.getContext('2d');
  const dctx = $('diceCanvas').getContext('2d');

  // Khusus sesi kelas: soal yang sudah dijawab (indeks soal guru) & riwayat untuk hasil belajar.
  const answered = new Set();
  const review = [];
  let rolls = 0, sessionFinished = false;

  function pawnTarget(p, n) {
    const c = cellXY(n), o = OFFS[p.idx];
    return { x: c.x + o[0], y: c.y + o[1] };
  }

  function drawQuizBadge(n, q) {
    const c = cellXY(n), x = c.x + 13, y = c.y + 11, done = SYNC && answered.has(q.idx);
    ctx.save();
    ctx.beginPath();
    ctx.arc(x, y, 13, 0, Math.PI * 2);
    ctx.fillStyle = done ? 'rgba(34,197,94,.9)' : '#f59e0b';
    ctx.shadowColor = 'rgba(0,0,0,.45)'; ctx.shadowBlur = 4; ctx.shadowOffsetY = 2;
    ctx.fill();
    ctx.shadowColor = 'transparent';
    ctx.lineWidth = 2; ctx.strokeStyle = '#fff'; ctx.stroke();
    ctx.fillStyle = '#fff';
    ctx.font = `bold ${q.no > 9 ? 11 : 13}px "Segoe UI", Arial, sans-serif`;
    ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillText(done ? '✓' : String(q.no), x, y + 1);
    ctx.restore();
  }

  function render() {
    ctx.clearRect(0, 0, SIZE, SIZE);
    if (boardLayer) ctx.drawImage(boardLayer, 0, 0);
    Object.entries(QUIZ_TILES).forEach(([n, q]) => drawQuizBadge(+n, q));
    if (hl) {
      const c = cellXY(hl);
      tileFrame(ctx, T.HILITE, c.x - CELL / 2, c.y - CELL / 2);
    }
    [...players].sort((a, b) => a.y - b.y).forEach((p) => {
      const img = IMG['pawn_' + p.color];
      const w = img.width * PAWN_SCALE, h = img.height * PAWN_SCALE;
      ctx.drawImage(img, p.x - w / 2, p.y + 14 - h - p.hop, w, h);
    });
    requestAnimationFrame(render);
  }

  function drawDice(n) {
    dctx.clearRect(0, 0, 64, 64);
    dctx.drawImage(IMG.dice, (n - 1) * 64, 0, 64, 64, 0, 0, 64, 64);
  }

  function log(msg) {
    const d = document.createElement('div');
    d.textContent = msg;
    const box = $('log');
    box.prepend(d);
    while (box.children.length > 7) box.lastChild.remove();
  }

  function updateUI() {
    const p = players[current];
    $('turnName').textContent = gameOver ? 'Selesai' : (SYNC ? p.name : `Giliran: ${p.name}`);
    $('turnDot').style.background = HEX[p.color];
    $('scoreboard').innerHTML = '';
    players.forEach((pl, i) => {
      const row = document.createElement('div');
      row.className = 'pl' + (i === current && !gameOver ? ' active' : '');
      row.innerHTML = `<span class="dot" style="background:${HEX[pl.color]}"></span>
        <span class="nm"></span><span class="ps">Kotak ${pl.pos}</span>
        <span class="sc">✔${pl.right} ✘${pl.wrong}</span>`;
      row.querySelector('.nm').textContent = pl.name;
      $('scoreboard').appendChild(row);
    });
    if (SYNC) $('progressInfo').textContent = `Soal terjawab: ${answered.size} dari ${TOTAL}`;
    $('rollBtn').disabled = busy || gameOver;
  }

  // --------------------------------------------------------- ANIMASI PION
  async function hopTo(p, n) {
    const a = { x: p.x, y: p.y }, b = pawnTarget(p, n);
    sfx.hop();
    await tween(190, (t) => {
      p.x = a.x + (b.x - a.x) * t;
      p.y = a.y + (b.y - a.y) * t;
      p.hop = Math.sin(Math.PI * t) * 12;
    });
    p.hop = 0;
  }
  async function glideTo(p, n, ms) {
    const a = { x: p.x, y: p.y }, b = pawnTarget(p, n);
    await tween(ms, (t) => {
      const e = ease(t);
      p.x = a.x + (b.x - a.x) * e;
      p.y = a.y + (b.y - a.y) * e;
      p.hop = Math.sin(Math.PI * t) * 6;
    });
    p.hop = 0;
  }
  async function slideDown(p, s) {         // meluncur mengikuti badan ular
    const o = OFFS[p.idx];
    sfx.slide();
    await tween(1300, (t) => {
      const pt = snakePoint(s, ease(t));
      p.x = pt.x + o[0]; p.y = pt.y + o[1];
      p.hop = 0;
    });
  }

  async function rollDice() {
    const forced = dbg.forceDice && dbg.forceDice.length ? dbg.forceDice.shift() : 0;
    const final = forced || 1 + Math.floor(Math.random() * 6);
    for (let i = 0; i < 10; i++) {
      drawDice(1 + Math.floor(Math.random() * 6));
      sfx.tick();
      await sleep(55 + i * 9);
    }
    drawDice(final);
    return final;
  }

  // ------------------------------------------------------------------ SOAL
  // Soal guru yang belum dijawab (dipakai untuk soal penutup di kotak 100).
  function nextUnanswered() {
    return SESSION_QS.find((q) => !answered.has(q.idx)) || null;
  }

  // Nilai dihitung server dari nomor soal & pilihan (tiap soal hanya dinilai sekali).
  // answerIndex null = tidak menjawab. Gagal kirim diulang (1, 2, 4, 8, 16 detik); server menolak
  // jawaban ganda, jadi pengulangan aman.
  function submitAnswer(questionIndex, answerIndex, attempt = 0) {
    if (!SYNC) return;
    fetch(`/game/${encodeURIComponent(ROOM)}/submit-task`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf || '', 'Accept': 'application/json' },
      // Format API yang berlaku: task_id "q_{nomor soal}" + pilihan; nilai dihitung server.
      body: JSON.stringify({ task_id: `q_${questionIndex}`, option_index: answerIndex, answer_index: answerIndex }),
    }).then((res) => {
      if (res.status >= 500 || res.status === 429) throw new Error(`HTTP ${res.status}`);
    }).catch((err) => {
      if (attempt >= 5) { console.warn('Jawaban gagal terkirim:', err); return; }
      setTimeout(() => submitAnswer(questionIndex, answerIndex, attempt + 1), 1000 * 2 ** attempt);
    });
  }

  function recordReview(q, choice, ok) {
    review.push({
      question: q.q,
      selectedOption: choice === null ? 'Tidak menjawab (waktu habis)' : (q.o[choice] || ''),
      correctKey: q.o[q.a] || '',
      isCorrect: ok,
      explanation: q.exp || '',
    });
  }

  let closeQuiz = null;
  function askQuestion(q, title, successText, failText = 'Kamu tetap di kotak ini.') {
    return new Promise((resolve) => {
      const order = shuffle(q.o.map((_, i) => i));
      const useTimer = SYNC || optTimer;
      const seconds = q.dur || QUIZ_SECONDS;
      let finished = false, timer = null, autoNext = null;

      $('quizTitle').textContent = title;
      $('quizCat').textContent = SYNC ? `Soal ${q.idx + 1} / ${TOTAL}` : (q.k || 'Soal');
      $('quizQ').textContent = q.q;
      const img = $('quizImg');
      img.classList.toggle('hidden', !q.img);
      if (q.img) img.src = q.img; else img.removeAttribute('src');
      $('quizResult').className = 'hidden';
      $('quizExp').className = 'hidden';
      $('quizNext').classList.add('hidden');
      $('timerBar').classList.toggle('hidden', !useTimer);
      $('timerFill').style.transition = 'none';
      $('timerFill').style.width = '100%';
      const opts = $('quizOpts');
      opts.innerHTML = '';
      const btns = order.map((origIdx, pos) => {
        const b = document.createElement('button');
        b.className = 'opt';
        b.textContent = `${LABELS[pos]}.  ${q.o[origIdx]}`;
        b.dataset.ok = origIdx === q.a ? '1' : '0';
        b.dataset.orig = origIdx;
        b.addEventListener('click', () => finish(pos));
        opts.appendChild(b);
        return b;
      });
      $('quiz').classList.remove('hidden');
      quizKeys = (k) => { const i = '123456'.indexOf(k); if (i >= 0 && btns[i]) finish(i); };

      if (useTimer) {
        const t0 = performance.now();
        requestAnimationFrame(() => { $('timerFill').style.transition = 'width .2s linear'; });
        timer = setInterval(() => {
          const left = seconds - (performance.now() - t0) / 1000;
          $('timerFill').style.width = Math.max(0, (left / seconds) * 100) + '%';
          if (left <= 0) finish(-1);
        }, 100);
      }

      function done(ok) {
        clearTimeout(autoNext);
        closeQuiz = null;
        $('quiz').classList.add('hidden');
        resolve(ok);
      }
      // Guru menutup sesi di tengah soal: tutup tanpa mengirim jawaban (sesi sudah tidak menerima jawaban).
      closeQuiz = () => { finished = true; quizKeys = null; clearInterval(timer); done(false); };

      function finish(pos) {
        if (finished) return;
        finished = true;
        quizKeys = null;
        clearInterval(timer);
        const ok = pos >= 0 && btns[pos].dataset.ok === '1';
        const choice = pos >= 0 ? +btns[pos].dataset.orig : null;
        btns.forEach((b) => {
          b.disabled = true;
          if (b.dataset.ok === '1') b.classList.add('right');
        });
        if (pos >= 0 && !ok) btns[pos].classList.add('wrong');
        if (SYNC) {
          answered.add(q.idx);
          recordReview(q, choice, ok);
          submitAnswer(q.idx, choice);
        }
        const res = $('quizResult');
        res.className = ok ? 'good' : 'fail';
        res.textContent = ok ? successText
          : (pos < 0 ? `⏰ Waktu habis! ${failText}` : `❌ Salah! ${failText}`);
        if (!ok && q.exp) {
          $('quizExp').textContent = `💡 ${q.exp}`;
          $('quizExp').className = '';
        }
        ok ? sfx.good() : sfx.bad();
        const next = $('quizNext');
        next.classList.remove('hidden');
        next.focus();
        next.onclick = () => done(ok);
        autoNext = setTimeout(() => done(ok), ok ? AUTO_NEXT_OK_MS : AUTO_NEXT_FAIL_MS);
      }
    });
  }
  let quizKeys = null;

  // ------------------------------------------------------- SIMPAN PROGRES
  // Posisi pion & jumlah lemparan disimpan di browser (soal yang terjawab dicatat server).
  function saveLocal() {
    if (!SYNC || !players[0]) return;
    try { sessionStorage.setItem(STATE_KEY, JSON.stringify({ pos: players[0].pos, rolls })); } catch (e) {}
  }
  function restoreLocal() {
    try {
      const s = JSON.parse(sessionStorage.getItem(STATE_KEY) || 'null');
      if (s && Number.isInteger(s.pos) && s.pos >= 1 && s.pos <= 100) return s;
    } catch (e) {}
    return null;
  }

  // ---------------------------------------------------------------- GILIRAN
  // Efek kotak tempat pion berhenti. allowQuiz = false untuk kotak hasil bonus maju
  // (bonus tidak memicu soal lagi, tapi tangga & ular tetap berlaku).
  async function resolveCell(p, allowQuiz) {
    if (LADDERS[p.pos]) {
      // ===== TANGGA: langsung naik =====
      const top = LADDERS[p.pos];
      log(`🪜 ${p.name} naik tangga dari ${p.pos} ke ${top}!`);
      p.pos = top;
      saveLocal();
      sfx.climb();
      await glideTo(p, top, 950);
      return;
    }
    if (SNAKES[p.pos]) {
      // ===== ULAR: langsung turun =====
      const s = SNAKE_BY_HEAD[p.pos];
      log(`🐍 ${p.name} kena ular di ${p.pos}! Turun ke ${s.tail}.`);
      p.pos = s.tail;
      saveLocal();
      await sleep(250);
      await slideDown(p, s);
      return;
    }
    const q = QUIZ_TILES[p.pos];
    if (!q || !allowQuiz) return;
    if (SYNC && answered.has(q.idx)) {
      log(`📝 Soal ${q.no} di kotak ${p.pos} sudah kamu jawab.`);
      return;
    }

    // ===== KOTAK SOAL =====
    hl = p.pos;
    saveLocal();
    log(`📝 ${p.name} di kotak ${p.pos}: Soal ${q.no}! Benar = maju ${QUIZ_BONUS_STEPS} kotak.`);
    await sleep(350);
    const ok = await askQuestion(q, `📝 Soal ${q.no}`, `✅ Benar! Bonus maju ${QUIZ_BONUS_STEPS} kotak 🎉`);
    hl = 0;
    if (sessionFinished) return;
    if (!ok) {
      p.wrong++;
      log(`❌ ${p.name} belum tepat. Tetap di kotak ${p.pos}.`);
      return;
    }
    p.right++;
    if (p.pos + QUIZ_BONUS_STEPS > 100) {
      log(`✅ ${p.name} benar! Bonus tidak dipakai karena harus pas di kotak 100.`);
      return;
    }
    log(`✅ ${p.name} benar! Maju ${QUIZ_BONUS_STEPS} kotak.`);
    for (let i = 0; i < QUIZ_BONUS_STEPS; i++) { p.pos++; await hopTo(p, p.pos); }
    saveLocal();
    updateUI();
    await resolveCell(p, false);
  }

  async function takeTurn() {
    if (busy || gameOver) return;
    busy = true; updateUI();
    const p = players[current];

    const d = await rollDice();
    rolls++;
    log(`${p.name} melempar dadu: ${d}`);

    if (p.pos + d > 100) {
      log(`${p.name} butuh angka pas untuk sampai 100. Tetap di ${p.pos}.`);
    } else {
      for (let i = 0; i < d; i++) { p.pos++; await hopTo(p, p.pos); }
      updateUI();

      await resolveCell(p, true);
    }
    saveLocal();
    if (sessionFinished) return;

    if (p.pos === 100) { await win(p); return; }

    if (d === 6 && optExtra) {
      log(`🎲 ${p.name} dapat 6, main lagi!`);
    } else {
      current = (current + 1) % players.length;
    }
    busy = false;
    updateUI();
  }

  // ------------------------------------------------------------------ MENANG
  async function win(p) {
    if (SYNC) {
      busy = true;
      log(`🏆 ${p.name} sampai di kotak 100!`);
      sfx.win();
      // Soal guru yang belum sempat muncul dijawab dulu agar nilai mencakup semua soal.
      const left = SESSION_QS.filter((q) => !answered.has(q.idx)).length;
      if (left > 0) {
        log(`🏁 Jawab ${left} soal penutup untuk menyelesaikan kuis.`);
        await sleep(900);
        let q;
        while (!sessionFinished && (q = nextUnanswered())) {
          const ok = await askQuestion(q, `🏁 Soal Penutup (Soal ${q.idx + 1})`, '✅ Benar!', 'Lanjut ke soal berikutnya.');
          ok ? p.right++ : p.wrong++;
          updateUI();
        }
      }
      finishSession();
      return;
    }

    gameOver = true; busy = false;
    log(`🏆 ${p.name} sampai di kotak 100!`);
    updateUI();
    sfx.win();
    await sleep(500);
    $('winTitle').textContent = `🏆 ${p.name} Menang!`;
    $('winStats').innerHTML = '';
    players.forEach((pl) => {
      const d = document.createElement('div');
      d.textContent = `${pl.name} — kotak ${pl.pos} · benar ${pl.right} · salah ${pl.wrong}`;
      $('winStats').appendChild(d);
    });
    $('winner').classList.remove('hidden');
    confetti();
  }

  // Sesi kelas selesai (sampai 100 & semua soal terjawab, atau sesi ditutup guru): tampilkan hasil belajar.
  async function finishSession() {
    if (sessionFinished) return;
    sessionFinished = true;
    gameOver = true; busy = false;
    if (closeQuiz) closeQuiz();
    $('setup').classList.add('hidden');
    updateUI();

    let rank = 1, totalStudents = 1;
    try {
      const res = await fetch(`/game/${encodeURIComponent(ROOM)}/sync-progress`, { headers: { 'Accept': 'application/json' } });
      if (res.ok) {
        const data = await res.json();
        rank = data.my_rank || 1;
        totalStudents = data.total_participants || 1;
      }
    } catch (e) {}

    const correct = review.filter((r) => r.isCorrect).length;
    const reached = players[0] && players[0].pos === 100;
    if (typeof window.showStudentEvaluationModal === 'function') {
      window.showStudentEvaluationModal({
        studentName: CONFIG.playerName || 'Pemain',
        score: correct * 100,
        totalQuestions: TOTAL,
        correctCount: correct,
        rank,
        totalStudents,
        answers: review,
        gameScore: reached ? rolls : (players[0] ? players[0].pos : 1),
        gameLabel: reached ? 'Lemparan dadu sampai kotak 100' : 'Posisi terakhir di papan',
      });
    }
  }

  function confetti() {
    const c = $('confetti'), g = c.getContext('2d');
    c.width = innerWidth; c.height = innerHeight;
    const cols = ['#ffd24a', '#5be584', '#ff6b6b', '#5ec8ff', '#d28bff'];
    const ps = Array.from({ length: 140 }, () => ({
      x: Math.random() * c.width, y: -Math.random() * c.height,
      vy: 2 + Math.random() * 4, vx: -1 + Math.random() * 2,
      s: 5 + Math.random() * 7, col: cols[Math.floor(Math.random() * cols.length)], r: Math.random() * 6,
    }));
    (function loop() {
      if ($('winner').classList.contains('hidden')) return;
      g.clearRect(0, 0, c.width, c.height);
      ps.forEach((q) => {
        q.y += q.vy; q.x += q.vx; q.r += 0.1;
        if (q.y > c.height) { q.y = -10; q.x = Math.random() * c.width; }
        g.save(); g.translate(q.x, q.y); g.rotate(q.r);
        g.fillStyle = q.col; g.fillRect(-q.s / 2, -q.s / 4, q.s, q.s / 2); g.restore();
      });
      requestAnimationFrame(loop);
    })();
  }

  // ------------------------------------------------------------------ SETUP
  let count = 2;
  function renderNameInputs() {
    const box = $('nameInputs');
    const old = [...box.querySelectorAll('input')].map((i) => i.value);
    box.innerHTML = '';
    for (let i = 0; i < count; i++) {
      const r = document.createElement('div');
      r.className = 'nrow';
      r.innerHTML = `<span class="dot" style="background:${HEX[PLAYER_COLORS[i]]}"></span>
        <input maxlength="14" placeholder="Pemain ${i + 1}">`;
      r.querySelector('input').value = old[i] || '';
      box.appendChild(r);
    }
  }
  document.querySelectorAll('#countRow .chip').forEach((b) =>
    b.addEventListener('click', () => {
      count = +b.dataset.n;
      document.querySelectorAll('#countRow .chip').forEach((x) => x.classList.toggle('active', x === b));
      renderNameInputs();
    }));

  function makePlayer(i, name, pos = 1) {
    const t = pawnTarget({ idx: i }, pos);
    return { idx: i, name, color: PLAYER_COLORS[i], pos, x: t.x, y: t.y, hop: 0, right: 0, wrong: 0 };
  }

  function startGame() {
    if (SYNC) {
      // Satu murid satu pion; lanjut dari posisi terakhir bila halaman dimuat ulang.
      const saved = restoreLocal();
      rolls = saved ? (parseInt(saved.rolls, 10) || 0) : 0;
      const p = makePlayer(0, CONFIG.playerName || 'Pemain', saved ? saved.pos : 1);
      p.right = review.filter((r) => r.isCorrect).length;
      p.wrong = review.length - p.right;
      players = [p];
      optExtra = true;
      optTimer = true;
    } else {
      const names = [...document.querySelectorAll('#nameInputs input')].map((i, k) => i.value.trim() || `Pemain ${k + 1}`);
      optExtra = $('optExtra').checked;
      optTimer = $('optTimer').checked;
      players = names.map((name, i) => makePlayer(i, name));
    }
    current = 0; busy = false; gameOver = false; hl = 0;
    $('log').innerHTML = '';
    log(SYNC && players[0].pos > 1
      ? `Lanjut dari kotak ${players[0].pos}. Semangat!`
      : 'Game dimulai. Semua pemain mulai dari kotak 1. Selamat bermain!');
    $('setup').classList.add('hidden');
    drawDice(1);
    updateUI();
    sfx.tick();
    // Pion sudah di 100 (dimuat ulang saat soal penutup): langsung lanjutkan soal penutup.
    if (SYNC && players[0].pos === 100) win(players[0]);
  }

  // Sesi kelas: soal yang sudah dijawab dimuat dari server (lanjut setelah refresh / HP terkunci).
  async function loadProgress() {
    try {
      const res = await fetch(`/game/${encodeURIComponent(ROOM)}/sync-progress`, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) return null;
      const data = await res.json();
      (data.my_answers || []).forEach((a) => {
        const q = SESSION_QS[a.question_index];
        if (!q || answered.has(q.idx)) return;
        answered.add(q.idx);
        recordReview(q, a.answer_index === null ? null : a.answer_index, !!a.is_correct);
      });
      return data;
    } catch (e) {
      return null;
    }
  }

  // Guru menutup sesi -> tampilkan hasil; murid dikeluarkan -> ke beranda.
  function watchSession() {
    setInterval(async () => {
      if (sessionFinished) return;
      try {
        const res = await fetch(`/game/${encodeURIComponent(ROOM)}/status`, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (data.status === 'kicked') {
          window.location.href = CONFIG.homeUrl || '/';
        } else if (data.status === 'finished') {
          log('🛑 Sesi ditutup oleh guru.');
          finishSession();
        }
      } catch (e) {}
    }, 6000);
  }

  // ------------------------------------------------------------------ EVENT
  $('startBtn').addEventListener('click', startGame);
  $('rollBtn').addEventListener('click', takeTurn);
  // Ketuk dadu atau papan juga melempar dadu (lebih mudah di HP).
  ['diceCanvas', 'board'].forEach((id) => $(id).addEventListener('click', () => {
    if (!$('rollBtn').disabled) takeTurn();
  }));
  $('soundBtn').addEventListener('click', () => {
    soundOn = !soundOn;
    $('soundBtn').textContent = soundOn ? '🔊 Suara' : '🔇 Suara';
  });
  $('restartBtn').addEventListener('click', () => { if (confirm('Ulang game dari awal?')) location.reload(); });
  $('againBtn').addEventListener('click', () => location.reload());
  document.addEventListener('keydown', (e) => {
    if (quizKeys && '123456'.includes(e.key)) { quizKeys(e.key); return; }
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'BUTTON') return;
    if ((e.code === 'Space' || e.key === 'Enter') && !$('rollBtn').disabled) { e.preventDefault(); takeTurn(); }
  });

  // -------------------------------------------------------------------- INIT
  (async function init() {
    try {
      await loadAll();
    } catch (err) {
      $('loading').querySelector('h2').textContent = '⚠️ ' + err.message;
      return;
    }
    buildBoardLayer();
    players = [{ idx: 0, name: '-', color: 'red', pos: 1, x: -99, y: -99, hop: 0, right: 0, wrong: 0 }];
    drawDice(1);
    requestAnimationFrame(render);

    if (SYNC) {
      // Mode sesi: tidak ada pilihan pemain; kartu awal hanya berisi aturan & tombol mulai.
      $('restartBtn').classList.add('hidden');
      $('countRow').classList.add('hidden');
      $('nameInputs').classList.add('hidden');
      document.querySelectorAll('#setup .check').forEach((el) => el.classList.add('hidden'));
      $('setupSub').textContent = `Halo ${CONFIG.playerName || 'Pemain'}! Ada ${TOTAL} soal dari guru di kotak ` +
        `bernomor kuning. Berhenti tepat di kotak itu untuk menjawab: benar = maju ${QUIZ_BONUS_STEPS} kotak. ` +
        'Sampai kotak 100 lalu jawab soal yang belum sempat muncul.';
      const data = await loadProgress();
      $('loading').classList.add('hidden');
      watchSession();
      if (data && data.status === 'finished') { finishSession(); return; }
      const saved = restoreLocal();
      // Sudah sampai 100 dan semua soal terjawab (halaman dimuat ulang): langsung tampilkan hasil.
      if (saved && saved.pos === 100 && answered.size >= TOTAL) { startGame(); return; }
      if (saved || answered.size) {
        $('startBtn').textContent = 'Lanjutkan Main';
      }
      $('setup').classList.remove('hidden');
      return;
    }

    renderNameInputs();
    $('loading').classList.add('hidden');
    $('setup').classList.remove('hidden');
  })();
})();
