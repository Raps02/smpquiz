// Test suite for new parser
function detectColumns(row) {
    const map = { q: -1, a: -1, expA: -1, b: -1, expB: -1, c: -1, expC: -1, d: -1, expD: -1, key: -1, duration: -1, expGeneral: -1 };
    row.forEach((cell, idx) => {
        const h = String(cell || '').trim().toLowerCase();
        if (!h) return;
        if (/pertanyaan|soal|question|deskripsi_soal/i.test(h)) { if (map.q === -1) map.q = idx; }
        else if (/(pilihan[_ ]*a|opsi[_ ]*a|jawaban[_ ]*a|^a$)/i.test(h)) { if (map.a === -1) map.a = idx; }
        else if (/(penjelasan[_ ]*a|pembahasan[_ ]*a|alasan[_ ]*a)/i.test(h)) { if (map.expA === -1) map.expA = idx; }
        else if (/(pilihan[_ ]*b|opsi[_ ]*b|jawaban[_ ]*b|^b$)/i.test(h)) { if (map.b === -1) map.b = idx; }
        else if (/(penjelasan[_ ]*b|pembahasan[_ ]*b|alasan[_ ]*b)/i.test(h)) { if (map.expB === -1) map.expB = idx; }
        else if (/(pilihan[_ ]*c|opsi[_ ]*c|jawaban[_ ]*c|^c$)/i.test(h)) { if (map.c === -1) map.c = idx; }
        else if (/(penjelasan[_ ]*c|pembahasan[_ ]*c|alasan[_ ]*c)/i.test(h)) { if (map.expC === -1) map.expC = idx; }
        else if (/(pilihan[_ ]*d|opsi[_ ]*d|jawaban[_ ]*d|^d$)/i.test(h)) { if (map.d === -1) map.d = idx; }
        else if (/(penjelasan[_ ]*d|pembahasan[_ ]*d|alasan[_ ]*d)/i.test(h)) { if (map.expD === -1) map.expD = idx; }
        else if (/(kunci|jawaban_benar|correct|key)/i.test(h)) { if (map.key === -1) map.key = idx; }
        else if (/(durasi|timer|waktu|second|detik)/i.test(h)) { if (map.duration === -1) map.duration = idx; }
        else if (/(penjelasan|pembahasan|feedback)/i.test(h)) { if (map.expGeneral === -1) map.expGeneral = idx; }
    });
    return map;
}

// Test 1: Standard 12-column template
const t1 = ['Nomor', 'Pertanyaan', 'Pilihan_A', 'Penjelasan_A', 'Pilihan_B', 'Penjelasan_B', 'Pilihan_C', 'Penjelasan_C', 'Pilihan_D', 'Penjelasan_D', 'Kunci_Jawaban', 'Durasi_Detik'];
console.log('Test 1 (12 cols template):', detectColumns(t1));

// Test 2: Standard Indonesian 7-column teacher format
const t2 = ['No', 'Soal', 'A', 'B', 'C', 'D', 'Kunci'];
console.log('Test 2 (7 cols teacher format):', detectColumns(t2));

// Test 3: Indonesian 6-column format (without No)
const t3 = ['Pertanyaan', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Jawaban'];
console.log('Test 3 (6 cols format):', detectColumns(t3));

// Test 4: Format with single Pembahasan
const t4 = ['No', 'Pertanyaan', 'Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D', 'Kunci', 'Pembahasan'];
console.log('Test 4 (8 cols with Pembahasan):', detectColumns(t4));
