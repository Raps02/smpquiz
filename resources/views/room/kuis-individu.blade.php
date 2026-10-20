<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Arena Kuis Individu: Top 5 On Stage - PIN {{ $room_code ?? 'DEMO99' }} - SMP Islam Parung</title>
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

    /* Suasana Langit Siang Hari Sekolah */
    .school-daylight-sky {
      background: linear-gradient(180deg, #38bdf8 0%, #7dd3fc 35%, #bae6fd 65%, #e0f2fe 100%);
      position: relative;
    }

    /* Rumput Halaman Upacara Sekolah */
    .school-lawn {
      background: linear-gradient(180deg, #16a34a 0%, #15803d 40%, #166534 100%);
      border-top: 3px solid #86efac;
    }

    /* Panggung Papan Kayu Terbuka */
    .outdoor-stage-floor {
      background: 
        repeating-linear-gradient(90deg, 
          rgba(255, 255, 255, 0.04) 0px, 
          rgba(255, 255, 255, 0.04) 36px, 
          rgba(0, 0, 0, 0.09) 36px, 
          rgba(0, 0, 0, 0.09) 72px
        ),
        linear-gradient(180deg, #b45309 0%, #92400e 35%, #451a03 100%);
      border-top: 4px solid #fef08a;
      box-shadow: inset 0 4px 8px rgba(254, 240, 138, 0.35), 0 -8px 24px rgba(0, 0, 0, 0.4);
    }

    /* Blackboard Question Frame */
    .blackboard-frame {
      background: linear-gradient(180deg, #14532d 0%, #052e16 100%);
      border: 5px solid #854d0e;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35), inset 0 0 30px rgba(0, 0, 0, 0.6);
    }

    /* 3D Tiered Podiums (Podium 5 Besar di Panggung Luar) */
    .podium-box {
      border-radius: 1rem 1rem 0 0;
      position: relative;
      transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    .podium-1st {
      background: linear-gradient(180deg, #eab308 0%, #ca8a04 45%, #713f12 100%);
      border: 2px solid #fef08a;
      box-shadow: 0 0 24px rgba(234, 179, 8, 0.55), inset 0 3px 4px rgba(255, 255, 255, 0.6);
    }
    .podium-2nd {
      background: linear-gradient(180deg, #cbd5e1 0%, #94a3b8 45%, #475569 100%);
      border: 2px solid #f8fafc;
      box-shadow: 0 0 18px rgba(148, 163, 184, 0.45), inset 0 3px 4px rgba(255, 255, 255, 0.5);
    }
    .podium-3rd {
      background: linear-gradient(180deg, #ea580c 0%, #c2410c 45%, #7c2d12 100%);
      border: 2px solid #fdba74;
      box-shadow: 0 0 18px rgba(234, 88, 12, 0.45), inset 0 3px 4px rgba(255, 255, 255, 0.5);
    }
    .podium-runner {
      background: linear-gradient(180deg, #334155 0%, #1e293b 45%, #0f172a 100%);
      border: 1px solid #94a3b8;
      box-shadow: inset 0 2px 3px rgba(255, 255, 255, 0.2);
    }

    /* Avatar Movements */
    @keyframes avatarIdle {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-4px); }
    }
    @keyframes avatarJoy {
      0%, 100% { transform: translateY(0) scale(1); }
      25% { transform: translateY(-20px) scale(1.1) rotate(-3deg); }
      75% { transform: translateY(-10px) scale(1.05) rotate(3deg); }
    }
    @keyframes stageClimbEffect {
      0% { transform: translateY(35px) scale(0.65); opacity: 0; filter: brightness(2); }
      60% { transform: translateY(-12px) scale(1.12); filter: brightness(1.4); }
      100% { transform: translateY(0) scale(1); opacity: 1; filter: brightness(1); }
    }

    .student-stage-avatar {
      animation: avatarIdle 2.5s ease-in-out infinite;
      transition: all 0.45s cubic-bezier(0.34, 1.3, 0.64, 1);
    }
    .student-stage-avatar.celebrating {
      animation: avatarJoy 0.6s ease-in-out infinite alternate;
    }
    .stage-promoted {
      animation: stageClimbEffect 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
    }

    /* Hall of Fame Audience Tray */
    .hall-of-fame-tray {
      background: linear-gradient(180deg, #090d16 0%, #030712 100%);
      border-top: 2px solid #1e293b;
      box-shadow: inset 0 4px 12px rgba(0, 0, 0, 0.85);
    }

    /* Kahoot Button Tactile 3D Styling */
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
      box-shadow: 0 5px 0 #991b1b, 0 8px 14px rgba(220, 38, 38, 0.4);
    }
    .btn-red:active:not(:disabled) {
      box-shadow: 0 2px 0 #991b1b, 0 3px 6px rgba(220, 38, 38, 0.3);
    }
    .btn-blue {
      background: linear-gradient(180deg, #3b82f6 0%, #2563eb 60%, #1d4ed8 100%);
      box-shadow: 0 5px 0 #1e40af, 0 8px 14px rgba(37, 99, 235, 0.4);
    }
    .btn-blue:active:not(:disabled) {
      box-shadow: 0 2px 0 #1e40af, 0 3px 6px rgba(37, 99, 235, 0.3);
    }
    .btn-yellow {
      background: linear-gradient(180deg, #f59e0b 0%, #d97706 60%, #b45309 100%);
      box-shadow: 0 5px 0 #92400e, 0 8px 14px rgba(217, 119, 6, 0.4);
    }
    .btn-yellow:active:not(:disabled) {
      box-shadow: 0 2px 0 #92400e, 0 3px 6px rgba(217, 119, 6, 0.3);
    }
    .btn-green {
      background: linear-gradient(180deg, #10b981 0%, #059669 60%, #047857 100%);
      box-shadow: 0 5px 0 #065f46, 0 8px 14px rgba(5, 150, 105, 0.4);
    }
    .btn-green:active:not(:disabled) {
      box-shadow: 0 2px 0 #065f46, 0 3px 6px rgba(5, 150, 105, 0.3);
    }
  </style>
</head>
<body class="bg-slate-950 text-white min-h-screen flex flex-col select-none overflow-x-hidden">

  <!-- ==========================================================================
       TOP NAVIGATION BAR
       ========================================================================== -->
  <header class="w-full bg-slate-900 border-b border-amber-600/40 px-3 py-2 z-30 flex flex-wrap items-center justify-between gap-2 shadow-lg">
    <div class="flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-amber-500 via-orange-500 to-rose-600 flex items-center justify-center font-black font-fun text-sm shadow border border-amber-300">
        🏫
      </div>
      <div>
        <h1 class="text-sm sm:text-base font-black tracking-tight text-white flex items-center gap-2">
          PANGGUNG CERDAS CERMAT
          <span class="text-[9px] uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-900/90 text-emerald-200 border border-emerald-500 font-extrabold">
            PIN: {{ $room_code ?? 'DEMO99' }}
          </span>
          <span class="text-[9px] uppercase tracking-wider px-2 py-0.5 rounded bg-sky-900/90 text-sky-200 border border-sky-500 font-extrabold">
            Mode Individu (Top 5 On Stage)
          </span>
        </h1>
        <p class="text-[10px] text-amber-200/80 font-medium">Latar Sekolah Siang Hari • Pentas Panggung 5 Besar & Hall of Fame • {{ $session->quiz_title ?? 'Kuis Terpadu SMP' }}</p>
      </div>
    </div>

    <!-- Actions & Audio Controls -->
    <div class="flex items-center gap-2">
      @if(!empty($isHost) && ($room_code ?? '') === 'DEMO99')
      <div class="flex items-center gap-1 bg-slate-800 p-1 rounded-lg border border-slate-700 text-[11px] font-bold">
        <span class="px-2 py-0.5 rounded bg-amber-500 text-slate-950 font-black">Individu</span>
        <a href="{{ url('/game/preview/kuis?mode=kelompok') }}" class="px-2 py-0.5 rounded text-slate-300 hover:text-white">Kelompok</a>
      </div>
      @endif

      <button id="soundToggleBtn" class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 text-amber-300 flex items-center justify-center text-xs hover:bg-slate-700 transition" title="Mute/Unmute Audio">
        🔊
      </button>

      @if(!empty($isHost))
      <button id="nextQuestionBtn" class="px-3 py-1.5 rounded-lg bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-black text-xs shadow transition active:scale-95">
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
       MAIN CONTAINER: STRICT SEPARATION (GURU = PANGGUNG, MURID = CONTROLLER)
       ========================================================================== -->
  <main id="mainContainer" class="flex-1 w-full grid grid-cols-1 overflow-hidden relative">

    @if(!empty($isHost))
    <!-- ==========================================================================
         A. STAGE / PROYEKTOR GURU VIEW (LAPANGAN SEKOLAH CERAH: TOP 5 ON STAGE)
         ========================================================================== -->
    <section id="hostSection" class="col-span-12 relative school-daylight-sky flex flex-col justify-between overflow-hidden min-h-[660px]">

      <!-- Fireworks Canvas for Winners & Leading Sprints -->
      <canvas id="fireworksCanvas" class="absolute inset-0 pointer-events-none z-30 w-full h-full"></canvas>

      <!-- Matahari & Awan di Langit Sekolah -->
      <div class="absolute top-3 right-10 w-20 h-20 rounded-full bg-amber-200/80 blur-md pointer-events-none"></div>
      <div class="absolute top-4 right-11 w-16 h-16 rounded-full bg-yellow-300 shadow-[0_0_35px_#fde047] pointer-events-none"></div>
      
      <div class="absolute top-5 left-10 opacity-80 pointer-events-none">
        <svg class="w-24 h-10 fill-white drop-shadow" viewBox="0 0 100 40">
          <ellipse cx="30" cy="25" rx="20" ry="12"/>
          <ellipse cx="55" cy="20" rx="22" ry="15"/>
          <ellipse cx="75" cy="25" rx="18" ry="10"/>
        </svg>
      </div>

      <!-- Top Header & Countdown Timer -->
      <div class="relative z-20 flex items-center justify-between w-full px-4 sm:px-8 pt-3 bg-gradient-to-b from-sky-900/60 via-sky-800/20 to-transparent">
        <div>
          <span class="text-[10px] uppercase tracking-widest text-amber-200 font-extrabold flex items-center gap-1.5 drop-shadow">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
            Pentas Cerdas Cermat Lapangan Sekolah (Peringkat Individu)
          </span>
          <h2 id="hostQuestionCounter" class="text-sm sm:text-xl font-black text-white font-fun drop-shadow-[0_2px_4px_rgba(0,0,0,0.6)]">
            Soal #1 dari {{ count($questions ?? [1]) }}
          </h2>
        </div>

        <!-- Big Classroom Timer -->
        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-slate-900/90 border-4 border-amber-400 flex flex-col items-center justify-center shadow-[0_0_24px_rgba(245,158,11,0.6)]">
          <span id="hostTimerText" class="text-2xl sm:text-3xl font-black font-fun text-white leading-none">20</span>
          <span class="text-[8px] uppercase tracking-wider text-amber-300 font-extrabold">Detik</span>
        </div>

        <!-- Answered Submissions Counter -->
        <div class="text-right">
          <span class="text-[10px] uppercase tracking-widest text-slate-100 font-bold drop-shadow">Jawaban Masuk</span>
          <div class="flex items-center gap-1 justify-end">
            <span id="hostAnsweredBadge" class="text-sm sm:text-lg font-black text-emerald-400 font-fun drop-shadow">0 Murid</span>
          </div>
        </div>
      </div>

      <!-- Center: School Blackboard Question Screen -->
      <div class="relative z-20 my-auto w-full max-w-2xl mx-auto px-4 text-center">
        <div class="blackboard-frame rounded-2xl p-4 sm:p-5 relative">
          <div class="absolute -top-3 left-1/2 -translate-x-1/2 px-4 py-0.5 rounded-full bg-amber-800 border-2 border-amber-300 text-[10px] font-black uppercase tracking-wider text-amber-100 shadow-md">
            Papan Soal Cerdas Cermat
          </div>
          
          <div id="hostQuestionImgWrap" class="hidden max-h-36 overflow-hidden mb-2 rounded-xl border border-amber-800/60 bg-black/30 p-1">
            <img id="hostQuestionImg" src="" alt="Gambar Soal" class="max-h-32 object-contain mx-auto rounded-lg">
          </div>

          <p id="hostQuestionText" class="text-sm sm:text-xl font-bold text-amber-50 leading-relaxed font-chalk pt-1 drop-shadow">
            Memuat pertanyaan kuis...
          </p>
          <div id="hostRevealBox" class="mt-2 pt-2 border-t border-emerald-400/40 hidden">
            <span class="text-xs font-bold text-emerald-300">Jawaban Benar:</span>
            <span id="hostCorrectAnswerText" class="font-black text-white underline text-sm ml-1"></span>
            <p id="hostExplanationText" class="text-[11px] text-emerald-200 mt-1 italic"></p>
          </div>
        </div>
      </div>

      <!-- School Campus Scenery -->
      <div class="relative z-10 w-full flex flex-col justify-end">
        <div class="w-full relative overflow-hidden pointer-events-none mb-[-2px]">
          <svg class="w-full h-20 sm:h-24" viewBox="0 0 1000 120" preserveAspectRatio="none" fill="none">
            <path d="M0 120 L0 80 Q180 30 350 85 T700 70 Q850 40 1000 90 L1000 120 Z" fill="#7dd3fc" opacity="0.6"/>
            <rect x="180" y="45" width="160" height="75" fill="#f8fafc" stroke="#94a3b8" stroke-width="1.5"/>
            <polygon points="175,45 260,18 345,45" fill="#b91c1c"/>
            <rect x="340" y="25" width="90" height="95" fill="#f1f5f9" stroke="#64748b" stroke-width="2"/>
            <polygon points="335,25 385,0 435,25" fill="#991b1b"/>
            <circle cx="385" cy="40" r="12" fill="#ffffff" stroke="#0f172a" stroke-width="2"/>
            <rect x="430" y="45" width="160" height="75" fill="#f8fafc" stroke="#94a3b8" stroke-width="1.5"/>
            <polygon points="425,45 510,18 595,45" fill="#b91c1c"/>
            <line x1="620" y1="120" x2="620" y2="20" stroke="#94a3b8" stroke-width="3"/>
            <rect x="622" y="24" width="30" height="10" fill="#dc2626"/>
            <rect x="622" y="34" width="30" height="10" fill="#ffffff"/>
            <path d="M52 120 L58 82 Q59 72 52 64 L50 62 Q58 66 64 74 L68 62 Q69 70 70 82 L76 120 Z" fill="#5c3818"/>
            <path d="M22 84 C12 78 8 62 18 50 C12 40 20 28 34 26 C42 16 62 14 74 24 C88 18 104 28 102 42 C114 52 110 70 98 78 C90 88 74 90 62 88 C48 92 32 92 22 84 Z" fill="#14532d"/>
            <path d="M784 120 L792 82 Q794 68 786 58 Q794 64 800 74 L806 60 Q806 70 804 84 L814 120 Z" fill="#45270f"/>
            <path d="M752 84 C738 74 736 56 750 44 C742 32 756 16 774 14 C788 4 814 4 828 14 C844 8 860 20 858 36 C872 48 868 68 852 78 C840 88 820 90 804 88 C786 92 766 92 752 84 Z" fill="#14532d"/>
          </svg>
        </div>

        <!-- Halaman Rumput Sekolah -->
        <div class="w-full school-lawn h-5 flex items-center justify-between px-6 text-[10px] font-black text-emerald-100 shadow">
          <span>🌿 Lapangan Upacara Sekolah</span>
          <span class="bg-emerald-950/70 border border-emerald-400/40 px-2 py-0.5 rounded-full text-[9px]">Pentas Top 5 On Stage</span>
        </div>

        <!-- Panggung Kayu Terbuka & 5 Podium Utama -->
        <div class="w-full outdoor-stage-floor pt-4 pb-2 px-3 sm:px-8">
          <div class="max-w-4xl mx-auto flex items-end justify-center gap-2 sm:gap-4 h-48 sm:h-56" id="stagePodiumsContainer">
            
            <!-- Podium 4 (Kiri Luar) -->
            <div id="podiumSlot-3" class="flex-1 flex flex-col items-center justify-end relative h-full">
              <div id="avatarContainer-3" class="student-stage-avatar flex flex-col items-center mb-1"></div>
              <div class="w-full h-20 sm:h-24 podium-box podium-runner flex flex-col items-center justify-center p-1 text-center">
                <span class="text-[10px] sm:text-xs font-black text-slate-300 font-fun">#4</span>
                <span id="podiumName-3" class="text-[10px] sm:text-xs font-black text-white truncate max-w-[85px]">-</span>
                <span id="podiumScore-3" class="text-[9px] sm:text-[11px] font-extrabold text-amber-300 leading-tight">0 Poin</span>
              </div>
            </div>

            <!-- Podium 2 (Kiri Dalam - Silver) -->
            <div id="podiumSlot-1" class="flex-1 flex flex-col items-center justify-end relative h-full">
              <div id="avatarContainer-1" class="student-stage-avatar flex flex-col items-center mb-1"></div>
              <div class="w-full h-28 sm:h-32 podium-box podium-2nd flex flex-col items-center justify-center p-1 text-center">
                <span class="text-xs sm:text-sm font-black text-slate-100 font-fun">🥈 #2</span>
                <span id="podiumName-1" class="text-[10px] sm:text-xs font-black text-white truncate max-w-[95px]">-</span>
                <span id="podiumScore-1" class="text-[10px] sm:text-xs font-extrabold text-amber-200 leading-tight">0 Poin</span>
              </div>
            </div>

            <!-- Podium 1 (TENGAH - JUARA 1 EMAS) -->
            <div id="podiumSlot-0" class="flex-1 flex flex-col items-center justify-end relative h-full scale-105 z-10">
              <div id="avatarContainer-0" class="student-stage-avatar flex flex-col items-center mb-1"></div>
              <div class="w-full h-36 sm:h-40 podium-box podium-1st flex flex-col items-center justify-center p-1.5 text-center">
                <span class="text-sm sm:text-base font-black text-yellow-100 font-fun">👑 #1</span>
                <span id="podiumName-0" class="text-xs sm:text-sm font-black text-white truncate max-w-[105px]">-</span>
                <span id="podiumScore-0" class="text-xs sm:text-sm font-black text-yellow-200 leading-tight">0 Poin</span>
              </div>
            </div>

            <!-- Podium 3 (Kanan Dalam - Bronze) -->
            <div id="podiumSlot-2" class="flex-1 flex flex-col items-center justify-end relative h-full">
              <div id="avatarContainer-2" class="student-stage-avatar flex flex-col items-center mb-1"></div>
              <div class="w-full h-24 sm:h-28 podium-box podium-3rd flex flex-col items-center justify-center p-1 text-center">
                <span class="text-[11px] sm:text-xs font-black text-orange-200 font-fun">🥉 #3</span>
                <span id="podiumName-2" class="text-[10px] sm:text-xs font-black text-white truncate max-w-[95px]">-</span>
                <span id="podiumScore-2" class="text-[10px] sm:text-xs font-extrabold text-amber-200 leading-tight">0 Poin</span>
              </div>
            </div>

            <!-- Podium 5 (Kanan Luar) -->
            <div id="podiumSlot-4" class="flex-1 flex flex-col items-center justify-end relative h-full">
              <div id="avatarContainer-4" class="student-stage-avatar flex flex-col items-center mb-1"></div>
              <div class="w-full h-18 sm:h-22 podium-box podium-runner flex flex-col items-center justify-center p-1 text-center">
                <span class="text-[10px] sm:text-xs font-black text-slate-300 font-fun">#5</span>
                <span id="podiumName-4" class="text-[10px] sm:text-xs font-black text-white truncate max-w-[85px]">-</span>
                <span id="podiumScore-4" class="text-[9px] sm:text-[11px] font-extrabold text-amber-300 leading-tight">0 Poin</span>
              </div>
            </div>

          </div>
        </div>

        <!-- Hall of Fame Audience Tray (Ranks 6+) -->
        <div class="w-full hall-of-fame-tray px-3 sm:px-6 py-2 border-t border-slate-800">
          <div class="flex items-center justify-between text-[11px] font-extrabold text-slate-400 mb-1.5">
            <span class="flex items-center gap-1.5 text-amber-300">
              <span>👥</span> BARISAN PESERTA KELAS (HALL OF FAME)
            </span>
            <span class="text-[10px] text-slate-400">Jawab benar & cepat untuk langsung meloncat naik ke panggung 5 besar!</span>
          </div>

          <div id="hallOfFameGrid" class="grid grid-cols-4 sm:grid-cols-8 md:grid-cols-12 gap-1 max-h-24 overflow-y-auto pr-1">
            <!-- Audience student chips populated via JS -->
          </div>
        </div>

      </div>

      <!-- Host Action Bar -->
      <div class="relative z-10 flex flex-wrap items-center justify-between gap-2 p-3 bg-slate-950 border-t border-slate-800 text-xs">
        <div class="flex items-center gap-2">
          <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
          <span class="text-slate-300 font-medium text-[11px]">Nilai tertinggi secara otomatis menduduki 5 podium panggung utama.</span>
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
            <div id="playerStudentName" class="text-xs sm:text-sm font-extrabold text-amber-300">{{ $playerName ?? 'Siswa' }}</div>
            <div id="playerRankText" class="text-xs font-medium text-slate-300">Peringkat: <span class="text-emerald-400 font-black">#--</span> • 0 Poin</div>
            <div id="playerStageStatus" class="text-[10px] font-bold text-yellow-300 mt-0.5">Berjuang raih 5 Besar Panggung!</div>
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
        <span class="text-sm font-black text-emerald-300 uppercase tracking-wide">Jawaban Terkunci!</span>
        <span id="playerChosenOption" class="text-xs font-semibold text-slate-200">Pilihan: -</span>
        <span class="text-[10px] text-slate-400">Jawaban tersinkron. Lihat layar proyektor untuk peringkat 5 besar!</span>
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
    const RAW_QUESTIONS = @json($questions ?? []);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Format Data Pertanyaan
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

    /* Procedural Web Audio */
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
      playTick() { this.playTone(850, 'triangle', 0.04, 0.07); }
      playLock() {
        this.playTone(523.25, 'sine', 0.08, 0.12);
        setTimeout(() => this.playTone(659.25, 'sine', 0.12, 0.12), 50);
      }
      playCheer() {
        [523.25, 659.25, 783.99, 1046.5].forEach((freq, idx) => {
          setTimeout(() => this.playTone(freq, 'triangle', 0.25, 0.14), idx * 65);
        });
      }
      playStagePromotion() {
        [440, 554.37, 659.25, 880].forEach((freq, idx) => {
          setTimeout(() => this.playTone(freq, 'sine', 0.2, 0.15), idx * 60);
        });
      }
      playBuzzer() { this.playTone(135, 'sawtooth', 0.38, 0.18, -40); }
      playFirecracker() {
        if (this.muted) return;
        this.init();
        if (!this.ctx) return;
        try {
          const bufferSize = Math.floor(this.ctx.sampleRate * 0.15);
          const buffer = this.ctx.createBuffer(1, bufferSize, this.ctx.sampleRate);
          const data = buffer.getChannelData(0);
          for (let i = 0; i < bufferSize; i++) {
            data[i] = (Math.random() * 2 - 1) * Math.exp(-i / (bufferSize * 0.2));
          }
          const whiteNoise = this.ctx.createBufferSource();
          whiteNoise.buffer = buffer;
          const gain = this.ctx.createGain();
          gain.gain.setValueAtTime(0.18, this.ctx.currentTime);
          gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + 0.15);
          whiteNoise.connect(gain);
          gain.connect(this.ctx.destination);
          whiteNoise.start();
        } catch (e) {}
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
      const colors = ['#f59e0b', '#ef4444', '#10b981', '#3b82f6', '#ec4899', '#fbbf24', '#38bdf8'];
      for (let i = 0; i < 28; i++) {
        const angle = Math.random() * Math.PI * 2;
        const speed = Math.random() * 5 + 2;
        fwParticles.push({
          x, y,
          vx: Math.cos(angle) * speed,
          vy: Math.sin(angle) * speed - 1.5,
          radius: Math.random() * 3 + 1.5,
          color: colors[Math.floor(Math.random() * colors.length)],
          alpha: 1,
          decay: Math.random() * 0.02 + 0.02,
          gravity: 0.14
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
          p.alpha -= p.decay;
          if (p.alpha <= 0) {
            fwParticles.splice(i, 1);
            continue;
          }
          fwCtx.save();
          fwCtx.globalAlpha = p.alpha;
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

    /* Data Siswa Kelas */
    const STUDENT_NAMES = [
      PLAYER_NAME || "Andi Pratama", "Budi Santoso", "Citra Dewi", "Dimas Kusuma", "Eka Novita",
      "Fajar Ramadhan", "Gita Mayasari", "Hadi Wibowo", "Indah Pertiwi", "Joko Taruno",
      "Kartika Sari", "Lestari Putri", "Maulana Malik", "Nadia Aulia", "Oki Pratama",
      "Putri Rahayu", "Qori Annisa", "Rizky Billah", "Siti Nurhaliza", "Teguh Santoso",
      "Utami Dewi", "Vino G Bastian", "Wulan Sari", "Xaverius Yoe", "Yanto Basuki"
    ];
    const AVATAR_COLORS = ["#ef4444", "#3b82f6", "#10b981", "#f59e0b", "#8b5cf6", "#ec4899", "#06b6d4", "#f97316"];
    const STYLES = ['boy_glasses', 'boy_short', 'girl_pigtails', 'girl_hijab'];

    const students = STUDENT_NAMES.map((name, idx) => ({
      id: idx + 1,
      name: name,
      score: Math.max(0, (STUDENT_NAMES.length - idx) * 50),
      answeredOption: null,
      answerTime: null,
      color: AVATAR_COLORS[idx % AVATAR_COLORS.length],
      style: STYLES[idx % STYLES.length],
      isCelebrating: false
    }));

    let currentQIdx = 0;
    let timerValue = 20;
    let timerInterval = null;
    let isQuestionActive = false;
    let isRevealed = false;
    let previousTop5Ids = [];

    function generateStudentSVG(student) {
      const style = student.style || 'boy_glasses';
      const color = student.color || '#ef4444';
      let headDecor = '';

      if (style === 'boy_glasses') {
        headDecor = `
          <path d="M22 45 C15 15, 55 5, 80 18 C88 28, 86 52, 78 55 C70 30, 32 30, 22 45 Z" fill="#331b0e"/>
          <rect x="29" y="42" width="18" height="13" rx="3.5" fill="rgba(255,255,255,0.4)" stroke="#1e293b" stroke-width="2.5"/>
          <rect x="53" y="42" width="18" height="13" rx="3.5" fill="rgba(255,255,255,0.4)" stroke="#1e293b" stroke-width="2.5"/>
          <line x1="47" y1="48" x2="53" y2="48" stroke="#1e293b" stroke-width="2.5"/>
        `;
      } else if (style === 'boy_short') {
        headDecor = `<path d="M20 40 C16 10, 84 10, 80 40 C75 22, 25 22, 20 40 Z" fill="#1c1917"/>`;
      } else if (style === 'girl_hijab') {
        headDecor = `
          <path d="M22 50 C20 18, 80 18, 78 50 C78 90, 68 98, 50 98 C32 98, 22 90, 22 50 Z" fill="#047857"/>
          <path d="M30 42 Q50 34 70 42" stroke="#065f46" stroke-width="2" fill="none"/>
        `;
      } else if (style === 'girl_pigtails') {
        headDecor = `
          <circle cx="16" cy="38" r="13" fill="#1e1b18"/>
          <circle cx="84" cy="38" r="13" fill="#1e1b18"/>
          <circle cx="21" cy="46" r="4.5" fill="${color}"/>
          <circle cx="79" cy="46" r="4.5" fill="${color}"/>
          <path d="M22 45 C18 14, 82 14, 78 45 Z" fill="#1e1b18"/>
        `;
      }

      return `
        <div class="relative flex flex-col items-center">
          <svg class="w-14 h-18 sm:w-16 sm:h-20 drop-shadow-xl" viewBox="0 0 100 120" fill="none">
            <rect x="44" y="68" width="12" height="12" fill="#ffdcc2"/>
            <ellipse cx="50" cy="50" rx="26" ry="28" fill="#ffdcc2"/>
            <circle cx="23" cy="50" r="5" fill="#fabe96"/>
            <circle cx="77" cy="50" r="5" fill="#fabe96"/>
            ${headDecor}
            <circle cx="38" cy="48" r="2.8" fill="#0f172a"/>
            <circle cx="62" cy="48" r="2.8" fill="#0f172a"/>
            <path d="M44 64 Q50 69 56 64" stroke="#854d0e" stroke-width="2.5" stroke-linecap="round" fill="none"/>
            <path d="M20 120 L28 80 L72 80 L80 120 Z" fill="#ffffff"/>
            <polygon points="50,90 44,115 50,120 56,115" fill="${color}"/>
            <rect x="46" y="85" width="8" height="6" rx="1.5" fill="${color}"/>
          </svg>
          <div id="check-${student.id}" class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-emerald-500 border border-white text-[9px] font-black items-center justify-center text-white ${student.answeredOption !== null ? 'flex' : 'hidden'}">✓</div>
        </div>
      `;
    }

    function updateStagePodiums() {
      if (!IS_HOST) return;
      const sorted = [...students].sort((a, b) => b.score - a.score);
      const top5 = sorted.slice(0, 5);
      const top5Ids = top5.map(s => s.id);
      const newlyPromoted = top5Ids.filter(id => !previousTop5Ids.includes(id) && previousTop5Ids.length > 0);

      // Render 5 Podium Utama
      top5.forEach((student, rankIdx) => {
        const avatarBox = document.getElementById(`avatarContainer-${rankIdx}`);
        const nameEl = document.getElementById(`podiumName-${rankIdx}`);
        const scoreEl = document.getElementById(`podiumScore-${rankIdx}`);

        if (nameEl) nameEl.textContent = student.name;
        if (scoreEl) scoreEl.textContent = `${student.score} Poin`;
        if (avatarBox) {
          avatarBox.innerHTML = generateStudentSVG(student);
          avatarBox.className = `student-stage-avatar flex flex-col items-center mb-1 ${student.isCelebrating ? 'celebrating' : ''}`;
          if (newlyPromoted.includes(student.id)) {
            avatarBox.classList.add('stage-promoted');
            sound.playStagePromotion();
          }
        }
      });

      // Render Hall of Fame (Peringkat 6+)
      const hallContainer = document.getElementById('hallOfFameGrid');
      if (hallContainer) {
        hallContainer.innerHTML = '';
        const audience = sorted.slice(5);
        audience.forEach((student, idx) => {
          const rank = idx + 6;
          const chip = document.createElement('div');
          chip.className = 'flex items-center gap-1.5 px-2 py-1 rounded-lg border bg-slate-900 border-slate-800 text-left transition';
          chip.innerHTML = `
            <span class="text-[9px] font-black text-slate-400 font-fun">#${rank}</span>
            <div class="w-4 h-4 rounded-full flex items-center justify-center text-[8px] font-black text-white shrink-0" style="background-color: ${student.color}">
              ${student.name.charAt(0)}
            </div>
            <span class="text-[10px] font-bold text-slate-200 truncate max-w-[65px]">${student.name}</span>
            <span class="text-[9px] font-bold text-amber-300 ml-auto">${student.score}</span>
          `;
          hallContainer.appendChild(chip);
        });
      }

      previousTop5Ids = top5Ids;
    }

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

      students.forEach(s => {
        s.answeredOption = null;
        s.answerTime = null;
        s.isCelebrating = false;
      });
      updateStagePodiums();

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
        if (hostAnswered) hostAnswered.textContent = `0 Murid`;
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
      let student = students.find(s => s.name.toLowerCase() === (payload.studentName || '').toLowerCase()) || students[0];
      if (student && student.answeredOption === null) {
        student.answeredOption = payload.optionIndex;
        student.answerTime = payload.answerTime || timerValue;
        const answeredCount = students.filter(s => s.answeredOption !== null).length;
        const hostBadge = document.getElementById('hostAnsweredBadge');
        if (hostBadge) hostBadge.textContent = `${answeredCount} Murid`;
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
        students.forEach(s => {
          if (s.answeredOption === correctIdx) {
            someoneCorrect = true;
            const bonus = s.answerTime ? s.answerTime * 20 : 0;
            s.score += (800 + bonus);
            s.isCelebrating = true;
          }
        });

        updateStagePodiums();

        const p1 = document.getElementById('podiumSlot-0');
        const hostEl = document.getElementById('hostSection');
        if (p1 && hostEl && fwCanvas) {
          const hostRect = hostEl.getBoundingClientRect();
          const rect = p1.getBoundingClientRect();
          launchFireworksAt(rect.left - hostRect.left + rect.width / 2, rect.top - hostRect.top + 20);
        }

        if (someoneCorrect) sound.playCheer();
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
      if (IS_HOST) updateStagePodiums();
      loadQuestion(0, false);
    });
  </script>
</body>
</html>

