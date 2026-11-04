@php
    $sidebarUser = Auth::user() ?? ($user ?? null);
    $sidebarUserName = $sidebarUser?->name ?? 'Pengajar';
    $sidebarUserRole = $sidebarUser?->role ?? 'guru';

    // Kelas tautan navigasi: aktif = hijau sekolah dengan garis kiri, selain itu tinta sekunder.
    $navLink = function (bool $active): string {
        return 'group relative flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-sm transition-colors '
            .($active
                ? 'bg-school-tint font-semibold text-school before:absolute before:inset-y-2 before:left-0 before:w-[3px] before:rounded-full before:bg-school'
                : 'font-medium text-ink-2 hover:bg-sheet-muted hover:text-ink');
    };
    $navIcon = fn (bool $active): string => 'h-[18px] w-[18px] shrink-0 '.($active ? 'text-school' : 'text-ink-3 group-hover:text-ink-2');
    $subLink = function (bool $active): string {
        return 'flex min-h-[40px] w-full items-center rounded-lg pl-10 pr-3 text-left text-[13px] transition-colors '
            .($active ? 'font-semibold text-school' : 'font-medium text-ink-2 hover:bg-sheet-muted hover:text-ink');
    };
@endphp
<!-- Latar gelap di HP (ketuk di luar untuk menutup menu) -->
<div id="sidebarBackdrop" class="fixed inset-0 z-40 hidden bg-black/50 opacity-0 transition-opacity duration-200 md:hidden" aria-hidden="true"></div>

