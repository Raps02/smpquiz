@extends('layouts.dashboard')

@section('title', 'Beranda')
@section('page_title', 'Beranda')
@section('page_subtitle', 'Ringkasan kegiatan kuis Anda')

@section('masthead_title')Assalamu'alaikum, {{ $user->name }}@endsection
@section('masthead_subtitle')Buat sesi, lalu tampilkan PIN di proyektor agar siswa bisa bergabung.@endsection
@section('masthead_actions')<button type="button" class="btnOpenModalSesi ui-btn ui-btn-primary w-full sm:w-auto">Buat sesi baru</button>@endsection

@section('content')
@php
    $activeSession = isset($recentSessions) ? $recentSessions->first(fn($s) => in_array($s->status, ['waiting', 'playing'])) : null;
    $stats = [
        ['label' => 'Total sesi', 'value' => $totalSessions ?? 0, 'caption' => 'Sesi', 'icon' => 'layers', 'tone' => 'slate'],
        ['label' => 'Sedang berjalan', 'value' => $activeSessions ?? 0, 'caption' => 'Aktif', 'icon' => 'radio', 'tone' => 'green'],
        ['label' => 'Siswa terlibat', 'value' => $totalStudents ?? 0, 'caption' => 'Siswa', 'icon' => 'users', 'tone' => 'blue'],
        ['label' => 'Rata-rata nilai', 'value' => $averageScore ?? 0, 'caption' => 'dari 100', 'icon' => 'chart-no-axes-column', 'tone' => 'amber'],
    ];
@endphp

