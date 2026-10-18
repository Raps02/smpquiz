# TASK SPEC: Fix HTML5 Canvas Map Collision & Wall Editor for Among Us Web

## 1. Konteks Project
Project ini adalah game web Among Us yang dibuat menggunakan HTML5 Canvas di dalam ekosistem Laravel (Blade views/assets JavaScript). Saat ini pemain masih bisa menembus dinding pembatas (seperti balok tebal antara Cafeteria dan Admin) serta keluar dari batas map karena data collider dinding belum presisi dan logika tabrakan belum memisahkan sumbu pergerakan.

## 2. Masalah yang Harus Diperbaiki
1. **Wall Clipping / Glitch**: Karakter bisa tembus ke dalam balok dinding tebal saat berjalan miring atau diagonal.
2. **Hitbox Terlalu Lebar/Tinggi**: Seluruh badan karakter menjadi hitbox, membuat kepala/visor tersangkut atau tembus secara tidak natural.
3. **Out of Bounds**: Karakter bisa berjalan menembus batas kanvas atau batas map luar.
4. **Data Dinding Manual yang Meleset**: Susah menentukan koordinat `walls` [{ x, y, width, height }] secara manual tanpa visualizer.

## 3. Instruksi Implementasi

Tolong periksa file JavaScript game loop dan Blade view yang merender canvas game, lalu terapkan solusi berikut:

### A. Perbaiki Hitbox Karakter (Foot Collider)
- Jangan gunakan posisi tengah atau seluruh bodi karakter sebagai collider.
- Buat fungsi pembantu yang mengembalikan hitbox khusus area **kaki/sepatu**:
  - Lebar: sekitar 20 - 28px (disesuaikan dengan lebar kaki karakter).
  - Tinggi: sekitar 10 - 15px (hanya tapak bawah).
  - Offset Y: digeser ke bawah agar visor/kepala tetap bisa sedikit overlap di depan dinding atas.

### B. Pisahkan Pergerakan Sumbu X dan Y (Wall Sliding)
- Pisahkan update posisi sumbu X dan Y:
  1. `player.x += dx` -> cek tabrakan dengan seluruh `walls`. Jika nabrak, kembalikan `player.x -= dx`.
  2. `player.y += dy` -> cek tabrakan dengan seluruh `walls`. Jika nabrak, kembalikan `player.y -= dy`.
- Batasi posisi akhir pemain menggunakan clamping batas map (`MAP_WIDTH`, `MAP_HEIGHT`).

### C. Pasang Interactive Wall Editor / Debug Tool (Dev Mode)
Tambahkan mode developer (`DEBUG_COLLISION = true`) yang bisa diaktifkan via hotkey (misal tekan tombol `F2` atau tombol toggle di UI):
1. **Visualizer**:
   - Gambar semua kotak `walls` dengan garis merah transparan (`rgba(255, 0, 0, 0.7)`).
   - Gambar kotak kaki player dengan warna hijau (`rgba(0, 255, 0, 0.9)`).
2. **Click & Drag Creator**:
   - Saat mouse di-klik dan di-drag di atas canvas, tampilkan preview kotak seleksi berwarna kuning transparan.
   - Konversikan koordinat layar mouse ke koordinat dunia game dengan memperhitungkan posisi kamera (`camera.x`, `camera.y`).
   - Saat mouse dilepas (`mouseup`), otomatis push objek `{ x, y, width, height }` baru ke array `walls`.
   - Cetak log format JSON di console (`console.log`) dan tambahkan tombol/shortcut untuk copy seluruh array `walls` ke clipboard (`navigator.clipboard.writeText`) agar langsung bisa disimpan permanen.
3. **Fitur Undo**:
   - Tekan `Ctrl + Z` saat mode debug aktif untuk menghapus dinding terakhir yang baru dibuat.

## 4. Output yang Diharapkan
- Berikan kode patch/update untuk file gerak player dan game loop.
- Pastikan logika kamera dan konversi koordinat mouse akurat terhadap posisi zoom/offset canvas.
- Struktur array data `walls` dibuat terpisah dan rapi (misal di file modul terpisah `walls.js` atau variabel konfigurasi) agar mudah di-maintenance.