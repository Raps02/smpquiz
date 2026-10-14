@php
    $currentUser = Auth::user() ?? (isset($user) && $user ? $user : (\App\Models\User::where('role', 'guru')->first() ?? \App\Models\User::first()));
    $userName = $currentUser?->name ?? 'Pengajar';
    $userEmail = $currentUser?->email ?? 'pengajar@smpip.sch.id';
    $userRole = $currentUser?->role ?? 'guru';
    $roleLabel = match($userRole) {
        'admin' => 'Administrator',
        'guru' => 'Pengajar Terdaftar',
        'siswa' => 'Siswa',
        default => 'Pengajar',
    };
@endphp

<header class="h-20 bg-white/90 backdrop-blur-md border-b border-slate-200/80 flex items-center justify-between px-4 sm:px-6 lg:px-8 z-30 sticky top-0 flex-shrink-0">
    <div class="flex items-center gap-3 sm:gap-4">
        <!-- Tombol Buka Menu di Layar Mobile (Target Sentuh >= 48px) -->
        <button id="btnToggleSidebarMobile" type="button" aria-label="Buka Menu Navigasi" class="group md:hidden min-w-[48px] min-h-[48px] flex items-center justify-center text-slate-700 hover:text-brand-emerald bg-slate-50 hover:bg-emerald-50/50 border border-slate-200 hover:border-brand-emerald/30 rounded-xl transition-all duration-200 active:scale-95 focus:outline-none focus:ring-2 focus:ring-brand-emerald/30">
            <i data-lucide="menu" class="w-5 h-5 transition-transform duration-200 group-hover:scale-110" aria-hidden="true"></i>
        </button>

        <div>
            <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight truncate flex items-center gap-2">
                @yield('page_title', 'Ringkasan Aktivitas')
            </h1>
            <p class="text-[11px] sm:text-xs text-slate-500 font-medium hidden sm:block">
                @yield('page_subtitle', 'Portal Kuis Interaktif SMP Islam Parung')
            </p>
        </div>
    </div>

    <div class="flex items-center gap-2.5 sm:gap-3.5">

        <!-- Notifikasi Popover -->
        <div class="relative" id="notifContainer">
            <button id="notifBtn" type="button" aria-label="Lihat Notifikasi" aria-expanded="false" class="group relative min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-600 hover:text-brand-emerald bg-slate-50 hover:bg-emerald-50/50 border border-slate-200 hover:border-brand-emerald/30 rounded-full transition-all duration-200 active:scale-95 focus:outline-none focus:ring-2 focus:ring-brand-emerald/30">
                <i data-lucide="bell" id="notifBellIcon" class="w-4 h-4 transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-12" aria-hidden="true"></i>
                <!-- Tanda Merah di Lonceng (Dapat hilang jika sudah dibaca) -->
                <span id="notifBadge" class="absolute top-1.5 right-1.5 flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500 border-2 border-white"></span>
                </span>
            </button>

            <!-- Dropdown Notifikasi -->
            <div id="notifMenu" class="absolute right-0 mt-2 w-80 sm:w-88 bg-white rounded-2xl shadow-xl border border-slate-200 p-4 z-50 text-slate-800 transition-all duration-200 ease-out transform origin-top-right opacity-0 scale-95 invisible pointer-events-none">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-2">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Pemberitahuan</span>
                        <span id="notifStatusBadge" class="text-[10px] font-bold text-brand-emerald bg-emerald-50 px-2 py-0.5 rounded-full transition-colors">Baru</span>
                    </div>
                    <button type="button" id="btnMarkAllNotifRead" class="group inline-flex items-center gap-1.5 text-[11px] font-bold text-brand-emerald hover:text-brand-emeraldHover transition-all hover:underline cursor-pointer focus:outline-none">
                        <i data-lucide="circle-check" class="w-3.5 h-3.5 transition-transform duration-200 group-hover:scale-110" aria-hidden="true"></i>
                        <span>Tandai Semua Dibaca</span>
                    </button>
                </div>

                <div id="notifListContainer" class="space-y-2.5 text-xs max-h-80 overflow-y-auto pr-0.5">
                    <!-- Item Notifikasi 1 -->
                    <div class="notif-item group relative p-3 rounded-xl bg-emerald-50/40 border border-emerald-200 hover:bg-emerald-50/80 transition-all duration-150 cursor-pointer active:scale-[0.99]" data-notif-id="1">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-bold text-slate-900 group-hover:text-brand-emerald transition-colors">Sesi Kuis Berhasil Dibuat</p>
                            <span class="notif-item-dot w-2 h-2 rounded-full bg-rose-500 shrink-0 mt-1 transition-opacity"></span>
                        </div>
                        <p class="text-slate-500 text-[11px] mt-0.5">PIN Kuis siap ditampilkan di layar proyektor kelas.</p>
                        <span class="text-[10px] text-slate-400 mt-1 block">Baru saja</span>
                    </div>

                    <!-- Item Notifikasi 2 -->
                    <div class="notif-item group relative p-3 rounded-xl bg-emerald-50/40 border border-emerald-200 hover:bg-emerald-50/80 transition-all duration-150 cursor-pointer active:scale-[0.99]" data-notif-id="2">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-bold text-slate-900 group-hover:text-brand-emerald transition-colors">Selamat Datang di Portal Kuis!</p>
                            <span class="notif-item-dot w-2 h-2 rounded-full bg-rose-500 shrink-0 mt-1 transition-opacity"></span>
                        </div>
                        <p class="text-slate-500 text-[11px] mt-0.5">Sistem kuis interaktif siap untuk kegiatan belajar mengajar.</p>
                        <span class="text-[10px] text-slate-400 mt-1 block">Hari ini</span>
                    </div>
                </div>

                <div id="notifAllReadNotice" class="hidden py-4 text-center text-xs text-slate-400 font-medium border-t border-slate-50 mt-2">
                    <i data-lucide="check" class="w-4 h-4 mx-auto text-emerald-500 mb-1" aria-hidden="true"></i>
                    Semua notifikasi sudah dibaca.
                </div>
            </div>
        </div>

        <!-- Dropdown Profil Guru -->
        <div class="relative z-50" id="profileDropdownContainer">
            <button id="profileDropdownBtn" type="button" aria-expanded="false" class="group flex items-center gap-2 pl-1.5 pr-3 py-1.5 bg-white border border-slate-200 hover:border-brand-emerald hover:bg-slate-50 text-slate-700 rounded-full transition-all duration-200 shadow-sm active:scale-95 focus:outline-none focus:ring-2 focus:ring-brand-emerald/30 min-h-[44px]">
                <img src="{{ $currentUser?->avatar_url ?? ('https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=047857&color=ffffff&bold=true') }}" alt="Avatar {{ $userName }}" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 transition-transform duration-200 group-hover:scale-105">
                <div class="flex items-center gap-1.5 ml-1">
                    <span class="text-xs font-bold text-slate-800 group-hover:text-brand-emerald transition-colors max-w-[100px] sm:max-w-[140px] truncate">
                        {{ $userName }}
                    </span>
                    <span class="dropdown-chevron profile-chevron text-slate-400 group-hover:text-brand-emerald" id="profileDropdownChevron">
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5" aria-hidden="true"></i>
                    </span>
                </div>
            </button>

            <!-- Isi Dropdown Menu -->
            <div id="profileDropdownMenu" class="absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-slate-200 p-2 z-50 origin-top-right transition-all duration-200 ease-out transform opacity-0 scale-95 invisible pointer-events-none">
                <div class="px-3.5 py-3 border-b border-slate-100">
                    <p class="text-xs font-extrabold text-slate-900 truncate">{{ $userName }}</p>
                    <p class="text-[11px] font-medium text-slate-400 truncate mt-0.5">{{ $userEmail }}</p>
                    <span class="inline-block mt-2 px-2 py-0.5 rounded-md bg-emerald-50 text-brand-emerald text-[10px] font-bold border border-emerald-200">
                        {{ $roleLabel }}
                    </span>
                </div>
                
                <div class="pt-1.5 space-y-1">
                    <a href="{{ route('settings.index') }}" class="group flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-50 rounded-xl transition-all duration-150">
                        <i data-lucide="user" class="w-4 h-4 text-slate-400 group-hover:text-brand-emerald group-hover:scale-110 transition-all duration-200" aria-hidden="true"></i>
                        <span>Profil Pengajar</span>
                    </a>
                    <a href="{{ route('settings.index') }}" class="group flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-50 rounded-xl transition-all duration-150">
                        <i data-lucide="settings" class="w-4 h-4 text-slate-400 group-hover:text-brand-emerald group-hover:rotate-45 transition-all duration-300" aria-hidden="true"></i>
                        <span>Pengaturan Kuis</span>
                    </a>

                    <div class="border-t border-slate-100 my-1"></div>

                    <form action="{{ route('logout') }}" method="POST" class="w-full">
                        @csrf
                        <button type="submit" class="group w-full flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 rounded-xl transition-all duration-150">
                            <i data-lucide="log-out" class="w-4 h-4 text-rose-500 group-hover:translate-x-1 transition-transform duration-200" aria-hidden="true"></i>
                            <span>Keluar Akun</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>