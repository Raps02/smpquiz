/* ============================================================
 * DATA: info komponen (mode Jelajahi) & bank soal (mode Susun)
 * ============================================================ */

const INFO = {
    panel: {
        name: 'Panel Samping Kaca',
        desc: 'Penutup sisi casing dari kaca tempered. Melindungi komponen dari debu dan sentuhan, sekaligus memperlihatkan isi PC.',
        spec: 'Kaca tempered 4 mm, dikunci 4 thumbscrew',
        tip: 'Selalu dipasang paling akhir saat merakit, dan dilepas paling awal saat membongkar.'
    },
    mobo: {
        name: 'Motherboard',
        desc: 'Papan sirkuit utama tempat semua komponen terhubung: CPU, RAM, SSD, VGA, dan kabel daya dari PSU.',
        spec: 'Form factor ATX, socket CPU, 2-4 slot DIMM, slot M.2 & PCIe x16',
        tip: 'Pasang standoff (dudukan baut) di casing agar motherboard tidak menyentuh logam casing (bisa korsleting).'
    },
    cpu: {
        name: 'CPU (Prosesor)',
        desc: '"Otak" komputer yang menjalankan instruksi program dan melakukan perhitungan.',
        spec: 'Contoh: 6-8 core, 3.5-5 GHz, dipasang di socket motherboard',
        tip: 'Samakan tanda segitiga emas di CPU dengan tanda di socket. Jangan ditekan, cukup diletakkan.'
    },
    cooler: {
        name: 'CPU Cooler (Tower)',
        desc: 'Menyerap panas CPU melalui pelat tembaga dan heatpipe, lalu membuangnya lewat sirip aluminium yang dihembus kipas.',
        spec: 'Heatpipe tembaga, sirip aluminium, kipas 120 mm',
        tip: 'Oleskan thermal paste tipis di atas CPU sebelum cooler dipasang.'
    },
    ram1: {
        name: 'RAM DDR (Keping 1)',
        desc: 'Memori kerja sementara untuk data program yang sedang berjalan. Isinya hilang saat PC mati (volatile).',
        spec: 'Contoh: DDR5 16 GB, 5600 MT/s',
        tip: 'Sejajarkan coakan (notch) dengan slot, tekan sampai klip berbunyi "klik".'
    },
    ram2: {
        name: 'RAM DDR (Keping 2)',
        desc: 'Keping RAM kedua. Dua keping yang identik membuat RAM bekerja dalam mode dual channel sehingga lebih cepat.',
        spec: 'Contoh: DDR5 16 GB (total 32 GB dual channel)',
        tip: 'Untuk 2 keping, gunakan slot yang dianjurkan buku manual (biasanya slot ke-2 dan ke-4).'
    },
    m2: {
        name: 'SSD M.2 NVMe',
        desc: 'Media penyimpanan permanen untuk sistem operasi dan file. Tanpa komponen bergerak, sangat cepat lewat jalur PCIe.',
        spec: 'Ukuran 2280 (22 x 80 mm), kecepatan 3.000-7.000 MB/s',
        tip: 'Masukkan miring sekitar 30°, tekan rata, lalu kunci dengan sekrup kecil.'
    },
    gpu: {
        name: 'VGA / Kartu Grafis',
        desc: 'Memproses grafis 3D, video, dan gambar yang tampil di monitor. Punya prosesor (GPU) dan memori (VRAM) sendiri.',
        spec: 'Slot PCIe x16, VRAM 8-16 GB, konektor daya 8-pin',
        tip: 'Monitor dicolokkan ke port VGA (bukan port motherboard) agar kartu grafisnya terpakai.'
    },
    psu: {
        name: 'PSU (Power Supply)',
        desc: 'Mengubah listrik AC dari stop kontak menjadi listrik DC (+12V, +5V, +3.3V) untuk semua komponen.',
        spec: 'Contoh: 650 W, sertifikat 80+ Bronze',
        tip: 'Pilih daya PSU sekitar 1,5x dari total kebutuhan daya komponen.'
    },
    fanF1: {
        name: 'Kipas Depan (Intake 1)',
        desc: 'Menarik udara dingin dari luar masuk ke dalam casing.',
        spec: 'Kipas 120 mm, 1.200-1.800 RPM, ARGB',
        tip: 'Sisi kipas yang ada rangka penyangganya adalah arah udara keluar.'
    },
    fanF2: {
        name: 'Kipas Depan (Intake 2)',
        desc: 'Kipas intake kedua untuk menambah aliran udara dingin ke VGA dan komponen bawah.',
        spec: 'Kipas 120 mm, ARGB',
        tip: 'Udara masuk dari depan, keluar dari belakang/atas: ini aliran udara yang ideal.'
    },
    fanR: {
        name: 'Kipas Belakang (Exhaust)',
        desc: 'Membuang udara panas dari dalam casing ke luar lewat bagian belakang.',
        spec: 'Kipas 120 mm',
        tip: 'Kipas exhaust diletakkan dekat CPU cooler agar panasnya langsung terbuang.'
    }
};

