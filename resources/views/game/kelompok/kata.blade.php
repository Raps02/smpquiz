@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'KELAS1');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Kepingan Kata';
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
<title>🧩 Kepingan Kata - {{ $roomTitle }} | QuizMaster</title>
@include('partials.prevent-back-cache')
<link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@500;700&family=Nunito:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('asset-kelompok-games/shared/style.css') }}?v={{ @filemtime(public_path('asset-kelompok-games/shared/style.css')) }}">
<style>
/* Pop-up Soal Tebak Kata & Status Interaksi */
#roundClueModal {
  position: fixed;
  inset: 0;
  z-index: 50;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(2, 6, 23, 0.82);
  backdrop-filter: blur(8px);
  padding: 16px;
  animation: rcmFadeIn 0.25s ease-out;
}
#roundClueModal.hidden {
  display: none !important;
}
@keyframes rcmFadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}
@keyframes rcmPop {
  from { transform: scale(0.92); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}
.rcm-content {
  background: #0f172a;
  border: 2px solid #38bdf8;
  border-radius: 24px;
  padding: 24px 28px;
  max-width: 580px;
  width: 100%;
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.7), 0 0 35px rgba(56, 189, 248, 0.25);
  color: #ffffff;
  animation: rcmPop 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
  position: relative;
}
.rcm-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(56, 189, 248, 0.18);
  color: #38bdf8;
  border: 1px solid rgba(56, 189, 248, 0.45);
  font-size: 0.82rem;
  font-weight: 800;
  padding: 4px 12px;
  border-radius: 99px;
  letter-spacing: 0.03em;
}
.rcm-close-x {
  position: absolute;
  top: 18px;
  right: 18px;
  width: 32px;
  height: 32px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.15);
  color: #94a3b8;
  font-size: 1.1rem;
  display: grid;
  place-items: center;
  cursor: pointer;
  transition: all 0.15s;
}
.rcm-close-x:hover {
  background: rgba(239, 68, 68, 0.2);
  color: #f87171;
  border-color: #ef4444;
}
.rcm-clue-box {
  background: #1e293b;
  border: 1.5px solid #334155;
  border-radius: 16px;
  padding: 16px 20px;
  margin: 14px 0 16px;
  text-align: center;
}
.rcm-clue-label {
  font-size: 0.72rem;
  font-weight: 900;
  letter-spacing: 0.08em;
  color: #38bdf8;
  text-transform: uppercase;
  margin-bottom: 6px;
}
.rcm-clue-text {
  font-size: 1.25rem;
  font-weight: 800;
  line-height: 1.4;
  color: #ffffff;
}
.rcm-slots-wrap {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  justify-content: center;
  margin: 10px 0 16px;
}
.rcm-slot-item {
  width: 36px;
  height: 42px;
  border-radius: 8px;
  background: #1e293b;
  border: 2px dashed #475569;
  display: grid;
  place-items: center;
  font-family: 'Pixelify Sans', monospace;
  font-size: 1.2rem;
  font-weight: 700;
  color: #64748b;
}
.rcm-steps {
  background: rgba(15, 23, 42, 0.6);
  border: 1px dashed rgba(255, 255, 255, 0.15);
  border-radius: 14px;
  padding: 12px 14px;
  font-size: 0.78rem;
  color: #94a3b8;
  line-height: 1.5;
  margin-bottom: 20px;
  text-align: left;
}
.rcm-steps b {
  color: #fde047;
}
.rcm-btn-start {
  width: 100%;
  padding: 14px;
  border-radius: 16px;
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
  color: #ffffff;
  font-weight: 900;
  font-size: 1rem;
  border: none;
  cursor: pointer;
  box-shadow: 0 6px 20px rgba(2, 132, 199, 0.4);
  transition: all 0.15s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
.rcm-btn-start:hover {
  filter: brightness(1.1);
  transform: translateY(-1px);
}
.rcm-btn-start:active {
  transform: translateY(1px);
}
#floatSoalBtn {
  position: fixed;
  bottom: 80px;
  right: 14px;
  z-index: 15;
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
  color: #ffffff;
  font-weight: 900;
  font-size: 0.85rem;
  padding: 10px 16px;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(2, 132, 199, 0.45);
  border: 1.5px solid rgba(255, 255, 255, 0.25);
  display: flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
  transition: all 0.15s;
}
#floatSoalBtn:hover {
  transform: scale(1.05);
  filter: brightness(1.1);
}
#floatSoalBtn:active {
  transform: scale(0.97);
}
#teammateQuizNotice {
  position: fixed;
  bottom: 80px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 15;
  background: rgba(15, 23, 42, 0.92);
  border: 1.5px solid #38bdf8;
  border-radius: 99px;
  padding: 8px 18px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5), 0 0 15px rgba(56, 189, 248, 0.25);
  color: #ffffff;
  font-size: 0.82rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  gap: 8px;
  pointer-events: none;
  animation: rcmFadeIn 0.2s ease-out;
}
#teammateQuizNotice.hidden {
  display: none !important;
}
</style>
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

