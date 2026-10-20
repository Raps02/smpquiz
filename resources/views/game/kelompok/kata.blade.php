@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'KELAS1');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Kepingan Kata';
    $teamCount = (int) ($room->team_count ?? request('teams', 4));
    $teamSize = (int) ($room->team_size ?? request('size', 5));
    $currentUser = auth()->user();
    $pName = $playerName ?? ($currentUser->name ?? 'Pemain');
    $isHost = (isset($room) && $currentUser && ($currentUser->id === ($room->teacher_id ?? $room->user_id ?? 0))) || ($currentUser && ($currentUser->role ?? '') === 'guru') || request('host') === '1';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>🧩 Kepingan Kata - {{ $roomTitle }} | QuizMaster</title>
<link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@500;700&family=Nunito:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('asset-kelompok-games/shared/style.css') }}">
@include('partials.broadcasting-config')
@vite(['resources/js/app.js'])
<script>
  window.MV_CONFIG = {
    mode: "{{ request('mode', 'reverb') }}",
    room: "{{ $roomCode }}",
    host: {{ $isHost ? 'true' : 'false' }},
    userId: {{ $currentUser->id ?? (session('participant_id') ?? 0) }},
    name: "{{ $pName }}",
    char: "{{ request('char', '') }}",
    team: {{ (int) request('team', ($player->team ?? 0)) }},
    teams: {{ $teamCount }},
    teamSize: {{ $teamSize }},
    bots: {{ request()->has('bots') ? (request('bots') == '0' ? 'false' : 'true') : 'true' }},
    assetBase: "{{ asset('asset-kelompok-games/assets') }}/",
    lobbyUrl: "{{ route('dashboard') }}",
    questions: @json($questions ?? []),
    onFinish: function(hasil) {
      const csrfMeta = document.querySelector('meta[name=csrf-token]');
      if (csrfMeta) {
        fetch("{{ route('game.kelompok.hasil') }}", {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfMeta.content
          },
          body: JSON.stringify(Object.assign({ room: "{{ $roomCode }}" }, hasil))
        }).catch(err => console.log('Save result skipped:', err));
      }
    }
  };
</script>
</head>
<body>
<script src="{{ asset('asset-kelompok-games/shared/engine.js') }}"></script>
<script>
/* =========================================================
   KEPINGAN KATA
   - Buka peti soal di tengah taman. Jawab benar → dapat 1 balok huruf.
   - Bawa huruf ke markas (1 orang = 1 huruf). Kelompok harus berpencar.
   - Di markas, susun huruf menjadi KATA RAHASIA sesuai petunjuk.
   - 3 ronde; kelompok tercepat dapat bonus.
   ========================================================= */
const WORDS = (MV.cfg.kata || [
  {kata: 'FOTOSINTESIS', petunjuk: 'Proses tumbuhan membuat makanan dengan bantuan cahaya matahari'},
  {kata: 'PANCASILA', petunjuk: 'Dasar negara Republik Indonesia'},
  {kata: 'GRAVITASI', petunjuk: 'Gaya tarik bumi yang membuat benda jatuh'},
  {kata: 'EKOSISTEM', petunjuk: 'Hubungan timbal balik makhluk hidup dengan lingkungannya'},
  {kata: 'PECAHAN', petunjuk: 'Bilangan seperti 1/2 dan 3/4'},
  {kata: 'DEMOKRASI', petunjuk: 'Pemerintahan dari, oleh, dan untuk rakyat'},
  {kata: 'VOCABULARY', petunjuk: 'Bahasa Inggris dari kosakata'}
]).map(w => ({kata: (w.kata || w.word).toUpperCase().replace(/[^A-Z]/g, ''), petunjuk: w.petunjuk || w.clue || ''}));
const ROUNDS = 3, ROUND_TIME = 170, Q_TIME = 20, CRATE_CD = 7;
const BASES = [[4, 4], [35, 4], [4, 21], [35, 21], [12, 13], [27, 13]];
const CRATES = [[14, 6], [19, 5], [25, 6], [12, 9], [20, 9], [27, 9], [15, 12], [24, 12], [12, 17], [20, 16], [27, 17], [15, 20], [19, 21], [25, 20]];

