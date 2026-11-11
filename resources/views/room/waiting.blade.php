<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Tunggu Kuis - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    @include('partials.prevent-back-cache')
    @include('partials.design-system')
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
    @include('partials.tailwind-theme')
    <style>
        .gender-tab-btn[aria-pressed="true"] { background: rgb(var(--c-sheet)); color: rgb(var(--c-ink)); box-shadow: 0 1px 2px rgb(var(--c-shadow) / .12); }
        .team-dot { display: inline-block; width: .625rem; height: .625rem; border-radius: 9999px; flex-shrink: 0; }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink antialiased">
    @php
        $participantAvatar = $participant->avatar ?? 'avatar_cowo_1';
        $avatarFile = str_ends_with($participantAvatar, '.png') ? $participantAvatar : $participantAvatar . '.png';
        if (!file_exists(public_path('avatars/' . $avatarFile))) {
            $avatarFile = 'avatar_cowo_1.png';
        }
        $myTeam = $participant ? $participant->team : null;
        $myGroupDef = ($myTeam && isset($groupDefinitions[$myTeam])) ? $groupDefinitions[$myTeam] : null;
    @endphp

    <header class="mx-auto flex w-full max-w-md items-center justify-between gap-3 px-4 py-3">
        @include('partials.brand-logos', ['size' => 'md'])
        <div class="flex items-center gap-1">
            <button type="button" data-theme-toggle class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Ganti tema">
                <svg class="qm-theme-moon h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                <svg class="qm-theme-sun h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            </button>
            <a href="{{ route('game.leave', ['room_code' => $session->room_code]) }}" class="ui-btn ui-btn-ghost ui-btn-sm text-danger">Keluar</a>
        </div>
    </header>

    <main class="flex flex-1 items-center justify-center px-4 py-6">
        <div class="w-full max-w-md space-y-4">

            <!-- Kartu siswa -->
            <section id="playerCard" class="ui-card px-6 py-8 text-center">
                <div id="playerAvatarBox" class="mx-auto h-24 w-24 overflow-hidden rounded-2xl border border-line bg-sheet-muted sm:h-28 sm:w-28">
                    <img id="playerAvatarImg" src="{{ asset('avatars/' . $avatarFile) }}" alt="Avatar kamu" class="h-full w-full object-cover">
                </div>
                <h1 id="playerNameDisplay" class="mt-4 break-words font-display text-[1.75rem] font-bold text-ink sm:text-4xl">{{ $participant ? $participant->student_name : 'Isi namamu dulu' }}</h1>
                <p class="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-school">
                    <span class="relative flex h-2 w-2" aria-hidden="true">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-school opacity-60 motion-reduce:animate-none"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-school"></span>
                    </span>
                    <span id="statusConnectionText">{{ $participant ? 'Terhubung ke kelas' : 'Isi nama terlebih dahulu' }}</span>
                </p>

                <div id="playerTeamBadgeBox" class="{{ $myGroupDef ? 'flex' : 'hidden' }} mt-4 flex-col items-center gap-2">
                    <span id="playerTeamBadge" class="ui-badge gap-2 px-3 py-1.5 text-sm">
                        <span id="playerTeamDot" class="team-dot" style="background: {{ $myGroupDef['hex'] ?? '#64748b' }}"></span>
                        <span id="playerTeamName">{{ $myGroupDef['name'] ?? ($myTeam ? 'Kelompok ' . $myTeam : '') }}</span>
                    </span>
                    <button type="button" id="btnChangeGroup" class="hidden min-h-[36px] text-sm font-semibold text-ink-2 underline underline-offset-4 hover:text-ink">Ganti kelompok</button>
                </div>
            </section>

            <!-- Info sesi -->
            <section class="ui-card p-5">
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div class="col-span-2">
                        <dt class="text-[13px] text-ink-3">Materi</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $session->quiz_title }}</dd>
                    </div>
                    <div>
                        <dt class="text-[13px] text-ink-3">PIN</dt>
                        <dd class="num mt-0.5 font-semibold tracking-wider text-ink">{{ $session->room_code }}</dd>
                    </div>
                    @if(!empty($session->class_name))
                        <div>
                            <dt class="text-[13px] text-ink-3">Kelas</dt>
                            <dd class="mt-0.5 font-semibold text-ink">{{ $session->class_name }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <p class="px-2 text-center text-sm text-ink-2">Soal muncul otomatis saat guru menekan mulai. Jangan tutup halaman ini.</p>
        </div>
    </main>

    <!-- Modal: nama & avatar -->
    <div id="modalPlayerRegister" class="fixed inset-0 z-50 {{ $participant ? 'hidden' : 'flex' }} items-end justify-center bg-black/60 sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="registerModalTitle">
        <div id="modalPlayerContent" class="max-h-[94vh] w-full max-w-md overflow-y-auto rounded-t-2xl border border-line bg-sheet p-5 opacity-0 shadow-2xl sm:rounded-2xl sm:p-7">
            @if(!empty($rejoinOnly))
                <h2 id="registerModalTitle" class="text-xl font-bold text-ink">Masuk kembali ke kuis</h2>
                <p class="mt-2 rounded-lg border border-l-4 border-line border-l-school bg-school-tint px-3.5 py-2.5 text-sm text-ink-2">Ruangan sudah dikunci guru. Jika tadi kamu sudah bergabung lalu tidak sengaja keluar, ketik <strong class="text-ink">nama yang sama persis</strong> seperti sebelumnya untuk melanjutkan.</p>
            @else
                <h2 id="registerModalTitle" class="text-xl font-bold text-ink">Pilih avatar dan namamu</h2>
                <p class="mt-1 text-sm text-ink-2">Namamu akan tampil di layar proyektor.</p>
            @endif

            <p id="registerErrorBox" class="mt-4 hidden rounded-lg border border-l-4 border-line border-l-danger bg-danger-tint px-3.5 py-2.5 text-sm font-semibold text-danger" role="alert"><span id="registerErrorMsg"></span></p>

            <form id="formRegisterPlayer" class="mt-5 space-y-5">
                @csrf
                <div>
                    <p class="ui-label">Avatar</p>
                    <div class="grid grid-cols-2 gap-1 rounded-xl bg-sheet-muted p-1" role="group" aria-label="Jenis avatar">
                        <button type="button" id="btnGenderCowo" data-gender="cowo" aria-pressed="true" class="gender-tab-btn min-h-[40px] rounded-lg text-sm font-semibold text-ink-2">Laki-laki</button>
                        <button type="button" id="btnGenderCewe" data-gender="cewe" aria-pressed="false" class="gender-tab-btn min-h-[40px] rounded-lg text-sm font-semibold text-ink-2">Perempuan</button>
                    </div>

                    <div id="gridAvatarCowo" class="avatar-grid-container mt-3 grid grid-cols-6 gap-1.5">
                        @for($i = 1; $i <= 24; $i++)
                            @php $cowoName = 'avatar_cowo_' . $i; @endphp
                            <label class="cursor-pointer">
                                <input type="radio" name="avatar" value="{{ $cowoName }}" data-name="{{ $cowoName }}" data-gender="cowo" class="avatar-radio peer sr-only" {{ $i === 1 ? 'checked' : '' }}>
                                <span class="block aspect-square overflow-hidden rounded-lg border-2 border-transparent bg-sheet-muted transition-colors hover:border-line-strong peer-checked:border-school peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-school">
                                    <img src="{{ asset('avatars/' . $cowoName . '.png') }}" alt="Avatar laki-laki {{ $i }}" class="h-full w-full object-cover" loading="lazy">
                                </span>
                            </label>
                        @endfor
                    </div>

                    <div id="gridAvatarCewe" class="avatar-grid-container mt-3 hidden grid-cols-6 gap-1.5 [&:not(.hidden)]:grid">
                        @for($i = 1; $i <= 28; $i++)
                            @php $ceweName = 'avatar_cewe_' . $i; @endphp
                            <label class="cursor-pointer">
                                <input type="radio" name="avatar" value="{{ $ceweName }}" data-name="{{ $ceweName }}" data-gender="cewe" class="avatar-radio peer sr-only">
                                <span class="block aspect-square overflow-hidden rounded-lg border-2 border-transparent bg-sheet-muted transition-colors hover:border-line-strong peer-checked:border-school peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-school">
                                    <img src="{{ asset('avatars/' . $ceweName . '.png') }}" alt="Avatar perempuan {{ $i }}" class="h-full w-full object-cover" loading="lazy">
                                </span>
                            </label>
                        @endfor
                    </div>
                </div>

                <div>
                    <label for="modalStudentName" class="ui-label">Nama</label>
                    <input type="text" id="modalStudentName" name="student_name" placeholder="Contoh: Aisyah Putri" maxlength="30" autocomplete="off" required class="ui-input">
                    <p class="ui-hint mt-1.5">Pakai nama yang dikenali gurumu.</p>
                </div>

                <button type="submit" id="btnSubmitPlayer" class="ui-btn ui-btn-primary w-full" style="min-height:50px">
                    <span id="btnSubmitPlayerText">Gabung ke kelas</span>
                    <span id="btnSubmitPlayerIcon" class="hidden"></span>
                    <span id="btnSubmitPlayerSpinner" class="hidden items-center gap-2">
                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" aria-hidden="true"></span>
                        Menyimpan…
                    </span>
                </button>
            </form>
        </div>
    </div>

    <!-- Modal: pilih kelompok -->
    <div id="modalChooseGroup" class="fixed inset-0 z-50 hidden items-end justify-center bg-black/60 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="chooseGroupModalTitle">
        <div id="modalChooseGroupContent" class="flex max-h-[92vh] w-full max-w-lg flex-col rounded-t-2xl border border-line bg-sheet p-5 opacity-0 shadow-2xl sm:rounded-2xl sm:p-6">
            <div class="shrink-0">
                <h2 id="chooseGroupModalTitle" class="text-xl font-bold text-ink">Pilih kelompok</h2>
                <p class="mt-1 text-sm text-ink-2">
                    <span id="lblTotalStudents">0 siswa</span> bergabung · <span id="lblQuotaInfo">Kuota seimbang</span>
                </p>
            </div>

            <p id="chooseGroupErrorBox" class="mt-4 hidden shrink-0 rounded-lg border border-l-4 border-line border-l-danger bg-danger-tint px-3.5 py-2.5 text-sm font-semibold text-danger" role="alert"><span id="chooseGroupErrorMsg"></span></p>

            <div id="groupChoiceCards" class="mt-4 grid min-h-0 flex-1 grid-cols-1 gap-3 overflow-y-auto sm:grid-cols-2"></div>

            <div class="mt-4 shrink-0 border-t border-line pt-4">
                <button type="button" id="btnCloseChooseGroup" class="ui-btn ui-btn-secondary w-full">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const hasParticipant = {{ $participant ? 'true' : 'false' }};
            const registerUrl = "{{ route('game.register_player', ['room_code' => $session->room_code]) }}";
            const statusUrl = "{{ route('game.status', ['room_code' => $session->room_code]) }}";
            const chooseGroupUrl = "{{ route('game.choose_group', ['room_code' => $session->room_code]) }}";
            const csrfToken = "{{ csrf_token() }}";
            const groupDefs = @json($groupDefinitions);

            const modal = document.getElementById('modalPlayerRegister');
            const modalContent = document.getElementById('modalPlayerContent');
            const form = document.getElementById('formRegisterPlayer');
            const inputName = document.getElementById('modalStudentName');
            const errorBox = document.getElementById('registerErrorBox');
            const errorMsg = document.getElementById('registerErrorMsg');
            const btnSubmit = document.getElementById('btnSubmitPlayer');
            const btnText = document.getElementById('btnSubmitPlayerText');
            const btnSpinner = document.getElementById('btnSubmitPlayerSpinner');

            const playerCard = document.getElementById('playerCard');
            const playerNameDisplay = document.getElementById('playerNameDisplay');
            const playerAvatarImg = document.getElementById('playerAvatarImg');
            const statusConnectionText = document.getElementById('statusConnectionText');
            const avatarRadios = document.querySelectorAll('.avatar-radio');

            const playerTeamBadgeBox = document.getElementById('playerTeamBadgeBox');
            const playerTeamDot = document.getElementById('playerTeamDot');
            const playerTeamName = document.getElementById('playerTeamName');
            const btnChangeGroup = document.getElementById('btnChangeGroup');

            const modalChooseGroup = document.getElementById('modalChooseGroup');
            const modalChooseGroupContent = document.getElementById('modalChooseGroupContent');
            const groupChoiceCards = document.getElementById('groupChoiceCards');
            const btnCloseChooseGroup = document.getElementById('btnCloseChooseGroup');
            const chooseGroupErrorBox = document.getElementById('chooseGroupErrorBox');
            const chooseGroupErrorMsg = document.getElementById('chooseGroupErrorMsg');
            const lblTotalStudents = document.getElementById('lblTotalStudents');
            const lblQuotaInfo = document.getElementById('lblQuotaInfo');

            let currentMyTeam = {{ ($participant && $participant->team) ? (int) $participant->team : 'null' }};
            let lastGroupDivision = null;
            let isChoosingGroup = false;
            let userManuallyClosedModal = false;

            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const groupInfo = (id) => {
                const d = groupDefs[id] || groupDefs[String(id)];
                return { name: d?.name || `Kelompok ${id}`, hex: d?.hex || '#64748b' };
            };

            // Animasi masuk/keluar panel modal
            const SHOW = [{ opacity: 0, transform: 'translateY(12px)' }, { opacity: 1, transform: 'translateY(0)' }];
            function openPanel(overlay, panel, onShown) {
                overlay.classList.remove('hidden');
                overlay.classList.add('flex');
                if (prefersReduced) { panel.style.opacity = '1'; onShown?.(); return; }
                panel.animate(SHOW, { duration: 220, easing: 'cubic-bezier(0.23, 1, 0.32, 1)', fill: 'forwards' });
                setTimeout(() => onShown?.(), 230);
            }
            function closePanel(overlay, panel) {
                const done = () => { overlay.classList.add('hidden'); overlay.classList.remove('flex'); };
                if (prefersReduced) { done(); return; }
                panel.animate([...SHOW].reverse(), { duration: 160, easing: 'ease-out', fill: 'forwards' }).onfinish = done;
            }
            function shakeElement(el) {
                if (prefersReduced || !el) return;
                el.animate([{ transform: 'translateX(0)' }, { transform: 'translateX(-6px)' }, { transform: 'translateX(6px)' }, { transform: 'translateX(0)' }], { duration: 240, easing: 'ease-out' });
            }
            function bump(el) {
                if (prefersReduced || !el) return;
                el.animate([{ transform: 'scale(0.98)' }, { transform: 'scale(1)' }], { duration: 220, easing: 'ease-out' });
            }

            // Pilihan avatar
            const btnGenderCowo = document.getElementById('btnGenderCowo');
            const btnGenderCewe = document.getElementById('btnGenderCewe');
            const gridAvatarCowo = document.getElementById('gridAvatarCowo');
            const gridAvatarCewe = document.getElementById('gridAvatarCewe');

            function switchGender(gender) {
                const isCowo = gender === 'cowo';
                btnGenderCowo.setAttribute('aria-pressed', isCowo ? 'true' : 'false');
                btnGenderCewe.setAttribute('aria-pressed', isCowo ? 'false' : 'true');
                gridAvatarCowo.classList.toggle('hidden', !isCowo);
                gridAvatarCewe.classList.toggle('hidden', isCowo);
                const grid = isCowo ? gridAvatarCowo : gridAvatarCewe;
                const checked = document.querySelector('input[name="avatar"]:checked');
                if (!checked || checked.dataset.gender !== gender) {
                    const first = grid.querySelector('input[name="avatar"]');
                    if (first) { first.checked = true; first.dispatchEvent(new Event('change')); }
                }
            }
            btnGenderCowo?.addEventListener('click', () => switchGender('cowo'));
            btnGenderCewe?.addEventListener('click', () => switchGender('cewe'));

            avatarRadios.forEach(radio => radio.addEventListener('change', () => {
                if (radio.checked && playerAvatarImg) {
                    const v = radio.value;
                    playerAvatarImg.src = `/avatars/${v.endsWith('.png') ? v : v + '.png'}`;
                }
            }));

            if (!hasParticipant) openPanel(modal, modalContent, () => inputName.focus());

            // Simpan nama & avatar
            function showError(msg) { errorMsg.textContent = msg; errorBox.classList.remove('hidden'); }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const nameVal = inputName.value.trim();
                const selectedAvatar = document.querySelector('input[name="avatar"]:checked')?.value || 'avatar_cowo_1';
                if (nameVal.length < 2) { showError('Nama minimal 2 karakter.'); shakeElement(modalContent); return; }

                btnSubmit.disabled = true;
                btnText.classList.add('hidden');
                btnSpinner.classList.remove('hidden');
                btnSpinner.classList.add('flex');
                errorBox.classList.add('hidden');

                try {
                    const response = await fetch(registerUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                        body: JSON.stringify({ student_name: nameVal, avatar: selectedAvatar })
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success) throw new Error(data.message || 'Gagal menyimpan profil.');

                    playerNameDisplay.textContent = data.data.student_name;
                    const resAvatar = data.data.avatar || selectedAvatar;
                    if (playerAvatarImg) playerAvatarImg.src = `/avatars/${resAvatar.endsWith('.png') ? resAvatar : resAvatar + '.png'}`;
                    statusConnectionText.textContent = 'Terhubung ke kelas';
                    bump(playerCard);

                    if (data.data && data.data.team) {
                        currentMyTeam = data.data.team;
                        updatePlayerTeamBadge(currentMyTeam);
                    }
                    closePanel(modal, modalContent);
                    checkGameStatus();
                } catch (err) {
                    showError(err.message);
                    shakeElement(modalContent);
                } finally {
                    btnSubmit.disabled = false;
                    btnText.classList.remove('hidden');
                    btnSpinner.classList.add('hidden');
                    btnSpinner.classList.remove('flex');
                }
            });

            // Kelompok
            function updatePlayerTeamBadge(teamId) {
                if (!teamId || !playerTeamBadgeBox) return;
                const g = groupInfo(teamId);
                playerTeamDot.style.background = g.hex;
                playerTeamName.textContent = g.name;
                playerTeamBadgeBox.classList.remove('hidden');
                playerTeamBadgeBox.classList.add('flex');
            }
            function hidePlayerTeamBadge() {
                playerTeamBadgeBox?.classList.add('hidden');
                playerTeamBadgeBox?.classList.remove('flex');
            }
            function showChooseGroupModal() {
                if (!modalChooseGroup) return;
                if (lastGroupDivision) renderGroupChoiceCards(lastGroupDivision);
                openPanel(modalChooseGroup, modalChooseGroupContent);
            }
            function hideChooseGroupModal() {
                if (!modalChooseGroup || modalChooseGroup.classList.contains('hidden')) return;
                closePanel(modalChooseGroup, modalChooseGroupContent);
            }
            function showChooseGroupError(msg) { chooseGroupErrorMsg.textContent = msg; chooseGroupErrorBox.classList.remove('hidden'); }
            function hideChooseGroupError() { chooseGroupErrorBox?.classList.add('hidden'); }

            btnChangeGroup?.addEventListener('click', () => { userManuallyClosedModal = false; showChooseGroupModal(); });
            btnCloseChooseGroup?.addEventListener('click', () => { userManuallyClosedModal = true; hideChooseGroupModal(); });
            modalChooseGroup?.addEventListener('click', (e) => {
                if (e.target === modalChooseGroup && currentMyTeam) { userManuallyClosedModal = true; hideChooseGroupModal(); }
            });

            function renderGroupChoiceCards(groupDivision) {
                if (!groupChoiceCards || !groupDivision || !groupDivision.groups) return;
                let totalStudents = 0, minCap = 999, maxCap = 0;
                groupDivision.groups.forEach(g => {
                    totalStudents += g.current_count || 0;
                    const cap = g.max_capacity || 0;
                    minCap = Math.min(minCap, cap);
                    maxCap = Math.max(maxCap, cap);
                });
                lblTotalStudents.textContent = `${totalStudents} siswa`;
                lblQuotaInfo.textContent = minCap === maxCap ? `maks ${minCap} per kelompok` : `maks ${minCap}–${maxCap} per kelompok`;

                groupChoiceCards.innerHTML = groupDivision.groups.map(group => {
                    const gid = Number(group.id);
                    const info = groupInfo(gid);
                    const isMine = currentMyTeam === gid;
                    const count = group.current_count || 0;
                    const cap = group.max_capacity || 10;
                    const isFull = count >= cap && !isMine;
                    const pct = Math.min(100, Math.round((count / Math.max(1, cap)) * 100));
                    const border = isMine ? 'border-2 border-school bg-school-tint/60' : 'border border-line';
                    const action = isMine
                        ? `<button type="button" disabled class="ui-btn ui-btn-secondary ui-btn-sm w-full">Kelompokmu</button>`
                        : isFull
                            ? `<button type="button" disabled class="ui-btn ui-btn-secondary ui-btn-sm w-full">Penuh</button>`
                            : `<button type="button" onclick="window.selectGameGroup(${gid})" class="ui-btn ui-btn-primary ui-btn-sm w-full">Pilih</button>`;
                    return `
                        <div class="flex flex-col gap-3 rounded-xl p-4 ${border} ${isFull ? 'opacity-60' : ''}">
                            <div class="flex items-center gap-2">
                                <span class="team-dot" style="background:${esc(info.hex)}"></span>
                                <span class="flex-1 truncate text-sm font-bold text-ink">${esc(group.name || info.name)}</span>
                                <span class="num text-[13px] font-semibold ${isFull ? 'text-danger' : 'text-ink-2'}">${count}/${cap}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-sheet-muted" aria-hidden="true">
                                <div class="h-full rounded-full" style="width:${pct}%;background:${isFull ? 'rgb(var(--c-danger))' : esc(info.hex)}"></div>
                            </div>
                            ${action}
                        </div>`;
                }).join('');
            }

            window.selectGameGroup = async function (teamId) {
                if (isChoosingGroup) return;
                isChoosingGroup = true;
                hideChooseGroupError();
                try {
                    const response = await fetch(chooseGroupUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                        body: JSON.stringify({ team: teamId })
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success) throw new Error(data.message || 'Gagal memilih kelompok.');
                    currentMyTeam = data.team;
                    updatePlayerTeamBadge(currentMyTeam);
                    bump(playerCard);
                    userManuallyClosedModal = false;
                    hideChooseGroupModal();
                } catch (err) {
                    showChooseGroupError(err.message);
                    shakeElement(modalChooseGroupContent);
                    checkGameStatus();
                } finally {
                    isChoosingGroup = false;
                }
            };

            function handleGroupDivisionSync(groupDivision, myTeam) {
                if (myTeam !== undefined && myTeam !== null) currentMyTeam = myTeam;
                if (groupDivision && groupDivision.is_active) {
                    lastGroupDivision = groupDivision;
                    currentMyTeam ? updatePlayerTeamBadge(currentMyTeam) : hidePlayerTeamBadge();
                    if (groupDivision.mode === 'student_choice') {
                        btnChangeGroup?.classList.remove('hidden');
                        if (modalChooseGroup && !modalChooseGroup.classList.contains('hidden')) {
                            renderGroupChoiceCards(groupDivision);
                        } else if (!currentMyTeam && !userManuallyClosedModal) {
                            showChooseGroupModal();
                        }
                    } else {
                        btnChangeGroup?.classList.add('hidden');
                        hideChooseGroupModal();
                    }
                } else {
                    lastGroupDivision = null;
                    currentMyTeam = null;
                    hidePlayerTeamBadge();
                    btnChangeGroup?.classList.add('hidden');
                    hideChooseGroupModal();
                }
            }

            if (currentMyTeam) updatePlayerTeamBadge(currentMyTeam);

            // Pantau status sesi (mulai, dikeluarkan, selesai, pembagian kelompok)
            async function checkGameStatus() {
                try {
                    const res = await fetch(statusUrl, { credentials: 'same-origin' });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.status === 'playing') {
                        window.location.href = "{{ url('/game/' . $session->room_code . '/play') }}";
                    } else if (data.status === 'kicked' || data.is_kicked) {
                        alert(data.message || 'Kamu dikeluarkan dari ruang kuis oleh guru karena nama tidak sesuai.');
                        window.location.href = "{{ url('/join?pin=' . $session->room_code) }}";
                    } else if (data.status === 'finished') {
                        alert('Sesi kuis ini sudah diakhiri oleh guru.');
                        window.location.href = "{{ url('/') }}";
                    } else {
                        handleGroupDivisionSync(data.group_division, data.my_team);
                    }
                } catch (error) {
                    console.error('Gagal memeriksa status game:', error);
                }
            }

            const interval = setInterval(checkGameStatus, 2500);
            window.addEventListener('beforeunload', () => clearInterval(interval));
        });
    </script>
</body>
</html>
