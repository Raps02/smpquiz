@extends('layouts.dashboard')

@section('title', $status === 'archived' ? 'Arsip paket soal' : 'Bank soal')
@section('page_title', $status === 'archived' ? 'Arsip paket soal' : 'Bank soal')
@section('page_subtitle', $status === 'archived' ? 'Paket di arsip terhapus otomatis setelah 30 hari' : 'Paket soal yang bisa Anda pakai untuk sesi')

@section('content')
@php
    $tabLink = fn (string $tab) => route('quiz.index', array_filter(array_merge(request()->all(), ['status' => $tab])));
    $isArchive = $status === 'archived';
    $isFiltered = request()->filled('search') || (request()->filled('subject') && request('subject') !== 'all');
@endphp

<div class="space-y-6">

    <!-- Tab aktif / arsip -->
    <nav class="ui-tabs" aria-label="Status paket">
        @foreach(['active' => ['Aktif', $activeCount], 'archived' => ['Arsip', $archivedCount]] as $tab => [$label, $count])
            @php $on = ($tab === 'archived') === $isArchive; @endphp
            <a href="{{ $tabLink($tab) }}" @if($on) aria-current="page" @endif
               class="-mb-px flex min-h-[44px] items-center gap-2 border-b-2 px-3 text-sm font-semibold transition-colors {{ $on ? 'border-school text-ink' : 'border-transparent text-ink-3 hover:text-ink' }}">
                {{ $label }} <span class="num text-[13px] font-medium text-ink-3">{{ $count }}</span>
            </a>
        @endforeach
    </nav>

    <!-- Pencarian, filter, aksi -->
    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <form action="{{ route('quiz.index') }}" method="GET" id="quizSearchForm" class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_220px] lg:max-w-2xl">
            @if($isArchive)<input type="hidden" name="status" value="archived">@endif
            @if(request()->filled('scope'))<input type="hidden" name="scope" value="{{ request('scope') }}">@endif
            <div>
                <label for="searchQuizInput" class="sr-only">Cari paket soal</label>
                <input type="search" name="search" id="searchQuizInput" value="{{ request('search') }}" placeholder="Cari judul atau topik" class="ui-input">
            </div>
            <div>
                <label for="filterSubject" class="sr-only">Mata pelajaran</label>
                <select name="subject" id="filterSubject" onchange="this.form.submit()" class="ui-select">
                    <option value="all">Semua mata pelajaran</option>
                    @if(isset($subjects) && $subjects->isNotEmpty())
                        @foreach($subjects as $subj)
                            <option value="{{ strtolower($subj->name) }}" {{ (request('subject') === strtolower($subj->name) || request('subject') === $subj->name) ? 'selected' : '' }}>{{ $subj->name }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
        </form>

        @unless($isArchive)
            <div class="flex shrink-0 gap-2">
                <a href="{{ route('quiz.create') }}" class="ui-btn ui-btn-primary flex-1 sm:flex-none">Tambah paket</a>
                <details class="ui-menu">
                    <summary class="ui-btn ui-btn-secondary">Lainnya</summary>
                    <div class="ui-menu-panel">
                        <button type="button" class="btnOpenModalImportExcel ui-menu-item">Impor dari Excel</button>
                        <button type="button" class="btnOpenModalAI ui-menu-item">Buat soal dengan AI</button>
                    </div>
                </details>
            </div>
        @endunless
    </div>

    <!-- Daftar paket -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" id="quizGrid">
        @forelse($quizzes as $quiz)
            @php
                $daysLeft = $isArchive ? max(0, 30 - (int) ($quiz->deleted_at ? $quiz->deleted_at->diffInDays(now()) : 0)) : null;
            @endphp
            <article class="quiz-card ui-card flex flex-col p-5" data-subject="{{ strtolower($quiz->subject) }}">
                <p class="text-[13px] text-ink-3">{{ ucfirst($quiz->subject) }} · Kelas {{ $quiz->grade ?? '7' }}</p>
                <h3 class="mt-1 text-base font-bold leading-snug text-ink">{{ $quiz->title }}</h3>
                @if($quiz->description || $quiz->topic)
                    <p class="mt-1 line-clamp-2 text-sm text-ink-2">{{ $quiz->description ?? $quiz->topic }}</p>
                @endif

                <p class="mt-3 text-[13px] text-ink-2">
                    <span class="num font-semibold text-ink">{{ $quiz->questions_count }}</span> soal ·
                    {{ ucfirst($quiz->difficulty) }} ·
                    <span class="num">{{ $quiz->duration_per_question }}</span> detik per soal
                </p>
                @if($isArchive)
                    <p class="mt-1 text-[13px] {{ $daysLeft <= 5 ? 'font-semibold text-danger' : 'text-ink-3' }}">Terhapus dalam <span class="num">{{ $daysLeft }}</span> hari</p>
                @endif

                <div class="mt-auto flex items-center gap-2 pt-5">
                    @if($isArchive)
                        <button type="button" class="btnRestoreQuiz ui-btn ui-btn-secondary ui-btn-sm flex-1" data-id="{{ $quiz->id }}" data-title="{{ $quiz->title }}">Pulihkan</button>
                        <details class="ui-menu">
                            <summary class="ui-btn ui-btn-ghost ui-btn-sm" aria-label="Aksi lain untuk {{ $quiz->title }}">Lainnya</summary>
                            <div class="ui-menu-panel up">
                                <button type="button" class="btnForceDeleteQuiz ui-menu-item is-danger" data-id="{{ $quiz->id }}" data-title="{{ $quiz->title }}">Hapus permanen</button>
                            </div>
                        </details>
                    @else
                        <button type="button" class="btnOpenModalSesi btnPlayQuiz ui-btn ui-btn-primary ui-btn-sm flex-1" data-quiz-id="{{ $quiz->id }}">Mainkan</button>
                        <details class="ui-menu">
                            <summary class="ui-btn ui-btn-ghost ui-btn-sm" aria-label="Aksi lain untuk {{ $quiz->title }}">Lainnya</summary>
                            <div class="ui-menu-panel up">
                                <a href="{{ route('quiz.edit', $quiz->id) }}" class="ui-menu-item">Edit</a>
                                <button type="button" class="btnArchiveQuiz ui-menu-item is-danger" data-id="{{ $quiz->id }}" data-title="{{ $quiz->title }}">Pindahkan ke arsip</button>
                            </div>
                        </details>
                    @endif
                </div>
            </article>
        @empty
            <div class="ui-card col-span-full px-6 py-12 text-center">
                @if($isFiltered)
                    <p class="text-sm font-semibold text-ink">Tidak ada paket yang cocok</p>
                    <p class="mt-1 text-sm text-ink-3">Coba kata kunci atau mata pelajaran lain.</p>
                    <a href="{{ route('quiz.index', ['status' => $status]) }}" class="ui-btn ui-btn-secondary ui-btn-sm mt-4">Hapus filter</a>
                @elseif($isArchive)
                    <p class="text-sm font-semibold text-ink">Arsip kosong</p>
                    <p class="mt-1 text-sm text-ink-3">Paket yang Anda arsipkan disimpan di sini selama 30 hari.</p>
                @else
                    <p class="text-sm font-semibold text-ink">Belum ada paket soal</p>
                    <p class="mt-1 text-sm text-ink-3">Buat paket pertama Anda, atau impor dari Excel.</p>
                    <a href="{{ route('quiz.create') }}" class="ui-btn ui-btn-primary ui-btn-sm mt-4">Tambah paket</a>
                @endif
            </div>
        @endforelse
    </div>
</div>

<!-- Konfirmasi: arsipkan -->
<div id="modalArchiveQuiz" class="fixed inset-0 z-50 hidden items-end justify-center opacity-0 transition-opacity duration-200 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="archiveQuizHeading">
    <div class="modalBackdrop absolute inset-0 bg-black/50"></div>
    <div id="modalArchiveQuizCard" class="relative z-10 w-full max-w-md scale-95 rounded-t-2xl border border-line bg-sheet p-6 shadow-2xl transition-transform duration-200 sm:rounded-2xl">
        <h2 id="archiveQuizHeading" class="text-lg font-bold text-ink">Pindahkan ke arsip?</h2>
        <p class="mt-2 text-sm text-ink-2"><strong id="archiveQuizTitle" class="text-ink"></strong> tidak bisa dipakai untuk sesi dan akan terhapus otomatis setelah 30 hari. Anda bisa memulihkannya sebelum itu.</p>
        <form id="formArchiveQuiz" method="POST" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            @csrf
            @method('DELETE')
            <button type="button" class="btnTutupArchiveQuiz ui-btn ui-btn-ghost">Batal</button>
            <button type="submit" class="ui-btn ui-btn-primary">Pindahkan ke arsip</button>
        </form>
    </div>
</div>

<!-- Konfirmasi: pulihkan -->
<div id="modalRestoreQuiz" class="fixed inset-0 z-50 hidden items-end justify-center opacity-0 transition-opacity duration-200 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="restoreQuizHeading">
    <div class="modalBackdrop absolute inset-0 bg-black/50"></div>
    <div id="modalRestoreQuizCard" class="relative z-10 w-full max-w-md scale-95 rounded-t-2xl border border-line bg-sheet p-6 shadow-2xl transition-transform duration-200 sm:rounded-2xl">
        <h2 id="restoreQuizHeading" class="text-lg font-bold text-ink">Pulihkan paket soal?</h2>
        <p class="mt-2 text-sm text-ink-2"><strong id="restoreQuizTitle" class="text-ink"></strong> akan kembali ke daftar aktif dan bisa dipakai untuk sesi.</p>
        <form id="formRestoreQuiz" method="POST" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            @csrf
            <button type="button" class="btnTutupRestoreQuiz ui-btn ui-btn-ghost">Batal</button>
            <button type="submit" class="ui-btn ui-btn-primary">Pulihkan</button>
        </form>
    </div>
</div>

<!-- Konfirmasi: hapus permanen -->
<div id="modalForceDeleteQuiz" class="fixed inset-0 z-50 hidden items-end justify-center opacity-0 transition-opacity duration-200 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="forceDeleteQuizHeading">
    <div class="modalBackdrop absolute inset-0 bg-black/50"></div>
    <div id="modalForceDeleteQuizCard" class="relative z-10 w-full max-w-md scale-95 rounded-t-2xl border border-line bg-sheet p-6 shadow-2xl transition-transform duration-200 sm:rounded-2xl">
        <h2 id="forceDeleteQuizHeading" class="text-lg font-bold text-ink">Hapus permanen?</h2>
        <p class="mt-2 text-sm text-ink-2">Semua soal dan kunci di <strong id="forceDeleteQuizTitle" class="text-ink"></strong> akan dihapus sekarang dan tidak bisa dikembalikan.</p>
        <form id="formForceDeleteQuiz" method="POST" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            @csrf
            @method('DELETE')
            <button type="button" class="btnTutupForceDeleteQuiz ui-btn ui-btn-ghost">Batal</button>
            <button type="submit" class="ui-btn ui-btn-danger">Hapus permanen</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Pencarian cepat di sisi klien (filter server tetap berjalan saat formulir dikirim)
        const searchInput = document.getElementById('searchQuizInput');
        const filterSelect = document.getElementById('filterSubject');
        const cards = document.querySelectorAll('.quiz-card');

        function filterCards() {
            const query = searchInput?.value.toLowerCase().trim() || '';
            const selectedSubject = (filterSelect?.value || 'all').toLowerCase().trim();
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                const cardSubject = (card.getAttribute('data-subject') || '').toLowerCase().trim();
                const matchesQuery = !query || text.includes(query);
                const matchesSubject = selectedSubject === 'all' || cardSubject === selectedSubject || cardSubject.includes(selectedSubject) || selectedSubject.includes(cardSubject);
                card.style.display = (matchesQuery && matchesSubject) ? '' : 'none';
            });
        }
        searchInput?.addEventListener('input', filterCards);

        // "Mainkan": buka modal Buat sesi dengan paket ini sudah terpilih
        document.querySelectorAll('.btnPlayQuiz').forEach(btn => {
            btn.addEventListener('click', () => {
                const select = document.getElementById('modal_quiz_title');
                const hidden = document.getElementById('modal_hidden_quiz_id');
                const opt = select ? select.querySelector(`option[data-quiz-id="${btn.getAttribute('data-quiz-id')}"]`) : null;
                if (opt) {
                    select.value = opt.value;
                    if (hidden) hidden.value = opt.getAttribute('data-quiz-id');
                }
            });
        });

        function bindModal(modalId, cardId, openBtnsSelector, closeBtnsSelector) {
            const modal = document.getElementById(modalId);
            const card = document.getElementById(cardId);
            const backdrop = modal?.querySelector('.modalBackdrop');
            function open() {
                if (!modal) return;
                modal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    modal.classList.replace('opacity-0', 'opacity-100');
                    card?.classList.replace('scale-95', 'scale-100');
                    modal.querySelector('button[type="submit"]')?.focus();
                });
            }
            function close() {
                if (!modal) return;
                modal.classList.replace('opacity-100', 'opacity-0');
                card?.classList.replace('scale-100', 'scale-95');
                setTimeout(() => modal.classList.add('hidden'), 200);
            }
            document.querySelectorAll(openBtnsSelector).forEach(btn => btn.addEventListener('click', open));
            document.querySelectorAll(closeBtnsSelector).forEach(btn => btn.addEventListener('click', close));
            backdrop?.addEventListener('click', close);
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) close(); });
            return { open, close };
        }

        const wire = (btnSel, modalId, cardId, closeSel, formId, titleId, action) => {
            bindModal(modalId, cardId, btnSel, closeSel);
            document.querySelectorAll(btnSel).forEach(btn => {
                btn.addEventListener('click', () => {
                    const form = document.getElementById(formId);
                    if (form) form.action = action(btn.getAttribute('data-id'));
                    const titleEl = document.getElementById(titleId);
                    if (titleEl) titleEl.textContent = btn.getAttribute('data-title');
                });
            });
        };
        wire('.btnArchiveQuiz', 'modalArchiveQuiz', 'modalArchiveQuizCard', '.btnTutupArchiveQuiz', 'formArchiveQuiz', 'archiveQuizTitle', id => `/quiz/${id}`);
        wire('.btnRestoreQuiz', 'modalRestoreQuiz', 'modalRestoreQuizCard', '.btnTutupRestoreQuiz', 'formRestoreQuiz', 'restoreQuizTitle', id => `/quiz/${id}/restore`);
        wire('.btnForceDeleteQuiz', 'modalForceDeleteQuiz', 'modalForceDeleteQuizCard', '.btnTutupForceDeleteQuiz', 'formForceDeleteQuiz', 'forceDeleteQuizTitle', id => `/quiz/${id}/force`);
    });
</script>
@endpush
