@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Lantai Runtuh Quiz Royale';
    $pName = $playerName ?? (auth()->user()->name ?? 'Pemain Royale');
    // Status host ditentukan controller (pemilik sesi / admin). Parameter URL `?host=1` tidak lagi dipercaya.
    $isHost = ! empty($isHost);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>💥 {{ $roomTitle }} - Lantai Runtuh 2D | SMP Quiz</title>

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
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        .touch-pad-btn {
            background: rgba(30, 41, 59, 0.85);
            border: 2px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            transition: all 0.1s ease;
        }
        .touch-pad-btn:active {
            background: rgba(245, 158, 11, 0.9);
            transform: scale(0.92);
        }
        /* Layar pendek (monitor kecil / zoom): panel soal dirampingkan agar arena tetap lega */
        @media (max-height: 620px) {
            #hudQuestionHeadRow, #lantaiKeyHint { display: none !important; }
            #legacyTopHud > div:last-child { padding: 8px 10px !important; gap: 6px !important; }
        }
    </style>
</head>
<body class="relative w-screen h-screen bg-slate-950 text-slate-100" style="background-color: #0b1220; color: #f8fafc;">

    <!-- Tombol Kembali Standar -->
    @include('game.partials.hud', ['hud' => [
        'name' => $pName ?? $playerName ?? 'Pemain',
        'stats' => [
            ['label' => 'Poin', 'source' => '#hudScoreBadge', 'value' => '0 Poin', 'number' => true],
            ['label' => 'Ronde', 'source' => '#hudRoundBadge', 'value' => '1 / 10', 'number' => true],
            ['label' => 'Waktu', 'source' => '#hudTimer', 'value' => '15'],
        ],
        // Baris skor/ronde/waktu digantikan HUD; kartu soal di bawahnya tetap tampil, tepat di bawah HUD.
        'hide' => ['#legacyTopHud > div:first-child'],
        'belowHud' => ['#legacyTopHud'],
    ]])

    @if(!empty($isHost))
        @include('game.partials.host-game-controls')
    @endif

    <!-- Canvas Arena Lantai Runtuh -->
    <canvas id="arenaCanvas"></canvas>

    <!-- Top HUD Bar: Countdown & Info Ronde -->
    <div id="legacyTopHud" class="fixed top-14 sm:top-16 xl:top-3 left-1/2 -translate-x-1/2 z-20 w-[95%] max-w-4xl xl:max-w-3xl pointer-events-none flex flex-col items-center gap-2">
        <div class="w-full flex items-center justify-between gap-2">
            <!-- Player Status & Round Info -->
            <div class="hud-glass px-4 py-2 rounded-2xl flex items-center gap-3 shadow-lg pointer-events-auto">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-indigo-500 to-purple-600 flex items-center justify-center font-black text-white text-base shadow">
                    💥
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
                        <span id="hudScoreBadge">0 Poin</span>
                        <span class="text-xs text-slate-400 font-semibold" id="hudRoundBadge">Ronde 1 / 10</span>
                    </div>
                </div>
            </div>

            <!-- Countdown Timer Runtuh -->
            <div class="hud-glass px-4 py-2 rounded-2xl flex items-center gap-2.5 shadow-lg pointer-events-auto">
                <div class="text-right">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Waktu Bertahan</div>
                    <div class="text-xs font-black text-slate-200">Sebelum Runtuh</div>
                </div>
                <div id="hudTimerCircle" class="w-11 h-11 rounded-full bg-rose-950/80 border-2 border-rose-500 flex items-center justify-center font-black text-rose-300 text-lg shadow-inner">
                    <span id="hudTimer">15</span>
                </div>
            </div>
        </div>

        <!-- Question Display Card (Center Top) -->
        <div class="w-full hud-glass rounded-2xl p-3.5 shadow-2xl border border-white/15 pointer-events-auto text-center flex flex-col gap-1.5">
            <div id="hudQuestionHeadRow" class="flex items-center justify-between text-[11px] font-bold text-slate-400 px-1">
                <span class="text-amber-400 font-extrabold uppercase tracking-wider" id="hudQuestionSubject">Mata Pelajaran SMP</span>
                <span>Injak Kuadran Pilihanmu Sekarang!</span>
            </div>
            <p id="hudQuestionText" class="text-sm sm:text-base font-extrabold text-white leading-snug">
                Memuat pertanyaan kuis...
            </p>
            <!-- Daftar jawaban (teks biasa, selalu terbaca walau arena kecil di layar pendek) -->
            <div id="hudOptionsList" class="grid grid-cols-2 gap-1.5 text-left text-sm font-bold text-white"></div>
            <div class="flex items-center justify-center gap-2 pt-1 border-t border-white/10 text-[11px] font-semibold text-slate-300">
                <span>Posisi Kamu:</span>
                <span id="hudCurrentZone" class="px-2 py-0.5 rounded-full bg-slate-800 text-amber-300 font-black">
                    Di Luar Zona
                </span>
            </div>
        </div>
    </div>

    <!-- Mobile D-Pad Virtual Direction Controls (Bottom Left) -->
    <div class="fixed bottom-6 left-6 z-20 pointer-events-auto sm:hidden flex flex-col items-center gap-1.5">
        <button id="btnUp" class="touch-pad-btn w-12 h-12 rounded-2xl flex items-center justify-center text-white text-lg font-bold shadow">⬆️</button>
        <div class="flex items-center gap-1.5">
            <button id="btnLeft" class="touch-pad-btn w-12 h-12 rounded-2xl flex items-center justify-center text-white text-lg font-bold shadow">⬅️</button>
            <div class="w-12 h-12 rounded-2xl bg-slate-800/40 flex items-center justify-center text-slate-500 text-xs font-mono">•</div>
            <button id="btnRight" class="touch-pad-btn w-12 h-12 rounded-2xl flex items-center justify-center text-white text-lg font-bold shadow">➡️</button>
        </div>
        <button id="btnDown" class="touch-pad-btn w-12 h-12 rounded-2xl flex items-center justify-center text-white text-lg font-bold shadow">⬇️</button>
    </div>

    <!-- Desktop Keyboard Tip Pill -->
    <div id="lantaiKeyHint" class="fixed bottom-6 right-6 z-20 pointer-events-none hidden sm:block">
        <div class="hud-glass px-3.5 py-2 rounded-xl text-slate-300 text-xs font-semibold flex items-center gap-2 shadow">
            <span class="px-2 py-0.5 rounded bg-slate-800 text-amber-300 font-mono font-bold text-[11px] border border-slate-700">[W][A][S][D] / [Panah]</span>
            <span>Gerakkan Karakter ke Ubin Jawaban</span>
        </div>
    </div>

    <!-- Round Result Toast Banner -->
    <div id="roundToast" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-30 pointer-events-none opacity-0 scale-90 transition-all duration-300">
        <div id="toastCard" class="px-6 py-4 rounded-3xl text-center shadow-2xl border-4 text-white flex flex-col items-center gap-1 bg-slate-900 border-amber-400">
            <span class="text-3xl" id="toastIcon">🎉</span>
            <span class="text-base sm:text-lg font-black uppercase" id="toastTitle">Ubin Tepat!</span>
            <span class="text-xs text-slate-200" id="toastDesc">+100 Poin</span>
        </div>
    </div>

    <!-- Victory Modal -->
    <div id="victoryModal" class="fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-lg hidden items-center justify-center p-4">
        <div class="w-full max-w-xl max-h-[92vh] overflow-y-auto rounded-3xl bg-slate-900 border-2 border-amber-400 p-5 sm:p-6 text-center text-white flex flex-col items-center gap-4 shadow-2xl custom-scrollbar">
            <div class="w-16 h-16 rounded-3xl bg-gradient-to-tr from-amber-400 to-amber-600 flex items-center justify-center text-3xl shadow-lg shrink-0">
                👑
            </div>
            <div>
                <h3 class="text-xl font-black text-amber-300">Quiz Royale Selesai!</h3>
                <p class="text-xs text-slate-300 mt-1">Kamu telah berhasil bertahan melalui 10 ronde ubin lantai runtuh.</p>
            </div>
            <div class="w-full bg-slate-800/80 rounded-2xl p-3 sm:p-4 border border-slate-700 flex justify-around">
                <div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Total Skor</div>
                    <div class="text-xl font-black text-amber-300" id="vicScore">0</div>
                </div>
                <div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Ubin Benar</div>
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
                pertanyaan: "Hasil dari 15 × 4 − 20 pada operasi hitung campuran matematika adalah...",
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
                pertanyaan: "Satuan internasional (SI) yang baku untuk menyatakan gaya adalah...",
                pilihan: [{teks:"Joule", benar:false}, {teks:"Watt", benar:false}, {teks:"Newton", benar:true}, {teks:"Pascal", benar:false}],
                pembahasan: "Satuan SI untuk gaya adalah Newton (N)."
            },
            {
                pertanyaan: "Proses tumbuhan hijau menghasilkan makanannya sendiri disebut...",
                pilihan: [{teks:"Respirasi", benar:false}, {teks:"Fotosintesis", benar:true}, {teks:"Transpirasi", benar:false}, {teks:"Fermentasi", benar:false}],
                pembahasan: "Fotosintesis memproduksi glukosa dan oksigen."
            },
            {
                pertanyaan: "Sila ketiga Pancasila yang dilambangkan pohon beringin berbunyi...",
                pilihan: [{teks:"Ketuhanan Yang Maha Esa", benar:false}, {teks:"Kemanusiaan yang adil", benar:false}, {teks:"Persatuan Indonesia", benar:true}, {teks:"Keadilan sosial", benar:false}],
                pembahasan: "Sila ke-3 adalah Persatuan Indonesia."
            },
            {
                pertanyaan: "Planet terbesar di tata surya kita adalah...",
                pilihan: [{teks:"Saturnus", benar:false}, {teks:"Bumi", benar:false}, {teks:"Jupiter", benar:true}, {teks:"Mars", benar:false}],
                pembahasan: "Jupiter merupakan planet terbesar."
            },
            {
                pertanyaan: "Benua dengan wilayah daratan paling luas di dunia adalah...",
                pilihan: [{teks:"Afrika", benar:false}, {teks:"Amerika", benar:false}, {teks:"Asia", benar:true}, {teks:"Eropa", benar:false}],
                pembahasan: "Benua Asia memiliki wilayah terluas di dunia."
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
                        opts.push({ teks: `Pilihan ${opts.length + 1}`, benar: false });
                    }
                    if (!opts.some(o => o.benar)) {
                        opts[0].benar = true;
                    }
                    return {
                        pertanyaan: q.pertanyaan || q.question || 'Pertanyaan Kuis',
                        subject: q.subject || 'IPA & Matematika SMP',
                        pilihan: opts.slice(0, 4),
                        pembahasan: q.pembahasan || q.explanation || ''
                    };
                });
            }
            return DEFAULT_QUESTIONS;
        }

        const QUESTIONS = resolveQuestions();

        /* ================= Web Audio API Synthesizer ================= */
        class SoundFX {
            constructor() {
                this.ctx = null;
            }
            init() {
                if (!this.ctx) {
                    const AC = window.AudioContext || window.webkitAudioContext;
                    if (AC) this.ctx = new AC();
                }
                if (this.ctx && this.ctx.state === 'suspended') this.ctx.resume();
            }
            tick() {
                this.init();
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(800, this.ctx.currentTime);
                gain.gain.setValueAtTime(0.15, this.ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0, this.ctx.currentTime + 0.08);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start();
                osc.stop(this.ctx.currentTime + 0.08);
            }
            drop() {
                this.init();
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(140, this.ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(35, this.ctx.currentTime + 0.45);
                gain.gain.setValueAtTime(0.3, this.ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0, this.ctx.currentTime + 0.5);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start();
                osc.stop(this.ctx.currentTime + 0.5);
            }
            correct() {
                this.init();
                if (!this.ctx) return;
                [440, 554.37, 659.25, 880].forEach((freq, idx) => {
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    const t = this.ctx.currentTime + idx * 0.08;
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(freq, t);
                    gain.gain.setValueAtTime(0.2, t);
                    gain.gain.linearRampToValueAtTime(0, t + 0.25);
                    osc.connect(gain);
                    gain.connect(this.ctx.destination);
                    osc.start(t);
                    osc.stop(t + 0.25);
                });
            }
            wrong() {
                this.init();
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'square';
                osc.frequency.setValueAtTime(180, this.ctx.currentTime);
                osc.frequency.linearRampToValueAtTime(90, this.ctx.currentTime + 0.3);
                gain.gain.setValueAtTime(0.25, this.ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0, this.ctx.currentTime + 0.3);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start();
                osc.stop(this.ctx.currentTime + 0.3);
            }
            win() {
                this.init();
                if (!this.ctx) return;
                [523.25, 659.25, 783.99, 1046.50].forEach((f, i) => {
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    const t = this.ctx.currentTime + i * 0.12;
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(f, t);
                    gain.gain.setValueAtTime(0.25, t);
                    gain.gain.linearRampToValueAtTime(0, t + 0.3);
                    osc.connect(gain);
                    gain.connect(this.ctx.destination);
                    osc.start(t);
                    osc.stop(t + 0.3);
                });
            }
        }
        const sfx = new SoundFX();

        /* ================= Aset 2D Pixel-Art Asli Labirin & Kelompok ================= */
        const ASSETS = {
            char: '/asset-labirin-kuis/karakter/siswa_putra_1.png',
            charBot1: '/asset-labirin-kuis/karakter/siswa_putri_1.png',
            charBot2: '/asset-labirin-kuis/karakter/siswa_putra_2.png',
            shadow: '/asset-labirin-kuis/karakter/bayangan.png',
            floor1: '/asset-labirin-kuis/tema/kastil/tiles/lantai_1.png',
            floor2: '/asset-labirin-kuis/tema/kastil/tiles/lantai_2.png',
            papanA: '/asset-kelompok-games/assets/kelompok/papan_a.png',
            papanB: '/asset-kelompok-games/assets/kelompok/papan_b.png',
            papanC: '/asset-kelompok-games/assets/kelompok/papan_c.png',
            papanD: '/asset-kelompok-games/assets/kelompok/papan_d.png',
            btnOn: '/asset-kelompok-games/assets/kelompok/tombol_injak_nyala.png',
            btnOff: '/asset-kelompok-games/assets/kelompok/tombol_injak_mati.png',
            torch: '/asset-labirin-kuis/objek/lentera_1.png'
        };

        const IMAGES = {};
        Object.entries(ASSETS).forEach(([key, src]) => {
            const img = new Image();
            img.src = src;
            IMAGES[key] = img;
        });

        /* ================= Konfigurasi 4 Kuadran Zona ================= */
        const ZONES = [
            { id: 0, code: 'A', name: 'Merah', color: 'rgba(239, 68, 68, 0.35)', border: '#ef4444', labelBg: '#b91c1c', papanKey: 'papanA' },
            { id: 1, code: 'B', name: 'Biru', color: 'rgba(59, 130, 246, 0.35)', border: '#3b82f6', labelBg: '#1d4ed8', papanKey: 'papanB' },
            { id: 2, code: 'C', name: 'Kuning', color: 'rgba(245, 158, 11, 0.35)', border: '#f59e0b', labelBg: '#b45309', papanKey: 'papanC' },
            { id: 3, code: 'D', name: 'Hijau', color: 'rgba(16, 185, 129, 0.35)', border: '#10b981', labelBg: '#047857', papanKey: 'papanD' }
        ];

        /* ================= Engine Canvas ================= */
        const canvas = document.getElementById('arenaCanvas');
        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = false;

        // Ruang yang dipakai panel soal di atas: arena digambar DI BAWAHNYA, agar petak jawaban
        // (terutama A & B di baris atas) tidak tertutup panel soal di layar pendek / di-zoom.
        let arenaTopReserve = 0;
        function measureArenaReserve() {
            const panel = document.getElementById('legacyTopHud');
            const r = panel ? panel.getBoundingClientRect() : null;
            arenaTopReserve = r && r.height ? Math.ceil(r.bottom + 10) : 0;
        }

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            ctx.imageSmoothingEnabled = false;
            measureArenaReserve();
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();
        // Tinggi panel berubah mengikuti panjang soal & saat HUD selesai dimuat.
        setInterval(measureArenaReserve, 1000);

        /** Teks jawaban di petak: 14px, dibungkus beberapa baris dengan latar gelap agar terbaca. */
        function drawOptionText(text, quad) {
            const fontPx = 14, lineH = 17;
            ctx.font = `bold ${fontPx}px Plus Jakarta Sans, system-ui, sans-serif`;
            ctx.textAlign = 'left';
            ctx.textBaseline = 'top';
            // Petak lebar: di samping papan huruf. Petak sempit: di bagian bawah petak.
            const beside = quad.w >= 200;
            const maxW = beside ? quad.w - 70 : quad.w - 16;
            const maxLines = beside ? 3 : 2;
            const words = String(text).split(/\s+/);
            const lines = [];
            let line = '';
            words.forEach((w) => {
                const t = line ? line + ' ' + w : w;
                if (line && ctx.measureText(t).width > maxW) { lines.push(line); line = w; } else { line = t; }
            });
            if (line) lines.push(line);
            if (lines.length > maxLines) { lines.length = maxLines; lines[maxLines - 1] += '…'; }
            const boxW = Math.min(maxW, Math.max(...lines.map((l) => ctx.measureText(l).width))) + 10;
            const boxH = lines.length * lineH + 6;
            const x = beside ? quad.x + 58 : quad.x + 8;
            const y = beside ? quad.y + 14 : quad.y + quad.h - boxH - 8;
            ctx.fillStyle = 'rgba(2, 6, 23, 0.72)';
            ctx.beginPath();
            if (ctx.roundRect) ctx.roundRect(x - 5, y - 3, boxW, boxH, 6); else ctx.rect(x - 5, y - 3, boxW, boxH);
            ctx.fill();
            ctx.fillStyle = '#ffffff';
            lines.forEach((l, i) => ctx.fillText(l, x, y + i * lineH, maxW));
        }

        function getArenaRect() {
            const minDim = Math.min(canvas.width, canvas.height);
            const bottomReserve = 12;
            const top = Math.max(arenaTopReserve, 0);
            const availH = canvas.height - top - bottomReserve;
            // Ukuran lama (72% sisi terpendek, maks 600) tetap dipakai bila muat di bawah panel.
            const size = Math.max(150, Math.min(minDim * 0.72, 600, availH, canvas.width * 0.92));
            const x = (canvas.width - size) / 2;
            const centeredY = (canvas.height - size) / 2 + 35;
            const y = Math.max(top, Math.min(centeredY, canvas.height - bottomReserve - size));
            return { x, y, size, half: size / 2 };
        }

        const state = {
            roundIdx: 0,
            timeLeft: 15,
            score: 0,
            correctCount: 0,
            isRevealing: false,
            collapsedZones: [],
            collapseAnimOffset: 0,
            player: {
                x: 0,
                y: 0,
                speed: 4.8,
                dir: 'down',
                animFrame: 0,
                animTimer: 0,
                isMoving: false,
                zone: -1
            },
            bots: [
                { x: 0, y: 0, targetX: 0, targetY: 0, charKey: 'charBot1', dir: 'down', frame: 0 },
                { x: 0, y: 0, targetX: 0, targetY: 0, charKey: 'charBot2', dir: 'left', frame: 0 }
            ],
            keys: { up: false, down: false, left: false, right: false },
            answersHistory: []
        };

        // Inisialisasi Posisi Pemain & Bot di Pusat
        function resetPlayerPosition() {
            const arena = getArenaRect();
            state.player.x = arena.x + arena.half;
            state.player.y = arena.y + arena.half;
            state.player.zone = -1;

            state.bots.forEach((b, idx) => {
                b.x = arena.x + arena.half + (idx === 0 ? -40 : 40);
                b.y = arena.y + arena.half + 20;
                b.targetX = b.x;
                b.targetY = b.y;
            });
        }
        resetPlayerPosition();

        /* Input Controls */
        window.addEventListener('keydown', (e) => {
            if (['KeyW', 'ArrowUp'].includes(e.code)) state.keys.up = true;
            if (['KeyS', 'ArrowDown'].includes(e.code)) state.keys.down = true;
            if (['KeyA', 'ArrowLeft'].includes(e.code)) state.keys.left = true;
            if (['KeyD', 'ArrowRight'].includes(e.code)) state.keys.right = true;
        });
        window.addEventListener('keyup', (e) => {
            if (['KeyW', 'ArrowUp'].includes(e.code)) state.keys.up = false;
            if (['KeyS', 'ArrowDown'].includes(e.code)) state.keys.down = false;
            if (['KeyA', 'ArrowLeft'].includes(e.code)) state.keys.left = false;
            if (['KeyD', 'ArrowRight'].includes(e.code)) state.keys.right = false;
        });

        function bindTouch(btnId, keyName) {
            const btn = document.getElementById(btnId);
            if (!btn) return;
            const start = (e) => { e.preventDefault(); state.keys[keyName] = true; };
            const end = (e) => { e.preventDefault(); state.keys[keyName] = false; };
            btn.addEventListener('touchstart', start);
            btn.addEventListener('touchend', end);
            btn.addEventListener('mousedown', start);
            btn.addEventListener('mouseup', end);
        }
        bindTouch('btnUp', 'up');
        bindTouch('btnDown', 'down');
        bindTouch('btnLeft', 'left');
        bindTouch('btnRight', 'right');

        /* Round Management */
        let roundInterval = null;

        const answeredRounds = new Set();

        function startRound(idx) {
            while (idx < QUESTIONS.length && answeredRounds.has(idx)) idx++;
            if (idx >= QUESTIONS.length) {
                showVictory();
                return;
            }

            state.roundIdx = idx;
            state.timeLeft = 15;
            state.isRevealing = false;
            state.collapsedZones = [];
            state.collapseAnimOffset = 0;
            resetPlayerPosition();

            const q = QUESTIONS[idx];
            document.getElementById('hudRoundBadge').textContent = `Ronde ${idx + 1} / ${QUESTIONS.length}`;
            document.getElementById('hudQuestionSubject').textContent = q.subject || 'Kuis SMP';
            document.getElementById('hudQuestionText').textContent = q.pertanyaan;
            const optList = document.getElementById('hudOptionsList');
            if (optList) {
                optList.innerHTML = '';
                ZONES.forEach((z) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-start gap-1.5 rounded-lg px-2 py-1';
                    row.style.background = z.color;
                    row.style.border = '1px solid ' + z.border;
                    const key = document.createElement('span');
                    key.className = 'shrink-0 rounded px-1.5 text-xs font-black text-white';
                    key.style.background = z.labelBg;
                    key.textContent = z.code;
                    const txt = document.createElement('span');
                    txt.className = 'min-w-0 leading-snug';
                    txt.style.overflowWrap = 'anywhere';
                    txt.textContent = q?.pilihan?.[z.id]?.teks || '-';
                    row.append(key, txt);
                    optList.appendChild(row);
                });
            }
            document.getElementById('hudTimer').textContent = state.timeLeft;
            measureArenaReserve();

            // Atur bot menuju kuadran acak
            const arena = getArenaRect();
            state.bots.forEach(b => {
                const targetZone = Math.floor(Math.random() * 4);
                const quadCenters = [
                    { x: arena.x + arena.half * 0.5, y: arena.y + arena.half * 0.5 },
                    { x: arena.x + arena.half * 1.5, y: arena.y + arena.half * 0.5 },
                    { x: arena.x + arena.half * 0.5, y: arena.y + arena.half * 1.5 },
                    { x: arena.x + arena.half * 1.5, y: arena.y + arena.half * 1.5 }
                ];
                b.targetX = quadCenters[targetZone].x + (Math.random() * 40 - 20);
                b.targetY = quadCenters[targetZone].y + (Math.random() * 40 - 20);
            });

            clearInterval(roundInterval);
            roundInterval = setInterval(() => {
                state.timeLeft--;
                document.getElementById('hudTimer').textContent = state.timeLeft;
                if (state.timeLeft <= 4 && state.timeLeft > 0) sfx.tick();

                if (state.timeLeft <= 0) {
                    clearInterval(roundInterval);
                    resolveRound();
                }
            }, 1000);
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
        }

        function resolveRound() {
            state.isRevealing = true;
            sfx.drop();

            const q = QUESTIONS[state.roundIdx];
            const rawIdx = q.pilihan.findIndex(p => p.benar);
            const correctZoneIdx = rawIdx >= 0 ? rawIdx : 0;

            // Runtuhkan 3 zona yang salah
            state.collapsedZones = [0, 1, 2, 3].filter(i => i !== correctZoneIdx);

            const isPlayerInCorrectZone = (state.player.zone === correctZoneIdx);

            // Berdiri di tengah (bukan di zona mana pun) = tidak menjawab.
            window.GameAnswers.submit(state.roundIdx, state.player.zone >= 0 ? state.player.zone : null);
            answeredRounds.add(state.roundIdx);

            // Catat jawaban untuk review pedagogis lengkap di akhir game
            const chosenZone = state.player.zone >= 0 ? ZONES[state.player.zone].code : 'Tengah';
            const chosenText = state.player.zone >= 0 && q.pilihan[state.player.zone] ? q.pilihan[state.player.zone].teks : 'Tidak Berada di Zona';
            const correctOpt = q.pilihan[correctZoneIdx] || q.pilihan[0];
            state.answersHistory.push({
                nomor: state.roundIdx + 1,
                pertanyaan: q.pertanyaan,
                jawabanKamu: `${chosenZone} (${chosenText})`,
                kunciBenar: `${ZONES[correctZoneIdx].code} (${correctOpt.teks})`,
                isCorrect: isPlayerInCorrectZone,
                pembahasan: q.pembahasan || 'Pembahasan materi terkait konsep soal ini.'
            });

            const toast = document.getElementById('roundToast');
            const toastIcon = document.getElementById('toastIcon');
            const toastTitle = document.getElementById('toastTitle');
            const toastDesc = document.getElementById('toastDesc');

            if (isPlayerInCorrectZone) {
                sfx.correct();
                state.score += 100;
                state.correctCount++;
                document.getElementById('hudScoreBadge').textContent = `${state.score} Poin`;

                toastIcon.textContent = '🎉';
                toastTitle.textContent = 'UBIN TEPAT! BERTAHAN!';
                toastDesc.textContent = `+100 Poin • Berhasil bertahan di zona aman! Kunci & pembahasan lengkap ada di akhir kuis.`;
                toast.classList.remove('opacity-0', 'scale-90');
                toast.classList.add('opacity-100', 'scale-100');
            } else {
                sfx.wrong();
                // ATURAN: Lolosin tanpa nilai (+0 poin, tidak stuck)
                toastIcon.textContent = '⚠️';
                toastTitle.textContent = 'UBIN RUNTUH (+0 POIN)!';
                toastDesc.textContent = `Zonamu runtuh! Kamu tetap diloloskan ke ronde berikutnya. Pembahasan lengkap di akhir game.`;
                toast.classList.remove('opacity-0', 'scale-90');
                toast.classList.add('opacity-100', 'scale-100');
            }

            // Jeda 2.6 detik lalu lanjut ronde berikutnya
            setTimeout(() => {
                toast.classList.remove('opacity-100', 'scale-100');
                toast.classList.add('opacity-0', 'scale-90');
                startRound(state.roundIdx + 1);
            }, 2600);
        }

        function showVictory() {
            sfx.win();
            document.getElementById('vicScore').textContent = state.score;
            document.getElementById('vicCorrect').textContent = `${state.correctCount} / ${QUESTIONS.length}`;

            // Render Preview & Pembahasan Lengkap di Akhir Game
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
                        <div class="text-[11px] text-slate-300">Pilihanmu: <span class="font-bold ${item.isCorrect ? 'text-emerald-300' : 'text-rose-300'}">${escapeHtml(item.jawabanKamu)}</span></div>
                        <div class="text-[11px] text-emerald-300">Kunci Jawaban: <span class="font-black text-white">${escapeHtml(item.kunciBenar)}</span></div>
                        ${item.pembahasan ? `<div class="text-[10.5px] text-slate-300/90 pt-1.5 border-t border-white/10 italic">💡 Pembahasan: ${escapeHtml(item.pembahasan)}</div>` : ''}
                    </div>
                `).join('');
            }

            document.getElementById('victoryModal').classList.remove('hidden');
            document.getElementById('victoryModal').classList.add('flex');
        }

        /* Physics & Rendering */
        function updatePhysics(dt) {
            let dx = 0, dy = 0;
            if (state.keys.up) { dy -= 1; state.player.dir = 'up'; }
            if (state.keys.down) { dy += 1; state.player.dir = 'down'; }
            if (state.keys.left) { dx -= 1; state.player.dir = 'left'; }
            if (state.keys.right) { dx += 1; state.player.dir = 'right'; }

            state.player.isMoving = (dx !== 0 || dy !== 0);

            if (dx !== 0 && dy !== 0) {
                dx *= 0.7071;
                dy *= 0.7071;
            }

            state.player.x += dx * state.player.speed;
            state.player.y += dy * state.player.speed;

            // Animasi langkah kaki
            if (state.player.isMoving) {
                state.player.animTimer += dt;
                if (state.player.animTimer > 0.12) {
                    state.player.animTimer = 0;
                    state.player.animFrame = (state.player.animFrame + 1) % 4;
                }
            } else {
                state.player.animFrame = 0;
            }

            // Batas Arena
            const arena = getArenaRect();
            state.player.x = Math.max(arena.x + 20, Math.min(arena.x + arena.size - 20, state.player.x));
            state.player.y = Math.max(arena.y + 20, Math.min(arena.y + arena.size - 20, state.player.y));

            // Deteksi Zona Kuadran
            const midX = arena.x + arena.half;
            const midY = arena.y + arena.half;

            let zoneId = -1;
            if (state.player.x < midX && state.player.y < midY) zoneId = 0; // A (Kiri Atas)
            else if (state.player.x >= midX && state.player.y < midY) zoneId = 1; // B (Kanan Atas)
            else if (state.player.x < midX && state.player.y >= midY) zoneId = 2; // C (Kiri Bawah)
            else if (state.player.x >= midX && state.player.y >= midY) zoneId = 3; // D (Kanan Bawah)

            state.player.zone = zoneId;
            const zoneLabel = document.getElementById('hudCurrentZone');
            if (zoneLabel) {
                if (zoneId >= 0) {
                    zoneLabel.textContent = `${ZONES[zoneId].code} (${ZONES[zoneId].name})`;
                    zoneLabel.style.color = ZONES[zoneId].border;
                } else {
                    zoneLabel.textContent = 'Di Luar Zona';
                    zoneLabel.style.color = '#f59e0b';
                }
            }

            // Gerakkan Classmate Bots
            state.bots.forEach(b => {
                const bdx = b.targetX - b.x;
                const bdy = b.targetY - b.y;
                const dist = Math.hypot(bdx, bdy);
                if (dist > 3) {
                    b.x += (bdx / dist) * 2.5;
                    b.y += (bdy / dist) * 2.5;
                    b.frame = Math.floor((Date.now() / 150) % 4);
                    if (Math.abs(bdx) > Math.abs(bdy)) b.dir = bdx > 0 ? 'right' : 'left';
                    else b.dir = bdy > 0 ? 'down' : 'up';
                }
            });

            // Animasi jatuh runtuh zona salah
            if (state.isRevealing) {
                state.collapseAnimOffset = Math.min(180, state.collapseAnimOffset + 14);
            }
        }

        function draw() {
            ctx.imageSmoothingEnabled = false;
            const w = canvas.width;
            const h = canvas.height;
            const arena = getArenaRect();

            ctx.clearRect(0, 0, w, h);

            // 1. Grid Background Abstrak Abyss
            ctx.fillStyle = '#090d16';
            ctx.fillRect(0, 0, w, h);

            // Lentera Obor Kastil di 4 Sudut Luar Arena
            const torchImg = IMAGES.torch;
            if (torchImg && torchImg.complete) {
                ctx.drawImage(torchImg, arena.x - 40, arena.y - 40, 32, 48);
                ctx.drawImage(torchImg, arena.x + arena.size + 10, arena.y - 40, 32, 48);
                ctx.drawImage(torchImg, arena.x - 40, arena.y + arena.size - 10, 32, 48);
                ctx.drawImage(torchImg, arena.x + arena.size + 10, arena.y + arena.size - 10, 32, 48);
            }

            // 2. Bayangan Platform Arena
            ctx.fillStyle = 'rgba(0,0,0,0.6)';
            ctx.fillRect(arena.x + 12, arena.y + 16, arena.size, arena.size);

            // 3. Empat Kuadran Ubin dengan Tekstur Asli
            const q = QUESTIONS[state.roundIdx];
            const half = arena.half;

            const quadrants = [
                { id: 0, x: arena.x, y: arena.y, w: half, h: half },
                { id: 1, x: arena.x + half, y: arena.y, w: half, h: half },
                { id: 2, x: arena.x, y: arena.y + half, w: half, h: half },
                { id: 3, x: arena.x + half, y: arena.y + half, w: half, h: half }
            ];

            const floorImg = IMAGES.floor1;
            const btnOn = IMAGES.btnOn;
            const btnOff = IMAGES.btnOff;

            quadrants.forEach(quad => {
                const z = ZONES[quad.id];
                const isCollapsed = state.collapsedZones.includes(quad.id);

                if (isCollapsed) {
                    // Ubin Runtuh ke jurang bawah
                    const animY = quad.y + state.collapseAnimOffset;
                    ctx.save();
                    ctx.globalAlpha = Math.max(0, 1 - state.collapseAnimOffset / 150);
                    ctx.fillStyle = '#1e293b';
                    ctx.fillRect(quad.x + 2, animY + 2, quad.w - 4, quad.h - 4);
                    ctx.restore();
                    return;
                }

                // Gambar Ubin Tekstur Kastil Asli
                if (floorImg && floorImg.complete && floorImg.naturalWidth > 0) {
                    const tileSize = 32;
                    for (let fx = quad.x; fx < quad.x + quad.w; fx += tileSize) {
                        for (let fy = quad.y; fy < quad.y + quad.h; fy += tileSize) {
                            ctx.drawImage(floorImg, fx, fy, tileSize, tileSize);
                        }
                    }
                }

                // Lapisan Tint Warna Kuadran
                ctx.fillStyle = z.color;
                ctx.fillRect(quad.x + 2, quad.y + 2, quad.w - 4, quad.h - 4);

                // Border Ubin Kuadran
                ctx.strokeStyle = z.border;
                ctx.lineWidth = 3;
                ctx.strokeRect(quad.x + 2, quad.y + 2, quad.w - 4, quad.h - 4);

                // Papan Huruf Kayu Asli (papan_a, papan_b, etc.)
                const papanImg = IMAGES[z.papanKey];
                if (papanImg && papanImg.complete && papanImg.naturalWidth > 0) {
                    ctx.drawImage(papanImg, quad.x + 12, quad.y + 12, 42, 42);
                } else {
                    ctx.fillStyle = z.labelBg;
                    ctx.beginPath();
                    ctx.arc(quad.x + 32, quad.y + 32, 20, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.fillStyle = '#ffffff';
                    ctx.font = 'black 16px Plus Jakarta Sans';
                    ctx.textAlign = 'center';
                    ctx.fillText(z.code, quad.x + 32, quad.y + 38);
                }

                // Tombol Injak Pressure Pad di Tengah Ubin
                const pBtn = (state.player.zone === quad.id) ? btnOn : btnOff;
                if (pBtn && pBtn.complete && pBtn.naturalWidth > 0) {
                    ctx.drawImage(pBtn, quad.x + quad.w / 2 - 20, quad.y + quad.h / 2 - 10, 40, 24);
                }

                // Teks Opsi Jawaban di Kuadran
                const optText = q?.pilihan[quad.id]?.teks || `Opsi ${z.code}`;
                drawOptionText(optText, quad);
            });

            // 4. Garis Pembatas Tengah (Salib)
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.4)';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.moveTo(arena.x + arena.half, arena.y);
            ctx.lineTo(arena.x + arena.half, arena.y + arena.size);
            ctx.moveTo(arena.x, arena.y + arena.half);
            ctx.lineTo(arena.x + arena.size, arena.y + arena.half);
            ctx.stroke();

            // 5. Gambar Classmate Bots (Siswa Lain)
            const shadowImg = IMAGES.shadow;
            state.bots.forEach(b => {
                if (shadowImg && shadowImg.complete) {
                    ctx.drawImage(shadowImg, b.x - 16, b.y + 16, 32, 14);
                }
                const bImg = IMAGES[b.charKey];
                if (bImg && bImg.complete) {
                    const row = { down: 0, left: 1, right: 2, up: 3 }[b.dir || 'down'];
                    ctx.drawImage(bImg, b.frame * 16, row * 24, 16, 24, b.x - 20, b.y - 20, 40, 60);
                }
            });

            // 6. Gambar Karakter Pemain Utama (Spritesheet 2D Asli: siswa_putra_1.png)
            const charImg = IMAGES.char;
            const px = state.player.x;
            const py = state.player.y;

            // Bayangan pemain
            if (shadowImg && shadowImg.complete) {
                ctx.drawImage(shadowImg, px - 20, py + 18, 40, 16);
            }

            // Karakter (4 Arah Animasi: Row 0 Down, Row 1 Left, Row 2 Right, Row 3 Up)
            if (charImg && charImg.complete && charImg.naturalWidth > 0) {
                const dirRow = { down: 0, left: 1, right: 2, up: 3 }[state.player.dir];
                const colFrame = state.player.animFrame;
                ctx.drawImage(charImg, colFrame * 16, dirRow * 24, 16, 24, px - 24, py - 26, 48, 72);
            } else {
                ctx.fillStyle = '#f59e0b';
                ctx.fillRect(px - 14, py - 20, 28, 48);
            }

            // Nama Pemain di atas kepala
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 11px Plus Jakarta Sans';
            ctx.textAlign = 'center';
            ctx.fillText(PLAYER_NAME, px, py - 34);
        }

        /* Loop Utama */
        let lastTime = performance.now();
        function loop(now) {
            const dt = (now - lastTime) / 1000;
            lastTime = now;

            updatePhysics(dt);
            draw();
            requestAnimationFrame(loop);
        }

        // Lanjutkan dari ronde yang belum dijawab (setelah refresh / HP terkunci), lalu mulai.
        async function resumeFromServer() {
            const mine = await window.GameAnswers.mine();
            mine.slice().sort((a, b) => a.question_index - b.question_index).forEach((a) => {
                const q = QUESTIONS[a.question_index];
                if (!q || answeredRounds.has(a.question_index)) return;
                answeredRounds.add(a.question_index);
                const correctIdx = Math.max(0, q.pilihan.findIndex(p => p.benar));
                const chosen = a.answer_index === null ? null : q.pilihan[a.answer_index];
                if (a.is_correct) { state.score += 100; state.correctCount++; }
                state.answersHistory.push({
                    nomor: a.question_index + 1,
                    pertanyaan: q.pertanyaan,
                    jawabanKamu: chosen ? `${ZONES[a.answer_index].code} (${chosen.teks})` : 'Tengah (Tidak Berada di Zona)',
                    kunciBenar: `${ZONES[correctIdx].code} (${q.pilihan[correctIdx].teks})`,
                    isCorrect: !!a.is_correct,
                    pembahasan: q.pembahasan || 'Pembahasan materi terkait konsep soal ini.'
                });
            });
            document.getElementById('hudScoreBadge').textContent = `${state.score} Poin`;
        }

        resumeFromServer().finally(() => {
            startRound(0);
            requestAnimationFrame(loop);
        });
    </script>
    @include('game.partials.peek-client')
    @include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost])
@include('partials.student-presence')
</body>
</html>