/* ---------- KONTROL POP-UP SOAL TEBAK KATA ---------- */
let _lastRoundShown = 0;
let _rcmTimer = null;

window.openRoundClueModal = function(force = false) {
  const G = MV.G;
  if (!G || !G.clue) return;
  const modal = document.getElementById('roundClueModal');
  if (!modal) return;

  // Jika manual klik saat papan susun kata terbuka, tutup kuis sementara
  if (force && MV._board && MV.quiz.isOpen) {
    MV.quiz.close();
    MV._board = false;
  }

  // Jangan ganggu jika murid sedang aktif mengerjakan soal peti (kecuali forced manual)
  if (!force && (MV.quiz.isOpen || (G.pq && G.pq[MV.meId]))) return;

  const badgeEl = document.getElementById('rcmBadge');
  if (badgeEl) badgeEl.textContent = `🧩 SOAL TEBAK KATA · RONDE ${G.round} DARI ${ROUNDS}`;

  const clueEl = document.getElementById('rcmClueText');
  if (clueEl) clueEl.textContent = `"${G.clue}"`;

  const lenEl = document.getElementById('rcmLen');
  if (lenEl) lenEl.textContent = G.len;

  const slotsEl = document.getElementById('rcmSlots');
  if (slotsEl) {
    slotsEl.innerHTML = Array.from({length: G.len}, (_, i) => `<div class="rcm-slot-item">${i + 1}</div>`).join('');
  }

  modal.classList.remove('hidden');

  // Auto-tutup setelah 9 detik agar permainan tetap lancar bagi murid yang tidak mengklik
  clearTimeout(_rcmTimer);
  _rcmTimer = setTimeout(() => {
    window.closeRoundClueModal();
  }, 9000);
};

