<!-- ======================================================== -->
<!-- 1. MODAL TASK KUIS TERMINAL (Pengerjaan Soal Pilihan Ganda) -->
<!-- ======================================================== -->
<div id="modalTaskQuiz" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200 p-3 sm:p-5" role="dialog" aria-modal="true">
    <!-- Backdrop Blur -->
    <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md" id="taskBackdrop"></div>

    <!-- Modal Terminal Box -->
    <div class="au-modal-terminal w-full max-w-xl mx-auto relative z-10 transform scale-95 transition-transform duration-200 overflow-hidden flex flex-col max-h-[92vh]" id="taskTerminalCard">
        
        <!-- Header Terminal: Lokasi Room & Status Task -->
        <div class="au-modal-header px-5 py-4 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-yellow-400/20 border border-yellow-400/40 text-yellow-300 flex items-center justify-center font-bold text-lg">
                    ⚡
                </div>
                <div>
                    <span class="text-[10px] uppercase tracking-widest text-yellow-400 font-mono font-bold block" id="modalTaskRoomSubtitle">
                        TASK: ELECTRICAL
                    </span>
                    <h3 class="text-base sm:text-lg font-black text-white leading-tight" id="modalTaskTitle">
                        Sambung Kabel & Pemecahan Soal
                    </h3>
                </div>
            </div>

            <button type="button" class="w-9 h-9 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center border border-slate-700 transition-colors" id="btnCloseTaskModal" aria-label="Tutup Task">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Terminal Body: Soal & 4 Opsi Jawaban -->
        <div class="p-5 sm:p-6 overflow-y-auto space-y-5 text-slate-100 flex-1">
            
            <!-- Question Box -->
            <div class="p-4 sm:p-5 rounded-2xl bg-slate-900 border-2 border-slate-700/80 shadow-inner">
                <div class="flex items-center justify-between text-[11px] text-slate-400 font-mono mb-2">
                    <span id="modalQuestionNumber" class="text-emerald-400 font-bold">SOAL #1</span>
                    <span>1 Poin Task</span>
                </div>
                <h4 id="modalQuestionText" class="text-base sm:text-lg font-extrabold text-white leading-relaxed">
                    Hasil dari (-12) + 7 × (-3) adalah...
                </h4>
            </div>

            <!-- 4 Opsi Jawaban Bergaya Tombol Among Us -->
            <div class="grid grid-cols-1 gap-2.5 sm:gap-3" id="modalOptionsContainer">
                <!-- Render dinamis via JS -->
            </div>

            <!-- Kotak Penjelasan Privat AI (Muncul saat sudah dijawab) -->
            <div id="modalExplanationBox" class="hidden p-4 rounded-2xl bg-slate-900/90 border border-slate-700 space-y-1.5 transition-all">
                <span class="text-[11px] uppercase tracking-wider font-black flex items-center gap-1.5" id="modalExplanationHeader">
                    <i data-lucide="cpu" class="w-3.5 h-3.5"></i>
                    Bimbingan Privat AI:
                </span>
                <p id="modalExplanationText" class="text-xs text-slate-300 leading-relaxed">
                    Jawaban Anda sudah dievaluasi.
                </p>
            </div>

        </div>

        <!-- Terminal Footer -->
        <div class="px-5 py-3.5 bg-slate-900/90 border-t border-slate-800 flex items-center justify-between shrink-0">
            <span class="text-[11px] text-slate-400 font-mono">
                Status: <span id="modalTerminalStatus" class="text-yellow-400 font-bold">Menunggu Input</span>
            </span>

            <button type="button" id="btnNextOrCloseTask" class="px-5 py-2.5 rounded-xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-black uppercase tracking-wider transition-transform active:scale-95 shadow-md flex items-center gap-1.5">
                <span>Lanjutkan</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </button>
        </div>

    </div>
</div>

