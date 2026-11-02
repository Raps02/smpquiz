@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Benteng Kuis SMP';
    $pName = $playerName ?? (auth()->user()->name ?? (session('student_name') ?? 'Prajurit Siswa'));
    $playerTeamId = (int) request('team', ($player->team ?? session('player_team') ?? 1));
    $initialTeam = ($playerTeamId % 2 === 1) ? 'red' : 'blue';
    $isHost = (isset($room) && auth()->check() && (auth()->id() === ($room->teacher_id ?? $room->user_id ?? 0))) || (auth()->check() && (auth()->user()->role ?? '') === 'guru') || request('host') === '1' || (!empty($isHost) && $isHost === true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🏰 {{ $roomTitle }} - Benteng Kuis Kelompok | SMP Quiz</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800;900&family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    @include('partials.broadcasting-config')
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            background: #090d16;
            font-family: 'Plus Jakarta Sans', sans-serif;
            touch-action: none;
            user-select: none;
        }
        canvas {
            display: block;
            width: 100vw;
            height: 100vh;
            image-rendering: pixelated;
        }
        .hud-glass {
            background: rgba(15, 23, 42, 0.88);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        .quiz-opt-btn {
            transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .quiz-opt-btn:active:not(:disabled) {
            transform: scale(0.97);
        }
        @keyframes flagWave {
            0%, 100% { transform: rotate(-3deg) scale(1); }
            50% { transform: rotate(4deg) scale(1.05); }
        }
        .animate-flag {
            animation: flagWave 2s ease-in-out infinite;
        }
    </style>
</head>
<body class="relative w-screen h-screen bg-slate-950 text-slate-100" style="background-color: #0b1220; color: #f8fafc;">

    <!-- Tombol Kembali Standar -->
    @include('game.partials.game-back-button')

    <!-- Canvas Visual Medan Pertempuran Benteng 2D Pixel Art -->
    <canvas id="fortressCanvas"></canvas>

    <!-- Top HUD Bar: Status Markas Merah vs Biru & Garis Wilayah -->
    <div class="fixed top-3 left-1/2 -translate-x-1/2 w-[95%] max-w-5xl z-30 pointer-events-auto">
        <div class="hud-glass rounded-2xl p-3 shadow-2xl flex flex-col gap-2">
            
            <div class="flex items-center justify-between">
                <!-- Markas Merah Info -->
                <div class="flex items-center gap-2.5">
                    <img src="/asset-kelompok-games/assets/kelompok/markas_merah.png" class="w-9 h-9 object-contain drop-shadow" onerror="this.src='/images/shield-red.png'" alt="Benteng Merah">
                    <div>
                        <div class="text-xs font-black text-rose-400 uppercase tracking-wider flex items-center gap-1">
                            <span>BENTENG MERAH</span>
                            <span id="redActiveBadge" class="hidden text-[10px] bg-rose-600 text-white px-1.5 py-0.5 rounded-full font-bold">TIM KAMU</span>
                        </div>
                        <div class="text-lg font-black text-white leading-none" id="redScore">0 Pts</div>
                    </div>
                </div>

                <!-- Status Round & Tongkat Estafet -->
                <div class="text-center flex flex-col items-center">
                    <div class="text-[11px] font-bold text-amber-400 uppercase tracking-widest flex items-center gap-1.5">
                        <img src="/asset-kelompok-games/assets/kelompok/tongkat_estafet.png" class="w-4 h-4 object-contain inline-block" onerror="this.style.display='none'">
                        <span>POS <span id="hudPosNum">1</span> / 10</span>
                    </div>
                    <div class="text-xs text-slate-300 font-semibold" id="hudTimer">⏱️ 20s</div>
                </div>

                <!-- Markas Biru Info -->
                <div class="flex items-center gap-2.5 flex-row-reverse text-right">
                    <img src="/asset-kelompok-games/assets/kelompok/markas_biru.png" class="w-9 h-9 object-contain drop-shadow" onerror="this.src='/images/shield-blue.png'" alt="Benteng Biru">
                    <div>
                        <div class="text-xs font-black text-sky-400 uppercase tracking-wider flex items-center gap-1 justify-end">
                            <span id="blueActiveBadge" class="hidden text-[10px] bg-sky-600 text-white px-1.5 py-0.5 rounded-full font-bold">TIM KAMU</span>
                            <span>BENTENG BIRU</span>
                        </div>
                        <div class="text-lg font-black text-white leading-none" id="blueScore">0 Pts</div>
                    </div>
                </div>
            </div>

            <!-- Tug of War Fortress Territory Bar -->
            <div class="relative w-full h-4 bg-slate-900 rounded-full overflow-hidden border border-slate-700">
                <div id="territoryRed" class="absolute left-0 top-0 bottom-0 bg-gradient-to-r from-rose-600 to-rose-400 transition-all duration-500" style="width: 50%;"></div>
                <div id="territoryBlue" class="absolute right-0 top-0 bottom-0 bg-gradient-to-l from-sky-600 to-sky-400 transition-all duration-500" style="width: 50%;"></div>
                <div class="absolute inset-0 flex justify-between px-3 items-center text-[9px] font-black text-white/90 pointer-events-none">
                    <span>🚩 MARKAS MERAH</span>
                    <span>GARIS PERTAHANAN BENTENG 🚩</span>
                </div>
            </div>

            <!-- Turn Relay Notice Banner -->
            <div id="turnRelayBanner" class="text-center py-1 px-2 rounded-xl text-xs font-bold transition-all bg-amber-500/20 text-amber-300 border border-amber-500/40">
                Memuat giliran bertanding...
            </div>
        </div>
    </div>

    <!-- Active Responder Quiz Modal Panel (Ditampilkan saat pos aktif) -->
    <div id="quizOverlay" class="fixed inset-x-0 bottom-3 flex justify-center z-40 px-3 pointer-events-auto">
        <div class="w-full max-w-2xl hud-glass rounded-2xl p-4 sm:p-5 shadow-2xl border border-white/20 transition-all duration-300">
            
            <!-- Question Header -->
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-indigo-600 text-white flex items-center gap-1">
                    <i class="bi bi-shield-fill"></i> Pos Benteng #<span id="qPosNum">1</span>
                </span>
                <span id="qSubjectBadge" class="text-xs font-bold px-2.5 py-1 rounded-full bg-slate-700 text-amber-300">
                    IPA Terpadu SMP
                </span>
                <span class="text-xs font-black text-slate-300" id="qTimerText">20s</span>
            </div>

            <!-- Question Text -->
            <h3 id="questionText" class="text-base sm:text-lg font-bold text-white text-center mb-4 leading-relaxed min-h-[48px]">
                Pertanyaan benteng akan muncul di sini...
            </h3>

            <!-- Options Grid (4 Pilihan) -->
            <div id="optionsGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <!-- Dynamically rendered -->
            </div>

            <!-- Spectator Notice (Ditampilkan jika BUKAN giliran pemain) -->
            <div id="spectatorOverlay" class="hidden flex-col items-center justify-center p-3 text-center bg-slate-900/90 rounded-xl border border-amber-400/40 mt-3">
                <div class="flex items-center gap-2 text-amber-300 font-bold text-sm mb-1">
                    <i class="bi bi-eye-fill"></i> <span>MODE PENONTON (SPECTATOR)</span>
                </div>
                <p id="spectatorNoticeText" class="text-xs text-slate-300 mb-3">
                    Rekanmu sedang memegang tongkat estafet dan menjawab soal ini. Berikan sorakan semangat!
                </p>
                <div class="flex items-center justify-center gap-2">
                    <button onclick="sendCheer('🛡️ Bertahan!')" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold border border-slate-600 active:scale-95 transition">
                        🛡️ Bertahan!
                    </button>
                    <button onclick="sendCheer('⚔️ Serbu!')" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold border border-slate-600 active:scale-95 transition">
                        ⚔️ Serbu!
                    </button>
                    <button onclick="sendCheer('🔥 Semangat!')" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold border border-slate-600 active:scale-95 transition">
                        🔥 Semangat!
                    </button>
                    <button onclick="sendCheer('⚡ Gaspol!')" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold border border-slate-600 active:scale-95 transition">
                        ⚡ Gaspol!
                    </button>
                </div>
            </div>

            <!-- Answer Result Banner (Lolosin tanpa nilai feedback) -->
            <div id="feedbackBanner" class="hidden mt-3 p-3 rounded-xl text-center font-bold text-sm transition-all"></div>
        </div>
    </div>

    <!-- Live Floating Emotes Container -->
    <div id="emotesContainer" class="fixed inset-0 pointer-events-none z-50 overflow-hidden"></div>

    <!-- Host Teacher Control Panel -->
    @if($isHost)
    <div class="fixed top-28 right-4 z-40 bg-slate-900/90 border border-amber-500/40 rounded-xl p-2.5 flex flex-col gap-1.5 shadow-xl">
        <span class="text-[10px] font-black text-amber-400 uppercase tracking-widest text-center">GURU / HOST</span>
        <button id="btnHostNext" class="px-2.5 py-1 text-xs font-bold bg-amber-500 hover:bg-amber-600 text-slate-900 rounded-lg">
            Pos Berikutnya ⏩
        </button>
        <button id="btnHostReset" class="px-2.5 py-1 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-lg">
            Reset Benteng 🔄
        </button>
    </div>
    @endif

    <!-- Game Over Modal -->
    <div id="gameOverModal" class="fixed inset-0 bg-slate-950/90 backdrop-blur-md hidden items-center justify-center z-50 p-4">
        <div class="hud-glass rounded-3xl p-6 sm:p-8 max-w-md w-full text-center border-2 border-amber-400 shadow-2xl animate-in zoom-in-95">
            <div class="w-20 h-20 mx-auto mb-3 flex items-center justify-center">
                <img id="winnerFlagImg" src="/asset-kelompok-games/assets/kelompok/bendera_merah_1.png" class="w-16 h-16 object-contain animate-flag">
            </div>
            <h2 id="winnerText" class="text-2xl font-black text-amber-400 mb-1">BENTENG MERAH JUARA!</h2>
            <p id="winnerSubText" class="text-xs text-slate-300 mb-4">Pertempuran 10 Pos Benteng telah selesai.</p>

            <div class="bg-slate-900/80 rounded-2xl p-4 mb-3 border border-slate-700 flex justify-around">
                <div>
                    <div class="text-[11px] text-rose-400 font-bold uppercase">BENTENG MERAH</div>
                    <div class="text-2xl font-black text-white" id="finalRedScore">0</div>
                </div>
                <div class="w-px bg-slate-700"></div>
                <div>
                    <div class="text-[11px] text-sky-400 font-bold uppercase">BENTENG BIRU</div>
                    <div class="text-2xl font-black text-white" id="finalBlueScore">0</div>
                </div>
            </div>

            <!-- Tinjau Pembahasan & Kunci Jawaban Lengkap (Di Akhir Game) -->
            <div class="w-full text-left space-y-2 mb-4">
                <div class="flex items-center justify-between border-b border-white/10 pb-1.5">
                    <span class="text-xs font-black text-amber-300 uppercase tracking-wider flex items-center gap-1.5">
                        <span>📖</span>
                        <span>Pembahasan & Kunci Jawaban</span>
                    </span>
                    <span class="text-[10px] font-bold text-slate-400" id="bentengReviewCount">10 Soal</span>
                </div>
                <div id="bentengReviewList" class="space-y-2 max-h-48 overflow-y-auto pr-1 text-xs">
                    <!-- Rendered via JS -->
                </div>
            </div>

            <div class="flex gap-2">
                <a href="{{ Auth::check() ? route('games.index') : url('/') }}" class="flex-1 py-2.5 bg-slate-800 hover:bg-slate-700 text-white rounded-xl font-bold text-sm transition">
                    {{ Auth::check() ? 'Katalog Game' : 'Ke Beranda' }}
                </a>
                <button onclick="location.reload()" class="flex-1 py-2.5 bg-gradient-to-r from-amber-500 to-amber-600 text-slate-900 rounded-xl font-black text-sm transition hover:brightness-110">
                    Main Lagi 🔄
                </button>
            </div>
        </div>
    </div>

    <!-- Game Engine Scripts -->
    <script>
        window.GAME_CONFIG = {
            roomCode: @json($roomCode),
            playerName: @json($pName),
            myTeam: @json($initialTeam),
            isHost: @json($isHost),
            questions: @json($questions ?? [])
        };

        // Fallback 10 Soal Kurikulum SMP
        if (!GAME_CONFIG.questions || GAME_CONFIG.questions.length === 0) {
            GAME_CONFIG.questions = [
                {
                    question: "Organel sel yang berfungsi sebagai tempat respirasi sel dan penghasil energi utama adalah...",
                    options: ["Mitokondria", "Ribosom", "Kloroplas", "Badan Golgi"],
                    answer: 0,
                    subject: "IPA Biologi"
                },
                {
                    question: "Jika sebuah mobil melaju dengan kecepatan 72 km/jam, berapa kecepatannya dalam satuan m/s?",
                    options: ["15 m/s", "20 m/s", "25 m/s", "30 m/s"],
                    answer: 1,
                    subject: "IPA Fisika"
                },
                {
                    question: "Hasil dari operasi hitung (-8) + 15 - (-5) adalah...",
                    options: ["12", "2", "22", "-12"],
                    answer: 2,
                    subject: "Matematika"
                },
                {
                    question: "Kerajaan maritim tertua yang bercorak Buddha di wilayah Nusantara adalah Kerajaan...",
                    options: ["Tarumanegara", "Kutai", "Majapahit", "Sriwijaya"],
                    answer: 3,
                    subject: "IPS Sejarah"
                },
                {
                    question: "Zat pewarna alami kuning yang sering digunakan dalam masakan tradisional berasal dari...",
                    options: ["Kunyit", "Daun Suji", "Wortel", "Buah Bit"],
                    answer: 0,
                    subject: "IPA Kimia"
                },
                {
                    question: "Gaya yang timbul akibat gesekan dua permukaan benda yang saling bersentuhan disebut...",
                    options: ["Gaya Magnet", "Gaya Gesek", "Gaya Gravitasi", "Gaya Pegas"],
                    answer: 1,
                    subject: "IPA Fisika"
                },
                {
                    question: "Sebuah segitiga memiliki alas 12 cm dan tinggi 8 cm. Luas segitiga tersebut adalah...",
                    options: ["96 cm²", "24 cm²", "48 cm²", "36 cm²"],
                    answer: 2,
                    subject: "Matematika"
                },
                {
                    question: "Lembaga negara yang berwenang mengubah dan menetapkan Undang-Undang Dasar adalah...",
                    options: ["DPR", "Presiden", "MA", "MPR"],
                    answer: 3,
                    subject: "PPKn"
                },
                {
                    question: "Gas utama yang dihasilkan dari proses fotosintesis tumbuhan hijau dan dihirup manusia adalah...",
                    options: ["Oksigen (O₂)", "Karbon Dioksida (CO₂)", "Nitrogen (N₂)", "Metana (CH₄)"],
                    answer: 0,
                    subject: "IPA Biologi"
                },
                {
                    question: "Planet terdekat dari matahari dalam tata surya kita adalah...",
                    options: ["Venus", "Merkurius", "Bumi", "Mars"],
                    answer: 1,
                    subject: "IPA Astronomi"
                }
            ];
        }

        // Web Audio Synthesizer
        const AudioFX = {
            ctx: null,
            init() {
                if (!this.ctx) {
                    this.ctx = new (window.AudioContext || window.webkitAudioContext)();
                }
            },
            playCorrect() {
                this.init();
                const now = this.ctx.currentTime;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(440, now);
                osc.frequency.exponentialRampToValueAtTime(880, now + 0.3);
                gain.gain.setValueAtTime(0.3, now);
                gain.gain.linearRampToValueAtTime(0, now + 0.35);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start(now);
                osc.stop(now + 0.35);
            },
            playWrong() {
                this.init();
                const now = this.ctx.currentTime;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(220, now);
                osc.frequency.linearRampToValueAtTime(110, now + 0.25);
                gain.gain.setValueAtTime(0.2, now);
                gain.gain.linearRampToValueAtTime(0, now + 0.25);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start(now);
                osc.stop(now + 0.25);
            },
            playFanfare() {
                this.init();
                [523.25, 659.25, 783.99, 1046.50].forEach((freq, i) => {
                    const now = this.ctx.currentTime + (i * 0.12);
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(freq, now);
                    gain.gain.setValueAtTime(0.25, now);
                    gain.gain.linearRampToValueAtTime(0, now + 0.25);
                    osc.connect(gain);
                    gain.connect(this.ctx.destination);
                    osc.start(now);
                    osc.stop(now + 0.25);
                });
            },
            playCheer() {
                this.init();
                const now = this.ctx.currentTime;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(600, now);
                osc.frequency.exponentialRampToValueAtTime(1200, now + 0.15);
                gain.gain.setValueAtTime(0.15, now);
                gain.gain.linearRampToValueAtTime(0, now + 0.15);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start(now);
                osc.stop(now + 0.15);
            }
        };

        /* ================= Aset 2D Pixel-Art Asli Kelompok & Taman ================= */
        const ASSETS = {
            markasMerah: '/asset-kelompok-games/assets/kelompok/markas_merah.png',
            markasBiru: '/asset-kelompok-games/assets/kelompok/markas_biru.png',
            flagRed: '/asset-kelompok-games/assets/kelompok/bendera_merah_1.png',
            flagBlue: '/asset-kelompok-games/assets/kelompok/bendera_biru_1.png',
            baton: '/asset-kelompok-games/assets/kelompok/tongkat_estafet.png',
            grass: '/asset-taman-kuis/1x/tiles/rumput_1.png',
            paving: '/asset-taman-kuis/1x/tiles/paving_batu.png',
            tree: '/asset-taman-kuis/1x/props/pohon_besar.png',
            pine: '/asset-taman-kuis/1x/props/pohon_cemara.png',
            rock: '/asset-taman-kuis/1x/props/batu_besar.png',
            posActive: '/asset-taman-kuis/1x/pos_kuis/pos_active.png',
            posDone: '/asset-taman-kuis/1x/pos_kuis/pos_done.png',
            posLocked: '/asset-taman-kuis/1x/pos_kuis/pos_locked.png',
            posPad: '/asset-taman-kuis/1x/pos_kuis/penanda_lantai_active.png',
            charRed: '/asset-labirin-kuis/karakter/olahraga_putra.png',
            charBlue: '/asset-labirin-kuis/karakter/olahraga_putri.png',
            shadow: '/asset-labirin-kuis/karakter/bayangan.png'
        };

        const IMAGES = {};
        Object.entries(ASSETS).forEach(([key, src]) => {
            const img = new Image();
            img.src = src;
            IMAGES[key] = img;
        });

        // State Pertandingan Benteng Kuis
        const state = {
            currentPos: 0,
            redScore: 0,
            blueScore: 0,
            territoryPct: 50,
            timer: 20,
            timerInterval: null,
            isAnsweringLocked: false,
            redMembers: [GAME_CONFIG.playerName, "Prajurit Merah 2", "Prajurit Merah 3"],
            blueMembers: ["Prajurit Biru 1", "Prajurit Biru 2", "Prajurit Biru 3"],
            isMyTurn: false,
            channel: null,
            answersHistory: []
        };

        // Setup Tim Pemain
        if (GAME_CONFIG.myTeam === 'red') {
            document.getElementById('redActiveBadge').classList.remove('hidden');
        } else {
            document.getElementById('blueActiveBadge').classList.remove('hidden');
        }

        // Inisialisasi Canvas Visual
        const canvas = document.getElementById('fortressCanvas');
        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = false;

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            ctx.imageSmoothingEnabled = false;
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        // Render Canvas Loop (Authentic 2D Pixel-Art Battlefield)
        function renderBattlefield() {
            ctx.imageSmoothingEnabled = false;
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            const w = canvas.width;
            const h = canvas.height;
            const arenaY = h * 0.32;
            const arenaH = h * 0.45;

            // 1. Langit Latar Belakang (Twilight Dawn)
            const grad = ctx.createLinearGradient(0, 0, 0, arenaY);
            grad.addColorStop(0, '#020617');
            grad.addColorStop(0.7, '#0f172a');
            grad.addColorStop(1, '#1e293b');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, w, arenaY);

            // 2. Lapangan Rumput Hijau (Menggunakan Aset rumput_1.png)
            ctx.fillStyle = '#14532d';
            ctx.fillRect(0, arenaY, w, arenaH);

            const grassImg = IMAGES.grass;
            if (grassImg && grassImg.complete) {
                const tileSize = 32;
                for (let x = 0; x < w; x += tileSize) {
                    for (let y = arenaY; y < arenaY + arenaH; y += tileSize) {
                        ctx.drawImage(grassImg, x, y, tileSize, tileSize);
                    }
                }
            }

            // Jalan Paving Batu di Tengah Arena Antar Benteng
            const pathY = arenaY + arenaH * 0.45;
            const pathH = 48;
            const pavingImg = IMAGES.paving;
            if (pavingImg && pavingImg.complete) {
                for (let x = 0; x < w; x += 32) {
                    ctx.drawImage(pavingImg, x, pathY, 32, pathH);
                }
            } else {
                ctx.fillStyle = '#334155';
                ctx.fillRect(0, pathY, w, pathH);
            }

            // Pohon-pohon dan Batu Hiasan Medan Tempur
            const treeImg = IMAGES.tree;
            const pineImg = IMAGES.pine;
            const rockImg = IMAGES.rock;

            if (treeImg && treeImg.complete) {
                ctx.drawImage(treeImg, w * 0.18, arenaY + 10, 64, 64);
                ctx.drawImage(treeImg, w * 0.78, arenaY + 10, 64, 64);
            }
            if (pineImg && pineImg.complete) {
                ctx.drawImage(pineImg, w * 0.28, arenaY + 15, 48, 64);
                ctx.drawImage(pineImg, w * 0.68, arenaY + 15, 48, 64);
            }
            if (rockImg && rockImg.complete) {
                ctx.drawImage(rockImg, w * 0.48, arenaY + 20, 32, 24);
            }

            // 3. Markas Merah (Kiri) & Markas Biru (Kanan) Menggunakan Aset Asli
            const baseSize = Math.min(130, w * 0.16);
            const markasMerah = IMAGES.markasMerah;
            const markasBiru = IMAGES.markasBiru;
            const shadowImg = IMAGES.shadow;

            // Markas Merah
            if (shadowImg && shadowImg.complete) {
                ctx.drawImage(shadowImg, 20, pathY + 30, baseSize, 28);
            }
            if (markasMerah && markasMerah.complete && markasMerah.naturalWidth > 0) {
                ctx.drawImage(markasMerah, 20, pathY - baseSize + 50, baseSize, baseSize);
            } else {
                ctx.fillStyle = '#ef4444';
                ctx.fillRect(20, pathY - 40, baseSize, baseSize);
            }

            // Markas Biru
            const rightBaseX = w - baseSize - 20;
            if (shadowImg && shadowImg.complete) {
                ctx.drawImage(shadowImg, rightBaseX, pathY + 30, baseSize, 28);
            }
            if (markasBiru && markasBiru.complete && markasBiru.naturalWidth > 0) {
                ctx.drawImage(markasBiru, rightBaseX, pathY - baseSize + 50, baseSize, baseSize);
            } else {
                ctx.fillStyle = '#3b82f6';
                ctx.fillRect(rightBaseX, pathY - 40, baseSize, baseSize);
            }

            // 4. Pasukan Prajurit 2D Asli (Spritesheet: olahraga_putra & putri)
            const charRed = IMAGES.charRed;
            const charBlue = IMAGES.charBlue;
            const batonImg = IMAGES.baton;
            const animCol = Math.floor((Date.now() / 150) % 4);

            // Prajurit Merah (Hadap Kanan - Row 2)
            if (charRed && charRed.complete) {
                // Prajurit 1 (Aktif / Depan)
                ctx.drawImage(shadowImg, 150, pathY + 36, 32, 14);
                ctx.drawImage(charRed, animCol * 16, 2 * 24, 16, 24, 146, pathY - 6, 40, 60);

                // Tongkat Estafet mengambang jika Tim Merah aktif
                if (state.isMyTurn && GAME_CONFIG.myTeam === 'red' && batonImg && batonImg.complete) {
                    const bobY = Math.sin(Date.now() / 180) * 6;
                    ctx.drawImage(batonImg, 156, pathY - 32 + bobY, 20, 20);
                }

                // Prajurit 2 (Pengawal Belakang)
                ctx.drawImage(shadowImg, 110, pathY + 12, 28, 12);
                ctx.drawImage(charRed, 0, 2 * 24, 16, 24, 108, pathY - 26, 34, 50);
            }

            // Prajurit Biru (Hadap Kiri - Row 1)
            if (charBlue && charBlue.complete) {
                // Prajurit 1 (Aktif / Depan)
                ctx.drawImage(shadowImg, w - 180, pathY + 36, 32, 14);
                ctx.drawImage(charBlue, animCol * 16, 1 * 24, 16, 24, w - 186, pathY - 6, 40, 60);

                // Tongkat Estafet jika Tim Biru aktif
                if (state.isMyTurn && GAME_CONFIG.myTeam === 'blue' && batonImg && batonImg.complete) {
                    const bobY = Math.sin(Date.now() / 180) * 6;
                    ctx.drawImage(batonImg, w - 176, pathY - 32 + bobY, 20, 20);
                }

                // Prajurit 2 (Pengawal Belakang)
                ctx.drawImage(shadowImg, w - 140, pathY + 12, 28, 12);
                ctx.drawImage(charBlue, 0, 1 * 24, 16, 24, w - 142, pathY - 26, 34, 50);
            }

            // 5. 10 Pos Pertahanan di antara dua markas (Menggunakan Aset pos_active, pos_done, pos_locked)
            const startX = 220;
            const endX = w - 220;
            const stepX = (endX - startX) / 9;

            const posPad = IMAGES.posPad;
            const posActive = IMAGES.posActive;
            const posDone = IMAGES.posDone;
            const posLocked = IMAGES.posLocked;

            for (let i = 0; i < 10; i++) {
                const posX = startX + (i * stepX);
                const isCurrent = (i === state.currentPos);
                const isPassed = (i < state.currentPos);

                // Podium lantai
                if (posPad && posPad.complete) {
                    ctx.drawImage(posPad, posX - 18, pathY + 28, 36, 18);
                }

                // Kios Pos Soal
                let pImg = posLocked;
                if (isCurrent) pImg = posActive;
                else if (isPassed) pImg = posDone;

                if (pImg && pImg.complete && pImg.naturalWidth > 0) {
                    ctx.drawImage(pImg, posX - 18, pathY - 14, 36, 44);
                } else {
                    ctx.fillStyle = isCurrent ? '#fbbf24' : isPassed ? '#10b981' : '#64748b';
                    ctx.beginPath();
                    ctx.arc(posX, pathY + 8, isCurrent ? 14 : 9, 0, Math.PI * 2);
                    ctx.fill();
                }

                // Nomor Pos Badge
                ctx.fillStyle = isCurrent ? '#f59e0b' : '#ffffff';
                ctx.font = 'bold 11px Plus Jakarta Sans';
                ctx.textAlign = 'center';
                ctx.fillText((i + 1).toString(), posX, pathY + 54);
            }

            // 6. Posisi Garis Bendera Pertempuran (Capture The Flag)
            const battleX = startX + (state.territoryPct / 100) * (endX - startX);
            const flagImg = (state.territoryPct >= 50) ? IMAGES.flagRed : IMAGES.flagBlue;

            if (flagImg && flagImg.complete && flagImg.naturalWidth > 0) {
                const waveY = Math.sin(Date.now() / 250) * 4;
                ctx.drawImage(flagImg, battleX - 18, pathY - 56 + waveY, 36, 48);
            } else {
                ctx.fillStyle = '#fbbf24';
                ctx.fillRect(battleX - 6, pathY - 40, 12, 40);
            }

            requestAnimationFrame(renderBattlefield);
        }
        renderBattlefield();

        // Turn-Based Relay Rotation System
        function updateTurnSystem() {
            const teamList = (GAME_CONFIG.myTeam === 'red') ? state.redMembers : state.blueMembers;
            const activeMemberName = teamList[state.currentPos % teamList.length];
            state.isMyTurn = (GAME_CONFIG.playerName === activeMemberName);

            const banner = document.getElementById('turnRelayBanner');
            const spectatorOverlay = document.getElementById('spectatorOverlay');
            const optionsGrid = document.getElementById('optionsGrid');

            if (state.isMyTurn) {
                banner.className = "text-center py-1.5 px-3 rounded-xl text-xs font-black transition-all bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 animate-pulse";
                banner.innerHTML = `👑 GILIRANMU MENJAWAB! Kamu memegang Tongkat Estafet Pos #${state.currentPos + 1}`;
                spectatorOverlay.classList.add('hidden');
                optionsGrid.classList.remove('opacity-40', 'pointer-events-none');
            } else {
                banner.className = "text-center py-1.5 px-3 rounded-xl text-xs font-black transition-all bg-amber-500/20 text-amber-300 border border-amber-500/40";
                banner.innerHTML = `🛡️ MODE PENONTON: Tongkat Estafet dipegang oleh <b>${activeMemberName}</b>`;
                spectatorOverlay.classList.remove('hidden');
                document.getElementById('spectatorNoticeText').innerText = `${activeMemberName} sedang berpikir dan memilih jawaban. Berikan sorakan semangat!`;
                optionsGrid.classList.add('opacity-40', 'pointer-events-none');
            }
        }

        // Render Pos Pertanyaan Saat Ini
        function renderCurrentQuestion() {
            if (state.currentPos >= GAME_CONFIG.questions.length) {
                finishGame();
                return;
            }

            state.isAnsweringLocked = false;
            state.timer = 20;

            const q = GAME_CONFIG.questions[state.currentPos];
            document.getElementById('hudPosNum').innerText = (state.currentPos + 1);
            document.getElementById('qPosNum').innerText = (state.currentPos + 1);
            document.getElementById('qSubjectBadge').innerText = q.subject || "Kuis Terpadu SMP";
            document.getElementById('questionText').innerText = q.question;

            // Reset Banner Feedback
            const fb = document.getElementById('feedbackBanner');
            fb.classList.add('hidden');
            fb.innerText = '';

            // Update Turn
            updateTurnSystem();

            // Render Options
            const grid = document.getElementById('optionsGrid');
            grid.innerHTML = '';
            const labels = ['A', 'B', 'C', 'D'];

            q.options.forEach((opt, idx) => {
                const btn = document.createElement('button');
                btn.className = `quiz-opt-btn flex items-center gap-3 p-3 text-left rounded-xl font-bold text-sm text-white bg-slate-800/90 border border-slate-700 hover:border-amber-400 hover:bg-slate-700 active:scale-95 transition shadow-md`;
                btn.innerHTML = `
                    <span class="w-7 h-7 rounded-lg bg-slate-700 flex items-center justify-center font-black text-amber-300 text-xs shrink-0">${labels[idx]}</span>
                    <span class="flex-1">${opt}</span>
                `;
                btn.onclick = () => handleAnswer(idx);
                grid.appendChild(btn);
            });

            // Start Timer Countdown
            clearInterval(state.timerInterval);
            state.timerInterval = setInterval(() => {
                state.timer--;
                document.getElementById('hudTimer').innerText = `⏱️ ${state.timer}s`;
                document.getElementById('qTimerText').innerText = `${state.timer}s`;

                if (state.timer <= 0) {
                    clearInterval(state.timerInterval);
                    handleAnswer(-1); // Timeout -> Lolosin tanpa nilai (+0 poin)
                }
            }, 1000);
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
        }

        // Handle Jawaban (ATURAN: Lolosin tanpa nilai jika salah atau timeout, pembahasan di akhir game)
        function handleAnswer(selectedIndex) {
            if (state.isAnsweringLocked) return;
            state.isAnsweringLocked = true;
            clearInterval(state.timerInterval);

            const q = GAME_CONFIG.questions[state.currentPos];
            const isCorrect = (selectedIndex === q.answer);
            const fb = document.getElementById('feedbackBanner');
            fb.classList.remove('hidden');

            const btns = document.querySelectorAll('.quiz-opt-btn');

            // Catat jawaban untuk review lengkap di akhir game
            const chosenText = selectedIndex >= 0 && q.options && q.options[selectedIndex] ? q.options[selectedIndex] : '(Waktu Habis)';
            const correctKey = (q.options && q.options[q.answer]) ? q.options[q.answer] : '';
            state.answersHistory.push({
                nomor: state.currentPos + 1,
                pertanyaan: q.question,
                jawabanKamu: chosenText,
                kunciBenar: correctKey,
                isCorrect: isCorrect,
                pembahasan: q.explanation || q.pembahasan || 'Pembahasan materi strategi pos benteng.'
            });

            if (selectedIndex >= 0 && btns[selectedIndex]) {
                btns[selectedIndex].classList.remove('bg-slate-800/90', 'border-slate-700');
                btns[selectedIndex].classList.add('bg-sky-600/40', 'border-sky-400', 'text-white');
            }

            if (isCorrect) {
                AudioFX.playCorrect();
                if (GAME_CONFIG.myTeam === 'red') {
                    state.redScore += 100;
                    state.territoryPct = Math.min(90, state.territoryPct + 5);
                } else {
                    state.blueScore += 100;
                    state.territoryPct = Math.max(10, state.territoryPct - 5);
                }
                updateHUD();

                fb.className = "mt-3 p-3 rounded-xl text-center font-bold text-xs bg-sky-500/20 text-sky-200 border border-sky-500/40";
                fb.innerHTML = `✓ <b>JAWABAN TERSIMPAN! (+100 Poin)</b> Benteng timmu bergerak maju! Kunci & pembahasan lengkap ada di akhir permainan.`;
            } else {
                AudioFX.playWrong();
                // ATURAN: Lolosin tanpa nilai (+0 poin, lanjut tanpa macet)
                fb.className = "mt-3 p-3 rounded-xl text-center font-bold text-xs bg-slate-800/90 text-slate-300 border border-slate-700";
                fb.innerHTML = `✓ <b>JAWABAN TERSIMPAN (0 Poin)</b> Diloloskan ke pos berikutnya. Kunci & pembahasan lengkap dapat kamu tinjau di akhir game.`;
            }

            // Sync ke Echo Whisper jika Reverb aktif
            if (state.channel && typeof state.channel.whisper === 'function') {
                state.channel.whisper('benteng-answered', {
                    pos: state.currentPos,
                    isCorrect: isCorrect,
                    team: GAME_CONFIG.myTeam,
                    responder: GAME_CONFIG.playerName
                });
            }

            // Delay 1.8s lalu pindah ke Pos berikutnya secara otomatis
            setTimeout(() => {
                state.currentPos++;
                renderCurrentQuestion();
            }, 1800);
        }

        function updateHUD() {
            document.getElementById('redScore').innerText = `${state.redScore} Pts`;
            document.getElementById('blueScore').innerText = `${state.blueScore} Pts`;
            document.getElementById('territoryRed').style.width = `${state.territoryPct}%`;
            document.getElementById('territoryBlue').style.width = `${100 - state.territoryPct}%`;
        }

        // Emote Sorakan (Spectator Mode Interaction)
        window.sendCheer = function(text) {
            AudioFX.playCheer();
            spawnFloatingEmote(text);

            if (state.channel && typeof state.channel.whisper === 'function') {
                state.channel.whisper('benteng-cheer', {
                    text: text,
                    sender: GAME_CONFIG.playerName
                });
            }
        };

        function spawnFloatingEmote(text) {
            const container = document.getElementById('emotesContainer');
            const el = document.createElement('div');
            el.className = "absolute text-sm font-black text-white px-3 py-1 rounded-full bg-slate-900/80 border border-amber-400 shadow-lg pointer-events-none transition-all duration-1000";
            el.style.left = `${Math.random() * 60 + 20}%`;
            el.style.bottom = `20%`;
            el.innerText = text;
            container.appendChild(el);

            setTimeout(() => {
                el.style.transform = `translateY(-120px) scale(1.1)`;
                el.style.opacity = '0';
            }, 50);

            setTimeout(() => el.remove(), 1100);
        }

        // Selesaikan Permainan
        function finishGame() {
            clearInterval(state.timerInterval);
            AudioFX.playFanfare();

            const isRedWin = (state.redScore > state.blueScore) || (state.redScore === state.blueScore && state.territoryPct >= 50);
            document.getElementById('winnerText').innerText = isRedWin ? "BENTENG MERAH JUARA! 🚩" : "BENTENG BIRU JUARA! 🚩";
            document.getElementById('winnerFlagImg').src = isRedWin ? "/asset-kelompok-games/assets/kelompok/bendera_merah_1.png" : "/asset-kelompok-games/assets/kelompok/bendera_biru_1.png";
            document.getElementById('finalRedScore').innerText = state.redScore;
            document.getElementById('finalBlueScore').innerText = state.blueScore;

            // Render Preview & Pembahasan Lengkap di Akhir Game
            const reviewList = document.getElementById('bentengReviewList');
            const reviewCount = document.getElementById('bentengReviewCount');
            if (reviewCount) reviewCount.textContent = `${state.answersHistory.length} Soal`;
            if (reviewList && state.answersHistory.length > 0) {
                reviewList.innerHTML = state.answersHistory.map((item) => `
                    <div class="p-3 rounded-2xl border ${item.isCorrect ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/40 border-rose-500/40 text-rose-200'} space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-extrabold text-white text-xs">#${item.nomor}. ${escapeHtml(item.pertanyaan)}</span>
                            <span class="font-mono font-black shrink-0 px-2 py-0.5 rounded text-[10px] ${item.isCorrect ? 'bg-emerald-500/30 text-emerald-300' : 'bg-rose-500/30 text-rose-300'}">${item.isCorrect ? 'BENAR ✓' : 'KURANG TEPAT ✗'}</span>
                        </div>
                        <div class="text-[11px] text-slate-300">Pilihan: <span class="font-bold ${item.isCorrect ? 'text-emerald-300' : 'text-rose-300'}">${escapeHtml(item.jawabanKamu)}</span></div>
                        <div class="text-[11px] text-emerald-300">Kunci Jawaban: <span class="font-black text-white">${escapeHtml(item.kunciBenar)}</span></div>
                        ${item.pembahasan ? `<div class="text-[10.5px] text-slate-300/90 pt-1.5 border-t border-white/10 italic">💡 Pembahasan: ${escapeHtml(item.pembahasan)}</div>` : ''}
                    </div>
                `).join('');
            }

            document.getElementById('gameOverModal').classList.remove('hidden');
            document.getElementById('gameOverModal').classList.add('flex');
        }

        // Host Teacher Controls
        @if($isHost)
        document.getElementById('btnHostNext')?.addEventListener('click', () => {
            clearInterval(state.timerInterval);
            state.currentPos++;
            renderCurrentQuestion();
        });
        document.getElementById('btnHostReset')?.addEventListener('click', () => {
            if (confirm("Reset ulang pertempuran benteng ke Pos 1?")) {
                state.currentPos = 0;
                state.redScore = 0;
                state.blueScore = 0;
                state.territoryPct = 50;
                updateHUD();
                renderCurrentQuestion();
            }
        });
        @endif

        // Realtime Reverb Presence Setup
        document.addEventListener('DOMContentLoaded', () => {
            if (window.Echo && GAME_CONFIG.roomCode) {
                const channelName = `game-room.${GAME_CONFIG.roomCode}`;
                state.channel = window.Echo.join(channelName)
                    .here((users) => {
                        const reds = users.filter((u, i) => i % 2 === 0).map(u => u.name || 'Prajurit');
                        const blues = users.filter((u, i) => i % 2 === 1).map(u => u.name || 'Prajurit');
                        if (reds.length > 0) state.redMembers = reds;
                        if (blues.length > 0) state.blueMembers = blues;
                        updateTurnSystem();
                    })
                    .joining((user) => {
                        if (state.redMembers.length <= state.blueMembers.length) {
                            state.redMembers.push(user.name);
                        } else {
                            state.blueMembers.push(user.name);
                        }
                        updateTurnSystem();
                    })
                    .leaving((user) => {
                        state.redMembers = state.redMembers.filter(n => n !== user.name);
                        state.blueMembers = state.blueMembers.filter(n => n !== user.name);
                        updateTurnSystem();
                    })
                    .listenForWhisper('benteng-answered', (data) => {
                        if (data.pos === state.currentPos) {
                            if (data.isCorrect) {
                                if (data.team === 'red') state.redScore += 100;
                                else state.blueScore += 100;
                            }
                            updateHUD();
                            setTimeout(() => {
                                state.currentPos++;
                                renderCurrentQuestion();
                            }, 1000);
                        }
                    })
                    .listenForWhisper('benteng-cheer', (data) => {
                        spawnFloatingEmote(`${data.sender}: ${data.text}`);
                    });
            }

            // Start Question 1
            renderCurrentQuestion();
        });
    </script>
</body>
</html>
