@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Tebak Angka 3D';
    $pName = $playerName ?? (auth()->user()->name ?? 'Pemain Siswa');
    // Status host ditentukan controller (pemilik sesi / admin). Parameter URL `?host=1` tidak lagi dipercaya.
    $isHost = ! empty($isHost);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🎲 {{ $roomTitle }} - Tebak Angka 3D | SMP Quiz</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800;900&family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    @include('partials.broadcasting-config')
    @vite(['resources/css/app.css', 'resources/js/app.js'])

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
        }
        .font-fun { font-family: 'Fredoka', cursive, sans-serif; }
        .hud-glass {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .gq3d {
            width: 100%;
            aspect-ratio: 16 / 9;
            max-height: 380px;
            border-radius: 1rem;
            overflow: hidden;
            background: #0f172a;
            position: relative;
        }
        /* Layar pendek (monitor kecil / zoom): ruang 3D diperkecil agar papan angka & soal bonus terlihat */
        @media (max-height: 720px) {
            .gq3d { max-height: 36vh; }
        }
        .gq3d-canvas {
            width: 100%;
            height: 100%;
            display: block;
        }
        /* Grid 10x10 */
        .number-grid {
            display: grid;
            grid-template-columns: repeat(10, minmax(0, 1fr));
            gap: 4px;
        }
        .number-btn {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 800;
            border-radius: 0.5rem;
            transition: all 0.15s ease;
        }
        .number-btn.active-cand {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #fff;
            box-shadow: 0 2px 4px rgba(217, 119, 6, 0.3);
            border: 1px solid rgba(251, 191, 36, 0.5);
            cursor: pointer;
        }
        .number-btn.active-cand:hover:not(:disabled) {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.5);
            filter: brightness(1.1);
        }
        .number-btn.eliminated {
            background: #1e293b;
            color: #475569;
            border: 1px solid #334155;
            cursor: not-allowed;
            position: relative;
        }
        .number-btn.eliminated::after {
            content: '✕';
            position: absolute;
            color: #ef4444;
            font-size: 0.85rem;
            opacity: 0.7;
        }
        .number-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex flex-col justify-between">

    <!-- Tombol Navigasi Standard -->
    @include('game.partials.hud', ['hud' => [
        'name' => $pName ?? $playerName ?? 'Pemain',
        'subSource' => '#hudGameMode',
        'stats' => [
            ['label' => 'Angka rahasiamu', 'source' => '#hudPlayerSecret', 'strip' => '^Rahasia:?', 'value' => '--'],
            ['label' => 'Skormu', 'source' => '#myScoreText', 'value' => '0'],
            ['label' => 'Lawan', 'source' => '#hudOpponentName', 'value' => '–'],
            ['label' => 'Skor lawan', 'source' => '#hudOpponentScore', 'value' => '0', 'number' => true],
        ],
        'hide' => ['body > header'],
        'css' => 'body.has-qm-hud{padding-top:calc(var(--qm-hud-h) + 4px) !important}',
    ]])

    @if(!empty($isHost))
        @include('game.partials.host-game-controls')
    @endif

    <!-- Top Navigation HUD -->
    <header class="w-full max-w-4xl mx-auto px-4 pt-14 xl:pt-3 flex items-center justify-between gap-3 z-20">
        <!-- Player Info -->
        <div class="hud-glass px-3.5 py-1.5 rounded-2xl flex items-center gap-2.5 shadow-md">
            <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-amber-400 to-orange-500 flex items-center justify-center font-black text-slate-950 text-sm shadow">
                🎲
            </div>
            <div>
                <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Pemain (Anda)</div>
                <div class="text-xs sm:text-sm font-extrabold text-white flex items-center gap-1.5">
                    <span id="hudPlayerName">{{ $pName }}</span>
                    <span id="hudPlayerSecret" class="px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-300 text-[10px] font-mono border border-amber-500/30">Rahasia: --</span>
                </div>
            </div>
        </div>

        <!-- Center Match Status -->
        <div class="hud-glass px-4 py-1.5 rounded-2xl text-center hidden sm:block">
            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Mode Permainan</span>
            <span id="hudGameMode" class="text-xs font-black text-emerald-400 flex items-center justify-center gap-1">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                Duel PvP 1 vs 1
            </span>
        </div>

        <!-- Opponent Info -->
        <div class="hud-glass px-3.5 py-1.5 rounded-2xl flex items-center gap-2.5 shadow-md">
            <div class="text-right">
                <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Lawan Duel</div>
                <div class="text-xs sm:text-sm font-extrabold text-white flex items-center gap-1.5 justify-end">
                    <span id="hudOpponentScore" class="px-1.5 py-0.2 rounded bg-blue-500/20 text-blue-300 text-[10px] font-mono border border-blue-500/30">0 Poin</span>
                    <span id="hudOpponentName">Memuat...</span>
                </div>
            </div>
            <div id="hudOpponentAvatar" class="w-8 h-8 rounded-xl bg-gradient-to-tr from-blue-500 to-indigo-600 flex items-center justify-center font-black text-white text-sm shadow">
                🤖
            </div>
        </div>
    </header>

    <!-- Main Game Container -->
    <main class="w-full max-w-5xl mx-auto px-4 py-3 flex-1 flex flex-col gap-4">
        
        <!-- Upper Deck: 3D WebGL Classroom Viewport -->
        <div class="relative w-full rounded-2xl overflow-hidden border border-slate-800 shadow-2xl bg-slate-900">
            <div id="gq3d" class="gq3d"></div>

            <!-- Overlay Turn Notice Badge -->
            <div class="absolute top-3 left-3 z-10 flex items-center gap-2">
                <div id="turnBadge" class="hud-glass px-3 py-1 rounded-xl text-xs font-extrabold flex items-center gap-1.5 text-amber-300 shadow">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                    <span id="turnText">Menghubungkan ke Ruangan...</span>
                </div>
            </div>

            <!-- Score Pill Overlay -->
            <div class="absolute top-3 right-3 z-10 flex items-center gap-2">
                <div class="hud-glass px-3 py-1 rounded-xl text-xs font-black text-emerald-400 flex items-center gap-1 shadow">
                    <span>Skor Anda:</span>
                    <span id="myScoreText" class="text-white font-mono font-bold text-sm">0</span>
                    <span class="text-[10px] text-emerald-400">PTS</span>
                </div>
            </div>

            <!-- Floating Feedback Toast / Bubble -->
            <div id="guessFeedback" class="absolute bottom-3 left-1/2 -translate-x-1/2 z-10 hud-glass px-4 py-1.5 rounded-xl text-xs font-bold text-amber-200 transition-all opacity-0 pointer-events-none shadow-lg border border-amber-400/30">
                Petunjuk tebakan...
            </div>
        </div>

        <!-- Pop-up Timed Quiz Challenge (Muncul tiap 20 detik, window 10 detik) -->
        <div id="quizPopup" class="hidden transition-all duration-300 hud-glass p-4 rounded-2xl border-2 border-emerald-500/80 shadow-[0_0_25px_rgba(16,185,129,0.25)] bg-slate-900/95">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-black uppercase text-emerald-400 flex items-center gap-1.5 tracking-wider">
                    <i class="bi bi-lightning-charge-fill text-amber-400"></i>
                    Tantangan Kuis Bonus (+10 Poin & Coret 5 Angka Lawan)
                </span>
                <span id="quizCountdown" class="px-2 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 font-mono text-xs font-bold border border-emerald-500/30">
                    ⏱️ 10s
                </span>
            </div>
            <!-- Progress Bar Countdown -->
            <div class="w-full h-1.5 bg-slate-800 rounded-full overflow-hidden mb-3">
                <div id="quizProgressBar" class="h-full bg-gradient-to-r from-emerald-400 to-teal-400 transition-all duration-200" style="width: 100%;"></div>
            </div>
            <!-- Question Body -->
            <h4 id="quizQuestionBody" class="text-sm sm:text-base font-bold text-white mb-3">
                Memuat soal kuis SMP...
            </h4>
            <!-- Options Grid -->
            <div id="quizOptionsGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <!-- Dynamically generated options -->
            </div>
            <div id="quizNote" class="text-xs font-bold text-slate-400 mt-2 text-center"></div>
        </div>

        <!-- Lower Deck: 1-100 Number Interactive Grid -->
        <div class="hud-glass p-4 rounded-2xl shadow-xl flex flex-col gap-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                    <h3 class="text-sm font-extrabold text-white flex items-center gap-1.5">
                        <span>🎯 Papan Tebak Angka Rahasia</span>
                        <span class="text-xs font-normal text-slate-400">(Pilih angka 1 - 100)</span>
                    </h3>
                    <div class="text-[11px] text-slate-400 mt-0.5">
                        Rentang Aktif Target: <strong id="rangeInfo" class="text-amber-400 font-mono">1 s.d 100</strong> 
                        &bull; Tersisa: <span id="remainingCount" class="text-emerald-400 font-bold">100</span> Angka
                    </div>
                </div>

                <!-- Next Question Timer -->
                <div class="flex items-center gap-2 text-xs text-slate-300 font-semibold bg-slate-800/80 px-3 py-1.5 rounded-xl border border-slate-700/60">
                    <i class="bi bi-alarm text-amber-400"></i>
                    <span>Kuis Berikutnya: <strong id="nextQuestionTimer" class="font-mono text-white">20s</strong></span>
                </div>
            </div>

            <!-- Number Board -->
            <div id="numberBoard" class="number-grid">
                <!-- 100 buttons generated via JS -->
            </div>

            <!-- History of Guesses -->
            <div class="mt-2 pt-2 border-t border-slate-800 flex items-center justify-between text-[11px] text-slate-400 flex-wrap gap-2">
                <div class="flex items-center gap-3">
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-500 inline-block"></span> Kandidat Aktif</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-slate-800 border border-slate-700 inline-block text-[8px] text-center text-red-500">✕</span> Tereliminasi</span>
                </div>
                <div id="lastActionText" class="text-slate-300 font-medium italic">
                    Pilih angka untuk menebak saat giliranmu!
                </div>
            </div>
        </div>

    </main>

    <!-- Victory Modal Overlay -->
    <div id="victoryModal" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md hidden items-center justify-center p-4">
        <div class="hud-glass p-6 sm:p-8 rounded-3xl max-w-md w-full text-center border-2 border-amber-500/50 shadow-2xl animate-in zoom-in-95 duration-300">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-tr from-amber-400 to-yellow-500 flex items-center justify-center text-3xl mb-4 shadow-lg">
                🏆
            </div>
            <h2 id="victoryTitle" class="text-2xl font-black text-white font-fun mb-2">DUEL SELESAI!</h2>
            <p id="victoryMessage" class="text-xs sm:text-sm text-slate-300 mb-6 leading-relaxed">
                Tebakan tepat telah ditemukan!
            </p>
            <div class="hud-glass p-4 rounded-xl mb-6 text-left text-xs space-y-1.5 border border-slate-800">
                <div class="flex justify-between"><span class="text-slate-400">Pemenang:</span> <strong id="winnerName" class="text-amber-300">-</strong></div>
                <div class="flex justify-between"><span class="text-slate-400">Angka Rahasia Lawan:</span> <strong id="secretNumber" class="text-emerald-400 font-mono">-</strong></div>
                <div class="flex justify-between"><span class="text-slate-400">Total Skor Anda:</span> <strong id="finalScore" class="text-white font-mono">-</strong></div>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('game.preview', 'tebak_angka') }}" class="flex-1 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition">
                    Main Lagi
                </a>
                <a href="{{ route('game.leave', ['room_code' => $room->code ?? $room->room_code ?? 'DEMO99']) }}" onclick="event.preventDefault(); window.location.replace(this.href);" class="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold transition shadow-md inline-flex items-center justify-center">
                    Selesai & Keluar
                </a>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="{{ asset('js/guess-quiz-3d.js') }}?v={{ @filemtime(public_path('js/guess-quiz-3d.js')) }}"></script>
    <script>
        (function() {
            // Web Audio API Sound Synthesizer
            var AudioCtx = window.AudioContext || window.webkitAudioContext;
            var actx = null;
            function playTone(freq, type, duration, gainVal) {
                try {
                    if (!actx) actx = new AudioCtx();
                    if (actx.state === 'suspended') actx.resume();
                    var osc = actx.createOscillator();
                    var gain = actx.createGain();
                    osc.type = type || 'sine';
                    osc.frequency.setValueAtTime(freq, actx.currentTime);
                    gain.gain.setValueAtTime(gainVal || 0.1, actx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.0001, actx.currentTime + duration);
                    osc.connect(gain);
                    gain.connect(actx.destination);
                    osc.start();
                    osc.stop(actx.currentTime + duration);
                } catch(e) {}
            }
            function sfxGuess() { playTone(440, 'triangle', 0.12, 0.15); }
            function sfxHigher() { playTone(587, 'sine', 0.2, 0.18); setTimeout(function() { playTone(784, 'sine', 0.25, 0.18); }, 80); }
            function sfxLower() { playTone(659, 'sine', 0.2, 0.18); setTimeout(function() { playTone(440, 'sine', 0.25, 0.18); }, 80); }
            function sfxCorrect() { playTone(523, 'triangle', 0.15, 0.2); setTimeout(function() { playTone(659, 'triangle', 0.15, 0.2); }, 100); setTimeout(function() { playTone(784, 'triangle', 0.3, 0.25); }, 200); }
            function sfxWrong() { playTone(220, 'sawtooth', 0.25, 0.15); }

            // Config & URLs
            var roomCode = @json($roomCode);
            var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            var urls = {
                state:  @json(route('game.tebak_angka.state',  $roomCode)),
                guess:  @json(route('game.tebak_angka.guess',  $roomCode)),
                answer: @json(route('game.tebak_angka.answer', $roomCode)),
            };

            // Custom Game Client for GuessQuiz3D
            function TebakAngkaClient() {
                this.state = null;
                this.handlers = {};
                this.activeQuestionSlot = null;
                this.pending = false;
                this.pollInterval = 600;
                this.clockOffset = 0;
            }

            // Dipakai papan 3D untuk hitung mundur (detik, mengikuti jam server).
            TebakAngkaClient.prototype.serverNow = function() {
                return (Date.now() / 1000) - this.clockOffset;
            };

            TebakAngkaClient.prototype.on = function(event, fn) {
                if (!this.handlers[event]) this.handlers[event] = [];
                this.handlers[event].push(fn);
                return this;
            };

            TebakAngkaClient.prototype.emit = function(event, data) {
                var fns = this.handlers[event] || [];
                for (var i = 0; i < fns.length; i++) {
                    fns[i](data);
                }
            };

            TebakAngkaClient.prototype.start = function() {
                var self = this;
                this.poll();
                setInterval(function() { self.renderCountdown(); }, 250);

                // Listen to Realtime WebSockets via Laravel Reverb
                if (window.Echo) {
                    try {
                        var channel = window.Echo.join('game.' + roomCode);
                        channel.listen('.QuizControlEvent', function(event) {
                            if (!event || !event.action) return;
                            if (event.action === 'tebak_angka_guess' || event.action === 'tebak_angka_update') {
                                self.pollImmediate();
                            }
                        });
                    } catch (e) {
                        console.warn('Echo presence channel offline, running fast polling.', e);
                    }
                }
            };

            TebakAngkaClient.prototype.pollImmediate = function() {
                this.poll();
            };

            TebakAngkaClient.prototype.poll = function() {
                var self = this;
                fetch(urls.state, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                })
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data && data.ok && data.state) {
                        self.applyState(data.state);
                    }
                })
                .catch(function(err) { /* silent retry on poll */ })
                .finally(function() {
                    if (!self.state || self.state.status === 'playing') {
                        setTimeout(function() { self.poll(); }, self.pollInterval);
                    }
                });
            };

            TebakAngkaClient.prototype.applyState = function(s) {
                var prev = this.state;
                this.state = s;
                this.clockOffset = (Date.now() / 1000) - s.now;
                
                // Beri tahu WebGL 3D Engine
                this.emit('state', s);

                // Update HUD Info
                document.getElementById('hudPlayerName').textContent = s.you.name;
                document.getElementById('hudPlayerSecret').textContent = 'Rahasia: ' + s.you.secret;
                document.getElementById('myScoreText').textContent = s.you.score;

                document.getElementById('hudOpponentName').textContent = s.opponent.name;
                document.getElementById('hudOpponentScore').textContent = s.opponent.score + ' PTS';
                document.getElementById('hudOpponentAvatar').textContent = s.opponent.is_bot ? '🤖' : '👤';

                // Turn Badge
                var isMyTurn = (s.turn === s.you.id);
                var turnBadge = document.getElementById('turnBadge');
                var turnText = document.getElementById('turnText');
                if (s.status === 'finished') {
                    turnBadge.className = 'hud-glass px-3 py-1 rounded-xl text-xs font-extrabold flex items-center gap-1.5 text-emerald-300 shadow';
                    turnText.textContent = 'Duel Selesai!';
                } else if (isMyTurn) {
                    turnBadge.className = 'hud-glass px-3 py-1 rounded-xl text-xs font-extrabold flex items-center gap-1.5 text-amber-300 shadow ring-2 ring-amber-400';
                    turnText.textContent = '🎯 Giliranmu! Tebak Angka Lawan';
                } else {
                    turnBadge.className = 'hud-glass px-3 py-1 rounded-xl text-xs font-extrabold flex items-center gap-1.5 text-slate-400 shadow';
                    turnText.textContent = '⏳ Giliran ' + s.opponent.name + ' Menebak...';
                }

                // Range Info & Remaining
                var lastH = (s.history && s.history.length > 0) ? s.history[s.history.length - 1] : null;
                var hintTxt = lastH ? ('Tebakan Terakhir: ' + lastH.value + ' (' + (lastH.result === 'higher' ? 'Cari yang > ' + lastH.value : 'Cari yang < ' + lastH.value) + ')') : 'Menebak angka 1 s.d 100';
                document.getElementById('rangeInfo').textContent = hintTxt;
                document.getElementById('remainingCount').textContent = (100 - s.board.eliminated.length);

                // Render Board Buttons
                this.renderBoard(s, isMyTurn);

                // Render Question Popup
                this.renderQuestion(s);

                // Check History for feedback
                if (s.history && s.history.length > 0) {
                    var last = s.history[s.history.length - 1];
                    var isMe = (last.player_id === s.you.id);
                    var who = isMe ? 'Kamu' : s.opponent.name;
                    var outMap = { 
                        'higher': 'terlalu kecil (angka rahasia LEBIH BESAR > ' + last.value + ')', 
                        'lower': 'terlalu besar (angka rahasia LEBIH KECIL < ' + last.value + ')', 
                        'correct': 'TEPAT! TEBAKAN BENAR!' 
                    };
                    var msg = who + ' menebak [' + last.value + '] -> ' + (outMap[last.outcome] || last.outcome);
                    document.getElementById('lastActionText').textContent = msg;

                    if (prev && s.history.length > prev.history.length) {
                        this.showToast(msg);
                        if (last.outcome === 'higher') sfxHigher();
                        else if (last.outcome === 'lower') sfxLower();
                    }
                }

                // Check Game Over / Victory
                if (s.status === 'finished') {
                    var winnerIsMe = (s.winner === s.you.id);
                    document.getElementById('victoryModal').classList.remove('hidden');
                    document.getElementById('victoryModal').classList.add('flex');
                    document.getElementById('victoryTitle').textContent = winnerIsMe ? '🎉 KAMU MENANG!' : 'DUEL SELESAI!';
                    document.getElementById('victoryMessage').textContent = winnerIsMe 
                        ? 'Luar biasa! Kamu berhasil menebak angka rahasia lawan lebih dulu!' 
                        : (s.opponent.name + ' berhasil menebak angka rahasia lebih dulu.');
                    document.getElementById('winnerName').textContent = winnerIsMe ? s.you.name : s.opponent.name;
                    document.getElementById('secretNumber').textContent = s.opponent.secret;
                    document.getElementById('finalScore').textContent = s.you.score + ' Poin';
                    
                    if (winnerIsMe && typeof confetti === 'function') {
                        confetti({ particleCount: 100, spread: 70, origin: { y: 0.6 } });
                        sfxCorrect();
                    }
                }
            };

            TebakAngkaClient.prototype.renderBoard = function(s, isMyTurn) {
                var container = document.getElementById('numberBoard');
                if (container.children.length === 0) {
                    // Buat 100 tombol pertama kali
                    for (var i = 1; i <= 100; i++) {
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'number-btn';
                        btn.textContent = i;
                        btn.dataset.num = i;
                        (function(val) {
                            btn.addEventListener('click', function() {
                                gameClient.makeGuess(val);
                            });
                        })(i);
                        container.appendChild(btn);
                    }
                }

                var elimMap = {};
                for (var e = 0; e < s.board.eliminated.length; e++) {
                    elimMap[s.board.eliminated[e]] = true;
                }

                for (var n = 1; n <= 100; n++) {
                    var b = container.children[n - 1];
                    // Blacklist HANYA angka yang ada di daftar eliminated (tidak mem-blacklist angka sebelum/sesudahnya)
                    var isElim = Boolean(elimMap[n]);
                    if (isElim) {
                        b.className = 'number-btn eliminated';
                        b.disabled = true;
                    } else {
                        b.className = 'number-btn active-cand';
                        b.disabled = (!isMyTurn || s.status !== 'playing');
                    }
                }
            };

            TebakAngkaClient.prototype.renderQuestion = function(s) {
                var popup = document.getElementById('quizPopup');
                if (!s.question || s.status !== 'playing') {
                    popup.classList.add('hidden');
                    return;
                }

                popup.classList.remove('hidden');
                var q = s.question;
                document.getElementById('quizQuestionBody').textContent = q.body;
                
                var grid = document.getElementById('quizOptionsGrid');
                if (this.activeQuestionSlot !== q.slot) {
                    this.activeQuestionSlot = q.slot;
                    // Soal bonus muncul di bawah papan angka: di layar pendek bisa berada di luar layar.
                    // Gulir agar soal & pilihannya langsung terlihat.
                    setTimeout(function () {
                        var r = popup.getBoundingClientRect();
                        if (r.top < 0 || r.bottom > window.innerHeight) {
                            popup.scrollIntoView({ behavior: 'smooth', block: r.height > window.innerHeight ? 'start' : 'end' });
                        }
                    }, 60);
                    grid.innerHTML = '';
                    for (var i = 0; i < q.options.length; i++) {
                        var opt = q.options[i];
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'p-3 rounded-xl border border-slate-700 bg-slate-800/80 hover:bg-emerald-600/30 hover:border-emerald-500 text-left text-xs sm:text-sm font-semibold transition flex items-center gap-2';
                        btn.dataset.optId = opt.id;
                        btn.innerHTML = '<span class="w-6 h-6 rounded-lg bg-slate-700 flex items-center justify-center font-bold text-xs">' + String.fromCharCode(65 + i) + '</span> <span>' + opt.body + '</span>';
                        (function(slot, optId) {
                            btn.addEventListener('click', function() {
                                gameClient.answerQuestion(slot, optId);
                            });
                        })(q.slot, opt.id);
                        grid.appendChild(btn);
                    }
                }

                // Update answered state
                if (q.answered) {
                    var btns = grid.children;
                    for (var b = 0; b < btns.length; b++) {
                        btns[b].disabled = true;
                        if (parseInt(btns[b].dataset.optId) === q.answered.option_id) {
                            if (q.answered.correct) {
                                btns[b].className = 'p-3 rounded-xl border-2 border-emerald-500 bg-emerald-500/20 text-emerald-200 text-left text-xs sm:text-sm font-bold flex items-center gap-2';
                            } else {
                                btns[b].className = 'p-3 rounded-xl border-2 border-red-500 bg-red-500/20 text-red-200 text-left text-xs sm:text-sm font-bold flex items-center gap-2';
                            }
                        }
                    }
                    document.getElementById('quizNote').textContent = q.answered.correct 
                        ? '✓ Jawaban Benar! +10 Poin & 5 angka lawan berhasil dicoret!' 
                        : '✕ Belum tepat. Tetap fokus di soal berikutnya!';
                } else {
                    document.getElementById('quizNote').textContent = '';
                }
            };

            TebakAngkaClient.prototype.renderCountdown = function() {
                if (!this.state) return;
                var now = (Date.now() / 1000) - this.clockOffset;
                
                // Next question timer
                var nextAt = this.state.next_question_at;
                var remaining = Math.max(0, Math.ceil(nextAt - now));
                document.getElementById('nextQuestionTimer').textContent = remaining + 's';

                // Quiz window bar
                if (this.state.question) {
                    var closesAt = this.state.question.closes_at;
                    var windowSec = this.state.answer_window;
                    var qRem = Math.max(0, closesAt - now);
                    var pct = Math.min(100, (qRem / windowSec) * 100);
                    document.getElementById('quizCountdown').textContent = '⏱️ ' + Math.ceil(qRem) + 's';
                    document.getElementById('quizProgressBar').style.width = pct + '%';
                }
            };

            TebakAngkaClient.prototype.makeGuess = function(value) {
                if (this.pending) return;
                this.pending = true;
                sfxGuess();

                // Optimistic Local Update: langsung blacklist angka yang dipilih
                var container = document.getElementById('numberBoard');
                if (container && container.children[value - 1]) {
                    var btn = container.children[value - 1];
                    btn.className = 'number-btn eliminated';
                    btn.disabled = true;
                }

                var self = this;
                fetch(urls.guess, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ value: value })
                })
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data && data.ok && data.state) {
                        self.applyState(data.state);
                    }
                })
                .finally(function() {
                    self.pending = false;
                });
            };

            TebakAngkaClient.prototype.answerQuestion = function(slot, optionId) {
                if (this.pending) return;
                this.pending = true;
                var self = this;
                fetch(urls.answer, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ slot: slot, option_id: optionId })
                })
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data && data.ok) {
                        if (data.correct) sfxCorrect(); else sfxWrong();
                        if (data.state) self.applyState(data.state);
                    }
                })
                .finally(function() {
                    self.pending = false;
                });
            };

            TebakAngkaClient.prototype.showToast = function(msg) {
                var toast = document.getElementById('guessFeedback');
                toast.textContent = msg;
                toast.classList.remove('opacity-0');
                toast.classList.add('opacity-100');
                setTimeout(function() {
                    toast.classList.remove('opacity-100');
                    toast.classList.add('opacity-0');
                }, 2800);
            };

            // Inisialisasi
            var gameClient = new TebakAngkaClient();
            var container3D = document.getElementById('gq3d');
            if (typeof GuessQuiz3D === 'function') {
                new GuessQuiz3D({ container: container3D, game: gameClient });
            }
            gameClient.start();
        })();
    </script>
    @include('game.partials.peek-client')
@include('partials.student-presence')
</body>
</html>

