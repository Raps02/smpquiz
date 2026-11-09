<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>🧩 Labirin Kuis - {{ $room->title ?? $room->quiz_title ?? 'Labirin SMP' }} | QuizMaster</title>
@include('partials.prevent-back-cache')
@include('partials.broadcasting-config')
<script src="{{ asset('js/net-smooth.js') }}?v={{ @filemtime(public_path('js/net-smooth.js')) }}"></script>
@vite(['resources/js/app.js'])
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@500;700&family=Nunito:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

<!-- Lucide Icons CDN -->
<script src="https://unpkg.com/lucide@latest"></script>

<!-- Canvas Confetti CDN -->
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<!-- Tailwind CSS (Support CDN) -->
<script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
<style>
:root{
  --panel:rgba(15,23,42,.88); --panel-line:rgba(255,255,255,.14);
  --ink:#f8fafc; --muted:#94a3b8; --gold:#fbbf24; --green:#4ade80; --red:#f87171; --blue:#60a5fa;
}
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html,body{width:100%;height:100%;overflow:hidden;background:#0b1220;font-family:'Nunito',system-ui,sans-serif;color:var(--ink)}
button{font-family:inherit;cursor:pointer;border:none;color:inherit}
.px{font-family:'Pixelify Sans','Nunito',sans-serif}
.hidden{display:none!important}
canvas#game{position:fixed;inset:0;width:100%;height:100%;image-rendering:pixelated;image-rendering:crisp-edges;display:block}
.panel{background:var(--panel);border:1px solid var(--panel-line);border-radius:16px;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);box-shadow:0 8px 24px rgba(0,0,0,.35)}

/* ===== HUD ===== */
#hud{position:fixed;inset:0;pointer-events:none;z-index:5}
#hud > *{pointer-events:auto}
.hud-tl{position:absolute;top:14px;left:14px;display:flex;align-items:center;gap:10px;padding:8px 14px 8px 8px}
.avatar{width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:grid;place-items:center;overflow:hidden;border:2px solid rgba(255,255,255,.35)}
.avatar canvas{width:40px;height:35px;image-rendering:pixelated;margin-top:6px}
.who b{display:block;font-size:1rem;line-height:1.2}
.who span{font-size:.75rem;color:var(--muted);display:flex;align-items:center}
.who span i{display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--green);margin-right:4px}
.hud-tc{position:absolute;top:14px;left:50%;transform:translateX(-50%);display:flex;align-items:center;gap:10px;padding:8px 14px}
.hud-tc .lbl{font-size:.8rem;color:var(--muted);font-weight:800;letter-spacing:.06em;white-space:nowrap}
.bubbles{display:flex;gap:6px;flex-wrap:wrap;justify-content:center;max-width:52vw}
.bub{width:32px;height:32px;border-radius:10px;display:grid;place-items:center;font-weight:700;font-size:.95rem;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);color:#cbd5e1}
.bub.open{background:#16a34a;border-color:#4ade80;color:#fff}
.bub.next{background:#2563eb;border-color:#93c5fd;color:#fff;box-shadow:0 0 0 3px rgba(96,165,250,.35)}
.hud-tr{position:absolute;top:14px;right:14px;display:flex;align-items:center;gap:8px;padding:8px}
.chip{height:40px;padding:0 12px;border-radius:12px;display:flex;align-items:center;gap:6px;font-weight:700;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);font-size:1rem}
.chip.gold{border-color:#f59e0b;background:rgba(245,158,11,.14);color:#fde68a}
.chip.time{min-width:84px;justify-content:center}
.chip.time.low{border-color:#ef4444;background:rgba(239,68,68,.2);color:#fecaca;animation:blink 1s infinite}
@keyframes blink{50%{opacity:.6}}
.chip img{width:20px;height:20px;image-rendering:pixelated}
.ibtn{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);font-size:1.05rem;position:relative}
.ibtn:hover{background:rgba(255,255,255,.14)}
.ibtn .badge{position:absolute;top:-6px;right:-6px;background:#f59e0b;color:#111;border-radius:99px;font-size:.68rem;font-weight:800;min-width:18px;height:18px;display:grid;place-items:center;padding:0 4px}
.ibtn.exit{color:#f87171}
.hud-bl{position:absolute;bottom:14px;left:14px;display:flex;gap:12px;align-items:center;padding:8px 14px;font-size:.82rem;color:#cbd5e1}
.kbd{display:inline-grid;place-items:center;min-width:22px;height:22px;padding:0 5px;border-radius:6px;background:#1e293b;border:1px solid #475569;box-shadow:0 2px 0 #0f172a;font-size:.7rem;font-weight:800;margin-right:3px;color:#e2e8f0}
.hud-bc{position:absolute;bottom:14px;left:50%;transform:translateX(-50%);display:flex;gap:8px;padding:8px}
.emo{width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);display:grid;place-items:center}
.emo:hover{background:rgba(255,255,255,.16);transform:translateY(-2px)}
.emo img{width:26px;height:26px;image-rendering:pixelated}
.hud-br{position:absolute;bottom:14px;right:14px;padding:8px}
.hud-br .lbl{font-size:.68rem;font-weight:800;color:var(--muted);letter-spacing:.06em;margin:0 0 5px 2px}
#minimap{display:block;border-radius:8px;image-rendering:pixelated;background:#0f172a}
.prompt{position:fixed;z-index:6;transform:translate(-50%,-100%);pointer-events:none;background:#fbbf24;color:#111827;font-weight:800;font-size:.8rem;padding:4px 10px;border-radius:10px;box-shadow:0 4px 0 #b45309;white-space:nowrap;animation:bob 1s infinite ease-in-out}
@keyframes bob{50%{transform:translate(-50%,-115%)}}
.toast{position:fixed;top:78px;left:50%;transform:translateX(-50%);z-index:30;padding:10px 18px;font-weight:700;border-radius:14px;animation:fadein .2s;max-width:90vw;text-align:center}

/* ===== MOBILE CONTROLS (ANALOG JOYSTICK & ANTI-SALIN) ===== */
#touch {
  position: fixed;
  inset: 0;
  pointer-events: none;
  z-index: 6;
  -webkit-touch-callout: none !important;
  -webkit-user-select: none !important;
  user-select: none !important;
  touch-action: none;
}
#touch * {
  -webkit-touch-callout: none !important;
  -webkit-user-select: none !important;
  user-select: none !important;
}
.analog-container {
  position: absolute;
  left: 20px;
  bottom: 24px;
  width: 130px;
  height: 130px;
  pointer-events: auto;
  touch-action: none;
}
.analog-base {
  position: relative;
  width: 130px;
  height: 130px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(15, 23, 42, 0.75) 0%, rgba(15, 23, 42, 0.94) 100%);
  border: 2px solid rgba(251, 191, 36, 0.4);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5), inset 0 0 16px rgba(251, 191, 36, 0.12);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  touch-action: none;
  cursor: pointer;
}
.analog-base.active {
  border-color: rgba(251, 191, 36, 0.85);
  box-shadow: 0 8px 28px rgba(0, 0, 0, 0.6), inset 0 0 20px rgba(251, 191, 36, 0.3);
}
.analog-crosshair {
  position: absolute;
  background: rgba(255, 255, 255, 0.15);
  pointer-events: none;
}
.analog-crosshair.vertical {
  width: 2px;
  height: 44px;
  left: 50%;
  top: 50%;
  transform: translate(-50%, -50%);
}
.analog-crosshair.horizontal {
  width: 44px;
  height: 2px;
  left: 50%;
  top: 50%;
  transform: translate(-50%, -50%);
}
.analog-knob {
  position: absolute;
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%);
  border: 2px solid rgba(255, 255, 255, 0.9);
  box-shadow: 0 6px 14px rgba(0, 0, 0, 0.45), inset 0 2px 4px rgba(255, 255, 255, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  pointer-events: none;
  touch-action: none;
  will-change: transform;
}
.analog-knob-core {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.4);
  box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.2);
}
.act {
  position: absolute;
  right: 24px;
  bottom: 170px;
  width: 70px;
  height: 70px;
  border-radius: 50%;
  background: #f59e0b;
  box-shadow: 0 5px 0 #b45309;
  font-weight: 800;
  font-size: 1.3rem;
  pointer-events: auto;
  color: #111;
  touch-action: none;
  -webkit-touch-callout: none !important;
  -webkit-user-select: none !important;
  user-select: none !important;
  cursor: pointer;
}
.act:active {
  transform: translateY(3px);
  box-shadow: 0 2px 0 #b45309;
}
.act.sprint {
  right: 104px;
  bottom: 155px;
  width: 56px;
  height: 56px;
  background: #334155;
  box-shadow: 0 4px 0 #0f172a;
  color: #e2e8f0;
  font-size: .75rem;
}
.act.sprint.on {
  background: #2563eb;
  box-shadow: 0 4px 0 #1d4ed8;
}

