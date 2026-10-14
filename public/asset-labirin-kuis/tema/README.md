# Tema Labirin Tambahan

Paket ini berisi 3 tema baru untuk **Labirin Kuis** dan **Labirin Kelompok**. Asset-nya berupa pixel art 16px dengan **nama dan ukuran file yang sama persis** dengan tema Taman, jadi bisa langsung ditukar.

| Folder | Tema | Dinding | Lantai | Gerbang Kuis | Finish | Lentera |
|---|---|---|---|---|---|---|
| `kastil/` | 🏰 Kastil Bawah Tanah | Bata batu + lumut | Ubin batu gelap, genangan air | Jeruji besi (portcullis) | Pintu kayu besar + tangga turun | Obor berdiri |
| `es/` | ❄️ Labirin Es | Balok es + salju + es menggantung | Salju, lapisan es | Dinding es | Gerbang es + bendera | Lampu jalan bersalju |
| `gua/` | 💎 Gua Kristal | Batu gua + kristal ungu/biru | Tanah gua gelap, jamur bercahaya | Penghalang kristal ajaib | Portal batu bercahaya | Kristal bercahaya |

Setiap tema berisi:
- `tiles/pagar/pagar_0–15`: dinding autotile, berupa bitmask tetangga dengan nilai atas = 1, kanan = 2, bawah = 4, kiri = 8
- `tiles/pagar_bunga/`: variasi dinding (lumut, salju, atau kristal), dicampur acak supaya tidak monoton
- `tiles/lantai_1–3`, `lantai_lumut` (variasi), dan `lantai_start` (karpet mulai)
- `dekor/`: hiasan lantai 8×8. Nama filenya tetap memakai nama tema Taman supaya cocok dengan kode game:

  | File | Kastil | Es | Gua |
  |---|---|---|---|
  | `bunga_pink` | jamur merah | ranting beri | kristal ungu |
  | `bunga_white` | sarang laba-laba | kepingan salju | jamur bercahaya |
  | `bunga_yellow` | lilin | kristal es | kristal biru |
  | `kerikil` | kerikil | batu bersalju | batu gua |
  | `daun` | retakan lantai | jejak kaki | debu cahaya |

- `objek/`: gerbang (h/v, tutup/buka), peti (tutup/buka/gagal), finish (2 frame animasi), dan lentera (2 frame)

Karakter, item (bintang, jam pasir, lampu, sepatu), dan emote tetap memakai asset bawaan, jadi tidak ikut diganti.

## Cara pakai

**Labirin Kuis (versi terbaru di `labirin-kuis.zip`):** di menu sekarang ada pilihan **Tema Labirin** (Taman, Kastil, Es, Gua Kristal). Folder tema sudah ada di `labirin-kuis/tema/`. Tema juga bisa dipilih lewat URL `index.html?tema=gua` atau lewat konfigurasi `window.LABIRIN_CONFIG = { tema: 'kastil' }`.

**Labirin Kelompok (paket game kelompok):** salin isi `tiles/` dan `objek/` dari salah satu tema ke `kelompok-games/assets/`, timpa file yang lama.

**Game lain:** pakai sebagai tileset biasa dengan ukuran 16px per tile. Gambar dengan `imageSmoothingEnabled = false` dan skala bulat (2× atau 3×).

## Ubah warna

Script `tools/gen_labirin_tema.py` menyimpan palet tiap tema di bagian atas (`ST`, `BR`, `IC`, `RK`, `CR`, `CY`). Ubah warnanya lalu jalankan:

```
cd tools && python3 gen_labirin_tema.py
```

Script ini butuh Python 3 + Pillow, serta `gen_assets.py`, `gen_tema.py`, dan `gen_labirin.py` di folder yang sama. Hasilnya menimpa folder tema di sebelah folder `tools/`.
