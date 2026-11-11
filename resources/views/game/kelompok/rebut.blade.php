@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'KELAS1');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Rebut Wilayah';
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
<title>⚔️ Rebut Wilayah - {{ $roomTitle }} | QuizMaster</title>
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
   REBUT WILAYAH (capture the post)
   - Pos direbut kalau ≥ NEED anggota satu kelompok berdiri di lingkaran
     pos (dan tidak ada penjaga dari pemilik pos), lalu menjawab soal
     bersama dengan benar.
   - Pos yang dikuasai menghasilkan poin tiap detik (pos tengah 2×).
   - Salah jawab → kelompok itu dikunci dari pos tsb selama 15 detik.
   ========================================================= */
const TIME = 300, CAP_TIME = 22, LOCK = 15;
const POSTS = [[8, 6], [21, 4], [33, 6], [6, 13], [21, 13], [36, 13], [8, 20], [21, 22], [33, 20]];
const BASES = [[3, 3], [38, 3], [3, 23], [38, 23], [14, 13], [28, 13]];
const NEED = () => Math.min(3, Math.max(1, MV.cfg.teamSize - 2));

function inZone(av, p) { const [tx, ty] = MV.tileOf(av.x, av.y); return Math.max(Math.abs(tx - p[0]), Math.abs(ty - p[1])) <= 2 && !(tx === p[0] && ty === p[1]); }
function worth(i) { return i === 4 ? 2 : 1; }