function atBase(av) { const [bx, by] = BASES[av.team]; const [tx, ty] = MV.tileOf(av.x, av.y); return Math.abs(tx - bx) <= 2 && Math.abs(ty - by) <= 2; }
function nearCrate(av) { let best = -1, bd = 22; CRATES.forEach(([x, y], i) => { const d = Math.hypot(av.x - (x * 16 + 8), av.y - (y * 16 + 12)); if (d < bd) { bd = d; best = i; } }); return best; }
function lettersHave(ts) { return ts.rack.concat(ts.board.filter(Boolean)); }

MV.start({
  id: 'kata', title: 'Kepingan Kata',
  assets: ['kelompok/peti_huruf', 'kelompok/balok_huruf', 'kelompok/papan_kata'].concat(MV.TEAMS.map(t => 'kelompok/markas_' + t.key)),
  quickChats: ['🔤 Aku bawa huruf!', '📦 Ke peti!', '🧩 Ayo susun kata!'],

  buildWorld() {
    const m = MV.mapBuilder(40, 26, '.').border();
    m.rect(10, 4, 29, 22, '=');
    m.rect(17, 10, 22, 15, 'p'); m.set(19, 13, 'o');
    BASES.slice(0, MV.cfg.teams).forEach(([x, y]) => m.rect(x - 2, y - 2, x + 2, y + 2, 'p'));
    m.rect(5, 12, 34, 13, '=');
    const ok = (x, y) => (x < 9 || x > 30 || y < 3 || y > 23) && BASES.every(([bx, by]) => Math.abs(bx - x) > 3 || Math.abs(by - y) > 3);
    m.scatter(['T', 'R', 'C', 's', 'h', 'f'], 40, 5, ok);
    MV.buildWorld(m.rows(), {seed: 33});
  },
  spawn(team, slot) { const [x, y] = BASES[team % BASES.length]; return [x - 1 + (slot % 3), y + 1 + (slot >= 3 ? 1 : 0) - 1]; },
  solidAt(tx, ty) { return CRATES.some(([x, y]) => x === tx && y === ty); },

  initState() {
    return {round: 0, time: ROUND_TIME, clue: '', len: 0, inter: 0, crates: CRATES.map(() => ({cd: 0, busy: null})), carry: {}, pq: {},
      teams: Array.from({length: MV.cfg.teams}, () => ({rack: [], board: [], done: false, doneAt: 0, score: 0, edit: 0}))};
  },
  onStart() { nextRound(); },
  endNow() { finish(); },

  hostTick(dt) {
    const G = MV.G;
    if (G.inter > 0) { G.inter -= dt; if (G.inter <= 0) { if (G.round >= ROUNDS) finish(); else nextRound(); } return; }
    G.time -= dt;
    G.crates.forEach(c => { if (c.cd > 0) c.cd -= dt; });
    for (const id in G.pq) { const p = G.pq[id]; p.t -= dt; if (p.t <= 0) answerCrate(id, -1); }
    // setor huruf
    for (const id in G.carry) {
      const av = MV.avatars.get(id); if (!av) { delete G.carry[id]; continue; }
      if (atBase(av)) {
        const ts = G.teams[av.team]; ts.rack.push(G.carry[id]); delete G.carry[id];
        MV.emit({type: 'fx', team: av.team, x: av.x, y: av.y - 20, n: 12, text: '+huruf', sfx: 'pick'});
        MV.pushState();
      }
    }
    G.teams.forEach((ts, t) => { if (ts.edit > 0) ts.edit -= dt; });
    if (G.time <= 0 || G.teams.every(ts => ts.done)) endRound();
  },
  onAct(id, a) {
    const G = MV.G, av = MV.avatars.get(id); if (!av || G.inter > 0) return;
    const ts = G.teams[av.team];
    if (a.type === 'crate') {
      const i = a.i, c = G.crates[i];
      if (!c || c.cd > 0 || c.busy || G.carry[id] || G.pq[id] || ts.done) return;
      if (Math.hypot(av.x - (CRATES[i][0] * 16 + 8), av.y - (CRATES[i][1] * 16 + 12)) > 30) return;
      const q = MV.nextQ(); c.busy = id;
      MV.H.pq = MV.H.pq || {}; MV.H.pq[id] = q;
      G.pq[id] = {crate: i, q: MV.publicQ(q), t: Q_TIME, id: MV.uid()};
      MV.pushState();
    }
    if (a.type === 'ans' && G.pq[id]) answerCrate(id, a.i);
    if (a.type === 'place' && atBase(av) && !ts.done) {
      if (a.from === 'rack') { const k = ts.rack.indexOf(a.l); const s = ts.board.indexOf(null); if (k >= 0 && s >= 0) { ts.board[s] = ts.rack.splice(k, 1)[0]; } }
      if (a.from === 'board') { const l = ts.board[a.i]; if (l) { ts.board[a.i] = null; ts.rack.push(l); } }
      if (!av.bot) ts.edit = 5;
      checkWord(av.team); MV.pushState();
    }
  },

  botThink(av, dt) {
    const G = MV.G, ts = G.teams[av.team], b = av.bot, m = b.mem;
    if (G.inter > 0 || ts.done) return;
    if (G.pq[av.id]) return;
    if (G.carry[av.id]) { if (m.goal !== 'base') { m.goal = 'base'; const [bx, by] = BASES[av.team]; MV.botGo(av, bx + Math.floor(Math.random() * 3) - 1, by + 1); } return; }
    const need = MV.H.word.length - lettersHave(ts).length - Object.entries(G.carry).filter(([id]) => MV.avatars.get(id)?.team === av.team).length;
    if (need <= 0) {
      // susun kata di markas
      if (m.goal !== 'arrange') { m.goal = 'arrange'; const [bx, by] = BASES[av.team]; MV.botGo(av, bx + Math.floor(Math.random() * 3) - 1, by + 1); }
      const bots = MV.teamAvatars(av.team).filter(a => a.bot);
      if (bots[0] === av && atBase(av) && ts.edit <= 0) {
        m.arr = (m.arr || 0) + dt;
        if (m.arr > 2.6) { m.arr = 0; botArrange(av, ts); }
      }
      return;
    }
    // cari peti terdekat
    if (m.goal === 'crate' && m.ci !== undefined) {
      const c = G.crates[m.ci];
      if (c.cd > 0 || (c.busy && c.busy !== av.id)) { m.goal = null; }
      else if (MV.botIdle(av)) {
        m.think = (m.think || 2 + Math.random() * 3) - dt;
        if (m.think <= 0) { m.think = 0; c.busy = av.id; const q = MV.nextQ(); MV.H.pq = MV.H.pq || {}; MV.H.pq[av.id] = q; G.pq[av.id] = {crate: m.ci, q: MV.publicQ(q), t: 1, id: 'b'}; answerCrate(av.id, Math.random() < b.iq ? q.ans : (q.ans + 1 + Math.floor(Math.random() * 3)) % 4); m.goal = null; }
      }
      return;
    }
    let best = -1, bd = 1e9;
    G.crates.forEach((c, i) => { if (c.cd > 0 || c.busy) return; const d = Math.hypot(av.x - CRATES[i][0] * 16, av.y - CRATES[i][1] * 16) + Math.random() * 40; if (d < bd) { bd = d; best = i; } });
    if (best >= 0) { m.goal = 'crate'; m.ci = best; m.think = 2 + Math.random() * 3; MV.botGoNear(av, CRATES[best][0], CRATES[best][1]); }
  },

  onInteract() {
    const me = MV.me(), G = MV.G; if (!me || !G || G.phase !== 'play') return;
    if (atBase(me)) { openBoard(); return; }
    const ci = nearCrate(me);
    if (ci >= 0) {
      if (G.carry[me.id]) { MV.toast('🔤 Kamu sedang membawa huruf. Setor dulu ke markas!'); return; }
      if (G.crates[ci].cd > 0) { MV.toast('📦 Peti ini kosong, tunggu sebentar.'); return; }
      MV.act({type: 'crate', i: ci});
    }
  },
  clientTick() {
    const G = MV.G, me = MV.me(); if (!G || !G.teams || !me) return;
    const pq = G.pq[me.id];
    if (pq && MV._shownQ !== pq.id) {
      MV._shownQ = pq.id; MV._board = false;
      MV.quiz.open({tag: '📦 PETI HURUF', text: pq.q.text, opts: pq.q.opts, time: pq.t, note: 'Jawab benar untuk mendapat 1 balok huruf.', onPick: i => { MV.quiz.lock(); MV.act({type: 'ans', i}); }});
    }
    if (MV._board && MV.quiz.isOpen) renderBoard();
    if (MV._board && !MV.quiz.isOpen) MV._board = false;
    if (!MV.quiz.isOpen) {
      const ci = nearCrate(me);
      if (atBase(me)) MV.prompt('E · Papan kata kelompok', BASES[me.team][0] * 16 + 8, BASES[me.team][1] * 16 - 44);
      else if (ci >= 0) MV.prompt(G.carry[me.id] ? '🔤 Setor huruf ke markas dulu' : G.crates[ci].cd > 0 ? '⏳ Peti kosong' : 'E · Buka peti soal', CRATES[ci][0] * 16 + 8, CRATES[ci][1] * 16 - 6);
      else MV.prompt(null);
    } else MV.prompt(null);
  },
  onEvent(e) {
    if (e.type === 'pres' && e.id === MV.meId) {
      MV.quiz.reveal(e.ans, e.ok, e.ok ? (e.letter ? `✅ Benar! Kamu dapat huruf <b style="font-size:1.3rem">${e.letter}</b>. Bawa ke markas!` : '✅ Benar! Tapi huruf kelompokmu sudah lengkap — ayo susun katanya!') : `❌ Kurang tepat. Jawaban: <b>${'ABCD'[e.ans]}</b>.${e.why ? '<br>' + MV.esc(e.why) : ''}`, 2200);
    }
    if (e.type === 'roundEnd') MV.toast(`🧩 Kata ronde ${e.round}: ${e.word}`);
  },

  drawCarry() {},
  drawLabel(ctx, av, sx, sy) {
    const G = MV.G; const l = G && G.carry && G.carry[av.id]; if (!l) return;
    const S = MV.scale(), w = 12 * S * .8;
    ctx.drawImage(MV.img('kelompok/balok_huruf'), sx - w / 2, sy - w - 4, w, w);
    ctx.fillStyle = '#3b2a1a'; ctx.font = `bold ${Math.round(w * .62)}px "Pixelify Sans",monospace`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillText(l, sx, sy - w / 2 - 3); ctx.textBaseline = 'alphabetic';
  },
  entities(T) {
    const G = MV.G, out = [];
    CRATES.forEach(([x, y], i) => out.push({y: y * 16 + 14, d: () => {
      const c = G && G.crates ? G.crates[i] : {cd: 0};
      MV.ctx.globalAlpha = c.cd > 0 ? .3 : 1;
      MV.ctx.drawImage(MV.img('kelompok/peti_huruf'), x * 16, y * 16 + (c.cd > 0 ? 0 : Math.round(Math.sin(T * 3 + i))));
      MV.ctx.globalAlpha = 1;
    }}));
    BASES.slice(0, MV.cfg.teams).forEach(([x, y], t) => {
      out.push({y: (y - 2) * 16 + 15, d: () => MV.ctx.drawImage(MV.img('kelompok/markas_' + MV.TEAMS[t].key), x * 16 - 30, (y - 2) * 16 + 16 - 38)});
      out.push({y: (y - 2) * 16 + 16, d: () => {
        const c = MV.ctx; c.drawImage(MV.img('kelompok/papan_kata'), x * 16 - 2, (y - 2) * 16 + 16 - 34);
        const ts = G && G.teams ? G.teams[t] : null; if (!ts) return;
        const n = ts.board.length || 1, sw = Math.min(6, 62 / n);
        c.font = 'bold 5px "Pixelify Sans",monospace'; c.textAlign = 'center';
        for (let i = 0; i < ts.board.length; i++) {
          const bx = x * 16 + 2 + 31 - n * sw / 2 + i * sw, by = (y - 2) * 16 - 12;
          c.fillStyle = ts.board[i] ? (ts.done ? '#bbf7d0' : '#f5e2b8') : 'rgba(255,255,255,.15)'; c.fillRect(bx, by, sw - 1, 7);
          if (ts.board[i]) { c.fillStyle = '#3b2a1a'; c.fillText(ts.board[i], bx + (sw - 1) / 2, by + 5.5); }
        }
        c.fillStyle = MV.TEAMS[t].color; c.font = 'bold 5px Nunito,sans-serif';
        c.fillText(`${MV.TEAMS[t].name} · rak: ${ts.rack.length}`, x * 16 + 33, (y - 2) * 16 - 1);
      }});
    });
    return out;
  },
  drawMinimap(m, k) {
    const G = MV.G; if (!G || !G.crates) return;
    CRATES.forEach(([x, y], i) => { if (G.crates[i].cd <= 0) { m.fillStyle = '#fde047'; m.fillRect(x * k, y * k, k, k); } });
    BASES.slice(0, MV.cfg.teams).forEach(([x, y], t) => { m.fillStyle = MV.TEAMS[t].color; m.fillRect(x * k - k, y * k - k, k * 3, k * 3); });
  },
  hud() {
    const G = MV.G; if (!G.teams) return;
    MV.setTimer(G.inter > 0 ? 0 : G.time);
    const mt = MV.myTeam(), ts = G.teams[mt];
    const have = ts ? lettersHave(ts).length : 0;
    MV.setInfo(`<span>Ronde ${G.round}/${ROUNDS}</span><span style="color:#93c5fd">💡 ${MV.esc(G.clue)}</span>` + (ts ? `<span>🔤 ${have}/${G.len}${ts.done ? ' ✅' : ''}</span>` : ''));
    MV.setBoard(G.teams.map((o, t) => ({team: t, score: o.score, sub: o.done ? '✅ selesai' : `${lettersHave(o).length}/${G.len} huruf`})).sort((a, b) => b.score - a.score));
  }
});