window.closeRoundClueModal = function() {
  clearTimeout(_rcmTimer);
  const modal = document.getElementById('roundClueModal');
  if (modal) modal.classList.add('hidden');
};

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

    // Pop-up otomatis muncul saat ronde dimulai agar murid langsung tahu soal tebak kata
    if (G.phase === 'play' && G.round > 0 && G.clue && _lastRoundShown !== G.round) {
      _lastRoundShown = G.round;
      window.openRoundClueModal();
    }

    const pq = G.pq[me.id];
    if (pq && MV._shownQ !== pq.id) {
      MV._shownQ = pq.id; MV._board = false;
      window.closeRoundClueModal();
      MV.quiz.open({
        tag: '📝 SEDANG MENGERJAKAN SOAL KUIS',
        text: pq.q.text,
        opts: pq.q.opts,
        time: pq.t,
        note: '📦 Jawab soal peti huruf ini dengan benar untuk mengambil 1 balok huruf kelompokmu!',
        onPick: i => { MV.quiz.lock(); MV.act({type: 'ans', i}); }
      });
    }
    if (MV._board && MV.quiz.isOpen) renderBoard();
    if (MV._board && !MV.quiz.isOpen) MV._board = false;
    if (!MV.quiz.isOpen) {
      const ci = nearCrate(me);
      if (atBase(me)) MV.prompt('E · Papan kata kelompok', BASES[me.team][0] * 16 + 8, BASES[me.team][1] * 16 - 44);
      else if (ci >= 0) MV.prompt(G.carry[me.id] ? '🔤 Setor huruf ke markas dulu' : G.crates[ci].cd > 0 ? '⏳ Peti kosong' : 'E · Buka peti soal', CRATES[ci][0] * 16 + 8, CRATES[ci][1] * 16 - 6);
      else MV.prompt(null);
    } else MV.prompt(null);

    // Indikator jika ada teman sekelompok yang sedang mengerjakan soal di peti
    let teammateAnswering = null;
    if (G.pq && me) {
      for (const id in G.pq) {
        if (id !== me.id) {
          const av = MV.avatars.get(id);
          if (av && av.team === me.team) {
            teammateAnswering = av.name || 'Teman kelompok';
            break;
          }
        }
      }
    }
    const teamNotice = document.getElementById('teammateQuizNotice');
    if (teamNotice) {
      if (teammateAnswering && !MV.quiz.isOpen) {
        teamNotice.classList.remove('hidden');
        teamNotice.innerHTML = `<span>📝</span> <span><b>${MV.esc(teammateAnswering)}</b> sedang mengerjakan soal di peti huruf...</span>`;
      } else {
        teamNotice.classList.add('hidden');
      }
    }
  },
  onEvent(e) {
    if (e.type === 'pres' && e.id === MV.meId) {
      MV.quiz.reveal(e.ans, e.ok, e.ok ? (e.letter ? `✅ Jawaban Tersimpan! Kamu dapat huruf <b style="font-size:1.3rem">${e.letter}</b>. Bawa ke markas!` : '✅ Jawaban Tersimpan! Huruf kelompokmu sudah lengkap — ayo susun katanya!') : '✓ Jawaban Tersimpan (+0 poin). Kunci & pembahasan lengkap dapat dilihat di akhir permainan.', 2200);
    }
    if (e.type === 'roundEnd') MV.toast(`🧩 Kata ronde ${e.round}: ${e.word}`);
  },

  drawCarry() {},
  drawLabel(ctx, av, sx, sy) {
    const G = MV.G;
    // 1. Indikator di atas kepala jika avatar sedang mengerjakan soal di peti
    if (G && G.pq && G.pq[av.id]) {
      const S = MV.scale();
      ctx.save();
      ctx.font = `bold ${Math.round(8 * S)}px 'Nunito',sans-serif`;
      const txt = '📝 Mengerjakan Soal...';
      const tw = ctx.measureText(txt).width;
      const bw = tw + 12 * S;
      const bh = 16 * S;
      const bx = sx - bw / 2;
      const by = sy - 30 * S;

      ctx.fillStyle = '#0f172a';
      ctx.strokeStyle = '#38bdf8';
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      ctx.roundRect ? ctx.roundRect(bx, by, bw, bh, 5 * S) : ctx.rect(bx, by, bw, bh);
      ctx.fill();
      ctx.stroke();

      ctx.fillStyle = '#38bdf8';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(txt, sx, by + bh / 2);
      ctx.restore();
      return;
    }

    // 2. Balok huruf yang dibawa
    const l = G && G.carry && G.carry[av.id]; if (!l) return;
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
    const clueShort = G.clue ? (G.clue.length > 26 ? G.clue.slice(0, 26) + '…' : G.clue) : '';
    MV.setInfo(`
      <span>Ronde ${G.round}/${ROUNDS}</span>
      <button type="button" onclick="window.openRoundClueModal && window.openRoundClueModal(true)" style="display:inline-flex;align-items:center;gap:5px;background:rgba(56,189,248,0.2);border:1px solid #38bdf8;color:#93c5fd;font-weight:800;padding:2px 8px;border-radius:8px;cursor:pointer;font-size:0.8rem;" title="Klik untuk membuka pop-up soal lengkap">
        💡 Soal: "${MV.esc(clueShort)}" <span style="color:#fde047;text-decoration:underline;">[Pop-up Soal]</span>
      </button>
      ${ts ? `<span>🔤 ${have}/${G.len}${ts.done ? ' ✅' : ''}</span>` : ''}
    `);
    MV.setBoard(G.teams.map((o, t) => ({team: t, score: o.score, sub: o.done ? '✅ selesai' : `${lettersHave(o).length}/${G.len} huruf`})).sort((a, b) => b.score - a.score));
  }
});

