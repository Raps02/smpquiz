{{-- Modal impor akun guru dari Excel/CSV. Logika ada di partials/import-script. --}}
@component('admin.partials.modal', ['id' => 'modalImportTeachers', 'title' => 'Impor akun guru', 'closeClass' => 'btnTutupImportTeachers', 'size' => 'max-w-2xl'])
    <p id="teacherImportError" class="mb-4 hidden rounded-lg border border-l-4 border-line border-l-danger bg-danger-tint px-3.5 py-2.5 text-sm font-semibold text-danger" role="alert"></p>

    {{-- Tahap 1: pilih file --}}
    <div id="importStepPick" class="space-y-5">
        <div class="flex flex-col gap-3 rounded-lg border border-line bg-sheet-muted p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-ink">1. Unduh templat</p>
                <p class="mt-0.5 text-[13px] text-ink-2">Isi sheet <b>Data guru</b>. Petunjuk dan daftar mapel ada di sheet lain.</p>
            </div>
            <button type="button" id="btnDownloadTeacherTemplate" class="ui-btn ui-btn-secondary ui-btn-sm shrink-0">Unduh templat Excel</button>
        </div>

        <div>
            <p class="ui-label">2. Unggah file</p>
            <div id="teacherImportDropzone" role="button" tabindex="0" aria-describedby="teacherImportHint" class="cursor-pointer rounded-xl border-2 border-dashed border-line-strong px-5 py-8 text-center transition-colors hover:border-school hover:bg-school-tint/40">
                <input type="file" id="teacherImportFile" accept=".xlsx,.xls,.csv" class="hidden">
                <p class="text-sm font-semibold text-ink">Pilih file atau seret ke sini</p>
                <p id="teacherImportHint" class="mt-1 text-[13px] text-ink-3">Excel (.xlsx, .xls) atau CSV. Maksimal 200 guru per file.</p>
            </div>
        </div>
    </div>

    {{-- Tahap 2: pratinjau --}}
    <div id="importStepPreview" class="hidden space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-ink-2"><span id="teacherImportFileName" class="font-semibold text-ink"></span></p>
            <p class="text-sm">
                <span class="ui-badge ui-badge-green"><span id="teacherImportValidCount" class="num">0</span> siap</span>
                <span id="teacherImportInvalidWrap" class="ui-badge ui-badge-danger ml-1 hidden"><span id="teacherImportInvalidCount" class="num">0</span> perlu diperbaiki</span>
            </p>
        </div>
        <div class="max-h-72 overflow-y-auto rounded-lg border border-line">
            <ul id="teacherImportPreview" class="divide-y divide-line text-sm"></ul>
        </div>
        <p class="ui-hint">Baris yang perlu diperbaiki akan dilewati. Semua akun baru wajib mengganti kata sandi saat pertama masuk.</p>
        <div class="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
            <button type="button" id="btnTeacherImportReset" class="ui-btn ui-btn-ghost">Ganti file</button>
            <button type="button" id="btnSubmitTeacherImport" class="ui-btn ui-btn-primary" disabled>Buat <span id="teacherImportSubmitCount" class="num">0</span> akun</button>
        </div>
    </div>

    {{-- Tahap 3: hasil --}}
    <div id="importStepResult" class="hidden space-y-4">
        <p id="teacherImportResultSummary" class="text-base font-semibold text-ink"></p>
        <div id="teacherImportPasswordNotice" class="hidden rounded-lg border border-l-4 border-line border-l-marker bg-marker-tint p-4">
            <p class="text-sm text-ink">Beberapa akun dibuatkan kata sandi sementara. Unduh daftarnya sekarang untuk dibagikan ke guru, karena daftar ini tidak bisa ditampilkan lagi.</p>
            <button type="button" id="btnDownloadImportResult" class="ui-btn ui-btn-secondary ui-btn-sm mt-3">Unduh daftar akun (.xlsx)</button>
        </div>
        <div id="teacherImportFailedWrap" class="hidden">
            <p class="ui-label">Baris yang dilewati</p>
            <div class="max-h-56 overflow-y-auto rounded-lg border border-line">
                <ul id="teacherImportFailed" class="divide-y divide-line text-sm"></ul>
            </div>
        </div>
        <div class="flex justify-end border-t border-line pt-4">
            <button type="button" id="btnTeacherImportDone" class="ui-btn ui-btn-primary">Selesai</button>
        </div>
    </div>
@endcomponent
