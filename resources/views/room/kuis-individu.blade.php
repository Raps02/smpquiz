<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Arena Kuis Individu: Top 5 On Stage - PIN {{ $room_code ?? 'DEMO99' }} - SMP Islam Parung</title>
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
      z-index: 2;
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
      position: relative;
      z-index: 1;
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
  @include('room.partials.player-fit-style')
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
      @include('room.partials.answer-status', ['mode' => 'individu'])
      <button id="nextQuestionBtn" class="px-3 py-1.5 rounded-lg bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-black text-xs shadow transition active:scale-95">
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
          <span class="text-[10px] uppercase tracking-widest text-amber-200 font-extrabold flex items-center gap-1.5 drop-shadow bg-slate-900/60 rounded-md px-2 py-0.5 w-fit">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
            Pentas Cerdas Cermat Lapangan Sekolah (Peringkat Individu)
          </span>
          <h2 id="hostQuestionCounter" class="text-sm sm:text-xl font-black text-white font-fun drop-shadow-[0_2px_4px_rgba(0,0,0,0.6)]">
            Soal #1 dari {{ count($questions ?? [1]) }}
          </h2>
        </div>

        <!-- Big Classroom Timer -->
        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-slate-900/90 border-4 border-amber-400 flex flex-col items-center justify-center shadow-[0_0_24px_rgba(245,158,11,0.6)]">
          <span id="hostTimerText" class="text-2xl sm:text-3xl font-black font-fun text-white leading-none">10</span>
          <span class="text-[8px] uppercase tracking-wider text-amber-300 font-extrabold">Detik</span>
        </div>

        <!-- Answered Submissions Counter -->
        <div data-open-answer-status class="text-right bg-slate-900/60 rounded-xl px-3 py-1">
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
          <svg class="w-full h-20 sm:h-24" viewBox="0 0 1600 112" preserveAspectRatio="xMidYMax slice" fill="none">
