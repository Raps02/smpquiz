@php
    // Untuk sheet "Daftar mapel" di templat
    $templateSubjects = $allSubjects->map(fn ($s) => [$s->name, $s->code ?? ''])->values()->all();
@endphp
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const importUrl = @json(route('admin.users.import'));
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const subjects = @json($templateSubjects);
        const MAX_ROWS = 200;
        const HEADERS = ['Nama_Lengkap', 'Email', 'Kata_Sandi_Sementara', 'Mata_Pelajaran'];

        const $ = (id) => document.getElementById(id);
        const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const steps = { pick: $('importStepPick'), preview: $('importStepPreview'), result: $('importStepResult') };
        const errorBox = $('teacherImportError');
        let parsedRows = [];
        let lastResult = null;

        window.bindAdminModal('modalImportTeachers', 'modalImportTeachersCard', '#btnOpenImportTeachers', '.btnTutupImportTeachers');

        function showStep(name) {
            Object.entries(steps).forEach(([k, el]) => el.classList.toggle('hidden', k !== name));
        }
        function showError(msg) {
            errorBox.textContent = msg || '';
            errorBox.classList.toggle('hidden', !msg);
        }
        function reset() {
            parsedRows = [];
            $('teacherImportFile').value = '';
            showError('');
            showStep('pick');
        }
        document.getElementById('btnOpenImportTeachers')?.addEventListener('click', reset);
        $('btnTeacherImportReset').addEventListener('click', reset);

        // ---------- Templat (.xlsx) ----------
        $('btnDownloadTeacherTemplate').addEventListener('click', () => {
            if (typeof XLSX === 'undefined') { showError('Pembuat file Excel belum termuat. Muat ulang halaman lalu coba lagi.'); return; }
            const wb = XLSX.utils.book_new();

            const data = XLSX.utils.aoa_to_sheet([HEADERS]);
            data['!cols'] = [{ wch: 32 }, { wch: 32 }, { wch: 24 }, { wch: 40 }];
            XLSX.utils.book_append_sheet(wb, data, 'Data guru');

            const guide = XLSX.utils.aoa_to_sheet([
                ['Cara mengisi'],
                ['1. Isi sheet "Data guru", satu baris untuk satu guru. Jangan ubah judul kolom di baris pertama.'],
                ['2. Nama_Lengkap dan Email wajib diisi. Email dipakai guru untuk masuk dan tidak boleh sama dengan akun lain.'],
                ['3. Kata_Sandi_Sementara boleh dikosongkan. Jika kosong, sistem membuatkannya dan Anda bisa mengunduh daftarnya setelah impor.'],
                ['   Jika diisi, minimal 8 karakter. Guru wajib menggantinya saat pertama masuk.'],
                ['4. Mata_Pelajaran boleh dikosongkan. Untuk lebih dari satu, pisahkan dengan koma. Pakai nama atau kode dari sheet "Daftar mapel"; mapel yang belum terdaftar akan dibuat otomatis, jadi periksa ejaannya.'],
                ['5. Simpan sebagai .xlsx (atau .csv), lalu unggah di menu Kelola akun > Impor dari Excel. Maksimal ' + MAX_ROWS + ' guru per file.'],
                [],
                ['Contoh pengisian (jangan disalin ke sheet Data guru)'],
                HEADERS,
                ['Siti Rahmawati, S.Pd.', 'siti.rahmawati@gmail.com', '', subjects[0] ? subjects[0][0] : 'Matematika'],
                ['Ahmad Fauzi, S.Pd.', 'ahmad.fauzi@gmail.com', 'Sementara123', subjects.slice(0, 2).map(s => s[0]).join(', ') || 'IPA Terpadu, Matematika'],
            ]);
            guide['!cols'] = [{ wch: 32 }, { wch: 30 }, { wch: 24 }, { wch: 40 }];
            XLSX.utils.book_append_sheet(wb, guide, 'Petunjuk');

            const mapel = XLSX.utils.aoa_to_sheet([['Nama mata pelajaran', 'Kode'], ...subjects]);
            mapel['!cols'] = [{ wch: 36 }, { wch: 12 }];
            XLSX.utils.book_append_sheet(wb, mapel, 'Daftar mapel');

            XLSX.writeFile(wb, 'format-import-akun-guru.xlsx');
        });

        // ---------- Membaca file ----------
        const dropzone = $('teacherImportDropzone');
        const fileInput = $('teacherImportFile');
        dropzone.addEventListener('click', () => fileInput.click());
        dropzone.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileInput.click(); } });
        dropzone.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('border-school', 'bg-school-tint/40'); });
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('border-school', 'bg-school-tint/40'));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('border-school', 'bg-school-tint/40');
            if (e.dataTransfer.files[0]) handleFile(e.dataTransfer.files[0]);
        });
        fileInput.addEventListener('change', () => { if (fileInput.files[0]) handleFile(fileInput.files[0]); });

        /** Parser CSV kecil: mendukung tanda kutip, baris baru dalam kutip, dan pemisah koma/titik koma/tab. */
        function parseCsv(text) {
            text = text.replace(/^﻿/, '');
            const firstLine = text.split(/\r?\n/, 1)[0] || '';
            const count = (ch) => firstLine.split(ch).length - 1;
            const delim = [';', '\t', ','].reduce((best, ch) => (count(ch) > count(best) ? ch : best), ',');
            const rows = [];
            let row = [], cell = '', quoted = false;
            for (let i = 0; i < text.length; i++) {
                const ch = text[i];
                if (quoted) {
                    if (ch === '"' && text[i + 1] === '"') { cell += '"'; i++; }
                    else if (ch === '"') quoted = false;
                    else cell += ch;
                } else if (ch === '"') quoted = true;
                else if (ch === delim) { row.push(cell); cell = ''; }
                else if (ch === '\n' || ch === '\r') {
                    if (ch === '\r' && text[i + 1] === '\n') i++;
                    row.push(cell); rows.push(row); row = []; cell = '';
                } else cell += ch;
            }
            if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
            return rows;
        }

        function readTable(file) {
            return new Promise((resolve, reject) => {
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                const reader = new FileReader();
                reader.onerror = () => reject(new Error('File tidak bisa dibaca.'));
                if (ext === 'csv') {
                    reader.onload = () => resolve(parseCsv(String(reader.result || '')));
                    reader.readAsText(file, 'utf-8');
                } else if (ext === 'xlsx' || ext === 'xls') {
                    if (typeof XLSX === 'undefined') { reject(new Error('Pembaca Excel belum termuat. Muat ulang halaman lalu coba lagi.')); return; }
                    reader.onload = () => {
                        try {
                            const wb = XLSX.read(new Uint8Array(reader.result), { type: 'array' });
                            const sheetName = wb.SheetNames.find(n => n.toLowerCase().replace(/\s+/g, '') === 'dataguru') || wb.SheetNames[0];
                            resolve(XLSX.utils.sheet_to_json(wb.Sheets[sheetName], { header: 1, defval: '', raw: false, blankrows: false }));
                        } catch (e) { reject(new Error('Isi file Excel tidak bisa dibaca. Pastikan file tidak rusak.')); }
                    };
                    reader.readAsArrayBuffer(file);
                } else {
                    reject(new Error('Format file harus .xlsx, .xls, atau .csv.'));
                }
            });
        }

        const COLUMN_ALIASES = {
            name: ['namalengkap', 'nama', 'namaguru'],
            email: ['email', 'alamatemail', 'surel'],
            password: ['katasandisementara', 'katasandi', 'password', 'sandi'],
            subjects: ['matapelajaran', 'mapel', 'matapelajaranyangdiampu'],
        };
        const normalizeHeader = (h) => String(h || '').toLowerCase().replace(/[^a-z]/g, '');
        const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        async function handleFile(file) {
            showError('');
            if (file.size > 2 * 1024 * 1024) { showError('Ukuran file maksimal 2 MB.'); return; }
            let table;
            try { table = await readTable(file); } catch (e) { showError(e.message); return; }

            const header = (table[0] || []).map(normalizeHeader);
            const col = {};
            Object.entries(COLUMN_ALIASES).forEach(([key, aliases]) => { col[key] = header.findIndex(h => aliases.includes(h)); });
            if (col.name < 0 || col.email < 0) {
                showError('Kolom Nama_Lengkap dan Email tidak ditemukan di baris pertama. Pakai templat yang disediakan.');
                return;
            }

            const seen = {};
            parsedRows = [];
            table.slice(1).forEach((cells, i) => {
                const get = (k) => (col[k] >= 0 ? String(cells[col[k]] ?? '').trim() : '');
                const row = { row: i + 2, name: get('name'), email: get('email').toLowerCase(), password: get('password'), subjects: get('subjects') };
                if (!row.name && !row.email && !row.password && !row.subjects) return; // baris kosong
                const problems = [];
                if (!row.name) problems.push('Nama kosong');
                if (!row.email) problems.push('Email kosong');
                else if (!EMAIL_RE.test(row.email)) problems.push('Format email tidak valid');
                else if (seen[row.email]) problems.push(`Email sama dengan baris ${seen[row.email]}`);
                if (row.password && row.password.length < 8) problems.push('Kata sandi kurang dari 8 karakter');
                if (row.email && !seen[row.email]) seen[row.email] = row.row;
                row.problems = problems;
                parsedRows.push(row);
            });

            if (!parsedRows.length) { showError('Tidak ada data guru di file. Isi sheet "Data guru" mulai baris kedua.'); return; }
            if (parsedRows.length > MAX_ROWS) { showError(`File berisi ${parsedRows.length} guru. Maksimal ${MAX_ROWS} per impor; bagi menjadi beberapa file.`); return; }

            renderPreview(file.name);
        }

        function renderPreview(fileName) {
            const valid = parsedRows.filter(r => !r.problems.length);
            const invalid = parsedRows.length - valid.length;
            $('teacherImportFileName').textContent = fileName;
            $('teacherImportValidCount').textContent = valid.length;
            $('teacherImportInvalidCount').textContent = invalid;
            $('teacherImportInvalidWrap').classList.toggle('hidden', invalid === 0);
            $('teacherImportSubmitCount').textContent = valid.length;
            $('btnSubmitTeacherImport').disabled = valid.length === 0;

            $('teacherImportPreview').innerHTML = parsedRows.map(r => `
                <li class="flex items-start gap-3 px-4 py-2.5 ${r.problems.length ? 'bg-danger-tint/40' : ''}">
                    <span class="num w-8 shrink-0 pt-0.5 text-[12px] text-ink-3">${r.row}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-ink">${esc(r.name || '(tanpa nama)')}</p>
                        <p class="truncate text-[13px] text-ink-3">${esc(r.email || '(tanpa email)')}${r.subjects ? ' · ' + esc(r.subjects) : ''}</p>
                        ${r.problems.length ? `<p class="mt-0.5 text-[13px] font-semibold text-danger">${esc(r.problems.join(', '))}</p>` : ''}
                    </div>
                    <span class="shrink-0 text-[12px] ${r.password ? 'text-ink-3' : 'text-ink-2'}">${r.password ? 'sandi dari file' : 'sandi otomatis'}</span>
                </li>`).join('');
            showStep('preview');
        }

        // ---------- Kirim ke server ----------
        $('btnSubmitTeacherImport').addEventListener('click', async () => {
            const btn = $('btnSubmitTeacherImport');
            const payload = parsedRows.filter(r => !r.problems.length).map(({ row, name, email, password, subjects }) => ({ row, name, email, password, subjects }));
            if (!payload.length) return;
            btn.disabled = true;
            const label = btn.innerHTML;
            btn.textContent = 'Membuat akun…';
            showError('');
            try {
                const res = await fetch(importUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    credentials: 'same-origin',
                    body: JSON.stringify({ rows: payload }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) throw new Error(data.message || 'Impor gagal. Coba lagi.');

                // Gabungkan baris yang sudah ditolak di browser dengan yang ditolak server
                const clientFailed = parsedRows.filter(r => r.problems.length).map(r => ({ row: r.row, name: r.name, email: r.email, reasons: r.problems }));
                lastResult = { created: data.created || [], createdSubjects: data.created_subjects || [], failed: [...clientFailed, ...(data.failed || [])].sort((a, b) => a.row - b.row) };
                renderResult();
            } catch (e) {
                showError(e.message);
                btn.disabled = false;
                btn.innerHTML = label;
            }
        });

        function renderResult() {
            const { created, failed, createdSubjects = [] } = lastResult;
            const emailed = created.filter(c => c.emailed).length;
            $('teacherImportResultSummary').textContent = `${created.length} akun guru dibuat` + (failed.length ? `, ${failed.length} baris dilewati` : '')
                + (created.length ? `. Tautan buat kata sandi terkirim ke email ${emailed} dari ${created.length} guru.` : '.')
                + (createdSubjects.length ? ` Mata pelajaran baru ditambahkan: ${createdSubjects.join(', ')}.` : '');
            $('teacherImportPasswordNotice').classList.toggle('hidden', !created.some(c => c.password));
            $('teacherImportFailedWrap').classList.toggle('hidden', failed.length === 0);
            $('teacherImportFailed').innerHTML = failed.map(f => `
                <li class="px-4 py-2.5">
                    <p class="text-[13px] text-ink-3">Baris <span class="num">${Number(f.row)}</span> · ${esc(f.email || f.name || '-')}</p>
                    <p class="font-semibold text-danger">${esc((f.reasons || []).join(' '))}</p>
                </li>`).join('');
            showStep('result');
        }

        $('btnDownloadImportResult').addEventListener('click', () => {
            if (!lastResult || typeof XLSX === 'undefined') return;
            const rows = [['Nama_Lengkap', 'Email', 'Kata_Sandi_Sementara'],
                ...lastResult.created.map(c => [c.name, c.email, c.password || '(sesuai file impor)'])];
            const ws = XLSX.utils.aoa_to_sheet(rows);
            ws['!cols'] = [{ wch: 32 }, { wch: 32 }, { wch: 24 }];
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Akun guru baru');
            XLSX.writeFile(wb, 'akun-guru-baru.xlsx');
        });

        $('btnTeacherImportDone').addEventListener('click', () => window.location.reload());
    });
</script>