/* ---------- papan kata (UI) ---------- */
function openBoard() {
  MV._board = true; MV._boardSig = '';
  MV.quiz.open({tag: '🧩 PAPAN KATA KELOMPOK', text: 'Susun huruf menjadi kata rahasia', opts: [], canClose: true, note: ''});
  renderBoard();
}
function renderBoard() {
  const G = MV.G, me = MV.me(); const ts = G.teams[me.team];
  const sig = JSON.stringify([ts.rack, ts.board, ts.done, G.clue]);
  if (sig === MV._boardSig) return; MV._boardSig = sig;
  const box = document.querySelector('#quizRoot .opts'); if (!box) return;
  box.innerHTML = `
    <div class="qhint">💡 Petunjuk: ${MV.esc(G.clue)} (${G.len} huruf)</div>
    <div style="font-size:.8rem;color:#94a3b8;font-weight:800">PAPAN (klik huruf untuk mengembalikan ke rak)</div>
    <div class="slots">${ts.board.map((l, i) => `<button class="slot ${l ? '' : 'empty'} ${ts.done ? 'ok' : ''}" data-b="${i}">${l || (i + 1)}</button>`).join('')}</div>
    <div style="font-size:.8rem;color:#94a3b8;font-weight:800">RAK HURUF (klik untuk memasang ke kotak kosong pertama)</div>
    <div class="slots">${ts.rack.length ? ts.rack.map(l => `<button class="slot" data-r="${l}">${l}</button>`).join('') : '<span style="color:#64748b">Belum ada huruf. Ambil dari peti soal!</span>'}</div>
    ${ts.done ? '<div class="fb ok">✅ Kata benar! Tunggu ronde berikutnya.</div>' : ''}`;
  box.querySelectorAll('[data-b]').forEach(b => b.onclick = () => MV.act({type: 'place', from: 'board', i: +b.dataset.b}));
  box.querySelectorAll('[data-r]').forEach(b => b.onclick = () => MV.act({type: 'place', from: 'rack', l: b.dataset.r}));
}

