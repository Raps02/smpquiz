@extends('layouts.dashboard')

@section('title', 'Kelola mata pelajaran - Administrator')
@section('page_title', 'Kelola mata pelajaran')
@section('page_subtitle', 'Daftar bidang studi yang bisa dipakai guru untuk paket soal')

@section('content')
<div class="space-y-6">

    <section aria-label="Ringkasan" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
        @include('partials.stat-card', ['label' => 'Mata pelajaran', 'value' => $totalSubjects, 'caption' => 'Bidang studi', 'icon' => 'book', 'tone' => 'green'])
        @include('partials.stat-card', ['label' => 'Paket soal', 'value' => $totalQuizzes, 'caption' => 'Bank soal', 'icon' => 'file-text', 'tone' => 'blue'])
        <div class="col-span-2 lg:col-span-1">
            @include('partials.stat-card', ['label' => 'Paling aktif', 'value' => $mostPopularSubject->quizzes_count ?? 0, 'caption' => $mostPopularSubject->name ?? 'Belum ada', 'title' => $mostPopularSubject->name ?? null, 'icon' => 'award', 'tone' => 'violet'])
        </div>
    </section>

    <div class="flex gap-2">
        <form action="{{ route('admin.subjects.index') }}" method="GET" class="flex-1 sm:max-w-md" role="search">
            <label for="searchSubjectInput" class="sr-only">Cari mata pelajaran</label>
            <input type="search" id="searchSubjectInput" name="search" value="{{ request('search') }}" placeholder="Cari nama atau kode" class="ui-input">
        </form>
        <button type="button" id="btnOpenAddSubjectModal" class="ui-btn ui-btn-primary shrink-0">Tambah mapel</button>
    </div>

    @if($subjects->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            @if(request('search'))
                <p class="text-sm font-semibold text-ink">Tidak ada mata pelajaran yang cocok</p>
                <p class="mt-1 text-sm text-ink-3">Tidak ditemukan untuk "{{ request('search') }}".</p>
                <a href="{{ route('admin.subjects.index') }}" class="ui-btn ui-btn-secondary ui-btn-sm mt-4">Hapus pencarian</a>
            @else
                <p class="text-sm font-semibold text-ink">Belum ada mata pelajaran</p>
                <p class="mt-1 text-sm text-ink-3">Tambahkan mapel agar guru bisa membuat paket soal.</p>
            @endif
        </div>
    @else
        <div class="ui-card hidden overflow-hidden md:block">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-[13px] text-ink-3">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Mata pelajaran</th>
                            <th scope="col" class="px-5 py-3 font-medium">Kode</th>
                            <th scope="col" class="px-5 py-3 font-medium">Deskripsi</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Paket soal</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($subjects as $subject)
                            <tr class="hover:bg-sheet-muted/60">
                                <td class="px-5 py-3.5 font-semibold text-ink">{{ $subject->name }}</td>
                                <td class="num px-5 py-3.5 text-ink-2">{{ $subject->code ?: '–' }}</td>
                                <td class="max-w-xs truncate px-5 py-3.5 text-ink-2">{{ $subject->description ?: '–' }}</td>
                                <td class="num px-5 py-3.5 text-right text-ink-2">{{ $subject->quizzes_count }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">@include('admin.subjects.partials.row-actions', ['subject' => $subject])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <ul class="space-y-3 md:hidden">
            @foreach($subjects as $subject)
                <li class="ui-card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $subject->name }}@if($subject->code) <span class="num font-normal text-ink-3">· {{ $subject->code }}</span>@endif</p>
                            @if($subject->description)<p class="mt-0.5 line-clamp-2 text-sm text-ink-2">{{ $subject->description }}</p>@endif
                            <p class="mt-1 text-[13px] text-ink-3"><span class="num">{{ $subject->quizzes_count }}</span> paket soal</p>
                        </div>
                        @include('admin.subjects.partials.row-actions', ['subject' => $subject])
                    </div>
                </li>
            @endforeach
        </ul>

        @if($subjects->hasPages())
            <div>{{ $subjects->links() }}</div>
        @endif
    @endif
</div>

@component('admin.partials.modal', ['id' => 'modalAddSubject', 'title' => 'Tambah mata pelajaran', 'closeClass' => 'btnTutupAddSubject'])
    <form action="{{ route('admin.subjects.store') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label for="addSubjectName" class="ui-label">Nama</label>
            <input type="text" id="addSubjectName" name="name" required placeholder="Contoh: Matematika" class="ui-input">
        </div>
        <div>
            <label for="addSubjectCode" class="ui-label">Kode <span class="font-normal text-ink-3">(opsional)</span></label>
            <input type="text" id="addSubjectCode" name="code" placeholder="Contoh: MTK" class="ui-input uppercase">
        </div>
        <div>
            <label for="addSubjectDesc" class="ui-label">Deskripsi <span class="font-normal text-ink-3">(opsional)</span></label>
            <textarea id="addSubjectDesc" name="description" rows="3" placeholder="Ruang lingkup materi" class="ui-textarea"></textarea>
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
            <button type="button" class="btnTutupAddSubject ui-btn ui-btn-ghost">Batal</button>
            <button type="submit" class="ui-btn ui-btn-primary">Simpan mapel</button>
        </div>
    </form>
@endcomponent

@component('admin.partials.modal', ['id' => 'modalEditSubject', 'title' => 'Ubah mata pelajaran', 'closeClass' => 'btnTutupEditSubject'])
    <form id="formEditSubject" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label for="editSubjectName" class="ui-label">Nama</label>
            <input type="text" id="editSubjectName" name="name" required class="ui-input">
        </div>
        <div>
            <label for="editSubjectCode" class="ui-label">Kode <span class="font-normal text-ink-3">(opsional)</span></label>
            <input type="text" id="editSubjectCode" name="code" class="ui-input uppercase">
        </div>
        <div>
            <label for="editSubjectDescription" class="ui-label">Deskripsi <span class="font-normal text-ink-3">(opsional)</span></label>
            <textarea id="editSubjectDescription" name="description" rows="3" class="ui-textarea"></textarea>
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
            <button type="button" class="btnTutupEditSubject ui-btn ui-btn-ghost">Batal</button>
            <button type="submit" class="ui-btn ui-btn-primary">Simpan perubahan</button>
        </div>
    </form>
@endcomponent

@component('admin.partials.modal', ['id' => 'modalDeleteSubject', 'title' => 'Hapus mata pelajaran?', 'closeClass' => 'btnTutupDeleteSubject', 'size' => 'max-w-md'])
    <p class="text-sm text-ink-2">Mata pelajaran <strong id="deleteSubjectName" class="text-ink"></strong> akan dihapus.</p>
    <p id="deleteSubjectQuizNotice" class="mt-3 hidden rounded-lg border border-l-4 border-line border-l-marker bg-marker-tint px-3.5 py-2.5 text-sm text-ink">Mapel ini dipakai oleh paket soal guru.</p>
    <form id="formDeleteSubject" method="POST" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        @csrf
        @method('DELETE')
        <button type="button" class="btnTutupDeleteSubject ui-btn ui-btn-ghost">Batal</button>
        <button type="submit" class="ui-btn ui-btn-danger">Hapus mapel</button>
    </form>
@endcomponent

@push('scripts')
@include('admin.partials.modal-script')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        bindAdminModal('modalAddSubject', 'modalAddSubjectCard', '#btnOpenAddSubjectModal', '.btnTutupAddSubject');

        bindAdminModal('modalEditSubject', 'modalEditSubjectCard', '.btnEditSubject', '.btnTutupEditSubject');
        document.querySelectorAll('.btnEditSubject').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('formEditSubject').action = `/admin/subjects/${btn.dataset.id}`;
                document.getElementById('editSubjectName').value = btn.dataset.name || '';
                document.getElementById('editSubjectCode').value = btn.dataset.code || '';
                document.getElementById('editSubjectDescription').value = btn.dataset.description || '';
            });
        });

        bindAdminModal('modalDeleteSubject', 'modalDeleteSubjectCard', '.btnDeleteSubject', '.btnTutupDeleteSubject');
        document.querySelectorAll('.btnDeleteSubject').forEach(btn => {
            btn.addEventListener('click', () => {
                const quizzes = parseInt(btn.dataset.quizzes, 10) || 0;
                document.getElementById('formDeleteSubject').action = `/admin/subjects/${btn.dataset.id}`;
                document.getElementById('deleteSubjectName').textContent = btn.dataset.name || '';
                const notice = document.getElementById('deleteSubjectQuizNotice');
                notice.textContent = `Mapel ini dipakai oleh ${quizzes} paket soal.`;
                notice.classList.toggle('hidden', quizzes === 0);
            });
        });
    });
</script>
@endpush
@endsection
