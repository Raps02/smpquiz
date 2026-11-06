// Adapter soal: mengubah berbagai bentuk JSON soal dari website (Laravel, dll.) menjadi
// { id, type: 'pg' | 'isian', text, options[], correct, answers[], image }.
// Mengenali nama kolom umum berbahasa Indonesia dan Inggris.

const TEXT_KEYS = ['question', 'pertanyaan', 'soal', 'text', 'question_text', 'title', 'prompt', 'teks'];
const OPTION_LIST_KEYS = ['options', 'choices', 'pilihan', 'opsi', 'jawaban_pilihan', 'answers_list'];
const CORRECT_KEYS = ['correct', 'correct_answer', 'correctAnswer', 'answer', 'kunci', 'kunci_jawaban', 'jawaban_benar', 'jawaban', 'correct_option', 'correctIndex', 'correct_index', 'key'];
const IMAGE_KEYS = ['image', 'image_url', 'gambar', 'img', 'picture'];
const LETTERS = 'abcdefgh';

const first = (obj, keys) => {
  for (const k of keys) if (obj[k] !== undefined && obj[k] !== null && obj[k] !== '') return obj[k];
  return undefined;
};
const clean = (v) => String(v ?? '').replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();
const norm = (v) => clean(v).toLowerCase().replace(/[.,;:!?'"`]/g, '');

/** Ambil array soal dari berbagai pembungkus respons. */
export function unwrap(payload) {
  if (Array.isArray(payload)) return payload;
  if (!payload || typeof payload !== 'object') return [];
  for (const k of ['questions', 'soal', 'data', 'items', 'results']) {
    if (Array.isArray(payload[k])) return payload[k];
    if (payload[k] && typeof payload[k] === 'object') {
      const inner = unwrap(payload[k]);
      if (inner.length) return inner;
    }
  }
  return [];
}

function optionsOf(q) {
  // 1) array: ['Jakarta', ...] atau [{text, is_correct}, ...]
  const list = first(q, OPTION_LIST_KEYS) ?? (Array.isArray(q.answers) ? q.answers : undefined);
  if (Array.isArray(list)) {
    let correctFromList = -1;
    const opts = list.map((o, i) => {
      if (o && typeof o === 'object') {
        if (o.is_correct === true || o.is_correct === 1 || o.is_correct === '1' || o.correct === true || o.benar === true || o.benar === 1) correctFromList = i;
        return clean(o.text ?? o.option ?? o.option_text ?? o.label ?? o.jawaban ?? o.answer ?? o.value ?? o.isi);
      }
      return clean(o);
    });
    return { opts, correctFromList, letterKeys: null };
  }
  // 2) kolom per pilihan: option_a / pilihan_a / opsi_a / a ...
  for (const prefix of ['option_', 'pilihan_', 'opsi_', 'jawaban_', 'choice_', '']) {
    const keys = [];
    for (const L of LETTERS) {
      const k = Object.keys(q).find((x) => x.toLowerCase() === `${prefix}${L}`);
      if (k && q[k] !== null && q[k] !== '') keys.push([L, k]);
    }
    if (keys.length >= 2) return { opts: keys.map(([, k]) => clean(q[k])), correctFromList: -1, letterKeys: keys.map(([L]) => L) };
  }
  return { opts: [], correctFromList: -1, letterKeys: null };
}

function correctIndex(raw, opts, letterKeys, correctBase) {
  if (raw === undefined) return -1;
  if (typeof raw === 'number' || (/^\d+$/.test(String(raw).trim()))) {
    const n = Number(raw) - correctBase;
    return n >= 0 && n < opts.length ? n : -1;
  }
  const s = String(raw).trim();
  // huruf "A", "b", "option_c", "pilihan_d"
  const m = s.toLowerCase().match(/^(?:option_|pilihan_|opsi_|jawaban_)?([a-h])\)?\.?$/);
  if (m) {
    const L = m[1];
    const idx = letterKeys ? letterKeys.indexOf(L) : LETTERS.indexOf(L);
    if (idx >= 0 && idx < opts.length) return idx;
  }
  // teks jawaban
  const target = norm(s);
  return opts.findIndex((o) => norm(o) === target);
}

/**
 * @param {Array|object} payload data mentah
 * @param {{correctBase?: 0|1, shuffleOptions?: boolean}} opts
 * @returns {{ questions: Array, skipped: number }}
 */
export function normalizeQuestions(payload, { correctBase = 0, shuffleOptions = true } = {}) {
  const out = [];
  let skipped = 0;
  unwrap(payload).forEach((q, i) => {
    if (!q || typeof q !== 'object') return skipped++;
    const text = clean(first(q, TEXT_KEYS));
    if (!text) return skipped++;
    const id = q.id ?? q.question_id ?? q.soal_id ?? i + 1;
    const image = first(q, IMAGE_KEYS) ?? null;
    const { opts, correctFromList, letterKeys } = optionsOf(q);
    const rawCorrect = first(q, CORRECT_KEYS);
    const type = String(q.type ?? q.tipe ?? q.jenis ?? '').toLowerCase();
    const isIsian = ['isian', 'essay', 'short', 'short_answer', 'text', 'fill'].includes(type) || opts.filter(Boolean).length < 2;

    if (isIsian) {
      const source = rawCorrect ?? (Array.isArray(q.answers) ? q.answers : undefined);
      const answers = (Array.isArray(source) ? source : String(source ?? '').split(/[;|]/)).map((a) => clean(a && typeof a === 'object' ? a.text ?? a.answer ?? a.jawaban : a)).filter(Boolean);
      if (!answers.length) return skipped++;
      out.push({ id, type: 'isian', text, answers, image });
      return;
    }
    const options = opts.filter((o, k) => o || k < 2);
    let correct = correctFromList >= 0 ? correctFromList : correctIndex(Array.isArray(rawCorrect) ? rawCorrect[0] : rawCorrect, options, letterKeys, correctBase);
    if (correct < 0 || !options[correct]) return skipped++;
    if (shuffleOptions) {
      const order = options.map((_, k) => k).sort(() => Math.random() - 0.5);
      const shuffled = order.map((k) => options[k]);
      correct = order.indexOf(correct);
      out.push({ id, type: 'pg', text, options: shuffled, correct, image });
    } else {
      out.push({ id, type: 'pg', text, options, correct, image });
    }
  });
  return { questions: out, skipped };
}

/** Pemeriksaan jawaban isian: abaikan huruf besar/kecil, spasi ganda, dan tanda baca. */
export function isianMatches(value, answers) {
  const v = norm(value);
  return answers.some((a) => norm(a) === v);
}

export const DEMO_QUESTIONS = [
  { question: 'Hasil dari 12 × 8 adalah ...', options: ['96', '86', '108', '92'], correct_answer: 'A' },
  { question: 'Ibu kota Indonesia saat ini (IKN) terletak di provinsi ...', options: ['Kalimantan Timur', 'Jawa Barat', 'Kalimantan Selatan', 'Sulawesi Selatan'], correct_answer: 'Kalimantan Timur' },
  { question: 'Planet terbesar di tata surya adalah ...', option_a: 'Bumi', option_b: 'Jupiter', option_c: 'Saturnus', option_d: 'Mars', correct_answer: 'b' },
  { question: 'Rumus kimia air adalah ...', type: 'isian', answer: 'H2O;H₂O' },
  { question: 'Organel tempat fotosintesis adalah ...', options: ['Mitokondria', 'Kloroplas', 'Ribosom', 'Nukleus'], correct: 1 },
  { question: 'Sila ketiga Pancasila adalah ...', options: ['Persatuan Indonesia', 'Ketuhanan Yang Maha Esa', 'Kemanusiaan yang adil dan beradab', 'Keadilan sosial bagi seluruh rakyat Indonesia'], correct: 0 },
  { question: 'Bahasa Inggris dari "kucing" adalah ...', options: ['Dog', 'Cat', 'Bird', 'Fish'], correct_answer: 'Cat' },
  { question: 'Nilai x dari 3x + 5 = 20 adalah ...', options: ['5', '6', '4', '15'], correct_answer: 'A' },
  { question: 'Alat untuk mengukur suhu adalah ...', options: ['Termometer', 'Barometer', 'Neraca', 'Mistar'], correct_answer: 'A' },
  { question: 'Kombinasi tombol untuk menyalin teks adalah ...', options: ['Ctrl + C', 'Ctrl + V', 'Ctrl + X', 'Ctrl + Z'], correct_answer: 'A' },
  { question: 'Jumlah pemain bola voli dalam satu tim di lapangan adalah ...', options: ['6 orang', '5 orang', '7 orang', '11 orang'], correct_answer: 'A' },
  { question: 'Hasil dari 2³ adalah ...', type: 'isian', answer: '8' },
  { question: 'Tari Saman berasal dari daerah ...', options: ['Aceh', 'Bali', 'Papua', 'Jawa Barat'], correct_answer: 'A' },
  { question: 'Proklamasi kemerdekaan Indonesia dibacakan pada tanggal ...', options: ['17 Agustus 1945', '18 Agustus 1945', '1 Juni 1945', '28 Oktober 1928'], correct_answer: 'A' },
  { question: 'Satuan SI untuk gaya adalah ...', options: ['Newton', 'Joule', 'Watt', 'Pascal'], correct_answer: 'A' },
  { question: 'Luas persegi dengan sisi 9 cm adalah ... cm²', options: ['81', '36', '18', '72'], correct_answer: 'A' },
];
