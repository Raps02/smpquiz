@extends('layouts.dashboard')

@section('title', 'Kelola Akun Guru & Admin - Administrator')
@section('page_title', 'Kelola Akun Pengajar')
@section('page_subtitle', 'Manajemen akun guru, penugasan mata pelajaran yang diampu, dan hak akses sistem')

@section('content')
<div class="space-y-6 pb-12">

    <!-- 1. BENTO STATS SUMMARY -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Stat A: Total Akun -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-800 flex items-center justify-center shrink-0">
                <i data-lucide="users" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Akun</p>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="text-2xl font-black text-slate-900 font-mono" data-counter="{{ $totalUsers }}">{{ $totalUsers }}</span>
                    <span class="text-xs text-slate-400 font-medium">Pengguna</span>
                </div>
            </div>
        </div>

        <!-- Stat B: Guru Pengampu -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center shrink-0">
                <i data-lucide="user-check" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Guru Pengampu</p>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="text-2xl font-black text-slate-900 font-mono" data-counter="{{ $totalTeachers }}">{{ $totalTeachers }}</span>
                    <span class="text-xs text-emerald-600 font-bold">Terdaftar</span>
                </div>
            </div>
        </div>

        <!-- Stat C: Administrator -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <i data-lucide="shield" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Administrator</p>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="text-2xl font-black text-slate-900 font-mono" data-counter="{{ $totalAdmins }}">{{ $totalAdmins }}</span>
                    <span class="text-xs text-amber-600 font-bold">Admin</span>
                </div>
            </div>
        </div>

        <!-- Stat D: Guru Aktif Mengajar -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                <i data-lucide="activity" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Guru Aktif Mengajar</p>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="text-2xl font-black text-slate-900 font-mono" data-counter="{{ $activeTeachers }}">{{ $activeTeachers }}</span>
                    <span class="text-xs text-purple-600 font-bold">Punya Sesi</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. ANTREAN PERSETUJUAN MATA PELAJARAN (JALUR 1: GURU REQUEST -> ADMIN APPROVE) -->
    @if($pendingRequests->isNotEmpty())
        <div class="p-5 sm:p-6 rounded-3xl bg-amber-50/80 border-2 border-amber-300 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <i data-lucide="inbox" class="w-5 h-5 stroke-[2.5]"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-amber-950">
                            Pengajuan Mata Pelajaran Guru ({{ $pendingRequests->count() }} Menunggu Persetujuan)
                        </h3>
                        <p class="text-xs text-amber-800 font-medium">
                            Guru mengajukan bidang studi untuk membuat kuis. Klik Setujui untuk mengaktifkan langsung tanpa menunggu.
                        </p>
                    </div>
                </div>
                <span class="text-xs font-extrabold px-3 py-1 rounded-full bg-amber-200 text-amber-900 w-fit">
                    Aksi Cepat 1-Klik
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 pt-1">
                @foreach($pendingRequests as $req)
                    <div class="bg-white p-4 rounded-2xl border border-amber-200 shadow-xs flex flex-col justify-between space-y-3">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-slate-900 truncate">{{ $req->teacher_name }}</span>
                                <span class="text-[10px] text-slate-400 font-semibold">{{ \Carbon\Carbon::parse($req->created_at)->diffForHumans() }}</span>
                            </div>

                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-brand-emerald border border-emerald-200 text-xs font-extrabold">
                                <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                                <span>{{ $req->subject_name }} {{ $req->subject_code ? '(' . $req->subject_code . ')' : '' }}</span>
                            </div>

                            @if($req->notes)
                                <p class="text-[11px] text-slate-600 italic bg-slate-50 p-2 rounded-xl border border-slate-100">
                                    "{{ $req->notes }}"
                                </p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                            <form action="{{ route('admin.subject_requests.approve', [$req->user_id, $req->subject_id]) }}" method="POST" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full min-h-[38px] px-3 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl shadow-xs inline-flex items-center justify-center gap-1.5 active:scale-95 transition-all">
                                    <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                                    <span>Setujui</span>
                                </button>
                            </form>

                            <button type="button" 
                                class="btnRejectRequest min-h-[38px] px-3 py-1.5 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-xs font-bold rounded-xl inline-flex items-center justify-center transition-colors"
                                data-action="{{ route('admin.subject_requests.reject', [$req->user_id, $req->subject_id]) }}"
                                data-subject="{{ $req->subject_name }}"
                                data-teacher="{{ $req->teacher_name }}">
                                <i data-lucide="x" class="w-3.5 h-3.5 stroke-[2.5]"></i>
                                <span>Tolak</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 3. ACTION BAR, FILTER & PENCARIAN -->
    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 bg-white p-3 sm:p-4 rounded-3xl border border-slate-200 shadow-xs">
        <!-- Tab Filter Role -->
        <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-2xl overflow-x-auto shrink-0">
            <a href="{{ route('admin.users.index', array_filter(['search' => request('search')])) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ !request('role') ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-900' }}">
                Semua ({{ $totalUsers }})
            </a>
            <a href="{{ route('admin.users.index', array_filter(['role' => 'guru', 'search' => request('search')])) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ request('role') === 'guru' ? 'bg-white text-brand-emerald shadow-xs' : 'text-slate-500 hover:text-slate-900' }}">
                Guru ({{ $totalTeachers }})
            </a>
            <a href="{{ route('admin.users.index', array_filter(['role' => 'admin', 'search' => request('search')])) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ request('role') === 'admin' ? 'bg-white text-amber-700 shadow-xs' : 'text-slate-500 hover:text-slate-900' }}">
                Admin ({{ $totalAdmins }})
            </a>
        </div>

        <div class="flex items-center gap-2.5">
            <form action="{{ route('admin.users.index') }}" method="GET" class="relative flex-1 sm:w-72">
                @if(request('role'))
                    <input type="hidden" name="role" value="{{ request('role') }}">
                @endif
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}" 
                    placeholder="Cari nama, email, mapel..."
                    class="w-full min-h-[44px] pl-10 pr-9 bg-slate-50 border border-slate-200 rounded-2xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald transition-all"
                >
                @if(request('search'))
                    <a href="{{ route('admin.users.index', array_filter(request()->except('search', 'page'))) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5" title="Hapus pencarian">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </a>
                @endif
            </form>

            <button 
                type="button" 
                id="btnOpenAddUserModal" 
                class="min-h-[44px] px-4 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold rounded-2xl text-xs sm:text-sm transition-transform active:scale-95 shadow-sm inline-flex items-center gap-2 shrink-0 cursor-pointer"
            >
                <i data-lucide="plus" class="w-4 h-4 stroke-[3]"></i>
                <span>Tambah Akun</span>
            </button>
        </div>
    </div>

    <!-- 4. TABEL DAFTAR PENGGUNA -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] font-bold uppercase tracking-wider">
                        <th class="py-4 px-6">Identitas Pengguna</th>
                        <th class="py-4 px-4">Peran</th>
                        <th class="py-4 px-4">Mata Pelajaran Diampu</th>
                        <th class="py-4 px-4 text-center">Bank Soal</th>
                        <th class="py-4 px-4 text-center">Sesi</th>
                        <th class="py-4 px-4">Terdaftar</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $usr)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $usr->avatar_url }}" alt="Avatar {{ $usr->name }}" class="w-10 h-10 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-extrabold text-slate-900 text-sm truncate flex items-center gap-1.5">
                                            {{ $usr->name }}
                                            @if($usr->id === Auth::id())
                                                <span class="text-[10px] font-black text-brand-emerald bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">Anda</span>
                                            @endif
                                        </p>
                                        <p class="text-[11px] font-medium text-slate-400 truncate mt-0.5">{{ $usr->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if($usr->role === 'admin')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 text-xs font-bold border border-amber-200">
                                        <i data-lucide="shield" class="w-3 h-3"></i>
                                        <span>Administrator</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-brand-emerald text-xs font-bold border border-emerald-200">
                                        <i data-lucide="user" class="w-3 h-3"></i>
                                        <span>Pengajar</span>
                                    </span>
                                @endif
                            </td>
                            <!-- Kolom Mata Pelajaran Diampu (Direct Assign Visibility) -->
                            <td class="py-4 px-4">
                                @if($usr->role === 'admin')
                                    <span class="text-[11px] font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
                                        Semua Mata Pelajaran
                                    </span>
                                @else
                                    <div class="flex flex-wrap gap-1 max-w-xs">
                                        @forelse($usr->approvedSubjects as $subj)
                                            <span class="text-[10px] font-extrabold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">
                                                {{ $subj->name }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-400 italic">Belum ada mapel</span>
                                        @endforelse

                                        @if($usr->pendingSubjects->isNotEmpty())
                                            <span class="text-[10px] font-bold text-amber-800 bg-amber-100 px-1.5 py-0.5 rounded border border-amber-300 animate-pulse" title="Ada pengajuan menunggu persetujuan">
                                                +{{ $usr->pendingSubjects->count() }} Pending
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $usr->quizzes_count > 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $usr->quizzes_count }} Soal
                                </span>
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $usr->sessions_count > 0 ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $usr->sessions_count }} Sesi
                                </span>
                            </td>
                            <td class="py-4 px-4 text-slate-500 text-xs whitespace-nowrap">
                                {{ $usr->created_at ? $usr->created_at->format('d M Y') : '-' }}
                            </td>
                            <td class="py-4 px-6 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Edit Button dengan data-subjects -->
                                    <button 
                                        type="button" 
                                        class="btnEditUser min-w-[36px] min-h-[36px] p-2 text-slate-600 hover:text-brand-emerald hover:bg-emerald-50 rounded-xl transition-colors border border-slate-200 cursor-pointer"
                                        title="Ubah Data Akun & Mapel"
                                        data-id="{{ $usr->id }}"
                                        data-name="{{ $usr->name }}"
                                        data-email="{{ $usr->email }}"
                                        data-role="{{ $usr->role }}"
                                        data-subjects="{{ json_encode($usr->approvedSubjects->pluck('id')) }}"
                                    >
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    @if($usr->id !== Auth::id())
                                        <button 
                                            type="button" 
                                            class="btnDeleteUser min-w-[36px] min-h-[36px] p-2 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-xl transition-colors border border-slate-200 cursor-pointer"
                                            title="Hapus Akun Pengajar"
                                            data-id="{{ $usr->id }}"
                                            data-name="{{ $usr->name }}"
                                            data-quizzes="{{ $usr->quizzes_count }}"
                                            data-sessions="{{ $usr->sessions_count }}"
                                        >
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                    <i data-lucide="users" class="w-6 h-6"></i>
                                </div>
                                <p class="text-sm font-bold text-slate-600">Tidak ada akun yang cocok</p>
                                <p class="text-xs text-slate-400 mt-0.5">Coba ubah kata kunci pencarian atau filter peran.</p>
                                @if(request('search') || request('role'))
                                    <div class="mt-3">
                                        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                            <span>Reset Semua Filter</span>
                                        </a>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>

