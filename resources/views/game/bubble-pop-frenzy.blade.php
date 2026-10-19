<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🫧 Bubble Pop Frenzy - {{ $room->title ?? $room->quiz_title ?? 'Kuis Edukasi SMP' }} | SMP Quiz</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800;900&family=JetBrains+Mono:wght@700;800&display=swap" rel="stylesheet">

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Canvas Confetti CDN -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    <!-- Tailwind CSS (Support CDN Fallback) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        brand: {
                            emerald: '#047857',
                            emeraldHover: '#065F46',
                            yellow: '#EAB308',
                            yellowHover: '#CA8A04',
                            dark: '#0F172A',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            background-color: #0b0f19;
            touch-action: manipulation;
        }

        .pulse-timer {
            animation: pulse-border 1.5s infinite;
        }

        @keyframes pulse-border {
            0%, 100% { border-color: rgba(168, 85, 247, 0.4); box-shadow: 0 0 0 0 rgba(168, 85, 247, 0.3); }
            50% { border-color: rgba(168, 85, 247, 1); box-shadow: 0 0 15px 3px rgba(168, 85, 247, 0.4); }
        }

        .modal-enter {
            animation: modalFadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: scale(0.95) translateY(10px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }
    </style>
</head>
<body class="bg-slate-950 font-sans text-white antialiased overflow-hidden select-none h-screen w-screen flex flex-col">

    <!-- 1. TOP HUD / BAR NAVIGASI -->
    <header class="relative z-30 flex-none h-14 bg-slate-900/95 border-b border-purple-900/50 backdrop-blur-md px-3 sm:px-6 flex items-center justify-between shadow-lg">
        <!-- Sisi Kiri: Info Game & Room -->
        <div class="flex items-center gap-2 sm:gap-4 min-w-0">
            <a href="{{ Auth::check() ? route('games.index') : url('/') }}" id="btnExitGame" class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-bold transition-all border border-slate-700/60 active:scale-95" title="{{ Auth::check() ? 'Kembali ke Katalog Game' : 'Keluar ke Beranda' }}" onclick="return confirm('Apakah Anda yakin ingin keluar dari permainan?');">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span class="hidden sm:inline">{{ Auth::check() ? 'Katalog Game' : 'Keluar' }}</span>
            </a>

            <div class="flex items-center gap-2 min-w-0">
                <span class="text-xl sm:text-2xl">🫧</span>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h1 class="text-xs sm:text-sm font-black text-purple-400 tracking-tight truncate">
                            Bubble Pop Frenzy
                        </h1>
                        <span class="hidden md:inline-flex px-2 py-0.5 rounded-md bg-purple-500/20 text-purple-300 border border-purple-500/30 font-mono text-[10px] font-extrabold uppercase">
                            PIN: {{ $room->code ?? $room->room_code ?? 'DEMO' }}
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-xs text-slate-400 truncate hidden sm:block">
                        {{ $room->title ?? $room->quiz_title ?? 'Kuis Pembelajaran SMP' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Sisi Tengah: COUNTDOWN TIMER INTERVAL KUIS -->
        <div class="flex items-center gap-2">
            <div id="intervalTimerBox" class="flex items-center gap-2 px-3 py-1.5 rounded-2xl bg-slate-800/90 border border-purple-900/60 text-xs shadow-inner transition-all">
                <i data-lucide="timer" class="w-4 h-4 text-purple-400 animate-spin" style="animation-duration: 6s;"></i>
                <span class="text-[11px] text-slate-400 font-semibold hidden md:inline">Kuis Berikutnya:</span>
                <span id="countdownDisplay" class="font-mono font-black text-purple-300 text-xs sm:text-sm tracking-wider">60s</span>
            </div>

            <!-- Tombol Buka Kuis Langsung -->
            <button type="button" id="btnTriggerQuizNow" class="hidden sm:inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-purple-500 hover:bg-purple-400 text-slate-950 text-xs font-black transition-all shadow-md active:scale-95 cursor-pointer" title="Jawab Soal Kuis Sekarang Tanpa Menunggu Timer">
                <i data-lucide="zap" class="w-3.5 h-3.5"></i>
                <span>Jawab Kuis</span>
            </button>
        </div>

        <!-- Sisi Kanan: Skor, Progres Soal & Aksi -->
        <div class="flex items-center gap-2 sm:gap-3">
            <!-- Poin Akumulasi -->
            <div class="flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl bg-emerald-950/80 border border-emerald-500/40 text-emerald-400 font-mono text-xs font-black shadow-xs">
                <span>⭐</span>
                <span id="scoreDisplay">0</span>
                <span class="text-[10px] text-emerald-500/80 font-sans hidden sm:inline">PTS</span>
            </div>

            <!-- Tracker Soal Terjawab -->
            <div class="hidden lg:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800/80 border border-slate-700/80 text-xs font-bold text-slate-300">
                <i data-lucide="check-circle" class="w-3.5 h-3.5 text-brand-emerald"></i>
                <span>Soal:</span>
                <span id="solvedCountDisplay" class="text-white font-mono">0</span>
                <span class="text-slate-500">/</span>
                <span id="totalQuestionsDisplay" class="text-slate-400 font-mono">{{ count($questions ?? []) }}</span>
            </div>

            <!-- Tombol Suara SFX -->
            <button type="button" id="btnToggleSound" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700/60 transition-all active:scale-95" aria-label="Toggle Suara" title="Aktifkan/Bisukan Suara Efek">
                <i data-lucide="volume-2" id="iconSound" class="w-4 h-4"></i>
            </button>

            <!-- Tombol Fullscreen -->
            <button type="button" id="btnToggleFullscreen" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700/60 transition-all active:scale-95 hidden sm:inline-flex" aria-label="Layar Penuh" title="Layar Penuh">
                <i data-lucide="maximize" id="iconFullscreen" class="w-4 h-4"></i>
            </button>
        </div>
    </header>

    <!-- 2. GAME IFRAME VIEWPORT CONTAINER -->
    <main class="relative flex-1 w-full h-[calc(100vh-3.5rem)] bg-slate-950 overflow-hidden">
        <!-- Loading State Skeleton -->
        <div id="gameLoadingScreen" class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-slate-950 transition-opacity duration-500">
            <div class="relative w-20 h-20 mb-6 flex items-center justify-center">
                <div class="absolute inset-0 rounded-3xl bg-purple-500/20 animate-ping"></div>
                <div class="relative w-16 h-16 rounded-2xl bg-gradient-to-tr from-purple-600 to-pink-500 flex items-center justify-center text-3xl shadow-xl shadow-purple-500/30 border border-purple-400">
                    🫧
                </div>
            </div>
            <h2 class="text-lg font-black text-white tracking-tight mb-2">Memuat Game Bubble Pop Frenzy...</h2>
            <p class="text-xs text-slate-400 max-w-sm text-center leading-relaxed px-4">
                Pecahkan semua gelembung warna-warni dan siapkan dirimu untuk kuis interval seru!
            </p>
            <div class="mt-6 w-48 h-1.5 bg-slate-800 rounded-full overflow-hidden">
                <div class="h-full bg-gradient-to-r from-purple-500 to-pink-400 w-1/2 animate-pulse rounded-full"></div>
            </div>
        </div>

        <!-- External Web Game Iframe -->
        <iframe 
            id="gameIframe"
            src="https://html5.gamedistribution.com/ba6c9736d8144de78c4b2bccb5ae558c/?gd_sdk_referrer_url=https://gamedistribution.com/games/bubble-pop-frenzy/"
            class="w-full h-full border-0 block"
            allow="autoplay; fullscreen; screen-wake-lock; gamepad"
            title="Bubble Pop Frenzy Game"
        ></iframe>

        <!-- Floating Notification / Warning before interval (5s remaining) -->
        <div id="countdownWarningBadge" class="hidden absolute top-4 left-1/2 -translate-x-1/2 z-20 px-4 py-2 rounded-2xl bg-purple-500/90 text-slate-950 font-black text-xs shadow-2xl backdrop-blur-md border border-purple-300 flex items-center gap-2 animate-bounce">
            <i data-lucide="alert-circle" class="w-4 h-4"></i>
            <span>Tantangan kuis dalam <strong id="warningSeconds">5</strong> detik! Bersiaplah!</span>
        </div>
    </main>

    <!-- 3. MODAL INTERVAL KUIS (POP-UP SOAL INTERAKTIF) -->
    <div id="quizModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-slate-950/80 backdrop-blur-md overflow-y-auto">
        <div class="relative w-full max-w-2xl bg-slate-900 border-2 border-purple-500/60 rounded-3xl shadow-2xl shadow-purple-500/20 overflow-hidden modal-enter my-auto">
            <!-- Modal Accent Top Bar -->
            <div class="h-2 bg-gradient-to-r from-purple-500 via-pink-500 to-indigo-500"></div>

            <div class="p-6 sm:p-8 space-y-6">
                <!-- Header Modal: Kategori & Nomor Soal -->
                <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                    <div class="flex items-center gap-2">
                        <span class="px-3 py-1 rounded-full bg-purple-500/20 border border-purple-500/40 text-purple-300 text-xs font-black uppercase tracking-wider flex items-center gap-1.5">
                            <i data-lucide="brain-circuit" class="w-3.5 h-3.5 text-purple-400"></i>
                            <span>Tantangan Kuis Berkala</span>
                        </span>
                        <span class="text-xs font-bold text-slate-400 hidden sm:inline">
                            &bull; {{ $playerName ?? 'Pemain Siswa' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-1 font-mono text-xs font-extrabold text-slate-300">
                        <span class="text-purple-400 text-sm">Soal #<span id="currentQuestionNum">1</span></span>
                        <span class="text-slate-600">/</span>
                        <span id="totalQuestionsModal" class="text-slate-400">{{ count($questions ?? []) }}</span>
                    </div>
                </div>

                <!-- Konten Soal -->
                <div class="space-y-4">
                    <div id="questionImageBox" class="hidden rounded-2xl overflow-hidden border border-slate-800 max-h-52 bg-black/40 flex items-center justify-center">
                        <img id="questionImage" src="" alt="Ilustrasi Soal" class="max-h-52 object-contain">
                    </div>

                    <h3 id="questionText" class="text-base sm:text-lg md:text-xl font-extrabold text-white leading-relaxed">
                        Memuat pertanyaan kuis...
                    </h3>
                </div>

                <!-- Pilihan Jawaban A, B, C, D -->
                <div id="optionsContainer" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <!-- Dynamic Options -->
                </div>

                <!-- Panel Feedback / Penjelasan Materi (Tampil Setelah Menjawab) -->
                <div id="feedbackPanel" class="hidden rounded-2xl p-4 sm:p-5 border transition-all">
                    <div class="flex items-start gap-3">
                        <div id="feedbackIconWrapper" class="p-2 rounded-xl text-xl flex-none"></div>
                        <div class="space-y-1.5 min-w-0">
                            <h4 id="feedbackTitle" class="text-sm font-black tracking-tight"></h4>
                            <p id="feedbackExplanation" class="text-xs text-slate-300 leading-relaxed"></p>
                        </div>
                    </div>

                    <!-- Tombol Lanjut Bermain -->
                    <div class="mt-5 pt-4 border-t border-slate-700/60 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400 font-semibold hidden sm:inline">
                            Interval kuis berikutnya akan dimulai kembali setelah lanjut.
                        </span>
                        <button type="button" id="btnResumeGame" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-purple-500 hover:bg-purple-400 text-slate-950 font-black text-xs sm:text-sm transition-all shadow-lg shadow-purple-500/20 active:scale-95 flex items-center justify-center gap-2">
                            <span>Lanjut Tembak Gelembung! (Kembali ke Game)</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. MODAL KEMENANGAN / SEMUA SOAL SELESAI -->
    <div id="victoryModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-slate-950/85 backdrop-blur-lg">
        <div class="relative w-full max-w-md bg-slate-900 border-2 border-emerald-500/60 rounded-3xl p-6 sm:p-8 text-center space-y-6 shadow-2xl shadow-emerald-500/20 modal-enter">
            <div class="w-20 h-20 mx-auto rounded-3xl bg-emerald-500/20 border-2 border-emerald-400/50 flex items-center justify-center text-4xl shadow-xl shadow-emerald-500/30">
                🏆
            </div>

            <div class="space-y-2">
                <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 text-xs font-black uppercase tracking-wider">
                    Semua Kuis Selesai!
                </span>
                <h3 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                    Juara Bubble Pop Frenzy!
                </h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Kamu telah menyelesaikan seluruh soal kuis di sesi ini. Kamu sekarang bebas bermain <strong class="text-purple-400">Bubble Pop Frenzy</strong> tanpa ada jeda kuis lagi!
                </p>
            </div>

            <!-- Kartu Rekap Skor -->
            <div class="p-4 rounded-2xl bg-slate-800/80 border border-slate-700/80 flex items-center justify-around">
                <div>
                    <span class="text-[11px] font-bold text-slate-400 block">Total Poin</span>
                    <span id="finalScoreDisplay" class="font-mono text-2xl font-black text-emerald-400">0</span>
                </div>
                <div class="h-8 w-px bg-slate-700"></div>
                <div>
                    <span class="text-[11px] font-bold text-slate-400 block">Soal Terjawab</span>
                    <span id="finalSolvedDisplay" class="font-mono text-2xl font-black text-purple-400">0</span>
                </div>
            </div>

            <!-- Pilihan Aksi -->
            <div class="flex flex-col gap-2.5 pt-2">
                <button type="button" id="btnContinueFreePlay" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs sm:text-sm transition-all shadow-lg shadow-emerald-600/30 active:scale-95 flex items-center justify-center gap-2">
                    <i data-lucide="play" class="w-4 h-4"></i>
                    <span>Lanjut Main Tanpa Gangguan Kuis</span>
                </button>
                <a href="{{ Auth::check() ? route('games.index') : url('/') }}" class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs transition-all border border-slate-700 active:scale-95 block text-center">
                    {{ Auth::check() ? 'Kembali ke Katalog Game' : 'Kembali ke Beranda' }}
                </a>
            </div>
        </div>
    </div>

    <!-- 5. INJECTED DATA DARI CONTROLLER -->
    <script>
        const ROOM_DATA = {
            code: "{{ $room->code ?? $room->room_code ?? 'DEMO99' }}",
            title: "{{ $room->title ?? $room->quiz_title ?? 'Bubble Pop Frenzy: Kuis Interval' }}",
            subject: "{{ $room->subject ?? 'Materi Pembelajaran SMP' }}"
        };

        const RAW_QUESTIONS = @json($questions ?? []);
        const CURRENT_PLAYER_NAME = "{{ $playerName ?? 'Pemain Siswa' }}";
        const IS_HOST = {{ !empty($isHost) ? 'true' : 'false' }};
        const INITIAL_SCORE = {{ (int) ($initialScore ?? 0) }};
        const INITIAL_SOLVED = {{ (int) ($initialSolved ?? 0) }};
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    </script>

    <!-- 6. GAME ENGINE & INTERVAL CONTROLLER -->
    <script>
        class SoundFX {
            constructor() {
                this.enabled = true;
                this.ctx = null;
            }

            initCtx() {
                if (!this.ctx) {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (AudioCtx) this.ctx = new AudioCtx();
                }
                if (this.ctx && this.ctx.state === 'suspended') {
                    this.ctx.resume();
                }
            }

            playTone(freq, type, duration, delay = 0, gainLevel = 0.15) {
                if (!this.enabled) return;
                try {
                    this.initCtx();
                    if (!this.ctx) return;

                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();

                    osc.type = type;
                    osc.frequency.setValueAtTime(freq, this.ctx.currentTime + delay);

                    gain.gain.setValueAtTime(gainLevel, this.ctx.currentTime + delay);
                    gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + delay + duration);

                    osc.connect(gain);
                    gain.connect(this.ctx.destination);

                    osc.start(this.ctx.currentTime + delay);
                    osc.stop(this.ctx.currentTime + delay + duration);
                } catch (e) {
                    console.warn('Audio tone error:', e);
                }
            }

            click() {
                this.playTone(600, 'sine', 0.05, 0, 0.1);
            }

            alarm() {
                this.playTone(554.37, 'square', 0.1, 0, 0.12); // C#5
                this.playTone(698.46, 'square', 0.15, 0.12, 0.12); // F5
            }

            correct() {
                this.playTone(523.25, 'sine', 0.1, 0, 0.2); // C5
                this.playTone(659.25, 'sine', 0.1, 0.08, 0.2); // E5
                this.playTone(783.99, 'sine', 0.25, 0.16, 0.25); // G5
            }

            wrong() {
                this.playTone(280, 'sawtooth', 0.15, 0, 0.2);
                this.playTone(220, 'sawtooth', 0.25, 0.15, 0.25);
            }

            fanfare() {
                const notes = [523.25, 659.25, 783.99, 1046.50];
                notes.forEach((freq, idx) => {
                    this.playTone(freq, 'triangle', 0.2, idx * 0.1, 0.25);
                });
            }
        }

        class BubblePopFrenzyGame {
            constructor() {
                this.sound = new SoundFX();
                this.questions = Array.isArray(RAW_QUESTIONS) && RAW_QUESTIONS.length > 0 
                    ? RAW_QUESTIONS 
                    : this.getFallbackQuestions();
                
                // Pulihkan progres kuis (baik dari database server atau localStorage siswa)
                let savedState = null;
                try {
                    const rawSaved = localStorage.getItem('smpquiz_progress_' + ROOM_DATA.code + '_' + encodeURIComponent(CURRENT_PLAYER_NAME));
                    if (rawSaved) savedState = JSON.parse(rawSaved);
                } catch (e) {}

                this.score = Math.max(INITIAL_SCORE, Number(savedState?.score) || 0);
                this.solvedCount = Math.max(INITIAL_SOLVED, Number(savedState?.solvedCount) || 0);
                this.currentQuestionIndex = Math.min(
                    this.questions.length,
                    Math.max(savedState?.currentQuestionIndex ?? this.solvedCount, this.solvedCount)
                );
                this.isAnswering = false;
                this.allCompleted = this.currentQuestionIndex >= this.questions.length;

                // Konfigurasi Interval (60 detik bermain sebelum kuis muncul)
                this.intervalSeconds = 60;
                this.remainingSeconds = this.intervalSeconds;
                this.timerInterval = null;

                this.dom = {
                    countdownDisplay: document.getElementById('countdownDisplay'),
                    scoreDisplay: document.getElementById('scoreDisplay'),
                    solvedCountDisplay: document.getElementById('solvedCountDisplay'),
                    totalQuestionsDisplay: document.getElementById('totalQuestionsDisplay'),
                    btnTriggerQuizNow: document.getElementById('btnTriggerQuizNow'),
                    btnToggleSound: document.getElementById('btnToggleSound'),
                    iconSound: document.getElementById('iconSound'),
                    btnToggleFullscreen: document.getElementById('btnToggleFullscreen'),
                    iconFullscreen: document.getElementById('iconFullscreen'),
                    gameLoadingScreen: document.getElementById('gameLoadingScreen'),
                    gameIframe: document.getElementById('gameIframe'),
                    countdownWarningBadge: document.getElementById('countdownWarningBadge'),
                    warningSeconds: document.getElementById('warningSeconds'),
                    quizModal: document.getElementById('quizModal'),
                    currentQuestionNum: document.getElementById('currentQuestionNum'),
                    totalQuestionsModal: document.getElementById('totalQuestionsModal'),
                    questionImageBox: document.getElementById('questionImageBox'),
                    questionImage: document.getElementById('questionImage'),
                    questionText: document.getElementById('questionText'),
                    optionsContainer: document.getElementById('optionsContainer'),
                    feedbackPanel: document.getElementById('feedbackPanel'),
                    feedbackIconWrapper: document.getElementById('feedbackIconWrapper'),
                    feedbackTitle: document.getElementById('feedbackTitle'),
                    feedbackExplanation: document.getElementById('feedbackExplanation'),
                    btnResumeGame: document.getElementById('btnResumeGame'),
                    victoryModal: document.getElementById('victoryModal'),
                    finalScoreDisplay: document.getElementById('finalScoreDisplay'),
                    finalSolvedDisplay: document.getElementById('finalSolvedDisplay'),
                    btnContinueFreePlay: document.getElementById('btnContinueFreePlay'),
                };

                this.init();
            }

            init() {
                this.dom.totalQuestionsDisplay.textContent = this.questions.length;
                this.dom.totalQuestionsModal.textContent = this.questions.length;
                this.dom.scoreDisplay.textContent = this.score;
                this.dom.solvedCountDisplay.textContent = this.solvedCount;

                this.setupIframeLoader();
                this.bindEvents();

                if (this.allCompleted) {
                    this.showVictoryModal();
                } else {
                    this.startIntervalTimer();
                }
            }

            saveProgress() {
                try {
                    const payload = {
                        score: this.score,
                        solvedCount: this.solvedCount,
                        currentQuestionIndex: this.currentQuestionIndex
                    };
                    localStorage.setItem('smpquiz_progress_' + ROOM_DATA.code + '_' + encodeURIComponent(CURRENT_PLAYER_NAME), JSON.stringify(payload));
                } catch (e) {}
            }

            setupIframeLoader() {
                const hideLoading = () => {
                    if (this.dom.gameLoadingScreen) {
                        this.dom.gameLoadingScreen.classList.add('opacity-0', 'pointer-events-none');
                        setTimeout(() => {
                            this.dom.gameLoadingScreen.style.display = 'none';
                        }, 500);
                    }
                };

                this.dom.gameIframe.addEventListener('load', hideLoading);
                setTimeout(hideLoading, 4000);
            }

            bindEvents() {
                this.dom.btnTriggerQuizNow?.addEventListener('click', () => {
                    this.sound.click();
                    this.openQuizModal();
                });

                this.dom.btnResumeGame?.addEventListener('click', () => {
                    this.sound.click();
                    this.closeQuizModal();
                });

                this.dom.btnContinueFreePlay?.addEventListener('click', () => {
                    this.sound.click();
                    this.dom.victoryModal.classList.add('hidden');
                });

                this.dom.btnToggleSound?.addEventListener('click', () => {
                    this.sound.enabled = !this.sound.enabled;
                    this.dom.iconSound.setAttribute('data-lucide', this.sound.enabled ? 'volume-2' : 'volume-x');
                    lucide.createIcons();
                });

                this.dom.btnToggleFullscreen?.addEventListener('click', () => {
                    this.toggleFullscreen();
                });

                document.addEventListener('click', () => this.sound.initCtx(), { once: true });
                document.addEventListener('touchstart', () => this.sound.initCtx(), { once: true });
            }

            startIntervalTimer() {
                if (this.timerInterval) clearInterval(this.timerInterval);
                this.remainingSeconds = this.intervalSeconds;
                this.updateTimerDisplay();

                this.timerInterval = setInterval(() => {
                    if (this.allCompleted) {
                        clearInterval(this.timerInterval);
                        return;
                    }

                    if (this.dom.quizModal.classList.contains('hidden')) {
                        this.remainingSeconds--;

                        if (this.remainingSeconds <= 5 && this.remainingSeconds > 0) {
                            this.showWarningBadge(this.remainingSeconds);
                            this.sound.playTone(554.37, 'sine', 0.08, 0, 0.08);
                        } else {
                            this.hideWarningBadge();
                        }

                        if (this.remainingSeconds <= 0) {
                            this.hideWarningBadge();
                            this.openQuizModal();
                        }

                        this.updateTimerDisplay();
                    }
                }, 1000);
            }

            updateTimerDisplay() {
                if (!this.dom.countdownDisplay) return;
                this.dom.countdownDisplay.textContent = `${this.remainingSeconds}s`;

                const box = document.getElementById('intervalTimerBox');
                if (box) {
                    if (this.remainingSeconds <= 10) {
                        box.classList.add('pulse-timer', 'border-purple-400');
                    } else {
                        box.classList.remove('pulse-timer', 'border-purple-400');
                    }
                }
            }

            showWarningBadge(seconds) {
                if (this.dom.countdownWarningBadge) {
                    this.dom.warningSeconds.textContent = seconds;
                    this.dom.countdownWarningBadge.classList.remove('hidden');
                }
            }

            hideWarningBadge() {
                if (this.dom.countdownWarningBadge) {
                    this.dom.countdownWarningBadge.classList.add('hidden');
                }
            }

            openQuizModal() {
                if (this.allCompleted) return;
                this.hideWarningBadge();

                const question = this.questions[this.currentQuestionIndex];
                if (!question) {
                    this.showVictoryModal();
                    return;
                }

                this.isAnswering = false;
                this.sound.alarm();

                this.dom.currentQuestionNum.textContent = this.currentQuestionIndex + 1;
                this.dom.questionText.textContent = question.pertanyaan || question.question || 'Pertanyaan Kuis';

                const imgUrl = question.gambar || question.image;
                if (imgUrl) {
                    this.dom.questionImage.src = imgUrl;
                    this.dom.questionImageBox.classList.remove('hidden');
                } else {
                    this.dom.questionImageBox.classList.add('hidden');
                }

                this.renderOptions(question);
                this.dom.feedbackPanel.classList.add('hidden');
                this.dom.quizModal.classList.remove('hidden');
                lucide.createIcons();
            }

            renderOptions(question) {
                this.dom.optionsContainer.innerHTML = '';
                const options = question.pilihan || question.options || [];

                const optionColors = [
                    { bg: 'hover:border-rose-500/80 hover:bg-rose-950/30', badge: 'bg-rose-500/20 text-rose-400 border-rose-500/30' },
                    { bg: 'hover:border-sky-500/80 hover:bg-sky-950/30', badge: 'bg-sky-500/20 text-sky-400 border-sky-500/30' },
                    { bg: 'hover:border-purple-500/80 hover:bg-purple-950/30', badge: 'bg-purple-500/20 text-purple-400 border-purple-500/30' },
                    { bg: 'hover:border-emerald-500/80 hover:bg-emerald-950/30', badge: 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30' },
                ];

                options.forEach((opt, idx) => {
                    const code = opt.kode || String.fromCharCode(65 + idx);
                    const text = opt.teks || opt.text || '';
                    const styling = optionColors[idx % optionColors.length];

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `option-button group text-left p-4 rounded-2xl bg-slate-800/80 border-2 border-slate-700/80 ${styling.bg} transition-all duration-150 flex items-center gap-3 active:scale-[0.98] cursor-pointer min-h-[56px]`;
                    btn.innerHTML = `
                        <span class="w-8 h-8 rounded-xl ${styling.badge} border flex items-center justify-center font-mono font-black text-sm flex-none group-hover:scale-110 transition-transform">
                            ${code}
                        </span>
                        <span class="text-xs sm:text-sm font-bold text-slate-200 group-hover:text-white leading-snug flex-1">
                            ${text}
                        </span>
                    `;

                    btn.addEventListener('click', () => {
                        if (this.isAnswering) return;
                        this.handleSelectAnswer(question, opt, idx);
                    });

                    this.dom.optionsContainer.appendChild(btn);
                });
            }

            handleSelectAnswer(question, selectedOption, selectedIndex) {
                this.isAnswering = true;
                const isCorrect = Boolean(selectedOption.benar || selectedOption.is_correct || selectedIndex === question.jawaban);

                const allButtons = this.dom.optionsContainer.querySelectorAll('.option-button');
                allButtons.forEach((btn, idx) => {
                    btn.disabled = true;
                    btn.classList.add('cursor-not-allowed', 'opacity-60');
                    if (idx === selectedIndex) {
                        btn.classList.remove('opacity-60');
                        if (isCorrect) {
                            btn.classList.add('border-emerald-500', 'bg-emerald-950/40');
                        } else {
                            btn.classList.add('border-rose-500', 'bg-rose-950/40');
                        }
                    }
                });

                if (isCorrect) {
                    this.sound.correct();
                    this.score += 100;
                    this.solvedCount += 1;
                    this.dom.scoreDisplay.textContent = this.score;
                    this.dom.solvedCountDisplay.textContent = this.solvedCount;

                    if (typeof confetti === 'function') {
                        confetti({
                            particleCount: 80,
                            spread: 60,
                            origin: { y: 0.6 }
                        });
                    }

                    this.showFeedback(
                        true,
                        'Jawaban Tepat Sekali! (+100 Poin)',
                        selectedOption.penjelasan || question.pembahasan || 'Luar biasa, pemahaman konsep materi kamu sangat baik!'
                    );
                } else {
                    this.sound.wrong();
                    const correctOpt = (question.pilihan || []).find(p => p.benar) || question.pilihan?.[question.jawaban];
                    const correctText = correctOpt ? `Jawaban yang benar: ${correctOpt.kode}. ${correctOpt.teks}` : '';

                    this.showFeedback(
                        false,
                        'Ups, Kurang Tepat!',
                        `${correctText ? correctText + ' — ' : ''}${selectedOption.penjelasan || question.pembahasan || 'Pelajari kembali konsep materi ini ya!'}`
                    );
                }

                this.saveProgress();

                this.submitTaskToServer(question, isCorrect);
            }

            showFeedback(isSuccess, title, explanation) {
                this.dom.feedbackPanel.className = `rounded-2xl p-4 sm:p-5 border transition-all ${
                    isSuccess 
                        ? 'bg-emerald-950/40 border-emerald-500/50 text-emerald-200' 
                        : 'bg-rose-950/40 border-rose-500/50 text-rose-200'
                }`;

                this.dom.feedbackIconWrapper.innerHTML = isSuccess 
                    ? '<i data-lucide="check-circle-2" class="w-6 h-6 text-emerald-400"></i>' 
                    : '<i data-lucide="x-circle" class="w-6 h-6 text-rose-400"></i>';

                this.dom.feedbackTitle.textContent = title;
                this.dom.feedbackExplanation.textContent = explanation;

                this.dom.feedbackPanel.classList.remove('hidden');
                lucide.createIcons();
            }

            submitTaskToServer(question, isCorrect) {
                if (!ROOM_DATA.code) return;

                fetch(`/game/${ROOM_DATA.code}/submit-task`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        task_id: `q_${this.currentQuestionIndex + 1}`,
                        student_name: CURRENT_PLAYER_NAME,
                        is_correct: isCorrect,
                        points: isCorrect ? 100 : 0
                    })
                })
                .then(res => res.json())
                .catch(err => console.warn('Gagal sync progres kuis:', err));
            }

            closeQuizModal() {
                this.dom.quizModal.classList.add('hidden');
                this.currentQuestionIndex++;
                this.saveProgress();

                if (this.currentQuestionIndex >= this.questions.length) {
                    this.allCompleted = true;
                    this.showVictoryModal();
                } else {
                    this.startIntervalTimer();
                }
            }

            showVictoryModal() {
                this.sound.fanfare();
                this.dom.finalScoreDisplay.textContent = this.score;
                this.dom.finalSolvedDisplay.textContent = `${this.solvedCount}/${this.questions.length}`;
                this.dom.victoryModal.classList.remove('hidden');
                lucide.createIcons();

                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 150,
                        spread: 90,
                        origin: { y: 0.5 }
                    });
                }
            }

            toggleFullscreen() {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(() => {});
                    this.dom.iconFullscreen.setAttribute('data-lucide', 'minimize');
                } else {
                    if (document.exitFullscreen) {
                        document.exitFullscreen().catch(() => {});
                    }
                    this.dom.iconFullscreen.setAttribute('data-lucide', 'maximize');
                }
                lucide.createIcons();
            }

            getFallbackQuestions() {
                return [
                    {
                        nomor: 1,
                        pertanyaan: 'Gelembung sabun memiliki bentuk bulat (bola) karena adanya pengaruh gaya...',
                        pilihan: [
                            { kode: 'A', teks: 'Tegangan Permukaan (Surface Tension)', benar: true, penjelasan: 'Tepat sekali! Tegangan permukaan zat cair membuat luas permukaan gelembung cenderung sekecil mungkin, yaitu berbentuk bola.' },
                            { kode: 'B', teks: 'Gaya Gravitasi Bumi', benar: false, penjelasan: 'Gaya gravitasi menarik benda ke bawah, bukan penyebab bentuk bulatnya gelembung.' },
                            { kode: 'C', teks: 'Gaya Magnet', benar: false, penjelasan: 'Gelembung sabun tidak dipengaruhi oleh sifat magnetik.' },
                            { kode: 'D', teks: 'Gaya Gesek Udara', benar: false, penjelasan: 'Gesekan udara hanya menghambat pergerakan gelembung saat melayang.' }
                        ],
                        jawaban: 0,
                        pembahasan: 'Bentuk bola pada gelembung sabun tercipta karena gaya tegangan permukaan zat cair yang meminimalkan area permukaan.'
                    },
                    {
                        nomor: 2,
                        pertanyaan: 'Sebuah lingkaran memiliki diameter 20 cm. Berapakah jari-jari lingkaran tersebut?',
                        pilihan: [
                            { kode: 'A', teks: '10 cm', benar: true, penjelasan: 'Tepat! Panjang jari-jari adalah setengah dari diameter (r = d ÷ 2 = 20 ÷ 2 = 10 cm).' },
                            { kode: 'B', teks: '5 cm', benar: false, penjelasan: 'Kurang tepat. 5 cm adalah seperempat dari diameter.' },
                            { kode: 'C', teks: '40 cm', benar: false, penjelasan: '40 cm adalah 2 kali diameter, bukan jari-jari.' },
                            { kode: 'D', teks: '15 cm', benar: false, penjelasan: 'Belum tepat. Ingat bahwa jari-jari = diameter ÷ 2.' }
                        ],
                        jawaban: 0,
                        pembahasan: 'Jari-jari (r) selalu bernilai setengah dari diameter (r = 1/2 × 20 cm = 10 cm).'
                    },
                    {
                        nomor: 3,
                        pertanyaan: 'Cahaya pelangi yang terlihat pada permukaan gelembung sabun saat terkena sinar matahari merupakan peristiwa...',
                        pilihan: [
                            { kode: 'A', teks: 'Interferensi Cahaya', benar: true, penjelasan: 'Tepat sekali! Warna-warni pelangi pada lapisan tipis gelembung sabun disebabkan oleh interferensi gelombang cahaya.' },
                            { kode: 'B', teks: 'Pembiasan Saja', benar: false, penjelasan: 'Pembiasan saja tidak menghasilkan pola warna-warni khas lapisan tipis.' },
                            { kode: 'C', teks: 'Polarisasi Total', benar: false, penjelasan: 'Polarisasi menyaring arah getar cahaya, bukan penyebab warna pelangi gelembung.' },
                            { kode: 'D', teks: 'Pemantulan Sempurna', benar: false, penjelasan: 'Pemantulan sempurna terjadi pada serat optik, bukan lapisan sabun tipis.' }
                        ],
                        jawaban: 0,
                        pembahasan: 'Warna pelangi pada gelembung sabun terjadi akibat interferensi cahaya pada lapisan tipis air sabun.'
                    }
                ];
            }
        }

        // Boot Saat Halaman Siap
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            window.bubblePopFrenzyGame = new BubblePopFrenzyGame();
        });
    </script>
</body>
</html>

