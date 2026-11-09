@extends('layouts.dashboard')

@section('title', 'Pengaturan')
@section('page_title', 'Pengaturan akun')
@section('page_subtitle', 'Profil, kata sandi, dan preferensi sesi')

@push('styles')
<style>
    .tab-settings-btn[aria-selected="true"] { border-color: rgb(var(--c-green)); color: rgb(var(--c-ink)); }
</style>
@endpush

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    @foreach(['success' => 'border-school', 'warning' => 'border-marker', 'info' => 'border-line-strong'] as $flashKey => $flashBorder)
        @if(session($flashKey))
            <div class="flex items-start justify-between gap-3 rounded-lg border border-l-4 border-line {{ $flashBorder }} bg-sheet px-4 py-3" role="status">
                <p class="text-sm text-ink">{{ session($flashKey) }}</p>
                <button type="button" onclick="this.parentElement.remove()" class="ui-btn ui-btn-ghost ui-btn-icon -my-1.5 -mr-2" aria-label="Tutup pesan">
                    <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
                </button>
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div class="rounded-lg border border-l-4 border-line border-l-danger bg-sheet px-4 py-3" role="alert">
            <p class="text-sm font-semibold text-ink">Periksa kembali isian berikut:</p>
            <ul class="mt-1 list-inside list-disc text-sm text-danger">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="ui-tabs" role="tablist" aria-label="Bagian pengaturan">
        @foreach(['tabProfile' => 'Profil', 'tabSecurity' => 'Kata sandi', 'tabPreferences' => 'Preferensi sesi'] as $tabId => $tabLabel)
            <button type="button" role="tab" data-tab="{{ $tabId }}" aria-controls="{{ $tabId }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    class="tab-settings-btn -mb-px min-h-[44px] shrink-0 border-b-2 border-transparent px-3 text-sm font-semibold text-ink-3 hover:text-ink">{{ $tabLabel }}</button>
        @endforeach
    </div>

    <!-- Profil -->
    <section id="tabProfile" role="tabpanel" class="tab-content ui-card p-5 sm:p-7">
        <h2 class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="user-round"></i></span>Informasi pribadi</h2>

        <form action="{{ route('settings.profile.update') }}" method="POST" enctype="multipart/form-data" id="formProfile" class="mt-5 space-y-6">
            @csrf

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <img id="avatarPreviewImg" src="{{ $user->avatar_url }}" alt="Foto profil {{ $user->name }}" class="h-20 w-20 shrink-0 rounded-full border border-line object-cover">
                <div class="min-w-0 space-y-2">
                    <input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/jpg,image/webp,image/gif" class="sr-only" tabindex="-1">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="btnPickAvatarOverlay" onclick="document.getElementById('avatarInput').click()" class="ui-btn ui-btn-secondary ui-btn-sm">Ganti foto</button>
                        @if($user->avatar)
                            <button type="button" id="btnDeleteAvatar" class="ui-btn ui-btn-ghost ui-btn-sm text-danger">Hapus foto</button>
                        @endif
                    </div>
                    <p id="fileChosenBadge" class="hidden text-[13px] font-semibold text-school"><span id="fileChosenName">Foto baru dipilih</span>. Klik Simpan profil untuk memakainya.</p>
                    <p class="ui-hint">JPG, PNG, WEBP, atau GIF. Maksimal 2 MB.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="inputName" class="ui-label">Nama lengkap</label>
                    <input type="text" id="inputName" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name" class="ui-input">
                </div>
                <div>
                    <p class="ui-label">Email masuk</p>
                    {{-- Email tidak bisa diedit langsung; penggantian lewat formulir khusus (wajib kata sandi) --}}
                    <div class="flex min-h-[44px] items-center justify-between gap-3 rounded-lg border border-line bg-sheet-muted px-3 py-2">
                        <span id="currentEmailText" class="min-w-0 truncate text-sm font-semibold text-ink" title="{{ $user->email }}">{{ $user->email }}</span>
                        <button type="button" id="btnOpenChangeEmail" class="shrink-0 text-sm font-semibold text-school hover:underline">Ganti email</button>
                    </div>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between gap-3">
                    <p class="ui-label mb-0">Mata pelajaran</p>
                    @if($user->role === 'guru')
                        <button type="button" id="btnOpenRequestSubjectModal" class="text-sm font-semibold text-school hover:underline">Ajukan mata pelajaran</button>
                    @endif
                </div>
                <div class="mt-2 flex flex-wrap gap-2">
                    @if($user->role === 'admin')
                        <p class="text-sm text-ink-2">Administrator dapat memakai semua mata pelajaran.</p>
                    @else
                        @forelse($approvedSubjects as $subj)
                            <span class="ui-badge ui-badge-green">{{ $subj->name }}{{ $subj->code ? ' (' . $subj->code . ')' : '' }}</span>
                        @empty
                            @if($pendingSubjects->isEmpty())
                                <p class="text-sm text-ink-3">Belum ada mata pelajaran. Ajukan agar bisa membuat paket soal.</p>
                            @endif
                        @endforelse
                        @foreach($pendingSubjects as $subj)
                            <span class="ui-badge ui-badge-marker gap-1.5" title="Menunggu persetujuan admin">
                                {{ $subj->name }} · menunggu
                                <button type="button" onclick="if(confirm('Batalkan pengajuan mata pelajaran {{ $subj->name }}?')) document.getElementById('formCancelSubject_{{ $subj->id }}').submit();" class="-mr-1 rounded p-0.5 hover:text-danger" aria-label="Batalkan pengajuan {{ $subj->name }}">
                                    <i data-lucide="x" class="h-3 w-3" aria-hidden="true"></i>
                                </button>
                            </span>
                        @endforeach
                    @endif
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[13px] text-ink-3">Peran: {{ $user->role === 'admin' ? 'Administrator' : 'Guru' }}</p>
                <button type="submit" class="ui-btn ui-btn-primary">Simpan profil</button>
            </div>
        </form>

        @if($user->avatar)
            <form id="formDestroyAvatar" action="{{ route('settings.avatar.destroy') }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </section>

    <!-- Kata sandi -->
    <section id="tabSecurity" role="tabpanel" class="tab-content ui-card hidden p-5 sm:p-7">
        <h2 class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="key-round"></i></span>Ubah kata sandi</h2>
        <p class="mt-1 text-sm text-ink-3">Minimal 8 karakter, gabungan huruf dan angka.</p>
        @if($user->must_change_password)
            <p class="mt-4 rounded-lg border border-l-4 border-line border-l-marker bg-marker-tint px-3.5 py-2.5 text-sm text-ink" role="status">
                Kata sandi Anda masih yang diberikan admin. Masukkan kata sandi itu di kolom pertama, lalu buat kata sandi baru milik Anda sendiri.
            </p>
        @endif

        <form action="{{ route('settings.password.update') }}" method="POST" class="mt-5 max-w-md space-y-4" id="formSecurity">
            @csrf
            <div>
                <label for="currentPassword" class="ui-label">Kata sandi saat ini</label>
                <input type="password" id="currentPassword" name="current_password" required autocomplete="current-password" class="ui-input">
            </div>
            <div>
                <label for="newPassword" class="ui-label">Kata sandi baru</label>
                <input type="password" id="newPassword" name="password" required autocomplete="new-password" class="ui-input">
            </div>
            <div>
                <label for="confirmPassword" class="ui-label">Ulangi kata sandi baru</label>
                <input type="password" id="confirmPassword" name="password_confirmation" required autocomplete="new-password" class="ui-input">
            </div>
            <div class="pt-2">
                <button type="submit" class="ui-btn ui-btn-primary">Ubah kata sandi</button>
            </div>
        </form>
    </section>

    <!-- Preferensi -->
    <section id="tabPreferences" role="tabpanel" class="tab-content ui-card hidden p-5 sm:p-7">
        <h2 class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="sliders-horizontal"></i></span>Preferensi sesi</h2>
        <p class="mt-1 text-sm text-ink-3">Tersimpan di perangkat ini.</p>

        <div class="mt-4 divide-y divide-line">
            @foreach([
                ['prefMusic', 'Musik di lobi', 'Putar musik saat siswa menunggu.'],
                ['prefLeaderboard', 'Papan peringkat langsung', 'Tampilkan skor di proyektor setelah tiap soal.'],
                ['prefShuffle', 'Acak soal dan pilihan', 'Urutan berbeda untuk tiap siswa.'],
            ] as [$prefId, $prefTitle, $prefDesc])
                <label for="{{ $prefId }}" class="flex cursor-pointer items-center justify-between gap-4 py-4">
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink">{{ $prefTitle }}</span>
                        <span class="block text-[13px] text-ink-3">{{ $prefDesc }}</span>
                    </span>
                    <input type="checkbox" id="{{ $prefId }}" class="h-5 w-5 shrink-0 cursor-pointer accent-[rgb(var(--c-green))]" checked>
                </label>
            @endforeach
        </div>

        <div class="border-t border-line pt-5">
            <button type="button" id="btnSavePreferences" class="ui-btn ui-btn-primary">Simpan preferensi</button>
        </div>
    </section>

    <!-- Modal ganti email -->
    <div id="modalChangeEmail" class="fixed inset-0 z-50 hidden items-end justify-center bg-black/50 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="modalChangeEmailTitle">
        <div class="w-full max-w-md rounded-t-2xl border border-line bg-sheet p-5 shadow-2xl sm:rounded-2xl sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="modalChangeEmailTitle" class="text-lg font-bold text-ink">Ganti email</h3>
                    <p class="text-[13px] text-ink-3">Email ini dipakai untuk masuk dan menerima tautan lupa kata sandi.</p>
                </div>
                <button type="button" data-close-change-email class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Tutup">
                    <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                </button>
            </div>

            @if($errors->has('new_email') || $errors->has('email_current_password'))
                <p class="mt-4 rounded-lg border border-l-4 border-line border-l-danger bg-danger-tint px-3.5 py-2.5 text-sm font-semibold text-danger" role="alert">
                    {{ $errors->first('new_email') ?: $errors->first('email_current_password') }}
                </p>
            @endif

            <form action="{{ route('settings.email.update') }}" method="POST" class="mt-5 space-y-4" id="formChangeEmail">
                @csrf
                <div>
                    <p class="ui-label">Email sekarang</p>
                    <p class="text-sm font-semibold text-ink-2 break-all">{{ $user->email }}</p>
                </div>
                <div>
                    <label for="newEmail" class="ui-label">Email baru</label>
                    <input type="email" id="newEmail" name="new_email" value="{{ old('new_email') }}" required autocomplete="email" placeholder="nama@gmail.com" class="ui-input">
                </div>
                <div>
                    <label for="newEmailConfirm" class="ui-label">Ulangi email baru</label>
                    <input type="email" id="newEmailConfirm" name="new_email_confirmation" value="{{ old('new_email_confirmation') }}" required autocomplete="off" class="ui-input">
                    <p id="emailMatchHint" class="mt-1 hidden text-[13px] font-semibold" aria-live="polite"></p>
                </div>
                <div>
                    <label for="emailCurrentPassword" class="ui-label">Kata sandi saat ini</label>
                    <input type="password" id="emailCurrentPassword" name="email_current_password" required autocomplete="current-password" class="ui-input">
                    <p class="ui-hint mt-1">Untuk memastikan yang mengganti email adalah Anda sendiri.</p>
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" data-close-change-email class="ui-btn ui-btn-ghost">Batal</button>
                    <button type="submit" class="ui-btn ui-btn-primary">Simpan email baru</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal pengajuan mata pelajaran -->
    <div id="modalRequestSubject" class="fixed inset-0 z-50 hidden items-end justify-center bg-black/50 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="modalRequestSubjectTitle">
        <div class="w-full max-w-md rounded-t-2xl border border-line bg-sheet p-5 shadow-2xl sm:rounded-2xl sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="modalRequestSubjectTitle" class="text-lg font-bold text-ink">Ajukan mata pelajaran</h3>
                    <p class="text-[13px] text-ink-3">Admin akan meninjau pengajuan Anda.</p>
                </div>
                <button type="button" id="btnCloseRequestSubjectModal" class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Tutup">
                    <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                </button>
            </div>

            <form action="{{ route('settings.subject.request') }}" method="POST" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="requestSubjectId" class="ui-label">Mata pelajaran</label>
                    <select name="subject_id" id="requestSubjectId" required class="ui-select">
                        <option value="">Pilih mata pelajaran</option>
                        @foreach($allSubjects as $subj)
                            <option value="{{ $subj->id }}">{{ $subj->name }}{{ $subj->code ? ' (' . $subj->code . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="requestSubjectNotes" class="ui-label">Kelas yang diajar <span class="font-normal text-ink-3">(opsional)</span></label>
                    <textarea name="notes" id="requestSubjectNotes" rows="2" placeholder="Contoh: Kelas 7 dan 8" class="ui-textarea"></textarea>
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" id="btnCancelRequestSubject" class="ui-btn ui-btn-ghost">Batal</button>
                    <button type="submit" class="ui-btn ui-btn-primary">Kirim pengajuan</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($pendingSubjects as $subj)
        <form id="formCancelSubject_{{ $subj->id }}" action="{{ route('settings.subject.cancel', $subj->id) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Tab
        const tabBtns = document.querySelectorAll('.tab-settings-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        const showTab = (btn) => {
            tabBtns.forEach(b => b.setAttribute('aria-selected', b === btn ? 'true' : 'false'));
            tabContents.forEach(c => c.classList.toggle('hidden', c.id !== btn.dataset.tab));
        };
        tabBtns.forEach(btn => btn.addEventListener('click', () => showTab(btn)));
        @if($errors->has('current_password') || $errors->has('password') || $user->must_change_password || request('tab') === 'password')
            showTab(document.querySelector('[data-tab="tabSecurity"]'));
        @endif

        // Pratinjau foto
        const avatarInput = document.getElementById('avatarInput');
        const avatarPreviewImg = document.getElementById('avatarPreviewImg');
        const fileChosenBadge = document.getElementById('fileChosenBadge');
        const fileChosenName = document.getElementById('fileChosenName');

        avatarInput?.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                window.showToast ? window.showToast('Ukuran foto melebihi 2 MB.', 'error') : alert('Ukuran foto melebihi 2 MB.');
                this.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                avatarPreviewImg.src = e.target.result;
                fileChosenName.textContent = file.name;
                fileChosenBadge.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });

        // Hapus foto
        document.getElementById('btnDeleteAvatar')?.addEventListener('click', () => {
            if (confirm('Hapus foto profil dan kembali ke inisial nama?')) {
                document.getElementById('formDestroyAvatar')?.submit();
            }
        });

        // Preferensi (localStorage)
        const prefKeys = { music: 'prefMusic', leaderboard: 'prefLeaderboard', shuffle: 'prefShuffle' };
        try {
            const saved = JSON.parse(localStorage.getItem('smpquiz_user_preferences') || 'null');
            if (saved) Object.entries(prefKeys).forEach(([k, id]) => { const el = document.getElementById(id); if (el) el.checked = saved[k] !== false; });
        } catch (e) {}
        document.getElementById('btnSavePreferences')?.addEventListener('click', () => {
            const pref = {};
            Object.entries(prefKeys).forEach(([k, id]) => { pref[k] = !!document.getElementById(id)?.checked; });
            localStorage.setItem('smpquiz_user_preferences', JSON.stringify(pref));
            window.showToast?.('Preferensi disimpan.', 'success');
        });

        // Modal ganti email
        const modalEmail = document.getElementById('modalChangeEmail');
        const openModalEmail = () => { modalEmail?.classList.remove('hidden'); document.getElementById('newEmail')?.focus(); };
        const closeModalEmail = () => modalEmail?.classList.add('hidden');
        document.getElementById('btnOpenChangeEmail')?.addEventListener('click', openModalEmail);
        document.querySelectorAll('[data-close-change-email]').forEach(b => b.addEventListener('click', closeModalEmail));
        modalEmail?.addEventListener('click', (e) => { if (e.target === modalEmail) closeModalEmail(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModalEmail(); });
        // Penanda langsung: email baru & ulangannya sudah sama?
        const ne1 = document.getElementById('newEmail'), ne2 = document.getElementById('newEmailConfirm'), neHint = document.getElementById('emailMatchHint');
        const checkEmail = () => {
            if (!ne2.value) { neHint.classList.add('hidden'); return; }
            const same = ne1.value.trim().toLowerCase() === ne2.value.trim().toLowerCase();
            neHint.textContent = same ? '✓ Email sudah sama' : 'Email belum sama';
            neHint.className = 'mt-1 text-[13px] font-semibold ' + (same ? 'text-school' : 'text-danger');
        };
        ne1?.addEventListener('input', checkEmail); ne2?.addEventListener('input', checkEmail);
        @if($errors->has('new_email') || $errors->has('email_current_password'))
            openModalEmail();
        @endif

        // Modal pengajuan
        const modalRequest = document.getElementById('modalRequestSubject');
        const openModalRequest = () => { modalRequest?.classList.remove('hidden'); document.getElementById('requestSubjectId')?.focus(); };
        const closeModalRequest = () => modalRequest?.classList.add('hidden');
        document.getElementById('btnOpenRequestSubjectModal')?.addEventListener('click', openModalRequest);
        document.getElementById('btnCloseRequestSubjectModal')?.addEventListener('click', closeModalRequest);
        document.getElementById('btnCancelRequestSubject')?.addEventListener('click', closeModalRequest);
        modalRequest?.addEventListener('click', (e) => { if (e.target === modalRequest) closeModalRequest(); });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalRequest && !modalRequest.classList.contains('hidden')) closeModalRequest();
        });
    });
</script>
@endpush
