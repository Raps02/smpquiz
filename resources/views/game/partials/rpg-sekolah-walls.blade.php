{{-- 
|--------------------------------------------------------------------------
| KONFIGURASI WALL & COLLISION (TABRAKAN) - PETUALANGAN SEKOLAH RPG 2D
|--------------------------------------------------------------------------
| File ini berisi seluruh kotak tabrakan (AABB Collision Boxes) pada peta sekolah (1024 x 512 px).
|
| CARA EDIT MANUAL:
| 1. Tambah / ubah objek dengan format: { x: koordinat_X, y: koordinat_Y, w: lebar, h: tinggi }
| 2. Kamu bisa mengelompokkan atau menambah catatan di setiap baris.
|
| CARA MENGGUNAKAN VISUAL WALL EDITOR DI DALAM GAME:
| 1. Buka preview game: http://127.0.0.1:8000/game/preview/rpg_sekolah
| 2. Tekan tombol [F2] atau klik tombol "🛠️ Edit Wall" di pojok kanan bawah.
| 3. Klik & Tarik (drag) mouse di atas peta untuk membuat kotak wall baru (ditandai warna merah).
| 4. Tekan [Ctrl + Z] atau tombol "Undo" untuk membatalkan wall terakhir jika salah.
| 5. Klik "📋 Salin Konfigurasi Wall" untuk menyalin seluruh kode wall ke clipboard.
| 6. Tempel (Paste) langsung ke file ini untuk menyimpan perubahan secara permanen!
|--------------------------------------------------------------------------
--}}
<script>
window.SCHOOL_RPG_WALLS = [
    { x: 373, y: 2, w: 167, h: 248, label: "Wall Baru #1" },
    { x: 0, y: 2, w: 412, h: 99, label: "Wall Baru #2" },
    { x: 0, y: 4, w: 78, h: 507, label: "Wall Baru #3" },
    { x: 416, y: 317, w: 87, h: 194, label: "Wall Baru #4" },
    { x: 0, y: 472, w: 500, h: 39, label: "Wall Baru #5" },
    { x: 0, y: 305, w: 224, h: 26, label: "Wall Baru #6" },
    { x: 257, y: 302, w: 159, h: 25, label: "Wall Baru #7" },
    { x: 501, y: 316, w: 187, h: 58, label: "Wall Baru #8" },
    { x: 649, y: 322, w: 39, h: 94, label: "Wall Baru #9" },
    { x: 534, y: 181, w: 118, h: 79, label: "Wall Baru #10" },
    { x: 691, y: 179, w: 103, h: 82, label: "Wall Baru #11" },
    { x: 504, y: 20, w: 230, h: 68, label: "Wall Baru #12" },
    { x: 721, y: 14, w: 31, h: 168, label: "Wall Baru #13" },
    { x: 845, y: 194, w: 174, h: 61, label: "Wall Baru #14" },
    { x: 724, y: 11, w: 292, h: 72, label: "Wall Baru #15" },
    { x: 1005, y: 43, w: 19, h: 468, label: "Wall Baru #16" },
    { x: 742, y: 279, w: 271, h: 66, label: "Wall Baru #17" },
    { x: 743, y: 281, w: 20, h: 138, label: "Wall Baru #18" },
    { x: 743, y: 435, w: 23, h: 76, label: "Wall Baru #19" },
    { x: 504, y: 503, w: 520, h: 8, label: "Wall Baru #20" },
    { x: 491, y: 362, w: 27, h: 144, label: "Wall Baru #21" },
    { x: 664, y: 441, w: 23, h: 66, label: "Wall Baru #22" }
];
</script>

