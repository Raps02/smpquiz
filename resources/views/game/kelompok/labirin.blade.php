@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'KELAS1');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Labirin Kelompok';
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
<title>🧩 Labirin Kelompok - {{ $roomTitle }} | QuizMaster</title>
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
   LABIRIN KELOMPOK (escape room)
   - Tiap kelompok berada di salinan labirin yang sama (balapan).
   - Gerbang #k baru SIAP kalau 2 tombol injak #k diinjak BERSAMAAN.
   - Lalu kelompok rapat: tiap anggota hanya melihat sebagian pilihan
     jawaban, semua memilih (voting). Jawaban dikunci kalau semua kompak
     atau waktu habis (suara terbanyak).
   - Menang: semua anggota sampai FINISH paling cepat.
   ========================================================= */
const qCount = (window.MV_CONFIG && Array.isArray(window.MV_CONFIG.questions) && window.MV_CONFIG.questions.length > 0) ? window.MV_CONFIG.questions.length : 4;
const CW = Math.max(11, 7 + Math.ceil(qCount * 0.8)), CH = Math.max(7, 5 + Math.ceil(qCount * 0.5)), N_GATES = qCount, TIME = Math.max(420, qCount * 60), QUIZ_TIME = 35, COOLDOWN = 8;
let L = null;   // data labirin (sama di semua klien karena seed sama)
let focusTeam = 0;

function genMaze(seed) {
  const rand = MV.rng(seed);
  const W = CW * 2 + 1, H = CH * 2 + 1;
  const g = Array.from({length: H}, () => Array(W).fill(1));
  const seen = Array.from({length: CH}, () => Array(CW).fill(false));
  const st = [[0, 0]]; seen[0][0] = true; g[1][1] = 0;
  while (st.length) {
    const [cx, cy] = st[st.length - 1];
    const nb = [[1,0],[-1,0],[0,1],[0,-1]].map(([dx, dy]) => [cx + dx, cy + dy, dx, dy]).filter(([x, y]) => x >= 0 && y >= 0 && x < CW && y < CH && !seen[y][x]);
    if (!nb.length) { st.pop(); continue; }
    const [nx, ny, dx, dy] = nb[Math.floor(rand() * nb.length)];
    seen[ny][nx] = true; g[cy * 2 + 1 + dy][cx * 2 + 1 + dx] = 0; g[ny * 2 + 1][nx * 2 + 1] = 0; st.push([nx, ny]);
  }
  return {g, W, H};
}
function bfsGrid(g, W, H, sx, sy, pass) {
  const dist = Array.from({length: H}, () => Array(W).fill(-1)), prev = Array.from({length: H}, () => Array(W).fill(null));
  const q = [[sx, sy]]; dist[sy][sx] = 0; let h = 0;
  while (h < q.length) { const [x, y] = q[h++]; for (const [dx, dy] of [[1,0],[-1,0],[0,1],[0,-1]]) { const nx = x + dx, ny = y + dy; if (nx < 0 || ny < 0 || nx >= W || ny >= H || dist[ny][nx] >= 0 || !pass(nx, ny)) continue; dist[ny][nx] = dist[y][x] + 1; prev[ny][nx] = [x, y]; q.push([nx, ny]); } }
  return {dist, prev};
}
function buildLayout(seed) {
  const {g, W, H} = genMaze(seed);
  const free = (x, y) => g[y][x] === 0;
  const {dist, prev} = bfsGrid(g, W, H, 1, 1, free);
  let ex = 1, ey = 1, md = 0;
  for (let y = 1; y < H; y += 2) for (let x = 1; x < W; x += 2) if (dist[y][x] > md) { md = dist[y][x]; ex = x; ey = y; }
  const path = []; let c = [ex, ey]; while (c) { path.push(c); c = prev[c[1]][c[0]]; } path.reverse();
  const onPath = new Set(path.map(p => p + ''));
  const conns = path.map((p, i) => ({p, i})).filter(({p}) => (p[0] % 2 === 0) !== (p[1] % 2 === 0));
  const gates = [];
  for (let k = 0; k < N_GATES; k++) {
    const target = Math.floor((k + 1) / (N_GATES + 1) * path.length);
    let best = null, bd = 1e9;
    for (const cc of conns) { if (cc.i < 2 || cc.i > path.length - 2 || gates.some(o => Math.abs(o.pi - cc.i) < 2)) continue; const d = Math.abs(cc.i - target); if (d < bd) { bd = d; best = cc; } }
    if (best) gates.push({x: best.p[0], y: best.p[1], pi: best.i, o: best.p[0] % 2 === 1 ? 'h' : 'v'});
  }
  gates.sort((a, b) => a.pi - b.pi);
  // tombol injak: 2 per gerbang, di area yang bisa dicapai sebelum gerbang itu
  const used = new Set(['1,1', ex + ',' + ey]);
  gates.forEach((gt, k) => {
    const locked = new Set(gates.slice(k).map(o => o.x + ',' + o.y));
    const reach = bfsGrid(g, W, H, 1, 1, (x, y) => free(x, y) && !locked.has(x + ',' + y));
    const fromGate = bfsGrid(g, W, H, gt.x, gt.y, (x, y) => free(x, y) && !locked.has(x + ',' + y) || (x === gt.x && y === gt.y));
    const cand = [];
    for (let y = 1; y < H; y += 2) for (let x = 1; x < W; x += 2) {
      if (reach.dist[y][x] < 0 || used.has(x + ',' + y)) continue;
      const d = fromGate.dist[y][x]; if (d < 2) continue;
      cand.push({x, y, d, off: onPath.has(x + ',' + y) ? 1 : 0});
    }
    cand.sort((a, b) => a.off - b.off || a.d - b.d);
    const p1 = cand[0] || {x: 1, y: 1};
    const p2 = cand.find(cc => cc !== p1 && Math.abs(cc.x - p1.x) + Math.abs(cc.y - p1.y) >= 3) || cand[1] || p1;
    gt.plates = [p1, p2].filter(Boolean).map(p => [p.x, p.y]);
    gt.plates.forEach(p => used.add(p + ''));
  });
  return {g, W, H, ex, ey, path, gates};
}

