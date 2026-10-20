<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Arena Kuis Kelompok: Cerdas Cermat - PIN {{ $room_code ?? 'DEMO99' }} - SMP Islam Parung</title>
  <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
  @include('partials.broadcasting-config')
  @vite(['resources/js/app.js'])

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>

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
      background: linear-gradient(90deg, #7f1d1d 0%, #991b1b 60%, #b91c1c 85%, rgba(153, 27, 27, 0) 100%);
      box-shadow: inset -10px 0 25px rgba(0, 0, 0, 0.7);
    }
    .stage-curtain-right {
      background: linear-gradient(-90deg, #7f1d1d 0%, #991b1b 60%, #b91c1c 85%, rgba(153, 27, 27, 0) 100%);
      box-shadow: inset 10px 0 25px rgba(0, 0, 0, 0.7);
    }
    .stage-curtain-top {
      background: repeating-linear-gradient(90deg, #991b1b, #991b1b 30px, #7f1d1d 30px, #7f1d1d 60px);
      border-bottom: 4px solid #f59e0b;
      box-shadow: 0 8px 18px rgba(0, 0, 0, 0.6);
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
      <button id="nextQuestionBtn" class="px-3 py-1.5 rounded-lg bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-black text-xs shadow-[0_0_12px_rgba(16,185,129,0.5)] transition active:scale-95">
        Soal Berikutnya ➔
      </button>
      @if(!empty($room_code) && $room_code !== 'DEMO99')
      <a href="{{ route('session.lobby', ['room_code' => $room_code]) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 border border-blue-500 text-white text-xs font-bold transition flex items-center gap-1 shadow-sm" title="Kembali ke Lobi Proyektor">
        <span>🏛️ Ke Lobi</span>
      </a>
      @endif
      <a href="{{ route('dashboard') }}" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-300 text-xs font-bold transition">
        Dashboard
      </a>
      @else
      <a href="{{ url('/') }}" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-300 text-xs font-bold transition">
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
      <div class="absolute top-0 left-0 right-0 h-4 stage-curtain-top z-20 pointer-events-none"></div>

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
            <span id="hostTimerText" class="text-2xl sm:text-3xl font-black font-fun text-white leading-none">20</span>
            <span class="text-[8px] uppercase tracking-wider text-amber-300 font-extrabold">Detik</span>
          </div>
        </div>

        <!-- Team Readiness Counter -->
        <div class="text-right">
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
                <path d="M22 45 C15 15, 55 5, 80 18 C88 28, 86 52, 78 55 C70 30, 32 30, 22 45 Z" fill="#451a03"/>
                <rect x="44" y="68" width="12" height="12" fill="#fbcfe8"/>
                <ellipse cx="50" cy="48" rx="26" ry="28" fill="#ffdcc2"/>
                <circle cx="23" cy="50" r="5" fill="#fabe96"/>
                <circle cx="77" cy="50" r="5" fill="#fabe96"/>
                <rect x="29" y="42" width="18" height="13" rx="4" fill="rgba(255,255,255,0.4)" stroke="#1e293b" stroke-width="2.5"/>
                <rect x="53" y="42" width="18" height="13" rx="4" fill="rgba(255,255,255,0.4)" stroke="#1e293b" stroke-width="2.5"/>
                <line x1="47" y1="48" x2="53" y2="48" stroke="#1e293b" stroke-width="2.5"/>
                <circle cx="38" cy="48" r="2.8" fill="#0f172a"/>
                <circle cx="62" cy="48" r="2.8" fill="#0f172a"/>
                <path d="M32 39 Q38 37 44 39" stroke="#451a03" stroke-width="2" stroke-linecap="round"/>
                <path d="M56 39 Q62 37 68 39" stroke="#451a03" stroke-width="2" stroke-linecap="round"/>
                <path id="mouth-1" d="M44 64 Q50 68 56 64" stroke="#854d0e" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                <path d="M20 120 L28 80 L72 80 L80 120 Z" fill="#ffffff"/>
                <polygon points="50,90 44,115 50,120 56,115" fill="#dc2626"/>
                <rect x="46" y="85" width="8" height="6" rx="1.5" fill="#b91c1c"/>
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
                <circle cx="15" cy="38" r="14" fill="#1e1b18"/>
                <circle cx="85" cy="38" r="14" fill="#1e1b18"/>
                <circle cx="21" cy="46" r="5" fill="#3b82f6"/>
                <circle cx="79" cy="46" r="5" fill="#3b82f6"/>
                <path d="M22 45 C18 14, 82 14, 78 45 Z" fill="#1e1b18"/>
                <rect x="44" y="68" width="12" height="12" fill="#ffdcc2"/>
                <ellipse cx="50" cy="50" rx="26" ry="28" fill="#fde2d0"/>
                <ellipse cx="38" cy="48" rx="3.5" ry="4.5" fill="#1e293b"/>
                <ellipse cx="62" cy="48" rx="3.5" ry="4.5" fill="#1e293b"/>
                <path id="mouth-2" d="M45 64 Q50 68 55 64" stroke="#be123c" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                <path d="M20 120 L28 80 L72 80 L80 120 Z" fill="#ffffff"/>
                <polygon points="42,88 58,88 50,96" fill="#2563eb"/>
                <polygon points="40,94 50,96 44,110" fill="#1d4ed8"/>
                <polygon points="60,94 50,96 56,110" fill="#1d4ed8"/>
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
                <path d="M22 38 C18 14, 82 14, 78 38 Z" fill="#292524"/>
                <rect x="21" y="32" width="58" height="9" rx="2" fill="#eab308" stroke="#ca8a04" stroke-width="1"/>
                <rect x="44" y="68" width="12" height="12" fill="#f7cfb0"/>
                <ellipse cx="50" cy="52" rx="26" ry="28" fill="#f7cfb0"/>
                <circle cx="38" cy="50" r="3" fill="#1c1917"/>
                <circle cx="62" cy="50" r="3" fill="#1c1917"/>
                <path id="mouth-3" d="M44 65 Q50 71 56 65" stroke="#854d0e" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                <path d="M20 120 L28 80 L72 80 L80 120 Z" fill="#ffffff"/>
                <polygon points="50,90 44,115 50,120 56,115" fill="#eab308"/>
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
                <path d="M22 50 C20 18, 80 18, 78 50 C78 90, 68 98, 50 98 C32 98, 22 90, 22 50 Z" fill="#047857"/>
                <ellipse cx="50" cy="50" rx="20" ry="24" fill="#ffdcc2"/>
                <path d="M30 42 Q50 34 70 42" stroke="#065f46" stroke-width="2" fill="none"/>
                <ellipse cx="42" cy="49" rx="2.8" ry="3.8" fill="#0f172a"/>
                <ellipse cx="58" cy="49" rx="2.8" ry="3.8" fill="#0f172a"/>
                <path id="mouth-4" d="M46 62 Q50 66 54 62" stroke="#065f46" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                <path d="M18 120 L26 90 L74 90 L82 120 Z" fill="#ffffff"/>
                <circle cx="50" cy="94" r="3.5" fill="#10b981" stroke="#059669" stroke-width="1"/>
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
            <span id="playerTimerText" class="font-black font-fun text-sm text-amber-300">20</span>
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

      <!-- 4 Kahoot Style ABCD Tactile Buttons (HANYA ABCD DAN SOAL SAJA) -->
      <div id="playerButtonsGrid" class="grid grid-cols-2 gap-2.5 sm:gap-3 my-2">
        
        <!-- Button A (Red Triangle) -->
        <button id="btnA" class="kahoot-btn btn-red h-24 sm:h-28 flex flex-col items-center justify-center p-2 text-white group" data-option="0">
          <svg class="w-7 h-7 sm:w-9 sm:h-9 mb-1 text-white filter drop-shadow group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="currentColor">
            <polygon points="12,4 4,20 20,20"/>
          </svg>
          <span id="btnLabelA" class="text-[11px] sm:text-xs font-black tracking-tight text-center line-clamp-2 px-1">Opsi A</span>
        </button>

        <!-- Button B (Blue Diamond) -->
        <button id="btnB" class="kahoot-btn btn-blue h-24 sm:h-28 flex flex-col items-center justify-center p-2 text-white group" data-option="1">
          <svg class="w-7 h-7 sm:w-9 sm:h-9 mb-1 text-white filter drop-shadow group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="currentColor">
            <polygon points="12,3 21,12 12,21 3,12"/>
          </svg>
          <span id="btnLabelB" class="text-[11px] sm:text-xs font-black tracking-tight text-center line-clamp-2 px-1">Opsi B</span>
        </button>

        <!-- Button C (Yellow Circle) -->
        <button id="btnC" class="kahoot-btn btn-yellow h-24 sm:h-28 flex flex-col items-center justify-center p-2 text-white group" data-option="2">
          <svg class="w-7 h-7 sm:w-9 sm:h-9 mb-1 text-white filter drop-shadow group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="currentColor">
            <circle cx="12" cy="12" r="9"/>
          </svg>
          <span id="btnLabelC" class="text-[11px] sm:text-xs font-black tracking-tight text-center line-clamp-2 px-1">Opsi C</span>
        </button>

        <!-- Button D (Green Square) -->
        <button id="btnD" class="kahoot-btn btn-green h-24 sm:h-28 flex flex-col items-center justify-center p-2 text-white group" data-option="3">
          <svg class="w-7 h-7 sm:w-9 sm:h-9 mb-1 text-white filter drop-shadow group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="currentColor">
            <rect x="4" y="4" width="16" height="16" rx="2"/>
          </svg>
          <span id="btnLabelD" class="text-[11px] sm:text-xs font-black tracking-tight text-center line-clamp-2 px-1">Opsi D</span>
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

    /* Data 4 Regu Kelompok */
    const teams = {
      1: { name: "Regu 1: Garuda 🇮🇩", score: 0, answeredOption: null, answerTime: null },
      2: { name: "Regu 2: Rajawali 🦅", score: 0, answeredOption: null, answerTime: null },
      3: { name: "Regu 3: Cendrawasih 🦜", score: 0, answeredOption: null, answerTime: null },
      4: { name: "Regu 4: Komodo 🦎", score: 0, answeredOption: null, answerTime: null }
    };

    let currentQIdx = 0;
    let timerValue = 20;
    let timerInterval = null;
    let isQuestionActive = false;
    let isRevealed = false;

    /* Synchronizer */
    const channel = (typeof BroadcastChannel !== 'undefined') ? new BroadcastChannel('cerdas_cermat_' + ROOM_CODE) : null;
    let echoChannel = null;

    if (channel) {
      channel.onmessage = (event) => {
        const { type, payload } = event.data || {};
        if (type === 'SUBMIT_ANSWER') handleIncomingAnswer(payload);
        else if (type === 'NEXT_QUESTION') loadQuestion(payload.questionIndex, false);
        else if (type === 'REVEAL_ANSWER') revealAnswer(false);
        else if (type === 'RESET_QUESTION') loadQuestion(currentQIdx, false);
      };
    }

    if (window.Echo) {
      try {
        echoChannel = window.Echo.join('game.' + ROOM_CODE);
        echoChannel.listenForWhisper('submit_answer', data => handleIncomingAnswer(data));
        echoChannel.listenForWhisper('next_question', data => loadQuestion(data.questionIndex, false));
        echoChannel.listenForWhisper('reveal_answer', () => revealAnswer(false));
        echoChannel.listenForWhisper('reset_question', () => loadQuestion(currentQIdx, false));
      } catch (err) {}
    }

    function loadQuestion(index, broadcast = true) {
      currentQIdx = index % QUIZ_LIST.length;
      const q = QUIZ_LIST[currentQIdx];

      isQuestionActive = true;
      isRevealed = false;
      timerValue = q.duration || 20;

      for (let id = 1; id <= 4; id++) {
        teams[id].answeredOption = null;
        teams[id].answerTime = null;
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

      if (IS_HOST) {
        const hostCounter = document.getElementById('hostQuestionCounter');
        const hostText = document.getElementById('hostQuestionText');
        const hostTimer = document.getElementById('hostTimerText');
        const hostAnswered = document.getElementById('hostAnsweredBadge');
        const hostRevealBox = document.getElementById('hostRevealBox');
        const hostImgWrap = document.getElementById('hostQuestionImgWrap');
        const hostImg = document.getElementById('hostQuestionImg');

        if (hostCounter) hostCounter.textContent = `Soal #${currentQIdx + 1} dari ${QUIZ_LIST.length}`;
        if (hostText) hostText.textContent = q.question;
        if (hostTimer) hostTimer.textContent = timerValue;
        if (hostAnswered) hostAnswered.textContent = `0 / 4 Regu`;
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
      }

      if (!IS_HOST) {
        const playerText = document.getElementById('playerQuestionText');
        const playerTimer = document.getElementById('playerTimerText');
        const playerImgWrap = document.getElementById('playerQuestionImgWrap');
        const playerImg = document.getElementById('playerQuestionImg');

        if (playerText) playerText.textContent = q.question;
        if (playerTimer) playerTimer.textContent = timerValue;
        if (playerImgWrap && playerImg) {
          if (q.image) {
            playerImg.src = q.image;
            playerImgWrap.classList.remove('hidden');
          } else {
            playerImg.src = '';
            playerImgWrap.classList.add('hidden');
          }
        }

        const btnA = document.getElementById('btnLabelA');
        const btnB = document.getElementById('btnLabelB');
        const btnC = document.getElementById('btnLabelC');
        const btnD = document.getElementById('btnLabelD');

        if (btnA) btnA.textContent = `A. ${q.options[0] || '-'}`;
        if (btnB) btnB.textContent = `B. ${q.options[1] || '-'}`;
        if (btnC) btnC.textContent = `C. ${q.options[2] || '-'}`;
        if (btnD) btnD.textContent = `D. ${q.options[3] || '-'}`;

        const lockedBanner = document.getElementById('playerLockedBanner');
        const resultBanner = document.getElementById('playerResultBanner');
        if (lockedBanner) lockedBanner.classList.add('hidden');
        if (resultBanner) resultBanner.classList.add('hidden');

        document.querySelectorAll('#playerButtonsGrid button').forEach(b => {
          b.disabled = false;
          b.classList.remove('opacity-40', 'scale-95', 'ring-4', 'ring-emerald-400');
        });
      }

      if (timerInterval) clearInterval(timerInterval);
      timerInterval = setInterval(() => {
        timerValue--;
        const hostTimer = document.getElementById('hostTimerText');
        const playerTimer = document.getElementById('playerTimerText');
        if (hostTimer) hostTimer.textContent = timerValue;
        if (playerTimer) playerTimer.textContent = timerValue;

        if (timerValue <= 5 && timerValue > 0) sound.playTick();

        if (timerValue <= 0) {
          clearInterval(timerInterval);
          isQuestionActive = false;
          revealAnswer(true);
        }
      }, 1000);

      if (broadcast) {
        if (channel) channel.postMessage({ type: 'NEXT_QUESTION', payload: { questionIndex: currentQIdx } });
        if (echoChannel) echoChannel.whisper('next_question', { questionIndex: currentQIdx });
      }
    }

    function handleStudentSelectOption(optionIndex) {
      if (!isQuestionActive) return;
      sound.init();
      sound.playLock();

      const chosenOptionText = QUIZ_LIST[currentQIdx].options[optionIndex] || '-';
      const payload = {
        teamId: PLAYER_TEAM,
        studentName: PLAYER_NAME,
        optionIndex: optionIndex,
        answerTime: timerValue
      };

      const lockedBanner = document.getElementById('playerLockedBanner');
      const chosenText = document.getElementById('playerChosenOption');
      if (lockedBanner) lockedBanner.classList.remove('hidden');
      if (chosenText) chosenText.textContent = `Pilihan Anda: ${String.fromCharCode(65 + optionIndex)}. ${chosenOptionText}`;

      document.querySelectorAll('#playerButtonsGrid button').forEach((b, idx) => {
        b.disabled = true;
        if (idx !== optionIndex) b.classList.add('opacity-40', 'scale-95');
        else b.classList.add('ring-4', 'ring-emerald-400');
      });

      if (channel) channel.postMessage({ type: 'SUBMIT_ANSWER', payload: payload });
      if (echoChannel) echoChannel.whisper('submit_answer', payload);

      const isCorrect = (optionIndex === QUIZ_LIST[currentQIdx].answer);
      if (ROOM_CODE !== 'DEMO99') {
        fetch(`/game/${ROOM_CODE}/submit-task`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
          body: JSON.stringify({ task_id: `q_${currentQIdx}`, is_correct: isCorrect, points: 100 })
        }).catch(() => {});
      }
    }

    function handleIncomingAnswer(payload) {
      sound.playLock();
      const teamId = payload.teamId || 1;
      if (teams[teamId] && teams[teamId].answeredOption === null) {
        teams[teamId].answeredOption = payload.optionIndex;
        teams[teamId].answerTime = payload.answerTime || timerValue;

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

        const answeredCount = Object.values(teams).filter(t => t.answeredOption !== null).length;
        const hostBadge = document.getElementById('hostAnsweredBadge');
        if (hostBadge) hostBadge.textContent = `${answeredCount} / 4 Regu`;

        if (answeredCount === 4) {
          clearInterval(timerInterval);
          setTimeout(() => revealAnswer(true), 600);
        }
      }
    }

    function revealAnswer(broadcast = true) {
      if (isRevealed) return;
      isRevealed = true;
      isQuestionActive = false;
      if (timerInterval) clearInterval(timerInterval);

      const q = QUIZ_LIST[currentQIdx];
      const correctIdx = q.answer;
      const correctChar = String.fromCharCode(65 + correctIdx);

      if (IS_HOST) {
        const revealBox = document.getElementById('hostRevealBox');
        const correctText = document.getElementById('hostCorrectAnswerText');
        const expText = document.getElementById('hostExplanationText');

        if (revealBox) revealBox.classList.remove('hidden');
        if (correctText) correctText.textContent = `${correctChar}. ${q.options[correctIdx]}`;
        if (expText && q.explanation) expText.textContent = q.explanation;

        let someoneCorrect = false;

        for (let id = 1; id <= 4; id++) {
          const team = teams[id];
          const avatar = document.getElementById(`avatar-${id}`);
          const emotion = document.getElementById(`emotion-${id}`);
          const scorePop = document.getElementById(`scorePop-${id}`);
          const tag = document.getElementById(`answerTag-${id}`);
          const scoreEl = document.getElementById(`score-${id}`);

          if (avatar) avatar.classList.remove('student-thinking');

          if (team.answeredOption === correctIdx) {
            someoneCorrect = true;
            const bonus = team.answerTime ? team.answerTime * 15 : 0;
            const points = 1000 + bonus;
            team.score += points;

            if (scoreEl) scoreEl.textContent = team.score;
            if (avatar) avatar.classList.add('student-celebrating');
            if (emotion) emotion.textContent = "🎉";
            if (tag) {
              tag.textContent = `BENAR (+${points})`;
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
              scorePop.textContent = `+${points}`;
              scorePop.classList.remove('hidden');
              scorePop.classList.add('score-bonus-popup');
              setTimeout(() => scorePop.classList.add('hidden'), 1300);
            }
          } else {
            if (avatar) avatar.classList.add('student-sad');
            if (emotion) emotion.textContent = "😓";
            if (tag) {
              tag.textContent = team.answeredOption === null ? "TIDAK MENJAWAB" : "SALAH";
              tag.className = "text-[8px] sm:text-[9px] font-black text-rose-400 uppercase mt-0.5";
              tag.classList.remove('hidden');
            }
          }
        }

        if (someoneCorrect) sound.playCorrect();
        else sound.playBuzzer();
      }

      if (!IS_HOST) {
        const resultBanner = document.getElementById('playerResultBanner');
        const titleEl = document.getElementById('playerResultTitle');
        const subtitleEl = document.getElementById('playerResultSubtitle');
        const expEl = document.getElementById('playerResultExplanation');

        if (resultBanner) {
          resultBanner.classList.remove('hidden');
          resultBanner.className = "my-3 py-3 px-4 rounded-2xl bg-emerald-500/20 border-2 border-emerald-400 text-center flex flex-col items-center justify-center gap-1 shadow-lg";
          if (titleEl) {
            titleEl.textContent = "KUNCI JAWABAN RESMI DIUMUMKAN";
            titleEl.className = "text-sm font-black uppercase tracking-wide text-emerald-300";
          }
          if (subtitleEl) {
            subtitleEl.textContent = `Jawaban Benar: ${correctChar}. ${q.options[correctIdx]}`;
            subtitleEl.className = "text-xs font-semibold text-white";
          }
          if (expEl && q.explanation) expEl.textContent = q.explanation;
        }
      }

      if (broadcast) {
        if (channel) channel.postMessage({ type: 'REVEAL_ANSWER', payload: {} });
        if (echoChannel) echoChannel.whisper('reveal_answer', {});
      }
    }

    document.querySelectorAll('#playerButtonsGrid button').forEach(button => {
      button.addEventListener('click', () => {
        const optionIndex = parseInt(button.dataset.option, 10);
        handleStudentSelectOption(optionIndex);
      });
    });

    const hostRevealBtn = document.getElementById('hostRevealBtn');
    if (hostRevealBtn) hostRevealBtn.addEventListener('click', () => { sound.init(); revealAnswer(true); });

    const hostResetBtn = document.getElementById('hostResetBtn');
    if (hostResetBtn) hostResetBtn.addEventListener('click', () => {
      sound.init();
      loadQuestion(currentQIdx, true);
      if (channel) channel.postMessage({ type: 'RESET_QUESTION', payload: {} });
      if (echoChannel) echoChannel.whisper('reset_question', {});
    });

    const nextQuestionBtn = document.getElementById('nextQuestionBtn');
    if (nextQuestionBtn) nextQuestionBtn.addEventListener('click', () => {
      sound.init();
      loadQuestion(currentQIdx + 1, true);
    });

    const soundToggleBtn = document.getElementById('soundToggleBtn');
    if (soundToggleBtn) soundToggleBtn.addEventListener('click', () => {
      const isMuted = sound.toggleMute();
      soundToggleBtn.textContent = isMuted ? '🔇' : '🔊';
    });

    window.addEventListener('load', () => {
      resizeFireworks();
      loadQuestion(0, false);
    });
  </script>
</body>
</html>

