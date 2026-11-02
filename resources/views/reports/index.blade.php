@extends('layouts.dashboard')

@section('title', 'Laporan Nilai & Analitik')
@section('page_title', $selectedSession ? 'Rincian Nilai Sesi Ujian' : 'Laporan Nilai Siswa')
@section('page_subtitle', $selectedSession ? 'Analisis ketercapaian KKM dan rekap perolehan skor peserta kuis' : 'Pilih sesi kuis untuk melihat rincian peringkat, akurasi, dan nilai siswa')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 pb-8">

    @if(! $selectedSession)
        {{-- ========================================================================= --}}
        {{-- TAMPILAN 1: KATALOG & PILIHAN SESI KUIS (STEP UTAMA SEBELUM BUKA NILAI)   --}}
        {{-- ========================================================================= --}}

        <!-- Top Header & Ringkasan Global Sesi -->
        <div class="bg-white p-5 sm:p-7 rounded-3xl border border-slate-200/90 shadow-sm space-y-5">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-brand-emerald text-xs font-bold border border-emerald-200 mb-2">
                        <i data-lucide="folder" class="w-3.5 h-3.5 stroke-[2.5]" aria-hidden="true"></i>
                        <span>Pilih Sesi Ujian</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                        Daftar Riwayat Sesi Kuis & Game
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                        Klik pada kartu sesi kuis untuk melihat detail peringkat, akurasi soal, dan ketuntasan KKM siswa.
                    </p>
                </div>

                <!-- 3 Quick Badges -->
                <div class="flex items-center gap-3 shrink-0">
                    <div class="px-4 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 text-center">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Sesi</span>
                        <span class="text-lg font-black text-slate-900">{{ $totalAllSessions }}</span>
                    </div>
                    <div class="px-4 py-2.5 rounded-2xl bg-emerald-50/60 border border-emerald-200 text-center">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-brand-emerald block">Selesai</span>
                        <span class="text-lg font-black text-brand-emerald">{{ $totalAllFinished }}</span>
                    </div>
                    <div class="px-4 py-2.5 rounded-2xl bg-blue-50/60 border border-blue-200 text-center">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 block">Total Siswa</span>
                        <span class="text-lg font-black text-blue-700">{{ $totalAllParticipants }}</span>
                    </div>
                </div>
            </div>

            <!-- Toolbar Pencarian & Filter Status -->
            <form action="{{ route('reports.index') }}" method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-3 border-t border-slate-100" id="reportsSearchForm">
                @if(request()->filled('status') && request('status') !== 'all')
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif

                <!-- Search Input -->
                <div class="relative flex-1 max-w-md">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                    <input type="text" 
                           name="search"
                           id="searchSessionInput" 
                           value="{{ request('search') }}"
                           placeholder="Cari materi kuis, kelas, atau kode PIN..." 
                           class="w-full min-h-[44px] pl-10 pr-10 py-2 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald transition-all">
                    @if(request()->filled('search'))
                        <a href="{{ route('reports.index', array_filter(request()->except('search'))) }}" 
                           class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1"
                           title="Hapus pencarian">
                            <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>

                <!-- Filter Kelas Dropdown -->
                <div class="relative">
                    <select name="class_name" id="filterClassSelect" onchange="this.form.submit()" class="min-h-[44px] px-3.5 py-2 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald transition-all cursor-pointer pr-8">
                        <option value="all">Semua Kelas</option>
                        @foreach($allClassOptions as $clsOption)
                            <option value="{{ $clsOption }}" {{ request('class_name') === $clsOption ? 'selected' : '' }}>Kelas {{ $clsOption }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Filter Pills -->
                @php
                    $activeStatus = request('status', 'all');
                @endphp
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0" id="filterStatusPills">
                    @foreach([
                        'all' => 'Semua Sesi',
                        'finished' => 'Selesai',
                        'playing' => 'Berlangsung',
                        'waiting' => 'Lobi'
                    ] as $stKey => $stLabel)
                        <a href="{{ route('reports.index', array_filter(array_merge(request()->all(), ['status' => $stKey]))) }}" 
                           class="filter-status-btn px-3.5 py-2 rounded-xl text-xs font-extrabold transition-all shrink-0 {{ $activeStatus === $stKey ? 'bg-brand-emerald text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                           data-status="{{ $stKey }}">
                            {{ $stLabel }}
                        </a>
                    @endforeach
                </div>
            </form>
        </div>

        <!-- Grid Kartu Sesi Kuis (Bento Grid) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" id="sessionCardsGrid">
            @forelse($sessions as $sess)
                @php
                    $isFinished = $sess->status === 'finished';
                    $isPlaying = $sess->status === 'playing';
                    $isWaiting = $sess->status === 'waiting';
                    $modeLabel = match($sess->mode) {
                        'kelompok' => 'Mode Kelompok',
                        'survival' => 'Cepat Tepat',
                        default => 'Klasik Individu',
                    };
                    $dateFormatted = $sess->created_at ? $sess->created_at->format('d M Y, H:i') . ' WIB' : 'Hari ini';
                @endphp

                <div class="session-card group bg-white rounded-3xl border border-slate-200/90 hover:border-brand-emerald/40 hover:shadow-lg transition-all duration-200 flex flex-col justify-between p-5 sm:p-6"
                     data-title="{{ strtolower($sess->quiz_title) }}"
                     data-code="{{ strtolower($sess->room_code) }}"
                     data-class="{{ strtolower($sess->class_name ?? '') }}"
                     data-status="{{ $sess->status }}">

                    <div class="space-y-4">
                        <!-- Header Kartu: Status, Kelas & PIN -->
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @if($isFinished)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-brand-emerald border border-emerald-200 text-[11px] font-extrabold">
                                        <i data-lucide="circle-check" class="w-3.5 h-3.5 stroke-[2.5]" aria-hidden="true"></i>
                                        <span>Selesai Evaluasi</span>
                                    </span>
                                @elseif($isPlaying)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-extrabold animate-pulse">
                                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                        <span>Sedang Berlangsung</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-extrabold">
                                        <i data-lucide="clock" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                        <span>Ruang Lobi</span>
                                    </span>
                                @endif

                                @if(!empty($sess->class_name))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 text-[11px] font-black border border-amber-200">
                                        <i data-lucide="graduation-cap" class="w-3 h-3 text-amber-600"></i>
                                        <span>Kelas {{ $sess->class_name }}</span>
                                    </span>
                                @endif
                            </div>

                            <span class="font-mono text-xs font-black text-slate-700 bg-slate-100 px-2.5 py-1 rounded-xl border border-slate-200 shrink-0">
                                PIN: {{ $sess->room_code }}
                            </span>
                        </div>

                        <!-- Judul Kuis & Info -->
                        <div class="space-y-1">
                            <h3 class="text-base sm:text-lg font-black text-slate-900 group-hover:text-brand-emerald transition-colors line-clamp-2">
                                {{ $sess->quiz_title }}
                            </h3>
                            <div class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                                <span class="inline-flex items-center gap-1">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400" aria-hidden="true"></i>
                                    <span>{{ $dateFormatted }}</span>
                                </span>
                                <span>•</span>
                                <span>{{ $modeLabel }}</span>
                            </div>

                            @if(Auth::user()?->role === 'admin' && $sess->teacher)
                                <p class="text-[11px] text-slate-400 font-medium pt-1">
                                    Pengampu: <span class="text-slate-700 font-semibold">{{ $sess->teacher->name }}</span>
                                </p>
                            @endif
                        </div>

                        <!-- Mini Strip Metrik Sesi -->
                        <div class="grid grid-cols-2 gap-2 p-3 rounded-2xl bg-slate-50 border border-slate-100">
                            <div class="space-y-0.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Peserta</span>
                                <span class="text-sm font-extrabold text-slate-800">
                                    {{ $sess->participants_count }} Siswa
                                </span>
                            </div>
                            <div class="space-y-0.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tipe Kuis</span>
                                <span class="text-sm font-extrabold text-slate-800 truncate block">
                                    {{ ucfirst($sess->session_type ?? 'Interaktif') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Tombol Aksi Buka Laporan -->
                    <div class="pt-4 mt-4 border-t border-slate-100 flex items-center gap-2">
                        <a href="{{ route('reports.index', ['session_id' => $sess->id]) }}" 
                           class="flex-1 min-h-[44px] px-4 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold rounded-2xl text-xs sm:text-sm transition-transform active:scale-95 shadow-sm inline-flex items-center justify-center gap-2">
                            <span>Buka Laporan Nilai</span>
                            <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                        </a>

                        @if($sess->participants_count > 0)
                            <a href="{{ route('reports.export', ['session_id' => $sess->id]) }}" 
                               class="min-h-[44px] min-w-[44px] p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-2xl transition-colors inline-flex items-center justify-center shadow-xs"
                               title="Unduh Rekap CSV/Excel">
                                <i data-lucide="download" class="w-4 h-4" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>

                </div>
            @empty
                <div class="col-span-full bg-white rounded-3xl border border-slate-200/90 shadow-sm p-12 text-center space-y-4">
                    @if(request()->filled('search') || (request()->filled('class_name') && request('class_name') !== 'all') || (request()->filled('status') && request('status') !== 'all'))
                        <div class="w-16 h-16 rounded-3xl bg-rose-50 text-rose-500 mx-auto flex items-center justify-center">
                            <i data-lucide="search-x" class="w-8 h-8 stroke-[1.5]" aria-hidden="true"></i>
                        </div>
                        <div class="max-w-md mx-auto space-y-1">
                            <h3 class="text-base sm:text-lg font-black text-slate-900">Tidak Ada Sesi yang Cocok</h3>
                            <p class="text-xs sm:text-sm text-slate-500 font-medium">
                                Tidak ditemukan sesi kuis yang cocok dengan filter atau kata kunci "{{ request('search') }}"{{ request()->filled('class_name') && request('class_name') !== 'all' ? ' untuk Kelas ' . request('class_name') : '' }}.
                            </p>
                        </div>
                        <div class="pt-2">
                            <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold rounded-2xl text-xs sm:text-sm transition-colors">
                                <i data-lucide="rotate-ccw" class="w-4 h-4" aria-hidden="true"></i>
                                <span>Reset Filter</span>
                            </a>
                        </div>
                    @else
                        <div class="w-16 h-16 rounded-3xl bg-emerald-50 text-brand-emerald mx-auto flex items-center justify-center">
                            <i data-lucide="inbox" class="w-8 h-8 stroke-[1.5]" aria-hidden="true"></i>
                        </div>
                        <div class="max-w-md mx-auto space-y-1">
                            <h3 class="text-base sm:text-lg font-black text-slate-900">Belum Ada Sesi Kuis Dibuat</h3>
                            <p class="text-xs sm:text-sm text-slate-500 font-medium">
                                Anda belum memiliki riwayat pelaksanaan sesi kuis. Mulai sesi kuis interaktif baru untuk mengumpulkan nilai siswa.
                            </p>
                        </div>
                        <div class="pt-2">
                            <button type="button" class="btnOpenModalCreateSession min-h-[48px] px-6 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold rounded-2xl text-xs sm:text-sm transition-transform active:scale-95 shadow-sm inline-flex items-center gap-2">
                                <i data-lucide="circle-play" class="w-4 h-4" aria-hidden="true"></i>
                                <span>Buka Sesi Kuis Baru</span>
                            </button>
                        </div>
                    @endif
                </div>
            @endforelse
        </div>

        <div id="noMatchMessage" class="hidden bg-white rounded-3xl border border-slate-200/90 shadow-sm p-10 text-center text-slate-500 text-xs sm:text-sm font-semibold">
            Tidak ada sesi kuis yang cocok dengan kata kunci pencarian atau filter yang dipilih.
        </div>

    @else
        
        {{-- TAMPILAN 2: RINCIAN NILAI SPESIFIK SESI TERPILIH (ACCORDING TO USER FLOW) --}}
        
        <!-- Top Navigation Bar: Tombol Kembali ke Daftar Sesi & Breadcrumb Status -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('reports.index') }}" 
               class="min-h-[44px] px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-200/90 hover:border-brand-emerald/40 text-slate-700 hover:text-brand-emerald font-extrabold rounded-2xl text-xs sm:text-sm transition-all inline-flex items-center gap-2.5 active:scale-95 shadow-xs focus:outline-none focus:ring-2 focus:ring-brand-emerald/20 group" 
               title="Kembali ke pilihan katalog sesi kuis">
                <i data-lucide="arrow-left" class="w-4 h-4 stroke-[2.5] text-slate-400 group-hover:text-brand-emerald group-hover:-translate-x-0.5 transition-transform" aria-hidden="true"></i>
                <span>Daftar Sesi</span>
            </a>

            <!-- Breadcrumb Path Indikator -->
            <div class="hidden sm:inline-flex items-center gap-2 text-xs font-semibold text-slate-400">
                <a href="{{ route('reports.index') }}" class="hover:text-brand-emerald transition-colors">Katalog Sesi</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300" aria-hidden="true"></i>
                <span class="text-slate-700 font-bold truncate max-w-[200px] md:max-w-xs">{{ $selectedSession->quiz_title }}</span>
            </div>
        </div>

        <!-- Banner Info Sesi Aktif & Aksi Cepat (Responsif di Semua Device) -->
        <div class="bg-white p-5 sm:p-6 lg:p-7 rounded-3xl border border-slate-200/90 shadow-sm flex flex-col xl:flex-row xl:items-center justify-between gap-5">
            <!-- Sisi Kiri: Detail Informasi Sesi & Metadata -->
            <div class="space-y-2.5 min-w-0 flex-1">
                <!-- Badges Header: Status, PIN, Mode -->
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[11px] font-black tracking-wide uppercase border
                        {{ $selectedSession->status === 'finished' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($selectedSession->status === 'active' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-slate-100 text-slate-600 border-slate-200') }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $selectedSession->status === 'finished' ? 'bg-emerald-500' : ($selectedSession->status === 'active' ? 'bg-blue-500 animate-pulse' : 'bg-slate-400') }}"></span>
                        {{ strtoupper($selectedSession->status) }}
                    </span>

                    <span class="font-mono text-xs font-black text-slate-800 bg-slate-100 px-3 py-1 rounded-xl border border-slate-200 inline-flex items-center gap-1.5 shadow-2xs">
                        <i data-lucide="hash" class="w-3 h-3 text-slate-400" aria-hidden="true"></i>
                        <span>PIN: {{ $selectedSession->room_code }}</span>
                    </span>

                    @if(!empty($selectedSession->class_name))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-black tracking-wide uppercase bg-amber-50 text-amber-800 border border-amber-200">
                            <i data-lucide="graduation-cap" class="w-3.5 h-3.5 text-amber-600"></i>
                            <span>Kelas {{ $selectedSession->class_name }}</span>
                        </span>
                    @endif

                    @if($selectedSession->session_type ?? false)
                        <span class="text-[11px] font-bold text-slate-600 bg-slate-50 px-2.5 py-1 rounded-xl border border-slate-200 uppercase">
                            {{ $selectedSession->session_type === 'game' ? 'Game Mode' : 'Quiz Mode' }}
                        </span>
                    @endif
                </div>

                <!-- Judul Kuis: Lega, Bernapas, Tanpa Dipotong Sempit -->
                <h2 class="text-lg sm:text-xl md:text-2xl font-black text-slate-900 tracking-tight leading-snug break-words">
                    {{ $selectedSession->quiz_title }}
                </h2>

                <!-- Metadata: Tanggal Pelaksanaan, Guru, & Jumlah Peserta -->
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500 font-medium pt-0.5">
                    <span class="inline-flex items-center gap-1.5">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400" aria-hidden="true"></i>
                        Pelaksanaan: {{ $selectedSession->created_at ? $selectedSession->created_at->format('d M Y, H:i') . ' WIB' : '-' }}
                    </span>
                    @if($selectedSession->teacher)
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="user" class="w-3.5 h-3.5 text-slate-400" aria-hidden="true"></i>
                            Guru: {{ $selectedSession->teacher->name }}
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5">
                        <i data-lucide="users" class="w-3.5 h-3.5 text-slate-400" aria-hidden="true"></i>
                        {{ $totalStudents }} Siswa Ikut
                    </span>
                </div>
            </div>

            <!-- Sisi Kanan: Switcher Dropdown & Tombol Aksi (Unduh Excel & Cetak Rekap) -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0 pt-4 xl:pt-0 border-t xl:border-t-0 border-slate-100">
                <!-- Dropdown Switcher Cepat Antar Sesi -->
                <div class="relative w-full sm:w-auto">
                    <select onchange="window.location.href = '{{ route('reports.index') }}?session_id=' + this.value" 
                            class="w-full sm:w-60 min-h-[44px] pl-3.5 pr-8 py-2 bg-slate-50 hover:bg-slate-100 border-2 border-slate-200 rounded-2xl text-xs font-bold text-slate-700 outline-none focus:bg-white focus:border-brand-emerald transition-all appearance-none cursor-pointer"
                            title="Beralih ke sesi kuis lain">
                        @foreach($sessions as $sess)
                            <option value="{{ $sess->id }}" {{ $selectedSession->id === $sess->id ? 'selected' : '' }}>
                                {{ Str::limit($sess->quiz_title, 22) }} (PIN: {{ $sess->room_code }})
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                </div>

                <!-- Action Buttons: Unduh Excel & Cetak Rekap -->
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <!-- Tombol Ekspor CSV/Excel -->
                    <a href="{{ route('reports.export', ['session_id' => $selectedSession->id]) }}" 
                       class="flex-1 sm:flex-none min-h-[44px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold rounded-2xl text-xs transition-all inline-flex items-center justify-center gap-2 shadow-xs active:scale-95 whitespace-nowrap" 
                       title="Unduh data nilai format Excel/CSV">
                        <i data-lucide="download" class="w-4 h-4 stroke-[2.2]" aria-hidden="true"></i>
                        <span>Unduh Excel</span>
                    </a>

                    <!-- Tombol Cetak Rekap -->
                    <button type="button" 
                            onclick="window.print()" 
                            class="flex-1 sm:flex-none min-h-[44px] px-4 sm:px-5 py-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold rounded-2xl text-xs transition-all inline-flex items-center justify-center gap-2 shadow-sm shadow-emerald-700/20 active:scale-95 whitespace-nowrap"
                            title="Cetak formulir rekapitulasi nilai">
                        <i data-lucide="printer" class="w-4 h-4 stroke-[2.2]" aria-hidden="true"></i>
                        <span>Cetak Rekap</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 4 KPI Metrics Card Sesi Terpilih -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <!-- Rata-rata Nilai -->
            <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">Rata-Rata Kelas</span>
                    <span class="text-3xl font-black text-slate-900 block">{{ $averageScore }}</span>
                    <span class="text-[11px] text-emerald-600 font-medium">KKM Sekolah: 75.0</span>
                </div>
                <div class="w-12 h-12 bg-emerald-50 text-brand-emerald rounded-2xl flex items-center justify-center">
                    <i data-lucide="trending-up" class="w-6 h-6" aria-hidden="true"></i>
                </div>
            </div>

            <!-- Nilai Tertinggi -->
            <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">Skor Tertinggi</span>
                    <span class="text-3xl font-black text-brand-emerald block">{{ $highestScore }}</span>
                    <span class="text-[11px] text-slate-400 font-medium truncate max-w-[140px] block" title="Diraih oleh {{ $topStudentName }}">Diraih: {{ $topStudentName }}</span>
                </div>
                <div class="w-12 h-12 bg-amber-50 text-yellow-800 rounded-2xl flex items-center justify-center">
                    <i data-lucide="award" class="w-6 h-6" aria-hidden="true"></i>
                </div>
            </div>

            <!-- Persentase Tuntas KKM -->
            <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">Ketuntasan KKM</span>
                    <div class="flex items-baseline gap-1">
                        <span class="text-3xl font-black text-slate-900">{{ $passRate }}</span>
                        <span class="text-sm font-bold text-slate-500">%</span>
                    </div>
                    <span class="text-[11px] text-emerald-600 font-medium">{{ $passedCount }} dari {{ $totalStudents }} Siswa Tuntas</span>
                </div>
                <div class="w-12 h-12 bg-blue-50 text-blue-700 rounded-2xl flex items-center justify-center">
                    <i data-lucide="circle-check" class="w-6 h-6" aria-hidden="true"></i>
                </div>
            </div>

            <!-- Total Partisipan Siswa -->
            <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">Total Siswa Tergabung</span>
                    <div class="flex items-baseline gap-1">
                        <span class="text-3xl font-black text-slate-900">{{ $totalStudents }}</span>
                        <span class="text-sm font-bold text-slate-500">Siswa</span>
                    </div>
                    <span class="text-[11px] text-slate-400 font-medium">Partisipan di sesi ini</span>
                </div>
                <div class="w-12 h-12 bg-slate-100 text-slate-700 rounded-2xl flex items-center justify-center">
                    <i data-lucide="users" class="w-6 h-6" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <!-- Distribusi Nilai & Peringkat Siswa -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Tabel Nilai Seluruh Siswa (Span 8) -->
            <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-black text-slate-900 text-base">Peringkat & Skor Siswa</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Daftar perolehan nilai siswa yang telah menyelesaikan kuis</p>
                    </div>
                    <span class="text-xs font-bold text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
                        {{ $totalStudents }} Siswa Tergabung
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                        <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-bold uppercase text-[11px] tracking-wider">
                            <tr>
                                <th class="px-6 py-3.5">Rank</th>
                                <th class="px-6 py-3.5">Nama Siswa</th>
                                <th class="px-6 py-3.5">Skor Akhir</th>
                                <th class="px-6 py-3.5 text-right">Status KKM</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($participants as $idx => $participant)
                                @php
                                    $rank = $idx + 1;
                                    $grade = $participant->normalized_score ?? $participant->score;
                                    $isPassed = $grade >= 75;
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-6 py-4 font-mono">
                                        @if($rank === 1)
                                            <span class="w-7 h-7 rounded-xl bg-amber-400 text-slate-950 font-black text-xs flex items-center justify-center shadow-xs">1</span>
                                        @elseif($rank === 2)
                                            <span class="w-7 h-7 rounded-xl bg-slate-300 text-slate-800 font-black text-xs flex items-center justify-center">2</span>
                                        @elseif($rank === 3)
                                            <span class="w-7 h-7 rounded-xl bg-amber-200 text-amber-900 font-black text-xs flex items-center justify-center">3</span>
                                        @else
                                            <span class="font-mono text-slate-400 font-bold pl-2">{{ $rank }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 font-extrabold text-slate-900">
                                        <div class="flex items-center gap-2">
                                            <span>{{ $participant->student_name }}</span>
                                            @if($participant->team)
                                                <span class="text-[10px] px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 font-bold">
                                                    Tim {{ $participant->team }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 font-mono">
                                        <div class="flex items-baseline gap-1.5">
                                            <span class="font-black text-base {{ $isPassed ? 'text-brand-emerald' : 'text-rose-600' }}">{{ $grade }}</span>
                                            <span class="text-[10px] text-slate-400 font-medium">({{ $participant->score }} Pts)</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @if($isPassed)
                                            <span class="px-3 py-1 rounded-full bg-emerald-100 text-brand-emerald text-xs font-bold inline-flex items-center gap-1">
                                                <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                                <span>Tuntas</span>
                                            </span>
                                        @else
                                            <span class="px-3 py-1 rounded-full bg-rose-100 text-rose-700 text-xs font-bold inline-flex items-center gap-1">
                                                <i data-lucide="x" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                                <span>Remedial</span>
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-slate-400 text-xs sm:text-sm">
                                        <i data-lucide="user-x" class="w-8 h-8 mx-auto text-slate-300 mb-2" aria-hidden="true"></i>
                                        <p class="font-bold text-slate-600">Belum Ada Siswa Bergabung</p>
                                        <p class="text-xs text-slate-400 mt-0.5">Siswa yang login dengan PIN sesi ini akan muncul di daftar nilai secara otomatis.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Visualisasi Distribusi Rentang Nilai (Span 4) -->
            <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 space-y-5">
                <div>
                    <h3 class="font-black text-slate-900 text-sm">Distribusi Rentang Nilai</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Sebaran nilai seluruh peserta kuis sesi ini</p>
                </div>

                <div class="space-y-4 text-xs font-bold text-slate-700">
                    <!-- 91 - 100 -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span>Sangat Baik (91 - 100)</span>
                            <span class="font-mono text-brand-emerald">{{ $veryGoodCount }} Siswa ({{ $veryGoodPct }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                            <div class="bg-brand-emerald h-full rounded-full transition-all duration-500" style="width: {{ $veryGoodPct }}%"></div>
                        </div>
                    </div>

                    <!-- 75 - 90 -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span>Baik (75 - 90)</span>
                            <span class="font-mono text-blue-600">{{ $goodCount }} Siswa ({{ $goodPct }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                            <div class="bg-blue-500 h-full rounded-full transition-all duration-500" style="width: {{ $goodPct }}%"></div>
                        </div>
                    </div>

                    <!-- Di bawah KKM < 75 -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span>Remedial (&lt; 75)</span>
                            <span class="font-mono text-rose-600">{{ $remedialCount }} Siswa ({{ $remedialPct }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                            <div class="bg-rose-500 h-full rounded-full transition-all duration-500" style="width: {{ $remedialPct }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl text-xs text-slate-600 space-y-1.5">
                    <div class="flex items-center gap-1.5 font-extrabold text-slate-800">
                        <i data-lucide="info" class="w-4 h-4 text-brand-emerald" aria-hidden="true"></i>
                        <span>Analisis Pembelajaran:</span>
                    </div>
                    <p class="leading-relaxed">
                        @if($totalStudents === 0)
                            Sesi ini belum memiliki data nilai siswa untuk dianalisis.
                        @elseif($remedialCount > 0)
                            Tingkat ketercapaian KKM sebesar <strong>{{ $passRate }}%</strong>. Sebanyak <strong>{{ $remedialCount }} siswa</strong> yang belum mencapai batas minimal 75.0 disarankan mengikuti pembelajaran remedial.
                        @else
                            Hasil luar biasa! Seluruh peserta (<strong>100%</strong>) berhasil mencapai kriteria kelulusan KKM dengan nilai tuntas.
                        @endif
                    </p>
                </div>

                <!-- Tombol Kembali Alternatif di Kolom Kanan -->
                <div class="pt-2">
                    <a href="{{ route('reports.index') }}" 
                       class="w-full min-h-[44px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-2xl text-xs transition-colors inline-flex items-center justify-center gap-2">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Lihat Sesi Ujian Lainnya</span>
                    </a>
                </div>
            </div>

        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Filter & Search Sesi Kuis di Halaman Katalog
        const searchInput = document.getElementById('searchSessionInput');
        const filterClassSelect = document.getElementById('filterClassSelect');
        const cards = document.querySelectorAll('.session-card');
        const filterBtns = document.querySelectorAll('.filter-status-btn');
        const noMatchMsg = document.getElementById('noMatchMessage');

        let currentStatus = 'all';
        let currentClass = 'all';
        let currentSearch = '';

        function applyFilters() {
            let visibleCount = 0;

            cards.forEach(card => {
                const title = card.getAttribute('data-title') || '';
                const code = card.getAttribute('data-code') || '';
                const cardClass = card.getAttribute('data-class') || '';
                const status = card.getAttribute('data-status') || '';

                const matchesStatus = (currentStatus === 'all') || (status === currentStatus);
                const matchesClass = (currentClass === 'all') || (cardClass === currentClass);
                const matchesSearch = !currentSearch || title.includes(currentSearch) || code.includes(currentSearch) || cardClass.includes(currentSearch);

                if (matchesStatus && matchesClass && matchesSearch) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            if (noMatchMsg) {
                if (visibleCount === 0 && cards.length > 0) {
                    noMatchMsg.classList.remove('hidden');
                } else {
                    noMatchMsg.classList.add('hidden');
                }
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                currentSearch = e.target.value.toLowerCase().trim();
                applyFilters();
            });
        }

        if (filterClassSelect) {
            filterClassSelect.addEventListener('change', () => {
                currentClass = filterClassSelect.value.toLowerCase().trim();
                applyFilters();
            });
        }

        // Status pills are standard backend navigation links preserving query parameters
    });
</script>
@endpush
