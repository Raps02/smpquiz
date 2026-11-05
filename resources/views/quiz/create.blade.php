@extends('layouts.dashboard')

@section('title', isset($quiz) ? 'Edit paket: ' . $quiz->title : 'Buat paket soal')
@section('page_title', isset($quiz) ? 'Edit paket soal' : 'Buat paket soal')
@section('page_subtitle', 'Tulis soal manual, impor dari Excel, atau buat dengan AI')

@push('styles')
<style>
    .q-tab-btn { min-width: 40px; min-height: 40px; padding: 0 .75rem; border-radius: var(--radius-md); border: 1px solid rgb(var(--c-line-strong)); background: rgb(var(--c-sheet)); color: rgb(var(--c-ink-2)); font-weight: 600; font-size: .875rem; font-variant-numeric: tabular-nums; }
    .q-tab-btn:hover { background: rgb(var(--c-sheet-muted)); color: rgb(var(--c-ink)); }
    .q-tab-btn[aria-current="true"] { background: rgb(var(--c-green-solid)); border-color: rgb(var(--c-green-solid)); color: rgb(var(--c-on-green)); }
</style>
@endpush

@section('content')
@php
    $optionMeta = [
        'A' => 'bg-[#D64545]',
        'B' => 'bg-[#2F6FD0]',
        'C' => 'bg-[#C98A00]',
        'D' => 'bg-[#1F8A5B]',
    ];