/* ---------- host ---------- */
function nextRound() {
  const G = MV.G;
  const used = MV.H.used = MV.H.used || [];
  const pool = WORDS.filter(w => !used.includes(w.kata) && w.kata.length <= Math.max(9, MV.cfg.teamSize * 2 + 2));
  const w = MV.pick(pool.length ? pool : WORDS); used.push(w.kata);
  MV.H.word = w.kata;
  G.round++; G.time = ROUND_TIME; G.clue = w.petunjuk; G.len = w.kata.length; G.carry = {}; G.pq = {};
  G.crates.forEach(c => { c.cd = 0; c.busy = null; });
  G.teams.forEach(ts => { ts.rack = []; ts.board = Array(w.kata.length).fill(null); ts.done = false; ts.doneAt = 0; });
  MV.emit({type: 'toast', text: `🧩 Ronde ${G.round}: kumpulkan ${w.kata.length} huruf! Petunjuk: ${w.petunjuk}`});
  MV.pushState();
}
function answerCrate(id, i) {
  const G = MV.G, p = G.pq[id], q = MV.H.pq[id]; if (!p || !q) return;
  const av = MV.avatars.get(id); const c = G.crates[p.crate];
  const ok = i === q.ans; let letter = null;
  MV.stat(id, ok, ok ? null : {q: q.text, a: q.opts[q.ans], why: q.why});
  if (ok && av) {
    const ts = G.teams[av.team];
    const need = MV.H.word.split('');
    lettersHave(ts).concat(Object.entries(G.carry).filter(([cid]) => MV.avatars.get(cid)?.team === av.team).map(e => e[1])).forEach(l => { const k = need.indexOf(l); if (k >= 0) need.splice(k, 1); });
    if (need.length) { letter = MV.pick(need); G.carry[id] = letter; }
  }
  c.busy = null; c.cd = CRATE_CD;
  delete G.pq[id]; delete MV.H.pq[id];
  MV.emit({type: 'pres', id, ok, ans: q.ans, why: q.why, letter});
  if (av) MV.emit({type: 'fx', team: av.team, x: av.x, y: av.y - 20, n: ok ? 14 : 6, cols: ok ? ['#fde68a', '#4ade80'] : ['#f87171'], text: ok ? (letter || '✓') : '✗'});
  MV.pushState();
}
function botArrange(av, ts) {
  const w = MV.H.word;
  for (let i = 0; i < w.length; i++) {
    if (ts.board[i] === w[i]) continue;
    if (ts.board[i]) MV.game.onAct(av.id, {type: 'place', from: 'board', i});
    else if (ts.rack.includes(w[i])) MV.game.onAct(av.id, {type: 'place', from: 'rack', l: w[i]});
    return;
  }
}
function checkWord(t) {
  const G = MV.G, ts = G.teams[t];
  if (ts.done || ts.board.includes(null)) return;
  if (ts.board.join('') === MV.H.word) {
    ts.done = true; ts.doneAt = ROUND_TIME - G.time;
    const rank = G.teams.filter(o => o.done).length;
    const pts = 300 + (rank === 1 ? 200 : rank === 2 ? 100 : 0) + Math.round(G.time);
    ts.score += pts;
    const [bx, by] = BASES[t];
    MV.emit({type: 'fx', x: bx * 16 + 8, y: (by - 3) * 16, n: 40, text: '+' + pts, sfx: 'win', team: t});
    MV.emit({type: 'toast', text: `🧩 Kelompok ${MV.TEAMS[t].name} berhasil menyusun kata! (peringkat ${rank})`});
  }
}
function endRound() {
  const G = MV.G; if (G.inter > 0) return;
  MV.emit({type: 'roundEnd', round: G.round, word: MV.H.word});
  G.inter = 5; G.pq = {}; MV.pushState();
}
function finish() {
  const G = MV.G; if (G.phase === 'end') return;
  const teams = G.teams.map((o, t) => ({team: t, score: o.score, vals: []})).sort((a, b) => b.score - a.score);
  MV.finish({title: 'Kepingan Kata Selesai!', teams});
}
</script>

<!-- Host Leaderboard & Controls -->
@include('game.partials.host-game-controls')
</body>
</html>
