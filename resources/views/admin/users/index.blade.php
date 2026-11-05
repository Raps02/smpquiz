@extends('layouts.dashboard')

@section('title', 'Kelola akun - Administrator')
@section('page_title', 'Kelola akun')
@section('page_subtitle', 'Akun guru dan admin, beserta mata pelajaran yang diampu')

@section('content')
@php
    $activeRole = request('role');
    $roleTabs = [null => ['Semua', $totalUsers], 'guru' => ['Guru', $totalTeachers], 'admin' => ['Admin', $totalAdmins]];
@endphp
<div class="space-y-6">

    <section aria-label="Ringkasan" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @include('partials.stat-card', ['label' => 'Total akun', 'value' => $totalUsers, 'caption' => 'Pengguna', 'icon' => 'users', 'tone' => 'slate'])
        @include('partials.stat-card', ['label' => 'Guru pengampu', 'value' => $totalTeachers, 'caption' => 'Terdaftar', 'icon' => 'user-check', 'tone' => 'green'])
        @include('partials.stat-card', ['label' => 'Administrator', 'value' => $totalAdmins, 'caption' => 'Admin', 'icon' => 'shield', 'tone' => 'amber'])
        @include('partials.stat-card', ['label' => 'Guru aktif', 'value' => $activeTeachers, 'caption' => 'Punya sesi', 'icon' => 'activity', 'tone' => 'violet'])
    </section>

    @if($pendingRequests->isNotEmpty())
        <section class="rounded-2xl border border-marker/60 bg-marker-tint p-4 sm:p-5" aria-labelledby="pendingTitle">
            <h2 id="pendingTitle" class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="inbox"></i></span><span>Pengajuan mata pelajaran <span class="num font-semibold text-ink-2">({{ $pendingRequests->count() }})</span></span></h2>
            <p class="mt-0.5 text-sm text-ink-2">Setujui agar guru bisa langsung membuat paket soal untuk mapel tersebut.</p>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach($pendingRequests as $req)
                    <div class="flex flex-col rounded-xl border border-line bg-sheet p-4">
                        <div class="flex items-start justify-between gap-2">
                            <p class="truncate font-semibold text-ink">{{ $req->teacher_name }}</p>
                            <p class="shrink-0 text-[12px] text-ink-3">{{ \Carbon\Carbon::parse($req->created_at)->diffForHumans() }}</p>
                        </div>
                        <p class="mt-1 text-sm text-ink-2">{{ $req->subject_name }}{{ $req->subject_code ? ' (' . $req->subject_code . ')' : '' }}</p>
                        @if($req->notes)
                            <p class="mt-2 rounded-lg bg-sheet-muted px-3 py-2 text-[13px] text-ink-2">{{ $req->notes }}</p>
                        @endif
                        <div class="mt-4 flex gap-2">
                            <form action="{{ route('admin.subject_requests.approve', [$req->user_id, $req->subject_id]) }}" method="POST" class="flex-1">
                                @csrf
                                <button type="submit" class="ui-btn ui-btn-primary ui-btn-sm w-full">Setujui</button>
                            </form>
                            <button type="button" class="btnRejectRequest ui-btn ui-btn-ghost ui-btn-sm text-danger"
                                    data-action="{{ route('admin.subject_requests.reject', [$req->user_id, $req->subject_id]) }}"
                                    data-subject="{{ $req->subject_name }}" data-teacher="{{ $req->teacher_name }}">Tolak</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between lg:border-b lg:border-line">
        <nav class="ui-tabs lg:border-0" aria-label="Peran">
            @foreach($roleTabs as $rKey => [$rLabel, $rCount])
                @php $on = ($activeRole ?: null) === ($rKey ?: null); @endphp
                <a href="{{ route('admin.users.index', array_filter(['role' => $rKey, 'search' => request('search')])) }}" @if($on) aria-current="page" @endif
                   class="-mb-px flex min-h-[44px] items-center gap-1.5 border-b-2 px-3 text-sm font-semibold {{ $on ? 'border-school text-ink' : 'border-transparent text-ink-3 hover:text-ink' }}">
                    {{ $rLabel }} <span class="num text-[13px] font-normal text-ink-3">{{ $rCount }}</span>
                </a>
            @endforeach
        </nav>
        <div class="flex gap-2 lg:pb-3">
            <form action="{{ route('admin.users.index') }}" method="GET" class="flex-1 lg:w-72" role="search">
                @if($activeRole)<input type="hidden" name="role" value="{{ $activeRole }}">@endif
                <label for="searchUserInput" class="sr-only">Cari akun</label>
                <input type="search" id="searchUserInput" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, atau mapel" class="ui-input">
            </form>
            <button type="button" id="btnOpenImportTeachers" class="ui-btn ui-btn-secondary shrink-0"><span class="sm:hidden">Impor</span><span class="hidden sm:inline">Impor dari Excel</span></button>
            <button type="button" id="btnOpenAddUserModal" class="ui-btn ui-btn-primary shrink-0">Tambah akun</button>
        </div>
    </div>

    @if($users->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            <p class="text-sm font-semibold text-ink">Tidak ada akun yang cocok</p>
            <p class="mt-1 text-sm text-ink-3">Ubah kata kunci atau filter peran.</p>
            @if(request('search') || $activeRole)
                <a href="{{ route('admin.users.index') }}" class="ui-btn ui-btn-secondary ui-btn-sm mt-4">Hapus filter</a>
            @endif
        </div>
    @else
        @php
            $subjectsOf = function ($usr) {
                return $usr->role === 'admin' ? 'Semua mata pelajaran' : ($usr->approvedSubjects->pluck('name')->join(', ') ?: 'Belum ada mapel');
            };
        @endphp

        <div class="ui-card hidden overflow-hidden lg:block">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-[13px] text-ink-3">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Nama</th>
                            <th scope="col" class="px-5 py-3 font-medium">Peran</th>
                            <th scope="col" class="px-5 py-3 font-medium">Mata pelajaran</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Paket soal</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Sesi</th>
                            <th scope="col" class="px-5 py-3 font-medium">Terdaftar</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($users as $usr)
                            <tr class="hover:bg-sheet-muted/60">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $usr->avatar_url }}" alt="" class="h-9 w-9 shrink-0 rounded-full border border-line object-cover">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink">{{ $usr->name }}@if($usr->id === Auth::id()) <span class="ui-badge ui-badge-green ml-1">Anda</span>@endif</p>
                                            <p class="truncate text-[13px] text-ink-3">{{ $usr->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5"><span class="ui-badge {{ $usr->role === 'admin' ? 'ui-badge-marker' : '' }}">{{ $usr->role === 'admin' ? 'Administrator' : 'Guru' }}</span></td>
                                <td class="max-w-[260px] px-5 py-3.5 text-ink-2">
                                    <span class="line-clamp-2">{{ $subjectsOf($usr) }}</span>
                                    @if($usr->role !== 'admin' && $usr->pendingSubjects->isNotEmpty())
                                        <span class="text-[12px] font-semibold text-ink-3">+{{ $usr->pendingSubjects->count() }} menunggu persetujuan</span>
                                    @endif
                                </td>
                                <td class="num px-5 py-3.5 text-right text-ink-2">{{ $usr->quizzes_count }}</td>
                                <td class="num px-5 py-3.5 text-right text-ink-2">{{ $usr->sessions_count }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-ink-2">{{ $usr->created_at ? $usr->created_at->format('d M Y') : '–' }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">@include('admin.users.partials.row-actions', ['usr' => $usr])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <ul class="space-y-3 lg:hidden">
            @foreach($users as $usr)
                <li class="ui-card p-4">
                    <div class="flex items-start gap-3">
                        <img src="{{ $usr->avatar_url }}" alt="" class="h-10 w-10 shrink-0 rounded-full border border-line object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-ink">{{ $usr->name }}@if($usr->id === Auth::id()) <span class="ui-badge ui-badge-green ml-1">Anda</span>@endif</p>
                            <p class="truncate text-[13px] text-ink-3">{{ $usr->email }}</p>
                        </div>
                        <span class="ui-badge shrink-0 {{ $usr->role === 'admin' ? 'ui-badge-marker' : '' }}">{{ $usr->role === 'admin' ? 'Admin' : 'Guru' }}</span>
                    </div>
                    <p class="mt-3 text-sm text-ink-2">{{ $subjectsOf($usr) }}</p>
                    <p class="mt-0.5 text-[13px] text-ink-3"><span class="num">{{ $usr->quizzes_count }}</span> paket soal · <span class="num">{{ $usr->sessions_count }}</span> sesi @if($usr->role !== 'admin' && $usr->pendingSubjects->isNotEmpty()) · {{ $usr->pendingSubjects->count() }} pengajuan @endif</p>
                    <div class="mt-3 flex justify-end">@include('admin.users.partials.row-actions', ['usr' => $usr])</div>
                </li>
            @endforeach
        </ul>

        @if($users->hasPages())
            <div>{{ $users->links() }}</div>
        @endif
    @endif
</div>

{{-- Pola modal: bottom sheet di HP, tengah di layar besar --}}
@php
    $overlay = 'fixed inset-0 z-50 hidden items-end justify-center opacity-0 transition-opacity duration-200 sm:items-center sm:p-6 [&:not(.hidden)]:flex';
    $card = 'relative z-10 flex max-h-[92vh] w-full scale-95 flex-col overflow-hidden rounded-t-2xl border border-line bg-sheet shadow-2xl transition-transform duration-200 sm:rounded-2xl';
@endphp

<!-- Modal: tambah akun -->
<div id="modalAddUser" class="{{ $overlay }}" role="dialog" aria-modal="true" aria-labelledby="addUserTitle">
    <div class="modalBackdrop absolute inset-0 bg-black/50"></div>
    <div id="modalAddUserCard" class="{{ $card }} max-w-lg">
        <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
            <h3 id="addUserTitle" class="text-lg font-bold text-ink">Tambah akun</h3>
            <button type="button" class="btnTutupAddUser ui-btn ui-btn-ghost ui-btn-icon" aria-label="Tutup"><i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i></button>
        </div>
        <form action="{{ route('admin.users.store') }}" method="POST" class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
            @csrf
            <div>
                <label for="addUserName" class="ui-label">Nama lengkap dan gelar</label>
                <input type="text" id="addUserName" name="name" required placeholder="Contoh: Budi Santoso, S.Pd." class="ui-input">
            </div>
            <div>
                <label for="addUserEmail" class="ui-label">Email</label>
                <input type="email" id="addUserEmail" name="email" required placeholder="nama@sekolah.sch.id" class="ui-input">
            </div>
            <div>
                <label for="addUserRole" class="ui-label">Peran</label>
                <select id="addUserRole" name="role" required class="ui-select">
                    <option value="guru" selected>Guru (membuat kuis, 1 sesi aktif)</option>
                    <option value="admin">Administrator (akses penuh, banyak sesi)</option>
                </select>
            </div>
            <fieldset>
                <legend class="ui-label">Mata pelajaran yang diampu</legend>
                <div class="grid max-h-40 grid-cols-1 gap-1 overflow-y-auto rounded-lg border border-line p-2 sm:grid-cols-2">
                    @forelse($allSubjects as $subj)
                        <label class="flex min-h-[40px] cursor-pointer items-center gap-2.5 rounded-md px-2 text-sm text-ink hover:bg-sheet-muted">
                            <input type="checkbox" name="subject_ids[]" value="{{ $subj->id }}" class="h-4 w-4 shrink-0 accent-[rgb(var(--c-green))]">
                            <span class="truncate">{{ $subj->name }}</span>
                        </label>
                    @empty
                        <p class="col-span-full px-2 py-1 text-sm text-ink-3">Belum ada mata pelajaran.</p>
                    @endforelse
                </div>
            </fieldset>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="addUserPassword" class="ui-label">Kata sandi <span class="font-normal text-ink-3">(opsional)</span></label>
                    <input type="password" id="addUserPassword" name="password" minlength="8" autocomplete="new-password" class="ui-input">
                </div>
                <div>
                    <label for="addUserPassword2" class="ui-label">Ulangi kata sandi</label>
                    <input type="password" id="addUserPassword2" name="password_confirmation" minlength="8" autocomplete="new-password" class="ui-input">
                </div>
            </div>
            <p class="ui-hint -mt-1">Kosongkan agar guru membuat kata sandi sendiri lewat tautan yang dikirim ke emailnya. Jika diisi (minimal 8 karakter), guru wajib menggantinya saat pertama masuk.</p>
            <div class="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
                <button type="button" class="btnTutupAddUser ui-btn ui-btn-ghost">Batal</button>
                <button type="submit" class="ui-btn ui-btn-primary">Buat akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: ubah akun -->
<div id="modalEditUser" class="{{ $overlay }}" role="dialog" aria-modal="true" aria-labelledby="editUserTitle">
    <div class="modalBackdrop absolute inset-0 bg-black/50"></div>
    <div id="modalEditUserCard" class="{{ $card }} max-w-lg">
        <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
            <h3 id="editUserTitle" class="text-lg font-bold text-ink">Ubah akun</h3>
            <button type="button" class="btnTutupEditUser ui-btn ui-btn-ghost ui-btn-icon" aria-label="Tutup"><i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i></button>
        </div>
        <form id="formEditUser" method="POST" class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
            @csrf
            @method('PUT')
            <div>
                <label for="editUserName" class="ui-label">Nama lengkap dan gelar</label>
                <input type="text" id="editUserName" name="name" required class="ui-input">
            </div>
            <div>
                <label for="editUserEmail" class="ui-label">Email</label>
                <input type="email" id="editUserEmail" name="email" required class="ui-input">
            </div>
            <div>
                <label for="editUserRole" class="ui-label">Peran</label>
                <select id="editUserRole" name="role" required class="ui-select">
                    <option value="guru">Guru</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            <fieldset>
                <legend class="ui-label">Mata pelajaran yang diampu</legend>
                <div id="editSubjectsContainer" class="grid max-h-40 grid-cols-1 gap-1 overflow-y-auto rounded-lg border border-line p-2 sm:grid-cols-2">
                    @foreach($allSubjects as $subj)
                        <label class="flex min-h-[40px] cursor-pointer items-center gap-2.5 rounded-md px-2 text-sm text-ink hover:bg-sheet-muted">
                            <input type="checkbox" name="subject_ids[]" value="{{ $subj->id }}" class="edit-subject-cb h-4 w-4 shrink-0 accent-[rgb(var(--c-green))]">
                            <span class="truncate">{{ $subj->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <p class="ui-label">Atur ulang kata sandi <span class="font-normal text-ink-3">(kosongkan jika tidak diubah)</span></p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="editUserPassword" class="sr-only">Kata sandi baru</label>
                        <input type="password" id="editUserPassword" name="password" minlength="8" autocomplete="new-password" placeholder="Kata sandi baru" class="ui-input">
                    </div>
                    <div>
                        <label for="editUserPassword2" class="sr-only">Ulangi kata sandi baru</label>
                        <input type="password" id="editUserPassword2" name="password_confirmation" minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi" class="ui-input">
                    </div>
                </div>
                <p class="ui-hint mt-1.5">Setelah diatur ulang, pemilik akun wajib menggantinya saat masuk berikutnya.</p>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
                <button type="button" class="btnTutupEditUser ui-btn ui-btn-ghost">Batal</button>
                <button type="submit" class="ui-btn ui-btn-primary">Simpan perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: hapus akun -->
<div id="modalDeleteUser" class="{{ $overlay }}" role="dialog" aria-modal="true" aria-labelledby="deleteUserTitle">
    <div class="modalBackdrop absolute inset-0 bg-black/50"></div>
    <div id="modalDeleteUserCard" class="{{ $card }} max-w-md p-6">
        <h3 id="deleteUserTitle" class="text-lg font-bold text-ink">Hapus akun?</h3>
        <p class="mt-2 text-sm text-ink-2">Akun <strong id="deleteUserName" class="text-ink"></strong> akan dihapus. Paket soal dan sesinya dialihkan ke akun admin, jadi nilai siswa tetap tersimpan.</p>
        <form id="formDeleteUser" method="POST" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            @csrf
            @method('DELETE')
            <button type="button" class="btnTutupDeleteUser ui-btn ui-btn-ghost">Batal</button>
            <button type="submit" class="ui-btn ui-btn-danger">Hapus akun</button>
        </form>
    </div>
</div>

<!-- Modal: tolak pengajuan -->
<div id="modalRejectSubjectRequest" class="{{ $overlay }}" role="dialog" aria-modal="true" aria-labelledby="rejectTitle">
    <div class="modalBackdrop absolute inset-0 bg-black/50"></div>
    <div id="modalRejectSubjectRequestCard" class="{{ $card }} max-w-md p-6">
        <h3 id="rejectTitle" class="text-lg font-bold text-ink">Tolak pengajuan?</h3>
        <p class="mt-2 text-sm text-ink-2">Pengajuan <strong id="rejectSubjectName" class="text-ink"></strong> dari <strong id="rejectTeacherName" class="text-ink"></strong> akan ditolak. Guru bisa mengajukan lagi dari halaman Pengaturan.</p>
        <form id="formRejectSubjectRequest" method="POST" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            @csrf
            <button type="button" class="btnTutupRejectSubjectRequest ui-btn ui-btn-ghost">Batal</button>
            <button type="submit" class="ui-btn ui-btn-danger">Tolak pengajuan</button>
        </form>
    </div>
</div>

@include('admin.users.partials.import-modal')

@push('scripts')
@include('admin.partials.modal-script')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const bindModal = window.bindAdminModal;

        bindModal('modalAddUser', 'modalAddUserCard', '#btnOpenAddUserModal', '.btnTutupAddUser');

        bindModal('modalEditUser', 'modalEditUserCard', '.btnEditUser', '.btnTutupEditUser');
        document.querySelectorAll('.btnEditUser').forEach(btn => {
            btn.addEventListener('click', () => {
                let subjectIds = [];
                try { subjectIds = JSON.parse(btn.dataset.subjects) || []; } catch (e) {}
                const form = document.getElementById('formEditUser');
                if (form) form.action = `/admin/users/${btn.dataset.id}`;
                document.getElementById('editUserName').value = btn.dataset.name || '';
                document.getElementById('editUserEmail').value = btn.dataset.email || '';
                document.getElementById('editUserRole').value = btn.dataset.role || 'guru';
                document.querySelectorAll('.edit-subject-cb').forEach(cb => { cb.checked = subjectIds.includes(parseInt(cb.value, 10)); });
            });
        });

        bindModal('modalDeleteUser', 'modalDeleteUserCard', '.btnDeleteUser', '.btnTutupDeleteUser');
        document.querySelectorAll('.btnDeleteUser').forEach(btn => {
            btn.addEventListener('click', () => {
                const form = document.getElementById('formDeleteUser');
                if (form) form.action = `/admin/users/${btn.dataset.id}`;
                document.getElementById('deleteUserName').textContent = btn.dataset.name || '';
            });
        });

        bindModal('modalRejectSubjectRequest', 'modalRejectSubjectRequestCard', '.btnRejectRequest', '.btnTutupRejectSubjectRequest');
        document.querySelectorAll('.btnRejectRequest').forEach(btn => {
            btn.addEventListener('click', () => {
                const form = document.getElementById('formRejectSubjectRequest');
                if (form) form.action = btn.dataset.action;
                document.getElementById('rejectSubjectName').textContent = btn.dataset.subject || '';
                document.getElementById('rejectTeacherName').textContent = btn.dataset.teacher || '';
            });
        });
    });
</script>
@include('admin.users.partials.import-script')
@endpush
@endsection
