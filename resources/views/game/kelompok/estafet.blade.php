@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'KELAS1');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Estafet Kuis';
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
<title>🏃 Estafet Kuis - {{ $roomTitle }} | QuizMaster</title>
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
   ESTAFET KUIS
   - Tiap kelompok punya 1 lintasan. Lintasan dibagi jadi segmen,
     1 segmen per anggota. Semua anggota PASTI kebagian lari.
   - Di tiap segmen ada 2 gerbang soal. Salah → pelari pusing 4 detik.
   - Anggota yang menunggu jadi PENDUKUNG: boleh kirim bantuan 50:50
     (hapus 2 pilihan salah) 1× per gerbang.
   - Pelari menyerahkan tongkat di zona kuning ke anggota berikutnya.
   ========================================================= */
const START_X = 3, FINISH_X = 48, W = 52, STUN = 4, TIME = 300;
let LANES = [];   // {y0, segs:[x], gates:[x]}

function laneOf(t) { return LANES[t]; }
function myLaneState() { const G = MV.G; return G && G.lanes ? G.lanes[MV.myTeam()] : null; }

MV.start({
  id: 'estafet', title: 'Estafet Kuis',
  assets: ['objek/gerbang_v_tutup', 'objek/gerbang_v_buka', 'kelompok/zona_estafet', 'kelompok/tongkat_estafet'],
  quickChats: ['🤝 Kirim bantuan 50:50', '🏃 Ayo cepat!', '🙌 Siap terima tongkat!'],

  buildWorld() {
    const T = MV.cfg.teams, n = MV.cfg.teamSize;
    const H = 3 + T * 3;
    const m = MV.mapBuilder(W, H, '.').border();
    LANES = [];
    for (let t = 0; t < T; t++) {
      const y0 = 2 + t * 3;
      for (let x = 1; x < W - 1; x++) { m.set(x, y0, 'L'); m.set(x, y0 + 1, 'M'); m.set(x, y0 + 2, '#'); }
      m.set(1, y0, '.'); m.set(1, y0 + 1, '.'); m.set(W - 2, y0, '.'); m.set(W - 2, y0 + 1, '.');
      const segLen = (FINISH_X - START_X) / n;
      const segs = [], gates = [];
      for (let k = 0; k < n; k++) { const sx = Math.round(START_X + k * segLen); segs.push(sx); gates.push(Math.round(sx + segLen * .38), Math.round(sx + segLen * .72)); }
      LANES.push({y0, segs, gates});
    }
    for (let x = 1; x < W - 1; x++) m.set(x, 1, x % 6 === 0 ? 'T' : x % 3 === 0 ? 'h' : '.');
    MV.buildWorld(m.rows(), {seed: 55, markerGround: {L: 'tiles/lintasan/lurus_horizontal', M: 'none'},
      drawGround: (ctx) => {
        LANES.forEach(l => {
          l.segs.slice(1).forEach(x => { ctx.drawImage(MV.img('kelompok/zona_estafet'), x * 16, l.y0 * 16); ctx.drawImage(MV.img('kelompok/zona_estafet'), x * 16, (l.y0 + 1) * 16); });
          ctx.drawImage(MV.img('tiles/lintasan/garis_finish'), FINISH_X * 16, l.y0 * 16);
        });
      }});
  },
  spawn(team, slot) { const l = LANES[team % LANES.length]; const k = Math.min(slot, l.segs.length - 1); return [l.segs[k], l.y0 + (slot % 2)]; },
  solidAt(tx, ty, av) {
    const G = MV.G; if (!G || !G.lanes || !av) return false;
    const l = LANES[av.team], ls = G.lanes[av.team]; if (!l || !ls) return false;
    if (ty !== l.y0 && ty !== l.y0 + 1) return false;
    if (tx < START_X - 1 && G.phase === 'play') return true;
    return l.gates.some((gx, i) => gx === tx && !ls.open[i]);
  },
  frozen(me) {
    const G = MV.G; if (!G || !G.lanes || G.phase !== 'play') return false;
    const ls = G.lanes[me.team]; if (!ls) return false;
    return ls.order[ls.runner] !== me.id || ls.stun > 0 || ls.done;
  },

  initState() {
    return {time: TIME, lanes: Array.from({length: MV.cfg.teams}, () => ({order: [], runner: 0, open: [], quiz: null, stun: 0, done: false, doneAt: 0, score: 0}))};
  },
  onStart() {
    const G = MV.G;
    G.lanes.forEach((ls, t) => {
      let mem = MV.teamAvatars(t).sort((a, b) => (a.slot ?? 0) - (b.slot ?? 0));
      if (mem.length > 1 && !mem[0].bot) [mem[0], mem[1]] = [mem[1], mem[0]];   // pemain manusia tidak langsung lari pertama
      ls.order = mem.map(a => a.id);
      ls.open = LANES[t].gates.map(() => false);
      mem.forEach((a, k) => { const sk = Math.min(k, LANES[t].segs.length - 1); const pos = [LANES[t].segs[sk] + (k === 0 ? 0 : 0), LANES[t].y0 + (k % 2)]; if (a.bot) MV.place(a, pos[0], pos[1]); else MV.emit({type: 'placeMe', id: a.id, x: pos[0], y: pos[1]}); });
    });
    MV.emit({type: 'toast', text: '🏃 Pelari pertama berangkat! Yang menunggu: kirim bantuan 50:50 saat temanmu menjawab.'});
    MV.pushState();
  },
  endNow() { finish(); },

  hostTick(dt) {
    const G = MV.G;
    G.time -= dt;
    G.lanes.forEach((ls, t) => {
      if (ls.done) return;
      if (ls.stun > 0) ls.stun -= dt;
      if (ls.quiz) { ls.quiz.t -= dt; if (ls.quiz.t <= 0) answerGate(t, -1); }
      const l = LANES[t], run = MV.avatars.get(ls.order[ls.runner]); if (!run) return;
      const [rx] = MV.tileOf(run.x, run.y);
      const next = ls.runner + 1;
      if (next < ls.order.length) {
        const zx = l.segs[Math.min(next, l.segs.length - 1)];
        const nav = MV.avatars.get(ls.order[next]);
        if (rx >= zx - 1 && nav) {
          const [nx] = MV.tileOf(nav.x, nav.y);
          if (Math.abs(nx - zx) <= 1) {
            ls.runner = next;
            MV.emit({type: 'fx', team: t, x: nav.x, y: nav.y - 20, n: 20, text: 'ESTAFET!', sfx: 'go'});
            MV.emit({type: 'toast', team: t, text: `🏃 Tongkat diserahkan ke ${nav.name}!`});
            MV.pushState();
          }
        }
      } else if (rx >= FINISH_X) {
        ls.done = true; ls.doneAt = TIME - G.time;
        const rank = G.lanes.filter(o => o.done).length;
        ls.score += 300 + (rank === 1 ? 300 : rank === 2 ? 150 : 50);
        MV.emit({type: 'fx', x: FINISH_X * 16, y: l.y0 * 16, n: 40, text: 'FINISH!', sfx: 'win', team: t});
        MV.emit({type: 'toast', text: `🏁 Kelompok ${MV.TEAMS[t].name} finish di peringkat ${rank}!`});
        MV.pushState();
      }
    });
    if (G.time <= 0 || G.lanes.every(o => o.done)) finish();
  },
  onAct(id, a) {
    const av = MV.avatars.get(id); if (!av) return;
    const t = av.team, ls = MV.G.lanes[t];
    if (a.type === 'gate' && ls.order[ls.runner] === id) startGate(t);
    if (a.type === 'ans' && ls.quiz && ls.order[ls.runner] === id) answerGate(t, a.i);
  },
  onChat(av, text) { if (/50:50/.test(text)) giveHelp(av); },

  botThink(av, dt) {
    const G = MV.G, ls = G.lanes[av.team], b = av.bot, m = b.mem, l = LANES[av.team];
    if (ls.done) return;
    const isRunner = ls.order[ls.runner] === av.id;
    if (!isRunner) {
      // pendukung: kirim 50:50 kalau pelari sedang menjawab
      if (ls.quiz && !ls.quiz.help) { m.help = (m.help ?? (2 + Math.random() * 5)) - dt; if (m.help <= 0 && Math.random() < .5) { MV.botSay(av, '🤝 Kirim bantuan 50:50'); giveHelp(av); } if (m.help <= 0) m.help = 3; }
      return;
    }
    if (ls.stun > 0) return;
    if (ls.quiz) {
      m.think = (m.think ?? (2 + Math.random() * 3)) - dt;
      if (m.think <= 0) { m.think = null; const q = MV.H.q[av.team]; const rem = ls.quiz.removed || []; const opts = [0, 1, 2, 3].filter(i => !rem.includes(i) && i < q.opts.length); const sure = Math.random() < (rem.length ? Math.min(.95, b.iq + .2) : b.iq); answerGate(av.team, sure ? q.ans : MV.pick(opts.filter(i => i !== q.ans)) ?? q.ans); }
      return;
    }
    const gi = ls.open.findIndex(o => !o);
    const nextZone = l.segs[ls.runner + 1];
    const targetX = gi >= 0 && (nextZone === undefined || l.gates[gi] < nextZone) ? l.gates[gi] - 1 : (nextZone !== undefined ? nextZone : FINISH_X + 1);
    const ty = l.y0 + (av.slot % 2);
    if (m.tx !== targetX || MV.botIdle(av)) {
      const [cx] = MV.tileOf(av.x, av.y);
      if (cx === targetX && gi >= 0 && targetX === l.gates[gi] - 1) { startGate(av.team); return; }
      m.tx = targetX; MV.botGo(av, targetX, ty);
    }
  },

  onInteract() {
    const me = MV.me(), ls = myLaneState(); if (!me || !ls || MV.G.phase !== 'play') return;
    if (ls.order[ls.runner] === me.id && !ls.quiz && nearGate(me)) MV.act({type: 'gate'});
  },
  clientTick(dt) {
    const G = MV.G, me = MV.me(), ls = myLaneState(); if (!G || !ls || !me) return;
    const isRunner = ls.order[ls.runner] === me.id;
    if (G.phase === 'play' && isRunner && !ls.quiz && !MV.quiz.isOpen && ls.stun <= 0 && nearGate(me) && MV.keys.right) { MV._push = (MV._push || 0) + dt; if (MV._push > .3) { MV._push = 0; MV.act({type: 'gate'}); } } else MV._push = 0;
    if (ls.quiz && isRunner && MV._shownQ !== ls.quiz.id) {
      MV._shownQ = ls.quiz.id;
      MV.quiz.open({tag: `🏃 GERBANG ESTAFET ${ls.quiz.gi + 1}`, text: ls.quiz.q.text, opts: ls.quiz.q.opts, time: ls.quiz.t,
        note: 'Teman-temanmu bisa mengirim bantuan 50:50. Salah jawab = pusing 4 detik!', onPick: i => { MV.quiz.lock(); MV.act({type: 'ans', i}); }});
    }
    if (ls.quiz && isRunner && MV.quiz.isOpen && ls.quiz.removed) {
      document.querySelectorAll('#quizRoot .opt').forEach((b, i) => { if (ls.quiz.removed.includes(i) && !b.classList.contains('off')) { b.classList.add('off'); b.disabled = true; b.querySelector('.tx').style.textDecoration = 'line-through'; } });
      const fb = document.getElementById('qFb'); if (fb && !fb.dataset.h) { fb.dataset.h = 1; fb.innerHTML = `<div class="fb info">🤝 ${MV.esc(ls.quiz.helpName)} mengirim bantuan 50:50!</div>`; }
    }
    // prompt
    if (G.phase === 'play' && !MV.quiz.isOpen) {
      if (isRunner && ls.stun > 0) MV.prompt(`😵 Pusing ${Math.ceil(ls.stun)} dtk`, me.x, me.y - 30);
      else if (isRunner && nearGate(me) && !ls.quiz) MV.prompt('E · Jawab soal gerbang', me.x + 14, me.y - 30);
      else if (!isRunner && !ls.done) MV.prompt(ls.quiz ? '🤝 Temanmu menjawab — kirim 50:50!' : '⏳ Tunggu tongkat estafet', me.x, me.y - 30);
      else MV.prompt(null);
    } else MV.prompt(null);
  },
  onEvent(e) {
    if (e.type === 'placeMe' && e.id === MV.meId) MV.place(MV.me(), e.x, e.y);
    if (e.type === 'gres' && e.team === MV.myTeam()) {
      const ls = myLaneState(), me = MV.me();
      if (MV.quiz.isOpen && e.runner === MV.meId) MV.quiz.reveal(e.ans, e.ok, e.ok ? '✅ Jawaban Tersimpan (+50)! Gerbang terbuka, lari!' : '✓ Jawaban Tersimpan (+0 skor). Gerbang dibuka agar kamu bisa lanjut. Kunci & pembahasan lengkap dapat dilihat di akhir permainan.', 1500);
      else if (!MV.spectator) MV.toast(e.ok ? `✅ ${e.name} menjawab benar!` : `✓ ${e.name} menjawab (+0 skor), gerbang dibuka agar bisa lanjut!`);
    }
  },

  drawGround(ctx, T) {
    const G = MV.G; if (!G || !G.lanes) return;
    G.lanes.forEach((ls, t) => {
      const l = LANES[t];
      ctx.fillStyle = MV.TEAMS[t].color; ctx.fillRect(1 * 16 + 2, l.y0 * 16 + 4, 12, 24);
      ctx.fillStyle = '#fff'; ctx.font = 'bold 7px "Pixelify Sans",monospace'; ctx.textAlign = 'center';
      ctx.fillText(t + 1, 1 * 16 + 8, l.y0 * 16 + 19);
      l.segs.slice(1).forEach((x, k) => { ctx.fillStyle = 'rgba(0,0,0,.5)'; ctx.font = 'bold 5px Nunito,sans-serif'; ctx.fillText('ESTAFET ' + (k + 2), x * 16 + 8, (l.y0 + 2) * 16 - 2); });
    });
  },
  entities(T) {
    const G = MV.G, out = []; if (!G || !G.lanes) return out;
    G.lanes.forEach((ls, t) => {
      const l = LANES[t];
      l.gates.forEach((gx, i) => {
        const open = ls.open[i];
        for (let r = 0; r < 2; r++) out.push({y: (l.y0 + r) * 16 + 15, d: () => {
          MV.ctx.drawImage(MV.img('objek/gerbang_v_' + (open ? 'buka' : 'tutup')), gx * 16, (l.y0 + r) * 16 - 6);
          if (!open && r === 0 && ls.quiz && ls.quiz.gi === i) { MV.ctx.fillStyle = '#fde68a'; MV.ctx.font = 'bold 6px Nunito,sans-serif'; MV.ctx.textAlign = 'center'; MV.ctx.fillText('⏱' + Math.ceil(ls.quiz.t), gx * 16 + 8, l.y0 * 16 - 8); }
        }});
      });
    });
    return out;
  },
  drawCarry(ctx, av, x, y) {
    const G = MV.G; if (!G || !G.lanes) return;
    const ls = G.lanes[av.team]; if (!ls || ls.order[ls.runner] !== av.id || ls.done) return;
    ctx.drawImage(MV.img('kelompok/tongkat_estafet'), x + 2, y - 16);
    if (ls.stun > 0) { ctx.fillStyle = '#fde68a'; ctx.font = 'bold 7px sans-serif'; ctx.textAlign = 'center'; ctx.fillText('💫', x + Math.sin(performance.now() / 120) * 4, y - 26); }
  },
  hud() {
    const G = MV.G; if (!G.lanes) return;
    MV.setTimer(G.time ?? TIME);
    const ls = myLaneState();
    if (ls && ls.order.length) {
      const run = MV.avatars.get(ls.order[ls.runner]);
      const me = MV.me();
      const myIdx = ls.order.indexOf(me ? me.id : '');
      MV.setInfo(ls.done ? '🏁 Kelompokmu sudah FINISH!' : `<span>🏃 Pelari: <b>${run ? MV.esc(run.name) : '-'}</b> (${ls.runner + 1}/${ls.order.length})</span><span>🚪 ${ls.open.filter(Boolean).length}/${ls.open.length}</span>${myIdx >= 0 ? `<span>Giliranmu: ke-${myIdx + 1}</span>` : ''}`);
    }
    MV.setBoard(G.lanes.map((o, t) => ({team: t, score: o.score, sub: o.done ? `FINISH ${MV.fmt(o.doneAt)}` : `pelari ${o.runner + 1}/${o.order.length || MV.cfg.teamSize} · 🚪${o.open.filter(Boolean).length}`})).sort((a, b) => b.score - a.score));
  }
});