MV.start({
  id: 'labirin', title: 'Labirin Kelompok',
  assets: ['objek/gerbang_h_tutup', 'objek/gerbang_h_buka', 'objek/gerbang_v_tutup', 'objek/gerbang_v_buka', 'objek/finish_1', 'objek/finish_2', 'kelompok/tombol_injak_mati', 'kelompok/tombol_injak_nyala'],
  quickChats: ['🟢 Aku di tombol!', '🚪 Kumpul di gerbang!', '🏁 Ke finish!'],

  buildWorld() {
    const seed = +(new URLSearchParams(location.search).get('seed') || (MV.cfg.mode === 'demo' ? Math.floor(Math.random() * 1e6) : 4242));
    L = buildLayout(seed); L.seed = seed;
    const rows = L.g.map((r, y) => r.map((v, x) => v ? '#' : (x === 1 && y === 1 ? 'S' : 'g')).join(''));
    MV.buildWorld(rows, {seed, markerGround: {S: 'tiles/lantai_start'}});
  },
  spawn(team, slot) { const p = L.path[Math.min(slot, 3)]; return [p[0], p[1]]; },
  solidAt(tx, ty, av) {
    const G = MV.G; if (!G || !G.teams) return false;
    const t = av ? av.team : focusTeam;
    const ts = G.teams[t]; if (!ts) return false;
    for (let k = ts.gate; k < L.gates.length; k++) if (L.gates[k].x === tx && L.gates[k].y === ty) return true;
    return false;
  },

  initState() {
    return {seed: L.seed, time: TIME, teams: Array.from({length: MV.cfg.teams}, () => ({gate: 0, ready: false, press: [0, 0], quiz: null, cool: 0, done: false, doneAt: 0, score: 0}))};
  },
  onStart() { MV.emit({type: 'toast', text: '🟢 Injak 2 tombol bernomor sama BERSAMAAN untuk menyiapkan gerbang!'}); },
  endNow() { finish(); },

  hostTick(dt) {
    const G = MV.G;
    G.time -= dt;
    G.teams.forEach((ts, t) => {
      if (ts.done) return;
      const mem = MV.teamAvatars(t);
      if (ts.cool > 0) ts.cool -= dt;
      if (ts.gate < L.gates.length) {
        const gt = L.gates[ts.gate];
        ts.press = gt.plates.map(([px, py]) => mem.some(a => { const [x, y] = MV.tileOf(a.x, a.y); return x === px && y === py; }) ? 1 : 0);
        if (!ts.ready && ts.press.every(Boolean)) {
          ts.ready = true; MV.pushState();
          MV.emit({type: 'toast', team: t, text: `✅ Gerbang #${ts.gate + 1} siap! Kumpul di gerbang lalu tekan E untuk rapat soal.`});
          MV.emit({type: 'sfx', team: t, s: 'open'});
        }
        if (ts.quiz) {
          ts.quiz.t -= dt;
          const votes = Object.values(ts.quiz.votes);
          const allSame = votes.length >= mem.length && votes.every(v => v === votes[0]);
          if (allSame || ts.quiz.t <= 0) resolveQuiz(t);
        }
      } else {
        // semua gerbang terbuka → semua anggota harus sampai finish
        const ex = L.ex * 16 + 8, ey = L.ey * 16 + 12;
        if (mem.length && mem.every(a => (a.x - ex) ** 2 + (a.y - ey) ** 2 < 24 * 24)) {
          ts.done = true; ts.doneAt = TIME - G.time;
          const rank = G.teams.filter(o => o.done).length;
          ts.score += 300 + Math.max(0, Math.round(G.time)) + (rank === 1 ? 200 : 0);
          MV.emit({type: 'toast', text: `🏁 Kelompok ${MV.TEAMS[t].name} keluar dari labirin! (peringkat ${rank})`});
          MV.emit({type: 'fx', x: ex, y: ey - 10, n: 40, text: 'FINISH!', sfx: 'win', team: t});
          MV.pushState();
        }
      }
    });
    if (G.time <= 0 || G.teams.every(o => o.done)) finish();
  },
  onAct(id, a) {
    const av = MV.avatars.get(id); if (!av) return;
    const ts = MV.G.teams[av.team]; if (!ts || ts.done) return;
    if (a.type === 'startQuiz') startQuiz(av.team, id);
    if (a.type === 'vote' && ts.quiz) { ts.quiz.votes[id] = a.i; MV.pushState(); }
  },

  botThink(av, dt) {
    const G = MV.G, ts = G.teams[av.team], b = av.bot, m = b.mem;
    if (ts.done) return;
    const mem = MV.teamAvatars(av.team).sort((x, y) => (x.slot ?? 0) - (y.slot ?? 0));
    const go = (key, fn) => { if (m.goal !== key || (MV.botIdle(av) && m.retry <= 0)) { m.goal = key; m.retry = 1.5; fn(); } m.retry -= dt; };
    if (ts.quiz) {
      if (ts.quiz.votes[av.id] !== undefined && m.voteFor === ts.quiz.id) {
        // ubah suara mengikuti teman kalau ragu
        if (!m.sure) { const human = mem.find(x => !x.bot && ts.quiz.votes[x.id] !== undefined); if (human && ts.quiz.votes[human.id] !== ts.quiz.votes[av.id] && Math.random() < dt * .8) { ts.quiz.votes[av.id] = ts.quiz.votes[human.id]; MV.pushState(); } }
        return;
      }
      if (m.voteFor !== ts.quiz.id) { m.voteFor = ts.quiz.id; m.delay = 2 + Math.random() * 5; m.sure = Math.random() < b.iq; m.voted = false; }
      m.delay -= dt; if (m.delay > 0) return;
      const votes = Object.values(ts.quiz.votes);
      let pick = m.sure ? MV.H.ans[av.team] : (votes.length ? mode(votes) : Math.floor(Math.random() * 4));
      ts.quiz.votes[av.id] = pick; MV.pushState();
      if (m.sure && Math.random() < .4) MV.botSay(av, `💡 Jawabannya ${'ABCD'[pick]}!`);
      return;
    }
    if (ts.gate >= L.gates.length) { go('exit', () => MV.botGo(av, L.ex, L.ey)); return; }
    const gt = L.gates[ts.gate];
    if (!ts.ready) {
      // bagi tugas: 2 bot ke tombol (kalau belum diinjak manusia), sisanya ke gerbang
      const humans = mem.filter(x => !x.bot);
      const humanOn = gt.plates.map(([px, py]) => humans.some(h => { const [x, y] = MV.tileOf(h.x, h.y); return x === px && y === py; }));
      const bots = mem.filter(x => x.bot);
      const need = gt.plates.map((p, i) => humanOn[i] ? null : p).filter(Boolean);
      const idx = bots.indexOf(av);
      if (idx < need.length) { const [px, py] = need[idx]; go('plate' + px + ',' + py, () => MV.botGo(av, px, py)); }
      else go('gate' + ts.gate, () => MV.botGoNear(av, gt.x, gt.y));
      return;
    }
    // siap: semua ke gerbang, bot terdekat memulai rapat
    go('gate' + ts.gate, () => MV.botGoNear(av, gt.x, gt.y));
    if (MV.botIdle(av) && ts.cool <= 0 && !ts.quiz) {
      const d = Math.hypot(av.x - (gt.x * 16 + 8), av.y - (gt.y * 16 + 12));
      if (d < 22) { m.startT = (m.startT || 0) + dt; if (m.startT > 2.5) { m.startT = 0; startQuiz(av.team, av.id); } }
    }
  },

  onInteract() {
    const me = MV.me(); if (!me || !MV.G || MV.G.phase !== 'play') return;
    const ts = MV.G.teams[me.team]; if (!ts || ts.gate >= L.gates.length || ts.quiz) return;
    const gt = L.gates[ts.gate];
    if (Math.hypot(me.x - (gt.x * 16 + 8), me.y - (gt.y * 16 + 12)) < 26) {
      if (!ts.ready) { MV.toast(`🔴 Gerbang #${ts.gate + 1} belum siap. Injak 2 tombol #${ts.gate + 1} bersamaan dulu!`); return; }
      if (ts.cool > 0) { MV.toast(`⏳ Tunggu ${Math.ceil(ts.cool)} detik sebelum mencoba lagi.`); return; }
      MV.act({type: 'startQuiz'});
    }
  },

  clientTick() {
    const G = MV.G; if (!G || !G.teams) return;
    const me = MV.me();
    if (MV.spectator) { MV.avatars.forEach(a => a.hidden = a.team !== focusTeam); }
    else MV.avatars.forEach(a => a.hidden = me && a.team !== me.team);
    if (!me) return;
    const ts = G.teams[me.team];
    // buka/ubah kuis tim
    if (ts.quiz && (!MV.quiz.isOpen || MV._qid !== ts.quiz.id) && MV._shownQ !== ts.quiz.id) {
      MV._qid = ts.quiz.id; MV._shownQ = ts.quiz.id;
      const vis = ts.quiz.vis[me.id] || [0, 1, 2, 3];
      MV.quiz.open({tag: `🚪 RAPAT GERBANG #${ts.gate + 1}`, text: ts.quiz.q.text, opts: ts.quiz.q.opts,
        hidden: [0, 1, 2, 3].map(i => !vis.includes(i)), hint: ts.quiz.hintTo === me.id ? ts.quiz.q.hint : '', time: ts.quiz.t,
        note: 'Kamu hanya melihat sebagian pilihan. Diskusikan dengan kelompok lewat quick chat, lalu pilih jawaban. Jawaban dikunci saat semua kompak atau waktu habis.',
        onPick: i => MV.act({type: 'vote', i})});
    }
    if (ts.quiz && MV.quiz.isOpen) {
      MV.quiz.setVotes(Object.entries(ts.quiz.votes).map(([id, i]) => { const a = MV.avatars.get(id); return {i, name: a ? a.name : '?', color: id === MV.meId ? '#b45309' : '#334155'}; }));
    }
    // prompt
    if (ts.gate < L.gates.length && !ts.quiz && !MV.quiz.isOpen) {
      const gt = L.gates[ts.gate];
      if (Math.hypot(me.x - (gt.x * 16 + 8), me.y - (gt.y * 16 + 12)) < 26) MV.prompt(ts.ready ? (ts.cool > 0 ? `⏳ ${Math.ceil(ts.cool)} dtk` : 'E · Rapat soal kelompok') : '🔴 Injak 2 tombol dulu', gt.x * 16 + 8, gt.y * 16 - 8);
      else MV.prompt(null);
    } else MV.prompt(null);
  },
  onEvent(e) {
    if (e.type === 'qres' && e.team === MV.myTeam()) {
      MV.quiz.reveal(e.ans, e.ok, e.ok ? `✅ Jawaban Tersimpan! Gerbang #${e.gate} terbuka (+100 skor). Kunci & pembahasan lengkap dapat dilihat di akhir permainan.` : `✓ Jawaban Tersimpan (+0 skor). Gerbang #${e.gate} dibuka agar kelompok bisa lanjut. Kunci & pembahasan lengkap dapat dilihat di akhir permainan.`);
    }
  },
  onKey(k) { if (MV.spectator && /^[1-6]$/.test(k)) focusTeam = MV.clamp(+k - 1, 0, MV.cfg.teams - 1); },

  drawGround(ctx, T) {
    const G = MV.G; if (!G || !G.teams) return;
    const t = MV.spectator ? focusTeam : MV.myTeam(); const ts = G.teams[t]; if (!ts) return;
    L.gates.forEach((gt, k) => gt.plates.forEach(([px, py], j) => {
      const active = k === ts.gate, pressed = k < ts.gate || (active && (ts.ready || ts.press[j]));
      ctx.globalAlpha = k < ts.gate ? .35 : active ? 1 : .55;
      ctx.drawImage(MV.img('kelompok/tombol_injak_' + (pressed ? 'nyala' : 'mati')), px * 16, py * 16);
      ctx.fillStyle = '#fff'; ctx.font = 'bold 6px "Pixelify Sans",monospace'; ctx.textAlign = 'center';
      ctx.fillText(k + 1, px * 16 + 8, py * 16 + 4);
      if (active && !ts.ready) { ctx.strokeStyle = `rgba(253,224,71,${.5 + .5 * Math.sin(T * 5)})`; ctx.lineWidth = 1; ctx.strokeRect(px * 16 + .5, py * 16 + .5, 15, 15); }
      ctx.globalAlpha = 1;
    }));
  },
  entities(T) {
    const G = MV.G; const out = [];
    const t = MV.spectator ? focusTeam : MV.myTeam(); const ts = G && G.teams ? G.teams[t] : null;
    L.gates.forEach((gt, k) => {
      const open = ts && k < ts.gate;
      out.push({y: gt.y * 16 + 15, d: () => {
        const c = MV.ctx;
        c.drawImage(MV.img(`objek/gerbang_${gt.o}_${open ? 'buka' : 'tutup'}`), gt.x * 16, gt.y * 16 - 6);
        if (!open) {
          const ready = ts && ts.gate === k && ts.ready;
          c.fillStyle = ready ? '#4ade80' : '#fde68a'; c.font = 'bold 6px "Pixelify Sans",monospace'; c.textAlign = 'center';
          c.fillText('#' + (k + 1) + (ready ? ' ✓' : ''), gt.x * 16 + 8, gt.y * 16 - 8 + Math.sin(T * 3 + k));
        }
      }});
    });
    out.push({y: L.ey * 16 + 15, d: () => MV.ctx.drawImage(MV.img('objek/finish_' + (1 + Math.floor(T * 3) % 2)), L.ex * 16 - 8, L.ey * 16 - 26)});
    return out;
  },
  drawMinimap(m, k) {
    const G = MV.G; if (!G || !G.teams) return;
    const ts = G.teams[MV.spectator ? focusTeam : MV.myTeam()]; if (!ts) return;
    L.gates.forEach((gt, i) => { m.fillStyle = i < ts.gate ? '#22c55e' : i === ts.gate ? '#f59e0b' : '#78350f'; m.fillRect(gt.x * k, gt.y * k, k, k);
      if (i === ts.gate) gt.plates.forEach(([px, py]) => { m.fillStyle = Math.floor(performance.now() / 300) % 2 ? '#fde047' : '#ef4444'; m.fillRect(px * k, py * k, k, k); }); });
    m.fillStyle = '#fde047'; m.fillRect(L.ex * k - 1, L.ey * k - 1, k + 2, k + 2);
  },
  hud() {
    const G = MV.G; if (!G.teams) return;
    const t = MV.spectator ? focusTeam : MV.myTeam(); const ts = G.teams[t];
    MV.setTimer(G.time ?? TIME);
    if (ts) {
      const info = ts.done ? '🏁 Kelompokmu sudah FINISH!' : ts.gate >= L.gates.length ? '🏁 Semua anggota menuju FINISH!' :
        `🚪 Gerbang ${ts.gate + 1}/${L.gates.length} · ${ts.ready ? '✅ siap, kumpul & tekan E' : `tombol ${ts.press.filter(Boolean).length}/2 terinjak`}`;
      MV.setInfo((MV.spectator ? `<span style="color:${MV.TEAMS[t].color}">[Lihat: ${MV.TEAMS[t].name} · tekan 1-${MV.cfg.teams}]</span> ` : '') + info);
    }
    MV.setBoard(G.teams.map((o, i) => ({team: i, score: o.score, sub: o.done ? `FINISH ${MV.fmt(o.doneAt)}` : `gerbang ${o.gate}/${L.gates.length}`})).sort((a, b) => b.score - a.score));
  },
  onFirstState() { if (MV.G.seed && MV.G.seed !== L.seed) { location.search = location.search.replace(/&?seed=\d+/, '') + '&seed=' + MV.G.seed; } }
});

