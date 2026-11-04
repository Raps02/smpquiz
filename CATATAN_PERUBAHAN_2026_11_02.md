# 📋 Catatan Perubahan & Pembaruan Sistem (2 November 2026)
**Proyek:** QuizMaster SMP (SMP Islam Parung)  
**Arsitektur:** Laravel 11 / PHP 8.3 + Pure Native Web (Blade, Vanilla JS, HTML5 Canvas 2D, Web Audio API, Reverb WebSockets)

---

## 1. 🏟️ Fitur Sub-Room / Pembagian Arena (Solusi 30 Siswa per Kelas)
- **Problem**: 30 siswa bertanding dalam 1 arena permainan terasa terlalu padat, semrawut, dan mengurangi keterbacaan visual di layar proyektor maupun HP.
- **Solusi**: Sistem **Sub-Room / Multi-Arena** (pilihan 1, 2, 3, atau 4 arena paralel).
- **Rincian Perubahan**:
  - **Migrasi Database**:
    - `database/migrations/2026_11_02_122326_add_sub_room_and_timing_to_session_participants_table.php`: Menambahkan kolom `arena_id` dan pelacakan durasi per soal.
    - `database/migrations/2026_11_02_135757_add_answers_to_session_participants_table.php`: Menyimpan riwayat jawaban tiap peserta secara rinci.
  - **Modal Pembuatan Sesi**:
    - `resources/views/partials/modals/create-session.blade.php`: Pilihan radio dinamis untuk 1, 2, 3, atau 4 arena dengan rekomendasi otomatis (misal: 3 arena untuk kelas 30 siswa = ~10 siswa/arena).
  - **Mekanisme Peringkat & Juara**:
    - Peringkat ditentukan melalui **Grand Battle Final** antar pemuncak arena atau agregat leaderboard gabungan seluruh sub-room.

---

## 2. 🧹 Pembersihan Total Modul Game Unity WebGL
- **Permintaan**: Menghapus seluruh file dan modul game Unity WebGL dari repositori.
- **Rincian Perubahan**:
  - Menghapus folder dan file kompilasi WebGL di `public/gameunity/` (`.data`, `.wasm`, `.framework.js`, `.loader.js`, `index.html`, serta template styles).
  - Menghapus view modul Among Us WebGL di `resources/views/game/among-us/`.
  - Aplikasi sekarang **100% Native Web** (HTML5 Canvas 2D, CSS3, Blade, Vanilla JS, dan Web Audio API) tanpa dependensi eksternal runtime Unity yang berat.

---

## 3. 🎯 Standarisasi 10 Soal Penuh & Aturan "Lolosin Tanpa Nilai"
- **Permintaan**: 
  1. Jika kuis memuat 10 soal, ingame wajib menampilkan seluruh 10 soal tanpa pemotongan.
  2. Jika siswa menjawab salah atau waktu habis (timeout), pemain harus diloloskan ke soal berikutnya dengan 0 poin tanpa membuat game macet/stuck.
- **Rincian Perubahan**:
  - Menghapus batasan pemotongan array soal (`slice`) di semua controller dan game view.
  - Menyiapkan fallback 10 bank soal kurikulum SMP terpadu (IPA Fisika/Biologi, Matematika, IPS Sejarah/Geografi, PPKn, Bahasa Indonesia/Inggris) di `app/Http/Controllers/StudentGameController.php`.
  - Mengubah logika validasi jawaban pada semua game:
    - Jawaban benar: Skor bertambah (+100 XP), efek visual/audio perayaan.
    - Jawaban salah / timeout: Diberikan **0 poin** (`points: 0`), muncul notifikasi edukatif, dan pemain langsung diloloskan ke soal berikutnya tanpa freeze atau game over mendadak.

---

## 4. 🪢 Penghapusan Analog Virtual pada Game Tarik Tambang
- **Permintaan**: Menghapus joystick analog virtual dari game Tarik Tambang.
- **Rincian Perubahan**:
  - File: `resources/views/game/kelompok/tarik-tambang.blade.php`
  - Menghapus elemen DOM `#touchJoystickContainer`, knob joystick, CSS styling terkait, dan handler pointer touch event.
  - Mengganti referensi analog pada bank soal cadangan dengan materi IPA kurikulum SMP.

---

## 5. 🤝 Sistem Estafet Giliran Bergantian (Turn-Based Relay) Game Kelompok
- **Permintaan**: Hanya 1 perwakilan kelompok yang menjawab per nomor soal. Anggota tim lainnya berada di mode penonton (Spectator) dan giliran berganti secara berurutan setiap soal.
- **Rincian Perubahan**:
  - Diimplementasikan pada 4 game kelompok:
    1. `resources/views/game/kelompok/tarik-tambang.blade.php`
    2. `resources/views/room/kuis-kelompok.blade.php`
    3. `resources/views/game/kelompok/balap-perahu.blade.php`
    4. `resources/views/game/kelompok/benteng-kuis.blade.php`
  - **Mekanisme**:
    - **Pemain Aktif**: Memegang status perwakilan (Tongkat Estafet), tombol pilihan jawaban aktif dan dapat diklik.
    - **Penonton (Spectator)**: Tombol jawaban terkunci dengan overlay informasi live *"Rekanmu [Nama] sedang memegang tongkat estafet"*.
    - **Panel Sorakan Interaktif**: Tersedia tombol sorakan live (`🛡️ Bertahan!`, `⚔️ Serbu!`, `🔥 Semangat!`, `⚡ Gaspol!`) yang memunculkan animasi emote mengambang secara instan di layar seluruh anggota regu via Laravel Reverb Presence Channel.
    - Setelah perwakilan menjawab, tongkat estafet otomatis bergeser ke anggota regu berikutnya untuk soal berikutnya.

---

## 6. 🎮 Pembuatan & Perombakan Visual 4 Game 2D Native Web Menggunakan Aset Asli
Seluruh game kini dirender murni menggunakan aset grafis pixel-art 2D asli dari folder `public/asset-labirin-kuis/`, `public/asset-taman-kuis/`, dan `public/asset-kelompok-games/` dengan rendering tajam (`imageSmoothingEnabled = false`):

| Nama Game | File View | Aset 2D Asli yang Diintegrasikan | Visual & Gameplay |
| :--- | :--- | :--- | :--- |
| **Balap Lari 2D (Speed Runner)** | `resources/views/game/balap-lari.blade.php` | Karakter `olahraga_putra.png` + `bayangan.png`, lintasan tartan `lurus_horizontal.png` & `garis_finish.png`, ubin `rumput_1.png`, props `pohon_besar.png`, `pohon_cemara.png`, `bangku_horizontal.png`, rintangan `pagar_horizontal.png`, pos kuis `pos_active.png` & `pos_done.png`. | Karakter berseragam olahraga berlari dengan animasi spritesheet 4 frame, bayangan tanah dinamis saat melompat melewati gawang, 10 pos kuis dengan podium pos kuis asli, serta efek jejak nitro sprint +100 XP. |
| **Lantai Runtuh Royale** | `resources/views/game/lantai-runtuh.blade.php` | Karakter `siswa_putra_1.png` (4 arah: row 0 down, row 1 left, row 2 right, row 3 up) + bot siswa `siswa_putri_1.png`, ubin kastil `lantai_1.png` & `lantai_2.png`, papan kayu `papan_a.png` s.d `papan_d.png`, pressure pad `tombol_injak_nyala.png` & `mati.png`, obor `lentera_1.png`. | Arena 4 kuadran kastil bertekstur ubin asli dengan papan petunjuk kayu otentik. Pemain dan bot teman sekelas bergerak bebas, ubin yang salah jatuh ke jurang dengan animasi gravitasi runtuh. |
| **Lompat Cerdas Tower** | `resources/views/game/tower-jump.blade.php` | Karakter `siswa_putra_2.png` + `bayangan.png`, dinding menara `pagar_15.png`, platform batu `lantai_1.png` + rel kayu `pagar_horizontal.png`, target `peti_tutup.png` & `peti_buka.png`, bintang mengambang `bintang_1.png`, sepatu roket `sepatu.png`. | Platformer menara dengan dinding bata kastil dan obor lentera. Platform memiliki tekstur batu realistis dengan peti harta karun emas berisi soal kuis, meluncur roket pegas super saat benar. |
| **Benteng Kuis Kelompok** | `resources/views/game/kelompok/benteng-kuis.blade.php` | Markas asli `markas_merah.png` & `markas_biru.png`, bendera `bendera_merah_1.png` & `bendera_biru_1.png`, baton `tongkat_estafet.png`, prajurit `olahraga_putra.png` (merah) & `olahraga_putri.png` (biru), jalan `paving_batu.png`, rumput `rumput_1.png`, pos `pos_active.png` & `pos_done.png`. | Medan perang perbatasan markas dengan prajurit animasi yang berjaga di depan benteng. Tongkat estafet mengambang di atas responder aktif, garis bendera pertempuran bergerak sesuai kemajuan tim. |

