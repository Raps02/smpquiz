@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'KELAS1');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Arena Zona Kelompok';
    $teamCount = (int) ($room->team_count ?? request('teams', 4));
    $teamSize = (int) ($room->team_size ?? request('size', 5));
    $currentUser = auth()->user();
    $pName = $playerName ?? ($currentUser->name ?? 'Pemain');
    // Status host ditentukan controller (pemilik sesi / admin). Parameter URL `?host=1` tidak lagi dipercaya.
    $isHost = ! empty($isHost);
    // Mode demo hanya untuk PIN DEMO99; parameter URL (mode/team/bots) tidak berlaku di sesi asli.
    $isDemo = (bool) ($isDemo ?? (($roomCode ?? '') === 'DEMO99'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>🚩 Arena Zona Kelompok - {{ $roomTitle }} | QuizMaster</title>
@include('partials.prevent-back-cache')
<link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@500;700&family=Nunito:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('asset-kelompok-games/shared/style.css') }}?v={{ @filemtime(public_path('asset-kelompok-games/shared/style.css')) }}">
@include('partials.broadcasting-config')
@vite(['resources/js/app.js'])
<script>
  window.MV_CONFIG = {
    mode: "{{ $isDemo ? 'demo' : 'reverb' }}",
    room: "{{ $roomCode }}",
    // Sub-Room aktif: channel realtime khusus arena (mis. ".a2"), ditentukan server.
    arenaSuffix: "{{ $arenaChannelSuffix ?? '' }}",
    arena: {{ (int) ($viewArena ?? 0) }},
    host: {{ $isHost ? 'true' : 'false' }},
    userId: {{ $currentUser->id ?? (session('participant_id') ?? 0) }},
    name: "{{ $pName }}",
    char: "{{ request('char', '') }}",
    team: {{ $isDemo ? (int) request('team', ($player->team ?? 0)) : (int) ($player->team ?? 0) }},
    teams: {{ $teamCount }},
    teamSize: {{ $teamSize }},
    bots: {{ $isDemo && request('bots') !== '0' ? 'true' : 'false' }},
    assetBase: "{{ asset('asset-kelompok-games/assets') }}/",
    lobbyUrl: "{{ route('game.leave', ['room_code' => $roomCode ?: 'DEMO99']) }}",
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
          body: JSON.stringify(Object.assign({ room: "{{ $roomCode }}", arena: {{ (int) ($viewArena ?? 0) }} }, hasil))
        }).catch(err => console.log('Save result skipped:', err));
      }
    }
  };
</script>
</head>
<body class="{{ !empty($isHost) ? 'has-host-hud' : '' }}" style="background-color: #0b1220; color: #f8fafc;">
<script src="{{ asset('js/net-smooth.js') }}?v={{ @filemtime(public_path('js/net-smooth.js')) }}"></script>
<script src="{{ asset('asset-kelompok-games/shared/engine.js') }}?v={{ @filemtime(public_path('asset-kelompok-games/shared/engine.js')) }}"></script>
<script>
/* =========================================================
   ARENA ZONA KELOMPOK
   Soal muncul di papan. Semua anggota lari ke zona A/B/C/D.
   Skor tim = % anggota di zona benar × 100, bonus +100 kalau 100% kompak.
   ========================================================= */
const TOTAL_Q = (window.MV_CONFIG && Array.isArray(window.MV_CONFIG.questions) && window.MV_CONFIG.questions.length > 0) ? window.MV_CONFIG.questions.length : 10;
const ASK_TIME = 16, REVEAL_TIME = 5;
const Z = {A: [4, 4, 10, 8], B: [25, 4, 31, 8], C: [4, 12, 10, 16], D: [25, 12, 31, 16]};
const ZK = ['A', 'B', 'C', 'D'];
const ZCOL = ['#ef4444', '#3b82f6', '#22c55e', '#eab308'];

function zoneOf(av) {
  if (!av || typeof av.x !== 'number' || typeof av.y !== 'number') return -1;
  for (let i = 0; i < 4; i++) { 
    const coords = Z[ZK[i]]; 
    if (coords && MV.inRect(av, coords[0], coords[1], coords[2], coords[3])) return i; 
  }
  return -1;
}