/* ---------- papan kata (UI) ---------- */
function openBoard() {
  MV._board = true; MV._boardSig = '';
  window.closeRoundClueModal();
  const G = MV.G;
  MV.quiz.open({tag: '🧩 PAPAN KATA · SUSUN KATA RAHASIA', text: `Soal: "${G && G.clue ? G.clue : ''}"`, opts: [], canClose: true, note: 'Susun balok huruf yang telah dikumpulkan menjadi kata yang tepat!'});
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
  MV.stat(id, ok, {q: q.text, a: q.opts[q.ans], chosen: q.opts[i] || 'Waktu Habis', why: q.why});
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

<!-- Pop-up Soal Tebak Kata Ronde -->
<div id="roundClueModal" class="hidden">
  <div class="rcm-content">
    <button type="button" class="rcm-close-x" onclick="window.closeRoundClueModal()" title="Tutup Pop-up">✕</button>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;padding-right:36px;">
      <span class="rcm-badge" id="rcmBadge">
        🧩 SOAL TEBAK KATA · RONDE 1 DARI 3
      </span>
    </div>

    <div class="rcm-clue-box">
      <div class="rcm-clue-label">💡 Petunjuk Soal yang Harus Ditebak:</div>
      <div class="rcm-clue-text" id="rcmClueText">...</div>
    </div>

    <div style="text-align:center;margin-bottom:14px;">
      <div style="font-size:0.75rem;font-weight:800;color:#cbd5e1;margin-bottom:6px;">
        🎯 PANJANG KATA RAHASIA (<span id="rcmLen" style="color:#38bdf8;font-weight:900;">0</span> HURUF):
      </div>
      <div class="rcm-slots-wrap" id="rcmSlots"></div>
    </div>

    <div class="rcm-steps">
      <div style="font-weight:800;color:#fde047;margin-bottom:3px;">📍 Cara Mengerjakan Soal:</div>
      <div>1. Buka <b>Peti Soal</b> (📦) di tengah taman untuk mengambil huruf.</div>
      <div>2. Bawa balok huruf ke <b>Markas Kelompokmu</b>.</div>
      <div>3. Susun di papan markas menjadi kata rahasia yang tepat!</div>
    </div>

    <button type="button" class="rcm-btn-start" onclick="window.closeRoundClueModal()">
      <span>🚀 Siap, Mulai Mengerjakan Soal!</span>
    </button>
  </div>
</div>

<!-- Floating Button untuk membuka pop-up soal kapan saja -->
<button type="button" id="floatSoalBtn" onclick="window.openRoundClueModal && window.openRoundClueModal(true)" title="Buka Pop-up Soal Tebak Kata">
  <span>💡</span> <span>Buka Soal</span>
</button>

<!-- Pemberitahuan Teman Kelompok Sedang Menjawab Soal di Peti -->
<div id="teammateQuizNotice" class="hidden"></div>

<script>
  // Event listeners untuk pop-up modal soal tebak kata
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      window.closeRoundClueModal();
    }
  });

  const rcmOverlay = document.getElementById('roundClueModal');
  if (rcmOverlay) {
    rcmOverlay.addEventListener('click', (e) => {
      if (e.target === rcmOverlay) {
        window.closeRoundClueModal();
      }
    });
  }
</script>

<!-- Host Leaderboard & Controls -->
@include('game.partials.host-game-controls')
@include('game.partials.hud-kelompok-engine')
@include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost])
</body>
</html>
