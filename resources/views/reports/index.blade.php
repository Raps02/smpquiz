@extends('layouts.dashboard')

@section('title', 'Laporan nilai')
@section('page_title', $selectedSession ? 'Nilai sesi' : 'Laporan nilai')
@section('page_subtitle', $selectedSession ? 'Nilai siswa dan ketuntasan KKM 75' : 'Pilih sesi untuk melihat nilai siswa')
@if($selectedSession)
@section('masthead_title'){{ $selectedSession->quiz_title }}@endsection
@section('masthead_subtitle'){{ match($selectedSession->status) { 'finished' => 'Selesai', 'playing' => 'Berjalan', default => 'Di lobi' } }} · PIN <span class="num font-semibold text-ink">{{ $selectedSession->room_code }}</span>@if($selectedSession->class_name) · Kelas {{ $selectedSession->class_name }}@endif · {{ $selectedSession->created_at?->format('d M Y, H:i') }}@if($selectedSession->teacher) · {{ $selectedSession->teacher->name }}@endif @endsection
@endif

@push('styles')
<style>
    @media print {
        #mainSidebar, header, .no-print, #toastContainer { display: none !important; }
        body { overflow: visible !important; height: auto !important; background: #fff !important; }
        #mainContent { overflow: visible !important; padding: 0 !important; }
        .ui-card { break-inside: avoid; }
    }
</style>
@endpush

@section('content')
<div class="space-y-6">

@if(! $selectedSession)
    @php
        $activeStatus = request('status', 'all');
        $statusTabs = ['all' => 'Semua', 'finished' => 'Selesai', 'playing' => 'Berjalan', 'waiting' => 'Di lobi'];
        $isFiltered = request()->filled('search') || (request()->filled('class_name') && request('class_name') !== 'all') || $activeStatus !== 'all' || request()->filled('date_from') || request()->filled('date_to');
    @endphp

    <!-- Ringkasan -->
    <section aria-label="Ringkasan" class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
        @include('partials.stat-card', ['label' => 'Total sesi', 'value' => $totalAllSessions, 'caption' => 'Sesi', 'icon' => 'layers', 'tone' => 'slate'])
        @include('partials.stat-card', ['label' => 'Selesai', 'value' => $totalAllFinished, 'caption' => 'Sesi', 'icon' => 'circle-check', 'tone' => 'green'])
        @include('partials.stat-card', ['label' => 'Total siswa', 'value' => $totalAllParticipants, 'caption' => 'Siswa', 'icon' => 'users', 'tone' => 'blue'])
    </section>

    <!-- Filter -->
    <div class="space-y-3">
        <nav class="ui-tabs" aria-label="Status sesi">
            @foreach($statusTabs as $stKey => $stLabel)
                <a href="{{ route('reports.index', array_filter(array_merge(request()->all(), ['status' => $stKey]))) }}" @if($activeStatus === $stKey) aria-current="page" @endif
                   class="-mb-px flex min-h-[44px] shrink-0 items-center border-b-2 px-3 text-sm font-semibold {{ $activeStatus === $stKey ? 'border-school text-ink' : 'border-transparent text-ink-3 hover:text-ink' }}">{{ $stLabel }}</a>
            @endforeach
        </nav>
        <form action="{{ route('reports.index') }}" method="GET" id="reportsSearchForm" class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_200px] lg:max-w-4xl">
            @if($activeStatus !== 'all')<input type="hidden" name="status" value="{{ $activeStatus }}">@endif
            <div>
                <label for="searchSessionInput" class="sr-only">Cari sesi</label>
                <input type="search" name="search" id="searchSessionInput" value="{{ request('search') }}" placeholder="Cari materi, kelas, atau PIN" class="ui-input">
            </div>
            <div>
                <label for="filterClassSelect" class="sr-only">Kelas</label>
                <select name="class_name" id="filterClassSelect" onchange="this.form.submit()" class="ui-select">
                    <option value="all">Semua kelas</option>
                    @foreach($allClassOptions as $clsOption)
                        <option value="{{ $clsOption }}" @if(request('class_name') === $clsOption) selected @endif>Kelas {{ $clsOption }}</option>
                    @endforeach
                </select>
            </div>
            @include('partials.date-range-filter', ['route' => 'reports.index', 'idPrefix' => 'reports'])
        </form>
    </div>

    @if($sessions->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            @if($isFiltered)
                <p class="text-sm font-semibold text-ink">Tidak ada sesi yang cocok</p>
                <p class="mt-1 text-sm text-ink-3">Ubah kata kunci atau filter.</p>
                <a href="{{ route('reports.index') }}" class="ui-btn ui-btn-secondary ui-btn-sm mt-4">Hapus filter</a>
            @else
                <p class="text-sm font-semibold text-ink">Belum ada sesi</p>
                <p class="mt-1 text-sm text-ink-3">Nilai siswa akan muncul di sini setelah sesi pertama berjalan.</p>
                <button type="button" class="btnOpenModalSesi ui-btn ui-btn-primary ui-btn-sm mt-4">Buat sesi baru</button>
            @endif
        </div>
    @else
        @php
            $statusLabel = fn ($s) => match($s) { 'finished' => 'Selesai', 'playing' => 'Berjalan', default => 'Di lobi' };
        @endphp
        <div class="ui-card hidden overflow-hidden lg:block">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-[13px] text-ink-3">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Materi</th>
                            <th scope="col" class="px-5 py-3 font-medium">Kelas</th>
                            <th scope="col" class="px-5 py-3 font-medium">Siswa</th>
                            <th scope="col" class="px-5 py-3 font-medium">Tanggal</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($sessions as $sess)
                            <tr class="session-card hover:bg-sheet-muted/60" data-title="{{ strtolower($sess->quiz_title) }}" data-code="{{ strtolower($sess->room_code) }}" data-class="{{ strtolower($sess->class_name ?? '') }}" data-status="{{ $sess->status }}">
                                <td class="max-w-[300px] px-5 py-3.5">
                                    <p class="truncate font-semibold text-ink">{{ $sess->quiz_title }}</p>
                                    <p class="text-[13px] text-ink-3">PIN <span class="num">{{ $sess->room_code }}</span>@if(Auth::user()?->role === 'admin' && $sess->teacher) · {{ $sess->teacher->name }}@endif</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-ink-2">{{ $sess->class_name ?: '–' }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-ink-2">{{ $sess->participants_count }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-ink-2">{{ $sess->created_at?->format('d M Y, H:i') }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5"><span class="ui-badge {{ $sess->status === 'finished' ? '' : 'ui-badge-green' }}">{{ $statusLabel($sess->status) }}</span></td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <a href="{{ route('reports.index', ['session_id' => $sess->id]) }}" class="ui-btn ui-btn-secondary ui-btn-sm">Lihat nilai</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <ul class="space-y-3 lg:hidden">
            @foreach($sessions as $sess)
                <li class="ui-card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $sess->quiz_title }}</p>
                            <p class="mt-0.5 text-[13px] text-ink-3">PIN <span class="num font-semibold text-ink-2">{{ $sess->room_code }}</span>@if($sess->class_name) · Kelas {{ $sess->class_name }}@endif</p>
                            <p class="text-[13px] text-ink-3"><span class="num">{{ $sess->participants_count }}</span> siswa · {{ $sess->created_at?->format('d M Y') }}</p>
                        </div>
                        <span class="ui-badge shrink-0 {{ $sess->status === 'finished' ? '' : 'ui-badge-green' }}">{{ $statusLabel($sess->status) }}</span>
                    </div>
                    <a href="{{ route('reports.index', ['session_id' => $sess->id]) }}" class="ui-btn ui-btn-secondary ui-btn-sm mt-3 w-full">Lihat nilai</a>
                </li>
            @endforeach
        </ul>
    @endif

@else
    @php
        $statusText = match($selectedSession->status) { 'finished' => 'Selesai', 'playing' => 'Berjalan', default => 'Di lobi' };
    @endphp

    <!-- Kepala sesi -->
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <a href="{{ route('reports.index') }}" class="no-print -ml-1 inline-flex items-center gap-1 text-sm font-semibold text-ink-2 hover:text-ink"><i data-lucide="chevron-left" class="h-4 w-4" aria-hidden="true"></i>Semua sesi</a>
        </div>
        <div class="no-print flex flex-col gap-2 sm:flex-row sm:items-center">
            <label for="sessionSwitcher" class="sr-only">Pindah ke sesi lain</label>
            <select id="sessionSwitcher" onchange="window.location.href = '{{ route('reports.index') }}?session_id=' + this.value" class="ui-select sm:w-64">
                @foreach($sessions as $sess)
                    <option value="{{ $sess->id }}" @if($selectedSession->id === $sess->id) selected @endif>{{ Str::limit($sess->quiz_title, 28) }} ({{ $sess->room_code }})</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <a href="{{ route('reports.export', ['session_id' => $selectedSession->id]) }}" class="ui-btn ui-btn-primary flex-1">Unduh Excel</a>
                <details class="ui-menu">
                    <summary class="ui-btn ui-btn-secondary">Lainnya</summary>
                    <div class="ui-menu-panel">
                        <button type="button" onclick="window.print()" class="ui-menu-item">Cetak rekap</button>
                    </div>
                </details>
            </div>
        </div>
    </div>

    <!-- Angka utama -->
    <section aria-label="Ringkasan nilai" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @include('partials.stat-card', ['label' => 'Rata-rata kelas', 'value' => $averageScore, 'caption' => 'KKM 75', 'icon' => 'chart-no-axes-column', 'tone' => 'slate'])
        @include('partials.stat-card', ['label' => 'Nilai tertinggi', 'value' => $highestScore, 'caption' => $topStudentName, 'title' => $topStudentName, 'icon' => 'trophy', 'tone' => 'amber'])
        @include('partials.stat-card', ['label' => 'Tuntas KKM', 'value' => $passRate, 'suffix' => '%', 'caption' => $passedCount . ' dari ' . $totalStudents, 'icon' => 'circle-check', 'tone' => 'green'])
        @include('partials.stat-card', ['label' => 'Jumlah siswa', 'value' => $totalStudents, 'caption' => 'Siswa', 'icon' => 'users', 'tone' => 'blue'])
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Nilai siswa -->
        <section class="ui-card overflow-hidden lg:col-span-2" aria-labelledby="nilaiSiswaJudul">
            <div class="border-b border-line px-5 py-4">
                <h3 id="nilaiSiswaJudul" class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="list-ordered"></i></span>Nilai siswa</h3>
            </div>

            @if($participants->isEmpty())
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-semibold text-ink">Belum ada siswa</p>
                    <p class="mt-1 text-sm text-ink-3">Siswa yang bergabung dengan PIN sesi ini akan tercatat otomatis.</p>
                </div>
            @else
                <div class="relative hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line text-[13px] text-ink-3">
                            <tr>
                                <th scope="col" class="w-14 px-5 py-3 font-medium">#</th>
                                <th scope="col" class="px-5 py-3 font-medium">Nama</th>
                                <th scope="col" class="px-5 py-3 font-medium">Nilai</th>
                                <th scope="col" class="px-5 py-3 font-medium">Poin</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">KKM</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($participants as $idx => $participant)
                                @php $grade = $participant->normalized_score ?? $participant->score; $isPassed = $grade >= 75; @endphp
                                <tr>
                                    <td class="num px-5 py-3 font-semibold text-ink-3">{{ $idx + 1 }}</td>
                                    <td class="px-5 py-3 font-semibold text-ink">
                                        {{ $participant->student_name }}
                                        @if($participant->team)<span class="ml-1 text-[13px] font-normal text-ink-3">Kelompok {{ $participant->team }}</span>@endif
                                    </td>
                                    <td class="num px-5 py-3 text-base font-bold {{ $isPassed ? 'text-school' : 'text-danger' }}">{{ $grade }}</td>
                                    <td class="num px-5 py-3 text-ink-3">{{ $participant->score }}</td>
                                    <td class="px-5 py-3 text-right"><span class="ui-badge {{ $isPassed ? 'ui-badge-green' : 'ui-badge-danger' }}">{{ $isPassed ? 'Tuntas' : 'Remedial' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="divide-y divide-line md:hidden">
                    @foreach($participants as $idx => $participant)
                        @php $grade = $participant->normalized_score ?? $participant->score; $isPassed = $grade >= 75; @endphp
                        <li class="flex items-center gap-3 px-5 py-3">
                            <span class="num w-6 shrink-0 text-sm font-semibold text-ink-3">{{ $idx + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-ink">{{ $participant->student_name }}</p>
                                <p class="text-[13px] text-ink-3"><span class="num">{{ $participant->score }}</span> poin @if($participant->team) · Kelompok {{ $participant->team }} @endif</p>
                            </div>
                            <div class="text-right">
                                <p class="num text-base font-bold {{ $isPassed ? 'text-school' : 'text-danger' }}">{{ $grade }}</p>
                                <p class="text-xs {{ $isPassed ? 'text-school' : 'text-danger' }}">{{ $isPassed ? 'Tuntas' : 'Remedial' }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <!-- Sebaran nilai -->
        <section class="ui-card p-5" aria-labelledby="sebaranJudul">
            <h3 id="sebaranJudul" class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="chart-column-big"></i></span>Sebaran nilai</h3>
            <div class="mt-4 space-y-4 text-sm">
                @foreach([
                    ['91–100', $veryGoodCount, $veryGoodPct, 'bg-school'],
                    ['75–90', $goodCount, $goodPct, 'bg-school/50'],
                    ['Di bawah 75', $remedialCount, $remedialPct, 'bg-danger'],
                ] as [$range, $count, $pct, $bar])
                    <div>
                        <div class="flex items-center justify-between text-ink-2">
                            <span>{{ $range }}</span>
                            <span><span class="num font-semibold text-ink">{{ $count }}</span> siswa (<span class="num">{{ $pct }}</span>%)</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-sheet-muted" role="presentation">
                            <div class="h-full rounded-full {{ $bar }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-5 text-[13px] leading-relaxed text-ink-2">
                @if($totalStudents === 0)
                    Belum ada nilai untuk dianalisis.
                @elseif($remedialCount > 0)
                    <span class="num">{{ $remedialCount }}</span> siswa belum mencapai KKM 75 dan disarankan mengikuti remedial.
                @else
                    Semua siswa mencapai KKM.
                @endif
            </p>
        </section>
    </div>
@endif

</div>
@endsection
