@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Balap Lari Rintangan 2D';
    $pName = $playerName ?? (auth()->user()->name ?? 'Pelari Siswa');
    // Status host ditentukan controller (pemilik sesi / admin). Parameter URL `?host=1` tidak lagi dipercaya.
    $isHost = ! empty($isHost);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🏃 {{ $roomTitle }} - Balap Lari 2D | SMP Quiz</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800;900&family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    @include('partials.broadcasting-config')
    {{-- Echo (Reverb): posisi pelari lain di sub-room yang sama --}}
    @vite(['resources/js/app.js'])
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
        .quiz-opt-btn {
            transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .quiz-opt-btn:active:not(:disabled) {
            transform: scale(0.97);
        }
    </style>
</head>
<body class="relative w-screen h-screen bg-slate-950 text-slate-100" style="background-color: #0b1220; color: #f8fafc;">

    <!-- Tombol Kembali Standar -->
    @include('game.partials.hud', ['hud' => [
        'name' => $pName ?? $playerName ?? 'Pemain',
        'stats' => [
            ['label' => 'Poin', 'source' => '#hudScoreText', 'value' => '0 Poin', 'number' => true],
            ['label' => 'Jarak', 'source' => '#hudDistanceText', 'value' => '0m'],
            ['label' => 'Pos kuis', 'source' => '#hudStationCounter', 'value' => '0 / 10', 'number' => true],
            ['label' => 'Posisi', 'source' => '#hudRankText', 'value' => '#1'],
        ],
        'hide' => ['#legacyTopHud'],
    ]])

    @if(!empty($isHost))
        @include('game.partials.host-game-controls')
    @endif

    <!-- Canvas Game Engine -->
    <canvas id="runnerCanvas"></canvas>

    <!-- Top HUD Bar -->
    <div id="legacyTopHud" class="fixed top-14 sm:top-16 xl:top-3 left-1/2 -translate-x-1/2 z-20 w-[95%] max-w-4xl xl:max-w-3xl pointer-events-none flex items-center justify-between gap-2">
        <!-- Runner Identity & Score -->
        <div class="hud-glass px-4 py-2 rounded-2xl flex items-center gap-3 shadow-lg pointer-events-auto">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-amber-400 to-amber-600 flex items-center justify-center font-black text-slate-950 text-base shadow">
                🏃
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
                    <span id="hudScoreText">0 Poin</span>
                    <span class="text-xs text-slate-400 font-semibold" id="hudDistanceText">0/1050m</span>
                    <span class="hidden" id="hudRankText">#1</span>
                </div>
            </div>
        </div>

        <!-- Progress Indicator -->
        <div class="hud-glass px-4 py-2 rounded-2xl flex items-center gap-3 shadow-lg pointer-events-auto">
            <div class="text-right">
                <div class="text-[10px] font-bold text-slate-400 uppercase">Pos Kuis</div>
                <div class="text-xs font-black text-white" id="hudStationCounter">0 / 10 Selesai</div>
            </div>
            <div class="w-20 sm:w-28 h-2.5 rounded-full bg-slate-800 border border-slate-700 overflow-hidden relative">
                <div id="hudProgressBar" class="h-full bg-gradient-to-r from-emerald-500 to-teal-400 rounded-full transition-all duration-300" style="width: 0%;"></div>
            </div>
        </div>
    </div>

    <!-- Mobile Jump Button (Bottom Right) -->
    <div class="fixed bottom-6 right-6 z-20 pointer-events-auto">
        <button id="mobileJumpBtn" class="w-20 h-20 rounded-3xl bg-gradient-to-tr from-amber-500 to-amber-400 active:scale-95 text-slate-950 font-black text-xs sm:text-sm flex flex-col items-center justify-center gap-0.5 shadow-2xl border-4 border-amber-300/60 select-none">
            <span class="text-2xl">⬆️</span>
            <span>LOMPAT</span>
        </button>
    </div>

    <!-- Mobile Instructions Pill (Bottom Left) -->
    <div class="fixed bottom-6 left-6 z-20 pointer-events-none hidden sm:block">
        <div class="hud-glass px-3.5 py-2 rounded-xl text-slate-300 text-xs font-semibold flex items-center gap-2 shadow">
            <span class="px-2 py-0.5 rounded bg-slate-800 text-amber-300 font-mono font-bold text-[11px] border border-slate-700">[SPASI] / [W] / [↑]</span>
            <span>Lompat Lewati Rintangan Gawang</span>
        </div>
    </div>

    <!-- Aba-aba mulai serentak (3-2-1-GO) -->
    <div id="raceCountdown" class="fixed inset-0 z-30 hidden items-center justify-center pointer-events-none" aria-live="assertive">
        <div class="hud-glass rounded-3xl px-10 py-6 text-center shadow-2xl">
            <div id="raceCountdownNum" class="font-black text-6xl sm:text-7xl text-amber-300 leading-none">3</div>
            <div id="raceCountdownSub" class="mt-2 text-sm font-bold text-slate-300">Bersiap di garis start…</div>
        </div>
    </div>

    <!-- Quiz Modal (Muncul saat tiba di Pos Gerbang Kuis) -->
    <div id="quizModal" class="fixed inset-0 z-40 bg-slate-950/85 backdrop-blur-md hidden items-center justify-center p-3 sm:p-5">
        <div id="quizCard" class="w-full max-w-lg rounded-3xl bg-slate-900 border-2 border-amber-400/80 p-5 sm:p-6 shadow-2xl flex flex-col gap-4 text-white">
            
            <div class="flex items-center justify-between pb-3 border-b border-white/10">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-xl bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-wide" id="modalPosBadge">
                        GERBANG KUIS #1
                    </span>
                    <span class="text-xs text-slate-400 font-bold">Lari Atletik 2D</span>
                </div>
                <div class="w-10 h-10 rounded-full bg-slate-800 border-2 border-amber-400 flex items-center justify-center font-black text-amber-300 text-sm" id="modalTimerText">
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
            <div id="modalOptionsList" class="grid grid-cols-1 gap-2.5">
                <!-- Dynamically populated options -->
            </div>

            <!-- Explanation & Feedback Box -->
            <div id="modalFeedbackBox" class="hidden p-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex flex-col gap-1 border">
                <div id="modalFeedbackTitle" class="font-black text-xs uppercase tracking-wider flex items-center gap-1.5"></div>
                <div id="modalFeedbackText" class="text-slate-200"></div>
            </div>

            <!-- Continue Button (Aktif saat sudah menjawab baik benar maupun salah) -->
            <button id="modalContinueBtn" class="hidden w-full py-3 rounded-2xl bg-emerald-500 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-white font-black text-sm uppercase tracking-wide active:scale-98 transition shadow-lg shadow-emerald-500/20 border border-emerald-300/40" style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%); color: #ffffff !important;">
                Lanjutkan Lari Sprint ➔
            </button>
        </div>
    </div>

    <!-- Victory Modal -->
    <div id="victoryModal" class="fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-lg hidden items-center justify-center p-4">
        <div class="w-full max-w-xl max-h-[92vh] overflow-y-auto rounded-3xl bg-slate-900 border-2 border-amber-400 p-5 sm:p-6 text-center text-white flex flex-col items-center gap-4 shadow-2xl custom-scrollbar">
            <div class="w-16 h-16 rounded-3xl bg-gradient-to-tr from-amber-400 to-amber-600 flex items-center justify-center text-3xl shadow-lg shrink-0">
                🏆
            </div>
            <div>
                <h3 class="text-xl font-black text-amber-300">Garis Finish Tertembus!</h3>
                <p class="text-xs text-slate-300 mt-1">Luar biasa! Kamu telah menuntaskan seluruh 10 pos gerbang kuis lari sprint 1.000 meter.</p>
            </div>
            <div class="w-full bg-slate-800/80 rounded-2xl p-3 sm:p-4 border border-slate-700 flex justify-around">
                <div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Total Skor</div>
                    <div class="text-xl font-black text-amber-300" id="victoryScore">0</div>
                </div>
                <div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Akurasi</div>
                    <div class="text-xl font-black text-emerald-400" id="victoryAccuracy">100%</div>
                </div>
                <div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Waktu</div>
                    <div class="text-xl font-black text-teal-300" id="victoryTime">0s</div>
                </div>
            </div>

            <!-- Klasemen sub-room: jawaban benar terbanyak, lalu waktu finis tercepat -->
            <div class="w-full text-left space-y-2">
                <div class="flex items-center justify-between border-b border-white/10 pb-2">
                    <span class="text-xs font-black text-amber-300 uppercase tracking-wider">🏁 Klasemen Arena</span>
                    <span class="text-[10px] font-bold text-slate-400">Benar terbanyak, lalu tercepat</span>
                </div>
                <ol id="victoryRanking" class="space-y-1.5 text-xs"></ol>
            </div>

            <!-- Tinjau Pembahasan & Kunci Jawaban Lengkap (Di Garis Finish) -->
            <div class="w-full text-left space-y-2 mt-1">
                <div class="flex items-center justify-between border-b border-white/10 pb-2">
                    <span class="text-xs font-black text-amber-300 uppercase tracking-wider flex items-center gap-1.5">
                        <span>📖</span>
                        <span>Pembahasan & Kunci Jawaban Lengkap</span>
                    </span>
                    <span class="text-[10px] font-bold text-slate-400" id="victoryReviewCount">10 Soal</span>
                </div>
                <div id="victoryReviewList" class="space-y-2.5 max-h-60 overflow-y-auto pr-1 text-xs">
                    <!-- Rendered via JS -->
                </div>
            </div>

            <a href="{{ Auth::check() ? route('games.index') : url('/') }}" class="w-full py-3 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-sm uppercase tracking-wide transition active:scale-95 shrink-0">
                {{ Auth::check() ? 'Kembali ke Katalog Game' : 'Ke Beranda' }}
            </a>
        </div>
    </div>

    <!-- Script Game Runner -->
    <script>
        const ROOM_CODE = @json($roomCode);
        const PLAYER_NAME = @json($pName);
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const RAW_QUESTIONS = @json($questions ?? []);

        // 10 Soal Default Kurikulum jika bank soal kosong
        const DEFAULT_QUESTIONS = [
            {
                pertanyaan: "Hasil dari 15 × 4 − 20 pada operasi hitung campuran adalah...",
                pilihan: [{teks:"40", benar:true}, {teks:"50", benar:false}, {teks:"60", benar:false}, {teks:"80", benar:false}],
                pembahasan: "15 × 4 = 60, lalu 60 − 20 = 40."
            },
            {
                pertanyaan: "Organ tubuh manusia yang berfungsi utama memompa darah ke seluruh tubuh adalah...",
                pilihan: [{teks:"Paru-paru", benar:false}, {teks:"Hati", benar:false}, {teks:"Jantung", benar:true}, {teks:"Ginjal", benar:false}],
                pembahasan: "Jantung memompa darah ke seluruh jaringan tubuh melalui pembuluh darah."
            },
            {
                pertanyaan: "Bahasa Inggris dari kata 'perpustakaan' yang tepat adalah...",
                pilihan: [{teks:"Bookstore", benar:false}, {teks:"Library", benar:true}, {teks:"Laboratory", benar:false}, {teks:"Classroom", benar:false}],
                pembahasan: "Library = perpustakaan; Bookstore = toko buku."
            },
            {
                pertanyaan: "Bentuk pecahan paling sederhana dari 18/24 adalah...",
                pilihan: [{teks:"2/3", benar:false}, {teks:"3/4", benar:true}, {teks:"4/5", benar:false}, {teks:"6/8", benar:false}],
                pembahasan: "Bagi pembilang dan penyebut dengan FPB-nya (6): 18/6 = 3, 24/6 = 4 -> 3/4."
            },
            {
                pertanyaan: "Teks Proklamasi Kemerdekaan Republik Indonesia dibacakan pada tanggal...",
                pilihan: [{teks:"17 Agustus 1945", benar:true}, {teks:"20 Mei 1908", benar:false}, {teks:"28 Oktober 1928", benar:false}, {teks:"1 Juni 1945", benar:false}],
                pembahasan: "Diproklamasikan oleh Soekarno-Hatta pada 17 Agustus 1945."
            },
            {
                pertanyaan: "Satuan internasional (SI) yang digunakan untuk mengukur gaya adalah...",
                pilihan: [{teks:"Joule", benar:false}, {teks:"Watt", benar:false}, {teks:"Newton", benar:true}, {teks:"Pascal", benar:false}],
                pembahasan: "Satuan gaya dalam SI adalah Newton (N)."
            },
            {
                pertanyaan: "Proses tumbuhan hijau menghasilkan makanannya sendiri dengan bantuan cahaya matahari disebut...",
                pilihan: [{teks:"Respirasi", benar:false}, {teks:"Fotosintesis", benar:true}, {teks:"Transpirasi", benar:false}, {teks:"Fermentasi", benar:false}],
                pembahasan: "Fotosintesis mengubah CO2 dan air menjadi karbohidrat serta oksigen."
            },
            {
                pertanyaan: "Sila ketiga Pancasila yang dilambangkan pohon beringin berbunyi...",
                pilihan: [{teks:"Ketuhanan Yang Maha Esa", benar:false}, {teks:"Kemanusiaan yang adil dan beradab", benar:false}, {teks:"Persatuan Indonesia", benar:true}, {teks:"Keadilan sosial", benar:false}],
                pembahasan: "Sila ke-3 adalah 'Persatuan Indonesia'."
            },
            {
                pertanyaan: "Planet terbesar dalam tata surya kita adalah...",
                pilihan: [{teks:"Saturnus", benar:false}, {teks:"Bumi", benar:false}, {teks:"Jupiter", benar:true}, {teks:"Mars", benar:false}],
                pembahasan: "Jupiter merupakan planet terbesar dengan massa lebih dari dua kali lipat gabungan semua planet lain."
            },
            {
                pertanyaan: "Benua dengan wilayah daratan terluas di dunia adalah...",
                pilihan: [{teks:"Afrika", benar:false}, {teks:"Amerika", benar:false}, {teks:"Asia", benar:true}, {teks:"Eropa", benar:false}],
                pembahasan: "Benua Asia merupakan benua terbesar di permukaan bumi."
            }
        ];

        // Normalisasi 10 soal
        function getGameQuestions() {
            if (Array.isArray(RAW_QUESTIONS) && RAW_QUESTIONS.length > 0) {
                return RAW_QUESTIONS.map(q => {
                    const text = q.pertanyaan || q.question || 'Pertanyaan';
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
                    if (opts.length < 2) {
                        opts = [{teks: 'A. Opsi 1', benar: true}, {teks: 'B. Opsi 2', benar: false}];
                    }
                    if (!opts.some(o => o.benar)) {
                        opts[0].benar = true;
                    }
                    return {
                        pertanyaan: text,
                        pilihan: opts,
                        pembahasan: q.pembahasan || q.explanation || 'Pembahasan materi terkait konsep soal ini.'
                    };
                });
            }
            return DEFAULT_QUESTIONS;
        }

        const GAME_QUESTIONS = getGameQuestions();

        /* ================= Balapan Multipemain per Sub-Room ================= */
        const IS_DEMO = ROOM_CODE === 'DEMO99';
        const IS_HOST = @json((bool) $isHost);
        const MY_ID = @json(isset($participantId) ? (string) $participantId : null) || 'me';
        const ARENA_SUFFIX = @json($arenaChannelSuffix ?? '');
        const SERVER_NOW_AT_LOAD = @json($serverNowMs ?? null);
        const SERVER_OFFSET = SERVER_NOW_AT_LOAD ? (SERVER_NOW_AT_LOAD - Date.now()) : 0;
        const serverNow = () => Date.now() + SERVER_OFFSET;
        // Aba-aba GO (jam server). Pratinjau: 3,5 detik setelah dibuka. Sesi lama tanpa jam mulai: langsung jalan.
        const RACE_START_AT = IS_DEMO ? serverNow() + 3500 : (@json($raceStartAt ?? null) || serverNow());
        const MAX_LANES = 8;

        // Pelari lain di arena yang sama: id -> {name, dist, shownDist, correct, finished, finishMs, stopped, seen}
        const peers = new Map();
        let raceChannel = null;

        function peerName(v) { return String(v || 'Murid').slice(0, 24); }

        function upsertPeer(id, data) {
            id = String(id);
            if (!id || id === MY_ID) return;
            const p = peers.get(id) || { id, name: 'Murid', dist: 0, shownDist: 0, correct: 0, finished: false, finishMs: null, stopped: false, seen: Date.now() };
            Object.assign(p, data);
            peers.set(id, p);
        }

        function connectRace() {
            if (IS_DEMO) { startDemoBots(); return; }
            if (IS_HOST || !window.Echo) return;
            try {
                raceChannel = window.Echo.join('game.' + ROOM_CODE + ARENA_SUFFIX)
                    .here((members) => members.forEach((m) => { if (m && m.role === 'student') upsertPeer(m.id, { name: peerName(m.name) }); }))
                    .joining((m) => { if (m && m.role === 'student') upsertPeer(m.id, { name: peerName(m.name), seen: Date.now() }); })
                    .leaving((m) => { if (m) peers.delete(String(m.id)); })
                    .listenForWhisper('runner', (d) => {
                        if (!d || d.id === undefined) return;
                        upsertPeer(d.id, {
                            name: peerName(d.name),
                            dist: Math.max(0, Math.min(TOTAL_DISTANCE, Number(d.dist) || 0)),
                            correct: Math.max(0, Number(d.correct) || 0),
                            finished: !!d.finished,
                            finishMs: d.finishMs == null ? null : Number(d.finishMs),
                            stopped: !!d.stopped,
                            seen: Date.now(),
                        });
                    });
            } catch (e) { raceChannel = null; }

            // Kirim posisi sendiri 2x per detik (hanya diteruskan Reverb, tidak menyentuh database).
            setInterval(() => {
                if (!raceChannel || state.waitingStart) return;
                try {
                    raceChannel.whisper('runner', {
                        id: MY_ID, name: PLAYER_NAME, dist: Math.round(state.dist * 10) / 10,
                        correct: state.correctCount, finished: state.isFinished, finishMs: state.finishMs, stopped: state.isPaused,
                    });
                } catch (e) {}
            }, 500);

            // Jumlah jawaban benar resmi (dinilai server) untuk klasemen, tiap 6 detik.
            const syncOfficial = async () => {
                try {
                    const res = await fetch(`/game/${encodeURIComponent(ROOM_CODE)}/sync-progress`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) return;
                    const data = await res.json();
                    const myArena = Number(data.my_arena || 1);
                    (data.participants || []).forEach((p) => {
                        if (data.sub_rooms_enabled && Number(p.arena_id || 1) !== myArena) return;
                        if (String(p.id) === MY_ID) return;
                        const known = peers.get(String(p.id));
                        upsertPeer(p.id, { name: peerName(p.name), correct: Math.max(Number(p.tasks_done) || 0, known ? known.correct : 0) });
                    });
                } catch (e) {}
            };
            syncOfficial();
            setInterval(syncOfficial, 6000);
        }

        // Pratinjau guru: 3 pelari bot agar mode multipemain terlihat.
        function startDemoBots() {
            ['Siti', 'Budi', 'Rani'].forEach((name, i) => {
                const bot = { name, dist: 0, shownDist: 0, correct: 0, finished: false, finishMs: null, stopped: false, seen: Date.now(),
                              speed: 13.5 + i * 1.3, pauseUntil: 0, nextStation: 100 };
                peers.set('bot-' + i, bot);
            });
            setInterval(() => {
                const now = serverNow();
                if (now < RACE_START_AT) return;
                peers.forEach((b) => {
                    if (b.finished) return;
                    b.seen = Date.now();
                    if (now < b.pauseUntil) { b.stopped = true; return; }
                    b.stopped = false;
                    b.dist = Math.min(TOTAL_DISTANCE, b.dist + b.speed * 0.2);
                    if (b.nextStation <= STATIONS_COUNT * 100 && b.dist >= b.nextStation) {
                        b.dist = b.nextStation; b.nextStation += 100;
                        b.pauseUntil = now + 2500 + Math.random() * 4000;
                        if (Math.random() < 0.7) b.correct++;
                    }
                    if (b.dist >= TOTAL_DISTANCE) { b.finished = true; b.finishMs = now - RACE_START_AT; }
                });
            }, 200);
        }

        /** Klasemen: jawaban benar terbanyak, lalu waktu finis tercepat, lalu yang terjauh. */
        function standings() {
            const me = { id: MY_ID, isMe: true, name: PLAYER_NAME, dist: state.dist, correct: state.correctCount, finished: state.isFinished, finishMs: state.finishMs };
            const all = [me, ...peers.values()];
            const t = (r) => (r.finished && r.finishMs != null ? r.finishMs : Infinity);
            return all.sort((a, b) => (b.correct - a.correct) || (t(a) - t(b)) || (b.dist - a.dist));
        }

        function fmtTime(ms) {
            if (ms == null) return '-';
            const sec = Math.max(0, Math.round(ms / 1000));
            return `${Math.floor(sec / 60)}:${String(sec % 60).padStart(2, '0')}`;
        }

        /* ================= Web Audio API Synthesizer ================= */
        class AudioSynth {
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
            jump() {
                this.init();
                if (!this.ctx) return;
                const now = this.ctx.currentTime;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(260, now);
                osc.frequency.exponentialRampToValueAtTime(560, now + 0.15);
                gain.gain.setValueAtTime(0.25, now);
                gain.gain.linearRampToValueAtTime(0, now + 0.18);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start(now);
                osc.stop(now + 0.18);
            }
            correct() {
                this.init();
                if (!this.ctx) return;
                [523.25, 659.25, 783.99, 1046.50].forEach((freq, i) => {
                    const now = this.ctx.currentTime + (i * 0.08);
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now);
                    gain.gain.setValueAtTime(0.2, now);
                    gain.gain.linearRampToValueAtTime(0, now + 0.2);
                    osc.connect(gain);
                    gain.connect(this.ctx.destination);
                    osc.start(now);
                    osc.stop(now + 0.2);
                });
            }
            wrong() {
                this.init();
                if (!this.ctx) return;
                const now = this.ctx.currentTime;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(200, now);
                osc.frequency.linearRampToValueAtTime(100, now + 0.25);
                gain.gain.setValueAtTime(0.25, now);
                gain.gain.linearRampToValueAtTime(0, now + 0.25);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start(now);
                osc.stop(now + 0.25);
            }
            jumpBonus() {
                this.init();
                if (!this.ctx) return;
                const now = this.ctx.currentTime;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(440, now);
                osc.frequency.exponentialRampToValueAtTime(880, now + 0.12);
                gain.gain.setValueAtTime(0.2, now);
                gain.gain.linearRampToValueAtTime(0, now + 0.15);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start(now);
                osc.stop(now + 0.15);
            }
        }
        const sound = new AudioSynth();

        /* ================= Aset 2D Pixel-Art Asli Sekolah ================= */
        const ASSETS = {
            char: '/asset-labirin-kuis/karakter/olahraga_putra.png',
            shadow: '/asset-labirin-kuis/karakter/bayangan.png',
            track: '/asset-taman-kuis/1x/tiles/lintasan/lurus_horizontal.png',
            finish: '/asset-taman-kuis/1x/tiles/lintasan/garis_finish.png',
            grass: '/asset-taman-kuis/1x/tiles/rumput_1.png',
            grassFlower: '/asset-taman-kuis/1x/tiles/rumput_bunga.png',
            tree: '/asset-taman-kuis/1x/props/pohon_besar.png',
            pine: '/asset-taman-kuis/1x/props/pohon_cemara.png',
            bench: '/asset-taman-kuis/1x/props/bangku_horizontal.png',
            lamp: '/asset-taman-kuis/1x/props/lampu_taman.png',
            flag: '/asset-taman-kuis/1x/props/bendera_1.png',
            gateActive: '/asset-taman-kuis/1x/pos_kuis/pos_active.png',
            gateDone: '/asset-taman-kuis/1x/pos_kuis/pos_done.png',
            gatePad: '/asset-taman-kuis/1x/pos_kuis/penanda_lantai_active.png',
            hurdle: '/asset-taman-kuis/1x/props/pagar_horizontal.png',
            star: '/asset-labirin-kuis/item/bintang_1.png',
            boot: '/asset-labirin-kuis/item/sepatu.png'
        };

        const IMAGES = {};
        Object.entries(ASSETS).forEach(([key, src]) => {
            const img = new Image();
            img.src = src;
            IMAGES[key] = img;
        });

        /* ================= Game Engine & State ================= */
        const canvas = document.getElementById('runnerCanvas');
        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = false;

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            ctx.imageSmoothingEnabled = false;
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        const STATIONS_COUNT = Math.max(1, GAME_QUESTIONS.length); // 1 pos per soal guru
        const TOTAL_DISTANCE = STATIONS_COUNT * 100 + 50;           // pos tiap 100 m, finis 50 m setelah pos terakhir

        const state = {
            dist: 0,
            speed: 15,          // 15 m/s normal (~6.2 detik per segmen 100m)
            baseSpeed: 15,
            turboTimer: 0,
            stumbleTimer: 0,
            score: 0,
            correctCount: 0,
            solvedCount: 0,
            startTime: Date.now(),
            isPaused: false,
            isFinished: false,
            waitingStart: true,     // menunggu aba-aba GO
            finishMs: null,         // waktu finis sejak GO (ms)
            floatingTexts: [],
            player: {
                x: 180,
                y: 0,
                vy: 0,
                gravity: 0.85,
                jumpPower: -15.5,
                isGrounded: true,
                frame: 0,
                animTimer: 0
            },
            obstacles: [],
            stations: [],
            answersHistory: []
        };

        function addFloatingText(text, color = '#f59e0b') {
            state.floatingTexts.push({
                text,
                color,
                offsetY: 0,
                alpha: 1.0
            });
        }

        // Pos Gerbang Kuis setiap 100 meter
        for (let i = 0; i < STATIONS_COUNT; i++) {
            const stDist = (i + 1) * 100;
            state.stations.push({
                index: i,
                dist: stDist,
                passed: false,
                solved: false
            });

            // Tempatkan 2 rintangan gawang di setiap bentang 100m (pada +35m dan +70m)
            const prevDist = i * 100;
            state.obstacles.push({ dist: prevDist + 35, cleared: false, hit: false });
            state.obstacles.push({ dist: prevDist + 70, cleared: false, hit: false });
        }

        function jumpPlayer() {
            if (state.player.isGrounded && !state.isPaused && !state.isFinished) {
                sound.jump();
                state.player.vy = state.player.jumpPower;
                state.player.isGrounded = false;
            }
        }

        window.addEventListener('keydown', (e) => {
            if (e.code === 'Space' || e.code === 'ArrowUp' || e.key === 'w' || e.key === 'W') {
                e.preventDefault();
                jumpPlayer();
            }
        });
        document.getElementById('mobileJumpBtn')?.addEventListener('click', jumpPlayer);

        /* ================= Render & Physics Loop ================= */
        let lastTime = performance.now();

        function gameLoop(now) {
            const dt = Math.min(0.1, (now - lastTime) / 1000);
            lastTime = now;

            updateCountdown();
            if (!state.waitingStart && !state.isPaused && !state.isFinished) {
                updateGame(dt);
            }
            updatePeers(dt);
            drawGame();
            requestAnimationFrame(gameLoop);
        }

        /** Aba-aba mulai serentak mengikuti jam server: "mulai dalam N detik" lalu 3-2-1-GO. */
        let goShownUntil = 0;
        function updateCountdown() {
            const box = document.getElementById('raceCountdown');
            const remain = RACE_START_AT - serverNow();
            if (state.waitingStart) {
                if (remain > 0) {
                    const sec = Math.ceil(remain / 1000);
                    box.classList.remove('hidden'); box.classList.add('flex');
                    document.getElementById('raceCountdownNum').textContent = sec <= 3 ? String(sec) : `${sec}`;
                    document.getElementById('raceCountdownSub').textContent = sec <= 3 ? 'Bersiap…' : 'Menunggu semua pelari di garis start…';
                    return;
                }
                state.waitingStart = false;
                // Waktu dihitung sejak GO (bukan sejak halaman dibuka), agar adil untuk semua pelari.
                state.startTime = Date.now() - Math.max(0, -remain);
                if (remain > -2000) {
                    goShownUntil = Date.now() + 800;
                    document.getElementById('raceCountdownNum').textContent = 'GO!';
                    document.getElementById('raceCountdownSub').textContent = 'Lari!';
                    sound.correct();
                }
            }
            if (goShownUntil && Date.now() > goShownUntil) {
                goShownUntil = 0;
                box.classList.add('hidden'); box.classList.remove('flex');
            } else if (!goShownUntil && !box.classList.contains('hidden')) {
                box.classList.add('hidden'); box.classList.remove('flex');
            }
        }

        /** Haluskan posisi pelari lain (data datang tiap 0,5 detik). */
        function updatePeers(dt) {
            const now = Date.now();
            peers.forEach((p) => {
                const ageSec = Math.min(0.6, (now - (p.seen || now)) / 1000);
                const target = p.dist + ((p.stopped || p.finished || state.waitingStart) ? 0 : 15 * ageSec);
                p.shownDist += (Math.min(TOTAL_DISTANCE, target) - p.shownDist) * Math.min(1, dt * 6);
            });
            const order = standings();
            const rankEl = document.getElementById('hudRankText');
            if (rankEl) rankEl.textContent = `#${order.findIndex((r) => r.isMe) + 1} dari ${order.length}`;
        }

        function updateGame(dt) {
            // Kontrol Kecepatan: Nitro Boost vs Tersandung vs Normal
            if (state.stumbleTimer > 0) {
                state.stumbleTimer -= dt;
                state.speed = state.baseSpeed * 0.55; // Lambat sebentar saat tersandung
            } else if (state.turboTimer > 0) {
                state.turboTimer -= dt;
                state.speed = state.baseSpeed * 1.5;  // 22.5 m/s saat Nitro Sprint aktif
            } else {
                state.speed = state.baseSpeed;        // 15 m/s normal
            }

            // Kemajuan jarak dalam meter
            state.dist += state.speed * dt;
            if (state.dist >= TOTAL_DISTANCE) {
                state.dist = TOTAL_DISTANCE;
                triggerFinish();
                return;
            }

            // Fisika Lompat
            state.player.y += state.player.vy;
            state.player.vy += state.player.gravity;
            if (state.player.y >= 0) {
                state.player.y = 0;
                state.player.vy = 0;
                state.player.isGrounded = true;
            }

            // Animasi langkah kaki spritesheet (row 2: running right)
            state.player.animTimer += dt;
            const animSpeed = state.turboTimer > 0 ? 0.05 : (state.stumbleTimer > 0 ? 0.16 : 0.09);
            if (state.player.animTimer > animSpeed) {
                state.player.animTimer = 0;
                state.player.frame = (state.player.frame + 1) % 4;
            }

            // Cek rintangan gawang
            const currentDist = state.dist;
            state.obstacles.forEach(obs => {
                if (!obs.cleared && Math.abs(obs.dist - currentDist) < 1.4) {
                    if (state.player.y < -22) {
                        // Berhasil melompati rintangan!
                        obs.cleared = true;
                        state.score += 10;
                        sound.jumpBonus();
                        addFloatingText('LOMPATAN MULUS! +10 XP', '#10b981');
                    } else {
                        // Tersandung rintangan!
                        obs.cleared = true;
                        obs.hit = true;
                        state.stumbleTimer = 0.9;
                        sound.wrong();
                        addFloatingText('TERSANDUNG! ⚠️', '#f43f5e');
                    }
                }
            });

            // Cek pos gerbang kuis
            state.stations.forEach(st => {
                if (!st.passed && currentDist >= st.dist) {
                    st.passed = true;
                    state.dist = st.dist; // Berhenti tepat di pos kuis
                    openQuizStation(st);
                }
            });

            // Update floating texts
            state.floatingTexts = state.floatingTexts.filter(ft => {
                ft.offsetY -= dt * 35;
                ft.alpha -= dt * 0.85;
                return ft.alpha > 0;
            });

            // Update HUD
            document.getElementById('hudScoreText').textContent = `${state.score} Poin`;
            document.getElementById('hudDistanceText').textContent = `${Math.floor(state.dist)}/${TOTAL_DISTANCE}m`;
            document.getElementById('hudStationCounter').textContent = `${state.solvedCount} / ${STATIONS_COUNT} Selesai`;
            const pct = Math.min(100, (state.dist / TOTAL_DISTANCE) * 100);
            document.getElementById('hudProgressBar').style.width = `${pct}%`;
        }

        /** Urutan jalur tetap (berdasarkan id), maksimal 8 pelari per sub-room. */
        function laneRunners() {
            const others = [...peers.entries()].map(([id, p]) => Object.assign({ id }, p))
                .sort((a, b) => Math.abs(a.shownDist - state.dist) - Math.abs(b.shownDist - state.dist))
                .slice(0, MAX_LANES - 1);
            const list = [{ id: MY_ID, isMe: true }, ...others];
            return list.sort((a, b) => String(a.id).localeCompare(String(b.id), undefined, { numeric: true }));
        }

        function drawRunnerSprite(px, baseY, scale, frame, alpha) {
            const charImg = IMAGES.char;
            const w = 48 * scale, hgt = 72 * scale;
            ctx.save();
            ctx.globalAlpha = alpha;
            if (charImg && charImg.complete && charImg.naturalWidth > 0) {
                ctx.drawImage(charImg, frame * 16, 2 * 24, 16, 24, px - w / 2, baseY - hgt, w, hgt);
            } else {
                ctx.fillStyle = '#f59e0b';
                ctx.fillRect(px - 14 * scale, baseY - 48 * scale, 28 * scale, 48 * scale);
            }
            ctx.restore();
        }

        function drawNameTag(text, x, y, isMe) {
            ctx.save();
            ctx.font = `bold ${isMe ? 12 : 11}px Plus Jakarta Sans`;
            const tw = ctx.measureText(text).width + 12;
            ctx.fillStyle = isMe ? 'rgba(245, 158, 11, 0.95)' : 'rgba(15, 23, 42, 0.85)';
            ctx.beginPath();
            ctx.roundRect(x - tw / 2, y - 16, tw, 18, 9);
            ctx.fill();
            ctx.fillStyle = isMe ? '#1c1917' : '#f8fafc';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(text, x, y - 6.5);
            ctx.restore();
        }

        let peerAnim = 0;

        function drawGame() {
            ctx.imageSmoothingEnabled = false;
            const w = canvas.width;
            const h = canvas.height;
            const SCALE_X = 16; // piksel per meter

            // Tata letak jalur: tiap pelari satu jalur, area lintasan di bagian bawah layar
            const runners = laneRunners();
            const n = runners.length;
            const bottomPad = Math.max(16, h * 0.04);
            const trackAreaH = Math.min(h * 0.46, Math.max(110, n * 74));
            const laneH = trackAreaH / n;
            const trackTop = h - bottomPad - trackAreaH;
            const spriteScale = Math.min(1, (laneH * 0.95) / 72);

            // 1. Langit
            const skyGrad = ctx.createLinearGradient(0, 0, 0, trackTop);
            skyGrad.addColorStop(0, '#0f172a');
            skyGrad.addColorStop(0.6, '#1e293b');
            skyGrad.addColorStop(1, '#334155');
            ctx.fillStyle = skyGrad;
            ctx.fillRect(0, 0, w, trackTop);

            // 2. Lapangan rumput & pepohonan (parallax)
            const grassY = trackTop - 70;
            ctx.fillStyle = '#166534';
            ctx.fillRect(0, grassY, w, 70);
            const grassImg = IMAGES.grass;
            if (grassImg && grassImg.complete && grassImg.naturalWidth > 0) {
                const tileW = 32;
                const offsetG = Math.floor((state.dist * 4) % tileW);
                for (let x = -tileW; x < w + tileW; x += tileW) ctx.drawImage(grassImg, x - offsetG, grassY, tileW, tileW);
            }
            for (let i = 0; i < 15; i++) {
                const screenX = Math.floor(i * 220 - (state.dist * 6) % (15 * 220));
                if (screenX < -100 || screenX > w + 100) continue;
                if (i % 3 === 0 && IMAGES.tree.complete) ctx.drawImage(IMAGES.tree, screenX, grassY - 55, 64, 64);
                else if (i % 3 === 1 && IMAGES.pine.complete) ctx.drawImage(IMAGES.pine, screenX, grassY - 60, 48, 64);
                else if (IMAGES.bench.complete) ctx.drawImage(IMAGES.bench, screenX, grassY + 10, 48, 24);
                if (i % 2 === 0 && IMAGES.lamp.complete) ctx.drawImage(IMAGES.lamp, screenX + 110, grassY - 20, 24, 48);
            }

            // 3. Lintasan tartan: satu jalur per pelari
            const camX = (dist) => Math.floor(state.player.x + (dist - state.dist) * SCALE_X);
            ctx.fillStyle = '#7f1d1d';
            ctx.fillRect(0, trackTop, w, h - trackTop);
            const trackImg = IMAGES.track;
            runners.forEach((r, i) => {
                const top = trackTop + i * laneH;
                ctx.fillStyle = r.isMe ? '#b91c1c' : (i % 2 ? '#991b1b' : '#8f1a1a');
                ctx.fillRect(0, top, w, laneH);
                if (trackImg && trackImg.complete && trackImg.naturalWidth > 0) {
                    const tW = 48;
                    const offsetT = Math.floor((state.dist * SCALE_X) % tW);
                    ctx.globalAlpha = 0.55;
                    for (let x = -tW; x < w + tW; x += tW) ctx.drawImage(trackImg, x - offsetT, top, tW, laneH);
                    ctx.globalAlpha = 1;
                }
                if (r.isMe) {   // sorot jalur sendiri
                    ctx.fillStyle = 'rgba(251, 191, 36, 0.12)';
                    ctx.fillRect(0, top, w, laneH);
                }
            });
            // Garis putih antarjalur
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 3;
            for (let i = 0; i <= n; i++) {
                const y = Math.round(trackTop + i * laneH);
                ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(w, y); ctx.stroke();
            }

            // Garis pos kuis (melintang semua jalur) & garis finis
            state.stations.forEach((st) => {
                const gx = camX(st.dist);
                if (gx < -60 || gx > w + 60) return;
                ctx.save();
                ctx.setLineDash([6, 6]);
                ctx.strokeStyle = st.solved ? 'rgba(16,185,129,0.9)' : 'rgba(245,158,11,0.9)';
                ctx.lineWidth = 3;
                ctx.beginPath(); ctx.moveTo(gx, trackTop); ctx.lineTo(gx, trackTop + trackAreaH); ctx.stroke();
                ctx.restore();
                ctx.fillStyle = st.solved ? 'rgba(16, 185, 129, 0.95)' : 'rgba(245, 158, 11, 0.95)';
                ctx.fillRect(gx - 32, trackTop - 22, 64, 18);
                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 11px Plus Jakarta Sans';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'alphabetic';
                ctx.fillText(`POS #${st.index + 1}`, gx, trackTop - 9);
            });
            const finishX = camX(TOTAL_DISTANCE);
            if (finishX > -60 && finishX < w + 60) {
                for (let y = trackTop; y < trackTop + trackAreaH; y += 12) {
                    ctx.fillStyle = ((y - trackTop) / 12) % 2 ? '#ffffff' : '#0f172a';
                    ctx.fillRect(finishX - 6, y, 6, 12);
                    ctx.fillStyle = ((y - trackTop) / 12) % 2 ? '#0f172a' : '#ffffff';
                    ctx.fillRect(finishX, y, 6, 12);
                }
            }

            // 4. Rintangan gawang di setiap jalur (jalur sendiri: rintangan yang ditabrak tampak roboh)
            const hurdleImg = IMAGES.hurdle;
            runners.forEach((r, i) => {
                const base = trackTop + (i + 1) * laneH - laneH * 0.18;
                state.obstacles.forEach((obs) => {
                    const ox = camX(obs.dist);
                    if (ox < -60 || ox > w + 60) return;
                    const hw = 48 * spriteScale, hh = 24 * spriteScale;
                    ctx.save();
                    if (r.isMe && obs.hit) {
                        ctx.translate(ox, base); ctx.rotate(0.35); ctx.translate(-ox, -base);
                        ctx.globalAlpha = 0.55;
                    } else if (!r.isMe) {
                        ctx.globalAlpha = 0.85;
                    }
                    if (hurdleImg && hurdleImg.complete && hurdleImg.naturalWidth > 0) ctx.drawImage(hurdleImg, ox - hw / 2, base - hh, hw, hh);
                    else { ctx.fillStyle = '#f59e0b'; ctx.fillRect(ox - hw / 2, base - hh, hw, 6); }
                    ctx.restore();
                });
            });

            // 5. Pelari
            peerAnim += 0.016;
            runners.forEach((r, i) => {
                const base = trackTop + (i + 1) * laneH - laneH * 0.12;
                const nameY = base - 72 * spriteScale - 4;
                if (r.isMe) {
                    const px = state.player.x;
                    const py = base + state.player.y * spriteScale;
                    if (IMAGES.shadow.complete) {
                        const sh = Math.max(0.4, 1 - Math.abs(state.player.y) / 80);
                        ctx.drawImage(IMAGES.shadow, px - 24 * sh * spriteScale, base - 6, 48 * sh * spriteScale, 14 * sh * spriteScale);
                    }
                    if (state.turboTimer > 0) {
                        drawRunnerSprite(px - 25, py, spriteScale, state.player.frame, 0.35);
                        drawRunnerSprite(px - 50, py, spriteScale, state.player.frame, 0.2);
                    }
                    drawRunnerSprite(px, py, spriteScale, state.player.isGrounded ? state.player.frame : 1, 1);
                    drawNameTag(n > 1 ? 'Kamu' : PLAYER_NAME, px, nameY + state.player.y * spriteScale, true);
                    if (state.turboTimer > 0) {
                        ctx.fillStyle = '#f59e0b';
                        ctx.font = 'bold 12px Plus Jakarta Sans';
                        ctx.textAlign = 'center';
                        ctx.fillText('🔥 NITRO!', px, nameY - 18);
                    }
                    state.floatingTexts.forEach((ft) => {
                        ctx.save();
                        ctx.globalAlpha = Math.max(0, ft.alpha);
                        ctx.fillStyle = ft.color;
                        ctx.font = 'bold 12px Plus Jakarta Sans';
                        ctx.textAlign = 'center';
                        ctx.shadowColor = 'rgba(0,0,0,0.85)';
                        ctx.shadowBlur = 4;
                        ctx.fillText(ft.text, px, nameY - 20 + ft.offsetY);
                        ctx.restore();
                    });
                    return;
                }
                const px = camX(r.shownDist);
                const moving = !(r.stopped || r.finished || state.waitingStart);
                const frame = moving ? Math.floor(peerAnim * 10 + i) % 4 : 0;
                const offline = Date.now() - (r.seen || 0) > 15000;
                const label = `${r.name}${r.finished ? ' 🏁' : (r.stopped ? ' 📝' : '')}`;
                if (px < 10 || px > w - 10) {
                    // Pelari di luar layar: penanda di tepi jalur
                    const gap = Math.round(r.shownDist - state.dist);
                    const txt = px < 10 ? `◀ ${r.name} ${gap}m` : `${r.name} +${gap}m ▶`;
                    ctx.save();
                    ctx.font = 'bold 11px Plus Jakarta Sans';
                    const tw = ctx.measureText(txt).width + 14;
                    const tx = px < 10 ? 8 : w - 8 - tw;
                    ctx.fillStyle = 'rgba(15, 23, 42, 0.85)';
                    ctx.beginPath(); ctx.roundRect(tx, base - laneH * 0.5 - 9, tw, 18, 9); ctx.fill();
                    ctx.fillStyle = '#f8fafc';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(txt, tx + 7, base - laneH * 0.5);
                    ctx.restore();
                    return;
                }
                drawRunnerSprite(px, base, spriteScale, frame, offline ? 0.35 : 0.95);
                drawNameTag(label, px, nameY, false);
            });

            // 6. Pos kuis milik sendiri (kios) di samping jalur sendiri
            const myLane = runners.findIndex((r) => r.isMe);
            const myBase = trackTop + (myLane + 1) * laneH;
            state.stations.forEach((st) => {
                const gx = camX(st.dist);
                if (gx < -80 || gx > w + 80) return;
                const kImg = st.solved ? IMAGES.gateDone : IMAGES.gateActive;
                if (kImg && kImg.complete && kImg.naturalWidth > 0) {
                    const kw = 40 * spriteScale + 16, kh = 48 * spriteScale + 20;
                    ctx.drawImage(kImg, gx + 6, myBase - kh - laneH * 0.1, kw, kh);
                }
            });
        }

        /* ================= Interaksi Pos Soal Kuis ================= */
        let currentStation = null;
        let quizTimerInterval = null;
        let quizTimeRemaining = 20;

        function openQuizStation(st) {
            state.isPaused = true;
            currentStation = st;
            quizTimeRemaining = 20;

            const q = GAME_QUESTIONS[st.index];
            document.getElementById('modalPosBadge').textContent = `GERBANG KUIS #${st.index + 1}`;
            document.getElementById('modalQuestionText').textContent = q.pertanyaan;
            document.getElementById('modalTimerText').textContent = quizTimeRemaining;

            const feedbackBox = document.getElementById('modalFeedbackBox');
            const continueBtn = document.getElementById('modalContinueBtn');
            feedbackBox.classList.add('hidden');
            continueBtn.classList.add('hidden');

            const optionsList = document.getElementById('modalOptionsList');
            optionsList.innerHTML = '';
            const letters = ['A', 'B', 'C', 'D'];

            q.pilihan.forEach((opt, idx) => {
                const btn = document.createElement('button');
                btn.className = 'quiz-opt-btn w-full p-3.5 rounded-2xl bg-slate-800/90 hover:bg-blue-600/30 border-2 border-slate-700 hover:border-blue-400 text-left text-xs sm:text-sm font-bold flex items-center gap-3 transition text-white';
                btn.dataset.text = opt.teks;
                btn.innerHTML = `
                    <span class="w-7 h-7 rounded-lg bg-white/10 text-amber-300 font-black flex items-center justify-center shrink-0">${letters[idx]}</span>
                    <span class="flex-1">${escapeHtml(opt.teks)}</span>
                `;
                btn.onclick = () => submitQuizAnswer(opt, btn, q, idx);
                optionsList.appendChild(btn);
            });

            document.getElementById('quizModal').classList.remove('hidden');
            document.getElementById('quizModal').classList.add('flex');

            clearInterval(quizTimerInterval);
            quizTimerInterval = setInterval(() => {
                quizTimeRemaining--;
                document.getElementById('modalTimerText').textContent = quizTimeRemaining;
                if (quizTimeRemaining <= 0) {
                    clearInterval(quizTimerInterval);
                    handleAnswerTimeout(q);
                }
            }, 1000);
        }

        function syncTaskToServer(questionIdx, chosenIdx) {
            window.GameAnswers.submit(questionIdx, chosenIdx >= 0 ? chosenIdx : null);
        }

        function submitQuizAnswer(selectedOpt, btnEl, q, chosenIdx = 0) {
            clearInterval(quizTimerInterval);
            const isCorrect = !!selectedOpt.benar;
            if (currentStation) {
                syncTaskToServer(currentStation.index, chosenIdx);
            }
            handleEvaluationResult(isCorrect, btnEl, q);
        }

        function handleAnswerTimeout(q) {
            // Waktu habis -> lolosin tanpa nilai (+0 poin)
            if (currentStation) {
                syncTaskToServer(currentStation.index, -1);
            }
            handleEvaluationResult(false, null, q, true);
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
        }

        function handleEvaluationResult(isCorrect, btnEl, q, isTimeout = false) {
            document.querySelectorAll('.quiz-opt-btn').forEach(b => b.disabled = true);

            const feedbackBox = document.getElementById('modalFeedbackBox');
            const feedbackTitle = document.getElementById('modalFeedbackTitle');
            const feedbackText = document.getElementById('modalFeedbackText');
            const continueBtn = document.getElementById('modalContinueBtn');

            state.solvedCount++;
            currentStation.solved = true;

            // Catat jawaban untuk review lengkap di garis finish
            const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
            const chosenText = btnEl ? (btnEl.dataset.text || 'Opsi Terpilih') : '(Waktu Habis)';
            state.answersHistory.push({
                nomor: state.solvedCount,
                pertanyaan: q.pertanyaan,
                jawabanKamu: chosenText,
                kunciBenar: correctOpt.teks,
                isCorrect: isCorrect,
                pembahasan: q.pembahasan || 'Pembahasan materi terkait konsep soal ini.'
            });

            if (btnEl) {
                btnEl.classList.remove('bg-slate-800/90', 'border-slate-700');
                btnEl.classList.add('bg-sky-600/40', 'border-sky-400', 'text-white');
            }

            if (isCorrect) {
                sound.correct();
                state.score += 100;
                state.correctCount++;
                state.turboTimer = 3.0; // 3 detik Nitro sprint!
                addFloatingText('🔥 NITRO SPRINT AKTIF!', '#f59e0b');

                feedbackBox.className = 'p-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex flex-col gap-1 border bg-sky-500/15 border-sky-400/40 text-sky-200';
                feedbackTitle.innerHTML = '<span>🔥 JAWABAN TERSIMPAN! (+100 POIN)</span>';
                feedbackText.textContent = 'Mode Nitro Sprint diaktifkan! Kunci & pembahasan lengkap dapat dilihat di garis finish.';
            } else {
                sound.wrong();
                // ATURAN: Lolosin tanpa nilai (+0 poin)
                feedbackBox.className = 'p-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex flex-col gap-1 border bg-slate-800/80 border-slate-700 text-slate-300';
                feedbackTitle.innerHTML = isTimeout 
                    ? '<span>⏱️ WAKTU HABIS (0 Poin)</span>' 
                    : '<span>✓ JAWABAN TERSIMPAN (0 Poin)</span>';
                feedbackText.textContent = 'Sprint berlanjut ke pos berikutnya. Kunci & pembahasan lengkap dapat kamu tinjau di garis finish.';
            }

            feedbackBox.classList.remove('hidden');
            continueBtn.classList.remove('hidden');

            continueBtn.onclick = () => {
                document.getElementById('quizModal').classList.remove('flex');
                document.getElementById('quizModal').classList.add('hidden');
                state.isPaused = false;
            };
        }

        function triggerFinish() {
            state.isFinished = true;
            state.finishMs = Math.max(0, serverNow() - RACE_START_AT);
            sound.correct();
            // Beri tahu pelari lain seketika (tidak menunggu siklus 0,5 detik).
            if (raceChannel) {
                try { raceChannel.whisper('runner', { id: MY_ID, name: PLAYER_NAME, dist: TOTAL_DISTANCE, correct: state.correctCount, finished: true, finishMs: state.finishMs, stopped: false }); } catch (e) {}
            }

            const accuracy = Math.round((state.correctCount / STATIONS_COUNT) * 100);

            document.getElementById('victoryScore').textContent = `${state.score} Pts`;
            document.getElementById('victoryAccuracy').textContent = `${accuracy}%`;
            document.getElementById('victoryTime').textContent = fmtTime(state.finishMs);
            renderRanking();
            setInterval(renderRanking, 1000);

            // Render Review & Pembahasan Jawaban Lengkap di Garis Finish
            const reviewList = document.getElementById('victoryReviewList');
            const reviewCount = document.getElementById('victoryReviewCount');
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

        /** Klasemen arena di layar finis (diperbarui tiap detik selama teman masih berlari). */
        function renderRanking() {
            const box = document.getElementById('victoryRanking');
            if (!box) return;
            box.innerHTML = standings().map((r, i) => {
                const medal = ['🥇', '🥈', '🥉'][i] || `${i + 1}.`;
                const status = r.finished ? fmtTime(r.finishMs) : 'masih berlari';
                return `<li class="flex items-center gap-2 px-3 py-2 rounded-xl border ${r.isMe ? 'bg-amber-400/15 border-amber-300/60' : 'bg-white/5 border-white/10'}">
                    <span class="w-7 shrink-0 text-center font-black">${medal}</span>
                    <span class="flex-1 min-w-0 truncate font-bold ${r.isMe ? 'text-amber-200' : 'text-white'}">${escapeHtml(r.isMe ? 'Kamu' : r.name)}</span>
                    <span class="shrink-0 font-black text-emerald-300">${r.correct} benar</span>
                    <span class="w-[5.5rem] shrink-0 text-right font-mono ${r.finished ? 'text-teal-200' : 'text-slate-400 italic'}">${status}</span>
                </li>`;
            }).join('');
        }

        async function resumeFromServer() {
            const mine = await window.GameAnswers.mine();
            mine.slice().sort((a, b) => a.question_index - b.question_index).forEach((a) => {
                const st = state.stations[a.question_index];
                const q = GAME_QUESTIONS[a.question_index];
                if (!st || !q) return;
                st.passed = true;
                st.solved = true;
                state.solvedCount++;
                if (a.is_correct) { state.correctCount++; state.score += 100; }
                const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
                state.answersHistory.push({
                    nomor: state.solvedCount,
                    pertanyaan: q.pertanyaan,
                    jawabanKamu: a.answer_index === null ? '(Waktu Habis)' : ((q.pilihan[a.answer_index] || {}).teks || '-'),
                    kunciBenar: correctOpt.teks,
                    isCorrect: !!a.is_correct,
                    pembahasan: q.pembahasan
                });
                state.dist = Math.max(state.dist, st.dist + 1);
            });
            state.obstacles.forEach(obs => { if (obs.dist < state.dist) obs.cleared = true; });
        }

        // Start Loop (setelah progres dari server dimuat)
        // Waktu mulai diatur oleh aba-aba (updateCountdown), bukan saat halaman dibuka.
        resumeFromServer().finally(() => {
            connectRace();
            requestAnimationFrame(gameLoop);
        });
    </script>
    @include('game.partials.peek-client')
    @include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost])
@include('partials.student-presence')
</body>
</html>
