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
- **PHPUnit Feature & Unit Tests**: **87/87 test passed** (560 assertions) lulus 100%.
- **Laravel Pint**: Kode tervalidasi memenuhi standar PSR-12 tanpa ada pelanggaran formatting.
- **Vite Build**: `npm run build` sukses terkompilasi bersih (`app.css` & `app.js`).
