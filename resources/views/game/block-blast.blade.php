<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>🧩 Block Blast (Tactile 3D) - {{ $room->title ?? $room->quiz_title ?? 'Kuis Edukasi SMP' }}</title>
  @include('partials.prevent-back-cache')
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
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
  <header class="w-full max-w-sm flex flex-col gap-1.5 {{ !empty($isHost) ? 'pt-11 sm:pt-1' : 'pt-1' }} z-10 flex-shrink-0">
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
            @if(!empty($room->sub_rooms_enabled) && !empty($room->arena_id))
              <span class="px-1.5 py-0.2 rounded-md bg-cyan-500/20 text-cyan-300 border border-cyan-400/40 text-[9px] font-black">Arena {{ $room->arena_id }}</span>
            @endif
          </span>
        </div>
      </div>

      <div class="flex gap-1.5">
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
      <!-- HUD Target Kuis (Soal Otomatis Muncul Tiap 15 Detik) -->
      <div class="metallic-badge rounded-xl px-2.5 py-1.5 flex flex-col justify-center items-center relative overflow-hidden" title="Soal kuis guru muncul otomatis setiap 15 detik!">
        <span class="text-[8px] font-black uppercase tracking-widest text-emerald-400/90 flex items-center gap-1">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
          Kuis <span id="quizQuestionProgress" class="text-[9px] text-amber-300 font-mono">1/4</span>
        </span>
        <div class="flex items-center gap-1 mt-0.5">
          <span id="quizStreakCount" class="text-sm sm:text-base font-black text-emerald-300 font-mono">15s</span>
        </div>
        <!-- Mini progress bar line at bottom -->
        <div class="absolute bottom-0 left-0 right-0 h-1 bg-black/40">
          <div id="quizProgressBar" class="h-full bg-gradient-to-r from-amber-400 to-emerald-400 transition-all duration-300" style="width: 100%;"></div>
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
      <span>Klik / Drag kotak balok</span>
      <span>&bull;</span>
      <span class="text-emerald-400/80 font-bold">Soal muncul tiap 15 detik!</span>
    </div>
  </footer>

  <!-- ========================================================================== -->
  <!-- MODAL: INTERVAL QUIZ CHALLENGE (MUNCUL TIAP 10x PECAHKAN BALOK)             -->
  <!-- ========================================================================== -->
  <div id="intervalQuizModal" class="fixed inset-0 z-50 bg-black/85 backdrop-blur-md flex items-center justify-center p-4 hidden">
    <div class="w-full max-w-sm wood-board-case rounded-3xl p-5 text-center flex flex-col items-center shadow-2xl border-2 border-emerald-500/50">
      
      <!-- Jewel Quiz Icon -->
      <div class="w-14 h-14 rounded-2xl tactile-block block-green flex items-center justify-center text-white mb-2.5 shadow-lg relative">
        <svg class="w-7 h-7 drop-shadow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
        </svg>
        <span class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-amber-400 text-slate-900 font-black text-[10px] flex items-center justify-center shadow">10x</span>
      </div>

      <div class="space-y-0.5 mb-3">
        <span class="text-[10px] font-extrabold uppercase tracking-widest text-emerald-400">Tantangan Kuis Berkala</span>
        <h2 class="text-xl font-black text-amber-100 tracking-tight drop-shadow">Soal Uji Pemahaman</h2>
        <p class="text-amber-200/70 text-xs">Hebat! Kamu berhasil memecahkan 10 baris balok. Jawab soal untuk raih bonus +100 poin!</p>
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

  <!-- ========================================================================== -->
  <!-- MODAL: GAME OVER & REVIVAL QUIZ                                            -->
  <!-- ========================================================================== -->
  <div id="gameOverModal" class="fixed inset-0 z-50 bg-black/85 backdrop-blur-md flex items-center justify-center p-4 hidden">
    <div class="w-full max-w-sm wood-board-case rounded-3xl p-6 text-center flex flex-col items-center">
      
      <div class="w-16 h-16 rounded-2xl tactile-block block-red flex items-center justify-center text-white mb-3 shadow-lg">
        <svg class="w-8 h-8 drop-shadow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
      </div>

      <h2 class="text-2xl font-black text-amber-100 tracking-tight drop-shadow">Papan Penuh!</h2>
      <p class="text-amber-200/80 text-sm mt-1 mb-4">Kamu bisa bangkit kembali dengan menjawab Kuis Revival!</p>

      <div class="w-full leather-tray rounded-2xl p-4 mb-4 text-left">
        <div class="flex justify-between items-center text-xs font-bold text-amber-300 uppercase tracking-wider mb-1">
          <span>Skor Akhir</span>
          <span id="modalFinalScore" class="text-amber-300 text-lg font-black">0</span>
        </div>
        <div class="flex justify-between items-center text-xs font-bold text-amber-400/70 uppercase tracking-wider">
          <span>Skor Tertinggi</span>
          <span id="modalHighScore" class="text-white text-base font-black">0</span>
        </div>
      </div>

      <!-- Quiz Section (Revive mechanic) -->
      <div id="quizPromptBox" class="w-full flex flex-col gap-2.5">
        <button id="startQuizBtn" class="w-full py-3.5 px-4 rounded-xl font-black bg-gradient-to-r from-emerald-600 via-emerald-500 to-teal-600 text-white shadow-[0_4px_12px_rgba(16,185,129,0.5)] border border-emerald-300 hover:brightness-110 active:scale-95 transition flex items-center justify-center gap-2">
          <svg class="w-5 h-5 text-emerald-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
          </svg>
          <span>Jawab Kuis untuk Ledakkan Area 3x3</span>
        </button>

        <!-- Tinjau Pembahasan & Kunci Jawaban Lengkap (Di Akhir Game) -->
        <div class="w-full text-left space-y-2 mt-3 mb-1">
          <div class="flex items-center justify-between border-b border-amber-500/20 pb-1">
            <span class="text-xs font-black text-amber-300 uppercase tracking-wider flex items-center gap-1.5">
              <span>📖</span>
              <span>Pembahasan & Kunci Jawaban</span>
            </span>
            <span class="text-[10px] font-bold text-amber-200/60" id="blockBlastReviewCount">0 Soal</span>
          </div>
          <div id="blockBlastReviewList" class="space-y-2 max-h-44 overflow-y-auto pr-1 text-xs">
            <!-- Rendered via JS -->
          </div>
        </div>

        <button id="modalNewGameBtn" class="w-full py-3 px-4 rounded-xl font-bold metallic-badge text-amber-200 hover:text-white active:scale-95 transition">
          Mulai Ulang Game
        </button>
      </div>

      <!-- Live Quiz Container -->
      <div id="liveQuizBox" class="w-full flex flex-col gap-3 text-left hidden">
        <div class="flex items-center justify-between text-xs font-bold text-emerald-400">
          <span>Kuis Revival</span>
          <span id="quizTimerText" class="font-mono text-sm">15s</span>
        </div>
        <p id="quizQuestionText" class="text-sm font-bold text-amber-100 leading-snug">Pertanyaan?</p>
        <div id="quizOptionsContainer" class="flex flex-col gap-2">
          <!-- Quiz buttons injected here -->
        </div>
      </div>

    </div>
  </div>

  <!-- Custom In-App Message Dialog -->
  <div id="customAlertBox" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4 hidden">
    <div class="w-full max-w-xs wood-board-case rounded-2xl p-5 text-center flex flex-col items-center shadow-2xl">
      <h3 id="customAlertTitle" class="text-base font-bold text-amber-200 mb-2">Pemberitahuan</h3>
      <p id="customAlertMsg" class="text-sm text-slate-300 mb-4 leading-relaxed"></p>
      <button id="customAlertCloseBtn" class="py-2 px-5 rounded-xl metallic-badge text-amber-100 font-bold active:scale-95 transition">
        Lanjutkan
      </button>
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

      playLock() {
        this.playTone(340, 'sine', 0.08, 0.15, 30);
      }

      playPickup() {
        this.playLock();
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
            options: options,
            answer: Math.max(0, correctIndex),
            explanation: exp,
            duration: q.durasi || q.duration || 20
          };
        })
      : DEFAULT_FALLBACK_QUESTIONS;

    /* ==========================================================================
       4. GAME STATE ENGINE & MEKANISME KUIS 10x PECAHKAN BALOK
       ========================================================================== */
    const GRID_SIZE = 8;
    let board = Array(GRID_SIZE).fill(0).map(() => Array(GRID_SIZE).fill(0));
    let handPieces = [null, null, null];
    let score = 0;
    let highScore = parseInt(localStorage.getItem('block_blast_high_score') || '0', 10);
    let combo = 0;
    let hasRevived = false;
    let quizInterval = null;
    let isQuizActive = false; // Mencegah drag balok saat kuis pop-up sedang terbuka
    let isGameOver = false;

    // Counter untuk pemicu kuis setiap 10x memecahkan balok/baris (kompatibilitas)
    let clearedLinesCount = 0;
    const TARGET_CLEARS_FOR_QUIZ = 10;
    let nextQuestionIdx = 0;
    let answersHistory = [];

    // Alur Baru: Soal muncul setiap 15 detik & selesai saat soal habis
    const QUIZ_INTERVAL_SEC = 15;
    let quizTimerRemaining = QUIZ_INTERVAL_SEC;
    let quizIntervalTimer = null;
    let isGameFinished = false;
    let selectedPieceSlot = null; // Menyimpan slot balok yang sedang diklik/di-pick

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
          cell.className = "w-7 h-7 xs:w-8 xs:h-8 sm:w-10 sm:h-10 recessed-slot flex items-center justify-center relative cursor-pointer";
          boardGridEl.appendChild(cell);
        }
      }
      boardGridEl.addEventListener('mouseleave', () => {
        if (!heldPiece) clearGhostOverlay();
      });
    }

    function selectPiece(slotIndex) {
      if (!handPieces[slotIndex]) return;
      const slotEl = document.querySelectorAll('.dock-slot')[slotIndex];
      const rect = slotEl ? slotEl.getBoundingClientRect() : { left: window.innerWidth / 2, top: window.innerHeight / 2, width: 60, height: 60 };
      pickUpPiece(slotIndex, rect.left + rect.width / 2, rect.top + rect.height / 2, false, false);
    }

    function deselectPiece() {
      cancelHeldPiece();
    }

    function renderBoard() {
      for (let r = 0; r < GRID_SIZE; r++) {
        for (let c = 0; c < GRID_SIZE; c++) {
          const cell = document.getElementById(`cell-${r}-${c}`);
          if (!cell) continue;
          const colorClass = board[r][c];

          cell.className = "w-7 h-7 xs:w-8 xs:h-8 sm:w-10 sm:h-10 flex items-center justify-center relative transition-transform duration-75 cursor-pointer";
          
          if (colorClass) {
            cell.classList.add('tactile-block', colorClass);
          } else {
            cell.classList.add('recessed-slot');
          }
        }
      }
    }

    function updateQuizHud() {
      if (quizStreakCount) quizStreakCount.textContent = `${quizTimerRemaining}s`;
      const qProgress = document.getElementById('quizQuestionProgress');
      if (qProgress && QUIZ_QUESTIONS.length > 0) {
        qProgress.textContent = `${Math.min(QUIZ_QUESTIONS.length, nextQuestionIdx + 1)}/${QUIZ_QUESTIONS.length}`;
      }
      if (quizProgressBar) {
        const pct = Math.max(0, Math.min(100, Math.round((quizTimerRemaining / QUIZ_INTERVAL_SEC) * 100)));
        quizProgressBar.style.width = `${pct}%`;
      }
    }

    function startQuizCountdownTimer() {
      if (quizIntervalTimer) clearInterval(quizIntervalTimer);
      quizIntervalTimer = setInterval(() => {
        if (isQuizActive || isGameOver || isGameFinished) return;
        quizTimerRemaining--;
        updateQuizHud();
        if (quizTimerRemaining <= 0) {
          quizTimerRemaining = QUIZ_INTERVAL_SEC;
          triggerIntervalQuizModal();
        }
      }, 1000);
    }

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
        if (!piece) {
          slot.className = "dock-slot w-full h-full rounded-xl leather-tray flex items-center justify-center p-1 relative overflow-hidden opacity-30 pointer-events-none";
          slot.onpointerdown = null;
          slot.onmousedown = null;
          slot.ontouchstart = null;
          return;
        }

        const isHeld = (heldPiece && heldPiece.slotIndex === slotIndex);
        slot.className = `dock-slot w-full h-full rounded-xl leather-tray flex items-center justify-center p-1 relative overflow-hidden cursor-pointer transition-all duration-150 select-none ${
          isHeld 
            ? 'opacity-25 ring-2 ring-amber-400 border-2 border-amber-300 bg-amber-500/25 scale-105 shadow-[0_0_16px_rgba(251,191,36,0.55)]' 
            : 'hover:border-amber-400/80 hover:bg-amber-500/10'
        }`;

        const pieceEl = createPieceElement(piece, slotIndex, false, false);
        slot.appendChild(pieceEl);

        // Pasang interaksi pada seluruh wadah kotak (slot) balok
        attachDockSlotInteraction(slot, piece, slotIndex);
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

    function createPieceElement(piece, slotIndex, isDraggable = false, forDragging = false) {
      const container = document.createElement('div');
      container.className = `piece-preview inline-grid pointer-events-none touch-none select-none`;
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

      return container;
    }

    /* ==========================================================================
       7. UNIFIED CLICK-TO-PICK & SMOOTH DRAG-AND-DROP ENGINE (Touch & Mouse Support)
       ========================================================================== */
    let heldPiece = null;

    function pickUpPiece(slotIndex, clientX, clientY, isDragMode = false, isTouch = false) {
      if (isQuizActive || isGameOver || isGameFinished) return;
      const piece = handPieces[slotIndex];
      if (!piece) return;

      audio.init();

      // Jika balok yang sama sudah dipegang dalam mode klik, klik lagi untuk mengembalikannya
      if (heldPiece && heldPiece.slotIndex === slotIndex && !isDragMode) {
        cancelHeldPiece();
        return;
      }

      // Jika ada balok lain yang dipegang, kembalikan terlebih dahulu
      if (heldPiece) {
        cancelHeldPiece();
      }

      const slots = document.querySelectorAll('.dock-slot');
      const slotEl = slots[slotIndex];

      const existingFloating = document.getElementById('floatingHeldPiece');
      if (existingFloating) existingFloating.remove();

      const floatingEl = createPieceElement(piece, slotIndex, false, true);
      floatingEl.id = 'floatingHeldPiece';
      floatingEl.style.position = 'fixed';
      floatingEl.style.zIndex = '9999';
      floatingEl.style.pointerEvents = 'none';
      floatingEl.style.filter = 'drop-shadow(0 14px 28px rgba(0,0,0,0.85))';
      floatingEl.style.willChange = 'top, left, transform';
      floatingEl.style.transform = 'scale(1.05)';
      floatingEl.style.transition = 'transform 0.08s ease';
      document.body.appendChild(floatingEl);

      const cloneRect = floatingEl.getBoundingClientRect();
      const touchOffsetY = isTouch ? 75 : 0;

      if (slotEl) {
        slotEl.style.opacity = '0.25';
        slotEl.classList.add('ring-2', 'ring-amber-400', 'border-2', 'border-amber-300', 'bg-amber-500/25');
      }

      heldPiece = {
        slotIndex,
        piece,
        slotEl,
        floatingEl,
        isDragMode,
        isTouch,
        hasMoved: false,
        touchOffsetY,
        width: cloneRect.width,
        height: cloneRect.height,
        lastValidPlacement: null
      };

      selectedPieceSlot = slotIndex;
      audio.playLock();

      updateHeldPiecePosition(clientX, clientY);
    }

    function updateHeldPiecePosition(clientX, clientY) {
      if (!heldPiece || !heldPiece.floatingEl) return;

      const targetX = clientX - heldPiece.width / 2;
      const targetY = clientY - heldPiece.height / 2 - heldPiece.touchOffsetY;

      heldPiece.floatingEl.style.left = `${targetX}px`;
      heldPiece.floatingEl.style.top = `${targetY}px`;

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

      if (canPlaceShape(board, heldPiece.piece.matrix, row, col)) {
        showGhostOverlay(heldPiece.piece, row, col);
        heldPiece.lastValidPlacement = { startRow: row, startCol: col };
      } else {
        heldPiece.lastValidPlacement = null;
      }
    }

    function commitHeldPiecePlacement() {
      if (!heldPiece || !heldPiece.lastValidPlacement) return false;

      const { piece, slotIndex, lastValidPlacement, floatingEl } = heldPiece;
      clearGhostOverlay();
      if (floatingEl) floatingEl.remove();
      const dangling = document.getElementById('floatingHeldPiece');
      if (dangling) dangling.remove();

      heldPiece = null;
      selectedPieceSlot = null;

      commitShapePlacement(piece, lastValidPlacement.startRow, lastValidPlacement.startCol, slotIndex);
      return true;
    }

    function cancelHeldPiece() {
      if (!heldPiece) return;
      clearGhostOverlay();
      if (heldPiece.floatingEl) heldPiece.floatingEl.remove();
      const dangling = document.getElementById('floatingHeldPiece');
      if (dangling) dangling.remove();
      if (heldPiece.slotEl) {
        heldPiece.slotEl.style.opacity = '1';
        heldPiece.slotEl.classList.remove('ring-2', 'ring-amber-400', 'border-2', 'border-amber-300', 'bg-amber-500/25');
      }
      heldPiece = null;
      selectedPieceSlot = null;
      renderDock();
    }

    function attachDockSlotInteraction(slot, piece, slotIndex) {
      let lastDownTime = 0;

      const onPointerDown = (e) => {
        // Hanya izinkan primary button (left click atau single touch)
        if (e.button !== undefined && e.button !== 0) return;
        if (isQuizActive || isGameOver || isGameFinished) return;
        if (!handPieces[slotIndex]) return;

        // Cegah eksekusi ganda jika browser memicu pointerdown & mousedown bersamaan
        const now = Date.now();
        if (now - lastDownTime < 100) return;
        lastDownTime = now;

        const isTouch = e.pointerType === 'touch' || e.type === 'touchstart';
        const startX = (e.touches && e.touches[0]) ? e.touches[0].clientX : e.clientX;
        const startY = (e.touches && e.touches[0]) ? e.touches[0].clientY : e.clientY;

        // Jika balok yang sama sedang dipegang dalam mode klik, klik slot untuk mengembalikannya
        if (heldPiece && heldPiece.slotIndex === slotIndex && !heldPiece.isDragMode) {
          cancelHeldPiece();
          return;
        }

        // Ambil balok langsung saat slot disentuh / diklik
        pickUpPiece(slotIndex, startX, startY, true, isTouch);

        const onPointerMove = (ev) => {
          if (!heldPiece) return;
          if (ev.cancelable) ev.preventDefault();
          const curX = (ev.touches && ev.touches[0]) ? ev.touches[0].clientX : ev.clientX;
          const curY = (ev.touches && ev.touches[0]) ? ev.touches[0].clientY : ev.clientY;
          const dist = Math.hypot(curX - startX, curY - startY);

          if (dist > 5) {
            heldPiece.hasMoved = true;
          }
          updateHeldPiecePosition(curX, curY);
        };

        const onPointerUp = (ev) => {
          window.removeEventListener('pointermove', onPointerMove);
          window.removeEventListener('pointerup', onPointerUp);
          window.removeEventListener('pointercancel', onPointerUp);
          window.removeEventListener('mousemove', onPointerMove);
          window.removeEventListener('mouseup', onPointerUp);
          window.removeEventListener('touchmove', onPointerMove);
          window.removeEventListener('touchend', onPointerUp);
          window.removeEventListener('touchcancel', onPointerUp);

          if (!heldPiece) return;

          if (heldPiece.hasMoved) {
            // Mode Drag: Jika dilepas di posisi valid, pasang; jika tidak, kembalikan
            if (!commitHeldPiecePlacement()) {
              cancelHeldPiece();
            }
          } else {
            // Mode Klik: Balok tetap aktif dipegang menempel pada kursor
            heldPiece.isDragMode = false;
          }
        };

        window.addEventListener('pointermove', onPointerMove, { passive: false });
        window.addEventListener('pointerup', onPointerUp);
        window.addEventListener('pointercancel', onPointerUp);
        window.addEventListener('mousemove', onPointerMove, { passive: false });
        window.addEventListener('mouseup', onPointerUp);
        window.addEventListener('touchmove', onPointerMove, { passive: false });
        window.addEventListener('touchend', onPointerUp);
        window.addEventListener('touchcancel', onPointerUp);
      };

      slot.onpointerdown = onPointerDown;
      slot.onmousedown = onPointerDown;
      slot.ontouchstart = (e) => {
        if (e.cancelable && !isQuizActive) e.preventDefault();
        onPointerDown(e);
      };
    }

    // Listener pointermove & mousemove global untuk mode Click-to-Pick
    const onGlobalCursorMove = (e) => {
      if (heldPiece && !heldPiece.isDragMode) {
        const curX = (e.touches && e.touches[0]) ? e.touches[0].clientX : e.clientX;
        const curY = (e.touches && e.touches[0]) ? e.touches[0].clientY : e.clientY;
        updateHeldPiecePosition(curX, curY);
      }
    };
    window.addEventListener('pointermove', onGlobalCursorMove);
    window.addEventListener('mousemove', onGlobalCursorMove);
    window.addEventListener('touchmove', onGlobalCursorMove, { passive: false });

    // Listener click global untuk menempatkan balok yang sedang dipegang
    window.addEventListener('click', (e) => {
      if (!heldPiece || heldPiece.isDragMode) return;

      // Jika klik berada di dock slot, biarkan handler slot yang memprosesnya
      if (e.target.closest('.dock-slot')) return;

      // Cek apakah klik berada di atas cell spesifik pada papan
      const cellEl = e.target.closest('[id^="cell-"]');
      if (cellEl && !heldPiece.lastValidPlacement) {
        const parts = cellEl.id.split('-');
        const cr = parseInt(parts[1], 10);
        const cc = parseInt(parts[2], 10);
        if (canPlaceShape(board, heldPiece.piece.matrix, cr, cc)) {
          heldPiece.lastValidPlacement = { startRow: cr, startCol: cc };
        }
      }

      if (heldPiece.lastValidPlacement) {
        commitHeldPiecePlacement();
      } else if (e.target.closest('#boardContainer')) {
        audio.playFail();
      } else {
        cancelHeldPiece();
      }
    });

    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && heldPiece) {
        cancelHeldPiece();
      }
    });

    window.addEventListener('contextmenu', (e) => {
      if (heldPiece) {
        e.preventDefault();
        cancelHeldPiece();
      }
    });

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
    }

    /* ==========================================================================
       9. LINE CLEARING, COMBOS & PARTICLES + PENGHITUNG KUIS 10x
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

        // Tambah counter pemecahan balok (baris/kolom)
        clearedLinesCount += totalLines;
        updateQuizHud();

      } else {
        combo = 0;
      }
    }

    function showComboBanner(comboCount) {
      const banner = document.getElementById('comboBanner');
      const label = document.getElementById('comboLabel');
      if (typeof comboCount === 'number') {
        label.textContent = `COMBO x${comboCount}! +${comboCount * 50}`;
      } else {
        label.textContent = comboCount;
      }
      banner.classList.remove('hidden');
      banner.classList.add('flex');

      setTimeout(() => {
        banner.classList.add('hidden');
        banner.classList.remove('flex');
      }, 1200);
    }

    function addScore(pts) {
      score += pts;
      scoreDisplay.textContent = score;

      if (score > highScore) {
        highScore = score;
        highScoreDisplay.textContent = highScore;
        localStorage.setItem('block_blast_high_score', highScore);
      }
    }

    /* ==========================================================================
       10. MEKANISME POP-UP KUIS BERKALA (SETIAP 15 DETIK)
       ========================================================================== */
    function triggerIntervalQuizModal() {
      if (isQuizActive || isGameFinished) return;
      if (nextQuestionIdx >= QUIZ_QUESTIONS.length) {
        finishGame();
        return;
      }

      isQuizActive = true;
      deselectPiece();
      audio.init();

      const modal = document.getElementById('intervalQuizModal');
      const qNumText = document.getElementById('intervalQuizNumText');
      const qText = document.getElementById('intervalQuizQuestionText');
      const optsContainer = document.getElementById('intervalQuizOptionsContainer');
      const timerText = document.getElementById('intervalQuizTimerText');
      const explanationBox = document.getElementById('intervalQuizExplanationBox');

      explanationBox.classList.add('hidden');
      optsContainer.innerHTML = '';

      const currentQ = QUIZ_QUESTIONS[nextQuestionIdx];
      nextQuestionIdx++;
      updateQuizHud();

      qNumText.textContent = `Soal #${nextQuestionIdx} dari ${QUIZ_QUESTIONS.length}`;
      qText.textContent = currentQ.question;

      let timeLeft = currentQ.duration || 10;
      timerText.textContent = `${timeLeft}s`;

      if (quizInterval) clearInterval(quizInterval);
      quizInterval = setInterval(() => {
        timeLeft--;
        timerText.textContent = `${timeLeft}s`;
        if (timeLeft <= 0) {
          clearInterval(quizInterval);
          handleIntervalQuizAnswer(false, -1, currentQ);
        }
      }, 1000);

      currentQ.options.forEach((optText, optIdx) => {
        const btn = document.createElement('button');
        btn.className = "w-full py-2.5 px-3.5 rounded-xl text-xs sm:text-sm font-semibold metallic-badge hover:brightness-125 text-left transition active:scale-98 text-amber-100 flex items-center justify-between";
        btn.innerHTML = `<span>${optText}</span><span class="text-xs text-amber-400 font-mono font-bold">${String.fromCharCode(65 + optIdx)}</span>`;

        btn.onclick = () => {
          clearInterval(quizInterval);
          Array.from(optsContainer.children).forEach(b => b.disabled = true);
          const isCorrect = (optIdx === currentQ.answer);
          if (isCorrect) {
            btn.classList.add('!bg-emerald-600', '!border-emerald-400', 'text-white');
          } else {
            btn.classList.add('!bg-sky-600', '!border-sky-400', 'text-white');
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

      // Rekam jawaban siswa untuk ditampilkan lengkap di akhir game
      answersHistory.push({
        num: answersHistory.length + 1,
        questionText: questionData.question,
        userAnswer: selectedIdx >= 0 ? (questionData.options[selectedIdx] ?? `Pilihan ${selectedIdx + 1}`) : 'Waktu Habis',
        correctAnswer: questionData.options[questionData.answer] ?? '-',
        isCorrect: isCorrect,
        explanation: questionData.explanation || 'Pembahasan materi kuis balok.'
      });

      const onModalDismiss = () => {
        document.getElementById('intervalQuizModal').classList.add('hidden');
        isQuizActive = false;
        if (nextQuestionIdx >= QUIZ_QUESTIONS.length) {
          finishGame();
        } else {
          quizTimerRemaining = QUIZ_INTERVAL_SEC;
          updateQuizHud();
        }
      };

      if (isCorrect) {
        audio.playLineClear(3);
        audio.playRevive();
        addScore(100);

        // Kirim sinkronisasi skor ke server bila ada room session aktif
        submitScoreToBackend(100);

        // Bonus: Ledakkan 4 balok acak di papan sebagai reward!
        clearRandomBlocksReward(4);

        setTimeout(() => {
          onModalDismiss();
          showComboBanner("KUIS BENAR! +100");
        }, 850);
      } else {
        audio.playFail();
        explanationText.textContent = 'Jawaban telah tersimpan (+0 poin). Kunci jawaban dan pembahasan lengkap dapat kamu lihat di akhir permainan.';
        explanationBox.classList.remove('hidden');

        // Loloskan progres ke server tanpa nilai (+0)
        submitScoreToBackend(0, false);

        btnContinue.onclick = () => {
          onModalDismiss();
        };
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
    }

    function submitScoreToBackend(points, isCorrect = true) {
      if (!ROOM_DATA.code || ROOM_DATA.code === 'DEMO') return;
      fetch(`/game/${ROOM_DATA.code}/submit-task`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          task_id: `block_blast_task_${Date.now()}`,
          student_name: CURRENT_PLAYER_NAME,
          is_correct: isCorrect,
          points: points
        })
      }).catch(err => console.warn('Submit score error:', err));
    }

    /* ==========================================================================
       11. BOARD FULL RESET (PRESERVE POINTS) & GAME FINISH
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
        // Aturan: Jika blok penuh / tidak ada langkah yang muat,
        // ulangi dari awal TANPA mereset poin!
        clearBoardPreservingScore();
      }
    }

    function clearBoardPreservingScore() {
      audio.playLineClear(3);
      showComboBanner("PAPAN PENUH! DIBERSIHKAN (SKOR AMAN)");

      for (let r = 0; r < GRID_SIZE; r++) {
        for (let c = 0; c < GRID_SIZE; c++) {
          const cellEl = document.getElementById(`cell-${r}-${c}`);
          if (cellEl && board[r][c] !== 0) {
            const rect = cellEl.getBoundingClientRect();
            createExplosion(rect.left + rect.width / 2, rect.top + rect.height / 2, '#fbbf24', 12);
          }
          board[r][c] = 0;
        }
      }
      renderBoard();

      handPieces = [getRandomPiece(), getRandomPiece(), getRandomPiece()];
      deselectPiece();
      renderDock();
    }

    function finishGame() {
      isGameFinished = true;
      isGameOver = true;
      if (quizIntervalTimer) clearInterval(quizIntervalTimer);
      if (quizInterval) clearInterval(quizInterval);
      audio.playRevive();

      const modal = document.getElementById('gameOverModal');
      const titleEl = modal.querySelector('h2');
      const subEl = modal.querySelector('p');
      if (titleEl) titleEl.textContent = "🎉 SELURUH KUIS SELESAI!";
      if (subEl) subEl.textContent = `Hebat! Kamu telah menuntaskan seluruh ${QUIZ_QUESTIONS.length} soal kuis Block Blast.`;

      const startQuizBtn = document.getElementById('startQuizBtn');
      if (startQuizBtn) startQuizBtn.classList.add('hidden');

      document.getElementById('modalFinalScore').textContent = score;
      document.getElementById('modalHighScore').textContent = highScore;

      const countEl = document.getElementById('blockBlastReviewCount');
      if (countEl) countEl.innerText = `${answersHistory.length} Soal Selesai`;

      renderAnswersReview();

      modal.classList.remove('hidden');
    }

    function renderAnswersReview() {
      const reviewList = document.getElementById('blockBlastReviewList');
      if (!reviewList) return;
      if (answersHistory.length === 0) {
        reviewList.innerHTML = `<div class="p-3 bg-black/40 rounded-xl text-amber-200/50 text-center text-xs">Belum ada kuis yang dikerjakan.</div>`;
      } else {
        reviewList.innerHTML = answersHistory.map(h => `
          <div class="p-2.5 rounded-xl border ${h.isCorrect ? 'bg-emerald-500/10 border-emerald-500/25' : 'bg-rose-500/10 border-rose-500/25'} space-y-1">
            <div class="flex items-start justify-between gap-1.5">
              <span class="font-bold text-amber-100 text-xs">${h.num}. ${h.questionText}</span>
              <span class="shrink-0 text-[10px] px-1.5 py-0.5 rounded font-black ${h.isCorrect ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300'}">
                ${h.isCorrect ? '✓ Benar' : '✗ Salah'}
              </span>
            </div>
            <div class="text-[11px] space-y-0.5 text-left">
              <div class="text-amber-200/70">Jawabanmu: <span class="font-bold ${h.isCorrect ? 'text-emerald-300' : 'text-rose-300'}">${h.userAnswer}</span></div>
              <div class="text-emerald-300 font-medium">Kunci: ✓ ${h.correctAnswer}</div>
            </div>
            ${h.explanation ? `<div class="mt-1 pt-1 border-t border-white/5 text-[10px] text-amber-100/70 leading-relaxed"><span class="text-amber-300 font-semibold">Pembahasan:</span> ${h.explanation}</div>` : ''}
          </div>
        `).join('');
      }
    }

    function resetGame() {
      if (quizInterval) clearInterval(quizInterval);
      if (quizIntervalTimer) clearInterval(quizIntervalTimer);
      board = Array(GRID_SIZE).fill(0).map(() => Array(GRID_SIZE).fill(0));
      score = 0;
      combo = 0;
      hasRevived = false;
      clearedLinesCount = 0;
      isQuizActive = false;
      isGameOver = false;
      isGameFinished = false;
      nextQuestionIdx = 0;
      answersHistory = [];
      quizTimerRemaining = QUIZ_INTERVAL_SEC;
      selectedPieceSlot = null;

      scoreDisplay.textContent = score;
      updateQuizHud();

      document.getElementById('gameOverModal').classList.add('hidden');
      document.getElementById('intervalQuizModal').classList.add('hidden');
      renderBoard();

      handPieces = [getRandomPiece(), getRandomPiece(), getRandomPiece()];
      renderDock();
      startQuizCountdownTimer();
    }

    // Modal Alert Helper
    function showCustomAlert(title, message, callback) {
      const alertBox = document.getElementById('customAlertBox');
      const alertTitle = document.getElementById('customAlertTitle');
      const alertMsg = document.getElementById('customAlertMsg');
      const closeBtn = document.getElementById('customAlertCloseBtn');

      alertTitle.textContent = title;
      alertMsg.textContent = message;
      alertBox.classList.remove('hidden');

      const handleClose = () => {
        alertBox.classList.add('hidden');
        closeBtn.removeEventListener('click', handleClose);
        if (callback) callback();
      };
      closeBtn.addEventListener('click', handleClose);
    }

    // Revival Quiz Handlers
    document.getElementById('startQuizBtn').addEventListener('click', () => {
      audio.init();
      startQuizReviveChallenge();
    });

    document.getElementById('modalNewGameBtn').addEventListener('click', () => {
      resetGame();
    });

    document.getElementById('restartBtn').addEventListener('click', () => {
      resetGame();
    });

    function startQuizReviveChallenge() {
      const quizPromptBox = document.getElementById('quizPromptBox');
      const liveQuizBox = document.getElementById('liveQuizBox');
      const qText = document.getElementById('quizQuestionText');
      const optsContainer = document.getElementById('quizOptionsContainer');
      const timerText = document.getElementById('quizTimerText');

      quizPromptBox.classList.add('hidden');
      liveQuizBox.classList.remove('hidden');

      const randomQuiz = QUIZ_QUESTIONS[Math.floor(Math.random() * QUIZ_QUESTIONS.length)];
      qText.textContent = randomQuiz.question;
      optsContainer.innerHTML = '';

      let timeLeft = 15;
      timerText.textContent = `${timeLeft}s`;

      if (quizInterval) clearInterval(quizInterval);
      quizInterval = setInterval(() => {
        timeLeft--;
        timerText.textContent = `${timeLeft}s`;
        if (timeLeft <= 0) {
          clearInterval(quizInterval);
          answersHistory.push({
            num: answersHistory.length + 1,
            questionText: `[Revival] ${randomQuiz.question}`,
            userAnswer: 'Waktu Habis',
            correctAnswer: randomQuiz.options[randomQuiz.answer] ?? '-',
            isCorrect: false,
            explanation: randomQuiz.explanation || 'Pembahasan kuis revival.'
          });
          onQuizFailed("Waktu kuis habis! Simak kunci di akhir.");
        }
      }, 1000);

      randomQuiz.options.forEach((opt, idx) => {
        const btn = document.createElement('button');
        btn.className = "w-full py-2.5 px-3 rounded-xl text-xs sm:text-sm font-semibold metallic-badge hover:brightness-125 text-left transition active:scale-98 text-amber-100 flex items-center justify-between";
        btn.innerHTML = `<span>${opt}</span><span class="text-xs text-amber-400 font-mono">${String.fromCharCode(65 + idx)}</span>`;
        
        btn.onclick = () => {
          clearInterval(quizInterval);
          Array.from(optsContainer.children).forEach(b => b.disabled = true);
          const isCorrect = (idx === randomQuiz.answer);
          answersHistory.push({
            num: answersHistory.length + 1,
            questionText: `[Revival] ${randomQuiz.question}`,
            userAnswer: randomQuiz.options[idx] ?? `Pilihan ${idx + 1}`,
            correctAnswer: randomQuiz.options[randomQuiz.answer] ?? '-',
            isCorrect: isCorrect,
            explanation: randomQuiz.explanation || 'Pembahasan kuis revival.'
          });

          if (isCorrect) {
            btn.classList.add('!bg-emerald-600', '!border-emerald-400', 'text-white');
            onQuizSuccess();
          } else {
            btn.classList.add('!bg-sky-600', '!border-sky-400', 'text-white');
            setTimeout(() => onQuizFailed("Jawaban tersimpan (+0 poin). Kunci & pembahasan lengkap dapat dilihat di akhir permainan."), 600);
          }
        };
        optsContainer.appendChild(btn);
      });
    }

    function onQuizSuccess() {
      hasRevived = true;
      audio.playRevive();

      setTimeout(() => {
        document.getElementById('gameOverModal').classList.add('hidden');

        // Blast 3x3 section in center of board
        for (let r = 2; r <= 5; r++) {
          for (let c = 2; c <= 5; c++) {
            const cellEl = document.getElementById(`cell-${r}-${c}`);
            if (cellEl && board[r][c] !== 0) {
              const rect = cellEl.getBoundingClientRect();
              createExplosion(rect.left + rect.width / 2, rect.top + rect.height / 2, '#4ade80', 16);
            }
            board[r][c] = 0;
          }
        }

        renderBoard();
        showComboBanner("REVIVED!");
        checkGameOver();
      }, 650);
    }

    function onQuizFailed(reason) {
      audio.playFail();
      showCustomAlert("Revival Gagal", `Alasan: ${reason}`, () => {
        resetGame();
      });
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
      resetGame();
    });
  </script>

  <!-- Host Leaderboard & Controls -->
  @include('game.partials.host-game-controls')
</body>
</html>

