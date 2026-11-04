<!-- Modal Impor Soal dari Excel -->
<div id="modalImportExcel" class="fixed inset-0 z-50 hidden items-end justify-center opacity-0 transition-opacity duration-200 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="modalImportExcelTitle">
    <div class="modalBackdropExcel absolute inset-0 bg-black/50"></div>

    <div id="modalImportExcelCard" class="relative z-10 flex max-h-[92vh] w-full max-w-2xl scale-95 flex-col overflow-hidden rounded-t-2xl border border-line bg-sheet shadow-2xl transition-transform duration-200 sm:rounded-2xl">

        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
            <div>
                <h2 id="modalImportExcelTitle" class="text-lg font-bold text-ink">Impor soal dari Excel</h2>
                <p class="text-[13px] text-ink-3">File .xlsx, .xls, atau .csv, maksimal 5 MB.</p>
            </div>
            <button type="button" class="btnTutupModalImportExcel ui-btn ui-btn-ghost ui-btn-icon" aria-label="Tutup">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">

            <div class="flex flex-col gap-3 rounded-lg border border-line bg-sheet-muted p-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[13px] text-ink-2">Pakai templat agar kolom soal, pilihan, kunci, dan pembahasan terbaca benar. File yang sudah diisi boleh disimpan sebagai Excel atau CSV.</p>
                <button type="button" onclick="if(window.downloadExcelTemplateXLSX) window.downloadExcelTemplateXLSX();" class="ui-btn ui-btn-secondary ui-btn-sm shrink-0">Unduh templat Excel</button>
            </div>

            <div>
                <p class="ui-label">File soal</p>
                <div id="dropzoneExcel" role="button" tabindex="0" aria-describedby="dropzoneHint" class="cursor-pointer rounded-xl border-2 border-dashed border-line-strong px-5 py-8 text-center transition-colors hover:border-school hover:bg-school-tint/40">
                    <input type="file" id="fileExcelInput" accept=".xlsx, .xls, .csv" class="hidden">
                    <p class="text-sm font-semibold text-ink">Pilih file atau seret ke sini</p>
                    <p id="dropzoneHint" class="mt-1 text-[13px] text-ink-3">Kolom: No, Soal, Pilihan A–D, Kunci, Pembahasan (opsional).</p>
                    <p id="fileInfoBadge" class="mt-3 hidden text-[13px] font-semibold text-school">
                        <span id="selectedFileName">file-soal.xlsx</span>
                        <span id="selectedFileSize" class="num font-normal text-ink-3">(0 KB)</span>
                    </p>
                </div>
            </div>

            <div id="importPreviewContainer" class="hidden space-y-2">
                <p class="ui-label">Pratinjau (<span id="parsedQuestionCount" class="num">0</span> soal)</p>
                <div id="parsedQuestionsList" class="max-h-56 space-y-2 overflow-y-auto"></div>
            </div>
        </div>

        <div class="flex shrink-0 flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
            <button type="button" class="btnTutupModalImportExcel ui-btn ui-btn-ghost">Batal</button>
            <button type="button" id="btnProcessImport" disabled class="ui-btn ui-btn-primary">
                <span id="btnProcessImportText">Muat soal ke editor</span>
            </button>
        </div>
    </div>
</div>
