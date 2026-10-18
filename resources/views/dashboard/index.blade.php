@extends('layouts.dashboard')

@section('title', 'Dashboard')
@section('page_title', 'Ringkasan Aktivitas')
@section('page_subtitle', 'Selamat datang kembali di Portal Kuis SMP Islam Parung')

@section('content')
<div class="max-w-7xl mx-auto space-y-7 pb-8">

    <!-- 1. Hero Greeting Banner (21st.dev Style Gradient Banner) -->
    <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-950 text-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-800 relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-brand-emerald/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6 relative z-10">
            <div class="space-y-2 max-w-2xl">
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                    Assalamu'alaikum, {{ $user->name }}
                </h1>
                <p class="text-slate-400 text-xs sm:text-sm leading-relaxed">
                    Siap memulai evaluasi kuis kelas hari ini? Buat PIN permainan baru dan tampilkan di layar proyektor untuk mulai bertanding.
                </p>
            </div>

            <!-- Quick Action Button di Banner -->
            <div class="shrink-0 flex flex-wrap items-center gap-3">
                <button type="button" class="btnOpenModalAI min-h-[48px] px-4 py-3 bg-slate-800 hover:bg-slate-700 text-white font-extrabold rounded-2xl text-xs sm:text-sm transition-transform active:scale-95 border border-slate-700 flex items-center gap-2">
                    <i data-lucide="cpu" class="w-4 h-4 text-emerald-400" aria-hidden="true"></i>
                    <span>Generate Soal AI</span>
                </button>
                <button type="button" class="btnOpenModalSesi min-h-[48px] px-5 py-3 bg-brand-yellow hover:bg-brand-yellowHover text-slate-950 font-black rounded-2xl text-xs sm:text-sm transition-transform active:scale-95 shadow-md shadow-yellow-500/10 flex items-center gap-2">
                    <i data-lucide="play" class="w-4 h-4 fill-slate-950" aria-hidden="true"></i>
                    <span>Kuis atau Game</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. Alert Sesi Aktif (Live Session Banner) -->
    @php
        $activeSession = isset($recentSessions) ? $recentSessions->first(fn($s) => in_array($s->status, ['waiting', 'playing'])) : null;
    @endphp

    @if($activeSession)
    <div class="bg-white border-2 rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-rose-600 text-white flex items-center justify-center text-xl shrink-0 shadow-sm shadow-rose-900/20">
                <i data-lucide="radio" class="w-6 h-6 animate-pulse" aria-hidden="true"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span> 
                    <span class="inline-block text-rose-600 text-[11px] font-black uppercase tracking-wider">    
                        Live
                    </span>
                    <span class="text-xs text-slate-500 font-medium">PIN Kuis:</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-sm font-mono font-black text-slate-900 bg-white px-2.5 py-0.5 rounded-lg border border-slate-300 shadow-xs">
                            {{ $activeSession->room_code }}
                        </span>
                        <button type="button" class="copy-pin-btn text-slate-500 hover:text-brand-emerald p-1 rounded-md" data-pin="{{ $activeSession->room_code }}" title="Salin PIN" aria-label="Salin PIN">
                            <i data-lucide="copy" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <h3 class="text-base font-extrabold text-slate-900 mt-1">
                    {{ $activeSession->quiz_title }}
                </h3>
                <p class="text-xs text-slate-600">
                    Mode {{ ucfirst(str_replace('_', ' ', $activeSession->mode)) }} &bull; Status: {{ ucfirst($activeSession->status) }}
                </p>
            </div>
        </div>

        <a href="{{ route('session.lobby', ['room_code' => $activeSession->room_code]) }}" class="min-h-[44px] px-5 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold rounded-xl text-xs sm:text-sm transition-transform active:scale-95 shadow-sm inline-flex items-center gap-2 shrink-0">
            <i data-lucide="tv" class="w-4 h-4" aria-hidden="true"></i>
            <span>Buka Lobi Proyektor</span>
        </a>
    </div>
    @endif

    <!-- 3. Metrik Statistik Bento 4 Kolom (M3 + 21st.dev Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        
        <!-- Kartu 1: Total Kuis -->
        <div class="bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-sm flex items-center justify-between transition-all hover:shadow-md hover:-translate-y-1">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">
                    Total Sesi Kuis
                </span>
                <span class="text-3xl font-black text-slate-900 block" data-counter="{{ $totalSessions ?? 8 }}">0</span>
            </div>
            <div class="w-12 h-12 bg-slate-100 text-slate-700 rounded-2xl flex items-center justify-center shrink-0">
                <i data-lucide="book-open" class="w-6 h-6" aria-hidden="true"></i>
            </div>
        </div>

        <!-- Kartu 2: Sesi Aktif -->
        <div class="bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-sm flex items-center justify-between transition-all hover:shadow-md hover:-translate-y-1">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-900 block">
                    Sesi Live Saat Ini
                </span>
                <span class="text-3xl font-black  text-slate-900 block" data-counter="{{ $activeSessions ?? 1 }}">0</span>
            </div>
            <div class="w-12 h-12 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center shrink-0">
                <i data-lucide="radio" class="w-6 h-6 animate-pulse" aria-hidden="true"></i>
            </div>
        </div>

        <!-- Kartu 3: Siswa Terlibat -->
        <div class="bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-sm flex items-center justify-between transition-all hover:shadow-md hover:-translate-y-1">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">
                    Siswa Terlibat
                </span>
                <span class="text-3xl font-black text-slate-900 block" data-counter="{{ $totalStudents ?? 0 }}">0</span>
            </div>
            <div class="w-12 h-12 bg-amber-50 text-yellow-800 rounded-2xl flex items-center justify-center shrink-0">
                <i data-lucide="award" class="w-6 h-6" aria-hidden="true"></i>
            </div>
        </div>

        <!-- Kartu 4: Rata-rata Skor -->
        <div class="bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-sm flex items-center justify-between transition-all hover:shadow-md hover:-translate-y-1">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">
                    Rata-Rata Kelas
                </span>
                <div class="flex items-baseline gap-1">
                    <span class="text-3xl font-black text-slate-900" data-counter="{{ $averageScore ?? 0 }}">0</span>
                    <span class="text-sm font-bold text-slate-500">/ 100</span>
                </div>
            </div>
            <div class="w-12 h-12 bg-blue-50 text-blue-700 rounded-2xl flex items-center justify-center shrink-0">
                <i data-lucide="bar-chart-2" class="w-6 h-6" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    <!-- 4. Quick Navigation Bar Shortcuts (Bento Grid 4 Kolom) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Kuis & Game Arena -->
        <a href="{{ route('games.index') }}" class="p-5 rounded-3xl bg-white border border-slate-200/90 shadow-sm hover:border-brand-emerald hover:shadow-md transition-all flex items-center gap-4 group">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-brand-emerald flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i data-lucide="gamepad-2" class="w-6 h-6" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-brand-emerald transition-colors">Pilihan Kuis & Game</h3>
                <p class="text-xs text-slate-500">9 Format Edukasi 2D & Proyektor</p>
            </div>
        </a>

        <!-- 2. Bank Soal & AI Generator -->
        <a href="{{ route('quiz.index') }}" class="p-5 rounded-3xl bg-white border border-slate-200/90 shadow-sm hover:border-teal-500 hover:shadow-md transition-all flex items-center gap-4 group">
            <div class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-700 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i data-lucide="cpu" class="w-6 h-6" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-teal-700 transition-colors">Bank Soal & AI</h3>
                <p class="text-xs text-slate-500">Generator Gemini Anti-Halusinasi</p>
            </div>
        </a>

        <!-- 3. Editor Soal & Import Excel -->
        <a href="{{ route('quiz.create') }}" class="p-5 rounded-3xl bg-white border border-slate-200/90 shadow-sm hover:border-brand-yellow hover:shadow-md transition-all flex items-center gap-4 group">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-yellow-800 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i data-lucide="file-text" class="w-6 h-6" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-yellow-800 transition-colors">Editor & Impor Excel</h3>
                <p class="text-xs text-slate-500">Upload format .xlsx / .csv</p>
            </div>
        </a>

        <!-- 4. Laporan Nilai Siswa -->
        <a href="{{ route('reports.index') }}" class="p-5 rounded-3xl bg-white border border-slate-200/90 shadow-sm hover:border-blue-500 hover:shadow-md transition-all flex items-center gap-4 group">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i data-lucide="bar-chart-2" class="w-6 h-6" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-blue-700 transition-colors">Rekapitulasi Nilai</h3>
                <p class="text-xs text-slate-500">Analisis KKM & Unduh Laporan</p>
            </div>
        </a>
    </div>

    <!-- 5. Grid Bagian Bawah: Tabel Riwayat Terakhir & Leaderboard Widget -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Sisi Kiri: Tabel Riwayat Sesi (Span 8) -->
        <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-black text-slate-900 text-base flex items-center gap-2">
                            <i data-lucide="clock" class="w-4 h-4 text-slate-500" aria-hidden="true"></i>
                            Riwayat Sesi Terakhir
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Daftar sesi kuis yang pernah dibuat beserta status permainannya.</p>
                    </div>
                    
                    <a href="{{ route('sessions.index') }}" class="text-xs font-bold text-brand-emerald hover:underline inline-flex items-center gap-1">
                        <span>Lihat Semua</span>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                        <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-bold uppercase text-[11px] tracking-wider">
                            <tr>
                                <th class="px-6 py-3.5">PIN Kuis</th>
                                <th class="px-6 py-3.5">Materi Soal</th>
                                <th class="px-6 py-3.5">Mode</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentSessions as $session)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-6 py-4">
                                    <span class="font-mono font-extrabold text-slate-900 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-lg text-xs tracking-wider">
                                        {{ chunk_split($session->room_code, 3, ' ') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-800">
                                    {{ $session->quiz_title }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 {{ $session->mode === 'pvp_kelompok' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-emerald-50 text-brand-emerald border-emerald-200' }} text-xs font-bold rounded-lg border">
                                        {{ $session->mode === 'pvp_kelompok' ? 'Kelompok' : 'Individu' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    @if(in_array($session->status, ['waiting', 'playing']))
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-rose-700 text-xs font-bold rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                                        Live
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-slate-100 text-slate-600 text-xs font-semibold rounded-full">
                                        Selesai
                                    </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if(in_array($session->status, ['waiting', 'playing']))
                                    <a href="{{ route('session.lobby', ['room_code' => $session->room_code]) }}" class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-bold rounded-xl transition-transform active:scale-95 shadow-sm">
                                        <i data-lucide="tv" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                        <span>Buka Lobi</span>
                                    </a>
                                    @else
                                    <a href="{{ route('reports.index') }}" class="min-h-[36px] inline-flex items-center gap-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                                        <i data-lucide="bar-chart-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                        <span>Nilai</span>
                                    </a>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-xs text-slate-400">
                                    Belum ada sesi kuis yang tersimpan. Klik "Kuis atau Game" untuk memulai!
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50/50 text-right">
                <span class="text-xs text-slate-400 font-medium">Menampilkan {{ $recentSessions->count() }} sesi terbaru dari {{ $totalSessions ?? $recentSessions->count() }} total sesi</span>
            </div>
        </div>

        <!-- Sisi Kanan: Leaderboard Siswa Teraktif (Span 4) -->
        <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-amber-100 text-brand-yellow flex items-center justify-center">
                            <i data-lucide="award" class="w-4 h-4 text-yellow-700 stroke-[2.5]" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-900 leading-none">Bintang Prestasi</h3>
                            <span class="text-[11px] text-slate-400">Peringkat skor kuis tertinggi</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    @forelse($topStudents as $rank => $student)
                    <div class="flex items-center justify-between p-3 rounded-2xl {{ $rank === 0 ? 'bg-amber-50/70 border border-amber-200/80' : 'bg-slate-50 border border-slate-200' }}">
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 rounded-xl {{ $rank === 0 ? 'bg-brand-yellow text-slate-950 font-black' : ($rank === 1 ? 'bg-slate-300 text-slate-800 font-bold' : 'bg-amber-100 text-amber-900 font-bold') }} text-xs flex items-center justify-center shadow-xs">
                                {{ $rank + 1 }}
                            </span>
                            <div>
                                <p class="text-xs font-extrabold text-slate-900">{{ $student->student_name }}</p>
                                <p class="text-[10px] text-slate-500">Regu Tim {{ $student->team ?? 1 }} &bull; Nilai {{ $student->score }}</p>
                            </div>
                        </div>
                        <span class="font-mono text-xs font-black text-emerald-700">{{ number_format($student->score * 30) }} pts</span>
                    </div>
                    @empty
                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada data partisipan.</p>
                    @endforelse
                </div>
            </div>

            <div class="pt-5 mt-4 border-t border-slate-100 text-center">
                <a href="{{ route('reports.index') }}" class="text-xs font-extrabold text-brand-emerald hover:underline inline-flex items-center gap-1">
                    <span>Lihat Rekap Seluruh Kelas</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5" aria-hidden="true"></i>
                </a>
            </div>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Copy PIN Listener
        document.querySelectorAll('.copy-pin-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const pin = btn.getAttribute('data-pin');
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(pin).then(() => {
                        if (window.showToast) window.showToast(`Kode PIN ${pin} berhasil disalin!`, 'success');
                    });
                }
            });
        });
    });
</script>
@endpush