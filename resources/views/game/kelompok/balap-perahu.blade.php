@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Balap Perahu Beregu - Regatta Kuis';
    $currentUser = auth()->user();
    $pName = $playerName ?? ($currentUser->name ?? (session('student_name') ?? 'Pemain Murid'));
    $playerTeamId = (int) request('team', ($player->team ?? session('player_team') ?? 2));
    if ($playerTeamId < 1 || $playerTeamId > 4) $playerTeamId = 2;
    $isHostUser = (isset($room) && $currentUser && ($currentUser->id === ($room->teacher_id ?? $room->user_id ?? 0))) || ($currentUser && in_array($currentUser->role ?? '', ['guru', 'admin'])) || request('host') === '1' || (!empty($isHost) && $isHost === true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🚣 Balap Perahu Beregu - {{ $roomTitle }} - PIN #{{ $roomCode }} | QuizMaster</title>
    @include('partials.prevent-back-cache')
    @include('partials.broadcasting-config')
    @vite(['resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">

    <!-- Tailwind CSS CDN Fallback & Lucide -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Canvas Confetti CDN -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    <!-- Google Fonts: Fredoka, Inter, Press Start 2P -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Inter:wght@500;600;700;800&family=Press+Start+2P&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            user-select: none;
            -webkit-user-select: none;
        }
        body, html {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background-color: #0f172a;
            font-family: 'Inter', sans-serif;
        }
        canvas {
            image-rendering: pixelated;
            image-rendering: crisp-edges;
            display: block;
        }
        .pixel-font {
            font-family: 'Press Start 2P', monospace;
        }
        .title-font {
            font-family: 'Fredoka', sans-serif;
        }
        .hud-card {
            background: rgba(30, 37, 52, 0.94);
            border: 2px solid rgba(82, 95, 122, 0.75);
            box-shadow: 0 12px 28px -6px rgba(0, 0, 0, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(10px);
        }
        .lane-badge-active {
            background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);
            box-shadow: 0 0 14px rgba(59, 130, 246, 0.85), inset 0 1px 1px rgba(255, 255, 255, 0.45);
            border-color: #93c5fd !important;
            color: #ffffff !important;
        }
        .emoji-btn {
            transition: transform 0.15s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.15s;
        }
        .emoji-btn:hover {
            transform: scale(1.16) translateY(-3px);
        }
        .emoji-btn:active {
            transform: scale(0.92);
        }
        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 0 0 0 rgba(250, 204, 21, 0.55); }
            50% { box-shadow: 0 0 22px 4px rgba(250, 204, 21, 0.85); }
        }
        .turbo-glow {
            animation: pulseGlow 1.3s infinite;
        }
    </style>
