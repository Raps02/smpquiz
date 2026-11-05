<!-- ==========================================================================
     MODAL EVALUASI & HASIL BELAJAR SISWA (Statistik, Ranking, dan Evaluasi)
     Sesuai Standar UI-Experience: Material 3, Mobbin, Skiper UI, 21st.dev
     ========================================================================== -->
<div id="studentEvaluationModal" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true" aria-labelledby="evalModalTitle">
    <!-- Backdrop Blur -->
    <div class="absolute inset-0 bg-slate-950/85 backdrop-blur-md"></div>

    <!-- Modal Card Box -->
    <div class="relative w-full max-w-lg max-h-[92vh] overflow-y-auto rounded-3xl bg-slate-900 border border-slate-700/80 shadow-[0_25px_60px_-15px_rgba(4,120,87,0.35)] text-white p-4 sm:p-6 space-y-4 sm:space-y-5 custom-scrollbar transform scale-95 transition-transform duration-300">
        
        <!-- Header & Trophy Visual -->
        <div class="text-center space-y-2">
            <div class="relative w-20 h-20 sm:w-24 sm:h-24 mx-auto flex items-center justify-center">
                <div class="absolute inset-0 rounded-3xl bg-gradient-to-tr from-amber-500/20 via-emerald-500/20 to-teal-500/30 blur-xl animate-pulse"></div>
                <div class="relative w-18 h-18 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-b from-slate-800 to-slate-900 border-2 border-amber-400/80 flex items-center justify-center shadow-lg shadow-amber-500/20">
                    <span id="evalTrophyEmoji" class="text-4xl sm:text-5xl select-none">🏆</span>
                </div>
            </div>

            <div>
                <span id="evalPredicateBadge" class="inline-block text-[10px] sm:text-[11px] font-black uppercase tracking-widest px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 shadow-sm">
                    Misi Selesai Tuntas
                </span>
                <h2 id="evalModalTitle" class="text-xl sm:text-2xl font-black text-white tracking-tight mt-1">
                    Hasil Pembelajaran Kuis
                </h2>
                <p id="evalStudentSubtitle" class="text-xs text-slate-400 font-medium">
                    Pencapaian belajar untuk <span class="text-amber-300 font-bold" id="evalStudentNameDisplay">{{ $playerName ?? 'Siswa' }}</span>
                </p>
            </div>
        </div>

        <!-- Skor permainan (opsional, hanya terlihat oleh murid; guru melihat nilai kuis) -->
        <div id="evalGameScoreWrap" class="hidden p-3 rounded-2xl bg-slate-950/80 border border-sky-500/30 flex items-center justify-between gap-3">
            <div>
                <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider" id="evalGameScoreLabel">Skor Permainan</span>
                <span class="text-[10px] text-slate-500 block">Hanya terlihat olehmu. Guru melihat nilai kuis di bawah.</span>
            </div>
            <span class="text-xl font-black font-mono text-sky-300" id="evalGameScoreValue">0</span>
        </div>

        <!-- Bento Grid Statistik Utama -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-2.5">
            <!-- 1. Skor Akhir -->
            <div class="p-3 rounded-2xl bg-slate-950/80 border border-amber-500/30 text-center space-y-0.5 shadow-sm">
                <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Skor Akhir</span>
                <span class="text-lg sm:text-xl font-black font-mono text-amber-300" id="evalStatScore">0</span>
                <span class="text-[9px] text-amber-400/70 block">Poin Prestasi</span>
            </div>

            <!-- 2. Peringkat (Ranking) -->
            <div class="p-3 rounded-2xl bg-slate-950/80 border border-emerald-500/30 text-center space-y-0.5 shadow-sm">
                <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Peringkat</span>
                <span class="text-lg sm:text-xl font-black font-mono text-emerald-400" id="evalStatRank">#1</span>
                <span class="text-[9px] text-emerald-400/70 block" id="evalStatRankTotal">dari 1 Siswa</span>
            </div>

            <!-- 3. Akurasi Jawaban -->
            <div class="p-3 rounded-2xl bg-slate-950/80 border border-cyan-500/30 text-center space-y-0.5 shadow-sm">
                <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Akurasi</span>
                <span class="text-lg sm:text-xl font-black font-mono text-cyan-300" id="evalStatAccuracy">100%</span>
                <span class="text-[9px] text-cyan-400/70 block" id="evalStatCorrectFraction">0/0 Benar</span>
            </div>

            <!-- 4. Total Task/Soal Selesai -->
            <div class="p-3 rounded-2xl bg-slate-950/80 border border-purple-500/30 text-center space-y-0.5 shadow-sm">
                <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Task Kuis</span>
                <span class="text-lg sm:text-xl font-black font-mono text-purple-300" id="evalStatTasks">0</span>
                <span class="text-[9px] text-purple-400/70 block">Soal Tuntas</span>
            </div>
        </div>

        <!-- Evaluasi & Analisis Pembelajaran Personal -->
        <div class="p-4 rounded-2xl bg-slate-950/90 border border-slate-800 space-y-2">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                </div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-200">Evaluasi Guru & Analisis Mandiri</h3>
            </div>
            
            <p id="evalFeedbackText" class="text-xs text-slate-300 leading-relaxed">
                Luar biasa! Seluruh butir soal berhasil kamu tuntaskan dengan sangat baik. Terus pertahankan semangat dan konsentrasi belajarmu di kelas!
            </p>

            <div id="evalRecommendationWrap" class="pt-2 border-t border-slate-800/80 flex items-start gap-2">
                <i data-lucide="lightbulb" class="w-3.5 h-3.5 text-amber-400 shrink-0 mt-0.5"></i>
                <p id="evalRecommendationText" class="text-[11px] text-slate-400">
                    Rekomendasi: Pelajari kembali butir soal dengan derajat kesulitan tinggi untuk memperkuat pemahaman konsep.
                </p>
            </div>
        </div>

        <!-- Review Pembahasan Butir Soal (Opsional Accordion) -->
        <div id="evalReviewAccordionWrap" class="space-y-1.5 hidden">
            <button type="button" id="btnToggleEvalReview" class="w-full flex items-center justify-between p-3 rounded-xl bg-slate-800/80 hover:bg-slate-800 border border-slate-700/80 text-xs font-bold text-slate-300 transition-colors">
                <span class="flex items-center gap-2">
                    <i data-lucide="list-checks" class="w-4 h-4 text-emerald-400"></i>
                    <span>Tinjau Pembahasan Soal (<span id="evalReviewCount">0</span> Soal)</span>
                </span>
                <i data-lucide="chevron-down" id="evalReviewChevron" class="w-4 h-4 transition-transform duration-200"></i>
            </button>
            <div id="evalReviewContent" class="space-y-2 max-h-48 overflow-y-auto pr-1 hidden">
                <!-- Render list via JS -->
            </div>
        </div>

        <!-- Tombol Selesai & Kembali ke Landing Page (Sesuai Permintaan User) -->
        <div class="pt-1">
            @php
                // Sesi asli: tombol Selesai menandai murid selesai di server (tidak bisa masuk lagi & mengulang).
                $evalRoomCode = (string) ($room->code ?? $room->room_code ?? session('room_code') ?? '');
            @endphp
            @if($evalRoomCode !== '' && $evalRoomCode !== 'DEMO99')
            <form method="POST" action="{{ route('game.finish', ['room_code' => $evalRoomCode]) }}" class="m-0">
                @csrf
                <button type="submit" id="btnEvaluationExitLanding" class="group relative w-full py-3.5 px-6 rounded-2xl bg-gradient-to-r from-brand-emerald via-emerald-600 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-extrabold text-xs sm:text-sm text-center shadow-lg shadow-emerald-500/25 flex items-center justify-center gap-2 transition-all active:scale-[0.98]">
                    <i data-lucide="home" class="w-4 h-4 transition-transform duration-200 group-hover:scale-110"></i>
                    <span>Selesai & Kembali ke Beranda</span>
                </button>
            </form>
            @else
            <a href="{{ url('/') }}" id="btnEvaluationExitLanding" class="group relative w-full py-3.5 px-6 rounded-2xl bg-gradient-to-r from-brand-emerald via-emerald-600 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-extrabold text-xs sm:text-sm text-center shadow-lg shadow-emerald-500/25 flex items-center justify-center gap-2 transition-all active:scale-[0.98]">
                <i data-lucide="home" class="w-4 h-4 transition-transform duration-200 group-hover:scale-110"></i>
                <span>Selesai & Kembali ke Beranda</span>
            </a>
            @endif
            <p class="text-[10px] text-center text-slate-500 font-medium mt-2">
                Nilai dan catatan evaluasi otomatis tersimpan ke rekap penilaian guru.
            </p>
        </div>

    </div>