function nearGate(av) {
  const G = MV.G, ls = G.lanes[av.team], l = LANES[av.team];
  const gi = ls.open.findIndex(o => !o); if (gi < 0) return false;
  const [tx] = MV.tileOf(av.x, av.y);
  return tx === l.gates[gi] - 1 && av.x > (l.gates[gi] - 1) * 16 + 6;
}
function startGate(t) {
  const G = MV.G, ls = G.lanes[t];
  if (ls.quiz || ls.stun > 0) return;
  const gi = ls.open.findIndex(o => !o); if (gi < 0) return;
  const q = MV.nextQ();
  MV.H.q = MV.H.q || {}; MV.H.q[t] = q;
  ls.quiz = {id: MV.uid(), gi, q: MV.publicQ(q), t: 25, help: false, removed: null, helpName: ''};
  MV.pushState();
}
function giveHelp(av) {
  const G = MV.G, ls = G.lanes[av.team];
  if (!ls || !ls.quiz || ls.quiz.help || ls.order[ls.runner] === av.id) return;
  const q = MV.H.q[av.team];
  const wrong = MV.shuffle([0, 1, 2, 3].filter(i => i !== q.ans && i < q.opts.length)).slice(0, 2);
  ls.quiz.help = true; ls.quiz.removed = wrong; ls.quiz.helpName = av.name;
  MV.stat(av.id, true);   // kontribusi pendukung dicatat
  G.stats[av.id].total--; G.stats[av.id].ok--; G.stats[av.id].help = (G.stats[av.id].help || 0) + 1;
  MV.pushState();
}
function answerGate(t, i) {
  const G = MV.G, ls = G.lanes[t], q = MV.H.q[t]; if (!ls.quiz) return;
  const runId = ls.order[ls.runner], run = MV.avatars.get(runId);
  const ok = i === q.ans;
  MV.stat(runId, ok, {q: q.text, a: q.opts[q.ans], chosen: q.opts[i] || 'Waktu Habis', why: q.why});
  const gi = ls.quiz.gi; ls.quiz = null;
  ls.open[gi] = true;
  if (ok) {
    ls.score += 50;
    MV.emit({type: 'fx', team: t, x: LANES[t].gates[gi] * 16 + 8, y: LANES[t].y0 * 16, n: 18, text: '+50', sfx: 'open'});
  } else {
    MV.emit({type: 'fx', team: t, x: LANES[t].gates[gi] * 16 + 8, y: LANES[t].y0 * 16, n: 10, cols: ['#f87171'], text: '+0', sfx: 'hit'});
  }
  MV.emit({type: 'gres', team: t, ok, ans: q.ans, why: q.why, runner: runId, name: run ? run.name : ''});
  MV.pushState();
}
function finish() {
  const G = MV.G; if (G.phase === 'end') return;
  const teams = G.lanes.map((o, t) => ({team: t, score: o.score, vals: [`${o.open.filter(Boolean).length}/${o.open.length}`, o.done ? MV.fmt(o.doneAt) : '—'], done: o.done, at: o.doneAt}))
    .sort((a, b) => (b.done - a.done) || (a.done ? a.at - b.at : 0) || b.score - a.score);
  MV.finish({title: 'Estafet Selesai!', cols: ['Gerbang', 'Waktu finish'], teams});
}
</script>

<!-- Host Leaderboard & Controls -->
@include('game.partials.host-game-controls')
@include('game.partials.hud-kelompok-engine')
@include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost])
@include('partials.student-presence')
</body>
</html>
