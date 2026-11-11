<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Arena Kuis Kelompok: Cerdas Cermat - PIN {{ $room_code ?? 'DEMO99' }} - SMP Islam Parung</title>
  <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
  @include('partials.prevent-back-cache')
  @include('partials.broadcasting-config')
  @vite(['resources/js/app.js'])

  <!-- Tailwind CSS CDN -->
  <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>

  <!-- Lucide Icons CDN -->
  <script src="https://unpkg.com/lucide@latest"></script>

  <!-- Canvas Confetti CDN -->
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

  <!-- Google Fonts: Inter, Fredoka, Baloo 2, Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Fredoka:wght@500;600;700&family=Inter:wght@400;600;700;800;900&family=Plus+Jakarta+Sans:wght@500;700;800;900&display=swap" rel="stylesheet">

  <style>
    * {
      font-family: 'Inter', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      touch-action: manipulation;
    }
    .font-fun {
      font-family: 'Fredoka', 'Baloo 2', cursive, sans-serif;
    }
    .font-chalk {
      font-family: 'Baloo 2', 'Fredoka', cursive, sans-serif;
    }

    /* Panggung Aula Teater Sekolah */
    .school-stage-bg {
      background: radial-gradient(circle at 50% 15%, #2a4365 0%, #1a2a44 45%, #0f172a 100%);
      position: relative;
    }

    /* Tirai Panggung Teater */
    .stage-curtain-left {
      background:
        repeating-linear-gradient(90deg, rgba(0,0,0,0.30) 0px, rgba(0,0,0,0.30) 6px, rgba(255,255,255,0.07) 6px, rgba(255,255,255,0.07) 13px, rgba(0,0,0,0) 13px, rgba(0,0,0,0) 22px),
        linear-gradient(90deg, #5f1010 0%, #8f1a1a 55%, #b91c1c 85%, rgba(153, 27, 27, 0) 100%);
      box-shadow: inset -12px 0 24px rgba(0, 0, 0, 0.65), 5px 0 16px rgba(0, 0, 0, 0.5);
      border-right: 3px solid rgba(251, 191, 36, 0.55);
    }
    .stage-curtain-right {
      background:
        repeating-linear-gradient(90deg, rgba(0,0,0,0.30) 0px, rgba(0,0,0,0.30) 6px, rgba(255,255,255,0.07) 6px, rgba(255,255,255,0.07) 13px, rgba(0,0,0,0) 13px, rgba(0,0,0,0) 22px),
        linear-gradient(-90deg, #5f1010 0%, #8f1a1a 55%, #b91c1c 85%, rgba(153, 27, 27, 0) 100%);
      box-shadow: inset 12px 0 24px rgba(0, 0, 0, 0.65), -5px 0 16px rgba(0, 0, 0, 0.5);
      border-left: 3px solid rgba(251, 191, 36, 0.55);
    }
    .stage-curtain-top {
      background: repeating-linear-gradient(90deg, #991b1b, #991b1b 30px, #7f1d1d 30px, #7f1d1d 60px);
      border-bottom: 4px solid #f59e0b;
      box-shadow: 0 8px 18px rgba(0, 0, 0, 0.6);
    }

    /* Tirai penutup panggung: menutup sebelum soal berganti, lalu terbuka menampilkan soal berikutnya */
    .stage-drape {
      position: absolute; top: 0; bottom: 0; width: 51%; z-index: 30; pointer-events: none;
      transition: transform 0.7s cubic-bezier(0.65, 0, 0.35, 1);
      will-change: transform;
      background:
        repeating-linear-gradient(90deg, rgba(0,0,0,0.28) 0px, rgba(0,0,0,0.28) 10px, rgba(255,255,255,0.06) 10px, rgba(255,255,255,0.06) 22px, rgba(0,0,0,0) 22px, rgba(0,0,0,0) 38px),
        linear-gradient(180deg, #9b1c1c 0%, #7f1d1d 55%, #5f1010 100%);
      box-shadow: inset 0 -30px 40px rgba(0,0,0,0.35);
    }
    .stage-drape-left  { left: 0;  transform: translateX(-101%); border-right: 4px solid rgba(251, 191, 36, 0.75); box-shadow: inset -18px 0 30px rgba(0,0,0,0.55), 8px 0 24px rgba(0,0,0,0.55); }
    .stage-drape-right { right: 0; transform: translateX(101%);  border-left: 4px solid rgba(251, 191, 36, 0.75);  box-shadow: inset 18px 0 30px rgba(0,0,0,0.55), -8px 0 24px rgba(0,0,0,0.55); }
    #hostSection.curtain-closed .stage-drape-left,
    #hostSection.curtain-closed .stage-drape-right { transform: translateX(0); }
    #hostSection.curtain-instant .stage-drape { transition: none; }
    .curtain-plaque {
      position: absolute; left: 50%; top: 50%; z-index: 31; pointer-events: none;
      transform: translate(-50%, -50%) scale(0.9); opacity: 0;
      transition: opacity 0.3s ease, transform 0.3s ease;
      padding: 14px 28px; border-radius: 16px;
      background: linear-gradient(180deg, #fbbf24, #d97706); color: #3b0a0a;
      font-weight: 900; font-size: clamp(18px, 2.2vw, 30px); letter-spacing: 0.02em; white-space: nowrap;
      box-shadow: 0 10px 30px rgba(0,0,0,0.5), inset 0 2px 0 rgba(255,255,255,0.5);
    }
    #hostSection.curtain-closed .curtain-plaque { opacity: 1; transform: translate(-50%, -50%) scale(1); transition-delay: 0.45s; }
    @media (prefers-reduced-motion: reduce) {
      .stage-drape, .curtain-plaque { transition-duration: 0.2s; }
    }

    /* Lantai Parket Kayu Panggung */
    .stage-parquet {
      background: 
        repeating-linear-gradient(90deg, 
          rgba(255, 255, 255, 0.02) 0px, 
          rgba(255, 255, 255, 0.02) 40px, 
          rgba(0, 0, 0, 0.12) 40px, 
          rgba(0, 0, 0, 0.12) 80px
        ),
        linear-gradient(180deg, #9a3412 0%, #7c2d12 40%, #431407 100%);
      border-top: 4px solid #d97706;
      box-shadow: 0 -12px 30px rgba(0, 0, 0, 0.65);
    }

    /* Smart Classroom Blackboard / Presentation Screen */
    .blackboard-frame {
      background: linear-gradient(180deg, #1c2e24 0%, #13221b 100%);
      border: 5px solid #854d0e;
      box-shadow: 
        0 14px 35px rgba(0, 0, 0, 0.75),
        inset 0 0 40px rgba(0, 0, 0, 0.8);
      position: relative;
    }

    /* Meja Bel Kayu Peserta Cerdas Cermat */
    .school-desk {
      background: linear-gradient(180deg, #854d0e 0%, #713f12 50%, #451a03 100%);
      border: 2px solid #ca8a04;
      border-bottom: none;
      box-shadow: 
        0 -4px 15px rgba(0, 0, 0, 0.5),
        inset 0 3px 4px rgba(254, 240, 138, 0.35),
        inset 0 -10px 15px rgba(0, 0, 0, 0.7);
    }

    .desk-banner {
      background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
      border: 1px solid rgba(253, 224, 71, 0.4);
      box-shadow: inset 0 1px 3px rgba(255, 255, 255, 0.2);
    }

    /* Lampu Bel Status Podium */
    .podium-lamp {
      transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
      box-shadow: inset 0 2px 3px rgba(0,0,0,0.8);
    }
    .lamp-locked {
      background: radial-gradient(circle at 50% 40%, #4ade80 0%, #16a34a 60%, #15803d 100%) !important;
      border-color: #bbf7d0 !important;
      box-shadow: 0 0 18px #22c55e, 0 0 35px #16a34a, inset 0 2px 5px #ffffff !important;
      transform: scale(1.15);
    }

    /* Keyframe Animations Karakter Siswa */
    @keyframes studentThink {
      0%, 100% { transform: translateY(0) rotate(0deg); }
      30% { transform: translateY(-3px) rotate(-2deg); }
      70% { transform: translateY(-1px) rotate(2deg); }
    }
    @keyframes studentCelebrate {
      0%, 100% { transform: translateY(0) scale(1); }
      20% { transform: translateY(-24px) scale(1.08) rotate(-4deg); }
      60% { transform: translateY(-12px) scale(1.04) rotate(4deg); }
      85% { transform: translateY(-3px) scale(1.01); }
    }
    @keyframes studentDejected {
      0%, 100% { transform: translateY(0); }
      25% { transform: translateY(6px) rotate(-3deg); filter: brightness(0.9); }
      50% { transform: translateY(7px) rotate(3deg); filter: brightness(0.9); }
      75% { transform: translateY(8px) rotate(-1deg); }
    }
    @keyframes floatScoreBonus {
      0% { opacity: 0; transform: translateY(5px) scale(0.6); }
      25% { opacity: 1; transform: translateY(-22px) scale(1.2); }
      100% { opacity: 0; transform: translateY(-48px) scale(1); }
    }

    .student-body { transform-origin: bottom center; }
    .student-thinking { animation: studentThink 2.4s ease-in-out infinite; }
    .student-celebrating { animation: studentCelebrate 0.65s cubic-bezier(0.34, 1.56, 0.64, 1) infinite alternate; }
    .student-sad { animation: studentDejected 0.7s ease-out forwards; }
    .score-bonus-popup { animation: floatScoreBonus 1.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }

    /* Kahoot Button Tactile 3D */
    .kahoot-btn {
      position: relative;
      border-radius: 1.1rem;
      transform: translateY(0);
      transition: transform 0.08s ease, filter 0.15s ease, box-shadow 0.08s ease;
      cursor: pointer;
    }
    .kahoot-btn:active:not(:disabled) {
      transform: translateY(4px);
    }
    .btn-red {
      background: linear-gradient(180deg, #ef4444 0%, #dc2626 60%, #b91c1c 100%);
      box-shadow: 0 6px 0 #991b1b, 0 10px 18px rgba(220, 38, 38, 0.4);
    }
    .btn-red:active:not(:disabled) {
      box-shadow: 0 2px 0 #991b1b, 0 4px 8px rgba(220, 38, 38, 0.3);
    }
    .btn-blue {
      background: linear-gradient(180deg, #3b82f6 0%, #2563eb 60%, #1d4ed8 100%);
      box-shadow: 0 6px 0 #1e40af, 0 10px 18px rgba(37, 99, 235, 0.4);
    }
    .btn-blue:active:not(:disabled) {
      box-shadow: 0 2px 0 #1e40af, 0 4px 8px rgba(37, 99, 235, 0.3);
    }
    .btn-yellow {
      background: linear-gradient(180deg, #f59e0b 0%, #d97706 60%, #b45309 100%);
      box-shadow: 0 6px 0 #92400e, 0 10px 18px rgba(217, 119, 6, 0.4);
    }
    .btn-yellow:active:not(:disabled) {
      box-shadow: 0 2px 0 #92400e, 0 4px 8px rgba(217, 119, 6, 0.3);
    }
    .btn-green {
      background: linear-gradient(180deg, #10b981 0%, #059669 60%, #047857 100%);
      box-shadow: 0 6px 0 #065f46, 0 10px 18px rgba(5, 150, 105, 0.4);
    }
    .btn-green:active:not(:disabled) {
      box-shadow: 0 2px 0 #065f46, 0 4px 8px rgba(5, 150, 105, 0.3);
    }
  </style>
  @include('room.partials.player-fit-style')
    {{-- Popup giliran & jeda setelah jawaban salah (lihat public/js/qm-play-aids.js) --}}
    <script src="{{ asset('js/qm-play-aids.js') }}?v={{ @filemtime(public_path('js/qm-play-aids.js')) }}"></script>
</head>
<body class="bg-slate-950 text-white min-h-screen flex flex-col select-none overflow-x-hidden">

  <!-- ==========================================================================
       TOP BAR
       ========================================================================== -->
  <header class="w-full bg-slate-900 border-b border-amber-600/40 px-3 py-2 z-30 flex flex-wrap items-center justify-between gap-2 shadow-lg">
    <div class="flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-amber-500 via-orange-500 to-rose-600 flex items-center justify-center font-black font-fun text-sm shadow-md border border-amber-300">
        🏆
      </div>
      <div>
        <h1 class="text-sm sm:text-base font-black tracking-tight text-white flex items-center gap-2">
          PANGGUNG CERDAS CERMAT
          <span class="text-[9px] uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-900/90 text-emerald-300 border border-emerald-600 font-extrabold">
            PIN: {{ $room_code ?? 'DEMO99' }}
          </span>
          <span class="text-[9px] uppercase tracking-wider px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 border border-amber-500/40 font-bold">
            Mode Kelompok (4 Meja Bel)
          </span>
        </h1>
        <p class="text-[10px] text-amber-200/70 font-medium">Lomba Cerdas Cermat Antar Regu • {{ $session->quiz_title ?? 'Kuis Terpadu SMP' }}</p>
      </div>
    </div>

    <!-- Controls -->
    <div class="flex items-center gap-2">
      @if(!empty($isHost) && ($room_code ?? '') === 'DEMO99')
      <div class="flex items-center gap-1 bg-slate-800 p-1 rounded-lg border border-slate-700 text-[11px] font-bold">
        <a href="{{ url('/game/preview/kuis?mode=individu') }}" class="px-2 py-0.5 rounded text-slate-300 hover:text-white">Individu</a>
        <span class="px-2 py-0.5 rounded bg-amber-500 text-slate-950 font-black">Kelompok</span>
      </div>
      @endif

      <button id="soundToggleBtn" class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 text-amber-300 flex items-center justify-center text-xs hover:bg-slate-700 transition" title="Mute/Unmute Audio">
        🔊
      </button>

      @if(!empty($isHost))
      @include('room.partials.answer-status', ['mode' => 'kelompok'])
      <button id="nextQuestionBtn" class="px-3 py-1.5 rounded-lg bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-black text-xs shadow-[0_0_12px_rgba(16,185,129,0.5)] transition active:scale-95">
        Soal Berikutnya ➔
      </button>
      @if(!empty($room_code) && $room_code !== 'DEMO99')
      <a href="{{ route('session.lobby', ['room_code' => $room_code]) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 border border-blue-500 text-white text-xs font-bold transition flex items-center gap-1 shadow-sm" title="Kembali ke Lobi Proyektor">
        <span>🏛️ Ke Lobi</span>
      </a>
      @endif
      <a href="{{ route('game.leave', ['room_code' => $room_code ?? 'DEMO99']) }}" onclick="event.preventDefault(); window.location.replace(this.href);" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-300 text-xs font-bold transition">
        Dashboard
      </a>
      @else
      <a href="{{ route('game.leave', ['room_code' => $room_code ?? 'DEMO99']) }}" onclick="event.preventDefault(); window.location.replace(this.href);" class="px-2.5 py-1.5 rounded-lg bg-rose-600/90 hover:bg-rose-500 border border-rose-500 text-white text-xs font-bold transition">
        Keluar
      </a>
      @endif
    </div>
  </header>

  <!-- ==========================================================================
       MAIN SCREEN: STRICT SEPARATION (HOST = LAYAR PANGGUNG, MURID = CONTROLLER)
       ========================================================================== -->
  <main id="mainContainer" class="flex-1 w-full grid grid-cols-1 overflow-hidden relative">

    @if(!empty($isHost))
    <!-- ==========================================================================
         A. STAGE / PROYEKTOR GURU VIEW (AULA TEATER & 4 MEJA BEL PODIUM REGU)
         ========================================================================== -->
    <section id="hostSection" class="col-span-12 relative school-stage-bg p-3 sm:p-5 flex flex-col justify-between overflow-hidden min-h-[640px]">
      
      <!-- Stage Theatrical Frame: Curtains & Pelmet Decor -->
      <div class="absolute top-0 left-0 w-8 sm:w-16 h-full stage-curtain-left z-20 pointer-events-none"></div>
      <div class="absolute top-0 right-0 w-8 sm:w-16 h-full stage-curtain-right z-20 pointer-events-none"></div>
      <div class="absolute top-0 left-0 right-0 h-4 stage-curtain-top z-40 pointer-events-none"></div>
      <div class="stage-drape stage-drape-left" aria-hidden="true"></div>
      <div class="stage-drape stage-drape-right" aria-hidden="true"></div>
      <div id="curtainPlaque" class="curtain-plaque" aria-hidden="true">Soal berikutnya…</div>

      <!-- Canvas Kembang Api & Petasan Panggung -->
      <canvas id="fireworksCanvas" class="absolute inset-0 pointer-events-none z-30 w-full h-full"></canvas>

      <!-- Festive Pennant / Bunting Flags on Stage Ceiling -->
      <div class="absolute top-3 left-10 right-10 flex justify-between items-center opacity-85 pointer-events-none z-10 overflow-hidden">
        <svg class="w-full h-8" viewBox="0 0 600 35" fill="none" preserveAspectRatio="none">
          <path d="M0,5 Q150,22 300,5 Q450,22 600,5" stroke="#ca8a04" stroke-dasharray="4,4" stroke-width="1.5"/>
          <polygon points="40,9 65,9 52,28" fill="#ef4444"/>
          <polygon points="90,13 115,13 102,32" fill="#3b82f6"/>
          <polygon points="140,15 165,15 152,34" fill="#10b981"/>
          <polygon points="190,15 215,15 202,34" fill="#f59e0b"/>
          <polygon points="240,13 265,13 252,32" fill="#8b5cf6"/>
          <polygon points="290,9 315,9 302,28" fill="#ec4899"/>
          <polygon points="340,13 365,13 352,32" fill="#3b82f6"/>
          <polygon points="390,15 415,15 402,34" fill="#f59e0b"/>
          <polygon points="440,15 465,15 452,34" fill="#10b981"/>
          <polygon points="490,13 515,13 502,32" fill="#ef4444"/>
          <polygon points="540,9 565,9 552,28" fill="#8b5cf6"/>
        </svg>
      </div>

      <!-- Top Row: Competition Header, Round Counter, and Big Countdown Timer -->
      <div class="relative z-20 flex items-center justify-between w-full max-w-5xl mx-auto px-6 sm:px-12 pt-3">
        <div class="flex flex-col">
          <span class="text-[10px] uppercase tracking-widest text-amber-300 font-extrabold flex items-center gap-1.5 drop-shadow">
            <span class="w-2.5 h-2.5 rounded-full bg-red-500 animate-ping"></span>
            Babak Cepat Tepat Regu
          </span>
          <h2 id="hostQuestionCounter" class="text-sm sm:text-xl font-black text-white font-fun drop-shadow">
            Soal #1 dari {{ count($questions ?? [1]) }}
          </h2>
        </div>

        <!-- Big Classroom Timer Clocks -->
        <div class="relative flex items-center justify-center">
          <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-slate-900 border-4 border-amber-400 flex flex-col items-center justify-center shadow-[0_0_24px_rgba(245,158,11,0.6)]">
            <span id="hostTimerText" class="text-2xl sm:text-3xl font-black font-fun text-white leading-none">10</span>
            <span class="text-[8px] uppercase tracking-wider text-amber-300 font-extrabold">Detik</span>
          </div>
        </div>

        <!-- Team Readiness Counter -->
        <div data-open-answer-status class="text-right">
          <span class="text-[10px] uppercase tracking-widest text-slate-200 font-bold drop-shadow">Kesiapan Regu</span>
          <div class="flex items-center gap-1.5 justify-end">
            <span id="hostAnsweredBadge" class="text-sm sm:text-lg font-black text-emerald-400 font-fun drop-shadow">0 / 4 Regu</span>
          </div>
        </div>
      </div>

      <!-- Center: School Blackboard Question Screen -->
      <div class="relative z-20 my-auto py-2 w-full max-w-3xl mx-auto text-center flex flex-col items-center px-4">
        <div class="w-full blackboard-frame rounded-2xl p-4 sm:p-6 relative">
          <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-4 py-1 rounded-full bg-amber-700 border border-amber-400 text-[10px] font-black uppercase tracking-widest text-amber-100 shadow">
            Papan Soal Cerdas Cermat
          </div>
          
          <div class="absolute inset-0 bg-[radial-gradient(#ffffff08_1px,transparent_1px)] [background-size:16px_16px] pointer-events-none rounded-xl"></div>

          <div id="hostQuestionImgWrap" class="hidden max-h-40 overflow-hidden mb-2 rounded-xl border border-amber-800/60 bg-black/30 p-1">
            <img id="hostQuestionImg" src="" alt="Gambar Soal" class="max-h-36 object-contain mx-auto rounded-lg">
          </div>

          <p id="hostQuestionText" class="relative z-10 text-base sm:text-2xl font-black text-amber-50 leading-snug sm:leading-relaxed mt-2 font-chalk">
            Memuat pertanyaan kuis...
          </p>

          <div id="hostRevealBox" class="mt-3 pt-3 border-t border-emerald-500/30 hidden relative z-10">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400 text-emerald-300 font-bold text-xs sm:text-sm shadow-[0_0_15px_rgba(16,185,129,0.3)]">
              <span>Jawaban Benar:</span>
              <span id="hostCorrectAnswerText" class="font-black text-white underline text-sm sm:text-base"></span>
            </div>
            <p id="hostExplanationText" class="text-[11px] text-emerald-200 mt-1 italic"></p>
          </div>
        </div>
      </div>

      <!-- Bottom Stage: Parquet Wood Flooring with 4 Contestant Student Podiums -->
      <div class="relative z-10 w-full max-w-4xl mx-auto pt-3 stage-parquet rounded-t-3xl px-2 sm:px-6">
        <div class="grid grid-cols-4 gap-2 sm:gap-4 items-end">
          
          <!-- REGU 1: GARUDA (MERAH) -->
          <div id="podium-1" class="flex flex-col items-center relative">
            <div id="scorePop-1" class="absolute -top-12 text-emerald-300 font-black font-fun text-sm sm:text-xl hidden pointer-events-none drop-shadow-lg z-30">+1000</div>
            
            <div id="avatar-1" class="student-body relative flex flex-col items-center student-thinking mb-[-4px] z-10 transition-all">
              <div id="emotion-1" class="text-sm sm:text-lg absolute -top-5 filter drop-shadow">🤔</div>
              <svg class="w-16 h-20 sm:w-22 sm:h-26 drop-shadow-2xl" viewBox="0 0 100 120" fill="none">

        <path d="M5 120 C5 99 17 90 34 85 L50 92 L66 85 C83 90 95 99 95 120 Z" fill="#ffffff"/>
        <path d="M66 85 C83 90 95 99 95 120 L76 120 C76 104 73 94 66 85 Z" fill="#e2e8f0"/>
        <path d="M5 120 C5 99 17 90 34 85" stroke="#cbd5e1" stroke-width="1.2" fill="none"/>
        <polygon points="34,85 50,96 38,104 27,92" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="66,85 50,96 62,104 73,92" fill="#eef2f7" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="46,94 54,94 53,100 47,100" fill="#dc2626"/>
        <polygon points="47,100 53,100 56,117 50,121 44,117" fill="#dc2626"/>
        <polygon points="50,100 53,100 56,117 50,121" fill="#9a1b1b" opacity=".55"/>
        <rect x="69" y="106" width="11" height="9" rx="1.5" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>
        <rect x="71" y="108.5" width="7" height="1.6" fill="#ef4444"/><rect x="71" y="111.5" width="7" height="1.6" fill="#94a3b8"/>
        <rect x="43" y="68" width="14" height="22" rx="4" fill="#ffdcc2"/>
        <path d="M43 76 Q50 84 57 76 L57 82 Q50 88 43 82 Z" fill="#dbbda7" opacity=".7"/>
        <circle cx="24.5" cy="52" r="5" fill="#ffdcc2"/><circle cx="24.5" cy="52" r="2.2" fill="#dbbda7"/>
        <circle cx="75.5" cy="52" r="5" fill="#ffdcc2"/><circle cx="75.5" cy="52" r="2.2" fill="#dbbda7"/><ellipse cx="50" cy="48" rx="25.5" ry="27.5" fill="#ffdcc2"/>
           <path d="M30 66 Q50 80 70 66 Q66 76 50 77 Q34 76 30 66 Z" fill="#dbbda7" opacity=".35"/>
        <circle cx="33" cy="59.5" r="4.6" fill="#fb7185" opacity=".26"/>
        <circle cx="67" cy="59.5" r="4.6" fill="#fb7185" opacity=".26"/>
        <ellipse cx="38" cy="50.5" rx="5" ry="5.6" fill="#ffffff"/>
        <ellipse cx="62" cy="50.5" rx="5" ry="5.6" fill="#ffffff"/>
        <circle cx="38.6" cy="51.3" r="3.5" fill="#1f2937"/>
        <circle cx="62.6" cy="51.3" r="3.5" fill="#1f2937"/>
        <circle cx="39.9" cy="49.8" r="1.25" fill="#ffffff"/>
        <circle cx="63.9" cy="49.8" r="1.25" fill="#ffffff"/>
        <path d="M32.5 42.5 Q38 40 43.5 42.5" stroke="#2b1608" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M56.5 42.5 Q62 40 67.5 42.5" stroke="#2b1608" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M50 56.5 Q52.6 60.5 49.2 61.1" stroke="#b89e8c" stroke-width="1.6" stroke-linecap="round" fill="none"/>
        <path id="mouth-1" d="M43 64.5 Q50 70.5 57 64.5" stroke="#9a3412" stroke-width="2.5" stroke-linecap="round" fill="none"/>
          <path d="M24 47 C19 17 37 9 52 10 C70 10 83 22 77 47 C74 35 66 29 56 27.5 C44 30 32 31 24 47 Z" fill="#2b1608"/>
          <path d="M34 20 Q47 14.5 62 18" stroke="#75685e" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".55"/>
          <rect x="28.5" y="43.5" width="19" height="14.5" rx="5" fill="#bae6fd" fill-opacity=".22" stroke="#1e293b" stroke-width="2.3"/>
          <rect x="52.5" y="43.5" width="19" height="14.5" rx="5" fill="#bae6fd" fill-opacity=".22" stroke="#1e293b" stroke-width="2.3"/>
          <path d="M47.5 49 Q50 47 52.5 49" stroke="#1e293b" stroke-width="2.2" fill="none"/>
          <path d="M28.5 48 L24 47 M71.5 48 L76 47" stroke="#1e293b" stroke-width="2" stroke-linecap="round"/>
          <path d="M31 46 L36 46" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".7"/>
              </svg>
              <div id="statusBadge-1" class="absolute bottom-5 -right-1 w-5 h-5 rounded-full bg-emerald-500 border-2 border-white flex items-center justify-center text-[10px] font-black shadow-md hidden">✓</div>
            </div>

            <div id="lamp-1" class="w-10 sm:w-16 h-3 rounded-full bg-slate-800 border-2 border-slate-600 mb-1 podium-lamp"></div>

            <div class="w-full school-desk rounded-t-xl sm:rounded-t-2xl p-1.5 sm:p-2 text-center flex flex-col justify-center min-h-[75px] sm:min-h-[95px] relative">
              <div class="desk-banner rounded-lg py-0.5 px-1 mb-1">
                <span class="text-[9px] sm:text-[11px] font-black text-rose-300 uppercase tracking-tight truncate block">1: Garuda</span>
              </div>
              <span id="score-1" class="text-sm sm:text-xl font-black font-fun text-white tracking-tight drop-shadow leading-none">0</span>
              <span id="answerTag-1" class="text-[8px] sm:text-[9px] font-black text-slate-300 uppercase mt-0.5 hidden">Locked</span>
            </div>
          </div>

          <!-- REGU 2: RAJAWALI (BIRU) -->
          <div id="podium-2" class="flex flex-col items-center relative">
            <div id="scorePop-2" class="absolute -top-12 text-emerald-300 font-black font-fun text-sm sm:text-xl hidden pointer-events-none drop-shadow-lg z-30">+1000</div>
            
            <div id="avatar-2" class="student-body relative flex flex-col items-center student-thinking mb-[-4px] z-10 transition-all">
              <div id="emotion-2" class="text-sm sm:text-lg absolute -top-5 filter drop-shadow">🤔</div>
              <svg class="w-16 h-20 sm:w-22 sm:h-26 drop-shadow-2xl" viewBox="0 0 100 120" fill="none">

          <circle cx="15" cy="38" r="13.5" fill="#1c1917"/>
          <circle cx="85" cy="38" r="13.5" fill="#1c1917"/>
          <path d="M9 33 Q13 26 20 27" stroke="#6b6a68" stroke-width="2" stroke-linecap="round" fill="none" opacity=".55"/>
          <path d="M80 27 Q87 26 91 33" stroke="#6b6a68" stroke-width="2" stroke-linecap="round" fill="none" opacity=".55"/>
        <path d="M5 120 C5 99 17 90 34 85 L50 92 L66 85 C83 90 95 99 95 120 Z" fill="#ffffff"/>
        <path d="M66 85 C83 90 95 99 95 120 L76 120 C76 104 73 94 66 85 Z" fill="#e2e8f0"/>
        <path d="M5 120 C5 99 17 90 34 85" stroke="#cbd5e1" stroke-width="1.2" fill="none"/>
        <polygon points="34,85 50,96 38,104 27,92" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="66,85 50,96 62,104 73,92" fill="#eef2f7" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="46,94 54,94 53,100 47,100" fill="#2563eb"/>
        <polygon points="47,100 53,100 56,117 50,121 44,117" fill="#2563eb"/>
        <polygon points="50,100 53,100 56,117 50,121" fill="#1a45a5" opacity=".55"/>
        <rect x="69" y="106" width="11" height="9" rx="1.5" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>
        <rect x="71" y="108.5" width="7" height="1.6" fill="#ef4444"/><rect x="71" y="111.5" width="7" height="1.6" fill="#94a3b8"/>
        <rect x="43" y="68" width="14" height="22" rx="4" fill="#f6c9a0"/>
        <path d="M43 76 Q50 84 57 76 L57 82 Q50 88 43 82 Z" fill="#d4ad8a" opacity=".7"/>
        <circle cx="24.5" cy="52" r="5" fill="#f6c9a0"/><circle cx="24.5" cy="52" r="2.2" fill="#d4ad8a"/>
        <circle cx="75.5" cy="52" r="5" fill="#f6c9a0"/><circle cx="75.5" cy="52" r="2.2" fill="#d4ad8a"/><ellipse cx="50" cy="48" rx="25.5" ry="27.5" fill="#f6c9a0"/>
           <path d="M30 66 Q50 80 70 66 Q66 76 50 77 Q34 76 30 66 Z" fill="#d4ad8a" opacity=".35"/>
        <circle cx="33" cy="59.5" r="4.6" fill="#fb7185" opacity=".26"/>
        <circle cx="67" cy="59.5" r="4.6" fill="#fb7185" opacity=".26"/>
        <ellipse cx="38" cy="50.5" rx="5" ry="5.6" fill="#ffffff"/>
        <ellipse cx="62" cy="50.5" rx="5" ry="5.6" fill="#ffffff"/>
        <circle cx="38.6" cy="51.3" r="3.5" fill="#1f2937"/>
        <circle cx="62.6" cy="51.3" r="3.5" fill="#1f2937"/>
        <circle cx="39.9" cy="49.8" r="1.25" fill="#ffffff"/>
        <circle cx="63.9" cy="49.8" r="1.25" fill="#ffffff"/>
        <path d="M32.5 42.5 Q38 40 43.5 42.5" stroke="#1c1917" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M56.5 42.5 Q62 40 67.5 42.5" stroke="#1c1917" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M50 56.5 Q52.6 60.5 49.2 61.1" stroke="#b19173" stroke-width="1.6" stroke-linecap="round" fill="none"/>
        <path id="mouth-2" d="M43 64.5 Q50 70.5 57 64.5" stroke="#9a3412" stroke-width="2.5" stroke-linecap="round" fill="none"/>
          <circle cx="21" cy="46" r="4.8" fill="#2563eb" stroke="#1a45a5" stroke-width="1.2"/>
          <circle cx="79" cy="46" r="4.8" fill="#2563eb" stroke="#1a45a5" stroke-width="1.2"/>
          <path d="M24 48 C19 13 81 13 76 48 C71 36 63 30 50 31 C37 30 29 36 24 48 Z" fill="#1c1917"/>
          <path d="M34 27 Q48 21.5 64 27" stroke="#6b6a68" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".55"/>
          <path d="M42 31 Q50 38 58 31" stroke="#1c1917" stroke-width="5" stroke-linecap="round" fill="none"/>
              </svg>
              <div id="statusBadge-2" class="absolute bottom-5 -right-1 w-5 h-5 rounded-full bg-emerald-500 border-2 border-white flex items-center justify-center text-[10px] font-black shadow-md hidden">✓</div>
            </div>

            <div id="lamp-2" class="w-10 sm:w-16 h-3 rounded-full bg-slate-800 border-2 border-slate-600 mb-1 podium-lamp"></div>

            <div class="w-full school-desk rounded-t-xl sm:rounded-t-2xl p-1.5 sm:p-2 text-center flex flex-col justify-center min-h-[75px] sm:min-h-[95px] relative">
              <div class="desk-banner rounded-lg py-0.5 px-1 mb-1">
                <span class="text-[9px] sm:text-[11px] font-black text-blue-300 uppercase tracking-tight truncate block">2: Rajawali</span>
              </div>
              <span id="score-2" class="text-sm sm:text-xl font-black font-fun text-white tracking-tight drop-shadow leading-none">0</span>
              <span id="answerTag-2" class="text-[8px] sm:text-[9px] font-black text-slate-300 uppercase mt-0.5 hidden">Locked</span>
            </div>
          </div>

          <!-- REGU 3: CENDRAWASIH (KUNING) -->
          <div id="podium-3" class="flex flex-col items-center relative">
            <div id="scorePop-3" class="absolute -top-12 text-emerald-300 font-black font-fun text-sm sm:text-xl hidden pointer-events-none drop-shadow-lg z-30">+1000</div>
            
            <div id="avatar-3" class="student-body relative flex flex-col items-center student-thinking mb-[-4px] z-10 transition-all">
              <div id="emotion-3" class="text-sm sm:text-lg absolute -top-5 filter drop-shadow">🤔</div>
              <svg class="w-16 h-20 sm:w-22 sm:h-26 drop-shadow-2xl" viewBox="0 0 100 120" fill="none">

        <path d="M5 120 C5 99 17 90 34 85 L50 92 L66 85 C83 90 95 99 95 120 Z" fill="#ffffff"/>
        <path d="M66 85 C83 90 95 99 95 120 L76 120 C76 104 73 94 66 85 Z" fill="#e2e8f0"/>
        <path d="M5 120 C5 99 17 90 34 85" stroke="#cbd5e1" stroke-width="1.2" fill="none"/>
        <polygon points="34,85 50,96 38,104 27,92" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="66,85 50,96 62,104 73,92" fill="#eef2f7" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="46,94 54,94 53,100 47,100" fill="#eab308"/>
        <polygon points="47,100 53,100 56,117 50,121 44,117" fill="#eab308"/>
        <polygon points="50,100 53,100 56,117 50,121" fill="#a47d06" opacity=".55"/>
        <rect x="69" y="106" width="11" height="9" rx="1.5" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>
        <rect x="71" y="108.5" width="7" height="1.6" fill="#ef4444"/><rect x="71" y="111.5" width="7" height="1.6" fill="#94a3b8"/>
        <rect x="43" y="68" width="14" height="22" rx="4" fill="#e8b384"/>
        <path d="M43 76 Q50 84 57 76 L57 82 Q50 88 43 82 Z" fill="#c89a72" opacity=".7"/>
        <circle cx="24.5" cy="52" r="5" fill="#e8b384"/><circle cx="24.5" cy="52" r="2.2" fill="#c89a72"/>
        <circle cx="75.5" cy="52" r="5" fill="#e8b384"/><circle cx="75.5" cy="52" r="2.2" fill="#c89a72"/><ellipse cx="50" cy="48" rx="25.5" ry="27.5" fill="#e8b384"/>
           <path d="M30 66 Q50 80 70 66 Q66 76 50 77 Q34 76 30 66 Z" fill="#c89a72" opacity=".35"/>
        <circle cx="33" cy="59.5" r="4.6" fill="#fb7185" opacity=".26"/>
        <circle cx="67" cy="59.5" r="4.6" fill="#fb7185" opacity=".26"/>
        <ellipse cx="38" cy="50.5" rx="5" ry="5.6" fill="#ffffff"/>
        <ellipse cx="62" cy="50.5" rx="5" ry="5.6" fill="#ffffff"/>
        <circle cx="38.6" cy="51.3" r="3.5" fill="#1f2937"/>
        <circle cx="62.6" cy="51.3" r="3.5" fill="#1f2937"/>
        <circle cx="39.9" cy="49.8" r="1.25" fill="#ffffff"/>
        <circle cx="63.9" cy="49.8" r="1.25" fill="#ffffff"/>
        <path d="M32.5 42.5 Q38 40 43.5 42.5" stroke="#3b2314" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M56.5 42.5 Q62 40 67.5 42.5" stroke="#3b2314" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M50 56.5 Q52.6 60.5 49.2 61.1" stroke="#a7815f" stroke-width="1.6" stroke-linecap="round" fill="none"/>
        <path id="mouth-3" d="M43 64.5 Q50 70.5 57 64.5" stroke="#9a3412" stroke-width="2.5" stroke-linecap="round" fill="none"/>
          <path d="M24 44 C19 14 81 14 76 44 C72 35 64 31 50 31 C36 31 28 35 24 44 Z" fill="#3b2314"/>
          <path d="M24 37 Q50 27 76 37 L76 45 Q50 35 24 45 Z" fill="#eab308" stroke="#a47d06" stroke-width="1.3" stroke-linejoin="round"/>
          <path d="M28 36 Q50 28 72 36" stroke="#ffffff" stroke-width="1.4" fill="none" opacity=".45"/>
              </svg>
              <div id="statusBadge-3" class="absolute bottom-5 -right-1 w-5 h-5 rounded-full bg-emerald-500 border-2 border-white flex items-center justify-center text-[10px] font-black shadow-md hidden">✓</div>
            </div>

            <div id="lamp-3" class="w-10 sm:w-16 h-3 rounded-full bg-slate-800 border-2 border-slate-600 mb-1 podium-lamp"></div>

            <div class="w-full school-desk rounded-t-xl sm:rounded-t-2xl p-1.5 sm:p-2 text-center flex flex-col justify-center min-h-[75px] sm:min-h-[95px] relative">
              <div class="desk-banner rounded-lg py-0.5 px-1 mb-1">
                <span class="text-[9px] sm:text-[11px] font-black text-amber-300 uppercase tracking-tight truncate block">3: Cendrawasih</span>
              </div>
              <span id="score-3" class="text-sm sm:text-xl font-black font-fun text-white tracking-tight drop-shadow leading-none">0</span>
              <span id="answerTag-3" class="text-[8px] sm:text-[9px] font-black text-slate-300 uppercase mt-0.5 hidden">Locked</span>
            </div>
          </div>

          <!-- REGU 4: KOMODO (HIJAU) -->
          <div id="podium-4" class="flex flex-col items-center relative">
            <div id="scorePop-4" class="absolute -top-12 text-emerald-300 font-black font-fun text-sm sm:text-xl hidden pointer-events-none drop-shadow-lg z-30">+1000</div>
            
            <div id="avatar-4" class="student-body relative flex flex-col items-center student-thinking mb-[-4px] z-10 transition-all">
              <div id="emotion-4" class="text-sm sm:text-lg absolute -top-5 filter drop-shadow">🤔</div>
              <svg class="w-16 h-20 sm:w-22 sm:h-26 drop-shadow-2xl" viewBox="0 0 100 120" fill="none">

        <path d="M5 120 C5 99 17 90 34 85 L50 92 L66 85 C83 90 95 99 95 120 Z" fill="#ffffff"/>
        <path d="M66 85 C83 90 95 99 95 120 L76 120 C76 104 73 94 66 85 Z" fill="#e2e8f0"/>
        <path d="M5 120 C5 99 17 90 34 85" stroke="#cbd5e1" stroke-width="1.2" fill="none"/>
        <path d="M50 13 C27 13 17 33 18 52 C18 64 21 72 20 84 C19 95 27 105 39 109 L50 112 L61 109 C73 105 81 95 80 84 C79 72 82 64 82 52 C83 33 73 13 50 13 Z" fill="#059669"/>
        <path d="M62 14 C78 22 83 40 82 52 C82 64 79 72 80 84 C81 95 73 105 61 109 L50 112 C58 96 60 70 62 14 Z" fill="#047857" opacity=".55"/>
        <path d="M30 88 Q50 100 70 88" stroke="#047857" stroke-width="1.6" fill="none" opacity=".7"/>
        <path d="M28 98 Q50 108 72 98" stroke="#34d399" stroke-width="1.2" fill="none" opacity=".45"/>
        <circle cx="61" cy="94" r="3.2" fill="#10b981" stroke="#ffffff" stroke-width="1.2"/><ellipse cx="50" cy="49" rx="20.5" ry="24" fill="#ffdcc2"/>
           <ellipse cx="50" cy="49" rx="20.5" ry="24" fill="none" stroke="#047857" stroke-width="2.6" opacity=".55"/>
           <path d="M30.5 36 Q50 24 69.5 36 L69.5 41 Q50 31 30.5 41 Z" fill="#059669"/>
           <path d="M30.5 36 Q50 24 69.5 36" stroke="#34d399" stroke-width="1.2" fill="none" opacity=".5"/>
        <circle cx="37" cy="59" r="4.6" fill="#fb7185" opacity=".26"/>
        <circle cx="63" cy="59" r="4.6" fill="#fb7185" opacity=".26"/>
        <ellipse cx="42" cy="50" rx="5" ry="5.6" fill="#ffffff"/>
        <ellipse cx="58" cy="50" rx="5" ry="5.6" fill="#ffffff"/>
        <circle cx="42.6" cy="50.8" r="3.5" fill="#1f2937"/>
        <circle cx="58.6" cy="50.8" r="3.5" fill="#1f2937"/>
        <circle cx="43.9" cy="49.3" r="1.25" fill="#ffffff"/>
        <circle cx="59.9" cy="49.3" r="1.25" fill="#ffffff"/>
        <path d="M36.5 42 Q42 39.5 47.5 42" stroke="#3b2314" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M52.5 42 Q58 39.5 63.5 42" stroke="#3b2314" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M50 56 Q52.6 60 49.2 60.6" stroke="#b89e8c" stroke-width="1.6" stroke-linecap="round" fill="none"/>
        <path id="mouth-4" d="M45 64 Q50 69 55 64" stroke="#9a3412" stroke-width="2.5" stroke-linecap="round" fill="none"/>
              </svg>
              <div id="statusBadge-4" class="absolute bottom-5 -right-1 w-5 h-5 rounded-full bg-emerald-500 border-2 border-white flex items-center justify-center text-[10px] font-black shadow-md hidden">✓</div>
            </div>

            <div id="lamp-4" class="w-10 sm:w-16 h-3 rounded-full bg-slate-800 border-2 border-slate-600 mb-1 podium-lamp"></div>

            <div class="w-full school-desk rounded-t-xl sm:rounded-t-2xl p-1.5 sm:p-2 text-center flex flex-col justify-center min-h-[75px] sm:min-h-[95px] relative">
              <div class="desk-banner rounded-lg py-0.5 px-1 mb-1">
                <span class="text-[9px] sm:text-[11px] font-black text-emerald-300 uppercase tracking-tight truncate block">4: Komodo</span>
              </div>
              <span id="score-4" class="text-sm sm:text-xl font-black font-fun text-white tracking-tight drop-shadow leading-none">0</span>
              <span id="answerTag-4" class="text-[8px] sm:text-[9px] font-black text-slate-300 uppercase mt-0.5 hidden">Locked</span>
            </div>
          </div>

        </div>
      </div>

      <!-- Host Bottom Action Bar -->
      <div class="relative z-10 flex flex-wrap items-center justify-between gap-2 p-3 bg-slate-950 border-t border-slate-800 text-xs">
        <div class="flex items-center gap-2">
          <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
          <span class="text-slate-300 font-medium text-[11px]">Siswa memilih jawaban dari HP tanpa menekan bel (Auto-Lock).</span>
        </div>
        <div class="flex gap-2">
          <button id="hostRevealBtn" class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 font-bold text-slate-950 transition active:scale-95 shadow font-fun">
            Buka Kunci Jawaban
          </button>
          <button id="hostResetBtn" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 font-semibold text-slate-300 transition">
            Ulangi Soal Ini
          </button>
        </div>
      </div>
    </section>

    @else
    <!-- ==========================================================================
         B. PLAYER / MURID VIEW (HANYA BERUPA ABCD DAN SOAL SAJA - HP SISWA)
         ========================================================================== -->
    <section id="playerSection" class="col-span-12 max-w-md mx-auto w-full bg-slate-900 p-3 sm:p-5 flex flex-col justify-between overflow-y-auto min-h-screen">
      
      <!-- Controller Top Header -->
      <div class="flex flex-col gap-2">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold uppercase tracking-wider text-amber-400 font-fun">
            Gawai Siswa • PIN {{ $room_code ?? 'DEMO99' }}
          </span>
          <span class="text-[11px] font-bold text-slate-300 bg-slate-800 px-2 py-0.5 rounded-md border border-slate-700">
            {{ $playerName ?? 'Siswa' }}
          </span>
        </div>

        <!-- Student Question Info Bar -->
        <div class="bg-slate-800/90 rounded-2xl p-3 border border-slate-700 flex items-center justify-between shadow">
          <div>
            <div id="playerTeamName" class="text-xs sm:text-sm font-extrabold text-amber-300">
              Regu {{ $playerTeam ?? 1 }}: {{ ($playerTeam ?? 1) == 1 ? 'Garuda 🇮🇩' : (($playerTeam ?? 1) == 2 ? 'Rajawali 🦅' : (($playerTeam ?? 1) == 3 ? 'Cendrawasih 🦜' : 'Komodo 🦎')) }}
            </div>
            <div id="playerScoreDisplay" class="text-xs font-medium text-slate-300">Skor Regu: <span class="font-bold text-white">0 Poin</span></div>
          </div>
          <div class="w-11 h-11 rounded-full bg-slate-900 border-2 border-amber-400 flex items-center justify-center shadow-[0_0_12px_rgba(251,191,36,0.3)]">
            <span id="playerTimerText" class="font-black font-fun text-sm text-amber-300">10</span>
          </div>
        </div>

        <!-- Soal di HP Murid -->
        <div class="bg-amber-950/20 rounded-xl p-3 border border-amber-600/30">
          <span class="text-[9px] uppercase tracking-widest text-amber-400 font-extrabold block mb-0.5">Pertanyaan:</span>
          
          <div id="playerQuestionImgWrap" class="hidden max-h-32 overflow-hidden mb-2 rounded-lg bg-black/40 p-1">
            <img id="playerQuestionImg" src="" alt="Gambar Soal Siswa" class="max-h-28 object-contain mx-auto rounded">
          </div>

          <p id="playerQuestionText" class="text-xs sm:text-sm font-bold text-white leading-snug">
            Memuat soal...
          </p>
        </div>
      </div>

      <!-- Locked Banner -->
      <div id="playerLockedBanner" class="my-3 py-3 px-4 rounded-2xl bg-emerald-500/20 border-2 border-emerald-400 text-center flex flex-col items-center justify-center gap-1 shadow-lg hidden">
        <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center font-bold text-sm shadow">✓</div>
        <span class="text-sm font-black text-emerald-300 uppercase tracking-wide">Jawaban Regu Terkunci!</span>
        <span id="playerChosenOption" class="text-xs font-semibold text-slate-200">Pilihan: -</span>
        <span class="text-[10px] text-slate-400">Lampu panggung telah menyala hijau. Tunggu jawaban diumumkan oleh guru!</span>
      </div>

      <!-- Result Feedback Box for Student -->
      <div id="playerResultBanner" class="my-3 py-3 px-4 rounded-2xl border-2 text-center flex flex-col items-center justify-center gap-1 shadow-lg hidden">
        <span id="playerResultTitle" class="text-sm font-black uppercase tracking-wide"></span>
        <span id="playerResultSubtitle" class="text-xs font-semibold"></span>
        <p id="playerResultExplanation" class="text-[10px] text-slate-300 mt-1 italic"></p>
      </div>

      <!-- Turn / Spectator Banner -->
      <div id="playerTurnBanner" class="my-2.5 py-2.5 px-4 rounded-2xl border-2 text-center flex items-center justify-between gap-3 shadow-md bg-amber-500/20 border-amber-400">
        <div class="flex items-center gap-2.5 text-left">
          <span id="playerTurnIcon" class="w-8 h-8 rounded-xl bg-amber-500/30 text-amber-300 border border-amber-400 flex items-center justify-center font-bold text-base shrink-0">🎯</span>
          <div>
            <div id="playerTurnTitle" class="text-xs font-black uppercase tracking-wide text-amber-300">GILIRAN KAMU MENJAWAB!</div>
            <div id="playerTurnSubtitle" class="text-[11px] text-slate-300">Kamu adalah perwakilan kelompok untuk soal ini.</div>
          </div>
        </div>
        <span id="playerTurnBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-400 text-slate-950 uppercase shrink-0">AKTIF</span>
      </div>

      <!-- 4 Kahoot Style ABCD Tactile Buttons (HANYA ABCD DAN SOAL SAJA) -->
      <div id="playerButtonsGrid" class="grid grid-cols-2 gap-2.5 sm:gap-3 my-2">
        
        <!-- Button A (Red Triangle) -->
        <button id="btnA" class="kahoot-btn btn-red min-h-24 sm:min-h-28 h-auto flex flex-col items-center justify-center px-2 py-3 text-white group" data-option="0">
          <svg class="w-7 h-7 sm:w-9 sm:h-9 mb-1 text-white filter drop-shadow group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="currentColor">
            <polygon points="12,4 4,20 20,20"/>
          </svg>
          <span id="btnLabelA" class="text-xs sm:text-sm font-black tracking-tight text-center leading-snug px-1 break-words [overflow-wrap:anywhere]">Opsi A</span>
        </button>

        <!-- Button B (Blue Diamond) -->
        <button id="btnB" class="kahoot-btn btn-blue min-h-24 sm:min-h-28 h-auto flex flex-col items-center justify-center px-2 py-3 text-white group" data-option="1">
          <svg class="w-7 h-7 sm:w-9 sm:h-9 mb-1 text-white filter drop-shadow group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="currentColor">
            <polygon points="12,3 21,12 12,21 3,12"/>
          </svg>
          <span id="btnLabelB" class="text-xs sm:text-sm font-black tracking-tight text-center leading-snug px-1 break-words [overflow-wrap:anywhere]">Opsi B</span>
        </button>

        <!-- Button C (Yellow Circle) -->
        <button id="btnC" class="kahoot-btn btn-yellow min-h-24 sm:min-h-28 h-auto flex flex-col items-center justify-center px-2 py-3 text-white group" data-option="2">
          <svg class="w-7 h-7 sm:w-9 sm:h-9 mb-1 text-white filter drop-shadow group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="currentColor">
            <circle cx="12" cy="12" r="9"/>
          </svg>
          <span id="btnLabelC" class="text-xs sm:text-sm font-black tracking-tight text-center leading-snug px-1 break-words [overflow-wrap:anywhere]">Opsi C</span>
        </button>

        <!-- Button D (Green Square) -->
        <button id="btnD" class="kahoot-btn btn-green min-h-24 sm:min-h-28 h-auto flex flex-col items-center justify-center px-2 py-3 text-white group" data-option="3">
          <svg class="w-7 h-7 sm:w-9 sm:h-9 mb-1 text-white filter drop-shadow group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="currentColor">
            <rect x="4" y="4" width="16" height="16" rx="2"/>
          </svg>
          <span id="btnLabelD" class="text-xs sm:text-sm font-black tracking-tight text-center leading-snug px-1 break-words [overflow-wrap:anywhere]">Opsi D</span>
        </button>

      </div>

      <div class="text-center text-[10px] text-slate-500 font-medium pb-2">
        Pilih 1 opsi jawaban yang paling tepat. Jawaban langsung tersinkron ke panggung proyektor.
      </div>
    </section>
    @endif

  </main>

  <!-- ==========================================================================
       JAVASCRIPT GAME RUNNER: REVERB / BROADCASTCHANNEL SYNC & LOGIC
       ========================================================================== -->
  <script src="{{ asset('js/live-quiz-sync.js') }}?v={{ filemtime(public_path('js/live-quiz-sync.js')) }}"></script>
  <script>
    const IS_HOST = @json((bool) ($isHost ?? false));
    const ROOM_CODE = @json((string) ($room_code ?? 'DEMO99'));
    const PLAYER_NAME = @json((string) ($playerName ?? 'Siswa'));
    const PLAYER_TEAM = @json((int) ($playerTeam ?? 1));
    const RAW_QUESTIONS = @json($questions ?? []);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Data Pertanyaan
    const QUIZ_LIST = (RAW_QUESTIONS && RAW_QUESTIONS.length > 0) ? RAW_QUESTIONS.map((q, idx) => {
      let qText = q.pertanyaan || q.question || 'Pertanyaan tidak tersedia';
      let qImg = q.gambar || q.image || '';
      let qDuration = q.durasi || 20;
      let qExplanation = q.pembahasan || q.explanation || '';
      let options = ['Opsi A', 'Opsi B', 'Opsi C', 'Opsi D'];
      let correctIdx = 0;

      if (Array.isArray(q.pilihan)) {
        options = q.pilihan.map(p => p.teks || p.text || '-');
        const foundIdx = q.pilihan.findIndex(p => p.benar || p.is_correct);
        if (foundIdx >= 0) correctIdx = foundIdx;
        if (!qExplanation && q.pilihan[correctIdx]?.penjelasan) {
          qExplanation = q.pilihan[correctIdx].penjelasan;
        }
      } else if (Array.isArray(q.options)) {
        options = q.options;
        correctIdx = (typeof q.answer === 'number') ? q.answer : 0;
      }

      if (typeof q.jawaban === 'number') {
        correctIdx = q.jawaban;
      } else if (typeof q.kunci === 'string') {
        const letter = q.kunci.toUpperCase().trim();
        const letterIdx = letter.charCodeAt(0) - 65;
        if (letterIdx >= 0 && letterIdx < 4) correctIdx = letterIdx;
      }

      return {
        question: qText,
        image: qImg,
        duration: qDuration,
        options: options,
        answer: correctIdx,
        explanation: qExplanation
      };
    }) : [
      {
        question: "Apakah nama ibukota masa depan Negara Kesatuan Republik Indonesia?",
        options: ["Nusantara", "Jakarta", "Bandung", "Surabaya"],
        answer: 0,
        explanation: "Ibu Kota Nusantara (IKN) merupakan calon ibukota masa depan Indonesia di Kalimantan Timur."
      },
      {
        question: "Planet manakah yang terkenal dengan sebutan 'Planet Merah' di tata surya kita?",
        options: ["Venus", "Mars", "Jupiter", "Merkurius"],
        answer: 1,
        explanation: "Mars memiliki permukaan kaya besi oksida yang membuatnya tampak kemerahan."
      },
      {
        question: "Siapakah tokoh nasional pencipta lagu kebangsaan 'Indonesia Raya'?",
        options: ["Ismail Marzuki", "Kusbini", "W.R. Soepratman", "C. Simanjuntak"],
        answer: 2,
        explanation: "W.R. Soepratman memperdengarkan lagu Indonesia Raya pertama kali saat Sumpah Pemuda 1928."
      },
      {
        question: "Zat hijau pada daun yang berperan penting dalam proses fotosintesis adalah...",
        options: ["Stomata", "Klorofil", "Kloroplas", "Sitoplasma"],
        answer: 1,
        explanation: "Klorofil adalah pigmen penyerap energi cahaya matahari dalam fotosintesis."
      },
      {
        question: "Berapakah hasil dari operasi perkalian 15 × 12?",
        options: ["160", "170", "175", "180"],
        answer: 3,
        explanation: "15 × 12 = 180."
      }
    ];

    /* Procedural Audio */
    class SoundFX {
      constructor() {
        this.ctx = null;
        this.muted = false;
      }
      init() {
        if (!this.ctx) {
          const AudioContext = window.AudioContext || window.webkitAudioContext;
          if (AudioContext) this.ctx = new AudioContext();
        }
        if (this.ctx && this.ctx.state === 'suspended') this.ctx.resume();
      }
      toggleMute() {
        this.muted = !this.muted;
        return this.muted;
      }
      playTone(freq, type = 'sine', duration = 0.15, vol = 0.15, pitchBend = 0) {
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
        } catch (e) {}
      }
      playTick() { this.playTone(800, 'triangle', 0.04, 0.08); }
      playLock() {
        this.playTone(523.25, 'sine', 0.1, 0.14);
        setTimeout(() => this.playTone(659.25, 'sine', 0.18, 0.14), 60);
      }
      playCorrect() {
        [523.25, 659.25, 783.99, 1046.5].forEach((freq, idx) => {
          setTimeout(() => this.playTone(freq, 'triangle', 0.28, 0.16), idx * 75);
        });
      }
      playBuzzer() { this.playTone(135, 'sawtooth', 0.38, 0.18, -40); }
      playFirecracker() {
        if (this.muted) return;
        this.init();
        if (!this.ctx) return;
        try {
          const bufferSize = Math.floor(this.ctx.sampleRate * 0.12);
          const buffer = this.ctx.createBuffer(1, bufferSize, this.ctx.sampleRate);
          const data = buffer.getChannelData(0);
          for (let i = 0; i < bufferSize; i++) {
            data[i] = Math.random() * 2 - 1;
          }
          const whiteNoise = this.ctx.createBufferSource();
          whiteNoise.buffer = buffer;
          const filter = this.ctx.createBiquadFilter();
          filter.type = 'lowpass';
          filter.frequency.setValueAtTime(900 + Math.random() * 500, this.ctx.currentTime);
          filter.frequency.exponentialRampToValueAtTime(60, this.ctx.currentTime + 0.12);
          const gain = this.ctx.createGain();
          gain.gain.setValueAtTime(0.2, this.ctx.currentTime);
          gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + 0.12);
          whiteNoise.connect(filter);
          filter.connect(gain);
          gain.connect(this.ctx.destination);
          whiteNoise.start();
        } catch (e) {
          this.playTone(320, 'square', 0.08, 0.15, -150);
        }
      }
    }

    const sound = new SoundFX();

    /* Fireworks Canvas Engine */
    const fwCanvas = document.getElementById('fireworksCanvas');
    const fwCtx = fwCanvas ? fwCanvas.getContext('2d') : null;
    let fwParticles = [];

    function resizeFireworks() {
      if (!fwCanvas) return;
      const hostEl = document.getElementById('hostSection');
      if (hostEl) {
        fwCanvas.width = hostEl.clientWidth;
        fwCanvas.height = hostEl.clientHeight;
      }
    }
    window.addEventListener('resize', resizeFireworks);

    function launchFireworksAt(x, y) {
      sound.playFirecracker();
      const colors = ['#f59e0b', '#ef4444', '#10b981', '#3b82f6', '#ec4899', '#a855f7', '#fbbf24', '#38bdf8'];
      const count = 28 + Math.floor(Math.random() * 12);
      for (let i = 0; i < count; i++) {
        const angle = Math.random() * Math.PI * 2;
        const speed = Math.random() * 6 + 2.5;
        fwParticles.push({
          x, y,
          vx: Math.cos(angle) * speed,
          vy: Math.sin(angle) * speed - 1.5,
          radius: Math.random() * 3.5 + 1.8,
          color: colors[Math.floor(Math.random() * colors.length)],
          alpha: 1,
          decay: Math.random() * 0.02 + 0.015,
          gravity: 0.16,
          flicker: Math.random() > 0.5
        });
      }
    }

    function animateFireworks() {
      if (fwCtx && fwCanvas) {
        fwCtx.clearRect(0, 0, fwCanvas.width, fwCanvas.height);
        for (let i = fwParticles.length - 1; i >= 0; i--) {
          const p = fwParticles[i];
          p.x += p.vx;
          p.y += p.vy;
          p.vy += p.gravity;
          p.vx *= 0.98;
          p.alpha -= p.decay;
          if (p.alpha <= 0) {
            fwParticles.splice(i, 1);
            continue;
          }
          fwCtx.save();
          fwCtx.globalAlpha = p.flicker ? Math.max(0, p.alpha * (0.6 + Math.random() * 0.4)) : p.alpha;
          fwCtx.fillStyle = p.color;
          fwCtx.beginPath();
          fwCtx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
          fwCtx.fill();
          fwCtx.restore();
        }
      }
      requestAnimationFrame(animateFireworks);
    }
    requestAnimationFrame(animateFireworks);

    /* Data 4 Regu Kelompok — skor & status diambil dari server */
    const teams = {
      1: { id: 1, name: "Regu 1: Garuda 🇮🇩", score: 0 },
      2: { id: 2, name: "Regu 2: Rajawali 🦅", score: 0 },
      3: { id: 3, name: "Regu 3: Cendrawasih 🦜", score: 0 },
      4: { id: 4, name: "Regu 4: Komodo 🦎", score: 0 }
    };
    const IS_DEMO = ROOM_CODE === 'DEMO99';
    const AUTO_ADVANCE = IS_DEMO || @json((bool) ((($session->settings ?? [])['auto_advance'] ?? true)));
    const IS_DRIVER = IS_HOST || IS_DEMO; // Hanya host (atau demo lokal) yang menggerakkan alur soal

    /* ==========================================================================
       SINKRONISASI SERVER-AUTHORITATIVE
       Server memegang nomor soal, fase, deadline, dan perwakilan (giliran estafet) tiap regu.
       ========================================================================== */
    const studentAnswers = [];
    let currentQIdx = 0;
    let isQuestionActive = false;
    let currentState = null;
    let renderedQuestionKey = null;
    let revealedKey = null;
    let finishedShown = false;
    let autoRevealSentFor = null;
    let autoNextSentFor = null;
    let lastTimerShown = null;
    let submitting = false;
    const lockedTeamsShown = new Set();

    const onSessionEnd = () => {
      if (!IS_HOST) {
        if (typeof window.showSessionClosedModal === 'function') {
          window.showSessionClosedModal(3);
        } else {
          window.location.href = "{{ url('/') }}";
        }
      }
    };

    const sync = new LiveQuizSync({
      roomCode: ROOM_CODE,
      isHost: IS_HOST,
      isDemo: IS_DEMO,
      csrf: CSRF_TOKEN,
      questions: QUIZ_LIST,
      onState: applyState,
      onSessionEnd: onSessionEnd
    });

    function questionKey(state) {
      return `${state.index}:${state.started_at_ms}`;
    }

    function remainingSeconds(state) {
      if (!state || !state.deadline_ms) return 0;
      return Math.max(0, Math.ceil((state.deadline_ms - sync.serverNow()) / 1000));
    }

    function hostControl(action, payload = {}) {
      return sync.control(action, payload);
    }

    function setTimerText(value) {
      const hostTimer = document.getElementById('hostTimerText');
      const playerTimer = document.getElementById('playerTimerText');
      if (hostTimer) hostTimer.textContent = value;
      if (playerTimer) playerTimer.textContent = value;
    }

    /* Sub-Room: proyektor host menampilkan regu satu arena (tab), murid melihat regu arenanya sendiri. */
    let hostArena = 1;

    function teamsOf(state) {
      if (!state) return null;
      if (IS_HOST && state.arenas) return state.arenas[hostArena] || state.arenas[String(hostArena)] || null;
      return state.teams || null;
    }

    function stateTeam(state, id) {
      const teamsMap = teamsOf(state);
      return (teamsMap && (teamsMap[id] || teamsMap[String(id)])) || null;
    }

    function activeTeamIds(state) {
      if (!teamsOf(state)) return [1, 2, 3, 4];
      const ids = [1, 2, 3, 4].filter(id => (stateTeam(state, id) || {}).members > 0);
      return ids.length ? ids : [1, 2, 3, 4];
    }

    /** Semua regu aktif di SEMUA arena sudah menjawab (penentu buka jawaban lebih awal). */
    function allArenasAnswered(state) {
      const maps = (IS_HOST && state.arenas) ? Object.values(state.arenas) : [state.teams || {}];
      let activeCount = 0;
      for (const m of maps) {
        for (let id = 1; id <= 4; id++) {
          const t = m[id] || m[String(id)];
          if (!t || !(t.members > 0)) continue;
          activeCount++;
          if (!t.answered) return false;
        }
      }
      return activeCount > 0;
    }

    function renderArenaTabs(state) {
      if (!IS_HOST || !state || !(state.arena_count > 1)) return;
      let bar = document.getElementById('hostArenaTabs');
      if (!bar) {
        const anchor = document.getElementById('hostAnsweredBadge');
        if (!anchor) return;
        bar = document.createElement('div');
        bar.id = 'hostArenaTabs';
        bar.className = 'flex flex-wrap gap-1.5 mt-2';
        anchor.closest('div')?.parentElement?.appendChild(bar);
      }
      const sig = `${state.arena_count}:${hostArena}`;
      if (bar.dataset.sig === sig) return;
      bar.dataset.sig = sig;
      bar.innerHTML = '';
      for (let a = 1; a <= state.arena_count; a++) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = `🏟️ Arena ${a}`;
        b.className = 'px-2.5 py-1 rounded-lg text-[11px] font-black border ' + (a === hostArena
          ? 'bg-cyan-500/25 border-cyan-400 text-cyan-200'
          : 'bg-slate-800 border-slate-700 text-slate-300 hover:bg-slate-700');
        b.onclick = () => switchHostArena(a);
        bar.appendChild(b);
      }
    }

    function switchHostArena(a) {
      if (a === hostArena) return;
      hostArena = a;
      lockedTeamsShown.clear();
      resetTeamPodiums();
      if (!currentState) return;
      renderArenaTabs(currentState);
      syncTeamScores(currentState);
      renderHostTeamLocks(currentState, true);
      if (currentState.phase === 'revealed') renderReveal(currentState, true);
    }

    /** Skor regu dari server; poin soal aktif disembunyikan sampai jawaban dibuka. */
    function syncTeamScores(state) {
      if (!state || !state.teams) return;
      const revealed = state.phase === 'revealed' || state.phase === 'finished';
      for (let id = 1; id <= 4; id++) {
        const t = stateTeam(state, id);
        if (!t) continue;
        let score = t.score || 0;
        if (!revealed && t.is_correct === true) score = Math.max(0, score - 100);
        teams[id].score = score;
        const scoreEl = document.getElementById(`score-${id}`);
        if (scoreEl) scoreEl.textContent = score;
      }
    }

    /* ---------- Tirai panggung (layar proyektor guru) ---------- */
    const hostStage = IS_HOST ? document.getElementById('hostSection') : null;
    const CURTAIN_MS = 700;
    let curtainClosed = false;
    let curtainSafety = null;
    let curtainShownOnce = false;
    let curtainClosingFor = null;

    function closeCurtains(text) {
      if (!hostStage || curtainClosed) return;
      curtainClosed = true;
      const plaque = document.getElementById('curtainPlaque');
      if (plaque && text) plaque.textContent = text;
      hostStage.classList.add('curtain-closed');
      // Pengaman: jangan pernah menutup proyektor terlalu lama (mis. koneksi tersendat)
      clearTimeout(curtainSafety);
      curtainSafety = setTimeout(() => openCurtains(0), 4500);
    }

    function openCurtains(delay = 350) {
      if (!hostStage) return;
      clearTimeout(curtainSafety);
      setTimeout(() => {
        curtainClosed = false;
        hostStage.classList.remove('curtain-closed');
      }, delay);
    }

    /** Tutup seketika tanpa animasi (dipakai sebelum membuka soal pertama). */
    function closeCurtainsInstant(text) {
      if (!hostStage) return;
      hostStage.classList.add('curtain-instant');
      closeCurtains(text);
      void hostStage.offsetWidth;
      hostStage.classList.remove('curtain-instant');
    }

    /** Dipanggil saat soal baru tampil di proyektor: buka tirai. */
    function curtainOnNewQuestion() {
      if (!hostStage) return;
      if (!curtainShownOnce) {
        curtainShownOnce = true;
        closeCurtainsInstant('Soal pertama!');
        openCurtains(600);
      } else if (curtainClosed) {
        openCurtains(350);
      }
    }

    /** Menjelang soal berganti otomatis (akhir masa tampil kunci jawaban): tutup tirai lebih dulu. */
    function curtainBeforeNext(state) {
      if (!hostStage || !AUTO_ADVANCE || !state || state.phase !== 'revealed' || !state.revealed_at_ms) return;
      const key = questionKey(state);
      if (curtainClosingFor === key) return;
      const hold = state.reveal_hold_ms || 4000;
      if (sync.serverNow() >= state.revealed_at_ms + hold - (CURTAIN_MS + 100)) {
        curtainClosingFor = key;
        const last = state.index + 1 >= QUIZ_LIST.length;
        closeCurtains(last ? 'Hasil akhir…' : `Soal #${state.index + 2}`);
      }
    }

    function applyState(state) {
      if (!state) return;
      if (IS_HOST && window.qmAnswerStatus) window.qmAnswerStatus.render(state);
      currentState = state;
      syncTeamScores(state);

      if (state.phase === 'idle') {
        renderWaiting();
        if (IS_DRIVER && autoNextSentFor !== 'start') {
          autoNextSentFor = 'start';
          hostControl('next_question', { questionIndex: 0 });
        }
        return;
      }

      if (state.phase === 'finished') {
        renderFinished(state);
        if (curtainClosed) openCurtains(350);
        return;
      }

      const key = questionKey(state);
      if (key !== renderedQuestionKey) {
        renderedQuestionKey = key;
        revealedKey = null;
        lastTimerShown = null;
        lockedTeamsShown.clear();
        renderQuestion(state.index);
        curtainOnNewQuestion();
      }

      currentQIdx = state.index;
      isQuestionActive = state.phase === 'question' && remainingSeconds(state) > 0;

      if (IS_HOST) {
        renderHostTeamLocks(state);
      } else {
        updateTurnStatusUI(state);
        renderPlayerAnswer(state);
      }

      if (state.phase === 'locked') {
        lockPlayerButtons('⏰ Waktu habis! Menunggu guru membuka jawaban...');
      }

      if (state.phase === 'revealed' && revealedKey !== key) {
        revealedKey = key;
        renderReveal(state);
      }

      driveFlow(state);
      tick();
    }

    /** Host/demo: buka jawaban saat waktu habis / semua regu menjawab, lalu lanjut otomatis. */
    function driveFlow(state) {
      if (!IS_DRIVER || !state) return;
      const key = questionKey(state);

      if (state.phase === 'question' || state.phase === 'locked') {
        let allAnswered = false;
        if (IS_DEMO) {
          allAnswered = !IS_HOST && state.answered_count >= 1;
        } else if (state.teams) {
          allAnswered = allArenasAnswered(state);
        }
        if ((remainingSeconds(state) <= 0 || allAnswered) && autoRevealSentFor !== key) {
          autoRevealSentFor = key;
          setTimeout(() => hostControl('reveal_answer', { questionIndex: state.index }), allAnswered ? 600 : 0);
        }
      }

      // Mode manual (diatur guru di lobi): soal berikutnya hanya lewat tombol "Soal Berikutnya".
      if (state.phase === 'revealed' && state.revealed_at_ms && autoNextSentFor !== key && AUTO_ADVANCE) {
        const hold = state.reveal_hold_ms || 4000;
        if (sync.serverNow() >= state.revealed_at_ms + hold) {
          autoNextSentFor = key;
          hostControl('next_question', { questionIndex: state.index + 1 });
        }
      }
    }

    function tick() {
      const state = currentState;
      if (!state || (state.phase !== 'question' && state.phase !== 'locked')) {
        if (state && state.phase === 'revealed') setTimerText(0);
        curtainBeforeNext(state);
        driveFlow(state);
        return;
      }
      const remaining = remainingSeconds(state);
      if (remaining !== lastTimerShown) {
        lastTimerShown = remaining;
        setTimerText(remaining);
        if (remaining <= 5 && remaining > 0) sound.playTick();
      }
      if (remaining <= 0 && isQuestionActive) {
        isQuestionActive = false;
        lockPlayerButtons('⏰ Waktu habis! Menunggu guru membuka jawaban...');
      }
      driveFlow(state);
    }
    setInterval(tick, 250);

    function renderWaiting() {
      setTimerText('-');
      if (IS_HOST) {
        const hostCounter = document.getElementById('hostQuestionCounter');
        const hostText = document.getElementById('hostQuestionText');
        if (hostCounter) hostCounter.textContent = 'Menyiapkan soal pertama...';
        if (hostText) hostText.textContent = 'Menunggu soal dimulai...';
      } else {
        const playerText = document.getElementById('playerQuestionText');
        if (playerText) playerText.textContent = '⏳ Menunggu guru memulai soal...';
        document.querySelectorAll('#playerButtonsGrid button').forEach(b => { b.disabled = true; b.classList.add('opacity-40'); });
      }
    }

    function resetTeamPodiums() {
      for (let id = 1; id <= 4; id++) {
        const lamp = document.getElementById(`lamp-${id}`);
        const tag = document.getElementById(`answerTag-${id}`);
        const badge = document.getElementById(`statusBadge-${id}`);
        const avatar = document.getElementById(`avatar-${id}`);
        const emotion = document.getElementById(`emotion-${id}`);

        if (lamp) lamp.className = "w-10 sm:w-16 h-3 rounded-full bg-slate-800 border-2 border-slate-600 mb-1 podium-lamp";
        if (tag) tag.classList.add('hidden');
        if (badge) badge.classList.add('hidden');
        if (emotion) emotion.textContent = "🤔";
        if (avatar) avatar.className = "student-body relative flex flex-col items-center student-thinking mb-[-4px] z-10 transition-all";
      }
    }

    function renderQuestion(index) {
      const q = QUIZ_LIST[index];
      if (!q) return;
      resetTeamPodiums();

      if (IS_HOST) {
        const hostCounter = document.getElementById('hostQuestionCounter');
        const hostText = document.getElementById('hostQuestionText');
        const hostRevealBox = document.getElementById('hostRevealBox');
        const hostImgWrap = document.getElementById('hostQuestionImgWrap');
        const hostImg = document.getElementById('hostQuestionImg');

        if (hostCounter) hostCounter.textContent = `Soal #${index + 1} dari ${QUIZ_LIST.length}`;
        if (hostText) hostText.textContent = q.question;
        if (hostRevealBox) hostRevealBox.classList.add('hidden');

        if (hostImgWrap && hostImg) {
          if (q.image) {
            hostImg.src = q.image;
            hostImgWrap.classList.remove('hidden');
          } else {
            hostImg.src = '';
            hostImgWrap.classList.add('hidden');
          }
        }
        return;
      }

      const playerText = document.getElementById('playerQuestionText');
      const playerImgWrap = document.getElementById('playerQuestionImgWrap');
      const playerImg = document.getElementById('playerQuestionImg');

      if (playerText) playerText.textContent = q.question;
      if (playerImgWrap && playerImg) {
        if (q.image) {
          playerImg.src = q.image;
          playerImgWrap.classList.remove('hidden');
        } else {
          playerImg.src = '';
          playerImgWrap.classList.add('hidden');
        }
      }

      ['A', 'B', 'C', 'D'].forEach((letter, i) => {
        const label = document.getElementById(`btnLabel${letter}`);
        if (label) label.textContent = `${letter}. ${q.options[i] || '-'}`;
      });

      const lockedBanner = document.getElementById('playerLockedBanner');
      const resultBanner = document.getElementById('playerResultBanner');
      if (lockedBanner) lockedBanner.classList.add('hidden');
      if (resultBanner) resultBanner.classList.add('hidden');

      document.querySelectorAll('#playerButtonsGrid button').forEach(b => {
        b.disabled = false;
        b.classList.remove('opacity-40', 'scale-95', 'ring-4', 'ring-emerald-400', 'cursor-not-allowed');
      });
    }

    function isCurrentPlayerTurn(state) {
      if (IS_HOST) return false;
      state = state || currentState;
      return !!(state && state.me && state.me.is_my_turn);
    }

    /** Giliran estafet ditentukan server, sehingga semua anggota regu melihat perwakilan yang sama. */
    function updateTurnStatusUI(state) {
      if (IS_HOST) return;
      state = state || currentState;
      const isMyTurn = isCurrentPlayerTurn(state);
      const responder = state && state.me && state.me.responder;
      const responderName = responder ? responder.name : 'rekan satu regu';

      const banner = document.getElementById('playerTurnBanner');
      const icon = document.getElementById('playerTurnIcon');
      const title = document.getElementById('playerTurnTitle');
      const subtitle = document.getElementById('playerTurnSubtitle');
      const badge = document.getElementById('playerTurnBadge');

      if (banner && title && subtitle && badge) {
        if (isMyTurn) {
          banner.className = 'my-2.5 py-2.5 px-4 rounded-2xl border-2 text-center flex items-center justify-between gap-3 shadow-md bg-amber-500/20 border-amber-400 animate-pulse';
          if (icon) {
            icon.textContent = '🎯';
            icon.className = 'w-8 h-8 rounded-xl bg-amber-500/30 text-amber-300 border border-amber-400 flex items-center justify-center font-bold text-base shrink-0';
          }
          title.className = 'text-xs font-black uppercase tracking-wide text-amber-300';
          title.textContent = 'GILIRAN KAMU MENJAWAB!';
          subtitle.textContent = `Kamu adalah perwakilan ${teams[PLAYER_TEAM]?.name || 'kelompokmu'} untuk soal ini.`;
          badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-400 text-slate-950 uppercase shrink-0';
          badge.textContent = 'AKTIF';
        } else {
          banner.className = 'my-2.5 py-2.5 px-4 rounded-2xl border-2 text-center flex items-center justify-between gap-3 shadow-md bg-slate-800/80 border-slate-700';
          if (icon) {
            icon.textContent = '👀';
            icon.className = 'w-8 h-8 rounded-xl bg-slate-700 text-slate-300 border border-slate-600 flex items-center justify-center font-bold text-base shrink-0';
          }
          title.className = 'text-xs font-black uppercase tracking-wide text-slate-300';
          title.textContent = 'MODE PENONTON (MENUNGGU GILIRAN)';
          subtitle.textContent = `Giliran ${responderName} yang sedang memilih jawaban perwakilan kelompokmu.`;
          badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-700 text-slate-300 uppercase shrink-0';
          badge.textContent = 'MENONTON';
        }
      }

      const teamAnswered = state && state.me && state.me.team_answer;
      const canAnswer = isMyTurn && !teamAnswered && state && state.phase === 'question' && remainingSeconds(state) > 0;

      // Popup giliran saat soal baru dimulai: "Sekarang waktunya kamu menjawab!" / "Temanmu X sedang berpikir…"
      if (window.QMTurnPopup && state && state.phase === 'question' && !teamAnswered && responder) {
        window.QMTurnPopup.show(isMyTurn, responderName, `${state.index}:${state.started_at_ms}`);
      }

      document.querySelectorAll('#playerButtonsGrid button').forEach(b => {
        if (teamAnswered) return; // ditangani renderPlayerAnswer
        b.disabled = !canAnswer;
        if (!isMyTurn) b.classList.add('opacity-40', 'cursor-not-allowed');
        else b.classList.remove('opacity-40', 'cursor-not-allowed');
      });
    }

    /** Tampilkan jawaban regu yang sudah terkunci (oleh diri sendiri atau perwakilan). */
    function renderPlayerAnswer(state) {
      const teamAnswer = state.me && state.me.team_answer;
      const mine = state.me && state.me.answer;
      if (teamAnswer && teamAnswer.option_index !== null && teamAnswer.option_index !== undefined) {
        const label = isCurrentPlayerTurn(state) ? 'Pilihan Anda' : `${teamAnswer.by || 'Perwakilan'}`;
        showChosenOption(state.index, teamAnswer.option_index, label);
      } else if (mine && mine.option_index !== null && mine.option_index !== undefined) {
        showChosenOption(state.index, mine.option_index, 'Pilihan Anda');
      }
    }

    function showChosenOption(index, optionIndex, label) {
      const q = QUIZ_LIST[index] || { options: [] };
      const lockedBanner = document.getElementById('playerLockedBanner');
      const chosenText = document.getElementById('playerChosenOption');
      if (lockedBanner) lockedBanner.classList.remove('hidden');
      if (chosenText) chosenText.textContent = `${label}: ${String.fromCharCode(65 + optionIndex)}. ${q.options[optionIndex] || '-'} — Terkunci!`;

      document.querySelectorAll('#playerButtonsGrid button').forEach((b, idx) => {
        b.disabled = true;
        b.classList.remove('cursor-not-allowed');
        if (idx !== optionIndex) b.classList.add('opacity-40', 'scale-95');
        else {
          b.classList.remove('opacity-40');
          b.classList.add('ring-4', 'ring-emerald-400');
        }
      });
    }

    function lockPlayerButtons(message) {
      if (IS_HOST) return;
      const teamAnswered = currentState && currentState.me && (currentState.me.team_answer || currentState.me.answer);
      document.querySelectorAll('#playerButtonsGrid button').forEach(b => {
        b.disabled = true;
        if (!teamAnswered) b.classList.add('opacity-40');
      });
      const subtitle = document.getElementById('playerTurnSubtitle');
      if (subtitle && message && !teamAnswered) subtitle.textContent = message;
    }

    function handleStudentSelectOption(optionIndex) {
      const state = currentState;
      if (IS_HOST || submitting || !state || state.phase !== 'question' || remainingSeconds(state) <= 0) return;
      if (!isCurrentPlayerTurn(state) || (state.me && (state.me.team_answer || state.me.answer))) return;

      sound.init();
      sound.playLock();
      submitting = true;
      const index = state.index;
      showChosenOption(index, optionIndex, 'Pilihan Anda');

      sync.submitAnswer(index, optionIndex).then(({ ok, data }) => {
        submitting = false;
        if (ok) {
          studentAnswers[index] = {
            question: QUIZ_LIST[index].question,
            selectedOption: QUIZ_LIST[index].options[optionIndex] || '',
            correctKey: '',
            isCorrect: !!data.is_correct,
            explanation: ''
          };
        } else {
          const chosenText = document.getElementById('playerChosenOption');
          if (chosenText) chosenText.textContent = `⚠️ ${data.message || 'Jawaban tidak terkirim.'}`;
          if (data.message && /koneksi/i.test(data.message)) {
            renderedQuestionKey = null; // izinkan memilih ulang selama soal masih aktif
            sync.refresh();
          }
        }
      });
    }

    function markTeamLocked(teamId) {
      const lamp = document.getElementById(`lamp-${teamId}`);
      const tag = document.getElementById(`answerTag-${teamId}`);
      const badge = document.getElementById(`statusBadge-${teamId}`);
      const emotion = document.getElementById(`emotion-${teamId}`);

      if (lamp) lamp.classList.add('lamp-locked');
      if (emotion) emotion.textContent = "⚡";
      if (tag) {
        tag.textContent = "TERKUNCI!";
        tag.className = "text-[8px] sm:text-[9px] font-black text-emerald-300 uppercase mt-0.5";
        tag.classList.remove('hidden');
      }
      if (badge) badge.classList.remove('hidden');
    }

    function renderHostTeamLocks(state, quiet = false) {
      if (!IS_HOST) return;
      renderArenaTabs(state);
      const ids = activeTeamIds(state);
      let answered = 0;
      for (let id = 1; id <= 4; id++) {
        const t = stateTeam(state, id);
        if (t && t.answered) {
          answered++;
          if (!lockedTeamsShown.has(id) && state.phase !== 'revealed') {
            lockedTeamsShown.add(id);
            markTeamLocked(id);
            if (!quiet) sound.playLock();
          }
        }
      }
      const hostBadge = document.getElementById('hostAnsweredBadge');
      if (hostBadge) hostBadge.textContent = state.arenas
        ? `${answered} / ${ids.length} Regu · Arena ${hostArena}`
        : `${answered} / ${ids.length} Regu`;
    }

    function renderReveal(state, quiet = false) {
      const q = QUIZ_LIST[state.index];
      if (!q) return;

      if (IS_HOST) {
        const correctIdx = q.answer;
        const correctChar = String.fromCharCode(65 + correctIdx);
        const revealBox = document.getElementById('hostRevealBox');
        const correctText = document.getElementById('hostCorrectAnswerText');
        const expText = document.getElementById('hostExplanationText');

        if (revealBox) revealBox.classList.remove('hidden');
        if (correctText) correctText.textContent = `${correctChar}. ${q.options[correctIdx]}`;
        if (expText) expText.textContent = q.explanation || '';

        let someoneCorrect = false;
        for (let id = 1; id <= 4; id++) {
          const t = stateTeam(state, id) || {};
          const avatar = document.getElementById(`avatar-${id}`);
          const emotion = document.getElementById(`emotion-${id}`);
          const scorePop = document.getElementById(`scorePop-${id}`);
          const tag = document.getElementById(`answerTag-${id}`);

          if (avatar) avatar.classList.remove('student-thinking');

          if (t.is_correct === true) {
            someoneCorrect = true;
            if (avatar) avatar.classList.add('student-celebrating');
            if (emotion) emotion.textContent = "🎉";
            if (tag) {
              tag.textContent = 'BENAR (+100)';
              tag.className = "text-[8px] sm:text-[9px] font-black text-emerald-300 uppercase mt-0.5";
              tag.classList.remove('hidden');
            }

            const podiumEl = document.getElementById(`podium-${id}`);
            const hostEl = document.getElementById('hostSection');
            if (podiumEl && hostEl && fwCanvas) {
              const hostRect = hostEl.getBoundingClientRect();
              const rect = podiumEl.getBoundingClientRect();
              launchFireworksAt(rect.left - hostRect.left + rect.width / 2, rect.top - hostRect.top + 30);
            }

            if (scorePop) {
              scorePop.textContent = '+100';
              scorePop.classList.remove('hidden');
              scorePop.classList.add('score-bonus-popup');
              setTimeout(() => scorePop.classList.add('hidden'), 1300);
            }
          } else {
            if (avatar) avatar.classList.add('student-sad');
            if (emotion) emotion.textContent = "😓";
            if (tag) {
              tag.textContent = t.members === 0 ? "TANPA ANGGOTA" : (t.answered ? "SALAH" : "TIDAK MENJAWAB");
              tag.className = "text-[8px] sm:text-[9px] font-black text-rose-400 uppercase mt-0.5";
              tag.classList.remove('hidden');
            }
          }
        }

        if (!quiet) {
          if (someoneCorrect) sound.playCorrect();
          else sound.playBuzzer();
        }
        return;
      }

      // Layar murid: hasil regu saja. Kunci & pembahasan lengkap di layar guru dan di akhir kuis.
      lockPlayerButtons(null);
      const result = (state.me && (state.me.team_answer || state.me.answer)) || null;
      const resultBanner = document.getElementById('playerResultBanner');
      const titleEl = document.getElementById('playerResultTitle');
      const subtitleEl = document.getElementById('playerResultSubtitle');
      const expEl = document.getElementById('playerResultExplanation');

      let tone = 'slate';
      let title = '⏰ REGU TIDAK MENJAWAB';
      if (result && result.is_correct === true) { tone = 'emerald'; title = '✅ JAWABAN REGU BENAR! (+100 XP)'; sound.playCorrect(); }
      else if (result) { tone = 'rose'; title = '❌ JAWABAN REGU BELUM TEPAT (+0 XP)'; sound.playBuzzer(); }

      if (resultBanner) {
        resultBanner.classList.remove('hidden');
        resultBanner.className = `my-3 py-3 px-4 rounded-2xl bg-${tone}-500/20 border-2 border-${tone}-400 text-center flex flex-col items-center justify-center gap-1 shadow-lg`;
      }
      if (titleEl) {
        titleEl.textContent = title;
        titleEl.className = `text-sm font-black uppercase tracking-wide text-${tone}-300`;
      }
      if (subtitleEl) {
        subtitleEl.textContent = 'Lihat kunci jawaban di layar guru. Pembahasan lengkap ada di akhir permainan.';
        subtitleEl.className = 'text-xs font-semibold text-white';
      }
      if (expEl) expEl.textContent = '';

      const scoreDisplay = document.getElementById('playerScoreDisplay');
      const myTeam = stateTeam(state, PLAYER_TEAM);
      if (scoreDisplay && myTeam) scoreDisplay.textContent = myTeam.score;
    }

    function renderFinished(state) {
      setTimerText(0);
      if (IS_HOST) {
        const hostCounter = document.getElementById('hostQuestionCounter');
        if (hostCounter) hostCounter.textContent = `🎉 Seluruh Soal Telah Selesai!`;
        return;
      }
      if (finishedShown) return;
      finishedShown = true;
      showStudentEndGame(state);
    }

    function showStudentEndGame(state) {
      if (typeof window.showStudentEvaluationModal !== 'function') return;

      const answers = (state && Array.isArray(state.review))
        ? state.review
        : QUIZ_LIST.map((q, idx) => studentAnswers[idx] ? Object.assign({}, studentAnswers[idx], {
            correctKey: q.options[q.answer] || '',
            explanation: q.explanation || ''
          }) : null).filter(Boolean);

      const correctCount = answers.filter(a => a.isCorrect).length;
      const ranking = [1, 2, 3, 4]
        .map(id => ({ id, score: (stateTeam(state, id) || {}).score || 0, members: (stateTeam(state, id) || {}).members ?? 1 }))
        .filter(t => t.members > 0)
        .sort((a, b) => b.score - a.score);
      const rankIdx = ranking.findIndex(t => t.id === PLAYER_TEAM);

      window.showStudentEvaluationModal({
        studentName: `${PLAYER_NAME} (${teams[PLAYER_TEAM]?.name || 'Regu'})`,
        score: correctCount * 100,
        totalQuestions: QUIZ_LIST.length,
        correctCount: correctCount,
        rank: rankIdx >= 0 ? rankIdx + 1 : 1,
        totalStudents: ranking.length || 4,
        answers: answers
      });
    }

    document.querySelectorAll('#playerButtonsGrid button').forEach(button => {
      button.addEventListener('click', () => {
        const optionIndex = parseInt(button.dataset.option, 10);
        handleStudentSelectOption(optionIndex);
      });
    });

    const hostRevealBtn = document.getElementById('hostRevealBtn');
    if (hostRevealBtn) hostRevealBtn.addEventListener('click', () => {
      sound.init();
      if (currentState && (currentState.phase === 'question' || currentState.phase === 'locked')) {
        hostControl('reveal_answer', { questionIndex: currentState.index });
      }
    });

    const hostResetBtn = document.getElementById('hostResetBtn');
    if (hostResetBtn) hostResetBtn.addEventListener('click', () => {
      sound.init();
      if (currentState && currentState.index >= 0) {
        autoRevealSentFor = null;
        hostControl('reset_question', { questionIndex: currentState.index });
      }
    });

    const nextQuestionBtn = document.getElementById('nextQuestionBtn');
    if (nextQuestionBtn) nextQuestionBtn.addEventListener('click', () => {
      sound.init();
      if (!currentState || currentState.phase === 'finished') return;
      autoNextSentFor = questionKey(currentState); // cegah auto-next dobel untuk soal yang sama
      const nextIndex = Math.max(0, currentState.index + 1);
      const isLast = nextIndex >= QUIZ_LIST.length;
      // Tirai menutup dulu, baru soal berganti (supaya pergantian terlihat rapi di proyektor)
      curtainClosingFor = questionKey(currentState);
      closeCurtains(isLast ? 'Hasil akhir…' : `Soal #${nextIndex + 1}`);
      setTimeout(() => hostControl('next_question', { questionIndex: nextIndex }), hostStage ? CURTAIN_MS : 0);
    });

    const soundToggleBtn = document.getElementById('soundToggleBtn');
    if (soundToggleBtn) soundToggleBtn.addEventListener('click', () => {
      const isMuted = sound.toggleMute();
      soundToggleBtn.textContent = isMuted ? '🔇' : '🔊';
    });

    window.addEventListener('load', () => {
      resizeFireworks();
    });
    sync.start();
  </script>
  <!-- Student Evaluation & Selesai Modal -->
  @include('partials.game.student-evaluation-modal')
</body>
</html>

