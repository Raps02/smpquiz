@extends('layouts.dashboard')

@section('title', isset($quiz) ? 'Edit Paket Kuis: ' . $quiz->title : 'Editor Soal Kuis & AI Generator')
@section('page_title', isset($quiz) ? 'Edit Paket Soal' : 'Editor & Generator Soal')
@section('page_subtitle', isset($quiz) ? 'Perbarui identitas paket dan butir-butir pertanyaan kuis' : 'Tambah butir soal kuis dengan generator AI Gemini, impor Excel, atau penyuntingan manual')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 pb-12">

    <!-- Top Action Bar: Kembali, Unduh Format, Import Excel, Generate AI & Simpan -->
    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-3xl border border-slate-200/90 shadow-sm">
        <a href="{{ route('quiz.index') }}" class="min-h-[44px] inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-600 hover:text-slate-900 bg-slate-50 border border-slate-200 px-4 py-2 rounded-xl transition-colors shrink-0">
            <i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i>
            <span>Kembali ke Bank Soal</span>
        </a>

        <!-- Toolbar Tombol Aksi (Wajib: Unduh Format Excel, Import Excel, Generate AI, Ringkasan) -->
        <div class="flex flex-wrap items-center gap-2.5">
            <!-- 2. Import dari Excel -->
            <button type="button" class="btnOpenModalImportExcel min-h-[44px] px-3.5 py-2 bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 hover:border-emerald-300 border border-slate-200 text-slate-700 font-bold rounded-2xl text-xs transition-colors inline-flex items-center gap-1.5 shadow-xs">
                <i data-lucide="upload" class="w-3.5 h-3.5 text-brand-emerald" aria-hidden="true"></i>
                <span>Import Excel</span>
            </button>

            <!-- 3. Generate Soal dari AI (rulesmembuatsoal.md) -->
            <button type="button" class="btnOpenModalAI min-h-[44px] px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold rounded-2xl text-xs transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1.5">
                <i data-lucide="cpu" class="w-3.5 h-3.5 fill-white" aria-hidden="true"></i>
                <span>Generate via AI</span>
            </button>

            <!-- 4. Simpan Seluruh Paket Soal -->
            <button type="button" id="btnSaveQuestionPackage" class="min-h-[44px] px-5 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-black rounded-2xl text-xs sm:text-sm transition-transform active:scale-95 shadow-md inline-flex items-center gap-2">
                <i data-lucide="check" class="w-4 h-4 stroke-[3]" aria-hidden="true"></i>
                <span>Simpan Paket Soal</span>
            </button>
        </div>
    </div>

    @if(Auth::user()?->role === 'guru' && (!isset($subjects) || $subjects->isEmpty()))
        <div class="p-4 sm:p-5 rounded-3xl bg-amber-50 border-2 border-amber-300 text-amber-950 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <i data-lucide="triangle-alert" class="w-5 h-5 stroke-[2.5]"></i>
                </div>
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-amber-950">Anda Belum Memiliki Mata Pelajaran Aktif</h4>
                    <p class="text-xs text-amber-800 font-medium">Untuk menjaga kesesuaian kurikulum sekolah, Anda harus memiliki mata pelajaran yang disetujui Administrator sebelum membuat kuis.</p>
                </div>
            </div>
            <a href="{{ route('settings.index') }}" class="min-h-[42px] px-4 py-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl shrink-0 inline-flex items-center gap-1.5 shadow-xs transition-transform active:scale-95">
                <i data-lucide="circle-plus" class="w-4 h-4"></i>
                <span>Ajukan Mapel Sekarang</span>
            </a>
        </div>
    @endif

    <!-- Informasi Identitas Paket Soal (Header Form) -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 sm:p-8 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <span class="text-xs font-black uppercase tracking-wider text-slate-500">
                Informasi Paket Kuis
            </span>
            <span class="text-xs font-bold text-brand-emerald bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200" id="totalQuestionsCountBadge">
                Total: 1 Butir Soal
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            <!-- Judul Materi -->
            <div class="md:col-span-6 space-y-1.5">
                <label for="packageTitleInput" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Judul Paket Materi Kuis
                </label>
                <input 
                    type="text" 
                    id="packageTitleInput" 
                    value="{{ isset($quiz) ? $quiz->title : '' }}"
                    placeholder="Contoh: Matematika Dasar Kelas 7 - Bilangan Bulat"
                    class="w-full min-h-[46px] p-3 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs sm:text-sm font-bold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all"
                >
            </div>

            <!-- Mata Pelajaran -->
            <div class="md:col-span-4 space-y-1.5">
                <label for="packageSubjectSelect" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Mata Pelajaran & Jenjang
                </label>
                <div class="relative select-dropdown-wrapper">
                    <select id="packageSubjectSelect" class="w-full min-h-[46px] px-3.5 pr-8 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs sm:text-sm font-bold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald transition-all appearance-none cursor-pointer">
                        @if(isset($subjects) && $subjects->count() > 0)
                            @foreach($subjects as $subj)
                                @if(isset($quiz) && $quiz->subject === $subj->name)
                                    <option value="{{ $subj->name }}" selected>{{ $subj->name }}{{ $subj->code ? ' (' . $subj->code . ')' : '' }}</option>
                                @else
                                    <option value="{{ $subj->name }}">{{ $subj->name }}{{ $subj->code ? ' (' . $subj->code . ')' : '' }}</option>
                                @endif
                            @endforeach
                        @elseif(Auth::user()?->role === 'guru')
                            <option value="" disabled selected>Belum memiliki mata pelajaran yang diampu</option>
                        @else
                            <option value="IPA Terpadu" {{ (isset($quiz) && $quiz->subject === 'IPA Terpadu') ? 'selected' : '' }}>IPA Terpadu</option>
                            <option value="Matematika" {{ (isset($quiz) && $quiz->subject === 'Matematika') ? 'selected' : '' }}>Matematika</option>
                            <option value="Bahasa Inggris" {{ (isset($quiz) && $quiz->subject === 'Bahasa Inggris') ? 'selected' : '' }}>Bahasa Inggris</option>
                            <option value="Pendidikan Agama Islam" {{ (isset($quiz) && $quiz->subject === 'Pendidikan Agama Islam') ? 'selected' : '' }}>Pendidikan Agama Islam</option>
                        @endif
                    </select>
                    <i data-lucide="chevron-down" class="dropdown-chevron-icon w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none transition-transform duration-300 transform-gpu" aria-hidden="true"></i>
                </div>
            </div>

            <!-- Durasi Default -->
            <div class="md:col-span-2 space-y-1.5">
                <label for="packageDefaultTimer" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Timer Standar
                </label>
                <div class="relative select-dropdown-wrapper">
                    <select id="packageDefaultTimer" class="w-full min-h-[46px] px-3.5 pr-8 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs sm:text-sm font-bold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald transition-all appearance-none cursor-pointer">
                        <option value="15">15 Detik</option>
                        <option value="20" selected>20 Detik</option>
                        <option value="30">30 Detik</option>
                        <option value="60">60 Detik</option>
                    </select>
                    <i data-lucide="chevron-down" class="dropdown-chevron-icon w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none transition-transform duration-300 transform-gpu" aria-hidden="true"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Ringkasan Soal (Pemeriksaan Rapi Hasil Import Excel / AI) -->
    <div id="questionSummaryCard" class="hidden bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden transition-all duration-300">
        <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-emerald-100 text-brand-emerald flex items-center justify-center">
                    <i data-lucide="table" class="w-4 h-4"></i>
                </div>
                <div>
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">
                        Ringkasan Butir Soal Terbaca (<span id="summaryTableCount">1</span> Soal)
                    </h3>
                    <p class="text-[11px] text-slate-500">Periksa seluruh pertanyaan, pilihan A-D, dan kunci jawaban. Klik baris mana pun untuk langsung menyunting.</p>
                </div>
            </div>
            <button type="button" id="btnCloseSummaryCard" class="p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 rounded-xl transition-colors" title="Tutup ringkasan">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <div class="overflow-x-auto max-h-80 overflow-y-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-100/80 text-slate-700 font-extrabold uppercase text-[10px] tracking-wider sticky top-0 z-10 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3 w-12 text-center">No</th>
                        <th class="py-2.5 px-3 min-w-[220px]">Pertanyaan</th>
                        <th class="py-2.5 px-3 min-w-[120px]">Opsi A</th>
                        <th class="py-2.5 px-3 min-w-[120px]">Opsi B</th>
                        <th class="py-2.5 px-3 min-w-[120px]">Opsi C</th>
                        <th class="py-2.5 px-3 min-w-[120px]">Opsi D</th>
                        <th class="py-2.5 px-3 w-20 text-center">Kunci</th>
                        <th class="py-2.5 px-3 w-16 text-center">Durasi</th>
                        <th class="py-2.5 px-3 w-24 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="summaryTableBody" class="divide-y divide-slate-100 text-slate-700 font-medium">
                    <!-- Populated dynamically -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- Navigasi Butir Soal (Bento Pills Navigator) -->
    <div class="flex items-center gap-2 p-3 bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-x-auto" id="questionTabsContainer">
        <!-- Dynamic populated question buttons -->
        <button type="button" class="q-tab-btn px-4 py-2 rounded-2xl text-xs font-black transition-all bg-brand-emerald text-white shadow-xs shrink-0" data-index="0">
            Soal 1
        </button>
        <button type="button" id="btnAddNewQuestion" class="px-4 py-2 rounded-2xl text-xs font-extrabold text-slate-600 hover:text-brand-emerald hover:bg-emerald-50 border border-dashed border-slate-300 transition-colors inline-flex items-center gap-1.5 shrink-0">
            <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
            <span>Tambah Butir Soal</span>
        </button>
    </div>

    <!-- Layout Grid: Form Soal di Kiri (Span 7), Pratinjau Interaktif di Kanan (Span 5) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Kolom Kiri: Form Editor Butir Soal (Span 7) -->
        <div class="lg:col-span-7 bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 sm:p-8 space-y-6">
            
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span id="currentQuestionBadge" class="w-8 h-8 rounded-xl bg-emerald-100 text-brand-emerald font-black text-xs flex items-center justify-center">
                        1
                    </span>
                    <h2 class="text-base font-extrabold text-slate-900" id="currentQuestionTitle">
                        Pertanyaan Nomor 1
                    </h2>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" id="btnDeleteCurrentQuestion" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors" title="Hapus Soal Ini" aria-label="Hapus Soal Ini">
                        <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                    </button>
                    <div class="flex items-center gap-1.5 pl-2 border-l border-slate-200">
                        <label for="timeLimit" class="text-xs font-bold text-slate-500">Durasi:</label>
                        <div class="relative select-dropdown-wrapper">
                            <select id="timeLimit" class="bg-slate-50 border border-slate-200 rounded-xl px-2.5 pr-7 py-1.5 text-xs font-bold text-slate-700 outline-none focus:border-brand-emerald appearance-none cursor-pointer">
                                <option value="10">10 Detik</option>
                                <option value="15">15 Detik</option>
                                <option value="20" selected>20 Detik</option>
                                <option value="30">30 Detik</option>
                                <option value="60">60 Detik</option>
                            </select>
                            <i data-lucide="chevron-down" class="dropdown-chevron-icon w-3.5 h-3.5 text-slate-400 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none transition-transform duration-300 transform-gpu" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Media / Gambar Soal (Opsional) -->
            <div class="space-y-2 p-3.5 bg-slate-50 border border-slate-200 rounded-2xl">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                        <i data-lucide="image" class="w-4 h-4 text-brand-emerald" aria-hidden="true"></i>
                        <span>Gambar Soal (Opsional)</span>
                    </label>
                    <span class="text-[11px] text-slate-400">File lokal atau tautan URL online</span>
                </div>

                <!-- Preview Gambar Terpasang (Bila Ada) -->
                <div id="imagePreviewContainer" class="hidden relative rounded-xl overflow-hidden bg-slate-900 border border-slate-300 group max-h-48 flex items-center justify-center p-2">
                    <img id="imagePreviewElement" src="" alt="Lampiran Gambar Soal" class="max-h-44 max-w-full object-contain rounded-lg">
                    <button type="button" id="btnRemoveQuestionImage" class="absolute top-2 right-2 p-1.5 bg-rose-600/90 hover:bg-rose-700 text-white rounded-lg shadow-md transition-colors" title="Hapus Gambar" aria-label="Hapus Gambar">
                        <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Controls: Tombol Upload File & Input URL -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <!-- Tombol Unggah File Lokal -->
                    <label class="cursor-pointer min-h-[38px] px-3.5 py-2 bg-white hover:bg-emerald-50 hover:text-emerald-800 hover:border-brand-emerald border border-slate-200 rounded-xl text-xs font-bold text-slate-700 transition-colors inline-flex items-center justify-center gap-1.5 shrink-0 shadow-xs">
                        <i data-lucide="upload" class="w-3.5 h-3.5 text-brand-emerald" aria-hidden="true"></i>
                        <span id="btnUploadImageLabel">Pilih File Gambar</span>
                        <input type="file" id="questionImageFileInput" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden">
                    </label>

                    <span class="text-xs text-slate-400 text-center font-bold hidden sm:inline">atau</span>

                    <!-- Input Tautan Online URL -->
                    <div class="relative flex-1">
                        <input 
                            type="url" 
                            id="questionImageUrlInput" 
                            placeholder="Tempel tautan URL gambar (https://...)" 
                            class="w-full min-h-[38px] pl-8 pr-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-800 outline-none focus:border-brand-emerald placeholder:text-slate-400 transition-all"
                        >
                        <i data-lucide="link" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                    </div>
                </div>
            </div>

            <!-- Teks Pertanyaan -->
            <div class="space-y-2">
                <label for="questionInput" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Teks Pertanyaan Soal
                </label>
                <textarea 
                    id="questionInput" 
                    rows="3" 
                    placeholder="Tuliskan butir soal di sini..."
                    class="w-full p-4 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all placeholder:font-normal placeholder:text-slate-400"
                ></textarea>
            </div>

            <!-- 4 Opsi Jawaban dengan Penjelasan Micro-Learning AI Privat (rulesgame.md) -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Pilihan Jawaban & Penjelasan AI Privat
                        </span>
                        <span class="text-[11px] text-slate-500">Pilih radio button sebagai kunci jawaban benar</span>
                    </div>
                    <span class="text-[11px] text-brand-emerald font-extrabold bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                        ● Radio = Kunci Benar
                    </span>
                </div>

                <!-- Opsi A (Merah) -->
                <div class="p-3.5 bg-rose-50/50 border-2 border-rose-200/80 rounded-2xl focus-within:border-rose-400 transition-colors space-y-2">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="correct_answer" value="A" id="correctA" class="w-5 h-5 text-rose-600 focus:ring-rose-500 cursor-pointer" checked>
                        <div class="w-7 h-7 rounded-lg bg-rose-500 text-white font-black text-xs flex items-center justify-center shrink-0">
                            ▲
                        </div>
                        <input 
                            type="text" 
                            id="optionA" 
                            value="" 
                            placeholder="Opsi Jawaban A" 
                            class="flex-1 bg-transparent border-none text-xs sm:text-sm font-bold text-slate-900 outline-none"
                        >
                    </div>
                    <!-- Penjelasan Privat Opsi A -->
                    <div class="pl-10">
                        <input 
                            type="text" 
                            id="explanationA" 
                            value="" 
                            placeholder="Penjelasan santai AI jika murid memilih opsi A..." 
                            class="w-full text-[11px] p-2 bg-white/80 border border-rose-200 rounded-xl text-slate-700 outline-none focus:bg-white focus:border-rose-400"
                        >
                    </div>
                </div>

                <!-- Opsi B (Biru) -->
                <div class="p-3.5 bg-blue-50/50 border-2 border-blue-200/80 rounded-2xl focus-within:border-blue-400 transition-colors space-y-2">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="correct_answer" value="B" id="correctB" class="w-5 h-5 text-blue-600 focus:ring-blue-500 cursor-pointer">
                        <div class="w-7 h-7 rounded-lg bg-blue-500 text-white font-black text-xs flex items-center justify-center shrink-0">
                            ◆
                        </div>
                        <input 
                            type="text" 
                            id="optionB" 
                            value="" 
                            placeholder="Opsi Jawaban B" 
                            class="flex-1 bg-transparent border-none text-xs sm:text-sm font-bold text-slate-900 outline-none"
                        >
                    </div>
                    <!-- Penjelasan Privat Opsi B -->
                    <div class="pl-10">
                        <input 
                            type="text" 
                            id="explanationB" 
                            value="" 
                            placeholder="Penjelasan santai AI jika murid memilih opsi B..." 
                            class="w-full text-[11px] p-2 bg-white/80 border border-blue-200 rounded-xl text-slate-700 outline-none focus:bg-white focus:border-blue-400"
                        >
                    </div>
                </div>

                <!-- Opsi C (Kuning) -->
                <div class="p-3.5 bg-amber-50/50 border-2 border-amber-200/80 rounded-2xl focus-within:border-amber-400 transition-colors space-y-2">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="correct_answer" value="C" id="correctC" class="w-5 h-5 text-amber-600 focus:ring-amber-500 cursor-pointer">
                        <div class="w-7 h-7 rounded-lg bg-amber-500 text-white font-black text-xs flex items-center justify-center shrink-0">
                            ●
                        </div>
                        <input 
                            type="text" 
                            id="optionC" 
                            value="" 
                            placeholder="Opsi Jawaban C" 
                            class="flex-1 bg-transparent border-none text-xs sm:text-sm font-bold text-slate-900 outline-none"
                        >
                    </div>
                    <!-- Penjelasan Privat Opsi C -->
                    <div class="pl-10">
                        <input 
                            type="text" 
                            id="explanationC" 
                            value="" 
                            placeholder="Penjelasan santai AI jika murid memilih opsi C..." 
                            class="w-full text-[11px] p-2 bg-white/80 border border-amber-200 rounded-xl text-slate-700 outline-none focus:bg-white focus:border-amber-400"
                        >
                    </div>
                </div>

                <!-- Opsi D (Hijau) -->
                <div class="p-3.5 bg-emerald-50/50 border-2 border-emerald-200/80 rounded-2xl focus-within:border-emerald-400 transition-colors space-y-2">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="correct_answer" value="D" id="correctD" class="w-5 h-5 text-brand-emerald focus:ring-brand-emerald cursor-pointer">
                        <div class="w-7 h-7 rounded-lg bg-emerald-500 text-white font-black text-xs flex items-center justify-center shrink-0">
                            ■
                        </div>
                        <input 
                            type="text" 
                            id="optionD" 
                            value="" 
                            placeholder="Opsi Jawaban D" 
                            class="flex-1 bg-transparent border-none text-xs sm:text-sm font-bold text-slate-900 outline-none"
                        >
                    </div>
                    <!-- Penjelasan Privat Opsi D -->
                    <div class="pl-10">
                        <input 
                            type="text" 
                            id="explanationD" 
                            value="" 
                            placeholder="Penjelasan santai AI jika murid memilih opsi D..." 
                            class="w-full text-[11px] p-2 bg-white/80 border border-emerald-200 rounded-xl text-slate-700 outline-none focus:bg-white focus:border-emerald-400"
                        >
                    </div>
                </div>
            </div>

        </div>

        <!-- Kolom Kanan: Pratinjau Interaktif Layar Siswa & AI Feedback Box (Span 5) -->
        <div class="lg:col-span-5 space-y-4">
            
            <div class="flex items-center justify-between px-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                    <i data-lucide="smartphone" class="w-4 h-4 text-brand-emerald" aria-hidden="true"></i>
                    Simulasi Layar HP Murid
                </span>
                <span class="text-[11px] font-bold text-emerald-600 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Live Micro-Learning
                </span>
            </div>

            <!-- Frame Mockup Smartphone -->
            <div class="bg-slate-950 p-4 rounded-[2.5rem] shadow-2xl border-4 border-slate-800 max-w-sm mx-auto">
                <!-- Notch / Camera Bar -->
                <div class="w-24 h-4 bg-slate-800 rounded-full mx-auto mb-3"></div>

                <!-- Layar Ponsel Siswa -->
                <div class="bg-slate-900 rounded-2xl p-4 min-h-[500px] flex flex-col justify-between border border-slate-800 text-white relative overflow-hidden">
                    
                    <!-- Top Status Bar Siswa -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-extrabold text-slate-200" id="previewQuestionNum">Soal 1 / 1</span>
                            <span class="font-mono font-black text-brand-yellow bg-yellow-500/20 px-2 py-0.5 rounded-full" id="previewTimerBadge">20s</span>
                        </div>
                        <div class="w-full bg-slate-800 h-1.5 rounded-full overflow-hidden">
                            <div class="bg-brand-emerald h-full w-full rounded-full transition-all duration-300"></div>
                        </div>
                    </div>

                    <!-- Kartu Pertanyaan Live -->
                    <div class="bg-slate-800/90 p-3.5 rounded-2xl border border-slate-700 my-auto shadow-sm">
                        <!-- Pratinjau Gambar Soal Siswa -->
                        <div id="previewQuestionImageContainer" class="hidden mb-2.5 text-center rounded-xl overflow-hidden bg-slate-950/60 border border-slate-700/60 max-h-36 flex items-center justify-center p-1">
                            <img id="previewQuestionImage" src="" alt="Gambar Soal Siswa" class="max-h-32 w-auto object-contain rounded-lg">
                        </div>
                        <p id="previewQuestionText" class="text-xs sm:text-sm font-extrabold text-white text-center leading-relaxed">
                            Tuliskan butir soal di form sebelah kiri...
                        </p>
                    </div>

                    <!-- 4 Tombol Pilihan Jawaban HP Siswa (Interaktif Test Klik) -->
                    <div class="grid grid-cols-2 gap-2 my-2">
                        <!-- Opsi A (Merah) -->
                        <button type="button" class="preview-choice-btn p-3 bg-rose-500 hover:bg-rose-600 text-white rounded-xl shadow-xs text-center flex flex-col items-center justify-center min-h-[64px] active:scale-95 transition-all" data-code="A">
                            <span class="text-[10px] opacity-80">▲ Opsi A</span>
                            <span id="previewOptA" class="font-black text-xs truncate max-w-full">Opsi A</span>
                        </button>

                        <!-- Opsi B (Biru) -->
                        <button type="button" class="preview-choice-btn p-3 bg-blue-500 hover:bg-blue-600 text-white rounded-xl shadow-xs text-center flex flex-col items-center justify-center min-h-[64px] active:scale-95 transition-all" data-code="B">
                            <span class="text-[10px] opacity-80">◆ Opsi B</span>
                            <span id="previewOptB" class="font-black text-xs truncate max-w-full">Opsi B</span>
                        </button>

                        <!-- Opsi C (Kuning) -->
                        <button type="button" class="preview-choice-btn p-3 bg-amber-500 hover:bg-amber-600 text-white rounded-xl shadow-xs text-center flex flex-col items-center justify-center min-h-[64px] active:scale-95 transition-all" data-code="C">
                            <span class="text-[10px] opacity-80">● Opsi C</span>
                            <span id="previewOptC" class="font-black text-xs truncate max-w-full">Opsi C</span>
                        </button>

                        <!-- Opsi D (Hijau) -->
                        <button type="button" class="preview-choice-btn p-3 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl shadow-xs text-center flex flex-col items-center justify-center min-h-[64px] active:scale-95 transition-all" data-code="D">
                            <span class="text-[10px] opacity-80">■ Opsi D</span>
                            <span id="previewOptD" class="font-black text-xs truncate max-w-full">Opsi D</span>
                        </button>
                    </div>

                    <!-- Killer Feature: Kotak Penjelasan Privat AI Saat Salah Menjawab (rulesgame.md) -->
                    <div id="previewAIFeedbackBox" class="p-3 bg-slate-800 border border-slate-700 rounded-2xl space-y-1 transition-all">
                        <div class="flex items-center gap-1.5">
                            <span class="text-[10px] font-black uppercase text-brand-yellow flex items-center gap-1">
                                <i data-lucide="cpu" class="w-3 h-3 text-brand-yellow" aria-hidden="true"></i>
                                <span>Private AI Feedback:</span>
                            </span>
                        </div>
                        <p id="previewAIFeedbackText" class="text-[11px] text-slate-300 leading-snug">
                            Klik salah satu tombol pilihan di atas untuk menguji simulasi feedback AI yang akan muncul privat di HP murid!
                        </p>
                    </div>

                </div>
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Data State Array Soal
        @if(isset($quiz) && $quiz->questions->isNotEmpty())
        let questionsData = {!! json_encode($quiz->questions->map(function ($q, $idx) {
            $options = is_array($q->options) ? $q->options : (json_decode($q->options, true) ?? []);
            $standardCodes = ['A', 'B', 'C', 'D'];
            $normalizedOptions = [];
            foreach ($standardCodes as $code) {
                $found = null;
                foreach ($options as $opt) {
                    if (($opt['kode'] ?? '') === $code) {
                        $found = $opt;
                        break;
                    }
                }
                $normalizedOptions[] = [
                    'kode' => $code,
                    'teks' => $found['teks'] ?? '',
                    'penjelasan' => $found['penjelasan'] ?? '',
                ];
            }
            return [
                'nomor' => $idx + 1,
                'pertanyaan' => $q->question,
                'gambar' => $q->image ?? '',
                'durasi' => $q->duration ?? 20,
                'kunci' => $q->correct_answer ?? 'A',
                'pilihan' => $normalizedOptions,
            ];
        })->values()) !!};
        @else
        let questionsData = [
            {
                nomor: 1,
                pertanyaan: "",
                gambar: "",
                durasi: 20,
                kunci: "A",
                pilihan: [
                    { kode: 'A', teks: '', penjelasan: '' },
                    { kode: 'B', teks: '', penjelasan: '' },
                    { kode: 'C', teks: '', penjelasan: '' },
                    { kode: 'D', teks: '', penjelasan: '' },
                ]
            }
        ];
        @endif

        let currentIndex = 0;

        // Elemen DOM Form
        const tabsContainer = document.getElementById('questionTabsContainer');
        const btnAddNew = document.getElementById('btnAddNewQuestion');
        const qBadge = document.getElementById('currentQuestionBadge');
        const qTitle = document.getElementById('currentQuestionTitle');
        const qInput = document.getElementById('questionInput');
        const timerSelect = document.getElementById('timeLimit');
        const btnDelete = document.getElementById('btnDeleteCurrentQuestion');
        const totalCountBadge = document.getElementById('totalQuestionsCountBadge');

        // Elemen Gambar Soal
        const qImageFileInput = document.getElementById('questionImageFileInput');
        const qImageUrlInput = document.getElementById('questionImageUrlInput');
        const imgPreviewContainer = document.getElementById('imagePreviewContainer');
        const imgPreviewElement = document.getElementById('imagePreviewElement');
        const btnRemoveImage = document.getElementById('btnRemoveQuestionImage');

        const optA = document.getElementById('optionA');
        const expA = document.getElementById('explanationA');
        const optB = document.getElementById('optionB');
        const expB = document.getElementById('explanationB');
        const optC = document.getElementById('optionC');
        const expC = document.getElementById('explanationC');
        const optD = document.getElementById('optionD');
        const expD = document.getElementById('explanationD');
        const radioKeys = document.querySelectorAll('input[name="correct_answer"]');

        // Elemen Mockup Preview Ponsel
        const prevQText = document.getElementById('previewQuestionText');
        const prevQNum = document.getElementById('previewQuestionNum');
        const prevTimerBadge = document.getElementById('previewTimerBadge');
        const prevOptA = document.getElementById('previewOptA');
        const prevOptB = document.getElementById('previewOptB');
        const prevOptC = document.getElementById('previewOptC');
        const prevOptD = document.getElementById('previewOptD');
        const prevAIFeedbackBox = document.getElementById('previewAIFeedbackBox');
        const prevAIFeedbackText = document.getElementById('previewAIFeedbackText');
        const prevQImageContainer = document.getElementById('previewQuestionImageContainer');
        const prevQImage = document.getElementById('previewQuestionImage');

        // Elemen Ringkasan Soal Table
        const btnToggleSummary = document.getElementById('btnToggleQuestionSummary');
        const summaryCard = document.getElementById('questionSummaryCard');
        const btnCloseSummary = document.getElementById('btnCloseSummaryCard');
        const summaryTableBody = document.getElementById('summaryTableBody');
        const summaryTableCount = document.getElementById('summaryTableCount');
        const summaryBadgeCount = document.getElementById('summaryBadgeCount');

        // Render Tabel Ringkasan Seluruh Butir Soal
        function renderSummaryTable() {
            if (!summaryTableBody) return;

            if (summaryTableCount) summaryTableCount.textContent = questionsData.length;
            if (summaryBadgeCount) summaryBadgeCount.textContent = questionsData.length;

            summaryTableBody.innerHTML = questionsData.map((q, idx) => {
                const getOptText = (code) => {
                    const opt = q.pilihan.find(p => p.kode === code);
                    return opt ? opt.teks : '-';
                };

                const isCurrent = (idx === currentIndex);
                const hasImage = Boolean(q.gambar);

                return `
                    <tr class="hover:bg-slate-50 transition-colors cursor-pointer ${isCurrent ? 'bg-emerald-50/50 font-bold' : ''}" data-row-idx="${idx}">
                        <td class="py-2.5 px-3 text-center font-mono font-extrabold ${isCurrent ? 'text-brand-emerald' : 'text-slate-500'}">
                            ${idx + 1}
                        </td>
                        <td class="py-2.5 px-3 max-w-[280px]">
                            <div class="line-clamp-2 text-slate-800 ${isCurrent ? 'font-black text-emerald-950' : ''}">
                                ${escapeHtml(q.pertanyaan || '-')}
                            </div>
                            ${hasImage ? `
                                <div class="mt-1 inline-flex items-center gap-1 text-[10px] font-bold text-brand-emerald bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                    <i data-lucide="image" class="w-3 h-3"></i>
                                    <span>Bergambar</span>
                                </div>
                            ` : ''}
                        </td>
                        <td class="py-2.5 px-3 max-w-[130px] truncate text-slate-600 ${q.kunci === 'A' ? 'font-black text-rose-700 bg-rose-50/60 rounded' : ''}">
                            ▲ ${escapeHtml(getOptText('A'))}
                        </td>
                        <td class="py-2.5 px-3 max-w-[130px] truncate text-slate-600 ${q.kunci === 'B' ? 'font-black text-blue-700 bg-blue-50/60 rounded' : ''}">
                            ◆ ${escapeHtml(getOptText('B'))}
                        </td>
                        <td class="py-2.5 px-3 max-w-[130px] truncate text-slate-600 ${q.kunci === 'C' ? 'font-black text-amber-700 bg-amber-50/60 rounded' : ''}">
                            ● ${escapeHtml(getOptText('C'))}
                        </td>
                        <td class="py-2.5 px-3 max-w-[130px] truncate text-slate-600 ${q.kunci === 'D' ? 'font-black text-emerald-700 bg-emerald-50/60 rounded' : ''}">
                            ■ ${escapeHtml(getOptText('D'))}
                        </td>
                        <td class="py-2.5 px-3 text-center">
                            <span class="inline-block px-2.5 py-1 rounded-lg font-mono font-black text-xs ${
                                q.kunci === 'A' ? 'bg-rose-100 text-rose-700 border border-rose-200' :
                                q.kunci === 'B' ? 'bg-blue-100 text-blue-700 border border-blue-200' :
                                q.kunci === 'C' ? 'bg-amber-100 text-amber-700 border border-amber-200' :
                                'bg-emerald-100 text-emerald-700 border border-emerald-200'
                            }">
                                ${q.kunci}
                            </span>
                        </td>
                        <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-500">
                            ${q.durasi || 20}s
                        </td>
                        <td class="py-2.5 px-3 text-center">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" class="btn-summary-jump p-1.5 hover:bg-emerald-100 text-slate-500 hover:text-brand-emerald rounded-lg transition-colors" data-index="${idx}" title="Sunting soal ini">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>
                                <button type="button" class="btn-summary-del p-1.5 hover:bg-rose-100 text-slate-400 hover:text-rose-600 rounded-lg transition-colors" data-index="${idx}" title="Hapus soal ini">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            // Pasang event listener aksi baris
            summaryTableBody.querySelectorAll('tr').forEach(row => {
                row.addEventListener('click', (e) => {
                    // Hindari trigger jika tombol aksi hapus ditekan
                    if (e.target.closest('.btn-summary-del')) return;
                    const targetIdx = parseInt(row.getAttribute('data-row-idx'), 10);
                    if (!isNaN(targetIdx)) {
                        saveCurrentFormState();
                        currentIndex = targetIdx;
                        loadQuestionToForm(currentIndex);
                        renderTabs();
                        renderSummaryTable();
                    }
                });
            });

            summaryTableBody.querySelectorAll('.btn-summary-del').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const targetIdx = parseInt(btn.getAttribute('data-index'), 10);
                    if (questionsData.length <= 1) {
                        if (window.showToast) window.showToast('Paket soal minimal harus memiliki 1 butir pertanyaan.', 'warning');
                        return;
                    }
                    questionsData.splice(targetIdx, 1);
                    if (currentIndex >= questionsData.length) {
                        currentIndex = questionsData.length - 1;
                    }
                    renderTabs();
                    loadQuestionToForm(currentIndex);
                    renderSummaryTable();
                    if (window.showToast) window.showToast(`Butir soal ${targetIdx + 1} berhasil dihapus.`, 'info');
                });
            });

            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        // Kontrol Buka/Tutup Panel Ringkasan
        if (btnToggleSummary && summaryCard) {
            btnToggleSummary.addEventListener('click', () => {
                saveCurrentFormState();
                summaryCard.classList.toggle('hidden');
                if (!summaryCard.classList.contains('hidden')) {
                    renderSummaryTable();
                    summaryCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        }

        if (btnCloseSummary && summaryCard) {
            btnCloseSummary.addEventListener('click', () => {
                summaryCard.classList.add('hidden');
            });
        }

        // Helper escape HTML
        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // Render Tabs Navigasi Soal
        function renderTabs() {
            // Hapus tombol-tombol tab lama kecuali btnAddNew
            const oldTabs = tabsContainer.querySelectorAll('.q-tab-btn');
            oldTabs.forEach(t => t.remove());

            questionsData.forEach((q, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `q-tab-btn px-4 py-2 rounded-2xl text-xs font-black transition-all shrink-0 ${
                    idx === currentIndex ? 'bg-brand-emerald text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                }`;
                btn.textContent = `Soal ${idx + 1}`;
                btn.dataset.index = idx;

                btn.addEventListener('click', () => {
                    saveCurrentFormState();
                    currentIndex = idx;
                    loadQuestionToForm(currentIndex);
                    renderTabs();
                    renderSummaryTable();
                });

                tabsContainer.insertBefore(btn, btnAddNew);
            });

            if (totalCountBadge) {
                totalCountBadge.textContent = `Total: ${questionsData.length} Butir Soal`;
            }
            if (summaryBadgeCount) {
                summaryBadgeCount.textContent = questionsData.length;
            }
        }

        // Simpan Form Aktif ke Array
        function saveCurrentFormState() {
            if (!questionsData[currentIndex]) return;

            let checkedKey = 'A';
            radioKeys.forEach(r => { if (r.checked) checkedKey = r.value; });

            // Ambil gambar saat ini
            let currentImage = qImageUrlInput.value.trim() || imgPreviewElement.getAttribute('src') || '';
            if (imgPreviewContainer.classList.contains('hidden')) {
                currentImage = '';
            }

            questionsData[currentIndex] = {
                nomor: currentIndex + 1,
                pertanyaan: qInput.value.trim(),
                gambar: currentImage,
                durasi: parseInt(timerSelect.value, 10) || 20,
                kunci: checkedKey,
                pilihan: [
                    { kode: 'A', teks: optA.value.trim(), penjelasan: expA.value.trim() },
                    { kode: 'B', teks: optB.value.trim(), penjelasan: expB.value.trim() },
                    { kode: 'C', teks: optC.value.trim(), penjelasan: expC.value.trim() },
                    { kode: 'D', teks: optD.value.trim(), penjelasan: expD.value.trim() },
                ]
            };
        }

        // Muat Soal Tertentu ke Tampilan Form & Preview
        function loadQuestionToForm(idx) {
            const data = questionsData[idx];
            if (!data) return;

            qBadge.textContent = `${idx + 1}`;
            qTitle.textContent = `Pertanyaan Nomor ${idx + 1}`;
            qInput.value = data.pertanyaan || '';
            timerSelect.value = data.durasi || 20;

            // Muat gambar jika ada
            const questionImage = data.gambar || '';
            if (questionImage) {
                imgPreviewElement.src = questionImage;
                imgPreviewContainer.classList.remove('hidden');
                if (questionImage.startsWith('http://') || questionImage.startsWith('https://')) {
                    qImageUrlInput.value = questionImage;
                } else {
                    qImageUrlInput.value = '';
                }
            } else {
                imgPreviewElement.src = '';
                imgPreviewContainer.classList.add('hidden');
                qImageUrlInput.value = '';
            }
            if (qImageFileInput) qImageFileInput.value = '';

            const getOpt = (code) => data.pilihan.find(p => p.kode === code) || { teks: '', penjelasan: '' };
            
            optA.value = getOpt('A').teks;
            expA.value = getOpt('A').penjelasan;
            optB.value = getOpt('B').teks;
            expB.value = getOpt('B').penjelasan;
            optC.value = getOpt('C').teks;
            expC.value = getOpt('C').penjelasan;
            optD.value = getOpt('D').teks;
            expD.value = getOpt('D').penjelasan;

            radioKeys.forEach(r => {
                r.checked = (r.value === data.kunci);
            });

            syncToPreview();
        }

        // Sinkronisasi Real-Time ke Mockup Ponsel
        function syncToPreview() {
            const data = questionsData[currentIndex];
            if (!data) return;

            // Gambar Soal di HP Murid
            const currentImage = (data && data.gambar) ? data.gambar : '';
            if (currentImage) {
                if (prevQImage) prevQImage.src = currentImage;
                if (prevQImageContainer) prevQImageContainer.classList.remove('hidden');
            } else {
                if (prevQImage) prevQImage.src = '';
                if (prevQImageContainer) prevQImageContainer.classList.add('hidden');
            }

            if (prevQNum) prevQNum.textContent = `Soal ${currentIndex + 1} / ${questionsData.length}`;
            if (prevQText) prevQText.textContent = qInput.value.trim() || 'Tuliskan butir soal di form sebelah kiri...';
            if (prevTimerBadge) prevTimerBadge.textContent = `${timerSelect.value}s`;
            
            if (prevOptA) prevOptA.textContent = optA.value.trim() || 'Opsi A';
            if (prevOptB) prevOptB.textContent = optB.value.trim() || 'Opsi B';
            if (prevOptC) prevOptC.textContent = optC.value.trim() || 'Opsi C';
            if (prevOptD) prevOptD.textContent = optD.value.trim() || 'Opsi D';

            // Reset AI Feedback Box ke default prompt
            if (prevAIFeedbackText) {
                prevAIFeedbackText.textContent = 'Klik salah satu tombol pilihan di atas untuk menguji simulasi feedback AI yang akan muncul privat di HP murid!';
            }
        }

        // Event listener upload gambar lokal (FileReader Data URL)
        qImageFileInput?.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (!file) return;

            if (file.size > 3 * 1024 * 1024) {
                if (window.showToast) window.showToast('Ukuran file maksimal 3MB.', 'warning');
                qImageFileInput.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = (uploadEvent) => {
                const base64Url = uploadEvent.target.result;
                imgPreviewElement.src = base64Url;
                imgPreviewContainer.classList.remove('hidden');
                qImageUrlInput.value = '';
                if (questionsData[currentIndex]) {
                    questionsData[currentIndex].gambar = base64Url;
                }
                syncToPreview();
                renderSummaryTable();
                if (window.showToast) window.showToast('Gambar soal berhasil dimuat!', 'info');
            };
            reader.readAsDataURL(file);
        });

        // Event listener URL gambar online
        qImageUrlInput?.addEventListener('input', () => {
            const url = qImageUrlInput.value.trim();
            if (url) {
                imgPreviewElement.src = url;
                imgPreviewContainer.classList.remove('hidden');
                if (questionsData[currentIndex]) {
                    questionsData[currentIndex].gambar = url;
                }
            } else {
                imgPreviewElement.src = '';
                imgPreviewContainer.classList.add('hidden');
                if (questionsData[currentIndex]) {
                    questionsData[currentIndex].gambar = '';
                }
            }
            syncToPreview();
            renderSummaryTable();
        });

        // Event listener hapus gambar
        btnRemoveImage?.addEventListener('click', () => {
            imgPreviewElement.src = '';
            imgPreviewContainer.classList.add('hidden');
            qImageUrlInput.value = '';
            if (qImageFileInput) qImageFileInput.value = '';
            if (questionsData[currentIndex]) {
                questionsData[currentIndex].gambar = '';
            }
            syncToPreview();
            renderSummaryTable();
            if (window.showToast) window.showToast('Gambar soal telah dihapus.', 'info');
        });

        // Input Listeners untuk Live Sync
        [qInput, optA, expA, optB, expB, optC, expC, optD, expD].forEach(el => {
            el?.addEventListener('input', () => {
                saveCurrentFormState();
                syncToPreview();
            });
        });

        timerSelect?.addEventListener('change', () => {
            saveCurrentFormState();
            syncToPreview();
        });

        radioKeys.forEach(r => {
            r.addEventListener('change', () => {
                saveCurrentFormState();
            });
        });

        // Simulasi Klik Opsi di HP Murid (rulesgame.md Killer Feature)
        document.querySelectorAll('.preview-choice-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                saveCurrentFormState();
                const code = btn.dataset.code;
                const currentData = questionsData[currentIndex];
                const selectedOpt = currentData.pilihan.find(p => p.kode === code);
                const isCorrect = (code === currentData.kunci);

                if (isCorrect) {
                    prevAIFeedbackBox.className = 'p-3 bg-emerald-950/80 border border-emerald-500 rounded-2xl space-y-1 transition-all';
                    prevAIFeedbackText.innerHTML = `<span class="text-emerald-400 font-bold">✓ Jawaban Tepat!</span> ${selectedOpt.penjelasan || 'Hebat, konsep jawabanmu sudah benar!'}`;
                } else {
                    prevAIFeedbackBox.className = 'p-3 bg-rose-950/80 border border-rose-500 rounded-2xl space-y-1 transition-all';
                    prevAIFeedbackText.innerHTML = `<span class="text-rose-400 font-bold">✗ Belum Tepat.</span> ${selectedOpt.penjelasan || 'Perhatikan konsep dasar materi ini kembali ya!'}`;
                }
            });
        });

        // Tombol Tambah Soal Manual (Nilai Form Bersih Placeholder)
        btnAddNew?.addEventListener('click', () => {
            saveCurrentFormState();
            const newNum = questionsData.length + 1;
            questionsData.push({
                nomor: newNum,
                pertanyaan: '',
                gambar: '',
                durasi: parseInt(timerSelect.value, 10) || 20,
                kunci: 'A',
                pilihan: [
                    { kode: 'A', teks: '', penjelasan: '' },
                    { kode: 'B', teks: '', penjelasan: '' },
                    { kode: 'C', teks: '', penjelasan: '' },
                    { kode: 'D', teks: '', penjelasan: '' },
                ]
            });
            currentIndex = questionsData.length - 1;
            renderTabs();
            loadQuestionToForm(currentIndex);
            renderSummaryTable();
            if (window.showToast) window.showToast(`Butir soal ${newNum} berhasil ditambahkan!`, 'info');
        });

        // Tombol Hapus Soal Aktif
        btnDelete?.addEventListener('click', () => {
            if (questionsData.length <= 1) {
                if (window.showToast) window.showToast('Paket soal minimal harus memiliki 1 butir pertanyaan.', 'warning');
                return;
            }

            questionsData.splice(currentIndex, 1);
            if (currentIndex >= questionsData.length) {
                currentIndex = questionsData.length - 1;
            }
            renderTabs();
            loadQuestionToForm(currentIndex);
            renderSummaryTable();
            if (window.showToast) window.showToast('Butir soal berhasil dihapus.', 'info');
        });

        // Event Listener: Tangkap Soal dari AI Generator Modal
        window.addEventListener('questions-ai-generated', (e) => {
            const incoming = e.detail?.questions;
            if (Array.isArray(incoming) && incoming.length > 0) {
                questionsData = incoming.map((q, idx) => {
                    const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
                    return {
                        nomor: idx + 1,
                        pertanyaan: q.pertanyaan || '',
                        gambar: q.gambar || q.image || '',
                        durasi: 20,
                        kunci: correctOpt ? correctOpt.kode : 'A',
                        pilihan: q.pilihan.map(p => ({
                            kode: p.kode,
                            teks: p.teks,
                            penjelasan: p.penjelasan
                        }))
                    };
                });

                currentIndex = 0;
                renderTabs();
                loadQuestionToForm(0);
                renderSummaryTable();
                if (summaryCard) summaryCard.classList.remove('hidden');
            }
        });

        // Event Listener: Tangkap Soal dari Import Excel Modal
        window.addEventListener('questions-imported', (e) => {
            const incoming = e.detail?.questions;
            if (Array.isArray(incoming) && incoming.length > 0) {
                questionsData = incoming.map((q, idx) => {
                    const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
                    return {
                        nomor: idx + 1,
                        pertanyaan: q.pertanyaan || '',
                        gambar: q.gambar || q.image || '',
                        durasi: q.durasi || 20,
                        kunci: correctOpt ? correctOpt.kode : 'A',
                        pilihan: q.pilihan.map(p => ({
                            kode: p.kode,
                            teks: p.teks,
                            penjelasan: p.penjelasan
                        }))
                    };
                });

                // Perbarui judul paket kuis jika masih default
                const pkgInput = document.getElementById('packageTitleInput');
                if (pkgInput && e.detail?.fileName) {
                    const cleanName = e.detail.fileName.replace(/\.[^/.]+$/, '').replace(/[\-_]/g, ' ');
                    if (!pkgInput.value || pkgInput.value.includes('Hukum Newton')) {
                        pkgInput.value = `Paket Kuis - ${cleanName}`;
                    }
                }

                currentIndex = 0;
                renderTabs();
                loadQuestionToForm(0);
                renderSummaryTable();
                if (summaryCard) summaryCard.classList.remove('hidden');
            }
        });

        // Periksa apakah ada soal hasil impor yang menunggu di sessionStorage (dari dashboard / bank soal)
        try {
            const pendingQuestions = sessionStorage.getItem('pending_imported_questions');
            const pendingFileName = sessionStorage.getItem('pending_imported_filename');
            if (pendingQuestions) {
                const parsed = JSON.parse(pendingQuestions);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    questionsData = parsed.map((q, idx) => {
                        const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
                        return {
                            nomor: idx + 1,
                            pertanyaan: q.pertanyaan || '',
                            gambar: q.gambar || q.image || '',
                            durasi: q.durasi || 20,
                            kunci: correctOpt ? correctOpt.kode : 'A',
                            pilihan: q.pilihan.map(p => ({
                                kode: p.kode,
                                teks: p.teks,
                                penjelasan: p.penjelasan
                            }))
                        };
                    });

                    if (pendingFileName) {
                        const pkgInput = document.getElementById('packageTitleInput');
                        if (pkgInput) {
                            const cleanName = pendingFileName.replace(/\.[^/.]+$/, '').replace(/[\-_]/g, ' ');
                            pkgInput.value = `Paket Kuis - ${cleanName}`;
                        }
                    }

                    sessionStorage.removeItem('pending_imported_questions');
                    sessionStorage.removeItem('pending_imported_filename');

                    if (summaryCard) summaryCard.classList.remove('hidden');
                    if (window.showToast) {
                        window.showToast(`${questionsData.length} butir soal dari Excel berhasil dimuat ke editor!`, 'success');
                    }
                }
            }
        } catch (e) {
            console.error('Error membaca pending_imported_questions:', e);
        }

        // Animasi 60fps Rotasi Icon Chevron Dropdown untuk Semua Select
        document.querySelectorAll('.select-dropdown-wrapper').forEach(wrapper => {
            const selectEl = wrapper.querySelector('select');
            const iconEl = wrapper.querySelector('.dropdown-chevron-icon');
            if (selectEl && iconEl) {
                selectEl.addEventListener('focus', () => {
                    iconEl.style.transform = 'translateY(-50%) rotate(180deg)';
                    iconEl.classList.add('text-brand-emerald');
                    iconEl.classList.remove('text-slate-400');
                });
                selectEl.addEventListener('blur', () => {
                    iconEl.style.transform = 'translateY(-50%) rotate(0deg)';
                    iconEl.classList.remove('text-brand-emerald');
                    iconEl.classList.add('text-slate-400');
                });
                selectEl.addEventListener('change', () => {
                    iconEl.style.transform = 'translateY(-50%) rotate(0deg)';
                    iconEl.classList.remove('text-brand-emerald');
                    iconEl.classList.add('text-slate-400');
                });
            }
        });

        // Tombol Simpan Paket Soal ke Database
        document.getElementById('btnSaveQuestionPackage')?.addEventListener('click', async () => {
            saveCurrentFormState();
            const pkgTitle = document.getElementById('packageTitleInput')?.value?.trim() || 'Paket Soal Baru';
            const subjectVal = document.getElementById('packageSubjectSelect')?.value || 'Umum';
            const saveBtn = document.getElementById('btnSaveQuestionPackage');

            if (!questionsData || questionsData.length === 0) {
                if (window.showToast) window.showToast('Minimal harus ada 1 butir soal untuk disimpan.', 'error');
                return;
            }

            const originalHtml = saveBtn.innerHTML;
            saveBtn.disabled = true;
            saveBtn.innerHTML = `
                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Menyimpan ke Database...</span>
            `;

            try {
                const saveUrl = "{{ isset($quiz) ? route('quiz.update', $quiz->id) : route('quiz.store') }}";
                const saveMethod = "{{ isset($quiz) ? 'PUT' : 'POST' }}";

                const response = await fetch(saveUrl, {
                    method: saveMethod,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        title: pkgTitle,
                        subject: subjectVal,
                        grade: '7',
                        topic: pkgTitle,
                        difficulty: 'Sedang',
                        questions: questionsData
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    if (window.showToast) {
                        window.showToast(data.message || 'Paket soal berhasil disimpan!', 'success');
                    }
                    setTimeout(() => {
                        window.location.href = data.redirect || "{{ route('quiz.index') }}";
                    }, 800);
                } else {
                    throw new Error(data.message || 'Gagal menyimpan paket soal.');
                }
            } catch (err) {
                if (window.showToast) {
                    window.showToast(err.message || 'Terjadi kesalahan sistem saat menyimpan ke database.', 'error');
                }
                saveBtn.disabled = false;
                saveBtn.innerHTML = originalHtml;
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
        });

        // Inisialisasi Pertama
        renderTabs();
        loadQuestionToForm(0);
        renderSummaryTable();
    });
</script>
@endpush