---

## 7. 🖼️ Pembuatan Gambar Gameplay Screenshot & Integrasi Card Game
- **Pembuatan File Gambar Gameplay Screenshot Nyata (PNG 640x360)**:
  Telah dibuat dan disimpan ke `public/images/games/` menggunakan komposit pixel-art aset nyata dari ingame:
  1. `balap_lari.png`: Lintasan lari tartan merah, pepohonan sekolah, rintangan gawang pagar kayu, pos kuis gate 1, serta pelari berseragam olahraga dengan bayangan dan efek nitro sprint.
  2. `lantai_runtuh.png`: Arena 4 kuadran kastil batu, plang penunjuk kayu A, B, C, D, pressure pads menyala, zona ubin runtuh, dan karakter siswa SMP.
  3. `tower_jump.png`: Dinding menara bata kastil, platform batu melayang, peti kuis emas, bintang berkilau, dan efek booster pegas roket.
  4. `benteng_kuis.png`: Arena pertempuran Markas Merah vs Markas Biru, jalan setapak batu, 10 pos kuis benteng, bendera garis depan dinamis, dan prajurit pembawa tongkat estafet.
  5. `balap_perahu.png`: 4 lintasan air sungai/danau, perahu naga dengan semburan api nitro, dan 4 awak pendayung tim.
- **Pembaruan Modal Pemilihan Game (`resources/views/partials/modals/create-session.blade.php`)**:
  Seluruh kartu game baru (`balap_lari`, `lantai_runtuh`, `tower_jump`, `balap_perahu`, `benteng_kuis`) kini menampilkan gambar preview asli dengan efek hover zoom 105%.
- **Pembaruan Katalog Game Guru (`resources/views/games/index.blade.php`)**:
  Mengganti visual box gradien pada Card 11 s.d. Card 15 menjadi foto preview gameplay berkualitas tinggi dengan rasio presisi, badge fitur, tombol **Coba Demo**, dan tombol **Buat Sesi**.

---

## 8. 🔌 Integrasi Controller & Routing Sesi Permainan
- **`app/Http/Controllers/StudentGameController.php`**:
  - Penambahan route handler `play()` untuk `balap_lari`, `lantai_runtuh`, `tower_jump`, dan `benteng_kuis`.
  - Penambahan case demo pada `preview()`:
    - `/game/preview/balap_lari`
    - `/game/preview/lantai_runtuh`
    - `/game/preview/tower_jump`
    - `/game/preview/benteng_kuis`
- **`resources/views/partials/modals/create-session.blade.php`**:
  - Penambahan kartu pilihan untuk 3 game individu baru dan 1 game kelompok baru.
  - Pembaruan array JavaScript `KELOMPOK_KEYS` dan `INDIVIDU_KEYS` agar sinkron dengan radio mode kelas.

---

