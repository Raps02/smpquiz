<!-- Modal AI Question Generator (Grounded Gemini Prompt Specification) -->
<div id="modalAIGenerator" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true" aria-labelledby="modalAITitle">
    <!-- Backdrop Blur -->
    <div class="modalBackdropAI absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    
    <!-- Modal Dialog Content -->
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl mx-4 relative z-10 transform scale-95 transition-transform duration-300 overflow-hidden border border-slate-100 max-h-[92vh] flex flex-col" id="modalAIGeneratorCard">
        
        <!-- Header Modal -->
        <div class="px-6 sm:px-8 py-5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-slate-50/70">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-400 text-white flex items-center justify-center shadow-sm">
                    <i data-lucide="cpu" class="w-5 h-5 stroke-[2.5]" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 id="modalAITitle" class="text-base sm:text-lg font-extrabold text-slate-900 leading-tight">
                            Generator Soal AI 
                        </h3>
                    </div>
                    <p class="text-xs text-slate-500">Buat paket butir kuis SMP akurat dengan penjelasan personal otomatis untuk opsi salah</p>
                </div>
            </div>
            
            <button type="button" class="btnTutupModalAI min-w-[40px] min-h-[40px] flex items-center justify-center text-slate-400 hover:text-rose-600 transition-colors bg-white hover:bg-rose-50 rounded-xl border border-slate-200" aria-label="Tutup jendela generator AI">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>

        <!-- Body Modal: Form Input & State Pratinjau -->
        <div class="p-6 sm:p-8 space-y-6 overflow-y-auto flex-1">
            
            @php
                $modalUser = Auth::user();
                if (!isset($modalSubjects)) {
                    if (!$modalUser || $modalUser->role === 'admin') {
                        $modalSubjects = \App\Models\Subject::orderBy('name')->get();
                    } else {
                        $modalSubjects = $modalUser->approvedSubjects()->orderBy('name')->get();
                    }
                }
            @endphp

            @if($modalUser?->role === 'guru' && $modalSubjects->isEmpty())
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 flex items-start gap-3">
                    <i data-lucide="triangle-alert" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
                    <div class="text-xs">
                        <p class="font-bold">Anda belum memiliki mata pelajaran aktif yang disetujui Administrator.</p>
                        <p class="mt-0.5 text-amber-800">Ajukan mata pelajaran yang Anda ampu di menu Pengaturan Akun sebelum menggunakan Generator Soal AI.</p>
                    </div>
                </div>
            @endif

            <!-- Tahap 1: Form Input Guru (Sesuai rulesmembuatsoal.md) -->
            <form id="formAIGenerator" class="space-y-5">
                @csrf

                <!-- Baris 1: Mata Pelajaran & Kelas + Tingkat Kesulitan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- 1. Mata Pelajaran & Kelas -->
                    <div class="space-y-1.5">
                        <label for="aiSubject" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            1. Mata Pelajaran & Kelas <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative select-dropdown-wrapper">
                            <select id="aiSubject" name="subject" class="w-full min-h-[46px] px-3.5 pr-8 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all appearance-none cursor-pointer" required {{ ($modalUser?->role === 'guru' && $modalSubjects->isEmpty()) ? 'disabled' : '' }}>
                                @if($modalSubjects->isNotEmpty())
                                    @foreach($modalSubjects as $idx => $subj)
                                        <option value="{{ $subj->name }}" {{ $idx === 0 ? 'selected' : '' }}>
                                            {{ $subj->name }}{{ $subj->code ? ' (' . $subj->code . ')' : '' }}
                                        </option>
                                    @endforeach
                                @elseif($modalUser?->role === 'guru')
                                    <option value="" disabled selected>Belum memiliki mata pelajaran yang diampu</option>
                                @else
                                    <option value="IPA Terpadu" selected>IPA Terpadu</option>
                                    <option value="Matematika">Matematika</option>
                                    <option value="Bahasa Inggris">Bahasa Inggris</option>
                                    <option value="Pendidikan Agama Islam">Pendidikan Agama Islam</option>
                                @endif
                            </select>
                            <i data-lucide="chevron-down" class="dropdown-chevron-icon w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none transition-transform duration-300 transform-gpu" aria-hidden="true"></i>
                        </div>
                    </div>

                    <!-- 2. Jumlah Soal & Tingkat Kesulitan -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label for="aiQuestionCount" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Jumlah Soal <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative select-dropdown-wrapper">
                                <select id="aiQuestionCount" name="question_count" class="w-full min-h-[46px] px-3.5 pr-8 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald transition-all appearance-none cursor-pointer">
                                    <option value="5" selected>5 Soal</option>
                                    <option value="10">10 Soal</option>
                                    <option value="15">15 Soal</option>
                                </select>
                                <i data-lucide="chevron-down" class="dropdown-chevron-icon w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none transition-transform duration-300 transform-gpu" aria-hidden="true"></i>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="aiDifficulty" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Kesulitan <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative select-dropdown-wrapper">
                                <select id="aiDifficulty" name="difficulty" class="w-full min-h-[46px] px-3.5 pr-8 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald transition-all appearance-none cursor-pointer">
                                    <option value="Mudah">Mudah</option>
                                    <option value="Sedang" selected>Sedang</option>
                                    <option value="Menantang">Menantang</option>
                                </select>
                                <i data-lucide="chevron-down" class="dropdown-chevron-icon w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none transition-transform duration-300 transform-gpu" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Baris 2: Judul / Topik Utama -->
                <div class="space-y-1.5">
                    <label for="aiTopic" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        2. Judul / Topik Utama Materi <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="aiTopic" 
                        name="topic" 
                        value=""
                        placeholder="Contoh: Hukum Newton tentang Gerak / Ekosistem & Rantai Makanan"
                        class="w-full min-h-[46px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all placeholder:text-slate-400"
                        required
                    >
                </div>

                <!-- Baris 3: Spesifikasi & Catatan Khusus Guru (Anti-Halusinasi) -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="aiNotes" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            3. Spesifikasi & Catatan Khusus Guru (Batasan Ketat)
                        </label>
                        <span class="text-[11px] text-brand-emerald font-bold">● Wajib dipatuhi AI</span>
                    </div>
                    <textarea
                        id="aiNotes" 
                        name="notes" 
                        rows="2"
                        placeholder="Contoh: Fokus ke Hukum Newton I dan II saja. Jangan masukkan rumus hitungan yang rumit. Buat studi kasus kegiatan sehari-hari anak SMP (sepeda ngerem, dorong meja)."
                        class="w-full p-3.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs font-semibold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all placeholder:text-slate-400"
                    ></textarea>
                </div>

                <!-- Baris 4: Ringkasan / Teks Materi Guru (Opsional) -->
                <div class="space-y-1.5">
                    <label for="aiReference" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        4. Ringkasan / Teks Materi Guru <span class="text-slate-400 font-normal">(Opsional - Rujukan 100% Akurat)</span>
                    </label>
                    <textarea 
                        id="aiReference" 
                        name="reference_material" 
                        rows="3"
                        placeholder="Tempelkan (paste) rangkuman catatan buku atau materi guru di sini jika ingin AI HANYA mengambil fakta dari teks tersebut..."
                        class="w-full p-3.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs font-semibold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all placeholder:text-slate-400"
                    ></textarea>
                </div>

                <!-- Tombol Submit Form AI -->
                <div class="pt-2 flex items-center justify-end gap-3">
                    <button type="submit" id="btnSubmitGenerateAI" class="min-h-[48px] px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold rounded-2xl text-xs sm:text-sm transition duration-150 transform active:scale-95 shadow-md flex items-center gap-2 {{ ($modalUser?->role === 'guru' && $modalSubjects->isEmpty()) ? 'opacity-50 cursor-not-allowed pointer-events-none' : '' }}" {{ ($modalUser?->role === 'guru' && $modalSubjects->isEmpty()) ? 'disabled' : '' }}>
                        <i data-lucide="cpu" class="w-4 h-4 fill-white" aria-hidden="true"></i>
                        <span>Generate Soal</span>
                    </button>
                </div>
            </form>

            <!-- Loading State Saat AI Bekerja -->
            <div id="aiLoadingState" class="hidden p-8 text-center space-y-4 bg-slate-50 rounded-2xl border border-slate-200">
                <div class="relative w-16 h-16 mx-auto">
                    <div class="w-16 h-16 rounded-full border-4 border-slate-200 border-t-brand-emerald animate-spin"></div>
                    <div class="absolute inset-0 flex items-center justify-center text-brand-emerald">
                        <i data-lucide="cpu" class="w-6 h-6 animate-pulse" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <h4 class="text-sm font-extrabold text-slate-800">Menyusun Soal Sesuai Silabus SMP...</h4>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto">
                        AI sedang memastikan butir soal terhindar dari halusinasi dan menyiapkan penjelasan personal untuk setiap opsi salah.
                    </p>
                </div>
            </div>

            <!-- Hasil Pratinjau Soal yang di-Generate -->
            <div id="aiResultContainer" class="hidden space-y-4">
                <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-2xl">
                    <div class="flex items-center gap-2">
                        <i data-lucide="circle-check" class="w-5 h-5 text-brand-emerald" aria-hidden="true"></i>
                        <div>
                            <span class="text-xs font-black text-slate-900 block" id="aiResultTitle">5 Butir Soal Berhasil Dibuat</span>
                            <span class="text-[11px] text-emerald-800 font-medium">Lengkap dengan penjelasan micro-learning untuk setiap opsi salah</span>
                        </div>
                    </div>
                    <button type="button" id="btnApplyAIToEditor" class="min-h-[40px] px-4 py-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold text-xs rounded-xl transition duration-150 transform active:scale-95 shadow-sm inline-flex items-center gap-1.5">
                        <i data-lucide="corner-down-left" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Terapkan ke Paket Soal</span>
                    </button>
                </div>

                <!-- Daftar Kartu Soal Hasil AI -->
                <div class="space-y-3 max-h-80 overflow-y-auto p-1" id="aiQuestionsPreviewList">
                    <!-- Dynamic populated by JS -->
                </div>
            </div>
        </div>
    </div>
</div>
