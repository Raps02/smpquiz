@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Lompat Cerdas Tower';
    $pName = $playerName ?? (auth()->user()->name ?? 'Pendaki Menara');
    // Status host ditentukan controller (pemilik sesi / admin). Parameter URL `?host=1` tidak lagi dipercaya.
    $isHost = ! empty($isHost);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🚀 {{ $roomTitle }} - Lompat Cerdas Tower 2D | SMP Quiz</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800;900&family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    @include('partials.broadcasting-config')
    {{-- Dimuat di head: skrip game di body langsung memakainya. --}}
    @include('partials.game.answer-sync', ['roomCode' => $roomCode, 'isHost' => $isHost])
    {{-- Tailwind CDN (seperti Block Blast): halaman game tidak bergantung pada hasil npm run build. --}}
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>

    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            background: #0f172a;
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
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
    </style>
</head>
<body class="relative w-screen h-screen bg-slate-950 text-slate-100" style="background-color: #0b1220; color: #f8fafc;">

    <!-- Tombol Kembali Standar -->
    @include('game.partials.hud', ['hud' => [
        'name' => $pName ?? $playerName ?? 'Pemain',
        'stats' => [
            ['label' => 'Poin', 'source' => '#hudScore', 'value' => '0 Poin', 'number' => true],
            ['label' => 'Tinggi', 'source' => '#hudHeight', 'value' => '0m', 'strip' => '^Tinggi:?'],
            ['label' => 'Buku soal', 'source' => '#hudBooksCounter', 'value' => '0', 'number' => true],
        ],
        'hide' => ['#legacyTopHud'],
    ]])

    @if(!empty($isHost))
        @include('game.partials.host-game-controls')
    @endif

    <!-- Canvas Game Engine -->
    <canvas id="towerCanvas"></canvas>

    <!-- Top HUD Bar: Score, Height & Book Progress -->
    <div id="legacyTopHud" class="fixed top-14 sm:top-16 xl:top-3 left-1/2 -translate-x-1/2 z-20 w-[95%] max-w-4xl xl:max-w-3xl pointer-events-none flex items-center justify-between gap-2">
        <!-- Player & Score Badge -->
        <div class="hud-glass px-4 py-2 rounded-2xl flex items-center gap-3 shadow-lg pointer-events-auto">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-teal-400 to-sky-500 flex items-center justify-center font-black text-slate-950 text-base shadow">
                🚀
            </div>
            <div>
                <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                    <span>{{ $pName }}</span>
                    @if(!empty($room->sub_rooms_enabled) && !empty($room->arena_id))
                        <span class="px-1.5 py-0.2 rounded-md bg-cyan-500/20 text-cyan-300 border border-cyan-400/40 text-[9px] font-black">Arena {{ $room->arena_id }}</span>
                    @endif
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                </div>
                <div class="text-sm font-black text-amber-300 flex items-center gap-2">
                    <span id="hudScore">0 Poin</span>
                    <span class="text-xs text-slate-400 font-semibold" id="hudHeight">Tinggi: 0m</span>
                </div>
            </div>
        </div>

        <!-- Book Collection Progress -->
        <div class="hud-glass px-4 py-2 rounded-2xl flex items-center gap-2.5 shadow-lg pointer-events-auto">
            <div class="text-right">
                <div class="text-[10px] font-bold text-slate-400 uppercase">Peti Kuis Emas</div>
                <div class="text-xs font-black text-amber-300" id="hudBooksCounter">0 / {{ count($questions ?? []) ?: 10 }} Terkumpul</div>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-amber-500/20 border border-amber-400/40 flex items-center justify-center text-amber-300 font-black text-base shadow">
                📖
            </div>
        </div>
    </div>

    <!-- Mobile Touch Control Instruction Pill (Bottom Center) -->
    <div class="fixed bottom-6 left-1/2 -translate-x-1/2 z-20 pointer-events-none">
        <div class="hud-glass px-3.5 py-1.5 rounded-full text-slate-300 text-[11px] font-semibold flex items-center gap-2 shadow">
            <span>👈 Sentuh Kiri / Kanan 👉 atau [A]/[D] untuk Mengarahkan Lompatan</span>
        </div>
    </div>

    <!-- Quiz Modal saat menyentuh Peti Kuis Emas -->
    <div id="quizModal" class="fixed inset-0 z-40 bg-slate-950/85 backdrop-blur-md hidden items-center justify-center p-3 sm:p-5">
        <div class="w-full max-w-lg rounded-3xl bg-slate-900 border-2 border-amber-400/80 p-5 sm:p-6 shadow-2xl flex flex-col gap-4 text-white">
            
            <div class="flex items-center justify-between pb-3 border-b border-white/10">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-xl bg-amber-400 text-slate-950 font-black text-xs uppercase" id="modalPosBadge">
                        PETI KUIS #1
                    </span>
                    <span class="text-xs text-slate-400 font-bold">Tower Jump</span>
                </div>
                <div class="w-10 h-10 rounded-full bg-slate-800 border-2 border-amber-400 flex items-center justify-center font-black text-amber-300 text-sm" id="modalTimer">
                    20
                </div>
            </div>

            <!-- Pertanyaan -->
            <div>
                <p id="modalQuestionText" class="text-sm sm:text-base font-extrabold text-white leading-relaxed">
                    Memuat pertanyaan...
                </p>
            </div>

            <!-- Opsi Jawaban (A, B, C, D) -->
            <div id="modalOptionsList" class="grid grid-cols-1 gap-2.5"></div>

            <!-- Explanation & Feedback Box -->
            <div id="modalFeedbackBox" class="hidden p-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex flex-col gap-1 border">
                <div id="modalFeedbackTitle" class="font-black text-xs uppercase tracking-wider flex items-center gap-1.5"></div>
                <div id="modalFeedbackText" class="text-slate-200"></div>
            </div>

            <!-- Continue Button -->
            <button id="modalContinueBtn" class="hidden w-full py-3 rounded-2xl bg-emerald-500 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-white font-black text-sm uppercase tracking-wide active:scale-98 transition shadow-lg shadow-emerald-500/20 border border-emerald-300/40" style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%); color: #ffffff !important;">
                Lanjutkan Mendaki Menara ➔
            </button>
        </div>
    </div>

    <!-- Victory Modal -->
    <div id="victoryModal" class="fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-lg hidden items-center justify-center p-4">
        <div class="w-full max-w-xl max-h-[92vh] overflow-y-auto rounded-3xl bg-slate-900 border-2 border-amber-400 p-5 sm:p-6 text-center text-white flex flex-col items-center gap-4 shadow-2xl custom-scrollbar">
            <div class="w-16 h-16 rounded-3xl bg-gradient-to-tr from-amber-400 to-amber-600 flex items-center justify-center text-3xl shadow-lg shrink-0">
                🏰
            </div>
            <div>
                <h3 class="text-xl font-black text-amber-300">Puncak Menara Tercapai!</h3>
                <p class="text-xs text-slate-300 mt-1">Luar biasa! Kamu telah menuntaskan seluruh peti kuis emas dan mencapai puncak tertinggi sekolah.</p>
            </div>
            <div class="w-full bg-slate-800/80 rounded-2xl p-3 sm:p-4 border border-slate-700 flex justify-around">
                <div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Total Skor</div>
                    <div class="text-xl font-black text-amber-300" id="vicScore">0</div>
                </div>
                <div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Peti Benar</div>
                    <div class="text-xl font-black text-emerald-400" id="vicCorrect">0 / 10</div>
                </div>
            </div>

            <!-- Tinjau Pembahasan & Kunci Jawaban Lengkap (Di Akhir Game) -->
            <div class="w-full text-left space-y-2 mt-1">
                <div class="flex items-center justify-between border-b border-white/10 pb-2">
                    <span class="text-xs font-black text-amber-300 uppercase tracking-wider flex items-center gap-1.5">
                        <span>📖</span>
                        <span>Pembahasan & Kunci Jawaban Lengkap</span>
                    </span>
                    <span class="text-[10px] font-bold text-slate-400" id="vicReviewCount">10 Soal</span>
                </div>
                <div id="vicReviewList" class="space-y-2.5 max-h-60 overflow-y-auto pr-1 text-xs">
                    <!-- Rendered via JS -->
                </div>
            </div>

            <a href="{{ Auth::check() ? route('games.index') : url('/') }}" class="w-full py-3 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-sm uppercase tracking-wide transition active:scale-95 shrink-0">
                {{ Auth::check() ? 'Kembali ke Katalog Game' : 'Ke Beranda' }}
            </a>
        </div>
    </div>

    <!-- Script Game Engine -->
    <script>
        const ROOM_CODE = @json($roomCode);
        const PLAYER_NAME = @json($pName);
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const RAW_QUESTIONS = @json($questions ?? []);

        const DEFAULT_QUESTIONS = [
            {
                pertanyaan: "Hasil dari 15 × 4 − 20 pada operasi hitung campuran adalah...",
                pilihan: [{teks:"40", benar:true}, {teks:"50", benar:false}, {teks:"60", benar:false}, {teks:"80", benar:false}],
                pembahasan: "15 × 4 = 60, lalu 60 − 20 = 40."
            },
            {
                pertanyaan: "Organ tubuh yang berfungsi utama memompa darah ke seluruh tubuh adalah...",
                pilihan: [{teks:"Paru-paru", benar:false}, {teks:"Hati", benar:false}, {teks:"Jantung", benar:true}, {teks:"Ginjal", benar:false}],
                pembahasan: "Jantung memompa darah ke seluruh tubuh."
            },
            {
                pertanyaan: "Bahasa Inggris dari kata 'perpustakaan' yang tepat adalah...",
                pilihan: [{teks:"Bookstore", benar:false}, {teks:"Library", benar:true}, {teks:"Laboratory", benar:false}, {teks:"Classroom", benar:false}],
                pembahasan: "Library = perpustakaan."
            },
            {
                pertanyaan: "Bentuk pecahan paling sederhana dari 18/24 adalah...",
                pilihan: [{teks:"2/3", benar:false}, {teks:"3/4", benar:true}, {teks:"4/5", benar:false}, {teks:"6/8", benar:false}],
                pembahasan: "FPB dari 18 dan 24 adalah 6 -> 3/4."
            },
            {
                pertanyaan: "Proklamasi Kemerdekaan Indonesia dibacakan pada tanggal...",
                pilihan: [{teks:"17 Agustus 1945", benar:true}, {teks:"20 Mei 1908", benar:false}, {teks:"28 Oktober 1928", benar:false}, {teks:"1 Juni 1945", benar:false}],
                pembahasan: "Diproklamasikan pada 17 Agustus 1945."
            },
            {
                pertanyaan: "Satuan internasional (SI) baku untuk mengukur gaya adalah...",
                pilihan: [{teks:"Joule", benar:false}, {teks:"Watt", benar:false}, {teks:"Newton", benar:true}, {teks:"Pascal", benar:false}],
                pembahasan: "Satuan SI untuk gaya adalah Newton (N)."
            },
            {
                pertanyaan: "Proses tumbuhan hijau menghasilkan makanannya sendiri disebut...",
                pilihan: [{teks:"Respirasi", benar:false}, {teks:"Fotosintesis", benar:true}, {teks:"Transpirasi", benar:false}, {teks:"Fermentasi", benar:false}],
                pembahasan: "Fotosintesis memproduksi energi dan oksigen."
            },
            {
                pertanyaan: "Sila ketiga Pancasila yang dilambangkan pohon beringin berbunyi...",
                pilihan: [{teks:"Ketuhanan Yang Maha Esa", benar:false}, {teks:"Kemanusiaan yang adil", benar:false}, {teks:"Persatuan Indonesia", benar:true}, {teks:"Keadilan sosial", benar:false}],
                pembahasan: "Sila ke-3 adalah Persatuan Indonesia."
            },
            {
                pertanyaan: "Planet terbesar di dalam tata surya kita adalah...",
                pilihan: [{teks:"Saturnus", benar:false}, {teks:"Bumi", benar:false}, {teks:"Jupiter", benar:true}, {teks:"Mars", benar:false}],
                pembahasan: "Jupiter merupakan planet terbesar."
            },
            {
                pertanyaan: "Benua dengan wilayah daratan paling luas di dunia adalah...",
                pilihan: [{teks:"Afrika", benar:false}, {teks:"Amerika", benar:false}, {teks:"Asia", benar:true}, {teks:"Eropa", benar:false}],
                pembahasan: "Benua Asia merupakan benua terbesar."
            }
        ];

        function resolveQuestions() {
            if (Array.isArray(RAW_QUESTIONS) && RAW_QUESTIONS.length > 0) {
                return RAW_QUESTIONS.map(q => {
                    let opts = [];
                    let cIdx = -1;
                    if (typeof q.jawaban === 'number') cIdx = q.jawaban;
                    else if (typeof q.answer === 'number') cIdx = q.answer;
                    else if (typeof q.kunci === 'string') {
                        const code = q.kunci.trim().toUpperCase().charCodeAt(0);
                        if (code >= 65 && code <= 68) cIdx = code - 65;
                    }

                    if (Array.isArray(q.pilihan)) {
                        opts = q.pilihan.map((p, idx) => ({
                            teks: (typeof p === 'object' && p !== null) ? (p.teks || p.text || String(p)) : String(p),
                            benar: (typeof p === 'object' && p !== null) ? (!!(p.benar || p.is_correct) || idx === cIdx) : (idx === cIdx)
                        }));
                    } else if (Array.isArray(q.options)) {
                        const correctIdx = cIdx >= 0 ? cIdx : (typeof q.answer === 'number' ? q.answer : 0);
                        opts = q.options.map((o, idx) => ({ teks: String(o), benar: idx === correctIdx }));
                    }
                    while (opts.length < 4) {
                        opts.push({ teks: `Opsi ${opts.length + 1}`, benar: false });
                    }
                    if (!opts.some(o => o.benar)) {
                        opts[0].benar = true;
                    }
                    return {
                        pertanyaan: q.pertanyaan || q.question || 'Pertanyaan Kuis',
                        pilihan: opts.slice(0, 4),
                        pembahasan: q.pembahasan || 'Pembahasan materi konsep soal ini.'
                    };
                });
            }
            return DEFAULT_QUESTIONS;
        }

        const QUESTIONS = resolveQuestions();
        const TOTAL_CHESTS = QUESTIONS.length; // 1 peti per soal guru

        /* Audio Synthesizer */
        class SoundFX {
            constructor() { this.ctx = null; }
            init() {
                if (!this.ctx) {
                    const AC = window.AudioContext || window.webkitAudioContext;
                    if (AC) this.ctx = new AC();
                }
                if (this.ctx && this.ctx.state === 'suspended') this.ctx.resume();
            }
            bounce() {
                this.init();
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(320, this.ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(620, this.ctx.currentTime + 0.12);
                gain.gain.setValueAtTime(0.2, this.ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0, this.ctx.currentTime + 0.12);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start();
                osc.stop(this.ctx.currentTime + 0.12);
            }
            springLaunch() {
                this.init();
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(400, this.ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(1200, this.ctx.currentTime + 0.35);
                gain.gain.setValueAtTime(0.3, this.ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0, this.ctx.currentTime + 0.35);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start();
                osc.stop(this.ctx.currentTime + 0.35);
            }
            correct() {
                this.init();
                if (!this.ctx) return;
                [523.25, 659.25, 783.99, 1046.50].forEach((f, i) => {
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    const t = this.ctx.currentTime + i * 0.08;
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(f, t);
                    gain.gain.setValueAtTime(0.2, t);
                    gain.gain.linearRampToValueAtTime(0, t + 0.2);
                    osc.connect(gain);
                    gain.connect(this.ctx.destination);
                    osc.start(t);
                    osc.stop(t + 0.2);
                });
            }
            wrong() {
                this.init();
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(200, this.ctx.currentTime);
                osc.frequency.linearRampToValueAtTime(100, this.ctx.currentTime + 0.25);
                gain.gain.setValueAtTime(0.25, this.ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0, this.ctx.currentTime + 0.25);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start();
                osc.stop(this.ctx.currentTime + 0.25);
            }
        }
        const sfx = new SoundFX();

        /* ================= Aset 2D Pixel-Art Asli Labirin & Kastil ================= */
        const ASSETS = {
            char: '/asset-labirin-kuis/karakter/siswa_putra_2.png',
            shadow: '/asset-labirin-kuis/karakter/bayangan.png',
            wall: '/asset-labirin-kuis/tema/kastil/tiles/pagar/pagar_15.png',
            floor: '/asset-labirin-kuis/tema/kastil/tiles/lantai_1.png',
            chestClosed: '/asset-labirin-kuis/objek/peti_tutup.png',
            chestOpen: '/asset-labirin-kuis/objek/peti_buka.png',
            star: '/asset-labirin-kuis/item/bintang_1.png',
            boot: '/asset-labirin-kuis/item/sepatu.png',
            torch: '/asset-labirin-kuis/objek/lentera_1.png',
            rail: '/asset-taman-kuis/1x/props/pagar_horizontal.png'
        };

        const IMAGES = {};
        Object.entries(ASSETS).forEach(([key, src]) => {
            const img = new Image();
            img.src = src;
            IMAGES[key] = img;
        });

        /* Game Engine */
        const canvas = document.getElementById('towerCanvas');
        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = false;

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            ctx.imageSmoothingEnabled = false;
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        const state = {
            score: 0,
            correctCount: 0,
            solvedCount: 0,
            cameraY: 0,
            maxHeight: 0,
            isPaused: false,
            isFinished: false,
            finishPlatform: null,
            player: {
                x: 0,
                y: 0,
                width: 38,
                height: 56,
                vx: 0,
                vy: 0,
                jumpPower: -13.2,  // Lompatan proporsional
                gravity: 0.46      // Gravitasi seimbang untuk platforming aktif
            },
            keys: { left: false, right: false },
            platforms: [],
            books: [],
            answersHistory: []
        };

        const WALL_MARGIN = 55;
        let highestGeneratedY = 0;
        let platformCounter = 0;
        let lastPlatX = 0;
        let lastAnswerWasCorrect = false;

        function addPlatform(y, isBase = false, customW = null, customX = null, isMoving = false, isAltar = false) {
            const wallMargin = 55;
            const playW = Math.max(300, canvas.width - wallMargin * 2);
            const defaultW = isBase ? 300 : (105 + Math.random() * 30); // 105px - 135px: ukuran pas dan menantang
            const w = customW !== null ? customW : Math.min(playW, defaultW);
            const x = customX !== null ? customX : (isBase ? (canvas.width / 2 - 150) : (wallMargin + Math.random() * Math.max(10, playW - w)));
            const vx = isMoving ? (Math.random() < 0.5 ? 1.4 : -1.4) : 0;
            const plat = { x, y, w, h: 22, isBase, isFinish: false, isMoving, isAltar, vx, id: platformCounter++ };
            state.platforms.push(plat);
            if (y < highestGeneratedY) {
                highestGeneratedY = y;
            }
            return plat;
        }

        // Platform dinamis seimbang (Winding Jumping Route + Moving Platforms)
        function ensurePlatformsAhead(overrideTargetY = null) {
            const targetY = overrideTargetY !== null 
                ? Math.min(overrideTargetY, state.cameraY - canvas.height * 2) 
                : (state.cameraY - canvas.height * 2);

            const wallMargin = 55;
            const playW = Math.max(300, canvas.width - wallMargin * 2);

            while (highestGeneratedY > targetY) {
                const gap = 85 + Math.random() * 22; // 85px - 107px (lompatan aktif terarah)
                const nextY = highestGeneratedY - gap;

                // Tentukan jalur zig-zag / winding yang terjangkau lompatan horizontal
                const stepDir = Math.random() < 0.5 ? -1 : 1;
                const stepDist = 85 + Math.random() * 85; // 85px - 170px jarak geser horizontal
                let nextX = lastPlatX + stepDir * stepDist;

                const nextW = 105 + Math.random() * 25; // 105px - 130px

                // Batas dinding menara
                if (nextX < wallMargin + 15) {
                    nextX = wallMargin + 20 + Math.random() * 40;
                } else if (nextX + nextW > canvas.width - wallMargin - 15) {
                    nextX = canvas.width - wallMargin - nextW - 20 - Math.random() * 40;
                }

                // Tiap 4 platform, buat platform bergerak horizontal untuk variasi ketangkasan
                const isMoving = (platformCounter % 4 === 0);
                addPlatform(nextY, false, nextW, nextX, isMoving);

                // Sesekali (25% kesempatan pada layar lebar) ada 1 platform alternatif
                if (Math.random() < 0.25 && playW > 700) {
                    const altW = 95 + Math.random() * 25;
                    const altX = (nextX > canvas.width / 2) 
                        ? (wallMargin + 20 + Math.random() * (playW * 0.3))
                        : (canvas.width - wallMargin - altW - 20 - Math.random() * (playW * 0.3));
                    addPlatform(nextY + 12, false, altW, altX);
                }

                lastPlatX = nextX;
            }

            // Bersihkan platform yang tertinggal jauh di bawah layar
            const bottomLimit = state.cameraY + canvas.height * 2.2;
            state.platforms = state.platforms.filter(plat => plat.y < bottomLimit || plat.isBase);
        }

        // Buat Menara Bertingkat
        function generateTower() {
            state.platforms = [];
            state.books = [];
            platformCounter = 0;

            const startX = canvas.width / 2 - 60;
            const startY = canvas.height - 120;
            highestGeneratedY = startY;
            lastPlatX = canvas.width / 2 - 60;

            state.player.x = canvas.width / 2 - 19;
            state.player.y = startY - 60;
            state.cameraY = state.player.y - canvas.height * 0.55;

            // Platform dasar
            addPlatform(startY, true, 300, canvas.width / 2 - 150);

            // Generate platform awal hingga 2.5 layar ke atas
            ensurePlatformsAhead(startY - canvas.height * 2.5);

            // Tempatkan Gerbang Peti Kuis #1 di Altar Emas (~400px di atas posisi awal)
            const targetY = startY - 400;
            const altarW = 200;
            const altarX = canvas.width / 2 - altarW / 2;
            const firstPlat = addPlatform(targetY, false, altarW, altarX, false, true);

            state.books = [{
                index: 0,
                x: firstPlat.x + firstPlat.w / 2 - 16,
                y: firstPlat.y - 36,
                w: 32,
                h: 32,
                collected: false,
                platform: firstPlat
            }];
        }
        generateTower();

        // Spawn peti kuis berikutnya di Altar Emas di atas pemain
        function spawnNextChest(isRocket) {
            const climbDist = isRocket ? 480 : 380;
            const targetY = state.player.y - climbDist;

            ensurePlatformsAhead(targetY - canvas.height);

            // Altar Kuis Emas selebar 200px
            const wallMargin = 55;
            const altarW = 200;
            const altarX = Math.max(wallMargin + 20, Math.min(canvas.width - wallMargin - altarW - 20, canvas.width / 2 - altarW / 2 + (Math.random() * 80 - 40)));
            const chosenPlat = addPlatform(targetY, false, altarW, altarX, false, true);

            state.books = [{
                index: state.solvedCount,
                x: chosenPlat.x + chosenPlat.w / 2 - 16,
                y: chosenPlat.y - 36,
                w: 32,
                h: 32,
                collected: false,
                platform: chosenPlat
            }];
        }

        // Spawn platform puncak juara setelah 10 soal tuntas
        function spawnFinishPlatform() {
            const targetY = state.player.y - 360;
            ensurePlatformsAhead(targetY - canvas.height);
            const w = 340;
            const x = canvas.width / 2 - w / 2;
            const finishPlat = addPlatform(targetY, false, w, x);
            finishPlat.isFinish = true;
            state.finishPlatform = finishPlat;
            state.books = [];
        }

        /* Input Controls */
        window.addEventListener('keydown', (e) => {
            if (['KeyA', 'ArrowLeft'].includes(e.code)) state.keys.left = true;
            if (['KeyD', 'ArrowRight'].includes(e.code)) state.keys.right = true;
        });
        window.addEventListener('keyup', (e) => {
            if (['KeyA', 'ArrowLeft'].includes(e.code)) state.keys.left = false;
            if (['KeyD', 'ArrowRight'].includes(e.code)) state.keys.right = false;
        });

        // Touch Control Layar
        window.addEventListener('touchstart', (e) => {
            const touchX = e.touches[0].clientX;
            if (touchX < window.innerWidth / 2) {
                state.keys.left = true;
                state.keys.right = false;
            } else {
                state.keys.right = true;
                state.keys.left = false;
            }
        });
        window.addEventListener('touchend', () => {
            state.keys.left = false;
            state.keys.right = false;
        });

        /* Physics & Game Loop */
        let lastTime = performance.now();

        function loop(now) {
            const dt = (now - lastTime) / 1000;
            lastTime = now;

            if (!state.isPaused && !state.isFinished) {
                updatePhysics();
            }
            draw();
            requestAnimationFrame(loop);
        }

        function updatePhysics() {
            const p = state.player;

            // Pastikan platform selalu ter-generate ke atas tanpa henti
            ensurePlatformsAhead();

            // Update Moving Platforms
            const wallMargin = 55;
            state.platforms.forEach(plat => {
                if (plat.isMoving) {
                    plat.x += plat.vx;
                    if (plat.x < wallMargin + 10) {
                        plat.x = wallMargin + 10;
                        plat.vx = Math.abs(plat.vx);
                    } else if (plat.x + plat.w > canvas.width - wallMargin - 10) {
                        plat.x = canvas.width - wallMargin - plat.w - 10;
                        plat.vx = -Math.abs(plat.vx);
                    }
                }
            });

            // Gerak Horizontal responsif & terkendali
            if (state.keys.left) p.vx = -6.8;
            else if (state.keys.right) p.vx = 6.8;
            else p.vx *= 0.84;

            p.x += p.vx;

            // Batas dinding kiri & kanan menara dengan pantulan kastil yang ramah
            if (p.x < wallMargin) {
                p.x = wallMargin;
                p.vx = 3.8; // Pantul lembut ke arah dalam
                sfx.bounce();
            }
            if (p.x + p.width > canvas.width - wallMargin) {
                p.x = canvas.width - wallMargin - p.width;
                p.vx = -3.8; // Pantul lembut ke arah dalam
                sfx.bounce();
            }

            // Gravitasi & Lompat
            p.vy += p.gravity;
            p.y += p.vy;

            // Kamera mengikuti karakter naik ke puncak
            const targetCamY = p.y - canvas.height * 0.55;
            if (targetCamY < state.cameraY) {
                state.cameraY = targetCamY;
            }

            const currentHeightMeters = Math.max(0, Math.floor(-state.cameraY / 10));
            if (currentHeightMeters > state.maxHeight) state.maxHeight = currentHeightMeters;
            document.getElementById('hudHeight').textContent = `Tinggi: ${state.maxHeight}m`;

            // Pantulan di platform saat jatuh ke bawah
            if (p.vy > 0) {
                state.platforms.forEach(plat => {
                    if (
                        p.x + p.width - 6 > plat.x &&
                        p.x + 6 < plat.x + plat.w &&
                        p.y + p.height >= plat.y &&
                        p.y + p.height <= plat.y + 18
                    ) {
                        p.y = plat.y - p.height;
                        p.vy = plat.isFinish ? -6 : p.jumpPower;
                        sfx.bounce();

                        // Jika mendarat di Finish Platform
                        if (plat.isFinish && !state.isFinished) {
                            showVictory();
                        }
                    }
                });
            }

            // Logika Gerbang Peti Kuis Emas (Sentuhan Garis ATAU Kotak/Box hanya memicu TEPAT 1 soal per milestone)
            if (state.solvedCount < TOTAL_CHESTS && !state.isPaused && !state.isFinished) {
                const activeChest = state.books.find(b => !b.collected);
                if (activeChest) {
                    // Trigger 1: Sentuhan langsung dengan kotak peti kuis (Box)
                    const hitChest = (
                        p.x + p.width > activeChest.x - 16 &&
                        p.x < activeChest.x + activeChest.w + 16 &&
                        p.y + p.height > activeChest.y - 16 &&
                        p.y < activeChest.y + activeChest.h + 20
                    );

                    // Trigger 2: Sentuhan/melintasi garis ketinggian gerbang kuis (Garis)
                    const crossedAltitude = (
                        p.y <= activeChest.y + 16 &&
                        p.y + p.height >= activeChest.y - 120
                    );

                    if (hitChest || crossedAltitude) {
                        activeChest.collected = true;
                        openQuizModal(activeChest);
                        return;
                    }
                }
            }

            // Cek pencapaian Puncak Menara Juara
            if (state.finishPlatform && !state.isFinished) {
                if (p.y <= state.finishPlatform.y + 14) {
                    showVictory();
                    return;
                }
            }

            // Jika jatuh melewati batas bawah layar kamera -> rescue ke platform aman terdekat
            if (p.y > state.cameraY + canvas.height + 25) {
                const visiblePlats = state.platforms.filter(plat => plat.y > state.cameraY + 50 && plat.y < state.cameraY + canvas.height - 30);
                if (visiblePlats.length > 0) {
                    const targetPlat = visiblePlats[Math.floor(visiblePlats.length / 2)];
                    p.x = targetPlat.x + targetPlat.w / 2 - p.width / 2;
                    p.y = targetPlat.y - p.height;
                    p.vy = p.jumpPower;
                    sfx.bounce();
                } else {
                    const rescueY = state.cameraY + canvas.height * 0.75;
                    const rescuePlat = addPlatform(rescueY, false, 240, canvas.width / 2 - 120);
                    p.x = rescuePlat.x + rescuePlat.w / 2 - p.width / 2;
                    p.y = rescuePlat.y - p.height;
                    p.vy = p.jumpPower;
                    sfx.bounce();
                }
            }
        }

        function draw() {
            ctx.imageSmoothingEnabled = false;
            const w = canvas.width;
            const h = canvas.height;
            const wallMargin = WALL_MARGIN;

            ctx.clearRect(0, 0, w, h);

            // 1. Latar Belakang Menara Sekolah Kastil
            const grad = ctx.createLinearGradient(0, 0, 0, h);
            grad.addColorStop(0, '#020617');
            grad.addColorStop(0.5, '#0f172a');
            grad.addColorStop(1, '#1e293b');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, w, h);

            ctx.save();
            ctx.translate(0, -state.cameraY);

            // Dinding Menara Kiri & Kanan Menggunakan Aset Kastil
            const wallImg = IMAGES.wall;
            const torchImg = IMAGES.torch;
            const wallW = 44;

            const startTileY = Math.floor(state.cameraY / 32) * 32;
            const endTileY = startTileY + h + 64;

            for (let ty = startTileY; ty < endTileY; ty += 32) {
                if (wallImg && wallImg.complete) {
                    ctx.drawImage(wallImg, 0, ty, wallW, 32);
                    ctx.drawImage(wallImg, w - wallW, ty, wallW, 32);
                } else {
                    ctx.fillStyle = '#334155';
                    ctx.fillRect(0, ty, wallW, 32);
                    ctx.fillRect(w - wallW, ty, wallW, 32);
                }
                // Pasang obor kastil berkala
                if (Math.abs(ty) % 192 === 0 && torchImg && torchImg.complete) {
                    ctx.drawImage(torchImg, wallW - 12, ty, 24, 36);
                    ctx.drawImage(torchImg, w - wallW - 12, ty, 24, 36);
                }
            }

            // 2. Platform Bertingkat Menggunakan Tekstur Ubin Kastil
            const floorImg = IMAGES.floor;
            const railImg = IMAGES.rail;

            state.platforms.forEach(plat => {
                if (plat.y > state.cameraY - 50 && plat.y < state.cameraY + h + 50) {
                    if (floorImg && floorImg.complete) {
                        for (let px = plat.x; px < plat.x + plat.w; px += 24) {
                            const pw = Math.min(24, plat.x + plat.w - px);
                            ctx.drawImage(floorImg, px, plat.y, pw, plat.h);
                        }
                    } else {
                        ctx.fillStyle = plat.isFinish ? '#f59e0b' : (plat.isMoving ? '#06b6d4' : '#38bdf8');
                        ctx.fillRect(plat.x, plat.y, plat.w, plat.h);
                    }
                    // Rel pagar kayu di atas platform
                    if (railImg && railImg.complete) {
                        ctx.drawImage(railImg, plat.x, plat.y - 12, plat.w, 14);
                    }

                    // Aksen platform bergerak
                    if (plat.isMoving) {
                        ctx.fillStyle = '#38bdf8';
                        ctx.fillRect(plat.x, plat.y + plat.h - 3, plat.w, 3);
                    }

                    // Aksen altar emas kuis
                    if (plat.isAltar) {
                        ctx.fillStyle = '#f59e0b';
                        ctx.fillRect(plat.x, plat.y + plat.h - 3, plat.w, 3);
                    }

                    // Tanda khusus Puncak Menara Juara
                    if (plat.isFinish) {
                        ctx.fillStyle = '#f59e0b';
                        ctx.font = 'bold 13px Plus Jakarta Sans';
                        ctx.textAlign = 'center';
                        ctx.fillText('🏆 PUNCAK MENARA JUARA! 🏆', plat.x + plat.w / 2, plat.y - 24);
                    }
                }
            });

            // 3. Peti Kuis Emas & Garis Gerbang Milestone (Menggunakan Aset peti_tutup & bintang_1)
            const chestClosed = IMAGES.chestClosed;
            const chestOpen = IMAGES.chestOpen;
            const starImg = IMAGES.star;

            state.books.forEach(b => {
                const gateY = b.y + 16;
                // Gambar Garis Gerbang Emas di seluruh koridor jika berada di dalam area pandang
                if (!b.collected && gateY > state.cameraY - 60 && gateY < state.cameraY + h + 60) {
                    const gateGrad = ctx.createLinearGradient(wallMargin, gateY, w - wallMargin, gateY);
                    gateGrad.addColorStop(0, 'rgba(245, 158, 11, 0.05)');
                    gateGrad.addColorStop(0.2, 'rgba(245, 158, 11, 0.45)');
                    gateGrad.addColorStop(0.5, 'rgba(245, 158, 11, 0.9)');
                    gateGrad.addColorStop(0.8, 'rgba(245, 158, 11, 0.45)');
                    gateGrad.addColorStop(1, 'rgba(245, 158, 11, 0.05)');
                    ctx.strokeStyle = gateGrad;
                    ctx.lineWidth = 2.5;
                    ctx.setLineDash([10, 8]);
                    ctx.beginPath();
                    ctx.moveTo(wallMargin, gateY);
                    ctx.lineTo(w - wallMargin, gateY);
                    ctx.stroke();
                    ctx.setLineDash([]);
                }

                if (b.y > state.cameraY - 50 && b.y < state.cameraY + h + 50) {
                    const cImg = b.collected ? chestOpen : chestClosed;
                    if (cImg && cImg.complete && cImg.naturalWidth > 0) {
                        ctx.drawImage(cImg, b.x, b.y, b.w, b.h);
                    } else {
                        ctx.fillStyle = '#f59e0b';
                        ctx.fillRect(b.x, b.y, b.w, b.h);
                    }

                    // Efek Bintang Mengambang di atas Peti
                    if (!b.collected) {
                        const floatY = Math.sin(Date.now() / 200) * 4;
                        if (starImg && starImg.complete) {
                            ctx.drawImage(starImg, b.x + 8, b.y - 18 + floatY, 16, 16);
                        }
                        ctx.fillStyle = '#f59e0b';
                        ctx.font = 'bold 11px Plus Jakarta Sans';
                        ctx.textAlign = 'center';
                        ctx.shadowColor = 'rgba(0,0,0,0.9)';
                        ctx.shadowBlur = 6;
                        ctx.fillText(`✨ GERBANG SOAL #${b.index + 1} / ${TOTAL_CHESTS} ✨`, b.x + b.w / 2, b.y - 24 + floatY);
                        ctx.shadowBlur = 0;
                    }
                }
            });

            // 4. Karakter Pemain (Spritesheet 2D Asli: siswa_putra_2.png)
            const p = state.player;
            const charImg = IMAGES.char;
            const shadowImg = IMAGES.shadow;

            // Bayangan di platform
            if (shadowImg && shadowImg.complete) {
                ctx.drawImage(shadowImg, p.x - 4, p.y + p.height - 8, p.width + 8, 14);
            }

            // Karakter (Row 3 = Upward / Jumping or Row 0)
            if (charImg && charImg.complete && charImg.naturalWidth > 0) {
                const dirRow = p.vy < 0 ? 3 : 0;
                const colFrame = Math.abs(p.vx) > 0.5 ? Math.floor((Date.now() / 140) % 4) : 0;
                ctx.drawImage(charImg, colFrame * 16, dirRow * 24, 16, 24, p.x - 5, p.y - 10, p.width + 10, p.height + 14);
            } else {
                ctx.fillStyle = '#f59e0b';
                ctx.fillRect(p.x, p.y, p.width, p.height);
            }

            // Efek Super Rocket Boost jika meluncur kencang ke atas
            if (p.vy < -18) {
                const bootImg = IMAGES.boot;
                if (bootImg && bootImg.complete) {
                    ctx.drawImage(bootImg, p.x + 4, p.y + p.height + 2, 28, 28);
                }
                ctx.fillStyle = '#f59e0b';
                ctx.font = 'bold 11px Plus Jakarta Sans';
                ctx.textAlign = 'center';
                ctx.fillText('🚀 ROCKET BOOST!', p.x + p.width / 2, p.y - 16);
            }

            ctx.restore();
        }

        /* Quiz Logic */
        let activeBook = null;
        let timerInterval = null;
        let timeLeft = 20;

        function openQuizModal(book) {
            if (state.isPaused || state.isFinished || !book) return;
            state.isPaused = true;
            activeBook = book;
            book.collected = true;
            if (book.platform) {
                book.platform.isAltar = false;
            }
            timeLeft = 20;

            const q = QUESTIONS[book.index];
            document.getElementById('modalPosBadge').textContent = `PETI KUIS #${book.index + 1}`;
            document.getElementById('modalQuestionText').textContent = q.pertanyaan;
            document.getElementById('modalTimer').textContent = timeLeft;

            const feedbackBox = document.getElementById('modalFeedbackBox');
            const continueBtn = document.getElementById('modalContinueBtn');
            feedbackBox.classList.add('hidden');
            continueBtn.classList.add('hidden');

            const optionsList = document.getElementById('modalOptionsList');
            optionsList.innerHTML = '';
            const letters = ['A', 'B', 'C', 'D'];

            q.pilihan.forEach((opt, idx) => {
                const btn = document.createElement('button');
                btn.className = 'w-full p-3.5 rounded-2xl bg-slate-800/90 hover:bg-blue-600/30 border-2 border-slate-700 hover:border-blue-400 text-left text-xs sm:text-sm font-bold flex items-center gap-3 transition text-white';
                btn.dataset.text = opt.teks;
                btn.innerHTML = `
                    <span class="w-7 h-7 rounded-lg bg-white/10 text-amber-300 font-black flex items-center justify-center shrink-0">${letters[idx]}</span>
                    <span class="flex-1">${escapeHtml(opt.teks)}</span>
                `;
                btn.onclick = () => submitAnswer(opt, btn, q, idx);
                optionsList.appendChild(btn);
            });

            document.getElementById('quizModal').classList.remove('hidden');
            document.getElementById('quizModal').classList.add('flex');

            clearInterval(timerInterval);
            timerInterval = setInterval(() => {
                timeLeft--;
                document.getElementById('modalTimer').textContent = timeLeft;
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    if (activeBook) {
                        syncTowerTask(activeBook.index, -1);
                    }
                    evaluateResult(false, null, q, true);
                }
            }, 1000);
        }

        function syncTowerTask(questionIdx, chosenIdx) {
            window.GameAnswers.submit(questionIdx, chosenIdx >= 0 ? chosenIdx : null);
        }

        function submitAnswer(opt, btn, q, chosenIdx = 0) {
            clearInterval(timerInterval);
            const isCorrect = !!opt.benar;
            if (activeBook) {
                syncTowerTask(activeBook.index, chosenIdx);
            }
            evaluateResult(isCorrect, btn, q);
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
        }

        function evaluateResult(isCorrect, btnEl, q, isTimeout = false) {
            document.querySelectorAll('#modalOptionsList button').forEach(b => b.disabled = true);

            const feedbackBox = document.getElementById('modalFeedbackBox');
            const feedbackTitle = document.getElementById('modalFeedbackTitle');
            const feedbackText = document.getElementById('modalFeedbackText');
            const continueBtn = document.getElementById('modalContinueBtn');

            state.solvedCount++;
            document.getElementById('hudBooksCounter').textContent = `${state.solvedCount} / ${TOTAL_CHESTS} Terkumpul`;

            // Catat ke riwayat untuk ditampilkan di akhir game (tanpa bocorkan di sini)
            const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
            const chosenText = btnEl ? (btnEl.dataset.text || 'Opsi Terpilih') : '(Waktu Habis)';
            state.answersHistory.push({
                nomor: state.solvedCount,
                pertanyaan: q.pertanyaan,
                jawabanKamu: chosenText,
                kunciBenar: correctOpt.teks,
                isCorrect: isCorrect,
                pembahasan: q.pembahasan || 'Pembahasan konsep materi soal ini.'
            });

            if (btnEl) {
                btnEl.classList.remove('bg-slate-800/90', 'border-slate-700');
                btnEl.classList.add('bg-sky-600/40', 'border-sky-400', 'text-white');
            }

            if (isCorrect) {
                lastAnswerWasCorrect = true;
                sfx.correct();
                sfx.springLaunch();
                state.score += 100;
                state.correctCount++;
                document.getElementById('hudScore').textContent = `${state.score} Poin`;

                // Super Rocket Spring meluncur tinggi ke atas!
                state.player.vy = -20;

                feedbackBox.className = 'p-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex flex-col gap-1 border bg-sky-500/15 border-sky-400/40 text-sky-200';
                feedbackTitle.innerHTML = '<span>🚀 JAWABAN TERSIMPAN! (+100 POIN)</span>';
                feedbackText.textContent = 'Melesat dengan Super Rocket Spring! Pembahasan & kunci jawaban lengkap akan tampil di akhir game.';
            } else {
                lastAnswerWasCorrect = false;
                sfx.wrong();
                // ATURAN: Loloskan tanpa nilai (+0 poin, karakter melompat normal)
                state.player.vy = -13.5;

                feedbackBox.className = 'p-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex flex-col gap-1 border bg-slate-800/80 border-slate-700 text-slate-300';
                feedbackTitle.innerHTML = isTimeout ? '<span>⏱️ WAKTU HABIS (0 POIN)</span>' : '<span>✓ JAWABAN TERSIMPAN (0 POIN)</span>';
                feedbackText.textContent = 'Lompatan dilanjutkan ke platform berikutnya. Kunci & pembahasan lengkap dapat kamu tinjau di akhir game.';
            }

            feedbackBox.classList.remove('hidden');
            continueBtn.classList.remove('hidden');

            continueBtn.onclick = () => {
                document.getElementById('quizModal').classList.remove('flex');
                document.getElementById('quizModal').classList.add('hidden');
                state.isPaused = false;

                // Siapkan platform pijakan aman langsung di bawah pemain agar tidak terjatuh mendadak
                addPlatform(state.player.y + 45, false, 240, state.player.x - 100);

                if (state.solvedCount < TOTAL_CHESTS) {
                    spawnNextChest(lastAnswerWasCorrect);
                } else {
                    spawnFinishPlatform();
                }
            };
        }

        function showVictory() {
            if (state.isFinished) return;
            state.isFinished = true;
            sfx.correct();
            document.getElementById('vicScore').textContent = state.score;
            document.getElementById('vicCorrect').textContent = `${state.correctCount} / ${TOTAL_CHESTS}`;

            // Tampilkan Preview & Pembahasan Lengkap di Akhir Game
            const reviewList = document.getElementById('vicReviewList');
            const reviewCount = document.getElementById('vicReviewCount');
            if (reviewCount) reviewCount.textContent = `${state.answersHistory.length} Soal`;
            if (reviewList && state.answersHistory.length > 0) {
                reviewList.innerHTML = state.answersHistory.map((item) => `
                    <div class="p-3 rounded-2xl border ${item.isCorrect ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/40 border-rose-500/40 text-rose-200'} space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-extrabold text-white text-xs">#${item.nomor}. ${escapeHtml(item.pertanyaan)}</span>
                            <span class="font-mono font-black shrink-0 px-2 py-0.5 rounded text-[10px] ${item.isCorrect ? 'bg-emerald-500/30 text-emerald-300' : 'bg-rose-500/30 text-rose-300'}">${item.isCorrect ? 'BENAR ✓' : 'KURANG TEPAT ✗'}</span>
                        </div>
                        <div class="text-[11px] text-slate-300">Jawabanmu: <span class="font-bold ${item.isCorrect ? 'text-emerald-300' : 'text-rose-300'}">${escapeHtml(item.jawabanKamu)}</span></div>
                        <div class="text-[11px] text-emerald-300">Kunci Jawaban: <span class="font-black text-white">${escapeHtml(item.kunciBenar)}</span></div>
                        ${item.pembahasan ? `<div class="text-[10.5px] text-slate-300/90 pt-1.5 border-t border-white/10 italic">💡 Pembahasan: ${escapeHtml(item.pembahasan)}</div>` : ''}
                    </div>
                `).join('');
            }

            document.getElementById('victoryModal').classList.remove('hidden');
            document.getElementById('victoryModal').classList.add('flex');
        }

        async function resumeFromServer() {
            const mine = await window.GameAnswers.mine();
            mine.slice().sort((a, b) => a.question_index - b.question_index).forEach((a) => {
                const q = QUESTIONS[a.question_index];
                if (!q) return;
                state.solvedCount++;
                if (a.is_correct) { state.score += 100; state.correctCount++; }
                const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
                state.answersHistory.push({
                    nomor: state.solvedCount,
                    pertanyaan: q.pertanyaan,
                    jawabanKamu: a.answer_index === null ? '(Waktu Habis)' : ((q.pilihan[a.answer_index] || {}).teks || '-'),
                    kunciBenar: correctOpt.teks,
                    isCorrect: !!a.is_correct,
                    pembahasan: q.pembahasan
                });
            });
            if (!state.solvedCount) return;
            document.getElementById('hudScore').textContent = `${state.score} Poin`;
            document.getElementById('hudBooksCounter').textContent = `${state.solvedCount} / ${TOTAL_CHESTS} Terkumpul`;
            if (state.solvedCount >= TOTAL_CHESTS) spawnFinishPlatform();
            else if (state.books[0]) state.books[0].index = state.solvedCount;
        }

        // Mulai Loop (setelah progres dari server dimuat)
        resumeFromServer().finally(() => requestAnimationFrame(loop));
    </script>
    @include('game.partials.peek-client')
    @include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost])
@include('partials.student-presence')
</body>
</html>
