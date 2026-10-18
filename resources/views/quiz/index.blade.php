@extends('layouts.dashboard')

@section('title', $status === 'archived' ? 'Kotak Arsip Paket Soal' : 'Bank Soal Kuis')
@section('page_title', $status === 'archived' ? 'Kotak Arsip Paket Soal' : 'Bank Soal Kuis & Modul Evaluasi')
@section('page_subtitle', $status === 'archived' ? 'Kelola paket soal yang diarsipkan dengan ketentuan retensi otomatis 30 hari' : 'Kelola paket soal kuis SMP lengkap dengan dukungan Generator AI Gemini & Impor Excel')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 pb-8">

    <!-- Tab Filter Status: Paket Aktif vs Kotak Arsip -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-2xl w-fit border border-slate-200/80 shadow-2xs">
            <a href="{{ route('quiz.index', array_filter(array_merge(request()->all(), ['status' => 'active']))) }}" 
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold transition-all inline-flex items-center gap-2 {{ $status !== 'archived' ? 'bg-white text-emerald-800 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <i data-lucide="layers" class="w-4 h-4 {{ $status !== 'archived' ? 'text-brand-emerald' : 'text-slate-400' }}" aria-hidden="true"></i>
                <span>Paket Aktif</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-black {{ $status !== 'archived' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                    {{ $activeCount }}
                </span>
            </a>
            <a href="{{ route('quiz.index', array_filter(array_merge(request()->all(), ['status' => 'archived']))) }}" 
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold transition-all inline-flex items-center gap-2 {{ $status === 'archived' ? 'bg-white text-rose-800 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <i data-lucide="archive" class="w-4 h-4 {{ $status === 'archived' ? 'text-rose-600' : 'text-slate-400' }}" aria-hidden="true"></i>
                <span>Kotak Arsip</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-black {{ $status === 'archived' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700' }}">
                    {{ $archivedCount }}
                </span>
            </a>
        </div>

        @if($status === 'archived')
            <a href="{{ route('quiz.index', array_filter(array_merge(request()->all(), ['status' => 'active']))) }}" class="min-h-[40px] px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold shrink-0 transition-colors inline-flex items-center gap-1.5 shadow-2xs w-fit">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5" aria-hidden="true"></i>
                <span>Kembali ke Paket Aktif</span>
            </a>
        @endif
    </div>

    @if($status === 'archived')
        <!-- Ketentuan Retensi 30 Hari Kotak Arsip -->
        <div class="p-4 sm:p-5 rounded-3xl bg-amber-50/90 border-2 border-amber-300 text-amber-950 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-2xs">
                    <i data-lucide="clock" class="w-5 h-5 stroke-[2.5]" aria-hidden="true"></i>
                </div>
                <div class="space-y-0.5">
                    <h4 class="text-sm font-black text-amber-950 flex items-center gap-1.5">
                        <span>Aturan Retensi Kotak Arsip (30 Hari)</span>
                        <span class="px-2 py-0.5 rounded-md bg-amber-200 text-[10px] font-extrabold text-amber-900">Kebijakan Otomatis</span>
                    </h4>
                    <p class="text-xs text-amber-900/90 leading-relaxed font-medium">
                        Paket soal yang berada di Kotak Arsip akan <strong>tersimpan aman selama 30 hari</strong>. Setelah 30 hari sejak tanggal pengarsipan, paket soal akan <strong>dihapus permanen secara otomatis oleh sistem</strong>. Anda dapat memulihkannya kapan saja kembali ke Bank Soal Aktif.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- Top Action Bar: Search, Filter Mapel, AI Generator, Import Excel & Buat Baru -->
    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-3xl border border-slate-200/90 shadow-sm">
        
        <!-- Search & Filter Mapel Form -->
        <form action="{{ route('quiz.index') }}" method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1" id="quizSearchForm">
            @if($status === 'archived')
                <input type="hidden" name="status" value="archived">
            @endif
            @if(request()->filled('scope'))
                <input type="hidden" name="scope" value="{{ request('scope') }}">
            @endif

            <!-- Search Input -->
            <div class="relative flex-1 max-w-md">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                <input 
                    type="text" 
                    name="search"
                    id="searchQuizInput"
                    value="{{ request('search') }}"
                    placeholder="Cari materi kuis, topik, atau bab..." 
                    class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs sm:text-sm font-semibold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all min-h-[44px]"
                >
                @if(request()->filled('search'))
                    <a href="{{ route('quiz.index', array_filter(array_merge(request()->except('search'), ['status' => $status]))) }}" 
                       class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1"
                       title="Hapus pencarian">
                        <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
                    </a>
                @endif
            </div>

            <!-- Filter Mapel Dropdown (Sesuai Mata Pelajaran Guru) -->
            <div class="relative sm:w-56 filter-dropdown-wrapper">
                <select name="subject" id="filterSubject" onchange="this.form.submit()" class="w-full min-h-[44px] pl-3.5 pr-9 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs sm:text-sm font-bold text-slate-700 outline-none focus:bg-white focus:border-brand-emerald transition-all appearance-none cursor-pointer">
                    <option value="all">Semua Mapel</option>
                    @if(isset($subjects) && $subjects->isNotEmpty())
                        @foreach($subjects as $subj)
                            <option value="{{ strtolower($subj->name) }}" {{ (request('subject') === strtolower($subj->name) || request('subject') === $subj->name) ? 'selected' : '' }}>{{ $subj->name }}</option>
                        @endforeach
                    @else
                        <option value="all" disabled>Belum ada mapel diampu</option>
                    @endif
                </select>
                <i data-lucide="chevron-down" class="filter-chevron w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none transition-transform duration-300 transform-gpu" aria-hidden="true"></i>
            </div>
        </form>

        @if($status !== 'archived')
            <!-- Tombol Aksi Tambah Soal (Wajib Ada: Import Excel, Unduh Format, Generate AI, & Manual) -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <!-- 1. Import dari Excel -->
                <button type="button" class="btnOpenModalImportExcel min-h-[44px] px-3.5 py-2 bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 hover:border-emerald-300 border border-slate-200 text-slate-700 font-bold rounded-2xl text-xs transition-colors inline-flex items-center gap-1.5 shadow-2xs">
                    <i data-lucide="upload" class="w-3.5 h-3.5 text-brand-emerald" aria-hidden="true"></i>
                    <span>Import Excel</span>
                </button>

                <!-- 2. Generate Soal dari AI (rulesmembuatsoal.md) -->
                <button type="button" class="btnOpenModalAI min-h-[44px] px-3.5 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold rounded-2xl text-xs transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1.5">
                    <i data-lucide="cpu" class="w-3.5 h-3.5 fill-white" aria-hidden="true"></i>
                    <span>Generate AI</span>
                </button>

                <!-- 3. Buat Manual -->
                <a href="{{ route('quiz.create') }}" class="min-h-[44px] px-4 py-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold rounded-2xl text-xs transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1.5">
                    <i data-lucide="plus" class="w-3.5 h-3.5 stroke-[3]" aria-hidden="true"></i>
                    <span>Tambah Paket</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Grid Card Paket Bank Soal -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" id="quizGrid">
        
        @forelse($quizzes as $quiz)
        <div class="quiz-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between" data-subject="{{ strtolower($quiz->subject) }}">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $status === 'archived' ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-emerald-50 text-brand-emerald border border-emerald-200' }} text-xs font-bold">
                        {{ ucfirst($quiz->subject) }} &bull; Kelas {{ $quiz->grade ?? '7' }}
                    </span>

                    @if($status === 'archived')
                        @php
                            $daysPassed = (int) ($quiz->deleted_at ? $quiz->deleted_at->diffInDays(now()) : 0);
                            $daysLeft = max(0, 30 - $daysPassed);
                        @endphp
                        <span class="inline-flex items-center gap-1 text-[11px] font-black {{ $daysLeft <= 5 ? 'text-rose-700 bg-rose-100 border border-rose-200' : 'text-amber-800 bg-amber-100 border border-amber-200' }} px-2.5 py-0.5 rounded-full" title="Otomatis musnah dalam {{ $daysLeft }} hari">
                            <i data-lucide="clock" class="w-3 h-3" aria-hidden="true"></i> Sisa {{ $daysLeft }} Hari
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-[11px] font-black text-emerald-700 bg-emerald-100/70 px-2.5 py-0.5 rounded-full">
                            <i data-lucide="check" class="w-3 h-3" aria-hidden="true"></i> {{ $quiz->questions_count }} Soal
                        </span>
                    @endif
                </div>

                <h3 class="text-base font-extrabold text-slate-900 leading-snug">
                    {{ $quiz->title }}
                </h3>
                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    {{ $quiz->description ?? $quiz->topic ?? 'Latihan terstruktur berbasis kurikulum SMP Islam Parung.' }}
                </p>

                <div class="flex items-center gap-2 pt-1">
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-[10px] font-bold text-emerald-700 border border-emerald-100">
                        ⚡ AI Feedback Ready
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[10px] font-bold text-slate-600">
                        {{ ucfirst($quiz->difficulty) }}
                    </span>
                    @if($status === 'archived')
                        <span class="px-2 py-0.5 rounded-md bg-amber-50 text-[10px] font-bold text-amber-700 border border-amber-100">
                            Diarsipkan {{ $quiz->deleted_at?->translatedFormat('d M Y') ?? 'Baru saja' }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="pt-5 mt-4 border-t border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-1 text-[11px] font-bold text-slate-400">
                    <i data-lucide="clock" class="w-3.5 h-3.5" aria-hidden="true"></i>
                    <span>{{ $quiz->duration_per_question }} dtk / soal</span>
                </div>

                <div class="flex items-center gap-2">
                    @if($status === 'archived')
                        <!-- Aksi di Kotak Arsip: Pulihkan & Hapus Permanen -->
                        <button type="button" 
                                class="btnRestoreQuiz min-h-[36px] px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-brand-emerald border border-emerald-200 text-xs font-extrabold rounded-xl transition-all inline-flex items-center gap-1.5 active:scale-95"
                                data-id="{{ $quiz->id }}"
                                data-title="{{ $quiz->title }}">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5 stroke-[2.5]" aria-hidden="true"></i>
                            <span>Pulihkan</span>
                        </button>
                        <button type="button" 
                                class="btnForceDeleteQuiz min-h-[36px] px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold rounded-xl transition-all inline-flex items-center gap-1.5 active:scale-95 shadow-2xs"
                                data-id="{{ $quiz->id }}"
                                data-title="{{ $quiz->title }}">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            <span>Hapus Permanen</span>
                        </button>
                    @else
                        <!-- Aksi di Paket Aktif: Edit, Mainkan, & Arsipkan -->
                        <a href="{{ route('quiz.edit', $quiz->id) }}" class="min-h-[36px] px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                            Edit
                        </a>
                        <button type="button" class="btnOpenModalSesi min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1.5">
                            <i data-lucide="play" class="w-3.5 h-3.5 fill-white" aria-hidden="true"></i>
                            <span>Mainkan</span>
                        </button>
                        <button type="button" 
                                class="btnArchiveQuiz min-h-[36px] p-2 bg-slate-50 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 border border-slate-200 text-slate-400 rounded-xl transition-colors inline-flex items-center justify-center active:scale-95"
                                data-id="{{ $quiz->id }}"
                                data-title="{{ $quiz->title }}"
                                title="Pindahkan ke Kotak Arsip">
                            <i data-lucide="archive" class="w-4 h-4" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-full bg-white rounded-3xl border border-slate-200 p-12 text-center text-slate-400">
            @if(request()->filled('search') || (request()->filled('subject') && request('subject') !== 'all'))
                <i data-lucide="search-x" class="w-10 h-10 mx-auto text-slate-300 mb-3" aria-hidden="true"></i>
                <p class="font-bold text-slate-700 text-sm">
                    Tidak ada paket soal yang cocok
                </p>
                <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">
                    Tidak ditemukan paket soal untuk kata kunci "{{ request('search') }}"{{ request()->filled('subject') && request('subject') !== 'all' ? ' pada mata pelajaran ' . ucfirst(request('subject')) : '' }}.
                </p>
                <div class="mt-4">
                    <a href="{{ route('quiz.index', ['status' => $status]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Reset Pencarian</span>
                    </a>
                </div>
            @else
                <i data-lucide="{{ $status === 'archived' ? 'archive' : 'book-open' }}" class="w-10 h-10 mx-auto text-slate-300 mb-3" aria-hidden="true"></i>
                <p class="font-bold text-slate-600 text-sm">
                    {{ $status === 'archived' ? 'Kotak Arsip Sedang Kosong' : 'Belum Ada Paket Soal Tersimpan' }}
                </p>
                <p class="text-xs text-slate-400 mt-1">
                    {{ $status === 'archived' ? 'Paket soal yang Anda arsipkan akan tersimpan di sini selama 30 hari sebelum dihapus permanen.' : 'Buat paket soal baru atau import file dari format Excel di atas.' }}
                </p>
            @endif
        </div>
        @endforelse

    </div>

</div>

<!-- MODAL 1: KONFIRMASI ARSIPKAN PAKET SOAL (DENGAN PENJELASAN RULE 30 HARI) -->
<div id="modalArchiveQuiz" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 p-6 space-y-4" id="modalArchiveQuizCard">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                <i data-lucide="archive" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="text-base font-black text-slate-900 leading-tight">Pindahkan ke Kotak Arsip?</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Paket soal: <strong id="archiveQuizTitle" class="text-slate-800"></strong>
                </p>
            </div>
        </div>

        <!-- Ketentuan Aturan 30 Hari -->
        <div class="p-4 rounded-2xl bg-amber-50/90 border-2 border-amber-200 text-left space-y-2">
            <div class="flex items-center gap-2 text-xs font-black text-amber-900">
                <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600" aria-hidden="true"></i>
                <span>Ketentuan & Aturan Pengarsipan Soal</span>
            </div>
            <ul class="text-xs text-amber-800 space-y-1.5 list-disc pl-4 leading-relaxed font-medium">
                <li>Paket soal akan dipindahkan ke tab <strong>Kotak Arsip</strong> dan tidak dapat dipilih oleh murid saat sesi kuis.</li>
                <li>Sistem memberikan batas retensi penyimpanan selama <strong>30 hari</strong>.</li>
                <li>Setelah <strong>30 hari</strong>, data soal dan histori paket ini akan <strong>terhapus otomatis secara permanen</strong>.</li>
                <li>Anda dapat <strong>memulihkan (restore)</strong> paket soal ini kapan saja sebelum batas 30 hari berakhir.</li>
            </ul>
        </div>

        <form id="formArchiveQuiz" method="POST" class="pt-2 flex items-center justify-end gap-2.5">
            @csrf
            @method('DELETE')
            <button type="button" class="btnTutupArchiveQuiz min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                Batal
            </button>
            <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95 transition-transform">
                Ya, Pindahkan ke Arsip
            </button>
        </form>
    </div>
</div>

<!-- MODAL 2: KONFIRMASI PULIHKAN PAKET SOAL DARI ARSIP -->
<div id="modalRestoreQuiz" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 p-6 text-center space-y-4" id="modalRestoreQuizCard">
        <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center mx-auto">
            <i data-lucide="rotate-ccw" class="w-7 h-7 stroke-[2.5]" aria-hidden="true"></i>
        </div>
        <div>
            <h3 class="text-base font-black text-slate-900">Pulihkan Paket Soal?</h3>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Paket soal <strong id="restoreQuizTitle" class="text-slate-800"></strong> akan dipulihkan kembali ke <strong>Bank Soal Aktif</strong>.
            </p>
            <div class="mt-3 p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-[11px] text-left">
                ✅ Guru dan murid dapat segera menggunakan paket soal ini kembali untuk sesi ujian kuis interaktif.
            </div>
        </div>

        <form id="formRestoreQuiz" method="POST" class="pt-2 flex items-center justify-center gap-2.5">
            @csrf
            <button type="button" class="btnTutupRestoreQuiz min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                Batal
            </button>
            <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95 transition-transform">
                Ya, Pulihkan Sekarang
            </button>
        </form>
    </div>
</div>

<!-- MODAL 3: KONFIRMASI HAPUS PERMANEN PAKET SOAL DARI ARSIP -->
<div id="modalForceDeleteQuiz" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 p-6 text-center space-y-4" id="modalForceDeleteQuizCard">
        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
            <i data-lucide="trash-2" class="w-7 h-7 stroke-[2.5]" aria-hidden="true"></i>
        </div>
        <div>
            <h3 class="text-base font-black text-slate-900">Hapus Permanen Sekarang?</h3>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Anda akan menghapus permanen paket soal <strong id="forceDeleteQuizTitle" class="text-slate-800"></strong>.
            </p>
            <div class="mt-3 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-[11px] text-left space-y-1">
                <div class="font-extrabold text-rose-950 flex items-center gap-1.5">
                    <i data-lucide="triangle-alert" class="w-3.5 h-3.5 text-rose-600" aria-hidden="true"></i>
                    <span>Tindakan Tidak Dapat Dibatalkan</span>
                </div>
                <p class="leading-relaxed">
                    Seluruh butir soal, kunci jawaban, dan konfigurasi paket akan <strong>dimusnahkan secara permanen dari server</strong> saat ini juga tanpa menunggu batas 30 hari.
                </p>
            </div>
        </div>

        <form id="formForceDeleteQuiz" method="POST" class="pt-2 flex items-center justify-center gap-2.5">
            @csrf
            @method('DELETE')
            <button type="button" class="btnTutupForceDeleteQuiz min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                Batal
            </button>
            <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95 transition-transform">
                Ya, Hapus Permanen
            </button>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Search & Filter Mapel
        const searchInput = document.getElementById('searchQuizInput');
        const filterSelect = document.getElementById('filterSubject');
        const cards = document.querySelectorAll('.quiz-card');

        function filterCards() {
            const query = searchInput?.value.toLowerCase().trim() || '';
            const selectedSubject = (filterSelect?.value || 'all').toLowerCase().trim();

            cards.forEach(card => {
                const title = card.querySelector('h3')?.textContent.toLowerCase() || '';
                const desc = card.querySelector('p')?.textContent.toLowerCase() || '';
                const cardSubject = (card.getAttribute('data-subject') || '').toLowerCase().trim();
                const matchesQuery = !query || title.includes(query) || desc.includes(query);
                const matchesSubject = selectedSubject === 'all' || 
                    cardSubject === selectedSubject || 
                    cardSubject.includes(selectedSubject) || 
                    selectedSubject.includes(cardSubject);

                if (matchesQuery && matchesSubject) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        searchInput?.addEventListener('input', filterCards);
        filterSelect?.addEventListener('change', filterCards);

        // Animasi Rotasi Chevron Dropdown Mapel (Smooth 60fps)
        const filterChevron = document.querySelector('.filter-chevron');
        if (filterSelect && filterChevron) {
            filterSelect.addEventListener('focus', () => {
                filterChevron.style.transform = 'translateY(-50%) rotate(180deg)';
                filterChevron.classList.add('text-brand-emerald');
                filterChevron.classList.remove('text-slate-400');
            });
            filterSelect.addEventListener('blur', () => {
                filterChevron.style.transform = 'translateY(-50%) rotate(0deg)';
                filterChevron.classList.remove('text-brand-emerald');
                filterChevron.classList.add('text-slate-400');
            });
            filterSelect.addEventListener('change', () => {
                filterChevron.style.transform = 'translateY(-50%) rotate(0deg)';
                filterChevron.classList.remove('text-brand-emerald');
                filterChevron.classList.add('text-slate-400');
            });
        }

        // 2. Helper Animasi Modal Standar M3
        function bindModal(modalId, cardId, openBtnsSelector, closeBtnsSelector) {
            const modal = document.getElementById(modalId);
            const card = document.getElementById(cardId);
            const openBtns = document.querySelectorAll(openBtnsSelector);
            const closeBtns = document.querySelectorAll(closeBtnsSelector);
            const backdrop = modal?.querySelector('.modalBackdrop');

            function open() {
                if (!modal) return;
                modal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    modal.classList.remove('opacity-0');
                    modal.classList.add('opacity-100');
                    if (card) {
                        card.classList.remove('scale-95');
                        card.classList.add('scale-100');
                    }
                });
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }

            function close() {
                if (!modal) return;
                modal.classList.remove('opacity-100');
                modal.classList.add('opacity-0');
                if (card) {
                    card.classList.remove('scale-100');
                    card.classList.add('scale-95');
                }
                setTimeout(() => modal.classList.add('hidden'), 250);
            }

            openBtns.forEach(btn => btn.addEventListener('click', open));
            closeBtns.forEach(btn => btn.addEventListener('click', close));
            if (backdrop) backdrop.addEventListener('click', close);

            return { open, close };
        }

        // 3. Bind Modal Arsipkan Quiz
        const archiveModalCtrl = bindModal('modalArchiveQuiz', 'modalArchiveQuizCard', '.btnArchiveQuiz', '.btnTutupArchiveQuiz');
        document.querySelectorAll('.btnArchiveQuiz').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const title = btn.getAttribute('data-title');
                const form = document.getElementById('formArchiveQuiz');
                if (form) form.action = `/quiz/${id}`;
                const titleEl = document.getElementById('archiveQuizTitle');
                if (titleEl) titleEl.textContent = `"${title}"`;
            });
        });

        // 4. Bind Modal Pulihkan Quiz (Restore)
        const restoreModalCtrl = bindModal('modalRestoreQuiz', 'modalRestoreQuizCard', '.btnRestoreQuiz', '.btnTutupRestoreQuiz');
        document.querySelectorAll('.btnRestoreQuiz').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const title = btn.getAttribute('data-title');
                const form = document.getElementById('formRestoreQuiz');
                if (form) form.action = `/quiz/${id}/restore`;
                const titleEl = document.getElementById('restoreQuizTitle');
                if (titleEl) titleEl.textContent = `"${title}"`;
            });
        });

        // 5. Bind Modal Hapus Permanen Quiz (Force Delete)
        const forceDeleteModalCtrl = bindModal('modalForceDeleteQuiz', 'modalForceDeleteQuizCard', '.btnForceDeleteQuiz', '.btnTutupForceDeleteQuiz');
        document.querySelectorAll('.btnForceDeleteQuiz').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const title = btn.getAttribute('data-title');
                const form = document.getElementById('formForceDeleteQuiz');
                if (form) form.action = `/quiz/${id}/force`;
                const titleEl = document.getElementById('forceDeleteQuizTitle');
                if (titleEl) titleEl.textContent = `"${title}"`;
            });
        });
    });
</script>
@endpush