MV.start({
  id: 'rebut', title: 'Rebut Wilayah',
  assets: ['pos_kuis/pos_idle', 'pos_kuis/pos_active', 'pos_kuis/pos_done', 'pos_kuis/pos_locked'].concat(MV.TEAMS.flatMap(t => [`kelompok/bendera_${t.key}_1`, `kelompok/bendera_${t.key}_2`, `kelompok/markas_${t.key}`])),
  quickChats: ['⚔️ Serang pos ini!', '🛡️ Aku jaga pos', '🏃 Butuh 1 orang lagi!'],

  buildWorld() {
    const m = MV.mapBuilder(42, 27, '.').border();
    const road = (x0, y0, x1, y1) => m.rect(x0, y0, x1, y1, '=');
    road(2, 12, 39, 13); road(20, 2, 21, 24); road(6, 5, 35, 6); road(6, 19, 35, 20); road(7, 5, 8, 20); road(33, 5, 34, 20);
    POSTS.forEach(([x, y]) => { m.rect(x - 2, y - 2, x + 2, y + 2, 'p'); m.set(x, y, 'P'); });
    BASES.slice(0, MV.cfg.teams).forEach(([x, y]) => { m.rect(x - 1, y - 1, x + 1, y + 1, 'p'); });
    const okDecor = (x, y) => POSTS.every(([px, py]) => Math.abs(px - x) > 3 || Math.abs(py - y) > 3) && BASES.every(([bx, by]) => Math.abs(bx - x) > 2 || Math.abs(by - y) > 2);
    m.scatter(['T', 'R', 'C', 's', 'h', 'f', 'r'], 46, 11, okDecor);
    MV.buildWorld(m.rows(), {seed: 21});
  },
  spawn(team, slot) { const [x, y] = BASES[team % BASES.length]; return [x + (slot % 3) - 1, y + (Math.floor(slot / 3) ? 1 : 0)]; },
  solidAt(tx, ty) { return POSTS.some(([x, y]) => x === tx && y === ty); },

  initState() {
    return {time: TIME, scores: Array(MV.cfg.teams).fill(0), posts: POSTS.map(() => ({owner: -1, cap: null, lock: {}, guard: 0}))};
  },
  onStart() { MV.emit({type: 'toast', text: `⚔️ Bawa ${NEED()} anggota ke lingkaran pos untuk merebutnya!`}); },
  endNow() { finish(); },

  hostTick(dt) {
    const G = MV.G;
    G.time -= dt;
    const avs = [...MV.avatars.values()];
    G.posts.forEach((p, i) => {
      if (p.owner >= 0) G.scores[p.owner] += dt * worth(i);
      for (const k in p.lock) { p.lock[k] -= dt; if (p.lock[k] <= 0) delete p.lock[k]; }
      const inside = avs.filter(a => inZone(a, POSTS[i]));
      const byTeam = {}; inside.forEach(a => (byTeam[a.team] = byTeam[a.team] || []).push(a));
      p.guard = p.owner >= 0 ? (byTeam[p.owner] || []).length : 0;
      if (p.cap) {
        p.cap.t -= dt;
        const parts = p.cap.members.filter(id => MV.avatars.has(id));
        const votes = parts.map(id => p.cap.votes[id]).filter(v => v !== undefined);
        if ((votes.length === parts.length && votes.every(v => v === votes[0])) || p.cap.t <= 0) resolveCap(i);
        return;
      }
      for (const t in byTeam) {
        const tm = +t;
        if (tm === p.owner || p.lock[tm] || byTeam[tm].length < NEED() || p.guard > 0) continue;
        startCap(i, tm, byTeam[tm].map(a => a.id));
        break;
      }
    });
    // otak kelompok (bot): pilih target tiap 2 detik
    MV.H.brain = MV.H.brain || {};
    for (let t = 0; t < MV.cfg.teams; t++) {
      const br = MV.H.brain[t] = MV.H.brain[t] || {t: 0};
      br.t -= dt; if (br.t > 0) continue; br.t = 2;
      const mem = MV.teamAvatars(t), bots = mem.filter(a => a.bot);
      const owned = G.posts.map((p, i) => i).filter(i => G.posts[i].owner === t);
      const cx = mem.reduce((s, a) => s + a.x, 0) / (mem.length || 1), cy = mem.reduce((s, a) => s + a.y, 0) / (mem.length || 1);
      let best = -1, bs = 1e9;
      G.posts.forEach((p, i) => {
        if (p.owner === t || p.lock[t]) return;
        const d = Math.hypot(POSTS[i][0] * 16 - cx, POSTS[i][1] * 16 - cy) / 16;
        const s = d + (p.owner >= 0 ? 6 : 0) + p.guard * 12 - worth(i) * 3 + (p.cap && p.cap.team !== t ? 20 : 0);
        if (s < bs) { bs = s; best = i; }
      });
      if (br.target !== best && br.target !== undefined && best >= 0 && Math.random() < .5) { const lead = bots[0]; if (lead) MV.botSay(lead, '⚔️ Serang pos ' + (best + 1) + '!'); }
      br.target = best;
      const nGuard = Math.min(owned.length, Math.floor(bots.length / 3));
      br.guards = {};
      bots.slice(bots.length - nGuard).forEach((b, k) => br.guards[b.id] = owned[k]);
    }
    if (G.time <= 0) finish();
  },
  onAct(id, a) {
    const av = MV.avatars.get(id); if (!av) return;
    if (a.type === 'vote') { const p = MV.G.posts[a.post]; if (p && p.cap && p.cap.members.includes(id)) { p.cap.votes[id] = a.i; MV.pushState(); } }
  },
  onChat(av, text) {
    if (/Serang/.test(text)) {   // bot ikut ke pos terdekat pemanggil
      let best = -1, bd = 1e9; POSTS.forEach((p, i) => { const d = Math.hypot(p[0] * 16 - av.x, p[1] * 16 - av.y); if (d < bd) { bd = d; best = i; } });
      if (best >= 0 && MV.G.posts[best].owner !== av.team) { MV.H.brain = MV.H.brain || {}; MV.H.brain[av.team] = Object.assign(MV.H.brain[av.team] || {}, {target: best, t: 8}); }
    }
  },

  botThink(av, dt) {
    const G = MV.G, b = av.bot, m = b.mem;
    // ikut kuis
    const cap = G.posts.map((p, i) => [p.cap, i]).find(([c]) => c && c.members.includes(av.id));
    if (cap) {
      const [c] = cap;
      if (c.votes[av.id] !== undefined) return;
      if (m.capId !== c.id) { m.capId = c.id; m.delay = 2 + Math.random() * 5; m.sure = Math.random() < b.iq; }
      m.delay -= dt; if (m.delay > 0) return;
      const vs = Object.values(c.votes);
      c.votes[av.id] = m.sure ? MV.H.ans[c.id] : (vs.length && Math.random() < .7 ? vs[0] : Math.floor(Math.random() * 4)); MV.pushState();
      return;
    }
    const br = (MV.H.brain || {})[av.team]; if (!br) return;
    const target = br.guards && br.guards[av.id] !== undefined ? br.guards[av.id] : br.target;
    if (target === undefined || target < 0) return;
    const [px, py] = POSTS[target];
    if (m.goal !== target || (MV.botIdle(av) && !inZone(av, POSTS[target]))) {
      m.goal = target;
      const spots = [];
      for (let dy = -2; dy <= 2; dy++) for (let dx = -2; dx <= 2; dx++) if ((dx || dy) && !MV.solidAt(px + dx, py + dy, av)) spots.push([px + dx, py + dy]);
      const s = MV.pick(spots); MV.botGo(av, s[0], s[1]);
    }
  },

  clientTick() {
    const G = MV.G, me = MV.me(); if (!G || !G.posts || !me) return;
    const ci = G.posts.findIndex(p => p.cap && p.cap.members.includes(me.id));
    if (ci >= 0) {
      const c = G.posts[ci].cap;
      if (MV._shownQ !== c.id) {
        MV._shownQ = c.id;
        MV.quiz.open({tag: `⚔️ REBUT POS ${ci + 1}`, text: c.q.text, opts: c.q.opts, time: c.t,
          note: 'Semua anggota di lingkaran pos memilih. Jawaban dikunci saat semua kompak atau waktu habis (suara terbanyak).',
          onPick: i => MV.act({type: 'vote', post: ci, i})});
      }
      MV.quiz.setVotes(Object.entries(c.votes).map(([id, i]) => { const a = MV.avatars.get(id); return {i, name: a ? a.name : '?', color: id === MV.meId ? '#b45309' : '#334155'}; }));
    }
    // prompt status pos
    const pi = POSTS.findIndex(p => inZone(me, p));
    if (pi >= 0 && !MV.quiz.isOpen) {
      const p = G.posts[pi], n = MV.teamAvatars(me.team).filter(a => inZone(a, POSTS[pi])).length;
      const txt = p.owner === me.team ? '🛡️ Pos kelompokmu — jaga dari serangan!' : p.lock[me.team] ? `🔒 Terkunci ${Math.ceil(p.lock[me.team])} dtk` : p.guard > 0 ? `🛡️ Dijaga ${MV.TEAMS[p.owner].name}! Tunggu penjaganya pergi` : p.cap ? `⏳ ${MV.TEAMS[p.cap.team].name} sedang menjawab` : `👥 ${n}/${NEED()} anggota — panggil temanmu!`;
      MV.prompt(txt, POSTS[pi][0] * 16 + 8, POSTS[pi][1] * 16 - 36);
    } else MV.prompt(null);
  },
  onEvent(e) {
    if (e.type === 'capres' && e.members.includes(MV.meId)) {
      MV.quiz.reveal(e.ans, e.ok, e.ok ? `✅ Jawaban Tersimpan! Pos ${e.post + 1} jadi milik kelompokmu. Kunci & pembahasan dapat dilihat di akhir permainan.` : `✓ Jawaban Tersimpan (+0 skor). Pos terkunci ${LOCK} detik. Kunci & pembahasan lengkap dapat dilihat di akhir permainan.`);
    }
  },

  drawGround(ctx, T) {
    const G = MV.G; if (!G || !G.posts) return;
    POSTS.forEach(([x, y], i) => {
      const p = G.posts[i];
      const col = p.owner >= 0 ? MV.TEAMS[p.owner].color : 'rgba(255,255,255,.7)';
      ctx.strokeStyle = col; ctx.lineWidth = 1.5; ctx.setLineDash(p.cap ? [3, 2] : []);
      ctx.lineDashOffset = -T * 10;
      ctx.beginPath(); ctx.ellipse(x * 16 + 8, y * 16 + 8, 38, 34, 0, 0, Math.PI * 2); ctx.stroke();
      ctx.setLineDash([]);
      if (p.owner >= 0) { ctx.globalAlpha = .15; ctx.fillStyle = col; ctx.fill(); ctx.globalAlpha = 1; }
    });
  },
  entities(T) {
    const G = MV.G, out = [];
    BASES.slice(0, MV.cfg.teams).forEach(([x, y], t) => out.push({y: (y - 1) * 16 + 15, d: () => MV.ctx.drawImage(MV.img('kelompok/markas_' + MV.TEAMS[t].key), x * 16 + 8 - 17, (y - 1) * 16 + 16 - 38)}));
    POSTS.forEach(([x, y], i) => out.push({y: y * 16 + 15, d: () => {
      const c = MV.ctx, p = G && G.posts ? G.posts[i] : {owner: -1};
      const st = p.cap ? 'active' : p.owner >= 0 ? 'done' : 'idle';
      c.drawImage(MV.img('pos_kuis/pos_' + st), x * 16 + 8 - 17, y * 16 + 16 - 50);
      c.fillStyle = '#111827'; c.font = 'bold 7px "Pixelify Sans",monospace'; c.textAlign = 'center';
      c.fillText(i + 1 + (worth(i) > 1 ? '★' : ''), x * 16 + 8, y * 16 + 16 - 50 + 33);
      if (p.owner >= 0) c.drawImage(MV.img(`kelompok/bendera_${MV.TEAMS[p.owner].key}_${1 + Math.floor(T * 3) % 2}`), x * 16 + 14, y * 16 - 40);
      if (p.cap) { c.fillStyle = MV.TEAMS[p.cap.team].color; c.font = 'bold 6px Nunito,sans-serif'; c.fillText('⚔️ ' + Math.ceil(p.cap.t), x * 16 + 8, y * 16 - 38); }
    }}));
    return out;
  },
  drawMinimap(m, k) {
    const G = MV.G; if (!G || !G.posts) return;
    POSTS.forEach(([x, y], i) => { const p = G.posts[i]; m.fillStyle = p.owner >= 0 ? MV.TEAMS[p.owner].color : '#e2e8f0'; m.fillRect(x * k - k, y * k - k, k * 3, k * 3); m.strokeStyle = '#111'; m.strokeRect(x * k - k + .5, y * k - k + .5, k * 3 - 1, k * 3 - 1); });
  },
  hud() {
    const G = MV.G; if (!G.posts) return;
    MV.setTimer(G.time ?? TIME);
    const mt = MV.myTeam();
    const mine = G.posts.filter(p => p.owner === mt).length;
    MV.setInfo(MV.spectator ? `<span>${G.posts.filter(p => p.owner >= 0).length}/${POSTS.length} pos dikuasai</span>` : `<span>🏳️ Pos kelompokmu: <b>${mine}</b> · +${G.posts.reduce((s, p, i) => s + (p.owner === mt ? worth(i) : 0), 0)}/dtk</span>`);
    MV.setBoard(G.scores.map((s, t) => ({team: t, score: Math.floor(s), sub: `${G.posts.filter(p => p.owner === t).length} pos`})).sort((a, b) => b.score - a.score));
  }
});

