@extends('layouts.dashboard')

@section('title', 'Kelola Kelas & Rombel - Administrator')
@section('page_title', 'Kelola Rombongan Belajar (Kelas)')
@section('page_subtitle', 'Master data kelas untuk pengelompokan sesi kuis dan rekap nilai siswa SMP Islam Parung')

@section('content')
<div class="space-y-6 pb-12">

    <!-- 1. BENTO STATS SUMMARY (M3 + 21st.dev Style) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <!-- Stat A: Total Kelas -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center shrink-0">
                <i data-lucide="graduation-cap" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider">Total Kelas</p>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 font-mono">{{ $totalClasses }}</span>
                    <span class="text-[11px] text-emerald-600 font-bold">({{ $totalActive }} Aktif)</span>
                </div>
            </div>
        </div>

        <!-- Stat B: Jenjang Kelas 7 -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                <span class="font-black text-lg font-mono">VII</span>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider">Kelas 7</p>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 font-mono">{{ $countLevel7 }}</span>
                    <span class="text-xs text-slate-400 font-medium">Rombel</span>
                </div>
            </div>
        </div>

        <!-- Stat C: Jenjang Kelas 8 -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <span class="font-black text-lg font-mono">VIII</span>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider">Kelas 8</p>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 font-mono">{{ $countLevel8 }}</span>
                    <span class="text-xs text-slate-400 font-medium">Rombel</span>
                </div>
            </div>
        </div>

        <!-- Stat D: Jenjang Kelas 9 -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                <span class="font-black text-lg font-mono">IX</span>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider">Kelas 9</p>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 font-mono">{{ $countLevel9 }}</span>
                    <span class="text-xs text-slate-400 font-medium">Rombel</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. ACTION BAR, FILTER & PENCARIAN -->
    <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 bg-white p-3 sm:p-4 rounded-3xl border border-slate-200 shadow-xs">
        <form action="{{ route('admin.classrooms.index') }}" method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1">
            @if(request('level') && request('level') !== 'all')
                <input type="hidden" name="level" value="{{ request('level') }}">
            @endif

            <div class="relative flex-1 max-w-md">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}" 
                    placeholder="Cari nama kelas atau keterangan..."
                    class="w-full min-h-[44px] pl-10 pr-9 bg-slate-50 border border-slate-200 rounded-2xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald focus:ring-2 focus:ring-emerald-500/20 transition-all"
                >
                @if(request('search'))
                    <a href="{{ route('admin.classrooms.index', array_filter(request()->except('search', 'page'))) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5" title="Hapus pencarian">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </a>
                @endif
            </div>

            <!-- Filter Tingkat -->
            <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-2xl overflow-x-auto shrink-0">
                <a href="{{ route('admin.classrooms.index', array_merge(request()->except('level'), ['level' => 'all'])) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request('level', 'all') === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua
                </a>
                <a href="{{ route('admin.classrooms.index', array_merge(request()->except('level'), ['level' => '7'])) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request('level') === '7' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Kelas 7
                </a>
                <a href="{{ route('admin.classrooms.index', array_merge(request()->except('level'), ['level' => '8'])) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request('level') === '8' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Kelas 8
                </a>
                <a href="{{ route('admin.classrooms.index', array_merge(request()->except('level'), ['level' => '9'])) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request('level') === '9' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Kelas 9
                </a>
            </div>
        </form>

        <button 
            type="button" 
            id="btnOpenAddClassModal"
            class="min-h-[46px] px-5 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs sm:text-sm font-extrabold rounded-2xl transition-transform active:scale-95 shadow-sm inline-flex items-center justify-center gap-2 shrink-0"
        >
            <i data-lucide="circle-plus" class="w-4 h-4" aria-hidden="true"></i>
            <span>Tambah Kelas</span>
        </button>
    </div>

    <!-- 3. TABEL DATA KELAS / ROMBEL -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] font-bold uppercase tracking-wider">
                        <th class="py-4 px-6">Nama Kelas / Rombel</th>
                        <th class="py-4 px-4 text-center">Tingkat Jenjang</th>
                        <th class="py-4 px-6">Keterangan / Jurusan</th>
                        <th class="py-4 px-4 text-center">Status</th>
                        <th class="py-4 px-4 text-center">Sesi Kuis</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($classrooms as $cls)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 border border-emerald-200 text-brand-emerald flex items-center justify-center font-black font-mono text-sm shrink-0">
                                        {{ $cls->name }}
                                    </div>
                                    <div>
                                        <span class="font-extrabold text-slate-900 text-sm block">Kelas {{ $cls->name }}</span>
                                        <span class="text-[11px] text-slate-400">SMP Islam Parung</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold {{ $cls->level == 7 ? 'bg-blue-50 text-blue-700 border border-blue-200' : ($cls->level == 8 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-purple-50 text-purple-700 border border-purple-200') }}">
                                    Tingkat {{ $cls->level }}
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <span class="text-xs text-slate-600 font-medium">
                                    {{ $cls->description ?? '-' }}
                                </span>
                            </td>
                            <td class="py-4 px-4 text-center">
                                @if($cls->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-brand-emerald text-xs font-bold border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-500 text-xs font-semibold">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="font-mono font-bold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-xl text-xs">
                                    {{ $cls->sessions_count }} Sesi
                                </span>
                            </td>
                            <td class="py-4 px-6 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button 
                                        type="button"
                                        class="btnEditClass min-w-[36px] min-h-[36px] p-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-colors inline-flex items-center justify-center active:scale-95"
                                        data-id="{{ $cls->id }}"
                                        data-name="{{ $cls->name }}"
                                        data-level="{{ $cls->level }}"
                                        data-description="{{ $cls->description }}"
                                        data-active="{{ $cls->is_active ? '1' : '0' }}"
                                        title="Edit Kelas"
                                    >
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </button>
                                    <button 
                                        type="button"
                                        class="btnDeleteClass min-w-[36px] min-h-[36px] p-2 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl transition-colors inline-flex items-center justify-center active:scale-95"
                                        data-id="{{ $cls->id }}"
                                        data-name="{{ $cls->name }}"
                                        data-sessions="{{ $cls->sessions_count }}"
                                        title="Hapus Kelas"
                                    >
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                                    <i data-lucide="{{ request('search') ? 'search-x' : 'inbox' }}" class="w-6 h-6"></i>
                                </div>
                                @if(request('search'))
                                    <p class="text-sm font-bold text-slate-700">Tidak Ditemukan Kelas yang Cocok</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Tidak ada kelas yang cocok dengan kata kunci "{{ request('search') }}".</p>
                                    <div class="mt-3">
                                        <a href="{{ route('admin.classrooms.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                            <span>Reset Pencarian</span>
                                        </a>
                                    </div>
                                @else
                                    <p class="text-sm font-bold text-slate-700">Belum Ada Data Kelas</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Klik tombol "Tambah Kelas" untuk mendaftarkan rombel baru.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($classrooms->hasPages())
            <div class="p-4 border-t border-slate-100 flex justify-center">
                {{ $classrooms->links() }}
            </div>
        @endif
    </div>

</div>

<!-- ============================================================== -->
<!-- MODAL: TAMBAH KELAS BARU                                       -->
<!-- ============================================================== -->
<div id="modalAddClass" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true" aria-labelledby="modalAddClassTitle">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 transform scale-95 transition-transform duration-300 overflow-hidden border border-slate-100" id="modalAddClassCard">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center">
                    <i data-lucide="graduation-cap" class="w-5 h-5 stroke-[2.5]" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 id="modalAddClassTitle" class="text-base sm:text-lg font-black text-slate-900">
                        Tambah Rombel / Kelas Baru
                    </h3>
                    <p class="text-xs text-slate-500">Daftarkan nama kelas untuk dropdown kuis guru</p>
                </div>
            </div>
            <button type="button" class="btnTutupAddClass min-w-[38px] min-h-[38px] flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 transition-colors" aria-label="Tutup">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="{{ route('admin.classrooms.store') }}" method="POST" class="p-6 space-y-4">
            @csrf

            <!-- Nama Kelas -->
            <div class="space-y-1.5">
                <label for="addClassName" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Nama Kelas <span class="text-rose-500">*</span>
                </label>
                <input 
                    type="text" 
                    id="addClassName" 
                    name="name" 
                    required 
                    placeholder="Contoh: 7A, 8B, 9 Tahfidz..."
                    class="w-full min-h-[46px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all"
                >
                <p class="text-[11px] text-slate-400 leading-tight">Nama ini yang akan muncul di dropdown saat guru memulai sesi kuis.</p>
            </div>

            <!-- Tingkat Jenjang -->
            <div class="space-y-1.5">
                <label for="addClassLevel" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Tingkat Jenjang <span class="text-rose-500">*</span>
                </label>
                <select 
                    id="addClassLevel" 
                    name="level" 
                    required
                    class="w-full min-h-[46px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all cursor-pointer"
                >
                    <option value="7" selected>Tingkat VII (Kelas 7 SMP)</option>
                    <option value="8">Tingkat VIII (Kelas 8 SMP)</option>
                    <option value="9">Tingkat IX (Kelas 9 SMP)</option>
                </select>
            </div>

            <!-- Keterangan / Deskripsi -->
            <div class="space-y-1.5">
                <label for="addClassDescription" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Keterangan (Opsional)
                </label>
                <input 
                    type="text" 
                    id="addClassDescription" 
                    name="description" 
                    placeholder="Contoh: Kelas Unggulan Sains / Tahfidz"
                    class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs font-semibold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all"
                >
            </div>

            <!-- Checkbox Aktif -->
            <div class="pt-2">
                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 text-brand-emerald rounded border-slate-300 focus:ring-brand-emerald">
                    <span class="text-xs font-bold text-slate-700">Aktifkan untuk pilihan kuis sekarang</span>
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" class="btnTutupAddClass min-h-[44px] px-5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] px-5 py-2 rounded-xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold shadow-sm transition-transform active:scale-95 inline-flex items-center gap-1.5">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Simpan Kelas</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: EDIT KELAS                                              -->
<!-- ============================================================== -->
<div id="modalEditClass" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true" aria-labelledby="modalEditClassTitle">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 transform scale-95 transition-transform duration-300 overflow-hidden border border-slate-100" id="modalEditClassCard">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-800 flex items-center justify-center">
                    <i data-lucide="edit-3" class="w-5 h-5 stroke-[2.5]" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 id="modalEditClassTitle" class="text-base sm:text-lg font-black text-slate-900">
                        Edit Data Kelas
                    </h3>
                    <p class="text-xs text-slate-500">Sesuaikan nama atau status keaktifan kelas</p>
                </div>
            </div>
            <button type="button" class="btnTutupEditClass min-w-[38px] min-h-[38px] flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 transition-colors" aria-label="Tutup">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form id="formEditClass" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <!-- Nama Kelas -->
            <div class="space-y-1.5">
                <label for="editClassName" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Nama Kelas <span class="text-rose-500">*</span>
                </label>
                <input 
                    type="text" 
                    id="editClassName" 
                    name="name" 
                    required 
                    class="w-full min-h-[46px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all"
                >
            </div>

            <!-- Tingkat Jenjang -->
            <div class="space-y-1.5">
                <label for="editClassLevel" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Tingkat Jenjang <span class="text-rose-500">*</span>
                </label>
                <select 
                    id="editClassLevel" 
                    name="level" 
                    required
                    class="w-full min-h-[46px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all cursor-pointer"
                >
                    <option value="7">Tingkat VII (Kelas 7 SMP)</option>
                    <option value="8">Tingkat VIII (Kelas 8 SMP)</option>
                    <option value="9">Tingkat IX (Kelas 9 SMP)</option>
                </select>
            </div>

            <!-- Keterangan / Deskripsi -->
            <div class="space-y-1.5">
                <label for="editClassDescription" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Keterangan (Opsional)
                </label>
                <input 
                    type="text" 
                    id="editClassDescription" 
                    name="description" 
                    class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs font-semibold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all"
                >
            </div>

            <!-- Checkbox Aktif -->
            <div class="pt-2">
                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" id="editClassActive" name="is_active" value="1" class="w-4 h-4 text-brand-emerald rounded border-slate-300 focus:ring-brand-emerald">
                    <span class="text-xs font-bold text-slate-700">Kelas Aktif (Muncul di dropdown guru)</span>
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" class="btnTutupEditClass min-h-[44px] px-5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-extrabold shadow-sm transition-transform active:scale-95 inline-flex items-center gap-1.5">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: HAPUS KELAS                                             -->
<!-- ============================================================== -->
<div id="modalDeleteClass" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true" aria-labelledby="modalDeleteClassTitle">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 transform scale-95 transition-transform duration-300 overflow-hidden border border-slate-100 p-6 sm:p-7 text-center space-y-4" id="modalDeleteClassCard">
        <div class="w-14 h-14 rounded-3xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto text-2xl">
            <i data-lucide="triangle-alert" class="w-7 h-7 stroke-[2.5]" aria-hidden="true"></i>
        </div>

        <div class="space-y-1.5">
            <h3 id="modalDeleteClassTitle" class="text-lg font-black text-slate-900">
                Hapus Kelas Ini?
            </h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Anda akan menghapus data kelas <span id="deleteClassName" class="font-extrabold text-slate-900 font-mono"></span>.
            </p>
            <p id="deleteClassSessionNotice" class="hidden text-xs text-amber-700 bg-amber-50 p-2.5 rounded-xl border border-amber-200 mt-2 font-medium">
                Sesi kuis lama yang pernah menggunakan kelas ini akan tetap tersimpan di riwayat.
            </p>
        </div>

        <form id="formDeleteClass" method="POST" class="pt-3 flex items-center justify-center gap-3">
            @csrf
            @method('DELETE')
            <button type="button" class="btnTutupDeleteClass min-h-[44px] px-5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                Batal
            </button>
            <button type="submit" class="min-h-[44px] px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-sm transition-transform active:scale-95 inline-flex items-center gap-1.5">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
                <span>Ya, Hapus Kelas</span>
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Modal Helper Function (Pure Vanilla JS)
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

        // Bind Tambah Kelas
        const addController = bindModal('modalAddClass', 'modalAddClassCard', '#btnOpenAddClassModal', '.btnTutupAddClass');

        // Bind Edit Kelas
        const editController = bindModal('modalEditClass', 'modalEditClassCard', '.btnEditClass', '.btnTutupEditClass');
        document.querySelectorAll('.btnEditClass').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const name = btn.getAttribute('data-name');
                const level = btn.getAttribute('data-level');
                const desc = btn.getAttribute('data-description');
                const active = btn.getAttribute('data-active') === '1';

                const form = document.getElementById('formEditClass');
                if (form) form.action = `/admin/classrooms/${id}`;

                const inputName = document.getElementById('editClassName');
                const selectLevel = document.getElementById('editClassLevel');
                const inputDesc = document.getElementById('editClassDescription');
                const checkActive = document.getElementById('editClassActive');

                if (inputName) inputName.value = name || '';
                if (selectLevel) selectLevel.value = level || '7';
                if (inputDesc) inputDesc.value = desc || '';
                if (checkActive) checkActive.checked = active;
            });
        });

        // Bind Hapus Kelas
        const deleteController = bindModal('modalDeleteClass', 'modalDeleteClassCard', '.btnDeleteClass', '.btnTutupDeleteClass');
        document.querySelectorAll('.btnDeleteClass').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const name = btn.getAttribute('data-name');
                const sessions = parseInt(btn.getAttribute('data-sessions'), 10) || 0;

                const form = document.getElementById('formDeleteClass');
                if (form) form.action = `/admin/classrooms/${id}`;

                const nameEl = document.getElementById('deleteClassName');
                if (nameEl) nameEl.textContent = `"${name}"`;

                const noticeEl = document.getElementById('deleteClassSessionNotice');
                if (noticeEl) {
                    if (sessions > 0) {
                        noticeEl.textContent = `⚠️ Kelas ini memiliki ${sessions} riwayat sesi kuis sebelumnya.`;
                        noticeEl.classList.remove('hidden');
                    } else {
                        noticeEl.classList.add('hidden');
                    }
                }
            });
        });
    });
</script>
@endpush
@endsection