</div>

<!-- ==========================================================================
     MODAL NOTIFIKASI SESI DITUTUP OLEH GURU (Auto-Redirect ke Landing Page)
     ========================================================================== -->
<div id="sessionClosedModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-950/90 backdrop-blur-md"></div>
    <div class="relative w-full max-w-sm rounded-3xl bg-slate-900 border-2 border-amber-500/80 shadow-2xl p-6 text-center space-y-4 transform scale-95 transition-transform duration-300">
        <div class="w-16 h-16 rounded-2xl mx-auto bg-amber-500/20 border border-amber-400/50 flex items-center justify-center text-3xl">
            🛑
        </div>
        <div>
            <h3 class="text-lg font-black text-white">Sesi Permainan Ditutup</h3>
            <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                Guru telah menyelesaikan sesi permainan kuis ini. Seluruh progres dan nilai telah tercatat di rekap kelas.
            </p>
        </div>
        <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-[11px] text-amber-300 font-bold flex items-center justify-center gap-2">
            <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
            <span>Mengalihkan ke beranda dalam <span id="sessionClosedCountdown">3</span> detik...</span>
        </div>
        <a href="{{ url('/') }}" class="inline-flex w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold items-center justify-center gap-1.5 transition-colors">
            <span>Beralih Sekarang</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>
