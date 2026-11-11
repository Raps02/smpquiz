@php
    $roomCode = (string) ($room->code ?? $room->room_code ?? 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Benteng Kuis SMP';
    $pName = $playerName ?? 'Prajurit Siswa';
    // Guru = pemilik sesi (dari controller); tim murid ditentukan server (kelompok ganjil merah, genap biru).
    $isHost = !empty($isHost);
    $isDemo = !empty($isDemo) || $roomCode === 'DEMO99';
    // Preview dibuka sebagai guru, tapi tetap dimainkan (panel soal tampil).
    $playsQuiz = !$isHost || $isDemo;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🏰 {{ $roomTitle }} - Benteng Kuis Kelompok | SMP Quiz</title>
    @include('partials.prevent-back-cache')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800;900&family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    @include('partials.broadcasting-config')
    @include('partials.game.answer-sync', ['roomCode' => $roomCode, 'isHost' => $isHost])
    {{-- Tailwind CDN (seperti Block Blast): halaman game tidak bergantung pada hasil npm run build. --}}
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>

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
    {{-- Popup giliran & jeda setelah jawaban salah (lihat public/js/qm-play-aids.js) --}}
    <script src="{{ asset('js/qm-play-aids.js') }}?v={{ @filemtime(public_path('js/qm-play-aids.js')) }}"></script>
</head>
<body class="relative w-screen h-screen">

    <!-- Tombol Kembali Standar -->
    @include('game.partials.hud', ['hud' => [
        'name' => $playerName ?? 'Pemain',
        'stats' => [
            ['label' => 'Benteng Merah', 'source' => '#redScore', 'value' => '0', 'number' => true],
            ['label' => 'Benteng Biru', 'source' => '#blueScore', 'value' => '0', 'number' => true],
            ['label' => 'Soal', 'source' => 'span:has(> #hudPosNum)', 'value' => '1', 'number' => true],
            ['label' => 'Waktu', 'source' => '#hudTimer', 'strip' => '^\\W+', 'value' => '20s'],
        ],
        // Baris skor tim lama digantikan HUD; garis wilayah & pengumuman giliran tetap, tepat di bawah HUD.
        'hide' => ['#legacyTopHud > div > div:first-child'],
        'belowHud' => ['#legacyTopHud'],
    ]])

    @if(!empty($isHost))
        @include('game.partials.host-game-controls')
    @endif

    <!-- Canvas Visual Medan Pertempuran Benteng 2D Pixel Art -->
    <canvas id="fortressCanvas"></canvas>

    <!-- Top HUD Bar: Status Markas Merah vs Biru & Garis Wilayah -->
    <div id="legacyTopHud" class="fixed top-14 sm:top-16 xl:top-3 left-1/2 -translate-x-1/2 w-[95%] max-w-4xl xl:max-w-3xl z-30 pointer-events-auto">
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
                        <span>SOAL <span id="hudPosNum">1</span> / <span id="hudPosTotal">-</span></span>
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
                Memuat pertempuran...
            </div>
        </div>
    </div>

    <!-- Panel Soal Murid (setiap murid menjawab semua soal; jawaban benar = pasukan timnya menyerang) -->
    @if($playsQuiz)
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

            <!-- Answer Result Banner (Lolosin tanpa nilai feedback) -->
            <div id="feedbackBanner" class="hidden mt-3 p-3 rounded-xl text-center font-bold text-sm transition-all"></div>
        </div>
    </div>
    @endif

    <!-- Live Floating Emotes Container -->
    <div id="emotesContainer" class="fixed inset-0 pointer-events-none z-50 overflow-hidden"></div>

    <!-- Game Over Modal -->
    <div id="gameOverModal" class="fixed inset-0 bg-slate-950/90 backdrop-blur-md hidden items-center justify-center z-50 p-4">
        <div class="hud-glass rounded-3xl p-6 sm:p-8 max-w-md w-full text-center border-2 border-amber-400 shadow-2xl animate-in zoom-in-95">
            <div class="w-20 h-20 mx-auto mb-3 flex items-center justify-center">
                <img id="winnerFlagImg" src="/asset-kelompok-games/assets/kelompok/bendera_merah_1.png" class="w-16 h-16 object-contain animate-flag">
            </div>
            <h2 id="winnerText" class="text-2xl font-black text-amber-400 mb-1">BENTENG MERAH JUARA!</h2>
            <p id="winnerSubText" class="text-xs text-slate-300 mb-4">Semua soal telah dijawab.</p>

            <div class="bg-slate-900/80 rounded-2xl p-4 mb-4 border border-slate-700 flex justify-around">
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
            <div class="w-full text-left space-y-2 mb-4 {{ $playsQuiz ? '' : 'hidden' }}">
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
                @if($isDemo)
                <button onclick="location.reload()" class="flex-1 py-2.5 bg-gradient-to-r from-amber-500 to-amber-600 text-white rounded-xl font-black text-sm transition hover:brightness-110 shadow-lg" style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%); color: #ffffff !important;">
                    Main Lagi 🔄
                </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Game Engine Scripts -->
    <script>
        window.GAME_CONFIG = {
            roomCode: @json($roomCode),
            playerName: @json($pName),
            myTeam: null,                        // diisi dari server (me.team)
            isHost: @json(!$playsQuiz),
            isDemo: @json($isDemo),
            stateUrl: @json(route('game.benteng_state', $roomCode)),
            homeUrl: @json(url('/')),
            questions: @json(array_values($questions ?? []))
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
            shadow: '/asset-labirin-kuis/karakter/bayangan.png',
            // seragam per tim (prajurit bergerak)
            soldRedA: '/asset-labirin-kuis/karakter/prajurit_merah_putra.png',
            soldRedB: '/asset-labirin-kuis/karakter/prajurit_merah_putri.png',
            soldBlueA: '/asset-labirin-kuis/karakter/prajurit_biru_putra.png',
            soldBlueB: '/asset-labirin-kuis/karakter/prajurit_biru_putri.png',
            // bendera frame ke-2 (kibaran)
            flagRed2: '/asset-kelompok-games/assets/kelompok/bendera_merah_2.png',
            flagBlue2: '/asset-kelompok-games/assets/kelompok/bendera_biru_2.png',
            // benteng rusak 3 tahap
            markasMerahRusak: '/asset-kelompok-games/assets/kelompok/markas_merah_rusak.png',
            markasMerahParah: '/asset-kelompok-games/assets/kelompok/markas_merah_parah.png',
            markasMerahHancur: '/asset-kelompok-games/assets/kelompok/markas_merah_hancur.png',
            markasBiruRusak: '/asset-kelompok-games/assets/kelompok/markas_biru_rusak.png',
            markasBiruParah: '/asset-kelompok-games/assets/kelompok/markas_biru_parah.png',
            markasBiruHancur: '/asset-kelompok-games/assets/kelompok/markas_biru_hancur.png',
            // efek pertempuran
            fxSlash: '/asset-kelompok-games/assets/efek/fx_slash.png',
            fxHit: '/asset-kelompok-games/assets/efek/fx_hit.png',
            fxDust: '/asset-kelompok-games/assets/efek/fx_dust.png',
            fxSmoke: '/asset-kelompok-games/assets/efek/fx_smoke.png',
            fxBoom: '/asset-kelompok-games/assets/efek/fx_boom.png'
        };

        const IMAGES = {};
        Object.entries(ASSETS).forEach(([key, src]) => {
            const img = new Image();
            img.src = src;
            IMAGES[key] = img;
        });

        // State Pertandingan Benteng Kuis (skor & darah benteng berasal dari server)
        const state = {
            currentPos: -1,          // penanda pos di lintasan = progres soal murid ini (guru: tidak ada)
            territoryPct: 50,
            isMyTurn: false,         // murid masih punya soal -> prajurit timnya memegang tongkat
            timer: 20,
            timerInterval: null,
            myIndex: 0,
            locked: false,
            answered: new Set(),
            answersHistory: [],
            lastRecentId: 0,
            first: true,
            over: false
        };

        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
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

        const getMyTeam = () => GAME_CONFIG.myTeam;
        // =====================================================================
        //  MESIN ANIMASI PERTEMPURAN
        //  Prajurit bergerak, menyerang benteng lawan, benteng rusak bertahap,
        //  efek tebasan/percikan/debu/asap/ledakan, serta sprite hiasan yang hidup.
        // =====================================================================
        const ready = (img) => img && img.complete && img.naturalWidth > 0;
        const sleepMs = (ms) => new Promise((r) => setTimeout(r, ms));
        const easeInOut = (t) => (t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2);
        const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);
        const other = (team) => (team === 'red' ? 'blue' : 'red');
        const dirOf = (team) => (team === 'red' ? 1 : -1);

        const FRAME = { w: 16, h: 24, scale: 3 };                 // 1 frame sprite prajurit
        const LANE = [64, 84, 104];                                // y kaki tiap prajurit (relatif pathY)
        const HOME_OFF = [32, 2, 46];                              // jarak posisi jaga dari tepi benteng
        const ATK_OFF = [0, 26, 10];                               // jarak posisi serang dari tepi benteng lawan
        const HIT_DMG = [1, 1, 2, 1, 2, 3];                        // 6 pukulan = 10 HP per jawaban benar
        const SOLDIER_SHEETS = {
            red: ['soldRedA', 'soldRedB', 'soldRedA'],
            blue: ['soldBlueB', 'soldBlueA', 'soldBlueB']
        };
        const FXDEF = {
            slash: { key: 'fxSlash', fw: 32, fh: 32, n: 4, fps: 24 },
            hit:   { key: 'fxHit',   fw: 24, fh: 24, n: 5, fps: 22 },
            dust:  { key: 'fxDust',  fw: 16, fh: 16, n: 4, fps: 10 },
            smoke: { key: 'fxSmoke', fw: 24, fh: 24, n: 6, fps: 5 },
            boom:  { key: 'fxBoom',  fw: 48, fh: 48, n: 6, fps: 9 }
        };
        const CHIP_COLORS = {
            red:  ['#e2574c', '#f4f1ea', '#8a2b2b', '#ffd24a'],
            blue: ['#4f90d9', '#f4f1ea', '#223f6e', '#ffd24a']
        };

        const BF = {
            gen: 0,
            squads: { red: [], blue: [] },
            fx: [],
            hp: { red: 100, blue: 100 },
            hpShown: { red: 100, blue: 100 },
            baseShake: { red: 0, blue: 0 },
            baseFlash: { red: 0, blue: 0 },
            camShake: 0,
            flagPct: 50,
            holdFlag: false,
            lastT: performance.now(),
            nextSmoke: { red: 0, blue: 0 },
            timers: { red: null, blue: null },
            stars: Array.from({ length: 70 }, (_, i) => ({
                x: ((i * 9301 + 49297) % 233280) / 233280,
                y: ((i * 7919 + 12345) % 233280) / 233280,
                ph: i * 1.7
            }))
        };

        // ----------------------------------------------------------- AUDIO EFEK
        function noiseBurst(dur, vol, f0, f1, type, when) {
            try {
                AudioFX.init();
                const c = AudioFX.ctx, t0 = c.currentTime + (when || 0);
                const len = Math.floor(c.sampleRate * dur);
                const buf = c.createBuffer(1, len, c.sampleRate);
                const d = buf.getChannelData(0);
                for (let i = 0; i < len; i++) d[i] = (Math.random() * 2 - 1) * (1 - i / len);
                const src = c.createBufferSource(); src.buffer = buf;
                const flt = c.createBiquadFilter(); flt.type = type || 'bandpass';
                flt.frequency.setValueAtTime(f0, t0);
                flt.frequency.exponentialRampToValueAtTime(f1, t0 + dur);
                const g = c.createGain();
                g.gain.setValueAtTime(vol, t0);
                g.gain.exponentialRampToValueAtTime(0.001, t0 + dur);
                src.connect(flt); flt.connect(g); g.connect(c.destination);
                src.start(t0);
            } catch (e) { /* audio tidak tersedia */ }
        }
        function thump(f0, f1, dur, vol, type) {
            try {
                AudioFX.init();
                const c = AudioFX.ctx, t0 = c.currentTime;
                const o = c.createOscillator(), g = c.createGain();
                o.type = type || 'sine';
                o.frequency.setValueAtTime(f0, t0);
                o.frequency.exponentialRampToValueAtTime(f1, t0 + dur);
                g.gain.setValueAtTime(vol, t0);
                g.gain.exponentialRampToValueAtTime(0.001, t0 + dur);
                o.connect(g); g.connect(c.destination);
                o.start(t0); o.stop(t0 + dur + 0.02);
            } catch (e) { /* audio tidak tersedia */ }
        }
        AudioFX.playSwing = () => noiseBurst(0.16, 0.18, 500, 2600, 'bandpass');
        AudioFX.playHit = () => { thump(190, 55, 0.18, 0.35, 'triangle'); noiseBurst(0.12, 0.2, 1800, 400, 'lowpass'); };
        AudioFX.playBoom = () => { thump(120, 28, 0.9, 0.5, 'sawtooth'); noiseBurst(0.9, 0.35, 900, 80, 'lowpass'); };
        AudioFX.playCharge = () => { thump(260, 520, 0.35, 0.12, 'square'); thump(330, 660, 0.35, 0.08, 'triangle'); };

        // ------------------------------------------------------------- TATA LETAK
        function getLayout() {
            const w = canvas.width, h = canvas.height;
            const arenaY = h * 0.32, arenaH = h * 0.45;
            const pathY = arenaY + arenaH * 0.45;
            const baseH = Math.min(130, w * 0.16), baseW = baseH * 34 / 38;   // rasio asli sprite
            const bottom = pathY + 50;
            return {
                w, h, arenaY, arenaH, pathY, baseW, baseH,
                base: {
                    red: { x: 20, y: bottom - baseH },
                    blue: { x: w - baseW - 20, y: bottom - baseH }
                },
                startX: 220, endX: w - 220
            };
        }
        const innerEdge = (L, team) => (team === 'red' ? L.base.red.x + L.baseW : L.base.blue.x);

        function soldierPos(s, L) {
            const sgn = dirOf(s.team);
            const homeX = innerEdge(L, s.team) + sgn * HOME_OFF[s.idx];
            const atkX = innerEdge(L, other(s.team)) - sgn * (24 + ATK_OFF[s.idx]);
            const shX = L.base[s.team].x + L.baseW / 2;
            return {
                x: homeX + (atkX - homeX) * s.p + (shX - homeX) * s.sh,
                y: L.pathY + LANE[s.idx],
                homeX, atkX
            };
        }

        // ------------------------------------------------------------ INISIALISASI
        function initSquads() {
            ['red', 'blue'].forEach((team) => {
                BF.squads[team] = [0, 1, 2].map((i) => ({
                    team, idx: i, sheet: SOLDIER_SHEETS[team][i],
                    p: 0, sh: 0, moveId: 0, shId: 0,
                    dir: dirOf(team), state: 'idle', walking: false,
                    cheerT: 0, swingT: -1, dizzyUntil: 0, lastDust: 0
                }));
            });
        }
        initSquads();

        // --------------------------------------------------------------- TWEEN
        function tweenP(ms, fn, alive) {
            return new Promise((res) => {
                const t0 = performance.now();
                (function step(now) {
                    if (alive && !alive()) return res(false);
                    const t = Math.min(1, Math.max(0, (now - t0) / ms));
                    fn(t);
                    if (t < 1) requestAnimationFrame(step); else res(true);
                })(t0);
            });
        }
        function moveSoldier(s, to, ms) {
            const id = ++s.moveId, gen = BF.gen, from = s.p;
            s.walking = true;
            return tweenP(Math.max(1, ms * Math.abs(to - from)), (t) => { s.p = from + (to - from) * easeInOut(t); },
                () => s.moveId === id && gen === BF.gen).then((ok) => { if (ok) s.walking = false; return ok; });
        }
        function shelter(s, to, ms) {
            const id = ++s.shId, gen = BF.gen, from = s.sh;
            return tweenP(Math.max(1, ms * Math.abs(to - from)), (t) => { s.sh = from + (to - from) * easeInOut(t); },
                () => s.shId === id && gen === BF.gen);
        }

        // ------------------------------------------------------------------ FX
        function fxSprite(name, x, y, o) {
            o = o || {};
            BF.fx.push({ k: 'sprite', d: FXDEF[name], x, y, t0: performance.now() + (o.delay || 0),
                scale: o.scale || 3, flip: o.flip || 1, rot: o.rot || 0, vx: o.vx || 0, vy: o.vy || 0 });
        }
        function fxChips(x, y, team, n, power) {
            const cols = CHIP_COLORS[team];
            for (let i = 0; i < n; i++) {
                const a = -Math.PI / 2 + (Math.random() - 0.5) * 2.4;
                const sp = (120 + Math.random() * 260) * power;
                BF.fx.push({ k: 'chip', x, y, vx: Math.cos(a) * sp * (Math.random() < 0.5 ? 1 : -1) * 0.8, vy: Math.sin(a) * sp,
                    size: 3 + Math.floor(Math.random() * 3), color: cols[i % cols.length], t0: performance.now(), life: 700 + Math.random() * 400 });
            }
        }
        function fxText(x, y, text, color) {
            BF.fx.push({ k: 'text', x, y, text, color, t0: performance.now(), life: 1000 });
        }

        // ---------------------------------------------------------- UPDATE PER FRAME
        function baseStage(team) {
            const hp = BF.hp[team];
            return hp <= 0 ? 'Hancur' : hp <= 30 ? 'Parah' : hp <= 60 ? 'Rusak' : '';
        }
        function stepBattle(now, dt, L) {
            // lerp HP & bendera, peluruhan getar
            ['red', 'blue'].forEach((t) => {
                BF.hpShown[t] += (BF.hp[t] - BF.hpShown[t]) * Math.min(1, dt * 6);
                BF.baseShake[t] = Math.max(0, BF.baseShake[t] - 26 * dt);
                BF.baseFlash[t] = Math.max(0, BF.baseFlash[t] - 7 * dt);
            });
            BF.camShake = Math.max(0, BF.camShake - 40 * dt);
            if (!BF.holdFlag) BF.flagPct += (state.territoryPct - BF.flagPct) * Math.min(1, dt * 3);

            // debu di kaki prajurit yang berjalan
            ['red', 'blue'].forEach((t) => BF.squads[t].forEach((s) => {
                if (s.walking && s.sh < 0.5 && now - s.lastDust > 95) {
                    s.lastDust = now;
                    const P = soldierPos(s, L);
                    fxSprite('dust', P.x - s.dir * 12, P.y - 6, { scale: 2.2, vy: -14 });
                }
            }));

            // asap dari benteng yang rusak
            ['red', 'blue'].forEach((t) => {
                const stage = baseStage(t);
                if (!stage || now < BF.nextSmoke[t]) return;
                BF.nextSmoke[t] = now + (stage === 'Rusak' ? 520 : stage === 'Parah' ? 260 : 340);
                const b = L.base[t];
                const top = stage === 'Hancur' ? b.y + L.baseH * 0.62 : b.y + L.baseH * 0.35;
                fxSprite('smoke', b.x + L.baseW * (0.3 + Math.random() * 0.4), top, { scale: 3, vy: -34 });
            });

            // fisika serpihan + buang efek yang sudah habis
            BF.fx = BF.fx.filter((e) => {
                if (e.k === 'chip') {
                    e.x += e.vx * dt; e.y += e.vy * dt; e.vy += 900 * dt;
                    return now - e.t0 < e.life;
                }
                if (e.k === 'text') return now - e.t0 < e.life;
                const age = (now - e.t0) / 1000;
                return age < 0 || age * e.d.fps < e.d.n;
            });
        }

        // ------------------------------------------------------------- MENGGAMBAR
        const _tint = document.createElement('canvas');
        const _tctx = _tint.getContext('2d');
        function drawTinted(img, sx, sy, sw, sh, dx, dy, dw, dh, color, alpha) {
            _tint.width = sw; _tint.height = sh;
            _tctx.imageSmoothingEnabled = false;
            _tctx.drawImage(img, sx, sy, sw, sh, 0, 0, sw, sh);
            _tctx.globalCompositeOperation = 'source-atop';
            _tctx.fillStyle = color;
            _tctx.fillRect(0, 0, sw, sh);
            _tctx.globalCompositeOperation = 'source-over';
            ctx.save(); ctx.globalAlpha = alpha;
            ctx.drawImage(_tint, 0, 0, sw, sh, dx, dy, dw, dh);
            ctx.restore();
        }
        function swayImg(img, x, y, w, h, amp, now, phase) {
            ctx.save();
            ctx.translate(x + w / 2, y + h);
            ctx.transform(1, 0, Math.sin(now / 900 + phase) * amp, 1, 0, 0);
            ctx.drawImage(img, -w / 2, -h, w, h);
            ctx.restore();
        }

        function drawSky(L, now) {
            const grad = ctx.createLinearGradient(0, 0, 0, L.arenaY);
            grad.addColorStop(0, '#020617');
            grad.addColorStop(0.7, '#0f172a');
            grad.addColorStop(1, '#1e293b');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, L.w, L.arenaY);
            BF.stars.forEach((s) => {
                const a = 0.35 + 0.65 * Math.abs(Math.sin(now / 700 + s.ph));
                ctx.fillStyle = `rgba(255,255,255,${a.toFixed(2)})`;
                const sz = s.ph % 3 < 1 ? 3 : 2;
                ctx.fillRect(Math.floor(s.x * L.w), Math.floor(s.y * L.arenaY * 0.92), sz, sz);
            });
        }

        function drawGround(L) {
            ctx.fillStyle = '#14532d';
            ctx.fillRect(0, L.arenaY, L.w, L.arenaH);
            if (ready(IMAGES.grass)) {
                for (let x = 0; x < L.w; x += 32) {
                    for (let y = L.arenaY; y < L.arenaY + L.arenaH; y += 32) ctx.drawImage(IMAGES.grass, x, y, 32, 32);
                }
            }
            if (ready(IMAGES.paving)) {
                for (let x = 0; x < L.w; x += 32) ctx.drawImage(IMAGES.paving, x, L.pathY, 32, 48);
            } else {
                ctx.fillStyle = '#334155';
                ctx.fillRect(0, L.pathY, L.w, 48);
            }
        }

        function drawScenery(L, now) {
            if (ready(IMAGES.tree)) {
                swayImg(IMAGES.tree, L.w * 0.18, L.arenaY + 10, 64, 64, 0.045, now, 0);
                swayImg(IMAGES.tree, L.w * 0.78, L.arenaY + 10, 64, 64, 0.045, now, 2);
            }
            if (ready(IMAGES.pine)) {
                swayImg(IMAGES.pine, L.w * 0.28, L.arenaY + 15, 48, 64, 0.03, now, 1);
                swayImg(IMAGES.pine, L.w * 0.68, L.arenaY + 15, 48, 64, 0.03, now, 3);
            }
            if (ready(IMAGES.rock)) ctx.drawImage(IMAGES.rock, L.w * 0.48, L.arenaY + 20, 32, 24);
        }

        function drawBase(team, L, now) {
            const b = L.base[team];
            const sh = BF.baseShake[team] > 0 ? Math.sin(now / 24) * BF.baseShake[team] : 0;
            if (ready(IMAGES.shadow)) ctx.drawImage(IMAGES.shadow, b.x, L.pathY + 30, L.baseW, 28);
            const key = (team === 'red' ? 'markasMerah' : 'markasBiru') + baseStage(team);
            const img = ready(IMAGES[key]) ? IMAGES[key] : IMAGES[team === 'red' ? 'markasMerah' : 'markasBiru'];
            if (ready(img)) {
                ctx.drawImage(img, b.x + sh, b.y, L.baseW, L.baseH);
                if (BF.baseFlash[team] > 0) {
                    drawTinted(img, 0, 0, img.naturalWidth, img.naturalHeight, b.x + sh, b.y, L.baseW, L.baseH,
                        '#ffffff', Math.min(0.5, BF.baseFlash[team] * 0.5));
                }
            } else {
                ctx.fillStyle = team === 'red' ? '#ef4444' : '#3b82f6';
                ctx.fillRect(b.x, b.y, L.baseW, L.baseH);
            }
            drawHpBar(team, L);
        }

        function drawHpBar(team, L) {
            const b = L.base[team];
            const bw = Math.max(76, L.baseW * 0.86), x = b.x + L.baseW / 2 - bw / 2, y = b.y - 20;
            const shown = Math.max(0, BF.hpShown[team]), pct = shown / 100;
            ctx.fillStyle = 'rgba(2,6,23,0.85)';
            ctx.fillRect(x - 2, y - 2, bw + 4, 14);
            ctx.fillStyle = pct <= 0.3 ? '#facc15' : (team === 'red' ? '#f43f5e' : '#38bdf8');
            ctx.fillRect(x, y, bw * pct, 10);
            ctx.strokeStyle = 'rgba(255,255,255,0.55)';
            ctx.lineWidth = 1;
            ctx.strokeRect(x - 1.5, y - 1.5, bw + 3, 13);
            ctx.font = 'bold 9px Plus Jakarta Sans, sans-serif';
            ctx.textAlign = 'center';
            ctx.lineWidth = 3; ctx.strokeStyle = 'rgba(2,6,23,0.9)'; ctx.fillStyle = '#fff';
            const label = BF.hp[team] <= 0 ? 'HANCUR!' : `${Math.ceil(shown)}%`;
            ctx.strokeText(label, x + bw / 2, y + 8);
            ctx.fillText(label, x + bw / 2, y + 8);
        }

        function drawPosts(L, now) {
            const stepX = (L.endX - L.startX) / 9;
            for (let i = 0; i < 10; i++) {
                const posX = L.startX + i * stepX;
                const isCurrent = (i === state.currentPos);
                const isPassed = (i < state.currentPos);
                if (ready(IMAGES.posPad)) ctx.drawImage(IMAGES.posPad, posX - 18, L.pathY + 28, 36, 18);

                let bob = 0;
                if (isCurrent) {
                    bob = Math.sin(now / 260) * 3;
                    const glow = 0.25 + 0.2 * Math.sin(now / 260);
                    ctx.fillStyle = `rgba(251,191,36,${glow.toFixed(2)})`;
                    ctx.beginPath();
                    ctx.ellipse(posX, L.pathY + 38, 22, 7, 0, 0, Math.PI * 2);
                    ctx.fill();
                }
                let pImg = IMAGES.posLocked;
                if (isCurrent) pImg = IMAGES.posActive; else if (isPassed) pImg = IMAGES.posDone;
                if (ready(pImg)) {
                    ctx.drawImage(pImg, posX - 18, L.pathY - 14 + bob, 36, 44);
                } else {
                    ctx.fillStyle = isCurrent ? '#fbbf24' : isPassed ? '#10b981' : '#64748b';
                    ctx.beginPath();
                    ctx.arc(posX, L.pathY + 8, isCurrent ? 14 : 9, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.fillStyle = isCurrent ? '#f59e0b' : '#ffffff';
                ctx.font = 'bold 11px Plus Jakarta Sans, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText((i + 1).toString(), posX, L.pathY + 54);
            }
        }

        function drawStar(x, y) {
            ctx.fillStyle = '#ffd24a';
            ctx.fillRect(x - 1, y - 3, 2, 6);
            ctx.fillRect(x - 3, y - 1, 6, 2);
            ctx.fillStyle = '#fff';
            ctx.fillRect(x - 1, y - 1, 2, 2);
        }

        function drawSoldier(s, L, now) {
            const img = IMAGES[s.sheet];
            if (!ready(img)) return;
            const alpha = s.sh > 0.75 ? Math.max(0, (1 - s.sh) / 0.25) : 1;
            if (alpha <= 0) return;
            const P = soldierPos(s, L);
            const sc = FRAME.scale, fw = FRAME.w, fh = FRAME.h;
            let x = P.x, y = P.y, hop = 0, bob = 0, col = 0;

            if (s.state === 'march') {
                col = Math.floor(now / 85) % 4;
                bob = Math.abs(Math.sin(now / 170 * Math.PI)) * 3;
            } else if (s.state === 'cheer') {
                const t = (now - s.cheerT) / 1000;
                hop = Math.abs(Math.sin(t * 9)) * 14;
                col = (Math.floor(t * 9 / Math.PI) % 2) ? 2 : 0;
            } else if (s.state === 'attack') {
                col = 1;
            } else {
                bob = Math.sin(now / 420 + s.idx * 1.7) * 1.2;
            }

            const dizzy = now < s.dizzyUntil;
            if (dizzy) x += Math.sin(now / 45) * 2.5;

            // maju sedikit saat mengayun
            let swingProg = -1;
            if (s.state === 'attack' && s.swingT > 0) {
                swingProg = (now - s.swingT) / 340;
                if (swingProg >= 0 && swingProg <= 1) x += Math.sin(Math.PI * Math.min(1, swingProg * 1.3)) * 14 * s.dir;
            }

            const row = s.dir > 0 ? 2 : 1;          // baris 1 = hadap kiri, baris 2 = hadap kanan
            if (ready(IMAGES.shadow)) {
                ctx.save(); ctx.globalAlpha = alpha * 0.9;
                ctx.drawImage(IMAGES.shadow, Math.round(x - 20), Math.round(y - 8), 40, 15);
                ctx.restore();
            }
            ctx.save();
            ctx.globalAlpha = alpha;
            ctx.drawImage(img, col * fw, row * fh, fw, fh,
                Math.round(x - fw * sc / 2), Math.round(y - fh * sc - hop - bob), fw * sc, fh * sc);
            ctx.restore();

            // tongkat sebagai senjata
            if (s.state === 'attack' && ready(IMAGES.baton)) {
                let theta = -1.2;
                if (swingProg >= 0 && swingProg <= 1) theta = -1.6 + 2.9 * easeOutCubic(swingProg);
                else if (swingProg > 1) theta = 1.1;
                ctx.save();
                ctx.translate(x + s.dir * 9, y - 33 - hop - bob);
                ctx.scale(s.dir, 1);
                ctx.rotate(theta);
                ctx.drawImage(IMAGES.baton, 0, -30, 30, 30);
                ctx.restore();
            } else if (s.state === 'idle' && s.idx === 0 && state.isMyTurn && getMyTeam() === s.team && ready(IMAGES.baton)) {
                // tongkat estafet melayang di atas pemegangnya
                const bobY = Math.sin(now / 180) * 6;
                ctx.drawImage(IMAGES.baton, Math.round(x - 12), Math.round(y - fh * sc - 30 + bobY), 24, 24);
            }

            if (dizzy) {
                for (let k = 0; k < 3; k++) {
                    const a = now / 220 + k * 2.09;
                    drawStar(Math.round(x + Math.cos(a) * 16), Math.round(y - fh * sc - 4 - hop + Math.sin(a) * 5));
                }
            }
        }

        function drawUnits(L, now) {
            const all = [...BF.squads.red, ...BF.squads.blue];
            all.sort((a, b) => (LANE[a.idx] - LANE[b.idx]) || (soldierPos(a, L).x - soldierPos(b, L).x));
            all.forEach((s) => drawSoldier(s, L, now));
        }

        function drawBattleFlag(L, now) {
            const battleX = L.startX + (BF.flagPct / 100) * (L.endX - L.startX);
            const frame = Math.floor(now / 320) % 2;
            const key = (BF.flagPct >= 50 ? 'flagRed' : 'flagBlue') + (frame ? '2' : '');
            const img = ready(IMAGES[key]) ? IMAGES[key] : IMAGES[BF.flagPct >= 50 ? 'flagRed' : 'flagBlue'];
            const waveY = Math.sin(now / 250) * 4;
            if (ready(img)) {
                ctx.drawImage(img, battleX - 18, L.pathY - 56 + waveY, 36, 48);
            } else {
                ctx.fillStyle = '#fbbf24';
                ctx.fillRect(battleX - 6, L.pathY - 40, 12, 40);
            }
        }

        function drawFX(now) {
            BF.fx.forEach((e) => {
                if (e.k === 'sprite') {
                    const age = (now - e.t0) / 1000;
                    if (age < 0) return;
                    const fr = Math.floor(age * e.d.fps);
                    const img = IMAGES[e.d.key];
                    if (fr >= e.d.n || !ready(img)) return;
                    ctx.save();
                    ctx.translate(Math.round(e.x + e.vx * age), Math.round(e.y + e.vy * age));
                    if (e.rot) ctx.rotate(e.rot);
                    ctx.scale(e.flip, 1);
                    ctx.drawImage(img, fr * e.d.fw, 0, e.d.fw, e.d.fh,
                        -e.d.fw * e.scale / 2, -e.d.fh * e.scale / 2, e.d.fw * e.scale, e.d.fh * e.scale);
                    ctx.restore();
                } else if (e.k === 'chip') {
                    ctx.fillStyle = e.color;
                    ctx.globalAlpha = Math.max(0, 1 - (now - e.t0) / e.life);
                    ctx.fillRect(Math.round(e.x), Math.round(e.y), e.size, e.size);
                    ctx.globalAlpha = 1;
                } else if (e.k === 'text') {
                    const t = (now - e.t0) / e.life;
                    ctx.save();
                    ctx.globalAlpha = Math.max(0, 1 - t * t);
                    ctx.font = 'bold 20px Fredoka, Plus Jakarta Sans, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.lineWidth = 4; ctx.strokeStyle = 'rgba(2,6,23,0.9)';
                    ctx.strokeText(e.text, e.x, e.y - 46 * easeOutCubic(t));
                    ctx.fillStyle = e.color;
                    ctx.fillText(e.text, e.x, e.y - 46 * easeOutCubic(t));
                    ctx.restore();
                }
            });
        }

        function renderBattlefield() {
            const now = performance.now();
            const dt = Math.min(0.05, (now - BF.lastT) / 1000);
            BF.lastT = now;
            const L = getLayout();
            stepBattle(now, dt, L);

            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.imageSmoothingEnabled = false;
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.save();
            if (BF.camShake > 0.3) ctx.translate((Math.random() - 0.5) * BF.camShake, (Math.random() - 0.5) * BF.camShake);

            drawSky(L, now);
            drawGround(L);
            drawScenery(L, now);
            drawBase('red', L, now);
            drawBase('blue', L, now);
            drawPosts(L, now);
            drawUnits(L, now);
            drawBattleFlag(L, now);
            drawFX(now);

            ctx.restore();
            requestAnimationFrame(renderBattlefield);
        }

        // ------------------------------------------------------------ SERANGAN
        function doHit(team, s, hitIdx, dmgOverride) {
            const L = getLayout();
            const foe = other(team), P = soldierPos(s, L), b = L.base[foe];
            const dmg = dmgOverride ?? HIT_DMG[hitIdx];
            const inner = foe === 'blue' ? b.x + 6 : b.x + L.baseW - 6;
            const hy = b.y + L.baseH * (0.5 + Math.random() * 0.3);

            fxSprite('slash', P.x + s.dir * 36, P.y - 46, { scale: 3, flip: s.dir });
            fxSprite('hit', inner, hy, { scale: 3.5 });
            fxChips(inner, hy, foe, 7, 1);
            fxText(inner + (foe === 'blue' ? -22 : 22) + (Math.random() - 0.5) * 26, b.y + L.baseH * 0.3 - (hitIdx % 3) * 16, `-${Math.max(1, Math.round(dmg))}`, '#fde047');
            BF.baseShake[foe] = 7;
            BF.baseFlash[foe] = 1;
            BF.camShake = Math.max(BF.camShake, 3);
            BF.hp[foe] = Math.max(0, BF.hp[foe] - dmg);
            AudioFX.playHit();
        }

        function explodeBase(foe) {
            const L = getLayout(), b = L.base[foe];
            const cx = b.x + L.baseW / 2, cy = b.y + L.baseH * 0.6;
            fxSprite('boom', cx, cy, { scale: 4.5 });
            fxSprite('boom', cx - 34, cy + 10, { scale: 3, delay: 160 });
            fxSprite('boom', cx + 36, cy - 8, { scale: 3.2, delay: 300 });
            fxChips(cx, cy, foe, 28, 1.8);
            BF.camShake = 18;
            BF.baseFlash[foe] = 1;
            AudioFX.playBoom();
        }

        async function teamAttack(team, targetHp) {
            const gen = BF.gen, ok = () => gen === BF.gen;
            const foe = other(team), sq = BF.squads[team], defenders = BF.squads[foe];
            clearTimeout(BF.timers[foe]);
            BF.holdFlag = true;

            // 1) sorak sebelum menyerbu
            const t0 = performance.now();
            sq.forEach((s) => { s.state = 'cheer'; s.dir = dirOf(team); s.cheerT = t0; s.dizzyUntil = 0; s.swingT = -1; });
            AudioFX.playCharge();
            await sleepMs(420); if (!ok()) return;

            // 2) menyerbu ke benteng lawan; pasukan lawan berlindung ke dalam markas
            const L = getLayout(), P0 = soldierPos(sq[0], L);
            const ms = Math.max(800, Math.min(2200, Math.abs(P0.atkX - P0.homeX) / 0.85));
            sq.forEach((s) => { s.state = 'march'; s.dir = dirOf(team); });
            sleepMs(ms * 0.45).then(() => { if (ok()) defenders.forEach((f, i) => sleepMs(i * 90).then(() => shelter(f, 1, 500))); });
            await Promise.all(sq.map((s, i) => sleepMs(i * 130).then(() => moveSoldier(s, 1, ms))));
            if (!ok()) return;

            // 3) dua ronde pukulan: 6 pukulan menurunkan HP lawan sampai nilai dari server
            sq.forEach((s) => { s.state = 'attack'; s.walking = false; s.dir = dirOf(team); });
            const perHit = Math.max(0, BF.hp[foe] - targetHp) / 6;
            let hitIdx = 0;
            for (let r = 0; r < 2; r++) {
                for (let i = 0; i < 3; i++) {
                    const s = sq[i];
                    s.swingT = performance.now();
                    AudioFX.playSwing();
                    await sleepMs(170); if (!ok()) return;
                    doHit(team, s, hitIdx++, perHit);
                    await sleepMs(i === 2 ? 300 : 80); if (!ok()) return;
                }
            }
            BF.hp[foe] = Math.max(0, targetHp);        // tepat sama dengan server (pembulatan)
            BF.holdFlag = false;                       // bendera garis depan baru bergeser setelah serangan mendarat
            const destroyed = BF.hp[foe] <= 0;
            if (destroyed) {
                explodeBase(foe);
                const tc = performance.now();
                sq.forEach((s) => { s.state = 'cheer'; s.cheerT = tc; });
                await sleepMs(900); if (!ok()) return;
            }

            // 4) mundur ke markas (berjalan sambil kembali, soal berikutnya tidak menunggu)
            sq.forEach((s) => {
                s.state = 'march'; s.dir = -dirOf(team); s.swingT = -1;
                moveSoldier(s, 0, ms * 0.9).then((done) => {
                    if (done) { s.state = 'idle'; s.dir = dirOf(team); }
                });
            });
            BF.timers[foe] = setTimeout(() => {
                if (!ok()) return;
                defenders.forEach((f) => {
                    shelter(f, 0, 500);
                    if (destroyed) f.dizzyUntil = Infinity;
                });
            }, 500);
        }

        function teamFail(team) {
            const now = performance.now();
            BF.squads[team].forEach((s) => { s.dizzyUntil = now + 1500; });
        }

        function battleSettle() {                      // dipakai saat host lompat pos
            BF.gen++;
            BF.holdFlag = false;
            clearTimeout(BF.timers.red); clearTimeout(BF.timers.blue);
            ['red', 'blue'].forEach((t) => BF.squads[t].forEach((s) => {
                s.moveId++; s.shId++;
                s.p = 0; s.sh = 0; s.walking = false; s.state = 'idle'; s.dir = dirOf(t); s.swingT = -1;
                if (s.dizzyUntil !== Infinity) s.dizzyUntil = 0;
            }));
        }

        function battleReset() {
            battleSettle();
            BF.fx = [];
            BF.hp = { red: 100, blue: 100 };
            BF.hpShown = { red: 100, blue: 100 };
            BF.baseShake = { red: 0, blue: 0 };
            BF.baseFlash = { red: 0, blue: 0 };
            BF.camShake = 0;
            BF.flagPct = 50;
            ['red', 'blue'].forEach((t) => BF.squads[t].forEach((s) => { s.dizzyUntil = 0; }));
        }

        function battleFinale(winner) {                // pemenang bersorak, yang kalah pusing
            battleSettle();
            const now = performance.now();
            ['red', 'blue'].forEach((t) => BF.squads[t].forEach((s) => {
                if (t === winner) { s.state = 'cheer'; s.cheerT = now; s.dizzyUntil = 0; }
                else s.dizzyUntil = Infinity;
            }));
        }

        renderBattlefield();

        // ================= LOGIKA PERTANDINGAN (server = wasit) =================
        // Setiap murid menjawab semua soal (nilai adil). Server menghitung kerusakan tiap tim =
        // persentase jawaban benar tim; layar hanya menganimasikan perubahan HP dari server.
        const QUESTIONS = GAME_CONFIG.questions;
        const TOTAL = QUESTIONS.length;
        const LABELS = ['A', 'B', 'C', 'D', 'E', 'F'];
        const attacking = { red: false, blue: false };
        const el = (id) => document.getElementById(id);

        el('hudPosTotal').textContent = TOTAL;

        function setMyTeam(team) {
            if (!team || GAME_CONFIG.myTeam === team) return;
            GAME_CONFIG.myTeam = team;
            el('redActiveBadge').classList.toggle('hidden', team !== 'red');
            el('blueActiveBadge').classList.toggle('hidden', team !== 'blue');
        }

        function recordHistory(idx, selectedIndex, isCorrect) {
            const q = QUESTIONS[idx];
            if (!q || state.answersHistory.some(h => h.pos === idx)) return;
            state.answersHistory.push({
                pos: idx,
                question: q.question,
                selectedText: selectedIndex >= 0 ? (q.options[selectedIndex] ?? '-') : 'Waktu Habis',
                correctText: q.options[q.answer],
                isCorrect: isCorrect,
                explanation: q.explanation || ''
            });
            state.answersHistory.sort((a, b) => a.pos - b.pos);
        }

        // ---------------- Soal murid
        function renderQuestion() {
            if (GAME_CONFIG.isHost || state.over) return;
            while (state.answered.has(state.myIndex)) state.myIndex++;
            state.currentPos = TOTAL ? Math.min(10, Math.floor(state.myIndex / TOTAL * 10)) : -1;
            state.isMyTurn = state.myIndex < TOTAL;
            const grid = el('optionsGrid');
            const fb = el('feedbackBanner');

            if (state.myIndex >= TOTAL) {
                clearInterval(state.timerInterval);
                el('hudPosNum').textContent = TOTAL;
                el('qPosNum').textContent = TOTAL;
                el('questionText').textContent = '🏁 Semua soal sudah kamu jawab! Pasukanmu terus bertempur, tunggu teman satu timmu.';
                el('qTimerText').textContent = '';
                el('hudTimer').textContent = '✅ Selesai';
                grid.innerHTML = '';
                return;
            }

            state.locked = false;
            state.timer = 20;
            const q = QUESTIONS[state.myIndex];
            el('hudPosNum').textContent = state.myIndex + 1;
            el('qPosNum').textContent = state.myIndex + 1;
            el('qSubjectBadge').textContent = q.subject || 'Kuis Terpadu SMP';
            el('questionText').textContent = q.question;
            el('hudTimer').textContent = `⏱️ ${state.timer}s`;
            el('qTimerText').textContent = `${state.timer}s`;
            fb.classList.add('hidden');
            fb.textContent = '';

            grid.innerHTML = '';
            q.options.forEach((opt, idx) => {
                const btn = document.createElement('button');
                btn.className = 'quiz-opt-btn flex items-center gap-3 p-3 text-left rounded-xl font-bold text-sm text-white bg-slate-800/90 border border-slate-700 hover:border-amber-400 hover:bg-slate-700 active:scale-95 transition shadow-md';
                btn.innerHTML = `<span class="w-7 h-7 rounded-lg bg-slate-700 flex items-center justify-center font-black text-amber-300 text-xs shrink-0">${LABELS[idx] || ''}</span><span class="flex-1"></span>`;
                btn.lastElementChild.textContent = opt;
                btn.onclick = () => handleAnswer(idx);
                grid.appendChild(btn);
            });

            // Jawaban sebelumnya salah: soal ini terkunci 3 detik (waktu soal ikut ditambah 3 detik).
            if (state.lockNextQuestion && window.QMWrongLock) {
                state.lockNextQuestion = false;
                state.timer += 3;
                el('hudTimer').textContent = `⏱️ ${state.timer}s`;
                el('qTimerText').textContent = `${state.timer}s`;
                window.QMWrongLock.lock(grid, 3);
            }

            clearInterval(state.timerInterval);
            state.timerInterval = setInterval(() => {
                state.timer--;
                el('hudTimer').textContent = `⏱️ ${state.timer}s`;
                el('qTimerText').textContent = `${state.timer}s`;
                if (state.timer <= 0) handleAnswer(-1); // waktu habis = tidak menjawab (0 poin)
            }, 1000);
        }

        function handleAnswer(selectedIndex) {
            if (state.locked || state.over) return;
            state.locked = true;
            clearInterval(state.timerInterval);

            const idx = state.myIndex;
            const q = QUESTIONS[idx];
            const isCorrect = selectedIndex === q.answer;
            state.answered.add(idx);
            recordHistory(idx, selectedIndex, isCorrect);
            if (GAME_CONFIG.isDemo) demoAnswer(isCorrect);
            else window.GameAnswers.submit(idx, selectedIndex >= 0 ? selectedIndex : null);

            const fb = el('feedbackBanner');
            const btns = document.querySelectorAll('.quiz-opt-btn');
            btns.forEach(b => { b.disabled = true; });
            fb.classList.remove('hidden');
            if (isCorrect) {
                AudioFX.playCorrect();
                fb.className = 'mt-3 p-3 rounded-xl text-center font-bold text-xs bg-emerald-500/20 text-emerald-300 border border-emerald-500/40';
                fb.textContent = '🎉 JAWABAN TEPAT! (+100 Poin) Pasukan timmu menyerbu benteng lawan!';
                if (btns[selectedIndex]) btns[selectedIndex].classList.add('bg-emerald-600', 'border-emerald-400');
            } else {
                AudioFX.playWrong();
                if (selectedIndex >= 0) state.lockNextQuestion = true;   // waktu habis bukan tebakan asal
                if (GAME_CONFIG.myTeam) teamFail(GAME_CONFIG.myTeam);
                fb.className = 'mt-3 p-3 rounded-xl text-center font-bold text-xs bg-rose-500/20 text-rose-300 border border-rose-500/40';
                fb.textContent = selectedIndex === -1 ? '⏰ Waktu habis! (0 Poin) Lanjut ke soal berikutnya.' : '⚠️ Jawaban kurang tepat (0 Poin). Lanjut ke soal berikutnya.';
                if (selectedIndex >= 0 && btns[selectedIndex]) btns[selectedIndex].classList.add('bg-rose-600', 'border-rose-400');
                if (btns[q.answer]) btns[q.answer].classList.add('bg-emerald-600/60', 'border-emerald-400');
            }

            refreshSoon();
            setTimeout(() => { state.myIndex++; renderQuestion(); }, isCorrect ? 1300 : 2300);
        }

        // ---------------- Status dari server -> HUD & animasi serangan
        function applyState(s) {
            if (s.me) setMyTeam(s.me.team);
            const red = s.teams.red, blue = s.teams.blue;
            el('redScore').textContent = `${red.correct} ✓ · ${red.members} murid`;
            el('blueScore').textContent = `${blue.correct} ✓ · ${blue.members} murid`;
            state.territoryPct = Math.max(10, Math.min(90, 50 + (red.damage - blue.damage) / 2));
            el('territoryRed').style.width = `${state.territoryPct}%`;
            el('territoryBlue').style.width = `${100 - state.territoryPct}%`;

            const banner = el('turnRelayBanner');
            if (GAME_CONFIG.isHost || !s.me) {
                banner.textContent = `🔴 Merah: ${red.finished}/${red.members} murid selesai  •  🔵 Biru: ${blue.finished}/${blue.members} murid selesai`;
            } else {
                const mine = s.teams[s.me.team];
                banner.textContent = `${s.me.team === 'red' ? '🔴 Tim Merah' : '🔵 Tim Biru'}: ${mine.finished}/${mine.members} anggota sudah menjawab semua soal`;
            }

            // HP benteng mengikuti server. Turun -> pasukan lawan menyerbu; naik (mis. murid baru bergabung) -> langsung.
            ['red', 'blue'].forEach((team) => {
                const foe = other(team);
                const target = s.teams[foe].hp;
                if (state.first || target > BF.hp[foe]) {
                    BF.hp[foe] = target;
                    BF.hpShown[foe] = target;
                    return;
                }
                if (BF.hp[foe] - target > 0.05 && !attacking[team]) {
                    attacking[team] = true;
                    teamAttack(team, target).finally(() => { attacking[team] = false; });
                }
            });

            (s.recent || []).forEach((r) => {
                if (r.id <= state.lastRecentId) return;
                if (!state.first) spawnFloatingEmote(`${r.team === 'red' ? '🔴' : '🔵'} ${r.name} ✓`);
                state.lastRecentId = r.id;
            });
            state.first = false;

            if (!state.over && (s.status === 'finished' || s.allFinished)) finishGame(s);
        }

        async function refresh() {
            if (GAME_CONFIG.isDemo || state.over) return;
            try {
                const res = await fetch(GAME_CONFIG.stateUrl, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (!res.ok) return;
                const s = await res.json();
                if (!GAME_CONFIG.isHost && !s.me) {   // murid dikeluarkan guru
                    window.location.href = GAME_CONFIG.homeUrl;
                    return;
                }
                applyState(s);
            } catch (e) { /* koneksi putus: dicoba lagi di putaran berikutnya */ }
        }
        let refreshTimer = null;
        function refreshSoon() { clearTimeout(refreshTimer); refreshTimer = setTimeout(refresh, 500); }
        setInterval(refresh, 2000);

        function spawnFloatingEmote(text) {
            const container = el('emotesContainer');
            const node = document.createElement('div');
            node.className = 'absolute text-sm font-black text-white px-3 py-1 rounded-full bg-slate-900/80 border border-amber-400 shadow-lg pointer-events-none transition-all duration-1000';
            node.style.left = `${Math.random() * 60 + 20}%`;
            node.style.bottom = '35%';
            node.textContent = text;
            container.appendChild(node);
            setTimeout(() => { node.style.transform = 'translateY(-120px) scale(1.1)'; node.style.opacity = '0'; }, 50);
            setTimeout(() => node.remove(), 1100);
        }

        // ---------------- Akhir pertandingan
        function finishGame(s) {
            state.over = true;
            clearInterval(state.timerInterval);
            AudioFX.playFanfare();

            const red = s.teams.red, blue = s.teams.blue;
            const winner = red.damage > blue.damage ? 'red' : (blue.damage > red.damage ? 'blue' : null);
            if (winner) battleFinale(winner); else battleSettle();
            el('winnerText').textContent = winner === 'red' ? 'BENTENG MERAH JUARA! 🚩' : (winner === 'blue' ? 'BENTENG BIRU JUARA! 🚩' : 'PERTEMPURAN SERI! 🤝');
            el('winnerFlagImg').src = winner === 'blue' ? '/asset-kelompok-games/assets/kelompok/bendera_biru_1.png' : '/asset-kelompok-games/assets/kelompok/bendera_merah_1.png';
            el('winnerSubText').textContent = s.status === 'finished'
                ? `Sesi ditutup guru. Kerusakan: Merah ${red.damage}% • Biru ${blue.damage}%.`
                : `Semua soal telah dijawab. Kerusakan: Merah ${red.damage}% • Biru ${blue.damage}%.`;
            el('finalRedScore').textContent = red.correct;
            el('finalBlueScore').textContent = blue.correct;

            const reviewBox = el('bentengReviewList');
            el('bentengReviewCount').textContent = `${state.answersHistory.length} Soal`;
            reviewBox.innerHTML = state.answersHistory.map((item) => `
                <div class="p-2.5 rounded-xl ${item.isCorrect ? 'bg-emerald-950/40 border border-emerald-500/40' : 'bg-rose-950/40 border border-rose-500/40'} text-xs">
                    <div class="font-bold text-white mb-1">Soal #${item.pos + 1}: ${escapeHtml(item.question)}</div>
                    <div class="text-[11px] ${item.isCorrect ? 'text-emerald-300' : 'text-rose-300'} font-semibold">
                        ${item.isCorrect ? '✓ Jawaban Tepat: ' : '✗ Jawaban Dipilih: '} <b>${escapeHtml(item.selectedText)}</b>
                    </div>
                    ${!item.isCorrect ? `<div class="text-[11px] text-emerald-400 mt-0.5">Kunci Benar: <b>${escapeHtml(item.correctText)}</b></div>` : ''}
                    ${item.explanation ? `<div class="text-[10px] text-slate-300 mt-1 italic">💡 ${escapeHtml(item.explanation)}</div>` : ''}
                </div>
            `).join('');

            el('gameOverModal').classList.remove('hidden');
            el('gameOverModal').classList.add('flex');
        }

        // ---------------- Mode preview (tanpa server): tim merah = kamu + 2 bot, tim biru = 3 bot
        const demo = { red: [], blue: [] };
        function demoState() {
            const teams = {};
            ['red', 'blue'].forEach((t) => {
                const m = demo[t];
                const correct = m.reduce((a, p) => a + p.correct, 0);
                teams[t] = {
                    members: m.length, correct,
                    answered: m.reduce((a, p) => a + p.answered, 0),
                    finished: m.filter(p => p.answered >= TOTAL).length,
                    damage: Math.round(correct / (m.length * TOTAL) * 1000) / 10
                };
            });
            teams.red.hp = Math.max(0, 100 - teams.blue.damage);
            teams.blue.hp = Math.max(0, 100 - teams.red.damage);
            const all = [...demo.red, ...demo.blue];
            return { status: 'playing', total: TOTAL, me: { id: 0, team: 'red' }, teams, allFinished: all.every(p => p.answered >= TOTAL), recent: [] };
        }
        function demoAnswer(isCorrect) {
            const me = demo.red[0];
            me.answered++;
            if (isCorrect) me.correct++;
            applyState(demoState());
        }
        function demoInit() {
            const blank = () => ({ correct: 0, answered: 0 });
            demo.red = [blank(), blank(), blank()];
            demo.blue = [blank(), blank(), blank()];
            const bots = [...demo.red.slice(1), ...demo.blue];
            const tick = () => {
                if (state.over) return;
                const open = bots.filter(b => b.answered < TOTAL);
                if (open.length) {
                    const b = open[Math.floor(Math.random() * open.length)];
                    b.answered++;
                    if (Math.random() < 0.65) b.correct++;
                    applyState(demoState());
                }
                setTimeout(tick, 2500 + Math.random() * 2500);
            };
            applyState(demoState());
            setTimeout(tick, 3000);
        }

        // ---------------- Mulai: lanjutkan jawaban yang sudah tercatat (setelah refresh), lalu main
        (async function start() {
            if (!GAME_CONFIG.isHost) {
                (await window.GameAnswers.mine()).forEach((a) => {
                    state.answered.add(a.question_index);
                    recordHistory(a.question_index, a.answer_index ?? -1, !!a.is_correct);
                });
            }
            if (GAME_CONFIG.isDemo) demoInit(); else await refresh();
            renderQuestion();
        })();
    </script>
</body>
</html>
