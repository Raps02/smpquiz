<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Portal Kuis SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    @include('partials.prevent-back-cache')

    @include('partials.broadcasting-config')
    @vite(['resources/js/app.js'])
    
    <!-- Sistem desain "Buku Tulis Sekolah" (font Figtree, token warna, tombol, form) -->
    @include('partials.design-system')

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- SheetJS CDN untuk Parsing Excel Langsung di Browser -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <!-- Tailwind CSS (Support CDN Fallback & Vite) -->
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
    @include('partials.tailwind-theme')

    <style>
        /* Smooth Scrolling & Accessibility */
        html { scroll-behavior: smooth; }
        
        /* Smooth Scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #CFCEC6; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #A9A89F; }

        /* Smooth Dropdown & Accordion Animations */
        .accordion-grid {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            transition: grid-template-rows 200ms var(--ease-out), opacity 160ms var(--ease-out);
        }
        .accordion-grid.is-expanded {
            grid-template-rows: 1fr;
            opacity: 1;
        }
        .accordion-grid > * {
            min-height: 0;
            overflow: hidden;
        }

        /* 60fps Smooth Chevron Rotation Engine */
        .dropdown-chevron {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            transform-origin: center center !important;
            transition: transform 300ms cubic-bezier(0.4, 0, 0.2, 1), color 200ms ease !important;
            will-change: transform;
        }

        /* 1. Sidebar Bank Soal Chevron */
        #btnToggleQuizDropdown[aria-expanded="true"] .sidebar-chevron,
        #btnToggleQuizDropdown.is-open .sidebar-chevron,
        .sidebar-chevron.is-rotated {
            transform: rotate(180deg) !important;
            color: var(--green) !important;
        }

        /* 2. Header Profile Chevron */
        #profileDropdownBtn[aria-expanded="true"] .profile-chevron,
        #profileDropdownBtn.is-open .profile-chevron,
        .profile-chevron.is-rotated {
            transform: rotate(180deg) !important;
            color: var(--green) !important;
        }

        /* 3. Modal Create Session Select Chevrons */
        .custom-select-wrapper {
            position: relative;
        }
        .custom-select-wrapper select:focus ~ .select-chevron,
        .custom-select-wrapper select:active ~ .select-chevron,
        .custom-select-wrapper.is-open .select-chevron,
        .select-chevron.is-rotated {
            transform: translateY(-50%) rotate(180deg) !important;
            color: var(--green) !important;
        }
        .select-chevron {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%) rotate(0deg);
            pointer-events: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transform-origin: center center;
            transition: transform 300ms cubic-bezier(0.4, 0, 0.2, 1), color 200ms ease;
            will-change: transform;
        }

        @media (prefers-reduced-motion: reduce) {
            *, ::before, ::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>

    @stack('styles')
</head>
<body class="bg-paper font-sans text-ink antialiased flex h-screen overflow-hidden">

    <!-- Partial Sidebar & Backdrop Mobile -->
    @include('partials.sidebar')

    <!-- Main Wrapper Content -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden min-w-0">
        
        <!-- Partial Header -->
        @include('partials.header')

        <!-- Dynamic Main Scrollable Content -->
        <main id="mainContent" class="flex-1 overflow-y-auto px-4 py-6 sm:px-6 lg:px-10 lg:py-8">
            <div class="mx-auto w-full max-w-6xl">
                @php
                    // Isi section sudah di-escape oleh Blade; trim agar stabilo tidak ikut menutupi spasi.
                    $mastheadTitle = trim(View::hasSection('masthead_title') ? View::yieldContent('masthead_title') : View::yieldContent('page_title', 'Beranda'));
                    $mastheadSubtitle = trim(View::hasSection('masthead_subtitle') ? View::yieldContent('masthead_subtitle') : View::yieldContent('page_subtitle'));
                @endphp
                <!-- Kepala halaman -->
                <section id="pageMasthead" class="mb-6 sm:mb-8">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <h1 class="font-display text-[1.75rem] font-bold leading-[1.15] text-ink sm:text-4xl">{!! $mastheadTitle !!}</h1>
                            @if($mastheadSubtitle !== '')
                                <p class="mt-1.5 max-w-prose text-[15px] leading-relaxed text-ink-2">{!! $mastheadSubtitle !!}</p>
                            @endif
                        </div>
                        @hasSection('masthead_actions')
                            <div class="flex shrink-0 flex-wrap gap-2">@yield('masthead_actions')</div>
                        @endif
                    </div>
                </section>

                @yield('content')
            </div>
        </main>
        
    </div>


    <!-- Partial Modal Buat Sesi (Kuis atau Game) -->
    @include('partials.modals.create-session')

    <!-- Partial Modal Generator Soal AI -->
    @include('partials.modals.ai-generator')

    <!-- Partial Modal Import Excel -->
    @include('partials.modals.excel-import')

    <!-- Partial Toast Alerts -->
    @include('partials.toast')

    @stack('scripts')

    <!-- Global Pure Vanilla JavaScript Interaction Engine -->

    <script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
    <script>


        document.addEventListener('DOMContentLoaded', () => {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // 1. Inisialisasi Lucide Icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // 2. KONTROL BUKA & TUTUP SIDEBAR MOBILE
            const btnOpenSidebar = document.getElementById('btnToggleSidebarMobile');
            const btnCloseSidebar = document.getElementById('btnTutupSidebarMobile');
            const sidebar = document.getElementById('mainSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');

            function openSidebar() {
                if (!sidebar || !backdrop) return;
                backdrop.classList.remove('hidden');
                requestAnimationFrame(() => {
                    backdrop.classList.remove('opacity-0');
                    backdrop.classList.add('opacity-100');
                    sidebar.classList.remove('-translate-x-full');
                    sidebar.classList.add('translate-x-0');
                });
            }

            function closeSidebar() {
                if (!sidebar || !backdrop) return;
                sidebar.classList.remove('translate-x-0');
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.remove('opacity-100');
                backdrop.classList.add('opacity-0');
                setTimeout(() => {
                    backdrop.classList.add('hidden');
                }, 300);
            }

            if (btnOpenSidebar) btnOpenSidebar.addEventListener('click', openSidebar);
            if (btnCloseSidebar) btnCloseSidebar.addEventListener('click', closeSidebar);
            if (backdrop) backdrop.addEventListener('click', closeSidebar);

            // Toggle Accordion Dropdown Bank Soal di Sidebar
            const btnToggleQuiz = document.getElementById('btnToggleQuizDropdown');
            const quizSubmenu = document.getElementById('quizDropdownSubmenu');
            const quizChevron = document.getElementById('iconQuizDropdownChevron');

            if (btnToggleQuiz && quizSubmenu) {
                btnToggleQuiz.addEventListener('click', () => {
                    const isExpanded = quizSubmenu.classList.contains('is-expanded');
                    if (isExpanded) {
                        quizSubmenu.classList.remove('is-expanded', 'grid-rows-[1fr]', 'opacity-100');
                        quizSubmenu.classList.add('grid-rows-[0fr]', 'opacity-0');
                        btnToggleQuiz.setAttribute('aria-expanded', 'false');
                        btnToggleQuiz.classList.remove('is-open');
                        if (quizChevron) {
                            quizChevron.classList.remove('is-rotated', 'rotate-180', 'text-brand-emerald');
                        }
                    } else {
                        quizSubmenu.classList.remove('grid-rows-[0fr]', 'opacity-0');
                        quizSubmenu.classList.add('is-expanded', 'grid-rows-[1fr]', 'opacity-100');
                        btnToggleQuiz.setAttribute('aria-expanded', 'true');
                        btnToggleQuiz.classList.add('is-open');
                        if (quizChevron) {
                            quizChevron.classList.add('is-rotated', 'rotate-180', 'text-brand-emerald');
                        }
                    }
                });
            }

            // Global 60fps Select Dropdown Chevron Rotation (M3 Spec)
            document.addEventListener('focusin', (e) => {
                if (e.target && e.target.tagName === 'SELECT') {
                    const wrapper = e.target.closest('.select-dropdown-wrapper');
                    const iconEl = wrapper?.querySelector('.dropdown-chevron-icon');
                    if (iconEl) {
                        iconEl.style.transform = 'translateY(-50%) rotate(180deg)';
                        iconEl.classList.add('text-brand-emerald');
                        iconEl.classList.remove('text-slate-400');
                    }
                }
            });
            document.addEventListener('focusout', (e) => {
                if (e.target && e.target.tagName === 'SELECT') {
                    const wrapper = e.target.closest('.select-dropdown-wrapper');
                    const iconEl = wrapper?.querySelector('.dropdown-chevron-icon');
                    if (iconEl) {
                        iconEl.style.transform = 'translateY(-50%) rotate(0deg)';
                        iconEl.classList.remove('text-brand-emerald');
                        iconEl.classList.add('text-slate-400');
                    }
                }
            });
            document.addEventListener('change', (e) => {
                if (e.target && e.target.tagName === 'SELECT') {
                    const wrapper = e.target.closest('.select-dropdown-wrapper');
                    const iconEl = wrapper?.querySelector('.dropdown-chevron-icon');
                    if (iconEl) {
                        iconEl.style.transform = 'translateY(-50%) rotate(0deg)';
                        iconEl.classList.remove('text-brand-emerald');
                        iconEl.classList.add('text-slate-400');
                    }
                }
            });

            // Generic Modal Animator Helper (M3 + Web Animation Specs)
            function setupModal(modalId, cardId, openSelector, closeSelector, backdropSelector) {
                const modal = document.getElementById(modalId);
                const card = document.getElementById(cardId);
                const openBtns = document.querySelectorAll(openSelector);
                const closeBtns = document.querySelectorAll(closeSelector);
                const modalBd = modal?.querySelector(backdropSelector || '.modalBackdrop');
                let hideTimer = null;

                function open() {
                    if (!modal) return;
                    // Batalkan "sembunyikan" yang masih tertunda dari penutupan sebelumnya;
                    // tanpa ini modal yang dibuka lagi dengan cepat langsung tersembunyi.
                    clearTimeout(hideTimer);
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
                    clearTimeout(hideTimer);
                    hideTimer = setTimeout(() => {
                        modal.classList.add('hidden');
                    }, 300);
                }

                openBtns.forEach(btn => btn.addEventListener('click', open));
                closeBtns.forEach(btn => btn.addEventListener('click', close));
                if (modalBd) modalBd.addEventListener('click', close);

                return { open, close };
            }

            // 3. KONTROL MODAL BUAT SESI (KUIS ATAU GAME)
            const modalSesiController = setupModal(
                'modalSesi', 
                'modalSesiCard', 
                '.btnOpenModalSesi', 
                '.btnTutupModalSesi, .btnTutupModal', 
                '.modalBackdrop'
            );

            // 4. KONTROL MODAL GENERATOR SOAL AI
            const modalAIController = setupModal(
                'modalAIGenerator', 
                'modalAIGeneratorCard', 
                '.btnOpenModalAI', 
                '.btnTutupModalAI', 
                '.modalBackdropAI'
            );

            // 5. KONTROL MODAL IMPORT EXCEL
            const modalExcelController = setupModal(
                'modalImportExcel', 
                'modalImportExcelCard', 
                '.btnOpenModalImportExcel', 
                '.btnTutupModalImportExcel', 
                '.modalBackdropExcel'
            );

            // Expose globally for cross-component triggers
            window.openModalSesi = modalSesiController.open;
            window.closeModalSesi = modalSesiController.close;
            window.openModalAI = modalAIController.open;
            window.openModalImportExcel = modalExcelController.open;

            // 6. LOGIKA PARSER EXCEL CLIENT-SIDE DENGAN SHEETJS (Cerdas & Multi-Format)
            const dropzoneExcel = document.getElementById('dropzoneExcel');
            const fileExcelInput = document.getElementById('fileExcelInput');
            const fileInfoBadge = document.getElementById('fileInfoBadge');
            const selectedFileName = document.getElementById('selectedFileName');
            const selectedFileSize = document.getElementById('selectedFileSize');
            const importPreviewContainer = document.getElementById('importPreviewContainer');
            const parsedQuestionsList = document.getElementById('parsedQuestionsList');
            const parsedQuestionCount = document.getElementById('parsedQuestionCount');
            const btnProcessImport = document.getElementById('btnProcessImport');
            let globalParsedQuestions = [];
            let currentUploadedFileName = '';

            // Generator Berkas Acuan Excel (.xlsx) Langsung di Sisi Klien
            window.downloadExcelTemplateXLSX = function() {
                if (typeof XLSX === 'undefined') {
                    if (window.showToast) window.showToast('Pustaka Excel belum siap. Mengalihkan ke unduhan CSV...', 'info');
                    window.location.href = "{{ route('quiz.template.excel') }}";
                    return;
                }

                const headers = [
                    'Nomor', 
                    'Pertanyaan', 
                    'Gambar_URL',
                    'Pilihan_A', 
                    'Penjelasan_A', 
                    'Pilihan_B', 
                    'Penjelasan_B', 
                    'Pilihan_C', 
                    'Penjelasan_C', 
                    'Pilihan_D', 
                    'Penjelasan_D', 
                    'Kunci_Jawaban', 
                    'Durasi_Detik',
                    'Komponen_PC',
                    'Jawab_Klik'
                ];

                const sampleRows = [
                    headers,
                    [
                        1,
                        'Hasil dari (-12) + 7 × (-3) adalah...',
                        '', // Gambar_URL (Opsional)
                        '-33',
                        'Tepat sekali! Perkalian dihitung terlebih dahulu: 7 × (-3) = -21, lalu (-12) + (-21) = -33.',
                        '-9',
                        'Kurang tepat. Ingat aturan derajat operasi: hitung perkalian sebelum penjumlahan ya!',
                        '9',
                        'Belum tepat. Hasil perkalian bilangan positif dan negatif adalah bilangan negatif.',
                        '33',
                        'Kurang tepat. Perhatikan tanda minus pada (-12) dan hasil kali negatifnya.',
                        'A',
                        20,
                        '',
                        ''
                    ],
                    [
                        2,
                        'Sebuah benda akan tetap diam atau bergerak lurus beraturan jika resultan gaya yang bekerja sama dengan nol. Pernyataan ini merupakan bunyi...',
                        '',
                        'Hukum Newton I',
                        'Tepat sekali! Ini adalah Hukum Kelembaman atau Hukum Newton I.',
                        'Hukum Newton II',
                        'Kurang tepat. Hukum Newton II berbunyi percepatan sebanding dengan gaya (F = m × a).',
                        'Hukum Newton III',
                        'Kurang tepat. Hukum Newton III membahas aksi dan reaksi (F aksi = -F reaksi).',
                        'Hukum Pascal',
                        'Belum tepat. Hukum Pascal berkaitan dengan tekanan zat cair di ruang tertutup.',
                        'A',
                        20,
                        '',
                        ''
                    ],
                    [
                        3,
                        'Organ tubuh manusia yang berfungsi utama memompa darah ke seluruh tubuh adalah...',
                        '',
                        'Paru-paru',
                        'Kurang tepat. Paru-paru berfungsi untuk pertukaran gas oksigen dan karbon dioksida.',
                        'Jantung',
                        'Tepat sekali! Jantung memompa darah beroksigen ke seluruh jaringan tubuh manusia.',
                        'Hati',
                        'Belum tepat. Hati berperan dalam metabolisme dan detoksifikasi racun.',
                        'Ginjal',
                        'Kurang tepat. Ginjal berfungsi menyaring darah dan memproduksi urine.',
                        'B',
                        20,
                        '',
                        ''
                    ],
                    // Contoh soal untuk game PC 3D Lab (kolom Komponen_PC & Jawab_Klik opsional)
                    [
                        4,
                        'Bahan yang dioleskan di antara CPU dan cooler agar panas berpindah dengan baik adalah...',
                        '',
                        'Thermal paste',
                        'Tepat! Thermal paste mengisi celah mikroskopis antara CPU dan pelat cooler.',
                        'Lem tembak',
                        'Kurang tepat. Lem tidak menghantarkan panas dan bisa merusak komponen.',
                        'Oli mesin',
                        'Kurang tepat. Oli bukan penghantar panas untuk komponen elektronik.',
                        'Air',
                        'Kurang tepat. Air dapat menyebabkan korsleting.',
                        'A',
                        20,
                        'CPU Cooler',
                        'Tidak'
                    ],
                    [
                        5,
                        'Komponen yang berfungsi sebagai "otak" komputer adalah...',
                        '',
                        'CPU (Prosesor)',
                        'Tepat! CPU menjalankan instruksi program dan melakukan perhitungan.',
                        'RAM',
                        'Kurang tepat. RAM adalah memori kerja sementara.',
                        'PSU',
                        'Kurang tepat. PSU menyediakan daya listrik.',
                        'VGA',
                        'Kurang tepat. VGA memproses tampilan grafis.',
                        'A',
                        20,
                        'CPU',
                        'Ya'
                    ]
                ];

                const ws = XLSX.utils.aoa_to_sheet(sampleRows);
                ws['!cols'] = [
                    { wch: 8 },
                    { wch: 45 },
                    { wch: 25 },
                    { wch: 20 },
                    { wch: 35 },
                    { wch: 20 },
                    { wch: 35 },
                    { wch: 20 },
                    { wch: 35 },
                    { wch: 20 },
                    { wch: 35 },
                    { wch: 15 },
                    { wch: 14 },
                    { wch: 16 },
                    { wch: 12 }
                ];

                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Soal Kuis SMP');
                XLSX.writeFile(wb, 'format-contoh-soal-kuis-smp.xlsx');
                if (window.showToast) window.showToast('Template Excel (.xlsx) berhasil diunduh!', 'success');
            };

            if (dropzoneExcel && fileExcelInput) {
                dropzoneExcel.addEventListener('click', () => fileExcelInput.click());
                dropzoneExcel.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileExcelInput.click(); } });

                ['dragenter', 'dragover'].forEach(eventName => {
                    dropzoneExcel.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        dropzoneExcel.classList.add('border-school', 'bg-school-tint/40');
                    });
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    dropzoneExcel.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        dropzoneExcel.classList.remove('border-school', 'bg-school-tint/40');
                    });
                });

                dropzoneExcel.addEventListener('drop', (e) => {
                    if (e.dataTransfer.files.length) {
                        handleExcelFile(e.dataTransfer.files[0]);
                    }
                });

                fileExcelInput.addEventListener('change', (e) => {
                    if (e.target.files.length) {
                        handleExcelFile(e.target.files[0]);
                    }
                });
            }

            function handleExcelFile(file) {
                if (!file) return;
                currentUploadedFileName = file.name || 'soal.xlsx';

                if (fileInfoBadge) {
                    fileInfoBadge.classList.remove('hidden');
                    if (selectedFileName) selectedFileName.textContent = file.name;
                    if (selectedFileSize) selectedFileSize.textContent = `(${(file.size / 1024).toFixed(1)} KB)`;
                }

                const reader = new FileReader();

                reader.onload = function(e) {
                    try {
                        let rows = [];
                        if (typeof XLSX !== 'undefined') {
                            const data = new Uint8Array(e.target.result);
                            const workbook = XLSX.read(data, { type: 'array' });
                            const firstSheetName = workbook.SheetNames[0];
                            if (!firstSheetName) {
                                throw new Error('Lembar kerja kosong');
                            }
                            const worksheet = workbook.Sheets[firstSheetName];
                            // defval: '' menjaga matriks kolom tetap presisi tanpa ada sel yang terlewat
                            rows = XLSX.utils.sheet_to_json(worksheet, { 
                                header: 1, 
                                defval: '', 
                                blankrows: false 
                            });
                        } else {
                            // Fallback jika SheetJS belum ter-cache
                            const text = new TextDecoder('utf-8').decode(new Uint8Array(e.target.result));
                            const lines = text.split(/\r\n|\n/).filter(l => l.trim().length > 0);
                            const sep = lines[0] && lines[0].includes(';') ? ';' : ',';
                            rows = lines.map(line => {
                                return line.split(sep).map(col => col.replace(/^"|"$/g, '').trim());
                            });
                        }

                        parseQuestionRows(rows, currentUploadedFileName);
                    } catch (err) {
                        console.error('Error saat membaca Excel:', err);
                        if (window.showToast) {
                            window.showToast('Gagal membaca berkas Excel. Pastikan format file valid (.xlsx, .xls, .csv).', 'error');
                        }
                    }
                };

                reader.readAsArrayBuffer(file);
            }

            // Normalisasi pemetaan kolom cerdas untuk multi-format guru
            function parseQuestionRows(rows, fileName = '') {
                globalParsedQuestions = [];
                if (!rows || rows.length === 0) {
                    if (window.showToast) window.showToast('File kosong atau tidak memiliki baris data.', 'error');
                    return;
                }

                // Bersihkan baris yang sepenuhnya kosong
                const cleanRows = rows.filter(r => Array.isArray(r) && r.some(cell => String(cell).trim().length > 0));
                if (cleanRows.length === 0) {
                    if (window.showToast) window.showToast('Data di dalam berkas Excel kosong.', 'error');
                    return;
                }

                // Cek apakah baris pertama adalah Header
                const firstRowStr = cleanRows[0].map(c => String(c).toLowerCase().trim()).join(' ');
                const isHeaderPresent = /soal|tanya|pertanyaan|nomor|no|pilihan|opsi|kunci|jawaban|durasi|timer/.test(firstRowStr);
                const headerRow = isHeaderPresent ? cleanRows[0].map(c => String(c).toLowerCase().trim().replace(/[\s_\-]+/g, '')) : [];
                const dataRows = isHeaderPresent ? cleanRows.slice(1) : cleanRows;

                // Pendeteksi indeks kolom otomatis
                let colMap = {
                    pertanyaan: -1,
                    gambar: -1,
                    opsiA: -1, expA: -1,
                    opsiB: -1, expB: -1,
                    opsiC: -1, expC: -1,
                    opsiD: -1, expD: -1,
                    kunci: -1,
                    durasi: -1,
                    penjelasanUmum: -1,
                    komponen: -1,
                    klik: -1
                };

                if (isHeaderPresent && headerRow.length > 0) {
                    headerRow.forEach((h, idx) => {
                        // Kolom opsional game PC 3D Lab (dicek lebih dulu agar tidak tertukar dengan kolom lain)
                        if (/^(komponenpc|komponen|pckomponen|component|pccomponent)$/.test(h)) {
                            colMap.komponen = idx;
                            return;
                        }
                        if (/^(jawabklik|klik|klik3d|modeklik|jawabdenganklik)$/.test(h)) {
                            colMap.klik = idx;
                            return;
                        }
                        if (/^(soal|pertanyaan|tanya|question|soalkuis|isi)$/.test(h) || (h.includes('soal') && !h.includes('nomor') && !h.includes('kuis'))) {
                            if (colMap.pertanyaan === -1) colMap.pertanyaan = idx;
                        } else if (/^(gambar|gambarurl|linkgambar|foto|image|imageurl|img)$/.test(h)) {
                            colMap.gambar = idx;
                        } else if (/^(penjelasana|pembahasana|feedbacka|alasa|expa)$/.test(h)) {
                            colMap.expA = idx;
                        } else if (/^(pilihana|opsia|jawabana|a|optiona)$/.test(h)) {
                            colMap.opsiA = idx;
                        } else if (/^(penjelasanb|pembahasanb|feedbackb|alasb|expb)$/.test(h)) {
                            colMap.expB = idx;
                        } else if (/^(pilihanb|opsib|jawabanb|b|optionb)$/.test(h)) {
                            colMap.opsiB = idx;
                        } else if (/^(penjelasanc|pembahasanc|feedbackc|alasc|expc)$/.test(h)) {
                            colMap.expC = idx;
                        } else if (/^(pilihanc|opsic|jawabanc|c|optionc)$/.test(h)) {
                            colMap.opsiC = idx;
                        } else if (/^(penjelasand|pembahasand|feedbackd|alasd|expd)$/.test(h)) {
                            colMap.expD = idx;
                        } else if (/^(pilihand|opsid|jawaband|d|optiond)$/.test(h)) {
                            colMap.opsiD = idx;
                        } else if (/kunci|kuncijawaban|jawabantepat|jawabanbenar|key|correct/.test(h)) {
                            colMap.kunci = idx;
                        } else if (/durasi|waktu|timer|detik|seconds|duration/.test(h)) {
                            colMap.durasi = idx;
                        } else if (/penjelasan|pembahasan|feedback|alasan|explanation/.test(h)) {
                            if (colMap.penjelasanUmum === -1) colMap.penjelasanUmum = idx;
                        }
                    });
                }

                // Fallback Layout jika Header tidak terbaca spesifik:
                const sampleRow = dataRows[0] || [];
                const totalCols = sampleRow.length;

                // Format Sistem 13 Kolom (Nomor, Pertanyaan, Gambar, OpsiA, ExpA, OpsiB, ExpB, OpsiC, ExpC, OpsiD, ExpD, Kunci, Durasi)
                if (colMap.pertanyaan === -1 && totalCols >= 13) {
                    colMap.pertanyaan = 1;
                    colMap.gambar = 2;
                    colMap.opsiA = 3; colMap.expA = 4;
                    colMap.opsiB = 5; colMap.expB = 6;
                    colMap.opsiC = 7; colMap.expC = 8;
                    colMap.opsiD = 9; colMap.expD = 10;
                    colMap.kunci = 11;
                    colMap.durasi = 12;
                }
                // Format Sistem 12 Kolom (Nomor, Pertanyaan, OpsiA, ExpA, OpsiB, ExpB, OpsiC, ExpC, OpsiD, ExpD, Kunci, Durasi)
                else if (colMap.pertanyaan === -1 && totalCols >= 11) {
                    colMap.pertanyaan = 1;
                    colMap.opsiA = 2; colMap.expA = 3;
                    colMap.opsiB = 4; colMap.expB = 5;
                    colMap.opsiC = 6; colMap.expC = 7;
                    colMap.opsiD = 8; colMap.expD = 9;
                    colMap.kunci = 10;
                    colMap.durasi = 11;
                }
                // Format Standar Guru Sekolah (6 s/d 9 Kolom: No, Soal, A, B, C, D, Kunci, [Pembahasan], [Durasi])
                else if (colMap.pertanyaan === -1 && totalCols >= 6) {
                    const col0IsNum = /^\d+$/.test(String(sampleRow[0] || '').trim());
                    const offset = col0IsNum ? 1 : 0;
                    colMap.pertanyaan = offset;
                    colMap.opsiA = offset + 1;
                    colMap.opsiB = offset + 2;
                    colMap.opsiC = offset + 3;
                    colMap.opsiD = offset + 4;
                    colMap.kunci = offset + 5;
                    if (totalCols > offset + 6) colMap.penjelasanUmum = offset + 6;
                    if (totalCols > offset + 7) colMap.durasi = offset + 7;
                }

                // Fungsi bantu normalisasi kunci (A, B, C, D atau pencocokan teks)
                function normalizeKey(rawKey, optA, optB, optC, optD) {
                    const clean = String(rawKey || '').trim();
                    const upper = clean.toUpperCase();

                    // Cek bentuk A, B, C, D
                    if (['A', 'B', 'C', 'D'].includes(upper)) return upper;
                    if (upper.startsWith('OPSI ') || upper.startsWith('PILIHAN ') || upper.startsWith('JAWABAN ')) {
                        const lastChar = upper.slice(-1);
                        if (['A', 'B', 'C', 'D'].includes(lastChar)) return lastChar;
                    }
                    if (clean === '1') return 'A';
                    if (clean === '2') return 'B';
                    if (clean === '3') return 'C';
                    if (clean === '4') return 'D';

                    // Cek jika guru mengetik teks lengkap jawaban sebagai kunci
                    const cleanLower = clean.toLowerCase();
                    if (optA && cleanLower === optA.toLowerCase()) return 'A';
                    if (optB && cleanLower === optB.toLowerCase()) return 'B';
                    if (optC && cleanLower === optC.toLowerCase()) return 'C';
                    if (optD && cleanLower === optD.toLowerCase()) return 'D';

                    return 'A'; // Default aman
                }

                // Komponen PC 3D Lab: terima nama umum (CPU, Prosesor, VGA, Kartu Grafis, Power Supply, ...)
                function normalizePcComponent(raw) {
                    const v = String(raw || '').toLowerCase().replace(/[^a-z0-9]/g, '');
                    if (!v) return '';
                    const aliases = {
                        mobo: ['mobo', 'motherboard', 'papaninduk', 'mainboard'],
                        cpu: ['cpu', 'prosesor', 'processor', 'cpuprosesor'],
                        cooler: ['cooler', 'cpucooler', 'heatsink', 'pendingin', 'pendinginprosesor'],
                        ram: ['ram', 'memori', 'memory', 'ramddr'],
                        m2: ['m2', 'ssd', 'ssdm2', 'nvme', 'ssdnvme', 'penyimpanan', 'storage'],
                        gpu: ['gpu', 'vga', 'kartugrafis', 'vgakartugrafis', 'graphicscard'],
                        psu: ['psu', 'powersupply', 'catudaya', 'psupowersupply'],
                        fan: ['fan', 'kipas', 'kipascasing', 'casefan'],
                        panel: ['panel', 'panelsamping', 'panelsampingpenutup', 'casing'],
                        post: ['post', 'bios', 'menyalakanpc', 'penutupmenyalakanpcpost']
                    };
                    for (const [key, list] of Object.entries(aliases)) {
                        if (list.includes(v)) return key;
                    }
                    return '';
                }

                // Bersihkan teks pilihan dari awalan "A. " atau "A) "
                function cleanOptionText(text) {
                    if (!text) return '';
                    return String(text).replace(/^[A-Da-d][\.\)\:\-]\s*/, '').trim();
                }

                dataRows.forEach((row, rIdx) => {
                    const qCol = colMap.pertanyaan !== -1 ? colMap.pertanyaan : 1;
                    const qText = String(row[qCol] || '').trim();
                    if (!qText) return;

                    const rawOptA = cleanOptionText(colMap.opsiA !== -1 ? row[colMap.opsiA] : row[2]);
                    const rawOptB = cleanOptionText(colMap.opsiB !== -1 ? row[colMap.opsiB] : row[3]);
                    const rawOptC = cleanOptionText(colMap.opsiC !== -1 ? row[colMap.opsiC] : row[4]);
                    const rawOptD = cleanOptionText(colMap.opsiD !== -1 ? row[colMap.opsiD] : row[5]);

                    const rawKey = colMap.kunci !== -1 ? row[colMap.kunci] : (row[6] || 'A');
                    const key = normalizeKey(rawKey, rawOptA, rawOptB, rawOptC, rawOptD);

                    // Durasi
                    let duration = 20;
                    if (colMap.durasi !== -1 && row[colMap.durasi]) {
                        duration = parseInt(row[colMap.durasi], 10) || 20;
                    }

                    // Penjelasan Micro-Learning (per opsi atau umum)
                    const generalExp = colMap.penjelasanUmum !== -1 ? String(row[colMap.penjelasanUmum] || '').trim() : '';
                    
                    const expA = (colMap.expA !== -1 && row[colMap.expA]) ? String(row[colMap.expA]).trim() : 
                                 (key === 'A' ? (generalExp || 'Tepat sekali! Pilihan jawaban ini benar.') : 'Kurang tepat. Periksa konsep materi kembali.');
                    
                    const expB = (colMap.expB !== -1 && row[colMap.expB]) ? String(row[colMap.expB]).trim() : 
                                 (key === 'B' ? (generalExp || 'Tepat sekali! Pilihan jawaban ini benar.') : 'Kurang tepat. Periksa konsep materi kembali.');
                    
                    const expC = (colMap.expC !== -1 && row[colMap.expC]) ? String(row[colMap.expC]).trim() : 
                                 (key === 'C' ? (generalExp || 'Tepat sekali! Pilihan jawaban ini benar.') : 'Kurang tepat. Periksa konsep materi kembali.');
                    
                    const expD = (colMap.expD !== -1 && row[colMap.expD]) ? String(row[colMap.expD]).trim() : 
                                 (key === 'D' ? (generalExp || 'Tepat sekali! Pilihan jawaban ini benar.') : 'Kurang tepat. Periksa konsep materi kembali.');

                    const rowImage = (colMap.gambar !== -1 && row[colMap.gambar]) ? String(row[colMap.gambar]).trim() : '';
                    const rowKomponen = colMap.komponen !== -1 ? normalizePcComponent(row[colMap.komponen]) : '';
                    const rowKlik = colMap.klik !== -1
                        && /^(ya|y|yes|1|true|klik|benar)$/i.test(String(row[colMap.klik] || '').trim())
                        && rowKomponen !== '' && rowKomponen !== 'post';

                    globalParsedQuestions.push({
                        nomor: globalParsedQuestions.length + 1,
                        pertanyaan: qText,
                        gambar: rowImage,
                        durasi: duration,
                        komponen: rowKomponen,
                        jawab_klik: rowKlik,
                        pilihan: [
                            { kode: 'A', teks: rawOptA || 'Pilihan A', benar: key === 'A', penjelasan: expA },
                            { kode: 'B', teks: rawOptB || 'Pilihan B', benar: key === 'B', penjelasan: expB },
                            { kode: 'C', teks: rawOptC || 'Pilihan C', benar: key === 'C', penjelasan: expC },
                            { kode: 'D', teks: rawOptD || 'Pilihan D', benar: key === 'D', penjelasan: expD },
                        ]
                    });
                });

                if (globalParsedQuestions.length > 0) {
                    if (importPreviewContainer) importPreviewContainer.classList.remove('hidden');
                    if (parsedQuestionCount) parsedQuestionCount.textContent = globalParsedQuestions.length;
                    
                    if (parsedQuestionsList) {
                        parsedQuestionsList.innerHTML = globalParsedQuestions.map((q, idx) => `
                            <div class="rounded-lg border border-line bg-sheet p-3 text-[13px]">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="line-clamp-2 font-semibold text-ink">${idx + 1}. ${escapeHtml(q.pertanyaan)}</p>
                                    <span class="shrink-0 text-xs font-semibold text-school">Kunci ${escapeHtml(q.pilihan.find(p => p.benar)?.kode || 'A')}</span>
                                </div>
                                <div class="mt-1.5 grid grid-cols-2 gap-x-3 gap-y-0.5 text-ink-2 sm:grid-cols-4">
                                    ${q.pilihan.map(p => `<span class="truncate ${p.benar ? 'font-semibold text-school' : ''}">${escapeHtml(p.kode)}. ${escapeHtml(p.teks)}</span>`).join('')}
                                </div>
                            </div>
                        `).join('');
                    }

                    if (btnProcessImport) {
                        btnProcessImport.removeAttribute('disabled');
                    }
                } else {
                    if (window.showToast) {
                        window.showToast('Format kolom tidak terbaca. Unduh template acuan Excel untuk memastikan tata letak kolom sesuai.', 'error');
                    }
                }
            }

            // Aksi Terapkan Hasil Impor Excel (Otomatis Arahkan ke Editor Soal Jika Sedang di Halaman Lain)
            if (btnProcessImport) {
                btnProcessImport.addEventListener('click', () => {
                    if (globalParsedQuestions.length === 0) return;
                    
                    const isAlreadyInEditor = window.location.pathname.includes('/quiz/create');

                    if (isAlreadyInEditor) {
                        // Dispatch langsung ke editor aktif
                        window.dispatchEvent(new CustomEvent('questions-imported', {
                            detail: { 
                                questions: globalParsedQuestions,
                                fileName: currentUploadedFileName 
                            }
                        }));
                        modalExcelController.close();
                        if (window.showToast) {
                            window.showToast(`${globalParsedQuestions.length} butir soal dari Excel berhasil dimuat rapi ke editor!`, 'success');
                        }
                    } else {
                        // Simpan sementara di sessionStorage dan bawa pengguna ke Editor Soal
                        sessionStorage.setItem('pending_imported_questions', JSON.stringify(globalParsedQuestions));
                        sessionStorage.setItem('pending_imported_filename', currentUploadedFileName);
                        modalExcelController.close();
                        if (window.showToast) {
                            window.showToast(`Mengalihkan ke Editor Soal dengan ${globalParsedQuestions.length} butir soal...`, 'info');
                        }
                        setTimeout(() => {
                            window.location.href = "{{ route('quiz.create') }}";
                        }, 300);
                    }
                });
            }

            // 7. LOGIKA FORM GENERATOR SOAL AI (Gemini Grounded Engine)
            const formAI = document.getElementById('formAIGenerator');
            const aiLoadingState = document.getElementById('aiLoadingState');
            const aiResultContainer = document.getElementById('aiResultContainer');
            const aiQuestionsPreviewList = document.getElementById('aiQuestionsPreviewList');
            const aiResultTitle = document.getElementById('aiResultTitle');
            const btnApplyAIToEditor = document.getElementById('btnApplyAIToEditor');
            let globalAIGeneratedQuestions = [];

            if (formAI) {
                formAI.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const formData = new FormData(formAI);

                    if (aiLoadingState) aiLoadingState.classList.remove('hidden');
                    if (aiResultContainer) aiResultContainer.classList.add('hidden');
                    formAI.classList.add('opacity-50', 'pointer-events-none');

                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        const response = await fetch("{{ route('quiz.ai.generate') }}", {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': token || '',
                                'Accept': 'application/json'
                            },
                            body: formData
                        });

                        const res = await response.json();
                        if (res.success && res.questions && res.questions.length > 0) {
                            globalAIGeneratedQuestions = res.questions;
                            renderAIGeneratedQuestions(res.questions);
                            if (window.showToast) {
                                window.showToast(`${res.questions.length} soal berhasil dibuat.`, 'success');
                            }
                        } else {
                            throw new Error(res.message || 'Gagal memproses pembuatan soal');
                        }
                    } catch (err) {
                        if (window.showToast) window.showToast('Soal gagal dibuat. Periksa koneksi internet lalu coba lagi.', 'error');
                    } finally {
                        if (aiLoadingState) aiLoadingState.classList.add('hidden');
                        formAI.classList.remove('opacity-50', 'pointer-events-none');
                    }
                });
            }

            function renderAIGeneratedQuestions(questions) {
                if (!aiResultContainer || !aiQuestionsPreviewList) return;
                aiResultContainer.classList.remove('hidden');
                if (aiResultTitle) aiResultTitle.textContent = `${questions.length} soal berhasil dibuat`;

                aiQuestionsPreviewList.innerHTML = questions.map((q, idx) => `
                    <div class="rounded-lg border border-line bg-sheet p-3.5 text-sm">
                        <p class="font-semibold leading-snug text-ink">${escapeHtml(q.nomor || (idx + 1))}. ${escapeHtml(q.pertanyaan)}</p>
                        <ul class="mt-2 space-y-1.5">
                            ${(q.pilihan || []).map(p => `
                                <li class="rounded-md border px-2.5 py-2 ${p.benar ? 'border-school/50 bg-school-tint' : 'border-line'}">
                                    <p class="text-ink">${escapeHtml(p.kode)}. ${escapeHtml(p.teks)}${p.benar ? ' <span class="ml-1 text-xs font-semibold text-school">Kunci</span>' : ''}</p>
                                    ${p.penjelasan ? `<p class="mt-0.5 text-[13px] text-ink-3">${escapeHtml(p.penjelasan)}</p>` : ''}
                                </li>
                            `).join('')}
                        </ul>
                    </div>
                `).join('');

                if (typeof lucide !== 'undefined') lucide.createIcons();
            }

            if (btnApplyAIToEditor) {
                btnApplyAIToEditor.addEventListener('click', () => {
                    if (globalAIGeneratedQuestions.length === 0) return;

                    window.dispatchEvent(new CustomEvent('questions-ai-generated', {
                        detail: { questions: globalAIGeneratedQuestions }
                    }));

                    modalAIController.close();
                    if (window.showToast) {
                        window.showToast('Soal dari AI dimuat ke editor.', 'success');
                    }
                });
            }

            function escapeHtml(text) {
                if (!text) return '';
                const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
                return String(text).replace(/[&<>"']/g, m => map[m]);
            }

            // 8. DROPDOWN PROFIL & NOTIFIKASI INTERACTION ENGINE
            const profileBtn = document.getElementById('profileDropdownBtn');
            const profileMenu = document.getElementById('profileDropdownMenu');
            const profileChevron = document.getElementById('profileDropdownChevron');
            const notifBtn = document.getElementById('notifBtn');
            const notifMenu = document.getElementById('notifMenu');
            const notifBadge = document.getElementById('notifBadge');
            const notifStatusBadge = document.getElementById('notifStatusBadge');
            const btnMarkAllNotifRead = document.getElementById('btnMarkAllNotifRead');
            const notifAllReadNotice = document.getElementById('notifAllReadNotice');

            function openProfileDropdown() {
                if (!profileMenu) return;
                closeNotifDropdown();
                profileMenu.classList.remove('invisible', 'opacity-0', 'scale-95', 'pointer-events-none');
                profileMenu.classList.add('visible', 'opacity-100', 'scale-100', 'pointer-events-auto');
                if (profileBtn) {
                    profileBtn.setAttribute('aria-expanded', 'true');
                    profileBtn.classList.add('is-open');
                }
                if (profileChevron) {
                    profileChevron.classList.add('is-rotated', 'rotate-180');
                }
            }

            function closeProfileDropdown() {
                if (!profileMenu) return;
                profileMenu.classList.remove('visible', 'opacity-100', 'scale-100', 'pointer-events-auto');
                profileMenu.classList.add('invisible', 'opacity-0', 'scale-95', 'pointer-events-none');
                if (profileBtn) {
                    profileBtn.setAttribute('aria-expanded', 'false');
                    profileBtn.classList.remove('is-open');
                }
                if (profileChevron) {
                    profileChevron.classList.remove('is-rotated', 'rotate-180');
                }
            }

            function openNotifDropdown() {
                if (!notifMenu) return;
                closeProfileDropdown();
                notifMenu.classList.remove('invisible', 'opacity-0', 'scale-95', '-translate-y-2', 'pointer-events-none');
                notifMenu.classList.add('visible', 'opacity-100', 'scale-100', 'translate-y-0', 'pointer-events-auto');
                if (notifBtn) notifBtn.setAttribute('aria-expanded', 'true');
            }

            function closeNotifDropdown() {
                if (!notifMenu) return;
                notifMenu.classList.remove('visible', 'opacity-100', 'scale-100', 'translate-y-0', 'pointer-events-auto');
                notifMenu.classList.add('invisible', 'opacity-0', 'scale-95', '-translate-y-2', 'pointer-events-none');
                if (notifBtn) notifBtn.setAttribute('aria-expanded', 'false');
            }

            if (profileBtn && profileMenu) {
                profileBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isExpanded = profileBtn.getAttribute('aria-expanded') === 'true';
                    if (isExpanded) {
                        closeProfileDropdown();
                    } else {
                        openProfileDropdown();
                    }
                });
            }

            if (notifBtn && notifMenu) {
                notifBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isExpanded = notifBtn.getAttribute('aria-expanded') === 'true';
                    if (isExpanded) {
                        closeNotifDropdown();
                    } else {
                        openNotifDropdown();
                    }
                });
            }

            // Manajemen Status Notifikasi (Terintegrasi Database & Realtime Echo)
            const notifListContainer = document.getElementById('notifListContainer');
            // Token CSRF untuk request notifikasi. Sebelumnya variabel ini tidak pernah didefinisikan
            // sehingga setiap klik "Tandai Dibaca" / item notifikasi berhenti dengan ReferenceError.
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            /** POST JSON ke endpoint notifikasi; gagal (419/401/500) dilempar sebagai error. */
            function postNotifRequest(url) {
                return fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: '{}'
                }).then(async res => {
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || data.success === false) {
                        const err = new Error(data.message || `HTTP ${res.status}`);
                        err.status = res.status;
                        throw err;
                    }
                    return data;
                });
            }

            function notifErrorToast(err) {
                const msg = (err && err.status === 419)
                    ? 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                    : 'Gagal memperbarui notifikasi. Periksa koneksi lalu coba lagi.';
                if (window.showToast) window.showToast(msg, 'error');
            }

            function setItemAsRead(item) {
                item.classList.remove('bg-school-tint/40');
                item.setAttribute('data-read', 'true');
                const dot = item.querySelector('.notif-item-dot');
                if (dot) dot.classList.add('invisible');
            }

            /** Sinkronkan badge lonceng, label status & tombol "Tandai Dibaca" dengan jumlah belum dibaca. */
            function renderUnreadCount(count) {
                count = Math.max(0, parseInt(count, 10) || 0);
                const badgeCountEl = document.getElementById('notifBadgeCount');
                if (badgeCountEl) badgeCountEl.textContent = count > 9 ? '9+' : String(count);
                if (notifBadge) {
                    notifBadge.classList.toggle('hidden', count === 0);
                    notifBadge.dataset.count = String(count);
                }

                if (notifStatusBadge) {
                    notifStatusBadge.textContent = count > 0 ? `${count} Baru` : 'Semua Dibaca';
                    notifStatusBadge.className = count > 0
                        ? 'rounded-full px-2 py-0.5 text-[11px] font-semibold bg-school-tint text-school'
                        : 'rounded-full px-2 py-0.5 text-[11px] font-semibold bg-sheet-muted text-ink-3';
                }
                if (btnMarkAllNotifRead) {
                    btnMarkAllNotifRead.classList.toggle('opacity-40', count === 0);
                    btnMarkAllNotifRead.classList.toggle('pointer-events-none', count === 0);
                    btnMarkAllNotifRead.disabled = count === 0;
                }
                if (notifAllReadNotice) {
                    const hasItems = document.querySelectorAll('.notif-item').length > 0;
                    notifAllReadNotice.classList.toggle('hidden', !(count === 0 && hasItems));
                }
            }

            let markAllInFlight = false;
            function markAllNotificationsAsRead() {
                if (markAllInFlight) return;
                markAllInFlight = true;
                const label = btnMarkAllNotifRead ? btnMarkAllNotifRead.querySelector('span') : null;
                const originalLabel = label ? label.textContent : '';
                if (label) label.textContent = 'Memproses...';
                if (btnMarkAllNotifRead) btnMarkAllNotifRead.setAttribute('aria-busy', 'true');

                postNotifRequest("{{ route('notifications.mark_all_read') }}")
                    .then(data => {
                        document.querySelectorAll('.notif-item').forEach(setItemAsRead);
                        renderUnreadCount(data.unread_count ?? 0);
                        if (window.showToast) {
                            window.showToast('Semua pemberitahuan berhasil ditandai sebagai dibaca.', 'success');
                        }
                    })
                    .catch(err => {
                        console.error('Gagal menandai semua dibaca:', err);
                        notifErrorToast(err);
                    })
                    .finally(() => {
                        markAllInFlight = false;
                        if (label) label.textContent = originalLabel;
                        if (btnMarkAllNotifRead) btnMarkAllNotifRead.removeAttribute('aria-busy');
                    });
            }

            // Tombol "Tandai Semua Dibaca"
            if (btnMarkAllNotifRead) {
                btnMarkAllNotifRead.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    markAllNotificationsAsRead();
                });
            }

            // Klik per item notifikasi untuk membaca
            function bindNotifItemClick(item) {
                // Bisa dibuka dengan keyboard (Enter / Spasi)
                item.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); item.click(); }
                });
                item.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const notifId = item.getAttribute('data-notif-id');
                    const targetUrl = item.getAttribute('data-url');
                    const isAlreadyRead = item.getAttribute('data-read') === 'true';

                    if (!isAlreadyRead && notifId) {
                        if (item.dataset.pending === '1') return;
                        item.dataset.pending = '1';
                        postNotifRequest(`/notifications/${encodeURIComponent(notifId)}/read`)
                        .then(data => {
                            setItemAsRead(item);
                            if (data.unread_count !== undefined) renderUnreadCount(data.unread_count);

                            if (targetUrl) {
                                window.location.href = targetUrl;
                            }
                        })
                        .catch(err => {
                            console.error('Gagal menandai notifikasi:', err);
                            if (targetUrl) window.location.href = targetUrl;
                            else notifErrorToast(err);
                        })
                        .finally(() => { delete item.dataset.pending; });
                    } else if (targetUrl) {
                        window.location.href = targetUrl;
                    }
                });
            }

            document.querySelectorAll('.notif-item').forEach(bindNotifItemClick);

            // Listener Realtime Laravel Echo (Reverb / Pusher)
            const currentAuthUserId = window.Laravel?.userId;
            if (currentAuthUserId && window.Echo) {
                window.Echo.private(`App.Models.User.${currentAuthUserId}`)
                    .notification((notification) => {
                        // Notifikasi tersimpan ke database seketika, tetapi siarannya lewat antrean (queue)
                        // sehingga bisa tiba SETELAH halaman ini sudah menampilkannya dari database
                        // (mis. tutup sesi → dialihkan ke beranda). Lewati jika id-nya sudah ada di daftar.
                        if (notification.id && Array.from(document.querySelectorAll('.notif-item'))
                                .some((el) => el.getAttribute('data-notif-id') === String(notification.id))) {
                            return;
                        }
                        if (window.showToast) {
                            window.showToast(notification.title || 'Pemberitahuan Baru', notification.type || 'info');
                        }

                        const emptyState = document.getElementById('notifEmptyState');
                        if (emptyState) {
                            emptyState.remove();
                        }
                        // Jumlah asli disimpan di data-count (teks badge bisa berisi "9+").
                        const currentUnread = parseInt(notifBadge?.dataset.count ?? '', 10);
                        const unreadInDom = document.querySelectorAll('.notif-item[data-read="false"]').length;
                        renderUnreadCount((Number.isNaN(currentUnread) ? unreadInDom : currentUnread) + 1);

                        if (notifListContainer) {
                            const newNotifEl = document.createElement('div');
                            newNotifEl.className = 'notif-item relative cursor-pointer px-4 py-3 transition-colors hover:bg-sheet-muted bg-school-tint/40';
                            newNotifEl.setAttribute('data-notif-id', notification.id || '');
                            newNotifEl.setAttribute('data-url', notification.url || '');
                            newNotifEl.setAttribute('data-read', 'false');
                            newNotifEl.setAttribute('role', 'button');
                            newNotifEl.setAttribute('tabindex', '0');
                            newNotifEl.innerHTML = `
                                <div class="flex items-start gap-2.5">
                                    <span class="notif-item-dot mt-1.5 h-2 w-2 shrink-0 rounded-full bg-school" aria-hidden="true"></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-ink">${escapeHtml(notification.title || 'Pemberitahuan')}</p>
                                        ${notification.message ? `<p class="mt-0.5 line-clamp-2 text-[13px] leading-relaxed text-ink-2">${escapeHtml(notification.message)}</p>` : ''}
                                        <p class="mt-1 text-xs text-ink-3">Baru saja</p>
                                    </div>
                                </div>
                            `;

                            notifListContainer.prepend(newNotifEl);
                            bindNotifItemClick(newNotifEl);

                            if (typeof lucide !== 'undefined') lucide.createIcons();
                        }
                    });
            }

            // Logout: beri umpan balik instan & cegah submit ganda (klik berulang memicu request
            // bertumpuk; request kedua membawa token CSRF yang sudah dirotasi sehingga berakhir 419).
            document.querySelectorAll('form[data-logout-form]').forEach(form => {
                form.addEventListener('submit', (e) => {
                    if (form.dataset.submitting === '1') {
                        e.preventDefault();
                        return;
                    }
                    form.dataset.submitting = '1';
                    const btn = form.querySelector('button[type="submit"]');
                    if (btn) {
                        btn.setAttribute('aria-busy', 'true');
                        btn.classList.add('opacity-60', 'pointer-events-none');
                        const label = btn.querySelector('span');
                        if (label) label.textContent = 'Keluar...';
                        const icon = btn.querySelector('svg, i');
                        if (icon) icon.classList.add('animate-pulse');
                    }
                    document.body.style.cursor = 'progress';
                });
            });

            // Tutup semua popover bila klik di luar
            document.addEventListener('click', (e) => {
                if (profileMenu && !profileMenu.contains(e.target) && profileBtn && !profileBtn.contains(e.target)) {
                    closeProfileDropdown();
                }
                if (notifMenu && !notifMenu.contains(e.target) && notifBtn && !notifBtn.contains(e.target)) {
                    closeNotifDropdown();
                }
            });

            // Tutup via Escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeSidebar();
                    modalSesiController.close();
                    modalAIController.close();
                    modalExcelController.close();
                    closeProfileDropdown();
                    closeNotifDropdown();
                }
            });

            // 5. HELPER ANIMASI COUNT-UP ANGKA
            window.animateCounter = function(el, target, duration = 800) {
                const decimals = (String(target).split('.')[1] || '').length;
                const fmt = (v) => v.toLocaleString('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
                if (prefersReduced || !target) {
                    el.textContent = fmt(target);
                    return;
                }
                const startTime = performance.now();
                function update(now) {
                    const t = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - t, 3);
                    el.textContent = fmt(t < 1 ? Math.floor(eased * target * Math.pow(10, decimals)) / Math.pow(10, decimals) : target);
                    if (t < 1) requestAnimationFrame(update);
                }
                requestAnimationFrame(update);
            };

            // Judul di bar atas muncul setelah kepala halaman tergulir keluar
            const masthead = document.getElementById('pageMasthead');
            const headerTitle = document.getElementById('headerPageTitle');
            if (masthead && headerTitle && 'IntersectionObserver' in window) {
                new IntersectionObserver(([entry]) => {
                    headerTitle.classList.toggle('is-visible', !entry.isIntersecting);
                }, { root: document.getElementById('mainContent'), threshold: 0 }).observe(masthead);
            } else if (headerTitle) {
                headerTitle.classList.add('is-visible');
            }

            document.querySelectorAll('[data-counter]').forEach(el => {
                const target = parseFloat(el.getAttribute('data-counter')) || 0;
                window.animateCounter(el, target, 750);
            });
        });
    </script>
</body>
</html>