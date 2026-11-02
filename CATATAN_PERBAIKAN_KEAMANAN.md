# 🛡️ Catatan Perbaikan Keamanan & Logika Sistem (Security & Bug Fixes Report)
**Proyek:** QuizMaster SMP (SMP Islam Parung)  
**Tanggal:** 2 November 2026  
**Referensi Temuan:** Analisa Keamanan Sistem QuizMaster SMP  
**Status Implementasi:** ✅ Selesai Penuh (86/86 PHPUnit Tests Passed, 555 Assertions, Laravel Pint Formatted)

---

## 📑 Daftar Isi
1. [Ringkasan Eksekutif](#1-ringkasan-eksekutif)
2. [Celah Keamanan Serius & Solusi Implementasi](#2-celah-keamanan-serius--solusi-implementasi)
   - [2.1 Skor Bisa Dicurangi, Kebocoran Kunci Jawaban & Anti Dobel Submit](#21-skor-bisa-dicurangi-kebocoran-kunci-jawaban--anti-dobel-submit)
   - [2.2 Pengambilalihan Kontrol Kuis Kelas oleh Siswa](#22-pengambilalihan-kontrol-kuis-kelas-oleh-siswa)
   - [2.3 Kerentanan Stored/DOM XSS di Lobi Guru](#23-kerentanan-storeddom-xss-di-lobi-guru)
   - [2.4 Kebocoran Data Nilai Siswa Seluruh Sekolah](#24-kebocoran-data-nilai-siswa-seluruh-sekolah)
   - [2.5 Impersonasi Identitas Siswa & Otorisasi Channel](#25-impersonasi-identitas-siswa--otorisasi-channel)
3. [Perbaikan Bug Logika & Ketahanan Sistem](#3-perbaikan-bug-logika--ketahanan-sistem)
   - [3.1 Skala Nilai KKM 75 Dibandingkan dengan Skor Mentah](#31-skala-nilai-kkm-75-dibandingkan-dengan-skor-mentah)
   - [3.2 Hasil Game Kelompok Tidak Tersimpan & Status Bot Default](#32-hasil-game-kelompok-tidak-tersimpan--status-bot-default)
   - [3.3 Bypass Kunci Ruangan via Akses Langsung `/play`](#33-bypass-kunci-ruangan-via-akses-langsung-play)
   - [3.4 Ketahanan Race Condition Update Sesi & DB Lock](#34-ketahanan-race-condition-update-sesi--db-lock)
   - [3.5 Transparansi Fallback Generator Soal AI (Gemini)](#35-transparansi-fallback-generator-soal-ai-gemini)
   - [3.6 Rute 404 pada Engine Taman Bermain](#36-rute-404-pada-engine-taman-bermain)
   - [3.7 Proteksi Pembatalan Pengajuan Mata Pelajaran](#37-proteksi-pembatalan-pengajuan-mata-pelajaran)
4. [Rincian File yang Dimodifikasi & Dibuat](#4-rincian-file-yang-dimodifikasi--dibuat)
5. [Verifikasi Tes Otomatis (PHPUnit & Quality Assurance)](#5-verifikasi-tes-otomatis-phpunit--quality-assurance)

---

## 1. Ringkasan Eksekutif

Audit keamanan komprehensif mengidentifikasi 5 masalah keamanan kritis dan 7 bug logika pada alur permainan real-time, lobi, pelaporan nilai, dan otorisasi sesi kuis. Seluruh temuan telah diperbaiki secara tuntas melalui pendekatan **Defense-in-Depth**:
- **Trust No Client Input**: Server memegang otoritas tunggal untuk verifikasi jawaban, pemberian skor, serta transisi state kuis.
- **Data Minimization**: Kunci jawaban, flag `benar`, dan penjelasan disaring sebelum dikirim ke browser siswa.
- **Strict Authorization & Scoping**: Otorisasi diterapkan konsisten pada level route HTTP, method controller, query Eloquent, serta channel Reverb WebSockets.
- **Concurrency & Replay Defense**: Digunakan database transaction dengan pesimistic lock (`lockForUpdate()`) dan tabel riwayat jawaban untuk mencegah dobel submit maupun manipulasi skor secara bersamaan.

---

## 2. Celah Keamanan Serius & Solusi Implementasi

### 2.1 Skor Bisa Dicurangi, Kebocoran Kunci Jawaban & Anti Dobel Submit
- **Temuan Semula:**
  - Kunci jawaban ikut terkirim ke browser siswa dalam format JSON melalui view game (`resources/views/room/kuis-individu.blade.php`).
  - Evaluasi jawaban benar/salah dilakukan di browser, kemudian server langsung mempercayai payload `is_correct: true` dari request siswa. Siswa dapat mengirim request berulang ke `/game/{room_code}/submit-task` untuk memperoleh skor tanpa batas.
- **Solusi yang Diterapkan:**
  1. **Sanitasi Soal di Server:** Method `sanitizeQuestionsForStudent()` pada `StudentGameController.php` menyaring dan menghapus properti `jawaban`, `kunci`, `benar`, `is_correct`, `penjelasan`, dan `pembahasan` sebelum dikirim ke view pemain jika diakses oleh siswa.
  2. **Validasi Jawaban Sisi Server:** Endpoint `/game/{room_code}/submit-task` menerima `option_index` siswa dan mencocokkannya secara independen dengan bank soal sesi (`questions_data` atau database). Parameter `is_correct` dari request siswa diabaikan untuk soal kuis.
  3. **Migrasi Kolom Riwayat Jawaban:** Dibuat migrasi `database/migrations/2026_11_02_135757_add_answers_to_session_participants_table.php` yang menambahkan kolom JSON `answers` pada tabel `session_participants`.
  4. **Proteksi Anti-Dobel Submit:** Server memverifikasi apakah `task_id` sudah pernah dijawab oleh peserta. Jika sudah ada, server mengembalikan status `already_submitted: true` dengan tambahan poin `0` tanpa mengubah skor peserta.

### 2.2 Pengambilalihan Kontrol Kuis Kelas oleh Siswa
- **Temuan Semula:**
  - Perintah perpindahan soal (`next_question`), pembukaan jawaban (`reveal_answer`), dan penyelesaian kuis (`quiz_finished`) dikirim langsung antar browser melalui WebSocket client `whisper`. Siswa mana pun di channel kelas dapat mengirimkan whisper palsu untuk mengontrol kuis satu kelas.
- **Solusi yang Diterapkan:**
  1. **Host-Only Event Broadcasting:** Dibuat event resmi Laravel `App\Events\QuizControlEvent` yang mengimplementasikan `ShouldBroadcastNow` pada presence channel `game.{roomCode}` dan `mv.{roomCode}`.
  2. **Dedicated Control Endpoint:** Dibuat endpoint aman `POST /session/{room_code}/quiz-control` di `SessionController.php` yang diproteksi method `authorizeSessionHost()`. Hanya guru pembuat sesi (atau admin) yang diizinkan memicu event kontrol kuis.
  3. **Refactor Client Runner:** File `kuis-individu.blade.php` dan `kuis-kelompok.blade.php` diubah agar mendengarkan event resmi server `.QuizControlEvent` dan menolak whisper kontrol kuis dari client yang tidak terotorisasi.

### 2.3 Kerentanan Stored/DOM XSS di Lobi Guru
- **Temuan Semula:**
  - Nama siswa pada polling lobi di-render langsung ke dalam `innerHTML` tanpa proses escaping (`lobby.blade.php`), memungkinkan injeksi script seperti `<img src=x onerror=...>` berjalan di sesi browser guru.
- **Solusi yang Diterapkan:**
  1. Dibuat fungsi utilitas global `escapeHtml()` di baris teratas skrip `lobby.blade.php`.
  2. Semua interpolasi nama siswa (`p.student_name`), kandidat sudden death (`cand.student_name`), dan identitas kelompok disaring melalui `escapeHtml()` sebelum dimasukkan ke dalam elemen HTML lobi.

### 2.4 Kebocoran Data Nilai Siswa Seluruh Sekolah
- **Temuan Semula:**
  - Endpoint `/reports/export` tanpa parameter `session_id` mengekspor seluruh partisipan dari semua sesi sekolah tanpa memeriksa kepemilikan guru pembuat sesi.
- **Solusi yang Diterapkan:**
  1. Di `ReportController.php`, query ekspor dan index laporan dibatasi dengan query scope kepemilikan guru:
     ```php
     if ($currentUser->role !== 'admin') {
         $sessionsQuery->where('user_id', $currentUser->id);
     }
     ```
  2. Jika guru biasa memanggil `/reports/export` tanpa `session_id`, data yang diunduh difilter secara ketat hanya mencakup partisipan dari sesi miliknya sendiri. Akses terhadap `session_id` milik guru lain menghasilkan HTTP 403.

### 2.5 Impersonasi Identitas Siswa & Otorisasi Channel
- **Temuan Semula:**
  - Middleware `ResolveParticipantUser` menerima `participant_id` dari header `X-Participant-ID` atau query parameter URL.
  - Bergabung dengan nama yang sama langsung mengambil alih akun siswa sebelumnya.
  - Channel authorization `routes/channels.php` tidak mengecek keanggotaan ruangan siswa.
- **Solusi yang Diterapkan:**
  1. **Session-Only Binding:** `ResolveParticipantUser.php` dihapus dari ketergantungan pada header/query param dan murni mengandalkan session server `session('participant_id')`.
  2. **Proteksi Pengambilalihan Akun:** Di `StudentGameController::registerPlayer()`, jika nama siswa sudah terdaftar pada sesi yang sama, pendaftaran dari browser lain ditolak dengan pesan error HTTP 422: *"Nama ini sudah digunakan oleh siswa lain di ruangan ini"*. Reconnect hanya diizinkan jika `session('participant_id')` browser sama persis dengan record peserta.
  3. **Channel Authorization Strict:** Pada `routes/channels.php` untuk channel `game.{roomCode}`, `mv.{roomCode}`, dan `tug-of-war.{roomCode}`:
     - Untuk guru: Memverifikasi akun yang login adalah pembuat sesi atau admin.
     - Untuk siswa: Memvalidasi bahwa `game_session_id` peserta cocok dengan ID sesi ruangan kuis.

---

## 3. Perbaikan Bug Logika & Ketahanan Sistem

### 3.1 Skala Nilai KKM 75 Dibandingkan dengan Skor Mentah
- **Masalah:** Skor kuis dihitung 100 poin per nomor (misal 5 soal = maks 500 poin), namun KKM 75 langsung dibandingkan dengan skor total. Akibatnya, menjawab 1 soal benar (skor 100) sudah langsung dianggap "TUNTAS".
- **Perbaikan:** Pada `ReportController.php` dan view `reports/index.blade.php`:
  - Dihitung skor maksimal ideal: `maxPossibleScore = totalQuestions * 100`.
  - Nilai siswa dinormalisasi ke skala standar pendidikan 0–100:
    $$\text{normalized\_score} = \min\left(100, \max\left(0, \text{round}\left(\frac{\text{score}}{\text{maxPossibleScore}} \times 100\right)\right)\right)$$
  - Siswa dinyatakan **TUNTAS** jika `normalized_score >= 75`. View menampilkan nilai skala 0–100 berdampingan dengan skor mentah XP.

### 3.2 Hasil Game Kelompok Tidak Tersimpan & Status Bot Default
- **Masalah:** Method `StudentGameController::saveKelompokHasil` hanya berupa stub kosong. Selain itu, flag `bots` menyala default `true` pada 5 tampilan game kelompok (`arena`, `estafet`, `rebut`, `kata`, `labirin`).
- **Perbaikan:**
  - Mengimplementasikan `saveKelompokHasil()` dengan penyimpanan riwayat skor tim, pembaruan skor partisipan, dan pencatatan peringkat kelompok dalam transaksi database atomik.
  - Mengubah konfigurasi default bot menjadi `false` pada sesi riil, dan hanya aktif jika ruangan adalah `DEMO99` atau URL memuat query `?bots=1`.

### 3.3 Bypass Kunci Ruangan via Akses Langsung `/play`
- **Masalah:** Siswa dapat melewati kunci ruangan (`is_locked`) dan moderasi nama lobi hanya dengan langsung membuka URL `/game/{pin}/play`.
- **Perbaikan:** Di `StudentGameController::play()`:
  - Jika sesi terkunci (`$session->is_locked`) dan pengguna bukan host/guru, akses langsung ditolak dan dialihkan ke beranda dengan pesan: *"Ruangan kuis sedang dikunci oleh guru."*

### 3.4 Ketahanan Race Condition Update Sesi & DB Lock
- **Masalah:** `boss_hp`, `completed_tasks`, dan status sudden death diperbarui dengan pola baca-ubah-tulis tanpa lock, sehingga pembaruan bersamaan dari 30–40 siswa dapat saling menimpa data progres.
- **Perbaikan:** Seluruh mutasi `settings`, `boss_hp`, progres penyerangan, evaluasi sudden death, dan rekaman jawaban peserta di `submitTask()` dibungkus dalam `DB::transaction()` dengan `lockForUpdate()`.

### 3.5 Transparansi Fallback Generator Soal AI (Gemini)
- **Masalah:** Ketika Gemini API gagal merespons, sistem menyajikan soal template darurat namun tetap mencantumkan label `engine: gemini-grounded-engine`, menyesatkan guru seolah-olah soal tersebut dibuat oleh AI.
- **Perbaikan:** Di `QuizController::aiGenerate()`, saat fallback terjadi:
  - `source` diubah menjadi `'template-fallback'`.
  - Ditambahkan flag eksplisit `'is_fallback' => true` dan `'engine' => 'Offline Template Fallback'` agar guru mengetahui bahwa koneksi AI sedang offline/fallback.

### 3.6 Rute 404 pada Engine Taman Bermain
- **Masalah:** Skrip `engine.blade.php` memanggil `/api/room/...` yang menghasilkan HTTP 404.
- **Perbaikan:**
  - URL pemanggilan diubah ke endpoint standar aplikasi `/game/{room_code}/...`.
  - Ditambahkan route web alias untuk `/game/{room_code}/progress`, `/api/room/{room_code}/status`, dan `/api/room/{room_code}/progress` di `routes/web.php`.

### 3.7 Proteksi Pembatalan Pengajuan Mata Pelajaran
- **Masalah:** Guru dapat membatalkan pengajuan mata pelajaran yang sebenarnya sudah disetujui (status `approved`), mengakibatkan mapel terhapus dari profil guru.
- **Perbaikan:** Di `SettingController::cancelSubjectRequest()`, sistem memeriksa status pivot: hanya pengajuan dengan status `pending` yang dapat dibatalkan. Pengajuan dengan status `approved` langsung ditolak dengan pesan error.

### 3.8 Perbaikan Tumpang Tindih Tombol Header / HUD Game (Host Controls & In-Game Badges)
- **Masalah:** Pada tampilan game saat guru berperan sebagai Host (misalnya di Labirin, Taman Bermain, dan 5 game kelompok), toolbar kontrol guru `host-game-controls` (`👑 Host / Guru`, `🏆 Papan Peringkat`, `🏛️ Ke Lobi`) dirender melayang di koordinat yang sama persis (`top: 14px; right: 14px;`) dengan HUD in-game bawaan. Akibatnya, tombol-tombol saling bertumpuk (teks `👑 Host / Guru` menimpa chip skor `👑 HOST`, tombol Papan Peringkat menimpa tombol utilitas/timer/peta).
- **Perbaikan:**
  - **Labirin Kuis (`labirin.blade.php`):** Di mode Host, chip skor siswa dan tombol petunjuk/keluar yang redundan disembunyikan. Kontrol utilitas penting (`⏱ Timer`, `🔊 Audio`, `⛶ Fullscreen`) dipindahkan secara dinamis dan diintegrasikan ke dalam satu flex bar tunggal bersama Host Controls (`hostGameHudBar`), menghilangkan tombol hantu dan tumpang tindih 100%.
  - **5 Game Kelompok (`arena`, `estafet`, `rebut`, `kata`, `labirin`):** Menambahkan aturan CSS responsif `body.has-host-hud .h-tr { top: 60px !important; }` sehingga toolbar permainan otomatis bergeser turun di bawah Host HUD Bar secara rapi.
  - **Tarik Tambang (`tarik-tambang.blade.php`):** Mengatur posisi `.hud-top` di `top: 62px` ketika mode Host aktif agar tidak terhalang oleh Host HUD Bar.
  - **Balap Perahu & Taman Bermain:** Menyelaraskan margin kanan (`mr-[370px]` / `padding-right: 370px`) dan menghapus tombol navigasi keluar yang redundan agar seluruh kontrol in-game dan Host Controls berjejer horizontal tanpa tumpukan.

---

## 4. Rincian File yang Dimodifikasi & Dibuat

| Berkas / Direktori | Jenis | Ringkasan Perubahan |
| :--- | :--- | :--- |
| `database/migrations/2026_11_02_135757_add_answers_to_session_participants_table.php` | Baru | Migrasi kolom `answers` JSON untuk riwayat jawaban & anti-dobel submit. |
| `app/Models/SessionParticipant.php` | Modifikasi | Menambahkan `answers` ke `$fillable` dan `$casts => 'array'`. |
| `app/Events/QuizControlEvent.php` | Baru | Event broadcasting kontrol kuis host pada channel `game.{roomCode}` dan `mv.{roomCode}`. |
| `app/Http/Controllers/StudentGameController.php` | Modifikasi | Sanitasi soal siswa, penilaian server-side, anti-dobel submit, pencegahan bypass lock `/play`, implementasi `saveKelompokHasil`, dan pencegahan impersonasi nama. |
| `app/Http/Controllers/SessionController.php` | Modifikasi | Otorisasi host sesi (`authorizeSessionHost`), penghapusan mock session pada lobi, dan endpoint kontrol kuis `POST /session/{room_code}/quiz-control`. |
| `app/Http/Controllers/ReportController.php` | Modifikasi | Otorisasi kepemilikan sesi pada ekspor & index laporan, serta normalisasi skala nilai KKM 75 (skala 0–100). |
| `app/Http/Controllers/QuizController.php` | Modifikasi | Menghapus auto-purge data arsip pada `index()` dan menandai fallback generator AI secara transparan. |
| `app/Http/Controllers/SettingController.php` | Modifikasi | Memvalidasi pembatalan pengajuan mapel hanya untuk status `pending`. |
| `app/Http/Middleware/ResolveParticipantUser.php` | Modifikasi | Mengabaikan header `X-Participant-ID` & parameter query, hanya mengizinkan session server. |
| `routes/channels.php` | Modifikasi | Otorisasi ketat presence channel berdasarkan kepemilikan guru dan kecocokan ID sesi peserta. |
| `routes/web.php` | Modifikasi | Pendaftaran route `/session/{room_code}/quiz-control` dan alias rute sinkronisasi game engine. |
| `resources/views/sessions/lobby.blade.php` | Modifikasi | Sanitasi seluruh nama murid dan data DOM menggunakan `escapeHtml()` untuk menutup XSS. |
| `resources/views/reports/index.blade.php` | Modifikasi | Tampilan persentase nilai 0–100 berdampingan dengan poin XP dan evaluasi KKM 75. |
| `resources/views/room/kuis-individu.blade.php` | Modifikasi | Refactor kontrol kuis via endpoint server dan pendengar event `.QuizControlEvent`. |
| `resources/views/room/kuis-kelompok.blade.php` | Modifikasi | Refactor kontrol kuis host via server broadcasting. |
| `resources/views/game/playground/engine.blade.php` | Modifikasi | Perbaikan endpoint API 404 ke endpoint `/game/...`. |
| `resources/views/game/kelompok/*.blade.php` | Modifikasi | Menonaktifkan bot otomatis secara default pada sesi riil (`arena`, `estafet`, `rebut`, `kata`, `labirin`). |
| `resources/views/game/rpg-sekolah.blade.php` | Modifikasi | Integrasi penilaian skor server-side dan penyesuaian evaluasi pos soal. |
| `resources/views/game/kelompok/balap-perahu.blade.php` | Modifikasi | Pengiriman parameter `option_index` ke backend untuk evaluasi server. |
| `tests/Feature/SecurityAndScoringTest.php` | Baru | Tes otomatis 10 skenario pengujian celah keamanan dan logika. |

---

## 5. Verifikasi Tes Otomatis (PHPUnit & Quality Assurance)

### 5.1 Pengujian Tes Keamanan Baru (`SecurityAndScoringTest`)
Pengujian mencakup 10 skenario:
1. `test_server_side_scoring_and_cannot_spoof_is_correct`: Memverifikasi server menghitung skor secara mandiri dan menolak spoofing `is_correct: true`.
2. `test_anti_double_submit_prevents_answering_same_task_twice`: Memverifikasi jawaban kedua pada soal yang sama ditolak dan bernilai 0 poin.
3. `test_answer_keys_are_hidden_from_student_view`: Memverifikasi kunci jawaban dan pembahasan tidak bocor di view murid.
4. `test_host_quiz_control_authorization_and_broadcasting`: Memverifikasi hanya guru pembuat sesi yang dapat mengirim kontrol kuis dan menolak siswa/guru lain.
5. `test_student_cannot_impersonate_by_spoofing_participant_id_header`: Memverifikasi header palsu `X-Participant-ID` diabaikan oleh sistem.
6. `test_room_name_impersonation_protection`: Memverifikasi penolakan (HTTP 422) jika ada pendaftar baru dengan nama yang sama di ruangan yang sama.
7. `test_session_lobby_ownership_protection`: Memverifikasi guru lain dilarang mengakses lobi dan data sesi guru pemilik (HTTP 403).
8. `test_report_export_data_isolation`: Memverifikasi ekspor nilai guru hanya berisi data murid dari sesi miliknya sendiri.
9. `test_kkm_scaling_logic`: Memverifikasi normalisasi skala nilai 0–100 dan kalkulasi ketuntasan KKM 75.
10. `test_cannot_cancel_approved_subject_request`: Memverifikasi mapel yang telah disetujui tidak dapat dibatalkan.

### 3.9 Redesain Game Balap Perahu Beregu (Penghilangan Spasi & Sinkronisasi Jalur Etape Soal)
- **Penghilangan Mekanik Spasi / Manual Dayung**:
  - Dihapus tombol `#manualRowBtn`, rhythm bar `#rhythmCursor`, listener `window.addEventListener('keydown', e => { if (e.code === 'Space') ... })`, dan fungsi `triggerManualRhythmRow()`.
  - Mencegah siswa hanya melakukan *button mashing* tanpa membaca soal kuis.
- **Panjang Lintasan Dinamis Sesuai Jumlah Soal**:
  - Rumus: `TOTAL_QUESTIONS = Math.max(1, RACE_QUESTIONS.length);`
  - `METERS_PER_QUESTION = 100;`
  - `TRACK_LENGTH_METERS = TOTAL_QUESTIONS * METERS_PER_QUESTION;`
  - `FINISH_X = START_X + TRACK_LENGTH_METERS * PIXELS_PER_METER;`
  - Checkpoint pelampung di canvas dan minimap terpetakan otomatis: `START`, `POS #1`, `POS #2`, ..., `🏁 FINISH!`.
- **Fisika Perahu Berbasis Progres Soal (Etape)**:
  - Perahu tidak lagi meluncur bebas secara otomatis tanpa menjawab kuis. Perahu mengapung santai (*bobbing*) saat membaca soal.
  - **Jawaban Benar**: Memicu akselerasi naga turbo (`boostVelocity = 9.5`), semburan api naga, efek kombo bertingkat, dan melesat menembus pos soal berikutnya (+100m).
  - **Jawaban Salah**: Perahu tetap meluncur stabil ke checkpoint pos berikutnya dengan dayung normal (0 poin kombo), sehingga siswa tidak mandek di tengah dan dapat melanjutkan soal berikutnya.
  - **Selesai Soal = Finish**: Saat soal terakhir selesai dijawab, perahu meluncur menembus garis finish (`TRACK_LENGTH_METERS`), kembang api menyala, fanfare perayaan berbunyi, dan modal evaluasi hasil belajar siswa langsung ditampilkan.
- **UI Konsol Kuis Baru**:
  - Menggantikan tombol Spasi dengan **Badge Etape & Progress Bar Dinamis**: Menampilkan `🏁 Etape: Pos X / N` dan persentase progres menuju garis finish.

### 3.10 Integrasi Game Baru: Ular Tangga Kuis 2D (Tangga, Kotak Task & Gerbang Finish)
- **Implementasi Engine & Aset**:
  - Diimpor dari paket zip ke `public/assets/ular_tangga/` (tileset ubin 64x64, sprite tangga, dadu 6 sisi, pion berwarna, kepala dan badan ular).
  - Dibuatkan blade view `resources/views/game/ular-tangga.blade.php`, rute controller dispatcher di `StudentGameController.php` (`play()` dan `preview('ular_tangga')`), serta kartu format di `games/index.blade.php` dan modal pembuat sesi `create-session.blade.php`.
- **Pengurangan Tangga & Distribusi Kotak Task**:
  - Jumlah tangga dikurangi menjadi 2–3 tangga strategis (`8 ➔ 30`, `28 ➔ 65`, `58 ➔ 77`) agar pemain tidak melompati terlalu banyak ubin.
  - Sisa soal dialokasikan ke **Kotak Task Soal ⭐** (`numTasks = TOTAL_QUESTIONS - numLadders`), sehingga total titik soal di papan = persis `TOTAL_QUESTIONS`.
  - Berhenti di dasar tangga memunculkan soal tangga: Jawab benar = pion naik tangga (+100 Poin), salah = tetap di bawah.
  - Berhenti di ubin task memunculkan soal task (+100 Poin).
- **Mekanik Garis Finish (Ujian Gerbang Finish Kotak 100)**:
  - Mencegah ada soal yang terlewatkan (*"pokoknya jangan sampai ada soal yang tidak terjawab atau tidak dimunculkan"*):
  - Saat pion mencapai kotak 100, sistem mengecek apakah masih ada soal yang belum terjawab akibat lemparan dadu melompat.
  - Jika ada soal sisa, modal **Gerbang Finish** otomatis muncul dan menyajikan soal-soal yang terlewati satu per satu hingga 100% soal tuntas dikerjakan.
  - Setelah semua soal terjawab, gerbang terbuka, konfeti kemenangan meledak, skor dicatat ke server (`/submit-task`), dan modal evaluasi hasil belajar siswa (`showStudentEvaluationModal`) ditampilkan.

### 5.2 Hasil Eksekusi Keseluruhan Suite
```bash
$ php artisan test --compact
PASS  Tests\Feature\AdminAndSessionRulesTest (12 tests)
PASS  Tests\Feature\ExampleTest (1 test)
PASS  Tests\Feature\HostGameFeaturesTest (8 tests)
PASS  Tests\Feature\ProfileAndReportFlowTest (8 tests)
PASS  Tests\Feature\QuizImageAndFormTest (9 tests)
PASS  Tests\Feature\SecurityAndScoringTest (10 tests)
PASS  Tests\Feature\SecurityHardeningTest (6 tests)
PASS  Tests\Feature\SubjectAssignmentRulesTest (9 tests)
PASS  Tests\Feature\SubRoomFeaturesTest (8 tests)
PASS  Tests\Feature\UiViewsTest (15 tests)

Tests:    86 passed (555 assertions)
Duration: 5.63s
```

### 5.3 Standarisasi Gaya Kode (Laravel Pint)
```bash
$ vendor/bin/pint --format agent
{"tool":"pint","result":"passed"}
```

### 5.4 Kompilasi Aset Frontend (Vite)
```bash
$ npm run build
✓ built in 816ms
```
Semua file aset CSS (`app-BVxQ-8Pb.css`) dan JavaScript (`app-DcJb7MDW.js`) berhasil terkompilasi tanpa error manifest.

