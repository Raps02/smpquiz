@extends('layouts.dashboard')

@section('title', 'Riwayat sesi')
@section('page_title', 'Riwayat sesi')
@section('page_subtitle', 'Semua sesi kuis dan game yang pernah dijalankan')

@section('content')
@php
    $currentStatus = request('status', 'all');
    $statusTabs = ['all' => 'Semua', 'live' => 'Berjalan', 'finished' => 'Selesai'];
    $isFiltered = request('search') || (request('class_name') && request('class_name') !== 'all') || ($currentStatus !== 'all') || request('date_from') || request('date_to') || request('mode');
@endphp

<div class="space-y-6">

    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line">
            <nav class="flex flex-wrap gap-x-1" aria-label="Status sesi">
                @foreach($statusTabs as $key => $label)
                    <a href="{{ route('sessions.index', array_filter(array_merge(request()->except('status', 'page'), ['status' => $key]))) }}" @if($currentStatus === $key) aria-current="page" @endif
                       class="-mb-px flex min-h-[44px] items-center border-b-2 px-3 text-sm font-semibold transition-colors {{ $currentStatus === $key ? 'border-school text-ink' : 'border-transparent text-ink-3 hover:text-ink' }}">{{ $label }}</a>
                @endforeach
            </nav>
            @if((Auth::user()->role ?? '') === 'admin')
                <nav class="mb-2 flex gap-1" aria-label="Cakupan sesi">
                    <a href="{{ route('sessions.index', array_filter(request()->except('scope', 'page'))) }}" class="ui-btn ui-btn-sm {{ request('scope') !== 'all' ? 'ui-btn-secondary' : 'ui-btn-ghost' }}">Sesi saya</a>
                    <a href="{{ route('sessions.index', array_merge(request()->except('page'), ['scope' => 'all'])) }}" class="ui-btn ui-btn-sm {{ request('scope') === 'all' ? 'ui-btn-secondary' : 'ui-btn-ghost' }}">Semua sesi sekolah</a>
                </nav>
            @endif
        </div>

        <form action="{{ route('sessions.index') }}" method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_180px_180px] lg:max-w-4xl">
            @if($currentStatus !== 'all')<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
            @if(request('scope'))<input type="hidden" name="scope" value="{{ request('scope') }}">@endif
            <div>
                <label for="searchSessionInput" class="sr-only">Cari sesi</label>
                <input type="search" name="search" id="searchSessionInput" value="{{ request('search') }}" placeholder="Cari PIN, kelas, atau materi" class="ui-input">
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
                <label for="sessionsModeSelect" class="sr-only">Jenis sesi</label>
                <select name="mode" id="sessionsModeSelect" onchange="this.form.submit()" class="ui-select">
                    <option value="">Individu &amp; kelompok</option>
                    <option value="individu" @if(request('mode') === 'individu') selected @endif>Individu</option>
                    <option value="kelompok" @if(request('mode') === 'kelompok') selected @endif>Kelompok</option>
                </select>
            </div>
            @include('partials.date-range-filter', ['route' => 'sessions.index', 'idPrefix' => 'sessions'])
        </form>
    </div>

    @if($sessions->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            @if($isFiltered)
                <p class="text-sm font-semibold text-ink">Tidak ada sesi yang cocok</p>
                <p class="mt-1 text-sm text-ink-3">Ubah kata kunci atau filter.</p>
                <a href="{{ route('sessions.index') }}" class="ui-btn ui-btn-secondary ui-btn-sm mt-4">Hapus filter</a>
            @else
                <p class="text-sm font-semibold text-ink">Belum ada sesi</p>
                <p class="mt-1 text-sm text-ink-3">Buat sesi pertama, lalu bagikan PIN ke siswa.</p>
                <button type="button" class="btnOpenModalSesi ui-btn ui-btn-primary ui-btn-sm mt-4">Buat sesi baru</button>
            @endif
        </div>
    @else
        <!-- Tablet & desktop -->
        <div class="ui-card hidden overflow-hidden lg:block">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-[13px] text-ink-3">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Materi</th>
                            <th scope="col" class="px-5 py-3 font-medium">PIN</th>
                            <th scope="col" class="px-5 py-3 font-medium">Kelas</th>
                            <th scope="col" class="px-5 py-3 font-medium">Siswa</th>
                            <th scope="col" class="px-5 py-3 font-medium">Tanggal</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($sessions as $session)
                            @php $isLive = in_array($session->status, ['waiting', 'playing']); @endphp
                            <tr class="session-card hover:bg-sheet-muted/60" data-status="{{ $isLive ? 'live' : 'finished' }}" data-class="{{ strtolower($session->class_name ?? '') }}">
                                <td class="max-w-[280px] px-5 py-3.5">
                                    <p class="truncate font-semibold text-ink">{{ $session->quiz_title }}</p>
                                    <p class="text-[13px] text-ink-3"><span class="ui-badge {{ $session->mode === 'pvp_kelompok' ? 'ui-badge-marker' : '' }}">{{ $session->mode === 'pvp_kelompok' ? 'Kelompok' : 'Individu' }}</span></p>
                                </td>
                                <td class="num whitespace-nowrap px-5 py-3.5 font-semibold tracking-wider text-ink">{{ $session->room_code }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-ink-2">{{ $session->class_name ?: '–' }}</td>
                                <td class="num whitespace-nowrap px-5 py-3.5 text-ink-2">{{ $session->participants->count() }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-ink-2">{{ $session->created_at?->format('d M Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5"><span class="ui-badge {{ $isLive ? 'ui-badge-green' : '' }}">{{ $isLive ? 'Berjalan' : 'Selesai' }}</span></td>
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
        </div>

        <!-- HP -->
        <ul class="space-y-3 lg:hidden">
            @foreach($sessions as $session)
                @php $isLive = in_array($session->status, ['waiting', 'playing']); @endphp
                <li class="ui-card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $session->quiz_title }}</p>
                            <p class="mt-0.5 text-[13px] text-ink-3">
                                PIN <span class="num font-semibold text-ink-2">{{ $session->room_code }}</span>
                                @if($session->class_name) · Kelas {{ $session->class_name }} @endif
                                · {{ $session->mode === 'pvp_kelompok' ? 'Kelompok' : 'Individu' }}
                            </p>
                            <p class="text-[13px] text-ink-3"><span class="num">{{ $session->participants->count() }}</span> siswa · {{ $session->created_at?->format('d M Y') }}</p>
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

    @if($sessions->hasPages())
        <div>{{ $sessions->links() }}</div>
    @endif
</div>
@endsection
