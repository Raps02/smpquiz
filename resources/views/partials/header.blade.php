@php
    $currentUser = Auth::user() ?? ($user ?? null);
    $userName = $currentUser?->name ?? 'Pengajar';
    $userEmail = $currentUser?->email ?? 'pengajar@smpip.sch.id';
    $userRole = $currentUser?->role ?? 'guru';
    $roleLabel = match($userRole) {
        'admin' => 'Administrator',
        'guru' => 'Pengajar Terdaftar',
        'siswa' => 'Siswa',
        default => 'Pengajar',
    };

    $userNotifications = collect();
    $unreadNotifCount = 0;
    if ($currentUser) {
        try {
            $userNotifications = $currentUser->notifications()->latest()->take(10)->get();
            $unreadNotifCount = $currentUser->unreadNotifications()->count();
        } catch (\Throwable $e) {
            $userNotifications = collect();
            $unreadNotifCount = 0;
        }
    }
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

        <!-- Notifikasi Popover (Material 3 & 21st.dev inspired) -->
        <div class="relative" id="notifContainer">
            <button id="notifBtn" type="button" aria-label="Lihat Notifikasi" aria-expanded="false" class="group relative min-w-[44px] min-h-[44px] sm:min-w-[46px] sm:min-h-[46px] flex items-center justify-center text-slate-600 hover:text-brand-emerald bg-white hover:bg-emerald-50/60 border border-slate-200/90 hover:border-brand-emerald/40 rounded-full transition-all duration-200 shadow-xs active:scale-95 focus:outline-none focus:ring-2 focus:ring-brand-emerald/30">
                <i data-lucide="bell" id="notifBellIcon" class="w-4 h-4 transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-12 stroke-[2.2]" aria-hidden="true"></i>
                <!-- Badge Merah Lonceng dengan Counter Presisi -->
                <span id="notifBadge" class="{{ $unreadNotifCount > 0 ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 flex items-center justify-center min-w-[18px] h-[18px] px-1 text-[10px] font-black text-white bg-rose-500 rounded-full ring-2 ring-white shadow-xs">
                    <span id="notifBadgeCount">{{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}</span>
                </span>
            </button>

            <!-- Dropdown Notifikasi Floating Panel -->
            <div id="notifMenu" class="fixed inset-x-3 top-20 sm:absolute sm:inset-auto sm:right-0 sm:top-full sm:mt-2.5 w-auto sm:w-[410px] max-w-[410px] bg-white/95 backdrop-blur-xl rounded-3xl shadow-[0_20px_50px_rgba(15,23,42,0.12),0_4px_16px_rgba(4,120,87,0.08)] border border-slate-200/80 z-50 text-slate-800 transition-all duration-200 ease-out transform origin-top-right opacity-0 scale-95 -translate-y-2 invisible pointer-events-none overflow-hidden">
                <!-- Header Panel -->
                <div class="px-5 py-3.5 bg-gradient-to-r from-slate-50/90 via-emerald-50/30 to-white border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-brand-emerald to-emerald-700 text-white flex items-center justify-center shadow-sm shadow-brand-emerald/25 shrink-0">
                            <i data-lucide="bell" class="w-4 h-4 stroke-[2.5]" aria-hidden="true"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-slate-900 tracking-tight leading-none">Pemberitahuan</h3>
                                <span id="notifStatusBadge" class="inline-flex items-center text-[10px] font-bold {{ $unreadNotifCount > 0 ? 'text-brand-emerald bg-emerald-50 ring-1 ring-emerald-500/20' : 'text-slate-500 bg-slate-100' }} px-2 py-0.5 rounded-full transition-all">
                                    {{ $unreadNotifCount > 0 ? $unreadNotifCount . ' Baru' : 'Semua Dibaca' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400 font-medium mt-0.5">Aktivitas kuis & sesi kelas realtime</p>
                        </div>
                    </div>

                    <button type="button" 
                            id="btnMarkAllNotifRead" 
                            title="Tandai semua pemberitahuan sebagai sudah dibaca"
                            class="group inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-[11px] font-bold text-slate-600 hover:text-brand-emerald bg-white hover:bg-emerald-50/80 border border-slate-200/80 hover:border-emerald-200 shadow-xs transition-all duration-200 active:scale-95 shrink-0 focus:outline-none focus:ring-2 focus:ring-brand-emerald/20 {{ $unreadNotifCount === 0 ? 'opacity-40 pointer-events-none' : '' }}">
                        <i data-lucide="check-check" class="w-3.5 h-3.5 text-slate-400 group-hover:text-brand-emerald transition-colors" aria-hidden="true"></i>
                        <span>Tandai Dibaca</span>
                    </button>
                </div>

                <!-- Daftar Notifikasi -->
                <div id="notifListContainer" class="p-2 sm:p-2.5 space-y-1.5 text-xs max-h-[360px] overflow-y-auto overscroll-contain pr-1.5">
                    @forelse ($userNotifications as $notif)
                        @php
                            $isUnread = $notif->unread();
                            $notifData = $notif->data ?? [];
                            $title = $notifData['title'] ?? 'Pemberitahuan';
                            $message = $notifData['message'] ?? '';
                            $url = $notifData['url'] ?? null;
                            $type = $notifData['type'] ?? 'info';
                            $icon = $notifData['icon'] ?? 'bell';

                            [$boxBg, $boxText, $boxBorder] = match($type) {
                                'success' => ['bg-emerald-50', 'text-brand-emerald', 'border-emerald-200/70'],
                                'warning' => ['bg-amber-50', 'text-amber-600', 'border-amber-200/70'],
                                'error' => ['bg-rose-50', 'text-rose-600', 'border-rose-200/70'],
                                default => match($icon) {
                                    'gamepad-2' => ['bg-emerald-50', 'text-brand-emerald', 'border-emerald-200/70'],
                                    'book-open' => ['bg-sky-50', 'text-sky-600', 'border-sky-200/70'],
                                    'sparkles' => ['bg-violet-50', 'text-violet-600', 'border-violet-200/70'],
                                    default => ['bg-slate-50', 'text-slate-600', 'border-slate-200/70'],
                                }
                            };
                        @endphp
                        <div class="notif-item group relative p-3 rounded-2xl transition-all duration-200 cursor-pointer active:scale-[0.99] border {{ $isUnread ? 'bg-gradient-to-r from-emerald-50/50 via-white to-white border-emerald-200/90 shadow-xs' : 'bg-white hover:bg-slate-50/80 border-slate-100 opacity-80 hover:opacity-100' }}"
                             data-notif-id="{{ $notif->id }}"
                             data-url="{{ $url ?? '' }}"
                             data-read="{{ $isUnread ? 'false' : 'true' }}">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-xl {{ $boxBg }} {{ $boxBorder }} border flex items-center justify-center shrink-0 shadow-xs group-hover:scale-105 transition-transform">
                                    <i data-lucide="{{ $icon }}" class="w-4 h-4 {{ $boxText }} stroke-[2.2]" aria-hidden="true"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-900 group-hover:text-brand-emerald transition-colors truncate">
                                            {{ $title }}
                                        </p>
                                        @if ($isUnread)
                                            <span class="notif-item-dot inline-flex items-center gap-1 text-[9px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-100/70 px-1.5 py-0.5 rounded-md shrink-0">
                                                <span class="w-1.5 h-1.5 rounded-full bg-brand-emerald animate-pulse"></span>
                                                Baru
                                            </span>
                                        @endif
                                    </div>
                                    @if (!empty($message))
                                        <p class="text-[11px] text-slate-500 line-clamp-2 mt-0.5 leading-relaxed">
                                            {{ $message }}
                                        </p>
                                    @endif
                                    <div class="flex items-center justify-between gap-2 mt-2 pt-1.5 border-t border-slate-100/70 text-[10px] text-slate-400">
                                        <span class="inline-flex items-center gap-1 font-medium">
                                            <i data-lucide="clock" class="w-3 h-3 text-slate-300"></i>
                                            {{ $notif->created_at->diffForHumans() }}
                                        </span>
                                        @if ($url)
                                            <span class="inline-flex items-center gap-0.5 font-bold text-brand-emerald opacity-0 group-hover:opacity-100 transition-opacity">
                                                <span>Buka tautan</span>
                                                <i data-lucide="arrow-up-right" class="w-3 h-3 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"></i>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div id="notifEmptyState" class="py-10 px-4 text-center">
                            <div class="relative w-16 h-16 mx-auto mb-3.5 flex items-center justify-center">
                                <div class="absolute inset-0 rounded-2xl bg-emerald-100/60 blur-md transform scale-105"></div>
                                <div class="relative w-16 h-16 rounded-2xl bg-gradient-to-b from-white to-slate-50 border border-slate-200/90 shadow-xs flex items-center justify-center text-slate-400">
                                    <i data-lucide="bell" class="w-7 h-7 text-slate-300 stroke-[1.75]" aria-hidden="true"></i>
                                    <span class="absolute -top-1 -right-1 flex h-4 w-4">
                                        <span class="relative inline-flex rounded-full h-4 w-4 bg-emerald-500 border-2 border-white items-center justify-center">
                                            <i data-lucide="check" class="w-2.5 h-2.5 text-white stroke-[3]"></i>
                                        </span>
                                    </span>
                                </div>
                            </div>

                            <h4 class="text-sm font-extrabold text-slate-800 tracking-tight">Semua Sudah Beres!</h4>
                            <p class="text-[11px] sm:text-xs text-slate-400 max-w-[240px] mx-auto mt-1 leading-relaxed">
                                Belum ada kabar terbaru. Sesi kuis dan aktivitas belajar akan langsung muncul di sini.
                            </p>

                            <div class="mt-4 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-50 border border-slate-200/60 text-[10px] font-semibold text-slate-500">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                </span>
                                <span>Tersambung Realtime</span>
                            </div>
                        </div>
                    @endforelse
                </div>

                <div id="notifAllReadNotice" class="{{ ($unreadNotifCount === 0 && $userNotifications->isNotEmpty()) ? '' : 'hidden' }} py-2.5 text-center text-[11px] text-slate-400 font-medium border-t border-slate-100 bg-slate-50/50">
                    <i data-lucide="check" class="w-3.5 h-3.5 inline-block text-emerald-500 mr-1" aria-hidden="true"></i>
                    Semua notifikasi telah dibaca.
                </div>

                <!-- Footer Panel -->
                <div class="px-5 py-2.5 bg-slate-50/90 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <div class="flex items-center gap-1.5 text-slate-400 font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Sinkronisasi Otomatis</span>
                    </div>
                    <a href="{{ route('settings.index') }}" class="font-bold text-slate-500 hover:text-brand-emerald transition-colors inline-flex items-center gap-1">
                        <span>Pengaturan</span>
                        <i data-lucide="chevron-right" class="w-3 h-3"></i>
                    </a>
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