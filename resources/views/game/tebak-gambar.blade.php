@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Tebak Gambar RPG';
    $pName = $playerName ?? (auth()->user()->name ?? 'Pemain Siswa');
    $isHost = (isset($room) && auth()->check() && (auth()->id() === ($room->teacher_id ?? $room->user_id ?? 0))) || (auth()->check() && (auth()->user()->role ?? '') === 'guru') || request('host') === '1';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🗺️ {{ $roomTitle }} - Tebak Gambar RPG | SMP Quiz</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800;900&family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    @include('partials.broadcasting-config')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/guess-pic.css') }}">

    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            margin: 0;
            padding: 0;
            background: #090d16;
            color: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
            user-select: none;
            overflow-x: hidden;
            min-height: 100vh;
        }
        .font-fun { font-family: 'Fredoka', cursive, sans-serif; }
        .hud-glass {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        /* Custom styling override inside .gp for seamless SMP Quiz dark aesthetic */
        .gp {
            --primary: #10b981;
            --surface: #0f172a;
            --text: #f8fafc;
            --muted: #94a3b8;
            --danger: #ef4444;
            --success: #10b981;
            background: #0f172a;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.6);
        }
        .gp-wrap {
            background: #020617;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .gp-metric {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.06);
            color: #f8fafc;
        }
        .gp-metric-label {
            color: #94a3b8;
        }
        .gp-metric-val {
            color: #38bdf8;
        }
        .gp-card {
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .gp-say, .gp-pinfo {
            color: #cbd5e1;
        }
        .gp-row input {
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid #334155;
        }
        .gp-row input:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
        }
        .gp-row button {
            background: #10b981;
            color: #ffffff;
            border: none;
            font-weight: 700;
        }
        .gp-row button:hover:not(:disabled) {
            background: #059669;
        }
        .gp-leave {
            background: #334155;
            color: #cbd5e1;
            border: 1px solid #475569;
        }
        .gp-dir {
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid #334155;
        }
        .gp-dir:active {
            background: #10b981;
            color: #ffffff;
        }
        .gp-quest {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            padding: 8px 12px;
            margin-top: 8px;
            font-size: 0.8rem;
            color: #cbd5e1;
        }
        .gp-area {
            background: rgba(15, 23, 42, 0.9);
            color: #38bdf8;
            font-weight: 800;
        }
    </style>
</head>
<body class="flex flex-col min-h-screen">
    @if(!empty($isHost))
        <style>
            #hostGameHudBar {
                top: 66px !important;
            }
        </style>
        @include('game.partials.host-game-controls')
    @endif

    <!-- Top HUD Bar -->
    <header class="hud-glass sticky top-0 z-40 px-3 sm:px-6 py-2.5 flex items-center justify-between border-b border-white/10 shadow-lg">
        <div class="flex items-center gap-2 sm:gap-3">
            @include('game.partials.game-back-button', ['inlineHud' => true])

            <div class="flex flex-col">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/20 text-emerald-400 font-mono text-[11px] font-extrabold border border-emerald-500/30">
                        PIN: {{ $roomCode }}
                    </span>
                    <span class="text-xs sm:text-sm font-extrabold text-white truncate max-w-[150px] sm:max-w-[280px]">
                        {{ $roomTitle }}
                    </span>
                </div>
                <div class="text-[10px] text-slate-400 font-semibold flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Tebak Gambar RPG (Dunia 2D Multi-Area)</span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <!-- Audio Toggle -->
            <button id="btnAudioToggle" type="button" class="px-2.5 py-1 rounded-xl hud-glass text-slate-300 hover:text-white text-xs font-bold transition-all flex items-center gap-1" title="Bisu / Nyalakan Suara">
                <i id="audioIcon" class="bi bi-volume-up-fill text-emerald-400"></i>
                <span class="hidden sm:inline text-[11px]">SFX</span>
            </button>

            <!-- Player Badge -->
            <div class="hud-glass px-2.5 py-1 rounded-xl flex items-center gap-1.5 border border-white/10">
                <i class="bi bi-person-fill text-amber-400 text-xs"></i>
                <span class="text-xs font-bold text-white max-w-[100px] sm:max-w-[140px] truncate">{{ $pName }}</span>
            </div>

            <!-- Panduan Button -->
            <button type="button" onclick="document.getElementById('instructionsModal').classList.toggle('hidden')" class="px-2.5 py-1 rounded-xl hud-glass text-slate-300 hover:text-white text-xs font-bold transition-all flex items-center gap-1">
                <i class="bi bi-question-circle text-sky-400"></i>
                <span class="hidden sm:inline text-[11px]">Bantuan</span>
            </button>
        </div>
    </header>

    <!-- Main Game Section -->
    <main class="flex-1 flex flex-col items-center justify-start p-2 sm:p-4 max-w-4xl w-full mx-auto space-y-3">
        <!-- Notification Banner / Hint -->
        <div class="w-full hud-glass rounded-2xl p-2.5 px-4 text-xs flex items-center justify-between text-slate-300 border border-white/10 shadow-sm">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span>Gunakan <strong>Panah / WASD</strong> atau <strong>D-Pad</strong> untuk bergerak. Dekati NPC bertanda <strong>!</strong> untuk menebak gambar!</span>
            </div>
            <div class="text-[11px] font-mono text-emerald-400 font-bold hidden sm:block">
                Max 100 Poin
            </div>
        </div>

        <!-- The GuessPic Game Container -->
        <div class="w-full flex justify-center">
            <div id="guess-pic" class="w-full max-w-[720px]"></div>
        </div>

        <!-- Exploration & Area Guides Card -->
        <div class="w-full max-w-[720px] hud-glass rounded-2xl p-3.5 sm:p-4 text-xs text-slate-300 space-y-2 border border-white/10">
            <div class="flex items-center justify-between font-bold text-slate-200 border-b border-white/10 pb-2">
                <span class="flex items-center gap-1.5 text-emerald-400">
                    <i class="bi bi-compass-fill"></i>
                    Petunjuk Peta & Portal Dunia
                </span>
                <span class="text-[11px] text-slate-400 font-normal">5 Area Eksplorasi Terhubung</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-1 text-[11px]">
                <div class="bg-slate-800/60 p-2 rounded-xl border border-white/5">
                    <div class="font-extrabold text-amber-300">🏡 Desa</div>
                    <div class="text-[10px] text-slate-400">Area awal & alun-alun</div>
                </div>
                <div class="bg-slate-800/60 p-2 rounded-xl border border-white/5">
                    <div class="font-extrabold text-emerald-300">🌲 Hutan</div>
                    <div class="text-[10px] text-slate-400">Gerbang utara desa</div>
                </div>
                <div class="bg-slate-800/60 p-2 rounded-xl border border-white/5">
                    <div class="font-extrabold text-sky-300">🏖️ Pantai</div>
                    <div class="text-[10px] text-slate-400">Jalan timur & jembatan</div>
                </div>
                <div class="bg-slate-800/60 p-2 rounded-xl border border-white/5">
                    <div class="font-extrabold text-purple-300">🏫 Rumah Guru</div>
                    <div class="text-[10px] text-slate-400">Pintu kayu di desa</div>
                </div>
                <div class="bg-slate-800/60 p-2 rounded-xl border border-white/5 col-span-2 sm:col-span-1">
                    <div class="font-extrabold text-rose-300">🛒 Toko</div>
                    <div class="text-[10px] text-slate-400">Bangunan toko desa</div>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Panduan Cara Bermain -->
    <div id="instructionsModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="hud-glass bg-slate-900 border border-white/20 rounded-3xl max-w-md w-full p-6 text-slate-200 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between border-b border-white/10 pb-3">
                <h3 class="font-fun text-lg font-bold text-white flex items-center gap-2">
                    <i class="bi bi-controller text-emerald-400"></i>
                    Cara Bermain Tebak Gambar RPG
                </h3>
                <button type="button" onclick="document.getElementById('instructionsModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-lg">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="space-y-3 text-xs leading-relaxed text-slate-300">
                <div class="flex items-start gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 font-bold flex items-center justify-center shrink-0">1</span>
                    <p><strong>Jelajahi Peta:</strong> Kendalikan karaktermu dengan tombol panah keyboard, WASD, atau sentuh D-Pad di layar HP.</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 font-bold flex items-center justify-center shrink-0">2</span>
                    <p><strong>Masuk & Pindah Area:</strong> Masuki rumah guru atau toko melalui pintu (`D`), atau masuki hutan dan pantai melalui gerbang jalan.</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 font-bold flex items-center justify-center shrink-0">3</span>
                    <p><strong>Tebak Gambar Tertutup:</strong> Tabrak NPC bertanda seru `!` untuk membuka tebakan. Gambar tertutup 40 kotak dan terbuka acak 1 kotak per detik.</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 font-bold flex items-center justify-center shrink-0">4</span>
                    <p><strong>Poin Kecepatan:</strong> Poin awal adalah 100 poin, berkurang 2 poin per kotak yang terbuka. Tebak secepat mungkin sebelum lawan mendahuluimu!</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-rose-500/20 text-rose-400 font-bold flex items-center justify-center shrink-0">!</span>
                    <p><strong>Penalti Salah:</strong> Jika tebakanmu salah, kamu terkunci selama 3 detik sebelum dapat menebak lagi.</p>
                </div>
            </div>
            <div class="pt-2">
                <button type="button" onclick="document.getElementById('instructionsModal').classList.add('hidden')" class="w-full py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-extrabold text-xs rounded-xl transition-all shadow-md">
                    Mengerti, Siap Menjelajah!
                </button>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/guess-pic.js') }}"></script>
    <script>
        (function () {
            'use strict';

            const roomCode = @json($roomCode);
            let sfxEnabled = true;

            // Audio Synthesis (Web Audio API - No external mp3 files needed)
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            let audioCtx = null;
            function initAudio() {
                if (!audioCtx) audioCtx = new AudioContext();
                if (audioCtx.state === 'suspended') audioCtx.resume();
            }

            function playSynth(freq, type, duration, delay = 0) {
                if (!sfxEnabled) return;
                try {
                    initAudio();
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = type;
                    osc.frequency.setValueAtTime(freq, audioCtx.currentTime + delay);
                    gain.gain.setValueAtTime(0.15, audioCtx.currentTime + delay);
                    gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + delay + duration);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(audioCtx.currentTime + delay);
                    osc.stop(audioCtx.currentTime + delay + duration);
                } catch (e) {}
            }

            function sfxSuccess() {
                playSynth(523.25, 'triangle', 0.12, 0);       // C5
                playSynth(659.25, 'triangle', 0.12, 0.1);     // E5
                playSynth(783.99, 'triangle', 0.25, 0.2);     // G5
                playSynth(1046.50, 'sine', 0.4, 0.3);         // C6
            }

            function sfxWrong() {
                playSynth(220, 'sawtooth', 0.15, 0);
                playSynth(180, 'sawtooth', 0.25, 0.12);
            }

            function sfxStep() {
                playSynth(300, 'sine', 0.04, 0);
            }

            document.getElementById('btnAudioToggle')?.addEventListener('click', function () {
                sfxEnabled = !sfxEnabled;
                const icon = document.getElementById('audioIcon');
                if (sfxEnabled) {
                    icon.className = 'bi bi-volume-up-fill text-emerald-400';
                    playSynth(600, 'sine', 0.08);
                } else {
                    icon.className = 'bi bi-volume-mute-fill text-slate-500';
                }
            });

            // Initialize GuessPic client
            const guessPicRoot = document.getElementById('guess-pic');
            const guessPic = new GuessPic({
                root: guessPicRoot,
                csrf: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token()),
                urls: {
                    state: @json(route('game.tebak_gambar.state', $roomCode)),
                    move:  @json(route('game.tebak_gambar.move',  $roomCode)),
                    guess: @json(route('game.tebak_gambar.guess', $roomCode)),
                    leave: @json(route('game.tebak_gambar.leave', $roomCode)),
                    tile:  @json(url("game/{$roomCode}/tebak-gambar/tile")),
                },
            });

            guessPic.start();

            // Patch GuessPic submit & finish with SFX & Confetti
            const origSubmit = guessPic._submit;
            guessPic._submit = function () {
                initAudio();
                const o = this.overlay;
                const prevResult = o.result;
                origSubmit.apply(this, arguments);

                // Observe result change
                const checkInterval = setInterval(function () {
                    if (o.result && !prevResult) {
                        clearInterval(checkInterval);
                        sfxSuccess();
                        if (typeof confetti === 'function') {
                            confetti({ particleCount: 70, spread: 60, origin: { y: 0.6 } });
                        }
                    } else if (o.lockUntil && o.lockUntil > Date.now()) {
                        clearInterval(checkInterval);
                        sfxWrong();
                    }
                }, 100);
                setTimeout(function () { clearInterval(checkInterval); }, 2500);
            };

            // Real-time Echo WebSockets synchronization (Laravel Reverb)
            if (window.Echo && roomCode !== 'DEMO99') {
                window.Echo.channel(`game.${roomCode}`)
                    .listen('.QuizControlEvent', function (e) {
                        if (e.action === 'tebak_gambar_move' || e.action === 'tebak_gambar_guess') {
                            guessPic.refresh();
                        }
                    });
            }
        })();
    </script>
</body>
</html>