function startCap(i, team, members) {
  const q = MV.nextQ(), id = MV.uid();
  MV.H.ans = MV.H.ans || {}; MV.H.q = MV.H.q || {};
  MV.H.ans[id] = q.ans; MV.H.q[id] = q;
  MV.G.posts[i].cap = {id, team, members, votes: {}, q: MV.publicQ(q), t: CAP_TIME};
  const p = MV.G.posts[i];
  if (p.owner >= 0) MV.emit({type: 'toast', team: p.owner, text: `🚨 Pos ${i + 1} milikmu sedang direbut Kelompok ${MV.TEAMS[team].name}!`});
  MV.pushState();
}
function resolveCap(i) {
  const p = MV.G.posts[i], c = p.cap, q = MV.H.q[c.id];
  const vs = c.members.map(id => c.votes[id]).filter(v => v !== undefined);
  const cnt = {}; let pick = -1, bc = 0; vs.forEach(v => { cnt[v] = (cnt[v] || 0) + 1; if (cnt[v] > bc) { bc = cnt[v]; pick = v; } });
  const ok = pick === q.ans;
  c.members.forEach(id => { const v = c.votes[id]; MV.stat(id, v === q.ans, {q: q.text, a: q.opts[q.ans], chosen: q.opts[v] || 'Tidak voting', why: q.why}); });
  MV.emit({type: 'capres', members: c.members, post: i, ans: q.ans, pick, ok, why: q.why});
  const [x, y] = POSTS[i];
  if (ok) {
    const prev = p.owner; p.owner = c.team;
    MV.emit({type: 'fx', x: x * 16 + 8, y: y * 16 - 20, n: 34, cols: [MV.TEAMS[c.team].color, '#fde68a', '#fff'], text: 'DIREBUT!', sfx: 'good'});
    MV.emit({type: 'toast', team: c.team, text: `🏳️ Kelompokmu merebut Pos ${i + 1}!`});
    if (prev >= 0) MV.emit({type: 'toast', team: prev, text: `💥 Pos ${i + 1} direbut Kelompok ${MV.TEAMS[c.team].name}!`});
  } else p.lock[c.team] = LOCK;
  p.cap = null; delete MV.H.ans[c.id];
  MV.pushState();
}
function finish() {
  const G = MV.G; if (G.phase === 'end') return;
  const teams = G.scores.map((s, t) => ({team: t, score: Math.floor(s), vals: [G.posts.filter(p => p.owner === t).length]})).sort((a, b) => b.score - a.score);
  MV.finish({title: 'Rebut Wilayah Selesai!', cols: ['Pos akhir'], teams});
}
</script>

<!-- Host Leaderboard & Controls -->
@include('game.partials.host-game-controls')
@include('game.partials.hud-kelompok-engine')
@include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost])
@include('partials.student-presence')
</body>
</html>