<!-- ======================================================== -->
<!-- 2. MODAL CUSTOMIZER WARNA CREWMATE (10 Warna Klasik)     -->
<!-- ======================================================== -->
<div id="modalColorPicker" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200 p-4" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md" id="colorPickerBackdrop"></div>

    <div class="au-modal-terminal w-full max-w-md mx-auto relative z-10 transform scale-95 transition-transform duration-200 p-6 space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <div class="flex items-center gap-2">
                <span class="text-xl">🎨</span>
                <h3 class="text-lg font-black text-white">Pilih Warna Crewmate</h3>
            </div>
            <button type="button" class="text-slate-400 hover:text-white" id="btnCloseColorPicker">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Preview Karakter Crewmate -->
        <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800 flex flex-col items-center justify-center text-center">
            <div class="w-24 h-28 relative flex items-center justify-center">
                <canvas id="colorPreviewCanvas" width="96" height="112"></canvas>
            </div>
            <span class="text-sm font-black text-white mt-2" id="previewColorName">Merah (Red)</span>
            <span class="text-[11px] text-slate-400">Pilih warna pakaian astronot favoritmu</span>
        </div>

        <!-- Grid 10 Warna Among Us Klasik -->
        <div class="grid grid-cols-5 gap-3" id="colorPaletteGrid">
            <!-- Render dinamis via JS -->
        </div>

        <button type="button" id="btnConfirmColor" class="w-full py-3 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-black rounded-xl uppercase tracking-wider transition-transform active:scale-95 shadow-md">
            Gunakan Warna Ini
        </button>
    </div>
</div>

<!-- ======================================================== -->
<!-- 3. MODAL EMERGENCY MEETING (Pertemuan Darurat Diskusi)   -->
<!-- ======================================================== -->
<div id="modalEmergencyMeeting" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300 p-4" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-950/90 backdrop-blur-md" id="emergencyMeetingBackdrop"></div>

    <div class="au-modal-terminal w-full max-w-2xl mx-auto relative z-10 transform scale-95 transition-transform duration-300 p-6 sm:p-7 space-y-5 border-2 border-red-500/80 shadow-2xl">
        <!-- Emergency Sirens Header -->
        <div class="flex items-center justify-between pb-4 border-b border-red-500/30">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-red-600/30 border-2 border-red-500 text-red-400 flex items-center justify-center text-2xl animate-bounce">
                    🚨
                </div>
                <div>
                    <span class="text-[10px] uppercase font-mono font-black text-red-400 tracking-widest block">
                        AMONG US THE SKELD • SMP ISLAM PARUNG
                    </span>
                    <h3 class="text-lg sm:text-xl font-black text-white flex items-center gap-2">
                        <span>EMERGENCY MEETING DIPANGGIL!</span>
                    </h3>
                </div>
            </div>

            <div class="text-right">
                <span class="text-[10px] uppercase font-bold text-slate-400 block">Waktu Diskusi</span>
                <span id="meetingTimerText" class="font-mono text-base font-black text-amber-300">25s</span>
            </div>
        </div>

        <!-- Meeting Table: Crewmates Seated Around -->
        <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-slate-800 space-y-3">
            <div class="flex items-center justify-between text-xs text-slate-300 font-bold">
                <span class="flex items-center gap-2">
                    <i data-lucide="users" class="w-4 h-4 text-cyan-400"></i>
                    <span>Kru Astronot di Meja Pertemuan:</span>
                </span>
                <span class="text-[11px] text-yellow-400 font-mono" id="meetingCallerText">Dipanggil oleh: Guru / Murid</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 max-h-48 overflow-y-auto pr-1" id="meetingCrewGrid">
                <!-- Render dinamis crewmates list -->
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-red-950/40 border border-red-500/30 text-xs text-red-200 flex items-center gap-2.5">
            <span class="text-lg">📢</span>
            <p class="leading-relaxed">
                Pertemuan darurat! Guru sedang memberikan arahan atau membahas materi soal kuis. Tetap di meja pertemuan hingga sesi diskusi selesai.
            </p>
        </div>

        <div class="flex items-center justify-between pt-2">
            <span class="text-[11px] text-slate-400 font-mono">
                Status: <span class="text-emerald-400 font-bold">Diskusi Aktif</span>
            </span>
            <button type="button" id="btnCloseEmergencyMeeting" class="px-5 py-2.5 rounded-xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-black uppercase tracking-wider transition-transform active:scale-95 shadow-md flex items-center gap-2">
                <span>Kembali ke Eksplorasi</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- 4. MODAL SABOTASE DARURAT (Emergency Sabotage Countdown) -->
