# 🏫 UT Game - School RPG Asset Directory & Integration Guide

Dokumen ini ditujukan bagi **Tim Anti Gravity** (Level Designers / Programmers) sebagai panduan utama dalam menyusun, merakit, dan mengintegrasikan aset visual 2D ke dalam *game engine* atau *map editor* (seperti Tiled, Unity, Godot, atau Phaser).

---

## 📌 Spesifikasi Dasar
- **Tipe Game:** 2D Top-Down RPG (Gaya Retro/RPG Maker).
- **Resolusi Grid Base (Tile Size):** `32x32 px`.
- **Format File:** `.png` (Transparan / Pre-processed Chroma Key).
- **Alignment (Titik Tumpu Objek):** Disarankan menggunakan *Bottom-Center* (Tengah-Bawah) khusus untuk karakter dan properti dinding/objek tinggi agar deteksi tabrakan (*collision*) akurat.

---

## 📂 Struktur Direktori Aset

Semua aset telah dibersihkan dan dipotong (*sliced*) sesuai kategori. Berikut adalah pemetaan folder dan fungsinya untuk mempermudah penyusunan peta:

### 1. 🧱 Elemen Dasar Map (Environment Tiles)
Digunakan sebagai lapisan paling bawah (Layer 0 / Background).
* `sprites_floor_sesuai/` : Ubin lantai dalam ruangan (kelas, koridor, lab) dan halaman.
* `sprites_trotoar_sesuai/` : Paving, jalan setapak, dan area trotoar luar ruangan.

### 2. 🏠 Struktur Bangunan (Architectural)
Digunakan untuk membentuk denah ruangan dan eksterior gedung.
* `sprites_dinding_sesuai/` : Dinding luar dan dalam ruangan (krem, beton, berlis).
* `sprites_sekat_sesuai/` : Dinding partisi, pilar, dan kusen jendela/pintu untuk pemisah antar-ruang.
* `sprites_genteng_sesuai/` : Atap terakota, kanopi, dan lisplang (Gunakan di *Foreground/Overhead Layer* agar karakter bisa berjalan di bawahnya).

### 3. 🛋️ Properti Ruangan (Interior Props)
Digunakan di *Midground Layer* (Layer Interaksi & Tabrakan).
* `sprites_ruangbk_sesuai/` : Meja konseling, sofa tamu, lemari arsip, tanaman hias.
* `sprites_uks_sesuai/` : Ranjang pasien, tirai pembatas, kotak P3K, timbangan, meja obat.
* `sprites_lab_sesuai/` : Meja panjang lab, tabung reaksi, mikroskop, komputer/monitor.

### 4. 🌳 Lingkungan Luar (Outdoor Props)
* `sprites_outdoor_sesuai/` : Pohon pinus/taman, semak-semak, pagar besi, motor/sepeda parkir, dan bangku halaman.

### 5. 🚶 Karakter & NPC (Actors)
Berisi sprite sheet dengan animasi berjalan (Walk Cycle 4 Arah).
* `07_Characters_Chibi_32x32/` : 
  - Siswa Laki-laki (Seragam SMP)
  - Siswa Perempuan (Seragam SMP)
  - Siswa Berhijab
  - Guru (Pakaian Batik)

### 6. ✨ Interaksi & Efek (VFX & Props)
* `08_VFX_and_Quiz_Props_32x32/` : Partikel visual dan properti mini-game (seperti papan easel untuk kuis, peti harta, dll).

---

## 🛠️ Panduan Layering untuk Anti Gravity

Agar map tidak "buggy" atau bertumpuk dengan aneh, pastikan menyusun aset menggunakan sistem z-index / layer berikut:

1. **Layer 1 (Lantai/Ground):** `sprites_floor`, `sprites_trotoar`. (Karakter berjalan bebas di sini).
2. **Layer 2 (Dinding Bawah/Base Walls):** Bagian bawah `sprites_dinding` dan alas properti. (Tambahkan *Collision/Hitbox* di layer ini).
3. **Layer 3 (Properti/Karakter):** `sprites_uks`, `sprites_lab`, `sprites_ruangbk`, `07_Characters`. (Layer interaktif, gunakan *Y-Sort* agar objek yang berada di bawah menutupi objek di atasnya secara visual).
4. **Layer 4 (Atap/Overhead):** `sprites_genteng`, kanopi, atau bagian atas pohon besar dari `sprites_outdoor`. (Render di atas karakter, bila perlu beri script opasitas transparan saat karakter berada di bawahnya).

---

## ⚠️ Catatan Tambahan
* **Collision Box:** Untuk objek interior seperti meja lab atau ranjang UKS, buat hitbox (*collision*) hanya di bagian bawah sprite (setinggi kira-kira 10-16 px dari bawah), jangan seluas ukuran penuh 32x32, agar karakter terlihat bisa berdiri natural di dekat/di depan objek tersebut.
* Aset berakhiran `_sesuai` menandakan bahwa file sudah diproses (downscaled) ke resolusi *Nearest Neighbor* dan *grid-aligned* sehingga aman ditarik langsung ke map editor.