@endphp
<div class="space-y-6">

    <!-- Aksi halaman -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('quiz.index') }}" class="text-sm font-semibold text-ink-2 hover:text-ink">Kembali ke bank soal</a>
        <div class="flex items-center gap-2">
            <details class="ui-menu">
                <summary class="ui-btn ui-btn-secondary">Lainnya</summary>
                <div class="ui-menu-panel">
                    <button type="button" class="btnOpenModalImportExcel ui-menu-item">Impor dari Excel</button>
                    <button type="button" class="btnOpenModalAI ui-menu-item">Buat soal dengan AI</button>
                </div>
            </details>
            <button type="button" id="btnSaveQuestionPackage" class="ui-btn ui-btn-primary">Simpan paket</button>
        </div>
    </div>

    @if(Auth::user()?->role === 'guru' && (!isset($subjects) || $subjects->isEmpty()))
        <div class="flex flex-col gap-3 rounded-lg border border-marker/60 bg-marker-tint p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-ink">Belum ada mata pelajaran yang disetujui</p>
                <p class="mt-0.5 text-[13px] text-ink-2">Paket soal hanya bisa dibuat untuk mata pelajaran yang sudah disetujui admin.</p>
            </div>
            <a href="{{ route('settings.index') }}" class="ui-btn ui-btn-secondary ui-btn-sm shrink-0">Ajukan mata pelajaran</a>
        </div>
    @endif

    <!-- Identitas paket -->
    <section class="ui-card p-5 sm:p-6" aria-labelledby="identitasPaketJudul">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 id="identitasPaketJudul" class="ui-section-title text-base font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="notebook-pen"></i></span>Identitas paket</h2>
            <span id="totalQuestionsCountBadge" class="num text-[13px] text-ink-3">1 soal</span>
        </div>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
            <div class="md:col-span-6">
                <label for="packageTitleInput" class="ui-label">Judul paket</label>
                <input type="text" id="packageTitleInput" value="{{ isset($quiz) ? $quiz->title : '' }}" placeholder="Contoh: Matematika Kelas 7, Bilangan Bulat" class="ui-input">
            </div>
            <div class="md:col-span-4">
                <label for="packageSubjectSelect" class="ui-label">Mata pelajaran</label>
                <div class="select-dropdown-wrapper">
                    <select id="packageSubjectSelect" class="ui-select">
                        @if(isset($subjects) && $subjects->count() > 0)
                            @foreach($subjects as $subj)
                                <option value="{{ $subj->name }}"@if(isset($quiz) && $quiz->subject === $subj->name) selected @endif>{{ $subj->name }}{{ $subj->code ? ' (' . $subj->code . ')' : '' }}</option>
                            @endforeach
                        @elseif(Auth::user()?->role === 'guru')
                            <option value="" disabled selected>Belum ada mata pelajaran</option>
                        @else
                            @foreach(['IPA Terpadu', 'Matematika', 'Bahasa Inggris', 'Pendidikan Agama Islam'] as $fallbackSubject)
                                <option value="{{ $fallbackSubject }}"@if(isset($quiz) && $quiz->subject === $fallbackSubject) selected @endif>{{ $fallbackSubject }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>
            <div class="md:col-span-2">
                <label for="packageDefaultTimer" class="ui-label">Waktu standar</label>
                <div class="select-dropdown-wrapper">
                    <select id="packageDefaultTimer" class="ui-select">
                        <option value="15">15 detik</option>
                        <option value="20" selected>20 detik</option>
                        <option value="30">30 detik</option>
                        <option value="60">60 detik</option>
                    </select>
                </div>
            </div>
        </div>
    </section>

    <!-- Ringkasan semua soal (muncul setelah impor / AI) -->
    <section id="questionSummaryCard" class="ui-card hidden overflow-hidden" aria-labelledby="ringkasanJudul">
        <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
            <div>
                <h2 id="ringkasanJudul" class="ui-section-title text-sm font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="list-checks"></i></span><span>Semua soal (<span id="summaryTableCount" class="num">1</span>)</span></h2>
                <p class="text-[13px] text-ink-3">Klik baris untuk menyunting soal tersebut.</p>
            </div>
            <button type="button" id="btnCloseSummaryCard" class="ui-btn ui-btn-ghost ui-btn-sm">Tutup</button>
        </div>
        <div class="max-h-80 overflow-auto">
            <table class="w-full border-collapse text-left text-[13px]">
                <thead class="sticky top-0 z-10 border-b border-line bg-sheet text-ink-3">
                    <tr>
                        <th scope="col" class="w-10 px-3 py-2.5 font-medium">No</th>
                        <th scope="col" class="min-w-[220px] px-3 py-2.5 font-medium">Pertanyaan</th>
                        <th scope="col" class="min-w-[110px] px-3 py-2.5 font-medium">A</th>
                        <th scope="col" class="min-w-[110px] px-3 py-2.5 font-medium">B</th>
                        <th scope="col" class="min-w-[110px] px-3 py-2.5 font-medium">C</th>
                        <th scope="col" class="min-w-[110px] px-3 py-2.5 font-medium">D</th>
                        <th scope="col" class="px-3 py-2.5 text-center font-medium">Kunci</th>
                        <th scope="col" class="px-3 py-2.5 text-center font-medium">Waktu</th>
                        <th scope="col" class="px-3 py-2.5"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody id="summaryTableBody" class="divide-y divide-line text-ink-2"></tbody>
            </table>
        </div>
    </section>

    <!-- Navigasi nomor soal -->
    <nav id="questionTabsContainer" class="flex flex-wrap items-center gap-1.5" aria-label="Nomor soal">
        <button type="button" class="q-tab-btn shrink-0" data-index="0">1</button>
        <button type="button" id="btnAddNewQuestion" class="ui-btn ui-btn-ghost ui-btn-sm shrink-0 text-school">Tambah soal</button>
    </nav>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">

        <!-- Editor soal -->
        <section class="ui-card space-y-5 p-5 sm:p-6 lg:col-span-7" aria-labelledby="currentQuestionTitle">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-ink" id="currentQuestionTitle">Soal nomor 1</h2>
                <span id="currentQuestionBadge" class="sr-only">1</span>
                <div class="flex items-center gap-2">
                    <label for="timeLimit" class="text-[13px] text-ink-3">Waktu</label>
                    <div class="select-dropdown-wrapper">
                        <select id="timeLimit" class="ui-select min-h-[36px] py-1.5 text-[13px]">
                            <option value="10">10 detik</option>
                            <option value="15">15 detik</option>
                            <option value="20" selected>20 detik</option>
                            <option value="30">30 detik</option>
                            <option value="60">60 detik</option>
                        </select>
                    </div>
                    <button type="button" id="btnDeleteCurrentQuestion" class="ui-btn ui-btn-ghost ui-btn-sm text-danger">Hapus soal</button>
                </div>
            </div>

            <div>
                <label for="questionInput" class="ui-label">Pertanyaan</label>
                <textarea id="questionInput" rows="3" placeholder="Tulis pertanyaan di sini" class="ui-textarea"></textarea>
            </div>

            <!-- Gambar (opsional) -->
            <div>
                <p class="ui-label">Gambar <span class="font-normal text-ink-3">(opsional)</span></p>
                <div id="imagePreviewContainer" class="relative mb-2 hidden items-center justify-center rounded-lg border border-line bg-sheet-muted p-2 [&:not(.hidden)]:flex">
                    <img id="imagePreviewElement" src="" alt="Gambar soal" class="max-h-44 max-w-full rounded-md object-contain">
                    <button type="button" id="btnRemoveQuestionImage" class="ui-btn ui-btn-secondary ui-btn-sm absolute right-2 top-2">Hapus gambar</button>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label class="ui-btn ui-btn-secondary ui-btn-sm shrink-0 cursor-pointer">
                        <span id="btnUploadImageLabel">Pilih file</span>
                        <input type="file" id="questionImageFileInput" accept="image/png,image/jpeg,image/webp,image/gif" class="sr-only">
                    </label>
                    <span class="hidden text-[13px] text-ink-3 sm:inline">atau</span>
                    <label for="questionImageUrlInput" class="sr-only">Tautan gambar</label>
                    <input type="url" id="questionImageUrlInput" placeholder="Tempel tautan gambar (https://…)" class="ui-input min-h-[36px] py-1.5 text-[13px]">
                </div>
            </div>

            <!-- Pilihan jawaban -->
            <fieldset class="space-y-3">
                <legend class="ui-label">Pilihan jawaban</legend>
                <p class="ui-hint -mt-1 mb-1">Tandai satu pilihan sebagai kunci. Penjelasan muncul di HP siswa setelah menjawab.</p>
                @foreach($optionMeta as $code => $color)
                    <div class="rounded-lg border border-line p-3 focus-within:border-school">
                        <div class="flex items-center gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-[13px] font-bold text-white {{ $color }}" aria-hidden="true">{{ $code }}</span>
                            <label for="option{{ $code }}" class="sr-only">Pilihan {{ $code }}</label>
                            <input type="text" id="option{{ $code }}" value="" placeholder="Pilihan {{ $code }}" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm font-semibold text-ink outline-none placeholder:font-normal placeholder:text-ink-3 focus:ring-0">
                            <label class="flex shrink-0 cursor-pointer items-center gap-1.5 text-[13px] text-ink-2">
                                <input type="radio" name="correct_answer" value="{{ $code }}" id="correct{{ $code }}" class="h-4 w-4 accent-[rgb(var(--c-green))]" {{ $code === 'A' ? 'checked' : '' }}>
                                Kunci
                            </label>
                        </div>
                        <label for="explanation{{ $code }}" class="sr-only">Penjelasan pilihan {{ $code }}</label>
                        <input type="text" id="explanation{{ $code }}" value="" placeholder="Penjelasan bila siswa memilih {{ $code }}" class="mt-2 w-full rounded-md border border-line bg-paper px-2.5 py-2 text-[13px] text-ink-2 outline-none placeholder:text-ink-3 focus:border-school">
                    </div>
                @endforeach
            </fieldset>

            <!-- Penanda untuk game PC 3D Lab (opsional) -->
            <div class="rounded-lg border border-line p-3">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <label for="pcComponentSelect" class="ui-label">Komponen PC <span class="font-normal text-ink-3">(opsional, untuk game PC 3D Lab)</span></label>
                        <div class="select-dropdown-wrapper">
                            <select id="pcComponentSelect" class="ui-select min-h-[36px] py-1.5 text-[13px]">
                                <option value="">Tidak terkait komponen</option>
                                @foreach(App\Models\Question::PC_COMPONENTS as $pcKey => $pcLabel)
                                    <option value="{{ $pcKey }}">{{ $pcLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="flex shrink-0 cursor-pointer items-center gap-2 text-[13px] text-ink-2 sm:pb-2">
                        <input type="checkbox" id="pcClickInput" class="h-4 w-4 accent-[rgb(var(--c-green))]">
                        Jawab dengan klik komponen 3D
                    </label>
                </div>
                <p id="pcComponentHint" class="ui-hint mt-2">Soal muncul saat komponen ini dipasang di game PC 3D Lab.</p>
            </div>
        </section>

        <!-- Pratinjau layar HP siswa -->
        <aside class="lg:col-span-5 lg:sticky lg:top-24" aria-labelledby="pratinjauJudul">
            <h2 id="pratinjauJudul" class="ui-section-title mb-2 text-sm font-semibold text-ink-2"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="smartphone"></i></span>Pratinjau di HP siswa</h2>
            <div class="mx-auto max-w-sm rounded-[28px] border border-line bg-[#111827] p-3">
                <div class="flex min-h-[460px] flex-col justify-between gap-3 rounded-[20px] bg-[#182234] p-4 text-[#ECEEF3]">
                    <div class="flex items-center justify-between text-[13px]">
                        <span id="previewQuestionNum" class="font-semibold">Soal 1 / 1</span>
                        <span id="previewTimerBadge" class="num rounded-full bg-white/10 px-2 py-0.5 font-semibold">20 dtk</span>
                    </div>

                    <div class="rounded-xl bg-white/5 p-3.5">
                        <div id="previewQuestionImageContainer" class="mb-2.5 hidden items-center justify-center overflow-hidden rounded-lg bg-black/30 p-1 [&:not(.hidden)]:flex">
                            <img id="previewQuestionImage" src="" alt="Gambar soal" class="max-h-32 w-auto rounded-md object-contain">
                        </div>
                        <p id="previewQuestionText" class="text-center text-sm font-semibold leading-relaxed">Pertanyaan akan tampil di sini.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        @foreach($optionMeta as $code => $color)
                            <button type="button" class="preview-choice-btn flex min-h-[60px] flex-col items-center justify-center rounded-lg p-2.5 text-center text-white transition-transform active:scale-[0.97] {{ $color }}" data-code="{{ $code }}">
                                <span class="text-[11px] font-semibold opacity-80">{{ $code }}</span>
                                <span id="previewOpt{{ $code }}" class="max-w-full truncate text-[13px] font-bold">Pilihan {{ $code }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div id="previewAIFeedbackBox" class="rounded-lg border border-white/10 bg-white/5 p-3" aria-live="polite">
                        <p id="previewAIFeedbackText" class="text-[13px] leading-snug text-[#A9B1C2]">Ketuk salah satu pilihan untuk melihat penjelasan yang akan diterima siswa.</p>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const PC_COMPONENT_LABELS = @json(App\Models\Question::PC_COMPONENTS);

        // Data State Array Soal
        @if(isset($quiz) && $quiz->questions->isNotEmpty())
        let questionsData = {!! json_encode($quiz->questions->map(function ($q, $idx) {
            $options = is_array($q->options) ? $q->options : (json_decode($q->options, true) ?? []);
            $standardCodes = ['A', 'B', 'C', 'D'];
            $normalizedOptions = [];
            foreach ($standardCodes as $code) {
                $found = null;
                foreach ($options as $opt) {
                    if (($opt['kode'] ?? '') === $code) {
                        $found = $opt;
                        break;
                    }
                }
                $normalizedOptions[] = [
                    'kode' => $code,
                    'teks' => $found['teks'] ?? '',
                    'penjelasan' => $found['penjelasan'] ?? '',
                ];
            }
            return [
                'nomor' => $idx + 1,
                'pertanyaan' => $q->question,
                'gambar' => $q->image ?? '',
                'durasi' => $q->duration ?? 20,
                'kunci' => $q->correct_answer ?? 'A',
                'pilihan' => $normalizedOptions,
                'komponen' => $q->pc_component ?? '',
                'jawab_klik' => (bool) $q->pc_click,
            ];
        })->values()) !!};
        @else
        let questionsData = [
            {
                nomor: 1,
                pertanyaan: "",
                gambar: "",
                durasi: 20,
                kunci: "A",
                komponen: "",
                jawab_klik: false,
                pilihan: [
                    { kode: 'A', teks: '', penjelasan: '' },
                    { kode: 'B', teks: '', penjelasan: '' },
                    { kode: 'C', teks: '', penjelasan: '' },
                    { kode: 'D', teks: '', penjelasan: '' },
                ]
            }
        ];
        @endif

        let currentIndex = 0;

        // Elemen DOM Form
        const tabsContainer = document.getElementById('questionTabsContainer');
        const btnAddNew = document.getElementById('btnAddNewQuestion');
        const qBadge = document.getElementById('currentQuestionBadge');
        const qTitle = document.getElementById('currentQuestionTitle');
        const qInput = document.getElementById('questionInput');
        const timerSelect = document.getElementById('timeLimit');
        const btnDelete = document.getElementById('btnDeleteCurrentQuestion');
        const totalCountBadge = document.getElementById('totalQuestionsCountBadge');

        // Elemen Gambar Soal
        const qImageFileInput = document.getElementById('questionImageFileInput');
        const qImageUrlInput = document.getElementById('questionImageUrlInput');
        const imgPreviewContainer = document.getElementById('imagePreviewContainer');
        const imgPreviewElement = document.getElementById('imagePreviewElement');
        const btnRemoveImage = document.getElementById('btnRemoveQuestionImage');

        const optA = document.getElementById('optionA');
        const expA = document.getElementById('explanationA');
        const optB = document.getElementById('optionB');
        const expB = document.getElementById('explanationB');
        const optC = document.getElementById('optionC');
        const expC = document.getElementById('explanationC');
        const optD = document.getElementById('optionD');
        const expD = document.getElementById('explanationD');
        const radioKeys = document.querySelectorAll('input[name="correct_answer"]');
        const pcComponentSelect = document.getElementById('pcComponentSelect');
        const pcClickInput = document.getElementById('pcClickInput');
        const pcComponentHint = document.getElementById('pcComponentHint');

        // Mode klik hanya untuk komponen yang bisa diklik (bukan soal penutup POST).
        function syncPcControls() {
            if (!pcComponentSelect || !pcClickInput) return;
            const comp = pcComponentSelect.value;
            const clickable = comp !== '' && comp !== 'post';
            pcClickInput.disabled = !clickable;
            if (!clickable) pcClickInput.checked = false;
            pcClickInput.closest('label')?.classList.toggle('opacity-50', !clickable);
            const name = pcComponentSelect.options[pcComponentSelect.selectedIndex]?.text || '';
            if (pcComponentHint) {
                pcComponentHint.textContent = comp === ''
                    ? 'Di game PC 3D Lab, soal ini ditanyakan setelah PC selesai dirakit.'
                    : (pcClickInput.checked
                        ? `Siswa menjawab dengan mengklik ${name} pada model 3D setelah PC dirakit. Pilihan A–D tetap dipakai di game lain, jadi isi kuncinya dengan ${name}.`
                        : (comp === 'post'
                            ? 'Ditanyakan saat PC selesai dirakit dan dinyalakan.'
                            : `Ditanyakan saat ${name} dipasang di game PC 3D Lab.`));
            }
        }
        pcComponentSelect?.addEventListener('change', () => { syncPcControls(); saveCurrentFormState(); renderSummaryTable(); });
        pcClickInput?.addEventListener('change', () => { syncPcControls(); saveCurrentFormState(); renderSummaryTable(); });

        // Elemen Mockup Preview Ponsel
        const prevQText = document.getElementById('previewQuestionText');
        const prevQNum = document.getElementById('previewQuestionNum');
        const prevTimerBadge = document.getElementById('previewTimerBadge');
        const prevOptA = document.getElementById('previewOptA');
        const prevOptB = document.getElementById('previewOptB');
        const prevOptC = document.getElementById('previewOptC');
        const prevOptD = document.getElementById('previewOptD');
        const prevAIFeedbackBox = document.getElementById('previewAIFeedbackBox');
        const prevAIFeedbackText = document.getElementById('previewAIFeedbackText');
        const prevQImageContainer = document.getElementById('previewQuestionImageContainer');
        const prevQImage = document.getElementById('previewQuestionImage');

        // Elemen Ringkasan Soal Table
        const btnToggleSummary = document.getElementById('btnToggleQuestionSummary');
        const summaryCard = document.getElementById('questionSummaryCard');
        const btnCloseSummary = document.getElementById('btnCloseSummaryCard');
        const summaryTableBody = document.getElementById('summaryTableBody');
        const summaryTableCount = document.getElementById('summaryTableCount');
        const summaryBadgeCount = document.getElementById('summaryBadgeCount');

        // Render Tabel Ringkasan Seluruh Butir Soal
        function renderSummaryTable() {
            if (!summaryTableBody) return;

            if (summaryTableCount) summaryTableCount.textContent = questionsData.length;
            if (summaryBadgeCount) summaryBadgeCount.textContent = questionsData.length;

            summaryTableBody.innerHTML = questionsData.map((q, idx) => {
                const getOptText = (code) => {
                    const opt = q.pilihan.find(p => p.kode === code);
                    return opt ? opt.teks : '-';
                };

                const isCurrent = (idx === currentIndex);
                const hasImage = Boolean(q.gambar);

                return `
                    <tr class="cursor-pointer hover:bg-sheet-muted ${isCurrent ? 'bg-school-tint/50' : ''}" data-row-idx="${idx}">
                        <td class="num px-3 py-2.5 font-semibold ${isCurrent ? 'text-school' : 'text-ink-3'}">${idx + 1}</td>
                        <td class="max-w-[280px] px-3 py-2.5">
                            <div class="line-clamp-2 text-ink ${isCurrent ? 'font-semibold' : ''}">${escapeHtml(q.pertanyaan || '-')}</div>
                            ${hasImage ? '<div class="mt-0.5 text-xs text-ink-3">Ada gambar</div>' : ''}
                            ${q.komponen ? `<div class="mt-0.5 text-xs text-school">PC 3D Lab: ${escapeHtml(PC_COMPONENT_LABELS[q.komponen] || q.komponen)}${q.jawab_klik ? ' · klik 3D' : ''}</div>` : ''}
                        </td>
                        ${['A', 'B', 'C', 'D'].map(code => `<td class="max-w-[130px] truncate px-3 py-2.5 ${q.kunci === code ? 'font-semibold text-school' : ''}">${escapeHtml(getOptText(code))}</td>`).join('')}
                        <td class="px-3 py-2.5 text-center font-semibold text-school">${escapeHtml(q.kunci)}</td>
                        <td class="num px-3 py-2.5 text-center text-ink-3">${escapeHtml(q.durasi || 20)} dtk</td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-right">
                            <button type="button" class="btn-summary-del rounded-md px-2 py-1 text-xs font-semibold text-danger hover:bg-danger-tint" data-index="${idx}">Hapus</button>
                        </td>
                    </tr>
                `;
            }).join('');

            // Pasang event listener aksi baris
            summaryTableBody.querySelectorAll('tr').forEach(row => {
                row.addEventListener('click', (e) => {
                    // Hindari trigger jika tombol aksi hapus ditekan
                    if (e.target.closest('.btn-summary-del')) return;
                    const targetIdx = parseInt(row.getAttribute('data-row-idx'), 10);
                    if (!isNaN(targetIdx)) {
                        saveCurrentFormState();
                        currentIndex = targetIdx;
                        loadQuestionToForm(currentIndex);
                        renderTabs();
                        renderSummaryTable();
                    }
                });
            });

            summaryTableBody.querySelectorAll('.btn-summary-del').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const targetIdx = parseInt(btn.getAttribute('data-index'), 10);
                    if (questionsData.length <= 1) {
                        if (window.showToast) window.showToast('Paket soal minimal harus memiliki 1 butir pertanyaan.', 'warning');
                        return;
                    }
                    questionsData.splice(targetIdx, 1);
                    if (currentIndex >= questionsData.length) {
                        currentIndex = questionsData.length - 1;
                    }
                    renderTabs();
                    loadQuestionToForm(currentIndex);
                    renderSummaryTable();
                    if (window.showToast) window.showToast(`Butir soal ${targetIdx + 1} berhasil dihapus.`, 'info');
                });
            });

            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        // Kontrol Buka/Tutup Panel Ringkasan
        if (btnToggleSummary && summaryCard) {
            btnToggleSummary.addEventListener('click', () => {
                saveCurrentFormState();
                summaryCard.classList.toggle('hidden');
                if (!summaryCard.classList.contains('hidden')) {
                    renderSummaryTable();
                    summaryCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        }

        if (btnCloseSummary && summaryCard) {
            btnCloseSummary.addEventListener('click', () => {
                summaryCard.classList.add('hidden');
            });
        }

        // Helper escape HTML
        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // Render Tabs Navigasi Soal
        function renderTabs() {
            // Hapus tombol-tombol tab lama kecuali btnAddNew
            const oldTabs = tabsContainer.querySelectorAll('.q-tab-btn');
            oldTabs.forEach(t => t.remove());

            questionsData.forEach((q, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'q-tab-btn shrink-0';
                btn.textContent = `${idx + 1}`;
                btn.setAttribute('aria-label', `Soal ${idx + 1}`);
                if (idx === currentIndex) btn.setAttribute('aria-current', 'true');
                btn.dataset.index = idx;

                btn.addEventListener('click', () => {
                    saveCurrentFormState();
                    currentIndex = idx;
                    loadQuestionToForm(currentIndex);
                    renderTabs();
                    renderSummaryTable();
                });

                tabsContainer.insertBefore(btn, btnAddNew);
            });

            if (totalCountBadge) {
                totalCountBadge.textContent = `${questionsData.length} soal`;
            }
            if (summaryBadgeCount) {
                summaryBadgeCount.textContent = questionsData.length;
            }
        }

        // Simpan Form Aktif ke Array
        function saveCurrentFormState() {
            if (!questionsData[currentIndex]) return;

            let checkedKey = 'A';
            radioKeys.forEach(r => { if (r.checked) checkedKey = r.value; });

            // Ambil gambar saat ini
            let currentImage = qImageUrlInput.value.trim() || imgPreviewElement.getAttribute('src') || '';
            if (imgPreviewContainer.classList.contains('hidden')) {
                currentImage = '';
            }

            questionsData[currentIndex] = {
                nomor: currentIndex + 1,
                pertanyaan: qInput.value.trim(),
                gambar: currentImage,
                durasi: parseInt(timerSelect.value, 10) || 20,
                kunci: checkedKey,
                komponen: pcComponentSelect ? pcComponentSelect.value : '',
                jawab_klik: pcClickInput ? pcClickInput.checked : false,
                pilihan: [
                    { kode: 'A', teks: optA.value.trim(), penjelasan: expA.value.trim() },
                    { kode: 'B', teks: optB.value.trim(), penjelasan: expB.value.trim() },
                    { kode: 'C', teks: optC.value.trim(), penjelasan: expC.value.trim() },
                    { kode: 'D', teks: optD.value.trim(), penjelasan: expD.value.trim() },
                ]
            };
        }

        // Muat Soal Tertentu ke Tampilan Form & Preview
        function loadQuestionToForm(idx) {
            const data = questionsData[idx];
            if (!data) return;

            qBadge.textContent = `${idx + 1}`;
            qTitle.textContent = `Soal nomor ${idx + 1}`;
            qInput.value = data.pertanyaan || '';
            timerSelect.value = data.durasi || 20;

            // Muat gambar jika ada
            const questionImage = data.gambar || '';
            if (questionImage) {
                imgPreviewElement.src = questionImage;
                imgPreviewContainer.classList.remove('hidden');
                if (questionImage.startsWith('http://') || questionImage.startsWith('https://')) {
                    qImageUrlInput.value = questionImage;
                } else {
                    qImageUrlInput.value = '';
                }
            } else {
                imgPreviewElement.src = '';
                imgPreviewContainer.classList.add('hidden');
                qImageUrlInput.value = '';
            }
            if (qImageFileInput) qImageFileInput.value = '';

            const getOpt = (code) => data.pilihan.find(p => p.kode === code) || { teks: '', penjelasan: '' };
            
            optA.value = getOpt('A').teks;
            expA.value = getOpt('A').penjelasan;
            optB.value = getOpt('B').teks;
            expB.value = getOpt('B').penjelasan;
            optC.value = getOpt('C').teks;
            expC.value = getOpt('C').penjelasan;
            optD.value = getOpt('D').teks;
            expD.value = getOpt('D').penjelasan;

            radioKeys.forEach(r => {
                r.checked = (r.value === data.kunci);
            });

            if (pcComponentSelect) pcComponentSelect.value = data.komponen || '';
            if (pcClickInput) pcClickInput.checked = Boolean(data.jawab_klik);
            syncPcControls();

            syncToPreview();
        }

        // Sinkronisasi Real-Time ke Mockup Ponsel
        function syncToPreview() {
            const data = questionsData[currentIndex];
            if (!data) return;

            // Gambar Soal di HP Murid
            const currentImage = (data && data.gambar) ? data.gambar : '';
            if (currentImage) {
                if (prevQImage) prevQImage.src = currentImage;
                if (prevQImageContainer) prevQImageContainer.classList.remove('hidden');
            } else {
                if (prevQImage) prevQImage.src = '';
                if (prevQImageContainer) prevQImageContainer.classList.add('hidden');
            }

            if (prevQNum) prevQNum.textContent = `Soal ${currentIndex + 1} / ${questionsData.length}`;
            if (prevQText) prevQText.textContent = qInput.value.trim() || 'Tuliskan butir soal di form sebelah kiri...';
            if (prevTimerBadge) prevTimerBadge.textContent = `${timerSelect.value} dtk`;
            
            if (prevOptA) prevOptA.textContent = optA.value.trim() || 'Opsi A';
            if (prevOptB) prevOptB.textContent = optB.value.trim() || 'Opsi B';
            if (prevOptC) prevOptC.textContent = optC.value.trim() || 'Opsi C';
            if (prevOptD) prevOptD.textContent = optD.value.trim() || 'Opsi D';

            // Reset AI Feedback Box ke default prompt
            if (prevAIFeedbackText) {
                prevAIFeedbackText.textContent = 'Klik salah satu tombol pilihan di atas untuk menguji simulasi feedback AI yang akan muncul privat di HP murid!';
            }
        }

        // Event listener upload gambar lokal (FileReader Data URL)
        qImageFileInput?.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (!file) return;

            if (file.size > 3 * 1024 * 1024) {
                if (window.showToast) window.showToast('Ukuran file maksimal 3MB.', 'warning');
                qImageFileInput.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = (uploadEvent) => {
                const base64Url = uploadEvent.target.result;
                imgPreviewElement.src = base64Url;
                imgPreviewContainer.classList.remove('hidden');
                qImageUrlInput.value = '';
                if (questionsData[currentIndex]) {
                    questionsData[currentIndex].gambar = base64Url;
                }
                syncToPreview();
                renderSummaryTable();
                if (window.showToast) window.showToast('Gambar soal berhasil dimuat!', 'info');
            };
            reader.readAsDataURL(file);
        });

        // Event listener URL gambar online
        qImageUrlInput?.addEventListener('input', () => {
            const url = qImageUrlInput.value.trim();
            if (url) {
                imgPreviewElement.src = url;
                imgPreviewContainer.classList.remove('hidden');
                if (questionsData[currentIndex]) {
                    questionsData[currentIndex].gambar = url;
                }
            } else {
                imgPreviewElement.src = '';
                imgPreviewContainer.classList.add('hidden');
                if (questionsData[currentIndex]) {
                    questionsData[currentIndex].gambar = '';
                }
            }
            syncToPreview();
            renderSummaryTable();
        });

        // Event listener hapus gambar
        btnRemoveImage?.addEventListener('click', () => {
            imgPreviewElement.src = '';
            imgPreviewContainer.classList.add('hidden');
            qImageUrlInput.value = '';
            if (qImageFileInput) qImageFileInput.value = '';
            if (questionsData[currentIndex]) {
                questionsData[currentIndex].gambar = '';
            }
            syncToPreview();
            renderSummaryTable();
            if (window.showToast) window.showToast('Gambar soal telah dihapus.', 'info');
        });

        // Input Listeners untuk Live Sync
        [qInput, optA, expA, optB, expB, optC, expC, optD, expD].forEach(el => {
            el?.addEventListener('input', () => {
                saveCurrentFormState();
                syncToPreview();
            });
        });

        timerSelect?.addEventListener('change', () => {
            saveCurrentFormState();
            syncToPreview();
        });

        radioKeys.forEach(r => {
            r.addEventListener('change', () => {
                saveCurrentFormState();
            });
        });

        // Simulasi Klik Opsi di HP Murid (rulesgame.md Killer Feature)
        document.querySelectorAll('.preview-choice-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                saveCurrentFormState();
                const code = btn.dataset.code;
                const currentData = questionsData[currentIndex];
                const selectedOpt = currentData.pilihan.find(p => p.kode === code);
                const isCorrect = (code === currentData.kunci);

                prevAIFeedbackBox.className = 'rounded-lg border p-3 ' + (isCorrect ? 'border-[#3FB98A] bg-[#3FB98A]/10' : 'border-[#F97066] bg-[#F97066]/10');
                prevAIFeedbackText.textContent = (isCorrect ? 'Benar. ' : 'Belum tepat. ') + ((selectedOpt && selectedOpt.penjelasan) || (isCorrect ? 'Jawabanmu sudah tepat.' : 'Coba pelajari lagi konsep ini.'));
            });
        });

        // Tombol Tambah Soal Manual (Nilai Form Bersih Placeholder)
        btnAddNew?.addEventListener('click', () => {
            saveCurrentFormState();
            const newNum = questionsData.length + 1;
            questionsData.push({
                nomor: newNum,
                pertanyaan: '',
                gambar: '',
                durasi: parseInt(timerSelect.value, 10) || 20,
                kunci: 'A',
                komponen: '',
                jawab_klik: false,
                pilihan: [
                    { kode: 'A', teks: '', penjelasan: '' },
                    { kode: 'B', teks: '', penjelasan: '' },
                    { kode: 'C', teks: '', penjelasan: '' },
                    { kode: 'D', teks: '', penjelasan: '' },
                ]
            });
            currentIndex = questionsData.length - 1;
            renderTabs();
            loadQuestionToForm(currentIndex);
            renderSummaryTable();
            if (window.showToast) window.showToast(`Butir soal ${newNum} berhasil ditambahkan!`, 'info');
        });

        // Tombol Hapus Soal Aktif
        btnDelete?.addEventListener('click', () => {
            if (questionsData.length <= 1) {
                if (window.showToast) window.showToast('Paket soal minimal harus memiliki 1 butir pertanyaan.', 'warning');
                return;
            }

            questionsData.splice(currentIndex, 1);
            if (currentIndex >= questionsData.length) {
                currentIndex = questionsData.length - 1;
            }
            renderTabs();
            loadQuestionToForm(currentIndex);
            renderSummaryTable();
            if (window.showToast) window.showToast('Butir soal berhasil dihapus.', 'info');
        });

        // Event Listener: Tangkap Soal dari AI Generator Modal
        window.addEventListener('questions-ai-generated', (e) => {
            const incoming = e.detail?.questions;
            if (Array.isArray(incoming) && incoming.length > 0) {
                questionsData = incoming.map((q, idx) => {
                    const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
                    return {
                        nomor: idx + 1,
                        pertanyaan: q.pertanyaan || '',
                        gambar: q.gambar || q.image || '',
                        durasi: 20,
                        kunci: correctOpt ? correctOpt.kode : 'A',
                        komponen: q.komponen || '',
                        jawab_klik: Boolean(q.jawab_klik),
                        pilihan: q.pilihan.map(p => ({
                            kode: p.kode,
                            teks: p.teks,
                            penjelasan: p.penjelasan
                        }))
                    };
                });

                currentIndex = 0;
                renderTabs();
                loadQuestionToForm(0);
                renderSummaryTable();
                if (summaryCard) summaryCard.classList.remove('hidden');
            }
        });

        // Event Listener: Tangkap Soal dari Import Excel Modal
        window.addEventListener('questions-imported', (e) => {
            const incoming = e.detail?.questions;
            if (Array.isArray(incoming) && incoming.length > 0) {
                questionsData = incoming.map((q, idx) => {
                    const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
                    return {
                        nomor: idx + 1,
                        pertanyaan: q.pertanyaan || '',
                        gambar: q.gambar || q.image || '',
                        durasi: q.durasi || 20,
                        kunci: correctOpt ? correctOpt.kode : 'A',
                        komponen: q.komponen || '',
                        jawab_klik: Boolean(q.jawab_klik),
                        pilihan: q.pilihan.map(p => ({
                            kode: p.kode,
                            teks: p.teks,
                            penjelasan: p.penjelasan
                        }))
                    };
                });

                // Perbarui judul paket kuis jika masih default
                const pkgInput = document.getElementById('packageTitleInput');
                if (pkgInput && e.detail?.fileName) {
                    const cleanName = e.detail.fileName.replace(/\.[^/.]+$/, '').replace(/[\-_]/g, ' ');
                    if (!pkgInput.value || pkgInput.value.includes('Hukum Newton')) {
                        pkgInput.value = `Paket Kuis - ${cleanName}`;
                    }
                }

                currentIndex = 0;
                renderTabs();
                loadQuestionToForm(0);
                renderSummaryTable();
                if (summaryCard) summaryCard.classList.remove('hidden');
            }
        });

        // Periksa apakah ada soal hasil impor yang menunggu di sessionStorage (dari dashboard / bank soal)
        try {
            const pendingQuestions = sessionStorage.getItem('pending_imported_questions');
            const pendingFileName = sessionStorage.getItem('pending_imported_filename');
            if (pendingQuestions) {
                const parsed = JSON.parse(pendingQuestions);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    questionsData = parsed.map((q, idx) => {
                        const correctOpt = q.pilihan.find(p => p.benar) || q.pilihan[0];
                        return {
                            nomor: idx + 1,
                            pertanyaan: q.pertanyaan || '',
                            gambar: q.gambar || q.image || '',
                            durasi: q.durasi || 20,
                            kunci: correctOpt ? correctOpt.kode : 'A',
                            komponen: q.komponen || '',
                            jawab_klik: Boolean(q.jawab_klik),
                            pilihan: q.pilihan.map(p => ({
                                kode: p.kode,
                                teks: p.teks,
                                penjelasan: p.penjelasan
                            }))
                        };
                    });

                    if (pendingFileName) {
                        const pkgInput = document.getElementById('packageTitleInput');
                        if (pkgInput) {
                            const cleanName = pendingFileName.replace(/\.[^/.]+$/, '').replace(/[\-_]/g, ' ');
                            pkgInput.value = `Paket Kuis - ${cleanName}`;
                        }
                    }

                    sessionStorage.removeItem('pending_imported_questions');
                    sessionStorage.removeItem('pending_imported_filename');

                    if (summaryCard) summaryCard.classList.remove('hidden');
                    if (window.showToast) {
                        window.showToast(`${questionsData.length} butir soal dari Excel berhasil dimuat ke editor!`, 'success');
                    }
                }
            }
        } catch (e) {
            console.error('Error membaca pending_imported_questions:', e);
        }

        // Animasi 60fps Rotasi Icon Chevron Dropdown untuk Semua Select
        document.querySelectorAll('.select-dropdown-wrapper').forEach(wrapper => {
            const selectEl = wrapper.querySelector('select');
            const iconEl = wrapper.querySelector('.dropdown-chevron-icon');
            if (selectEl && iconEl) {
                selectEl.addEventListener('focus', () => {
                    iconEl.style.transform = 'translateY(-50%) rotate(180deg)';
                    iconEl.classList.add('text-brand-emerald');
                    iconEl.classList.remove('text-slate-400');
                });
                selectEl.addEventListener('blur', () => {
                    iconEl.style.transform = 'translateY(-50%) rotate(0deg)';
                    iconEl.classList.remove('text-brand-emerald');
                    iconEl.classList.add('text-slate-400');
                });
                selectEl.addEventListener('change', () => {
                    iconEl.style.transform = 'translateY(-50%) rotate(0deg)';
                    iconEl.classList.remove('text-brand-emerald');
                    iconEl.classList.add('text-slate-400');
                });
            }
        });

        // Tombol Simpan Paket Soal ke Database
        document.getElementById('btnSaveQuestionPackage')?.addEventListener('click', async () => {
            saveCurrentFormState();
            const pkgTitle = document.getElementById('packageTitleInput')?.value?.trim() || 'Paket Soal Baru';
            const subjectVal = document.getElementById('packageSubjectSelect')?.value || 'Umum';
            const saveBtn = document.getElementById('btnSaveQuestionPackage');

            if (!questionsData || questionsData.length === 0) {
                if (window.showToast) window.showToast('Minimal harus ada 1 butir soal untuk disimpan.', 'error');
                return;
            }

            const originalHtml = saveBtn.innerHTML;
            saveBtn.disabled = true;
            saveBtn.textContent = 'Menyimpan…';

            try {
                const saveUrl = "{{ isset($quiz) ? route('quiz.update', $quiz->id) : route('quiz.store') }}";
                const saveMethod = "{{ isset($quiz) ? 'PUT' : 'POST' }}";

                const response = await fetch(saveUrl, {
                    method: saveMethod,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        title: pkgTitle,
                        subject: subjectVal,
                        grade: '7',
                        topic: pkgTitle,
                        difficulty: 'Sedang',
                        questions: questionsData
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    if (window.showToast) {
                        window.showToast(data.message || 'Paket soal berhasil disimpan!', 'success');
                    }
                    setTimeout(() => {
                        window.location.href = data.redirect || "{{ route('quiz.index') }}";
                    }, 800);
                } else {
                    throw new Error(data.message || 'Gagal menyimpan paket soal.');
                }
            } catch (err) {
                if (window.showToast) {
                    window.showToast(err.message || 'Terjadi kesalahan sistem saat menyimpan ke database.', 'error');
                }
                saveBtn.disabled = false;
                saveBtn.innerHTML = originalHtml;
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
        });

        // Inisialisasi Pertama
        renderTabs();
        loadQuestionToForm(0);
        renderSummaryTable();
    });
</script>
@endpush
