@extends('layouts.dashboard')

@section('title', 'Kelola Mata Pelajaran - Administrator')
@section('page_title', 'Kelola Mata Pelajaran')
@section('page_subtitle', 'Kurikulum dan daftar bidang studi SMP Islam Parung')

@section('content')
<div class="space-y-6 pb-12">

    <!-- 1. BENTO STATS SUMMARY (M3 + 21st.dev Style) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Stat A: Total Mata Pelajaran -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center shrink-0">
                <i data-lucide="book" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Mata Pelajaran</p>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="text-2xl font-black text-slate-900 font-mono" data-counter="{{ $totalSubjects }}">{{ $totalSubjects }}</span>
                    <span class="text-xs text-slate-400 font-medium">Bidang Studi</span>
                </div>
            </div>
        </div>

        <!-- Stat B: Total Paket Kuis -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                <i data-lucide="file-text" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Paket Kuis</p>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="text-2xl font-black text-slate-900 font-mono" data-counter="{{ $totalQuizzes }}">{{ $totalQuizzes }}</span>
                    <span class="text-xs text-slate-400 font-medium">Bank Soal</span>
                </div>
            </div>
        </div>

        <!-- Stat C: Mapel Paling Aktif -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                <i data-lucide="award" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Mapel Paling Aktif</p>
                <p class="text-sm font-extrabold text-slate-900 truncate mt-0.5">
                    {{ $mostPopularSubject->name ?? 'Belum ada kuis' }}
                </p>
                <span class="text-[11px] text-purple-600 font-semibold">
                    {{ $mostPopularSubject->quizzes_count ?? 0 }} Paket Kuis
                </span>
            </div>
        </div>
    </div>

    <!-- 2. ACTION BAR & PENCARIAN -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-white p-3 sm:p-4 rounded-3xl border border-slate-200 shadow-xs">
        <form action="{{ route('admin.subjects.index') }}" method="GET" class="flex-1 relative max-w-md">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
            <input 
                type="text" 
                name="search" 
                value="{{ request('search') }}" 
                placeholder="Cari nama mata pelajaran atau kode..."
                class="w-full min-h-[44px] pl-10 pr-9 bg-slate-50 border border-slate-200 rounded-2xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald focus:ring-2 focus:ring-emerald-500/20 transition-all"
            >
            @if(request('search'))
                <a href="{{ route('admin.subjects.index') }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5" title="Hapus pencarian">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </a>
            @endif
        </form>

        <button 
            type="button" 
            id="btnOpenAddSubjectModal"
            class="min-h-[46px] px-5 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs sm:text-sm font-extrabold rounded-2xl transition-transform active:scale-95 shadow-sm inline-flex items-center justify-center gap-2"
        >
            <i data-lucide="circle-plus" class="w-4 h-4" aria-hidden="true"></i>
            <span>Tambah Mata Pelajaran</span>
        </button>
    </div>

    <!-- 3. TABEL DATA MATA PELAJARAN -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] font-bold uppercase tracking-wider">
                        <th class="py-4 px-6">Mata Pelajaran</th>
                        <th class="py-4 px-4">Kode Mapel</th>
                        <th class="py-4 px-6">Deskripsi Bidang Studi</th>
                        <th class="py-4 px-4 text-center">Jumlah Kuis</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($subjects as $subject)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-brand-emerald flex items-center justify-center font-bold shrink-0">
                                        <i data-lucide="{{ $subject->icon ?? 'book' }}" class="w-4 h-4"></i>
                                    </div>
                                    <span class="font-extrabold text-slate-900 text-sm">
                                        {{ $subject->name }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-mono font-bold text-xs border border-slate-200">
                                    {{ $subject->code ?? '-' }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-slate-500 text-xs max-w-xs truncate">
                                {{ $subject->description ?? 'Tidak ada deskripsi' }}
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $subject->quizzes_count > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $subject->quizzes_count }} Paket
                                </span>
                            </td>
                            <td class="py-4 px-6 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Edit Button -->
                                    <button 
                                        type="button" 
                                        class="btnEditSubject min-w-[36px] min-h-[36px] p-2 text-slate-600 hover:text-brand-emerald hover:bg-emerald-50 rounded-xl transition-colors border border-slate-200"
                                        title="Ubah Mata Pelajaran"
                                        data-id="{{ $subject->id }}"
                                        data-name="{{ $subject->name }}"
                                        data-code="{{ $subject->code }}"
                                        data-description="{{ $subject->description }}"
                                    >
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    <button 
                                        type="button" 
                                        class="btnDeleteSubject min-w-[36px] min-h-[36px] p-2 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-xl transition-colors border border-slate-200"
                                        title="Hapus Mata Pelajaran"
                                        data-id="{{ $subject->id }}"
                                        data-name="{{ $subject->name }}"
                                        data-quizzes="{{ $subject->quizzes_count }}"
                                    >
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                    <i data-lucide="{{ request('search') ? 'search-x' : 'inbox' }}" class="w-6 h-6"></i>
                                </div>
                                @if(request('search'))
                                    <p class="text-sm font-bold text-slate-600">Tidak ada mata pelajaran yang cocok</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Tidak ditemukan bidang studi dengan kata kunci "{{ request('search') }}".</p>
                                    <div class="mt-3">
                                        <a href="{{ route('admin.subjects.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                            <span>Reset Pencarian</span>
                                        </a>
                                    </div>
                                @else
                                    <p class="text-sm font-bold text-slate-600">Belum ada data mata pelajaran</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Tambahkan mata pelajaran baru untuk kurikulum kuis sekolah.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($subjects->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $subjects->links() }}
            </div>
        @endif
    </div>