const QUIZ = {
    mobo: {
        q: 'Apa fungsi motherboard?',
        o: ['Menghubungkan semua komponen agar dapat saling berkomunikasi', 'Menyimpan data secara permanen', 'Mendinginkan prosesor', 'Mengubah listrik AC menjadi DC'],
        a: 0,
        e: 'Motherboard adalah papan sirkuit utama. Jalur-jalurnya menghubungkan CPU, RAM, penyimpanan, kartu ekspansi, dan daya dari PSU.'
    },
    psu: {
        q: 'Konektor 24-pin dari PSU dicolokkan ke komponen apa?',
        o: ['Motherboard (daya utama)', 'VGA', 'SSD M.2', 'Kipas casing'],
        a: 0,
        e: 'Konektor ATX 24-pin adalah sumber daya utama motherboard. CPU memakai konektor 8-pin (EPS), VGA memakai konektor PCIe 6/8-pin.'
    },
    cpu: {
        q: 'Saat memasang CPU ke socket, apa yang harus diperhatikan?',
        o: ['Menyamakan tanda segitiga emas di CPU dengan tanda di socket', 'Menekan CPU sekuat mungkin', 'Mengoleskan lem di bawah CPU', 'Memasangnya saat PC menyala'],
        a: 0,
        e: 'Tanda segitiga menunjukkan arah pin 1. Jika arahnya salah, pin bisa bengkok. CPU cukup diletakkan pelan, lalu tuas socket dikunci.'
    },
    cooler: {
        q: 'Bahan apa yang dioleskan di antara CPU dan cooler agar panas berpindah dengan baik?',
        o: ['Thermal paste', 'Lem tembak', 'Oli mesin', 'Air'],
        a: 0,
        e: 'Thermal paste mengisi celah mikroskopis antara CPU dan pelat cooler sehingga panas dapat berpindah dengan efisien.'
    },
    ram: {
        q: 'RAM bersifat volatile. Apa artinya?',
        o: ['Data di RAM hilang saat listrik dimatikan', 'Data di RAM tersimpan selamanya', 'RAM tidak bisa dilepas', 'RAM hanya bisa dibaca'],
        a: 0,
        e: 'RAM adalah memori kerja sementara. Karena isinya hilang saat PC mati, data permanen disimpan di SSD/HDD.'
    },
    m2: {
        q: 'SSD M.2 NVMe mentransfer data melalui jalur apa?',
        o: ['PCI Express (PCIe)', 'Kabel SATA', 'USB 2.0', 'Port HDMI'],
        a: 0,
        e: 'NVMe berjalan di jalur PCIe sehingga jauh lebih cepat (ribuan MB/s) dibanding SSD SATA yang terbatas sekitar 550 MB/s.'
    },
    gpu: {
        q: 'VGA (kartu grafis) dipasang pada slot apa?',
        o: ['PCIe x16', 'DIMM', 'SATA', 'M.2'],
        a: 0,
        e: 'Slot PCIe x16 adalah slot terpanjang di motherboard dengan bandwidth terbesar, sehingga cocok untuk kartu grafis.'
    },
    fan: {
        q: 'Aliran udara (airflow) casing yang ideal adalah...',
        o: ['Udara dingin masuk dari depan, udara panas keluar dari belakang/atas', 'Semua kipas meniup ke dalam', 'Semua kipas meniup ke luar', 'Kipas tidak perlu dipasang'],
        a: 0,
        e: 'Kipas depan menjadi intake dan kipas belakang/atas menjadi exhaust. Udara panas naik, jadi dibuang lewat belakang/atas.'
    },
    panel: {
        q: 'Mengapa teknisi memakai gelang anti-statis saat merakit PC?',
        o: ['Mencegah listrik statis dari tubuh merusak komponen', 'Supaya tangan tidak kotor', 'Untuk mengukur tegangan listrik', 'Agar baut tidak hilang'],
        a: 0,
        e: 'Tubuh manusia bisa menyimpan listrik statis (ESD). Lompatan listrik kecil saja dapat merusak chip. Gelang anti-statis menyalurkannya ke ground.'
    },
    post: {
        q: 'Saat PC dinyalakan, BIOS/UEFI mengecek hardware terlebih dahulu. Proses ini disebut...',
        o: ['POST (Power-On Self Test)', 'Formatting', 'Overclocking', 'Defragmentasi'],
        a: 0,
        e: 'POST memeriksa CPU, RAM, VGA, dan perangkat lain. Jika ada masalah, motherboard memberi kode beep atau lampu indikator.'
    }
};