function mode(arr) { const c = {}; let best = arr[0], bc = 0; arr.forEach(v => { c[v] = (c[v] || 0) + 1; if (c[v] > bc) { bc = c[v]; best = v; } }); return best; }
function startQuiz(t, byId) {
  const G = MV.G, ts = G.teams[t];
  if (ts.quiz || !ts.ready || ts.cool > 0 || ts.gate >= L.gates.length) return;
  const q = MV.nextQ();
  MV.H.ans = MV.H.ans || {}; MV.H.q = MV.H.q || {};
  MV.H.ans[t] = q.ans; MV.H.q[t] = q;
  const mem = MV.teamAvatars(t).sort((a, b) => (a.slot ?? 0) - (b.slot ?? 0));
  const vis = {}; const rot = Math.floor(Math.random() * 4);
  mem.forEach((a, j) => { const s = (j + rot) % 4; vis[a.id] = mem.length === 1 ? [0, 1, 2, 3] : [s, (s + 1) % 4]; });
  const hintTo = mem[Math.floor(Math.random() * mem.length)].id;
  ts.quiz = {id: MV.uid(), q: MV.publicQ(q), votes: {}, vis, hintTo, t: QUIZ_TIME};
  const who = MV.avatars.get(byId);
  MV.emit({type: 'toast', team: t, text: `📣 ${who ? who.name : 'Seseorang'} memulai rapat gerbang #${ts.gate + 1}!`});
  MV.pushState();
}
function resolveQuiz(t) {
  const G = MV.G, ts = G.teams[t], q = MV.H.q[t];
  const votes = Object.entries(ts.quiz.votes);
  const pick = votes.length ? mode(votes.map(v => v[1])) : -1;
  const ok = pick === q.ans;
  votes.forEach(([id, i]) => MV.stat(id, i === q.ans, {q: q.text, a: q.opts[q.ans], chosen: q.opts[i] || 'Waktu Habis', why: q.why}));
  MV.teamAvatars(t).forEach(a => { if (ts.quiz.votes[a.id] === undefined) MV.stat(a.id, false, {q: q.text, a: q.opts[q.ans], chosen: 'Tidak voting', why: q.why}); });
  const gate = ts.gate + 1;
  MV.emit({type: 'qres', team: t, ans: q.ans, pick, ok, gate, why: q.why});
  ts.quiz = null;
  const gt = L.gates[ts.gate];
  ts.gate++; ts.ready = false; ts.press = [0, 0];
  if (ok) {
    ts.score += 100;
    MV.emit({type: 'fx', team: t, x: gt.x * 16 + 8, y: gt.y * 16, n: 30, text: '+100', sfx: 'open'});
  } else {
    MV.emit({type: 'fx', team: t, x: gt.x * 16 + 8, y: gt.y * 16, n: 12, cols: ['#f87171', '#ef4444'], text: '+0', sfx: 'hit'});
  }
  MV.pushState();
}
function finish() {
  const G = MV.G; if (G.phase === 'end') return;
  const teams = G.teams.map((o, t) => ({team: t, score: o.score, vals: [`${o.gate}/${L.gates.length}`, o.done ? MV.fmt(o.doneAt) : '—'], done: o.done, at: o.doneAt}))
    .sort((a, b) => (b.done - a.done) || (a.done ? a.at - b.at : 0) || b.score - a.score);
  MV.finish({title: 'Labirin Selesai!', cols: ['Gerbang', 'Waktu finish'], teams});
}
</script>

<!-- Host Leaderboard & Controls -->
@include('game.partials.host-game-controls')
@include('game.partials.hud-kelompok-engine')
@include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost])
@include('partials.student-presence')
</body>
</html>