<!-- ======================================================== -->
<div id="modalSabotageQuiz" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200 p-4" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-red-950/85 backdrop-blur-md"></div>

    <div class="w-full max-w-lg mx-auto relative z-10 p-6 rounded-3xl bg-slate-950 border-3 border-red-500 shadow-2xl text-center space-y-4 animate-pulse">
        <div class="w-16 h-16 rounded-full mx-auto bg-red-600/30 border-2 border-red-500 flex items-center justify-center text-3xl">
            🚨
        </div>

        <div class="space-y-1">
            <span class="text-xs font-mono font-black text-red-400 uppercase tracking-widest block">
                PERINGATAN BAHAYA KRITIS
            </span>
            <h3 class="text-xl sm:text-2xl font-black text-white">
                Sabotase Reaktor & Oksigen Aktif!
            </h3>
            <p class="text-xs text-red-300">
                Waktu tersisa: <span id="sabotageModalTimer" class="font-mono font-bold text-amber-300">45 detik</span>. Jawab soal darurat untuk menstabilkan kapal!
            </p>
        </div>

        <!-- Soal Darurat -->
        <div class="p-4 rounded-2xl bg-slate-900 border border-red-500/50 text-left space-y-3">
            <h4 class="text-sm font-extrabold text-white" id="sabotageQuestionText">
                Stabilkan Reaktor! Berapakah hasil dari (-15) + 8 × 4?
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" id="sabotageOptionsContainer">
                <!-- Render via JS -->
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- 4. MODAL VICTORY (Kemenangan Selesai Semua Task)          -->
<!-- ======================================================== -->
<div id="modalVictory" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300 p-4" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-950/90 backdrop-blur-lg"></div>

    <div class="w-full max-w-md mx-auto relative z-10 p-7 rounded-3xl bg-slate-900 border-2 border-emerald-500 shadow-2xl text-center space-y-6">
        
        <!-- Victory Title Khas Among Us -->
        <div class="space-y-2">
            <div class="w-20 h-20 rounded-3xl mx-auto bg-emerald-500/20 border-2 border-emerald-400 flex items-center justify-center text-4xl shadow-lg">
                🏆
            </div>
            <h2 class="text-3xl sm:text-4xl font-black text-emerald-400 tracking-wider uppercase font-mono">
                VICTORY!
            </h2>
            <p class="text-xs text-slate-300">
                Semua task edukasi selesai dikerjakan! Kapal berhasil diselamatkan dari Impostor!
            </p>
        </div>

        <!-- Statistik Performa -->
        <div class="grid grid-cols-3 gap-2.5 p-4 rounded-2xl bg-slate-950 border border-slate-800 text-center">
            <div class="space-y-0.5">
                <span class="text-[10px] uppercase text-slate-400 font-bold block">Tasks</span>
                <span class="font-mono text-base font-black text-emerald-400" id="victoryTotalTasks">5/5</span>
            </div>
            <div class="space-y-0.5">
                <span class="text-[10px] uppercase text-slate-400 font-bold block">Akurasi</span>
                <span class="font-mono text-base font-black text-amber-400" id="victoryAccuracy">100%</span>
            </div>
            <div class="space-y-0.5">
                <span class="text-[10px] uppercase text-slate-400 font-bold block">Skor Akhir</span>
                <span class="font-mono text-base font-black text-cyan-400" id="victoryScore">500</span>
            </div>
        </div>

        <!-- Tombol Aksi Kemenangan -->
        <div class="flex items-center gap-3">
            <button type="button" id="btnPlayAgain" class="flex-1 py-3 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold rounded-xl transition-colors">
                Main Lagi
            </button>
            <a href="{{ isset($room->code) ? url('/dashboard') : route('games.index') }}" class="flex-1 py-3 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-black rounded-xl transition-transform active:scale-95 text-center shadow-md">
                Kembali ke Menu
            </a>
        </div>
    </div>
</div>
