/*
 * BANK SOAL — silakan edit / tambah sendiri.
 * Format: { k: "kategori", q: "pertanyaan", o: ["A","B","C","D"], a: indexJawabanBenar (mulai dari 0) }
 * Urutan pilihan jawaban diacak otomatis saat tampil.
 */
window.QUESTIONS = [
  // ---------------- Matematika
  { k: "Matematika", q: "Hasil dari 15 × 12 adalah …", o: ["170", "180", "190", "160"], a: 1 },
  { k: "Matematika", q: "Hasil dari (−8) + 15 − 4 adalah …", o: ["−3", "11", "3", "19"], a: 2 },
  { k: "Matematika", q: "Hasil dari 3/4 + 1/4 adalah …", o: ["4/8", "1", "3/16", "2"], a: 1 },
  { k: "Matematika", q: "Keliling persegi dengan sisi 9 cm adalah …", o: ["18 cm", "27 cm", "36 cm", "81 cm"], a: 2 },
  { k: "Matematika", q: "Luas lingkaran dengan jari-jari 7 cm (π = 22/7) adalah …", o: ["44 cm²", "49 cm²", "154 cm²", "308 cm²"], a: 2 },
  { k: "Matematika", q: "Nilai x dari 2x + 6 = 20 adalah …", o: ["5", "7", "10", "13"], a: 1 },
  { k: "Matematika", q: "FPB dari 12 dan 18 adalah …", o: ["3", "6", "9", "36"], a: 1 },
  { k: "Matematika", q: "Manakah yang merupakan bilangan prima?", o: ["21", "27", "29", "33"], a: 2 },
  { k: "Matematika", q: "√169 = …", o: ["12", "13", "14", "15"], a: 1 },
  { k: "Matematika", q: "Jumlah ketiga sudut dalam sebuah segitiga adalah …", o: ["90°", "180°", "270°", "360°"], a: 1 },
  { k: "Matematika", q: "25% dari 240 adalah …", o: ["50", "60", "80", "120"], a: 1 },
  { k: "Matematika", q: "Volume kubus dengan panjang rusuk 5 cm adalah …", o: ["25 cm³", "75 cm³", "125 cm³", "150 cm³"], a: 2 },
  { k: "Matematika", q: "Segitiga siku-siku punya sisi tegak 3 cm dan 4 cm. Panjang sisi miringnya …", o: ["5 cm", "6 cm", "7 cm", "12 cm"], a: 0 },

  // ---------------- IPA
  { k: "IPA", q: "Gas yang dibutuhkan manusia untuk bernapas adalah …", o: ["Nitrogen", "Oksigen", "Karbon dioksida", "Hidrogen"], a: 1 },
  { k: "IPA", q: "Planet yang paling dekat dengan Matahari adalah …", o: ["Venus", "Bumi", "Merkurius", "Mars"], a: 2 },
  { k: "IPA", q: "Organ yang berfungsi memompa darah ke seluruh tubuh adalah …", o: ["Paru-paru", "Jantung", "Hati", "Ginjal"], a: 1 },
  { k: "IPA", q: "Proses tumbuhan membuat makanan dengan bantuan cahaya matahari disebut …", o: ["Respirasi", "Transpirasi", "Fotosintesis", "Fermentasi"], a: 2 },
  { k: "IPA", q: "Satuan gaya dalam SI adalah …", o: ["Joule", "Watt", "Pascal", "Newton"], a: 3 },
  { k: "IPA", q: "Pada tekanan 1 atm, air murni mendidih pada suhu …", o: ["0 °C", "50 °C", "100 °C", "120 °C"], a: 2 },
  { k: "IPA", q: "Lambang unsur kimia untuk Natrium adalah …", o: ["N", "Na", "Ne", "Nm"], a: 1 },
  { k: "IPA", q: "Hewan pemakan tumbuhan disebut …", o: ["Karnivora", "Omnivora", "Herbivora", "Insektivora"], a: 2 },
  { k: "IPA", q: "Alat optik untuk melihat benda yang sangat kecil adalah …", o: ["Teleskop", "Mikroskop", "Periskop", "Kaleidoskop"], a: 1 },
  { k: "IPA", q: "Bagian sel yang mengatur seluruh kegiatan sel adalah …", o: ["Inti sel", "Membran sel", "Vakuola", "Dinding sel"], a: 0 },
  { k: "IPA", q: "Rumus kimia air adalah …", o: ["CO₂", "O₂", "H₂O", "NaCl"], a: 2 },
  { k: "IPA", q: "Mobil menempuh 120 km dalam 2 jam. Kecepatannya adalah …", o: ["40 km/jam", "60 km/jam", "120 km/jam", "240 km/jam"], a: 1 },

  // ---------------- IPS
  { k: "IPS", q: "Proklamasi Kemerdekaan Indonesia dibacakan pada tanggal …", o: ["17 Agustus 1945", "1 Juni 1945", "28 Oktober 1928", "10 November 1945"], a: 0 },
  { k: "IPS", q: "Samudra terluas di dunia adalah …", o: ["Atlantik", "Hindia", "Arktik", "Pasifik"], a: 3 },
  { k: "IPS", q: "Presiden pertama Republik Indonesia adalah …", o: ["Soeharto", "Ir. Soekarno", "B.J. Habibie", "Abdurrahman Wahid"], a: 1 },
  { k: "IPS", q: "Lambang sila pertama Pancasila adalah …", o: ["Bintang", "Rantai", "Pohon beringin", "Kepala banteng"], a: 0 },
  { k: "IPS", q: "Benua terbesar di dunia adalah …", o: ["Afrika", "Asia", "Amerika", "Eropa"], a: 1 },
  { k: "IPS", q: "Selat yang memisahkan Pulau Jawa dan Pulau Sumatra adalah …", o: ["Selat Bali", "Selat Makassar", "Selat Sunda", "Selat Malaka"], a: 2 },
  { k: "IPS", q: "Sumpah Pemuda diikrarkan pada tahun …", o: ["1908", "1928", "1945", "1950"], a: 1 },
  { k: "IPS", q: "Mata uang negara Jepang adalah …", o: ["Won", "Yuan", "Yen", "Baht"], a: 2 },
  { k: "IPS", q: "Garis khayal yang membagi bumi menjadi belahan utara dan selatan adalah …", o: ["Garis bujur", "Khatulistiwa", "Garis tanggal", "Meridian"], a: 1 },

  // ---------------- Bahasa Indonesia
  { k: "B. Indonesia", q: "Antonim (lawan kata) dari 'rajin' adalah …", o: ["Giat", "Tekun", "Malas", "Ulet"], a: 2 },
  { k: "B. Indonesia", q: "Sinonim (persamaan kata) dari 'indah' adalah …", o: ["Buruk", "Cantik", "Kotor", "Besar"], a: 1 },
  { k: "B. Indonesia", q: "Penulisan kata baku yang benar adalah …", o: ["apotik", "apotek", "aphotek", "apotèk"], a: 1 },
  { k: "B. Indonesia", q: "Kalimat 'Ia bagai singa di medan perang' menggunakan majas …", o: ["Hiperbola", "Personifikasi", "Simile", "Metafora"], a: 2 },
  { k: "B. Indonesia", q: "Gagasan pokok sebuah paragraf biasanya terdapat pada …", o: ["Kalimat utama", "Judul buku", "Kata terakhir", "Tanda baca"], a: 0 },
  { k: "B. Indonesia", q: "Kata dasar 'tulis' diberi awalan me- menjadi …", o: ["mentulis", "metulis", "menulis", "menullis"], a: 2 },

  // ---------------- Bahasa Inggris
  { k: "B. Inggris", q: "'Book' dalam bahasa Indonesia berarti …", o: ["Buku", "Pena", "Meja", "Tas"], a: 0 },
  { k: "B. Inggris", q: "Past tense dari kata 'go' adalah …", o: ["goed", "gone", "went", "going"], a: 2 },
  { k: "B. Inggris", q: "She ___ to school every day.", o: ["go", "goes", "going", "gone"], a: 1 },
  { k: "B. Inggris", q: "Lawan kata dari 'big' adalah …", o: ["Tall", "Small", "Long", "Fast"], a: 1 },
  { k: "B. Inggris", q: "Jawaban yang tepat untuk ucapan 'Thank you' adalah …", o: ["Good night", "I'm sorry", "You're welcome", "See you"], a: 2 },
  { k: "B. Inggris", q: "Bentuk jamak (plural) dari 'child' adalah …", o: ["childs", "childes", "children", "childrens"], a: 2 }
];