</div>

<!-- MODAL 1: TAMBAH MATA PELAJARAN (M3 Dialog) -->
<div id="modalAddSubject" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 overflow-hidden" id="modalAddSubjectCard">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center">
                    <i data-lucide="plus" class="w-5 h-5 stroke-[2.5]"></i>
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900 leading-tight">Tambah Mata Pelajaran</h3>
                    <p class="text-xs text-slate-500">Daftarkan bidang studi baru ke kurikulum</p>
                </div>
            </div>
            <button type="button" class="btnTutupAddSubject min-w-[36px] min-h-[36px] flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="{{ route('admin.subjects.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Nama Mata Pelajaran <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="Contoh: Matematika Dasar" class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Kode Singkatan Mapel</label>
                <input type="text" name="code" placeholder="Contoh: MTK" class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald uppercase">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Deskripsi / Ruang Lingkup Materi</label>
                <textarea name="description" rows="3" placeholder="Contoh: Mata pelajaran hitung, aljabar dan geometri tingkat SMP..." class="w-full p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" class="btnTutupAddSubject min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95">
                    Simpan Mata Pelajaran
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: EDIT MATA PELAJARAN -->
<div id="modalEditSubject" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 overflow-hidden" id="modalEditSubjectCard">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center">
                    <i data-lucide="pencil" class="w-5 h-5 stroke-[2.5]"></i>
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900 leading-tight">Ubah Mata Pelajaran</h3>
                    <p class="text-xs text-slate-500">Perbarui identitas bidang studi</p>
                </div>
            </div>
            <button type="button" class="btnTutupEditSubject min-w-[36px] min-h-[36px] flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form id="formEditSubject" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Nama Mata Pelajaran <span class="text-rose-500">*</span></label>
                <input type="text" id="editSubjectName" name="name" required class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Kode Singkatan Mapel</label>
                <input type="text" id="editSubjectCode" name="code" class="w-full min-h-[44px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald uppercase">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Deskripsi / Ruang Lingkup Materi</label>
                <textarea id="editSubjectDescription" name="description" rows="3" class="w-full p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" class="btnTutupEditSubject min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95">
                    Perbarui Data
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: KONFIRMASI HAPUS MATA PELAJARAN -->
<div id="modalDeleteSubject" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 transform scale-95 transition-transform duration-300 border border-slate-100 p-6 text-center space-y-4" id="modalDeleteSubjectCard">
        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
            <i data-lucide="triangle-alert" class="w-7 h-7 stroke-[2.5]"></i>
        </div>
        <div>
            <h3 class="text-base font-black text-slate-900">Hapus Mata Pelajaran?</h3>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Anda akan menghapus mata pelajaran <strong id="deleteSubjectName" class="text-slate-800"></strong>.
            </p>
            <p id="deleteSubjectQuizNotice" class="text-[11px] text-amber-700 bg-amber-50 p-2.5 rounded-xl border border-amber-200 mt-2 font-medium hidden">
                ⚠️ Mapel ini terhubung dengan paket kuis yang sudah dibuat guru.
            </p>
        </div>

        <form id="formDeleteSubject" method="POST" class="pt-2 flex items-center justify-center gap-2.5">
            @csrf
            @method('DELETE')
            <button type="button" class="btnTutupDeleteSubject min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                Batal
            </button>
            <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-extrabold shadow-sm active:scale-95">
                Ya, Hapus Mapel
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Modal Helper Function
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

        // Bind Tambah Mapel
        const addController = bindModal('modalAddSubject', 'modalAddSubjectCard', '#btnOpenAddSubjectModal', '.btnTutupAddSubject');

        // Bind Edit Mapel
        const editController = bindModal('modalEditSubject', 'modalEditSubjectCard', '.btnEditSubject', '.btnTutupEditSubject');
        document.querySelectorAll('.btnEditSubject').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const name = btn.getAttribute('data-name');
                const code = btn.getAttribute('data-code');
                const desc = btn.getAttribute('data-description');

                const form = document.getElementById('formEditSubject');
                if (form) form.action = `/admin/subjects/${id}`;

                const inputName = document.getElementById('editSubjectName');
                const inputCode = document.getElementById('editSubjectCode');
                const inputDesc = document.getElementById('editSubjectDescription');

                if (inputName) inputName.value = name || '';
                if (inputCode) inputCode.value = code || '';
                if (inputDesc) inputDesc.value = desc || '';
            });
        });

        // Bind Hapus Mapel
        const deleteController = bindModal('modalDeleteSubject', 'modalDeleteSubjectCard', '.btnDeleteSubject', '.btnTutupDeleteSubject');
        document.querySelectorAll('.btnDeleteSubject').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const name = btn.getAttribute('data-name');
                const quizzes = parseInt(btn.getAttribute('data-quizzes'), 10) || 0;

                const form = document.getElementById('formDeleteSubject');
                if (form) form.action = `/admin/subjects/${id}`;

                const nameEl = document.getElementById('deleteSubjectName');
                if (nameEl) nameEl.textContent = `"${name}"`;

                const noticeEl = document.getElementById('deleteSubjectQuizNotice');
                if (noticeEl) {
                    if (quizzes > 0) {
                        noticeEl.textContent = `⚠️ Mapel ini terhubung dengan ${quizzes} paket soal di sistem.`;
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
