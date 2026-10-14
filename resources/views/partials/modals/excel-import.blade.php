<!-- Modal Import Soal dari Excel (M3 + Skiper UI Modal Pattern) -->
<div id="modalImportExcel" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true" aria-labelledby="modalImportExcelTitle">
    <!-- Backdrop Blur -->
    <div class="modalBackdropExcel absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    
    <!-- Modal Dialog Content -->
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl mx-4 relative z-10 transform scale-95 transition-transform duration-300 overflow-hidden border border-slate-100 max-h-[92vh] flex flex-col" id="modalImportExcelCard">
        
        <!-- Header Modal -->
        <div class="px-6 sm:px-8 py-5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-slate-50/70">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center">
                    <i data-lucide="file-text" class="w-5 h-5 text-emerald-700 stroke-[2.5]" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 id="modalImportExcelTitle" class="text-base sm:text-lg font-extrabold text-slate-900 leading-tight">
                        Import Soal dari Excel / Spreadsheet
                    </h3>
                    <p class="text-xs text-slate-500">Unggah berkas format .xlsx, .xls, atau .csv untuk mengisi butir soal otomatis</p>
                </div>
            </div>
            
            <button type="button" class="btnTutupModalImportExcel min-w-[40px] min-h-[40px] flex items-center justify-center text-slate-400 hover:text-rose-600 transition-colors bg-white hover:bg-rose-50 rounded-xl border border-slate-200" aria-label="Tutup jendela modal import">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>

        <!-- Body Modal -->
        <div class="p-6 sm:p-8 space-y-6 overflow-y-auto flex-1">
            
            <!-- Banner Unduh Contoh Format Excel (Wajib Sesuai Request User) -->
            <div class="p-4 sm:p-5 bg-gradient-to-r from-emerald-50 to-teal-50 border-2 border-emerald-200/80 rounded-2xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4 shadow-xs">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <h4 class="text-xs sm:text-sm font-extrabold text-emerald-950">
                            Unduh Contoh Format Excel
                        </h4>
                    </div>
                    <p class="text-xs text-emerald-800 leading-relaxed">
                        Gunakan berkas acuan ini agar kolom pertanyaan, tautan gambar soal (opsional), 4 pilihan jawaban, penjelasan AI, dan kunci jawaban terbaca rapi oleh sistem. Mendukung format standar sekolah maupun format lengkap (13 kolom).
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0 w-full md:w-auto">
                    <!-- Tombol 1: Unduh Native Excel (.xlsx) via SheetJS -->
                    <button type="button" onclick="if(window.downloadExcelTemplateXLSX) window.downloadExcelTemplateXLSX();" class="flex-1 md:flex-initial min-h-[44px] px-4 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold text-xs rounded-xl transition duration-150 transform active:scale-95 shadow-sm inline-flex items-center justify-center gap-2">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Download Excel (.xlsx)</span>
                    </button>

                    <!-- Tombol 2: Unduh CSV Fallback -->
                    <a href="{{ route('quiz.template.excel') }}" class="min-h-[44px] px-3.5 py-2.5 bg-white hover:bg-emerald-100/70 border border-emerald-300 text-emerald-800 font-bold text-xs rounded-xl transition duration-150 transform active:scale-95 shadow-xs inline-flex items-center justify-center gap-1.5" title="Unduh versi file teks .csv">
                        <i data-lucide="download" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>(.csv)</span>
                    </a>
                </div>
            </div>

            <!-- Area Drag and Drop Berkas -->
            <div class="space-y-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Pilih atau Tarik Berkas Soal
                </label>
                
                <div id="dropzoneExcel" class="border-2 border-dashed border-slate-300 hover:border-brand-emerald rounded-3xl p-6 sm:p-8 text-center cursor-pointer transition-colors bg-slate-50/50 hover:bg-emerald-50/30 group">
                    <input type="file" id="fileExcelInput" accept=".xlsx, .xls, .csv" class="hidden">
                    
                    <div class="w-14 h-14 rounded-2xl bg-slate-100 group-hover:bg-emerald-100 text-slate-500 group-hover:text-brand-emerald flex items-center justify-center mx-auto mb-3 transition-colors">
                        <i data-lucide="cloud-upload" class="w-7 h-7 stroke-[2]" aria-hidden="true"></i>
                    </div>

                    <p class="text-sm font-extrabold text-slate-800 group-hover:text-brand-emerald transition-colors">
                        Klik untuk memilih berkas atau geser berkas ke sini
                    </p>
                    <p class="text-xs text-slate-500 mt-1">
                        Mendukung Microsoft Excel (.xlsx, .xls) dan CSV (Maksimal 5 MB)
                    </p>
                    
                    <div id="fileInfoBadge" class="hidden mt-4 inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-emerald-300 text-xs font-bold text-brand-emerald shadow-xs">
                        <i data-lucide="file" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span id="selectedFileName">file-soal.xlsx</span>
                        <span id="selectedFileSize" class="text-slate-400 font-mono">(0 KB)</span>
                    </div>
                </div>
            </div>

            <!-- Petunjuk Kolom Spreadsheet Fleksibel -->
            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 text-xs text-slate-600 space-y-2.5">
                <span class="font-extrabold text-slate-800 flex items-center gap-1.5">
                    <i data-lucide="info" class="w-4 h-4 text-brand-emerald" aria-hidden="true"></i>
                    Format Kolom yang Didukung Sistem Otomatis:
                </span>
                <div class="space-y-1.5 text-[11px]">
                    <div class="flex items-start gap-2 bg-white p-2 rounded-xl border border-slate-200">
                        <span class="font-bold text-brand-emerald shrink-0">Format Standar (6-8 Kolom):</span>
                        <span class="text-slate-700 font-mono">No | Soal | Pilihan A | Pilihan B | Pilihan C | Pilihan D | Kunci Jawaban | [Pembahasan]</span>
                    </div>
                    <div class="flex items-start gap-2 bg-white p-2 rounded-xl border border-slate-200">
                        <span class="font-bold text-brand-emerald shrink-0">Format Lengkap (12 Kolom):</span>
                        <span class="text-slate-700 font-mono">No | Soal | Opsi A | Exp A | Opsi B | Exp B | Opsi C | Exp C | Opsi D | Exp D | Kunci | Durasi</span>
                    </div>
                </div>
            </div>

            <!-- Pratinjau Butir Soal Terbaca -->
            <div id="importPreviewContainer" class="hidden space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                        <i data-lucide="circle-check" class="w-4 h-4 text-brand-emerald" aria-hidden="true"></i>
                        Pratinjau Hasil Impor (<span id="parsedQuestionCount">0</span> Butir Soal)
                    </span>
                    <span class="text-[11px] font-bold text-brand-emerald bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                        Siap Dimuat
                    </span>
                </div>

                <div class="max-h-48 overflow-y-auto space-y-2 border border-slate-200 rounded-2xl p-2 bg-slate-50" id="parsedQuestionsList">
                    <!-- Dynamic parsed rows -->
                </div>
            </div>

        </div>

        <!-- Footer Modal -->
        <div class="px-6 sm:px-8 py-4 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between shrink-0">
            <button type="button" id="btnProcessImport" disabled class="min-h-[48px] px-6 py-2.5 bg-slate-300 text-slate-500 cursor-not-allowed font-extrabold rounded-2xl transition duration-150 transform active:scale-95 shadow-sm flex items-center gap-2 text-xs sm:text-sm">
                <i data-lucide="check" class="w-4 h-4 stroke-[2.5]" aria-hidden="true"></i>
                <span id="btnProcessImportText">Muat Soal ke Bank Soal</span>
            </button>
        </div>

    </div>
</div>