<path d="M0 112 L0 66 Q200 28 430 64 T840 58 Q1110 26 1320 60 T1600 52 L1600 112 Z" fill="#86efac" opacity=".55"/>
<path d="M0 112 L0 88 Q240 60 520 84 T1100 80 Q1380 60 1600 82 L1600 112 Z" fill="#4ade80" opacity=".8"/>
<path d="M143.0 112 L146.0 78.0 Q150.0 72.0 154.0 78.0 L157.0 112 Z" fill="#5c3818"/>
<path d="M151.0 112 L152.0 76.0 Q154.0 77.0 154.0 78.0 L157.0 112 Z" fill="#3f2610"/>
<circle cx="123.0" cy="66.0" r="21.0" fill="#14532d"/>
<circle cx="177.0" cy="64.0" r="23.0" fill="#14532d"/>
<circle cx="150.0" cy="46.0" r="29.0" fill="#14532d"/>
<circle cx="142.0" cy="78.0" r="20.0" fill="#14532d"/>
<circle cx="166.0" cy="79.0" r="19.0" fill="#14532d"/>
<circle cx="120.0" cy="82.0" r="14.0" fill="#14532d"/>
<circle cx="182.0" cy="82.0" r="14.0" fill="#14532d"/>
<circle cx="126.0" cy="62.0" r="15.0" fill="#166534"/>
<circle cx="174.0" cy="60.0" r="17.0" fill="#166534"/>
<circle cx="148.0" cy="42.0" r="21.0" fill="#166534"/>
<circle cx="140.0" cy="74.0" r="13.0" fill="#166534"/>
<circle cx="164.0" cy="74.0" r="13.0" fill="#166534"/>
<circle cx="144.0" cy="34.0" r="9.0" fill="#4ade80" opacity=".42"/>
<circle cx="122.0" cy="56.0" r="6.0" fill="#4ade80" opacity=".42"/>
<circle cx="168.0" cy="52.0" r="7.0" fill="#4ade80" opacity=".42"/>
<circle cx="154.0" cy="64.0" r="5.0" fill="#4ade80" opacity=".42"/>
<circle cx="136.0" cy="70.0" r="5.0" fill="#4ade80" opacity=".42"/>
<path d="M335.0 112 L337.1 87.5 Q340.0 83.2 342.9 87.5 L345.0 112 Z" fill="#5c3818"/>
<path d="M340.7 112 L341.4 86.1 Q342.9 86.8 342.9 87.5 L345.0 112 Z" fill="#3f2610"/>
<circle cx="320.6" cy="78.9" r="15.1" fill="#14532d"/>
<circle cx="359.4" cy="77.4" r="16.6" fill="#14532d"/>
<circle cx="340.0" cy="64.5" r="20.9" fill="#14532d"/>
<circle cx="334.2" cy="87.5" r="14.4" fill="#14532d"/>
<circle cx="351.5" cy="88.2" r="13.7" fill="#14532d"/>
<circle cx="318.4" cy="90.4" r="10.1" fill="#14532d"/>
<circle cx="363.0" cy="90.4" r="10.1" fill="#14532d"/>
<circle cx="322.7" cy="76.0" r="10.8" fill="#166534"/>
<circle cx="357.3" cy="74.6" r="12.2" fill="#166534"/>
<circle cx="338.6" cy="61.6" r="15.1" fill="#166534"/>
<circle cx="332.8" cy="84.6" r="9.4" fill="#166534"/>
<circle cx="350.1" cy="84.6" r="9.4" fill="#166534"/>
<circle cx="335.7" cy="55.8" r="6.5" fill="#4ade80" opacity=".42"/>
<circle cx="319.8" cy="71.7" r="4.3" fill="#4ade80" opacity=".42"/>
<circle cx="353.0" cy="68.8" r="5.0" fill="#4ade80" opacity=".42"/>
<circle cx="342.9" cy="77.4" r="3.6" fill="#4ade80" opacity=".42"/>
<circle cx="329.9" cy="81.8" r="3.6" fill="#4ade80" opacity=".42"/>
<path d="M1432.7 112 L1435.8 76.3 Q1440.0 70.0 1444.2 76.3 L1447.3 112 Z" fill="#5c3818"/>
<path d="M1441.0 112 L1442.1 74.2 Q1444.2 75.2 1444.2 76.3 L1447.3 112 Z" fill="#3f2610"/>
<circle cx="1411.7" cy="63.7" r="22.1" fill="#14532d"/>
<circle cx="1468.3" cy="61.6" r="24.2" fill="#14532d"/>
<circle cx="1440.0" cy="42.7" r="30.5" fill="#14532d"/>
<circle cx="1431.6" cy="76.3" r="21.0" fill="#14532d"/>
<circle cx="1456.8" cy="77.3" r="19.9" fill="#14532d"/>
<circle cx="1408.5" cy="80.5" r="14.7" fill="#14532d"/>
<circle cx="1473.6" cy="80.5" r="14.7" fill="#14532d"/>
<circle cx="1414.8" cy="59.5" r="15.8" fill="#166534"/>
<circle cx="1465.2" cy="57.4" r="17.9" fill="#166534"/>
<circle cx="1437.9" cy="38.5" r="22.1" fill="#166534"/>
<circle cx="1429.5" cy="72.1" r="13.7" fill="#166534"/>
<circle cx="1454.7" cy="72.1" r="13.7" fill="#166534"/>
<circle cx="1433.7" cy="30.1" r="9.5" fill="#4ade80" opacity=".42"/>
<circle cx="1410.6" cy="53.2" r="6.3" fill="#4ade80" opacity=".42"/>
<circle cx="1458.9" cy="49.0" r="7.4" fill="#4ade80" opacity=".42"/>
<circle cx="1444.2" cy="61.6" r="5.2" fill="#4ade80" opacity=".42"/>
<circle cx="1425.3" cy="67.9" r="5.2" fill="#4ade80" opacity=".42"/>
<path d="M1250.1 112 L1252.2 88.2 Q1255.0 84.0 1257.8 88.2 L1259.9 112 Z" fill="#5c3818"/>
<path d="M1255.7 112 L1256.4 86.8 Q1257.8 87.5 1257.8 88.2 L1259.9 112 Z" fill="#3f2610"/>
<circle cx="1236.1" cy="79.8" r="14.7" fill="#14532d"/>
<circle cx="1273.9" cy="78.4" r="16.1" fill="#14532d"/>
<circle cx="1255.0" cy="65.8" r="20.3" fill="#14532d"/>
<circle cx="1249.4" cy="88.2" r="14.0" fill="#14532d"/>
<circle cx="1266.2" cy="88.9" r="13.3" fill="#14532d"/>
<circle cx="1234.0" cy="91.0" r="9.8" fill="#14532d"/>
<circle cx="1277.4" cy="91.0" r="9.8" fill="#14532d"/>
<circle cx="1238.2" cy="77.0" r="10.5" fill="#166534"/>
<circle cx="1271.8" cy="75.6" r="11.9" fill="#166534"/>
<circle cx="1253.6" cy="63.0" r="14.7" fill="#166534"/>
<circle cx="1248.0" cy="85.4" r="9.1" fill="#166534"/>
<circle cx="1264.8" cy="85.4" r="9.1" fill="#166534"/>
<circle cx="1250.8" cy="57.4" r="6.3" fill="#4ade80" opacity=".42"/>
<circle cx="1235.4" cy="72.8" r="4.2" fill="#4ade80" opacity=".42"/>
<circle cx="1267.6" cy="70.0" r="4.9" fill="#4ade80" opacity=".42"/>
<circle cx="1257.8" cy="78.4" r="3.5" fill="#4ade80" opacity=".42"/>
<circle cx="1245.2" cy="82.6" r="3.5" fill="#4ade80" opacity=".42"/>
<path d="M430 99 H556 M430 107 H556" stroke="#e2e8f0" stroke-width="2"/>
<path d="M430 112 V92 L432.5 89 L435 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M441 112 V92 L443.5 89 L446 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M452 112 V92 L454.5 89 L457 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M463 112 V92 L465.5 89 L468 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M474 112 V92 L476.5 89 L479 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M485 112 V92 L487.5 89 L490 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M496 112 V92 L498.5 89 L501 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M507 112 V92 L509.5 89 L512 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M518 112 V92 L520.5 89 L523 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M529 112 V92 L531.5 89 L534 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M540 112 V92 L542.5 89 L545 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M551 112 V92 L553.5 89 L556 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1044 99 H1170 M1044 107 H1170" stroke="#e2e8f0" stroke-width="2"/>
<path d="M1044 112 V92 L1046.5 89 L1049 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1055 112 V92 L1057.5 89 L1060 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1066 112 V92 L1068.5 89 L1071 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1077 112 V92 L1079.5 89 L1082 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1088 112 V92 L1090.5 89 L1093 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1099 112 V92 L1101.5 89 L1104 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1110 112 V92 L1112.5 89 L1115 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1121 112 V92 L1123.5 89 L1126 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1132 112 V92 L1134.5 89 L1137 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1143 112 V92 L1145.5 89 L1148 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1154 112 V92 L1156.5 89 L1159 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1165 112 V92 L1167.5 89 L1170 92 V112 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width=".8"/>
<rect x="556" y="60" width="146" height="52" fill="#f1f5f9" stroke="#94a3b8" stroke-width="1.5"/>
<rect x="556" y="60" width="146" height="5" fill="#e2e8f0"/>
<polygon points="548,62 566,44 692,44 708,62" fill="#b91c1c" stroke="#7f1d1d" stroke-width="1.5" stroke-linejoin="round"/>
<polygon points="560,60 570,49 688,49 698,60" fill="#dc2626" opacity=".55"/>
<rect x="570" y="72" width="18" height="22" rx="1.5" fill="#bae6fd" stroke="#64748b" stroke-width="1.5"/>
<path d="M579.0 72 V94 M570 83.0 H588" stroke="#64748b" stroke-width="1"/>
<path d="M572 75 L577 75" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".8"/>
<rect x="568" y="94" width="22" height="3" fill="#cbd5e1"/>
<rect x="602" y="72" width="18" height="22" rx="1.5" fill="#bae6fd" stroke="#64748b" stroke-width="1.5"/>
<path d="M611.0 72 V94 M602 83.0 H620" stroke="#64748b" stroke-width="1"/>
<path d="M604 75 L609 75" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".8"/>
<rect x="600" y="94" width="22" height="3" fill="#cbd5e1"/>
<rect x="634" y="72" width="18" height="22" rx="1.5" fill="#bae6fd" stroke="#64748b" stroke-width="1.5"/>
<path d="M643.0 72 V94 M634 83.0 H652" stroke="#64748b" stroke-width="1"/>
<path d="M636 75 L641 75" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".8"/>
<rect x="632" y="94" width="22" height="3" fill="#cbd5e1"/>
<rect x="666" y="72" width="18" height="22" rx="1.5" fill="#bae6fd" stroke="#64748b" stroke-width="1.5"/>
<path d="M675.0 72 V94 M666 83.0 H684" stroke="#64748b" stroke-width="1"/>
<path d="M668 75 L673 75" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".8"/>
<rect x="664" y="94" width="22" height="3" fill="#cbd5e1"/>
<rect x="898" y="60" width="146" height="52" fill="#f1f5f9" stroke="#94a3b8" stroke-width="1.5"/>
<rect x="898" y="60" width="146" height="5" fill="#e2e8f0"/>
<polygon points="892,62 908,44 1034,44 1052,62" fill="#b91c1c" stroke="#7f1d1d" stroke-width="1.5" stroke-linejoin="round"/>
<polygon points="902,60 912,49 1030,49 1040,60" fill="#dc2626" opacity=".55"/>
<rect x="912" y="72" width="18" height="22" rx="1.5" fill="#bae6fd" stroke="#64748b" stroke-width="1.5"/>
<path d="M921.0 72 V94 M912 83.0 H930" stroke="#64748b" stroke-width="1"/>
<path d="M914 75 L919 75" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".8"/>
<rect x="910" y="94" width="22" height="3" fill="#cbd5e1"/>
<rect x="944" y="72" width="18" height="22" rx="1.5" fill="#bae6fd" stroke="#64748b" stroke-width="1.5"/>
<path d="M953.0 72 V94 M944 83.0 H962" stroke="#64748b" stroke-width="1"/>
<path d="M946 75 L951 75" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".8"/>
<rect x="942" y="94" width="22" height="3" fill="#cbd5e1"/>
<rect x="976" y="72" width="18" height="22" rx="1.5" fill="#bae6fd" stroke="#64748b" stroke-width="1.5"/>
<path d="M985.0 72 V94 M976 83.0 H994" stroke="#64748b" stroke-width="1"/>
<path d="M978 75 L983 75" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".8"/>
<rect x="974" y="94" width="22" height="3" fill="#cbd5e1"/>
<rect x="1008" y="72" width="18" height="22" rx="1.5" fill="#bae6fd" stroke="#64748b" stroke-width="1.5"/>
<path d="M1017.0 72 V94 M1008 83.0 H1026" stroke="#64748b" stroke-width="1"/>
<path d="M1010 75 L1015 75" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".8"/>
<rect x="1006" y="94" width="22" height="3" fill="#cbd5e1"/>
<rect x="700" y="36" width="200" height="76" fill="#f8fafc" stroke="#94a3b8" stroke-width="1.8"/>
<rect x="862" y="36" width="38" height="76" fill="#e2e8f0" opacity=".7"/>
<polygon points="688,38 800,4 912,38" fill="#991b1b" stroke="#7f1d1d" stroke-width="2" stroke-linejoin="round"/>
<polygon points="702,37 800,11 898,37" fill="#dc2626"/>
<path d="M712 37 L800 14" stroke="#fecaca" stroke-width="1.5" opacity=".6"/>
<circle cx="800" cy="27" r="10.5" fill="#ffffff" stroke="#0f172a" stroke-width="2"/>
<path d="M800 27 V19.5 M800 27 L805.5 30" stroke="#0f172a" stroke-width="1.8" stroke-linecap="round"/><circle cx="800" cy="27" r="1.4" fill="#dc2626"/>
<rect x="714" y="44" width="8" height="68" fill="#e2e8f0" stroke="#cbd5e1" stroke-width="1"/>
<rect x="712" y="42" width="12" height="4" rx="1" fill="#cbd5e1"/>
<rect x="754" y="44" width="8" height="68" fill="#e2e8f0" stroke="#cbd5e1" stroke-width="1"/>
<rect x="752" y="42" width="12" height="4" rx="1" fill="#cbd5e1"/>
<rect x="838" y="44" width="8" height="68" fill="#e2e8f0" stroke="#cbd5e1" stroke-width="1"/>
<rect x="836" y="42" width="12" height="4" rx="1" fill="#cbd5e1"/>
<rect x="878" y="44" width="8" height="68" fill="#e2e8f0" stroke="#cbd5e1" stroke-width="1"/>
<rect x="876" y="42" width="12" height="4" rx="1" fill="#cbd5e1"/>
<rect x="758" y="52" width="84" height="13" rx="2.5" fill="#166534" stroke="#fde047" stroke-width="1.4"/>
<text x="800" y="61.6" font-family="Segoe UI, Arial, sans-serif" font-size="7.4" font-weight="800" fill="#fef08a" text-anchor="middle" letter-spacing=".4">SMP ISLAM PARUNG</text>
<path d="M781 112 V84 Q781 70 800 70 Q819 70 819 84 V112 Z" fill="#7c2d12" stroke="#431407" stroke-width="1.5"/>
<path d="M800 70 V112" stroke="#431407" stroke-width="1.5"/>
<path d="M785 86 Q790 76 797 76 M803 76 Q810 76 815 86" stroke="#a8541f" stroke-width="1.4" fill="none" opacity=".8"/>
<circle cx="795" cy="94" r="1.6" fill="#fde047"/><circle cx="805" cy="94" r="1.6" fill="#fde047"/>
<rect x="770" y="104" width="60" height="4" fill="#e2e8f0" stroke="#cbd5e1" stroke-width=".8"/>
<rect x="763" y="108" width="74" height="4" fill="#f1f5f9" stroke="#cbd5e1" stroke-width=".8"/>
<path d="M1088 112 V10" stroke="#cbd5e1" stroke-width="3.2"/><path d="M1088 112 V10" stroke="#f8fafc" stroke-width="1.2"/>
<circle cx="1088" cy="8" r="3.6" fill="#fde047" stroke="#ca8a04" stroke-width="1"/>
<path d="M1090 13 Q1104 8 1118 13 T1146 13 L1146 26 Q1132 31 1118 26 T1090 26 Z" fill="#dc2626"/>
<path d="M1090 26 Q1104 21 1118 26 T1146 26 L1146 39 Q1132 44 1118 39 T1090 39 Z" fill="#ffffff" stroke="#e2e8f0" stroke-width=".6"/>
<ellipse cx="492" cy="106.0" rx="25.0" ry="10.0" fill="#15803d"/><ellipse cx="482.0" cy="104.0" rx="14.000000000000002" ry="7.0" fill="#22c55e"/><circle cx="501.0" cy="101.6" r="2.2" fill="#fde047"/><circle cx="477.0" cy="99.2" r="1.8" fill="#fb7185"/>
<ellipse cx="548" cy="106.0" rx="18.0" ry="10.0" fill="#15803d"/><ellipse cx="540.8" cy="104.0" rx="10.080000000000002" ry="7.0" fill="#22c55e"/><circle cx="554.48" cy="101.6" r="2.2" fill="#fde047"/><circle cx="537.2" cy="99.2" r="1.8" fill="#fb7185"/>
<ellipse cx="1000" cy="106.0" rx="20.0" ry="10.0" fill="#15803d"/><ellipse cx="992.0" cy="104.0" rx="11.200000000000001" ry="7.0" fill="#22c55e"/><circle cx="1007.2" cy="101.6" r="2.2" fill="#fde047"/><circle cx="988.0" cy="99.2" r="1.8" fill="#fb7185"/>
<ellipse cx="1070" cy="106.0" rx="28.0" ry="10.0" fill="#15803d"/><ellipse cx="1058.8" cy="104.0" rx="15.680000000000001" ry="7.0" fill="#22c55e"/><circle cx="1080.08" cy="101.6" r="2.2" fill="#fde047"/><circle cx="1053.2" cy="99.2" r="1.8" fill="#fb7185"/>
<ellipse cx="600" cy="106.0" rx="15.0" ry="10.0" fill="#15803d"/><ellipse cx="594.0" cy="104.0" rx="8.4" ry="7.0" fill="#22c55e"/><circle cx="605.4" cy="101.6" r="2.2" fill="#fde047"/><circle cx="591.0" cy="99.2" r="1.8" fill="#fb7185"/>
<ellipse cx="996" cy="106.0" rx="14.0" ry="10.0" fill="#15803d"/><ellipse cx="990.4" cy="104.0" rx="7.840000000000001" ry="7.0" fill="#22c55e"/><circle cx="1001.04" cy="101.6" r="2.2" fill="#fde047"/><circle cx="987.6" cy="99.2" r="1.8" fill="#fb7185"/>
<path d="M786 112 L814 112 L826 112 L774 112 Z" fill="#e2e8f0"/>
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
              <div id="avatarContainer-3" class="student-stage-avatar flex flex-col items-center mb-[-4px]"></div>
              <div class="w-full h-20 sm:h-24 podium-box podium-runner flex flex-col items-center justify-center p-1 text-center">
                <span class="text-[10px] sm:text-xs font-black text-slate-300 font-fun">#4</span>
                <span id="podiumName-3" class="text-[10px] sm:text-xs font-black text-white truncate max-w-[85px]">-</span>
                <span id="podiumScore-3" class="text-[9px] sm:text-[11px] font-extrabold text-amber-300 leading-tight">0 Poin</span>
              </div>
            </div>

            <!-- Podium 2 (Kiri Dalam - Silver) -->
            <div id="podiumSlot-1" class="flex-1 flex flex-col items-center justify-end relative h-full">
              <div id="avatarContainer-1" class="student-stage-avatar flex flex-col items-center mb-[-4px]"></div>
              <div class="w-full h-28 sm:h-32 podium-box podium-2nd flex flex-col items-center justify-center p-1 text-center">
                <span class="text-xs sm:text-sm font-black text-slate-100 font-fun">🥈 #2</span>
                <span id="podiumName-1" class="text-[10px] sm:text-xs font-black text-white truncate max-w-[95px]">-</span>
                <span id="podiumScore-1" class="text-[10px] sm:text-xs font-extrabold text-amber-200 leading-tight">0 Poin</span>
              </div>
            </div>

            <!-- Podium 1 (TENGAH - JUARA 1 EMAS) -->
            <div id="podiumSlot-0" class="flex-1 flex flex-col items-center justify-end relative h-full scale-105 z-10">
              <div id="avatarContainer-0" class="student-stage-avatar flex flex-col items-center mb-[-4px]"></div>
              <div class="w-full h-36 sm:h-40 podium-box podium-1st flex flex-col items-center justify-center p-1.5 text-center">
                <span class="text-sm sm:text-base font-black text-yellow-100 font-fun">👑 #1</span>
                <span id="podiumName-0" class="text-xs sm:text-sm font-black text-white truncate max-w-[105px]">-</span>
                <span id="podiumScore-0" class="text-xs sm:text-sm font-black text-yellow-200 leading-tight">0 Poin</span>
              </div>
            </div>

            <!-- Podium 3 (Kanan Dalam - Bronze) -->
            <div id="podiumSlot-2" class="flex-1 flex flex-col items-center justify-end relative h-full">
              <div id="avatarContainer-2" class="student-stage-avatar flex flex-col items-center mb-[-4px]"></div>
              <div class="w-full h-24 sm:h-28 podium-box podium-3rd flex flex-col items-center justify-center p-1 text-center">
                <span class="text-[11px] sm:text-xs font-black text-orange-200 font-fun">🥉 #3</span>
                <span id="podiumName-2" class="text-[10px] sm:text-xs font-black text-white truncate max-w-[95px]">-</span>
                <span id="podiumScore-2" class="text-[10px] sm:text-xs font-extrabold text-amber-200 leading-tight">0 Poin</span>
              </div>
            </div>

            <!-- Podium 5 (Kanan Luar) -->
            <div id="podiumSlot-4" class="flex-1 flex flex-col items-center justify-end relative h-full">
              <div id="avatarContainer-4" class="student-stage-avatar flex flex-col items-center mb-[-4px]"></div>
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
          <div class="flex items-center gap-1.5">
            @if(!empty($subRoomsEnabled) && !empty($playerArena))
              <span class="text-[10px] font-black text-cyan-300 bg-cyan-950/80 px-2 py-0.5 rounded-md border border-cyan-500/40">
                🏟️ Arena {{ $playerArena }}
              </span>
            @endif
            <span class="text-[11px] font-bold text-slate-300 bg-slate-800 px-2 py-0.5 rounded-md border border-slate-700">
              {{ $playerName ?? 'Siswa' }}
            </span>
          </div>
        </div>

        <!-- Student Question Info Bar -->
        <div class="bg-slate-800/90 rounded-2xl p-3 border border-slate-700 flex items-center justify-between shadow">
          <div>
            <div id="playerStudentName" class="text-xs sm:text-sm font-extrabold text-amber-300">{{ $playerName ?? 'Siswa' }}</div>
            <div id="playerRankText" class="text-xs font-medium text-slate-300">Peringkat: <span class="text-emerald-400 font-black">#--</span> • 0 Poin</div>
            <div id="playerStageStatus" class="text-[10px] font-bold text-yellow-300 mt-0.5">Berjuang raih 5 Besar Panggung!</div>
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

    /* Data Peserta Kelas — diambil dari server (state.participants), bukan data dummy */
    const AVATAR_COLORS = ["#ef4444", "#3b82f6", "#10b981", "#f59e0b", "#8b5cf6", "#ec4899", "#06b6d4", "#f97316"];
    const STYLES = ['boy_glasses', 'boy_short', 'girl_pigtails', 'girl_hijab'];
    const IS_DEMO = ROOM_CODE === 'DEMO99';
    const AUTO_ADVANCE = IS_DEMO || @json((bool) ((($session->settings ?? [])['auto_advance'] ?? true)));
    const IS_DRIVER = IS_HOST || IS_DEMO; // Hanya host (atau demo lokal) yang menggerakkan alur soal

    function escapeHtml(text) {
      return String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function makeStudent(id, name, score) {
      return {
        id: id,
        name: name,
        score: score,
        answeredOption: null,
        color: AVATAR_COLORS[Math.abs(id) % AVATAR_COLORS.length],
        style: STYLES[Math.abs(id) % STYLES.length],
        isCelebrating: false
      };
    }

    // Mode demo: tampilkan kelas contoh agar podium tidak kosong.
    let students = IS_DEMO ? [
      PLAYER_NAME || "Andi Pratama", "Budi Santoso", "Citra Dewi", "Dimas Kusuma", "Eka Novita",
      "Fajar Ramadhan", "Gita Mayasari", "Hadi Wibowo", "Indah Pertiwi", "Joko Taruno"
    ].map((name, idx, arr) => makeStudent(idx + 1, name, (arr.length - idx) * 50)) : [];

    let currentQIdx = 0;
    let isQuestionActive = false;
    let previousTop5Ids = [];

    /* ============ Karakter siswa (SVG, viewBox 0 0 100 120) ============
       Urutan lapisan: rambut/hijab belakang -> badan & kerah -> leher -> telinga -> wajah
       -> mata/alis/hidung/mulut -> rambut depan -> kacamata. Hijab selalu di BELAKANG wajah. */
    const SKIN_TONES = ['#ffdcc2', '#f6c9a0', '#e8b384', '#d19a6a', '#b9784a'];
    const HAIR_TONES = ['#2b1608', '#1c1917', '#3b2314', '#0f0f10'];

    function shadeHex(hex, amt) {
      const n = parseInt(hex.slice(1), 16);
      const c = (v) => Math.max(0, Math.min(255, Math.round(v + (amt < 0 ? v * amt : (255 - v) * amt))));
      return '#' + [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((v) => c(v).toString(16).padStart(2, '0')).join('');
    }

    function studentAvatarSVG(style, color, opts) {
      opts = opts || {};
      const skin = opts.skin || SKIN_TONES[0];
      const skinSh = shadeHex(skin, -0.14);
      const hair = opts.hair || HAIR_TONES[0];
      const hairHi = shadeHex(hair, 0.35);
      const tie = color || '#ef4444';
      const tieDk = shadeHex(tie, -0.3);
      const mouthId = opts.mouthId ? ` id="${opts.mouthId}"` : '';
      const hijab = style === 'girl_hijab';
      const ex = hijab ? [42, 58] : [38, 62];

      // 1) Lapisan belakang kepala
      let back = '';
      if (style === 'girl_pigtails') {
        back = `
          <circle cx="15" cy="38" r="13.5" fill="${hair}"/>
          <circle cx="85" cy="38" r="13.5" fill="${hair}"/>
          <path d="M9 33 Q13 26 20 27" stroke="${hairHi}" stroke-width="2" stroke-linecap="round" fill="none" opacity=".55"/>
          <path d="M80 27 Q87 26 91 33" stroke="${hairHi}" stroke-width="2" stroke-linecap="round" fill="none" opacity=".55"/>`;
      }

      // 2) Badan: bahu, kerah, dasi (hijab: kain menjuntai)
      let body = `
        <path d="M5 120 C5 99 17 90 34 85 L50 92 L66 85 C83 90 95 99 95 120 Z" fill="#ffffff"/>
        <path d="M66 85 C83 90 95 99 95 120 L76 120 C76 104 73 94 66 85 Z" fill="#e2e8f0"/>
        <path d="M5 120 C5 99 17 90 34 85" stroke="#cbd5e1" stroke-width="1.2" fill="none"/>`;
      if (!hijab) {
        body += `
        <polygon points="34,85 50,96 38,104 27,92" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="66,85 50,96 62,104 73,92" fill="#eef2f7" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round"/>
        <polygon points="46,94 54,94 53,100 47,100" fill="${tie}"/>
        <polygon points="47,100 53,100 56,117 50,121 44,117" fill="${tie}"/>
        <polygon points="50,100 53,100 56,117 50,121" fill="${tieDk}" opacity=".55"/>
        <rect x="69" y="106" width="11" height="9" rx="1.5" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>
        <rect x="71" y="108.5" width="7" height="1.6" fill="#ef4444"/><rect x="71" y="111.5" width="7" height="1.6" fill="#94a3b8"/>`;
      } else {
        body += `
        <path d="M50 13 C27 13 17 33 18 52 C18 64 21 72 20 84 C19 95 27 105 39 109 L50 112 L61 109 C73 105 81 95 80 84 C79 72 82 64 82 52 C83 33 73 13 50 13 Z" fill="#059669"/>
        <path d="M62 14 C78 22 83 40 82 52 C82 64 79 72 80 84 C81 95 73 105 61 109 L50 112 C58 96 60 70 62 14 Z" fill="#047857" opacity=".55"/>
        <path d="M30 88 Q50 100 70 88" stroke="#047857" stroke-width="1.6" fill="none" opacity=".7"/>
        <path d="M28 98 Q50 108 72 98" stroke="#34d399" stroke-width="1.2" fill="none" opacity=".45"/>
        <circle cx="61" cy="94" r="3.2" fill="${tie}" stroke="#ffffff" stroke-width="1.2"/>`;
      }

      // 3) Leher + telinga (non-hijab)
      let neck = '';
      if (!hijab) {
        neck = `
        <rect x="43" y="68" width="14" height="22" rx="4" fill="${skin}"/>
        <path d="M43 76 Q50 84 57 76 L57 82 Q50 88 43 82 Z" fill="${skinSh}" opacity=".7"/>
        <circle cx="24.5" cy="52" r="5" fill="${skin}"/><circle cx="24.5" cy="52" r="2.2" fill="${skinSh}"/>
        <circle cx="75.5" cy="52" r="5" fill="${skin}"/><circle cx="75.5" cy="52" r="2.2" fill="${skinSh}"/>`;
      }

      // 4) Wajah
      const face = hijab
        ? `<ellipse cx="50" cy="49" rx="20.5" ry="24" fill="${skin}"/>
           <ellipse cx="50" cy="49" rx="20.5" ry="24" fill="none" stroke="#047857" stroke-width="2.6" opacity=".55"/>
           <path d="M30.5 36 Q50 24 69.5 36 L69.5 41 Q50 31 30.5 41 Z" fill="#059669"/>
           <path d="M30.5 36 Q50 24 69.5 36" stroke="#34d399" stroke-width="1.2" fill="none" opacity=".5"/>`
        : `<ellipse cx="50" cy="48" rx="25.5" ry="27.5" fill="${skin}"/>
           <path d="M30 66 Q50 80 70 66 Q66 76 50 77 Q34 76 30 66 Z" fill="${skinSh}" opacity=".35"/>`;

      // 5) Mata, alis, hidung, pipi, mulut
      const eyeY = hijab ? 50 : 50.5;
      const feat = `
        <circle cx="${ex[0] - 5}" cy="${eyeY + 9}" r="4.6" fill="#fb7185" opacity=".26"/>
        <circle cx="${ex[1] + 5}" cy="${eyeY + 9}" r="4.6" fill="#fb7185" opacity=".26"/>
        <ellipse cx="${ex[0]}" cy="${eyeY}" rx="5" ry="5.6" fill="#ffffff"/>
        <ellipse cx="${ex[1]}" cy="${eyeY}" rx="5" ry="5.6" fill="#ffffff"/>
        <circle cx="${ex[0] + 0.6}" cy="${eyeY + 0.8}" r="3.5" fill="#1f2937"/>
        <circle cx="${ex[1] + 0.6}" cy="${eyeY + 0.8}" r="3.5" fill="#1f2937"/>
        <circle cx="${ex[0] + 1.9}" cy="${eyeY - 0.7}" r="1.25" fill="#ffffff"/>
        <circle cx="${ex[1] + 1.9}" cy="${eyeY - 0.7}" r="1.25" fill="#ffffff"/>
        <path d="M${ex[0] - 5.5} ${eyeY - 8} Q${ex[0]} ${eyeY - 10.5} ${ex[0] + 5.5} ${eyeY - 8}" stroke="${hijab ? '#3b2314' : hair}" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M${ex[1] - 5.5} ${eyeY - 8} Q${ex[1]} ${eyeY - 10.5} ${ex[1] + 5.5} ${eyeY - 8}" stroke="${hijab ? '#3b2314' : hair}" stroke-width="2.3" stroke-linecap="round" fill="none"/>
        <path d="M50 ${eyeY + 6} Q52.6 ${eyeY + 10} 49.2 ${eyeY + 10.6}" stroke="${shadeHex(skin, -0.28)}" stroke-width="1.6" stroke-linecap="round" fill="none"/>
        <path${mouthId} d="${hijab ? 'M45 64 Q50 69 55 64' : 'M43 64.5 Q50 70.5 57 64.5'}" stroke="#9a3412" stroke-width="2.5" stroke-linecap="round" fill="none"/>`;

      // 6) Rambut depan + aksesori
      let front = '';
      if (style === 'boy_glasses') {
        front = `
          <path d="M24 47 C19 17 37 9 52 10 C70 10 83 22 77 47 C74 35 66 29 56 27.5 C44 30 32 31 24 47 Z" fill="${hair}"/>
          <path d="M34 20 Q47 14.5 62 18" stroke="${hairHi}" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".55"/>
          <rect x="28.5" y="43.5" width="19" height="14.5" rx="5" fill="#bae6fd" fill-opacity=".22" stroke="#1e293b" stroke-width="2.3"/>
          <rect x="52.5" y="43.5" width="19" height="14.5" rx="5" fill="#bae6fd" fill-opacity=".22" stroke="#1e293b" stroke-width="2.3"/>
          <path d="M47.5 49 Q50 47 52.5 49" stroke="#1e293b" stroke-width="2.2" fill="none"/>
          <path d="M28.5 48 L24 47 M71.5 48 L76 47" stroke="#1e293b" stroke-width="2" stroke-linecap="round"/>
          <path d="M31 46 L36 46" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity=".7"/>`;
      } else if (style === 'boy_short') {
        front = `
          <path d="M24 47 C18 14 82 14 76 47 C72 37 64 31 50 31 C36 31 28 37 24 47 Z" fill="${hair}"/>
          <path d="M34 28 Q48 22.5 64 28" stroke="${hairHi}" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".55"/>`;
      } else if (style === 'boy_headband') {
        front = `
          <path d="M24 44 C19 14 81 14 76 44 C72 35 64 31 50 31 C36 31 28 35 24 44 Z" fill="${hair}"/>
          <path d="M24 37 Q50 27 76 37 L76 45 Q50 35 24 45 Z" fill="${tie}" stroke="${tieDk}" stroke-width="1.3" stroke-linejoin="round"/>
          <path d="M28 36 Q50 28 72 36" stroke="#ffffff" stroke-width="1.4" fill="none" opacity=".45"/>`;
      } else if (style === 'girl_pigtails') {
        front = `
          <circle cx="21" cy="46" r="4.8" fill="${tie}" stroke="${tieDk}" stroke-width="1.2"/>
          <circle cx="79" cy="46" r="4.8" fill="${tie}" stroke="${tieDk}" stroke-width="1.2"/>
          <path d="M24 48 C19 13 81 13 76 48 C71 36 63 30 50 31 C37 30 29 36 24 48 Z" fill="${hair}"/>
          <path d="M34 27 Q48 21.5 64 27" stroke="${hairHi}" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".55"/>
          <path d="M42 31 Q50 38 58 31" stroke="${hair}" stroke-width="5" stroke-linecap="round" fill="none"/>`;
      }
      return back + body + neck + face + feat + front;
    }

    function generateStudentSVG(student) {
      const style = student.style || 'boy_glasses';
      const color = student.color || '#ef4444';
      const skin = SKIN_TONES[student.id % SKIN_TONES.length];
      const hair = HAIR_TONES[(student.id * 3) % HAIR_TONES.length];
      return `
        <div class="relative flex flex-col items-center">
          <svg class="w-14 h-18 sm:w-16 sm:h-20 drop-shadow-xl" viewBox="0 0 100 120" fill="none">
            ${studentAvatarSVG(style, color, { skin, hair })}
          </svg>
          <div id="check-${student.id}" class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-emerald-500 border border-white text-[9px] font-black items-center justify-center text-white ${student.answeredOption !== null ? 'flex' : 'hidden'}">✓</div>
        </div>
      `;
    }

    function updateStagePodiums() {
      if (!IS_HOST) return;
      const sorted = [...students].sort((a, b) => b.score - a.score || a.id - b.id);
      const top5 = sorted.slice(0, 5);
      const top5Ids = top5.map(s => s.id);
      const newlyPromoted = top5Ids.filter(id => !previousTop5Ids.includes(id) && previousTop5Ids.length > 0);

      // Render 5 Podium Utama (slot kosong dibersihkan jika peserta < 5)
      for (let rankIdx = 0; rankIdx < 5; rankIdx++) {
        const student = top5[rankIdx];
        const avatarBox = document.getElementById(`avatarContainer-${rankIdx}`);
        const nameEl = document.getElementById(`podiumName-${rankIdx}`);
        const scoreEl = document.getElementById(`podiumScore-${rankIdx}`);

        if (!student) {
          if (nameEl) nameEl.textContent = '—';
          if (scoreEl) scoreEl.textContent = '';
          if (avatarBox) avatarBox.innerHTML = '';
          continue;
        }

        if (nameEl) nameEl.textContent = student.name;
        if (scoreEl) scoreEl.textContent = `${student.score} Poin`;
        if (avatarBox) {
          avatarBox.innerHTML = generateStudentSVG(student);
          avatarBox.className = `student-stage-avatar flex flex-col items-center mb-[-4px] ${student.isCelebrating ? 'celebrating' : ''}`;
          if (newlyPromoted.includes(student.id)) {
            avatarBox.classList.add('stage-promoted');
            sound.playStagePromotion();
          }
        }
      }

      // Render Hall of Fame (Peringkat 6+)
      const hallContainer = document.getElementById('hallOfFameGrid');
      if (hallContainer) {
        hallContainer.innerHTML = '';
        sorted.slice(5).forEach((student, idx) => {
          const chip = document.createElement('div');
          chip.className = 'flex items-center gap-1.5 px-2 py-1 rounded-lg border bg-slate-900 border-slate-800 text-left transition';
          chip.innerHTML = `
            <span class="text-[9px] font-black text-slate-400 font-fun">#${idx + 6}</span>
            <div class="w-4 h-4 rounded-full flex items-center justify-center text-[8px] font-black text-white shrink-0" style="background-color: ${student.color}">
              ${escapeHtml(student.name.charAt(0))}
            </div>
            <span class="text-[10px] font-bold text-slate-200 truncate max-w-[65px]">${escapeHtml(student.name)}</span>
            <span class="text-[9px] font-bold text-amber-300 ml-auto">${student.score}</span>
          `;
          hallContainer.appendChild(chip);
        });
      }

      previousTop5Ids = top5Ids;
    }

    /* ==========================================================================
       SINKRONISASI SERVER-AUTHORITATIVE
       Server memegang nomor soal, fase & deadline. Semua layar hanya me-render state.
       ========================================================================== */
    const studentAnswers = [];
    let currentState = null;
    let renderedQuestionKey = null;
    let revealedKey = null;
    let finishedShown = false;
    let autoRevealSentFor = null;
    let autoNextSentFor = null;
    let lastTimerShown = null;
    let submitting = false;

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

    function syncStudentsFromState(state) {
      if (!IS_HOST || IS_DEMO || !Array.isArray(state.participants)) return;
      const revealed = state.phase === 'revealed' || state.phase === 'finished';
      students = state.participants.map(p => {
        const s = makeStudent(p.id, p.name, p.score);
        // Skor soal aktif belum ditampilkan sebelum jawaban dibuka (agar tidak membocorkan siapa yang benar)
        if (!revealed && p.is_correct) s.score = Math.max(0, p.score - 100);
        s.answeredOption = p.answered ? p.option_index : null;
        s.isCelebrating = revealed && p.is_correct === true && state.phase === 'revealed';
        return s;
      });
    }

    function applyState(state) {
      if (!state) return;
      if (IS_HOST && window.qmAnswerStatus) window.qmAnswerStatus.render(state);
      currentState = state;
      syncStudentsFromState(state);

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
        return;
      }

      const key = questionKey(state);
      if (key !== renderedQuestionKey) {
        renderedQuestionKey = key;
        revealedKey = null;
        lastTimerShown = null;
        renderQuestion(state.index);
      }

      currentQIdx = state.index;
      isQuestionActive = state.phase === 'question' && remainingSeconds(state) > 0;

      if (IS_HOST) {
        const hostBadge = document.getElementById('hostAnsweredBadge');
        if (hostBadge) hostBadge.textContent = IS_DEMO ? `${state.answered_count || 0} Murid` : `${state.answered_count || 0} / ${state.total_participants || 0} Murid`;
        if (state.phase !== 'revealed') updateStagePodiums();
      } else {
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

    /** Host/demo: buka jawaban saat waktu habis / semua menjawab, lalu lanjut otomatis. */
    function driveFlow(state) {
      if (!IS_DRIVER || !state) return;
      const key = questionKey(state);

      if (state.phase === 'question' || state.phase === 'locked') {
        const allAnswered = !IS_DEMO
          ? (state.total_participants > 0 && state.answered_count >= state.total_participants)
          : (state.answered_count >= 1 && !IS_HOST);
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
        updateStagePodiums();
      } else {
        const playerText = document.getElementById('playerQuestionText');
        if (playerText) playerText.textContent = '⏳ Menunggu guru memulai soal...';
        document.querySelectorAll('#playerButtonsGrid button').forEach(b => { b.disabled = true; b.classList.add('opacity-40'); });
      }
    }

    function renderQuestion(index) {
      const q = QUIZ_LIST[index];
      if (!q) return;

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
        students.forEach(s => { s.isCelebrating = false; });
        updateStagePodiums();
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
        b.classList.remove('opacity-40', 'scale-95', 'ring-4', 'ring-emerald-400');
      });

      const stageStatus = document.getElementById('playerStageStatus');
      if (stageStatus) stageStatus.textContent = `Soal ${index + 1} dari ${QUIZ_LIST.length}`;
    }

    /** Pulihkan status "sudah menjawab" dari server (aman saat refresh / ganti tab). */
    function renderPlayerAnswer(state) {
      const mine = state.me && state.me.answer;
      if (!mine || mine.option_index === null || mine.option_index === undefined) return;
      showChosenOption(state.index, mine.option_index);
    }

    function showChosenOption(index, optionIndex) {
      const q = QUIZ_LIST[index] || { options: [] };
      const lockedBanner = document.getElementById('playerLockedBanner');
      const chosenText = document.getElementById('playerChosenOption');
      if (lockedBanner) lockedBanner.classList.remove('hidden');
      if (chosenText) chosenText.textContent = `Pilihan Anda: ${String.fromCharCode(65 + optionIndex)}. ${q.options[optionIndex] || '-'}`;

      document.querySelectorAll('#playerButtonsGrid button').forEach((b, idx) => {
        b.disabled = true;
        if (idx !== optionIndex) b.classList.add('opacity-40', 'scale-95');
        else b.classList.add('ring-4', 'ring-emerald-400');
      });
    }

    function lockPlayerButtons(message) {
      if (IS_HOST) return;
      const alreadyChosen = currentState && currentState.me && currentState.me.answer;
      document.querySelectorAll('#playerButtonsGrid button').forEach(b => {
        b.disabled = true;
        if (!alreadyChosen) b.classList.add('opacity-40');
      });
      const stageStatus = document.getElementById('playerStageStatus');
      if (stageStatus && message && !alreadyChosen) stageStatus.textContent = message;
    }

    function handleStudentSelectOption(optionIndex) {
      const state = currentState;
      if (IS_HOST || submitting || !state || state.phase !== 'question' || remainingSeconds(state) <= 0) return;
      if (state.me && state.me.answer) return;

      sound.init();
      sound.playLock();
      submitting = true;
      const index = state.index;
      showChosenOption(index, optionIndex);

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
          if (data.sudden_death && data.sudden_death.is_active && data.sudden_death.status === 'active') {
            const stageStatus = document.getElementById('playerStageStatus');
            if (stageStatus) stageStatus.textContent = '⚡ SUDDEN DEATH AKTIF! Duel 1 Soal Penentu!';
          }
        } else {
          // Ditolak server (soal sudah ganti / waktu habis): tampilkan alasan, layar ikut state server.
          const chosenText = document.getElementById('playerChosenOption');
          if (chosenText) chosenText.textContent = `⚠️ ${data.message || 'Jawaban tidak terkirim.'}`;
          if (data.message && /koneksi/i.test(data.message)) {
            // Koneksi gagal: izinkan memilih ulang selama soal masih aktif
            renderedQuestionKey = null;
            sync.refresh();
          }
        }
      });
    }

    function renderReveal(state) {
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

        if (IS_DEMO) {
          // Demo: simulasi beberapa siswa menjawab benar
          students.forEach(s => {
            s.isCelebrating = Math.random() > 0.5;
            if (s.isCelebrating) s.score += 100;
          });
        }
        updateStagePodiums();

        const someoneCorrect = students.some(s => s.isCelebrating);
        const p1 = document.getElementById('podiumSlot-0');
        const hostEl = document.getElementById('hostSection');
        if (someoneCorrect && p1 && hostEl && fwCanvas) {
          const hostRect = hostEl.getBoundingClientRect();
          const rect = p1.getBoundingClientRect();
          launchFireworksAt(rect.left - hostRect.left + rect.width / 2, rect.top - hostRect.top + 20);
        }
        if (someoneCorrect) sound.playCheer();
        else sound.playBuzzer();
        return;
      }

      // Layar murid: hanya hasil pribadi. Kunci & pembahasan lengkap ada di layar guru dan di akhir kuis.
      lockPlayerButtons(null);
      const mine = state.me && state.me.answer;
      const resultBanner = document.getElementById('playerResultBanner');
      const titleEl = document.getElementById('playerResultTitle');
      const subtitleEl = document.getElementById('playerResultSubtitle');
      const expEl = document.getElementById('playerResultExplanation');
      const rankLabel = document.getElementById('playerRankText');

      let tone = 'slate';
      let title = '⏰ TIDAK MENJAWAB';
      if (mine && mine.is_correct === true) { tone = 'emerald'; title = '✅ JAWABANMU BENAR! (+100 XP)'; sound.playCheer(); }
      else if (mine) { tone = 'rose'; title = '❌ JAWABANMU BELUM TEPAT (+0 XP)'; sound.playBuzzer(); }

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
      if (rankLabel && state.me && state.me.rank) {
        rankLabel.innerHTML = `Peringkat: <span class="text-emerald-400 font-black">Global #${state.me.rank}</span> • ${state.me.score} XP`;
      }
    }

    function renderFinished(state) {
      setTimerText(0);
      if (IS_HOST) {
        const hostCounter = document.getElementById('hostQuestionCounter');
        if (hostCounter) hostCounter.textContent = `🎉 Seluruh Soal Telah Selesai!`;
        updateStagePodiums();
        return;
      }
      if (finishedShown) return;
      finishedShown = true;
      showStudentEndGame(state);
    }

    function showStudentEndGame(state) {
      if (typeof window.showStudentEvaluationModal !== 'function') return;

      // Data resmi dari server (termasuk kunci & pembahasan); demo memakai catatan lokal.
      const answers = (state && Array.isArray(state.review))
        ? state.review
        : QUIZ_LIST.map((q, idx) => studentAnswers[idx] ? Object.assign({}, studentAnswers[idx], {
            correctKey: q.options[q.answer] || '',
            explanation: q.explanation || ''
          }) : null).filter(Boolean);

      const correctCount = answers.filter(a => a.isCorrect).length;
      const me = (state && state.me) || {};

      window.showStudentEvaluationModal({
        studentName: PLAYER_NAME,
        score: typeof me.score === 'number' ? me.score : correctCount * 100,
        totalQuestions: QUIZ_LIST.length,
        correctCount: correctCount,
        rank: me.rank || 1,
        totalStudents: (state && state.total_participants) || 1,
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
      const key = questionKey(currentState);
      autoNextSentFor = key; // cegah auto-next dobel untuk soal yang sama
      hostControl('next_question', { questionIndex: Math.max(0, currentState.index + 1) });
    });

    const soundToggleBtn = document.getElementById('soundToggleBtn');
    if (soundToggleBtn) soundToggleBtn.addEventListener('click', () => {
      const isMuted = sound.toggleMute();
      soundToggleBtn.textContent = isMuted ? '🔇' : '🔊';
    });

    window.addEventListener('load', () => {
      resizeFireworks();
      if (IS_HOST) updateStagePodiums();
    });
    sync.start();
  </script>
  <!-- Student Evaluation & Selesai Modal -->
  @include('partials.game.student-evaluation-modal')
</body>
</html>

