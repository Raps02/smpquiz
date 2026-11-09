<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>🧩 Block Blast (Tactile 3D) - {{ $room->title ?? $room->quiz_title ?? 'Kuis Edukasi SMP' }}</title>
  @include('partials.prevent-back-cache')
  <!-- Tailwind CSS -->
  <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
  <!-- Google Fonts: Inter & Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=Plus+Jakarta+Sans:wght@700;800;900&display=swap" rel="stylesheet">
  <style>
    * {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      touch-action: none;
      user-select: none;
      -webkit-user-select: none;
      -webkit-touch-callout: none;
    }

    /* Modal (soal, hasil, pemberitahuan) tetap bisa di-scroll di HP.
       touch-action: none di atas hanya dibutuhkan untuk papan & kotak balok. */
    #intervalQuizModal, #intervalQuizModal *,
    #studentEvaluationModal, #studentEvaluationModal *,
    #sessionClosedModal, #sessionClosedModal * {
      touch-action: pan-y;
    }

    /* Ukuran kotak papan mengikuti layar: besar di HP, tetap muat setinggi layar. */
    :root {
      --bb-cell: clamp(26px, min(calc((100vw - 64px) / 8.9), calc((100vh - 300px - var(--bb-host-offset, 0px)) / 8.9)), 46px);
    }
    .bb-cell {
      width: var(--bb-cell);
      height: var(--bb-cell);
    }

    /* Tactile Skeuomorphic Room/Tabletop Atmosphere */
    body {
      background: radial-gradient(circle at 50% 30%, #291b12 0%, #170e08 60%, #0c0704 100%);
      min-height: 100vh;
      overflow: hidden;
      position: relative;
    }

    /* Wood grain ambient overlay */
    body::before {
      content: '';
      position: fixed;
      inset: 0;
      background-image: 
        radial-gradient(ellipse at 50% 0%, rgba(255, 215, 150, 0.08) 0%, transparent 70%),
        repeating-linear-gradient(45deg, rgba(255,255,255,0.012) 0px, rgba(255,255,255,0.012) 2px, transparent 2px, transparent 8px);
      pointer-events: none;
    }

    /* ==========================================================================
       TACTILE 3D / SKEUOMORPHIC BLOCK STYLES
       Multi-layered bevel, glossy gel-specular caps, deep edge emboss
       ========================================================================== */
    .tactile-block {
      position: relative;
      border-radius: 8px;
      transform: translateZ(0);
      transition: transform 0.1s ease, filter 0.15s ease;
      box-shadow: 
        0 4px 6px -1px rgba(0, 0, 0, 0.5),
        0 2px 3px rgba(0, 0, 0, 0.4),
        inset 0 1px 1px rgba(255, 255, 255, 0.75),
        inset 0 -3px 3px rgba(0, 0, 0, 0.35);
    }

    /* Glossy glass/gem top-dome highlight */
    .tactile-block::before {
      content: '';
      position: absolute;
      top: 2px;
      left: 3px;
      right: 3px;
      height: 42%;
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.65) 0%, rgba(255, 255, 255, 0.08) 100%);
      border-radius: 5px 5px 8px 8px;
      pointer-events: none;
    }

    /* Subtle bottom bounce-light reflex */
    .tactile-block::after {
      content: '';
      position: absolute;
      bottom: 1.5px;
      left: 15%;
      right: 15%;
      height: 2px;
      background: rgba(255, 255, 255, 0.3);
      border-radius: 9999px;
      filter: blur(0.5px);
      pointer-events: none;
    }

    /* Jewel Color Themes */
    .block-cyan {
      background: linear-gradient(180deg, #38bdf8 0%, #0284c7 50%, #0369a1 100%);
      border: 1px solid #7dd3fc;
      box-shadow: 0 4px 6px rgba(2, 132, 199, 0.4), inset 0 2px 2px rgba(255,255,255,0.7), inset 0 -3px 4px #075985;
    }
    .block-orange {
      background: linear-gradient(180deg, #fb923c 0%, #ea580c 50%, #c2410c 100%);
      border: 1px solid #fdba74;
      box-shadow: 0 4px 6px rgba(234, 88, 12, 0.4), inset 0 2px 2px rgba(255,255,255,0.7), inset 0 -3px 4px #9a3412;
    }
    .block-purple {
      background: linear-gradient(180deg, #c084fc 0%, #9333ea 50%, #7e22ce 100%);
      border: 1px solid #d8b4fe;
      box-shadow: 0 4px 6px rgba(147, 51, 234, 0.4), inset 0 2px 2px rgba(255,255,255,0.7), inset 0 -3px 4px #6b21a8;
    }
    .block-yellow {
      background: linear-gradient(180deg, #fde047 0%, #eab308 50%, #ca8a04 100%);
      border: 1px solid #fef08a;
      box-shadow: 0 4px 6px rgba(202, 138, 4, 0.4), inset 0 2px 2px rgba(255,255,255,0.85), inset 0 -3px 4px #a16207;
    }
    .block-green {
      background: linear-gradient(180deg, #4ade80 0%, #16a34a 50%, #15803d 100%);
      border: 1px solid #86efac;
      box-shadow: 0 4px 6px rgba(22, 163, 74, 0.4), inset 0 2px 2px rgba(255,255,255,0.7), inset 0 -3px 4px #166534;
    }
    .block-pink {
      background: linear-gradient(180deg, #f472b6 0%, #db2777 50%, #be185d 100%);
      border: 1px solid #fbcfe8;
      box-shadow: 0 4px 6px rgba(219, 39, 119, 0.4), inset 0 2px 2px rgba(255,255,255,0.7), inset 0 -3px 4px #9d174d;
    }
    .block-red {
      background: linear-gradient(180deg, #f87171 0%, #dc2626 50%, #b91c1c 100%);
      border: 1px solid #fca5a5;
      box-shadow: 0 4px 6px rgba(220, 38, 38, 0.4), inset 0 2px 2px rgba(255,255,255,0.7), inset 0 -3px 4px #991b1b;
    }
    .block-blue {
      background: linear-gradient(180deg, #60a5fa 0%, #2563eb 50%, #1d4ed8 100%);
      border: 1px solid #93c5fd;
      box-shadow: 0 4px 6px rgba(37, 99, 235, 0.4), inset 0 2px 2px rgba(255,255,255,0.7), inset 0 -3px 4px #1e40af;
    }

    /* Recessed Inset Grid Cell */
    .recessed-slot {
      background: radial-gradient(circle at 50% 50%, #18120e 0%, #120b08 100%);
      box-shadow: 
        inset 0 3px 5px rgba(0, 0, 0, 0.85),
        inset 0 -1px 2px rgba(255, 255, 255, 0.08),
        0 1px 0 rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(40, 26, 17, 0.85);
      border-radius: 8px;
    }

    /* Hover Ghost Placement */
    .ghost-block {
      background: radial-gradient(circle at 50% 40%, rgba(255, 255, 255, 0.35) 0%, rgba(255, 255, 255, 0.12) 100%) !important;
      border: 2px dashed rgba(255, 255, 255, 0.9) !important;
      box-shadow: 0 0 12px rgba(255, 255, 255, 0.5), inset 0 0 6px rgba(255, 255, 255, 0.3) !important;
      transform: scale(0.95);
    }

    /* Skeuomorphic Wooden & Leather Panels */
    .wood-board-case {
      background: linear-gradient(145deg, #422818 0%, #2c1a10 50%, #1a0f09 100%);
      border: 3px solid #5a3720;
      box-shadow: 
        0 16px 32px rgba(0, 0, 0, 0.85),
        0 4px 8px rgba(0, 0, 0, 0.5),
        inset 0 2px 3px rgba(255, 230, 190, 0.25),
        inset 0 -3px 6px rgba(0, 0, 0, 0.85);
    }

    .leather-tray {
      background: radial-gradient(circle at 50% 30%, #24160e 0%, #160d08 100%);
      box-shadow: 
        inset 0 4px 8px rgba(0,0,0,0.85),
        inset 0 -1px 2px rgba(255,255,255,0.06),
        0 2px 4px rgba(0,0,0,0.5);
      border: 1px solid rgba(80, 50, 30, 0.4);
    }

    .metallic-badge {
      background: linear-gradient(180deg, #3d2c1f 0%, #1f140d 100%);
      border: 1px solid #784f32;
      box-shadow: 
        inset 0 1px 2px rgba(255, 255, 255, 0.2),
        inset 0 -2px 3px rgba(0, 0, 0, 0.6),
        0 3px 5px rgba(0, 0, 0, 0.5);
    }

    /* Blast Particle Canvas */
    #particleCanvas {
      pointer-events: none;
      position: absolute;
      top: 0;
      left: 0;
      z-index: 50;
    }

    /* Combo Floating Animation */
    @keyframes floatUpFade {
      0% { opacity: 0; transform: translateY(12px) scale(0.8); filter: drop-shadow(0 0 4px rgba(251, 146, 60, 0)); }
      25% { opacity: 1; transform: translateY(-4px) scale(1.15); filter: drop-shadow(0 0 16px rgba(251, 146, 60, 0.8)); }
      100% { opacity: 0; transform: translateY(-38px) scale(1.25); filter: drop-shadow(0 0 24px rgba(251, 146, 60, 0)); }
    }

    .combo-text {
      animation: floatUpFade 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* Subtle pulse when clearing lines */
    @keyframes cellPop {
      0% { transform: scale(1); }
      50% { transform: scale(1.2) rotate(2deg); filter: brightness(1.6); }
      100% { transform: scale(0); opacity: 0; }
    }
    .cell-clearing {
      animation: cellPop 0.22s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
    }
  </style>
</head>
<body class="flex flex-col items-center justify-between text-white p-2 sm:p-4 select-none h-screen w-full max-h-screen overflow-hidden">

  <!-- Particle overlay canvas -->
  <canvas id="particleCanvas"></canvas>

  <!-- Top Bar: Scores & Header -->
  <header class="w-full max-w-sm flex flex-col gap-1.5 pt-1 z-10 flex-shrink-0">
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-2">
        <!-- Embossed 3D Jewel Logo Icon -->
        <div class="w-8 h-8 rounded-lg tactile-block block-orange flex items-center justify-center shadow-lg">
          <svg class="w-4 h-4 text-white drop-shadow-md" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
          </svg>
        </div>
        <div>
          <h1 class="text-base sm:text-lg font-black tracking-tight text-amber-100 drop-shadow-[0_2px_4px_rgba(0,0,0,0.8)] leading-tight">
            BLOCK BLAST
          </h1>
          <span class="text-[9px] font-extrabold uppercase tracking-wider text-amber-400/90 flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 shadow-[0_0_6px_#fbbf24] animate-pulse"></span> {{ $playerName ?? 'Pemain Murid' }} (PIN: {{ $room->code ?? $room->room_code ?? 'DEMO' }})
          </span>
        </div>
      </div>

      <div class="flex gap-1.5">
        @if(!empty($isHost))
        <!-- Tombol Exit / Kembali (Hanya Guru/Host) -->
        <a href="{{ Auth::check() ? route('games.index') : url('/') }}" id="btnExitGame" class="w-8 h-8 rounded-lg metallic-badge flex items-center justify-center text-amber-200/80 hover:text-white transition active:scale-95" title="{{ Auth::check() ? 'Kembali ke Katalog Game' : 'Keluar ke Beranda' }}" onclick="return confirm('Apakah Anda yakin ingin keluar dari permainan?');">
          <svg class="w-4 h-4 drop-shadow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
          </svg>
        </a>
        @endif

        <!-- Sound Toggle -->
        <button id="soundBtn" class="w-8 h-8 rounded-lg metallic-badge flex items-center justify-center text-amber-200/80 hover:text-white transition active:scale-95" title="Mute/Unmute">
          <svg id="soundIcon" class="w-4 h-4 drop-shadow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072M18.364 5.636a9 9 0 010 12.728M11 5L6 9H2v6h4l5 4V5z"/>
          </svg>
        </button>

        <!-- Reset Button -->
        <button id="restartBtn" class="w-8 h-8 rounded-lg metallic-badge flex items-center justify-center text-amber-200/80 hover:text-white transition active:scale-95" title="Restart">
          <svg class="w-4 h-4 drop-shadow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
        </button>
      </div>
    </div>

    <!-- 3D Beveled Scoreboards & Quiz Progress Tracker -->
    <div class="grid grid-cols-3 gap-2">
      <div class="metallic-badge rounded-xl px-2.5 py-1.5 flex flex-col justify-center items-center">
        <span class="text-[8px] font-black uppercase tracking-widest text-amber-400/80">Skor Balok</span>
        <span id="scoreDisplay" class="text-lg sm:text-xl font-black text-amber-300 tracking-tight leading-none drop-shadow-[0_2px_8px_rgba(251,191,36,0.4)]">0</span>
      </div>
      <div class="metallic-badge rounded-xl px-2.5 py-1.5 flex flex-col justify-center items-center">
        <span class="text-[8px] font-black uppercase tracking-widest text-amber-400/80">Skor Terbaik</span>
        <span id="highScoreDisplay" class="text-lg sm:text-xl font-black text-amber-100 tracking-tight leading-none drop-shadow-[0_2px_8px_rgba(255,255,255,0.3)]">0</span>
      </div>
      <!-- HUD Kuis Guru (soal muncul tiap 20 detik bermain) -->
      <div class="metallic-badge rounded-xl px-2.5 py-1.5 flex flex-col justify-center items-center relative overflow-hidden" title="Soal dari guru muncul setiap 20 detik bermain. Game selesai setelah semua soal terjawab.">
        <span class="text-[8px] font-black uppercase tracking-widest text-emerald-400/90 flex items-center gap-1">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
          Kuis Guru
        </span>
        <div class="flex items-center gap-1 mt-0.5">
          <span id="quizStreakCount" class="text-sm sm:text-base font-black text-emerald-300 font-mono">0</span>
          <span class="text-[10px] text-emerald-400/70 font-mono font-bold">/ <span id="quizTotalCount">10</span></span>
        </div>
        <span id="quizCountdownText" class="text-[9px] font-bold text-amber-200/70 font-mono leading-none">soal dalam 20s</span>
        <!-- Mini progress bar line at bottom -->
        <div class="absolute bottom-0 left-0 right-0 h-1 bg-black/40">
          <div id="quizProgressBar" class="h-full bg-gradient-to-r from-amber-400 to-emerald-400 transition-all duration-300" style="width: 0%;"></div>
        </div>
      </div>
    </div>
  </header>

  <!-- Glowing Combo Notification -->
  <div id="comboBanner" class="fixed top-24 pointer-events-none z-40 hidden flex-col items-center">
    <div class="px-5 py-2 rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-rose-600 shadow-[0_0_20px_rgba(249,115,22,0.85)] border border-amber-300 text-white font-black text-xl italic tracking-wider uppercase combo-text flex items-center gap-2">
      <span id="comboLabel">COMBO x2!</span>
    </div>
  </div>

  <!-- Center: Tactile 8x8 Board Container -->
  <main class="w-full flex flex-col items-center justify-center my-auto relative z-10 flex-shrink min-h-0">
    <div id="boardContainer" class="relative p-2 sm:p-2.5 rounded-2xl wood-board-case flex items-center justify-center">
      <!-- 8x8 Board Grid with Inset Mouldings -->
      <div id="boardGrid" class="grid grid-cols-8 gap-1 sm:gap-1.5">
        <!-- 64 cells generated by JavaScript -->
      </div>
    </div>
  </main>

  <!-- Bottom: 3-Slot Leather Piece Tray -->
  <footer class="w-full max-w-sm pb-2 pt-0.5 z-10 flex flex-col items-center flex-shrink-0">
    <div id="dockContainer" class="w-full grid grid-cols-3 gap-2 h-20 items-center justify-items-center">
      <!-- Slot 0 -->
      <div class="dock-slot w-full h-full rounded-xl leather-tray flex items-center justify-center p-1 relative overflow-hidden" data-slot="0"></div>
      <!-- Slot 1 -->
      <div class="dock-slot w-full h-full rounded-xl leather-tray flex items-center justify-center p-1 relative overflow-hidden" data-slot="1"></div>
      <!-- Slot 2 -->
      <div class="dock-slot w-full h-full rounded-xl leather-tray flex items-center justify-center p-1 relative overflow-hidden" data-slot="2"></div>
    </div>
    <div class="flex items-center gap-1.5 text-amber-200/50 text-[10px] mt-1 font-medium tracking-wide">
      <span>Sentuh kotak lalu geser ke papan</span>
      <span>&bull;</span>
      <span class="text-emerald-400/80 font-bold">Soal guru muncul tiap 20 detik</span>
    </div>
  </footer>

  <!-- ========================================================================== -->
  <!-- MODAL: INTERVAL QUIZ CHALLENGE (MUNCUL TIAP 20 DETIK BERMAIN)             -->
  <!-- ========================================================================== -->
  <div id="intervalQuizModal" class="fixed inset-0 z-50 bg-black/85 backdrop-blur-md flex justify-center p-4 overflow-y-auto hidden">
    <div class="my-auto w-full max-w-sm wood-board-case rounded-3xl p-5 text-center flex flex-col items-center shadow-2xl border-2 border-emerald-500/50">
      
      <!-- Jewel Quiz Icon -->
      <div class="w-14 h-14 rounded-2xl tactile-block block-green flex items-center justify-center text-white mb-2.5 shadow-lg relative">
        <svg class="w-7 h-7 drop-shadow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
        </svg>
        <span id="intervalQuizBadge" class="absolute -top-1.5 -right-1.5 min-w-5 h-5 px-1 rounded-full bg-amber-400 text-slate-900 font-black text-[10px] flex items-center justify-center shadow">1</span>
      </div>

      <div class="space-y-0.5 mb-3">
        <span class="text-[10px] font-extrabold uppercase tracking-widest text-emerald-400">Tantangan Kuis Berkala</span>
        <h2 class="text-xl font-black text-amber-100 tracking-tight drop-shadow">Soal Uji Pemahaman</h2>
        <p class="text-amber-200/70 text-xs">Waktunya soal dari guru! Jawab dengan benar untuk bonus +100 skor balok.</p>
      </div>

      <!-- Live Quiz Box -->
      <div id="intervalQuizCard" class="w-full leather-tray rounded-2xl p-4 text-left flex flex-col gap-3">
        <div class="flex items-center justify-between text-xs font-bold">
          <span class="text-amber-400" id="intervalQuizNumText">Soal #1</span>
          <div class="flex items-center gap-1 text-emerald-400 font-mono text-xs bg-emerald-950/60 px-2 py-0.5 rounded-md border border-emerald-500/30">
            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" stroke-opacity="0.3"></circle>
              <path stroke-linecap="round" d="M12 6v6l4 2"></path>
            </svg>
            <span id="intervalQuizTimerText">25s</span>
          </div>
        </div>

        <p id="intervalQuizQuestionText" class="text-sm font-bold text-amber-100 leading-snug">
          Pertanyaan kuis sedang dimuat...
        </p>

        <img id="intervalQuizImage" alt="Gambar soal" class="hidden w-full max-h-44 object-contain rounded-xl bg-black/30">

        <!-- Options Container -->
        <div id="intervalQuizOptionsContainer" class="flex flex-col gap-2 pt-1">
          <!-- Button options injected by JS -->
        </div>

        <!-- Explanation Box (Muncul bila salah/setelah jawab) -->
        <div id="intervalQuizExplanationBox" class="hidden p-3 rounded-xl bg-slate-900/90 border border-amber-500/40 text-xs text-amber-200/90 space-y-1">
          <div class="font-bold text-amber-300 flex items-center gap-1">
            <span>💡 Pembahasan:</span>
          </div>
          <p id="intervalQuizExplanationText" class="leading-relaxed"></p>
          <button id="btnContinueAfterQuiz" class="w-full mt-2 py-2 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs transition active:scale-95 shadow">
            Lanjut Main Balok ▶
          </button>
        </div>
      </div>

    </div>
  </div>

  <!-- Data dari Backend Guru -->
  <script>
    const ROOM_DATA = {
      code: "{{ $room->code ?? $room->room_code ?? 'DEMO' }}",
      title: "{{ $room->title ?? $room->quiz_title ?? 'Block Blast Edukasi' }}",
      subject: "{{ $room->subject ?? 'Materi Pembelajaran SMP' }}"
    };
    const CURRENT_PLAYER_NAME = "{{ $playerName ?? 'Pemain Murid' }}";
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const RAW_QUESTIONS = @json($questions ?? []);
    // Mode demo/preview tidak punya sesi di server: tidak ada kirim jawaban, polling, atau resume.
    const IS_DEMO = !ROOM_DATA.code || ROOM_DATA.code === 'DEMO' || ROOM_DATA.code === 'DEMO99' || !RAW_QUESTIONS.length;
    const STATE_KEY = `block_blast_state_${ROOM_DATA.code}`;
  </script>

  <script>
    /* ==========================================================================
       1. WEB AUDIO API SYNTHESIZER
       ========================================================================== */
    class SoundEngine {
      constructor() {
        this.ctx = null;
        this.muted = false;
      }

      init() {
        if (!this.ctx) {
          const AudioContext = window.AudioContext || window.webkitAudioContext;
          if (AudioContext) {
            this.ctx = new AudioContext();
          }
        }
        if (this.ctx && this.ctx.state === 'suspended') {
          this.ctx.resume();
        }
      }

      toggleMute() {
        this.muted = !this.muted;
        return this.muted;
      }

      playTone(freq, type = 'sine', duration = 0.15, vol = 0.12, pitchBend = 0) {
        if (this.muted) return;
        this.init();
        if (!this.ctx) return;

        try {
          const osc = this.ctx.createOscillator();
          const gain = this.ctx.createGain();
          const now = this.ctx.currentTime;

          osc.type = type;
          osc.frequency.setValueAtTime(freq, now);
          if (pitchBend !== 0) {
            osc.frequency.exponentialRampToValueAtTime(Math.max(20, freq + pitchBend), now + duration);
          }

          gain.gain.setValueAtTime(vol, now);
          gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

          osc.connect(gain);
          gain.connect(this.ctx.destination);

          osc.start(now);
          osc.stop(now + duration);
        } catch (e) {
          console.warn("Audio error:", e);
        }
      }

      playPlace() {
        this.playTone(180, 'triangle', 0.08, 0.2, -60);
      }

      playLineClear(chordIndex = 0) {
        if (this.muted) return;
        this.init();
        if (!this.ctx) return;

        const notes = [
          [261.63, 329.63, 392.00],        // C Major
          [329.63, 392.00, 523.25],        // E - G - C
          [392.00, 523.25, 659.25],        // G - C - E
          [523.25, 659.25, 783.99, 1046.5] // High celebration
        ];

        const chord = notes[Math.min(chordIndex, notes.length - 1)];
        chord.forEach((freq, idx) => {
          setTimeout(() => {
            this.playTone(freq, 'sine', 0.28, 0.12, 10);
          }, idx * 45);
        });
      }

      playCombo(comboCount) {
        if (this.muted) return;
        const base = 440;
        const factor = Math.min(comboCount, 6);
        this.playTone(base + factor * 65, 'triangle', 0.35, 0.15, 80);
      }

      playRevive() {
        [440, 554, 659, 880].forEach((freq, i) => {
          setTimeout(() => this.playTone(freq, 'triangle', 0.25, 0.15), i * 70);
        });
      }

      playFail() {
        this.playTone(160, 'sawtooth', 0.3, 0.15, -70);
      }
    }

    const audio = new SoundEngine();

    /* ==========================================================================
       2. PIECE SHAPES & THEMES
       ========================================================================== */
    const PIECE_DEFINITIONS = [
      // 1x1 Dot
      { name: 'dot', color: 'block-yellow', matrix: [[1]] },
      // 2-Lines
      { name: 'line2_h', color: 'block-cyan', matrix: [[1, 1]] },
      { name: 'line2_v', color: 'block-cyan', matrix: [[1], [1]] },
      // 3-Lines
      { name: 'line3_h', color: 'block-blue', matrix: [[1, 1, 1]] },
      { name: 'line3_v', color: 'block-blue', matrix: [[1], [1], [1]] },
      // 4-Lines
      { name: 'line4_h', color: 'block-purple', matrix: [[1, 1, 1, 1]] },
      { name: 'line4_v', color: 'block-purple', matrix: [[1], [1], [1], [1]] },
      // 5-Lines
      { name: 'line5_h', color: 'block-pink', matrix: [[1, 1, 1, 1, 1]] },
      { name: 'line5_v', color: 'block-pink', matrix: [[1], [1], [1], [1], [1]] },
      // Squares
      { name: 'square2', color: 'block-orange', matrix: [[1, 1], [1, 1]] },
      { name: 'square3', color: 'block-red', matrix: [[1, 1, 1], [1, 1, 1], [1, 1, 1]] },
      // Corner 2x2
      { name: 'corner_tl', color: 'block-green', matrix: [[1, 1], [1, 0]] },
      { name: 'corner_tr', color: 'block-green', matrix: [[1, 1], [0, 1]] },
      { name: 'corner_bl', color: 'block-green', matrix: [[1, 0], [1, 1]] },
      { name: 'corner_br', color: 'block-green', matrix: [[0, 1], [1, 1]] },
      // L-Shapes 3x2
      { name: 'L1', color: 'block-pink', matrix: [[1, 0], [1, 0], [1, 1]] },
      { name: 'L2', color: 'block-pink', matrix: [[0, 1], [0, 1], [1, 1]] },
      { name: 'L3', color: 'block-pink', matrix: [[1, 1, 1], [1, 0, 0]] },
      { name: 'L4', color: 'block-pink', matrix: [[1, 1, 1], [0, 0, 1]] },
      // T-Shapes
      { name: 'T1', color: 'block-purple', matrix: [[1, 1, 1], [0, 1, 0]] },
      { name: 'T2', color: 'block-purple', matrix: [[0, 1, 0], [1, 1, 1]] },
      { name: 'T3', color: 'block-purple', matrix: [[1, 0], [1, 1], [1, 0]] }
    ];

    /* ==========================================================================
       3. NORMALISASI SOAL KUIS DARI GURU
       ========================================================================== */
    const DEFAULT_FALLBACK_QUESTIONS = [
      {
        question: "Organel sel yang berfungsi sebagai tempat berlangsungnya fotosintesis adalah...",
        options: ["Mitokondria", "Kloroplas", "Ribosom", "Badan Golgi"],
        answer: 1,
        explanation: "Kloroplas mengandung pigmen klorofil yang menyerap cahaya matahari untuk fotosintesis.",
        duration: 20
      },
      {
        question: "Hasil dari (-12) + 7 × (-3) adalah...",
        options: ["-33", "-9", "9", "33"],
        answer: 0,
        explanation: "Hitung perkalian terlebih dahulu: 7 × (-3) = -21, lalu (-12) + (-21) = -33.",
        duration: 20
      },
      {
        question: "Lambang unsur kimia untuk Emas murni adalah...",
        options: ["Ag", "Fe", "Au", "Pb"],
        answer: 2,
        explanation: "Au berasal dari kata Latin 'Aurum' yang berarti emas berkilau.",
        duration: 20
      },
      {
        question: "Planet terdekat dari Matahari dalam sistem tata surya adalah...",
        options: ["Venus", "Merkurius", "Mars", "Bumi"],
        answer: 1,
        explanation: "Merkurius berjarak sekitar 57,9 juta km dari Matahari.",
        duration: 20
      }
    ];

    const QUIZ_QUESTIONS = (Array.isArray(RAW_QUESTIONS) && RAW_QUESTIONS.length > 0)
      ? RAW_QUESTIONS.map(q => {
          const qText = q.pertanyaan || q.question || 'Pertanyaan Kuis';
          const exp = q.pembahasan || q.explanation || 'Jawaban telah diverifikasi oleh Guru.';
          let options = [];
          let correctIndex = 0;

          if (Array.isArray(q.pilihan)) {
            options = q.pilihan.map(p => (typeof p === 'string' ? p : (p.teks || p.text || '')));
            const findIdx = q.pilihan.findIndex(p => p.benar === true);
            if (findIdx !== -1) {
              correctIndex = findIdx;
            } else if (typeof q.jawaban === 'number') {
              correctIndex = q.jawaban;
            }
          } else if (Array.isArray(q.options)) {
            options = q.options;
            correctIndex = typeof q.answer === 'number' ? q.answer : 0;
          }

          if (options.length === 0) {
            options = ["Pilihan A", "Pilihan B", "Pilihan C", "Pilihan D"];
          }

          return {
            question: qText,
            image: q.gambar || q.image || '',
            options: options,
            answer: Math.max(0, correctIndex),
            explanation: exp,
            duration: q.durasi || q.duration || 20
          };
        })
      : DEFAULT_FALLBACK_QUESTIONS;

    /* ==========================================================================
       4. GAME STATE ENGINE & MEKANISME KUIS TIAP 20 DETIK
       ========================================================================== */
    const GRID_SIZE = 8;
    let board = Array(GRID_SIZE).fill(0).map(() => Array(GRID_SIZE).fill(0));
    let handPieces = [null, null, null];
    let score = 0;
    let highScore = 0;
    try { highScore = parseInt(localStorage.getItem('block_blast_high_score') || '0', 10) || 0; } catch (e) {}
    let combo = 0;
    let quizInterval = null;
    let isQuizActive = false; // Mencegah drag balok saat kuis pop-up sedang terbuka

    // Soal guru muncul setiap 20 detik bermain (timer berhenti saat modal terbuka).
    // Setiap soal tampil satu kali; game selesai setelah semua soal terjawab.
    const QUIZ_INTERVAL_SECONDS = 20;
    // Lama pembahasan tampil setelah jawaban salah / waktu habis sebelum otomatis lanjut.
    const WRONG_ANSWER_REVIEW_MS = 3500;
    let quizAutoCloseTimer = null;
    const TOTAL_QUIZ = QUIZ_QUESTIONS.length;
    let quizCountdown = QUIZ_INTERVAL_SECONDS;
    let nextQuestionIdx = 0;
    let gameFinished = false;
    // Jam soal baru berjalan setelah progres dari server dimuat (murid yang me-refresh lanjut dari soalnya).
    let progressLoaded = IS_DEMO;
    const quizReview = [];

    // Canvas Particle Manager
    const canvas = document.getElementById('particleCanvas');
    const ctx = canvas.getContext('2d');
    let particles = [];

    function resizeCanvas() {
      canvas.width = window.innerWidth;
      canvas.height = window.innerHeight;
    }
    window.addEventListener('resize', resizeCanvas);
    resizeCanvas();

    function createExplosion(x, y, colorHex = '#38bdf8', count = 18) {
      for (let i = 0; i < count; i++) {
        const angle = Math.random() * Math.PI * 2;
        const speed = Math.random() * 5 + 2;
        particles.push({
          x: x,
          y: y,
          vx: Math.cos(angle) * speed,
          vy: Math.sin(angle) * speed,
          radius: Math.random() * 4 + 2,
          color: colorHex,
          alpha: 1,
          decay: Math.random() * 0.03 + 0.015,
          gravity: 0.12
        });
      }
    }

    function updateParticles() {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      for (let i = particles.length - 1; i >= 0; i--) {
        const p = particles[i];
        p.x += p.vx;
        p.y += p.vy;
        p.vy += p.gravity;
        p.alpha -= p.decay;

        if (p.alpha <= 0) {
          particles.splice(i, 1);
          continue;
        }

        ctx.save();
        ctx.globalAlpha = p.alpha;
        ctx.fillStyle = p.color;
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
      }
      requestAnimationFrame(updateParticles);
    }
    requestAnimationFrame(updateParticles);

    /* ==========================================================================
       5. BOARD RENDERING & INITIALIZATION
       ========================================================================== */
    const boardGridEl = document.getElementById('boardGrid');
    const scoreDisplay = document.getElementById('scoreDisplay');
    const highScoreDisplay = document.getElementById('highScoreDisplay');
    const quizStreakCount = document.getElementById('quizStreakCount');
    const quizProgressBar = document.getElementById('quizProgressBar');
    highScoreDisplay.textContent = highScore;

    function buildBoardGridDOM() {
      boardGridEl.innerHTML = '';
      for (let r = 0; r < GRID_SIZE; r++) {
        for (let c = 0; c < GRID_SIZE; c++) {
          const cell = document.createElement('div');
          cell.id = `cell-${r}-${c}`;
          cell.className = "bb-cell recessed-slot flex items-center justify-center relative";
          boardGridEl.appendChild(cell);
        }
      }
    }

    function renderBoard() {
      for (let r = 0; r < GRID_SIZE; r++) {
        for (let c = 0; c < GRID_SIZE; c++) {
          const cell = document.getElementById(`cell-${r}-${c}`);
          if (!cell) continue;
          const colorClass = board[r][c];

          cell.className = "bb-cell flex items-center justify-center relative transition-transform duration-75";
          
          if (colorClass) {
            cell.classList.add('tactile-block', colorClass);
          } else {
            cell.classList.add('recessed-slot');
          }
        }
      }
    }

    // "Intip 1 Siswa": papan Block Blast berupa elemen HTML, jadi digambar ulang ke kanvas untuk monitor guru.
    const PEEK_COLORS = { 'block-cyan': '#0284c7', 'block-orange': '#ea580c', 'block-purple': '#9333ea', 'block-yellow': '#eab308',
      'block-green': '#16a34a', 'block-pink': '#db2777', 'block-red': '#dc2626', 'block-blue': '#2563eb' };
    window.qmPeekCapture = (cv, maxW) => {
      const size = Math.min(maxW, 360), pad = 12, head = 34, cell = (size - pad * 2) / GRID_SIZE;
      cv.width = size; cv.height = size + head;
      const x = cv.getContext('2d');
      x.fillStyle = '#1c130d'; x.fillRect(0, 0, cv.width, cv.height);
      x.fillStyle = '#fcd34d'; x.font = 'bold 16px system-ui, sans-serif'; x.textBaseline = 'middle';
      x.fillText('Skor ' + (scoreDisplay.textContent || '0'), pad, head / 2 + 2);
      for (let r = 0; r < GRID_SIZE; r++) {
        for (let c = 0; c < GRID_SIZE; c++) {
          x.fillStyle = PEEK_COLORS[board[r][c]] || '#3a2a1e';
          x.fillRect(pad + c * cell + 1, head + pad + r * cell + 1, cell - 2, cell - 2);
        }
      }
      return true;
    };

    function updateQuizHud() {
      const totalEl = document.getElementById('quizTotalCount');
      const countdownEl = document.getElementById('quizCountdownText');
      if (quizStreakCount) quizStreakCount.textContent = quizReview.length;
      if (totalEl) totalEl.textContent = TOTAL_QUIZ;
      if (countdownEl) countdownEl.textContent = gameFinished ? 'selesai' : `soal dalam ${quizCountdown}s`;
      if (quizProgressBar) {
        const pct = Math.round(((QUIZ_INTERVAL_SECONDS - quizCountdown) / QUIZ_INTERVAL_SECONDS) * 100);
        quizProgressBar.style.width = `${Math.min(100, Math.max(0, pct))}%`;
      }
    }

    function isModalOpen(id) {
      const el = document.getElementById(id);
      return el && !el.classList.contains('hidden');
    }

    // Jam soal: hanya berjalan saat murid benar-benar bermain.
    setInterval(() => {
      if (!progressLoaded || gameFinished || isQuizActive || activeDrag || document.hidden) return;
      quizCountdown = Math.max(0, quizCountdown - 1);
      updateQuizHud();
      if (quizCountdown === 0) triggerIntervalQuizModal();
    }, 1000);

    /* ==========================================================================
       6. SPAWN & DOCK LOGIC
       ========================================================================== */
    function getRandomPiece() {
      const idx = Math.floor(Math.random() * PIECE_DEFINITIONS.length);
      return JSON.parse(JSON.stringify(PIECE_DEFINITIONS[idx]));
    }

    function populateHandIfEmpty() {
      const allEmpty = handPieces.every(p => p === null);
      if (allEmpty) {
        for (let i = 0; i < 3; i++) {
          handPieces[i] = getRandomPiece();
        }
        renderDock();
      }
      checkGameOver();
    }

    function renderDock() {
      const slots = document.querySelectorAll('.dock-slot');
      slots.forEach((slot, slotIndex) => {
        slot.innerHTML = '';
        const piece = handPieces[slotIndex];
        if (!piece) return;

        const pieceEl = createPieceElement(piece, slotIndex);
        slot.appendChild(pieceEl);
      });
    }

    function getBoardCellSize() {
      const cell = document.getElementById('cell-0-0');
      if (cell) {
        const rect = cell.getBoundingClientRect();
        return rect.width || 32;
      }
      return 32;
    }

    function getBoardGridGap() {
      const cell0 = document.getElementById('cell-0-0');
      const cell1 = document.getElementById('cell-0-1');
      if (cell0 && cell1) {
        const r0 = cell0.getBoundingClientRect();
        const r1 = cell1.getBoundingClientRect();
        return Math.max(0, r1.left - r0.right);
      }
      return 4;
    }

    function createPieceElement(piece, slotIndex, isDraggable = true, forDragging = false) {
      const container = document.createElement('div');
      container.className = `piece-preview inline-grid cursor-grab active:cursor-grabbing touch-none select-none`;
      container.dataset.slot = slotIndex;

      const rows = piece.matrix.length;
      const cols = piece.matrix[0].length;
      container.style.gridTemplateColumns = `repeat(${cols}, minmax(0, 1fr))`;

      const cellSize = forDragging ? getBoardCellSize() : 15;
      const cellGap = forDragging ? getBoardGridGap() : 3;

      container.style.gap = `${cellGap}px`;

      for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
          const block = document.createElement('div');
          block.style.width = `${cellSize}px`;
          block.style.height = `${cellSize}px`;

          if (piece.matrix[r][c] === 1) {
            block.className = `tactile-block ${piece.color}`;
          } else {
            block.className = 'opacity-0 pointer-events-none';
          }
          container.appendChild(block);
        }
      }

      // Drag dimulai dari kotak dock (lihat initDockSlots), bukan hanya dari balok itu sendiri.
      if (isDraggable) container.classList.add('pointer-events-none');
      return container;
    }

    /* ==========================================================================
       7. SMOOTH DRAG & DROP ENGINE (Touch & Mouse Support)
       ========================================================================== */
    let activeDrag = null;

    // Menekan di mana saja di dalam kotak dock langsung mengambil balok di kotak itu,
    // jadi murid tidak perlu tepat mengenai bentuk baloknya yang kecil.
    function initDockSlots() {
      document.querySelectorAll('.dock-slot').forEach(slot => {
        const slotIndex = parseInt(slot.dataset.slot, 10);
        const onStart = (e) => {
          const piece = handPieces[slotIndex];
          const element = slot.firstElementChild;
          if (!piece || !element) return;
          if (e.cancelable) e.preventDefault();
          startDrag(e, element, piece, slotIndex);
        };
        slot.classList.add('cursor-grab', 'touch-none', 'select-none');
        slot.addEventListener('mousedown', onStart);
        slot.addEventListener('touchstart', onStart, { passive: false });
      });
    }

    function startDrag(e, element, piece, slotIndex) {
        if (isQuizActive || gameFinished) return; // Kuis pop-up sedang aktif / game selesai
        audio.init();
        if (activeDrag) return;

        const isTouch = e.type === 'touchstart';
        const clientX = isTouch ? e.touches[0].clientX : e.clientX;
        const clientY = isTouch ? e.touches[0].clientY : e.clientY;

        const touchOffsetY = isTouch ? 85 : 45;

        const dragClone = createPieceElement(piece, slotIndex, false, true);
        dragClone.style.position = 'fixed';
        dragClone.style.zIndex = '1000';
        dragClone.style.pointerEvents = 'none';
        dragClone.style.filter = 'drop-shadow(0 14px 24px rgba(0,0,0,0.7))';
        dragClone.style.willChange = 'top, left';
        document.body.appendChild(dragClone);

        element.style.opacity = '0.15';

        const cloneRect = dragClone.getBoundingClientRect();

        activeDrag = {
          element,
          dragClone,
          piece,
          slotIndex,
          touchOffsetY,
          width: cloneRect.width,
          height: cloneRect.height,
          lastValidPlacement: null
        };

        moveDrag(clientX, clientY);

        window.addEventListener('mousemove', onMove, { passive: false });
        window.addEventListener('mouseup', onEnd);
        window.addEventListener('touchmove', onMove, { passive: false });
        window.addEventListener('touchend', onEnd);
        window.addEventListener('touchcancel', onEnd);
    }

    function onMove(e) {
      if (!activeDrag) return;
      if (e.cancelable) e.preventDefault();

      const isTouch = e.type.startsWith('touch');
      const clientX = isTouch ? e.touches[0].clientX : e.clientX;
      const clientY = isTouch ? e.touches[0].clientY : e.clientY;

      moveDrag(clientX, clientY);
    }

    function moveDrag(clientX, clientY) {
      const { dragClone, touchOffsetY, piece, width, height } = activeDrag;
      
      const targetX = clientX - width / 2;
      const targetY = clientY - height / 2 - touchOffsetY;

      dragClone.style.left = `${targetX}px`;
      dragClone.style.top = `${targetY}px`;

      clearGhostOverlay();

      const cellSize = getBoardCellSize();
      const cellGap = getBoardGridGap();
      const stride = cellSize + cellGap;

      const cell00 = document.getElementById('cell-0-0');
      if (!cell00) return;
      const boardTopLeft = cell00.getBoundingClientRect();

      const pieceLeft = targetX;
      const pieceTop = targetY;

      const col = Math.round((pieceLeft - boardTopLeft.left) / stride);
      const row = Math.round((pieceTop - boardTopLeft.top) / stride);

      if (canPlaceShape(board, piece.matrix, row, col)) {
        showGhostOverlay(piece, row, col);
        activeDrag.lastValidPlacement = { startRow: row, startCol: col };
      } else {
        activeDrag.lastValidPlacement = null;
      }
    }

    function onEnd(e) {
      if (!activeDrag) return;

      const { element, dragClone, piece, slotIndex, lastValidPlacement } = activeDrag;

      window.removeEventListener('mousemove', onMove);
      window.removeEventListener('mouseup', onEnd);
      window.removeEventListener('touchmove', onMove);
      window.removeEventListener('touchend', onEnd);
      window.removeEventListener('touchcancel', onEnd);

      clearGhostOverlay();
      dragClone.remove();

      if (lastValidPlacement && canPlaceShape(board, piece.matrix, lastValidPlacement.startRow, lastValidPlacement.startCol)) {
        commitShapePlacement(piece, lastValidPlacement.startRow, lastValidPlacement.startCol, slotIndex);
      } else {
        element.style.opacity = '1';
      }

      activeDrag = null;
    }

    /* ==========================================================================
       8. GHOST PREVIEW & PLACEMENT LOGIC
       ========================================================================== */
    function clearGhostOverlay() {
      const ghosts = document.querySelectorAll('.ghost-block');
      ghosts.forEach(g => {
        g.classList.remove('ghost-block');
        g.classList.add('recessed-slot');
      });
    }

    function showGhostOverlay(piece, startRow, startCol) {
      const rows = piece.matrix.length;
      const cols = piece.matrix[0].length;

      for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
          if (piece.matrix[r][c] === 1) {
            const cell = document.getElementById(`cell-${startRow + r}-${startCol + c}`);
            if (cell && board[startRow + r][startCol + c] === 0) {
              cell.classList.remove('recessed-slot');
              cell.classList.add('ghost-block');
            }
          }
        }
      }
    }

    function canPlaceShape(grid, matrix, startRow, startCol) {
      const rows = matrix.length;
      const cols = matrix[0].length;

      if (startRow < 0 || startCol < 0 || startRow + rows > GRID_SIZE || startCol + cols > GRID_SIZE) {
        return false;
      }

      for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
          if (matrix[r][c] === 1) {
            if (grid[startRow + r][startCol + c] !== 0) {
              return false;
            }
          }
        }
      }
      return true;
    }

    function commitShapePlacement(piece, startRow, startCol, slotIndex) {
      const rows = piece.matrix.length;
      const cols = piece.matrix[0].length;
      let placedBlockCount = 0;

      for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
          if (piece.matrix[r][c] === 1) {
            board[startRow + r][startCol + c] = piece.color;
            placedBlockCount++;
          }
        }
      }

      audio.playPlace();

      handPieces[slotIndex] = null;
      renderDock();
      renderBoard();

      addScore(placedBlockCount * 10);

      // Check lines & columns
      checkAndClearLines();

      populateHandIfEmpty();
      saveLocalState();
    }

    /* ==========================================================================
       9. LINE CLEARING, COMBOS & PARTICLES
       ========================================================================== */
    function checkAndClearLines() {
      const fullRows = [];
      const fullCols = [];

      // Check rows
      for (let r = 0; r < GRID_SIZE; r++) {
        if (board[r].every(cell => cell !== 0)) {
          fullRows.push(r);
        }
      }

      // Check columns
      for (let c = 0; c < GRID_SIZE; c++) {
        let isColFull = true;
        for (let r = 0; r < GRID_SIZE; r++) {
          if (board[r][c] === 0) {
            isColFull = false;
            break;
          }
        }
        if (isColFull) fullCols.push(c);
      }

      const totalLines = fullRows.length + fullCols.length;

      if (totalLines > 0) {
        combo++;
        const comboMultiplier = combo > 1 ? combo : 1;
        const linePoints = (totalLines * 100) * comboMultiplier;
        addScore(linePoints);

        audio.playLineClear(totalLines - 1);
        if (combo >= 2) {
          audio.playCombo(combo);
          showComboBanner(combo);
        }

        const clearedCells = new Set();

        fullRows.forEach(r => {
          for (let c = 0; c < GRID_SIZE; c++) clearedCells.add(`${r},${c}`);
        });

        fullCols.forEach(c => {
          for (let r = 0; r < GRID_SIZE; r++) clearedCells.add(`${r},${c}`);
        });

        clearedCells.forEach(coord => {
          const [r, c] = coord.split(',').map(Number);
          const cellEl = document.getElementById(`cell-${r}-${c}`);
          if (cellEl) {
            const rect = cellEl.getBoundingClientRect();
            createExplosion(rect.left + rect.width / 2, rect.top + rect.height / 2, '#fbbf24', 16);
            cellEl.classList.add('cell-clearing');
          }
          board[r][c] = 0;
        });

        setTimeout(() => {
          renderBoard();
        }, 220);

      } else {
        combo = 0;
      }
    }

    function showComboBanner(comboCount) {
      const banner = document.getElementById('comboBanner');
      const label = document.getElementById('comboLabel');
      // Angka = combo baris; teks = pesan khusus (mis. "KUIS BENAR! +100", "PAPAN PENUH!").
      label.textContent = typeof comboCount === 'number' ? `COMBO x${comboCount}! +${comboCount * 50}` : comboCount;
      banner.classList.remove('hidden');
      banner.classList.add('flex');

      setTimeout(() => {
        banner.classList.add('hidden');
        banner.classList.remove('flex');
      }, 1000);
    }

    function addScore(pts) {
      score += pts;
      scoreDisplay.textContent = score;

      if (score > highScore) {
        highScore = score;
        highScoreDisplay.textContent = highScore;
        try { localStorage.setItem('block_blast_high_score', highScore); } catch (e) {}
      }
      saveLocalState();
    }

    /* ==========================================================================
       10. MEKANISME POP-UP KUIS BERKALA (SETIAP 20 DETIK BERMAIN)
       ========================================================================== */
    function triggerIntervalQuizModal() {
      if (!progressLoaded || isQuizActive || gameFinished) return;
      if (nextQuestionIdx >= TOTAL_QUIZ) {
        finishGame();
        return;
      }
      isQuizActive = true;
      audio.init();

      const modal = document.getElementById('intervalQuizModal');
      const qNumText = document.getElementById('intervalQuizNumText');
      const qText = document.getElementById('intervalQuizQuestionText');
      const optsContainer = document.getElementById('intervalQuizOptionsContainer');
      const timerText = document.getElementById('intervalQuizTimerText');
      const explanationBox = document.getElementById('intervalQuizExplanationBox');

      explanationBox.classList.add('hidden');
      optsContainer.innerHTML = '';

      const currentQIndex = nextQuestionIdx;
      const currentQ = QUIZ_QUESTIONS[currentQIndex];
      nextQuestionIdx++;

      qNumText.textContent = `Soal #${nextQuestionIdx} dari ${TOTAL_QUIZ}`;
      const badge = document.getElementById('intervalQuizBadge');
      if (badge) badge.textContent = nextQuestionIdx;
      qText.textContent = currentQ.question;

      const qImage = document.getElementById('intervalQuizImage');
      if (qImage) {
        qImage.classList.toggle('hidden', !currentQ.image);
        if (currentQ.image) qImage.src = currentQ.image;
        else qImage.removeAttribute('src');
      }

      let timeLeft = currentQ.duration || 25;
      timerText.textContent = `${timeLeft}s`;

      if (quizInterval) clearInterval(quizInterval);
      quizInterval = setInterval(() => {
        timeLeft--;
        timerText.textContent = `${timeLeft}s`;
        if (timeLeft <= 0) {
          clearInterval(quizInterval);
          optsContainer.querySelectorAll('button').forEach(b => { b.disabled = true; });
          const correctBtn = optsContainer.children[currentQ.answer];
          if (correctBtn) correctBtn.classList.add('!bg-emerald-600', '!border-emerald-400', 'text-white');
          submitAnswerToBackend(currentQIndex, null);
          handleIntervalQuizAnswer(false, -1, currentQ);
        }
      }, 1000);

      currentQ.options.forEach((optText, optIdx) => {
        const btn = document.createElement('button');
        btn.className = "w-full py-2.5 px-3.5 rounded-xl text-xs sm:text-sm font-semibold metallic-badge hover:brightness-125 text-left transition active:scale-98 text-amber-100 flex items-center justify-between";
        const optLabel = document.createElement('span');
        optLabel.textContent = optText;
        const optCode = document.createElement('span');
        optCode.className = 'text-xs text-amber-400 font-mono font-bold';
        optCode.textContent = String.fromCharCode(65 + optIdx);
        btn.append(optLabel, optCode);

        btn.onclick = () => {
          clearInterval(quizInterval);
          optsContainer.querySelectorAll('button').forEach(b => { b.disabled = true; });
          const isCorrect = (optIdx === currentQ.answer);
          submitAnswerToBackend(currentQIndex, optIdx);
          if (isCorrect) {
            btn.classList.add('!bg-emerald-600', '!border-emerald-400', 'text-white');
          } else {
            btn.classList.add('!bg-rose-600', '!border-rose-400', 'text-white');
            // Tandai jawaban yang benar
            const correctBtn = optsContainer.children[currentQ.answer];
            if (correctBtn) correctBtn.classList.add('!bg-emerald-600', '!border-emerald-400', 'text-white');
          }
          handleIntervalQuizAnswer(isCorrect, optIdx, currentQ);
        };
        optsContainer.appendChild(btn);
      });

      modal.classList.remove('hidden');
    }

    function handleIntervalQuizAnswer(isCorrect, selectedIdx, questionData) {
      const explanationBox = document.getElementById('intervalQuizExplanationBox');
      const explanationText = document.getElementById('intervalQuizExplanationText');
      const btnContinue = document.getElementById('btnContinueAfterQuiz');

      quizReview.push({
        question: questionData.question,
        selectedOption: selectedIdx >= 0 ? (questionData.options[selectedIdx] || '') : 'Tidak menjawab (waktu habis)',
        correctKey: questionData.options[questionData.answer] || '',
        isCorrect: isCorrect,
        explanation: questionData.explanation || ''
      });
      updateQuizHud();

      if (isCorrect) {
        audio.playLineClear(3);
        audio.playRevive();
        addScore(100);


        // Bonus: Ledakkan 4 balok acak di papan sebagai reward!
        clearRandomBlocksReward(4);

        setTimeout(() => {
          closeIntervalQuiz();
          showComboBanner("KUIS BENAR! +100");
        }, 850);
      } else {
        audio.playFail();
        explanationText.textContent = questionData.explanation || 'Jawaban kurang tepat. Periksa kembali konsep materi ini ya!';
        explanationBox.classList.remove('hidden');

        // Jawaban salah / waktu habis: pembahasan tampil sebentar, lalu otomatis lanjut.
        btnContinue.textContent = nextQuestionIdx >= TOTAL_QUIZ ? 'Lihat Hasil Akhir ▶' : 'Lanjut Main Balok ▶';
        btnContinue.onclick = () => closeIntervalQuiz();
        quizAutoCloseTimer = setTimeout(closeIntervalQuiz, WRONG_ANSWER_REVIEW_MS);
      }
    }

    function closeIntervalQuiz() {
      if (quizAutoCloseTimer) clearTimeout(quizAutoCloseTimer);
      quizAutoCloseTimer = null;
      if (!isQuizActive) return;
      document.getElementById('intervalQuizModal').classList.add('hidden');
      isQuizActive = false;
      quizCountdown = QUIZ_INTERVAL_SECONDS;
      updateQuizHud();
      if (nextQuestionIdx >= TOTAL_QUIZ) finishGame();
    }

    /* Semua soal terjawab: game selesai. Skor balok hanya terlihat oleh murid;
       guru melihat nilai kuis yang dihitung server. */
    async function finishGame() {
      if (gameFinished) return;
      gameFinished = true;
      isQuizActive = true;
      if (quizInterval) clearInterval(quizInterval);
      updateQuizHud();

      const correctCount = quizReview.filter(a => a.isCorrect).length;
      let rank = 1;
      let totalStudents = 1;
      if (ROOM_DATA.code && ROOM_DATA.code !== 'DEMO99' && RAW_QUESTIONS.length) {
        try {
          const res = await fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/sync-progress`, { headers: { 'Accept': 'application/json' } });
          if (res.ok) {
            const data = await res.json();
            rank = data.my_rank || 1;
            totalStudents = data.total_participants || 1;
          }
        } catch (err) {}
      }

      if (typeof window.showStudentEvaluationModal === 'function') {
        window.showStudentEvaluationModal({
          studentName: CURRENT_PLAYER_NAME,
          score: correctCount * 100,
          totalQuestions: TOTAL_QUIZ,
          correctCount: correctCount,
          rank: rank,
          totalStudents: totalStudents,
          answers: quizReview,
          gameScore: score,
          gameLabel: 'Skor Balok Block Blast'
        });
      }
    }

    function clearRandomBlocksReward(amount = 4) {
      const filledCoords = [];
      for (let r = 0; r < GRID_SIZE; r++) {
        for (let c = 0; c < GRID_SIZE; c++) {
          if (board[r][c] !== 0) filledCoords.push([r, c]);
        }
      }
      if (filledCoords.length === 0) return;

      // Acak dan ledakkan sejumlah balok
      filledCoords.sort(() => Math.random() - 0.5);
      const toClear = filledCoords.slice(0, amount);
      toClear.forEach(([r, c]) => {
        board[r][c] = 0;
        const cellEl = document.getElementById(`cell-${r}-${c}`);
        if (cellEl) {
          const rect = cellEl.getBoundingClientRect();
          createExplosion(rect.left + rect.width / 2, rect.top + rect.height / 2, '#4ade80', 14);
        }
      });
      renderBoard();
      saveLocalState();
    }

    // Nilai dihitung server dari nomor soal & pilihan (tiap soal hanya dinilai sekali).
    // answerIndex null = tidak menjawab. Bila koneksi putus sesaat, pengiriman diulang otomatis
    // (1, 2, 4, 8, 16 detik); server menolak jawaban ganda, jadi pengulangan aman.
    function submitAnswerToBackend(questionIndex, answerIndex, attempt = 0) {
      if (IS_DEMO) return;
      fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/submit-task`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
          'Accept': 'application/json'
        },
        // Format API yang berlaku: task_id "q_{nomor soal}" + pilihan; nilai dihitung server.
        body: JSON.stringify({ task_id: `q_${questionIndex}`, option_index: answerIndex, answer_index: answerIndex })
      }).then(res => {
        if (res.status >= 500 || res.status === 429) throw new Error(`HTTP ${res.status}`);
      }).catch(err => {
        if (attempt >= 5) {
          console.warn('Jawaban gagal terkirim:', err);
          return;
        }
        setTimeout(() => submitAnswerToBackend(questionIndex, answerIndex, attempt + 1), 1000 * 2 ** attempt);
      });
    }

    /* Papan & skor balok disimpan di browser agar tidak hilang saat halaman dimuat ulang. */
    function saveLocalState() {
      if (IS_DEMO) return;
      try {
        sessionStorage.setItem(STATE_KEY, JSON.stringify({ board, handPieces, score }));
      } catch (e) {}
    }

    function restoreLocalState() {
      if (IS_DEMO) return false;
      try {
        const saved = JSON.parse(sessionStorage.getItem(STATE_KEY) || 'null');
        if (!saved || !Array.isArray(saved.board) || saved.board.length !== GRID_SIZE) return false;
        board = saved.board;
        handPieces = Array.isArray(saved.handPieces) ? saved.handPieces : [null, null, null];
        score = parseInt(saved.score, 10) || 0;
        scoreDisplay.textContent = score;
        renderBoard();
        renderDock();
        populateHandIfEmpty();
        return true;
      } catch (e) {
        return false;
      }
    }

    /* Lanjutkan dari soal terakhir yang tercatat di server (setelah refresh / HP terkunci). */
    async function loadProgressFromServer() {
      if (IS_DEMO) return;
      try {
        const res = await fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/sync-progress`, { headers: { 'Accept': 'application/json' } });
        if (res.ok) {
          const data = await res.json();
          (data.my_answers || []).forEach(a => {
            const q = QUIZ_QUESTIONS[a.question_index];
            if (!q) return;
            quizReview.push({
              question: q.question,
              selectedOption: a.answer_index === null ? 'Tidak menjawab (waktu habis)' : (q.options[a.answer_index] || ''),
              correctKey: q.options[q.answer] || '',
              isCorrect: !!a.is_correct,
              explanation: q.explanation || ''
            });
            nextQuestionIdx = Math.max(nextQuestionIdx, a.question_index + 1);
          });
          if (data.status === 'finished' || nextQuestionIdx >= TOTAL_QUIZ) {
            progressLoaded = true;
            finishGame();
            return;
          }
        }
      } catch (e) {}
      progressLoaded = true;
      updateQuizHud();
    }

    /* Guru menutup sesi / murid dikeluarkan: hentikan permainan dan tampilkan hasil. */
    function watchSessionStatus() {
      if (IS_DEMO) return;
      setInterval(async () => {
        try {
          const res = await fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/status`, { headers: { 'Accept': 'application/json' } });
          if (!res.ok) return;
          const data = await res.json();
          if (data.status === 'kicked') {
            window.location.href = "{{ url('/') }}";
          } else if (data.status === 'finished' && !gameFinished) {
            closeIntervalQuiz();
            showComboBanner('SESI DITUTUP GURU');
            finishGame();
          }
        } catch (e) {}
      }, 6000);
    }

    /* ==========================================================================
       11. DETEKSI PAPAN PENUH (KO)
       ========================================================================== */
    function checkGameOver() {
      let hasValidMove = false;

      for (const piece of handPieces) {
        if (!piece) continue;

        for (let r = 0; r < GRID_SIZE; r++) {
          for (let c = 0; c < GRID_SIZE; c++) {
            if (canPlaceShape(board, piece.matrix, r, c)) {
              hasValidMove = true;
              break;
            }
          }
          if (hasValidMove) break;
        }
        if (hasValidMove) break;
      }

      const piecesLeft = handPieces.some(p => p !== null);
      if (piecesLeft && !hasValidMove) {
        handleBoardKO();
      }
    }

    // KO (papan penuh): papan langsung dikosongkan dan soal berikutnya muncul.
    function handleBoardKO() {
      if (gameFinished) return;
      audio.playFail();
      showComboBanner('PAPAN PENUH!');
      resetBoard();
      if (nextQuestionIdx >= TOTAL_QUIZ) finishGame();
      else setTimeout(triggerIntervalQuizModal, 600);
    }

    document.getElementById('restartBtn').addEventListener('click', () => {
      if (!gameFinished) resetBoard();
    });

    // Papan baru tanpa mengulang soal: skor balok dan progres soal guru tetap.
    function resetBoard() {
      if (quizInterval && !isQuizActive) clearInterval(quizInterval);
      board = Array(GRID_SIZE).fill(0).map(() => Array(GRID_SIZE).fill(0));
      combo = 0;
      if (!isModalOpen('intervalQuizModal')) isQuizActive = false;
      updateQuizHud();
      renderBoard();

      handPieces = [getRandomPiece(), getRandomPiece(), getRandomPiece()];
      renderDock();
      saveLocalState();
    }

    // Sound toggle button
    const soundBtn = document.getElementById('soundBtn');
    const soundIcon = document.getElementById('soundIcon');
    soundBtn.addEventListener('click', () => {
      const muted = audio.toggleMute();
      if (muted) {
        soundIcon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" /><path stroke-linecap="round" stroke-linejoin="round" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />`;
      } else {
        soundIcon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072M18.364 5.636a9 9 0 010 12.728M11 5L6 9H2v6h4l5 4V5z"/>`;
      }
    });

    /* ==========================================================================
       12. INITIAL BOOTSTRAP
       ========================================================================= */
    window.addEventListener('load', () => {
      buildBoardGridDOM();
      initDockSlots();
      if (!restoreLocalState()) resetBoard();
      updateQuizHud();
      loadProgressFromServer();
      watchSessionStatus();
    });
  </script>

  <!-- Hasil akhir: nilai kuis + review jawaban (skor balok hanya untuk murid) -->
  @include('partials.game.student-evaluation-modal')

  <!-- Host Leaderboard & Controls -->
  @include('game.partials.host-game-controls')
  @include('game.partials.hud', ['hud' => [
      'name' => $playerName ?? 'Pemain',
      'stats' => [
          ['label' => 'Skor', 'source' => '#scoreDisplay', 'value' => '0'],
          ['label' => 'Terbaik', 'source' => '#highScoreDisplay', 'value' => '0'],
          ['label' => 'Kuis guru', 'source' => 'div:has(> #quizStreakCount)', 'value' => '0 / 10'],
          ['label' => 'Soal berikut', 'source' => '#quizCountdownText', 'strip' => '^soal dalam', 'value' => '20s'],
      ],
      'buttons' => [
          ['icon' => 'volume', 'label' => 'Suara', 'target' => '#soundBtn'],
          ['icon' => 'refresh', 'label' => 'Ulang permainan', 'target' => '#restartBtn'],
      ],
      'hide' => ['body > header'],
      'css' => 'body.has-qm-hud{padding-top:calc(var(--qm-hud-h) + 6px) !important}',
  ]])
  @if(!empty($isHost))
  <style>
    /* Layar guru di HP: beri ruang di atas agar HUD guru tidak menutupi tombol header game. */
    @media (max-width: 640px) {
      body { padding-top: 56px !important; }
      :root { --bb-host-offset: 56px; }
    }
  </style>
  @endif
  @include('game.partials.peek-client')
</body>
</html>

