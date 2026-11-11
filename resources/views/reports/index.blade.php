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
        $isFiltered = request()->filled('search') || (request()->filled('class_name') && request('class_name') !== 'all') || $activeStatus !== 'all' || request()->filled('date_from') || request()->filled('date_to') || request()->filled('mode');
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
        <form action="{{ route('reports.index') }}" method="GET" id="reportsSearchForm" class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_180px_180px] lg:max-w-4xl">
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
            <div>
                <label for="reportsModeSelect" class="sr-only">Jenis sesi</label>
                <select name="mode" id="reportsModeSelect" onchange="this.form.submit()" class="ui-select">
                    <option value="">Individu &amp; kelompok</option>
                    <option value="individu" @if(request('mode') === 'individu') selected @endif>Individu</option>
                    <option value="kelompok" @if(request('mode') === 'kelompok') selected @endif>Kelompok</option>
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
                                    <p class="text-[13px] text-ink-3">PIN <span class="num">{{ $sess->room_code }}</span> · {{ $sess->mode === 'pvp_kelompok' ? 'Kelompok' : 'Individu' }}@if(Auth::user()?->role === 'admin' && $sess->teacher) · {{ $sess->teacher->name }}@endif</p>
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
                            <p class="mt-0.5 text-[13px] text-ink-3">PIN <span class="num font-semibold text-ink-2">{{ $sess->room_code }}</span>@if($sess->class_name) · Kelas {{ $sess->class_name }}@endif · {{ $sess->mode === 'pvp_kelompok' ? 'Kelompok' : 'Individu' }}</p>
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
        // Sesi kelompok: tampilan per kelompok (default) atau per siswa (bisa difilter satu kelompok).
        $reportView = $isGroupSession ? (request('view') === 'siswa' ? 'siswa' : 'kelompok') : 'siswa';
        $teamFilter = $isGroupSession ? max(0, (int) request('team', 0)) : 0;
        $teamNames = collect($groupDefs)->mapWithKeys(fn ($d, $k) => [$k => $d['name']]);
        $teamName = fn ($t) => $teamNames[$t] ?? ('Kelompok ' . $t);
        $teamHex = fn ($t) => $groupDefs[$t]['hex'] ?? '#64748b';
        $studentRows = $teamFilter > 0 ? $gradeRows->where('team', $teamFilter)->values() : $gradeRows;
        $reportUrl = fn (array $q) => route('reports.index', array_merge(['session_id' => $selectedSession->id], $q));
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
                <a href="{{ route('reports.export', array_filter(['session_id' => $selectedSession->id, 'team' => $reportView === 'siswa' ? $teamFilter : 0])) }}" class="ui-btn ui-btn-primary flex-1">Unduh Excel{{ $reportView === 'siswa' && $teamFilter ? ' · ' . $teamName($teamFilter) : '' }}</a>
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
        <!-- Nilai siswa / kelompok -->
        <section class="ui-card overflow-hidden lg:col-span-2" aria-labelledby="nilaiSiswaJudul">
            <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 id="nilaiSiswaJudul" class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="list-ordered"></i></span>{{ $reportView === 'kelompok' ? 'Nilai kelompok' : 'Nilai siswa' }}</h3>
                    <p class="mt-1 text-[13px] text-ink-3">Nilai = jawaban benar ÷ {{ $totalQuestions }} soal × 100. Bila sama, yang lebih cepat di atas.@if($isTeamQuiz) Kuis regu: nilai regu berlaku untuk semua anggota.@endif</p>
                </div>
                @if($isGroupSession)
                    <nav class="no-print qm-segment shrink-0" aria-label="Tampilan nilai">
                        <a href="{{ $reportUrl(['view' => 'kelompok']) }}" class="inline-flex items-center" style="min-height:36px;padding:0 .875rem;border-radius:7px;font-size:.8125rem;font-weight:600;{{ $reportView === 'kelompok' ? 'background:rgb(var(--c-sheet));color:rgb(var(--c-ink));box-shadow:0 1px 2px rgb(var(--c-shadow)/.12)' : 'color:rgb(var(--c-ink-2))' }}" @if($reportView === 'kelompok') aria-current="page" @endif>Per kelompok</a>
                        <a href="{{ $reportUrl(['view' => 'siswa']) }}" class="inline-flex items-center" style="min-height:36px;padding:0 .875rem;border-radius:7px;font-size:.8125rem;font-weight:600;{{ $reportView === 'siswa' ? 'background:rgb(var(--c-sheet));color:rgb(var(--c-ink));box-shadow:0 1px 2px rgb(var(--c-shadow)/.12)' : 'color:rgb(var(--c-ink-2))' }}" @if($reportView === 'siswa') aria-current="page" @endif>Per siswa</a>
                    </nav>
                @endif
            </div>

            @if($gradeRows->isEmpty())
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-semibold text-ink">Belum ada siswa</p>
                    <p class="mt-1 text-sm text-ink-3">Siswa yang bergabung dengan PIN sesi ini akan tercatat otomatis.</p>
                </div>
            @elseif($reportView === 'kelompok')
                {{-- Per kelompok: klik kelompok untuk melihat anggota & nilainya --}}
                @if($teamRows->isEmpty())
                    <p class="px-5 py-8 text-center text-sm text-ink-3">Belum ada siswa yang masuk kelompok.</p>
                @endif
                <div class="divide-y divide-line">
                    @foreach($teamRows as $team)
                        <details class="group" @if($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-3.5 hover:bg-sheet-muted/60 [&::-webkit-details-marker]:hidden">
                                <span class="num inline-flex h-7 min-w-7 items-center justify-center rounded-lg border px-1.5 text-xs font-bold {{ $team['rank'] <= 3 ? 'border-marker/60 bg-marker-tint text-ink' : 'border-line bg-sheet-muted text-ink-3' }}">{{ $team['rank'] }}</span>
                                <span class="h-3 w-3 shrink-0 rounded-full" style="background: {{ $teamHex($team['team']) }}" aria-hidden="true"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-ink">{{ $teamName($team['team']) }}</span>
                                    <span class="block text-[13px] text-ink-3"><span class="num">{{ $team['count'] }}</span> anggota · tuntas <span class="num">{{ $team['passed'] }}/{{ $team['count'] }}</span>@if($team['top']) · tertinggi {{ $team['top']['name'] }} (<span class="num">{{ $team['top']['grade'] }}</span>)@endif</span>
                                </span>
                                <span class="text-right">
                                    <span class="num block text-lg font-bold {{ $team['grade'] >= 75 ? 'text-school' : 'text-danger' }}">{{ $team['grade'] }}</span>
                                    <span class="block text-[12px] text-ink-3">rata-rata</span>
                                </span>
                                <i data-lucide="chevron-down" class="no-print h-4 w-4 shrink-0 text-ink-3 transition-transform group-open:rotate-180" aria-hidden="true"></i>
                            </summary>
                            <div class="bg-sheet-muted/40 px-5 pb-4 pt-1">
                                <table class="w-full text-left text-sm">
                                    <thead class="text-[13px] text-ink-3">
                                        <tr>
                                            <th scope="col" class="w-10 py-2 font-medium">#</th>
                                            <th scope="col" class="py-2 font-medium">Nama</th>
                                            <th scope="col" class="hidden py-2 font-medium sm:table-cell">{{ $isTeamQuiz ? 'Giliran benar' : 'Benar' }}</th>
                                            <th scope="col" class="py-2 font-medium">Nilai</th>
                                            <th scope="col" class="py-2 text-right font-medium">KKM</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach($team['members'] as $m)
                                            @php $ok = $m['grade'] >= 75; @endphp
                                            <tr>
                                                <td class="num py-2 font-semibold text-ink-3">{{ $m['rank'] }}</td>
                                                <td class="py-2 font-semibold text-ink">{{ $m['name'] }}</td>
                                                <td class="num hidden py-2 text-ink-2 sm:table-cell">{{ $isTeamQuiz ? ($m['turn_correct'] . '/' . $m['turn_answered']) : ($m['correct'] . '/' . $m['total']) }}</td>
                                                <td class="num py-2 text-base font-bold {{ $ok ? 'text-school' : 'text-danger' }}">{{ $m['grade'] }}</td>
                                                <td class="py-2 text-right"><span class="ui-badge {{ $ok ? 'ui-badge-green' : 'ui-badge-danger' }}">{{ $ok ? 'Tuntas' : 'Remedial' }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div class="no-print mt-3 flex flex-wrap gap-2">
                                    <a href="{{ $reportUrl(['view' => 'siswa', 'team' => $team['team']]) }}" class="ui-btn ui-btn-secondary ui-btn-sm">Lihat per siswa</a>
                                    <a href="{{ route('reports.export', ['session_id' => $selectedSession->id, 'team' => $team['team']]) }}" class="ui-btn ui-btn-ghost ui-btn-sm">Unduh Excel kelompok ini</a>
                                </div>
                            </div>
                        </details>
                    @endforeach
                </div>
            @else
                {{-- Per siswa (sesi individu, atau sesi kelompok dipisah per siswa) --}}
                @if($isGroupSession)
                    <div class="no-print flex flex-wrap gap-1.5 border-b border-line px-5 py-3" aria-label="Filter kelompok">
                        <a href="{{ $reportUrl(['view' => 'siswa']) }}" class="inline-flex min-h-[34px] items-center rounded-full border px-3 text-[13px] font-semibold {{ $teamFilter === 0 ? 'border-school bg-school-tint text-ink' : 'border-line text-ink-2 hover:border-line-strong' }}">Semua kelompok</a>
                        @foreach($teamRows->sortBy('team') as $team)
                            <a href="{{ $reportUrl(['view' => 'siswa', 'team' => $team['team']]) }}" class="inline-flex min-h-[34px] items-center gap-1.5 rounded-full border px-3 text-[13px] font-semibold {{ $teamFilter === $team['team'] ? 'border-school bg-school-tint text-ink' : 'border-line text-ink-2 hover:border-line-strong' }}"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $teamHex($team['team']) }}" aria-hidden="true"></span>{{ $teamName($team['team']) }}</a>
                        @endforeach
                    </div>
                @endif

                <div class="relative hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line text-[13px] text-ink-3">
                            <tr>
                                <th scope="col" class="w-14 px-5 py-3 font-medium">#</th>
                                <th scope="col" class="px-5 py-3 font-medium">Nama</th>
                                @if($isGroupSession)<th scope="col" class="px-5 py-3 font-medium">Kelompok</th>@endif
                                <th scope="col" class="px-5 py-3 font-medium">{{ $isTeamQuiz ? 'Benar (regu · giliran)' : 'Benar' }}</th>
                                <th scope="col" class="px-5 py-3 font-medium">Nilai</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">KKM</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($studentRows as $idx => $row)
                                @php $isPassed = $row['grade'] >= 75; @endphp
                                <tr>
                                    <td class="num px-5 py-3 font-semibold text-ink-3">{{ $idx + 1 }}</td>
                                    <td class="px-5 py-3 font-semibold text-ink">{{ $row['name'] }}</td>
                                    @if($isGroupSession)
                                        <td class="px-5 py-3 text-ink-2">@if($row['team'])<span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $teamHex($row['team']) }}" aria-hidden="true"></span>{{ $teamName($row['team']) }}</span>@else – @endif</td>
                                    @endif
                                    <td class="num px-5 py-3 text-ink-2">{{ $row['correct'] }}/{{ $row['total'] }}@if($isTeamQuiz && isset($row['turn_answered'])) <span class="text-ink-3">· {{ $row['turn_correct'] }}/{{ $row['turn_answered'] }}</span>@endif</td>
                                    <td class="num px-5 py-3 text-base font-bold {{ $isPassed ? 'text-school' : 'text-danger' }}">{{ $row['grade'] }}</td>
                                    <td class="px-5 py-3 text-right"><span class="ui-badge {{ $isPassed ? 'ui-badge-green' : 'ui-badge-danger' }}">{{ $isPassed ? 'Tuntas' : 'Remedial' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="divide-y divide-line md:hidden">
                    @foreach($studentRows as $idx => $row)
                        @php $isPassed = $row['grade'] >= 75; @endphp
                        <li class="flex items-center gap-3 px-5 py-3">
                            <span class="num w-6 shrink-0 text-sm font-semibold text-ink-3">{{ $idx + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-ink">{{ $row['name'] }}</p>
                                <p class="text-[13px] text-ink-3"><span class="num">{{ $row['correct'] }}/{{ $row['total'] }}</span> benar @if($isGroupSession && $row['team']) · {{ $teamName($row['team']) }} @endif</p>
                            </div>
                            <div class="text-right">
                                <p class="num text-base font-bold {{ $isPassed ? 'text-school' : 'text-danger' }}">{{ $row['grade'] }}</p>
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