</div>

<!-- ==========================================================================
     VANILLA JAVASCRIPT HELPER ENGINE (Global Window Methods)
     ========================================================================== -->
<script>
(function() {
    let closedRedirectTimer = null;

    /**
     * Menampilkan Modal Evaluasi Akhir untuk Siswa.
     * @param {Object} data { score, totalQuestions, totalCount, correctCount, rank, totalStudents, totalParticipants, answers, questions, studentName }
     */
    window.showStudentEvaluationModal = function(data = {}) {
        const modal = document.getElementById('studentEvaluationModal');
        if (!modal) return;

        const rawAnswers = Array.isArray(data.answers) ? data.answers : (Array.isArray(data.questions) ? data.questions : []);
        const totalQ = Math.max(1, parseInt(data.totalQuestions, 10) || parseInt(data.totalCount, 10) || (rawAnswers.length > 0 ? rawAnswers.length : 1));
        const correct = Math.max(0, parseInt(data.correctCount, 10) || (rawAnswers.length > 0 ? rawAnswers.filter(a => Boolean(a.isCorrect !== undefined ? a.isCorrect : (a.benar !== undefined ? a.benar : a.is_correct))).length : 0));
        const score = parseInt(data.score, 10) || (correct * 100);
        const rank = parseInt(data.rank, 10) || parseInt(data.my_rank, 10) || 1;
        const totalP = Math.max(rank, parseInt(data.totalStudents, 10) || parseInt(data.totalParticipants, 10) || parseInt(data.total_participants, 10) || 1);
        const accuracyPct = Math.min(100, Math.round((correct / totalQ) * 100));

        // Update Elemen DOM
        const elName = document.getElementById('evalStudentNameDisplay');
        const elScore = document.getElementById('evalStatScore');
        const elRank = document.getElementById('evalStatRank');
        const elRankTotal = document.getElementById('evalStatRankTotal');
        const elAcc = document.getElementById('evalStatAccuracy');
        const elFraction = document.getElementById('evalStatCorrectFraction');
        const elTasks = document.getElementById('evalStatTasks');
        const elPredicate = document.getElementById('evalPredicateBadge');
        const elEmoji = document.getElementById('evalTrophyEmoji');
        const elFeedback = document.getElementById('evalFeedbackText');
        const elRec = document.getElementById('evalRecommendationText');

        if (elName && data.studentName) elName.textContent = data.studentName;
        if (elScore) elScore.textContent = score.toLocaleString('id-ID');
        if (elRank) elRank.textContent = `#${rank}`;
        if (elRankTotal) elRankTotal.textContent = `dari ${totalP} Siswa`;
        if (elAcc) elAcc.textContent = `${accuracyPct}%`;
        if (elFraction) elFraction.textContent = `${correct}/${totalQ} Benar`;
        if (elTasks) elTasks.textContent = `${totalQ}`;

        const gameWrap = document.getElementById('evalGameScoreWrap');
        if (gameWrap && data.gameScore !== undefined) {
            gameWrap.classList.remove('hidden');
            const gameLabel = document.getElementById('evalGameScoreLabel');
            const gameValue = document.getElementById('evalGameScoreValue');
            if (gameLabel && data.gameLabel) gameLabel.textContent = data.gameLabel;
            if (gameValue) gameValue.textContent = (parseInt(data.gameScore, 10) || 0).toLocaleString('id-ID');
        }

        // Predikat & Analisis Pedagogik
        if (accuracyPct >= 85) {
            if (elPredicate) {
                elPredicate.textContent = 'HASIL SANGAT MEMUASKAN 🌟';
                elPredicate.className = 'inline-block text-[10px] sm:text-[11px] font-black uppercase tracking-widest px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 shadow-sm';
            }
            if (elEmoji) elEmoji.textContent = '🏆';
            if (elFeedback) {
                elFeedback.textContent = 'Istimewa! Kamu menguasai materi ini dengan pemahaman yang sangat kuat dan presisi. Ketangkasanmu dalam menjawab patut diacungi jempol.';
            }
            if (elRec) {
                elRec.textContent = 'Rekomendasi: Siap melangkah ke materi pengayaan atau tantangan kuis tingkat lanjut berikutnya.';
            }
        } else if (accuracyPct >= 60) {
            if (elPredicate) {
                elPredicate.textContent = 'PEMAHAMAN BAIK & TUNTAS 👍';
                elPredicate.className = 'inline-block text-[10px] sm:text-[11px] font-black uppercase tracking-widest px-3 py-1 rounded-full bg-sky-500/20 border border-sky-400/40 text-sky-300 shadow-sm';
            }
            if (elEmoji) elEmoji.textContent = '🥈';
            if (elFeedback) {
                elFeedback.textContent = 'Bagus sekali! Mayoritas butir soal berhasil kamu pecahkan. Tingkatkan ketelitian pada opsi pengecoh agar nilaimu semakin optimal.';
            }
            if (elRec) {
                elRec.textContent = 'Rekomendasi: Periksa kembali catatan materi pada butir soal yang keliru sebelum evaluasi formatif berikutnya.';
            }
        } else {
            if (elPredicate) {
                elPredicate.textContent = 'TERUS BERJUANG & BELAJAR 💪';
                elPredicate.className = 'inline-block text-[10px] sm:text-[11px] font-black uppercase tracking-widest px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/40 text-amber-300 shadow-sm';
            }
            if (elEmoji) elEmoji.textContent = '🎯';
            if (elFeedback) {
                elFeedback.textContent = 'Tetap semangat! Kuis ini menjadi sarana belajar yang baik untuk mengenali konsep mana saja yang butuh latihan lebih banyak.';
            }
            if (elRec) {
                elRec.textContent = 'Rekomendasi: Diskusikan materi yang belum kamu pahami bersama guru pengampu atau teman sekelas.';
            }
        }

        // Review Butir Soal (Jika disediakan)
        const reviewWrap = document.getElementById('evalReviewAccordionWrap');
        const reviewList = document.getElementById('evalReviewContent');
        const reviewCount = document.getElementById('evalReviewCount');

        if (rawAnswers.length > 0 && reviewWrap && reviewList) {
            reviewWrap.classList.remove('hidden');
            if (reviewCount) reviewCount.textContent = rawAnswers.length;

            reviewList.innerHTML = rawAnswers.map((item, idx) => {
                const isRight = Boolean(item.isCorrect !== undefined ? item.isCorrect : (item.benar !== undefined ? item.benar : item.is_correct));
                const qText = item.question || item.soal || `Soal #${idx + 1}`;
                const chosen = item.selectedOption || item.jawaban_user || item.pilihan || '';
                const correctKey = item.correctKey || item.kunci_jawaban || item.kunci || '';
                const exp = item.explanation || item.pembahasan || '';
                return `
                    <div class="p-2.5 rounded-xl border ${isRight ? 'bg-emerald-950/30 border-emerald-500/30 text-emerald-200' : 'bg-rose-950/30 border-rose-500/30 text-rose-200'} text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-bold">#${idx + 1}. ${escapeHtml(qText)}</span>
                            <span class="font-mono font-black shrink-0 px-1.5 py-0.5 rounded text-[10px] ${isRight ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300'}">${isRight ? 'BENAR ✓' : 'SALAH ✗'}</span>
                        </div>
                        ${chosen ? `<div class="text-[11px] text-slate-300 mt-1">Jawabanmu: <span class="font-bold">${escapeHtml(chosen)}</span></div>` : ''}
                        ${correctKey ? `<div class="text-[11px] text-emerald-300">Kunci Benar: <span class="font-bold">${escapeHtml(correctKey)}</span></div>` : ''}
                        ${exp ? `<p class="text-[10px] text-slate-400 mt-1 italic">${escapeHtml(exp)}</p>` : ''}
                    </div>
                `;
            }).join('');
        }

        // Tampilkan Modal
        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            const card = modal.querySelector('.relative.w-full');
            if (card) {
                card.classList.remove('scale-95');
                card.classList.add('scale-100');
            }
        });

        // Trigger Confetti jika fungsi tersedia
        if (typeof confetti === 'function') {
            confetti({
                particleCount: 100,
                spread: 70,
                origin: { y: 0.6 }
            });
        }

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    };

    /**
     * Menampilkan Notifikasi Sesi Ditutup oleh Guru & Auto-Redirect ke Landing Page.
     */
    window.showSessionClosedModal = function(redirectDelaySeconds = 3) {
        if (closedRedirectTimer) return; // Mencegah duplikasi

        const modal = document.getElementById('sessionClosedModal');
        const countdownEl = document.getElementById('sessionClosedCountdown');
        let remaining = redirectDelaySeconds;

        if (modal) {
            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                const card = modal.querySelector('.relative.w-full');
                if (card) card.classList.remove('scale-95');
            });
        }

        closedRedirectTimer = setInterval(() => {
            remaining--;
            if (countdownEl) countdownEl.textContent = remaining;
            if (remaining <= 0) {
                clearInterval(closedRedirectTimer);
                window.location.href = "{{ url('/') }}";
            }
        }, 1000);
    };

    // Accordion Toggle Handler
    document.addEventListener('DOMContentLoaded', () => {
        const btnToggle = document.getElementById('btnToggleEvalReview');
        const content = document.getElementById('evalReviewContent');
        const chevron = document.getElementById('evalReviewChevron');

        if (btnToggle && content) {
            btnToggle.addEventListener('click', () => {
                const isHidden = content.classList.contains('hidden');
                if (isHidden) {
                    content.classList.remove('hidden');
                    if (chevron) chevron.classList.add('rotate-180');
                } else {
                    content.classList.add('hidden');
                    if (chevron) chevron.classList.remove('rotate-180');
                }
            });
        }
    });

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }
})();
</script>