</div>

<!-- MODAL 1: TAMBAH AKUN PENGGUNA (DENGAN DIRECT ASSIGN MAPEL) -->
<div id="modalAddUser" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 overflow-hidden" id="modalAddUserCard">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center">
                    <i data-lucide="user-plus" class="w-5 h-5 stroke-[2.5]"></i>
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900 leading-tight">Tambah Akun Baru</h3>
                    <p class="text-xs text-slate-500">Daftarkan akun pengajar dan tugaskan mata pelajaran</p>
                </div>
            </div>
            <button type="button" class="btnTutupAddUser min-w-[36px] min-h-[36px] flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="{{ route('admin.users.store') }}" method="POST" class="p-6 space-y-4 max-h-[85vh] overflow-y-auto">
            @csrf
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="Contoh: Budi Santoso, S.Pd." class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Email Sekolah / Akun <span class="text-rose-500">*</span></label>
                <input type="email" name="email" required placeholder="Contoh: budi@smpip.sch.id" class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Peran Akun <span class="text-rose-500">*</span></label>
                <select name="role" required class="w-full min-h-[44px] px-3.5 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
                    <option value="guru" selected>Guru Pengampu (Bisa membuat kuis & 1 sesi aktif)</option>
                    <option value="admin">Administrator (Akses penuh + multi-sesi)</option>
                </select>
            </div>

            <!-- JALUR 2: DIRECT ASSIGN MATA PELAJARAN OLEH ADMIN -->
            <div class="space-y-1.5 pt-1">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Tugaskan Mata Pelajaran yang Diampu</label>
                <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl max-h-36 overflow-y-auto">
                    @forelse($allSubjects as $subj)
                        <label class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-white text-xs font-semibold text-slate-800 cursor-pointer transition-colors">
                            <input type="checkbox" name="subject_ids[]" value="{{ $subj->id }}" class="w-4 h-4 text-brand-emerald rounded cursor-pointer accent-emerald-600">
                            <span class="truncate">{{ $subj->name }}</span>
                        </label>
                    @empty
                        <p class="col-span-2 text-xs text-slate-400 italic">Belum ada master mata pelajaran.</p>
                    @endforelse
                </div>
                <p class="text-[11px] text-slate-400">Admin dapat langsung menugaskan mata pelajaran saat membuat akun.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Kata Sandi <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required minlength="6" placeholder="Min. 6 karakter" class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Ulangi Sandi <span class="text-rose-500">*</span></label>
                    <input type="password" name="password_confirmation" required minlength="6" placeholder="Ketik ulang sandi" class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" class="btnTutupAddUser min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95">
                    Buat Akun Baru
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: EDIT AKUN PENGGUNA (DENGAN DIRECT ASSIGN MAPEL) -->
<div id="modalEditUser" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 overflow-hidden" id="modalEditUserCard">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center">
                    <i data-lucide="pencil" class="w-5 h-5 stroke-[2.5]"></i>
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900 leading-tight">Ubah Data Akun & Mapel</h3>
                    <p class="text-xs text-slate-500">Perbarui profil dan bidang studi yang diampu guru</p>
                </div>
            </div>
            <button type="button" class="btnTutupEditUser min-w-[36px] min-h-[36px] flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form id="formEditUser" method="POST" class="p-6 space-y-4 max-h-[85vh] overflow-y-auto">
            @csrf
            @method('PUT')
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                <input type="text" id="editUserName" name="name" required class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Email Sekolah / Akun <span class="text-rose-500">*</span></label>
                <input type="email" id="editUserEmail" name="email" required class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Peran Akun <span class="text-rose-500">*</span></label>
                <select id="editUserRole" name="role" required class="w-full min-h-[44px] px-3.5 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
                    <option value="guru">Guru Pengampu</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>

            <!-- JALUR 2: EDIT ASSIGN MATA PELAJARAN -->
            <div class="space-y-1.5 pt-1">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Mata Pelajaran yang Diampu</label>
                <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl max-h-36 overflow-y-auto" id="editSubjectsContainer">
                    @foreach($allSubjects as $subj)
                        <label class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-white text-xs font-semibold text-slate-800 cursor-pointer transition-colors">
                            <input type="checkbox" name="subject_ids[]" value="{{ $subj->id }}" class="edit-subject-cb w-4 h-4 text-brand-emerald rounded cursor-pointer accent-emerald-600">
                            <span class="truncate">{{ $subj->name }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="text-[11px] text-slate-400">Centang mata pelajaran yang resmi diajar oleh guru ini.</p>
            </div>

            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                <span class="font-bold">Ubah Kata Sandi (Opsional):</span> Kosongkan jika tidak ingin mengubah kata sandi akun ini.
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Sandi Baru</label>
                    <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tetap" class="w-full min-h-[40px] p-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 outline-none focus:border-brand-emerald">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Ulangi Sandi</label>
                    <input type="password" name="password_confirmation" minlength="6" placeholder="Ulangi sandi baru" class="w-full min-h-[40px] p-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 outline-none focus:border-brand-emerald">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" class="btnTutupEditUser min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95">
                    Perbarui Akun
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: KONFIRMASI HAPUS AKUN (DENGAN PROTEKSI ARSIP SEKOLAH) -->
<div id="modalDeleteUser" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 p-6 text-center space-y-4" id="modalDeleteUserCard">
        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
            <i data-lucide="user-x" class="w-7 h-7 stroke-[2.5]"></i>
        </div>
        <div>
            <h3 class="text-base font-black text-slate-900">Hapus Akun Pengajar?</h3>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Anda akan menghapus akun pengajar <strong id="deleteUserName" class="text-slate-900"></strong>.
            </p>
            
            <!-- Kebijakan Keamanan Nilai Rapor Siswa -->
            <div class="mt-3 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-left text-xs text-emerald-950 space-y-1.5">
                <div class="flex items-center gap-2 font-bold text-emerald-900">
                    <i data-lucide="shield" class="w-4 h-4 text-brand-emerald"></i>
                    <span>Integritas Nilai Siswa Terjamin Aman</span>
                </div>
                <p class="text-[11px] text-emerald-800 leading-relaxed">
                    Sistem akan secara otomatis <strong>mengalihkan kepemilikan bank soal dan sesi ujian</strong> milik guru ini ke akun Admin. 
                    Seluruh <strong>riwayat nilai ujian rapor murid TIDAK AKAN HILANG</strong>.
                </p>
            </div>
        </div>

        <form id="formDeleteUser" method="POST" class="pt-2 flex items-center justify-center gap-2.5">
            @csrf
            @method('DELETE')
            <button type="button" class="btnTutupDeleteUser min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                Batal
            </button>
            <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95">
                Ya, Hapus Akun Ini
            </button>
        </form>
    </div>
</div>

<!-- MODAL 4: KONFIRMASI TOLAK PENGAJUAN MAPEL GURU -->
<div id="modalRejectSubjectRequest" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 p-6 text-center space-y-4" id="modalRejectSubjectRequestCard">
        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
            <i data-lucide="x-circle" class="w-7 h-7 stroke-[2.5]"></i>
        </div>
        <div>
            <h3 class="text-base font-black text-slate-900">Tolak Pengajuan Mata Pelajaran?</h3>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Anda akan menolak pengajuan mata pelajaran <strong id="rejectSubjectName" class="text-slate-800"></strong> untuk guru <strong id="rejectTeacherName" class="text-slate-800"></strong>.
            </p>
            <div class="mt-3 p-3 rounded-2xl bg-slate-50 border border-slate-200 text-slate-600 text-[11px] text-left">
                ℹ️ Guru yang bersangkutan dapat mengajukan permohonan mata pelajaran kembali sewaktu-waktu melalui halaman profil.
            </div>
        </div>

        <form id="formRejectSubjectRequest" method="POST" class="pt-2 flex items-center justify-center gap-2.5">
            @csrf
            <button type="button" class="btnTutupRejectSubjectRequest min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                Batal
            </button>
            <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95">
                Ya, Tolak Pengajuan
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        function bindModal(modalId, cardId, openBtnsSelector, closeBtnsSelector) {
            const modal = document.getElementById(modalId);
            const card = document.getElementById(cardId);
            const openBtns = document.querySelectorAll(openBtnsSelector);
            const closeBtns = document.querySelectorAll(closeBtnsSelector);
            const backdrop = modal?.querySelector('.modalBackdrop');

            function open() {
                if (!modal) return;
                modal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    modal.classList.remove('opacity-0');
                    modal.classList.add('opacity-100');
                    if (card) {
                        card.classList.remove('scale-95');
                        card.classList.add('scale-100');
                    }
                });
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }

            function close() {
                if (!modal) return;
                modal.classList.remove('opacity-100');
                modal.classList.add('opacity-0');
                if (card) {
                    card.classList.remove('scale-100');
                    card.classList.add('scale-95');
                }
                setTimeout(() => modal.classList.add('hidden'), 250);
            }

            openBtns.forEach(btn => btn.addEventListener('click', open));
            closeBtns.forEach(btn => btn.addEventListener('click', close));
            if (backdrop) backdrop.addEventListener('click', close);

            return { open, close };
        }

        // Bind Tambah User
        const addController = bindModal('modalAddUser', 'modalAddUserCard', '#btnOpenAddUserModal', '.btnTutupAddUser');

        // Bind Edit User
        const editController = bindModal('modalEditUser', 'modalEditUserCard', '.btnEditUser', '.btnTutupEditUser');
        document.querySelectorAll('.btnEditUser').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const name = btn.getAttribute('data-name');
                const email = btn.getAttribute('data-email');
                const role = btn.getAttribute('data-role');
                const rawSubjects = btn.getAttribute('data-subjects');

                let subjectIds = [];
                try {
                    subjectIds = JSON.parse(rawSubjects) || [];
                } catch(e) {}

                const form = document.getElementById('formEditUser');
                if (form) form.action = `/admin/users/${id}`;

                const inputName = document.getElementById('editUserName');
                const inputEmail = document.getElementById('editUserEmail');
                const selectRole = document.getElementById('editUserRole');

                if (inputName) inputName.value = name || '';
                if (inputEmail) inputEmail.value = email || '';
                if (selectRole) selectRole.value = role || 'guru';

                // Centang checkbox mapel yang diampu
                document.querySelectorAll('.edit-subject-cb').forEach(cb => {
                    cb.checked = subjectIds.includes(parseInt(cb.value, 10));
                });
            });
        });

        // Bind Hapus User
        const deleteController = bindModal('modalDeleteUser', 'modalDeleteUserCard', '.btnDeleteUser', '.btnTutupDeleteUser');
        document.querySelectorAll('.btnDeleteUser').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const name = btn.getAttribute('data-name');

                const form = document.getElementById('formDeleteUser');
                if (form) form.action = `/admin/users/${id}`;

                const nameEl = document.getElementById('deleteUserName');
                if (nameEl) nameEl.textContent = `"${name}"`;
            });
        });

        // Bind Tolak Pengajuan Mapel Guru
        const rejectController = bindModal('modalRejectSubjectRequest', 'modalRejectSubjectRequestCard', '.btnRejectRequest', '.btnTutupRejectSubjectRequest');
        document.querySelectorAll('.btnRejectRequest').forEach(btn => {
            btn.addEventListener('click', () => {
                const action = btn.getAttribute('data-action');
                const subject = btn.getAttribute('data-subject');
                const teacher = btn.getAttribute('data-teacher');

                const form = document.getElementById('formRejectSubjectRequest');
                if (form) form.action = action;

                const subjectEl = document.getElementById('rejectSubjectName');
                if (subjectEl) subjectEl.textContent = `"${subject}"`;

                const teacherEl = document.getElementById('rejectTeacherName');
                if (teacherEl) teacherEl.textContent = `"${teacher}"`;
            });
        });
    });
</script>
@endpush
@endsection
