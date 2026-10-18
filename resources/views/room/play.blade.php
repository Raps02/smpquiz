<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arena Kuis: {{ $room_code ?? '682910' }} - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@700;900&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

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
                            emeraldDark: '#064E3B',
                            yellow: '#EAB308',
                            yellowHover: '#CA8A04',
                            dark: '#0F172A',
                            surface: '#F8FAFC'
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-900 font-sans text-brand-dark antialiased min-h-screen flex flex-col justify-between selection:bg-brand-emerald selection:text-white p-3 sm:p-5 relative select-none">

    <!-- Top Game Status Header: Progress, Skor & Streak -->
    <header class="max-w-2xl mx-auto w-full flex items-center justify-between py-2 px-1 text-white">
        <!-- Soal Indicator -->
        <div class="flex items-center gap-2">
            <span id="questionIndicatorText" class="px-3 py-1 rounded-full bg-slate-800 border border-slate-700 text-xs font-black tracking-wider uppercase text-slate-300">
                Soal 1 / {{ count($questions ?? [1]) }}
            </span>
            <span class="text-xs font-mono font-bold text-slate-400">PIN: {{ $room_code ?? '682910' }}</span>
        </div>

        <!-- Skor & Streak Combo Flame -->
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/20 border border-amber-500/30 text-amber-300 text-xs font-black">
                <span>🔥</span>
                <span id="streakIndicatorText">0x Streak</span>
            </div>
            <div class="font-mono text-sm sm:text-base font-black text-brand-yellow">
                <span id="playerScore">0</span> pts
            </div>
        </div>
    </header>

    <!-- Countdown Timer Bar Dinamis -->
    <div class="max-w-2xl mx-auto w-full my-2">
        <div class="flex items-center justify-between text-xs text-slate-400 font-mono font-bold mb-1 px-1">
            <span>Sisa Waktu:</span>
            <span id="timerText" class="text-emerald-400 font-black">20s</span>
        </div>
        <div class="w-full bg-slate-800 rounded-full h-2.5 overflow-hidden border border-slate-700">
            <div id="timerProgress" class="bg-brand-emerald h-full rounded-full transition-all duration-1000 ease-linear w-full"></div>
        </div>
    </div>

    <!-- Main Playing Area: Question Prompt Card & 4 Answer Buttons -->
    <main class="max-w-2xl mx-auto w-full flex-grow flex flex-col justify-between py-2 sm:py-4 gap-4">
        
        <!-- Question Card -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-xl border border-slate-200 text-center flex flex-col items-center justify-center min-h-[160px] sm:min-h-[200px]">
            <div id="questionImageContainer" class="hidden mb-3 max-h-52 overflow-hidden rounded-2xl border border-slate-100 flex items-center justify-center p-1 bg-slate-50">
                <img id="questionImageElement" src="" alt="Gambar Soal Siswa" class="max-h-48 w-auto object-contain rounded-xl shadow-xs">
            </div>
            <h2 id="questionPromptText" class="text-lg sm:text-2xl font-black text-slate-900 leading-snug">
                Memuat butir pertanyaan...
            </h2>
        </div>

        <!-- 4 Vibrant Skiper UI Answer Buttons (Touch Targets >= 64px) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 flex-1">
            
            <!-- Tombol Opsi 1: Merah Segitiga ▲ -->
            <button type="button" id="btnOptionA" class="answer-btn group relative min-h-[80px] sm:min-h-[110px] p-4 bg-rose-500 hover:bg-rose-600 active:scale-95 text-white font-black text-base sm:text-xl rounded-2xl sm:rounded-3xl shadow-lg shadow-rose-500/20 transition-all flex items-center justify-between border-2 border-rose-400/40" data-answer="A">
                <span class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-lg shrink-0">
                    ▲
                </span>
                <span id="btnTextA" class="flex-1 text-center font-extrabold pr-4 truncate">Opsi A</span>
                <div class="w-6 h-6 rounded-full border-2 border-white/40 flex items-center justify-center shrink-0 check-indicator opacity-0 group-hover:opacity-100">
                    ✓
                </div>
            </button>

            <!-- Tombol Opsi 2: Biru Belah Ketupat ◆ -->
            <button type="button" id="btnOptionB" class="answer-btn group relative min-h-[80px] sm:min-h-[110px] p-4 bg-blue-500 hover:bg-blue-600 active:scale-95 text-white font-black text-base sm:text-xl rounded-2xl sm:rounded-3xl shadow-lg shadow-blue-500/20 transition-all flex items-center justify-between border-2 border-blue-400/40" data-answer="B">
                <span class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-lg shrink-0">
                    ◆
                </span>
                <span id="btnTextB" class="flex-1 text-center font-extrabold pr-4 truncate">Opsi B</span>
                <div class="w-6 h-6 rounded-full border-2 border-white/40 flex items-center justify-center shrink-0 check-indicator opacity-0 group-hover:opacity-100">
                    ✓
                </div>
            </button>

            <!-- Tombol Opsi 3: Kuning Lingkaran ● -->
            <button type="button" id="btnOptionC" class="answer-btn group relative min-h-[80px] sm:min-h-[110px] p-4 bg-amber-500 hover:bg-amber-600 active:scale-95 text-white font-black text-base sm:text-xl rounded-2xl sm:rounded-3xl shadow-lg shadow-yellow-500/20 transition-all flex items-center justify-between border-2 border-amber-400/40" data-answer="C">
                <span class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-lg shrink-0">
                    ●
                </span>
                <span id="btnTextC" class="flex-1 text-center font-extrabold pr-4 truncate">Opsi C</span>
                <div class="w-6 h-6 rounded-full border-2 border-white/40 flex items-center justify-center shrink-0 check-indicator opacity-0 group-hover:opacity-100">
                    ✓
                </div>
            </button>

            <!-- Tombol Opsi 4: Hijau Kotak ■ -->
            <button type="button" id="btnOptionD" class="answer-btn group relative min-h-[80px] sm:min-h-[110px] p-4 bg-emerald-500 hover:bg-emerald-600 active:scale-95 text-white font-black text-base sm:text-xl rounded-2xl sm:rounded-3xl shadow-lg shadow-emerald-500/20 transition-all flex items-center justify-between border-2 border-emerald-400/40" data-answer="D">
                <span class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-lg shrink-0">
                    ■
                </span>
                <span id="btnTextD" class="flex-1 text-center font-extrabold pr-4 truncate">Opsi D</span>
                <div class="w-6 h-6 rounded-full border-2 border-white/40 flex items-center justify-center shrink-0 check-indicator opacity-0 group-hover:opacity-100">
                    ✓
                </div>
            </button>

        </div>
    </main>

    <!-- Feedback Modal Dialog (Private AI Feedback - rulesgame.md) -->
    <div id="feedbackModal" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300 p-4">
        <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md"></div>
        
        <div id="feedbackCard" class="bg-white rounded-3xl p-6 sm:p-8 max-w-sm w-full text-center relative z-10 shadow-2xl transform scale-95 transition-transform duration-300">
            <div id="feedbackIconWrapper" class="w-20 h-20 rounded-full mx-auto flex items-center justify-center text-4xl mb-4 bg-emerald-100 text-emerald-600">
                🎉
            </div>

            <h3 id="feedbackTitle" class="text-2xl font-black text-slate-900">
                LUAR BIASA! BENAR
            </h3>
            <p id="feedbackSubtitle" class="text-sm font-bold text-emerald-600 mt-1">
                +950 Poin Ditambahkan!
            </p>

            <!-- Kotak Penjelasan Privat AI -->
            <div class="mt-4 p-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs text-slate-700 text-left space-y-1">
                <span class="font-black text-brand-emerald flex items-center gap-1.5 text-[10px] uppercase tracking-wider">
                    <i data-lucide="cpu" class="w-3 h-3 text-brand-emerald" aria-hidden="true"></i>
                    Bimbingan AI Privat:
                </span>
                <p id="feedbackExplanationText" class="text-xs text-slate-600 leading-relaxed">
                    Pembahasan konsep jawaban...
                </p>
            </div>

            <div class="mt-6 flex items-center justify-center gap-3">
                <a href="{{ url('/') }}" class="min-h-[44px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                    Keluar Sesi
                </a>
                <button type="button" id="btnNextQuestion" class="min-h-[44px] px-6 py-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-black rounded-xl transition-transform active:scale-95 shadow-sm">
                    Soal Berikutnya ➔
                </button>
            </div>
        </div>
    </div>

    <!-- Pure Vanilla JS Game Runner -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            const QUESTIONS = @json($questions ?? []);
            let currentQuestionIdx = 0;
            let currentScore = 0;
            let currentStreak = 0;
            let timerInterval = null;
            let totalTime = 20;
            let timeLeft = 20;
            let answered = false;

            const questionIndicator = document.getElementById('questionIndicatorText');
            const streakIndicator = document.getElementById('streakIndicatorText');
            const playerScoreEl = document.getElementById('playerScore');
            const timerText = document.getElementById('timerText');
            const timerProgress = document.getElementById('timerProgress');
            const questionPrompt = document.getElementById('questionPromptText');

            const btnA = document.getElementById('btnOptionA');
            const btnB = document.getElementById('btnOptionB');
            const btnC = document.getElementById('btnOptionC');
            const btnD = document.getElementById('btnOptionD');
            const textA = document.getElementById('btnTextA');
            const textB = document.getElementById('btnTextB');
            const textC = document.getElementById('btnTextC');
            const textD = document.getElementById('btnTextD');

            const feedbackModal = document.getElementById('feedbackModal');
            const feedbackCard = document.getElementById('feedbackCard');
            const feedbackIconWrapper = document.getElementById('feedbackIconWrapper');
            const feedbackTitle = document.getElementById('feedbackTitle');
            const feedbackSubtitle = document.getElementById('feedbackSubtitle');
            const feedbackExpText = document.getElementById('feedbackExplanationText');
            const btnNext = document.getElementById('btnNextQuestion');

            function startTimer(duration) {
                clearInterval(timerInterval);
                totalTime = duration || 20;
                timeLeft = totalTime;

                function updateTimerUi() {
                    if (timerText) timerText.textContent = `${timeLeft}s`;
                    if (timerProgress) {
                        const pct = Math.max(0, (timeLeft / totalTime) * 100);
                        timerProgress.style.width = `${pct}%`;
                        if (pct < 25) {
                            timerProgress.className = 'bg-rose-500 h-full rounded-full transition-all duration-1000 ease-linear';
                        } else if (pct < 50) {
                            timerProgress.className = 'bg-amber-500 h-full rounded-full transition-all duration-1000 ease-linear';
                        } else {
                            timerProgress.className = 'bg-brand-emerald h-full rounded-full transition-all duration-1000 ease-linear';
                        }
                    }
                }

                updateTimerUi();

                timerInterval = setInterval(() => {
                    if (answered) {
                        clearInterval(timerInterval);
                        return;
                    }

                    timeLeft--;
                    updateTimerUi();

                    if (timeLeft <= 0) {
                        clearInterval(timerInterval);
                        onTimeUp();
                    }
                }, 1000);
            }

            function loadQuestion(idx) {
                if (!QUESTIONS || QUESTIONS.length === 0 || !QUESTIONS[idx]) {
                    if (questionPrompt) questionPrompt.textContent = 'Tidak ada butir soal dalam paket kuis ini.';
                    return;
                }

                answered = false;
                const q = QUESTIONS[idx];

                if (questionIndicator) {
                    questionIndicator.textContent = `Soal ${idx + 1} / ${QUESTIONS.length}`;
                }

                if (questionPrompt) {
                    questionPrompt.textContent = q.pertanyaan || 'Pertanyaan tidak tersedia.';
                }

                // Render gambar soal bila tersedia
                const qImg = q.gambar || q.image || '';
                const imgContainer = document.getElementById('questionImageContainer');
                const imgElement = document.getElementById('questionImageElement');
                if (imgContainer && imgElement) {
                    if (qImg) {
                        imgElement.src = qImg;
                        imgContainer.classList.remove('hidden');
                    } else {
                        imgElement.src = '';
                        imgContainer.classList.add('hidden');
                    }
                }

                const getOpt = (code) => {
                    if (Array.isArray(q.pilihan)) {
                        return q.pilihan.find(p => p.kode === code) || { teks: '-', penjelasan: '', benar: false };
                    }
                    return { teks: '-', penjelasan: '', benar: false };
                };

                const optA = getOpt('A');
                const optB = getOpt('B');
                const optC = getOpt('C');
                const optD = getOpt('D');

                const key = q.kunci || (optA.benar ? 'A' : optB.benar ? 'B' : optC.benar ? 'C' : optD.benar ? 'D' : 'A');

                if (textA) textA.textContent = optA.teks;
                if (textB) textB.textContent = optB.teks;
                if (textC) textC.textContent = optC.teks;
                if (textD) textD.textContent = optD.teks;

                btnA.setAttribute('data-correct', key === 'A' || optA.benar ? 'true' : 'false');
                btnA.setAttribute('data-explanation', optA.penjelasan || q.pembahasan || 'Pilihan ini tepat!');

                btnB.setAttribute('data-correct', key === 'B' || optB.benar ? 'true' : 'false');
                btnB.setAttribute('data-explanation', optB.penjelasan || q.pembahasan || 'Kurang tepat.');

                btnC.setAttribute('data-correct', key === 'C' || optC.benar ? 'true' : 'false');
                btnC.setAttribute('data-explanation', optC.penjelasan || q.pembahasan || 'Kurang tepat.');

                btnD.setAttribute('data-correct', key === 'D' || optD.benar ? 'true' : 'false');
                btnD.setAttribute('data-explanation', optD.penjelasan || q.pembahasan || 'Kurang tepat.');

                startTimer(q.durasi || 20);
            }

            function onAnswerClicked(btn) {
                if (answered) return;
                answered = true;
                clearInterval(timerInterval);

                const isCorrect = btn.getAttribute('data-correct') === 'true';
                const explanation = btn.getAttribute('data-explanation') || 'Periksa konsep materi kembali!';

                if (feedbackExpText) feedbackExpText.textContent = explanation;

                if (isCorrect) {
                    currentStreak++;
                    const speedBonus = Math.max(0, timeLeft * 15);
                    const streakBonus = currentStreak > 1 ? (currentStreak * 50) : 0;
                    const pointsGained = 750 + speedBonus + streakBonus;
                    currentScore += pointsGained;

                    feedbackIconWrapper.className = 'w-20 h-20 rounded-full mx-auto flex items-center justify-center text-4xl mb-4 bg-emerald-100 text-emerald-600';
                    feedbackIconWrapper.textContent = '🎉';
                    feedbackTitle.textContent = 'LUAR BIASA! BENAR';
                    feedbackSubtitle.textContent = `+${pointsGained.toLocaleString()} Poin Ditambahkan!`;
                    feedbackSubtitle.className = 'text-sm font-bold text-emerald-600 mt-1';
                } else {
                    currentStreak = 0;
                    const correctBtn = [btnA, btnB, btnC, btnD].find(b => b.getAttribute('data-correct') === 'true');
                    const correctLetter = correctBtn ? correctBtn.getAttribute('data-answer') : 'A';

                    feedbackIconWrapper.className = 'w-20 h-20 rounded-full mx-auto flex items-center justify-center text-4xl mb-4 bg-rose-100 text-rose-600';
                    feedbackIconWrapper.textContent = '💡';
                    feedbackTitle.textContent = 'KURANG TEPAT';
                    feedbackSubtitle.textContent = `Kunci jawaban yang tepat adalah opsi ${correctLetter}`;
                    feedbackSubtitle.className = 'text-sm font-bold text-rose-600 mt-1';
                }

                if (playerScoreEl) playerScoreEl.textContent = currentScore.toLocaleString();
                if (streakIndicator) streakIndicator.textContent = `${currentStreak}x Streak`;

                // Update text tombol next jika ini soal terakhir
                if (btnNext) {
                    if (currentQuestionIdx >= QUESTIONS.length - 1) {
                        btnNext.textContent = 'Lihat Hasil Akhir ➔';
                    } else {
                        btnNext.textContent = 'Soal Berikutnya ➔';
                    }
                }

                showFeedbackModal();
            }

            function onTimeUp() {
                if (answered) return;
                answered = true;
                currentStreak = 0;

                const correctBtn = [btnA, btnB, btnC, btnD].find(b => b.getAttribute('data-correct') === 'true');
                const correctLetter = correctBtn ? correctBtn.getAttribute('data-answer') : 'A';
                const explanation = correctBtn ? correctBtn.getAttribute('data-explanation') : 'Waktu telah habis!';

                if (feedbackExpText) feedbackExpText.textContent = explanation;

                feedbackIconWrapper.className = 'w-20 h-20 rounded-full mx-auto flex items-center justify-center text-4xl mb-4 bg-amber-100 text-amber-600';
                feedbackIconWrapper.textContent = '⏰';
                feedbackTitle.textContent = 'WAKTU HABIS';
                feedbackSubtitle.textContent = `Kunci jawaban yang tepat adalah opsi ${correctLetter}`;
                feedbackSubtitle.className = 'text-sm font-bold text-amber-600 mt-1';

                if (streakIndicator) streakIndicator.textContent = `0x Streak`;
                showFeedbackModal();
            }

            function showFeedbackModal() {
                feedbackModal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    feedbackModal.classList.remove('opacity-0');
                    feedbackModal.classList.add('opacity-100');
                    feedbackCard.classList.remove('scale-95');
                    feedbackCard.classList.add('scale-100');
                });
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }

            function hideFeedbackModal() {
                feedbackModal.classList.remove('opacity-100');
                feedbackModal.classList.add('opacity-0');
                feedbackCard.classList.remove('scale-100');
                feedbackCard.classList.add('scale-95');
                setTimeout(() => {
                    feedbackModal.classList.add('hidden');
                }, 300);
            }

            [btnA, btnB, btnC, btnD].forEach(btn => {
                btn?.addEventListener('click', () => onAnswerClicked(btn));
            });

            btnNext?.addEventListener('click', () => {
                hideFeedbackModal();
                if (currentQuestionIdx < QUESTIONS.length - 1) {
                    currentQuestionIdx++;
                    loadQuestion(currentQuestionIdx);
                } else {
                    // Selesai kuis
                    setTimeout(() => {
                        feedbackIconWrapper.className = 'w-20 h-20 rounded-full mx-auto flex items-center justify-center text-4xl mb-4 bg-yellow-100 text-yellow-600';
                        feedbackIconWrapper.textContent = '🏆';
                        feedbackTitle.textContent = 'KUIS SELESAI!';
                        feedbackSubtitle.textContent = `Total Skor Akhir Anda: ${currentScore.toLocaleString()} Poin`;
                        feedbackSubtitle.className = 'text-base font-extrabold text-brand-emerald mt-1';
                        if (feedbackExpText) {
                            feedbackExpText.textContent = `Hebat! Anda telah menyelesaikan seluruh ${QUESTIONS.length} butir soal dengan sangat baik.`;
                        }
                        btnNext.style.display = 'none';
                        showFeedbackModal();
                    }, 350);
                }
            });

            // Mulai Soal Pertama
            loadQuestion(0);
        });
    </script>
</body>
</html>