MV.start({
  id: 'arena', title: 'Arena Zona Kelompok',
  assets: ['kelompok/zona_a', 'kelompok/zona_b', 'kelompok/zona_c', 'kelompok/zona_d', 'kelompok/papan_a', 'kelompok/papan_b', 'kelompok/papan_c', 'kelompok/papan_d'],
  quickChats: ['🅰️ Ayo zona A!', '🅱️ Ayo zona B!', '©️ Ayo zona C!', '🇩 Ayo zona D!'],

  buildWorld() {
    const m = MV.mapBuilder(36, 21, '.').border();
    m.rect(2, 2, 33, 18, 'p');
    ZK.forEach((k, i) => { const [x0, y0, x1, y1] = Z[k]; m.rect(x0, y0, x1, y1, String(i + 1)); });
    m.set(18, 11, 'o');
    [[13, 3], [22, 3], [13, 17], [22, 17]].forEach(([x, y]) => m.set(x, y, 'l'));
    [[15, 17], [20, 17]].forEach(([x, y]) => m.set(x, y, 'b'));
    [[1, 1], [34, 1], [1, 19], [34, 19]].forEach(([x, y]) => m.set(x, y, '#'));
    for (let x = 3; x < 33; x += 6) { m.set(x, 1, 'T'); m.set(x + 3, 19, 'R'); }
    for (let y = 4; y < 18; y += 5) { m.set(1, y, 'h'); m.set(34, y, 'h'); }
    MV.buildWorld(m.rows(), {seed: 7, markerGround: {'1': 'kelompok/zona_a', '2': 'kelompok/zona_b', '3': 'kelompok/zona_c', '4': 'kelompok/zona_d'}});
  },
  spawn(team, slot) {
    const cols = [[13, 6], [22, 6], [13, 14], [22, 14], [15, 9], [20, 9]];
    const [bx, by] = cols[team % cols.length];
    return [bx + (slot % 3) - 1, by + Math.floor(slot / 3)];
  },

  initState() {
    return {qi: 0, step: 'wait', t: 0, q: null, ans: -1, scores: Array(MV.cfg.teams).fill(0), res: null, zc: []};
  },
  onStart() { nextQuestion(); },
  endNow() { finish(); },

  hostTick(dt) {
    const G = MV.G;
    G.t -= dt;
    // hitung sebaran anggota per tim di tiap zona
    const zc = Array.from({length: MV.cfg.teams}, () => [0, 0, 0, 0]);
    for (const av of MV.avatars.values()) { const z = zoneOf(av); if (z >= 0 && zc[av.team]) zc[av.team][z]++; }
    G.zc = zc;
    if (G.step === 'ask' && G.t <= 0) reveal();
    else if (G.step === 'reveal' && G.t <= 0) { if (G.qi >= TOTAL_Q) finish(); else nextQuestion(); }
  },

  botThink(av, dt) {
    const G = MV.G, b = av.bot, mem = b.mem;
    if (G.step !== 'ask') { if (G.step === 'reveal' && mem.qi !== G.qi) { mem.qi = G.qi; } return; }
    if (mem.forQ !== G.qi) {   // soal baru
      mem.forQ = G.qi; mem.choice = null; mem.think = 1.5 + Math.random() * 4;
      mem.sure = Math.random() < b.iq; mem.follow = 0;
    }
    mem.think -= dt;
    if (mem.think > 0) return;
    if (mem.choice === null) {
      mem.choice = mem.sure ? MV.H.ans : Math.floor(Math.random() * 4);
      if (mem.sure && Math.random() < .35) MV.botSay(av, `💡 Aku yakin ${ZK[mem.choice]}!`);
      goZone(av, mem.choice);
    }
    // ikut mayoritas tim kalau tidak yakin
    mem.follow -= dt;
    if (mem.follow <= 0) {
      mem.follow = 2 + Math.random() * 2;
      const counts = G.zc[av.team] || [0, 0, 0, 0];
      let best = 0; for (let i = 1; i < 4; i++) if (counts[i] > counts[best]) best = i;
      if (!mem.sure && counts[best] >= 2 && best !== mem.choice && Math.random() < .6) { mem.choice = best; goZone(av, best); }
    }
  },
  onChat(av, text) {
    const m = text.match(/zona ([A-D])/i); if (!m) return;
    const zi = ZK.indexOf(m[1].toUpperCase());
    MV.teamAvatars(av.team).forEach(b => {
      if (!b.bot || b === av) return;
      const mem = b.bot.mem;
      const trust = mem.sure ? .25 : .8;
      if (Math.random() < trust && MV.G.step === 'ask') { mem.choice = zi; mem.think = 0; b.bot.wait = .3 + Math.random() * .8; goZone(b, zi); if (Math.random() < .4) MV.botSay(b, '👍 Oke!'); }
    });
  },

  drawGround(ctx, T) {
    const G = MV.G; if (!G) return;
    const mt = MV.myTeam();
    ZK.forEach((k, i) => {
      const coords = Z[k] || [0, 0, 0, 0];
      const [x0, y0, x1, y1] = coords;
      const X = x0 * 16, Y = y0 * 16, W = (x1 - x0 + 1) * 16, H = (y1 - y0 + 1) * 16;
      const correct = G.step === 'reveal' && G.ans === i;
      ctx.lineWidth = 2;
      ctx.strokeStyle = correct ? `rgba(255,255,255,${.6 + .4 * Math.sin(T * 8)})` : 'rgba(255,255,255,.55)';
      ctx.strokeRect(X + 1, Y + 1, W - 2, H - 2);
      if (G.step === 'reveal' && !correct) { ctx.fillStyle = 'rgba(15,23,42,.45)'; ctx.fillRect(X, Y, W, H); }
      ctx.fillStyle = 'rgba(255,255,255,.22)'; ctx.font = 'bold 40px "Pixelify Sans",monospace'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
      ctx.fillText(k, X + W / 2, Y + H / 2 + 2);
      ctx.textBaseline = 'alphabetic';
      if (G.q && Array.isArray(G.q.opts)) {
        ctx.font = 'bold 7px Nunito, sans-serif'; ctx.fillStyle = '#fff';
        const txt = String(G.q.opts[i] || '');
        ctx.fillText(txt.length > 22 ? txt.slice(0, 21) + '…' : txt, X + W / 2, Y + H - 5);
      }
      if (mt >= 0 && G.zc && G.zc[mt] && G.zc[mt][i] && MV.TEAMS && MV.TEAMS[mt]) {
        ctx.fillStyle = MV.TEAMS[mt].color; MV.roundRect(ctx, X + 3, Y + 3, 22, 10, 4); ctx.fill();
        ctx.fillStyle = '#fff'; ctx.font = 'bold 7px Nunito, sans-serif'; ctx.textAlign = 'left'; ctx.fillText('👥' + G.zc[mt][i], X + 5, Y + 11); ctx.textAlign = 'center';
      }
    });
  },
  entities() {
    return ZK.map((k, i) => { 
      const coords = Z[k] || [0, 0, 0, 0];
      const [x0, y0, x1, y1] = coords; 
      const cx = (x0 + x1 + 1) * 8; 
      return {y: y0 * 16, d: () => {
        const im = MV.img('kelompok/papan_' + k.toLowerCase());
        if (im) MV.ctx.drawImage(im, cx - 9, y0 * 16 - 20);
      }}; 
    });
  },

  hud() {
    const G = MV.G, mt = MV.myTeam();
    if (!G) return;
    MV.setTimer(G.step === 'ask' ? Math.max(0, G.t) : 0);
    MV.setInfo(`<span>Soal ${Math.min(G.qi || 1, TOTAL_Q)}/${TOTAL_Q}</span>`);
    if (Array.isArray(G.scores)) {
      MV.setBoard(G.scores.map((s, t) => ({team: t, score: s, sub: (G.res && G.res[t]) ? `${G.res[t].n}/${G.res[t].size} benar` : ''})).sort((a, b) => b.score - a.score));
    }
    if (G.phase !== 'play' || !G.q) { MV.banner(null); return; }
    const pct = Math.max(0, (G.t / ASK_TIME) * 100);
    const safeAns = Math.max(0, Math.min(3, parseInt(G.ans, 10) || 0));
    const opts = Array.isArray(G.q.opts) ? G.q.opts.slice(0, 4) : [];
    if (G.step === 'ask') {
      MV.banner(`<div class="bt"><span>SOAL ${G.qi}/${TOTAL_Q} · lari ke zona jawaban bersama kelompokmu!</span><span>⏱ ${Math.ceil(G.t)}</span></div>
        <div class="bq">${MV.esc(G.q.text || '')}</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px 14px;margin-top:8px;font-weight:700;font-size:.9rem">${opts.map((o, i) => `<span><b style="color:${ZCOL[i] || '#fff'}">${ZK[i] || ''}.</b> ${MV.esc(o || '')}</span>`).join('')}</div>
        <div class="bbar"><div style="width:${pct}%"></div></div>`);
    } else if (G.step === 'reveal') {
      const r = (G.res && mt >= 0) ? G.res[mt] : null;
      const ansTxt = opts[safeAns] || opts[0] || '';
      MV.banner(`<div class="bt"><span>JAWABAN</span><span>soal berikutnya ${Math.ceil(G.t)}…</span></div>
        <div class="bq">✅ ${ZK[safeAns] || 'A'}. ${MV.esc(ansTxt)}</div>
        ${G.why ? `<div style="color:#bfdbfe;font-weight:700;margin-top:4px">${MV.esc(G.why)}</div>` : ''}
        ${r && !MV.spectator ? `<div style="margin-top:8px;font-weight:800;color:${r.n === r.size ? '#4ade80' : '#fde68a'}">Kelompokmu: ${r.n}/${r.size} anggota di zona benar → +${r.pts}${r.n === r.size ? ' (KOMPAK! bonus +100)' : ''}</div>` : ''}`);
    }
  },
  onEvent(e) {
    if (e.type === 'newq') { MV.sfx && MV.sfx.pop && MV.sfx.pop(); }
  }
});

