<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lobi Proyektor: PIN {{ $session->room_code }} - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    @include('partials.prevent-back-cache')
    @include('partials.design-system')
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
    @include('partials.tailwind-theme')

    <style>
        .pop-in { animation: popIn .35s cubic-bezier(.34, 1.56, .64, 1) both; }
        @keyframes popIn { from { transform: scale(.7); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        .fade-out { transition: opacity .25s ease-out, transform .25s ease-out; opacity: 0 !important; transform: scale(.85) !important; }

        .lobby-view-btn { min-height: 36px; padding: 0 .75rem; border-radius: 8px; font-size: .8125rem; font-weight: 600; color: rgb(var(--c-ink-3)); white-space: nowrap; }
        .lobby-view-btn:hover { color: rgb(var(--c-ink)); }
        .lobby-view-btn[aria-pressed="true"] { background: rgb(var(--c-sheet)); color: rgb(var(--c-ink)); box-shadow: 0 1px 2px rgb(var(--c-shadow) / .15); }
        .lobby-choice[aria-pressed="true"] { border-color: rgb(var(--c-green)); background: rgb(var(--c-green-tint)); color: rgb(var(--c-ink)); }

        /* Teks berwarna terang dari template JS: gelapkan saat tema terang agar tetap terbaca */
        html:not(.dark) .qm-lobby :is(.text-emerald-300, .text-emerald-400) { color: rgb(4 120 87); }
        html:not(.dark) .qm-lobby :is(.text-rose-300, .text-rose-400) { color: rgb(190 18 60); }
        html:not(.dark) .qm-lobby :is(.text-sky-300, .text-sky-400, .text-blue-300, .text-blue-400) { color: rgb(3 105 161); }
        html:not(.dark) .qm-lobby :is(.text-amber-300, .text-amber-400) { color: rgb(180 83 9); }
        html:not(.dark) .qm-lobby :is(.text-orange-300, .text-orange-400) { color: rgb(194 65 12); }
        html:not(.dark) .qm-lobby :is(.text-purple-300, .text-purple-400, .text-indigo-300, .text-indigo-400) { color: rgb(109 40 217); }
        html:not(.dark) .qm-lobby :is(.text-teal-300, .text-teal-400, .text-cyan-300, .text-cyan-400) { color: rgb(15 118 110); }
        html:not(.dark) .qm-lobby :is(.text-pink-300, .text-pink-400) { color: rgb(190 24 93); }

        @media (hover: none) { .btnKickParticipant { opacity: 1 !important; } }
    </style>
</head>
<body class="qm-lobby flex min-h-screen flex-col bg-paper font-sans text-ink antialiased">
    @php
        $rawPin = (string) $session->room_code;
        $displayPin = strlen($rawPin) === 6 ? substr($rawPin, 0, 3) . ' ' . substr($rawPin, 3) : $rawPin;
        $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=8&data=' . urlencode($joinUrl);
        // Setelah kuis dimulai, pengaturan lobi dikunci (server juga menolak perubahan, HTTP 423).
        $lobbyLocked = in_array($session->status, ['playing', 'finished'], true);
        $lockedCtrlClass = 'opacity-50 cursor-not-allowed';
        $isPlaying = $session->status === 'playing';
    @endphp

    <!-- Kepala -->
    <header class="sticky top-0 z-30 border-b border-line bg-paper/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ route('game.leave', ['room_code' => $session->room_code]) }}" onclick="event.preventDefault(); window.location.replace(this.href);" class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Kembali ke dashboard" title="Kembali ke dashboard">
                    <i data-lucide="arrow-left" class="h-5 w-5" aria-hidden="true"></i>
                </a>
                <div class="min-w-0">
                    <p class="text-[13px] text-ink-3">Lobi Layar Proyektor · {{ $session->mode === 'pvp_kelompok' ? 'Kelompok' : 'Individu' }}@if(!empty($session->class_name)) · Kelas {{ $session->class_name }}@endif</p>
                    <h1 class="truncate font-display text-lg font-bold text-ink sm:text-2xl">{{ $session->quiz_title ?? 'Kuis Interaktif SMP Islam Parung' }}</h1>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @if(($session->session_type ?? 'kuis') !== 'game')
                    @php $autoAdvance = (bool) (($session->settings ?? [])['auto_advance'] ?? true); @endphp
                    <label for="switchAutoAdvance" class="mr-1 inline-flex cursor-pointer select-none items-center gap-2.5 rounded-full border border-line bg-sheet py-1.5 pl-3 pr-1.5 text-sm font-semibold text-ink" title="Cara soal berganti di layar proyektor">
                        <span>Ganti soal: <span id="autoAdvanceLabel" class="text-school">{{ $autoAdvance ? 'Otomatis' : 'Manual' }}</span></span>
                        <span class="relative inline-flex">
                            <input type="checkbox" id="switchAutoAdvance" role="switch" class="peer sr-only" @checked($autoAdvance) aria-describedby="autoAdvanceHint">
                            <span class="h-6 w-11 rounded-full bg-line-strong transition-colors peer-checked:bg-school peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-school"></span>
                            <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
                        </span>
                        <span id="autoAdvanceHint" class="sr-only">Otomatis: soal berikutnya muncul sendiri setelah kunci jawaban tampil. Manual: guru menekan Soal Berikutnya.</span>
                    </label>
                @endif
                <span class="mr-1 inline-flex items-center gap-2 rounded-full border border-line bg-sheet px-3 py-1.5 text-sm font-semibold text-ink">
                    <span class="relative flex h-2 w-2" aria-hidden="true">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-school opacity-60"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-school"></span>
                    </span>
                    <span id="studentCountBadge" class="num">{{ $participants->count() }} Siswa Bergabung</span>
                </span>
                <button type="button" data-theme-toggle class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Ganti tema">
                    <i data-lucide="moon" class="qm-theme-moon h-5 w-5" aria-hidden="true"></i>
                    <i data-lucide="sun" class="qm-theme-sun h-5 w-5" aria-hidden="true"></i>
                </button>
                <button type="button" id="btnFullscreen" class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Layar penuh" title="Layar penuh (F11)">
                    <i data-lucide="maximize" class="h-5 w-5" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-7xl flex-1 space-y-5 px-4 py-5 sm:px-6 sm:py-6">
        <p id="lobbyGameLockBanner" class="{{ $lobbyLocked ? '' : 'hidden' }} rounded-lg border border-l-4 border-line border-l-danger bg-danger-tint px-3.5 py-2.5 text-sm text-ink" role="status">
                Kuis sedang berjalan. Ruangan terkunci untuk siswa baru dan pengaturan kelompok/arena tidak bisa diubah. Siswa yang terputus tetap bisa masuk kembali.
            </p>

        <!-- Cara bergabung: PIN & QR -->
        <section class="ui-card p-5 sm:p-7" aria-label="Cara bergabung">
            <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-8">
                    <p class="text-base text-ink-2 sm:text-lg">Buka <span class="font-bold text-ink">{{ request()->getHttpHost() }}/join</span> di HP, lalu masukkan PIN:</p>
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                        <span id="lobbyPinDisplay" class="num font-display cursor-pointer select-all text-6xl font-extrabold tracking-[0.12em] text-school sm:text-7xl lg:text-8xl" title="Klik untuk salin PIN">{{ $displayPin }}</span>
                        <button type="button" id="btnCopyPin" class="ui-btn ui-btn-secondary ui-btn-sm">
                            <span id="copyPinText">Salin PIN</span>
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button type="button" id="btnCopyJoinLink" class="ui-btn ui-btn-secondary">
                            <span id="copyLinkBtnText">Salin link bergabung</span>
                        </button>
                        <button type="button" id="btnEnlargeQr" class="ui-btn ui-btn-ghost">Perbesar QR</button>
                    </div>
                </div>

                <div class="flex flex-col items-center gap-2 lg:col-span-4">
                    <button type="button" id="qrContainer" class="rounded-2xl bg-white p-3 shadow-[0_8px_24px_-12px_rgb(var(--c-shadow)/0.4)] ring-1 ring-line transition-transform hover:scale-[1.02]" aria-label="Perbesar kode QR" title="Klik untuk memperbesar">
                        <span class="flex h-40 w-40 items-center justify-center sm:h-48 sm:w-48">
                            <img src="{{ $qrApiUrl }}" alt="Kode QR untuk bergabung" id="qrCodeImage" class="h-full w-full object-contain"
                                 onerror="this.style.display='none'; document.getElementById('qrcodeFallback').classList.remove('hidden');">
                            <span id="qrcodeFallback" class="hidden h-full w-full items-center justify-center [&:not(.hidden)]:flex"></span>
                        </span>
                    </button>
                    <p class="text-[13px] text-ink-3">Atau scan dengan kamera HP</p>
                </div>
            </div>
        </section>

        <!-- Papan siswa -->
        <section class="ui-card p-4 sm:p-6" aria-labelledby="lobbyStudentsTitle">
            <div class="flex flex-col gap-3 border-b border-line pb-4 lg:flex-row lg:items-center lg:justify-between">
                <h2 id="lobbyStudentsTitle" class="ui-section-title text-base font-bold text-ink">
                    <span class="ui-section-icon" aria-hidden="true"><i data-lucide="users"></i></span>
                    Siswa di ruangan
                    <span id="liveCountLabel" class="num ui-badge ui-badge-green">{{ $participants->count() }}</span>
                    @php
                        $initialOnline = $participants->filter(fn ($p) => \App\Services\PeekService::isOnline($session, (int) $p->id))->count();
                    @endphp
                    <span id="onlineCountLabel" class="num ui-badge gap-1.5 font-semibold" title="Murid yang halaman kuisnya sedang terbuka"><span class="h-2 w-2 rounded-full bg-school" aria-hidden="true"></span><span id="onlineCountText">{{ $initialOnline }} online</span></span>
                </h2>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div id="groupViewToggleWrapper" class="inline-flex flex-wrap gap-1 rounded-xl bg-sheet-muted p-1" role="group" aria-label="Tampilan">
                        <button type="button" id="btnViewAllGrid" class="lobby-view-btn" aria-pressed="{{ $isPlaying ? 'false' : 'true' }}">Semua siswa</button>
                        <button type="button" id="btnViewArenas" class="lobby-view-btn {{ ($session->settings['sub_rooms_enabled'] ?? false) ? '' : 'hidden' }}" aria-pressed="false">Per arena · {{ (int) ($session->settings['sub_rooms_count'] ?? 1) }}</button>
                        <button type="button" id="btnViewGroupColumns" class="lobby-view-btn hidden" aria-pressed="false">Per kelompok</button>
                        <button type="button" id="btnViewLeaderboard" class="lobby-view-btn" aria-pressed="{{ $isPlaying ? 'true' : 'false' }}">Papan Peringkat</button>
                    </div>
                    <label for="searchParticipantInput" class="sr-only">Cari nama siswa</label>
                    <input type="search" id="searchParticipantInput" placeholder="Cari nama siswa" class="ui-input sm:w-56" style="min-height:40px">
                </div>
            </div>

            <!-- Sudden death -->
            <div id="suddenDeathBanner" class="mt-4 hidden flex-col gap-3 rounded-xl border border-marker/60 bg-marker-tint p-4 sm:flex-row sm:items-center sm:justify-between [&:not(.hidden)]:flex">
                <div class="min-w-0">
                    <p class="flex flex-wrap items-center gap-2 text-sm font-bold text-ink">
                        Duel penentu
                        <span id="suddenDeathStatusBadge" class="text-[13px] font-semibold text-ink-2">Skor seri terdeteksi</span>
                    </p>
                    <p id="suddenDeathDesc" class="mt-1 text-sm text-ink-2">Peringkat teratas memiliki skor kembar. Adu finalis dalam duel 1 soal.</p>
                </div>
                <div class="flex shrink-0 gap-2">
                    <button type="button" id="btnTriggerSuddenDeath" class="ui-btn ui-btn-primary ui-btn-sm">Mulai duel</button>
                    <button type="button" id="btnCancelSuddenDeath" class="ui-btn ui-btn-secondary ui-btn-sm hidden">Batalkan</button>
                </div>
            </div>

            <!-- Kolom per sub-arena -->
            <div id="arenaColumnsContainer" class="mt-4 hidden content-start max-h-[460px] min-h-[180px] grid-cols-1 gap-4 overflow-y-auto md:grid-cols-2 lg:grid-cols-3 [&:not(.hidden)]:grid"></div>

            <!-- Kartu siswa -->
            <div id="participantGrid" class="mt-4 grid content-start max-h-[480px] min-h-[180px] grid-cols-3 gap-3 overflow-y-auto p-1 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 xl:grid-cols-10 {{ $isPlaying ? 'hidden' : '' }}">
                @forelse($participants as $stu)
                    @php
                        $rawAvatar = $stu->avatar ?? 'avatar_cowo_1';
                        $avatarFile = str_ends_with($rawAvatar, '.png') ? $rawAvatar : $rawAvatar . '.png';
                        $avatarPath = 'avatars/' . $avatarFile;
                    @endphp
                    @php
                        $stuState = $stu->finished_at ? 'done' : (\App\Services\PeekService::isOnline($session, (int) $stu->id) ? 'on' : 'off');
                    @endphp
                    <div class="participant-card pop-in group relative flex flex-col items-center rounded-xl border border-line bg-paper p-2.5 text-center transition-colors hover:border-school/50" data-id="{{ $stu->id }}" data-name="{{ strtolower($stu->student_name) }}">
                        <button type="button" class="btnKickParticipant absolute right-1.5 top-1.5 z-10 flex h-7 w-7 items-center justify-center rounded-lg border border-line bg-sheet text-ink-3 opacity-0 transition-opacity hover:border-danger hover:text-danger focus:opacity-100 group-hover:opacity-100"
                                data-id="{{ $stu->id }}" data-name="{{ $stu->student_name }}" title="Keluarkan {{ $stu->student_name }}" aria-label="Keluarkan {{ $stu->student_name }}">
                            <i data-lucide="user-x" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        </button>
                        <div class="avatar-box mb-2 flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-sheet-muted transition sm:h-20 sm:w-20 {{ $stuState === 'on' ? '' : 'opacity-50 grayscale' }}">
                            @if(file_exists(public_path($avatarPath)))
                                <img src="{{ asset($avatarPath) }}" alt="" class="h-full w-full object-cover">
                            @else
                                <img src="{{ asset('avatars/avatar_cowo_1.png') }}" alt="" class="h-full w-full object-cover">
                            @endif
                        </div>
                        <span class="block w-full truncate text-sm font-bold text-ink" title="{{ $stu->student_name }}">{{ $stu->student_name }}</span>
                        <span class="presence-slot mt-0.5 inline-flex items-center gap-1 text-[11px] font-semibold {{ $stuState === 'on' ? 'text-school' : 'text-ink-3' }}" data-state="{{ $stuState }}"><span class="h-1.5 w-1.5 rounded-full {{ $stuState === 'on' ? 'bg-school' : 'bg-ink-3' }}" aria-hidden="true"></span>{{ $stuState === 'on' ? 'Online' : ($stuState === 'done' ? 'Selesai' : 'Offline') }}</span>
                        <div class="mt-0.5 flex flex-wrap items-center justify-center gap-1 text-[11px]">
                            @if(!empty($stu->score))<span class="num font-semibold text-ink-2">{{ $stu->score }} poin</span>@endif
                            <div class="team-badge-slot">@if($stu->team)<span class="font-semibold text-ink-3">Kelompok {{ $stu->team }}</span>@endif</div>
                        </div>
                    </div>
                @empty
                    <div id="emptyStateParticipants" class="col-span-full py-12 text-center">
                        <div class="mx-auto h-8 w-8 animate-spin rounded-full border-[3px] border-line border-t-school" aria-hidden="true"></div>
                        <p class="mt-3 text-sm font-semibold text-ink">Menunggu siswa pertama…</p>
                        <p class="mt-1 text-sm text-ink-3">Siswa bergabung lewat {{ request()->getHttpHost() }}/join atau scan QR di atas.</p>
                    </div>
                @endforelse
            </div>

            <!-- Kolom per kelompok -->
            <div id="groupColumnsGrid" class="mt-4 hidden content-start max-h-[480px] min-h-[180px] grid-cols-1 gap-4 overflow-y-auto sm:grid-cols-2 lg:grid-cols-4 [&:not(.hidden)]:grid"></div>

            <!-- Papan peringkat -->
            <div id="lobbyLeaderboardView" class="{{ $isPlaying ? '' : 'hidden' }} mt-4 space-y-4">
                <p class="text-[13px] text-ink-3">Peringkat berdasarkan <strong class="font-semibold text-ink-2">nilai (jawaban benar ÷ seluruh soal × 100)</strong>. Bila nilai sama, yang lebih cepat di atas.</p>
                @if($session->mode === 'pvp_kelompok')
                    <div id="lobbyLbFilter" class="flex flex-wrap gap-1.5" role="group" aria-label="Tampilkan peringkat"></div>
                @endif
                <div class="mx-auto grid max-w-3xl grid-cols-3 items-end gap-3" id="lobbyLbPodium">
                    @foreach([[2, 'Peringkat 2', 'tone-slate', 'pb-4'], [1, 'Juara 1', 'tone-amber', 'pb-7'], [3, 'Peringkat 3', 'tone-amber', 'pb-3']] as [$pos, $posLabel, $posTone, $posPad])
                        <div class="flex flex-col items-center rounded-xl border {{ $pos === 1 ? 'border-marker bg-marker-tint' : 'border-line bg-paper' }} px-2 pt-4 text-center {{ $posPad }}">
                            <span class="ui-stat-icon {{ $posTone }} num !h-9 !w-9 !rounded-full text-sm font-extrabold {{ $pos === 1 ? '!bg-marker !text-[#1c2940]' : '' }}">{{ $pos }}</span>
                            <span class="mt-1.5 text-[12px] font-semibold text-ink-3">{{ $posLabel }}</span>
                            <span class="mt-0.5 w-full truncate text-sm font-bold text-ink {{ $pos === 1 ? 'sm:text-base' : '' }}" id="lobbyPodium{{ $pos }}Name">-</span>
                            <span class="num text-sm font-extrabold {{ $pos === 1 ? 'text-ink sm:text-lg' : 'text-ink-2' }}" id="lobbyPodium{{ $pos }}Score">Nilai 0</span>
                        </div>
                    @endforeach
                </div>

                <div class="relative overflow-x-auto rounded-xl border border-line">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line bg-sheet-muted/60 text-[13px] text-ink-3">
                            <tr>
                                <th scope="col" class="w-16 px-4 py-2.5 text-center font-medium">#</th>
                                <th scope="col" class="px-4 py-2.5 font-medium" id="lobbyLbColName">Nama</th>
                                <th scope="col" class="hidden w-32 px-4 py-2.5 text-center font-medium sm:table-cell" id="lobbyLbColGroup">Arena / Tim</th>
                                <th scope="col" class="hidden w-28 px-4 py-2.5 text-center font-medium sm:table-cell" id="lobbyLbColTime">Waktu</th>
                                <th scope="col" class="w-32 px-4 py-2.5 text-right font-medium">Nilai</th>
                            </tr>
                        </thead>
                        <tbody id="lobbyLbTableBody" class="divide-y divide-line">
                            <tr><td colspan="5" class="py-6 text-center text-ink-3">Memuat peringkat…</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <!-- Kendali host -->
    <div class="sticky bottom-0 z-30 border-t border-line bg-paper/95 backdrop-blur">
        <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6">


            <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
                <div class="flex items-center gap-1.5">
                    <button type="button" id="btnToggleLock" @if($lobbyLocked) disabled aria-disabled="true" title="Ruangan dikunci otomatis karena kuis sudah dimulai" @else title="Kunci / buka ruangan" @endif class="ui-btn ui-btn-secondary ui-btn-icon {{ $lobbyLocked ? $lockedCtrlClass : '' }}">
                        <span id="lockIconWrapper"><i data-lucide="{{ ($session->is_locked || $lobbyLocked) ? 'lock' : 'lock-open' }}" id="lockIcon" class="h-5 w-5 {{ ($session->is_locked || $lobbyLocked) ? 'text-danger' : 'text-school' }}" aria-hidden="true"></i></span>
                        <span id="lockText" class="sr-only">{{ $lobbyLocked ? 'Terkunci · Kuis Berjalan' : ($session->is_locked ? 'Ruangan Dikunci' : 'Ruangan Terbuka') }}</span>
                    </button>
                    <button type="button" id="btnToggleMusic" class="ui-btn ui-btn-secondary ui-btn-icon" title="Musik lobi">
                        <span id="musicIconWrapper"><i data-lucide="volume-x" id="musicIcon" class="h-5 w-5 text-ink-3" aria-hidden="true"></i></span>
                        <span id="musicText" class="sr-only">Musik Mati</span>
                    </button>

                    <details class="ui-menu">
                        <summary class="ui-btn ui-btn-secondary">Lainnya</summary>
                        <div class="ui-menu-panel up !left-0 !right-auto w-64" style="transform-origin: bottom left">
                            @if(!$isPlaying)
                                <a href="{{ route('game.play', ['room_code' => $session->room_code]) }}" class="ui-menu-item">Pratinjau layar host</a>
                            @endif
                            @if($session->mode === 'pvp_kelompok')
                                <button type="button" id="btnOpenGroupModal" @if($lobbyLocked) disabled aria-disabled="true" title="Kelompok tidak dapat diubah setelah kuis dimulai" @endif class="ui-menu-item flex w-full items-center justify-between gap-2 {{ $lobbyLocked ? $lockedCtrlClass : '' }}">
                                    <span id="groupBtnLabel">Atur kelompok</span>
                                    <span id="groupBtnBadge" class="hidden text-[12px] text-ink-3">4 Tim</span>
                                </button>
                            @endif
                        </div>
                    </details>
                </div>

                <div class="flex w-full flex-col-reverse gap-2 sm:w-auto sm:flex-row sm:items-center">
                <form action="{{ route('session.close', ['room_code' => $session->room_code]) }}" method="POST" onsubmit="return confirm('Tutup sesi ini? Siswa tidak bisa melanjutkan kuis dan sesi berakhir.');" class="w-full sm:w-auto">
                    @csrf
                    <button type="submit" id="btnCloseSession" class="ui-btn ui-btn-secondary w-full px-5 text-danger sm:w-auto" style="min-height:50px">
                        <i data-lucide="power" class="h-4 w-4" aria-hidden="true"></i>Tutup sesi
                    </button>
                </form>
                @if($isPlaying)
                    <a href="{{ route('game.play', ['room_code' => $session->room_code]) }}" id="btnStartGame" class="ui-btn ui-btn-primary w-full px-6 text-base sm:w-auto" style="min-height:50px">Masuk ke Game (Host)</a>
                @else
                    <form action="{{ route('session.start', ['room_code' => $session->room_code]) }}" method="POST" id="formStartQuiz" class="w-full sm:w-auto">
                        @csrf
                        <button type="submit" id="btnStartGame" class="ui-btn ui-btn-primary w-full px-6 text-base sm:w-auto sm:px-8" style="min-height:50px">Mulai kuis</button>
                    </form>
                @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: QR besar -->
    <div id="modalQrEnlarged" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="qrModalTitle">
        <div class="relative w-full max-w-md rounded-2xl border border-line bg-sheet p-6 text-center shadow-2xl sm:p-8">
            <button type="button" id="btnCloseQrModal" class="ui-btn ui-btn-ghost ui-btn-icon absolute right-3 top-3" aria-label="Tutup">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
            <h3 id="qrModalTitle" class="text-lg font-bold text-ink">Scan untuk bergabung</h3>
            <div class="mx-auto mt-5 flex h-64 w-64 items-center justify-center rounded-2xl bg-white p-4 sm:h-72 sm:w-72">
                <img src="{{ $qrApiUrl }}" alt="Kode QR untuk bergabung" class="h-full w-full object-contain">
            </div>
            <p class="num mt-5 text-3xl font-extrabold tracking-[0.12em] text-school">{{ $displayPin }}</p>
            <p class="mt-1 text-sm text-ink-3">Arahkan kamera HP ke kode QR.</p>
        </div>
    </div>

    <!-- Modal: keluarkan siswa -->
    <div id="modalConfirmKick" class="fixed inset-0 z-50 hidden items-end justify-center bg-black/60 sm:items-center sm:p-4 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="kickModalTitle">
        <div class="w-full max-w-sm rounded-t-2xl border border-line bg-sheet p-6 shadow-2xl sm:rounded-2xl">
            <h3 id="kickModalTitle" class="text-lg font-bold text-ink">Keluarkan siswa?</h3>
            <p class="mt-2 text-sm text-ink-2"><span id="kickTargetName" class="font-semibold text-ink"></span> akan dikeluarkan dan diminta bergabung lagi dengan nama yang pantas.</p>
            <div class="mt-5 grid grid-cols-2 gap-2">
                <button type="button" id="btnCancelKick" class="ui-btn ui-btn-secondary">Batal</button>
                <button type="button" id="btnExecuteKick" class="ui-btn ui-btn-danger">Keluarkan</button>
            </div>
        </div>
    </div>

    @if($session->mode === 'pvp_kelompok')
    <!-- Modal: atur kelompok -->
    <div id="modalGroupDivision" class="fixed inset-0 z-50 hidden items-end justify-center bg-black/60 sm:items-center sm:p-4 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="groupModalTitle">
        <div class="relative max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-2xl border border-line bg-sheet p-5 shadow-2xl sm:rounded-2xl sm:p-7">
            <button type="button" id="btnCloseGroupModal" class="ui-btn ui-btn-ghost ui-btn-icon absolute right-3 top-3" aria-label="Tutup">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
            <h3 id="groupModalTitle" class="pr-10 text-lg font-bold text-ink">Atur kelompok</h3>
            <p class="mt-1 text-sm text-ink-3"><span id="groupModalStudentCount">{{ $participants->count() }} Siswa Terhubung</span></p>

            <p class="ui-label mt-5">Jumlah kelompok</p>
            <div class="grid grid-cols-5 gap-2" id="groupCountButtonsContainer">
                @foreach([2, 3, 4, 5, 6] as $numG)
                    <button type="button" class="btnSelectGroupCount lobby-choice num min-h-[48px] rounded-xl border border-line text-base font-bold text-ink-2 hover:border-line-strong" data-count="{{ $numG }}" aria-pressed="{{ $numG === 4 ? 'true' : 'false' }}">{{ $numG }}</button>
                @endforeach
            </div>
            <p id="fairCalculationSummary" class="mt-3 rounded-lg bg-sheet-muted px-3.5 py-2.5 text-sm text-ink-2">Menghitung pembagian…</p>

            <p class="ui-label mt-5">Cara membagi</p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <button type="button" id="btnActionRandomGroups" class="ui-lift rounded-xl border border-line bg-paper p-4 text-left hover:border-school">
                    <span class="block text-sm font-bold text-ink">Acak otomatis</span>
                    <span class="mt-1 block text-[13px] text-ink-2">Sistem membagi semua siswa secara merata.</span>
                </button>
                <button type="button" id="btnActionEnableChoice" class="ui-lift rounded-xl border border-line bg-paper p-4 text-left hover:border-school">
                    <span class="block text-sm font-bold text-ink">Siswa memilih sendiri</span>
                    <span class="mt-1 block text-[13px] text-ink-2">Siswa memilih di HP; kelompok penuh otomatis terkunci.</span>
                </button>
            </div>

            <div class="mt-5 flex items-center justify-between border-t border-line pt-4">
                <button type="button" id="btnResetGroups" class="ui-btn ui-btn-ghost ui-btn-sm text-danger">Hapus pembagian</button>
                <button type="button" id="btnCancelGroupModal" class="ui-btn ui-btn-secondary ui-btn-sm">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Modal: pindah kelompok -->
    <div id="modalMoveParticipant" class="fixed inset-0 z-50 hidden items-end justify-center bg-black/60 sm:items-center sm:p-4 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="moveModalTitle">
        <div class="relative w-full max-w-sm rounded-t-2xl border border-line bg-sheet p-5 shadow-2xl sm:rounded-2xl sm:p-6">
            <button type="button" id="btnCloseMoveModal" class="ui-btn ui-btn-ghost ui-btn-icon absolute right-3 top-3" aria-label="Tutup">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
            <h3 id="moveModalTitle" class="pr-10 text-lg font-bold text-ink">Pindah kelompok</h3>
            <p class="mt-1 text-sm text-ink-2">Pindahkan <strong id="moveTargetName" class="text-ink"></strong> ke:</p>
            <div class="mt-4 grid grid-cols-2 gap-2" id="moveGroupOptionsGrid"></div>
        </div>
    </div>
    @endif

    <div id="toastContainer" class="pointer-events-none fixed inset-x-4 bottom-24 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-5 sm:top-20 sm:bottom-auto sm:items-end"></div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Helper Anti-XSS: sanitasi string sebelum disisipkan ke DOM innerHTML
            const escapeHtml = str => String(str || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            if (typeof lucide !== 'undefined') lucide.createIcons();

            // Variabel Data Sesi
            const roomCode = "{{ $session->room_code }}";
            const joinUrl = "{{ $joinUrl }}";
            const rawPin = "{{ $session->room_code }}";
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            // Pengaturan kelompok hanya ada di sesi mode kelompok.
            const IS_KELOMPOK_SESSION = {{ $session->mode === 'pvp_kelompok' ? 'true' : 'false' }};

            // Status kunci pengaturan lobi (true setelah kuis dimulai). Disinkronkan lewat polling peserta.
            let lobbyGameLocked = {{ in_array($session->status, ['playing', 'finished'], true) ? 'true' : 'false' }};
            const LOBBY_LOCKED_MSG = 'Kuis sudah dimulai. Pengaturan lobi dikunci dan tidak dapat diubah lagi.';

            function applyLobbyGameLock(locked) {
                lobbyGameLocked = Boolean(locked);
                const banner = document.getElementById('lobbyGameLockBanner');
                if (banner) banner.classList.toggle('hidden', !lobbyGameLocked);

                ['btnToggleLock', 'btnOpenGroupModal'].forEach(id => {
                    const el = document.getElementById(id);
                    if (!el) return;
                    el.disabled = lobbyGameLocked;
                    el.setAttribute('aria-disabled', lobbyGameLocked ? 'true' : 'false');
                    ['opacity-50', 'cursor-not-allowed'].forEach(c => el.classList.toggle(c, lobbyGameLocked));
                });

                if (lobbyGameLocked) {
                    const lockTextEl = document.getElementById('lockText');
                    const lockIconWrap = document.getElementById('lockIconWrapper');
                    if (lockTextEl) lockTextEl.textContent = 'Terkunci · Kuis Berjalan';
                    if (lockIconWrap && !lockIconWrap.dataset.gameLocked) {
                        lockIconWrap.dataset.gameLocked = '1';
                        lockIconWrap.innerHTML = '<i data-lucide="lock" id="lockIcon" class="h-5 w-5 text-danger" aria-hidden="true"></i>';
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    }
                    // Tutup modal pengaturan yang mungkin sedang terbuka
                    ['modalGroupDivision', 'modalMoveParticipant'].forEach(id => {
                        document.getElementById(id)?.classList.add('hidden');
                    });
                }
            }

            /** Tolak aksi pengaturan bila kuis sudah berjalan. Mengembalikan true jika diblokir. */
            function blockIfLobbyLocked() {
                if (!lobbyGameLocked) return false;
                if (typeof showToast === 'function') showToast(LOBBY_LOCKED_MSG, 'error');
                return true;
            }
            const participantsUrl = "{{ route('session.participants', ['room_code' => $session->room_code]) }}";
            const kickUrl = "{{ route('session.participants.kick', ['room_code' => $session->room_code]) }}";
            const toggleLockUrl = "{{ route('session.toggle_lock', ['room_code' => $session->room_code]) }}";
            const randomGroupsUrl = "{{ route('session.groups.random', ['room_code' => $session->room_code]) }}";
            const enableChoiceUrl = "{{ route('session.groups.enable_choice', ['room_code' => $session->room_code]) }}";
            const moveParticipantUrl = "{{ route('session.groups.move_participant', ['room_code' => $session->room_code]) }}";
            const resetGroupsUrl = "{{ route('session.groups.reset', ['room_code' => $session->room_code]) }}";
            const triggerSuddenDeathUrl = "{{ route('session.sudden_death.trigger', ['room_code' => $session->room_code]) }}";
            const cancelSuddenDeathUrl = "{{ route('session.sudden_death.cancel', ['room_code' => $session->room_code]) }}";

            // Elemen DOM
            const participantGrid = document.getElementById('participantGrid');
            const groupColumnsGrid = document.getElementById('groupColumnsGrid');
            const arenaColumnsContainer = document.getElementById('arenaColumnsContainer');
            const lobbyLeaderboardView = document.getElementById('lobbyLeaderboardView');
            const groupViewToggleWrapper = document.getElementById('groupViewToggleWrapper');
            const btnViewAllGrid = document.getElementById('btnViewAllGrid');
            const btnViewArenas = document.getElementById('btnViewArenas');
            const btnViewGroupColumns = document.getElementById('btnViewGroupColumns');
            const btnViewLeaderboard = document.getElementById('btnViewLeaderboard');
            const suddenDeathBanner = document.getElementById('suddenDeathBanner');
            const btnTriggerSuddenDeath = document.getElementById('btnTriggerSuddenDeath');
            const btnCancelSuddenDeath = document.getElementById('btnCancelSuddenDeath');
            const suddenDeathStatusBadge = document.getElementById('suddenDeathStatusBadge');
            const suddenDeathDesc = document.getElementById('suddenDeathDesc');
            const studentCountBadge = document.getElementById('studentCountBadge');
            const liveCountLabel = document.getElementById('liveCountLabel');
            const searchInput = document.getElementById('searchParticipantInput');

            // Sub-arena selalu otomatis (8 murid/arena; game kelompok: 2 kelompok utuh/arena), tidak diatur guru.
            let subRoomsCount = @json((int) ($session->settings['sub_rooms_count'] ?? 1));

            let studentCount = {{ $participants->count() }};
            let pendingKickId = null;
            let pendingKickName = '';

            // Group & Sub-Rooms State
            let currentGroupDivision = @json($session->settings['group_division'] ?? null);
            let selectedGroupCount = currentGroupDivision ? (currentGroupDivision.group_count || 4) : 4;
            let currentViewMode = "{{ $session->status }}" === 'playing' ? 'leaderboard' : 'all';
            let moveTargetParticipantId = null;
            let cachedParticipants = [];
            let cachedTeamGrades = [];
            let isTeamQuizSession = false;
            // Filter papan peringkat sesi kelompok: 'teams' (peringkat kelompok), 'all' (semua siswa), atau nomor kelompok.
            let lbFilter = IS_KELOMPOK_SESSION ? 'teams' : 'all';
            let cachedArenas = {};
            let subRoomsEnabled = @json((bool) ($session->settings['sub_rooms_enabled'] ?? false));

            // Setup QRCode.js Fallback
            if (typeof QRCode !== 'undefined' && document.getElementById('qrcodeFallback')) {
                new QRCode(document.getElementById('qrcodeFallback'), {
                    text: joinUrl,
                    width: 200,
                    height: 200,
                    colorDark : "#020617",
                    colorLight : "#ffffff",
                    correctLevel : QRCode.CorrectLevel.M
                });
            }

            // Toast Notifier Helper
            function showToast(message, type = 'info') {
                const toastContainer = document.getElementById('toastContainer');
                if (!toastContainer) return;

                const toast = document.createElement('div');
                const accent = type === 'success' ? 'border-l-school' : type === 'error' ? 'border-l-danger' : 'border-l-line-strong';
                toast.className = `pop-in pointer-events-auto w-full max-w-sm rounded-lg border border-l-4 border-line ${accent} bg-sheet px-4 py-3 text-sm text-ink shadow-lg`;
                toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
                toast.textContent = String(message ?? '');
                toastContainer.appendChild(toast);

                setTimeout(() => {
                    toast.classList.add('fade-out');
                    setTimeout(() => toast.remove(), 350);
                }, 3000);
            }

            // Universal Clipboard Copy (Kompatibel HTTP Laragon & HTTPS)
            async function copyToClipboard(text) {
                if (navigator.clipboard && window.isSecureContext) {
                    try {
                        await navigator.clipboard.writeText(text);
                        return true;
                    } catch (e) {
                        // Lanjut ke fallback
                    }
                }

                try {
                    const textArea = document.createElement('textarea');
                    textArea.value = text;
                    textArea.style.position = 'fixed';
                    textArea.style.top = '-9999px';
                    textArea.style.left = '-9999px';
                    textArea.setAttribute('readonly', '');
                    document.body.appendChild(textArea);
                    textArea.focus();
                    textArea.select();
                    const successful = document.execCommand('copy');
                    document.body.removeChild(textArea);
                    if (successful) return true;
                } catch (err) {
                    console.error('execCommand copy error:', err);
                }

                // Fallback terakhir prompt
                try {
                    window.prompt('Salin teks berikut (Ctrl+C / Cmd+C lalu Enter):', text);
                    return true;
                } catch (e) {
                    return false;
                }
            }

            // 1. SALIN LINK BERGABUNG (Permintaan Spesifik User)
            const btnCopyJoinLink = document.getElementById('btnCopyJoinLink');
            const copyLinkBtnText = document.getElementById('copyLinkBtnText');

            btnCopyJoinLink?.addEventListener('click', async () => {
                const ok = await copyToClipboard(joinUrl);
                if (ok) {
                    copyLinkBtnText.textContent = 'Link tersalin';
                    showToast('Link bergabung disalin. Bagikan ke grup kelas.', 'success');
                    setTimeout(() => { copyLinkBtnText.textContent = 'Salin link bergabung'; }, 2500);
                } else {
                    showToast('Gagal menyalin link kuis.', 'error');
                }
            });

            // 2. SALIN KODE PIN (Tombol & Klik Angka PIN Langsung)
            const btnCopyPin = document.getElementById('btnCopyPin');
            const copyPinText = document.getElementById('copyPinText');
            const lobbyPinDisplay = document.getElementById('lobbyPinDisplay');

            async function handleCopyPin() {
                const ok = await copyToClipboard(rawPin);
                if (ok) {
                    if (copyPinText) copyPinText.textContent = 'Tersalin';
                    showToast(`PIN ${rawPin} disalin.`, 'success');
                    setTimeout(() => {
                        if (copyPinText) copyPinText.textContent = 'Salin PIN';
                    }, 2000);
                } else {
                    showToast('Gagal menyalin PIN', 'error');
                }
            }

            btnCopyPin?.addEventListener('click', handleCopyPin);
            lobbyPinDisplay?.addEventListener('click', handleCopyPin);

            // 2. MODAL PERBESAR QR CODE
            const modalQrEnlarged = document.getElementById('modalQrEnlarged');
            const btnEnlargeQr = document.getElementById('btnEnlargeQr');
            const qrContainer = document.getElementById('qrContainer');
            const btnCloseQrModal = document.getElementById('btnCloseQrModal');

            function openQrModal() {
                modalQrEnlarged?.classList.remove('hidden');
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
            function closeQrModal() {
                modalQrEnlarged?.classList.add('hidden');
            }

            btnEnlargeQr?.addEventListener('click', openQrModal);
            qrContainer?.addEventListener('click', openQrModal);
            btnCloseQrModal?.addEventListener('click', closeQrModal);
            modalQrEnlarged?.addEventListener('click', (e) => {
                if (e.target === modalQrEnlarged) closeQrModal();
            });

            // 3. FITUR KELUARKAN PEMAIN (Permintaan Spesifik User)
            const modalConfirmKick = document.getElementById('modalConfirmKick');
            const kickTargetName = document.getElementById('kickTargetName');
            const btnCancelKick = document.getElementById('btnCancelKick');
            const btnExecuteKick = document.getElementById('btnExecuteKick');

            function attachKickEvents() {
                document.querySelectorAll('.btnKickParticipant').forEach(btn => {
                    btn.onclick = (e) => {
                        e.stopPropagation();
                        pendingKickId = btn.getAttribute('data-id');
                        pendingKickName = btn.getAttribute('data-name');
                        
                        if (kickTargetName) kickTargetName.textContent = `"${pendingKickName}"`;
                        modalConfirmKick?.classList.remove('hidden');
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    };
                });
            }

            attachKickEvents();

            btnCancelKick?.addEventListener('click', () => {
                modalConfirmKick?.classList.add('hidden');
                pendingKickId = null;
            });

            btnExecuteKick?.addEventListener('click', async () => {
                if (!pendingKickId) return;

                const targetId = pendingKickId;
                const targetName = pendingKickName;
                modalConfirmKick?.classList.add('hidden');

                try {
                    const response = await fetch(kickUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ participant_id: targetId })
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        // Animasi keluarkan kartu
                        const card = document.querySelector(`.participant-card[data-id="${targetId}"]`);
                        if (card) {
                            card.classList.add('fade-out');
                            setTimeout(() => card.remove(), 300);
                        }

                        // Update counter
                        studentCount = Math.max(0, (data.remaining_count !== undefined ? data.remaining_count : studentCount - 1));
                        updateCounterDisplay(studentCount);
                        showToast(`Pemain "${targetName}" berhasil dikeluarkan dari ruangan.`, 'success');
                    } else {
                        throw new Error(data.message || 'Gagal mengeluarkan pemain.');
                    }
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    pendingKickId = null;
                }
            });

            let onlineCount = {{ $initialOnline }};
            function updateCounterDisplay(count) {
                if (studentCountBadge) studentCountBadge.textContent = `${count} Siswa Bergabung`;
                if (liveCountLabel) liveCountLabel.textContent = `${count}`;
                const onlineText = document.getElementById('onlineCountText');
                if (onlineText) onlineText.textContent = `${Math.min(onlineCount, count)} online`;
            }

            // Status online/offline murid (heartbeat dari halaman kuis murid).
            function presenceState(p) {
                if (p.is_finished) return 'done';
                return p.online ? 'on' : 'off';
            }
            function formatLastSeen(sec) {
                if (sec === null || sec === undefined) return '';
                if (sec < 60) return `${sec} detik`;
                if (sec < 3600) return `${Math.floor(sec / 60)} menit`;
                return `${Math.floor(sec / 3600)} jam`;
            }
            function applyPresence(card, p) {
                const slot = card.querySelector('.presence-slot');
                if (!slot) return;
                const state = presenceState(p);
                const label = state === 'on' ? 'Online' : (state === 'done' ? 'Selesai' : 'Offline');
                slot.title = state === 'off' && p.last_seen_seconds != null ? `Terakhir aktif ${formatLastSeen(p.last_seen_seconds)} lalu` : '';
                if (slot.dataset.state === state) return;
                slot.dataset.state = state;
                slot.className = 'presence-slot mt-0.5 inline-flex items-center gap-1 text-[11px] font-semibold ' + (state === 'on' ? 'text-school' : 'text-ink-3');
                slot.innerHTML = `<span class="h-1.5 w-1.5 rounded-full ${state === 'on' ? 'bg-school' : 'bg-ink-3'}" aria-hidden="true"></span>${label}`;
                const box = card.querySelector('.avatar-box');
                if (box) {
                    box.classList.toggle('opacity-50', state !== 'on');
                    box.classList.toggle('grayscale', state !== 'on');
                }
            }

            // 4. FILTER PENCARIAN SISWA
            searchInput?.addEventListener('input', () => {
                const query = searchInput.value.toLowerCase().trim();
                document.querySelectorAll('.participant-card').forEach(card => {
                    const name = card.getAttribute('data-name') || '';
                    if (name.includes(query)) {
                        card.style.display = '';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });

            // 5. LIVE POLLING DATA PESERTA (Sinkronisasi Otomatis Layar Proyektor)
            async function pollParticipants() {
                try {
                    const res = await fetch(participantsUrl, { credentials: 'same-origin' });
                    if (!res.ok) return;

                    const json = await res.json();
                    if (!json.success || !Array.isArray(json.data)) return;

                    cachedParticipants = json.data;
                    cachedTeamGrades = json.team_grades || [];
                    isTeamQuizSession = !!json.is_team_quiz;
                    currentGroupDivision = json.group_division || null;
                    if (json.status !== undefined) {
                        const nowLocked = json.status === 'playing' || json.status === 'finished';
                        if (nowLocked !== lobbyGameLocked) applyLobbyGameLock(nowLocked);
                    }
                    if (json.sub_rooms_enabled !== undefined) {
                        subRoomsEnabled = Boolean(json.sub_rooms_enabled);
                    }
                    if (json.sub_rooms_count !== undefined) {
                        subRoomsCount = parseInt(json.sub_rooms_count) || 1;
                    }
                    if (json.arenas) {
                        cachedArenas = json.arenas;
                    }

                    // Tombol tampilan "Per arena" sekaligus menunjukkan hasil pembagian otomatis.
                    if (btnViewArenas) btnViewArenas.textContent = `Per arena · ${subRoomsCount || 1}`;

                    // Tampilkan / Sembunyikan Tombol Sub-Arena di view toggler
                    if (subRoomsEnabled && btnViewArenas) {
                        btnViewArenas.classList.remove('hidden');
                    } else if (btnViewArenas) {
                        btnViewArenas.classList.add('hidden');
                        if (currentViewMode === 'arenas') {
                            currentViewMode = 'all';
                        }
                    }

                    // Tampilkan / Sembunyikan Banner Sudden Death
                    if (json.sudden_death && json.sudden_death.is_active && json.sudden_death.status === 'active') {
                        suddenDeathBanner?.classList.remove('hidden');
                        if (suddenDeathStatusBadge) {
                            suddenDeathStatusBadge.textContent = 'Sedang berlangsung';
                            suddenDeathStatusBadge.className = 'ui-badge ui-badge-marker';
                        }
                        if (suddenDeathDesc) {
                            const candNames = (json.data || []).filter(p => (json.sudden_death.candidates || []).includes(p.id)).map(p => escapeHtml(p.student_name)).join(' VS ');
                            suddenDeathDesc.innerHTML = `Duel penentu 1 soal sedang berlangsung untuk finalis: <strong class="text-ink">${candNames || 'Kandidat seri'}</strong>. Siswa pertama yang menjawab benar keluar sebagai Juara Mutlak!`;
                        }
                        btnTriggerSuddenDeath?.classList.add('hidden');
                        btnCancelSuddenDeath?.classList.remove('hidden');
                    } else if (json.sudden_death && json.sudden_death.winner_id) {
                        suddenDeathBanner?.classList.remove('hidden');
                        if (suddenDeathStatusBadge) {
                            suddenDeathStatusBadge.textContent = 'Juara ditemukan';
                            suddenDeathStatusBadge.className = 'ui-badge ui-badge-green';
                        }
                        if (suddenDeathDesc) {
                            suddenDeathDesc.innerHTML = `Selamat kepada <strong class="text-school">${escapeHtml(json.sudden_death.winner_name || 'Pemenang')}</strong> yang telah memenangkan duel penentu Sudden Death!`;
                        }
                        btnTriggerSuddenDeath?.classList.add('hidden');
                        btnCancelSuddenDeath?.classList.remove('hidden');
                    } else if (json.has_top_tie) {
                        suddenDeathBanner?.classList.remove('hidden');
                        if (suddenDeathStatusBadge) {
                            suddenDeathStatusBadge.textContent = 'Skor seri terdeteksi';
                            suddenDeathStatusBadge.className = 'text-[13px] font-semibold text-ink-2';
                        }
                        if (suddenDeathDesc) {
                            suddenDeathDesc.textContent = 'Terdeteksi skor kembar di peringkat teratas. Anda dapat mengadu finalis dalam duel penentu 1 soal!';
                        }
                        btnTriggerSuddenDeath?.classList.remove('hidden');
                        btnCancelSuddenDeath?.classList.add('hidden');
                    } else {
                        suddenDeathBanner?.classList.add('hidden');
                    }

                    const currentIds = new Set(Array.from(document.querySelectorAll('.participant-card')).map(c => c.getAttribute('data-id')));
                    const incomingIds = new Set(json.data.map(p => String(p.id)));

                    // Hapus kartu yang sudah tidak ada di database (misal di-kick)
                    document.querySelectorAll('.participant-card').forEach(card => {
                        const id = card.getAttribute('data-id');
                        if (!incomingIds.has(id)) {
                            card.remove();
                        }
                    });

                    // Hapus empty state jika ada siswa
                    const emptyState = document.getElementById('emptyStateParticipants');
                    if (json.data.length > 0 && emptyState) {
                        emptyState.remove();
                    }

                    // Render atau perbarui kartu siswa
                    json.data.forEach(p => {
                        const strId = String(p.id);
                        const rawAvatar = p.avatar || 'avatar_cowo_1';
                        const fileName = rawAvatar.endsWith('.png') ? rawAvatar : (rawAvatar + '.png');
                        let avatarMarkup = `<img src="/avatars/${escapeHtml(fileName)}" alt="" class="h-full w-full object-cover" onerror="this.src='/avatars/avatar_cowo_1.png'">`;
                        if (rawAvatar.includes('char_')) {
                            avatarMarkup = `<img src="/avatars/avatar_cowo_1.png" alt="" class="h-full w-full object-cover">`;
                        }

                        // Badge kelompok dengan warna identitas
                        let teamBadge = '';
                        if (!IS_KELOMPOK_SESSION) {
                            // Sesi individu: tidak ada badge / tombol pindah kelompok.
                        } else if (p.team && groupPalette[p.team]) {
                            const pal = groupPalette[p.team];
                            teamBadge = `<button type="button" class="btnOpenMoveModal mt-1 inline-flex items-center gap-1 rounded-full border border-line bg-sheet px-2 py-0.5 text-[11px] font-semibold text-ink-2 hover:border-line-strong" data-id="${p.id}" data-name="${escapeHtml(p.student_name)}" data-team="${p.team}" title="Pindahkan kelompok"><span class="h-2 w-2 rounded-full" style="background:${pal.hex}"></span>${pal.label}</button>`;
                        } else if (p.team) {
                            teamBadge = `<button type="button" class="btnOpenMoveModal mt-1 rounded-full border border-line bg-sheet px-2 py-0.5 text-[11px] font-semibold text-ink-2" data-id="${p.id}" data-name="${escapeHtml(p.student_name)}" data-team="${p.team}">Kelompok ${p.team}</button>`;
                        }

                        let arenaBadge = '';
                        if (subRoomsEnabled && p.arena_id) {
                            arenaBadge = `<span class="font-semibold text-ink-3">Arena ${p.arena_id}</span>`;
                        }

                        if (!currentIds.has(strId)) {
                            const newCard = document.createElement('div');
                            newCard.className = 'participant-card pop-in group relative flex flex-col items-center rounded-xl border border-line bg-paper p-2.5 text-center transition-colors hover:border-school/50';
                            newCard.setAttribute('data-id', p.id);
                            newCard.setAttribute('data-name', (p.student_name || '').toLowerCase());
                            newCard.setAttribute('data-team', p.team || '');

                            const safeStudentName = escapeHtml(p.student_name || 'Murid');

                            newCard.innerHTML = `
                                <button type="button" class="btnKickParticipant absolute right-1.5 top-1.5 z-10 flex h-7 w-7 items-center justify-center rounded-lg border border-line bg-sheet text-ink-3 opacity-0 transition-opacity hover:border-danger hover:text-danger focus:opacity-100 group-hover:opacity-100"
                                    data-id="${p.id}" data-name="${safeStudentName}" title="Keluarkan ${safeStudentName}" aria-label="Keluarkan ${safeStudentName}">
                                    <i data-lucide="user-x" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                </button>
                                <div class="avatar-box mb-2 flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-sheet-muted transition sm:h-20 sm:w-20">${avatarMarkup}</div>
                                <span class="block w-full truncate text-sm font-bold text-ink" title="${safeStudentName}">${safeStudentName}</span>
                                <span class="presence-slot mt-0.5 inline-flex items-center gap-1 text-[11px] font-semibold"></span>
                                <div class="mt-0.5 flex flex-wrap items-center justify-center gap-1 text-[11px]">
                                    ${Number(p.score) > 0 ? `<span class="num font-semibold text-ink-2">${Number(p.score)} poin</span>` : ''}
                                    ${arenaBadge}
                                    <div class="team-badge-slot">${teamBadge}</div>
                                </div>
                            `;

                            participantGrid.appendChild(newCard);
                            applyPresence(newCard, p);
                        } else {
                            // Update existing card data-team and badge
                            const existingCard = document.querySelector(`.participant-card[data-id="${strId}"]`);
                            if (existingCard) {
                                applyPresence(existingCard, p);
                                existingCard.setAttribute('data-team', p.team || '');
                                const slot = existingCard.querySelector('.team-badge-slot');
                                if (slot) {
                                    slot.innerHTML = teamBadge;
                                }
                            }
                        }
                    });

                    studentCount = json.count !== undefined ? json.count : json.data.length;
                    if (json.online_count !== undefined) onlineCount = json.online_count;
                    updateCounterDisplay(studentCount);
                    attachKickEvents();
                    attachMoveEvents();

                    // Update UI Kelompok & Leaderboard
                    renderGroupUIState();
                    renderLobbyLeaderboard(cachedParticipants);

                    if (typeof lucide !== 'undefined') lucide.createIcons();

                } catch (err) {
                    console.warn("Polling peserta gagal:", err);
                }
            }

            pollParticipants();
            const pollInterval = setInterval(pollParticipants, 2500);
            window.addEventListener('beforeunload', () => clearInterval(pollInterval));

            // ==============================================================
            // 5B. GROUP MANAGEMENT UI & LOGIC
            // ==============================================================
            const groupPalette = {
                1: { name: 'Kelompok 1 (Merah)', label: 'Kelompok 1', colorName: 'Merah', color: 'rose', hex: '#f43f5e', border: 'border-rose-500/40', text: 'text-rose-400', badge: 'bg-rose-500/15 text-rose-300 border-rose-500/30' },
                2: { name: 'Kelompok 2 (Biru)', label: 'Kelompok 2', colorName: 'Biru', color: 'sky', hex: '#0ea5e9', border: 'border-sky-500/40', text: 'text-sky-400', badge: 'bg-sky-500/15 text-sky-300 border-sky-500/30' },
                3: { name: 'Kelompok 3 (Hijau)', label: 'Kelompok 3', colorName: 'Hijau', color: 'emerald', hex: '#10b981', border: 'border-emerald-500/40', text: 'text-emerald-400', badge: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' },
                4: { name: 'Kelompok 4 (Kuning)', label: 'Kelompok 4', colorName: 'Kuning', color: 'amber', hex: '#f59e0b', border: 'border-amber-500/40', text: 'text-amber-400', badge: 'bg-amber-500/15 text-amber-300 border-amber-500/30' },
                5: { name: 'Kelompok 5 (Ungu)', label: 'Kelompok 5', colorName: 'Ungu', color: 'purple', hex: '#8b5cf6', border: 'border-purple-500/40', text: 'text-purple-400', badge: 'bg-purple-500/15 text-purple-300 border-purple-500/30' },
                6: { name: 'Kelompok 6 (Oranye)', label: 'Kelompok 6', colorName: 'Oranye', color: 'orange', hex: '#f97316', border: 'border-orange-500/40', text: 'text-orange-400', badge: 'bg-orange-500/15 text-orange-300 border-orange-500/30' },
                7: { name: 'Kelompok 7 (Teal)', label: 'Kelompok 7', colorName: 'Teal', color: 'teal', hex: '#14b8a6', border: 'border-teal-500/40', text: 'text-teal-400', badge: 'bg-teal-500/15 text-teal-300 border-teal-500/30' },
                8: { name: 'Kelompok 8 (Pink)', label: 'Kelompok 8', colorName: 'Pink', color: 'pink', hex: '#ec4899', border: 'border-pink-500/40', text: 'text-pink-400', badge: 'bg-pink-500/15 text-pink-300 border-pink-500/30' },
            };

            const modalGroupDivision = document.getElementById('modalGroupDivision');
            const btnOpenGroupModal = document.getElementById('btnOpenGroupModal');
            const btnCloseGroupModal = document.getElementById('btnCloseGroupModal');
            const btnCancelGroupModal = document.getElementById('btnCancelGroupModal');
            const groupModalStudentCount = document.getElementById('groupModalStudentCount');
            const fairCalculationSummary = document.getElementById('fairCalculationSummary');
            const btnActionRandomGroups = document.getElementById('btnActionRandomGroups');
            const btnActionEnableChoice = document.getElementById('btnActionEnableChoice');
            const btnResetGroups = document.getElementById('btnResetGroups');
            const groupBtnBadge = document.getElementById('groupBtnBadge');

            const modalMoveParticipant = document.getElementById('modalMoveParticipant');
            const btnCloseMoveModal = document.getElementById('btnCloseMoveModal');
            const moveTargetName = document.getElementById('moveTargetName');
            const moveGroupOptionsGrid = document.getElementById('moveGroupOptionsGrid');

            // Kalkulator Kuota Adil di Modal
            function updateFairCalculationSummary() {
                const total = studentCount;
                const k = selectedGroupCount;
                if (groupModalStudentCount) {
                    groupModalStudentCount.textContent = `${total} Siswa Terhubung`;
                }
                if (k < 1) return;
                const base = Math.floor(total / k);
                const rem = total % k;

                let text = '';
                if (total === 0) {
                    text = `Belum ada siswa. Saat siswa masuk, mereka dibagi ke <strong>${k} kelompok</strong> secara merata.`;
                } else if (rem === 0) {
                    text = `<strong>${total} siswa</strong> dibagi <strong>${k} kelompok</strong>: masing-masing <strong>${base} siswa</strong>.`;
                } else {
                    const higherCount = rem;
                    const lowerCount = k - rem;
                    text = `<strong>${total} siswa</strong> dibagi <strong>${k} kelompok</strong>: ${higherCount} kelompok isi ${base + 1} siswa, ${lowerCount} kelompok isi ${base} siswa.`;
                }
                if (fairCalculationSummary) fairCalculationSummary.innerHTML = text;
            }

            // Buka Modal Kelompok
            btnOpenGroupModal?.addEventListener('click', () => {
                if (blockIfLobbyLocked()) return;
                modalGroupDivision?.classList.remove('hidden');
                updateFairCalculationSummary();
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });

            btnCloseGroupModal?.addEventListener('click', () => modalGroupDivision?.classList.add('hidden'));
            btnCancelGroupModal?.addEventListener('click', () => modalGroupDivision?.classList.add('hidden'));

            // Pilih Jumlah Kelompok (2, 3, 4, 5, 6)
            document.querySelectorAll('.btnSelectGroupCount').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.btnSelectGroupCount').forEach(b => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));

                    selectedGroupCount = parseInt(btn.getAttribute('data-count')) || 4;
                    updateFairCalculationSummary();
                });
            });

            // Eksekusi Aturan 1: Acak Otomatis
            btnActionRandomGroups?.addEventListener('click', async () => {
                if (studentCount === 0) {
                    showToast('Belum ada siswa yang masuk ke ruangan lobi.', 'error');
                    return;
                }

                btnActionRandomGroups.disabled = true;
                const prevHtml = btnActionRandomGroups.innerHTML;
                btnActionRandomGroups.innerHTML = '<span class="text-sm font-semibold text-ink-2">Mengacak kelompok…</span>';

                try {
                    const res = await fetch(randomGroupsUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ group_count: selectedGroupCount })
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        currentGroupDivision = json.group_division;
                        modalGroupDivision?.classList.add('hidden');
                        showToast(json.message, 'success');
                        await pollParticipants();
                    } else {
                        throw new Error(json.message || 'Gagal mengacak kelompok.');
                    }
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    btnActionRandomGroups.disabled = false;
                    btnActionRandomGroups.innerHTML = prevHtml;
                }
            });

            // Eksekusi Aturan 2: Buka Pemilihan untuk Murid
            btnActionEnableChoice?.addEventListener('click', async () => {
                btnActionEnableChoice.disabled = true;
                const prevHtml = btnActionEnableChoice.innerHTML;
                btnActionEnableChoice.innerHTML = '<span class="text-sm font-semibold text-ink-2">Membuka pilihan siswa…</span>';

                try {
                    const res = await fetch(enableChoiceUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ group_count: selectedGroupCount })
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        currentGroupDivision = json.group_division;
                        modalGroupDivision?.classList.add('hidden');
                        showToast(json.message, 'success');
                        await pollParticipants();
                    } else {
                        throw new Error(json.message || 'Gagal membuka pilihan kelompok.');
                    }
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    btnActionEnableChoice.disabled = false;
                    btnActionEnableChoice.innerHTML = prevHtml;
                }
            });

            // Reset Kelompok
            btnResetGroups?.addEventListener('click', async () => {
                if (!confirm('Apakah Anda yakin ingin mereset pembagian kelompok kembali ke mode individu?')) {
                    return;
                }

                try {
                    const res = await fetch(resetGroupsUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        currentGroupDivision = null;
                        modalGroupDivision?.classList.add('hidden');
                        showToast(json.message, 'info');
                        await pollParticipants();
                    }
                } catch (err) {
                    showToast('Gagal mereset kelompok.', 'error');
                }
            });

            // Update Status Badge & View Switcher
            function renderGroupUIState() {
                const isActive = IS_KELOMPOK_SESSION && currentGroupDivision && currentGroupDivision.is_active;
                if (isActive) {
                    groupViewToggleWrapper?.classList.remove('hidden');
                    groupViewToggleWrapper?.classList.add('inline-flex');
                    btnViewGroupColumns?.classList.remove('hidden');
                    if (groupBtnBadge) {
                        groupBtnBadge.classList.remove('hidden');
                        const modeLabel = currentGroupDivision.mode === 'random' ? 'Acak' : 'Pilihan';
                        groupBtnBadge.textContent = `${currentGroupDivision.group_count} Tim (${modeLabel})`;
                    }
                } else {
                    btnViewGroupColumns?.classList.add('hidden');
                    if (groupBtnBadge) {
                        groupBtnBadge.classList.add('hidden');
                    }
                    if (currentViewMode === 'columns') {
                        currentViewMode = 'all';
                    }
                }

                if (subRoomsEnabled && btnViewArenas) {
                    btnViewArenas.classList.remove('hidden');
                } else if (btnViewArenas) {
                    btnViewArenas.classList.add('hidden');
                    if (currentViewMode === 'arenas') {
                        currentViewMode = 'all';
                    }
                }

                [['all', btnViewAllGrid], ['arenas', btnViewArenas], ['columns', btnViewGroupColumns], ['leaderboard', btnViewLeaderboard]]
                    .forEach(([k, b]) => b?.setAttribute('aria-pressed', (k === currentViewMode || (k === 'all' && currentViewMode === 'columns' && !isActive)) ? 'true' : 'false'));

                // Sembunyikan semua tampilan terlebih dahulu
                participantGrid?.classList.add('hidden');
                groupColumnsGrid?.classList.add('hidden');
                arenaColumnsContainer?.classList.add('hidden');
                lobbyLeaderboardView?.classList.add('hidden');

                if (currentViewMode === 'leaderboard') {
                    lobbyLeaderboardView?.classList.remove('hidden');
                    renderLobbyLeaderboard(cachedParticipants);
                } else if (currentViewMode === 'arenas') {
                    arenaColumnsContainer?.classList.remove('hidden');
                    renderArenaColumns(cachedArenas);
                } else if (isActive && currentViewMode === 'columns') {
                    groupColumnsGrid?.classList.remove('hidden');
                    renderGroupColumns();
                } else {
                    participantGrid?.classList.remove('hidden');
                }
            }

            // Toggle tampilan
            const viewButtons = { all: btnViewAllGrid, arenas: btnViewArenas, columns: btnViewGroupColumns, leaderboard: btnViewLeaderboard };
            function setViewMode(mode) {
                currentViewMode = mode;
                Object.entries(viewButtons).forEach(([k, b]) => b?.setAttribute('aria-pressed', k === mode ? 'true' : 'false'));
                renderGroupUIState();
            }
            Object.entries(viewButtons).forEach(([k, b]) => b?.addEventListener('click', () => setViewMode(k)));

            // Sudden Death Button Handlers
            btnTriggerSuddenDeath?.addEventListener('click', async () => {
                if (!confirm('Mulai duel penentu Sudden Death (1 Soal) untuk pemegang skor kembar teratas?')) return;
                try {
                    const res = await fetch(triggerSuddenDeathUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    const json = await res.json();
                    if (res.ok && json.success) {
                        showToast(json.message, 'success');
                        await pollParticipants();
                    } else {
                        showToast(json.message || 'Gagal memulai Sudden Death', 'error');
                    }
                } catch (err) {
                    showToast('Koneksi bermasalah', 'error');
                }
            });

            btnCancelSuddenDeath?.addEventListener('click', async () => {
                if (!confirm('Batalkan duel penentu Sudden Death?')) return;
                try {
                    const res = await fetch(cancelSuddenDeathUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    const json = await res.json();
                    if (res.ok && json.success) {
                        showToast(json.message, 'info');
                        await pollParticipants();
                    } else {
                        showToast(json.message || 'Gagal membatalkan Sudden Death', 'error');
                    }
                } catch (err) {
                    showToast('Koneksi bermasalah', 'error');
                }
            });

            // Render Bento Columns per Sub-Arena
            function renderArenaColumns(arenas) {
                if (!arenaColumnsContainer) return;
                const arenaKeys = Object.keys(arenas || {});
                if (arenaKeys.length === 0) {
                    arenaColumnsContainer.innerHTML = `<div class="col-span-full py-8 text-center text-ink-3 text-xs">Belum ada peserta yang terbagi ke sub-arena.</div>`;
                    return;
                }

                const arenaColors = {
                    1: { border: 'border-line', bg: 'tone-blue', text: '', badge: 'bg-sheet-muted text-ink-2' },
                    2: { border: 'border-line', bg: 'tone-violet', text: '', badge: 'bg-sheet-muted text-ink-2' },
                    3: { border: 'border-line', bg: 'tone-green', text: '', badge: 'bg-sheet-muted text-ink-2' },
                    4: { border: 'border-line', bg: 'tone-amber', text: '', badge: 'bg-sheet-muted text-ink-2' },
                };

                let html = '';
                arenaKeys.forEach(k => {
                    const arenaNum = parseInt(k);
                    const arenaData = arenas[k] || {};
                    const members = Array.isArray(arenaData) ? arenaData : (arenaData.participants || arenaData.members || []);
                    const theme = arenaColors[arenaNum] || arenaColors[1];

                    let membersListHtml = '';
                    if (members.length === 0) {
                        membersListHtml = `<div class="py-6 text-center text-ink-3 text-xs">Belum ada murid di arena ini</div>`;
                    } else {
                        membersListHtml = `<div class="space-y-2 max-h-72 overflow-y-auto pr-1">` + members.map((m, idx) => {
                            const isLeader = idx === 0 && Number(m.score) > 0;
                            const rawAv = m.avatar || 'avatar_cowo_1';
                            const fName = rawAv.endsWith('.png') ? rawAv : (rawAv + '.png');
                            return `
                                <div class="flex items-center justify-between p-2 rounded-xl bg-sheet border ${isLeader ? 'border-marker bg-marker-tint' : 'border-line'}">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="w-5 text-center text-xs num font-bold ${isLeader ? 'text-amber-400' : 'text-ink-3'}">#${idx + 1}</span>
                                        <div class="w-7 h-7 rounded-lg bg-sheet-muted overflow-hidden shrink-0 flex items-center justify-center">
                                            <img src="/avatars/${fName}" alt="Avatar" class="w-full h-full object-cover">
                                        </div>
                                        <span class="text-xs font-bold text-ink truncate max-w-[100px]">${escapeHtml(m.student_name)}</span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="text-[10px] num text-ink-3">${Number(m.total_time || 0).toFixed(1)}s</span>
                                        <span class="text-xs font-bold text-amber-400">${Number(m.score || 0)} Pts</span>
                                        
                                    </div>
                                </div>
                            `;
                        }).join('') + `</div>`;
                    }

                    html += `
                        <div class="p-4 rounded-2xl bg-paper border-2 ${theme.border} flex flex-col justify-between shadow-xl">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between pb-2.5 border-b border-line">
                                    <div class="flex items-center gap-2">
                                        <div class="ui-stat-icon ${theme.bg} !h-7 !w-7 !rounded-lg text-xs font-bold">
                                            ${arenaNum}
                                        </div>
                                        <h4 class="text-xs sm:text-sm font-bold text-ink">Sub-Arena ${arenaNum}</h4>
                                    </div>
                                    <span class="text-[11px] num font-bold px-2 py-0.5 rounded-full ${theme.badge}">
                                        ${members.length} Siswa
                                    </span>
                                </div>
                                ${membersListHtml}
                            </div>
                        </div>
                    `;
                });

                arenaColumnsContainer.innerHTML = html;
            }

            // Render Papan Peringkat berdasarkan NILAI (jawaban benar ÷ seluruh soal × 100)
            const KKM = 75;
            function gradeOf(p) { return Number(p.grade) || 0; }
            function byGrade(a, b) {
                const d = gradeOf(b) - gradeOf(a);
                if (d !== 0) return d;
                const ta = Number(a.total_time) || Infinity, tb = Number(b.total_time) || Infinity;
                if (ta !== tb) return ta - tb;
                return String(a.student_name || '').localeCompare(String(b.student_name || ''));
            }
            function teamLabel(t) { return (groupPalette[t] && groupPalette[t].label) || `Kelompok ${t}`; }
            function teamDot(t) { const hex = (groupPalette[t] && groupPalette[t].hex) || '#64748b'; return `<span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full" style="background:${hex}"></span>`; }
            function gradeCell(value, sub, passed) {
                return `<span class="num text-base font-extrabold ${passed ? 'text-school' : 'text-ink'}">${value}</span>${sub ? `<span class="block text-[12px] font-medium text-ink-3">${sub}</span>` : ''}`;
            }
            function correctText(p) {
                const total = Number(p.total_questions) || 0;
                if (!total) return '';
                if (isTeamQuizSession && p.turn_answered !== undefined) {
                    return `regu ${p.correct}/${total} benar · giliran ${p.turn_correct}/${p.turn_answered}`;
                }
                return `${p.correct}/${total} benar`;
            }

            function renderLbFilter() {
                const box = document.getElementById('lobbyLbFilter');
                if (!box) return;
                const teams = [...new Set((cachedParticipants || []).map(p => Number(p.team) || 0).filter(t => t > 0))].sort((a, b) => a - b);
                if (lbFilter !== 'teams' && lbFilter !== 'all' && !teams.includes(Number(lbFilter))) lbFilter = 'teams';
                const chip = (key, label, dot) => {
                    const on = String(lbFilter) === String(key);
                    return `<button type="button" data-lb-filter="${key}" aria-pressed="${on}" class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full border px-3 text-[13px] font-semibold ${on ? 'border-school bg-school-tint text-ink' : 'border-line bg-paper text-ink-2 hover:border-line-strong'}">${dot || ''}${label}</button>`;
                };
                const html = chip('teams', 'Peringkat kelompok') + teams.map(t => chip(t, teamLabel(t), teamDot(t))).join('') + chip('all', 'Semua siswa');
                if (box.innerHTML !== html) box.innerHTML = html;
            }
            document.getElementById('lobbyLbFilter')?.addEventListener('click', (e) => {
                const b = e.target.closest('[data-lb-filter]');
                if (!b) return;
                lbFilter = b.dataset.lbFilter;
                renderLobbyLeaderboard(cachedParticipants);
            });
            document.getElementById('lobbyLbTableBody')?.addEventListener('click', (e) => {
                const row = e.target.closest('[data-lb-team]');
                if (!row) return;
                lbFilter = row.dataset.lbTeam;
                renderLobbyLeaderboard(cachedParticipants);
            });

            function setPodium(items) {
                [1, 2, 3].forEach((pos) => {
                    const it = items[pos - 1];
                    const n = document.getElementById(`lobbyPodium${pos}Name`);
                    const sc = document.getElementById(`lobbyPodium${pos}Score`);
                    if (n) n.textContent = it ? it.name : '-';
                    if (sc) sc.textContent = it ? `Nilai ${it.grade}` : 'Nilai -';
                });
            }
            function setColumns(nameLabel, groupLabel, timeLabel) {
                const n = document.getElementById('lobbyLbColName'); if (n) n.textContent = nameLabel;
                const g = document.getElementById('lobbyLbColGroup'); if (g) g.textContent = groupLabel;
                const t = document.getElementById('lobbyLbColTime'); if (t) t.textContent = timeLabel;
            }
            function rankBadge(rank) {
                const cls = rank <= 3 ? 'bg-marker-tint text-ink border-marker/60' : 'bg-sheet-muted text-ink-3 border-line';
                return `<span class="inline-flex items-center justify-center px-2 py-0.5 rounded-lg text-xs font-bold border ${cls}">${rank}</span>`;
            }

            function renderLobbyLeaderboard(participants) {
                if (!participants) return;
                renderLbFilter();
                const tbody = document.getElementById('lobbyLbTableBody');
                if (!tbody) return;

                // Mode peringkat kelompok: nilai kelompok = rata-rata nilai anggota
                if (IS_KELOMPOK_SESSION && lbFilter === 'teams') {
                    const teams = cachedTeamGrades || [];
                    setColumns('Kelompok', 'Anggota', 'Tuntas KKM');
                    setPodium(teams.slice(0, 3).map(t => ({ name: teamLabel(t.team), grade: t.grade })));
                    if (!teams.length) {
                        tbody.innerHTML = `<tr><td colspan="5" class="py-8 text-center text-ink-3">Belum ada siswa yang masuk kelompok.</td></tr>`;
                        return;
                    }
                    tbody.innerHTML = teams.map(t => `
                        <tr class="cursor-pointer hover:bg-sheet-muted transition-colors" data-lb-team="${t.team}" title="Lihat nilai anggota ${escapeHtml(teamLabel(t.team))}">
                            <td class="py-3 px-4 text-center">${rankBadge(t.rank)}</td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">${teamDot(t.team)}<span class="font-bold text-ink text-xs sm:text-sm">${escapeHtml(teamLabel(t.team))}</span></div>
                                ${t.top_name ? `<span class="mt-0.5 block text-[12px] text-ink-3">Tertinggi: ${escapeHtml(t.top_name)} (${t.top_grade})</span>` : ''}
                            </td>
                            <td class="hidden py-3 px-4 text-center text-ink-2 sm:table-cell"><span class="num">${t.count}</span> siswa</td>
                            <td class="hidden py-3 px-4 text-center text-ink-2 sm:table-cell"><span class="num">${t.passed}/${t.count}</span></td>
                            <td class="py-3 px-4 text-right">${gradeCell(t.grade, 'rata-rata anggota', t.grade >= KKM)}</td>
                        </tr>`).join('');
                    return;
                }

                // Mode siswa: semua siswa, atau anggota satu kelompok saja
                const filtered = (lbFilter === 'all' || !IS_KELOMPOK_SESSION)
                    ? [...participants]
                    : participants.filter(p => String(Number(p.team) || 0) === String(lbFilter));
                const sorted = filtered.sort(byGrade);
                setColumns('Nama', IS_KELOMPOK_SESSION ? 'Kelompok' : 'Arena / Tim', 'Waktu');
                setPodium(sorted.slice(0, 3).map(p => ({ name: p.student_name, grade: gradeOf(p) })));

                if (sorted.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="5" class="py-8 text-center text-ink-3">Belum ada siswa di sini.</td></tr>`;
                    return;
                }

                tbody.innerHTML = sorted.map((s, idx) => {
                    const rawAvatar = s.avatar || 'avatar_cowo_1';
                    const fileName = rawAvatar.endsWith('.png') ? rawAvatar : (rawAvatar + '.png');
                    const teamBadge = s.team ? `<span class="ui-badge gap-1">${teamDot(s.team)}${escapeHtml(teamLabel(s.team))}</span>` : '';
                    const arenaBadge = subRoomsEnabled ? `<span class="ui-badge">Arena ${s.arena_id || 1}</span>` : '';
                    const state = presenceState(s);
                    const stateLabel = state === 'on' ? 'Online' : (state === 'done' ? 'Selesai' : 'Offline');

                    return `
                        <tr class="hover:bg-sheet-muted transition-colors">
                            <td class="py-3 px-4 text-center">${rankBadge(idx + 1)}</td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-sheet border border-line overflow-hidden flex items-center justify-center shrink-0">
                                        <img src="/avatars/${escapeHtml(fileName)}" alt="" class="w-full h-full object-cover" onerror="this.src='/avatars/avatar_cowo_1.png'">
                                    </div>
                                    <span class="h-2 w-2 shrink-0 rounded-full ${state === 'on' ? 'bg-school' : 'bg-ink-3 opacity-60'}" title="${stateLabel}" aria-label="${stateLabel}"></span>
                                    <span class="font-bold text-ink text-xs sm:text-sm">${escapeHtml(s.student_name)}</span>
                                </div>
                            </td>
                            <td class="hidden py-3 px-4 text-center sm:table-cell">
                                <div class="flex flex-wrap items-center justify-center gap-1">
                                    ${arenaBadge}${teamBadge}${!arenaBadge && !teamBadge ? '<span class="text-ink-3 text-xs">-</span>' : ''}
                                </div>
                            </td>
                            <td class="hidden py-3 px-4 text-center sm:table-cell">
                                <span class="num font-bold text-xs text-ink-2 bg-sheet px-2 py-1 rounded-lg border border-line">${Number(s.total_time || 0).toFixed(1)}s</span>
                            </td>
                            <td class="py-3 px-4 text-right">${gradeCell(gradeOf(s), correctText(s), gradeOf(s) >= KKM)}</td>
                        </tr>
                    `;
                }).join('');
            }

            // Render Bento Columns per Kelompok
            function renderGroupColumns() {
                if (!groupColumnsGrid || !currentGroupDivision) return;
                const groups = currentGroupDivision.groups || [];
                const k = currentGroupDivision.group_count || 4;

                let colsHtml = '';
                for (let i = 1; i <= k; i++) {
                    const pal = groupPalette[i] || { name: `Kelompok ${i}`, label: `Kelompok ${i}`, colorName: 'Tim', badge: 'bg-sheet-muted text-ink-2 border-line-strong', border: 'border-line' };
                    const members = cachedParticipants.filter(p => parseInt(p.team) === i);
                    const grpInfo = groups.find(g => parseInt(g.id) === i);
                    const maxCap = grpInfo ? grpInfo.max_capacity : Math.ceil(studentCount / k);
                    const isFull = members.length >= maxCap;

                    let membersList = '';
                    if (members.length === 0) {
                        membersList = `<div class="py-8 text-center text-ink-3 text-xs font-semibold">Belum ada anggota</div>`;
                    } else {
                        membersList = `<div class="space-y-2 max-h-80 overflow-y-auto pr-1">` + members.map(m => {
                            const rawAv = m.avatar || 'avatar_cowo_1';
                            const fName = rawAv.endsWith('.png') ? rawAv : (rawAv + '.png');
                            return `
                                <div class="flex items-center justify-between p-2 rounded-xl bg-sheet border border-line hover:border-line-strong group transition-all">
                                    <div class="flex items-center gap-2 truncate">
                                        <div class="w-8 h-8 rounded-lg bg-sheet-muted overflow-hidden shrink-0 flex items-center justify-center">
                                            <img src="/avatars/${fName}" alt="Avatar" class="w-full h-full object-cover">
                                        </div>
                                        <span class="text-xs font-bold text-ink truncate">${escapeHtml(m.student_name)}</span>
                                    </div>
                                    <button type="button" class="btnOpenMoveModal rounded-lg border border-line px-2 py-1 text-[12px] font-semibold text-ink-2 hover:border-line-strong hover:text-ink" data-id="${m.id}" data-name="${escapeHtml(m.student_name)}" data-team="${i}" title="Pindahkan ke kelompok lain">
                                        Pindah
                                    </button>
                                </div>
                            `;
                        }).join('') + `</div>`;
                    }

                    colsHtml += `
                        <div class="p-4 rounded-2xl bg-paper border-2 ${pal.border} flex flex-col justify-between shadow-xl">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between pb-2.5 border-b border-line">
                                    <div class="flex items-center gap-2">
                                        <span class="w-3 h-3 rounded-full" style="background-color: ${pal.hex}"></span>
                                        <h4 class="text-xs sm:text-sm font-bold text-ink">${pal.name}</h4>
                                    </div>
                                    <span class="text-[11px] num font-bold px-2 py-0.5 rounded-full ${isFull ? 'bg-rose-500/15 text-rose-400 border border-rose-500/30' : 'bg-sheet-muted text-ink-2 border border-line-strong'}">
                                        ${members.length}/${maxCap}${isFull ? ' penuh' : ''}
                                    </span>
                                </div>
                                ${membersList}
                            </div>
                        </div>
                    `;
                }

                groupColumnsGrid.innerHTML = colsHtml;
                attachMoveEvents();
            }

            // Bind Event Pindah Kelompok
            function attachMoveEvents() {
                document.querySelectorAll('.btnOpenMoveModal').forEach(btn => {
                    btn.onclick = (e) => {
                        e.stopPropagation();
                        moveTargetParticipantId = btn.getAttribute('data-id');
                        const pName = btn.getAttribute('data-name');
                        const currentTeam = parseInt(btn.getAttribute('data-team')) || 0;

                        if (blockIfLobbyLocked()) return;
                        if (moveTargetName) moveTargetName.textContent = `"${pName}"`;

                        const k = currentGroupDivision ? currentGroupDivision.group_count : 4;
                        let optsHtml = '';
                        for (let t = 1; t <= k; t++) {
                            const pal = groupPalette[t] || { name: `Kelompok ${t}`, label: `Kelompok ${t}` };
                            const isCurrent = t === currentTeam;
                            optsHtml += `
                                <button type="button" class="btnExecuteMoveTeam p-2.5 rounded-xl border text-xs font-bold transition-all text-left flex items-center justify-between ${isCurrent ? 'border-school bg-school-tint text-ink pointer-events-none' : 'border-line bg-paper text-ink-2 hover:border-line-strong'}" data-team="${t}">
                                    <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full" style="background:${pal.hex || '#64748b'}"></span>${pal.label}</span>
                                    ${isCurrent ? '<span class="text-[12px] text-school">Saat ini</span>' : ''}
                                </button>
                            `;
                        }
                        if (moveGroupOptionsGrid) moveGroupOptionsGrid.innerHTML = optsHtml;

                        modalMoveParticipant?.classList.remove('hidden');
                        if (typeof lucide !== 'undefined') lucide.createIcons();

                        document.querySelectorAll('.btnExecuteMoveTeam').forEach(b => {
                            b.addEventListener('click', async () => {
                                const newTeam = parseInt(b.getAttribute('data-team'));
                                if (!moveTargetParticipantId || !newTeam) return;

                                try {
                                    const res = await fetch(moveParticipantUrl, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': csrfToken
                                        },
                                        body: JSON.stringify({
                                            participant_id: moveTargetParticipantId,
                                            team: newTeam
                                        })
                                    });

                                    const json = await res.json();
                                    if (res.ok && json.success) {
                                        modalMoveParticipant?.classList.add('hidden');
                                        showToast(json.message, 'success');
                                        await pollParticipants();
                                    } else {
                                        throw new Error(json.message || 'Gagal memindahkan peserta.');
                                    }
                                } catch (err) {
                                    showToast(err.message, 'error');
                                } finally {
                                    moveTargetParticipantId = null;
                                }
                            });
                        });
                    };
                });
            }

            btnCloseMoveModal?.addEventListener('click', () => {
                modalMoveParticipant?.classList.add('hidden');
                moveTargetParticipantId = null;
            });

            // 6. TOGGLE KUNCI RUANGAN
            const btnToggleLock = document.getElementById('btnToggleLock');
            const lockIconWrapper = document.getElementById('lockIconWrapper');
            const lockText = document.getElementById('lockText');

            btnToggleLock?.addEventListener('click', async () => {
                if (blockIfLobbyLocked()) return;
                try {
                    const res = await fetch(toggleLockUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        const locked = data.is_locked;
                        lockText.textContent = locked ? 'Ruangan Dikunci' : 'Ruangan Terbuka';
                        if (lockIconWrapper) {
                            lockIconWrapper.innerHTML = `<i data-lucide="${locked ? 'lock' : 'lock-open'}" id="lockIcon" class="h-5 w-5 ${locked ? 'text-danger' : 'text-school'}" aria-hidden="true"></i>`;
                        }
                        showToast(data.message, locked ? 'error' : 'success');
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    } else {
                        if (res.status === 423) applyLobbyGameLock(true);
                        showToast(data.message || 'Gagal mengubah status ruangan.', 'error');
                    }
                } catch (err) {
                    showToast('Gagal mengubah status ruangan.', 'error');
                }
            });

            // Sakelar ganti soal otomatis / manual (format kuis)
            const switchAutoAdvance = document.getElementById('switchAutoAdvance');
            const autoAdvanceLabel = document.getElementById('autoAdvanceLabel');
            switchAutoAdvance?.addEventListener('change', async () => {
                const want = switchAutoAdvance.checked;
                switchAutoAdvance.disabled = true;
                try {
                    const res = await fetch("{{ route('session.auto_advance', ['room_code' => $session->room_code]) }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ auto: want })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) throw new Error(data.message || 'Gagal');
                    autoAdvanceLabel.textContent = data.auto_advance ? 'Otomatis' : 'Manual';
                    showToast(data.message, 'success');
                } catch (err) {
                    switchAutoAdvance.checked = !want;   // kembalikan bila gagal
                    showToast('Gagal mengubah cara ganti soal. Coba lagi.', 'error');
                } finally {
                    switchAutoAdvance.disabled = false;
                }
            });

            // 7. FULLSCREEN TOGGLE (F11)
            const btnFullscreen = document.getElementById('btnFullscreen');
            btnFullscreen?.addEventListener('click', () => {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(() => {});
                } else {
                    document.exitFullscreen().catch(() => {});
                }
            });

            // 8. SYNTHESIZER AUDIO AMBIENCE (Web Audio API Tanpa File Eksternal)
            const btnToggleMusic = document.getElementById('btnToggleMusic');
            const musicIconWrapper = document.getElementById('musicIconWrapper');
            const musicText = document.getElementById('musicText');
            let audioCtx = null;
            let musicTimer = null;
            let isMusicPlaying = false;

            function playChimeNote(freq, time) {
                if (!audioCtx) return;
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, time);
                gain.gain.setValueAtTime(0.04, time);
                gain.gain.exponentialRampToValueAtTime(0.0001, time + 0.8);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(time);
                osc.stop(time + 0.8);
            }

            function startChimeRhythm() {
                if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                if (audioCtx.state === 'suspended') audioCtx.resume();

                const pentatonic = [261.63, 293.66, 329.63, 392.00, 440.00, 523.25]; // C D E G A C
                let step = 0;

                musicTimer = setInterval(() => {
                    const now = audioCtx.currentTime;
                    const note = pentatonic[step % pentatonic.length];
                    playChimeNote(note, now);
                    if (step % 4 === 0) playChimeNote(pentatonic[0] / 2, now);
                    step++;
                }, 800);
            }

            function stopChimeRhythm() {
                if (musicTimer) clearInterval(musicTimer);
                musicTimer = null;
            }

            btnToggleMusic?.addEventListener('click', () => {
                isMusicPlaying = !isMusicPlaying;
                if (isMusicPlaying) {
                    startChimeRhythm();
                    musicText.textContent = 'Musik Nyala';
                    if (musicIconWrapper) {
                        musicIconWrapper.innerHTML = `<i data-lucide="volume-2" id="musicIcon" class="h-5 w-5 text-school" aria-hidden="true"></i>`;
                    }
                    showToast('Musik lobi menyala.', 'info');
                } else {
                    stopChimeRhythm();
                    musicText.textContent = 'Musik Mati';
                    if (musicIconWrapper) {
                        musicIconWrapper.innerHTML = `<i data-lucide="volume-x" id="musicIcon" class="h-5 w-5 text-ink-3" aria-hidden="true"></i>`;
                    }
                }
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });

            // Keyboard Shortcuts
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeQrModal();
                    modalConfirmKick?.classList.add('hidden');
                }
            });
        });
    </script>
</body>
</html>
