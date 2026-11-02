@php
    $sidebarUser = Auth::user() ?? ($user ?? null);
    $sidebarUserName = $sidebarUser?->name ?? 'Pengajar';
    $sidebarUserRole = $sidebarUser?->role ?? 'guru';
@endphp
<!-- Backdrop Gelap Mobile (Ketuk di luar untuk menutup) -->
<div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-40 hidden md:hidden transition-opacity duration-300 opacity-0" aria-hidden="true"></div>

<!-- Sidebar Utama (M3 Layout + 21st.dev Styling) -->
<aside id="mainSidebar" class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-900 text-white flex flex-col -translate-x-full md:translate-x-0 md:static transition-transform duration-300 ease-out shadow-2xl md:shadow-none h-screen flex-shrink-0 border-r border-slate-800">
    
    <!-- Area Header Sidebar: Logo & Tombol Tutup Mobile -->
    <div class="px-6 pt-6 pb-5 border-b border-slate-800/80 space-y-5">
        <div class="flex items-center justify-between">
            <!-- Brand Logo -->
           <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group focus:outline-none focus:ring-2 focus:ring-brand-emerald rounded-xl p-1 transition-transform group-hover:scale-105 duration-200">
                <img src="{{ asset('logosmp-white.png') }}" alt="Logo SMP Islam Parung" class="h-7.5 sm:h-8 w-auto max-w-[180px] sm:max-w-none object-contain">
            </a>

            <!-- Tombol Tutup X Khusus Layar HP (Target Sentuh >= 48px) -->
            <button id="btnTutupSidebarMobile" type="button" aria-label="Tutup Menu Navigasi" class="md:hidden min-w-[48px] min-h-[48px] flex items-center justify-center text-slate-400 hover:text-white hover:bg-slate-800 rounded-xl transition-colors active:scale-95">
                <i data-lucide="x" class="w-5 h-5" aria-hidden="true"></i>
            </button>
        </div>

        <!-- Tombol CTA Utama: Kuis atau Game (Sesuai Permintaan User & rulesgame.md) -->
        <button type="button" class="btnOpenModalSesi w-full min-h-[48px] flex items-center justify-between bg-brand-yellow hover:bg-brand-yellowHover text-slate-950 font-black text-sm py-3 px-4 rounded-2xl transition duration-150 transform active:scale-95 shadow-lg shadow-yellow-500/15 group">
            <span class="flex items-center gap-2.5">
                <i data-lucide="play" class="w-5 h-5 fill-slate-950 stroke-[2]" aria-hidden="true"></i>
                <span>Kuis atau Game</span>
            </span>
            <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-lg bg-slate-950 text-brand-yellow group-hover:scale-105 transition-transform">
                Mulai
            </span>
        </button>
    </div>
    
    <!-- Navigasi Menu Nav -->
    <nav class="flex-1 px-4 py-5 space-y-1.5 overflow-y-auto" aria-label="Menu Utama">
        <div class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            Menu Utama
        </div>

        <!-- 1. Beranda -->
        <a href="{{ route('dashboard') }}" class="min-h-[48px] flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('dashboard') ? 'bg-brand-emerald text-white font-bold shadow-sm shadow-emerald-900/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
            <i data-lucide="home" class="w-5 h-5 {{ request()->routeIs('dashboard') ? 'text-white stroke-[2.5]' : 'text-slate-400' }}" aria-hidden="true"></i>
            <span>Beranda</span>
        </a>

        <!-- 2. Pilihan Game (BARU) -->
        <a href="{{ route('games.index') }}" class="min-h-[48px] flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('games.*') ? 'bg-brand-emerald text-white font-bold shadow-sm shadow-emerald-900/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
            <div class="flex items-center gap-3">
                <i data-lucide="gamepad-2" class="w-6 h-6 {{ request()->routeIs('games.*') ? 'text-white stroke-[2.5]' : 'text-slate-400' }}" aria-hidden="true"></i>
                <span>Pilihan Game</span>
            </div>
        </a>

        <!-- 3. Bank Soal Kuis (Dropdown Accordion) -->
        <div class="space-y-1">
            <button type="button" id="btnToggleQuizDropdown" class="w-full min-h-[48px] flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('quiz.*') ? 'bg-slate-800 text-white font-bold is-open' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}" aria-expanded="{{ request()->routeIs('quiz.*') ? 'true' : 'false' }}">
                <div class="flex items-center gap-3">
                    <i data-lucide="book-open" class="w-5 h-5 {{ request()->routeIs('quiz.*') ? 'text-brand-emerald stroke-[2.5]' : 'text-slate-400' }}" aria-hidden="true"></i>
                    <span>Bank Soal</span>
                </div>
                <span class="dropdown-chevron sidebar-chevron text-slate-400 {{ request()->routeIs('quiz.*') ? 'is-rotated text-brand-emerald' : '' }}" id="iconQuizDropdownChevron">
                    <i data-lucide="chevron-down" class="w-4 h-4" aria-hidden="true"></i>
                </span>
            </button>

            <!-- Submenu Dropdown Bank Soal -->
            <div id="quizDropdownSubmenu" class="accordion-grid grid transition-all duration-300 ease-in-out {{ request()->routeIs('quiz.*') ? 'is-expanded grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0' }}">
                <div class="overflow-hidden min-h-0 pl-3.5 pr-1 py-1 space-y-1">
                    <!-- A. Daftar Soal -->
                    <a href="{{ route('quiz.index') }}" class="min-h-[40px] flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('quiz.index') ? 'bg-brand-emerald text-white font-bold shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <i data-lucide="list" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Daftar Paket Soal</span>
                    </a>

                    <!-- B. Editor & Buat Soal -->
                    <a href="{{ route('quiz.create') }}" class="min-h-[40px] flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('quiz.create') ? 'bg-brand-emerald text-white font-bold shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Editor & Buat Soal</span>
                    </a>

                    <!-- C. Generator Soal AI Trigger -->
                    <button type="button" class="btnOpenModalAI w-full text-left min-h-[40px] flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-emerald-400 hover:bg-slate-800/60 transition-colors">
                        <i data-lucide="cpu" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Generator Soal AI</span>
                    </button>

                    <!-- D. Import dari Excel Trigger -->
                    <button type="button" class="btnOpenModalImportExcel w-full text-left min-h-[40px] flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-slate-800/60 transition-colors">
                        <i data-lucide="upload" class="w-4 h-4 text-slate-400" aria-hidden="true"></i>
                        <span>Import dari Excel</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 5. Laporan Nilai Siswa -->
        <a href="{{ route('reports.index') }}" class="min-h-[48px] flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('reports.index') ? 'bg-brand-emerald text-white font-bold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
            <i data-lucide="bar-chart-2" class="w-5 h-5 {{ request()->routeIs('reports.index') ? 'text-white stroke-[2.5]' : 'text-slate-400' }}" aria-hidden="true"></i>
            <span>Laporan Nilai</span>
        </a>

        <!-- 6. Riwayat Sesi Kuis -->
        <a href="{{ route('sessions.index') }}" class="min-h-[48px] flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('sessions.index') ? 'bg-brand-emerald text-white font-bold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
            <i data-lucide="clock" class="w-5 h-5 {{ request()->routeIs('sessions.index') ? 'text-white stroke-[2.5]' : 'text-slate-400' }}" aria-hidden="true"></i>
            <span>Riwayat Sesi</span>
        </a>

        @if($sidebarUserRole === 'admin')
            <div class="pt-4 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-amber-400 flex items-center justify-between">
                <span>Panel Admin</span>
                <span class="text-[9px] px-1.5 py-0.5 rounded bg-amber-400/20 text-amber-300 font-extrabold tracking-widest">AKSES KHUSUS</span>
            </div>

            <!-- Kelola Akun (CRUD) -->
            <a href="{{ route('admin.users.index') }}" class="min-h-[48px] flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-brand-emerald text-white font-bold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
                <i data-lucide="users" class="w-5 h-5 {{ request()->routeIs('admin.users.*') ? 'text-white stroke-[2.5]' : 'text-slate-400' }}" aria-hidden="true"></i>
                <span>Kelola Akun Guru</span>
            </a>

            <!-- Kelola Mata Pelajaran (CRUD) -->
            <a href="{{ route('admin.subjects.index') }}" class="min-h-[48px] flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('admin.subjects.*') ? 'bg-brand-emerald text-white font-bold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
                <i data-lucide="book" class="w-5 h-5 {{ request()->routeIs('admin.subjects.*') ? 'text-white stroke-[2.5]' : 'text-slate-400' }}" aria-hidden="true"></i>
                <span>Mata Pelajaran</span>
            </a>

            <!-- Kelola Kelas (CRUD) -->
            <a href="{{ route('admin.classrooms.index') }}" class="min-h-[48px] flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('admin.classrooms.*') ? 'bg-brand-emerald text-white font-bold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
                <i data-lucide="graduation-cap" class="w-5 h-5 {{ request()->routeIs('admin.classrooms.*') ? 'text-white stroke-[2.5]' : 'text-slate-400' }}" aria-hidden="true"></i>
                <span>Kelola Kelas</span>
            </a>
        @endif

        <div class="pt-4 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            Pengaturan & Akun
        </div>

        <!-- 7. Pengaturan -->
        <a href="{{ route('settings.index') }}" class="min-h-[48px] flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('settings.index') ? 'bg-brand-emerald text-white font-bold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
            <i data-lucide="settings" class="w-5 h-5 {{ request()->routeIs('settings.index') ? 'text-white stroke-[2.5]' : 'text-slate-400' }}" aria-hidden="true"></i>
            <span>Pengaturan</span>
        </a>
    </nav>

    <!-- Area Footer Sidebar: Guru Info & Logout -->
    <div class="p-4 border-t border-slate-800/80 bg-slate-950/40">
        <div class="flex items-center justify-between gap-3 p-2 rounded-xl bg-slate-800/40 border border-slate-800">
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="{{ $sidebarUser?->avatar_url ?? ('https://ui-avatars.com/api/?name=' . urlencode($sidebarUserName) . '&background=047857&color=ffffff&bold=true&size=64') }}" alt="{{ $sidebarUserName }}" class="w-8 h-8 rounded-lg object-cover ring-1 ring-slate-700 shrink-0">
                <div class="truncate">
                    <p class="text-xs font-bold text-slate-200 truncate">{{ $sidebarUserName }}</p>
                    <p class="text-[10px] text-emerald-400 font-medium">Sistem Siap</p>
                </div>
            </div>
            
            <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition-colors" title="Keluar" aria-label="Keluar">
                    <i data-lucide="log-out" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </div>
</aside>