function goZone(av, i) {
  if (!av) return;
  const zi = Math.max(0, Math.min(3, parseInt(i, 10) || 0));
  const coords = Z[ZK[zi]] || Z.A;
  const [x0, y0, x1, y1] = coords;
  const tx = x0 + 1 + Math.floor(Math.random() * (x1 - x0 - 1)), ty = y0 + 1 + Math.floor(Math.random() * (y1 - y0 - 1));
  MV.botGo(av, tx, ty);
}
function nextQuestion() {
  const G = MV.G;
  if (!G) return;
  const q = MV.nextQ();
  if (!q) return;
  const safeAns = Math.max(0, Math.min(3, parseInt(q.ans, 10) || 0));
  q.ans = safeAns;
  G.qi++; G.step = 'ask'; G.t = ASK_TIME; G.q = MV.publicQ(q); G.ans = -1; MV.H.ans = safeAns; MV.H.q = q; G.res = null; G.why = q.why || '';
  MV.pushState(); MV.emit({type: 'newq'});
}
function reveal() {
  const G = MV.G;
  if (!G) return;
  const q = MV.H.q || (G.q ? { ...G.q, ans: 0 } : null);
  if (!q) return;
  const safeAns = Math.max(0, Math.min(3, parseInt(q.ans !== undefined ? q.ans : (MV.H.ans !== undefined ? MV.H.ans : 0), 10) || 0));
  G.step = 'reveal'; G.t = REVEAL_TIME; G.ans = safeAns; G.why = q.why || '';
  G.res = [];
  for (let t = 0; t < MV.cfg.teams; t++) {
    const mem = MV.teamAvatars(t);
    let n = 0;
    mem.forEach(av => {
      const z = zoneOf(av), ok = z === safeAns;
      if (ok) n++;
      const optChosen = (z >= 0 && q.opts && q.opts[z]) ? q.opts[z] : 'Di luar zona';
      const optCorrect = (q.opts && q.opts[safeAns]) ? q.opts[safeAns] : (ZK[safeAns] || 'A');
      MV.stat(av.id, ok, {q: q.text || '', a: optCorrect, chosen: optChosen, why: q.why || ''});
    });
    const size = mem.length || 1;
    const pts = Math.round(n / size * 100) + (n === size && n > 0 ? 100 : 0);
    G.scores[t] = (G.scores[t] || 0) + pts;
    G.res.push({n, size, pts});
  }
  const coords = Z[ZK[safeAns]] || Z.A;
  const [x0, y0, x1, y1] = coords;
  MV.emit({type: 'fx', x: (x0 + x1 + 1) * 8, y: (y0 + y1 + 1) * 8, n: 40, cols: ['#fbbf24', '#4ade80', '#fff'], sfx: 'good'});
  MV.pushState();
}
function finish() {
  const G = MV.G;
  if (!G) return;
  const teams = (G.scores || []).map((s, t) => ({team: t, score: s, vals: [G.res ? '' : '']})).sort((a, b) => b.score - a.score);
  teams.forEach(t => t.vals = []);
  MV.finish({title: 'Arena Selesai!', teams});
}
</script>

<!-- Host Leaderboard & Controls -->
@include('game.partials.host-game-controls')
@include('game.partials.hud-kelompok-engine')
@include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost])
</body>
</html>
