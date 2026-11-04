@php
    $currentUser = Auth::user() ?? ($user ?? null);
    $userName = $currentUser?->name ?? 'Pengajar';
    $userEmail = $currentUser?->email ?? 'pengajar@smpip.sch.id';
    $userRole = $currentUser?->role ?? 'guru';
    $roleLabel = match($userRole) {
        'admin' => 'Administrator',
        'guru' => 'Guru',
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

<header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-line bg-paper/95 px-4 backdrop-blur sm:px-6 lg:px-10">
    <div class="flex min-w-0 items-center gap-2">
        <button id="btnToggleSidebarMobile" type="button" aria-label="Buka menu" class="ui-btn ui-btn-ghost ui-btn-icon -ml-2 md:hidden">
            <i data-lucide="menu" class="h-5 w-5" aria-hidden="true"></i>
        </button>
        <p id="headerPageTitle" class="qm-header-title min-w-0 truncate font-display text-base font-bold text-ink sm:text-lg">@yield('page_title', 'Beranda')</p>
    </div>

    <div class="flex shrink-0 items-center gap-1 sm:gap-2">
        <!-- Ganti tema terang / gelap -->
        <button type="button" data-theme-toggle class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Ganti ke mode gelap" title="Ganti tema">
            <i data-lucide="moon" class="qm-theme-moon h-5 w-5" aria-hidden="true"></i>
            <i data-lucide="sun" class="qm-theme-sun h-5 w-5" aria-hidden="true"></i>
        </button>

        <!-- Notifikasi -->
        <div class="relative" id="notifContainer">
            <button id="notifBtn" type="button" aria-label="Notifikasi" aria-expanded="false" aria-controls="notifMenu" class="ui-btn ui-btn-ghost ui-btn-icon relative">
                <i data-lucide="bell" id="notifBellIcon" class="h-5 w-5" aria-hidden="true"></i>
                <span id="notifBadge" data-count="{{ $unreadNotifCount }}" class="{{ $unreadNotifCount > 0 ? '' : 'hidden' }} absolute right-1.5 top-1.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-danger px-1 text-[10px] font-bold text-white ring-2 ring-paper">
                    <span id="notifBadgeCount" class="num">{{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}</span>
                </span>
            </button>

            <div id="notifMenu" class="invisible pointer-events-none fixed inset-x-3 top-[4.25rem] z-50 origin-top-right -translate-y-2 scale-95 overflow-hidden rounded-xl border border-line bg-sheet opacity-0 shadow-xl shadow-black/10 transition duration-150 ease-out sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-[380px]">
                <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-ink">Notifikasi</h2>
                        <span id="notifStatusBadge" class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $unreadNotifCount > 0 ? 'bg-school-tint text-school' : 'bg-sheet-muted text-ink-3' }}">
                            {{ $unreadNotifCount > 0 ? $unreadNotifCount . ' Baru' : 'Semua Dibaca' }}
                        </span>
                    </div>
                    <button type="button" id="btnMarkAllNotifRead" class="ui-btn ui-btn-ghost ui-btn-sm {{ $unreadNotifCount === 0 ? 'opacity-40 pointer-events-none' : '' }}" @if($unreadNotifCount === 0) disabled @endif>
                        <span>Tandai dibaca</span>
                    </button>
                </div>

                <div id="notifListContainer" class="max-h-[360px] divide-y divide-line overflow-y-auto overscroll-contain">
                    @forelse ($userNotifications as $notif)
                        @php
                            $isUnread = $notif->unread();
                            $notifData = $notif->data ?? [];
                            $title = $notifData['title'] ?? 'Pemberitahuan';
                            $message = $notifData['message'] ?? '';
                            $url = $notifData['url'] ?? null;
                        @endphp
                        <div class="notif-item relative cursor-pointer px-4 py-3 transition-colors hover:bg-sheet-muted {{ $isUnread ? 'bg-school-tint/40' : '' }}"
                             data-notif-id="{{ $notif->id }}"
                             data-url="{{ $url ?? '' }}"
                             data-read="{{ $isUnread ? 'false' : 'true' }}"
                             role="button" tabindex="0">
                            <div class="flex items-start gap-2.5">
                                <span class="notif-item-dot mt-1.5 h-2 w-2 shrink-0 rounded-full bg-school {{ $isUnread ? '' : 'invisible' }}" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $title }}</p>
                                    @if (!empty($message))
                                        <p class="mt-0.5 line-clamp-2 text-[13px] leading-relaxed text-ink-2">{{ $message }}</p>
                                    @endif
                                    <p class="mt-1 text-xs text-ink-3">{{ $notif->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div id="notifEmptyState" class="px-4 py-10 text-center">
                            <p class="text-sm font-semibold text-ink">Belum ada notifikasi</p>
                            <p class="mx-auto mt-1 max-w-[260px] text-[13px] text-ink-3">Kabar tentang sesi dan paket soal akan muncul di sini.</p>
                        </div>
                    @endforelse
                </div>

                <div id="notifAllReadNotice" class="{{ ($unreadNotifCount === 0 && $userNotifications->isNotEmpty()) ? '' : 'hidden' }} border-t border-line px-4 py-2.5 text-center text-xs text-ink-3">
                    Semua notifikasi sudah dibaca.
                </div>
            </div>
        </div>

        <!-- Profil -->
        <div class="relative z-50" id="profileDropdownContainer">
            <button id="profileDropdownBtn" type="button" aria-expanded="false" aria-controls="profileDropdownMenu" aria-label="Menu akun" class="ui-btn ui-btn-ghost gap-2 px-1.5 sm:px-2">
                <img src="{{ $currentUser?->avatar_url ?? ('https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=0F6B4F&color=ffffff&bold=true') }}" alt="" class="h-8 w-8 rounded-full object-cover">
                <span class="hidden max-w-[140px] truncate text-sm font-semibold text-ink sm:inline">{{ $userName }}</span>
                <span class="dropdown-chevron profile-chevron hidden text-ink-3 sm:inline-flex" id="profileDropdownChevron">
                    <i data-lucide="chevron-down" class="h-4 w-4" aria-hidden="true"></i>
                </span>
            </button>

            <div id="profileDropdownMenu" class="invisible pointer-events-none absolute right-0 z-50 mt-2 w-64 origin-top-right scale-95 rounded-xl border border-line bg-sheet p-1.5 opacity-0 shadow-xl shadow-black/10 transition duration-150 ease-out">
                <div class="border-b border-line px-3 py-2.5">
                    <p class="truncate text-sm font-semibold text-ink">{{ $userName }}</p>
                    <p class="mt-0.5 truncate text-xs text-ink-3">{{ $userEmail }}</p>
                    <p class="mt-0.5 text-xs text-ink-3">{{ $roleLabel }}</p>
                </div>
                <div class="pt-1.5">
                    <a href="{{ route('settings.index') }}" class="ui-menu-item">Pengaturan akun</a>
                    <form action="{{ route('logout') }}" method="POST" data-logout-form>
                        @csrf
                        <button type="submit" class="ui-menu-item is-danger"><span>Keluar akun</span></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