</head>
<body class="relative w-screen h-screen overflow-hidden select-none bg-slate-950 text-slate-100" style="background-color: #0b1220; color: #f8fafc;">

    <!-- Modal Kustomisasi Tim & Karakter -->
    <div id="lobbyModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 backdrop-blur-md p-4 overflow-y-auto">
        <div class="hud-card w-full max-w-4xl rounded-3xl p-6 md:p-8 text-white border-2 border-slate-600/80 shadow-2xl my-auto">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 border-b border-slate-700/80 pb-4 mb-5">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/40 text-blue-300 text-xs font-bold mb-2">
                        <span>🚣 REAL-TIME MULTIPLAYER BOAT RACE</span>
                        <span>•</span>
                        <span>PIN #{{ $roomCode }}</span>
                    </div>
                    <h1 class="title-font text-2xl md:text-3xl font-bold text-white tracking-wide">
                        Kustomisasi Tim Perahu & Karakter
                    </h1>
                    <p class="text-slate-300 text-sm mt-1">
                        Pilih perahu naga berukir dan model karakter pixel-art sebelum memacu dayungan menuju garis Finish 1.000m!
                    </p>
                </div>
                <button id="closeLobbyTopBtn" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-600 text-slate-200 text-xs font-bold">
                    ✕ Tutup
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Nama Pendayung (Murid)</label>
                    <input id="playerNameInput" type="text" value="{{ $pName }}" maxlength="18"
                        class="w-full px-4 py-3 rounded-xl bg-slate-900/90 border border-slate-600 text-white font-semibold focus:outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-500/30"
                        placeholder="Masukkan nama panggilanmu...">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Kode Sesi Kelas</label>
                    <input id="roomCodeInput" type="text" value="{{ $roomCode }}" maxlength="10" readonly
                        class="w-full px-4 py-3 rounded-xl bg-slate-900/90 border border-slate-600 text-amber-300 font-mono font-bold focus:outline-none focus:border-amber-400">
                </div>
            </div>

            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-2.5">
                1. Pilih Tim Perahu Naga / Bajak Laut (Lengkap dengan Pratinjau Visual Perahu)
            </label>
            <div id="teamSelectGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-5"></div>

            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-2.5">
                2. Pilih Model Karakter Pixel-Art (Gaya Referensi + Atribut Pendayung)
            </label>
            <div id="charSelectGrid" class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6"></div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-3 border-t border-slate-700/80">
                <div class="text-xs text-slate-400 flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-600 text-amber-300 font-bold">🎯 Jawab Benar = Semburan Naga Turbo (+100m)</span>
                    <span>•</span>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-600 text-emerald-300 font-bold">🏁 Selesai Soal = Garis Finish!</span>
                </div>
                <button id="startRaceBtn"
                    class="w-full sm:w-auto px-8 py-3.5 rounded-2xl bg-gradient-to-r from-blue-500 via-indigo-600 to-blue-600 hover:from-blue-400 hover:to-indigo-500 text-white font-extrabold text-base shadow-xl shadow-blue-600/40 border border-blue-300/40 transition transform active:scale-95 flex items-center justify-center gap-2">
                    <span>🚣 Terapkan & Lanjut Balap!</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Main Game Canvas -->
    <canvas id="raceCanvas" class="w-full h-full"></canvas>

    <!-- Top HUD Navigation & Status Bar -->
    <div class="fixed top-3 left-3 right-3 z-20 flex flex-wrap items-start justify-between gap-2.5 pointer-events-none">
        <div class="flex flex-wrap items-center gap-2.5 pointer-events-auto">
            <!-- Profile Card -->
            <div class="hud-card rounded-2xl px-3.5 py-2.5 flex items-center gap-3 min-w-[195px] shadow-xl">
                <div class="relative w-12 h-12 rounded-2xl bg-[#6366f1] border-2 border-white/90 flex items-center justify-center shrink-0 overflow-hidden shadow-inner">
                    <canvas id="hudAvatarCanvas" width="44" height="44" class="w-11 h-11"></canvas>
                </div>
                <div class="leading-tight">
                    <div id="hudPlayerName" class="font-extrabold text-white text-sm md:text-base tracking-tight truncate max-w-[130px]">
                        {{ $pName }}
                    </div>
                    <div class="text-xs text-slate-300 font-medium flex items-center gap-1 mt-0.5">
                        <span id="hudRoomCode">PIN: {{ $roomCode }}</span>
                        <span>•</span>
                        <span id="hudScoreText" class="text-amber-300 font-bold">0 Poin</span>
                    </div>
                    <div class="text-[11px] text-slate-300 flex items-center gap-1.5 mt-0.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 inline-block shadow-[0_0_6px_#34d399]"></span>
                        <span class="truncate max-w-[120px]">{{ $roomTitle }}</span>
                    </div>
                </div>
            </div>

            <!-- Pos Kuis / Lane Switcher Bar -->
            <div class="hud-card rounded-2xl px-3.5 py-2.5 flex items-center gap-2.5 shadow-xl">
                <div class="text-[10px] font-extrabold uppercase leading-tight text-slate-300 tracking-wider pr-1">
                    POS<br>KUIS
                </div>
                <div id="laneSwitcherContainer" class="flex items-center gap-1.5"></div>
            </div>

            <!-- Distance, Speed & VFX Status Pill -->
            <div class="hud-card rounded-2xl px-3.5 py-2 hidden xl:flex items-center gap-3 text-white shadow-xl">
                <div class="text-center px-2 border-r border-slate-700">
                    <div class="text-[10px] uppercase font-bold text-slate-400">Jarak Tim</div>
                    <div id="hudDistanceText" class="text-sm font-extrabold text-sky-300 font-mono">0m / 1000m</div>
                </div>
                <div class="text-center px-2 border-r border-slate-700">
                    <div class="text-[10px] uppercase font-bold text-slate-400">Kecepatan</div>
                    <div id="hudKnotsText" class="text-sm font-extrabold text-emerald-300 font-mono">0.0 Knot</div>
                </div>
                <div class="flex items-center gap-1.5 pl-1">
                    <span class="text-lg">🔥</span>
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400">Status Perahu</div>
                        <div id="hudComboText" class="text-xs font-extrabold text-amber-300">Siap Meluncur</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 pointer-events-auto ml-auto @if(!empty($isHostUser)) mr-0 lg:mr-[370px] @endif">
            <button id="triggerDragonVfxBtn"
                class="hud-card hover:bg-amber-500/30 active:scale-95 transition rounded-2xl px-3.5 py-2.5 text-amber-200 flex items-center gap-1.5 text-xs font-extrabold border-2 border-amber-400 bg-amber-500/20 turbo-glow"
                title="Pemicu Efek Semburan Naga, Gelombang Kejut & Kembang Api!">
                <span>🐉</span>
                <span>Efek Turbo Naga!</span>
            </button>

            <button id="toggleQuizPanelBtn"
                class="hud-card hover:bg-slate-800/95 active:scale-95 transition rounded-2xl px-3.5 py-2.5 text-white flex items-center gap-2 text-xs font-extrabold border border-sky-400/60 bg-sky-500/10">
                <span>❓</span>
                <span id="toggleQuizPanelLabel">Sembunyikan Soal</span>
            </button>

            <button id="openStandingsBtn"
                class="hud-card hover:bg-slate-800/95 active:scale-95 transition rounded-2xl px-3.5 py-2.5 text-white flex items-center gap-2 text-xs font-bold border border-slate-600">
                <span>🏆</span>
                <span class="hidden sm:inline">Klasemen</span>
            </button>

            <button id="openLobbyBtn" title="Ganti Perahu / Karakter"
                class="hud-card hover:bg-slate-800/95 active:scale-95 transition rounded-2xl px-3 py-2.5 text-white text-xs font-bold border border-slate-600 flex items-center gap-1.5">
                <span>🚣</span>
                <span class="hidden md:inline">Ganti Tim</span>
            </button>
        </div>
    </div>

    <!-- Floating Quiz Console Bar -->
    <div id="quizConsoleWrapper" class="fixed bottom-16 md:bottom-4 left-1/2 -translate-x-1/2 z-20 w-[95%] max-w-2xl pointer-events-auto transition-all duration-300">
        <div class="hud-card rounded-3xl p-3.5 md:p-4 text-white border-2 border-blue-400/50 shadow-2xl">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-700/80">
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="quizNumberBadge" class="px-2.5 py-1 rounded-xl bg-blue-600 text-white font-extrabold text-xs shadow">
                        POS DAYUNG #1
                    </span>
                    <span id="quizTurnBadge" class="px-2.5 py-1 rounded-xl bg-emerald-500 text-white font-extrabold text-xs shadow uppercase tracking-wide">
                        🎯 GILIRAN KAMU
                    </span>
                    <span id="relayStatusBadge" class="text-xs font-bold text-amber-300 flex items-center gap-1">
                        <span>⚡ Jawab Benar = Semburan Naga Turbo (+100m)</span>
                    </span>
                </div>

                <div class="flex items-center gap-2.5 ml-auto">
                    <div class="flex flex-col items-end">
                        <div class="text-[10px] uppercase font-bold text-slate-400 flex items-center gap-1.5">
                            <span>🏁 Etape:</span>
                            <span id="quizEtapeLabel" class="text-sky-300 font-extrabold font-mono">Pos 1 / 10</span>
                        </div>
                        <div class="w-24 sm:w-32 h-2 rounded-full bg-slate-900 border border-slate-700 overflow-hidden relative mt-0.5">
                            <div id="quizProgressBar" class="h-full bg-gradient-to-r from-sky-400 via-amber-400 to-emerald-400 transition-all duration-300 rounded-full" style="width: 0%;"></div>
                        </div>
                    </div>
                    <div id="quizEtapeBadge" class="px-2.5 py-1 rounded-xl bg-slate-800/90 border border-amber-400/40 text-amber-300 font-extrabold text-xs flex items-center gap-1 shadow-inner">
                        <span id="quizEtapePercent">0%</span>
                    </div>
                </div>
            </div>

            <div id="raceQuestionText" class="text-xs sm:text-sm md:text-base font-bold text-white leading-snug mb-2.5 bg-slate-900/85 px-3.5 py-2.5 rounded-2xl border border-slate-700/90">
                Memuat soal estafet perahu...
            </div>

            <div id="raceOptionsGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-2"></div>

            <div id="raceQuizFeedback" class="hidden mt-2.5 py-1.5 px-3 rounded-xl text-xs font-extrabold text-center"></div>
        </div>
    </div>

    <!-- Floating Emoji Reaction Bar -->
    <div class="fixed bottom-3 left-3 z-20 hud-card rounded-2xl px-2.5 py-1.5 flex items-center gap-2 shadow-2xl">
        <button data-emoji="😀" class="emoji-btn w-9 h-9 md:w-10 md:h-10 rounded-xl bg-slate-800/90 hover:bg-slate-700 border border-slate-600/80 flex items-center justify-center text-lg md:text-xl shadow" title="Senyum">
            😀
        </button>
        <button data-emoji="💡" class="emoji-btn w-9 h-9 md:w-10 md:h-10 rounded-xl bg-slate-800/90 hover:bg-slate-700 border border-slate-600/80 flex items-center justify-center text-lg md:text-xl shadow" title="Ide Cepat!">
            💡
        </button>
        <button data-emoji="⭐" class="emoji-btn w-9 h-9 md:w-10 md:h-10 rounded-xl bg-slate-800/90 hover:bg-slate-700 border border-slate-600/80 flex items-center justify-center text-lg md:text-xl shadow" title="Bintang">
            ⭐
        </button>
        <button data-emoji="🎉" class="emoji-btn w-9 h-9 md:w-10 md:h-10 rounded-xl bg-slate-800/90 hover:bg-slate-700 border border-slate-600/80 flex items-center justify-center text-lg md:text-xl shadow" title="Rayakan!">
            🎉
        </button>
        <button data-emoji="❤️" class="emoji-btn w-9 h-9 md:w-10 md:h-10 rounded-xl bg-slate-800/90 hover:bg-slate-700 border border-slate-600/80 flex items-center justify-center text-lg md:text-xl shadow" title="Semangat Tim!">
            ❤️
        </button>
    </div>

    <!-- Real-time Minimap -->
    <div class="fixed bottom-3 right-3 z-20 w-44 md:w-52 rounded-2xl overflow-hidden border-2 border-slate-500/80 shadow-2xl bg-[#3c4453]">
        <div class="bg-[#b91c1c] px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-white flex items-center justify-between">
            <span>PETA LINTASAN</span>
            <span id="minimapLeadText" class="font-mono text-[9px] text-amber-200">1000M</span>
        </div>
        <div class="h-2 bg-[#e7cba9] border-b border-slate-600/50"></div>
        <div class="p-2 flex items-center justify-center bg-[#4b5563]">
            <canvas id="minimapCanvas" width="188" height="84" class="w-full h-20 rounded-lg border border-slate-600/70"></canvas>
        </div>
    </div>

    <!-- Modal Klasemen & Hasil Akhir -->
    <div id="standingsModal" class="fixed inset-0 z-40 hidden items-center justify-center bg-slate-950/85 backdrop-blur-sm p-4">
        <div class="hud-card w-full max-w-2xl rounded-3xl p-6 text-white border-2 border-amber-400/50 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-700 pb-3 mb-4">
                <div>
                    <div class="text-xs font-extrabold uppercase tracking-wider text-amber-300" id="standingsSubtitle">
                        PAPAN SKOR REAL-TIME • PIN #{{ $roomCode }}
                    </div>
                    <h2 class="title-font text-2xl font-bold text-white flex items-center gap-2 mt-0.5" id="standingsTitle">
                        🏆 Klasemen Balap Perahu Beregu
                    </h2>
                </div>
                <button id="closeStandingsBtn" class="w-9 h-9 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold">✕</button>
            </div>

            <div id="standingsList" class="space-y-3 max-h-60 overflow-y-auto pr-1 mb-3"></div>

            <!-- Review Pembahasan & Kunci Jawaban Lengkap (Di Akhir Game) -->
            <div id="standingsReviewWrap" class="hidden w-full text-left space-y-2 mb-4 border-t border-slate-700 pt-3">
                <div class="flex items-center justify-between border-b border-white/10 pb-1.5">
                    <span class="text-xs font-black text-amber-300 uppercase tracking-wider flex items-center gap-1.5">
                        <span>📖</span>
                        <span>Pembahasan & Kunci Jawaban Lengkap</span>
                    </span>
                    <span class="text-[10px] font-bold text-slate-400" id="standingsReviewCount">0 Soal</span>
                </div>
                <div id="standingsReviewList" class="space-y-2 max-h-44 overflow-y-auto pr-1 text-xs"></div>
            </div>

            <div class="flex items-center justify-between gap-3 pt-3 border-t border-slate-700">
                <div class="text-xs text-slate-400">
                    Tip: Jawab benar pada pos kuis untuk memicu <span class="text-amber-300 font-bold">🐉 Efek Semburan Api Naga</span>!
                </div>
                <button id="restartRaceBtn"
                    class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-400 hover:to-teal-500 text-white font-extrabold text-xs shadow-lg transition active:scale-95">
                    🔄 Mulai Ronde Baru
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Notification Banner -->
    <div id="toastBanner" class="fixed top-20 left-1/2 -translate-x-1/2 z-30 pointer-events-none opacity-0 transition-all duration-300 transform -translate-y-2">
        <div class="hud-card px-5 py-2 rounded-2xl border border-amber-400/60 text-white font-bold text-xs md:text-sm shadow-2xl flex items-center gap-2">
            <span id="toastIcon">🚣</span>
            <span id="toastText">Pesan regatta</span>
        </div>
    </div>

    <!-- Student Evaluation Modal & Session Closed Alert -->
    @include('partials.game.student-evaluation-modal')

    <!-- Host Leaderboard Controls -->
    @include('game.partials.host-game-controls')

    <script>
        /* ================= 1. PURE WEB AUDIO SYNTHESIZER ================= */
        const SoundFX = {
            ctx: null,
            init() {
                if (!this.ctx) {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (AudioCtx) this.ctx = new AudioCtx();
                }
            },
            playTone(freq, type = 'sine', duration = 0.12, vol = 0.12) {
                try {
                    this.init();
                    if (!this.ctx) return;
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    osc.type = type;
                    osc.frequency.setValueAtTime(freq, this.ctx.currentTime);
                    gain.gain.setValueAtTime(vol, this.ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + duration);
                    osc.connect(gain);
                    gain.connect(this.ctx.destination);
                    osc.start();
                    osc.stop(this.ctx.currentTime + duration);
                } catch (e) {}
            },
            playSplash() {
                this.playTone(180, 'triangle', 0.15, 0.16);
                setTimeout(() => this.playTone(130, 'sine', 0.18, 0.12), 40);
            },
            playDragonRoar() {
                this.playTone(95, 'sawtooth', 0.45, 0.25);
                setTimeout(() => this.playTone(140, 'sawtooth', 0.35, 0.2), 80);
                setTimeout(() => this.playTone(280, 'triangle', 0.25, 0.18), 160);
            },
            playCorrectBoost() {
                this.playTone(523.25, 'sine', 0.1, 0.15); // C5
                setTimeout(() => this.playTone(659.25, 'sine', 0.12, 0.15), 80); // E5
                setTimeout(() => this.playTone(783.99, 'sine', 0.22, 0.18), 160); // G5
            },
            playError() {
                this.playTone(220, 'sawtooth', 0.22, 0.15);
                setTimeout(() => this.playTone(164.81, 'sawtooth', 0.25, 0.15), 110);
            },
            playEmoji() {
                this.playTone(680, 'sine', 0.08, 0.1);
                setTimeout(() => this.playTone(920, 'triangle', 0.12, 0.1), 60);
            }
        };

        /* ================= 2. KONFIGURASI KARAKTER & TIM PERAHU ================= */
        const CREW_AVATARS = [
            {
                id: 'jack',
                name: 'Model Klasik SMP',
                role: 'Pendayung Utama',
                skin: '#9c623e',
                hair: '#422818',
                shirt: '#2563eb',
                collar: '#facc15',
                hatType: 'none',
                hatColor: '#2563eb'
            },
            {
                id: 'ruby',
                name: 'Kapten Haluan Ruby',
                role: 'Pengatur Ritme',
                skin: '#9c623e',
                hair: '#3b2214',
                shirt: '#dc2626',
                collar: '#facc15',
                hatType: 'bandana',
                hatColor: '#ef4444'
            },
            {
                id: 'barnaby',
                name: 'Penabuh Genderang',
                role: 'Komando Naga',
                skin: '#8d5534',
                hair: '#29170e',
                shirt: '#0284c7',
                collar: '#fde047',
                hatType: 'tricorn',
                hatColor: '#1e293b'
            },
            {
                id: 'marina',
                name: 'Navigator Marina',
                role: 'Ahli Angin Layar',
                skin: '#a96e46',
                hair: '#3b2214',
                shirt: '#0d9488',
                collar: '#fde047',
                hatType: 'bandana',
                hatColor: '#10b981'
            }
        ];

        const TEAM_BOATS_CONFIG = [
            {
                id: 1,
                name: 'Garuda Merah',
                motto: 'Cepat & Membara',
                hullPrimary: '#b91c1c',
                hullSecondary: '#7f1d1d',
                trimGold: '#facc15',
                woodDeck: '#92400e',
                sailColor: '#ef4444',
                badgeColor: '#ef4444',
                crewNames: ['Raka_Kapten', 'Dinda_Dayung', 'Fajar_07', 'Sinta_Merah']
            },
            {
                id: 2,
                name: 'Samudra Biru',
                motto: 'Tim Utama Kelas',
                hullPrimary: '#1d4ed8',
                hullSecondary: '#1e3a8a',
                trimGold: '#facc15',
                woodDeck: '#78350f',
                sailColor: '#3b82f6',
                badgeColor: '#3b82f6',
                crewNames: ['Budi_Nakhoda', '{{ $pName }}', 'Citra_Kilat', 'Deni_Samudra']
            },
            {
                id: 3,
                name: 'Zamrud Hijau',
                motto: 'Tangguh & Kompak',
                hullPrimary: '#047857',
                hullSecondary: '#064e3b',
                trimGold: '#fde047',
                woodDeck: '#78350f',
                sailColor: '#10b981',
                badgeColor: '#10b981',
                crewNames: ['Arya_Zamrud', 'Nadia_12', 'Reza_Ombak', 'Putri_Hijau']
            },
            {
                id: 4,
                name: 'Surya Kencana',
                motto: 'Cahaya Nusantara',
                hullPrimary: '#d97706',
                hullSecondary: '#78350f',
                trimGold: '#fef08a',
                woodDeck: '#5c2808',
                sailColor: '#f59e0b',
                badgeColor: '#f59e0b',
                crewNames: ['Galih_Surya', 'Tiara_Emas', 'Bagas_Dayung', 'Laras_09']
            }
        ];

        /* ================= 3. SOAL DARI GURU (SERVER BINDING) ================= */
        const DEFAULT_QUESTIONS = [
            {
                q: 'Peribahasa "Sekali merengkuh dayung, dua tiga pulau terlampaui" artinya...',
                options: [
                    'A. Satu kali melakukan pekerjaan, beberapa tujuan tercapai sekaligus',
                    'B. Mendayung perahu bersama-sama di tengah samudra luas',
                    'C. Berpindah-pindah pulau saat berlibur di pantai',
                    'D. Jangan berhenti mendayung sebelum sampai di dermaga'
                ],
                correct: 0,
                explanation: 'Peribahasa ini bermakna melakukan satu tindakan yang mendatangkan beberapa keuntungan sekaligus.'
            },
            {
                q: 'Manakah penulisan kata baku yang benar menurut KBBI di bawah ini?',
                options: [
                    'A. Kerjasama, praktek, dan atlit',
                    'B. Kerja sama, praktik, dan atlet',
                    'C. Kerjasama, praktik, dan atlit',
                    'D. Kerja sama, praktek, dan atlet'
                ],
                correct: 1,
                explanation: 'Penulisan baku sesuai KBBI adalah kerja sama (dipisah), praktik (dengan i), dan atlet (dengan e).'
            },
            {
                q: 'Dalam kalimat "Tim Samudra Biru mendayung perahu naga dengan kompak", kata "dengan kompak" berfungsi sebagai...',
                options: [
                    'A. Subjek (S)',
                    'B. Predikat (P)',
                    'C. Keterangan Cara (K)',
                    'D. Pelengkap (Pel)'
                ],
                correct: 2,
                explanation: '"Dengan kompak" menerangkan cara tim mendayung perahu naga (Keterangan Cara).'
            },
            {
                q: 'Sinonim (persamaan makna) dari kata "Laju" saat perahu meluncur di atas air adalah...',
                options: [
                    'A. Lambat',
                    'B. Cepat / Kencang',
                    'C. Berhenti',
                    'D. Tenggelam'
                ],
                correct: 1,
                explanation: 'Laju bermakna cepat, kencang, atau deras pergerakannya.'
            },
            {
                q: 'Bagian depan perahu yang berbentuk runcing untuk membelah ombak disebut...',
                options: [
                    'A. Buritan',
                    'B. Haluan',
                    'C. Kemudi',
                    'D. Dermaga'
                ],
                correct: 1,
                explanation: 'Haluan adalah bagian depan perahu, sedangkan buritan adalah bagian belakang.'
            }
        ];

        const SERVER_QUESTIONS = @json($questions ?? []);
        let RACE_QUESTIONS = [];

        if (Array.isArray(SERVER_QUESTIONS) && SERVER_QUESTIONS.length > 0) {
            RACE_QUESTIONS = SERVER_QUESTIONS.map(q => {
                const qText = q.question || q.pertanyaan || 'Pertanyaan Kuis';
                const rawOpts = q.options || q.pilihan || [];
                let options = [];
                let correctIdx = 0;

                if (Array.isArray(rawOpts)) {
                    options = rawOpts.map((opt, i) => {
                        const t = typeof opt === 'object' ? (opt.teks || opt.text || '') : String(opt);
                        return `${'ABCD'[i] || ''}. ${t}`;
                    });

                    if (typeof q.correct_answer === 'string') {
                        const charCode = q.correct_answer.trim().toUpperCase().charCodeAt(0);
                        if (charCode >= 65 && charCode <= 69) correctIdx = charCode - 65;
                    } else if (typeof q.correct === 'number') {
                        correctIdx = q.correct;
                    } else if (typeof q.jawaban === 'number') {
                        correctIdx = q.jawaban;
                    }
                }
                return {
                    q: qText,
                    options: options.length >= 2 ? options : ['A. Opsi A', 'B. Opsi B', 'C. Opsi C', 'D. Opsi D'],
                    correct: correctIdx,
                    explanation: q.explanation || q.pembahasan || ''
                };
            });
        }

        if (!RACE_QUESTIONS.length) {
            RACE_QUESTIONS = DEFAULT_QUESTIONS;
        }

        const TOTAL_QUESTIONS = Math.max(1, RACE_QUESTIONS.length);
        const METERS_PER_QUESTION = 100;
        const TRACK_LENGTH_METERS = TOTAL_QUESTIONS * METERS_PER_QUESTION;
        const PIXELS_PER_METER = 7.5;
        const START_X = 340;
        const FINISH_X = START_X + TRACK_LENGTH_METERS * PIXELS_PER_METER;

        const ROOM_CODE = "{{ $roomCode }}";
        const IS_HOST = {{ $isHostUser ? 'true' : 'false' }};
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        /* ================= 4. STATE SIMULASI REGATTA ================= */
        const state = {
            player: {
                name: "{{ $pName }}",
                roomCode: "{{ $roomCode }}",
                teamId: {{ $playerTeamId }},
                avatar: CREW_AVATARS[0],
                score: 0,
                streak: 0,
                correctCount: 0,
                answeredCount: 0
            },
            answersRecord: [],
            focusedLaneId: {{ $playerTeamId }},
            cameraX: 0,
            cameraY: 0,
            screenShake: 0,
            speedLinesTimer: 0,
            tick: 0,
            raceFinished: false,
            questionIndex: 0,
            quizLocked: false,
            onlineTeamMembers: [],
            isMyTurn: true,
            boats: [],
            guruBoat: {
                x: START_X + 60,
                y: 235,
                vx: 3.1,
                emoji: '📣',
                emojiTimer: 180
            },
            waterDroplets: [],
            rippleRings: [],
            dragonFireParticles: [],
            shockwaves: [],
            fireworks: [],
            seaLife: [],
            seagulls: [],
            floatingTexts: [],
            coastalProps: []
        };

        /* ================= 5. SISTEM PARTIKEL & VISUAL EFFECTS (VFX) ================= */
        function spawnWaterSplash(wx, wy, count = 8, intensity = 1) {
            if (state.waterDroplets.length > 260) return;
            for (let i = 0; i < count; i++) {
                state.waterDroplets.push({
                    x: wx + (Math.random() - 0.5) * 14,
                    y: wy + (Math.random() - 0.5) * 6,
                    vx: -1.8 - Math.random() * 2.5 * intensity,
                    vy: -2.2 - Math.random() * 3.4 * intensity,
                    gravity: 0.22,
                    size: 2.5 + Math.random() * 3.5,
                    color: Math.random() > 0.35 ? '#ffffff' : '#7dd3fc',
                    life: 22 + Math.floor(Math.random() * 14)
                });
            }
            if (state.rippleRings.length < 85) {
                state.rippleRings.push({
                    x: wx,
                    y: wy + 4,
                    rx: 6,
                    ry: 2.5,
                    maxRx: 28 + intensity * 12,
                    alpha: 0.85,
                    color: '#e0f2fe'
                });
            }
        }

        function triggerDragonTurboVFX(boat, customBannerText = null) {
            if (!boat) return;
            SoundFX.playDragonRoar();
            boat.boostVelocity = Math.min(9.5, boat.boostVelocity + 5.8);
            boat.comboStreak = Math.max(2, boat.comboStreak + 1);
            boat.dragonBreathTimer = 85;
            state.screenShake = 14;
            state.speedLinesTimer = 75;

            state.shockwaves.push({
                x: boat.x + 30,
                y: boat.y,
                radius: 18,
                maxRadius: 195,
                alpha: 1,
                color: '#facc15'
            });

            for (let ox = -60; ox <= 80; ox += 35) {
                spawnWaterSplash(boat.x + ox, boat.y + 18, 12, 1.8);
            }

            for (let f = 0; f < 2; f++) {
                const fx = boat.x + 40 + (f * 90);
                const fy = boat.y - 110 - Math.random() * 40;
                const colors = ['#facc15', '#38bdf8', '#4ade80', '#fb7185', '#c084fc'];
                for (let p = 0; p < 22; p++) {
                    const angle = (Math.PI * 2 * p) / 22;
                    const spd = 1.8 + Math.random() * 3.2;
                    state.fireworks.push({
                        x: fx,
                        y: fy,
                        vx: Math.cos(angle) * spd,
                        vy: Math.sin(angle) * spd,
                        color: colors[(p + f) % colors.length],
                        size: 3.5,
                        life: 38 + Math.floor(Math.random() * 16)
                    });
                }
            }

            boat.crew.forEach((m) => {
                m.emoji = '🔥';
                m.emojiTimer = 135;
            });

            spawnFloatingText(
                boat.x + 20,
                boat.y - 68,
                customBannerText || `🐉 SEMBURAN NAGA TURBO! +85m`,
                '#fde047'
            );
        }

        function spawnDragonBreathFrame(boat) {
            const mouthX = boat.x + 126;
            const mouthY = boat.y - 22;
            const flameColors = ['#fef08a', '#facc15', '#f97316', '#ef4444', '#38bdf8'];
            for (let i = 0; i < 4; i++) {
                state.dragonFireParticles.push({
                    x: mouthX,
                    y: mouthY + (Math.random() - 0.5) * 6,
                    vx: 6.5 + Math.random() * 5.5,
                    vy: (Math.random() - 0.5) * 2.6,
                    size: 5 + Math.random() * 6,
                    color: flameColors[Math.floor(Math.random() * flameColors.length)],
                    life: 16 + Math.floor(Math.random() * 12)
                });
            }
        }

        /* ================= 6. INISIALISASI PERAHU & LINTASAN ================= */
        function initBoatsAndTrack() {
            state.raceFinished = false;
            state.tick = 0;
            state.waterDroplets = [];
            state.rippleRings = [];
            state.dragonFireParticles = [];
            state.shockwaves = [];
            state.fireworks = [];
            state.floatingTexts = [];

            const laneYPositions = [335, 455, 575, 695];

            state.boats = TEAM_BOATS_CONFIG.map((cfg, idx) => {
                const isPlayerTeam = cfg.id === state.player.teamId;
                const crewNames = [...cfg.crewNames];
                if (isPlayerTeam) {
                    crewNames[1] = state.player.name;
                }

                return {
                    ...cfg,
                    laneIndex: idx,
                    x: START_X,
                    y: laneYPositions[idx],
                    distanceMeters: 0,
                    targetMeters: 0,
                    aiQuestionIndex: 0,
                    aiTimer: 200 + idx * 75 + Math.floor(Math.random() * 60),
                    baseSpeed: 0,
                    boostVelocity: 0,
                    oarPhase: idx * 1.1,
                    lastSplashStep: -1,
                    comboStreak: 0,
                    dragonBreathTimer: 0,
                    score: 0,
                    finishRank: null,
                    crew: [
                        { name: crewNames[0], role: 'drummer', avatar: CREW_AVATARS[(idx + 1) % 4], emoji: null, emojiTimer: 0 },
                        { name: crewNames[1], role: 'rower', isMainPlayer: isPlayerTeam, avatar: isPlayerTeam ? state.player.avatar : CREW_AVATARS[0], emoji: null, emojiTimer: 0 },
                        { name: crewNames[2], role: 'rower', avatar: CREW_AVATARS[(idx + 2) % 4], emoji: null, emojiTimer: 0 },
                        { name: crewNames[3], role: 'rower', avatar: CREW_AVATARS[(idx + 3) % 4], emoji: null, emojiTimer: 0 }
                    ]
                };
            });

            state.guruBoat.x = START_X + 80;
            state.focusedLaneId = state.player.teamId;

            state.coastalProps = [];
            for (let mx = 80; mx < FINISH_X + 600; mx += 165) {
                state.coastalProps.push({
                    x: mx + (Math.sin(mx) * 28),
                    y: 138,
                    type: mx % 330 === 0 ? 'spectator' : 'palm',
                    shirtColor: ['#ef4444', '#3b82f6', '#10b981', '#f59e0b'][Math.floor(mx / 165) % 4]
                });
            }

            state.seaLife = [];
            for (let sx = 220; sx < FINISH_X; sx += 260) {
                state.seaLife.push({
                    x: sx,
                    y: 300 + (sx % 420),
                    speed: 0.9 + (sx % 3) * 0.35,
                    type: sx % 520 === 0 ? 'dolphin' : 'fish',
                    phase: sx * 0.02
                });
            }

            state.seagulls = [];
            for (let gx = 180; gx < FINISH_X; gx += 420) {
                state.seagulls.push({
                    x: gx,
                    y: 95 + (gx % 180),
                    vx: 1.3 + (gx % 2) * 0.4,
                    wingPhase: gx * 0.1
                });
            }

            renderLaneSwitcherBar();
            loadNextQuestion();

            const distEl = document.getElementById('hudDistanceText');
            if (distEl) distEl.textContent = `0m / ${TRACK_LENGTH_METERS}m`;
            const miniLeadEl = document.getElementById('minimapLeadText');
            if (miniLeadEl) miniLeadEl.textContent = `${TRACK_LENGTH_METERS}M`;

            const myBoat = state.boats.find((b) => b.id === state.player.teamId);
            if (myBoat) {
                setTimeout(() => {
                    triggerDragonTurboVFX(myBoat, '🐉 EFEK VISUAL TURBO & CIPRATAN AIR AKTIF!');
                }, 250);
            }
        }

        /* ================= 7. DRAWING CANVAS ROUTINES ================= */
        function drawPixelCharacter(ctx, cx, cy, scale, avatar, leanOffset = 0, isDrummer = false, tick = 0) {
            ctx.save();
            const ox = Math.floor(cx - 8 * scale + leanOffset * scale);
            const oy = Math.floor(cy - 12 * scale);

            const px = (x, y, w, h, color) => {
                ctx.fillStyle = color;
                ctx.fillRect(ox + x * scale, oy + y * scale, w * scale, h * scale);
            };

            const outline = '#1e1612';

            px(4, 18, 3, 4, outline);
            px(9, 18, 3, 4, outline);
            px(5, 18, 2, 3, '#1e293b');
            px(9, 18, 2, 3, '#1e293b');

            px(3, 12, 10, 7, outline);
            px(4, 13, 8, 5, avatar.shirt || '#2563eb');
            px(7, 13, 2, 4, avatar.collar || '#facc15');
            px(6, 13, 4, 1, avatar.collar || '#facc15');

            const armShift = isDrummer ? Math.round(Math.sin(tick * 0.35) * 1.5) : Math.round(leanOffset * 0.6);
            px(2, 14 + armShift, 2, 3, outline);
            px(12, 14 - (isDrummer ? armShift : -armShift), 2, 3, outline);
            px(2, 15 + armShift, 1, 2, avatar.skin || '#9c623e');
            px(13, 15 - (isDrummer ? armShift : -armShift), 1, 2, avatar.skin || '#9c623e');

            px(3, 2, 10, 11, outline);
            px(2, 4, 12, 8, outline);
            px(4, 3, 8, 3, avatar.hair || '#422818');
            px(3, 4, 10, 3, avatar.hair || '#422818');
            px(3, 6, 10, 6, avatar.skin || '#9c623e');
            px(3, 6, 2, 2, avatar.hair || '#422818');
            px(7, 6, 2, 1, avatar.hair || '#422818');
            px(11, 6, 2, 2, avatar.hair || '#422818');

            px(4, 8, 2, 2, '#181210');
            px(4, 8, 1, 1, '#ffffff');
            px(10, 8, 2, 2, '#181210');
            px(10, 8, 1, 1, '#ffffff');

            px(3, 10, 2, 1, '#f48fb1');
            px(11, 10, 2, 1, '#f48fb1');
            px(7, 10, 2, 1, '#6d3d22');

            if (avatar.hatType === 'bandana') {
                px(3, 4, 10, 2, avatar.hatColor || '#ef4444');
                px(7, 4, 2, 1, '#fef08a');
            } else if (avatar.hatType === 'tricorn') {
                px(1, 2, 14, 2, outline);
                px(3, 0, 10, 3, outline);
                px(2, 2, 12, 2, avatar.hatColor || '#1e293b');
                px(4, 1, 8, 2, avatar.hatColor || '#1e293b');
                px(6, 2, 4, 1, '#facc15');
            }

            ctx.restore();
        }

        function drawDetailedRacingBoat(ctx, boat, camX, camY, tick) {
            const bx = Math.floor(boat.x - camX);
            const by = Math.floor(boat.y - camY);
            const bob = Math.sin(tick * 0.12 + boat.laneIndex) * 2.2;
            const yPos = by + bob;
            const isTurbo = boat.comboStreak >= 2 || boat.boostVelocity > 1.2 || boat.dragonBreathTimer > 0;

            ctx.save();

            if (isTurbo) {
                const auraGrad = ctx.createRadialGradient(bx + 5, yPos, 20, bx + 5, yPos, 155);
                auraGrad.addColorStop(0, 'rgba(250, 204, 21, 0.28)');
                auraGrad.addColorStop(0.6, 'rgba(56, 189, 248, 0.14)');
                auraGrad.addColorStop(1, 'rgba(56, 189, 248, 0)');
                ctx.fillStyle = auraGrad;
                ctx.beginPath();
                ctx.ellipse(bx + 5, yPos, 155, 48, 0, 0, Math.PI * 2);
                ctx.fill();
            }

            const wakeLen = isTurbo ? 185 : 95;
            const gradWake = ctx.createLinearGradient(bx - 135 - wakeLen, yPos, bx - 90, yPos);
            gradWake.addColorStop(0, 'rgba(224, 242, 254, 0)');
            gradWake.addColorStop(0.55, isTurbo ? 'rgba(125, 211, 252, 0.55)' : 'rgba(224, 242, 254, 0.3)');
            gradWake.addColorStop(1, 'rgba(255, 255, 255, 0.9)');

            ctx.fillStyle = gradWake;
            ctx.beginPath();
            ctx.moveTo(bx - 92, yPos - 14);
            ctx.lineTo(bx - 135 - wakeLen, yPos - 42);
            ctx.lineTo(bx - 135 - wakeLen, yPos + 46);
            ctx.lineTo(bx - 92, yPos + 18);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = 'rgba(255, 255, 255, 0.92)';
            for (let i = 0; i < 8; i++) {
                const fx = bx - 95 + ((i * 28 - Math.floor(tick * 3.8)) % 190);
                ctx.fillRect(fx, yPos + 20 + Math.sin(i + tick * 0.22) * 3, 12, 4);
                ctx.fillRect(fx + 6, yPos - 22 + Math.cos(i + tick * 0.22) * 2.5, 10, 3);
            }

            ctx.fillStyle = 'rgba(7, 29, 54, 0.45)';
            ctx.beginPath();
            ctx.ellipse(bx, yPos + 17, 124, 25, 0, 0, Math.PI * 2);
            ctx.fill();

            const oarAngle = Math.sin(boat.oarPhase) * 0.58;
            for (let r = 0; r < 3; r++) {
                const rowX = bx - 52 + r * 44;
                ctx.save();
                ctx.translate(rowX, yPos - 14);
                ctx.rotate(-oarAngle * 0.7);
                ctx.fillStyle = '#451a03';
                ctx.fillRect(-2, -26, 4, 24);
                ctx.fillStyle = boat.trimGold;
                ctx.fillRect(-4, -30, 8, 8);
                ctx.restore();
            }

            ctx.fillStyle = '#1e1612';
            ctx.beginPath();
            ctx.moveTo(bx - 110, yPos - 18);
            ctx.lineTo(bx + 92, yPos - 18);
            ctx.quadraticCurveTo(bx + 128, yPos, bx + 92, yPos + 20);
            ctx.lineTo(bx - 104, yPos + 20);
            ctx.quadraticCurveTo(bx - 122, yPos, bx - 110, yPos - 18);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = boat.woodDeck;
            ctx.beginPath();
            ctx.moveTo(bx - 104, yPos - 14);
            ctx.lineTo(bx + 88, yPos - 14);
            ctx.quadraticCurveTo(bx + 116, yPos, bx + 88, yPos + 15);
            ctx.lineTo(bx - 98, yPos + 15);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = 'rgba(0, 0, 0, 0.24)';
            ctx.fillRect(bx - 96, yPos - 6, 180, 2);
            ctx.fillRect(bx - 96, yPos + 4, 180, 2);
            for (let b = -70; b <= 55; b += 42) {
                ctx.fillStyle = '#a16207';
                ctx.fillRect(bx + b, yPos - 13, 10, 27);
                ctx.fillStyle = '#78350f';
                ctx.fillRect(bx + b + 2, yPos - 13, 6, 27);
            }

            ctx.fillStyle = boat.hullPrimary;
            ctx.fillRect(bx - 118, yPos - 34, 14, 28);
            ctx.fillStyle = boat.trimGold;
            ctx.fillRect(bx - 120, yPos - 38, 18, 6);
            const flagWave = Math.sin(tick * 0.25) * 4;
            ctx.fillStyle = '#451a03';
            ctx.fillRect(bx - 112, yPos - 64, 4, 30);
            ctx.fillStyle = boat.badgeColor;
            ctx.beginPath();
            ctx.moveTo(bx - 108, yPos - 64);
            ctx.lineTo(bx - 138, yPos - 56 + flagWave);
            ctx.lineTo(bx - 108, yPos - 48);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = '#1e1612';
            ctx.fillRect(bx + 96, yPos - 36, 28, 28);
            ctx.fillStyle = boat.hullPrimary;
            ctx.fillRect(bx + 98, yPos - 34, 24, 24);
            ctx.fillStyle = boat.trimGold;
            ctx.fillRect(bx + 92, yPos - 40, 14, 6);
            ctx.fillRect(bx + 114, yPos - 28, 14, 9);

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(bx + 108, yPos - 30, 6, 6);
            ctx.fillStyle = isTurbo ? '#fef08a' : '#ef4444';
            ctx.fillRect(bx + 110, yPos - 29, 4, 4);

            ctx.fillStyle = 'rgba(255, 255, 255, 0.9)';
            ctx.beginPath();
            ctx.moveTo(bx + 124, yPos + 6);
            ctx.quadraticCurveTo(bx + 104, yPos - 10 - Math.abs(Math.sin(tick * 0.2)) * 8, bx + 84, yPos + 14);
            ctx.lineTo(bx + 118, yPos + 18);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = '#451a03';
            ctx.fillRect(bx + 42, yPos - 14, 18, 16);
            ctx.fillStyle = '#dc2626';
            ctx.fillRect(bx + 44, yPos - 12, 14, 12);
            ctx.fillStyle = '#fde68a';
            ctx.fillRect(bx + 42, yPos - 11, 3, 10);

            const lean = Math.sin(boat.oarPhase) * 2.5;
            const crewOffsets = [68, 12, -32, -76];

            boat.crew.forEach((member, cIdx) => {
                const cx = bx + crewOffsets[cIdx];
                const cy = yPos - 12;
                const isDrummer = cIdx === 0;
                drawPixelCharacter(
                    ctx,
                    cx,
                    cy,
                    2.35,
                    member.avatar,
                    isDrummer ? -lean * 0.4 : lean,
                    isDrummer,
                    tick
                );

                if (member.isMainPlayer || cIdx === 0 || member.emoji) {
                    drawCrewNameTag(
                        ctx,
                        cx,
                        cy - 34,
                        member.name,
                        member.isMainPlayer,
                        boat.badgeColor,
                        member.emoji
                    );
                }
            });

            ctx.fillStyle = boat.hullPrimary;
            ctx.fillRect(bx - 104, yPos + 4, 200, 14);
            ctx.fillStyle = boat.hullSecondary;
            ctx.fillRect(bx - 102, yPos + 12, 196, 6);
            ctx.fillStyle = boat.trimGold;
            ctx.fillRect(bx - 106, yPos + 2, 204, 3);

            for (let sx = -76; sx <= 56; sx += 44) {
                ctx.fillStyle = '#1e1612';
                ctx.beginPath();
                ctx.arc(bx + sx, yPos + 10, 8, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillStyle = boat.trimGold;
                ctx.beginPath();
                ctx.arc(bx + sx, yPos + 10, 6, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillStyle = boat.hullPrimary;
                ctx.beginPath();
                ctx.arc(bx + sx, yPos + 10, 3, 0, Math.PI * 2);
                ctx.fill();
            }

            const bladeDip = Math.cos(boat.oarPhase);
            for (let r = 1; r <= 3; r++) {
                const rx = bx + crewOffsets[r];
                ctx.save();
                ctx.translate(rx, yPos + 2);
                ctx.rotate(oarAngle);

                ctx.fillStyle = '#1e1612';
                ctx.fillRect(-3, 0, 6, 32);
                ctx.fillStyle = '#d97706';
                ctx.fillRect(-2, 0, 4, 30);

                ctx.fillStyle = '#1e1612';
                ctx.fillRect(-6, 24, 12, 12);
                ctx.fillStyle = boat.trimGold;
                ctx.fillRect(-4, 25, 8, 10);

                if (bladeDip > 0.15) {
                    ctx.fillStyle = 'rgba(255, 255, 255, 0.95)';
                    ctx.fillRect(-12, 30, 24, 5);
                    ctx.fillRect(-9, 26, 5, 5);
                    ctx.fillRect(5, 26, 5, 5);
                }
                ctx.restore();
            }

            if (isTurbo) {
                ctx.save();
                ctx.fillStyle = '#451a03';
                ctx.fillRect(bx - 12, yPos - 90, 6, 80);
                const billow = Math.sin(tick * 0.25) * 6;
                ctx.fillStyle = boat.sailColor;
                ctx.beginPath();
                ctx.moveTo(bx - 8, yPos - 86);
                ctx.quadraticCurveTo(bx + 32 + billow, yPos - 58, bx - 8, yPos - 34);
                ctx.lineTo(bx - 26, yPos - 40);
                ctx.quadraticCurveTo(bx + 10 + billow, yPos - 58, bx - 26, yPos - 82);
                ctx.closePath();
                ctx.fill();
                ctx.strokeStyle = '#fef08a';
                ctx.lineWidth = 2.5;
                ctx.stroke();

                ctx.fillStyle = '#fef08a';
                ctx.font = 'bold 12px "Inter", sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('⚡TURBO', bx + 2, yPos - 55);
                ctx.restore();
            }

            ctx.fillStyle = 'rgba(15, 23, 42, 0.92)';
            ctx.beginPath();
            ctx.roundRect(bx + 108, yPos - 6, 58, 20, 6);
            ctx.fill();
            ctx.strokeStyle = boat.trimGold;
            ctx.lineWidth = 1.5;
            ctx.stroke();
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 10px "Inter", sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(`#${boat.id}•${Math.floor(boat.distanceMeters)}m`, bx + 137, yPos + 7);

            ctx.restore();
        }

        function drawGuruRefereeBoat(ctx, guruBoat, camX, camY, tick) {
            const gx = Math.floor(guruBoat.x - camX);
            const gy = Math.floor(guruBoat.y - camY) + Math.sin(tick * 0.14) * 2;

            ctx.save();
            ctx.fillStyle = 'rgba(255, 255, 255, 0.72)';
            ctx.fillRect(gx - 85, gy + 6, 44, 5);
            ctx.fillRect(gx - 70, gy + 13, 32, 3);

            ctx.fillStyle = '#1e293b';
            ctx.beginPath();
            ctx.moveTo(gx - 50, gy - 8);
            ctx.lineTo(gx + 45, gy - 8);
            ctx.lineTo(gx + 62, gy + 4);
            ctx.lineTo(gx + 42, gy + 14);
            ctx.lineTo(gx - 46, gy + 14);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(gx - 44, gy - 5, 86, 15);
            ctx.fillStyle = '#2563eb';
            ctx.fillRect(gx - 44, gy + 2, 88, 5);

            drawPixelCharacter(ctx, gx - 4, gy - 12, 2.35, CREW_AVATARS[0], 0, false, tick);
            drawCrewNameTag(ctx, gx - 4, gy - 46, 'Guru (Wasit)', false, '#1e293b', guruBoat.emoji);

            ctx.fillStyle = '#fbbf24';
            ctx.fillRect(gx + 36, gy - 32, 3, 26);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(gx + 39, gy - 32, 16, 11);
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(gx + 39, gy - 32, 8, 5);
            ctx.fillRect(gx + 47, gy - 26, 8, 5);
            ctx.restore();
        }

        function drawCrewNameTag(ctx, x, y, text, isCurrentPlayer, badgeColor, emoji) {
            ctx.save();
            ctx.font = 'bold 11px "Inter", sans-serif';
            const tw = ctx.measureText(text).width;
            const pw = Math.max(52, tw + 18);
            const ph = 20;
            const px = x - pw / 2;
            const py = y - ph / 2;

            ctx.fillStyle = isCurrentPlayer ? '#2563eb' : 'rgba(15, 23, 42, 0.92)';
            ctx.beginPath();
            ctx.roundRect(px, py, pw, ph, 10);
            ctx.fill();

            ctx.strokeStyle = isCurrentPlayer ? '#93c5fd' : badgeColor;
            ctx.lineWidth = 1.5;
            ctx.stroke();

            ctx.fillStyle = '#ffffff';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(text, x, py + ph / 2 + 0.5);

            if (emoji) {
                const fy = py - 22 + Math.sin(state.tick * 0.18) * 3;
                ctx.fillStyle = 'rgba(255, 255, 255, 0.96)';
                ctx.beginPath();
                ctx.arc(x, fy, 13, 0, Math.PI * 2);
                ctx.fill();
                ctx.font = '14px sans-serif';
                ctx.fillText(emoji, x, fy + 1);
            }
            ctx.restore();
        }

        function drawOceanAndShoreline(ctx, camX, camY, viewW, viewH, tick) {
            const waterGrad = ctx.createLinearGradient(0, 160 - camY, 0, viewH);
            waterGrad.addColorStop(0, '#0284c7');
            waterGrad.addColorStop(0.3, '#0369a1');
            waterGrad.addColorStop(0.75, '#075985');
            waterGrad.addColorStop(1, '#0c4a6e');
            ctx.fillStyle = waterGrad;
            ctx.fillRect(0, 0, viewW, viewH);

            const tileW = 64;
            const tileH = 48;
            const startCol = Math.floor(camX / tileW) - 1;
            const endCol = Math.ceil((camX + viewW) / tileW) + 1;
            const startRow = Math.max(3, Math.floor(camY / tileH));
            const endRow = Math.ceil((camY + viewH) / tileH);

            for (let r = startRow; r <= endRow; r++) {
                for (let c = startCol; c <= endCol; c++) {
                    const wx = c * tileW + Math.sin(tick * 0.045 + r) * 15;
                    const wy = r * tileH;
                    const sx = Math.floor(wx - camX);
                    const sy = Math.floor(wy - camY);

                    if ((c + r) % 2 === 0) {
                        ctx.fillStyle = 'rgba(56, 189, 248, 0.18)';
                        ctx.fillRect(sx, sy, 30, 4);
                        ctx.fillRect(sx + 10, sy + 6, 18, 3);
                    } else if ((c * 3 + r + Math.floor(tick / 16)) % 5 === 0) {
                        ctx.fillStyle = 'rgba(224, 242, 254, 0.34)';
                        ctx.fillRect(sx + 8, sy + 14, 20, 3);
                    }
                }
            }

            state.seaLife.forEach((fish) => {
                if (fish.x < camX - 80 || fish.x > camX + viewW + 80) return;
                const fx = Math.floor(fish.x - camX);
                const fy = Math.floor(fish.y - camY + Math.sin(tick * 0.08 + fish.phase) * 8);

                ctx.save();
                if (fish.type === 'dolphin') {
                    const leap = Math.sin(tick * 0.07 + fish.phase);
                    if (leap > 0.25) {
                        ctx.fillStyle = '#38bdf8';
                        ctx.beginPath();
                        ctx.ellipse(fx, fy - leap * 18, 18, 7, -0.2, 0, Math.PI * 2);
                        ctx.fill();
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(fx - 16, fy - 2, 32, 3);
                    } else {
                        ctx.fillStyle = 'rgba(7, 42, 74, 0.38)';
                        ctx.beginPath();
                        ctx.ellipse(fx, fy, 16, 6, 0, 0, Math.PI * 2);
                        ctx.fill();
                    }
                } else {
                    ctx.fillStyle = 'rgba(7, 42, 74, 0.35)';
                    ctx.beginPath();
                    ctx.ellipse(fx, fy, 10, 4, 0, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.restore();
            });

            const shoreBottomY = 185 - camY;
            if (shoreBottomY > -60) {
                ctx.fillStyle = '#9a4e42';
                ctx.fillRect(0, -camY, viewW, 72);
                for (let bx = Math.floor(camX / 48) * 48; bx < camX + viewW; bx += 48) {
                    ctx.fillStyle = '#7f3d32';
                    ctx.fillRect(bx - camX, 18 - camY, 44, 18);
                    ctx.fillRect(bx - camX + 20, 42 - camY, 44, 18);
                }

                ctx.fillStyle = '#8d959e';
                ctx.fillRect(0, 72 - camY, viewW, 78);
                for (let px = Math.floor(camX / 32) * 32; px < camX + viewW; px += 32) {
                    const sx = px - camX;
                    ctx.fillStyle = '#79818a';
                    ctx.fillRect(sx + 4, 82 - camY, 6, 4);
                    ctx.fillRect(sx + 18, 108 - camY, 8, 4);
                    ctx.fillStyle = '#cbd5e1';
                    ctx.fillRect(sx, 72 - camY, 32, 4);
                }

                ctx.fillStyle = '#e7cba9';
                ctx.fillRect(0, 150 - camY, viewW, 34);
                const foamShift = Math.sin(tick * 0.08) * 3;
                ctx.fillStyle = 'rgba(255, 255, 255, 0.84)';
                ctx.fillRect(0, 180 - camY + foamShift, viewW, 6);

                state.coastalProps.forEach((prop) => {
                    if (prop.x < camX - 100 || prop.x > camX + viewW + 100) return;
                    const px = Math.floor(prop.x - camX);
                    const py = Math.floor(prop.y - camY);

                    if (prop.type === 'palm') {
                        ctx.fillStyle = 'rgba(0,0,0,0.22)';
                        ctx.beginPath();
                        ctx.ellipse(px, py + 8, 22, 9, 0, 0, Math.PI * 2);
                        ctx.fill();
                        ctx.fillStyle = '#78350f';
                        for (let i = 0; i < 4; i++) {
                            ctx.fillRect(px - 5 + i, py - i * 11, 10, 10);
                        }
                        const sway = Math.sin(tick * 0.05 + prop.x) * 2;
                        ctx.fillStyle = '#15803d';
                        ctx.fillRect(px - 26 + sway, py - 48, 52, 9);
                        ctx.fillRect(px - 8 + sway, py - 60, 16, 26);
                        ctx.fillStyle = '#22c55e';
                        ctx.fillRect(px - 20 + sway, py - 46, 40, 5);
                    } else {
                        const jump = Math.abs(Math.sin(tick * 0.12 + prop.x)) * 5;
                        drawPixelCharacter(
                            ctx,
                            px,
                            py - jump,
                            2.1,
                            { skin: '#9c623e', hair: '#3b2214', shirt: prop.shirtColor, collar: '#facc15', hatType: 'none' },
                            0,
                            true,
                            tick
                        );
                    }
                });
            }

            const laneSeparatorYs = [280, 395, 515, 635, 755];
            laneSeparatorYs.forEach((ly) => {
                const sy = Math.floor(ly - camY);
                ctx.strokeStyle = 'rgba(255, 255, 255, 0.25)';
                ctx.lineWidth = 2;
                ctx.setLineDash([10, 10]);
                ctx.beginPath();
                ctx.moveTo(0, sy);
                ctx.lineTo(viewW, sy);
                ctx.stroke();
                ctx.setLineDash([]);

                const firstBuoy = Math.floor(camX / 90) * 90;
                for (let bx = firstBuoy; bx < camX + viewW; bx += 90) {
                    if (bx < START_X - 60 || bx > FINISH_X + 120) continue;
                    const sbx = Math.floor(bx - camX);
                    const isRed = Math.floor(bx / 90) % 2 === 0;
                    ctx.fillStyle = isRed ? '#ef4444' : '#f8fafc';
                    ctx.beginPath();
                    ctx.arc(sbx, sy + Math.sin(tick * 0.08 + bx) * 1.5, 5, 0, Math.PI * 2);
                    ctx.fill();
                }
            });

            for (let m = 0; m <= TRACK_LENGTH_METERS; m += METERS_PER_QUESTION) {
                const wx = START_X + m * PIXELS_PER_METER;
                if (wx < camX - 160 || wx > camX + viewW + 160) continue;
                const sx = Math.floor(wx - camX);

                if (m === 0 || m === TRACK_LENGTH_METERS) {
                    for (let y = 275; y < 755; y += 16) {
                        ctx.fillStyle = (Math.floor(y / 16) % 2 === 0) ? '#ffffff' : (m === 0 ? '#3b82f6' : '#ef4444');
                        ctx.fillRect(sx - 6, y - camY, 12, 16);
                    }
                } else {
                    ctx.strokeStyle = 'rgba(255, 255, 255, 0.25)';
                    ctx.lineWidth = 2;
                    ctx.beginPath();
                    ctx.moveTo(sx, 280 - camY);
                    ctx.lineTo(sx, 755 - camY);
                    ctx.stroke();
                }

                const sy = 225 - camY;
                ctx.fillStyle = '#451a03';
                ctx.fillRect(sx - 18, sy, 6, 26);
                ctx.fillRect(sx + 12, sy, 6, 26);
                ctx.fillStyle = m === TRACK_LENGTH_METERS ? '#dc2626' : (m === 0 ? '#2563eb' : '#eab308');
                ctx.fillRect(sx - 34, sy - 26, 68, 30);
                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(sx - 30, sy - 22, 60, 22);
                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 10px "Inter", sans-serif';
                ctx.textAlign = 'center';
                const qPosNum = Math.round(m / METERS_PER_QUESTION);
                const labelText = m === 0 ? 'START' : (m === TRACK_LENGTH_METERS ? '🏁 FINISH!' : `POS #${qPosNum}`);
                ctx.fillText(labelText, sx, sy - 8);
            }
        }

        function renderVfxLayers(ctx, camX, camY, viewW, viewH) {
            state.rippleRings.forEach((ring) => {
                ctx.save();
                ctx.strokeStyle = `rgba(224, 242, 254, ${ring.alpha})`;
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.ellipse(ring.x - camX, ring.y - camY, ring.rx, ring.ry, 0, 0, Math.PI * 2);
                ctx.stroke();
                ctx.restore();
            });

            state.shockwaves.forEach((sw) => {
                ctx.save();
                ctx.strokeStyle = `rgba(250, 204, 21, ${sw.alpha})`;
                ctx.lineWidth = 5;
                ctx.beginPath();
                ctx.ellipse(sw.x - camX, sw.y - camY, sw.radius, sw.radius * 0.45, 0, 0, Math.PI * 2);
                ctx.stroke();
                ctx.restore();
            });

            state.waterDroplets.forEach((d) => {
                ctx.fillStyle = d.color;
                ctx.fillRect(d.x - camX, d.y - camY, d.size, d.size);
            });

            state.dragonFireParticles.forEach((fp) => {
                ctx.save();
                ctx.fillStyle = fp.color;
                ctx.beginPath();
                ctx.arc(fp.x - camX, fp.y - camY, fp.size, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            });

            state.fireworks.forEach((fw) => {
                ctx.fillStyle = fw.color;
                ctx.fillRect(fw.x - camX, fw.y - camY, fw.size, fw.size);
            });

            state.seagulls.forEach((gull) => {
                if (gull.x < camX - 60 || gull.x > camX + viewW + 60) return;
                const gx = gull.x - camX;
                const gy = gull.y - camY;
                const flap = Math.sin(gull.wingPhase) * 6;
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                ctx.moveTo(gx - 10, gy + flap);
                ctx.quadraticCurveTo(gx - 4, gy - 4, gx, gy);
                ctx.quadraticCurveTo(gx + 4, gy - 4, gx + 10, gy + flap);
                ctx.stroke();
            });

            if (state.speedLinesTimer > 0) {
                ctx.save();
                ctx.strokeStyle = `rgba(255, 255, 255, ${Math.min(0.45, state.speedLinesTimer / 90)})`;
                ctx.lineWidth = 2.5;
                for (let i = 0; i < 14; i++) {
                    const ly = ((i * 73 + state.tick * 19) % viewH);
                    const lx = ((i * 197 - state.tick * 42) % viewW + viewW) % viewW;
                    ctx.beginPath();
                    ctx.moveTo(lx, ly);
                    ctx.lineTo(lx + 115, ly);
                    ctx.stroke();
                }
                ctx.restore();
            }
        }

        /* ================= 8. UPDATE SIMULASI & LOGIKA GAME ================= */
        function updateRaceSimulation() {
            state.tick++;

            if (state.screenShake > 0) state.screenShake *= 0.86;
            if (state.screenShake < 0.3) state.screenShake = 0;
            if (state.speedLinesTimer > 0) state.speedLinesTimer--;

            let finishedBoatsCount = 0;
            state.boats.forEach((boat) => {
                boat.boostVelocity *= 0.94;
                if (boat.boostVelocity < 0.02) boat.boostVelocity = 0;

                if (boat.dragonBreathTimer > 0) {
                    boat.dragonBreathTimer--;
                    spawnDragonBreathFrame(boat);
                }

                const isPlayerTeam = boat.id === state.player.teamId;

                // AI Opponent perahu lain: bergerak pos-ke-pos sesuai progres soal AI
                if (!isPlayerTeam && !state.raceFinished && boat.aiQuestionIndex < TOTAL_QUESTIONS) {
                    boat.aiTimer--;
                    if (boat.aiTimer <= 0) {
                        boat.aiTimer = 320 + Math.floor(Math.random() * 200);
                        const isAiCorrect = Math.random() < 0.75;
                        boat.aiQuestionIndex++;
                        boat.targetMeters = Math.min(TRACK_LENGTH_METERS, boat.aiQuestionIndex * METERS_PER_QUESTION);

                        if (isAiCorrect) {
                            boat.boostVelocity = 7.5 + Math.random() * 2.0;
                            boat.comboStreak++;
                            boat.dragonBreathTimer = 55;
                            boat.score += 100;
                            const member = boat.crew[Math.floor(Math.random() * 4)];
                            member.emoji = ['🔥', '⚡', '⭐', '🚀'][Math.floor(Math.random() * 4)];
                            member.emojiTimer = 100;
                            spawnFloatingText(boat.x + 20, boat.y - 48, `🐉 ${boat.name}: Pos #${boat.aiQuestionIndex} Tembus!`, '#38bdf8');
                        } else {
                            boat.boostVelocity = 2.0;
                            boat.comboStreak = 0;
                            boat.crew[1].emoji = '💦';
                            boat.crew[1].emojiTimer = 80;
                            spawnWaterSplash(boat.x + 10, boat.y + 20, 10, 1.1);
                        }
                    }
                }

                // Pergerakan halus menuju koordinat target etape
                const targetX = START_X + boat.targetMeters * PIXELS_PER_METER;
                let moveStep = 0;
                if (boat.x < targetX) {
                    const distRemaining = targetX - boat.x;
                    moveStep = Math.min(distRemaining, Math.max(1.8, distRemaining * 0.065) + boat.boostVelocity);
                    boat.x += moveStep;
                    boat.oarPhase += 0.14 + (moveStep * 0.028);

                    const strokeStep = Math.floor(boat.oarPhase / (Math.PI * 2));
                    if (strokeStep !== boat.lastSplashStep && Math.cos(boat.oarPhase) > 0.5) {
                        boat.lastSplashStep = strokeStep;
                        const crewOffsets = [12, -32, -76];
                        crewOffsets.forEach((ox) => {
                            spawnWaterSplash(boat.x + ox, boat.y + 24, 4, moveStep > 4 ? 1.5 : 0.9);
                        });
                    }
                } else {
                    boat.x = targetX;
                    boat.oarPhase += 0.035; // Bobbing mengapung riak air saat membaca soal
                }

                boat.distanceMeters = Math.min(
                    TRACK_LENGTH_METERS,
                    Math.max(0, (boat.x - START_X) / PIXELS_PER_METER)
                );

                boat.crew.forEach((m) => {
                    if (m.emojiTimer > 0) {
                        m.emojiTimer--;
                        if (m.emojiTimer === 0) m.emoji = null;
                    }
                });

                if (boat.distanceMeters >= TRACK_LENGTH_METERS) {
                    finishedBoatsCount++;
                    if (!boat.finishRank) {
                        const existingRanks = state.boats.filter((b) => b.finishRank !== null).length;
                        boat.finishRank = existingRanks + 1;
                        showToast('🏁', `Tim ${boat.name} mencapai Garis Finish di Posisi #${boat.finishRank}!`);

                        if (boat.id === state.player.teamId && !state.raceFinished) {
                            triggerDragonTurboVFX(boat, `🏆 FINISH POSISI #${boat.finishRank}!`);

                            // Tampilkan Modal Evaluasi Hasil Belajar Khusus Murid
                            if (!IS_HOST && typeof window.showStudentEvaluationModal === 'function') {
                                setTimeout(() => {
                                    window.showStudentEvaluationModal({
                                        studentName: `${state.player.name} (${boat.name})`,
                                        score: state.player.score,
                                        totalQuestions: TOTAL_QUESTIONS,
                                        correctCount: state.player.correctCount,
                                        rank: boat.finishRank || 1,
                                        totalStudents: 4,
                                        answers: state.answersRecord
                                    });
                                }, 1200);
                            } else {
                                setTimeout(() => openStandingsModal(true), 1100);
                            }
                        }
                    }
                }
            });

            if (finishedBoatsCount === state.boats.length && !state.raceFinished) {
                state.raceFinished = true;
            }

            const leadX = Math.max(...state.boats.map((b) => b.x));
            state.guruBoat.x += (leadX - 40 - state.guruBoat.x) * 0.06;
            if (state.guruBoat.emojiTimer > 0) {
                state.guruBoat.emojiTimer--;
                if (state.guruBoat.emojiTimer === 0) state.guruBoat.emoji = null;
            } else if (Math.random() < 0.005) {
                state.guruBoat.emoji = ['📣', '⭐', '👏', '🔥'][Math.floor(Math.random() * 4)];
                state.guruBoat.emojiTimer = 140;
            }

            for (let i = state.waterDroplets.length - 1; i >= 0; i--) {
                const d = state.waterDroplets[i];
                d.x += d.vx;
                d.y += d.vy;
                d.vy += d.gravity;
                d.life--;
                if (d.life <= 0) state.waterDroplets.splice(i, 1);
            }

            for (let i = state.rippleRings.length - 1; i >= 0; i--) {
                const r = state.rippleRings[i];
                r.rx += 0.65;
                r.ry += 0.25;
                r.alpha -= 0.022;
                if (r.alpha <= 0 || r.rx >= r.maxRx) state.rippleRings.splice(i, 1);
            }

            for (let i = state.shockwaves.length - 1; i >= 0; i--) {
                const sw = state.shockwaves[i];
                sw.radius += 6.5;
                sw.alpha -= 0.032;
                if (sw.alpha <= 0 || sw.radius >= sw.maxRadius) state.shockwaves.splice(i, 1);
            }

            for (let i = state.dragonFireParticles.length - 1; i >= 0; i--) {
                const fp = state.dragonFireParticles[i];
                fp.x += fp.vx;
                fp.y += fp.vy;
                fp.size *= 0.94;
                fp.life--;
                if (fp.life <= 0) state.dragonFireParticles.splice(i, 1);
            }

            for (let i = state.fireworks.length - 1; i >= 0; i--) {
                const fw = state.fireworks[i];
                fw.x += fw.vx;
                fw.y += fw.vy;
                fw.vy += 0.08;
                fw.life--;
                if (fw.life <= 0) state.fireworks.splice(i, 1);
            }

            state.seaLife.forEach((fish) => {
                fish.x += fish.speed;
            });
            state.seagulls.forEach((gull) => {
                gull.x += gull.vx;
                gull.wingPhase += 0.18;
            });

            for (let i = state.floatingTexts.length - 1; i >= 0; i--) {
                const ft = state.floatingTexts[i];
                ft.y -= 0.85;
                ft.life--;
                if (ft.life <= 0) state.floatingTexts.splice(i, 1);
            }

            const targetBoat = state.focusedLaneId === 5
                ? state.guruBoat
                : (state.boats.find((b) => b.id === state.focusedLaneId) || state.boats[1]);

            const desiredCamX = Math.max(0, targetBoat.x - canvas.width * 0.36);
            const desiredCamY = Math.max(0, (targetBoat.y - canvas.height * 0.44));
            state.cameraX += (desiredCamX - state.cameraX) * 0.12;
            state.cameraY += (desiredCamY - state.cameraY) * 0.12;

            const myBoat = state.boats.find((b) => b.id === state.player.teamId);
            if (myBoat) {
                document.getElementById('hudDistanceText').textContent = `${Math.floor(myBoat.distanceMeters)}m / ${TRACK_LENGTH_METERS}m`;
                const isMoving = myBoat.x < (START_X + myBoat.targetMeters * PIXELS_PER_METER);
                const knots = isMoving
                    ? (14.0 + myBoat.boostVelocity * 2.8 + myBoat.comboStreak * 1.5).toFixed(1)
                    : (myBoat.distanceMeters >= TRACK_LENGTH_METERS ? '0.0' : (1.8 + Math.sin(state.tick * 0.05) * 0.4).toFixed(1));
                document.getElementById('hudKnotsText').textContent = `${knots} Knot`;
                document.getElementById('hudComboText').textContent =
                    (myBoat.comboStreak >= 2 || myBoat.dragonBreathTimer > 0)
                        ? `🔥 ${myBoat.comboStreak}x NAGA TURBO!`
                        : (myBoat.comboStreak > 0 ? `${myBoat.comboStreak}x Aktif` : 'Siap Meluncur');
            }
        }

        function spawnFloatingText(x, y, text, color = '#facc15') {
            state.floatingTexts.push({ x, y, text, color, life: 75 });
        }

        /* ================= 9. CANVAS RESIZE & RENDER SCENE ================= */
        const canvas = document.getElementById('raceCanvas');
        const ctx = canvas.getContext('2d');
        const minimapCanvas = document.getElementById('minimapCanvas');
        const minimapCtx = minimapCanvas.getContext('2d');

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            ctx.imageSmoothingEnabled = false;
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        function renderScene() {
            const shakeX = state.screenShake > 0 ? (Math.random() - 0.5) * state.screenShake : 0;
            const shakeY = state.screenShake > 0 ? (Math.random() - 0.5) * state.screenShake : 0;
            const camX = state.cameraX + shakeX;
            const camY = state.cameraY + shakeY;

            drawOceanAndShoreline(ctx, camX, camY, canvas.width, canvas.height, state.tick);
            drawGuruRefereeBoat(ctx, state.guruBoat, camX, camY, state.tick);

            state.boats.forEach((boat) => {
                drawDetailedRacingBoat(ctx, boat, camX, camY, state.tick);
            });

            renderVfxLayers(ctx, camX, camY, canvas.width, canvas.height);

            state.floatingTexts.forEach((ft) => {
                ctx.save();
                ctx.font = '800 13px "Inter", sans-serif';
                ctx.fillStyle = 'rgba(15, 23, 42, 0.9)';
                const tw = ctx.measureText(ft.text).width;
                ctx.beginPath();
                ctx.roundRect(ft.x - camX - tw / 2 - 10, ft.y - camY - 12, tw + 20, 24, 8);
                ctx.fill();
                ctx.strokeStyle = ft.color;
                ctx.lineWidth = 1.5;
                ctx.stroke();
                ctx.fillStyle = ft.color;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(ft.text, ft.x - camX, ft.y - camY);
                ctx.restore();
            });

            renderMinimap();
        }

        function renderMinimap() {
            const mw = minimapCanvas.width;
            const mh = minimapCanvas.height;
            minimapCtx.clearRect(0, 0, mw, mh);

            minimapCtx.fillStyle = '#525b6c';
            minimapCtx.fillRect(0, 0, mw, mh);
            minimapCtx.fillStyle = '#1e293b';
            minimapCtx.fillRect(10, 10, mw - 20, mh - 20);

            minimapCtx.strokeStyle = 'rgba(148, 163, 184, 0.25)';
            minimapCtx.lineWidth = 1;
            for (let i = 0; i < 4; i++) {
                const ly = 20 + i * 15;
                minimapCtx.beginPath();
                minimapCtx.moveTo(14, ly);
                minimapCtx.lineTo(mw - 14, ly);
                minimapCtx.stroke();
            }

            // Tanda checkpoint soal pada minimap
            for (let q = 1; q < TOTAL_QUESTIONS; q++) {
                const qProg = q / TOTAL_QUESTIONS;
                const qx = 18 + qProg * (mw - 38);
                minimapCtx.fillStyle = 'rgba(255, 255, 255, 0.18)';
                minimapCtx.fillRect(qx - 0.5, 14, 1, mh - 28);
            }

            // Garis Finish merah
            minimapCtx.fillStyle = '#ef4444';
            minimapCtx.fillRect(mw - 18, 12, 3, mh - 24);

            state.boats.forEach((boat, idx) => {
                const progress = Math.min(1, boat.distanceMeters / TRACK_LENGTH_METERS);
                const bx = 18 + progress * (mw - 38);
                const by = 20 + idx * 15;

                if (boat.id === state.player.teamId) {
                    minimapCtx.fillStyle = '#2563eb';
                    minimapCtx.beginPath();
                    minimapCtx.arc(bx, by, 5, 0, Math.PI * 2);
                    minimapCtx.fill();
                    minimapCtx.strokeStyle = '#ffffff';
                    minimapCtx.lineWidth = 2;
                    minimapCtx.stroke();
                } else {
                    minimapCtx.fillStyle = '#facc15';
                    minimapCtx.beginPath();
                    minimapCtx.arc(bx, by, 3.8, 0, Math.PI * 2);
                    minimapCtx.fill();
                }
            });

            const myBoat = state.boats.find((b) => b.id === state.player.teamId);
            if (myBoat) {
                document.getElementById('minimapLeadText').textContent = `${Math.floor(myBoat.distanceMeters)}M / ${TRACK_LENGTH_METERS}M`;
            }
        }

        /* ================= 10. SOAL KUIS & INTERAKSI JAWABAN ================= */
        function getBoatRowerTeammates() {
            if (state.onlineTeamMembers && state.onlineTeamMembers.length > 0) {
                return state.onlineTeamMembers;
            }
            const myBoat = state.boats.find(b => b.id === state.player.teamId);
            const crewNames = myBoat && myBoat.crew ? myBoat.crew.map(c => c.name) : ['Pendayung 1', 'Pendayung 2'];
            const list = [state.player.name];
            crewNames.forEach(n => {
                if (n.toLowerCase() !== state.player.name.toLowerCase()) list.push(n);
            });
            return list;
        }

        function getActiveBoatRower() {
            const roster = getBoatRowerTeammates();
            const turnIdx = state.questionIndex % roster.length;
            return roster[turnIdx] || state.player.name;
        }

        function updateEtapeProgressUI() {
            const etapeLabel = document.getElementById('quizEtapeLabel');
            const progressBar = document.getElementById('quizProgressBar');
            const etapePercent = document.getElementById('quizEtapePercent');
            const curQ = Math.min(state.questionIndex + 1, TOTAL_QUESTIONS);
            if (etapeLabel) etapeLabel.textContent = `Pos ${curQ} / ${TOTAL_QUESTIONS}`;

            const pct = Math.min(100, Math.round((state.questionIndex / TOTAL_QUESTIONS) * 100));
            if (progressBar) progressBar.style.width = `${pct}%`;
            if (etapePercent) etapePercent.textContent = `${pct}%`;
        }

        function loadNextQuestion() {
            state.quizLocked = false;
            updateEtapeProgressUI();

            if (state.questionIndex >= TOTAL_QUESTIONS) {
                document.getElementById('quizNumberBadge').textContent = '🏁 GARIS FINISH!';
                const turnBadge = document.getElementById('quizTurnBadge');
                if (turnBadge) {
                    turnBadge.className = 'px-2.5 py-1 rounded-xl bg-amber-500 text-slate-950 font-extrabold text-xs shadow uppercase tracking-wide';
                    turnBadge.innerHTML = '🏆 SELESAI';
                }
                const relayStatus = document.getElementById('relayStatusBadge');
                if (relayStatus) {
                    relayStatus.innerHTML = `<span>🎉 Seluruh soal selesai! Perahu meluncur menembus Garis Finish!</span>`;
                }
                document.getElementById('raceQuestionText').textContent = 'Selamat! Seluruh soal kuis telah berhasil diselesaikan oleh tim!';
                document.getElementById('raceOptionsGrid').innerHTML = '<div class="col-span-1 sm:col-span-2 text-center py-4 text-emerald-300 font-extrabold text-sm bg-emerald-950/40 border border-emerald-500/50 rounded-2xl">Perahu menyeberangi Garis Finish dengan sukses! Menghitung evaluasi hasil belajar...</div>';
                const feedbackEl = document.getElementById('raceQuizFeedback');
                if (feedbackEl) feedbackEl.classList.add('hidden');
                return;
            }

            const qObj = RACE_QUESTIONS[state.questionIndex];

            const activeRower = getActiveBoatRower();
            const isMyTurn = (activeRower.toLowerCase() === state.player.name.toLowerCase());
            state.isMyTurn = isMyTurn;

            const turnBadge = document.getElementById('quizTurnBadge');
            if (turnBadge) {
                if (isMyTurn) {
                    turnBadge.className = 'px-2.5 py-1 rounded-xl bg-emerald-500 text-white font-extrabold text-xs shadow uppercase tracking-wide animate-pulse';
                    turnBadge.innerHTML = '🎯 GILIRAN KAMU';
                } else {
                    turnBadge.className = 'px-2.5 py-1 rounded-xl bg-slate-700 text-slate-300 font-extrabold text-xs shadow uppercase tracking-wide';
                    turnBadge.innerHTML = `👀 MENONTON: ${activeRower}`;
                }
            }

            const relayStatus = document.getElementById('relayStatusBadge');
            if (relayStatus) {
                relayStatus.innerHTML = isMyTurn
                    ? `<span>⚡ Jawab Benar = Semburan Naga Turbo (+100m)</span>`
                    : `<span>👀 Giliran <strong>${activeRower}</strong> sedang memilih jawaban!</span>`;
            }

            document.getElementById('quizNumberBadge').textContent = `POS DAYUNG #${state.questionIndex + 1} / ${TOTAL_QUESTIONS}`;
            document.getElementById('raceQuestionText').textContent = qObj.q;

            const feedbackEl = document.getElementById('raceQuizFeedback');
            feedbackEl.classList.add('hidden');

            const grid = document.getElementById('raceOptionsGrid');
            grid.innerHTML = '';

            qObj.options.forEach((optText, idx) => {
                const btn = document.createElement('button');
                btn.className = `w-full text-left px-3.5 py-2.5 rounded-2xl bg-slate-800/95 border-2 text-white font-bold text-xs md:text-sm transition transform flex items-center justify-between ${
                    isMyTurn ? 'hover:bg-blue-600/35 border-slate-600 hover:border-blue-400 active:scale-98 cursor-pointer' : 'border-slate-700 opacity-40 cursor-not-allowed'
                }`;
                btn.disabled = !isMyTurn;
                btn.innerHTML = `<span>${optText}</span>`;
                if (isMyTurn) {
                    btn.addEventListener('click', () => handleQuizAnswer(idx, btn, qObj));
                }
                grid.appendChild(btn);
            });
        }

        function handleQuizAnswer(chosenIdx, btnEl, qObj) {
            if (state.quizLocked || !state.isMyTurn) return;
            state.quizLocked = true;

            const myBoat = state.boats.find((b) => b.id === state.player.teamId);
            const feedbackEl = document.getElementById('raceQuizFeedback');
            feedbackEl.classList.remove('hidden');

            const isCorrect = (chosenIdx === qObj.correct);
            state.player.answeredCount++;

            // Catat record jawaban untuk review pedagogis di modal akhir
            state.answersRecord.push({
                question: qObj.q,
                selectedOption: qObj.options[chosenIdx] || '',
                correctKey: qObj.options[qObj.correct] || '',
                isCorrect: isCorrect,
                explanation: qObj.explanation || ''
            });

            // Kirim progres task ke server backend
            if (ROOM_CODE !== 'DEMO99') {
                fetch(`/game/${encodeURIComponent(ROOM_CODE)}/submit-task`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({
                        task_id: `q_${state.questionIndex}`,
                        option_index: chosenIdx,
                        is_correct: isCorrect,
                        score: state.player.score,
                        tasks_completed: state.player.answeredCount
                    })
                }).catch(() => {});
            }

            // Broadcast ke teman sekelas melalui WebSocket whisper
            if (window.Echo) {
                try {
                    window.Echo.join('game.' + ROOM_CODE).whisper('boat_boost', {
                        teamId: state.player.teamId,
                        isCorrect: isCorrect,
                        playerName: state.player.name,
                        chosenIdx: chosenIdx,
                        qIdx: state.questionIndex
                    });
                } catch (e) {}
            }

            const nextPos = state.questionIndex + 1;
            const targetM = Math.min(TRACK_LENGTH_METERS, nextPos * METERS_PER_QUESTION);

            if (isCorrect) {
                SoundFX.playCorrectBoost();
                state.player.score += 100;
                state.player.correctCount++;
                document.getElementById('hudScoreText').textContent = `${state.player.score} Poin`;

                if (myBoat) {
                    myBoat.score += 100;
                    myBoat.targetMeters = targetM;
                    triggerDragonTurboVFX(myBoat, `🐉 JAWABAN TERSIMPAN! Menembus Pos #${nextPos} (+100m Turbo)`);
                }

                btnEl.className = 'w-full text-left px-3.5 py-2.5 rounded-2xl bg-emerald-600/45 border-2 border-emerald-400 text-white font-extrabold text-xs md:text-sm flex items-center justify-between';
                btnEl.innerHTML += `<span>✓ TERSIMPAN</span>`;

                feedbackEl.className = 'mt-2.5 py-1.5 px-3 rounded-xl text-xs font-extrabold text-center bg-emerald-500/25 border border-emerald-400 text-emerald-200';
                feedbackEl.textContent = `✓ Jawaban Tersimpan (+100 Poin)! Kunci & pembahasan lengkap dapat dilihat di akhir balapan.`;

                setTimeout(() => {
                    state.questionIndex++;
                    updateEtapeProgressUI();
                    if (state.questionIndex >= TOTAL_QUESTIONS && myBoat) {
                        myBoat.targetMeters = TRACK_LENGTH_METERS;
                    }
                    loadNextQuestion();
                }, 950);
            } else {
                SoundFX.playError();
                if (myBoat) {
                    myBoat.comboStreak = 0;
                    myBoat.crew[1].emoji = '💦';
                    myBoat.crew[1].emojiTimer = 90;
                    myBoat.targetMeters = targetM;
                    myBoat.boostVelocity = 2.2;
                    spawnWaterSplash(myBoat.x + 10, myBoat.y + 22, 14, 1.3);
                    spawnFloatingText(myBoat.x, myBoat.y - 55, `Pos #${nextPos} Dilewati`, '#38bdf8');
                }

                btnEl.className = 'w-full text-left px-3.5 py-2.5 rounded-2xl bg-sky-600/45 border-2 border-sky-400 text-white font-extrabold text-xs md:text-sm flex items-center justify-between';
                btnEl.innerHTML += `<span>✓ TERSIMPAN</span>`;

                feedbackEl.className = 'mt-2.5 py-1.5 px-3 rounded-xl text-xs font-extrabold text-center bg-sky-500/25 border border-sky-400 text-sky-200';
                feedbackEl.textContent = `✓ Jawaban Tersimpan (+0 Poin). Kunci & pembahasan lengkap dapat dilihat di akhir balapan.`;

                setTimeout(() => {
                    state.questionIndex++;
                    updateEtapeProgressUI();
                    if (state.questionIndex >= TOTAL_QUESTIONS && myBoat) {
                        myBoat.targetMeters = TRACK_LENGTH_METERS;
                    }
                    loadNextQuestion();
                }, 1150);
            }
        }

        function handleTeammateAnswer(chosenIdx, isCorrect, responderName) {
            state.quizLocked = true;
            const myBoat = state.boats.find((b) => b.id === state.player.teamId);
            const feedbackEl = document.getElementById('raceQuizFeedback');
            feedbackEl.classList.remove('hidden');

            const grid = document.getElementById('raceOptionsGrid');
            if (grid && grid.children[chosenIdx]) {
                const btn = grid.children[chosenIdx];
                btn.className = isCorrect
                    ? 'w-full text-left px-3.5 py-2.5 rounded-2xl bg-emerald-600/45 border-2 border-emerald-400 text-white font-extrabold text-xs md:text-sm flex items-center justify-between'
                    : 'w-full text-left px-3.5 py-2.5 rounded-2xl bg-sky-600/45 border-2 border-sky-400 text-white font-extrabold text-xs md:text-sm flex items-center justify-between';
                btn.innerHTML += `<span>✓ TERSIMPAN</span>`;
            }

            const nextPos = state.questionIndex + 1;
            const targetM = Math.min(TRACK_LENGTH_METERS, nextPos * METERS_PER_QUESTION);

            if (isCorrect) {
                SoundFX.playCorrectBoost();
                state.player.score += 100;
                document.getElementById('hudScoreText').textContent = `${state.player.score} Poin`;
                if (myBoat) {
                    myBoat.score += 100;
                    myBoat.targetMeters = targetM;
                    triggerDragonTurboVFX(myBoat, `🐉 ${responderName}: JAWABAN TEPAT! Menembus Pos #${nextPos}`);
                }
                feedbackEl.className = 'mt-2.5 py-1.5 px-3 rounded-xl text-xs font-extrabold text-center bg-emerald-500/25 border border-emerald-400 text-emerald-200';
                feedbackEl.textContent = `🎉 Jawaban Tepat oleh ${responderName}! Semburan Naga Perahu aktif (+100 Poin)!`;

                setTimeout(() => {
                    state.questionIndex++;
                    updateEtapeProgressUI();
                    if (state.questionIndex >= TOTAL_QUESTIONS && myBoat) {
                        myBoat.targetMeters = TRACK_LENGTH_METERS;
                    }
                    loadNextQuestion();
                }, 950);
            } else {
                SoundFX.playError();
                if (myBoat) {
                    myBoat.comboStreak = 0;
                    myBoat.targetMeters = targetM;
                    myBoat.boostVelocity = 2.2;
                    spawnWaterSplash(myBoat.x + 10, myBoat.y + 22, 14, 1.3);
                }
                feedbackEl.className = 'mt-2.5 py-1.5 px-3 rounded-xl text-xs font-extrabold text-center bg-rose-500/25 border border-rose-400 text-rose-200';
                feedbackEl.textContent = `❌ Kurang tepat oleh ${responderName}! Giliran berpindah ke pos berikutnya.`;

                setTimeout(() => {
                    state.questionIndex++;
                    updateEtapeProgressUI();
                    if (state.questionIndex >= TOTAL_QUESTIONS && myBoat) {
                        myBoat.targetMeters = TRACK_LENGTH_METERS;
                    }
                    loadNextQuestion();
                }, 1150);
            }
        }

        /* ================= 11. MODAL KUSTOMISASI & KLASEMEN ================= */
        function renderLobbySelections() {
            const teamGrid = document.getElementById('teamSelectGrid');
            teamGrid.innerHTML = '';

            TEAM_BOATS_CONFIG.forEach((team) => {
                const isSelected = state.player.teamId === team.id;
                const card = document.createElement('button');
                card.type = 'button';
                card.className = `p-3 rounded-2xl border-2 text-left transition flex flex-col justify-between ${
                    isSelected
                        ? 'bg-blue-600/25 border-blue-400 shadow-lg shadow-blue-500/20'
                        : 'bg-slate-900/75 border-slate-700 hover:border-slate-500'
                }`;

                card.innerHTML = `
                    <div class="flex items-center justify-between w-full mb-1.5">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold text-white" style="background:${team.badgeColor}">
                            JALUR #${team.id}
                        </span>
                        ${isSelected ? '<span class="text-xs font-extrabold text-blue-300">✓ Tim Kamu</span>' : ''}
                    </div>
                    <div class="font-extrabold text-sm text-white">${team.name}</div>
                    <div class="text-[11px] text-slate-400 mb-2">${team.motto}</div>
                    <div class="text-[10px] text-slate-300 bg-slate-950/70 rounded-lg px-2 py-1 border border-slate-800 truncate">
                        Kru: ${team.crewNames.join(', ')}
                    </div>
                `;

                card.addEventListener('click', () => {
                    SoundFX.playTone(520, 'triangle', 0.08, 0.1);
                    state.player.teamId = team.id;
                    renderLobbySelections();
                });
                teamGrid.appendChild(card);
            });

            const charGrid = document.getElementById('charSelectGrid');
            charGrid.innerHTML = '';

            CREW_AVATARS.forEach((av) => {
                const isSelected = state.player.avatar.id === av.id;
                const card = document.createElement('button');
                card.type = 'button';
                card.className = `p-3 rounded-2xl border-2 text-center transition flex flex-col items-center ${
                    isSelected
                        ? 'bg-blue-600/25 border-blue-400 shadow-lg shadow-blue-500/20'
                        : 'bg-slate-900/75 border-slate-700 hover:border-slate-500'
                }`;

                const pCanvas = document.createElement('canvas');
                pCanvas.width = 56;
                pCanvas.height = 60;
                pCanvas.className = 'w-14 h-14 mb-1';
                const pCtx = pCanvas.getContext('2d');
                pCtx.imageSmoothingEnabled = false;
                drawPixelCharacter(pCtx, 28, 34, 2.3, av, 0, false, 0);

                card.appendChild(pCanvas);
                const labelDiv = document.createElement('div');
                labelDiv.innerHTML = `
                    <div class="font-bold text-xs text-white">${av.name}</div>
                    <div class="text-[10px] text-amber-300 font-semibold mt-0.5">${av.role}</div>
                `;
                card.appendChild(labelDiv);

                card.addEventListener('click', () => {
                    SoundFX.playTone(600, 'triangle', 0.08, 0.1);
                    state.player.avatar = av;
                    renderLobbySelections();
                    updateHudAvatar();
                });

                charGrid.appendChild(card);
            });
        }

        function updateHudAvatar() {
            const hudCanvas = document.getElementById('hudAvatarCanvas');
            const hCtx = hudCanvas.getContext('2d');
            hCtx.clearRect(0, 0, hudCanvas.width, hudCanvas.height);
            hCtx.imageSmoothingEnabled = false;
            drawPixelCharacter(hCtx, 22, 27, 1.9, state.player.avatar, 0, false, 0);
        }

        function renderLaneSwitcherBar() {
            const container = document.getElementById('laneSwitcherContainer');
            container.innerHTML = '';

            state.boats.forEach((boat) => {
                const btn = document.createElement('button');
                const isFocused = state.focusedLaneId === boat.id;
                const isMyTeam = boat.id === state.player.teamId;

                btn.className = `w-8 h-8 md:w-9 md:h-9 rounded-xl border-2 font-extrabold text-xs md:text-sm transition flex items-center justify-center relative ${
                    isFocused
                        ? 'lane-badge-active'
                        : 'bg-slate-800/90 border-slate-600 text-slate-300 hover:border-slate-400'
                }`;
                btn.textContent = boat.id;
                btn.title = `Kamera ke Jalur #${boat.id}: ${boat.name}`;

                if (isMyTeam) {
                    const dot = document.createElement('span');
                    dot.className = 'absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-amber-400 border border-slate-900';
                    btn.appendChild(dot);
                }

                btn.addEventListener('click', () => {
                    SoundFX.playTone(580, 'sine', 0.07, 0.09);
                    state.focusedLaneId = boat.id;
                    renderLaneSwitcherBar();
                    showToast('🎥', `Kamera menyorot Perahu #${boat.id} (${boat.name})`);
                });

                container.appendChild(btn);
            });

            const guruBtn = document.createElement('button');
            guruBtn.className = `px-2.5 h-8 md:h-9 rounded-xl border-2 font-extrabold text-xs transition flex items-center justify-center ${
                state.focusedLaneId === 5
                    ? 'lane-badge-active'
                    : 'bg-slate-800/90 border-slate-600 text-slate-300 hover:border-slate-400'
            }`;
            guruBtn.textContent = '📣 Guru';
            guruBtn.title = 'Sorot Perahu Wasit Guru';
            guruBtn.addEventListener('click', () => {
                state.focusedLaneId = 5;
                renderLaneSwitcherBar();
                showToast('📣', 'Kamera menyorot Perahu Wasit Guru');
            });
            container.appendChild(guruBtn);
        }

        function openStandingsModal(isFinishCelebration = false) {
            const modal = document.getElementById('standingsModal');
            const list = document.getElementById('standingsList');
            document.getElementById('standingsTitle').textContent = isFinishCelebration
                ? '🏆 Podium Hasil Akhir Balap Perahu!'
                : '🏆 Klasemen Sementara Balap Perahu';

            const sortedBoats = [...state.boats].sort((a, b) => {
                if (a.finishRank && b.finishRank) return a.finishRank - b.finishRank;
                if (a.finishRank) return -1;
                if (b.finishRank) return 1;
                return b.distanceMeters - a.distanceMeters;
            });

            list.innerHTML = sortedBoats
                .map((b, idx) => {
                    const isMe = b.id === state.player.teamId;
                    const medal = idx === 0 ? '🥇' : idx === 1 ? '🥈' : idx === 2 ? '🥉' : `#${idx + 1}`;
                    return `
                        <div class="flex items-center justify-between p-3.5 rounded-2xl border-2 ${
                            isMe ? 'bg-blue-600/25 border-blue-400' : 'bg-slate-900/85 border-slate-700'
                        }">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-600 font-extrabold text-base flex items-center justify-center">
                                    ${medal}
                                </span>
                                <div>
                                    <div class="font-extrabold text-sm text-white flex items-center gap-2">
                                        <span>Perahu #${b.id} • ${b.name}</span>
                                        ${isMe ? '<span class="px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-extrabold">TIM KAMU</span>' : ''}
                                    </div>
                                    <div class="text-xs text-slate-400 mt-0.5">
                                        Kru: ${b.crew.map((c) => c.name).join(', ')}
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-extrabold text-amber-300 text-sm">${Math.floor(b.distanceMeters)}m / ${TRACK_LENGTH_METERS}m</div>
                                <div class="text-[11px] text-emerald-300 font-bold">${b.score} Poin Tim</div>
                            </div>
                        </div>
                    `;
                })
                .join('');

            // Tampilkan review lengkap pembahasan & kunci jawaban jika balapan telah usai
            const reviewWrap = document.getElementById('standingsReviewWrap');
            const reviewList = document.getElementById('standingsReviewList');
            const reviewCount = document.getElementById('standingsReviewCount');

            if (isFinishCelebration && state.answersRecord && state.answersRecord.length > 0 && reviewWrap && reviewList) {
                reviewWrap.classList.remove('hidden');
                if (reviewCount) reviewCount.textContent = `${state.answersRecord.length} Soal Selesai`;
                reviewList.innerHTML = state.answersRecord.map((item, idx) => `
                    <div class="p-2.5 rounded-xl border ${item.isCorrect ? 'bg-emerald-500/10 border-emerald-500/25' : 'bg-rose-500/10 border-rose-500/25'} space-y-1">
                        <div class="flex items-start justify-between gap-1.5">
                            <span class="font-bold text-white text-xs leading-snug">#${idx + 1}. ${item.question}</span>
                            <span class="shrink-0 text-[10px] px-1.5 py-0.5 rounded font-black ${item.isCorrect ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300'}">
                                ${item.isCorrect ? '✓ Benar (+100 Poin)' : '✗ Salah (0 Poin)'}
                            </span>
                        </div>
                        <div class="text-[11px] space-y-0.5 text-left">
                            <div class="text-slate-300">Jawabanmu: <span class="font-bold ${item.isCorrect ? 'text-emerald-300' : 'text-rose-300'}">${item.selectedOption}</span></div>
                            <div class="text-emerald-300 font-medium">Kunci: ✓ ${item.correctKey}</div>
                        </div>
                        ${item.explanation ? `<div class="mt-1 pt-1 border-t border-white/5 text-[10px] text-slate-300 leading-relaxed"><span class="text-amber-300 font-semibold">Pembahasan:</span> ${item.explanation}</div>` : ''}
                    </div>
                `).join('');
            } else if (reviewWrap) {
                reviewWrap.classList.add('hidden');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function showToast(icon, text) {
            const banner = document.getElementById('toastBanner');
            document.getElementById('toastIcon').textContent = icon;
            document.getElementById('toastText').textContent = text;
            banner.classList.remove('opacity-0', '-translate-y-2');
            banner.classList.add('opacity-100', 'translate-y-0');
            clearTimeout(banner._timer);
            banner._timer = setTimeout(() => {
                banner.classList.add('opacity-0', '-translate-y-2');
                banner.classList.remove('opacity-100', 'translate-y-0');
            }, 2500);
        }

        /* ================= 12. EVENT LISTENERS & INITIALIZATION ================= */
        document.getElementById('triggerDragonVfxBtn').addEventListener('click', () => {
            const targetBoat = state.boats.find((b) => b.id === state.player.teamId) || state.boats[0];
            if (targetBoat) {
                state.focusedLaneId = targetBoat.id;
                renderLaneSwitcherBar();
                triggerDragonTurboVFX(targetBoat, '🐉 SEMBURAN API NAGA & GELOMBANG TURBO!');
                showToast('🐉', `Efek Semburan Api Naga & Ombak Turbo diaktifkan pada Perahu ${targetBoat.name}!`);
            }
        });

        document.querySelectorAll('.emoji-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const emoji = btn.getAttribute('data-emoji');
                SoundFX.playEmoji();
                const myBoat = state.boats.find((b) => b.id === state.player.teamId);
                if (myBoat) {
                    myBoat.crew[1].emoji = emoji;
                    myBoat.crew[1].emojiTimer = 140;
                    spawnWaterSplash(myBoat.x, myBoat.y + 20, 8, 1.2);
                }
                setTimeout(() => {
                    state.guruBoat.emoji = emoji;
                    state.guruBoat.emojiTimer = 130;
                }, 400);

                if (window.Echo) {
                    try {
                        window.Echo.join('game.' + ROOM_CODE).whisper('boat_emoji', {
                            teamId: state.player.teamId,
                            emoji: emoji
                        });
                    } catch (e) {}
                }
            });
        });

        let quizVisible = true;
        document.getElementById('toggleQuizPanelBtn').addEventListener('click', () => {
            quizVisible = !quizVisible;
            const wrapper = document.getElementById('quizConsoleWrapper');
            const label = document.getElementById('toggleQuizPanelLabel');
            if (quizVisible) {
                wrapper.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-8');
                label.textContent = 'Sembunyikan Soal';
            } else {
                wrapper.classList.add('opacity-0', 'pointer-events-none', 'translate-y-8');
                label.textContent = 'Tampilkan Soal Kuis';
            }
        });

        document.getElementById('openStandingsBtn').addEventListener('click', () => openStandingsModal(false));
        document.getElementById('closeStandingsBtn').addEventListener('click', () => {
            document.getElementById('standingsModal').classList.add('hidden');
            document.getElementById('standingsModal').classList.remove('flex');
        });

        document.getElementById('restartRaceBtn').addEventListener('click', () => {
            SoundFX.playCorrectBoost();
            document.getElementById('standingsModal').classList.add('hidden');
            document.getElementById('standingsModal').classList.remove('flex');
            initBoatsAndTrack();
            showToast('🚣', 'Ronde Balap Perahu Baru Dimulai!');
        });

        document.getElementById('openLobbyBtn').addEventListener('click', () => {
            document.getElementById('lobbyModal').classList.remove('hidden');
            document.getElementById('lobbyModal').classList.add('flex');
        });

        document.getElementById('closeLobbyTopBtn').addEventListener('click', () => {
            document.getElementById('lobbyModal').classList.add('hidden');
            document.getElementById('lobbyModal').classList.remove('flex');
        });

        document.getElementById('startRaceBtn').addEventListener('click', () => {
            SoundFX.playCorrectBoost();
            const nameVal = document.getElementById('playerNameInput').value.trim() || '{{ $pName }}';
            state.player.name = nameVal;

            document.getElementById('hudPlayerName').textContent = nameVal;
            updateHudAvatar();
            initBoatsAndTrack();

            document.getElementById('lobbyModal').classList.add('hidden');
            document.getElementById('lobbyModal').classList.remove('flex');
            showToast('🚣', `Selamat berlomba di Perahu #${state.player.teamId}, ${nameVal}!`);
        });

        /* ================= 13. REAL-TIME MULTIPLAYER SYNC (REVERB) ================= */
        const onSessionEnd = () => {
            if (!IS_HOST) {
                if (typeof window.showSessionClosedModal === 'function') {
                    window.showSessionClosedModal(3);
                } else {
                    window.location.href = "{{ url('/') }}";
                }
            }
        };

        if (window.Echo && ROOM_CODE !== 'DEMO99') {
            try {
                const echoChannel = window.Echo.join('game.' + ROOM_CODE);
                echoChannel.here((members) => {
                    const teammates = members.filter(m => m.team === state.player.teamId).map(m => m.name);
                    state.onlineTeamMembers = teammates;
                    loadNextQuestion();
                })
                .joining((member) => {
                    if (member.team === state.player.teamId && !state.onlineTeamMembers.includes(member.name)) {
                        state.onlineTeamMembers.push(member.name);
                        loadNextQuestion();
                    }
                })
                .leaving((member) => {
                    if (member.team === state.player.teamId) {
                        state.onlineTeamMembers = state.onlineTeamMembers.filter(n => n !== member.name);
                        loadNextQuestion();
                    }
                })
                .listenForWhisper('boat_boost', (data) => {
                    if (!data || !data.teamId) return;
                    const b = state.boats.find((boat) => boat.id === data.teamId);
                    if (data.teamId === state.player.teamId) {
                        if (data.qIdx === state.questionIndex) {
                            handleTeammateAnswer(data.chosenIdx, data.isCorrect, data.playerName);
                        }
                    } else if (b) {
                        const targetM = Math.min(TRACK_LENGTH_METERS, (data.qIdx + 1) * METERS_PER_QUESTION);
                        b.targetMeters = targetM;
                        if (data.isCorrect) {
                            b.score += 100;
                            b.comboStreak++;
                            b.boostVelocity = 8.5;
                            triggerDragonTurboVFX(b, `🐉 Tim ${b.name}: Jawaban Tepat! (+100m Turbo)`);
                        } else {
                            b.comboStreak = 0;
                            b.boostVelocity = 2.0;
                            spawnWaterSplash(b.x, b.y + 20, 8, 1.2);
                        }
                    }
                });

                echoChannel.listenForWhisper('boat_emoji', (data) => {
                    if (!data || !data.teamId || data.teamId === state.player.teamId) return;
                    const b = state.boats.find((boat) => boat.id === data.teamId);
                    if (b && b.crew && b.crew[1]) {
                        b.crew[1].emoji = data.emoji;
                        b.crew[1].emojiTimer = 140;
                        spawnWaterSplash(b.x, b.y + 20, 8, 1.1);
                    }
                });

                echoChannel.listenForWhisper('game-ended', onSessionEnd);
                echoChannel.listen('.GameSessionFinished', onSessionEnd);
            } catch (err) {
                console.warn('Realtime channel error:', err);
            }
        }

        window.onload = function () {
            renderLobbySelections();
            updateHudAvatar();
            initBoatsAndTrack();

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            function animateLoop() {
                updateRaceSimulation();
                renderScene();
                requestAnimationFrame(animateLoop);
            }
            animateLoop();
        };
    </script>
</body>
</html>

