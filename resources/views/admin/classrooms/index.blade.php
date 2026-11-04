@extends('layouts.dashboard')

@section('title', 'Kelola kelas - Administrator')
@section('page_title', 'Kelola kelas')
@section('page_subtitle', 'Daftar kelas yang muncul saat guru membuat sesi')

@section('content')
@php
    $activeLevel = request('level', 'all');
    $levelTabs = ['all' => 'Semua', '7' => 'Kelas 7', '8' => 'Kelas 8', '9' => 'Kelas 9'];
@endphp
<div class="space-y-6">

    <section aria-label="Ringkasan" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @include('partials.stat-card', ['label' => 'Total kelas', 'value' => $totalClasses, 'caption' => $totalActive . ' aktif', 'icon' => 'graduation-cap', 'tone' => 'green'])
        @include('partials.stat-card', ['label' => 'Kelas 7', 'value' => $countLevel7, 'caption' => 'Rombel', 'icon' => 'layers', 'tone' => 'blue'])
        @include('partials.stat-card', ['label' => 'Kelas 8', 'value' => $countLevel8, 'caption' => 'Rombel', 'icon' => 'layers', 'tone' => 'amber'])
        @include('partials.stat-card', ['label' => 'Kelas 9', 'value' => $countLevel9, 'caption' => 'Rombel', 'icon' => 'layers', 'tone' => 'violet'])
    </section>

    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between lg:border-b lg:border-line">
        <nav class="ui-tabs lg:border-0" aria-label="Tingkat">
            @foreach($levelTabs as $lKey => $lLabel)
                <a href="{{ route('admin.classrooms.index', array_merge(request()->except('level', 'page'), ['level' => $lKey])) }}" @if($activeLevel === (string) $lKey) aria-current="page" @endif
                   class="-mb-px flex min-h-[44px] items-center border-b-2 px-3 text-sm font-semibold {{ $activeLevel === (string) $lKey ? 'border-school text-ink' : 'border-transparent text-ink-3 hover:text-ink' }}">{{ $lLabel }}</a>
            @endforeach
        </nav>
        <div class="flex gap-2 lg:pb-3">
            <form action="{{ route('admin.classrooms.index') }}" method="GET" class="flex-1 lg:w-72" role="search">
                @if($activeLevel !== 'all')<input type="hidden" name="level" value="{{ $activeLevel }}">@endif
                <label for="searchClassInput" class="sr-only">Cari kelas</label>
                <input type="search" id="searchClassInput" name="search" value="{{ request('search') }}" placeholder="Cari nama kelas atau keterangan" class="ui-input">
            </form>
            <button type="button" id="btnOpenAddClassModal" class="ui-btn ui-btn-primary shrink-0">Tambah kelas</button>
        </div>
    </div>

    @if($classrooms->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            @if(request('search'))
                <p class="text-sm font-semibold text-ink">Tidak ada kelas yang cocok</p>
                <p class="mt-1 text-sm text-ink-3">Tidak ditemukan untuk "{{ request('search') }}".</p>
                <a href="{{ route('admin.classrooms.index') }}" class="ui-btn ui-btn-secondary ui-btn-sm mt-4">Hapus pencarian</a>
            @else
                <p class="text-sm font-semibold text-ink">Belum ada kelas</p>
                <p class="mt-1 text-sm text-ink-3">Tambahkan kelas agar guru bisa memilihnya saat membuat sesi.</p>
            @endif
        </div>
    @else
        <div class="ui-card hidden overflow-hidden md:block">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-[13px] text-ink-3">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Kelas</th>
                            <th scope="col" class="px-5 py-3 font-medium">Tingkat</th>
                            <th scope="col" class="px-5 py-3 font-medium">Keterangan</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Sesi</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($classrooms as $cls)
                            <tr class="hover:bg-sheet-muted/60">
                                <td class="px-5 py-3.5 font-semibold text-ink">{{ $cls->name }}</td>
                                <td class="num px-5 py-3.5 text-ink-2">{{ $cls->level }}</td>
                                <td class="max-w-xs truncate px-5 py-3.5 text-ink-2">{{ $cls->description ?: '–' }}</td>
                                <td class="px-5 py-3.5"><span class="ui-badge {{ $cls->is_active ? 'ui-badge-green' : '' }}">{{ $cls->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="num px-5 py-3.5 text-right text-ink-2">{{ $cls->sessions_count }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">@include('admin.classrooms.partials.row-actions', ['cls' => $cls])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <ul class="space-y-3 md:hidden">
            @foreach($classrooms as $cls)
                <li class="ui-card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">Kelas {{ $cls->name }} <span class="ui-badge ml-1 {{ $cls->is_active ? 'ui-badge-green' : '' }}">{{ $cls->is_active ? 'Aktif' : 'Nonaktif' }}</span></p>
                            @if($cls->description)<p class="mt-0.5 text-sm text-ink-2">{{ $cls->description }}</p>@endif
                            <p class="mt-1 text-[13px] text-ink-3">Tingkat {{ $cls->level }} · <span class="num">{{ $cls->sessions_count }}</span> sesi</p>
                        </div>
                        @include('admin.classrooms.partials.row-actions', ['cls' => $cls])
                    </div>
                </li>
            @endforeach
        </ul>

        @if($classrooms->hasPages())
            <div>{{ $classrooms->links() }}</div>
        @endif
    @endif
</div>

@component('admin.partials.modal', ['id' => 'modalAddClass', 'title' => 'Tambah kelas', 'closeClass' => 'btnTutupAddClass'])
    <form action="{{ route('admin.classrooms.store') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label for="addClassName" class="ui-label">Nama kelas</label>
            <input type="text" id="addClassName" name="name" required placeholder="Contoh: 7A" class="ui-input">
            <p class="ui-hint mt-1.5">Nama ini muncul di pilihan kelas saat guru membuat sesi.</p>
        </div>
        <div>
            <label for="addClassLevel" class="ui-label">Tingkat</label>
            <select id="addClassLevel" name="level" required class="ui-select">
                <option value="7" selected>Kelas 7</option>
                <option value="8">Kelas 8</option>
                <option value="9">Kelas 9</option>
            </select>
        </div>
        <div>
            <label for="addClassDescription" class="ui-label">Keterangan <span class="font-normal text-ink-3">(opsional)</span></label>
            <input type="text" id="addClassDescription" name="description" placeholder="Contoh: Kelas unggulan sains" class="ui-input">
        </div>
        <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm text-ink">
            <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 accent-[rgb(var(--c-green))]">
            Aktif (bisa dipilih guru)
        </label>
        <div class="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
            <button type="button" class="btnTutupAddClass ui-btn ui-btn-ghost">Batal</button>
            <button type="submit" class="ui-btn ui-btn-primary">Simpan kelas</button>
        </div>
    </form>
@endcomponent

@component('admin.partials.modal', ['id' => 'modalEditClass', 'title' => 'Ubah kelas', 'closeClass' => 'btnTutupEditClass'])
    <form id="formEditClass" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label for="editClassName" class="ui-label">Nama kelas</label>
            <input type="text" id="editClassName" name="name" required class="ui-input">
        </div>
        <div>
            <label for="editClassLevel" class="ui-label">Tingkat</label>
            <select id="editClassLevel" name="level" required class="ui-select">
                <option value="7">Kelas 7</option>
                <option value="8">Kelas 8</option>
                <option value="9">Kelas 9</option>
            </select>
        </div>
        <div>
            <label for="editClassDescription" class="ui-label">Keterangan <span class="font-normal text-ink-3">(opsional)</span></label>
            <input type="text" id="editClassDescription" name="description" class="ui-input">
        </div>
        <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm text-ink">
            <input type="checkbox" id="editClassActive" name="is_active" value="1" class="h-4 w-4 accent-[rgb(var(--c-green))]">
            Aktif (bisa dipilih guru)
        </label>
        <div class="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
            <button type="button" class="btnTutupEditClass ui-btn ui-btn-ghost">Batal</button>
            <button type="submit" class="ui-btn ui-btn-primary">Simpan perubahan</button>
        </div>
    </form>
@endcomponent

@component('admin.partials.modal', ['id' => 'modalDeleteClass', 'title' => 'Hapus kelas?', 'closeClass' => 'btnTutupDeleteClass', 'size' => 'max-w-md'])
    <p class="text-sm text-ink-2">Kelas <strong id="deleteClassName" class="text-ink"></strong> akan dihapus.</p>
    <p id="deleteClassSessionNotice" class="mt-3 hidden rounded-lg border border-l-4 border-line border-l-marker bg-marker-tint px-3.5 py-2.5 text-sm text-ink">Riwayat sesi lama tetap tersimpan.</p>
    <form id="formDeleteClass" method="POST" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        @csrf
        @method('DELETE')
        <button type="button" class="btnTutupDeleteClass ui-btn ui-btn-ghost">Batal</button>
        <button type="submit" class="ui-btn ui-btn-danger">Hapus kelas</button>
    </form>
@endcomponent

@push('scripts')
@include('admin.partials.modal-script')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        bindAdminModal('modalAddClass', 'modalAddClassCard', '#btnOpenAddClassModal', '.btnTutupAddClass');

        bindAdminModal('modalEditClass', 'modalEditClassCard', '.btnEditClass', '.btnTutupEditClass');
        document.querySelectorAll('.btnEditClass').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('formEditClass').action = `/admin/classrooms/${btn.dataset.id}`;
                document.getElementById('editClassName').value = btn.dataset.name || '';
                document.getElementById('editClassLevel').value = btn.dataset.level || '7';
                document.getElementById('editClassDescription').value = btn.dataset.description || '';
                document.getElementById('editClassActive').checked = btn.dataset.active === '1';
            });
        });

        bindAdminModal('modalDeleteClass', 'modalDeleteClassCard', '.btnDeleteClass', '.btnTutupDeleteClass');
        document.querySelectorAll('.btnDeleteClass').forEach(btn => {
            btn.addEventListener('click', () => {
                const sessions = parseInt(btn.dataset.sessions, 10) || 0;
                document.getElementById('formDeleteClass').action = `/admin/classrooms/${btn.dataset.id}`;
                document.getElementById('deleteClassName').textContent = btn.dataset.name || '';
                const notice = document.getElementById('deleteClassSessionNotice');
                notice.textContent = `Kelas ini punya ${sessions} riwayat sesi. Riwayat itu tetap tersimpan.`;
                notice.classList.toggle('hidden', sessions === 0);
            });
        });
    });
</script>
@endpush
@endsection
