# Spesifikasi Sistem Kuis Interaktif SMP Islam Parung

Dokumen ini merupakan panduan spesifikasi teknis dan implementasi untuk AI Agent (Antigravity) dalam membangun platform kuis interaktif kelas berbasis web untuk klien SMP Islam Parung (Yayasan Al-Manshuriyah).

---

## 1. Ikhtisar Proyek & Arsitektur

* **Target Pengguna**: Murid dan Guru SMP (rentang waktu pemakaian: 1 bulan kegiatan sekolah).
* **Perangkat**:
  * **Guru (Host / Display)**: Laptop terhubung ke Proyektor Kelas, membuka layar utama permainan.
  * **Murid (Client / Controller)**: Smartphone masing-masing murid via browser mobile (responsif & hemat data/RAM).
* **Tech Stack**:
  * **Backend**: Laravel 11 / PHP.
  * **Realtime Sync**: Laravel Reverb atau Pusher WebSocket.
  * **Database**: MySQL / SQLite (Sesi Kuis, Bank Soal, Jawaban Murid, Log Nilai).
  * **Frontend Mobile & Guru**: Blade Templates + Tailwind CSS + Vanilla JS.
  * **Visual Engine Format 1**: Unity WebGL (3D Low-Poly).
  * **Visual Engine Format 2**: Native Web 2D (HTML5 Canvas / CSS DOM Animation).

---

## 2. Standar Aset & Desain

### 2.1. Brand & Tema UI
* **Tema Default**: Dark Mode (Background dominan slate/navy pekat `#0B132B`, aksen hijau `#10B981`, dan aksen emas `#F59E0B`).
* **Header & Logo**: Gunakan logo `SMP ISLAM PARUNG - YAYASAN AL-MANSHURIYAH` dengan tipografi teks warna putih/terang agar kontras dan terbaca jelas pada tema gelap.

### 2.2. Sistem Avatar Murid (Headshot 2D)
* **Aturan Utama**: Hanya menggunakan gambar kepala (headshot avatar 3D kartun), **tanpa sistem rakit badan** untuk mencegah tampilan karakter tanpa busana.
* **Direktori Penyimpanan**: `public/avatars/`
  * Cowok: `avatar_cowo_1.png` s/d `avatar_cowo_24.png`
  * Cewek: `avatar_cewe_1.png` s/d `avatar_cewe_24.png`
* **Pemilihan Avatar**: Murid memilih nama dan 1 avatar di halaman lobby HP sebelum masuk ke room kuis. Pilihan dikirim via payload register `avatar_id`.

---

## 3. Format Kuis 1: 3D Unity WebGL (Kahoot-Style Race / Raid)

### 3.1. Konsep & Mekanik
* **Tampilan Proyektor**: Unity WebGL (Template *Karting Microgame* atau *Tanks! / Boss Battle*).
* **Tampilan HP Murid**: 4 Tombol Pilihan Ganda (A, B, C, D) dengan warna dan bentuk geometris ala Kahoot.
* **Loop Permainan**:
  1. Guru menampilkan soal di layar proyektor / web guru.
  2. Murid menekan jawaban di HP masing-masing.
  3. Saat jawaban dikirim ke Laravel, backend memvalidasi dan menyiarkan event WebSocket ke layar proyektor.
  4. Unity menerima sinyal via JavaScript Interop dan menggerakkan mobil kart / karakter 3D murid yang menjawab benar dan cepat.
  5. Leaderboard skor diperbarui secara berkala.

### 3.2. Web-to-Unity Bridge Protocol
Gunakan fungsi bawaan `unityInstance.SendMessage` di file view proyektor:

```javascript
// Notifikasi Murid Join
function sendPlayerJoinToUnity(id, name, avatarUrl) {
    const payload = JSON.stringify({ id, name, avatarUrl });
    unityInstance.SendMessage('QuizGameManager', 'OnStudentJoin', payload);
}

// Notifikasi Jawaban Benar
function sendCorrectAnswerToUnity(id, isCorrect, speedBonus) {
    const payload = JSON.stringify({ id, isCorrect, speedBonus });
    unityInstance.SendMessage('QuizGameManager', 'OnStudentAnswer', payload);
}
```

---

## 4. Format Kuis 2: 2D Among Us "Task to Quiz" Raid Battle (Native Web)

### 4.2. Konsep & Peran
* **Guru = Boss Impostor**: Berdiri di sisi kanan layar proyektor dengan status HP Boss (*Health Bar* merah) dan status Sabotase.
* **Murid = Crewmates**: Tampil sebagai sprite Among Us warna-warni berjejer di sisi kiri layar proyektor dengan label nama murid.
* **Task = Soal Kuis**: Di game asli Among Us, kemenangan dicapai dengan mengisi bar task. Di format ini, **1 Task = 1 Soal Kuis**.

### 4.2. Alur Permainan (Gameplay Loop)
1. **Lobby**: Murid join via HP, memasukkan nama dan memilih warna Crewmate / Avatar. Karakter langsung muncul di barisan kiri layar proyektor.
2. **Pengerjaan Task**:
   * Murid membuka daftar task di HP (misal: *Task 1: Ruang Mesin*, *Task 2: Navigasi*).
   * Membuka task akan memunculkan modal soal pilihan ganda.
