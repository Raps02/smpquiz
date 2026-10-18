# Arsitektur & Spesifikasi Projek: Web Quiz Game Interaktif SMP + AI

## 1. Ringkasan Projek & Konsep Utama
Aplikasi kuis interaktif berbasis web untuk siswa SMP dengan pendekatan gamifikasi (RPG Battle/Boss Rush) dan bimbingan AI personal. Sistem menggunakan model **Layar Bersama (Kahoot-style)** untuk menjaga performa perangkat siswa tetap ringan dan suasana kelas tetap interaktif.

---

## 2. Arsitektur Perangkat & Tampilan

### A. Host / Layar Guru (Laptop -> Proyektor Kelas)
* **Peran:** Master Room & Visual Game Engine.
* **Teknologi:** Web browser menjalankan Unity WebGL.
* **Tampilan:**
  * Lobby room (Kode PIN / QR Code, daftar murid yang bergabung, tombol Mulai Game).
  * Animasi game utama (Karakter, Boss/Monster HP bar, visual efek serangan saat murid menjawab).
  * Live Leaderboard & agregat progres kelas.
* **Keuntungan:** Beban komputasi grafis 3D/2D ditanggung laptop guru; tidak mempermalukan murid yang salah di depan kelas.

### B. Client / Layar Murid (Smartphone Murid)
* **Peran:** Controller / Input Jawaban (Remote).
* **Teknologi:** Web browser biasa (HTML/CSS/JS responsif, bukan Unity WebGL).
* **Tampilan:**
  * Input Room PIN & Nama saat join.
  * 4 tombol pilihan jawaban (A, B, C, D) yang responsif dan ringan.
  * Kotak penjelasan personal dari AI saat salah menjawab.

---

## 3. Alur Interaksi & Integrasi AI

### A. Fitur Killer: Instant Micro-Learning (Private AI Feedback)
* Saat murid menjawab **salah**, proyektor depan hanya menampilkan animasi boss menyerang/skor berkurang.
* Layar HP murid secara privat memunculkan pesan AI ringkas (maksimal 2–3 kalimat) yang menjelaskan alasan kesalahan dan konsep benarnya dengan bahasa yang ramah anak SMP.

### B. Optimasi AI & Penanganan Beban API (Pre-generation Strategy)
* **Masalah:** Memanggil API AI secara *real-time* saat puluhan murid salah bersamaan berisiko terkena *rate limit* kuota gratis dan latensi/lag tinggi.
* **Solusi:** 
  * Penjelasan untuk tiap opsi salah di-*generate* oleh AI di awal (saat bank soal/sesi kuis pertama kali dibuat guru).
  * Backend menyimpan penjelasan tersebut di database.
  * Ketika murid salah memilih opsi tertentu, backend langsung mengirim teks penjelasan yang sudah siap tanpa perlu memanggil API AI lagi saat kuis berjalan.
* **Provider AI:** Free tier Google AI Studio (Gemini Flash) atau Groq (Llama 3) via backend. API Key tidak boleh terekspos di sisi klien/Unity.

---

## 4. Mekanisme Komunikasi Data
* **Sinkronisasi Lobby & Input:** Komunikasi real-time antara HP murid, server backend, dan Unity di layar guru menggunakan WebSocket (Pusher / Laravel Reverb) atau polling AJAX ringan.
* **Bridge Unity-Web:** Menggunakan library bridge bawaan Unity WebGL (`.jslib`) untuk menerima event input jawaban dari server web dan mentrigger animasi pertarungan.

---

## 5. Roadmap Implementasi (Next Steps)
1. Setup database schema (Rooms, Questions, Options, Explanations, Participants, Answers).
2. Setup integrasi API AI di backend untuk *generate* soal kuis beserta penjelasan untuk opsi salah.
3. Buat UI Controller responsif untuk HP murid (HTML/Tailwind).
4. Buat halaman Lobby Guru & integrasikan event WebSocket/polling.
5. Hubungkan input jawaban dari web ke build Unity WebGL via JavaScript bridge.