<aside id="mainSidebar" class="fixed inset-y-0 left-0 z-50 flex h-screen w-64 shrink-0 -translate-x-full flex-col border-r border-line bg-sheet transition-transform duration-200 ease-out md:static md:translate-x-0" aria-label="Navigasi panel guru">

    <div class="flex items-center justify-between gap-2 px-5 pt-5 pb-4">
        <a href="{{ route('dashboard') }}" class="rounded-md">
            <img src="{{ asset('logosmp.png') }}" alt="SMP Islam Parung" class="h-7 w-auto max-w-[170px] object-contain dark:hidden">
            <img src="{{ asset('logosmp-white.png') }}" alt="SMP Islam Parung" class="hidden h-7 w-auto max-w-[170px] object-contain dark:block">
        </a>
        <button id="btnTutupSidebarMobile" type="button" aria-label="Tutup menu" class="ui-btn ui-btn-ghost ui-btn-icon md:hidden">
            <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
        </button>
    </div>

    <div class="px-4 pb-4">
        <button type="button" class="btnOpenModalSesi ui-btn ui-btn-primary w-full">Buat sesi baru</button>
    </div>

    <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 pb-4" aria-label="Menu utama">
        <a href="{{ route('dashboard') }}" class="{{ $navLink(request()->routeIs('dashboard')) }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
            <i data-lucide="home" class="{{ $navIcon(request()->routeIs('dashboard')) }}" aria-hidden="true"></i>
            <span>Beranda</span>
        </a>

        <a href="{{ route('games.index') }}" class="{{ $navLink(request()->routeIs('games.*')) }}" @if(request()->routeIs('games.*')) aria-current="page" @endif>
            <i data-lucide="gamepad-2" class="{{ $navIcon(request()->routeIs('games.*')) }}" aria-hidden="true"></i>
            <span>Pilihan game</span>
        </a>

        <div>
            <button type="button" id="btnToggleQuizDropdown" class="{{ $navLink(request()->routeIs('quiz.*')) }} w-full justify-between {{ request()->routeIs('quiz.*') ? 'is-open' : '' }}" aria-expanded="{{ request()->routeIs('quiz.*') ? 'true' : 'false' }}" aria-controls="quizDropdownSubmenu">
                <span class="flex items-center gap-3">
                    <i data-lucide="book-open" class="{{ $navIcon(request()->routeIs('quiz.*')) }}" aria-hidden="true"></i>
                    <span>Bank soal</span>
                </span>
                <span class="dropdown-chevron sidebar-chevron text-ink-3 {{ request()->routeIs('quiz.*') ? 'is-rotated' : '' }}" id="iconQuizDropdownChevron">
                    <i data-lucide="chevron-down" class="h-4 w-4" aria-hidden="true"></i>
                </span>
            </button>

            <div id="quizDropdownSubmenu" class="accordion-grid grid {{ request()->routeIs('quiz.*') ? 'is-expanded grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0' }}">
                <div class="min-h-0 space-y-0.5 overflow-hidden py-1">
                    <a href="{{ route('quiz.index') }}" class="{{ $subLink(request()->routeIs('quiz.index')) }}">Daftar paket soal</a>
                    <a href="{{ route('quiz.create') }}" class="{{ $subLink(request()->routeIs('quiz.create')) }}">Buat paket soal</a>
                    <button type="button" class="btnOpenModalAI {{ $subLink(false) }}">Buat soal dengan AI</button>
                    <button type="button" class="btnOpenModalImportExcel {{ $subLink(false) }}">Impor dari Excel</button>
                </div>
            </div>
        </div>

        <a href="{{ route('reports.index') }}" class="{{ $navLink(request()->routeIs('reports.index')) }}" @if(request()->routeIs('reports.index')) aria-current="page" @endif>
            <i data-lucide="bar-chart-2" class="{{ $navIcon(request()->routeIs('reports.index')) }}" aria-hidden="true"></i>
            <span>Laporan nilai</span>
        </a>

        <a href="{{ route('sessions.index') }}" class="{{ $navLink(request()->routeIs('sessions.index')) }}" @if(request()->routeIs('sessions.index')) aria-current="page" @endif>
            <i data-lucide="clock" class="{{ $navIcon(request()->routeIs('sessions.index')) }}" aria-hidden="true"></i>
            <span>Riwayat sesi</span>
        </a>

        @if($sidebarUserRole === 'admin')
            <p class="px-3 pt-5 pb-1.5 text-xs font-semibold text-ink-3">Admin</p>

            <a href="{{ route('admin.users.index') }}" class="{{ $navLink(request()->routeIs('admin.users.*')) }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
                <i data-lucide="users" class="{{ $navIcon(request()->routeIs('admin.users.*')) }}" aria-hidden="true"></i>
                <span>Akun guru</span>
            </a>
            <a href="{{ route('admin.subjects.index') }}" class="{{ $navLink(request()->routeIs('admin.subjects.*')) }}" @if(request()->routeIs('admin.subjects.*')) aria-current="page" @endif>
                <i data-lucide="book" class="{{ $navIcon(request()->routeIs('admin.subjects.*')) }}" aria-hidden="true"></i>
                <span>Mata pelajaran</span>
            </a>
            <a href="{{ route('admin.classrooms.index') }}" class="{{ $navLink(request()->routeIs('admin.classrooms.*')) }}" @if(request()->routeIs('admin.classrooms.*')) aria-current="page" @endif>
                <i data-lucide="graduation-cap" class="{{ $navIcon(request()->routeIs('admin.classrooms.*')) }}" aria-hidden="true"></i>
                <span>Kelas</span>
            </a>
        @endif

        <div class="pt-5">
            <a href="{{ route('settings.index') }}" class="{{ $navLink(request()->routeIs('settings.index')) }}" @if(request()->routeIs('settings.index')) aria-current="page" @endif>
                <i data-lucide="settings" class="{{ $navIcon(request()->routeIs('settings.index')) }}" aria-hidden="true"></i>
                <span>Pengaturan</span>
            </a>
        </div>
    </nav>

    <div class="flex items-center gap-3 border-t border-line px-4 py-3">
        <img src="{{ $sidebarUser?->avatar_url ?? ('https://ui-avatars.com/api/?name=' . urlencode($sidebarUserName) . '&background=0F6B4F&color=ffffff&bold=true&size=64') }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-ink">{{ $sidebarUserName }}</p>
            <p class="text-xs text-ink-3">{{ $sidebarUserRole === 'admin' ? 'Administrator' : 'Guru' }}</p>
        </div>
        <form action="{{ route('logout') }}" method="POST" data-logout-form class="shrink-0">
            @csrf
            <button type="submit" class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Keluar akun" title="Keluar akun">
                <i data-lucide="log-out" class="h-[18px] w-[18px]" aria-hidden="true"></i>
            </button>
        </form>
    </div>
</aside>
