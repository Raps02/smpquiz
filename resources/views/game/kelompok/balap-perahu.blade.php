@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Balap Perahu Beregu - Regatta Kuis';
    $currentUser = auth()->user();
    $pName = $playerName ?? ($currentUser->name ?? (session('student_name') ?? 'Pemain Murid'));
    // Tim & nama di sesi asli dikunci ke data server; ?team= hanya untuk demo DEMO99.
    $serverTeamId = (int) ($player->team ?? session('player_team') ?? 0);
    $playerTeamId = (int) ($roomCode === 'DEMO99' ? request('team', $serverTeamId ?: 2) : $serverTeamId);
    // Belum dibagi kelompok (tim 0): perahu ditentukan dari ID peserta, sama seperti di layar guru
    // (ganjil = perahu 1, genap = perahu 2), agar murid tidak "hilang" di proyektor.
    if ($playerTeamId < 1 || $playerTeamId > 8) {
        $pid = (int) session('participant_id');
        $playerTeamId = $pid > 0 ? ($pid % 2 === 1 ? 1 : 2) : 2;
    }
    // Status host ditentukan controller (pemilik sesi / admin). Parameter URL `?host=1` tidak lagi dipercaya.
    $isHostUser = ! empty($isHost);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>window.qmEsc = window.qmEsc || function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {"&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"}[c]; }); };</script>
    <title>🚣 Balap Perahu Beregu - {{ $roomTitle }} - PIN #{{ $roomCode }} | QuizMaster</title>
    @include('partials.prevent-back-cache')
    @include('partials.broadcasting-config')
    @vite(['resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">

    <!-- Tailwind CSS CDN Fallback & Lucide -->
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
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
    {{-- Popup giliran & jeda setelah jawaban salah (lihat public/js/qm-play-aids.js) --}}
    <script src="{{ asset('js/qm-play-aids.js') }}?v={{ @filemtime(public_path('js/qm-play-aids.js')) }}"></script>
</head>
<body class="relative w-screen h-screen overflow-hidden select-none">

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
                        Semua anggota menjawab soal di perangkat masing-masing. Makin banyak jawaban benar tim, makin cepat perahu menuju garis finis 1.000 m.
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
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-600 text-amber-300 font-bold">Setiap jawaban benar anggota tim memajukan perahu</span>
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
    <div id="legacyTopHud" class="fixed top-3 left-3 right-3 z-20 flex flex-wrap items-start justify-between gap-2.5 pointer-events-none">
        <div class="flex flex-wrap items-center gap-2.5 pointer-events-auto">
            <!-- Profile Card -->
            <div id="legacyProfileCard" class="hud-card rounded-2xl px-3.5 py-2.5 flex items-center gap-3 min-w-[195px] shadow-xl">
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

            <!-- Pilihan kamera: hanya untuk guru (murid otomatis mengikuti perahunya sendiri) -->
            @if($isHostUser)
            <div class="hud-card rounded-2xl px-3.5 py-2.5 flex items-center gap-2.5 shadow-xl">
                <div class="text-[10px] font-extrabold uppercase leading-tight text-slate-300 tracking-wider pr-1">
                    KAMERA
                </div>
                <div id="laneSwitcherContainer" class="flex items-center gap-1.5"></div>
            </div>
            @endif

            <!-- Distance, Speed & VFX Status Pill -->
            <div id="legacyStatsPill" class="hud-card rounded-2xl px-3.5 py-2 hidden xl:flex items-center gap-3 text-white shadow-xl">
                <div class="text-center px-2 border-r border-slate-700">
                    <div class="text-[10px] uppercase font-bold text-slate-400">Jarak Tim</div>
                    <div id="hudDistanceText" class="text-sm font-extrabold text-sky-300 font-mono">0m / 1000m</div>
                </div>
                <div class="text-center px-2 border-r border-slate-700">
                    <div class="text-[10px] uppercase font-bold text-slate-400">Benar Tim</div>
                    <div id="hudKnotsText" class="text-sm font-extrabold text-emerald-300 font-mono">0</div>
                </div>
                <div class="text-center px-2">
                    <div class="text-[10px] uppercase font-bold text-slate-400">Posisi</div>
                    <div id="hudComboText" class="text-sm font-extrabold text-amber-300 font-mono">#1</div>
                </div>
            </div>
        </div>

        <div id="legacyTopButtons" class="flex flex-wrap items-center gap-2 pointer-events-auto ml-auto">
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
    <div id="quizConsoleWrapper" class="fixed bottom-16 md:bottom-4 left-1/2 -translate-x-1/2 z-30 w-[95%] max-w-2xl pointer-events-auto transition-all duration-300">
        <div class="hud-card rounded-3xl p-3.5 md:p-4 text-white border-2 border-blue-400/50 shadow-2xl">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-700/80">
                <div class="flex items-center gap-2">
                    <span id="quizNumberBadge" class="px-2.5 py-1 rounded-xl bg-blue-600 text-white font-extrabold text-xs shadow">
                        SOAL 1
                    </span>
                    <span id="relayStatusBadge" class="text-xs font-bold text-amber-300 flex items-center gap-1">
                        <span>Jawab benar = perahu tim maju</span>
                    </span>
                </div>

            </div>

            <div id="raceQuestionText" class="text-xs sm:text-sm md:text-base font-bold text-white leading-snug mb-2.5 bg-slate-900/85 px-3.5 py-2.5 rounded-2xl border border-slate-700/90">
                Memuat soal...
            </div>

            <div id="raceOptionsGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-2"></div>

            <div id="raceQuizFeedback" class="hidden mt-2.5 py-1.5 px-3 rounded-xl text-xs font-extrabold text-center"></div>
        </div>
    </div>

    <!-- Floating Emoji Reaction Bar -->
    <div id="emojiBar" class="fixed bottom-3 left-3 z-20 hud-card rounded-2xl px-2.5 py-1.5 flex items-center gap-2 shadow-2xl">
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
    <div id="minimapPanel" class="fixed bottom-3 right-3 z-20 w-44 md:w-52 rounded-2xl overflow-hidden border-2 border-slate-500/80 shadow-2xl bg-[#3c4453]">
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

            <div id="standingsList" class="space-y-3 max-h-80 overflow-y-auto pr-1 mb-5"></div>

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
    @include('game.partials.hud', ['hud' => [
        'name' => $pName,
        'stats' => [
            ['label' => 'Jarak tim', 'source' => '#hudDistanceText', 'value' => '0m'],
            ['label' => 'Benar tim', 'source' => '#hudKnotsText', 'value' => '0'],
            ['label' => 'Posisi', 'source' => '#hudComboText', 'value' => '#1'],
            ['label' => 'Poin', 'source' => '#hudScoreText', 'value' => '0', 'number' => true],
        ],
        'buttons' => [
            ['icon' => 'question', 'label' => 'Tampilkan / sembunyikan soal', 'target' => '#toggleQuizPanelBtn'],
            ['icon' => 'trophy', 'label' => 'Klasemen', 'target' => '#openStandingsBtn'],
            ['icon' => 'swap', 'label' => 'Ganti perahu / karakter', 'target' => '#openLobbyBtn'],
        ],
        // Kartu profil, statistik & tombol lama digantikan HUD; pilihan kamera guru tetap, tepat di bawah HUD.
        'hide' => ['#legacyProfileCard', '#legacyStatsPill', '#legacyTopButtons'],
        'belowHud' => ['#legacyTopHud'],
        'more' => ['#emojiBar', '#minimapPanel'],
    ]])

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
        // Model karakter: seragam sekolah + rompi pelampung warna tim.
        const CREW_AVATARS = [
            { id: 'peci', name: 'Peci Hitam', role: 'Pendayung', skin: '#a0673f', hair: '#2b1a10', hatType: 'peci', hatColor: '#111827' },
            { id: 'kerudung', name: 'Kerudung Putih', role: 'Pendayung', skin: '#c68a5c', hair: '#2b1a10', hatType: 'hijab', hatColor: '#f1f5f9' },
            { id: 'topi', name: 'Topi Sekolah', role: 'Pendayung', skin: '#8d5534', hair: '#1f140c', hatType: 'cap', hatColor: '#1e3a8a' },
            { id: 'kerudung-biru', name: 'Kerudung Biru', role: 'Pendayung', skin: '#b07548', hair: '#2b1a10', hatType: 'hijab', hatColor: '#38bdf8' },
            { id: 'rambut', name: 'Ikat Kepala', role: 'Pendayung', skin: '#9c623e', hair: '#3b2214', hatType: 'bandana', hatColor: '#dc2626' }
        ];
        const GURU_AVATAR = { skin: '#a0673f', hair: '#2b1a10', hatType: 'peci', hatColor: '#111827' };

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
                crewNames: ['Raka', 'Dinda', 'Fajar', 'Sinta']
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
                crewNames: ['Budi', 'Ayu', 'Citra', 'Deni']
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
                crewNames: ['Arya', 'Nadia', 'Reza', 'Putri']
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
                crewNames: ['Galih', 'Tiara', 'Bagas', 'Laras']
            },
            { id: 5, name: 'Ungu Nusa', motto: 'Bersatu Kita Laju', hullPrimary: '#7c3aed', hullSecondary: '#4c1d95', trimGold: '#fde047', woodDeck: '#78350f', sailColor: '#a78bfa', badgeColor: '#8b5cf6', crewNames: ['Eko', 'Fina', 'Gita', 'Hadi'] },
            { id: 6, name: 'Jingga Bahari', motto: 'Pantang Mundur', hullPrimary: '#ea580c', hullSecondary: '#7c2d12', trimGold: '#fef08a', woodDeck: '#5c2808', sailColor: '#fb923c', badgeColor: '#f97316', crewNames: ['Indra', 'Juli', 'Kiki', 'Lutfi'] },
            { id: 7, name: 'Toska Lautan', motto: 'Tenang & Pasti', hullPrimary: '#0e7490', hullSecondary: '#164e63', trimGold: '#fde047', woodDeck: '#78350f', sailColor: '#22d3ee', badgeColor: '#06b6d4', crewNames: ['Maya', 'Nino', 'Omar', 'Prita'] },
            { id: 8, name: 'Mutiara Merah Muda', motto: 'Cermat & Lincah', hullPrimary: '#be185d', hullSecondary: '#831843', trimGold: '#fde047', woodDeck: '#78350f', sailColor: '#f472b6', badgeColor: '#ec4899', crewNames: ['Qori', 'Rani', 'Sari', 'Tono'] }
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

        const TRACK_LENGTH_METERS = 1000;
        const PIXELS_PER_METER = 7.5;
        const START_X = 340;
        const FINISH_X = START_X + TRACK_LENGTH_METERS * PIXELS_PER_METER;

        const ROOM_CODE = "{{ $roomCode }}";
        const IS_HOST = {{ $isHostUser ? 'true' : 'false' }};
        // Mode penonton: guru di sesi asli hanya memantau perahu (tidak menjawab / mengirim emoji).
        const IS_SPECTATOR = IS_HOST && !!ROOM_CODE && ROOM_CODE !== 'DEMO99';
        // Sesi asli: perahu (tim) & nama murid mengikuti data server. Giliran mendayung dicocokkan
        // berdasarkan nama, sehingga mengganti nama/perahu di klien bisa dipakai menjawab atas nama teman.
        const IDENTITY_LOCKED = !!ROOM_CODE && ROOM_CODE !== 'DEMO99';
        // Sub-Room aktif: channel realtime khusus arena (mis. ".a2"), ditentukan server.
        const ARENA_SUFFIX = "{{ $arenaChannelSuffix ?? '' }}";
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const IS_DEMO = !ROOM_CODE || ROOM_CODE === 'DEMO99';
        const MY_PARTICIPANT_ID = @json(session('participant_id'));
        const PROGRESS_URL = `/game/${encodeURIComponent(ROOM_CODE)}/sync-progress`;
        // Guru membuka satu arena Sub-Room (?arena=N): progres hanya dari murid arena itu.
        const ARENA_FILTER = ARENA_SUFFIX ? (parseInt(ARENA_SUFFIX.replace(/\D/g, ''), 10) || null) : null;
        const LANE_TOP = 280;
        const LANE_H = 120;

        /* ================= 4. STATE SIMULASI REGATTA ================= */
        const state = {
            player: {
                name: @json($pName),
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
            teamData: {},
            demoTeams: null,
            quizStarted: false,
            myDone: false,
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
            boat.dragonBreathTimer = 85;
            state.screenShake = 8;
            state.speedLinesTimer = 60;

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

            const me = myCrewMember(boat);
            if (me) { me.emoji = '🔥'; me.emojiTimer = 120; }

            spawnFloatingText(
                boat.x + 200,
                boat.y - 14,
                customBannerText || '🐉 Perahu maju!',
                '#fde047'
            );
        }

        function spawnDragonBreathFrame(boat) {
            const mouthX = boat.x + 150;
            const mouthY = boat.y - 50;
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

        /* ================= 6. TIM, PERAHU & PROGRES ================= */
        // Alur kelompok: semua anggota menjawab soal di perangkat masing-masing.
        // Jarak perahu = jawaban benar tim / (anggota x jumlah soal) x 1000 m, jadi besar tim tidak berpengaruh.
        function hashName(text) {
            let h = 0;
            const s = String(text || '');
            for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0;
            return h;
        }

        function teamConfig(teamId) {
            return TEAM_BOATS_CONFIG.find((c) => c.id === teamId) || TEAM_BOATS_CONFIG[0];
        }

        function activeTeamIds() {
            if (IS_DEMO) return [1, 2, 3, 4];
            const ids = new Set(Object.keys(state.teamData).map(Number).filter((t) => t >= 1 && t <= TEAM_BOATS_CONFIG.length));
            if (!IS_SPECTATOR) ids.add(state.player.teamId);
            if (ids.size === 0) { ids.add(1); ids.add(2); }
            return [...ids].sort((a, b) => a - b);
        }

        function teamMemberNames(teamId) {
            const td = state.teamData[teamId];
            let names = td ? td.members.map((m) => m.name) : (IS_DEMO ? [...teamConfig(teamId).crewNames] : []);
            const isMine = !IS_SPECTATOR && teamId === state.player.teamId;
            if (isMine) {
                const mine = td ? td.members.find((m) => String(m.id) === String(MY_PARTICIPANT_ID) || m.id === 'me') : null;
                names = names.filter((n) => n !== (mine ? mine.name : state.player.name));
                names.unshift(state.player.name);
            }
            return names;
        }

        function buildCrew(teamId) {
            const isMine = !IS_SPECTATOR && teamId === state.player.teamId;
            return teamMemberNames(teamId).slice(0, SEAT_OFFSETS.length).map((name, i) => ({
                name,
                isMainPlayer: isMine && i === 0,
                avatar: isMine && i === 0 ? state.player.avatar : CREW_AVATARS[hashName(name) % CREW_AVATARS.length],
                emoji: null,
                emojiTimer: 0
            }));
        }

        function teamCapacity(teamId) {
            const members = state.teamData[teamId] ? state.teamData[teamId].members.length : 0;
            return Math.max(1, members) * Math.max(1, RACE_QUESTIONS.length);
        }

        function myCrewMember(boat) {
            return boat ? (boat.crew.find((m) => m && m.isMainPlayer) || boat.crew[0]) : null;
        }

        function syncBoatsWithTeams() {
            const ids = activeTeamIds();
            const prev = new Map(state.boats.map((b) => [b.id, b]));
            state.boats = ids.map((id, idx) => {
                const cfg = teamConfig(id);
                const old = prev.get(id);
                const boat = old || {
                    ...cfg,
                    x: START_X,
                    distanceMeters: 0,
                    targetMeters: 0,
                    correct: 0,
                    speedNow: 0,
                    boostVelocity: 0,
                    oarPhase: idx * 1.1,
                    lastSplashStep: -1,
                    comboStreak: 0,
                    dragonBreathTimer: 0,
                    score: 0,
                    finishRank: null
                };
                const oldCrew = old ? old.crew : [];
                boat.laneIndex = idx;
                boat.y = LANE_TOP + idx * LANE_H + 58;
                boat.crew = buildCrew(id).map((m) => {
                    const o = oldCrew.find((c) => c && c.name === m.name);
                    return o ? { ...m, emoji: o.emoji, emojiTimer: o.emojiTimer } : m;
                });
                boat.crewTotal = Math.max(boat.crew.length, state.teamData[id] ? state.teamData[id].members.length : 0);
                return boat;
            });
            if (!state.boats.find((b) => b.id === state.focusedLaneId) && state.focusedLaneId !== 5) {
                state.focusedLaneId = IS_SPECTATOR ? 0 : state.player.teamId;
            }
            renderLaneSwitcherBar();
        }

        function setTeamCorrect(boat, correct, quiet = false) {
            const prev = boat.correct || 0;
            boat.correct = correct;
            boat.score = correct * 100;
            boat.targetMeters = Math.min(TRACK_LENGTH_METERS, TRACK_LENGTH_METERS * correct / teamCapacity(boat.id));
            if (quiet || correct <= prev) return;
            const gained = correct - prev;
            boat.dragonBreathTimer = Math.max(boat.dragonBreathTimer, 45);
            spawnWaterSplash(boat.x + 40, boat.y + 18, 10, 1.5);
            spawnFloatingText(boat.x + 200, boat.y - 14, `+${gained} benar`, '#86efac');
        }

        // Data tim: { [teamId]: { members: [{id, name}], correct } }
        function applyTeamData(teams, quiet = false) {
            state.teamData = teams;
            syncBoatsWithTeams();
            if (state.raceEnding) return;   // klasemen akhir sudah dikunci
            state.boats.forEach((b) => setTeamCorrect(b, teams[b.id] ? teams[b.id].correct : 0, quiet));
            checkRaceEnd();
        }

        /**
         * Soal habis tetapi perahu belum finis: lomba selesai saat SEMUA tim sudah menjawab semua soalnya.
         * Juara = jawaban benar terbanyak (jarak terjauh), bukan siapa yang lebih dulu selesai.
         * Semua perahu lalu melaju ke garis finis sesuai urutan juara, dan klasemen akhir ditampilkan.
         */
        function showFinalStandings() {
            if (state.finalStandingsShown === true) return;
            state.finalStandingsShown = true;
            state.raceFinished = true;
            const evalOpen = document.getElementById('studentEvaluationModal');
            if (IS_HOST || IS_SPECTATOR || !evalOpen || evalOpen.classList.contains('hidden')) openStandingsModal(true);
        }

        function checkRaceEnd() {
            if (state.raceEnding || !state.boats.length) return;
            const allDone = state.boats.every((b) => state.teamData[b.id] && state.teamData[b.id].done);
            if (!allDone) return;
            state.raceEnding = true;
            const order = [...state.boats].sort((a, b) => {
                const d = (b.targetMeters || 0) - (a.targetMeters || 0);
                return d !== 0 ? d : (b.correct || 0) - (a.correct || 0);
            });
            order.forEach((b, i) => {
                b.finalMeters = b.targetMeters || 0;
                b.finishRank = i + 1;
                // Juara melaju paling cepat: perahu di belakang menyusul sedikit demi sedikit.
                setTimeout(() => { b.targetMeters = TRACK_LENGTH_METERS; }, i * 700);
            });
            const winner = order[0];
            showToast('🏁', `Semua soal sudah dijawab! Juara: Tim ${winner.name} (${winner.correct || 0} jawaban benar)`);
            if (winner.id === state.player.teamId && !IS_SPECTATOR) {
                triggerDragonTurboVFX(winner, '🏆 JUARA 1!');
            }
            setTimeout(showFinalStandings, 12000);
        }

        let progressBusy = false;
        let progressLoaded = false;
        async function refreshProgress() {
            if (IS_DEMO || progressBusy) return;
            progressBusy = true;
            try {
                const res = await fetch(PROGRESS_URL, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.success) return;
                const arena = ARENA_FILTER || (data.sub_rooms_enabled ? Number(data.my_arena) : null);
                const teams = {};
                (data.participants || []).forEach((p) => {
                    if (arena && Number(p.arena_id) !== arena) return;
                    // Tim 0 = guru belum membagi kelompok: bagi otomatis dari ID (sama dengan perhitungan di HP murid).
                    const t = Number(p.team) >= 1 ? Number(p.team) : (Number(p.id) % 2 === 1 ? 1 : 2);
                    if (!(t >= 1 && t <= TEAM_BOATS_CONFIG.length)) return;
                    if (!teams[t]) teams[t] = { members: [], correct: 0 };
                    teams[t].members.push({
                        id: p.id,
                        name: String(p.name || 'Murid'),
                        answered: Number(p.answered) || 0,
                        online: p.online !== false,
                    });
                    teams[t].correct += Number(p.tasks_done) || 0;
                });
                // Tim selesai = setiap anggota sudah menjawab semua soal (anggota yang keluar/offline tidak ditunggu).
                const total = RACE_QUESTIONS.length;
                Object.values(teams).forEach((t) => {
                    t.done = t.members.length > 0 && t.members.every((m) => m.answered >= total || !m.online)
                        && t.members.some((m) => m.answered >= total);
                });
                Object.values(teams).forEach((t) => t.members.sort((a, b) => a.id - b.id));
                applyTeamData(teams, !progressLoaded);
                progressLoaded = true;
            } catch (e) {
                // Jaringan putus sesaat: coba lagi di putaran berikutnya.
            } finally {
                progressBusy = false;
            }
        }

        let refreshTimer = null;
        function scheduleRefresh(delay = 700) {
            clearTimeout(refreshTimer);
            refreshTimer = setTimeout(refreshProgress, delay);
        }

        // Pratinjau DEMO99: 3 tim bot + 3 rekan bot menjawab soal secara acak.
        function startDemoBots() {
            const teams = {};
            TEAM_BOATS_CONFIG.slice(0, 4).forEach((cfg) => {
                const members = cfg.crewNames.map((n, i) => ({ id: `bot-${cfg.id}-${i}`, name: n, answered: 0, correct: 0 }));
                if (cfg.id === state.player.teamId) members[0] = { id: 'me', name: state.player.name, answered: 0, correct: 0 };
                teams[cfg.id] = { members, correct: 0 };
            });
            const total = RACE_QUESTIONS.length;
            const tickBots = (quiet) => {
                Object.values(teams).forEach((team) => {
                    team.members.forEach((m) => {
                        if (m.id === 'me') {
                            m.correct = state.player.correctCount;
                            m.answered = Math.min(total, state.questionIndex);
                        } else if (m.answered < total && Math.random() < 0.16) {
                            m.answered++;
                            if (Math.random() < 0.7) m.correct++;
                        }
                    });
                    team.correct = team.members.reduce((sum, m) => sum + m.correct, 0);
                    team.done = team.members.every((m) => m.answered >= total);
                });
                applyTeamData(teams, quiet);
            };
            state.demoTeams = teams;
            tickBots(true);
            setInterval(() => tickBots(false), 1000);
        }

        // Pratinjau: pindahkan "saya" ke perahu lain saat tim diganti di lobi.
        function demoMoveMe(newTeamId) {
            if (!state.demoTeams) return;
            Object.entries(state.demoTeams).forEach(([tid, team]) => {
                const idx = team.members.findIndex((m) => m.id === 'me');
                if (idx >= 0) team.members[idx] = { id: `bot-${tid}-${idx}`, name: teamConfig(Number(tid)).crewNames[idx], answered: 0, correct: 0 };
            });
            const target = state.demoTeams[newTeamId];
            if (target) target.members[0] = { id: 'me', name: state.player.name, answered: 0, correct: state.player.correctCount };
        }

        function initBoatsAndTrack() {
            state.raceFinished = false;
            state.raceEnding = false;
            state.finalStandingsShown = false;
            state.tick = 0;
            state.waterDroplets = [];
            state.rippleRings = [];
            state.dragonFireParticles = [];
            state.shockwaves = [];
            state.fireworks = [];
            state.floatingTexts = [];

            syncBoatsWithTeams();
            state.guruBoat.x = START_X + 80;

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

            if (!state.quizStarted) {
                state.quizStarted = true;
                loadNextQuestion();
            }
        }

        /* ================= 7. DRAWING CANVAS ROUTINES ================= */
        // Karakter pendayung pixel-art, tampak samping menghadap haluan (kanan).
        // Grid 16x22; baris 18 ke bawah tertutup lambung perahu saat di atas air.
        function drawPixelCharacter(ctx, cx, cy, scale, avatar, leanOffset = 0, isDrummer = false, tick = 0, vestColor = null) {
            ctx.save();
            const ox = Math.floor(cx - 8 * scale + leanOffset * scale);
            const oy = Math.floor(cy - 12 * scale);
            const px = (x, y, w, h, color) => {
                ctx.fillStyle = color;
                ctx.fillRect(ox + x * scale, oy + y * scale, w * scale, h * scale);
            };

            const O = '#1b1410';
            const skin = avatar.skin || '#b07548';
            const skinShade = avatar.skinShade || 'rgba(0,0,0,0.18)';
            const hair = avatar.hair || '#2b1a10';
            const vest = vestColor || avatar.vest || '#2563eb';
            const shirt = '#f8fafc';
            const hat = avatar.hatType || 'none';

            // Kaki duduk (terlihat di pratinjau lobi)
            px(4, 17, 10, 4, O);
            px(5, 18, 8, 2, '#1e3a8a');
            px(12, 18, 2, 3, O);
            px(12, 19, 2, 1, '#334155');

            // Badan: kemeja putih + rompi pelampung warna tim
            px(4, 10, 9, 8, O);
            px(5, 11, 7, 6, shirt);
            px(5, 11, 5, 6, vest);
            px(5, 16, 5, 1, 'rgba(0,0,0,0.22)');
            px(6, 12, 3, 1, 'rgba(255,255,255,0.35)');
            px(7, 13, 1, 1, '#fde047');
            px(7, 15, 1, 1, '#fde047');

            // Lengan menjulur ke gagang dayung; penabuh mengayun pemukul
            const swing = isDrummer ? Math.round(Math.sin(tick * 0.35) * 1.5) : 0;
            px(9, 11 + swing, 5, 3, O);
            px(10, 12 + swing, 3, 1, shirt);
            px(13, 11 + swing, 3, 3, O);
            px(13, 12 + swing, 2, 1, skin);

            // Kepala (profil kanan)
            px(4, 0, 8, 1, O);
            px(3, 1, 10, 8, O);
            px(4, 9, 8, 1, O);
            px(4, 1, 8, 8, skin);
            px(12, 4, 1, 3, O);
            px(12, 5, 1, 1, skin);
            px(4, 7, 3, 2, skinShade);
            px(7, 9, 3, 2, O);
            px(8, 9, 1, 1, skin);

            if (hat === 'hijab') {
                // Kerudung menutup kepala & bahu, wajah tetap terbuka
                px(2, 0, 10, 1, O);
                px(2, 1, 1, 12, O);
                px(3, 1, 9, 2, avatar.hatColor);
                px(3, 3, 4, 9, avatar.hatColor);
                px(3, 10, 8, 3, avatar.hatColor);
                px(3, 13, 8, 1, O);
                px(4, 4, 2, 6, 'rgba(0,0,0,0.12)');
                px(7, 2, 5, 1, avatar.hatColor);
            } else {
                // Rambut pendek
                px(4, 1, 8, 2, hair);
                px(4, 3, 3, 3, hair);
                px(11, 2, 1, 1, hair);
                if (hat === 'peci') {
                    px(4, -2, 8, 4, O);
                    px(5, -1, 6, 2, avatar.hatColor || '#111827');
                    px(5, -1, 6, 1, 'rgba(255,255,255,0.12)');
                } else if (hat === 'cap') {
                    px(3, -1, 10, 3, O);
                    px(4, 0, 8, 1, avatar.hatColor || '#1e3a8a');
                    px(11, 1, 4, 2, O);
                    px(12, 1, 3, 1, avatar.hatColor || '#1e3a8a');
                    px(7, 0, 2, 1, '#fde047');
                } else if (hat === 'bandana') {
                    const tail = Math.round(Math.sin(tick * 0.3) * 1);
                    px(4, 2, 8, 1, avatar.hatColor || '#dc2626');
                    px(1, 2 + tail, 3, 1, avatar.hatColor || '#dc2626');
                    px(0, 3 + tail, 2, 1, avatar.hatColor || '#dc2626');
                }
            }

            // Wajah
            px(9, 4, 1, 2, '#181210');
            px(9, 4, 1, 1, '#ffffff');
            px(8, 6, 1, 1, 'rgba(244,114,182,0.55)');
            px(10, 7, 2, 1, '#7c2d12');

            ctx.restore();
        }

        // Posisi duduk 4 pendayung (relatif terhadap pusat perahu)
        const SEAT_OFFSETS = [-70, -28, 14, 56];

        function drawDragonHead(ctx, x, y, boat, tick, isTurbo) {
            const jaw = isTurbo ? Math.abs(Math.sin(tick * 0.4)) * 5 : Math.abs(Math.sin(tick * 0.08)) * 2;
            const O = '#1b1410';
            ctx.save();
            // Leher melengkung
            ctx.fillStyle = O;
            ctx.beginPath();
            ctx.moveTo(x - 8, y + 6);
            ctx.quadraticCurveTo(x + 6, y - 20, x + 6, y - 44);
            ctx.lineTo(x + 26, y - 46);
            ctx.quadraticCurveTo(x + 22, y - 14, x + 14, y + 8);
            ctx.closePath();
            ctx.fill();
            ctx.fillStyle = boat.hullPrimary;
            ctx.beginPath();
            ctx.moveTo(x - 4, y + 4);
            ctx.quadraticCurveTo(x + 9, y - 20, x + 9, y - 42);
            ctx.lineTo(x + 22, y - 43);
            ctx.quadraticCurveTo(x + 19, y - 14, x + 11, y + 6);
            ctx.closePath();
            ctx.fill();
            // Sisik leher
            ctx.fillStyle = boat.trimGold;
            for (let i = 0; i < 4; i++) ctx.fillRect(x + 11 + i, y - 8 - i * 9, 5, 3);

            // Surai emas di tengkuk
            ctx.fillStyle = boat.trimGold;
            for (let i = 0; i < 4; i++) {
                const wave = Math.sin(tick * 0.2 + i) * 2;
                ctx.beginPath();
                ctx.moveTo(x + 6, y - 14 - i * 9);
                ctx.lineTo(x - 8 + wave, y - 18 - i * 9);
                ctx.lineTo(x + 6, y - 22 - i * 9);
                ctx.closePath();
                ctx.fill();
            }

            // Kepala
            const hx = x + 4, hy = y - 62;
            ctx.fillStyle = O;
            ctx.fillRect(hx - 2, hy - 2, 34, 22);
            ctx.fillRect(hx + 30, hy + 4, 14, 12);
            ctx.fillStyle = boat.hullPrimary;
            ctx.fillRect(hx, hy, 30, 18);
            ctx.fillRect(hx + 30, hy + 6, 12, 8);
            // Moncong atas & rahang bawah
            ctx.fillStyle = boat.hullSecondary;
            ctx.fillRect(hx + 30, hy + 12, 12, 2);
            ctx.fillStyle = O;
            ctx.fillRect(hx + 14, hy + 18 + jaw, 30, 7);
            ctx.fillStyle = boat.hullPrimary;
            ctx.fillRect(hx + 16, hy + 19 + jaw, 26, 4);
            // Mulut terbuka & gigi
            ctx.fillStyle = '#7f1d1d';
            ctx.fillRect(hx + 18, hy + 16, 24, 3 + jaw);
            ctx.fillStyle = '#ffffff';
            for (let t = 0; t < 4; t++) ctx.fillRect(hx + 20 + t * 6, hy + 16, 2, 2);
            // Mata
            ctx.fillStyle = '#fef08a';
            ctx.fillRect(hx + 18, hy + 3, 8, 6);
            ctx.fillStyle = O;
            ctx.fillRect(hx + 22, hy + 4, 3, 4);
            // Lubang hidung & tanduk
            ctx.fillStyle = O;
            ctx.fillRect(hx + 38, hy + 7, 2, 2);
            ctx.fillStyle = boat.trimGold;
            ctx.fillRect(hx + 2, hy - 8, 4, 8);
            ctx.fillRect(hx - 2, hy - 12, 4, 6);
            ctx.fillRect(hx + 9, hy - 6, 4, 6);
            ctx.fillRect(hx + 6, hy - 10, 4, 5);
            // Janggut
            ctx.fillStyle = boat.trimGold;
            ctx.fillRect(hx + 24, hy + 25 + jaw, 3, 6);
            ctx.fillRect(hx + 30, hy + 25 + jaw, 3, 4);
            ctx.restore();
        }

        function drawDragonTail(ctx, x, y, boat, tick) {
            const O = '#1b1410';
            const sway = Math.sin(tick * 0.12) * 3;
            ctx.save();
            ctx.fillStyle = O;
            ctx.beginPath();
            ctx.moveTo(x + 14, y + 8);
            ctx.quadraticCurveTo(x - 10, y - 4, x - 14 + sway, y - 40);
            ctx.lineTo(x - 2 + sway, y - 42);
            ctx.quadraticCurveTo(x + 4, y - 14, x + 22, y - 2);
            ctx.closePath();
            ctx.fill();
            ctx.fillStyle = boat.hullPrimary;
            ctx.beginPath();
            ctx.moveTo(x + 14, y + 5);
            ctx.quadraticCurveTo(x - 6, y - 4, x - 11 + sway, y - 38);
            ctx.lineTo(x - 4 + sway, y - 39);
            ctx.quadraticCurveTo(x + 2, y - 14, x + 20, y - 2);
            ctx.closePath();
            ctx.fill();
            // Sirip ekor
            ctx.fillStyle = boat.trimGold;
            ctx.beginPath();
            ctx.moveTo(x - 12 + sway, y - 38);
            ctx.lineTo(x - 30 + sway, y - 56);
            ctx.lineTo(x - 8 + sway, y - 48);
            ctx.lineTo(x - 4 + sway, y - 64);
            ctx.lineTo(x + 2 + sway, y - 40);
            ctx.closePath();
            ctx.fill();
            ctx.restore();
        }

        function drawDetailedRacingBoat(ctx, boat, camX, camY, tick) {
            const bx = Math.floor(boat.x - camX);
            const by = Math.floor(boat.y - camY);
            const bob = Math.sin(tick * 0.12 + boat.laneIndex) * 2;
            const yPos = by + bob;
            const speed = boat.speedNow || 0;
            const isTurbo = boat.dragonBreathTimer > 0 || speed > 2.2;
            const O = '#1b1410';

            ctx.save();

            // Riak & buih di belakang perahu (makin panjang saat melaju)
            const wakeLen = 50 + Math.min(150, speed * 45);
            const gradWake = ctx.createLinearGradient(bx - 125 - wakeLen, yPos, bx - 110, yPos);
            gradWake.addColorStop(0, 'rgba(224, 242, 254, 0)');
            gradWake.addColorStop(1, isTurbo ? 'rgba(186, 230, 253, 0.85)' : 'rgba(255, 255, 255, 0.55)');
            ctx.fillStyle = gradWake;
            ctx.beginPath();
            ctx.moveTo(bx - 112, yPos + 4);
            ctx.lineTo(bx - 125 - wakeLen, yPos - 14);
            ctx.lineTo(bx - 125 - wakeLen, yPos + 34);
            ctx.lineTo(bx - 112, yPos + 20);
            ctx.closePath();
            ctx.fill();

            // Bayangan di air
            ctx.fillStyle = 'rgba(7, 29, 54, 0.4)';
            ctx.beginPath();
            ctx.ellipse(bx, yPos + 22, 132, 16, 0, 0, Math.PI * 2);
            ctx.fill();

            // Ekor naga di buritan & bendera tim
            drawDragonTail(ctx, bx - 116, yPos + 2, boat, tick);
            const flagWave = Math.sin(tick * 0.25) * 3;
            ctx.fillStyle = '#451a03';
            ctx.fillRect(bx - 98, yPos - 52, 3, 50);
            ctx.fillStyle = boat.badgeColor;
            ctx.beginPath();
            ctx.moveTo(bx - 95, yPos - 52);
            ctx.lineTo(bx - 70, yPos - 46 + flagWave);
            ctx.lineTo(bx - 95, yPos - 38);
            ctx.closePath();
            ctx.fill();
            ctx.fillStyle = 'rgba(255,255,255,0.85)';
            ctx.font = 'bold 9px "Inter", sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(String(boat.id), bx - 87, yPos - 45 + flagWave / 2);

            // Pendayung (badan bawah tertutup lambung)
            const rowPhase = Math.sin(boat.oarPhase);
            boat.crew.forEach((member, cIdx) => {
                if (!member) return;
                const cx = bx + SEAT_OFFSETS[cIdx];
                drawPixelCharacter(ctx, cx, yPos - 20, 2.2, member.avatar, rowPhase * 2.2, false, tick, boat.badgeColor);
            });

            // Genderang di depan pendayung
            ctx.fillStyle = O;
            ctx.fillRect(bx + 76, yPos - 22, 22, 20);
            ctx.fillStyle = '#b91c1c';
            ctx.fillRect(bx + 78, yPos - 20, 18, 16);
            ctx.fillStyle = boat.trimGold;
            ctx.fillRect(bx + 78, yPos - 20, 18, 3);
            ctx.fillRect(bx + 78, yPos - 7, 18, 3);
            ctx.fillStyle = '#fde68a';
            ctx.fillRect(bx + 85, yPos - 15, 4, 4);

            // Lambung perahu naga
            ctx.fillStyle = O;
            ctx.beginPath();
            ctx.moveTo(bx - 122, yPos - 6);
            ctx.lineTo(bx + 116, yPos - 6);
            ctx.quadraticCurveTo(bx + 132, yPos + 2, bx + 112, yPos + 24);
            ctx.lineTo(bx - 104, yPos + 24);
            ctx.quadraticCurveTo(bx - 124, yPos + 14, bx - 122, yPos - 6);
            ctx.closePath();
            ctx.fill();
            ctx.fillStyle = boat.hullPrimary;
            ctx.beginPath();
            ctx.moveTo(bx - 118, yPos - 3);
            ctx.lineTo(bx + 114, yPos - 3);
            ctx.quadraticCurveTo(bx + 127, yPos + 3, bx + 110, yPos + 21);
            ctx.lineTo(bx - 102, yPos + 21);
            ctx.quadraticCurveTo(bx - 119, yPos + 12, bx - 118, yPos - 3);
            ctx.closePath();
            ctx.fill();
            // Bayangan bawah lambung
            ctx.fillStyle = boat.hullSecondary;
            ctx.fillRect(bx - 106, yPos + 13, 216, 8);
            // Pelipit emas
            ctx.fillStyle = boat.trimGold;
            ctx.fillRect(bx - 118, yPos - 4, 232, 3);
            ctx.fillRect(bx - 108, yPos + 11, 220, 2);
            // Sisik naga di sisi lambung
            for (let sx = -100; sx <= 96; sx += 14) {
                ctx.fillStyle = 'rgba(255, 255, 255, 0.16)';
                ctx.beginPath();
                ctx.arc(bx + sx, yPos + 4, 6, Math.PI, 0);
                ctx.fill();
                ctx.fillStyle = 'rgba(0, 0, 0, 0.22)';
                ctx.fillRect(bx + sx - 6, yPos + 4, 12, 1);
            }

            // Kepala naga di haluan
            drawDragonHead(ctx, bx + 104, yPos - 4, boat, tick, isTurbo);

            // Dayung: dari tangan pendayung masuk ke air
            const oarAngle = rowPhase * 0.45;
            const bladeDip = Math.cos(boat.oarPhase);
            boat.crew.forEach((member, cIdx) => {
                if (!member) return;
                const hx = bx + SEAT_OFFSETS[cIdx] + 12 + rowPhase * 4;
                ctx.save();
                ctx.translate(hx, yPos - 16);
                ctx.rotate(0.55 + oarAngle);
                ctx.fillStyle = O;
                ctx.fillRect(-2, -4, 5, 44);
                ctx.fillStyle = '#d6a15a';
                ctx.fillRect(-1, -3, 3, 42);
                ctx.fillStyle = O;
                ctx.fillRect(-5, 34, 11, 14);
                ctx.fillStyle = boat.trimGold;
                ctx.fillRect(-4, 35, 9, 12);
                ctx.restore();
                if (bladeDip > 0.2 && speed > 0.2) {
                    ctx.fillStyle = 'rgba(255, 255, 255, 0.9)';
                    ctx.fillRect(hx + 16, yPos + 26, 14, 3);
                    ctx.fillRect(hx + 12, yPos + 22, 4, 4);
                }
            });

            // Nama sendiri & gelembung emoji
            boat.crew.forEach((member, cIdx) => {
                if (!member) return;
                const cx = bx + SEAT_OFFSETS[cIdx];
                if (member.isMainPlayer) {
                    drawCrewNameTag(ctx, cx, yPos - 62, member.name, true, boat.badgeColor, member.emoji);
                } else if (member.emoji) {
                    drawEmojiBubble(ctx, cx, yPos - 62, member.emoji);
                }
            });

            // Papan nama tim + jarak di depan haluan
            ctx.font = 'bold 11px "Inter", sans-serif';
            const nameText = boat.name;
            const distText = `${Math.floor(boat.distanceMeters)} m`;
            const nameW = ctx.measureText(nameText).width;
            ctx.font = '800 11px "Inter", sans-serif';
            const distW = ctx.measureText(distText).width;
            const tagX = bx + 140;
            const tagW = nameW + distW + 36;
            ctx.fillStyle = 'rgba(15, 23, 42, 0.9)';
            ctx.beginPath();
            ctx.roundRect(tagX, yPos - 4, tagW, 22, 11);
            ctx.fill();
            ctx.strokeStyle = boat.badgeColor;
            ctx.lineWidth = 1.5;
            ctx.stroke();
            ctx.fillStyle = boat.badgeColor;
            ctx.beginPath();
            ctx.arc(tagX + 11, yPos + 7, 4, 0, Math.PI * 2);
            ctx.fill();
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 11px "Inter", sans-serif';
            ctx.fillText(nameText, tagX + 20, yPos + 7.5);
            ctx.fillStyle = '#fde68a';
            ctx.font = '800 11px "Inter", sans-serif';
            ctx.fillText(distText, tagX + 26 + nameW, yPos + 7.5);

            ctx.restore();
        }

        function drawGuruRefereeBoat(ctx, guruBoat, camX, camY, tick) {
            const gx = Math.floor(guruBoat.x - camX);
            const gy = Math.floor(guruBoat.y - camY) + Math.sin(tick * 0.14) * 2;

            ctx.save();
            ctx.fillStyle = 'rgba(255, 255, 255, 0.72)';
            ctx.fillRect(gx - 85, gy + 6, 44, 5);
            ctx.fillRect(gx - 70, gy + 13, 32, 3);

            drawPixelCharacter(ctx, gx - 4, gy - 12, 2.2, GURU_AVATAR, 0, false, tick, '#1e293b');

            ctx.fillStyle = '#1b1410';
            ctx.beginPath();
            ctx.moveTo(gx - 50, gy - 6);
            ctx.lineTo(gx + 45, gy - 6);
            ctx.lineTo(gx + 62, gy + 4);
            ctx.lineTo(gx + 42, gy + 16);
            ctx.lineTo(gx - 46, gy + 16);
            ctx.closePath();
            ctx.fill();
            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(gx - 44, gy - 3, 86, 15);
            ctx.fillStyle = '#2563eb';
            ctx.fillRect(gx - 44, gy + 4, 88, 5);

            drawCrewNameTag(ctx, gx - 4, gy - 56, 'Guru (Wasit)', false, '#1e293b', guruBoat.emoji);

            ctx.fillStyle = '#fbbf24';
            ctx.fillRect(gx + 36, gy - 32, 3, 26);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(gx + 39, gy - 32, 16, 11);
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(gx + 39, gy - 32, 8, 5);
            ctx.fillRect(gx + 47, gy - 26, 8, 5);
            ctx.restore();
        }

        function drawEmojiBubble(ctx, x, y, emoji) {
            ctx.save();
            const fy = y + Math.sin(state.tick * 0.18) * 3;
            ctx.fillStyle = 'rgba(255, 255, 255, 0.96)';
            ctx.beginPath();
            ctx.arc(x, fy, 13, 0, Math.PI * 2);
            ctx.fill();
            ctx.font = '14px sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(emoji, x, fy + 1);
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

            const laneSeparatorYs = Array.from({ length: state.boats.length + 1 }, (_, i) => LANE_TOP + i * LANE_H);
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

            for (let m = 0; m <= TRACK_LENGTH_METERS; m += 100) {
                const wx = START_X + m * PIXELS_PER_METER;
                if (wx < camX - 160 || wx > camX + viewW + 160) continue;
                const sx = Math.floor(wx - camX);

                if (m === 0 || m === TRACK_LENGTH_METERS) {
                    for (let y = LANE_TOP - 5; y < LANE_TOP + state.boats.length * LANE_H; y += 16) {
                        ctx.fillStyle = (Math.floor(y / 16) % 2 === 0) ? '#ffffff' : (m === 0 ? '#3b82f6' : '#ef4444');
                        ctx.fillRect(sx - 6, y - camY, 12, 16);
                    }
                } else {
                    ctx.strokeStyle = 'rgba(255, 255, 255, 0.15)';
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
                ctx.fillStyle = m === TRACK_LENGTH_METERS ? '#dc2626' : '#eab308';
                ctx.fillRect(sx - 28, sy - 26, 56, 30);
                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(sx - 24, sy - 22, 48, 22);
                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 10px "Inter", sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(m === TRACK_LENGTH_METERS ? 'FINISH!' : `${m}m`, sx, sy - 8);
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
                boat.boostVelocity *= 0.968;
                if (boat.boostVelocity < 0.02) boat.boostVelocity = 0;

                if (boat.dragonBreathTimer > 0) {
                    boat.dragonBreathTimer--;
                    spawnDragonBreathFrame(boat);
                }

                // Perahu melaju mulus menuju jarak hasil jawaban benar tim (tidak pernah mundur).
                const targetX = START_X + (boat.targetMeters || 0) * PIXELS_PER_METER;
                const gap = targetX - boat.x;
                // Sprint akhir (semua soal sudah dijawab): melaju cepat ke garis finis (±3 detik).
                const maxVel = state.raceEnding ? Math.max(6, gap * 0.05) : 6;
                const currentVel = gap > 0.5 ? Math.min(maxVel, Math.max(state.raceEnding ? 3 : 0.4, gap * 0.03)) : 0;
                boat.speedNow = currentVel;
                boat.x += Math.min(currentVel, Math.max(0, gap));
                boat.distanceMeters = Math.min(
                    TRACK_LENGTH_METERS,
                    Math.max(0, (boat.x - START_X) / PIXELS_PER_METER)
                );

                boat.oarPhase += 0.05 + currentVel * 0.05;

                const strokeStep = Math.floor(boat.oarPhase / (Math.PI * 2));
                if (currentVel > 0.3 && strokeStep !== boat.lastSplashStep && Math.cos(boat.oarPhase) > 0.5) {
                    boat.lastSplashStep = strokeStep;
                    boat.crew.forEach((m, i) => {
                        if (m) spawnWaterSplash(boat.x + SEAT_OFFSETS[i] + 30, boat.y + 26, 3, currentVel > 3.5 ? 1.4 : 0.9);
                    });
                }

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
                        showToast('🏁', `Tim ${boat.name} mencapai garis finis di posisi #${boat.finishRank}!`);
                        if (boat.id === state.player.teamId && !IS_SPECTATOR) {
                            triggerDragonTurboVFX(boat, `🏆 FINISH POSISI #${boat.finishRank}!`);
                        }
                    }
                }
            });

            if (finishedBoatsCount === state.boats.length && !state.raceFinished) {
                state.raceFinished = true;
            }
            if (state.raceEnding && finishedBoatsCount === state.boats.length && !state.finalStandingsShown) {
                setTimeout(showFinalStandings, 1200);
                state.finalStandingsShown = 'pending';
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

            updateCamera();

            updateHudStats();
        }

        function ranking() {
            return [...state.boats].sort((a, b) => {
                if (a.finishRank && b.finishRank) return a.finishRank - b.finishRank;
                if (a.finishRank) return -1;
                if (b.finishRank) return 1;
                return (b.targetMeters || 0) - (a.targetMeters || 0);
            });
        }

        function updateHudStats() {
            if (state.tick % 10 !== 0) return;
            const order = ranking();
            const myBoat = IS_SPECTATOR ? order[0] : state.boats.find((b) => b.id === state.player.teamId);
            if (!myBoat) return;
            document.getElementById('hudDistanceText').textContent = `${Math.floor(myBoat.distanceMeters)}m / 1000m`;
            document.getElementById('hudKnotsText').textContent = `${myBoat.correct || 0} / ${teamCapacity(myBoat.id)}`;
            document.getElementById('hudComboText').textContent = `#${order.indexOf(myBoat) + 1} dari ${order.length}`;
        }

        // Batas atas/bawah area yang tidak tertutup HUD & panel soal.
        function visibleBand() {
            const hudH = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--qm-hud-h'), 10) || 60;
            const top = hudH + (document.getElementById('laneSwitcherContainer') ? 64 : 12);
            const panel = document.getElementById('quizConsoleWrapper');
            let bottom = canvas.height - 16;
            if (panel && !panel.classList.contains('hidden') && !panel.classList.contains('opacity-0')) {
                bottom = Math.min(bottom, panel.getBoundingClientRect().top - 8);
            }
            return { top, bottom: Math.max(top + 160, bottom) };
        }

        function updateCamera() {
            if (!state.boats.length) return;
            const band = visibleBand();
            const focus = state.focusedLaneId === 5
                ? state.guruBoat
                : state.boats.find((b) => b.id === state.focusedLaneId);

            // Horizontal: seluruh rombongan bila muat, selain itu ikuti perahu yang disorot (atau terdepan).
            const xs = state.boats.map((b) => b.x);
            const minX = Math.min(...xs) - 190;
            const maxX = Math.max(...xs) + 210;
            let desiredCamX;
            if (maxX - minX <= canvas.width) {
                desiredCamX = (minX + maxX) / 2 - canvas.width / 2;
            } else {
                const anchor = focus || ranking()[0];
                desiredCamX = anchor.x - canvas.width * 0.45;
            }

            // Vertikal: semua jalur di area terlihat bila muat, selain itu ikuti jalur yang disorot.
            const lanesTop = LANE_TOP - 50;
            const lanesBottom = LANE_TOP + state.boats.length * LANE_H;
            const bandH = band.bottom - band.top;
            let desiredCamY;
            if (lanesBottom - lanesTop <= bandH) {
                desiredCamY = lanesTop - band.top - (bandH - (lanesBottom - lanesTop)) / 2;
            } else {
                const anchor = focus || state.boats.find((b) => b.id === state.player.teamId) || state.boats[0];
                desiredCamY = anchor.y - (band.top + bandH * 0.55);
            }

            desiredCamX = Math.max(0, desiredCamX);
            desiredCamY = Math.max(0, desiredCamY);
            state.cameraX += (desiredCamX - state.cameraX) * 0.08;
            state.cameraY += (desiredCamY - state.cameraY) * 0.08;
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
            const rowGap = state.boats.length > 1 ? Math.min(15, (mh - 40) / (state.boats.length - 1)) : 0;
            for (let i = 0; i < state.boats.length; i++) {
                const ly = 20 + i * rowGap;
                minimapCtx.beginPath();
                minimapCtx.moveTo(14, ly);
                minimapCtx.lineTo(mw - 14, ly);
                minimapCtx.stroke();
            }

            minimapCtx.fillStyle = '#ef4444';
            minimapCtx.fillRect(mw - 18, 12, 3, mh - 24);

            state.boats.forEach((boat, idx) => {
                const progress = Math.min(1, boat.distanceMeters / TRACK_LENGTH_METERS);
                const bx = 18 + progress * (mw - 38);
                const by = 20 + idx * rowGap;

                if (boat.id === state.player.teamId && !IS_SPECTATOR) {
                    minimapCtx.fillStyle = '#2563eb';
                    minimapCtx.beginPath();
                    minimapCtx.arc(bx, by, 5, 0, Math.PI * 2);
                    minimapCtx.fill();
                    minimapCtx.strokeStyle = '#ffffff';
                    minimapCtx.lineWidth = 2;
                    minimapCtx.stroke();
                } else {
                    minimapCtx.fillStyle = boat.badgeColor;
                    minimapCtx.beginPath();
                    minimapCtx.arc(bx, by, 3.8, 0, Math.PI * 2);
                    minimapCtx.fill();
                }
            });

            const myBoat = state.boats.find((b) => b.id === state.player.teamId);
            if (myBoat) {
                document.getElementById('minimapLeadText').textContent = `${Math.floor(myBoat.distanceMeters)}M`;
            }
        }

        /* ================= 10. SOAL KUIS & INTERAKSI JAWABAN ================= */
        function loadNextQuestion() {
            state.quizLocked = false;
            const qObj = RACE_QUESTIONS[state.questionIndex % RACE_QUESTIONS.length];

            document.getElementById('quizNumberBadge').textContent = `SOAL ${state.questionIndex + 1} / ${RACE_QUESTIONS.length}`;
            document.getElementById('raceQuestionText').textContent = qObj.q;

            const feedbackEl = document.getElementById('raceQuizFeedback');
            feedbackEl.classList.add('hidden');

            const grid = document.getElementById('raceOptionsGrid');
            grid.innerHTML = '';

            qObj.options.forEach((optText, idx) => {
                const btn = document.createElement('button');
                btn.className = 'w-full text-left px-3.5 py-2.5 rounded-2xl bg-slate-800/95 hover:bg-blue-600/35 border-2 border-slate-600 hover:border-blue-400 text-white font-bold text-xs md:text-sm transition transform active:scale-98 flex items-center justify-between';
                // Teks pilihan dari guru ditampilkan sebagai teks, bukan HTML.
                const optLabel = document.createElement('span');
                optLabel.textContent = optText;
                btn.appendChild(optLabel);
                // Guru dalam mode penonton hanya melihat, tidak ikut menjawab.
                btn.disabled = IS_SPECTATOR;
                if (IS_SPECTATOR) btn.classList.add('opacity-40', 'cursor-not-allowed');
                btn.addEventListener('click', () => handleQuizAnswer(idx, btn, qObj));
                grid.appendChild(btn);
            });
            // Jawaban sebelumnya salah: soal ini terkunci 3 detik agar dibaca dulu (tidak menebak asal).
            if (state.lockNextQuestion && !IS_SPECTATOR && window.QMWrongLock) {
                state.lockNextQuestion = false;
                window.QMWrongLock.lock(grid, 3);
            }
        }

        function handleQuizAnswer(chosenIdx, btnEl, qObj) {
            if (IS_SPECTATOR || state.quizLocked) return;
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

            // Kirim jawaban ke server (server yang menilai), lalu segarkan posisi semua perahu.
            if (!IS_DEMO && SERVER_QUESTIONS.length > 0) {
                fetch(`/game/${encodeURIComponent(ROOM_CODE)}/submit-task`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    // Format API yang berlaku: task_id "q_{nomor soal}" + pilihan; nilai dihitung server.
                    body: JSON.stringify({
                        task_id: `q_${state.questionIndex % RACE_QUESTIONS.length}`,
                        option_index: chosenIdx,
                        answer_index: chosenIdx
                    })
                }).then(() => scheduleRefresh(150)).catch(() => {});
            }

            // Broadcast ke teman sekelas melalui WebSocket whisper
            if (window.Echo) {
                try {
                    window.Echo.join('game.' + ROOM_CODE + ARENA_SUFFIX).whisper('boat_boost', {
                        teamId: state.player.teamId,
                        isCorrect: isCorrect,
                        playerName: state.player.name
                    });
                } catch (e) {}
            }

            if (isCorrect) {
                SoundFX.playCorrectBoost();
                state.player.score += 100;
                state.player.correctCount++;
                document.getElementById('hudScoreText').textContent = `${state.player.score} Poin`;

                if (myBoat) {
                    // Langsung maju di layar sendiri; angka resmi menyusul dari server.
                    setTeamCorrect(myBoat, (myBoat.correct || 0) + 1, true);
                    triggerDragonTurboVFX(myBoat, '🐉 Jawaban benar! Perahu tim maju');
                }

                btnEl.className = 'w-full text-left px-3.5 py-2.5 rounded-2xl bg-emerald-600/45 border-2 border-emerald-400 text-white font-extrabold text-xs md:text-sm flex items-center justify-between';
                btnEl.innerHTML += `<span>✓ BENAR!</span>`;

                feedbackEl.className = 'mt-2.5 py-1.5 px-3 rounded-xl text-xs font-extrabold text-center bg-emerald-500/25 border border-emerald-400 text-emerald-200';
                feedbackEl.textContent = `Jawaban tepat! Perahu ${myBoat ? myBoat.name : ''} maju (+100 poin).`;

                setTimeout(() => {
                    advanceQuestion();
                }, 950);
            } else {
                SoundFX.playError();
                state.lockNextQuestion = true;
                if (myBoat) {
                    const me = myCrewMember(myBoat);
                    if (me) { me.emoji = '💦'; me.emojiTimer = 90; }
                    spawnWaterSplash(myBoat.x + 10, myBoat.y + 22, 14, 1.3);
                }

                btnEl.className = 'w-full text-left px-3.5 py-2.5 rounded-2xl bg-rose-600/45 border-2 border-rose-400 text-white font-extrabold text-xs md:text-sm flex items-center justify-between';
                btnEl.innerHTML += `<span>✕ KURANG TEPAT</span>`;

                feedbackEl.className = 'mt-2.5 py-1.5 px-3 rounded-xl text-xs font-extrabold text-center bg-rose-500/25 border border-rose-400 text-rose-200';
                feedbackEl.textContent = `Kurang tepat. Perahu tidak maju untuk soal ini, lanjut ke soal berikutnya.`;

                setTimeout(() => {
                    advanceQuestion();
                }, 1150);
            }
        }

        function advanceQuestion() {
            state.questionIndex++;
            if (state.questionIndex < RACE_QUESTIONS.length) {
                loadNextQuestion();
                return;
            }
            // Semua soal sudah dijawab: tunggu anggota & tim lain, posisi perahu tetap diperbarui.
            state.myDone = true;
            state.quizLocked = true;
            document.getElementById('quizNumberBadge').textContent = 'SELESAI';
            document.getElementById('raceQuestionText').textContent =
                `Kamu sudah menjawab semua soal (${state.player.correctCount} benar dari ${RACE_QUESTIONS.length}). Perahu tetap melaju dari jawaban teman satu tim.`;
            document.getElementById('raceOptionsGrid').innerHTML = '';
            document.getElementById('raceQuizFeedback').classList.add('hidden');

            if (!IS_HOST && typeof window.showStudentEvaluationModal === 'function') {
                const order = ranking();
                const myBoat = state.boats.find((b) => b.id === state.player.teamId);
                setTimeout(() => {
                    window.showStudentEvaluationModal({
                        studentName: `${state.player.name}${myBoat ? ' (' + myBoat.name + ')' : ''}`,
                        score: state.player.score,
                        totalQuestions: RACE_QUESTIONS.length,
                        correctCount: state.player.correctCount,
                        rank: myBoat ? order.indexOf(myBoat) + 1 : 1,
                        totalStudents: order.length,
                        answers: state.answersRecord
                    });
                }, 900);
            } else {
                setTimeout(() => { if (!state.raceEnding) openStandingsModal(false); }, 900);
            }
        }

        /* ================= 11. MODAL KUSTOMISASI & KLASEMEN ================= */
        function renderLobbySelections() {
            const teamGrid = document.getElementById('teamSelectGrid');
            teamGrid.innerHTML = '';

            (IS_DEMO ? TEAM_BOATS_CONFIG.slice(0, 4) : activeTeamIds().map(teamConfig)).forEach((team) => {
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
                            PERAHU ${team.id}
                        </span>
                        ${isSelected ? '<span class="text-xs font-extrabold text-blue-300">✓ Tim Kamu</span>' : ''}
                    </div>
                    <div class="font-extrabold text-sm text-white">${team.name}</div>
                    <div class="text-[11px] text-slate-400 mb-2">${team.motto}</div>
                    <div class="text-[10px] text-slate-300 bg-slate-950/70 rounded-lg px-2 py-1 border border-slate-800 truncate">
                        Kru: ${qmEsc(teamMemberNames(team.id).join(', ') || 'belum ada anggota')}
                    </div>
                `;

                card.addEventListener('click', () => {
                    if (IDENTITY_LOCKED) { showToast('🔒', 'Perahu (tim) ditentukan oleh guru dan tidak dapat diganti.'); return; }
                    SoundFX.playTone(520, 'triangle', 0.08, 0.1);
                    state.player.teamId = team.id;
                    demoMoveMe(team.id);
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
                drawPixelCharacter(pCtx, 28, 32, 2.3, av, 0, false, 0, teamConfig(state.player.teamId).badgeColor);

                card.appendChild(pCanvas);
                const labelDiv = document.createElement('div');
                labelDiv.innerHTML = `
                    <div class="font-bold text-xs text-white">${av.name}</div>
                `;
                card.appendChild(labelDiv);

                card.addEventListener('click', () => {
                    SoundFX.playTone(600, 'triangle', 0.08, 0.1);
                    state.player.avatar = av;
                    renderLobbySelections();
                    updateHudAvatar();
                    syncBoatsWithTeams();
                });

                charGrid.appendChild(card);
            });
        }

        function updateHudAvatar() {
            const hudCanvas = document.getElementById('hudAvatarCanvas');
            const hCtx = hudCanvas.getContext('2d');
            hCtx.clearRect(0, 0, hudCanvas.width, hudCanvas.height);
            hCtx.imageSmoothingEnabled = false;
            drawPixelCharacter(hCtx, 22, 26, 1.75, state.player.avatar, 0, false, 0, teamConfig(state.player.teamId).badgeColor);
        }

        function renderLaneSwitcherBar() {
            const container = document.getElementById('laneSwitcherContainer');
            if (!container) return;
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
                btn.title = `Kamera ke Perahu ${boat.id}: ${boat.name}`;
                btn.style.borderColor = isFocused ? '' : boat.badgeColor;

                if (isMyTeam && !IS_SPECTATOR) {
                    const dot = document.createElement('span');
                    dot.className = 'absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-amber-400 border border-slate-900';
                    btn.appendChild(dot);
                }

                btn.addEventListener('click', () => {
                    SoundFX.playTone(580, 'sine', 0.07, 0.09);
                    state.focusedLaneId = state.focusedLaneId === boat.id ? 0 : boat.id;
                    renderLaneSwitcherBar();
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
                state.focusedLaneId = state.focusedLaneId === 5 ? 0 : 5;
                renderLaneSwitcherBar();
            });
            container.appendChild(guruBtn);
        }

        function openStandingsModal(isFinishCelebration = false) {
            const modal = document.getElementById('standingsModal');
            const list = document.getElementById('standingsList');
            document.getElementById('standingsTitle').textContent = isFinishCelebration
                ? '🏆 Podium Hasil Akhir Balap Perahu!'
                : '🏆 Klasemen Sementara Balap Perahu';

            const sortedBoats = ranking();

            list.innerHTML = sortedBoats
                .map((b, idx) => {
                    const isMe = b.id === state.player.teamId && !IS_SPECTATOR;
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
                                        <span>Perahu ${b.id}: ${qmEsc(b.name)}</span>
                                        ${isMe ? '<span class="px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-extrabold">TIM KAMU</span>' : ''}
                                    </div>
                                    <div class="text-xs text-slate-400 mt-0.5">
                                        Kru: ${qmEsc(teamMemberNames(b.id).join(', ') || '-')}
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-extrabold text-amber-300 text-sm">${Math.floor(b.finalMeters ?? b.targetMeters ?? 0)}m / 1000m</div>
                                <div class="text-[11px] text-emerald-300 font-bold">${b.correct || 0} jawaban benar</div>
                            </div>
                        </div>
                    `;
                })
                .join('');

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
        document.querySelectorAll('.emoji-btn').forEach((btn) => {
            if (IS_SPECTATOR) { btn.closest('.hud-card')?.classList.add('hidden'); return; }
            btn.addEventListener('click', () => {
                const emoji = btn.getAttribute('data-emoji');
                SoundFX.playEmoji();
                const myBoat = state.boats.find((b) => b.id === state.player.teamId);
                const me = myCrewMember(myBoat);
                if (myBoat && me) {
                    me.emoji = emoji;
                    me.emojiTimer = 140;
                    spawnWaterSplash(myBoat.x, myBoat.y + 20, 8, 1.2);
                }
                setTimeout(() => {
                    state.guruBoat.emoji = emoji;
                    state.guruBoat.emojiTimer = 130;
                }, 400);

                if (window.Echo) {
                    try {
                        window.Echo.join('game.' + ROOM_CODE + ARENA_SUFFIX).whisper('boat_emoji', {
                            teamId: state.player.teamId,
                            playerName: state.player.name,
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
            if (IS_SPECTATOR) { showToast('👁', 'Guru dalam mode penonton: tidak memilih perahu.'); return; }
            document.getElementById('lobbyModal').classList.remove('hidden');
            document.getElementById('lobbyModal').classList.add('flex');
        });

        document.getElementById('closeLobbyTopBtn').addEventListener('click', () => {
            document.getElementById('lobbyModal').classList.add('hidden');
            document.getElementById('lobbyModal').classList.remove('flex');
        });

        document.getElementById('startRaceBtn').addEventListener('click', () => {
            SoundFX.playCorrectBoost();
            const nameVal = IDENTITY_LOCKED
                ? state.player.name
                : (document.getElementById('playerNameInput').value.trim() || '{{ $pName }}');
            state.player.name = nameVal;

            document.getElementById('hudPlayerName').textContent = nameVal;
            if (IS_DEMO && state.demoTeams) {
                const me = Object.values(state.demoTeams).flatMap((t) => t.members).find((m) => m.id === 'me');
                if (me) me.name = nameVal;
            }
            updateHudAvatar();
            syncBoatsWithTeams();

            document.getElementById('lobbyModal').classList.add('hidden');
            document.getElementById('lobbyModal').classList.remove('flex');
            showToast('🚣', `Kamu di perahu ${teamConfig(state.player.teamId).name}.`);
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
                const echoChannel = window.Echo.join('game.' + ROOM_CODE + ARENA_SUFFIX);
                echoChannel.listenForWhisper('boat_boost', (data) => {
                    if (!data || !data.teamId) return;
                    const b = state.boats.find((boat) => boat.id === data.teamId);
                    if (b && !data.isCorrect) spawnWaterSplash(b.x, b.y + 20, 6, 1);
                    if (data.isCorrect) scheduleRefresh(500);
                });

                echoChannel.listenForWhisper('boat_emoji', (data) => {
                    if (!data || !data.teamId || data.teamId === state.player.teamId) return;
                    const b = state.boats.find((boat) => boat.id === data.teamId);
                    const member = b ? (b.crew.find((m) => m && m.name === data.playerName) || b.crew[0]) : null;
                    if (b && member) {
                        member.emoji = data.emoji;
                        member.emojiTimer = 140;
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
            if (IS_DEMO) startDemoBots();
            initBoatsAndTrack();
            renderLobbySelections();
            updateHudAvatar();
            if (!IS_DEMO) {
                refreshProgress();
                setInterval(refreshProgress, 3000);
            }
            if (IS_SPECTATOR) {
                // Guru di proyektor hanya memantau: panel soal, emoji & ganti tim disembunyikan.
                ['quizConsoleWrapper', 'toggleQuizPanelBtn', 'openLobbyBtn'].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el) el.classList.add('hidden');
                });
                state.focusedLaneId = 0;
                renderLaneSwitcherBar();
                document.getElementById('hudScoreText').textContent = 'Pemantau';
            }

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