/* ===== OVERLAY / MODAL ===== */
.overlay{position:fixed;inset:0;z-index:20;display:grid;place-items:center;padding:16px;background:rgba(2,6,23,.78);animation:fadein .2s}
@keyframes fadein{from{opacity:0}}
.modal{width:100%;max-width:580px;max-height:92vh;overflow:auto;padding:24px;border-radius:22px;background:#111a2e;border:1px solid rgba(255,255,255,.14);box-shadow:0 30px 60px rgba(0,0,0,.6);animation:pop .25s cubic-bezier(.3,1.5,.5,1)}
@keyframes pop{from{transform:scale(.85);opacity:0}}
.tag{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:99px;font-weight:800;font-size:.8rem;background:rgba(251,191,36,.15);color:#fde68a;border:1px solid rgba(251,191,36,.4);margin-bottom:10px}
.tag.chest{background:rgba(167,139,250,.15);color:#ddd6fe;border-color:rgba(167,139,250,.45)}
.qtext{font-size:1.25rem;font-weight:800;line-height:1.4;margin-bottom:16px}
.opts{display:grid;gap:10px}
.opt{display:flex;align-items:center;gap:12px;text-align:left;padding:12px 14px;border-radius:14px;background:#1b2740;border:2px solid #2b3a58;font-size:1.02rem;font-weight:700}
.opt:hover:not(:disabled){border-color:#60a5fa;background:#1e3050}
.opt .k{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;background:#0f172a;font-family:'Pixelify Sans',sans-serif;font-size:1.05rem;flex-shrink:0}
.opt.ok{background:#14532d;border-color:#4ade80}
.opt.bad{background:#7f1d1d;border-color:#f87171}
.opt:disabled{cursor:default}
.fb{margin-top:14px;padding:12px 14px;border-radius:12px;font-weight:700;line-height:1.45;display:none}
.fb.show{display:block}
.fb.ok{background:rgba(74,222,128,.12);color:#bbf7d0;border:1px solid rgba(74,222,128,.35)}
.fb.bad{background:rgba(248,113,113,.12);color:#fecaca;border:1px solid rgba(248,113,113,.35)}
.btn{padding:12px 18px;border-radius:14px;background:#f59e0b;color:#111827;font-weight:800;font-size:1rem;box-shadow:0 4px 0 #b45309;display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none}
.btn:active{transform:translateY(2px);box-shadow:0 2px 0 #b45309}
.btn.ghost{background:#1e293b;color:#e2e8f0;box-shadow:0 4px 0 #0f172a;border:1px solid #334155}
.btn.green{background:#22c55e;box-shadow:0 4px 0 #15803d;color:#fff}
.row{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
.row .btn{flex:1;min-width:140px}

/* ===== MENU ===== */
#menu{position:fixed;inset:0;z-index:15;overflow:auto;background:
  radial-gradient(circle at 20% 10%,rgba(74,222,128,.18),transparent 45%),
  radial-gradient(circle at 80% 90%,rgba(96,165,250,.18),transparent 45%),#0b1220;display:grid;place-items:center;padding:20px}
.menu-card{width:100%;max-width:760px;padding:26px}
.title{font-family:'Pixelify Sans',sans-serif;font-size:clamp(2.2rem,7vw,3.6rem);line-height:1;color:#fde68a;text-shadow:0 4px 0 #b45309,0 8px 18px rgba(0,0,0,.5);text-align:center}
.sub{text-align:center;color:#cbd5e1;margin:10px 0 22px}
.field{margin-bottom:16px}
.field label{display:block;font-size:.8rem;font-weight:800;color:var(--muted);letter-spacing:.05em;margin-bottom:6px}
.field input[type=text]{width:100%;padding:12px 14px;border-radius:12px;background:#0f172a;border:2px solid #334155;color:#fff;font:inherit;font-weight:700;font-size:1rem}
.field input:focus{outline:none;border-color:#60a5fa}
.chars{display:grid;grid-template-columns:repeat(auto-fill,minmax(64px,1fr));gap:8px}
.char{aspect-ratio:3/4;border-radius:12px;background:#15203a;border:2px solid #2b3a58;display:grid;place-items:center;padding:4px}
.char canvas{width:100%;height:100%;image-rendering:pixelated}
.char.sel{border-color:#fbbf24;background:#2a2410;box-shadow:0 0 0 3px rgba(251,191,36,.25)}
.seg{display:flex;gap:8px;flex-wrap:wrap}
.seg button{flex:1;min-width:110px;padding:10px;border-radius:12px;background:#15203a;border:2px solid #2b3a58;font-weight:800}
.seg button small{display:block;font-weight:600;color:var(--muted);font-size:.72rem}
.seg button.sel{border-color:#4ade80;background:#11291c}
.theme-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
@media (max-width:640px){.theme-grid{grid-template-columns:repeat(2,1fr)}}
.theme-card{padding:10px 8px;border-radius:14px;background:#15203a;border:2px solid #2b3a58;font-weight:800;text-align:center;display:flex;flex-direction:column;align-items:center;gap:6px;cursor:pointer;transition:all .15s}
.theme-card:hover{background:#1e2d4f;border-color:#60a5fa}
.theme-card.sel{border-color:#fbbf24;background:#2a2410;box-shadow:0 0 0 3px rgba(251,191,36,.25)}
.theme-thumb{width:100%;height:54px;border-radius:8px;overflow:hidden;background:#0b1220;border:1.5px solid rgba(255,255,255,.14)}
.theme-thumb img{width:100%;height:100%;object-fit:cover;image-rendering:pixelated;display:block}
.theme-label{font-size:.84rem;display:flex;align-items:center;gap:4px;font-weight:800;color:#f8fafc}
.theme-badge{font-size:.65rem;padding:2px 7px;border-radius:6px;font-weight:800;letter-spacing:.03em;text-transform:uppercase;background:rgba(255,255,255,.1);color:#cbd5e1}
.theme-card.sel .theme-badge{background:#fbbf24;color:#111827}
.toggle{display:flex;align-items:center;gap:10px;font-weight:700;cursor:pointer}
.toggle input{width:20px;height:20px;accent-color:#22c55e}
.how{background:#0f172a;border-radius:14px;padding:14px 18px;font-size:.88rem;line-height:1.65;color:#cbd5e1;margin:14px 0}
.how b{color:#fde68a}
#loading{position:fixed;inset:0;z-index:40;display:grid;place-items:center;background:#0b1220}
.bar{width:240px;height:10px;border-radius:99px;background:#1e293b;overflow:hidden;margin-top:12px}
.bar div{height:100%;width:0;background:linear-gradient(90deg,#22c55e,#fbbf24);transition:width .15s}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:10px;margin:14px 0}
.stat{background:#0f172a;border-radius:14px;padding:12px;text-align:center}
.stat b{display:block;font-family:'Pixelify Sans',sans-serif;font-size:1.6rem;color:#fde68a}
.stat span{font-size:.75rem;color:var(--muted);font-weight:800}
.wrong-list{display:grid;gap:8px;margin-top:8px}
.wrong-item{background:#0f172a;border-left:4px solid #f87171;border-radius:10px;padding:10px 12px;font-size:.9rem;line-height:1.45}
.wrong-item em{color:#bbf7d0;font-style:normal;font-weight:800}

@media (max-width:820px){
  .hud-tc .lbl{display:none}
  .hud-tc{top:68px}
  .hud-bl{display:none}
  .hud-tr .chip.gold{display:none}
  .bub{width:26px;height:26px;font-size:.8rem;border-radius:8px}
  .hud-bc{bottom:auto;top:116px;padding:5px;gap:5px}
  .emo{width:34px;height:34px;border-radius:10px}
  .emo img{width:22px;height:22px}
  .who span{display:none}
  .who b{font-size:.85rem;max-width:75px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .hud-tl{top:10px;left:10px;padding:5px 10px 5px 5px;gap:7px}
  .avatar{width:34px;height:34px;border-radius:10px}
  .avatar canvas{width:30px;height:26px;margin-top:5px}
  .hud-tr{top:10px;right:10px;padding:5px;gap:5px}
  .ibtn{width:34px;height:34px;border-radius:10px;font-size:.95rem}
  .chip{height:34px;padding:0 9px;font-size:.9rem}
  .chip.time{min-width:70px}
  .hud-tc{top:62px;padding:5px 8px}
  .hud-tr .ibtn.fs{display:none}
}
</style>
</head>
<body>

<canvas id="game"></canvas>

<!-- LOADING -->
<div id="loading">
  <div style="text-align:center">
    <div class="title" style="font-size:2.4rem">LABIRIN KUIS</div>
    <div style="color:var(--muted);font-weight:700;margin-top:6px" id="loadmsg">Memuat dunia & aset pixel art…</div>
    <div class="bar"><div id="loadbar"></div></div>
  </div>
</div>

<!-- MENU -->
<div id="menu">
  <div class="menu-card panel">
    <div class="title">LABIRIN KUIS</div>
    <p class="sub" id="menuSub">{{ $room->title }} ({{ $room->subject }}) · Silakan pilih karakter Anda</p>

    @if(!empty($playerName))
      <input type="hidden" id="nameInput" value="{{ $playerName }}">
      <div style="margin-bottom:16px;padding:10px 16px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:12px;font-size:0.95rem;color:var(--ink);display:flex;align-items:center;justify-content:space-between;">
        <span>Pemain: <b style="color:var(--gold);">{{ $playerName }}</b></span>
        <span style="font-size:0.8rem;color:var(--muted);background:rgba(255,255,255,.1);padding:3px 10px;border-radius:8px;font-weight:700;">Peserta</span>
      </div>
    @else
      <div class="field">
        <label>NAMA SISWA</label>
        <input type="text" id="nameInput" maxlength="16" placeholder="Nama kamu" value="{{ $playerName ?? 'Siswa' }}">
      </div>
    @endif

    <div class="field">
      <label>PILIH KARAKTER</label>
      <div class="chars" id="charGrid"></div>
    </div>

    <!-- Tema & Tingkat Kesulitan disembunyikan agar murid langsung fokus memilih karakter -->
    <div id="themeGrid" style="display:none"></div>
    <div id="levelSeg" style="display:none">
      <button type="button" class="sel" data-l="0"></button>
    </div>
    <input type="checkbox" id="fogToggle" checked style="display:none">

    <div class="how">
      <b>Cara Bermain:</b> Temukan jalan menuju <b>Gerbang FINISH 🏁</b>. Jalur utama dihadang oleh <b>Gerbang Kuis 🚪</b> yang hanya bisa terbuka dengan menjawab soal guru dengan benar. Cari jalan buntu untuk menemukan <b>Peti Misteri 🎁</b>, ambil <b>Sepatu 👟</b> untuk lari kencang, dan <b>Lampu Petunjuk 💡</b> jika tersesat!
    </div>

    <div style="display:flex;gap:12px;flex-wrap:wrap">
      @if(!empty($isHost))
      <a href="{{ Auth::check() ? route('games.index') : url('/') }}" class="btn ghost" style="flex:1;">{{ Auth::check() ? '🎮 Katalog Game' : '🏠 Ke Beranda' }}</a>
      @endif
      <button type="button" class="btn green" id="startBtn" style="flex:1;font-size:1.1rem">Mulai Petualangan ▶</button>
    </div>
  </div>
</div>

<!-- HUD -->
<div id="hud" class="hidden">
  <div class="hud-tl panel">
    <div class="avatar"><canvas id="avatarCv" width="16" height="14"></canvas></div>
    <div class="who"><b id="hudName">{{ $playerName }}</b><span><i></i><span id="hudLevel">Level Mudah</span></span></div>
  </div>
  <div class="hud-tc panel">
    <span class="lbl px">GERBANG:</span>
    <div class="bubbles" id="bubbles"></div>
  </div>
  <div class="hud-tr panel">
    <div class="chip gold px">⭐ <span id="hudScore">0</span></div>
    <div class="chip time px" id="timeChip">⏱ <span id="hudTime">0:00</span></div>
    <button type="button" class="ibtn" id="hintBtn" title="Petunjuk (H)">💡<span class="badge" id="hintBadge">0</span></button>
    <button type="button" class="ibtn" id="soundBtn" title="Suara">🔊</button>
    <button type="button" class="ibtn fs" id="fsBtn" title="Layar penuh">⛶</button>
    <button type="button" class="ibtn exit" id="pauseBtn" title="Jeda / Menu">⏏</button>
  </div>
  <div class="hud-bl panel">
    <span><span class="kbd">W</span><span class="kbd">A</span><span class="kbd">S</span><span class="kbd">D</span> Jalan</span>
    <span><span class="kbd">SHIFT</span> Lari</span>
    <span><span class="kbd">E</span> Buka gerbang/peti</span>
    <span><span class="kbd">H</span> Petunjuk</span>
    <span><span class="kbd">1-5</span> Emote</span>
  </div>
  <div class="hud-bc panel" id="emoteBar"></div>
  <div class="hud-br panel">
    <div class="lbl px">PETA LABIRIN</div>
    <canvas id="minimap" width="160" height="112"></canvas>
  </div>
</div>
<div id="prompt" class="prompt hidden">E · Jawab soal</div>

<!-- TOUCH -->
<div id="touch" class="hidden">
  <div class="analog-container" id="dpadContainer">
    <div class="analog-base" id="analogBase" aria-label="Analog Joystick Pengendali Karakter">
      <div class="analog-crosshair vertical"></div>
      <div class="analog-crosshair horizontal"></div>
      <div class="analog-knob" id="analogKnob">
        <div class="analog-knob-core"></div>
      </div>
    </div>
  </div>
  <button type="button" class="act sprint" id="sprintBtn">LARI</button>
  <button type="button" class="act" id="actBtn">E</button>
</div>

<div id="overlayRoot"></div>

<script>
/* =========================================================
   KONFIGURASI SISTEM GAME (LARAVEL QUIZMASTER)
   ========================================================= */
const ROOM_DATA = {
    code: "{{ $room->code ?? $room->room_code ?? '682910' }}",
    title: "{{ $room->title ?? $room->quiz_title ?? 'Labirin Kuis' }}",
    subject: "{{ $room->subject ?? 'Materi SMP' }}",
    timeLimit: {{ (int) ($room->time_limit ?? 30) }}
};
const CURRENT_PLAYER_NAME = "{{ $playerName ?? 'Siswa' }}";
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const QUESTIONS = @json($questions ?? []);
const ASSET_BASE = "{{ asset('asset-labirin-kuis') }}/";
const IS_HOST = {{ !empty($isHost) ? 'true' : 'false' }};
// Mode penonton: guru di sesi asli hanya melihat & mengawasi, tidak bermain (demo tetap bisa dimainkan).
const IS_SPECTATOR = IS_HOST && !!ROOM_DATA.code && ROOM_DATA.code !== 'DEMO99';
let spectateTargetId = null;
// Sub-Room / Multi-Arena: murid hanya melihat teman di arena yang sama (data dari server).
const SUB_ROOMS_ON = {{ (! empty($room->sub_rooms_enabled) && (int) ($room->sub_rooms_count ?? 1) > 1) ? 'true' : 'false' }};
const SUB_ROOMS_COUNT = {{ max(1, (int) ($room->sub_rooms_count ?? 1)) }};
const MY_ARENA = {{ max(1, (int) ($room->arena_id ?? 1)) }};
let spectatorArena = 0; // 0 = semua arena (penonton guru)
function sameArena(op){
  if(IS_SPECTATOR) return spectatorArena === 0 || Number(op.arena || 1) === spectatorArena;
  return !SUB_ROOMS_ON || op.arena === undefined || Number(op.arena) === MY_ARENA;
}

function getRoomSeed(levelIndex = 0) {
    const code = String(ROOM_DATA.code || '12345');
    let hash = 0;
    for (let i = 0; i < code.length; i++) {
        hash = ((hash << 5) - hash) + code.charCodeAt(i);
        hash |= 0;
    }
    return (Math.abs(hash) + (levelIndex * 997) + 1013) >>> 0;
}

const CFG = {
    assetBase: ASSET_BASE,
    playerName: CURRENT_PLAYER_NAME,
    fog: true
};

const numQuestions = (Array.isArray(QUESTIONS) && QUESTIONS.length > 0) ? QUESTIONS.length : 5;
const baseW = Math.max(17, 11 + Math.ceil(numQuestions * 0.7));
const baseH = Math.max(13, 9 + Math.ceil(numQuestions * 0.5));

const LEVELS = [
  {name:'Mudah',  cw: baseW,     ch: baseH,     maxLanterns: Math.max(7, numQuestions),      gates: numQuestions, chests: Math.max(3, Math.floor(numQuestions / 2)), time: Math.max(300, numQuestions * 60), stars: Math.max(15, numQuestions * 2)},
  {name:'Sedang', cw: baseW + 4, ch: baseH + 3, maxLanterns: Math.max(11, numQuestions + 4),  gates: numQuestions, chests: Math.max(4, Math.floor(numQuestions * 0.6)), time: Math.max(400, numQuestions * 70), stars: Math.max(24, numQuestions * 3)},
  {name:'Sulit',  cw: baseW + 8, ch: baseH + 6, maxLanterns: Math.max(15, numQuestions + 8),  gates: numQuestions, chests: Math.max(5, Math.floor(numQuestions * 0.8)), time: Math.max(500, numQuestions * 80), stars: Math.max(35, numQuestions * 4)}
];

const DEFAULT_QUESTIONS = [
  {pertanyaan:"Organ yang memompa darah ke seluruh tubuh adalah …", pilihan:["Paru-paru","Hati","Jantung","Ginjal"], jawaban:2, pembahasan:"Jantung memompa darah melalui pembuluh darah."},
  {pertanyaan:"Proklamasi kemerdekaan Indonesia dibacakan pada tanggal …", pilihan:["17 Agustus 1945","20 Mei 1908","28 Oktober 1928","1 Juni 1945"], jawaban:0, pembahasan:"Dibacakan Soekarno–Hatta pada 17 Agustus 1945."},
  {pertanyaan:"Satuan internasional untuk gaya adalah …", pilihan:["Joule","Watt","Newton","Pascal"], jawaban:2, pembahasan:"Gaya diukur dalam Newton (N)."},
  {pertanyaan:"Planet terbesar di tata surya kita adalah …", pilihan:["Saturnus","Bumi","Jupiter","Neptunus"], jawaban:2, pembahasan:"Jupiter adalah planet terbesar."},
  {pertanyaan:"Sila ke-3 Pancasila berbunyi …", pilihan:["Ketuhanan Yang Maha Esa","Persatuan Indonesia","Kemanusiaan yang adil dan beradab","Keadilan sosial bagi seluruh rakyat Indonesia"], jawaban:1, pembahasan:"Sila ketiga: Persatuan Indonesia."}
];

const CHAR_LIST = [
  'siswa_putra_1','siswa_putra_2','siswa_putra_3','siswa_putra_4',
  'siswa_putri_1','siswa_putri_2','siswa_putri_hijab_1','siswa_putri_hijab_2',
  'pramuka_putra','pramuka_putri_hijab','olahraga_putra','olahraga_putri',
  'santai_putra_1','santai_putra_2','santai_putri_1','santai_putri_hijab'
];
const EMOTES = ['senyum','ide','bintang','pesta','hati'];

/* ================= DATA TEMA ================= */
const THEMES = {
  taman: {
    id: 'taman',
    name: 'Taman Misterius',
    icon: '🌳',
    badge: 'Asri',
    desc: 'Petualangan Labirin Pagar Misterius',
    wallColor: '#2e6e3e',
    floorColor: '#d8c29a',
    shadow1: 'rgba(20,40,28,.32)',
    shadow2: 'rgba(20,40,28,.16)',
    shadowSide: 'rgba(20,40,28,.14)',
    bg: '#0b1220',
    preview: ASSET_BASE + 'tema/preview_taman.png'
  },
  kastil: {
    id: 'kastil',
    name: 'Kastil Bawah Tanah',
    icon: '🏰',
    badge: 'Dungeon',
    desc: 'Eksplorasi Labirin Kastil Kuno & Dungeon',
    wallColor: '#565a73',
    floorColor: '#2b2d3d',
    shadow1: 'rgba(15,16,24,.48)',
    shadow2: 'rgba(15,16,24,.26)',
    shadowSide: 'rgba(15,16,24,.22)',
    bg: '#0a0b12',
    preview: ASSET_BASE + 'tema/preview_kastil.png'
  },
  es: {
    id: 'es',
    name: 'Labirin Es',
    icon: '❄️',
    badge: 'Salju',
    desc: 'Petualangan Labirin Es & Salju Abadi',
    wallColor: '#4f93d6',
    floorColor: '#d4f1ff',
    shadow1: 'rgba(15,40,75,.35)',
    shadow2: 'rgba(15,40,75,.18)',
    shadowSide: 'rgba(15,40,75,.16)',
    bg: '#081220',
    preview: ASSET_BASE + 'tema/preview_es.png'
  },
  gua: {
    id: 'gua',
    name: 'Gua Kristal',
    icon: '💎',
    badge: 'Magis',
    desc: 'Misteri Labirin Gua Batu & Kristal Magis',
    wallColor: '#7c3aed',
    floorColor: '#2e1065',
    shadow1: 'rgba(20,10,35,.50)',
    shadow2: 'rgba(20,10,35,.28)',
    shadowSide: 'rgba(20,10,35,.22)',
    bg: '#090514',
    preview: ASSET_BASE + 'tema/preview_gua.png'
  }
};

let selTheme = 'taman';
const ROOM_GAME_MODE = "{{ $room->game_mode ?? '' }}";
const urlParams = new URLSearchParams(window.location.search);
const queryTheme = urlParams.get('tema') ? urlParams.get('tema').toLowerCase() : null;

if (queryTheme && THEMES[queryTheme]) {
  selTheme = queryTheme;
} else if (window.LABIRIN_CONFIG && window.LABIRIN_CONFIG.tema && THEMES[window.LABIRIN_CONFIG.tema]) {
  selTheme = window.LABIRIN_CONFIG.tema;
} else if (ROOM_GAME_MODE.includes('kastil')) {
  selTheme = 'kastil';
} else if (ROOM_GAME_MODE.includes('es')) {
  selTheme = 'es';
} else if (ROOM_GAME_MODE.includes('gua')) {
  selTheme = 'gua';
} else if (ROOM_GAME_MODE.includes('taman')) {
  selTheme = 'taman';
}

/* ================= ASSET LOADER ================= */
const THEME_IMG = { taman: {}, kastil: {}, es: {}, gua: {} };
const COMMON_IMG = {};

function getAsset(path) {
  const t = selTheme || 'taman';
  if (THEME_IMG[t] && THEME_IMG[t][path]) return THEME_IMG[t][path];
  if (THEME_IMG.taman && THEME_IMG.taman[path]) return THEME_IMG.taman[path];
  return COMMON_IMG[path] || null;
}

const IMG = new Proxy({}, {
  get(target, prop) {
    if (typeof prop === 'string') {
      const a = getAsset(prop);
      if (a) return a;
    }
    return target[prop];
  },
  set(target, prop, value) {
    target[prop] = value;
    return true;
  }
});

function themeAssetList(){
  const a = [];
  for(let m=0;m<16;m++){ a.push(`tiles/pagar/pagar_${m}.png`, `tiles/pagar_bunga/pagar_${m}.png`); }
  a.push('tiles/lantai_1.png','tiles/lantai_2.png','tiles/lantai_3.png','tiles/lantai_lumut.png','tiles/lantai_start.png');
  ['bunga_pink','bunga_white','bunga_yellow','kerikil','daun'].forEach(n=>a.push(`dekor/${n}.png`));
  ['gerbang_h_tutup','gerbang_h_buka','gerbang_v_tutup','gerbang_v_buka','peti_tutup','peti_buka','peti_gagal','finish_1','finish_2','lentera_1','lentera_2'].forEach(n=>a.push(`objek/${n}.png`));
  return a;
}

function commonAssetList(){
  const a = [];
  ['bintang_1','bintang_2','bintang_3','bintang_4','jam_pasir','lampu_petunjuk','sepatu'].forEach(n=>a.push(`item/${n}.png`));
  CHAR_LIST.forEach(n=>a.push(`karakter/${n}.png`)); a.push('karakter/bayangan.png');
  ['senyum','ide','bintang','pesta','hati','tanya','seru','keringat'].forEach(n=>a.push(`emote/emote_${n}.png`));
  return a;
}

function loadAssets(){
  const themeFiles = themeAssetList();
  const commonFiles = commonAssetList();
  const themes = ['taman', 'kastil', 'es', 'gua'];
  const total = commonFiles.length + (themeFiles.length * themes.length);
  let done = 0, failed = [];

  const promises = [];

  // 1. Common assets
  commonFiles.forEach(p => {
    promises.push(new Promise(res => {
      const im = new Image();
      im.onload = () => {
        COMMON_IMG[p.replace(/\.png$/, '')] = im;
        done++;
        $('loadbar').style.width = (done / total * 100) + '%';
        res();
      };
      im.onerror = () => {
        failed.push(p);
        done++;
        res();
      };
      im.src = CFG.assetBase + p;
    }));
  });

  // 2. Themed assets
  themes.forEach(t => {
    themeFiles.forEach(p => {
      promises.push(new Promise(res => {
        const im = new Image();
        im.onload = () => {
          THEME_IMG[t][p.replace(/\.png$/, '')] = im;
          done++;
          $('loadbar').style.width = (done / total * 100) + '%';
          res();
        };
        im.onerror = () => {
          // Fallback to base asset if theme file fails
          if (t !== 'taman') {
            const fb = new Image();
            fb.onload = () => {
              THEME_IMG[t][p.replace(/\.png$/, '')] = fb;
              done++;
              res();
            };
            fb.onerror = () => {
              failed.push(`tema/${t}/${p}`);
              done++;
              res();
            };
            fb.src = CFG.assetBase + p;
          } else {
            failed.push(p);
            done++;
            res();
          }
        };
        im.src = (t === 'taman') ? (CFG.assetBase + p) : (CFG.assetBase + 'tema/' + t + '/' + p);
      }));
    });
  });

  return Promise.all(promises).then(() => failed);
}

/* ================= UTIL ================= */
const $ = id => document.getElementById(id);
const TILE = 16;
const clamp = (v,a,b)=>Math.max(a,Math.min(b,v));
const esc = s => String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function rng(seed){ let s = seed>>>0 || 1; return ()=>{ s ^= s<<13; s ^= s>>>17; s ^= s<<5; return ((s>>>0)%100000)/100000; }; }
function shuffle(a){ for(let i=a.length-1;i>0;i--){ const j=Math.floor(Math.random()*(i+1)); [a[i],a[j]]=[a[j],a[i]]; } return a; }
function fmtTime(t){ t=Math.max(0,Math.ceil(t)); return Math.floor(t/60)+':'+String(t%60).padStart(2,'0'); }

/* ================= AUDIO ================= */
let actx, soundOn = true;
function beep(f,d=.1,type='sine',v=.1,delay=0){
  if(!soundOn) return;
  try{
    actx = actx || new (window.AudioContext||window.webkitAudioContext)();
    const t = actx.currentTime + delay;
    const o = actx.createOscillator(), g = actx.createGain();
    o.type = type; o.frequency.setValueAtTime(f,t); g.gain.setValueAtTime(v,t);
    g.gain.exponentialRampToValueAtTime(.0001, t+d);
    o.connect(g); g.connect(actx.destination); o.start(t); o.stop(t+d);
  }catch(e){}
}
const SFX = {
  pick:()=>{beep(880,.07);beep(1320,.12,'sine',.1,.06)},
  good:()=>{[523,659,784].forEach((f,i)=>beep(f,.14,'triangle',.12,i*.09))},
  bad:()=>{beep(260,.18,'sawtooth',.07);beep(190,.28,'sawtooth',.07,.15)},
  gate:()=>{beep(330,.1,'square',.05);beep(495,.16,'square',.05,.1)},
  pop:()=>beep(700,.06,'triangle',.08),
  win:()=>{[523,659,784,1047,784,1047].forEach((f,i)=>beep(f,.18,'triangle',.12,i*.13))},
  tick:()=>beep(1000,.04,'square',.03)
};

/* ================= SOAL ================= */
function normalize(q){
  const text = q.pertanyaan ?? q.question ?? q.soal ?? '';
  let rawOpts = q.pilihan ?? q.options ?? q.opsi ?? [];
  if (typeof rawOpts === 'string') {
    try { rawOpts = JSON.parse(rawOpts); } catch(e){ rawOpts = []; }
  }
  let opts = [];
  let correctFromOpts = -1;
  if (Array.isArray(rawOpts)) {
    opts = rawOpts.map((o, idx) => {
      if (typeof o === 'object' && o !== null) {
        if (o.benar || o.is_correct) correctFromOpts = idx;
        return o.teks ?? o.text ?? o.pilihan ?? '';
      }
      return String(o);
    });
  }
  let ans = q.jawaban ?? q.answer ?? q.correct_answer ?? q.kunci ?? 0;
  if (correctFromOpts >= 0 && (ans === 0 || ans === undefined)) {
    ans = correctFromOpts;
  } else if (typeof ans === 'string') {
    const i = opts.indexOf(ans);
    if (i >= 0) ans = i;
    else if (/^[A-Ea-e]$/.test(ans.trim())) ans = 'ABCDE'.indexOf(ans.trim().toUpperCase());
    else ans = parseInt(ans, 10) || 0;
  }
  return {
    text,
    opts,
    ans: (typeof ans === 'number' && !isNaN(ans)) ? ans : 0,
    why: q.pembahasan ?? q.explanation ?? '',
    image: q.image ?? q.gambar ?? null
  };
}

let QALL = [], QPOOL = [];
async function loadQuestions(){
  if(Array.isArray(QUESTIONS) && QUESTIONS.length > 0){
    // idx = urutan soal asli dari guru, dipakai server untuk menilai jawaban.
    const qs = QUESTIONS.map((q, i) => Object.assign(normalize(q), { idx: i })).filter(q => q.text && q.opts.length >= 2);
    if(qs.length) return qs;
  }
  return DEFAULT_QUESTIONS.map(normalize);
}
function nextQ(){ if(!QPOOL.length) QPOOL = shuffle([...QALL]); return QPOOL.pop(); }

/* ================= PROGRESS REPORTING & REAL-TIME MULTIPLAYER SYNC (REVERB) ================= */
let otherPlayers = {};
let lastFullBroadcast = 0;
const netSmooth = window.NetSmooth ? window.NetSmooth.create() : null;

/** Posisi tampilan pemain lain = hasil interpolasi berbuffer (dipanggil tiap frame). */
function smoothOtherPlayers(){
  if(!netSmooth) return;
  for(const id in otherPlayers){
    const op = otherPlayers[id];
    const sp = netSmooth.sample(id);
    if(op && sp){ op.x = sp.x; op.y = sp.y; op.moving = sp.moving; }
  }
}
let gameChannel = null;
let lastMoveBroadcast = 0;

const MY_PLAYER_ID = "{{ auth()->check() ? 'host-' . auth()->id() : (session('participant_id') ? (string) session('participant_id') : 'p_' . uniqid()) }}";

async function sendProgressUpdate(score, stage) {
    if (!ROOM_DATA.code || IS_HOST) return;
    broadcastMyPosition(true);
}

// Nilai dihitung server dari nomor soal & pilihan (soal yang sama hanya dinilai sekali).
// Pengiriman diulang otomatis bila koneksi putus sesaat (1, 2, 4, 8, 16 detik).
function submitAnswerToServer(q, answerIndex, attempt = 0) {
    if (IS_HOST || typeof q.idx !== 'number' || !ROOM_DATA.code || ROOM_DATA.code === 'DEMO99') return;
    fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/submit-task`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN
        },
        body: JSON.stringify({ task_id: `q_${q.idx}`, option_index: answerIndex, answer_index: answerIndex }) // format API yang berlaku; nilai dihitung server
    }).then(async resp => {
        if (resp.status >= 500 || resp.status === 429) throw new Error(`HTTP ${resp.status}`);
        if (resp.ok) {
            const data = await resp.json();
            if (data.my_rank) window.myCurrentRank = data.my_rank;
            if (data.total_participants) window.myTotalParticipants = data.total_participants;
        }
    }).catch(e => {
        if (attempt < 5) setTimeout(() => submitAnswerToServer(q, answerIndex, attempt + 1), 1000 * 2 ** attempt);
        else console.warn('Jawaban gagal terkirim:', e);
    });
}

let syncLoopStarted = false;
function startSyncLoop() {
    if (!ROOM_DATA.code || syncLoopStarted) return;
    syncLoopStarted = true;
    initRealtimeSync();
}

function initRealtimeSync() {
    if (!ROOM_DATA.code) return;

    const connectChannel = () => {
        if (!window.Echo) {
            setTimeout(connectChannel, 150);
            return;
        }

        try {
            // Sub-Room aktif: tiap arena punya channel sendiri; guru (penonton) bergabung ke semua arena.
            const base = 'game.' + ROOM_DATA.code;
            const channelNames = !SUB_ROOMS_ON ? [base]
                : (IS_SPECTATOR ? Array.from({ length: SUB_ROOMS_COUNT }, (_, k) => base + '.a' + (k + 1)) : [base + '.a' + MY_ARENA]);
            channelNames.forEach((channelName, idx) => {
                const ch = window.Echo.join(channelName);
                if (idx === 0) gameChannel = ch;

                ch.here((members) => {
                    members.forEach(m => {
                        if (m.role === 'host') return; // guru = penonton, tidak punya karakter
                        if (String(m.id) !== String(MY_PLAYER_ID)) {
                            otherPlayers[m.id] = {
                                id: m.id,
                                arena: m.arena,
                                name: m.name || 'Teman',
                                char: m.avatar || 'siswa_putra_1',
                                x: 24,
                                y: 24,
                                dir: 'down',
                                moving: false,
                                isHost: m.role === 'host',
                                score: m.score || 0
                            };
                        }
                    });
                });

                ch.joining((m) => {
                    if (m.role === 'host') return;
                    if (String(m.id) !== String(MY_PLAYER_ID)) {
                        otherPlayers[m.id] = {
                            id: m.id,
                            arena: m.arena,
                            name: m.name || 'Teman',
                            char: m.avatar || 'siswa_putra_1',
                            x: 24,
                            y: 24,
                            dir: 'down',
                            moving: false,
                            isHost: m.role === 'host',
                            score: m.score || 0
                        };
                    }
                });

                ch.leaving((m) => {
                    delete otherPlayers[m.id];
                    if (netSmooth) netSmooth.remove(m.id);
                });

                ch.listenForWhisper('player-move', (data) => {
                    if (!data || !data.id || String(data.id) === String(MY_PLAYER_ID) || data.isHost) return;
                    const prev = otherPlayers[data.id];
                    // Pindah level = peta lain → jangan diinterpolasi dari posisi lama.
                    if (prev && data.level !== undefined && prev.level !== undefined && data.level !== prev.level) netSmooth && netSmooth.remove(data.id);
                    const { x, y, ...rest } = data;
                    const op = Object.assign(prev || {}, rest, { seenAt: Date.now() });
                    if (!netSmooth || typeof op.x !== 'number' || !netSmooth.has(data.id)) { op.x = x; op.y = y; }
                    if (netSmooth) netSmooth.push(data.id, x, y, data.t);
                    otherPlayers[data.id] = op;
                });

                ch.listenForWhisper('gate-opened', (data) => {
                    if (!data || IS_SPECTATOR) return;
                    if (data.level !== undefined && data.level !== selLevel) return;
                    if (SUB_ROOMS_ON && data.arena !== undefined && Number(data.arena) !== MY_ARENA) return;
                    if (G && Array.isArray(G.gates) && data.gateIndex !== undefined && G.gates[data.gateIndex]) {
                        G.gates[data.gateIndex].state = 'open';
                    }
                });

                const onSessionEnd = () => {
                    if (!IS_HOST) {
                        running = false;
                        if (typeof window.showSessionClosedModal === 'function') {
                            window.showSessionClosedModal(3);
                        } else {
                            window.location.href = "{{ url('/') }}";
                        }
                    }
                };

                ch.listenForWhisper('game-ended', onSessionEnd);
                ch.listen('.GameSessionFinished', onSessionEnd);
            });
        } catch (err) {
            console.warn('Realtime join error:', err);
        }
    };

    connectChannel();
}

function broadcastMyPosition(force = false) {
    if (IS_SPECTATOR || !gameChannel || !player || !running) return;
    const now = performance.now();
    if (!force && now - lastMoveBroadcast < 80) return; // ~12 fps untuk koordinat mulus
    lastMoveBroadcast = now;

    const msg = {
        id: MY_PLAYER_ID,
        x: Math.round(player.x),
        y: Math.round(player.y),
        dir: player.dir,
        moving: player.moving,
        level: selLevel,
        arena: MY_ARENA,
        t: Date.now()
    };
    if (IS_HOST) msg.isHost = true;   // pratinjau guru: avatar guru tidak ditampilkan di layar lain
    // Data yang jarang berubah cukup tiap 2 detik (penerima menyimpan nilai terakhir).
    if (force || Date.now() - lastFullBroadcast > 2000) {
        lastFullBroadcast = Date.now();
        Object.assign(msg, {
            char: player.char,
            name: player.name,
            stage: G ? G.gates.filter(g => g.state === 'open').length : 0,
            score: G ? G.score : 0
        });
    }
    gameChannel.whisper('player-move', msg);
}

function broadcastGateOpened(gateIndex) {
    if (!gameChannel || IS_SPECTATOR) return;
    gameChannel.whisper('gate-opened', {
        gateIndex: gateIndex,
        level: selLevel,
        arena: MY_ARENA,
        by: player ? player.name : CURRENT_PLAYER_NAME
    });
}

/* ================= LABIRIN ENGINE ================= */
function genMaze(cw, ch, rand){
  const W = cw*2+1, H = ch*2+1;
  const g = Array.from({length:H},()=>Array(W).fill(1));
  const seen = Array.from({length:ch},()=>Array(cw).fill(false));
  const stack = [[0,0]]; seen[0][0] = true; g[1][1] = 0;
  while(stack.length){
    const [cx,cy] = stack[stack.length-1];
    const nb = [[1,0],[-1,0],[0,1],[0,-1]].map(([dx,dy])=>[cx+dx,cy+dy,dx,dy])
      .filter(([x,y])=>x>=0&&y>=0&&x<cw&&y<ch&&!seen[y][x]);
    if(!nb.length){ stack.pop(); continue; }
    const [nx,ny,dx,dy] = nb[Math.floor(rand()*nb.length)];
    seen[ny][nx] = true;
    g[cy*2+1+dy][cx*2+1+dx] = 0;
    g[ny*2+1][nx*2+1] = 0;
    stack.push([nx,ny]);
  }
  return {g, W, H};
}

function bfs(g, W, H, sx, sy, passable){
  const dist = Array.from({length:H},()=>Array(W).fill(-1));
  const prev = Array.from({length:H},()=>Array(W).fill(null));
  const q = [[sx,sy]]; dist[sy][sx] = 0; let head = 0;
  while(head < q.length){
    const [x,y] = q[head++];
    for(const [dx,dy] of [[1,0],[-1,0],[0,1],[0,-1]]){
      const nx=x+dx, ny=y+dy;
      if(nx<0||ny<0||nx>=W||ny>=H||dist[ny][nx]>=0) continue;
      if(!passable(nx,ny)) continue;
      dist[ny][nx] = dist[y][x]+1; prev[ny][nx] = [x,y]; q.push([nx,ny]);
    }
  }
  return {dist, prev};
}

/* ================= STATE ================= */
const cv = $('game'), ctx = cv.getContext('2d');
let S = 3, VW = 0, VH = 0;
let G = null;
let running = false, paused = false, modalOpen = false;
let player = null, selChar = 0, selLevel = 0, fogOn = true;
let staticLayer = null, fogCv = document.createElement('canvas'), fogCtx = fogCv.getContext('2d');
const keys = {};
let analogInput = { x: 0, y: 0 };
let particles = [], floaters = [];

function resize(){
  VW = innerWidth; VH = innerHeight;
  cv.width = VW; cv.height = VH;
  fogCv.width = VW; fogCv.height = VH;
  S = VW < 700 ? 2 : 3;
}
addEventListener('resize', resize);

function buildLevel(li){
  const L = LEVELS[li];
  const seed = getRoomSeed(li);
  const rand = rng(seed);
  const {g, W, H} = genMaze(L.cw, L.ch, rand);
  const start = {x:1, y:1};
  const free = (x,y)=>g[y][x]===0;
  let {dist, prev} = bfs(g,W,H,start.x,start.y,free);
  let ex=1, ey=1, md=0;
  for(let y=1;y<H;y+=2) for(let x=1;x<W;x+=2) if(dist[y][x]>md){ md=dist[y][x]; ex=x; ey=y; }
  const path = []; let cur=[ex,ey];
  while(cur){ path.push(cur); cur = prev[cur[1]][cur[0]]; }
  path.reverse();
  const onPath = new Set(path.map(([x,y])=>x+','+y));
  const connectors = path.map((p,i)=>({p,i})).filter(({p})=>(p[0]%2===0)!==(p[1]%2===0));
  const gates = [];
  const minSpacing = L.gates > 10 ? 2 : (L.gates > 6 ? 3 : 4);
  for(let k=0;k<L.gates;k++){
    const target = Math.floor((k+1)/(L.gates+1)*path.length);
    let best=null, bd=1e9;
    for(const c of connectors){
      if(gates.some(gg=>Math.abs(gg.pi-c.i) < minSpacing)) continue;
      if(c.i<2 || c.i>path.length-2) continue;
      const d = Math.abs(c.i-target);
      if(d<bd){ bd=d; best=c; }
    }
    if(best){
      const [x,y] = best.p;
      gates.push({tx:x, ty:y, pi:best.i, orient: (x%2===1) ? 'h' : 'v', state:'locked', shake:0, flash:0});
    }
  }
  // Fallback: pastikan total gerbang yang tercipta persis sesuai L.gates
  if (gates.length < L.gates) {
    for (const c of connectors) {
      if (gates.length >= L.gates) break;
      if (c.i < 2 || c.i > path.length - 2) continue;
      if (gates.some(gg => gg.pi === c.i)) continue;
      const [x, y] = c.p;
      gates.push({tx: x, ty: y, pi: c.i, orient: (x % 2 === 1) ? 'h' : 'v', state: 'locked', shake: 0, flash: 0});
    }
  }
  gates.sort((a,b)=>a.pi-b.pi).forEach((gg,i)=>gg.n=i+1);
  const deadEnds = [];
  for(let y=1;y<H;y+=2) for(let x=1;x<W;x+=2){
    if((x===start.x&&y===start.y)||(x===ex&&y===ey)||onPath.has(x+','+y)) continue;
    const open = [[1,0],[-1,0],[0,1],[0,-1]].filter(([dx,dy])=>g[y+dy][x+dx]===0).length;
    if(open===1) deadEnds.push({x,y,d:dist[y][x]});
  }
  deadEnds.sort((a,b)=>b.d-a.d);
  const chests = deadEnds.slice(0, L.chests).map(d=>({tx:d.x, ty:d.y, state:'closed'}));
  const used = new Set([...gates.map(o=>o.tx+','+o.ty), ...chests.map(o=>o.tx+','+o.ty), start.x+','+start.y, ex+','+ey]);
  const floors = [];
  for(let y=1;y<H-1;y++) for(let x=1;x<W-1;x++) if(g[y][x]===0 && !used.has(x+','+y)) floors.push([x,y]);
  for(let i=floors.length-1;i>0;i--){ const j=Math.floor(rand()*(i+1)); [floors[i],floors[j]]=[floors[j],floors[i]]; }
  const items = [];
  const take = (type,n)=>{ for(let i=0;i<n && floors.length;i++){ const [x,y]=floors.pop(); items.push({tx:x,ty:y,type,taken:false,bob:rand()*6}); } };
  take('star', L.stars); take('time', 2); take('hint', li===0?1:2); take('boots', 1);

  // Penempatan lampu lentera dinding minimalis & langka (sparse & challenging)
  const maxLanterns = L.maxLanterns || 7;
  const lanterns = [];
  const lanternSet = new Set();
  const addLantern = (tx, ty) => {
    if (lanterns.length >= maxLanterns) return;
    const key = tx + ',' + ty;
    if (lanternSet.has(key)) return;
    if (g[ty] && g[ty][tx] === 1 && g[ty+1] && g[ty+1][tx] === 0) {
      lanternSet.add(key);
      lanterns.push({tx, ty, ph: rand() * 6});
    }
  };

  // 1. Lampu wajib di area start agar pemain melihat titik berangkat
  if (g[start.y-1] && g[start.y-1][start.x] === 1) addLantern(start.x, start.y-1);

  // 2. Lampu di gerbang kuis (hanya jika kuota lentera masih ada)
  for (const gg of gates) {
    if (lanterns.length >= maxLanterns) break;
    if (g[gg.ty-1] && g[gg.ty-1][gg.tx] === 1) addLantern(gg.tx, gg.ty-1);
    else if (gg.tx > 0 && g[gg.ty-1] && g[gg.ty-1][gg.tx-1] === 1) addLantern(gg.tx-1, gg.ty-1);
  }

  // 3. Lampu sporadis langka di koridor labirin (jarak antar lampu minimal 9.5 tile)
  for (let y = 2; y < H - 2; y += 2) {
    for (let x = 2; x < W - 2; x += 2) {
      if (lanterns.length >= maxLanterns) break;
      if (g[y][x] === 1 && g[y+1] && g[y+1][x] === 0) {
        const tooClose = lanterns.some(l => Math.hypot(l.tx - x, l.ty - y) < 9.5);
        if (!tooClose && rand() < 0.45) {
          addLantern(x, y);
        }
      }
    }
  }
  return {L, li, g, W, H, start, exit:{tx:ex,ty:ey}, path, gates, chests, items, lanterns, seed,
          timeLeft:L.time, score:0, starsGot:0, hints:0, hintT:0, hintPath:null, boots:0,
          answers:[], explored:Array.from({length:H},()=>Array(W).fill(false)), t:0, finished:false};
}

function wallMask(g,W,H,x,y){
  const w = (xx,yy)=> (xx<0||yy<0||xx>=W||yy>=H) ? 1 : g[yy][xx];
  return (w(x,y-1)?1:0) | (w(x+1,y)?2:0) | (w(x,y+1)?4:0) | (w(x-1,y)?8:0);
}

function buildStatic(){
  const {g,W,H,start} = G;
  const c = document.createElement('canvas');
  c.width = W*TILE; c.height = H*TILE;
  const x2 = c.getContext('2d');
  x2.imageSmoothingEnabled = false;
  const r = rng(G.seed+7);
  for(let y=0;y<H;y++) for(let x=0;x<W;x++){
    if(g[y][x]===0){
      const v = r();
      const key = (x===start.x&&y===start.y) ? 'tiles/lantai_start' : v<0.12 ? 'tiles/lantai_lumut' : `tiles/lantai_${1+Math.floor(r()*3)}`;
      x2.drawImage(IMG[key], x*TILE, y*TILE);
      if(key!=='tiles/lantai_start' && r()<0.14){
        const d = ['bunga_pink','bunga_white','bunga_yellow','kerikil','daun'][Math.floor(r()*5)];
        x2.drawImage(IMG['dekor/'+d], x*TILE + 2 + Math.floor(r()*6), y*TILE + 2 + Math.floor(r()*6));
      }
    }
  }
  const th = THEMES[selTheme] || THEMES.taman;
  for(let y=0;y<H;y++) for(let x=0;x<W;x++){
    if(g[y][x]!==0) continue;
    if(y>0 && g[y-1][x]===1){ x2.fillStyle=th.shadow1; x2.fillRect(x*TILE, y*TILE, TILE, 4); x2.fillStyle=th.shadow2; x2.fillRect(x*TILE, y*TILE+4, TILE, 2); }
    if(x>0 && g[y][x-1]===1){ x2.fillStyle=th.shadowSide; x2.fillRect(x*TILE, y*TILE, 3, TILE); }
  }
  for(let y=0;y<H;y++) for(let x=0;x<W;x++){
    if(g[y][x]!==1) continue;
    const m = wallMask(g,W,H,x,y);
    const set = r()<0.12 ? 'pagar_bunga' : 'pagar';
    x2.drawImage(IMG[`tiles/${set}/pagar_${m}`], x*TILE, y*TILE);
  }
  staticLayer = c;
}

/* ================= PLAYER & FISIKA ================= */
function solidTile(tx,ty){
  if(tx<0||ty<0||tx>=G.W||ty>=G.H) return true;
  if(G.g[ty][tx]===1) return true;
  if(G.gates.some(o=>o.state==='locked'&&o.tx===tx&&o.ty===ty)) return true;
  if(G.chests.some(o=>o.tx===tx&&o.ty===ty)) return true;
  return false;
}
function blocked(x,y){
  const pts = [[x-4,y-6],[x+3.99,y-6],[x-4,y-0.01],[x+3.99,y-0.01]];
  return pts.some(([px,py])=>solidTile(Math.floor(px/TILE),Math.floor(py/TILE)));
}
function moveAxis(dx,dy){
  if(!dx && !dy) return false;
  const nx = player.x+dx, ny = player.y+dy;
  if(!blocked(nx,ny)){ player.x=nx; player.y=ny; return true; }
  const amt = Math.abs(dx||dy);
  if(dx){
    const cy = player.y-3, tc = Math.floor(cy/TILE)*TILE+8, diff = tc-cy;
    if(Math.abs(diff)>0.2 && Math.abs(diff)<=7){
      const step = Math.sign(diff)*Math.min(Math.abs(diff),amt);
      if(!blocked(player.x, player.y+step)){ player.y+=step; return true; }
    }
  } else {
    const tc = Math.floor(player.x/TILE)*TILE+8, diff = tc-player.x;
    if(Math.abs(diff)>0.2 && Math.abs(diff)<=7){
      const step = Math.sign(diff)*Math.min(Math.abs(diff),amt);
      if(!blocked(player.x+step, player.y)){ player.x+=step; return true; }
    }
  }
  return false;
}

/* ================= INPUT ================= */
const KEYMAP = {arrowup:'up',w:'up',arrowdown:'down',s:'down',arrowleft:'left',a:'left',arrowright:'right',d:'right'};
addEventListener('keydown', e=>{
  const k = e.key.toLowerCase();
  if(modalOpen){
    if(QUIZ && !QUIZ.done){
      const idx = {'1':0,'2':1,'3':2,'4':3,'a':0,'b':1,'c':2,'d':3}[k];
      if(idx!==undefined && QUIZ.btns[idx]){ QUIZ.btns[idx].click(); e.preventDefault(); }
    }
    return;
  }
  if(!running) return;
  if(KEYMAP[k]){ keys[KEYMAP[k]] = true; e.preventDefault(); }
  if(k==='shift') keys.sprint = true;
  if(k==='e' || k==='enter' || k===' ') { interact(); e.preventDefault(); }
  if(k==='h') useHint();
  if(k==='escape') openPause();
  if(['1','2','3','4','5'].includes(k)) showEmote(EMOTES[+k-1]);
});
addEventListener('keyup', e=>{
  const k = e.key.toLowerCase();
  if(KEYMAP[k]) keys[KEYMAP[k]] = false;
  if(k==='shift') keys.sprint = false;
});
addEventListener('blur', ()=>{ for(const k in keys) keys[k]=false; });

function setupTouch(){
  const coarse = matchMedia('(pointer:coarse)').matches || 'ontouchstart' in window;
  if(!coarse) return;
  $('touch').classList.remove('hidden');

  const analogBase = $('analogBase');
  const analogKnob = $('analogKnob');

  if (analogBase && analogKnob) {
    let activeTouchId = null;
    let isDragging = false;
    const maxRadius = 38;

    const updateKnob = (clientX, clientY) => {
      const rect = analogBase.getBoundingClientRect();
      const centerX = rect.left + rect.width / 2;
      const centerY = rect.top + rect.height / 2;
      const deltaX = clientX - centerX;
      const deltaY = clientY - centerY;
      const distance = Math.hypot(deltaX, deltaY);

      if (distance === 0) {
        analogKnob.style.transform = 'translate(0px, 0px)';
        analogInput = { x: 0, y: 0 };
        return;
      }

      const clampedDistance = Math.min(distance, maxRadius);
      const normX = deltaX / distance;
      const normY = deltaY / distance;
      const knobX = normX * clampedDistance;
      const knobY = normY * clampedDistance;

      analogKnob.style.transform = `translate(${knobX}px, ${knobY}px)`;

      const intensity = clampedDistance / maxRadius;
      analogInput = {
        x: normX * intensity,
        y: normY * intensity
      };
    };

    const resetKnob = () => {
      analogKnob.style.transform = 'translate(0px, 0px)';
      analogBase.classList.remove('active');
      analogInput = { x: 0, y: 0 };
      activeTouchId = null;
      isDragging = false;
    };

    analogBase.addEventListener('touchstart', (e) => {
      e.preventDefault();
      if (activeTouchId !== null) return;
      const touch = e.changedTouches[0];
      activeTouchId = touch.identifier;
      analogBase.classList.add('active');
      updateKnob(touch.clientX, touch.clientY);
    }, { passive: false });

    window.addEventListener('touchmove', (e) => {
      if (activeTouchId === null) return;
      for (let i = 0; i < e.changedTouches.length; i++) {
        const touch = e.changedTouches[i];
        if (touch.identifier === activeTouchId) {
          e.preventDefault();
          updateKnob(touch.clientX, touch.clientY);
          break;
        }
      }
    }, { passive: false });

    const onTouchEnd = (e) => {
      if (activeTouchId === null) return;
      for (let i = 0; i < e.changedTouches.length; i++) {
        const touch = e.changedTouches[i];
        if (touch.identifier === activeTouchId) {
          resetKnob();
          break;
        }
      }
    };

    window.addEventListener('touchend', onTouchEnd, { passive: false });
    window.addEventListener('touchcancel', onTouchEnd, { passive: false });

    analogBase.addEventListener('mousedown', (e) => {
      e.preventDefault();
      isDragging = true;
      analogBase.classList.add('active');
      updateKnob(e.clientX, e.clientY);
    });

    window.addEventListener('mousemove', (e) => {
      if (!isDragging) return;
      updateKnob(e.clientX, e.clientY);
    });

    window.addEventListener('mouseup', () => {
      if (isDragging) resetKnob();
    });

    analogBase.addEventListener('contextmenu', (e) => e.preventDefault());
  }

  // Legacy dpad button fallback (if elements exist)
  document.querySelectorAll('.dpad button').forEach(b => {
    const k = b.dataset.k;
    const on = e => { e.preventDefault(); keys[k] = true; b.classList.add('on'); };
    const off = e => { e.preventDefault(); keys[k] = false; b.classList.remove('on'); };
    b.addEventListener('pointerdown', on); b.addEventListener('pointerup', off);
    b.addEventListener('pointercancel', off); b.addEventListener('pointerleave', off);
    b.addEventListener('contextmenu', e => e.preventDefault());
  });

  const actBtn = $('actBtn');
  if (actBtn) {
    actBtn.addEventListener('pointerdown', e => { e.preventDefault(); interact(); });
    actBtn.addEventListener('contextmenu', e => e.preventDefault());
  }

  const sb = $('sprintBtn');
  if (sb) {
    sb.addEventListener('pointerdown', e => {
      e.preventDefault();
      keys.sprint = !keys.sprint;
      sb.classList.toggle('on', keys.sprint);
    });
    sb.addEventListener('contextmenu', e => e.preventDefault());
  }
}

/* ================= INTERAKSI ================= */
const DIRV = {down:[0,1], up:[0,-1], left:[-1,0], right:[1,0]};
function facingTarget(){
  const [dx,dy] = DIRV[player.dir];
  const px = player.x + dx*10, py = player.y-3 + dy*10;
  const tx = Math.floor(px/TILE), ty = Math.floor(py/TILE);
  const gate = G.gates.find(o=>o.state==='locked'&&o.tx===tx&&o.ty===ty);
  if(gate) return {kind:'gate', obj:gate};
  const chest = G.chests.find(o=>o.state==='closed'&&o.tx===tx&&o.ty===ty);
  if(chest) return {kind:'chest', obj:chest};
  return null;
}
function interact(){
  if(IS_SPECTATOR) return; // penonton tidak bisa membuka gerbang / peti
  if(!running || paused || modalOpen) return;
  const t = facingTarget();
  if(!t) return;
  if(IS_HOST){
    openTargetAsHost(t);
    return;
  }
  openQuiz(t);
}

function openTargetAsHost(target){
  const o = target.obj;
  const wx = o.tx*TILE+8, wy = o.ty*TILE+4;
  if(target.kind === 'gate'){
    if(o.state === 'open') return;
    o.state = 'open';
    o.flash = 1;
    SFX.good();
    setTimeout(SFX.gate, 200);
    burst(wx, wy, ['#fbbf24', '#f59e0b', '#60a5fa', '#a855f7'], 28);
    floater(wx, wy-6, '👑 Gerbang Terbuka!', '#fde68a');
    toast(`👑 Gerbang #${o.n} dibuka oleh Guru.`);
    updateHUD();
    player.cool = 0.4;
  } else if(target.kind === 'chest'){
    if(o.state === 'open') return;
    o.state = 'open';
    SFX.good();
    burst(wx, wy, ['#fbbf24', '#fde68a', '#a78bfa'], 24);
    floater(wx, wy-6, '🎁 Peti Terbuka!', '#bbf7d0');
    toast('🎁 Peti rahasia dibuka oleh Guru.');
    updateHUD();
    player.cool = 0.4;
  }
}

/* ================= KUIS ================= */
let QUIZ = null;
function openQuiz(target){
  const q = nextQ();
  modalOpen = true; for(const k in keys) if(k!=='sprint') keys[k]=false;
  const isGate = target.kind==='gate';
  const root = $('overlayRoot');
  root.innerHTML = `<div class="overlay"><div class="modal">
    <span class="tag ${isGate?'':'chest'} px">${isGate ? `🚪 GERBANG KUIS #${target.obj.n}` : '🎁 PETI MISTERI · 1 kesempatan'}</span>
    ${q.image ? `<div style="text-align:center;margin-bottom:12px;"><img src="${esc(q.image.startsWith('http') || q.image.startsWith('data:image/') || q.image.startsWith('/') ? q.image : '/storage/' + q.image)}" style="max-height:180px;max-width:100%;border-radius:12px;border:1px solid rgba(255,255,255,0.2);"></div>` : ''}
    <div class="qtext">${esc(q.text)}</div>
    <div class="opts">${q.opts.map((o,i)=>`<button type="button" class="opt" data-i="${i}"><span class="k">${'ABCDE'[i]}</span><span>${esc(o)}</span></button>`).join('')}</div>
    <div class="fb" id="fb"></div>
    <div class="row hidden" id="qRow"><button type="button" class="btn green" id="qClose">Lanjut Jelajah ▶</button></div>
  </div></div>`;
  const btns = [...root.querySelectorAll('.opt')];
  QUIZ = {q, target, btns, done:false};
  btns.forEach(b=>b.onclick = ()=>answer(+b.dataset.i));
  SFX.pop();
}

function answer(i){
  if(!QUIZ || QUIZ.done) return;
  QUIZ.done = true;
  const {q, target, btns} = QUIZ;
  const ok = i===q.ans;
  btns.forEach(b=>b.disabled=true);
  btns[q.ans]?.classList.add('ok');
  if(!ok) btns[i].classList.add('bad');
  G.answers.push({soal:q.text, pilihan:q.opts[i], kunci:q.opts[q.ans], benar:ok, sumber:target.kind, pembahasan:q.why});
  submitAnswerToServer(q, i);
  const fb = $('fb');
  const why = q.why ? `<br><span style="font-weight:600;font-size:0.92rem;color:#e2e8f0;margin-top:4px;display:block;">💡 Pembahasan: ${esc(q.why)}</span>` : '';
  const o = target.obj;
  const wx = o.tx*TILE+8, wy = o.ty*TILE+4;
  if(target.kind==='gate'){
    if(ok){
      fb.className='fb show ok'; fb.innerHTML = `✅ Benar! Gerbang #${o.n} terbuka. +100 skor!${why}`;
      o.state='open'; o.flash=1; G.score+=100; SFX.good(); setTimeout(SFX.gate,250);
      burst(wx,wy,['#fbbf24','#4ade80','#60a5fa','#f472b6'],28); floater(wx,wy-6,'+100','#fde68a');
    } else {
      fb.className='fb show bad'; fb.innerHTML = `❌ Kurang tepat. Kunci jawaban: <b>${esc(q.opts[q.ans])}</b>. Waktu berkurang −10 detik!${why}`;
      o.shake=0.5; G.timeLeft=Math.max(1,G.timeLeft-10); SFX.bad(); floater(wx,wy-6,'−10 dtk','#fca5a5');
    }
  } else {
    if(ok){
      fb.className='fb show ok'; fb.innerHTML = `✅ Benar! Peti terbuka: +50 skor & bonus +20 detik!${why}`;
      o.state='open'; G.score+=50; G.timeLeft+=20; SFX.good();
      burst(wx,wy,['#fbbf24','#fde68a','#a78bfa'],24); floater(wx,wy-6,'+20 dtk','#bbf7d0');
    } else {
      fb.className='fb show bad'; fb.innerHTML = `❌ Kurang tepat. Kunci jawaban: <b>${esc(q.opts[q.ans])}</b>. Peti terkunci.${why}`;
      o.state='fail'; SFX.bad();
    }
  }
  updateHUD();
  const gatesOpen = G.gates.filter(gg=>gg.state==='open').length;
  sendProgressUpdate(G.score, gatesOpen);
  if (target.kind === 'gate' && ok) {
    const gateIndex = G.gates.indexOf(o);
    if (gateIndex >= 0) {
      broadcastGateOpened(gateIndex);
      // Jawaban sudah dikirim per soal lewat submitAnswerToServer (nomor soal, bukan nomor gerbang).
    }
  }

  $('qRow').classList.remove('hidden');
  const close = ()=>{ $('overlayRoot').innerHTML=''; modalOpen=false; QUIZ=null; player.cool=0.6; };
  $('qClose').onclick = close;
  $('qClose').focus();
}

/* ================= ITEM, HINT, EMOTE ================= */
function nextTarget(){
  const g = G.gates.find(o=>o.state==='locked');
  return g ? {tx:g.tx, ty:g.ty} : G.exit;
}
function useHint(){
  if(!running || paused || modalOpen) return;
  if(G.hints<=0){ toast('💡 Cari lentera atau item petunjuk di labirin!'); return; }
  G.hints--; G.hintT = 7; SFX.pick();
  const t = nextTarget();
  const sx = Math.floor(player.x/TILE), sy = Math.floor((player.y-3)/TILE);
  const {prev} = bfs(G.g,G.W,G.H,sx,sy,(x,y)=>G.g[y][x]===0);
  const p=[]; let c=[t.tx,t.ty];
  while(c){ p.push(c); c = prev[c[1]][c[0]]; }
  G.hintPath = p.reverse();
  updateHUD();
}
function showEmote(name){
  if(!running) return;
  player.emote = {img:IMG['emote/emote_'+name], t:2.2}; SFX.pop();
}
function collect(it){
  it.taken = true; SFX.pick();
  const wx = it.tx*TILE+8, wy = it.ty*TILE+8;
  if(it.type==='star'){ G.score+=10; G.starsGot++; burst(wx,wy,['#fbbf24','#fde68a'],12); floater(wx,wy-4,'+10','#fde68a'); }
  if(it.type==='time'){ G.timeLeft+=15; burst(wx,wy,['#60a5fa','#93c5fd'],12); floater(wx,wy-4,'+15 dtk','#93c5fd'); }
  if(it.type==='hint'){ G.hints++; burst(wx,wy,['#fde047','#fef08a'],12); floater(wx,wy-4,'+1 Petunjuk','#fef08a'); }
  if(it.type==='boots'){ G.boots=10; burst(wx,wy,['#ec4899','#f472b6'],12); floater(wx,wy-4,'Speed Boost!','#f472b6'); }
  updateHUD();
}

function burst(x,y,colors,count=16){
  for(let i=0;i<count;i++){
    const ang = Math.random()*Math.PI*2, spd = 20 + Math.random()*60;
    particles.push({x, y, vx:Math.cos(ang)*spd, vy:Math.sin(ang)*spd - 10,
                    life:0.4+Math.random()*0.4, max:0.6,
                    c:colors[Math.floor(Math.random()*colors.length)], s:2+Math.random()*2});
  }
}
function floater(x,y,text,color='#fff'){
  floaters.push({x, y, vy:-22, text, color, life:1.1});
}

/* ================= UPDATE ================= */
function update(dt){
  if(!running || paused || modalOpen) return;
  G.t += dt;
  if(IS_SPECTATOR){ updateSpectator(dt); return; }
  if(!IS_HOST){
    G.timeLeft -= dt;
    if(G.timeLeft <= 0){ G.timeLeft = 0; updateTime(); endLevel(false); return; }
  }

  if(player.cool>0) player.cool -= dt;
  if(G.boots>0) G.boots -= dt;
  if(G.hintT>0){ G.hintT -= dt; if(G.hintT<=0) G.hintPath = null; }
  if(player.emote){ player.emote.t -= dt; if(player.emote.t<=0) player.emote = null; }

  let mx = 0, my = 0;
  if(keys.up) my -= 1;
  if(keys.down) my += 1;
  if(keys.left) mx -= 1;
  if(keys.right) mx += 1;

  if (analogInput && (analogInput.x !== 0 || analogInput.y !== 0)) {
    mx = analogInput.x;
    my = analogInput.y;
  }

  const mag = Math.hypot(mx, my);
  const wasMoving = player.moving;
  player.moving = mag > 0.05;
  if (wasMoving && !player.moving) broadcastMyPosition(true);   // posisi akhir saat berhenti
  if(player.moving){
    if(Math.abs(mx) > Math.abs(my)) player.dir = mx > 0 ? 'right' : 'left';
    else player.dir = my > 0 ? 'down' : 'up';
    const baseSpd = keys.sprint ? 58 : 42;
    const spd = baseSpd * (G.boots > 0 ? 1.45 : 1);
    const len = mag || 1;
    const factor = Math.min(1, mag);
    const movedX = moveAxis((mx / len) * factor * spd * dt, 0);
    const movedY = moveAxis(0, (my / len) * factor * spd * dt);
    player.anim += dt * (keys.sprint ? 11 : 8);
    broadcastMyPosition(false);
  } else player.anim = 0;

  const tx = Math.floor(player.x/TILE), ty = Math.floor((player.y-3)/TILE);
  for(let dy=-1;dy<=1;dy++) for(let dx=-1;dx<=1;dx++){
    const nx=tx+dx, ny=ty+dy;
    if(nx>=0&&ny>=0&&nx<G.W&&ny<G.H && Math.hypot(dx,dy)<=1.5) G.explored[ny][nx] = true;
  }

  for(const it of G.items){
    if(it.taken) continue;
    if(Math.hypot(player.x - (it.tx*TILE+8), (player.y-3) - (it.ty*TILE+8)) < 10) collect(it);
  }

  player.target = facingTarget();

  const allGatesOpen = G.gates.every(o=>o.state==='open');
  if(allGatesOpen && Math.hypot(player.x - (G.exit.tx*TILE+8), (player.y-3) - (G.exit.ty*TILE+8)) < 11){
    endLevel(true);
  }

  for(let i=particles.length-1;i>=0;i--){
    const p = particles[i];
    p.x += p.vx*dt; p.y += p.vy*dt; p.vy += 70*dt; p.life -= dt;
    if(p.life<=0) particles.splice(i,1);
  }
  for(let i=floaters.length-1;i>=0;i--){
    const f = floaters[i];
    f.y += f.vy*dt; f.life -= dt;
    if(f.life<=0) floaters.splice(i,1);
  }

  for(const g of G.gates){
    if(g.shake>0) g.shake -= dt*2;
    if(g.flash>0) g.flash -= dt*2;
  }
}

/* ================= MODE PENONTON (GURU) ================= */
// Pemain lain hanya ditampilkan bila berada di level yang sama (data lama tanpa level tetap tampil).
function isVisibleOther(op){
  return !!op && typeof op.x === 'number' && (op.level === undefined || op.level === selLevel) && sameArena(op);
}

function updateSpectator(dt){
  const target = spectateTargetId ? otherPlayers[spectateTargetId] : null;
  if(target && typeof target.x === 'number'){
    if(target.level !== undefined && target.level !== selLevel){
      startLevel(target.level); // pindah ke level murid yang sedang diikuti
      return;
    }
    player.x = target.x; player.y = target.y;
  } else {
    // Kamera bebas: tembus dinding, dibatasi area peta
    let mx = 0, my = 0;
    if(keys.up) my -= 1;
    if(keys.down) my += 1;
    if(keys.left) mx -= 1;
    if(keys.right) mx += 1;
    if(analogInput && (analogInput.x !== 0 || analogInput.y !== 0)){ mx = analogInput.x; my = analogInput.y; }
    const spd = keys.sprint ? 220 : 130;
    player.x = Math.max(0, Math.min(G.W*TILE, player.x + mx*spd*dt));
    player.y = Math.max(0, Math.min(G.H*TILE, player.y + my*spd*dt));
  }
  player.target = null;
  for(const g of G.gates){
    if(g.shake>0) g.shake -= dt*2;
    if(g.flash>0) g.flash -= dt*2;
  }
}

function setupSpectatorPanel(){
  if(!IS_SPECTATOR || document.getElementById('spectatorPanel')) return;
  const panel = document.createElement('div');
  panel.id = 'spectatorPanel';
  panel.style.cssText = 'position:fixed;left:12px;bottom:12px;z-index:9000;width:250px;max-height:46vh;overflow:auto;background:rgba(15,23,42,.92);color:#f8fafc;border:1.5px solid rgba(255,255,255,.15);border-radius:14px;padding:10px;font:600 12px Nunito,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.45)';
  panel.innerHTML = '<div style="font-weight:900;font-size:13px;margin-bottom:4px">👁 Mode Penonton Guru</div>'
    + '<div style="color:#94a3b8;font-size:11px;margin-bottom:8px">Klik nama murid untuk mengikuti. Kamera bebas: tombol arah / WASD.</div>'
    + '<button type="button" id="spectatorFreeBtn" style="width:100%;margin-bottom:6px;padding:6px 8px;border-radius:9px;border:1px solid #475569;background:#1e293b;color:#f8fafc;font-weight:800;cursor:pointer">🎥 Kamera Bebas</button>'
    + (SUB_ROOMS_ON ? '<div id="spectatorArenaBar" style="display:flex;gap:4px;flex-wrap:wrap;margin-bottom:6px"></div>' : '')
    + '<div id="spectatorList"></div>';
  document.body.appendChild(panel);
  renderSpectatorArenaBar();
  document.getElementById('spectatorFreeBtn').onclick = () => { spectateTargetId = null; renderSpectatorList(); };
  setInterval(renderSpectatorList, 1000);
  renderSpectatorList();
}

function renderSpectatorArenaBar(){
  const bar = document.getElementById('spectatorArenaBar');
  if(!bar) return;
  const opts = [0]; for(let a=1;a<=SUB_ROOMS_COUNT;a++) opts.push(a);
  bar.innerHTML = opts.map(a => `<button type="button" data-arena="${a}" style="flex:1;padding:4px 6px;border-radius:8px;border:1px solid ${spectatorArena===a?'#22d3ee':'#334155'};background:${spectatorArena===a?'rgba(34,211,238,.18)':'#0f172a'};color:#f8fafc;font-weight:800;cursor:pointer;font-size:11px">${a===0?'Semua':'Arena '+a}</button>`).join('');
  bar.querySelectorAll('[data-arena]').forEach(b => { b.onclick = () => { spectatorArena = Number(b.getAttribute('data-arena')); renderSpectatorArenaBar(); renderSpectatorList(); }; });
}

function renderSpectatorList(){
  const list = document.getElementById('spectatorList');
  if(!list) return;
  const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const players = Object.values(otherPlayers).filter(op => op && !op.isHost && sameArena(op))
    .sort((a,b) => (b.score||0) - (a.score||0));
  if(!players.length){
    list.innerHTML = '<div style="color:#94a3b8;padding:6px 2px">Belum ada murid yang bergerak di labirin.</div>';
    return;
  }
  list.innerHTML = players.map(op => {
    const active = String(op.id) === String(spectateTargetId);
    const lvl = op.level !== undefined && LEVELS[op.level] ? LEVELS[op.level].name : '-';
    return `<button type="button" data-spec-id="${esc(op.id)}" style="display:flex;width:100%;justify-content:space-between;gap:6px;margin-bottom:4px;padding:6px 8px;border-radius:9px;border:1px solid ${active ? '#f59e0b' : '#334155'};background:${active ? 'rgba(245,158,11,.18)' : '#0f172a'};color:#f8fafc;cursor:pointer;text-align:left">`
      + `<span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${active ? '🎯 ' : ''}${esc(op.name)}</span>`
      + `<span style="color:#fde68a;white-space:nowrap">${SUB_ROOMS_ON ? 'A' + esc(op.arena || 1) + ' · ' : ''}Lv ${esc(lvl)} · 🚪${op.stage||0} · ${op.score||0}</span></button>`;
  }).join('');
  list.querySelectorAll('[data-spec-id]').forEach(btn => {
    btn.onclick = () => { spectateTargetId = btn.getAttribute('data-spec-id'); renderSpectatorList(); };
  });
}

/* ================= RENDER ================= */
let camX = 0, camY = 0;
function render(){
  ctx.imageSmoothingEnabled = false;
  const th = THEMES[selTheme] || THEMES.taman;
  ctx.fillStyle = th.bg; ctx.fillRect(0,0,VW,VH);
  if(!G || !staticLayer) return;

  camX += (player.x - camX) * 0.12;
  camY += (player.y - camY) * 0.12;
  const ox = Math.round(VW/2 - camX*S);
  const oy = Math.round(VH/2 - camY*S);

  ctx.setTransform(S,0,0,S,ox,oy);
  ctx.drawImage(staticLayer, 0, 0);

  const T = G.t;
  const finishFrame = (Math.floor(T*3)%2)+1;
  ctx.drawImage(IMG[`objek/finish_${finishFrame}`], G.exit.tx*TILE, (G.exit.ty-1)*TILE);

  if(G.hintPath && G.hintPath.length>1){
    ctx.strokeStyle = 'rgba(253,224,71,0.55)'; ctx.lineWidth = 3;
    ctx.beginPath();
    G.hintPath.forEach(([x,y],i)=>{
      const px = x*TILE+8, py = y*TILE+8;
      if(i===0) ctx.moveTo(px,py); else ctx.lineTo(px,py);
    });
    ctx.stroke();
  }

  for(const it of G.items){
    if(it.taken) continue;
    let im;
    if(it.type==='star'){ const f = (Math.floor(T*6 + it.bob)%4)+1; im = IMG[`item/bintang_${f}`]; }
    else if(it.type==='time') im = IMG['item/jam_pasir'];
    else if(it.type==='hint') im = IMG['item/lampu_petunjuk'];
    else if(it.type==='boots') im = IMG['item/sepatu'];
    const bob = Math.sin(T*4 + it.bob)*1.5;
    if(im) ctx.drawImage(im, it.tx*TILE+8 - im.width/2, it.ty*TILE+8 - im.height/2 + bob);
  }

  for(const c of G.chests){
    const k = c.state==='open' ? 'peti_buka' : c.state==='fail' ? 'peti_gagal' : 'peti_tutup';
    ctx.drawImage(IMG['objek/'+k], c.tx*TILE, c.ty*TILE);
  }

  for(const g of G.gates){
    const open = g.state==='open';
    const k = `objek/gerbang_${g.orient}_${open?'buka':'tutup'}`;
    const sh = g.shake>0 ? Math.sin(g.shake*30)*2 : 0;
    const im = IMG[k];
    if(im){
      if(g.orient==='h') ctx.drawImage(im, g.tx*TILE + sh, g.ty*TILE - 4);
      else ctx.drawImage(im, g.tx*TILE + sh, (g.ty-1)*TILE);
    }
  }

  for(const l of G.lanterns){
    const f = (Math.floor(T*4 + l.ph)%2)+1;
    ctx.drawImage(IMG[`objek/lentera_${f}`], l.tx*TILE+8 - 5, l.ty*TILE - 14);
  }

  if(!IS_SPECTATOR) drawPlayer();
  for(const id in otherPlayers){
    const op = otherPlayers[id];
    if(!isVisibleOther(op)) continue;
    drawOtherPlayer(op);
  }

  for(const p of particles){
    ctx.fillStyle = p.c;
    ctx.fillRect(p.x - p.s/2, p.y - p.s/2, p.s, p.s);
  }

  ctx.font = 'bold 9px Nunito, sans-serif';
  ctx.textAlign = 'center';
  for(const f of floaters){
    ctx.globalAlpha=Math.min(1,f.life*1.5);
    ctx.fillStyle='rgba(0,0,0,.6)'; ctx.fillText(f.text,f.x+0.5,f.y+0.5);
    ctx.fillStyle=f.color; ctx.fillText(f.text,f.x,f.y);
  }
  ctx.globalAlpha=1;

  if(fogOn){
    fogCtx.setTransform(1,0,0,1,0,0);
    fogCtx.globalCompositeOperation='source-over';
    fogCtx.clearRect(0,0,VW,VH);
    fogCtx.fillStyle='rgba(2,4,10,0.995)'; fogCtx.fillRect(0,0,VW,VH);
    fogCtx.globalCompositeOperation='destination-out';
    const hole=(wx,wy,r,innerRatio=0.25)=>{
      const sx=ox+wx*S, sy=oy+wy*S, R=r*S;
      const gr=fogCtx.createRadialGradient(sx,sy,R*innerRatio,sx,sy,R);
      gr.addColorStop(0,'rgba(0,0,0,1)'); gr.addColorStop(1,'rgba(0,0,0,0)');
      fogCtx.fillStyle=gr; fogCtx.beginPath(); fogCtx.arc(sx,sy,R,0,Math.PI*2); fogCtx.fill();
    };
    // Cahaya karakter kecil & redup (seperti lilin kecil, hanya menerangi sekitar tubuh karakter)
    if(!IS_SPECTATOR) hole(player.x, player.y-8, 20 + Math.sin(T*3)*1, 0.15);
    for(const id in otherPlayers){
      const op = otherPlayers[id];
      if(!isVisibleOther(op)) continue;
      hole(op.x, op.y-8, 16, 0.15);
    }
    // Lentera dinding labirin & pintu finish
    for(const l of G.lanterns) hole(l.tx*TILE+8, l.ty*TILE+2, 34+Math.sin(T*4+l.ph)*1.8);
    hole(G.exit.tx*TILE+8, G.exit.ty*TILE, 36);
    ctx.setTransform(1,0,0,1,0,0);
    ctx.drawImage(fogCv,0,0);
  }
  ctx.setTransform(1,0,0,1,0,0);

  // Label nama pemain sendiri (penonton tidak punya karakter)
  const px = ox + player.x*S, py = oy + (player.y-25)*S;
  if(!IS_SPECTATOR){
    ctx.font = `800 ${S>2?12:11}px Nunito, sans-serif`;
    const myTag = (IS_HOST ? '👑 ' : '') + player.name + (IS_HOST ? ' (Guru)' : '');
    const tw = ctx.measureText(myTag).width;
    ctx.fillStyle = IS_HOST ? 'rgba(217,119,6,.95)' : 'rgba(37,99,235,.92)';
    roundRect(ctx, px-tw/2-8, py-16, tw+16, 18, 9); ctx.fill();
    ctx.fillStyle='#fff'; ctx.textAlign='center'; ctx.textBaseline='middle'; ctx.fillText(myTag, px, py-6.5);
    ctx.textBaseline='alphabetic';
  }

  // Label nama pemain lain (murid)
  for(const id in otherPlayers){
    const op = otherPlayers[id];
    if(!isVisibleOther(op)) continue;
    const opx = ox + op.x*S, opy = oy + (op.y-25)*S;
    ctx.font = `800 ${S>2?11:10}px Nunito, sans-serif`;
    const opTag = (op.isHost ? '👑 ' : '') + op.name + (op.isHost ? ' (Guru)' : '');
    const optw = ctx.measureText(opTag).width;
    ctx.fillStyle = op.isHost ? 'rgba(217,119,6,.95)' : 'rgba(79,70,229,.92)';
    roundRect(ctx, opx-optw/2-8, opy-16, optw+16, 18, 9); ctx.fill();
    ctx.fillStyle='#fff'; ctx.textAlign='center'; ctx.textBaseline='middle'; ctx.fillText(opTag, opx, opy-6.5);
    ctx.textBaseline='alphabetic';
  }

  if(player.emote && !IS_SPECTATOR){
    const s = S*1.2, im = player.emote.img, a = Math.min(1, player.emote.t*3);
    ctx.globalAlpha=a; ctx.imageSmoothingEnabled=false;
    ctx.drawImage(im, px-im.width*s/2, py-20-im.height*s - Math.sin((2.2-player.emote.t)*8)*2, im.width*s, im.height*s);
    ctx.globalAlpha=1;
  }

  const pr = $('prompt');
  if(player.target && !modalOpen && !IS_SPECTATOR){
    const o = player.target.obj;
    pr.classList.remove('hidden');
    pr.style.left = (ox+(o.tx*TILE+8)*S)+'px'; pr.style.top = (oy+(o.ty*TILE-10)*S)+'px';
    const touchDevice = matchMedia('(pointer:coarse)').matches;
    const keyLabel = touchDevice ? 'Ketuk E' : 'Tekan E';
    if(IS_HOST){
      pr.textContent = keyLabel + (player.target.kind==='gate'?' · Buka Gerbang (Kunci Guru 👑)':' · Buka Peti (Kunci Guru 👑)');
    } else {
      pr.textContent = keyLabel + (player.target.kind==='gate'?' · Buka gerbang':' · Buka peti');
    }
  } else pr.classList.add('hidden');
}

function roundRect(c,x,y,w,h,r){ c.beginPath(); c.roundRect ? c.roundRect(x,y,w,h,r) : c.rect(x,y,w,h); }

function drawPlayer(){
  const row = {down:0,left:1,right:2,up:3}[player.dir];
  const col = player.moving ? Math.floor(player.anim)%4 : 0;
  const x = Math.round(player.x), y = Math.round(player.y);
  ctx.drawImage(IMG['karakter/bayangan'], x-8, y-4);
  if(G.boots>0 && player.moving){
    ctx.globalAlpha=.35; ctx.drawImage(IMG['karakter/'+player.char], col*16,row*24,16,24, x-8-DIRV[player.dir][0]*4, y-24-DIRV[player.dir][1]*3,16,24); ctx.globalAlpha=1;
  }
  ctx.drawImage(IMG['karakter/'+player.char], col*16,row*24,16,24, x-8, y-24,16,24);
}

function drawOtherPlayer(op){
  const row = {down:0,left:1,right:2,up:3}[op.dir || 'down'];
  const col = op.moving ? Math.floor((Date.now()/150)%4) : 0;
  const x = Math.round(op.x), y = Math.round(op.y);
  if(IMG['karakter/bayangan']) ctx.drawImage(IMG['karakter/bayangan'], x-8, y-4);
  const chKey = 'karakter/' + (op.char || 'siswa_putra_1');
  const chImg = IMG[chKey] || IMG['karakter/' + CHAR_LIST[0]];
  if(chImg){
    ctx.drawImage(chImg, col*16, row*24, 16, 24, x-8, y-24, 16, 24);
  }
}

/* ================= MINIMAP ================= */
const mm = $('minimap'), mctx = mm.getContext('2d');
function drawMinimap(){
  if(!G) return;
  const ms = Math.max(1, Math.floor(Math.min(160/G.W, 112/G.H)));
  const w = G.W*ms, h = G.H*ms;
  if(mm.width!==w||mm.height!==h){ mm.width=w; mm.height=h; mm.style.width=(w*Math.min(1.5,150/w*1.0))+'px'; }
  const th = THEMES[selTheme] || THEMES.taman;
  mctx.fillStyle = th.bg; mctx.fillRect(0,0,w,h);
  for(let y=0;y<G.H;y++) for(let x=0;x<G.W;x++){
    if(fogOn && !G.explored[y][x]) continue;
    mctx.fillStyle = G.g[y][x] ? th.wallColor : th.floorColor;
    mctx.fillRect(x*ms,y*ms,ms,ms);
  }
  const vis=(x,y)=>!fogOn||G.explored[y][x];
  for(const g of G.gates) if(vis(g.tx,g.ty)){ mctx.fillStyle=g.state==='locked'?'#f59e0b':'#22c55e'; mctx.fillRect(g.tx*ms,g.ty*ms,ms,ms); }
  for(const c of G.chests) if(vis(c.tx,c.ty)){ mctx.fillStyle=c.state==='closed'?'#a855f7':'#64748b'; mctx.fillRect(c.tx*ms,c.ty*ms,ms,ms); }
  if(vis(G.exit.tx, G.exit.ty)){ mctx.fillStyle='#fde047'; mctx.fillRect(G.exit.tx*ms-1,G.exit.ty*ms-1,ms+2,ms+2); }
  const blink = Math.floor(performance.now()/300)%2;
  mctx.fillStyle = blink?'#60a5fa':'#ffffff';
  mctx.fillRect(Math.floor(player.x/TILE)*ms-1, Math.floor((player.y-3)/TILE)*ms-1, ms+2, ms+2);

  // Titik posisi murid / host lain di minimap
  for(const id in otherPlayers){
    const op = otherPlayers[id];
    if(!isVisibleOther(op)) continue;
    mctx.fillStyle = String(op.id) === String(spectateTargetId) ? '#f59e0b' : '#38bdf8';
    mctx.fillRect(Math.floor(op.x/TILE)*ms-1, Math.floor((op.y-3)/TILE)*ms-1, ms+2, ms+2);
  }
}

/* ================= HUD ================= */
function updateHUD(){
  if(IS_HOST){
    const sc = $('hudScore');
    if(sc && sc.parentElement) sc.parentElement.innerHTML = '👑 <span>HOST</span>';
  } else {
    $('hudScore').textContent = G.score;
  }
  $('hintBadge').textContent = G.hints;
  const next = G.gates.find(o=>o.state==='locked');
  $('bubbles').innerHTML = G.gates.map(o=>`<div class="bub ${o.state==='open'?'open':(o===next?'next':'')}">${o.state==='open'?'✓':o.n}</div>`).join('') +
    `<div class="bub ${next?'':'next'}" title="Finish">🏁</div>`;
}
function updateTime(){
  if(!G) return;
  if(IS_HOST){
    $('hudTime').textContent = fmtTime(G.t);
    $('timeChip').classList.remove('low');
  } else {
    $('hudTime').textContent = fmtTime(G.timeLeft);
    $('timeChip').classList.toggle('low', G.timeLeft<=20);
  }
}
function toast(msg, bad){
  const t = document.createElement('div');
  t.className='toast panel'; t.textContent=msg;
  if(bad) t.style.borderColor='#f87171';
  document.body.appendChild(t); setTimeout(()=>t.remove(), 2600);
}

/* ================= ALUR GAME ================= */
async function startLevel(li){
  selLevel = li;
  G = buildLevel(li);
  buildStatic();
  player = {x:G.start.x*TILE+8, y:G.start.y*TILE+13, dir:'down', moving:false, anim:0, bump:0, cool:0,
            char: CHAR_LIST[selChar], name:'Pemain', emote:null, target:null};
  if(IS_HOST){
    player.name = (CFG.playerName || 'Guru (Host)').slice(0,16);
    $('hudName').textContent = player.name + ' (Guru)';
    $('hudLevel').textContent = IS_SPECTATOR ? `👁 Mode Penonton · Level ${LEVELS[li].name}` : '👑 Host Pengawas';
  } else {
    player.name = ($('nameInput').value.trim() || CFG.playerName || 'Pemain').slice(0,16);
    $('hudName').textContent = player.name;
    const th = THEMES[selTheme] || THEMES.taman;
    $('hudLevel').textContent = `${th.icon} Level ${LEVELS[li].name}`;
  }
  camX = player.x; camY = player.y;
  particles=[]; floaters=[];
  const ac = $('avatarCv').getContext('2d'); ac.imageSmoothingEnabled=false; ac.clearRect(0,0,16,14);
  ac.drawImage(IMG['karakter/'+player.char],0,0,16,14,0,0,16,14);
  $('menu').classList.add('hidden'); $('hud').classList.remove('hidden');
  running = true; paused = false; modalOpen = false;
  updateHUD(); updateTime();
  startSyncLoop();
  setupSpectatorPanel();
  const th = THEMES[selTheme] || THEMES.taman;
  if(IS_HOST){
    toast('👑 Bergabung sebagai Host / Guru · Mode Jelajah Bebas');
  } else {
    toast(`${th.icon} Level ${LEVELS[li].name} (${th.name}): lewati ${G.gates.length} gerbang kuis & capai FINISH!`);
  }
}

function endLevel(win){
  if(G.finished) return;
  G.finished = true; running = false;
  for(const k in keys) keys[k]=false;

  if(IS_HOST){
    $('overlayRoot').innerHTML = `<div class="overlay"><div class="modal" style="max-width:440px;text-align:center;">
      <div style="font-size:3.2rem;margin-bottom:8px">🏁</div>
      <div class="title" style="font-size:2rem;color:#fde68a;">GARIS FINISH TERCAPAI!</div>
      <p class="sub" style="margin:10px 0 20px;">Anda telah meninjau seluruh labirin kuis hingga garis finish sebagai Guru / Host.</p>
      <div class="row">
        <a href="{{ route('game.teacher-monitor', $room->code ?? $room->room_code ?? '682910') }}" class="btn" style="background:#4F46E5;color:white;text-decoration:none;flex:1;">📊 Ke Monitor Guru</a>
        <button type="button" class="btn green" id="againHost" style="flex:1;">🔁 Jelajah Lagi</button>
      </div>
    </div></div>`;
    modalOpen = true;
    $('againHost').onclick = ()=>{ $('overlayRoot').innerHTML=''; startLevel(G.li); };
    return;
  }

  const timeBonus = win ? Math.floor(G.timeLeft)*2 : 0;
  if(win){ G.score += 200 + timeBonus; SFX.win(); } else SFX.bad();
  const totalQ = G.answers.length, okQ = G.answers.filter(a=>a.benar).length;
  const acc = totalQ ? Math.round(okQ/totalQ*100) : 0;
  const gatesOpen = G.gates.filter(o=>o.state==='open').length;
  const wrong = G.answers.filter(a=>!a.benar);

  sendProgressUpdate(G.score, gatesOpen);

  if (!IS_HOST && typeof window.showStudentEvaluationModal === 'function') {
    modalOpen = true;
    window.showStudentEvaluationModal({
      studentName: player.name,
      score: G.score,
      totalQuestions: G.gates.length,
      correctCount: okQ,
      rank: window.myCurrentRank || 1,
      totalStudents: window.myTotalParticipants || 1,
      answers: G.answers.map(a => ({
        question: a.soal,
        selectedOption: a.pilihan,
        correctKey: a.kunci,
        isCorrect: a.benar,
        explanation: a.pembahasan || ''
      }))
    });
    return;
  }

  const hasNext = win && G.li < LEVELS.length-1;
  $('overlayRoot').innerHTML = `<div class="overlay"><div class="modal">
    <div style="text-align:center;font-size:3rem;margin-bottom:8px">${win?'🏆':'⏰'}</div>
    <div class="title" style="font-size:2rem">${win?'BERHASIL KELUAR!':'WAKTU HABIS'}</div>
    <p class="sub" style="margin:8px 0 0">${win?`Hebat, ${esc(player.name)}! Bonus sisa waktu +${timeBonus}.`:`Gerbang terbuka ${gatesOpen} dari ${G.gates.length}. Terus berjuang!`}</p>
    <div class="stats">
      <div class="stat"><b>${G.score}</b><span>SKOR AKHIR</span></div>
      <div class="stat"><b>${okQ}/${totalQ}</b><span>JAWABAN BENAR</span></div>
      <div class="stat"><b>${acc}%</b><span>AKURASI</span></div>
      <div class="stat"><b>${G.starsGot}</b><span>BINTANG</span></div>
    </div>
    ${wrong.length?`<div style="font-weight:800;margin-top:10px">📚 Evaluasi Soal yang Belum Tepat:</div><div class="wrong-list">${wrong.map(a=>`<div class="wrong-item">${esc(a.soal)}<br><span style="color:#f87171">Jawabanmu: ${esc(a.pilihan)}</span> · Kunci: <em>${esc(a.kunci)}</em>${a.pembahasan?`<br><span style="color:#94a3b8;font-size:0.85rem">${esc(a.pembahasan)}</span>`:''}</div>`).join('')}</div>`:''}
    <div class="row">
      <a href="{{ Auth::check() ? route('games.index') : url('/') }}" class="btn ghost" style="text-decoration:none;">{{ Auth::check() ? '🎮 Katalog Game' : '🏠 Ke Beranda' }}</a>
      <button type="button" class="btn ${hasNext?'ghost':''}" id="again">🔁 Main Lagi</button>
      ${hasNext?`<button type="button" class="btn green" id="nextLv">Level ${LEVELS[G.li+1].name} ▶</button>`:''}
    </div>
  </div></div>`;
  modalOpen = true;
  $('again').onclick = ()=>{ $('overlayRoot').innerHTML=''; startLevel(G.li); };
  if(hasNext) $('nextLv').onclick = ()=>{ $('overlayRoot').innerHTML=''; startLevel(G.li+1); };
}

function openPause(){
  if(!running || modalOpen) return;
  paused = true; modalOpen = true;
  const exitBtnHtml = IS_HOST ? `<a href="{{ Auth::check() ? route('games.index') : url('/') }}" class="btn ghost" style="text-decoration:none;">{{ Auth::check() ? '🎮 Katalog Game' : '🏠 Ke Beranda' }}</a>` : '';
  $('overlayRoot').innerHTML = `<div class="overlay"><div class="modal" style="max-width:380px;text-align:center">
    <div class="title" style="font-size:2rem">JEDA GAME</div>
    <p class="sub" style="margin:10px 0 20px;">Permainan dihentikan sementara.</p>
    <div class="row">
      ${exitBtnHtml}
      <button type="button" class="btn green" id="pResume" style="flex:1;">▶ Lanjut Main</button>
    </div>
  </div></div>`;
  $('pResume').onclick = ()=>{ $('overlayRoot').innerHTML=''; paused=false; modalOpen=false; };
}

function showMenu(){
  running = false;
  $('hud').classList.add('hidden'); $('prompt').classList.add('hidden');
  $('menu').classList.remove('hidden');
}

function buildMenu(){
  if(CFG.playerName) $('nameInput').value = CFG.playerName;
  $('fogToggle').checked = CFG.fog !== false;
  const grid = $('charGrid');
  grid.innerHTML = '';
  CHAR_LIST.forEach((c,i)=>{
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'char'+(i===selChar?' sel':''); b.title = c.replace(/_/g,' ');
    const cc = document.createElement('canvas'); cc.width=16; cc.height=24;
    const x = cc.getContext('2d'); x.imageSmoothingEnabled=false;
    x.drawImage(IMG['karakter/'+c],0,0,16,24,0,0,16,24);
    b.appendChild(cc);
    b.onclick = ()=>{ selChar=i; grid.querySelectorAll('.char').forEach((e,j)=>e.classList.toggle('sel',j===i)); SFX.pop(); };
    grid.appendChild(b);
  });

  const tGrid = $('themeGrid');
  if(tGrid){
    tGrid.innerHTML = '';
    Object.keys(THEMES).forEach(k=>{
      const th = THEMES[k];
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'theme-card' + (k === selTheme ? ' sel' : '');
      btn.innerHTML = `
        <div class="theme-thumb"><img src="${th.preview}" alt="${th.name}"></div>
        <div class="theme-label">${th.icon} <span>${th.name}</span></div>
        <span class="theme-badge">${th.badge}</span>
      `;
      btn.onclick = ()=>{
        selTheme = k;
        tGrid.querySelectorAll('.theme-card').forEach((el, idx)=>el.classList.toggle('sel', Object.keys(THEMES)[idx] === k));
        const sub = $('menuSub');
        if(sub) sub.textContent = `${th.desc} · {{ $room->title }} ({{ $room->subject }})`;
        SFX.pop();
      };
      tGrid.appendChild(btn);
    });
  }
  if($('menuSub')) $('menuSub').textContent = `{{ $room->title }} ({{ $room->subject }}) · Silakan pilih karakter Anda`;

  document.querySelectorAll('#levelSeg button').forEach(b=>b.onclick=()=>{
    selLevel = +b.dataset.l;
    document.querySelectorAll('#levelSeg button').forEach(x=>x.classList.toggle('sel',x===b));
  });
  $('startBtn').onclick = ()=>{ fogOn = $('fogToggle').checked; startLevel(selLevel); };
  $('emoteBar').innerHTML = EMOTES.map((e,i)=>`<button type="button" class="emo" data-e="${e}" title="Emote ${i+1}"><img src="${IMG['emote/emote_'+e].src}" alt="${e}"></button>`).join('');
  $('emoteBar').querySelectorAll('.emo').forEach(b=>b.onclick=()=>showEmote(b.dataset.e));
  $('hintBtn').onclick = useHint;
  $('soundBtn').onclick = ()=>{ soundOn=!soundOn; $('soundBtn').textContent = soundOn?'🔊':'🔇'; };
  $('fsBtn').onclick = ()=>{ if(!document.fullscreenElement) document.documentElement.requestFullscreen?.(); else document.exitFullscreen?.(); };
  $('pauseBtn').onclick = openPause;
}

/* ================= LOOP ================= */
let last = performance.now(), mmT = 0, hudT = 0;
function loop(now){
  const dt = Math.min(0.05, (now-last)/1000); last = now;
  update(dt);
  smoothOtherPlayers();
  render();
  mmT += dt; hudT += dt;
  if(running && mmT>0.15){ mmT=0; drawMinimap(); }
  if(running && hudT>0.2){ hudT=0; updateTime(); }
  requestAnimationFrame(loop);
}

(async function init(){
  resize();
  const failed = await loadAssets();
  if(failed.length){
    $('loadmsg').innerHTML = `⚠️ ${failed.length} aset gagal dimuat.<br>Periksa folder aset labirin.`;
    return;
  }
  QALL = await loadQuestions();
  $('loading').classList.add('hidden');
  buildMenu(); setupTouch();
  if(IS_HOST){
    fogOn = !IS_SPECTATOR; // penonton melihat seluruh labirin
    startLevel(0);
  } else {
    showMenu();
  }
  requestAnimationFrame(loop);
})();
</script>

<!-- Student Evaluation & Selesai Modal -->
@include('partials.game.student-evaluation-modal')

<!-- Host Leaderboard & Controls -->
@include('game.partials.host-game-controls')
@include('game.partials.hud', ['hud' => [
    'name' => $playerName ?? 'Pemain',
    'subSource' => '#hudLevel',
    'stats' => [
        ['label' => 'Bintang', 'source' => '#hudScore', 'value' => '0'],
        ['label' => 'Waktu', 'source' => '#hudTime', 'value' => '0:00'],
        ['label' => 'Petunjuk', 'source' => '#hintBadge', 'value' => '0'],
    ],
    'buttons' => [
        ['icon' => 'lightbulb', 'label' => 'Petunjuk', 'target' => '#hintBtn'],
        ['icon' => 'volume', 'label' => 'Suara', 'target' => '#soundBtn'],
        ['icon' => 'maximize', 'label' => 'Layar penuh', 'target' => '#fsBtn'],
        ['icon' => 'settings', 'label' => 'Jeda / menu', 'target' => '#pauseBtn'],
    ],
    'hide' => ['#hud .hud-tl', '#hud .hud-tr'],
    'more' => ['#emoteBar', '#hud .hud-br'],
    // Petunjuk keyboard (panjang) tidak menabrak bar emote: dibuka lewat "Lainnya"
    'moreAlways' => ['#hud .hud-bl'],
    'belowHud' => ['#hud .hud-tc'],
    // Tombol sentuh (LARI/E) tidak tampil selama layar pilih karakter terbuka
    'css' => 'body.has-qm-hud:has(#menu:not(.hidden)) #touch{display:none !important} body.has-qm-hud #menu{padding-top:calc(var(--qm-hud-h) + 8px) !important}',
]])
</body>
</html>