## 10. 🛠️ Perbaikan Bug Game Tower Jump & Balancing Balap Lari (Speed Runner)
1. **Solusi Anti-Kelewat Soal Tower Jump ([`tower-jump.blade.php`](file:///home/raps02/Projek%20Web/smpquiz/resources/views/game/tower-jump.blade.php))**:
   - **Akar Masalah**: Sebelumnya, peti kuis hanya diletakkan di platform acak selebar 32px. Jika siswa melompat melewati platform tersebut tanpa mendarat di atasnya, peti tertinggal di bawah dan tidak ada peti berikutnya yang muncul, sehingga siswa bisa memanjat hingga ketinggian 1087m dengan progres kuis terhenti di 1/10.
   - **Solusi Tuntas**:
     - **Gerbang Milestone Ketinggian (Garis Emas Penyeberang Menara)**: Dibuat garis laser gerbang emas `✨ GERBANG SOAL #X / 10 ✨` yang membentang di seluruh lebar koridor menara pada ketinggian soal.
     - **Multi-Trigger Anti-Bypass**: Kuis otomatis terbuka jika: (1) Menyentuh sprite peti kuis, (2) Mendarat di Altar Emas 200px, ATAU (3) Pemain melintasi/mencapai garis ketinggian gerbang (`p.y <= activeChest.y + 16`). Siswa secara fisik **tidak mungkin melewati soal ke atas** tanpa menjawab kuis!
     - **Pijakan Aman Setelah Menjawab**: Begitu kuis selesai dijawab (benar/salah), langsung dibuat platform pijakan darurat 240px tepat di bawah kaki karakter agar siswa tidak jatuh mendadak ke ruang kosong.
     - **Puncak Menara Juara**: Setelah seluruh 10 soal terjawab, platform finish emas raksasa (`🏆 PUNCAK MENARA JUARA! 🏆`) dimunculkan 360px di atas pemain.

2. **Balancing & Dynamic Mechanics Tower Jump**:
   - **Tuning Kesulitan (Sweet Spot Gameplay)**:
     - Mengubah sebaran platform dari floor padat menjadi **Winding Staircase Path** (jalur pijakan zig-zag berkesinambungan 105px - 130px dengan gap 85-107px).
     - Mengharuskan pemain aktif mengarahkan tombol `[A]`/`[D]` atau touch kiri/kanan, tidak lagi otomatis memantul tanpa kontrol.
     - Menambahkan **Moving Platforms** (platform bergerak horizontal meluncur halus dengan aksen cyan) setiap 4 tingkatan untuk variasi tantangan arcade.
     - Jaring penyelamat tetap aktif di dasar kamera dengan pantulan aman jika pemain meleset dari pijakan.

3. **Balancing & Rintangan Balap Lari ([`balap-lari.blade.php`](file:///home/raps02/Projek%20Web/smpquiz/resources/views/game/balap-lari.blade.php))**:
   - **Masalah Teratasi**: Lari karakter terlalu cepat (110 m/s, mencapai pos dalam 0.8 detik) sehingga rintangan gawang terlewat begitu saja dan pemain merasa hanya mengerjakan soal kuis.
   - **Solusi**:
     - **Kecepatan Seimbang (15 m/s)**: Tiap segmen 100 meter antar pos kuis kini ditempuh dalam waktu yang pas (~6.2 detik).
     - **Rintangan Gawang Wajib di Setiap Segmen**: Ditempatkan 2 rintangan gawang di setiap segmen 100m (di +35m dan +70m). Total 20 gawang di sepanjang 1.000m.
     - **Mekanik Lompat & Deteksi Presisi**:
       - Jika pemain melompat (Space / W / Up / Tap) melewati gawang: sfx lompat mulus, skor +10 XP bonus, dan teks melayang `+10 XP LOMPATAN MULUS!`.
       - Jika pemain menabrak gawang: gawang tumbang miring, sfx tersandung, kecepatan berkurang 45% selama 0.9 detik, dan teks melayang `TERSANDUNG! ⚠️`.
     - **Nitro Sprint Terukur**: Menjawab benar memicu Nitro Sprint selama 3 detik (22.5 m/s) dengan jejak api dan teks `🔥 NITRO SPRINT AKTIF!`.

---

## 12. 🎓 Perombakan Total Preview Jawaban: Anti-Bocoran Mid-Game & Pembahasan Lengkap di Akhir Game
- **Latar Belakang & Permintaan**: Mengubah alur preview jawaban pada seluruh game. Sebelumnya ketika siswa menjawab soal, kunci jawaban langsung terbuka di layar sehingga rawan dicontek oleh teman sekelas. Sekarang, kunci dan pembahasan disembunyikan saat bermain dan dipindahkan secara komprehensif ke akhir permainan saat game selesai.
- **Rincian Perubahan Sistem**:
  1. **Saat Gameplay Berlangsung (Mid-Game)**:
     - Tombol opsi jawaban yang dipilih siswa disorot secara personal tanpa membocorkan kunci jika salah.
     - Pilihan benar **tidak disorot hijau** jika jawaban siswa keliru.
     - Kotak feedback menampilkan pesan netral: *"✓ Jawaban Tersimpan (+100 XP / +0 XP). Kunci & pembahasan lengkap dapat dilihat di akhir permainan."*
  2. **Di Akhir Permainan (Finish / Victory Modal)**:
     - Disediakan panel scrollable **📖 Pembahasan & Kunci Jawaban Lengkap**.
     - Memuat seluruh riwayat soal: nomor soal, pertanyaan, jawaban yang dipilih siswa, kunci jawaban benar dengan penanda hijau, badge benar/salah, serta penjelasan materi lengkap dari guru.
  3. **Daftar Seluruh Game yang Diperbarui**:
     - **Game Individu**:
       1. **Tower Jump** (`tower-jump.blade.php`)
       2. **Balap Lari 2D** (`balap-lari.blade.php`)
       3. **Lantai Runtuh** (`lantai-runtuh.blade.php`)
       4. **Labirin Kuis** (`labirin.blade.php`)
       5. **Petualangan Sekolah RPG 2D** (`rpg-sekolah.blade.php`)
       6. **Block Blast** (`block-blast.blade.php`)
       7. **Ular Tangga** (`ular-tangga.blade.php`)
       8. **Taman Bermain Sekolah** (`playground/engine.blade.php`)
     - **Game Kelompok**:
       1. **Benteng Kuis** (`kelompok/benteng-kuis.blade.php`)
       2. **Balap Perahu Naga** (`kelompok/balap-perahu.blade.php`)
       3. **Tarik Tambang** (`kelompok/tarik-tambang.blade.php`)
       4. **Estafet Gerbang** (`kelompok/estafet.blade.php`)
       5. **Rebut Pos Bendera** (`kelompok/rebut.blade.php`)
       6. **Susun Kata Kuis** (`kelompok/kata.blade.php`)
       7. **Labirin Beregu** (`kelompok/labirin.blade.php`)
       8. **Zona Arena** (`kelompok/arena.blade.php`)
       9. **Shared Engine Kelompok** (`public/asset-kelompok-games/shared/engine.js`)

---

## 13. 🧪 Hasil Pengujian & Kualitas Kode
- **PHPUnit Feature & Unit Tests**: **164/164 test passed** (1035 assertions), dijalankan ulang 4 November 2026 setelah perubahan pada bagian 14–21.
- **Laravel Pint**: Kode tervalidasi memenuhi standar PSR-12 tanpa ada pelanggaran formatting.
- **Vite Build**: `npm run build` sukses terkompilasi bersih (`app.css` & `app.js`). *(Belum dijalankan ulang untuk bagian 14–21 karena tidak ada perubahan di `resources/js`.)*

---

## 14. 🔄 Perbaikan Fatal: Layar Host & Murid Tidak Sinkron pada Format Kuis (4 November 2026)
- **File terdampak**: `resources/views/room/kuis-individu.blade.php`, `resources/views/room/kuis-kelompok.blade.php`.
- **Gejala**: Layar proyektor guru dan HP murid menampilkan soal yang berbeda, timer yang berbeda, dan kunci jawaban yang salah. Kuis tidak berjalan real-time.

### 14.1 Akar Masalah yang Ditemukan
1. **WebSocket tidak pernah tersambung.** `@vite('resources/js/app.js')` dimuat sebagai `<script type="module">` yang dieksekusi *setelah* script inline. Saat script kuis mengecek `if (window.Echo)`, nilainya masih `undefined`, sehingga channel `game.{room}` tidak pernah di-join dan event `QuizControlEvent` dari host tidak pernah diterima murid.
2. **Setiap layar menjalankan kuisnya sendiri.** Semua browser memanggil `loadQuestion(0)` saat halaman dibuka dan menjalankan timer lokal masing-masing. Murid yang telat join, me-refresh halaman, atau HP-nya sempat sleep langsung berbeda soal dan berbeda timer dengan proyektor.
3. **Tidak ada state soal di server.** Endpoint `quiz-control` hanya meneruskan event tanpa menyimpan nomor soal, sehingga tidak ada cara untuk menyusul state yang tertinggal.
4. **Kunci jawaban di layar murid salah.** Soal untuk murid sudah disanitasi (tanpa kunci), tetapi `revealAnswer()` tetap membaca `q.answer` yang jatuh ke default `0`. Murid selalu melihat *"Jawaban Benar: A"*.
5. **Podium host memakai 25 nama siswa dummy.** Jawaban murid dicocokkan berdasarkan nama ke daftar dummy, dengan fallback ke `students[0]`. Skor dan peringkat di proyektor tidak mencerminkan peserta asli.
6. **Giliran estafet (kuis kelompok) dihitung berbeda di tiap HP.** Perwakilan regu ditentukan dari daftar presence WebSocket lokal, sehingga bisa dua anak sekaligus yang merasa gilirannya atau tidak ada sama sekali.
7. **Server menerima jawaban kapan saja.** `submit-task` tidak memeriksa apakah soal sedang aktif atau waktunya sudah habis, dan waktu menjawab diambil dari klien.

### 14.2 Solusi: State Kuis Dipegang Server (Server-Authoritative)
- **`app/Services/LiveQuizService.php` (baru)**: Menyimpan state kuis live di `game_sessions.settings['live_quiz']`, yaitu `version`, `phase` (`idle` / `question` / `locked` / `revealed` / `finished`), `index`, `duration`, `started_at_ms`, `deadline_ms`, dan `revealed_at_ms`.
  - Aksi host diterapkan secara atomik dengan `lockForUpdate()`.
  - `next_question` untuk soal yang sama bersifat idempoten, jadi klik ganda atau auto-next tidak mereset timer.
  - Durasi soal mengikuti `durasi` dari guru (5–300 detik, default 20).
  - Perwakilan regu (tongkat estafet) ditentukan server: anggota regu diurutkan berdasarkan ID, lalu bergilir sesuai nomor soal.
- **`SessionController::controlQuiz()`**: Kini menyimpan state ke server sebelum menyiarkan `QuizControlEvent` (payload lama tetap disertakan, ditambah `state`) dan mengembalikan state terbaru ke host.
- **Endpoint baru `GET /game/{room_code}/quiz-state`** (`StudentGameController::quizState`) hanya untuk host pemilik sesi atau peserta sah (selain itu 403).
  - **Host** menerima daftar peserta asli beserta status menjawab dan benar/salah.
  - **Murid** menerima status jawabannya sendiri. Benar/salah baru dikirim setelah jawaban dibuka host.
  - **Mode kelompok**: murid juga menerima perwakilan regu dan jawaban regu.
  - **Akhir kuis**: murid menerima pembahasan lengkap (kunci dan penjelasan) dari server.
- **Validasi `submit-task` untuk format kuis**:
  - Jawaban hanya diterima untuk soal yang sedang aktif dan sebelum deadline (toleransi jaringan 1,5 detik). Selain itu ditolak dengan HTTP 409.
  - Di mode kelompok hanya perwakilan regu yang boleh menjawab.
  - Waktu menjawab dihitung server.
  - Setiap jawaban yang diterima menyiarkan event `answer_submitted` agar layar host langsung memperbarui hitungan.
  - Sesi lama yang belum memiliki state live tetap memakai perilaku sebelumnya (kompatibel mundur).

### 14.3 Klien Sinkronisasi Bersama: `public/js/live-quiz-sync.js` (baru)
- Menunggu `window.Echo` siap (maksimal 20 detik) sebelum join channel. Ini menutup akar masalah no. 1.
- **Polling cadangan** ke `quiz-state`: tiap 1,5 detik saat WebSocket mati, tiap 4 detik saat tersambung. Ditambah refresh terjadwal tepat di momen transisi (deadline soal dan akhir jeda pembahasan), serta refresh saat tab aktif kembali atau koneksi pulih.
- **Offset jam server** dihitung dari sampel dengan RTT terkecil. Timer di semua layar dihitung dari `deadline_ms` server, jadi angkanya sama walaupun jam HP murid berbeda.
- **Mode demo `DEMO99`** menjalankan reducer state lokal tanpa request ke server.

### 14.4 Perubahan pada Kedua View Kuis
- **Alur soal**: Halaman tidak lagi memulai kuis sendiri. Semua layar me-render state dari server. Hanya host (atau mode demo) yang menggerakkan alur, yaitu:
  - membuka jawaban saat waktu habis atau semua peserta/regu sudah menjawab;
  - lanjut otomatis 4 detik setelah pembahasan.
  - Tombol **Buka Jawaban**, **Ulangi Soal**, dan **Soal Berikutnya** dikirim ke server.
- **Refresh / telat join**: Murid langsung masuk ke soal dan sisa waktu yang sama dengan proyektor. Jawaban yang sudah terkirim tetap terkunci setelah refresh.
- **Layar host (Kuis Individu)**:
  - Podium Top 5 dan Hall of Fame memakai peserta asli dari server. Nama di-escape untuk mencegah XSS.
  - Poin soal aktif baru ditambahkan setelah jawaban dibuka, supaya proyektor tidak membocorkan siapa yang benar.
  - Badge menampilkan `X / N Murid`.
- **Layar host (Kuis Kelompok)**:
  - Skor regu adalah jumlah skor anggota (data server).
  - Lampu "TERKUNCI" mengikuti jawaban perwakilan.
  - Regu tanpa anggota diabaikan saat menghitung "semua regu sudah menjawab".
- **Layar murid**:
  - Saat jawaban dibuka, murid hanya melihat hasil pribadi/regu (✅ benar / ❌ belum tepat / ⏰ tidak menjawab), tidak lagi melihat kunci yang salah.
  - Kunci dan pembahasan lengkap muncul di modal evaluasi akhir (konsisten dengan bagian 12).
  - Di mode kelompok, banner giliran dan nama perwakilan sama di semua HP anggota regu. Penonton melihat jawaban perwakilan yang terkunci.
- **Catatan perilaku**: **Ulangi Soal** hanya me-restart timer soal aktif. Murid yang sudah menjawab tetap terkunci (proteksi anti-dobel-submit).

### 14.5 Pengujian
- **`tests/Feature/LiveQuizSyncTest.php` (baru, 8 skenario)**:
  - host dan murid melihat soal dan deadline yang sama;
  - state murid tidak membocorkan kunci;
  - akses `quiz-state` tanpa hak ditolak;
  - `next_question` ganda tidak mereset timer;
  - jawaban di luar soal aktif atau setelah deadline ditolak;
  - benar/salah tersembunyi sampai jawaban dibuka, dan pembahasan diberikan di akhir;
  - host melihat peserta asli;
  - giliran perwakilan kelompok ditentukan dan dirotasi oleh server;
  - kompatibilitas mundur `submit-task`.
- **Uji end-to-end (harness Node)**: Script halaman host dan murid yang dirender server dijalankan terhadap server Laravel sungguhan dengan broadcast dimatikan (polling saja).
  - Host dan 2 murid (satu join terlambat) tetap di soal yang sama dengan timer dari deadline server. Penilaian, peringkat, dan pembahasan akhir sesuai.
  - Jeda perpindahan soal tanpa WebSocket kurang dari ~1 detik. Dengan Reverb aktif, perpindahan instan.
  - Mode kelompok: giliran bergilir dengan benar dan kedua anggota menerima rekap regu yang sama.
  - Mode demo `DEMO99` berjalan tanpa request ke server.
- **Belum diuji**: browser sungguhan dan koneksi Reverb produksi (tidak tersedia di lingkungan pengujian).

---

## 15. 🔔 Perbaikan Notifikasi "Tandai Dibaca" & Logout Lambat di Header Dashboard (4 November 2026)
- **File terdampak**: `resources/views/partials/header.blade.php`, `resources/views/partials/sidebar.blade.php`, `resources/views/layouts/dashboard.blade.php`, `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/NotificationController.php`.

### 15.1 Tombol "Tandai Dibaca" & Klik Notifikasi Tidak Berfungsi
- **Akar masalah**: Script notifikasi di `layouts/dashboard.blade.php` memakai variabel `csrfToken` yang tidak pernah didefinisikan. Variabel dengan nama itu hanya ada di dalam module `resources/js/echo.js`, jadi tidak terlihat dari script layout. Setiap klik **Tandai Dibaca** atau klik item notifikasi berhenti dengan `ReferenceError` sebelum request dikirim. Akibatnya tidak ada yang berubah, dan klik item notifikasi juga tidak membuka tautannya.
- **Masalah tambahan**:
  - Respons gagal (419 sesi kedaluwarsa / 500) tetap dianggap sukses, karena kode tidak memeriksa `res.ok`.
  - Badge realtime menghitung dari teks badge (`"9+"` → salah hitung) dan memberi label `"Baru"` tanpa angka.
- **Perbaikan**:
  - `csrfToken` didefinisikan dari `<meta name="csrf-token">`.
  - Helper `postNotifRequest()` baru memeriksa status HTTP. Saat gagal, UI tidak berubah dan muncul toast error (pesan khusus untuk 419: *"Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi."*).
  - Fungsi `renderUnreadCount()` menyatukan pembaruan badge lonceng, label `X Baru` / `Semua Dibaca`, tombol **Tandai Dibaca**, dan info *"Semua notifikasi telah dibaca"*.
  - Jumlah asli belum dibaca disimpan di atribut `data-count` badge, sehingga notifikasi realtime menambah hitungan dengan benar walaupun lebih dari 9.
  - Proteksi klik ganda: tombol menampilkan *"Memproses..."* selama request berjalan, dan item notifikasi tidak mengirim request ganda.
  - `NotificationController::markAllRead()` kini memakai satu query `UPDATE`, tidak lagi memuat semua notifikasi ke memori.

### 15.2 Logout Tidak Merespons / Lama
- **Akar masalah**: Respons logout mengirim header `Clear-Site-Data: "cache"`. Browser berbasis Chromium (Chrome, Edge, Brave) membersihkan seluruh cache origin sebelum navigasi selesai, sehingga logout bisa tertahan beberapa detik hingga puluhan detik. Tombol logout juga tidak memberi umpan balik, jadi pengguna cenderung mengklik berulang dan memicu request bertumpuk.
- **Perbaikan**:
  - Header `Clear-Site-Data` dihapus dari `AuthController::logout()`. Halaman terproteksi tetap tidak bisa dibuka lagi lewat tombol Back karena header `Cache-Control: no-store` tetap dikirim, sesi di-invalidate, dan remember token dihapus.
  - Form logout di header dan sidebar diberi atribut `data-logout-form`. Saat diklik, tombol langsung menampilkan *"Keluar..."*, terkunci dari klik ulang, dan kursor berubah menjadi *progress*.
- **Belum ditangani**: Jika halaman dashboard dibiarkan terbuka sangat lama sampai sesi/CSRF kedaluwarsa, logout masih bisa berakhir di halaman 419. Rencana awal mengecualikan rute `logout` dari verifikasi CSRF dibatalkan karena melemahkan proteksi keamanan. Perlu keputusan terpisah bila ingin ditangani, misalnya mengalihkan error 419 khusus rute logout ke halaman login.

### 15.3 Pengujian
- **`tests/Feature/HeaderNotificationAndLogoutTest.php` (baru, 4 skenario)**:
  - dashboard mendefinisikan `csrfToken`, `data-count`, dan `data-logout-form`;
  - **Tandai Dibaca** hanya menandai notifikasi milik pengguna sendiri;
  - tandai satu notifikasi mengembalikan sisa jumlah belum dibaca, dan notifikasi milik orang lain ditolak (404, anti-IDOR);
  - logout mengarahkan ke login tanpa header `Clear-Site-Data` dan tetap mengirim `no-store`.
- Script layout dashboard lolos pemeriksaan sintaks `node --check`.
- **Belum diuji**: interaksi klik di browser sungguhan.

---

## 16. 🔒 Lobi Terkunci Otomatis Setelah Kuis Dimulai (4 November 2026)
- **Permintaan**: Setelah guru memulai kuis, pengaturan lobi tidak boleh diubah lagi dan ruangan otomatis terkunci, sehingga tidak ada murid baru yang bisa masuk.
- **File terdampak**: `app/Http/Controllers/SessionController.php`, `app/Http/Controllers/StudentGameController.php`, `resources/views/sessions/lobby.blade.php`.

### 16.1 Perilaku Baru
- **Kunci otomatis**: Tombol **Mulai Kuis Sekarang** (`SessionController::start()`) kini mengubah status sesi menjadi `playing` sekaligus `is_locked = true`.
- **Pengaturan lobi dikunci di server** (helper baru `ensureLobbyEditable()`, respons HTTP **423** dengan `locked_by_game: true`) untuk:
  - buka/tutup kunci ruangan (`toggle-lock`), sehingga ruangan tidak bisa dibuka kembali selama kuis berjalan;
  - bagi kelompok acak, buka pilihan kelompok, pindah anggota kelompok, reset kelompok;
  - atur/seimbangkan sub-arena.
- **Murid tidak bisa pindah kelompok** (`choose-group`) setelah kuis dimulai, karena itu akan mengacaukan giliran estafet dan skor regu.
- **Murid baru ditolak**: `register-player` menolak pendaftaran baru saat ruangan terkunci, dengan pesan *"Kuis sudah dimulai dan ruangan dikunci. Peserta baru tidak dapat bergabung."*
- **Murid lama tetap bisa reconnect**: Murid yang sudah terdaftar (sesi browser yang sama) tetap bisa masuk kembali bila HP refresh atau sinyal putus. Sebelumnya `register-player` menolak *semua* murid saat ruangan terkunci, termasuk yang ingin reconnect.
- **Tetap diizinkan selama kuis**: kick murid (moderasi), sudden death, musik lobi, layar penuh, salin PIN/QR, dan tombol **Tutup Sesi**.

### 16.2 Tampilan Lobi
- Banner merah *"Kuis sedang berlangsung. Ruangan dikunci otomatis..."* muncul di atas panel kontrol saat status `playing`/`finished`.
- Tombol kunci ruangan berubah menjadi **"Terkunci · Kuis Berjalan"** (ikon gembok) dan nonaktif.
- Tombol **Atur Kelompok** dan **Atur Sub-Arena** nonaktif dengan tooltip alasannya. Klik pindah anggota kelompok juga diblokir dengan toast penjelasan.
- Status dikunci juga disinkronkan lewat polling peserta. Jika kuis dimulai dari tab lain, lobi yang terbuka otomatis ikut terkunci dan modal pengaturan yang sedang terbuka ditutup.

### 16.3 Pengujian
- **`tests/Feature/LobbyLockOnStartTest.php` (baru, 6 skenario)**:
  - mulai kuis mengunci ruangan;
  - 6 endpoint pengaturan lobi ditolak 423 setelah mulai;
  - toggle kunci tetap berfungsi sebelum mulai;
  - murid baru ditolak tetapi murid terdaftar bisa reconnect dan membuka `/play`;
  - murid tidak bisa pindah kelompok setelah mulai;
  - halaman lobi menampilkan kontrol terkunci.
- Script lobi lolos pemeriksaan sintaks `node --check`.
- **Belum diuji**: tampilan di browser sungguhan.

---

## 17. 👥 "Atur Kelompok" Hanya untuk Sesi Mode Kelompok (4 November 2026)
- **Permintaan**: Pengaturan **Atur Kelompok** di lobi ditiadakan untuk sesi individu (rawan bug) dan tetap tersedia untuk sesi kelompok.
- **File terdampak**: `app/Http/Controllers/SessionController.php`, `app/Http/Controllers/StudentGameController.php`, `resources/views/sessions/lobby.blade.php`.

### 17.1 Bug yang Ditemukan
1. **Tombol kelompok mengubah mode sesi diam-diam.** "Bagi Acak" dan "Buka Pilihan Kelompok" mengubah `mode` sesi menjadi `pvp_kelompok`. Sesi yang dibuat sebagai **individu** bisa berubah menjadi **kelompok** dari lobi, sehingga kuis berjalan dengan alur kelompok (giliran perwakilan) yang tidak direncanakan guru.
2. **"Reset Kelompok" memaksa sesi menjadi individu.** Endpoint reset mengubah `mode` menjadi `individu`, sehingga sesi kelompok yang di-reset kehilangan mode kelompoknya.
3. **"Reset Kelompok" selalu error 500.** Endpoint menulis `team = null`, padahal kolom `session_participants.team` adalah `NOT NULL DEFAULT 0`.
4. **Murid sesi individu tetap diberi tim.** Pendaftaran otomatis di `/play` menyimpan `team = 1`, dan `register-player` menerima nilai `team` dari klien, sehingga di lobi muncul badge "Kelompok 1" untuk sesi individu.

### 17.2 Perbaikan
- **Server**:
  - Helper baru `ensureKelompokSession()`: endpoint bagi acak, buka pilihan, pindah anggota, dan reset kelompok kini menolak sesi non-kelompok dengan HTTP 422 (`not_kelompok: true`).
  - Endpoint kelompok **tidak lagi mengubah `mode` sesi**. Mode sesi sekarang hanya ditentukan saat sesi dibuat.
  - Reset kelompok menulis `team = 0` (tanpa tim), bukan `null`.
  - `getParticipants` (lobi) dan `checkStatus` (ruang tunggu murid) mengembalikan `group_division = null` untuk sesi individu, sehingga data kelompok lama yang masih tersimpan diabaikan.
  - `choose-group` menolak sesi individu.
  - `register-player` dan pendaftaran otomatis `/play` memberi `team = 0` untuk sesi individu.
- **Tampilan lobi**:
  - Sesi individu: tombol **Atur Kelompok**, modal pembagian kelompok, dan modal pindah anggota **tidak dirender sama sekali**. Badge tim di kartu murid dan tampilan kolom kelompok juga dinonaktifkan (flag JS `IS_KELOMPOK_SESSION`).
  - Sesi kelompok: semua pengaturan kelompok tetap tersedia seperti sebelumnya (dan tetap terkunci setelah kuis dimulai, lihat bagian 16).

### 17.3 Pengujian
- **`tests/Feature/LobbyGroupSettingsByModeTest.php` (baru, 5 skenario)**:
  - lobi individu tidak merender pengaturan kelompok;
  - lobi kelompok merender pengaturan kelompok;
  - 4 endpoint kelompok ditolak untuk sesi individu, dan mode serta tim tidak berubah;
  - sesi kelompok tetap kelompok setelah bagi acak dan reset (reset kini berhasil, tidak lagi error 500);
  - sesi individu mengabaikan data kelompok lama dan nilai `team` dari klien.
- `LobbyLockOnStartTest` disesuaikan: skenario tombol kelompok memakai sesi mode kelompok.
- Script lobi lolos pemeriksaan sintaks `node --check`.
- **Belum diuji**: tampilan di browser sungguhan.
- **Catatan data lama**: Sesi yang sudah terlanjur berubah mode lewat bug no. 1/2 tetap memakai mode yang tersimpan saat ini.

---

## 18. 👁 Host Sebagai Penonton & Pengendali (Tidak Ikut Bermain) + Fitur "Intip 1 Siswa" (4 November 2026)
- **Permintaan**: Host (guru) yang masuk ke game hanya melihat murid bermain (mode penonton) dan mengendalikan alur game, tidak ikut bermain. Untuk game solo, guru juga bisa mengintip layar satu murid.
- **Prinsip**: Di sesi asli guru tidak bermain. Mode demo/preview `DEMO99` dari katalog game tetap bisa dimainkan guru untuk uji coba.

### 18.1 Tahap 1: Celah Keamanan Host & Penolakan Jawaban Host
1. **Celah `?host=1`**: 14 view game (Balap Lari, Lantai Runtuh, Tower Jump, Tebak Angka, Tebak Gambar, Ular Tangga, serta 8 game kelompok: Arena, Estafet, Labirin Beregu, Rebut, Kata, Benteng Kuis, Balap Perahu, Tarik Tambang) menghitung sendiri status host dan memercayai parameter URL `request('host') === '1'`.
   - Siapa pun bisa menjadi host hanya dengan menambahkan `?host=1`.
   - Pada game kelompok berbasis engine bersama, browser host adalah "server" game (bot & state), jadi murid bisa mengambil alih jalannya game.
   - **Perbaikan**: semua view kini memakai `$isHost` dari controller.
2. **Guru mana pun dianggap host**: `play()` menganggap semua akun guru sebagai host, termasuk di sesi milik guru lain.
   - **Perbaikan**: host = guru pemilik sesi atau admin. Ruang demo tetap boleh dibuka guru/admin mana pun.
3. **Jawaban host merusak progres bersama**: Di 6 game solo, guru bermain dan jawabannya terkirim ke `submit-task`. Guru tidak tercatat sebagai peserta, tetapi kirimannya tetap mengurangi HP boss, menambah `completed_tasks`, dan memunculkan nama guru di daftar serangan.
   - **Perbaikan**: `submit-task` kini menolak (HTTP 403) siapa pun yang bukan peserta sah sesi asli.
4. **Tebak Angka & Tebak Gambar meminjam identitas murid**: Bila pemanggil bukan peserta, server memakai murid pertama (`participants()->first()`), sehingga guru bisa menebak/menjawab atas nama murid tersebut.
   - **Perbaikan**: non-peserta kini ditolak dengan HTTP 403.

### 18.2 Tahap 2: Mode Penonton untuk Game Dunia Bersama
| Game | Perubahan |
| :--- | :--- |
| **Labirin Kuis** | Guru tidak punya karakter dan tidak mengirim posisi. "Kunci Guru" untuk membuka gerbang/peti dihapus (sebelumnya membuka gerbang di layar semua murid). Tanpa kabut. Panel daftar murid untuk **ikuti murid**, plus **kamera bebas** (WASD, tembus dinding). Saat mengikuti murid di level lain, kamera otomatis pindah ke level itu. |
| **Taman Bermain Sekolah** | Guru tidak punya karakter, tidak mengirim posisi, dan tidak membuka pos kuis. Panel ikuti murid dan kamera bebas (Shift = cepat). Skor teman kini ikut diperbarui dari data posisi realtime. |
| **Tarik Tambang** | Guru tidak bisa menjawab, menarik tambang (Burst), bersorak, memilih tim, atau menjalankan bot simulasi. Tombol aksi disembunyikan dan badge menjadi "👁 Guru · Mode Penonton". |
| **Balap Perahu** | Guru tidak bisa menjawab, mengirim emoji, atau memilih perahu. Pengganti fokus lintasan tetap bisa dipakai untuk memilih perahu yang ditonton. |
| **Benteng Kuis** | Guru tidak memegang tongkat estafet, tidak menjawab, dan tidak bersorak. |
| **Arena, Labirin Beregu, Rebut, Kata, Estafet** | Sudah memiliki mode penonton (`MV.spectator`) di engine bersama, tidak diubah. |
| **Kuis Individu / Kelompok** | Sudah berupa layar proyektor host (bagian 14), tidak diubah. |

- **Perbaikan tambahan yang ikut ditemukan**:
  - **Labirin**:
    - Murid di level berbeda selama ini terlihat di peta yang sama, karena posisi dikirim tanpa level. Sekarang level ikut dikirim dan pemain hanya tampil di level yang sama.
    - Gerbang yang dibuka di satu level juga ikut terbuka di level lain. Sekarang hanya terbuka di level yang sama.
    - Avatar guru yang diam di pojok peta murid sudah dihilangkan.
  - **Taman Bermain**: avatar guru tidak lagi muncul di layar murid.
  - **Benteng Kuis**:
    - Anggota regu sebelumnya dibagi berdasarkan urutan presence (`index % 2`), sehingga tiap HP bisa melihat pembagian berbeda dan guru ikut terhitung.
    - Sekarang regu dibentuk dari tim asli murid (tim ganjil = Merah, genap = Biru), diurutkan berdasarkan ID, dan guru dikecualikan.

### 18.3 Tahap 3: Layar Monitor Guru untuk Game Solo + Intip 1 Siswa
- **Game solo**: Balap Lari, Lantai Runtuh, Tower Jump, Block Blast, Ular Tangga, Petualangan Sekolah RPG, Tebak Angka, Tebak Gambar.
- **Pengalihan host**: Pada sesi asli, guru yang membuka `/game/{pin}/play` kini mendapat **Layar Monitor Guru** (`resources/views/game/host-monitor.blade.php`, daftar game di `StudentGameController::SOLO_MONITOR_GAMES`), bukan game-nya.
- **Isi monitor** (diperbarui tiap 3 detik, `GET /session/{pin}/monitor-data`, hanya pemilik sesi/admin):
  - kartu tiap murid: peringkat, arena, skor, status **online / terakhir aktif**, progres `X/N dijawab · Y benar`, dan titik status per soal (hijau benar, merah salah, abu belum);
  - ringkasan jumlah murid online dan progres rata-rata kelas;
  - tombol **Ke Lobi** dan **⏹ Akhiri Sesi**.
- **Fitur Intip 1 Siswa**:
  - Guru menekan **👁 Intip layar** pada kartu murid (`POST /session/{pin}/peek`). Hanya satu murid yang bisa diintip pada satu waktu.
  - Browser murid tersebut menangkap kanvas game terbesar menjadi JPEG kecil (lebar maks 480 px, ±1,3 fps) dan mengirimnya (`POST /game/{pin}/peek-frame`) **hanya selama guru mengintip**. Murid lain tidak mengirim apa pun.
  - Monitor guru menarik frame terbaru tiap 0,8 detik (`GET /session/{pin}/peek-frame`) dan menampilkan status "🔴 langsung" / "X dtk lalu".
  - Murid yang diintip melihat tanda **"👁 Guru sedang melihat layarmu"**.
  - Target intip kedaluwarsa otomatis (12 detik) bila monitor guru ditutup, dan juga dihentikan lewat tombol **Berhenti** atau saat halaman monitor ditinggalkan.
  - Mulai/berhenti dipercepat lewat event `QuizControlEvent` (`peek_request`) bila Reverb aktif. Bila tidak, murid tetap mendeteksinya lewat pengecekan status tiap 4 detik.
- **Klien murid**: `public/js/peek-client.js` (baru), dimuat via `resources/views/game/partials/peek-client.blade.php` hanya untuk murid di sesi asli. Klien ini juga mengirim heartbeat tiap 4 detik untuk status online di monitor.
- **Penyimpanan**: `app/Services/PeekService.php` (baru). Heartbeat, target intip, dan frame disimpan sementara di **cache** (bukan database) dengan masa berlaku pendek.
- **Keamanan**:
  - Frame divalidasi sebagai data URL gambar (`jpeg/png/webp`, maks ±350 KB). Data lain dibuang.
  - Hanya murid yang sedang dipilih yang frame-nya disimpan.
  - Endpoint murid memakai rate limiter baru `peek` (150/menit per peserta).
  - Endpoint guru memakai otorisasi pemilik sesi.
- **Batasan**: Tebak Angka dan Tebak Gambar tidak memakai kanvas tetap, sehingga intip bisa hanya menampilkan keterangan "layar tidak dapat ditangkap" beserta data progres. Hal yang sama berlaku bila kanvas tidak dapat dibaca browser (gambar lintas domain / WebGL).
- **Label lobi**: Tombol host di header lobi menjadi **"Pantau Game (Host)"** / **"Pratinjau Layar Host"**.

### 18.4 Pengujian
- **`tests/Feature/HostSpectatorSecurityTest.php` (baru, 5 skenario)**:
  - `?host=1` tidak memberi status host di game solo maupun game kelompok engine bersama;
  - guru lain bukan host sesi orang lain;
  - host tidak bisa mengirim jawaban, dan HP boss/progres tidak berubah;
  - non-peserta tidak bisa bermain Tebak Angka/Gambar atas nama murid.
- **`tests/Feature/HostMonitorAndPeekTest.php` (baru, 5 skenario)**:
  - host mendapat monitor dan murid mendapat game beserta klien intip;
  - data monitor (progres per soal, jumlah benar, status online) hanya untuk pemilik;
  - alur intip hanya menyimpan frame murid terpilih, menolak data bukan gambar, dan bisa dihentikan;
  - intip menolak murid dari sesi lain dan pemanggil non-peserta;
  - Tarik Tambang menghasilkan `IS_SPECTATOR = true` untuk host dan `false` untuk murid.
- **Uji end-to-end intip** (harness Node menjalankan `peek-client.js` asli terhadap server Laravel sungguhan, broadcast mati):
  - murid tercatat online;
  - frame pertama tiba di monitor guru ±2,5 detik setelah guru menekan Intip;
  - tanda "Guru sedang melihat layarmu" muncul, lalu hilang setelah guru berhenti.
- Seluruh script inline di view yang diubah lolos pemeriksaan sintaks `node --check`.
- **Belum diuji**: tampilan dan kontrol kamera penonton di browser sungguhan, serta penangkapan kanvas di HP murid asli.

---

## 19. 🔐 Penguncian Tim/Nama Murid & Audit Fitur Sub-Room (4 November 2026)

### 19.1 Tim & Nama Murid Dikunci ke Data Server
- **Masalah**: Di game kelompok, tim murid bisa diganti dari sisi klien.
  - **Parameter URL `?team=`** di 8 view: Tarik Tambang, Benteng Kuis, Balap Perahu, Arena, Estafet, Labirin Beregu, Rebut, Kata.
  - **Modal lobi** di Tarik Tambang (pilih tim) dan Balap Perahu (pilih perahu).
  - **Nama** juga bisa diganti di modal lobi kedua game itu. Ini paling berbahaya: giliran estafet dicocokkan berdasarkan nama, sehingga murid bisa mengganti nama menjadi nama perwakilan yang sedang dapat giliran lalu menjawab atas nama temannya.
- **Perbaikan**:
  - Di sesi asli, tim selalu diambil dari data peserta di server. `?team=` hanya berlaku di demo `DEMO99`.
  - Tarik Tambang dan Balap Perahu memakai flag `IDENTITY_LOCKED`. Pilih tim/perahu ditolak dengan pesan, dan kolom nama menjadi read-only atau diabaikan.

### 19.2 Hasil Audit Sub-Room
**Cara kerja yang ditemukan**:
- Arena dibagikan server saat murid bergabung (otomatis: ≤12 murid = 1 arena, ≤22 = 2, ≤32 = 3, >32 = 4), atau oleh guru lewat **Atur Sub-Arena**.
- Arena dipakai untuk label "Arena N", peringkat per arena, dan kandidat sudden death per arena.
- Murid **tidak bisa** memilih atau mengubah arena sendiri: tidak ada endpoint yang menerima `arena_id` dari klien, dan pengaturan arena hanya bisa dilakukan pemilik sesi.

**Celah & bug yang diperbaiki**:
1. **Kebocoran data murid lewat `sync-progress`**:
   - `GET/POST /game/{pin}/sync-progress`, `/game/{pin}/progress`, dan `/api/room/{pin}/progress` terbuka untuk siapa pun yang mengetahui PIN 6 digit (mudah ditebak).
   - Endpoint ini mengembalikan nama, skor, waktu, tim, dan arena seluruh murid.
   - **Perbaikan**: kini hanya untuk peserta sesi tersebut atau guru pemilik/admin. Pihak lain mendapat 403.
2. **Race condition saat murid bergabung**:
   - Penentuan arena otomatis dan penulisan `settings` dilakukan tanpa kunci. Murid yang bergabung bersamaan bisa menumpuk di arena yang sama.
   - Lebih parah, `settings` lama bisa menimpa perubahan guru yang disimpan pada saat yang sama, mis. pembagian kelompok hilang.
   - **Perbaikan**: penentuan arena + pembuatan peserta kini berjalan dalam satu transaksi dengan row lock. Helper baru `GameSession::mutateSettings()` mengubah `settings` secara atomik dan dipakai juga oleh penyeimbang arena.
3. **Arena timpang saat kuis dimulai**:
   - Penyeimbangan otomatis hanya berjalan bila murid ≥ 13.
   - Bila murid berkurang (di-kick/keluar), sesi tetap memakai beberapa arena dengan isi timpang (mis. 1 murid sendirian di Arena 2).
   - **Perbaikan**: dengan auto-arena aktif, `start()` selalu menyeimbangkan ulang sesuai jumlah murid final, termasuk kembali ke 1 arena.
4. **Sub-room tidak berpengaruh di game dunia bersama**:
   - Di Labirin dan Taman Bermain, semua murid tetap terlihat bersama di satu dunia walaupun dibagi ke beberapa arena. Tujuan fitur (mengurangi kepadatan) tidak tercapai.
   - **Perbaikan**:
     - data presence kini membawa `arena`, dan posisi realtime ikut mengirim arena;
     - murid hanya melihat teman di arena yang sama;
     - di Labirin, gerbang dari arena lain tidak membuka gerbang di arena sendiri;
     - panel penonton guru mendapat filter **Semua / Arena 1..N**, dan daftar murid menampilkan arenanya.

**Belum ditangani (catatan)**:
- ~~Game kelompok tidak memisahkan arena~~ → ditangani di bagian 20. Di game solo, arena memang hanya berupa label dan peringkat per arena, karena tiap murid bermain sendiri.
- Endpoint publik `GET /game/{pin}/status` tetap terbuka karena dibutuhkan alur bergabung. Isinya hanya status sesi dan data milik pemanggil sendiri.

### 19.3 Pengujian
- **`tests/Feature/SubRoomSecurityAndTeamLockTest.php` (baru, 6 skenario)**:
  - `sync-progress` menolak pihak luar dan tetap melayani peserta & guru;
  - `start()` menyeimbangkan ulang arena turun ke 1 bila murid berkurang;
  - auto-arena saat murid ke-13 bergabung tidak menghapus pembagian kelompok guru, dan murid baru masuk Arena 2;
  - view Labirin menerima arena dari server;
  - `?team=` tidak mengubah tim di Tarik Tambang (dan `IDENTITY_LOCKED` aktif) maupun di game engine bersama.
- Script inline view yang diubah lolos `node --check`.
- **Belum diuji**: pemisahan arena di browser sungguhan dengan beberapa murid.

---

## 20. 🏟️ Sub-Room untuk Game Kelompok: Tiap Arena = Pertandingan Sendiri (4 November 2026)
- **Permintaan**: Fitur Sub-Room juga berlaku untuk game kelompok.
- **Prinsip**: Saat Sub-Room aktif (≥ 2 arena), tiap arena memiliki regu, giliran, skor, dan pertandingan sendiri. Arena murid selalu ditentukan server.

### 20.1 Game Kelompok Realtime (Arena, Labirin Beregu, Rebut, Kata, Estafet, Tarik Tambang, Balap Perahu, Benteng Kuis)
- **Channel per arena**: `mv.{pin}.a{N}`, `tug-of-war.{pin}.a{N}`, `game.{pin}.a{N}`, `game-room.{pin}.a{N}`.
  - Murid otomatis masuk channel arenanya. Suffix channel dikirim dari server (`arenaChannelSuffix`), bukan dari URL.
  - Otorisasi baru di `routes/channels.php`: murid **ditolak** bergabung ke channel arena lain. Guru pemilik/admin boleh memantau semua arena.
- **Layar host bertab** (`resources/views/game/host-arenas.blade.php`):
  - Guru yang membuka game kelompok realtime saat Sub-Room aktif mendapat tab **Arena 1..N** (dengan jumlah murid per arena), plus tombol **Ke Lobi** dan **Akhiri Sesi**.
  - Tiap tab memuat game dalam mode penonton untuk arena itu (`?arena=N&embed=1`, parameter `arena` hanya dipercaya untuk host).
  - Pada 5 game engine bersama, browser guru menjalankan satu engine per arena. Semua tab tetap dirender (bukan `display:none`) agar engine arena yang sedang tidak dilihat tidak membeku.
  - Kontrol host melayang disembunyikan di dalam tab karena kontrol sudah ada di halaman induk.
- **Hasil per arena**: engine host mengirim nomor arena saat game selesai. Hasil disimpan di `settings.kelompok_results_by_arena[N]`, sehingga hasil antar arena tidak saling menimpa.
- **Bug ikut diperbaiki**: event `GameSessionFinished` sebelumnya hanya dikirim ke channel `game.*` & `mv.*`, sehingga murid Tarik Tambang (`tug-of-war.*`) dan Benteng Kuis (`game-room.*`) tidak pernah menerima pemberitahuan sesi ditutup guru. Event kini dikirim ke semua prefix channel, termasuk channel per arena.

### 20.2 Kuis Kelompok (`room/kuis-kelompok.blade.php`)
- Soal & timer tetap satu untuk seluruh kelas (layar proyektor). **Regu, perwakilan giliran, status menjawab, dan skor regu dihitung per arena** (`LiveQuizService::arenaCount()`, `arenaOf()`).
  - Contoh: Tim 1 di Arena 1 dan Tim 1 di Arena 2 adalah regu berbeda dengan perwakilan masing-masing.
- **Server**:
  - `quiz-state` untuk host menyertakan `arenas[N]` (ringkasan 4 regu tiap arena).
  - Murid menerima ringkasan regu dan pembahasan akhir dari arenanya sendiri.
  - Validasi giliran di `submit-task` memakai perwakilan per arena.
- **Proyektor host**:
  - Tab **🏟️ Arena 1..N** untuk berpindah tampilan regu.
  - Badge `X / Y Regu · Arena N`.
  - Jawaban dibuka otomatis lebih awal hanya bila **semua regu aktif di semua arena** sudah menjawab.

### 20.3 Celah Keamanan yang Ditemukan & Diperbaiki
- **Manipulasi skor & tim lewat `POST /game/kelompok/hasil`**:
  - Murid bisa mengirim `ok` sembarang untuk dirinya sendiri (skor = `ok × 100`, hingga maksimum jumlah soal) dan `team` sembarang untuk mengganti timnya di server, sehingga melewati penguncian tim di bagian 19.
  - **Perbaikan**: penulisan skor & tim per murid kini hanya diterima dari host (engine game kelompok berjalan di browser host). Kiriman murid hanya dicatat sebagai rekap tim.
  - Test lama `test_save_kelompok_hasil_requires_membership_and_caps_score_tampering` yang mengizinkan murid menulis skornya sendiri hingga 200 poin disesuaikan: kiriman skor murid kini diabaikan.

### 20.4 Pengujian
- **`tests/Feature/KelompokSubRoomTest.php` (baru, 6 skenario)**:
  - lewat endpoint `/broadcasting/auth` sungguhan (driver Reverb), murid hanya bisa bergabung ke channel arenanya dan ditolak di arena lain, sedangkan guru bisa ke semua arena;
  - host mendapat layar tab arena, dan tiap tab memakai channel `.aN` tanpa kontrol host melayang;
  - suffix channel murid berasal dari arena server (parameter `?arena=` dari murid diabaikan);
  - tanpa Sub-Room tidak ada tab maupun suffix;
  - Kuis Kelompok: perwakilan, status menjawab, dan skor regu terpisah per arena;
  - murid tidak bisa menaikkan skor/mengganti tim lewat hasil kelompok, sedangkan host bisa mencatat hasil per arena.
- Script inline view yang diubah lolos `node --check`.
- **Belum diuji**: beberapa arena berjalan bersamaan di browser sungguhan dengan murid nyata (terutama performa guru menjalankan beberapa engine sekaligus di satu tab).

---

## 21. 🛡️ Perbaikan Hasil Audit Keamanan Pra-Deploy (4 November 2026)
| Tingkat | Celah | Perbaikan | File |
| :--- | :--- | :--- | :--- |
| High | Akun demo `guru@smpip.sch.id` / `password` dibuat di production setiap deploy | `SEED_ON_DEPLOY` default `false`; seeder menolak berjalan saat `APP_ENV=production` | `render.yaml`, `docker-entrypoint.sh`, `database/seeders/EducationalDataSeeder.php` |
| High | IDOR: guru bisa membuat sesi dari paket soal guru lain (soal, kunci, pembahasan tersalin) | Fallback `Quiz::find()` / `where('title')` tanpa pemilik dihapus; `resolveQuestions()` mencari judul hanya milik pemilik sesi; daftar paket soal di modal **Buat Sesi** dibatasi milik sendiri (admin: semua) | `SessionController.php`, `StudentGameController.php`, `partials/modals/create-session.blade.php` |
| High | Murid (SessionParticipant) bisa subscribe `private-App.Models.User.{id}` guru ber-ID sama → membaca notifikasi guru | Callback channel mewajibkan `$user instanceof User` | `routes/channels.php` |
| Medium | Secret Reverb `smpquiz-reverb-secret` di repo publik & default config (bisa memalsukan otorisasi channel / event broadcast) | Default dihapus dari config; `render.yaml` memakai `generateValue: true` | `config/broadcasting.php`, `config/reverb.php`, `render.yaml` |
| Medium | Stored XSS: teks soal, opsi, kunci, pembahasan, dan URL gambar dirender ke `innerHTML` tanpa escape | Helper `window.qmEsc` + escape di semua titik render; gambar soal divalidasi saat disimpan (`sanitizeQuestionImage()`: http/https, data-URL gambar, path lokal aman). Teks soal **tidak** di-`strip_tags` agar soal seperti `2<3` tetap utuh | `QuizController.php`, view `labirin`, `taman-bermain` + `playground/engine`, `block-blast`, `kelompok/tarik-tambang`, `kelompok/balap-perahu`, `kelompok/benteng-kuis` |
| Medium | `APP_KEY` sementara dicetak ke log deploy | Nilai tidak lagi dicetak (hanya peringatan) | `docker-entrypoint.sh` |
| Low | Cookie session tanpa flag `Secure` | `SESSION_SECURE_COOKIE=true` | `render.yaml` |
| Low | Nama murid ke `innerHTML` tanpa escape (pertahanan berlapis) | Dibungkus `qmEsc()` | `rpg-sekolah`, `ular-tangga`, `kelompok/tarik-tambang`, `kelompok/balap-perahu` |
| Low | Penulisan `settings` non-atomik (sudden death, kelompok) | Memakai `GameSession::mutateSettings()` | `SessionController.php` |

- **Pengujian**: `tests/Feature/SecurityAuditFixesTest.php` (baru, 6 skenario), mencakup:
  - seeder tidak membuat akun demo di production;
  - IDOR paket soal guru lain (saat buat sesi & saat dimainkan);
  - daftar modal hanya milik sendiri;
  - murid ditolak (403) di channel notifikasi guru via `/broadcasting/auth`;
  - sanitasi gambar soal;
  - tidak ada secret Reverb hardcoded.

  `docker-entrypoint.sh` lolos `bash -n`, dan `render.yaml` valid YAML.
- **Tindakan manual setelah deploy**:
  1. Ganti password / hapus akun `guru@smpip.sch.id` di database production.
  2. Sinkronkan blueprint Render agar `REVERB_APP_SECRET` dibuat ulang.
  3. Set `APP_KEY` permanen di Render Dashboard.