<div class="space-y-8">

    @if($activeSession)
    <!-- Sesi yang sedang berjalan -->
    <section class="ui-card flex flex-col gap-4 border-school/40 p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="sesiAktifJudul">
        <div class="min-w-0">
            <p class="flex items-center gap-2 text-[13px] font-semibold text-school">
                <span class="h-2 w-2 rounded-full bg-school motion-safe:animate-pulse" aria-hidden="true"></span>
                {{ $activeSession->status === 'playing' ? 'Sedang berjalan' : 'Menunggu siswa' }}
            </p>
            <h3 id="sesiAktifJudul" class="mt-1 truncate text-lg font-bold text-ink">{{ $activeSession->quiz_title }}</h3>
            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-2">
                <span>{{ $activeSession->mode === 'pvp_kelompok' ? 'Kelompok' : 'Individu' }}</span>
                <span class="flex items-center gap-1">
                    PIN <span class="num font-bold tracking-wider text-ink">{{ $activeSession->room_code }}</span>
                    <button type="button" class="copy-pin-btn ui-btn ui-btn-ghost ui-btn-sm min-h-0 px-2 py-1 text-[13px]" data-pin="{{ $activeSession->room_code }}">Salin</button>
                </span>
            </div>
        </div>
        <a href="{{ route('session.lobby', ['room_code' => $activeSession->room_code]) }}" class="ui-btn ui-btn-primary shrink-0">Buka lobi</a>
    </section>
    @endif

    <!-- Angka utama -->
    <section aria-label="Ringkasan angka" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach($stats as $stat)
            @include('partials.stat-card', $stat + ['counter' => true])
        @endforeach
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        <!-- Riwayat sesi terakhir -->
        <section class="ui-card overflow-hidden lg:col-span-2" aria-labelledby="riwayatJudul">
            <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                <h3 id="riwayatJudul" class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="history"></i></span>Riwayat sesi terakhir</h3>
                <a href="{{ route('sessions.index') }}" class="text-sm font-semibold text-school hover:underline">Lihat semua</a>
            </div>

            @if($recentSessions->isEmpty())
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-semibold text-ink">Belum ada sesi</p>
                    <p class="mt-1 text-sm text-ink-3">Sesi yang Anda buat akan tercatat di sini.</p>
                </div>
            @else
                <!-- Tablet & desktop: tabel -->
                <div class="relative hidden overflow-x-auto lg:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line text-[13px] text-ink-3">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-medium">PIN</th>
                                <th scope="col" class="px-5 py-3 font-medium">Materi</th>
                                <th scope="col" class="px-5 py-3 font-medium">Mode</th>
                                <th scope="col" class="px-5 py-3 font-medium">Status</th>
                                <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($recentSessions as $session)
                                @php $isLive = in_array($session->status, ['waiting', 'playing']); @endphp
                                <tr class="hover:bg-sheet-muted/60">
                                    <td class="num whitespace-nowrap px-5 py-3.5 font-semibold tracking-wider text-ink">{{ $session->room_code }}</td>
                                    <td class="max-w-[260px] truncate px-5 py-3.5 text-ink">{{ $session->quiz_title }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-ink-2">{{ $session->mode === 'pvp_kelompok' ? 'Kelompok' : 'Individu' }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        <span class="ui-badge {{ $isLive ? 'ui-badge-green' : '' }}">{{ $isLive ? 'Berjalan' : 'Selesai' }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                        @if($isLive)
                                            <a href="{{ route('session.lobby', ['room_code' => $session->room_code]) }}" class="ui-btn ui-btn-secondary ui-btn-sm">Buka lobi</a>
                                        @else
                                            <a href="{{ route('reports.index', ['session_id' => $session->id]) }}" class="ui-btn ui-btn-ghost ui-btn-sm">Lihat nilai</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- HP: kartu -->
                <ul class="divide-y divide-line lg:hidden">
                    @foreach($recentSessions as $session)
                        @php $isLive = in_array($session->status, ['waiting', 'playing']); @endphp
                        <li class="px-5 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-ink">{{ $session->quiz_title }}</p>
                                    <p class="mt-0.5 text-[13px] text-ink-3">PIN <span class="num font-semibold text-ink-2">{{ $session->room_code }}</span> · {{ $session->mode === 'pvp_kelompok' ? 'Kelompok' : 'Individu' }}</p>
                                </div>
                                <span class="ui-badge shrink-0 {{ $isLive ? 'ui-badge-green' : '' }}">{{ $isLive ? 'Berjalan' : 'Selesai' }}</span>
                            </div>
                            <div class="mt-3">
                                @if($isLive)
                                    <a href="{{ route('session.lobby', ['room_code' => $session->room_code]) }}" class="ui-btn ui-btn-secondary ui-btn-sm w-full">Buka lobi</a>
                                @else
                                    <a href="{{ route('reports.index', ['session_id' => $session->id]) }}" class="ui-btn ui-btn-ghost ui-btn-sm w-full">Lihat nilai</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <!-- Nilai tertinggi -->
        <section class="ui-card p-5" aria-labelledby="nilaiTertinggiJudul">
            <div class="flex items-center justify-between gap-3">
                <h3 id="nilaiTertinggiJudul" class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="trophy"></i></span>Nilai tertinggi</h3>
                <a href="{{ route('reports.index') }}" class="text-sm font-semibold text-school hover:underline">Laporan</a>
            </div>

            @if($topStudents->isEmpty())
                <p class="mt-6 text-sm text-ink-3">Belum ada siswa yang bermain.</p>
            @else
                <ol class="mt-4 divide-y divide-line">
                    @foreach($topStudents as $rank => $student)
                        <li class="flex items-center gap-3 py-2.5">
                            <span class="num flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[13px] font-bold {{ $rank === 0 ? 'bg-marker text-[#1C2940]' : 'bg-sheet-muted text-ink-2' }}">{{ $rank + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink">{{ $student['name'] }}</p>
                                <p class="text-xs text-ink-3"><span class="num">{{ $student['correct'] }}/{{ $student['total'] }}</span> benar @if(!empty($student['team'])) · Kelompok {{ $student['team'] }} @endif</p>
                            </div>
                            <span class="num text-sm font-bold {{ $student['grade'] >= 75 ? 'text-school' : 'text-ink' }}">{{ $student['grade'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.copy-pin-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const pin = btn.getAttribute('data-pin');
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(pin).then(() => {
                        if (window.showToast) window.showToast(`PIN ${pin} disalin.`, 'success');
                        btn.textContent = 'Tersalin';
                        setTimeout(() => { btn.textContent = 'Salin'; }, 1500);
                    });
                }
            });
        });
    });
</script>
@endpush