3. **Eksekusi Jawaban Benar**:
   * Murid yang menjawab benar memicu animasi sprite Crewmate miliknya melesat maju menyerang Boss Guru di layar proyektor.
   * Efek hit bergetar pada Boss Guru.
   * Total Task Bar hijau di atas layar bertambah ($+1$).
   * HP Boss Guru berkurang secara proporsional:
     $$\Delta \text{Damage} = \frac{\text{Max HP}}{\text{Target Total Tasks}}$$
4. **Emergency Sabotage (Opsional oleh Guru)**:
   * Guru memiliki tombol darurat di dashboard: "Sabotase O2 / Reaktor".
   * Muncul timer hitung mundur 45 detik di proyektor. Semua murid harus bekerja sama menyelesaikan 1 soal sulit bersamaan untuk menghentikan sirine.
5. **Kondisi Menang**:
   * **Crewmate Win**: Total Task Bar mencapai 100% (atau HP Impostor habis) sebelum batas waktu habis.

### 4.3. Struktur DOM Proyektor (Format 2)
```html
<div class="relative w-screen h-screen bg-slate-900 overflow-hidden font-sans">
    <!-- Header: Task Bar Hijau Khas Among Us -->
    <div class="absolute top-4 left-1/2 -translate-x-1/2 w-3/4 max-w-4xl bg-slate-800 p-3 rounded-2xl border border-slate-700 shadow-2xl">
        <div class="flex justify-between text-white font-extrabold text-sm tracking-wide mb-1">
            <span>TOTAL TASKS COMPLETED</span>
            <span id="taskPercentage">0%</span>
        </div>
        <div class="w-full bg-slate-950 h-5 rounded-full p-1 overflow-hidden">
            <div id="taskProgressBar" class="bg-emerald-500 h-full w-0 rounded-full transition-all duration-500 shadow-lg shadow-emerald-500/50"></div>
        </div>
    </div>

    <!-- Arena Murid (Crewmates) -->
    <div id="crewmateGrid" class="absolute left-10 bottom-12 flex flex-wrap gap-4 w-1/2 max-h-[70vh] items-end">
        <!-- Render dinamis via JavaScript -->
    </div>

    <!-- Arena Guru (Impostor Boss) -->
    <div id="impostorBoss" class="absolute right-14 bottom-12 text-center transition-transform duration-150">
        <div class="w-56 bg-red-950/90 border border-red-500/50 p-2 rounded-xl mb-3 shadow-lg">
            <span class="text-red-400 font-black text-xs tracking-wider uppercase">Boss Guru (Impostor)</span>
            <div class="w-full bg-black/60 h-3 rounded-full mt-1 overflow-hidden">
                <div id="bossHpBar" class="bg-red-600 h-full w-full transition-all duration-300"></div>
            </div>
        </div>
        <img id="bossSprite" src="/assets/amongus/impostor_boss.png" class="w-52 h-auto drop-shadow-[0_10px_20px_rgba(239,68,68,0.3)]">
    </div>
</div>
```

---

## 5. Skema Data & Protokol WebSocket

### 5.1. Event: `StudentJoined`
Disiarkan saat murid berhasil submit form nama + avatar di HP.
```json
{
  "event": "StudentJoined",
  "data": {
    "student_id": "std_102",
    "name": "Ahmad Fauzi",
    "avatar_url": "/avatars/avatar_cowo_3.png",
    "crewmate_color": "cyan"
  }
}
```

### 5.2. Event: `TaskAnswerSubmitted`
Disiarkan saat murid menjawab task kuis di HP.
```json
{
  "event": "TaskAnswerSubmitted",
  "data": {
    "student_id": "std_102",
    "task_id": "task_5",
    "is_correct": true,
    "points_earned": 100,
    "current_class_progress": 14,
    "total_tasks_target": 40
  }
}
```

### 5.3. Event: `EmergencySabotageTriggered` (Khusus Format 2)
Disiarkan oleh dashboard guru untuk memicu mode darurat.
```json
{
  "event": "EmergencySabotageTriggered",
  "data": {
    "sabotage_type": "O2_DEPLETION",
    "time_limit_seconds": 45,
    "question": {
      "id": "sabotage_q1",
      "text": "Sebutkan rukun iman yang ke-5!",
      "options": ["Hari Akhir", "Malaikat", "Kitab", "Rasul"]
    }
  }
}
```

---

## 6. Checklist Implementasi Antigravity

- [ ] **Setup Storage Aset**:
  - [ ] Pastikan folder `public/avatars/` memuat potongan 24 avatar cowok dan 24 avatar cewek (format PNG, non-alpha background error).
  - [ ] Simpan sprite Among Us 2D di `public/assets/amongus/` (Crewmate berbagai warna, Boss Impostor, dan background kapal/kelas).
- [ ] **Modul Database & Controller**:
  - [ ] Migrasi tabel `quiz_sessions`, `questions`, `student_participants`, `task_submissions`.
  - [ ] Controller pemilihan avatar dan validasi jawaban murid.
- [ ] **Modul View Format 1 (3D WebGL)**:
  - [ ] Halaman proyektor yang me-load build Unity WebGL (`Build/webgl.loader.js`).
  - [ ] Listener JavaScript untuk meneruskan event Reverb ke `unityInstance.SendMessage`.
- [ ] **Modul View Format 2 (2D Among Us Task)**:
  - [ ] Blade view proyektor berbasis DOM/CSS dengan Task Bar hijau dan animasi attack CSS.
  - [ ] Blade view murid di HP berbentuk checklist task interaktif yang membuka modal soal.