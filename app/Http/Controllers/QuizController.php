<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\Subject;
use App\Notifications\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuizController extends Controller
{
    /**
     * Tampilkan halaman Bank Soal
     */
    public function index(Request $request)
    {
        $currentUser = Auth::user();
        $userId = Auth::id();

        $status = $request->get('status', 'active');

        // Hitung total aktif & total arsip
        $baseQuery = Quiz::query();
        if (! $currentUser || $currentUser->role !== 'admin' || $request->get('scope') !== 'all') {
            $baseQuery->where('user_id', $userId);
        }

        $activeCount = (clone $baseQuery)->count();
        $archivedCount = (clone $baseQuery)->onlyTrashed()->count();

        $query = ($status === 'archived')
            ? (clone $baseQuery)->onlyTrashed()->withCount('questions')->latest('deleted_at')
            : (clone $baseQuery)->withCount('questions')->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('topic', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('subject') && $request->subject !== 'all') {
            $subjectFilter = trim($request->subject);
            $query->where('subject', 'like', "%{$subjectFilter}%");
        }

        $quizzes = $query->get();

        if (! $currentUser || $currentUser->role === 'admin') {
            $subjects = Subject::orderBy('name')->get();
        } else {
            $subjects = $currentUser->approvedSubjects()->orderBy('name')->get();
        }

        return view('quiz.index', compact('quizzes', 'status', 'activeCount', 'archivedCount', 'subjects'));
    }

    /**
     * Arsipkan paket soal (Soft Delete dengan batas 30 hari).
     */
    public function destroy(Quiz $quiz)
    {
        $currentUser = Auth::user();
        if ($quiz->user_id !== $currentUser->id && $currentUser->role !== 'admin') {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menghapus paket soal ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus paket soal ini.');
        }

        $title = $quiz->title;
        $quiz->delete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Paket soal '{$title}' berhasil dipindahkan ke Kotak Arsip. Data akan disimpan selama 30 hari sebelum dihapus permanen.",
            ]);
        }

        return redirect()->route('quiz.index')->with('success', "Paket soal '{$title}' berhasil diarsipkan. Soal tersimpan di Kotak Arsip selama 30 hari.");
    }

    /**
     * Pulihkan paket soal dari Kotak Arsip.
     */
    public function restore($id)
    {
        $quiz = Quiz::onlyTrashed()->findOrFail($id);
        $currentUser = Auth::user();
        if ($quiz->user_id !== $currentUser->id && $currentUser->role !== 'admin') {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk memulihkan paket soal ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk memulihkan paket soal ini.');
        }

        $title = $quiz->title;
        $quiz->restore();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Paket soal '{$title}' berhasil dipulihkan kembali ke Bank Soal Aktif!",
            ]);
        }

        return redirect()->route('quiz.index', ['status' => 'archived'])->with('success', "Paket soal '{$title}' berhasil dipulihkan kembali ke Bank Soal!");
    }

    /**
     * Hapus permanen paket soal dari Kotak Arsip.
     */
    public function forceDelete($id)
    {
        $quiz = Quiz::onlyTrashed()->findOrFail($id);
        $currentUser = Auth::user();
        if ($quiz->user_id !== $currentUser->id && $currentUser->role !== 'admin') {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menghapus permanen paket soal ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus permanen paket soal ini.');
        }

        $title = $quiz->title;
        $quiz->forceDelete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Paket soal '{$title}' telah dihapus secara permanen dari server.",
            ]);
        }

        return redirect()->route('quiz.index', ['status' => 'archived'])->with('success', "Paket soal '{$title}' telah dihapus permanen.");
    }

    /**
     * Tampilkan halaman Editor Soal
     */
    public function create()
    {
        $currentUser = Auth::user();

        if (! $currentUser || $currentUser->role === 'admin') {
            $subjects = Subject::orderBy('name')->get();
        } else {
            $subjects = $currentUser->approvedSubjects()->orderBy('name')->get();
        }

        return view('quiz.create', compact('subjects'));
    }

    /**
     * Simpan paket soal baru ke database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:10'],
            'topic' => ['nullable', 'string', 'max:255'],
            'difficulty' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.pertanyaan' => ['required', 'string'],
            'questions.*.kunci' => ['nullable', 'string'],
            'questions.*.pilihan' => ['required', 'array'],
            'questions.*.gambar' => ['nullable', 'string'],
            'questions.*.image' => ['nullable', 'string'],
            'questions.*.durasi' => ['nullable', 'integer'],
            'questions.*.komponen' => ['nullable', 'string', 'max:20'],
            'questions.*.jawab_klik' => ['nullable', 'boolean'],
        ]);

        $currentUser = Auth::user();
        if ($currentUser && $currentUser->role === 'guru') {
            $approvedSubjectNames = $currentUser->approvedSubjects()->pluck('name')->toArray();
            if (! empty($approvedSubjectNames)) {
                if ($request->filled('subject') && ! in_array($request->subject, $approvedSubjectNames)) {
                    if ($request->wantsJson() || $request->ajax()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Mata pelajaran yang dipilih tidak sesuai dengan bidang studi yang Anda ampu.',
                        ], 422);
                    }

                    return back()->withErrors(['subject' => 'Mata pelajaran yang dipilih tidak sesuai dengan bidang studi yang Anda ampu.'])->withInput();
                }
                if (! $request->filled('subject')) {
                    $validated['subject'] = $approvedSubjectNames[0];
                }
            }
        }

        return DB::transaction(function () use ($validated, $request, $currentUser) {
            $quiz = Quiz::create([
                'user_id' => Auth::id(),
                'title' => $validated['title'],
                'subject' => $validated['subject'] ?? 'umum',
                'grade' => $validated['grade'] ?? '7',
                'topic' => $validated['topic'] ?? $validated['title'],
                'difficulty' => $validated['difficulty'] ?? 'Sedang',
                'description' => $validated['description'] ?? null,
                'duration_per_question' => 20,
            ]);

            foreach ($validated['questions'] as $idx => $q) {
                $explanation = null;
                if (! empty($q['pilihan']) && is_array($q['pilihan'])) {
                    foreach ($q['pilihan'] as $opt) {
                        if (($opt['kode'] ?? '') === ($q['kunci'] ?? 'A') && ! empty($opt['penjelasan'])) {
                            $explanation = $opt['penjelasan'];
                            break;
                        }
                    }
                }

                $pcTag = Question::normalizePcTag($q['komponen'] ?? null, $q['jawab_klik'] ?? false);

                Question::create([
                    'quiz_id' => $quiz->id,
                    'question' => $q['pertanyaan'],
                    // Keamanan: hanya URL gambar yang aman (anti stored-XSS lewat atribut src / skema javascript:)
                    'image' => $this->sanitizeQuestionImage($q['gambar'] ?? $q['image'] ?? null),
                    'options' => $q['pilihan'],
                    'correct_answer' => $q['kunci'] ?? 'A',
                    'explanation' => $explanation,
                    'duration' => $q['durasi'] ?? 20,
                    'order' => $idx + 1,
                    'pc_component' => $pcTag[0],
                    'pc_click' => $pcTag[1],
                ]);
            }

            if ($currentUser) {
                try {
                    $currentUser->notify(new AppNotification(
                        title: 'Paket Kuis Disimpan',
                        message: "Paket kuis \"{$quiz->title}\" berhasil ditambahkan ke Bank Soal.",
                        url: route('quiz.index'),
                        type: 'success',
                        icon: 'book-open'
                    ));
                } catch (\Throwable $e) {
                    // Abaikan jika tabel notifikasi belum di-migrate
                }
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "Paket soal '{$quiz->title}' berhasil disimpan ke database!",
                    'quiz_id' => $quiz->id,
                    'redirect' => route('quiz.index'),
                ]);
            }

            return redirect()->route('quiz.index')->with('success', "Paket soal '{$quiz->title}' berhasil disimpan!");
        });
    }

    /**
     * Tampilkan halaman Editor Soal untuk mengubah kuis yang ada.
     */
    public function edit(Quiz $quiz)
    {
        $currentUser = Auth::user();

        if ($quiz->user_id !== $currentUser->id && $currentUser->role !== 'admin') {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit paket soal ini.');
        }

        if (! $currentUser || $currentUser->role === 'admin') {
            $subjects = Subject::orderBy('name')->get();
        } else {
            $subjects = $currentUser->approvedSubjects()->orderBy('name')->get();
        }

        $quiz->load(['questions' => function ($query) {
            $query->orderBy('order');
        }]);

        return view('quiz.create', [
            'subjects' => $subjects,
            'quiz' => $quiz,
            'isEdit' => true,
        ]);
    }

    /**
     * Perbarui paket soal beserta butir-butir pertanyaannya.
     */
    public function update(Request $request, Quiz $quiz)
    {
        $currentUser = Auth::user();

        if ($quiz->user_id !== $currentUser->id && $currentUser->role !== 'admin') {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk mengubah paket soal ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah paket soal ini.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:10'],
            'topic' => ['nullable', 'string', 'max:255'],
            'difficulty' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.pertanyaan' => ['required', 'string'],
            'questions.*.kunci' => ['nullable', 'string'],
            'questions.*.pilihan' => ['required', 'array'],
            'questions.*.gambar' => ['nullable', 'string'],
            'questions.*.image' => ['nullable', 'string'],
            'questions.*.durasi' => ['nullable', 'integer'],
            'questions.*.komponen' => ['nullable', 'string', 'max:20'],
            'questions.*.jawab_klik' => ['nullable', 'boolean'],
        ]);

        $currentUser = Auth::user();
        if ($currentUser && $currentUser->role === 'guru') {
            $approvedSubjectNames = $currentUser->approvedSubjects()->pluck('name')->toArray();
            if (! empty($approvedSubjectNames)) {
                if ($request->filled('subject') && ! in_array($request->subject, $approvedSubjectNames)) {
                    if ($request->wantsJson() || $request->ajax()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Mata pelajaran yang dipilih tidak sesuai dengan bidang studi yang Anda ampu.',
                        ], 422);
                    }

                    return back()->withErrors(['subject' => 'Mata pelajaran yang dipilih tidak sesuai dengan bidang studi yang Anda ampu.'])->withInput();
                }
                if (! $request->filled('subject')) {
                    $validated['subject'] = $approvedSubjectNames[0];
                }
            }
        }

        return DB::transaction(function () use ($validated, $request, $quiz, $currentUser) {
            $quiz->update([
                'title' => $validated['title'],
                'subject' => $validated['subject'] ?? $quiz->subject,
                'grade' => $validated['grade'] ?? $quiz->grade ?? '7',
                'topic' => $validated['topic'] ?? $validated['title'],
                'difficulty' => $validated['difficulty'] ?? $quiz->difficulty ?? 'Sedang',
                'description' => $validated['description'] ?? $quiz->description,
            ]);

            // Hapus butir soal lama dan simpan butir soal yang telah diperbarui
            $quiz->questions()->delete();

            foreach ($validated['questions'] as $idx => $q) {
                $explanation = null;
                if (! empty($q['pilihan']) && is_array($q['pilihan'])) {
                    foreach ($q['pilihan'] as $opt) {
                        if (($opt['kode'] ?? '') === ($q['kunci'] ?? 'A') && ! empty($opt['penjelasan'])) {
                            $explanation = $opt['penjelasan'];
                            break;
                        }
                    }
                }

                $pcTag = Question::normalizePcTag($q['komponen'] ?? null, $q['jawab_klik'] ?? false);

                Question::create([
                    'quiz_id' => $quiz->id,
                    'question' => $q['pertanyaan'],
                    // Keamanan: hanya URL gambar yang aman (anti stored-XSS lewat atribut src / skema javascript:)
                    'image' => $this->sanitizeQuestionImage($q['gambar'] ?? $q['image'] ?? null),
                    'options' => $q['pilihan'],
                    'correct_answer' => $q['kunci'] ?? 'A',
                    'explanation' => $explanation,
                    'duration' => $q['durasi'] ?? 20,
                    'order' => $idx + 1,
                    'pc_component' => $pcTag[0],
                    'pc_click' => $pcTag[1],
                ]);
            }

            if ($currentUser) {
                try {
                    $currentUser->notify(new AppNotification(
                        title: 'Paket Kuis Diperbarui',
                        message: "Paket kuis \"{$quiz->title}\" berhasil diperbarui di Bank Soal.",
                        url: route('quiz.index'),
                        type: 'success',
                        icon: 'book-open'
                    ));
                } catch (\Throwable $e) {
                    // Abaikan jika tabel notifikasi belum di-migrate
                }
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "Paket soal '{$quiz->title}' berhasil diperbarui!",
                    'quiz_id' => $quiz->id,
                    'redirect' => route('quiz.index'),
                ]);
            }

            return redirect()->route('quiz.index')->with('success', "Paket soal '{$quiz->title}' berhasil diperbarui!");
        });
    }

    /**
     * Download format contoh Excel/CSV untuk mempermudah guru mengimpor soal
     */
    public function downloadExcelTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="format-contoh-soal-kuis-smp.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM untuk memastikan dibuka sempurna di Microsoft Excel Windows
            fwrite($handle, "\xEF\xBB\xBF");

            // Header kolom
            fputcsv($handle, [
                'Nomor',
                'Pertanyaan',
                'Gambar_URL',
                'Pilihan_A',
                'Penjelasan_A',
                'Pilihan_B',
                'Penjelasan_B',
                'Pilihan_C',
                'Penjelasan_C',
                'Pilihan_D',
                'Penjelasan_D',
                'Kunci_Jawaban',
                'Durasi_Detik',
                'Komponen_PC',   // opsional, untuk game PC 3D Lab (mis. CPU, RAM, VGA, PSU)
                'Jawab_Klik',    // opsional: Ya = siswa menjawab dengan mengklik komponen 3D
            ]);

            // Baris Contoh 1: Matematika SMP
            fputcsv($handle, [
                1,
                'Hasil dari (-12) + 7 × (-3) adalah...',
                '', // Gambar_URL (Opsional)
                '-33',
                'Tepat sekali! Perkalian dihitung terlebih dahulu: 7 × (-3) = -21, lalu (-12) + (-21) = -33.',
                '-9',
                'Kurang tepat. Ingat aturan derajat operasi: hitung perkalian sebelum penjumlahan ya!',
                '9',
                'Belum tepat. Hasil perkalian bilangan positif dan negatif adalah bilangan negatif.',
                '33',
                'Kurang tepat. Perhatikan tanda minus pada (-12) dan hasil kali negatifnya.',
                'A',
                20,
            ]);

            // Baris Contoh 2: IPA Fisika SMP (Dengan contoh URL Gambar)
            fputcsv($handle, [
                2,
                'Sebuah benda akan tetap diam atau bergerak lurus beraturan jika resultan gaya yang bekerja sama dengan nol. Pernyataan ini merupakan bunyi...',
                '',
                'Hukum Newton I',
                'Tepat sekali! Ini adalah Hukum Kelembaman atau Hukum Newton I.',
                'Hukum Newton II',
                'Kurang tepat. Hukum Newton II berbunyi percepatan sebanding dengan gaya (F = m × a).',
                'Hukum Newton III',
                'Kurang tepat. Hukum Newton III membahas aksi dan reaksi (F aksi = -F reaksi).',
                'Hukum Pascal',
                'Belum tepat. Hukum Pascal berkaitan dengan tekanan zat cair di ruang tertutup.',
                'A',
                20,
            ]);

            // Baris Contoh 3: Bahasa Inggris SMP
            fputcsv($handle, [
                3,
                'Edo: "Good morning, Siti! How are you doing today?" Siti: "..., Edo! I am doing great."',
                '',
                'Good night',
                'Kurang tepat. "Good night" digunakan saat akan tidur atau berpisah di malam hari.',
                'Good evening',
                'Kurang tepat. "Good evening" dipakai untuk menyapa di petang hari.',
                'Good morning',
                'Tepat sekali! Edo menyapa di pagi hari dengan "Good morning", maka Siti membalas dengan ungkapan yang sama.',
                'Goodbye',
                'Kurang tepat. "Goodbye" adalah ungkapan berpamitan/perpisahan.',
                'C',
                15,
            ]);

            // Baris Contoh 4: IPA Biologi SMP
            fputcsv($handle, [
                4,
                'Organ tubuh manusia yang berfungsi utama memompa darah ke seluruh tubuh adalah...',
                '',
                'Paru-paru',
                'Kurang tepat. Paru-paru berfungsi untuk pertukaran gas oksigen dan karbon dioksida.',
                'Jantung',
                'Tepat sekali! Jantung memompa darah kaya oksigen ke seluruh tubuh.',
                'Hati',
                'Belum tepat. Hati berperan dalam proses metabolisme dan menetralkan racun.',
                'Ginjal',
                'Kurang tepat. Ginjal berfungsi menyaring darah dan memproduksi urine.',
                'B',
                20,
            ]);

            // Baris Contoh 5: PAI SMP
            fputcsv($handle, [
                5,
                'Bersuci dari hadas kecil dilakukan dengan cara...',
                '',
                'Mandi wajib',
                'Kurang tepat. Mandi wajib dilakukan untuk menyucikan diri dari hadas besar.',
                'Wudhu atau tayammum',
                'Tepat sekali! Hadas kecil disucikan dengan berwudhu atau tayammum jika tidak ada air.',
                'Istinja saja',
                'Belum lengkap. Istinja membersihkan najis buang air, namun belum menyucikan hadas kecil untuk shalat.',
                'Membasuh kaki saja',
                'Kurang tepat. Wudhu harus dilakukan dengan rukun-rukun yang lengkap.',
                'B',
                20,
            ]);

            // Baris Contoh PC 3D Lab: soal dijawab dengan mengklik komponen 3D
            fputcsv($handle, [
                6,
                'Komponen yang berfungsi sebagai "otak" komputer adalah...',
                '',
                'CPU (Prosesor)',
                'Tepat! CPU menjalankan instruksi program dan melakukan perhitungan.',
                'RAM',
                'Kurang tepat. RAM adalah memori kerja sementara.',
                'PSU',
                'Kurang tepat. PSU menyediakan daya listrik.',
                'VGA',
                'Kurang tepat. VGA memproses tampilan grafis.',
                'A',
                20,
                'CPU',
                'Ya',
            ]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Endpoint API Generator Soal AI (Grounded Gemini Prompt Specification)
     * Mengikuti panduan rulesmembuatsoal.md
     */
    public function aiGenerate(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string',
            'topic' => 'required|string',
            'notes' => 'nullable|string',
            'reference_material' => 'nullable|string',
            'question_count' => 'required|integer|min:1|max:20',
            'difficulty' => 'required|string|in:Mudah,Sedang,Menantang',
        ]);

        $currentUser = Auth::user();
        if ($currentUser && $currentUser->role === 'guru') {
            $approvedSubjectNames = $currentUser->approvedSubjects()->pluck('name')->toArray();
            if (empty($approvedSubjectNames)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda belum memiliki mata pelajaran aktif yang disetujui Administrator.',
                ], 422);
            }
            if (! in_array($validated['subject'], $approvedSubjectNames)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mata pelajaran yang dipilih tidak sesuai dengan bidang studi yang Anda ampu.',
                ], 422);
            }
        }

        $apiKey = config('services.gemini.key') ?? env('GEMINI_API_KEY');
        $model = config('services.gemini.model') ?? env('GEMINI_MODEL', 'gemini-1.5-flash');

        // Jika API Key Gemini disetel di .env / config, panggil Gemini API
        if (! empty($apiKey)) {
            $candidateModels = array_values(array_unique([
                $model,
                'gemini-3.5-flash-lite',
                'gemini-3.1-flash-lite',
                'gemini-flash-latest',
                'gemini-3.8-flash',
            ]));

            $prompt = $this->buildGeminiPrompt(
                $validated['subject'],
                $validated['topic'],
                $validated['notes'] ?? '-',
                $validated['reference_material'] ?? '-',
                $validated['question_count'],
                $validated['difficulty']
            );

            foreach ($candidateModels as $candidateModel) {
                try {
                    $response = Http::withHeaders([
                        'Content-Type' => 'application/json',
                    ])->timeout(25)->post("https://generativelanguage.googleapis.com/v1beta/models/{$candidateModel}:generateContent?key={$apiKey}", [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.3,
                            'responseMimeType' => 'application/json',
                        ],
                    ]);

                    if ($response->successful()) {
                        $jsonResult = $response->json();
                        $rawText = $jsonResult['candidates'][0]['content']['parts'][0]['text'] ?? '[]';
                        // Bersihkan pembungkus markdown ```json jika ada
                        $rawText = trim(preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $rawText));
                        $decoded = json_decode($rawText, true);

                        if (is_array($decoded) && count($decoded) > 0) {
                            return response()->json([
                                'success' => true,
                                'source' => 'gemini-live',
                                'model' => $candidateModel,
                                'questions' => $decoded,
                            ]);
                        }
                    }
                } catch (\Throwable $e) {
                    // Coba model berikutnya jika terjadi error / timeout
                    continue;
                }
            }
        }

        // Generator Cadangan (Offline Template Generator jika Gemini API tidak tersedia)
        $questions = $this->generateContextualQuestions(
            $validated['subject'],
            $validated['topic'],
            $validated['notes'] ?? '',
            $validated['reference_material'] ?? '',
            (int) $validated['question_count'],
            $validated['difficulty']
        );

        return response()->json([
            'success' => true,
            'source' => 'template-fallback',
            'is_fallback' => true,
            'message' => 'Layanan AI Gemini sedang offline atau kuota belum aktif. Soal dibuat menggunakan template kurikulum terstruktur.',
            'questions' => $questions,
        ]);
    }

    /**
     * Endpoint Parser Import Excel / CSV yang diperketat dari ancaman:
     * - CSV / Formula Injection (CWE-1236)
     * - File Injection & Executable scripts
     * - Stored XSS
     * - SSRF / Invalid Image schemes
     * - Resource Exhaustion (DoS / Memory limit)
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'], // Maksimal 2MB, format teks/csv
        ], [
            'file.required' => 'File CSV soal wajib diunggah.',
            'file.file' => 'File yang diunggah tidak valid.',
            'file.mimes' => 'Format file wajib berupa file .csv atau .txt.',
            'file.max' => 'Ukuran file CSV maksimal 2 MB.',
        ]);

        $file = $request->file('file');
        $realPath = $file->getRealPath();

        if (! $realPath || ! is_readable($realPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca file yang diunggah.',
            ], 422);
        }

        // Inspeksi keamanan: Blokir file yang mengandung script PHP, tag eksekusi, atau null-byte
        $sample = file_get_contents($realPath, false, null, 0, 8192);
        if ($sample !== false) {
            if (
                str_contains($sample, '<?php') ||
                str_contains($sample, '<?=') ||
                str_contains($sample, '<%') ||
                str_contains($sample, "\0") ||
                preg_match('/<script\b[^>]*>/i', $sample)
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'File ditolak karena terindikasi mengandung script atau payload yang tidak aman.',
                ], 422);
            }
        }

        $questions = [];

        // Baca file CSV/Text secara streaming
        if (($handle = fopen($realPath, 'r')) !== false) {
            // Hilangkan UTF-8 BOM jika ada
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $hasImageCol = false;
            $rowIndex = 0;
            $maxQuestions = 100; // Batas maksimal butir soal per impor untuk mencegah DoS

            while (($data = fgetcsv($handle, 4000, ',')) !== false) {
                $rowIndex++;

                // Lewati baris kosong
                if (empty($data) || (count($data) === 1 && $data[0] === null)) {
                    continue;
                }

                if ($rowIndex === 1) {
                    $headerRowStr = strtolower(implode(' ', array_filter($data)));
                    if (str_contains($headerRowStr, 'gambar') || str_contains($headerRowStr, 'image') || count($data) >= 13) {
                        $hasImageCol = true;
                    }

                    continue; // Skip header
                }

                if (count($data) < 3 || empty(trim($data[1] ?? ''))) {
                    continue;
                }

                // Stop jika sudah mencapai batas maksimal soal
                if (count($questions) >= $maxQuestions) {
                    break;
                }

                $nomor = (int) ($data[0] ?? count($questions) + 1);
                $pertanyaan = $this->sanitizeCsvField($data[1] ?? '', 1000);

                if (empty($pertanyaan)) {
                    continue;
                }

                if ($hasImageCol) {
                    $gambarRaw = trim($data[2] ?? '');
                    $opsiA = $this->sanitizeCsvField($data[3] ?? '', 255);
                    $penjelasanA = $this->sanitizeCsvField($data[4] ?? 'Pilihan ini belum tepat.', 1000);
                    $opsiB = $this->sanitizeCsvField($data[5] ?? '', 255);
                    $penjelasanB = $this->sanitizeCsvField($data[6] ?? 'Pilihan ini belum tepat.', 1000);
                    $opsiC = $this->sanitizeCsvField($data[7] ?? '', 255);
                    $penjelasanC = $this->sanitizeCsvField($data[8] ?? 'Pilihan ini belum tepat.', 1000);
                    $opsiD = $this->sanitizeCsvField($data[9] ?? '', 255);
                    $penjelasanD = $this->sanitizeCsvField($data[10] ?? 'Pilihan ini belum tepat.', 1000);
                    $kunci = strtoupper(trim($data[11] ?? 'A'));
                    $durasi = (int) ($data[12] ?? 20);
                } else {
                    $gambarRaw = null;
                    $opsiA = $this->sanitizeCsvField($data[2] ?? '', 255);
                    $penjelasanA = $this->sanitizeCsvField($data[3] ?? 'Pilihan ini belum tepat.', 1000);
                    $opsiB = $this->sanitizeCsvField($data[4] ?? '', 255);
                    $penjelasanB = $this->sanitizeCsvField($data[5] ?? 'Pilihan ini belum tepat.', 1000);
                    $opsiC = $this->sanitizeCsvField($data[6] ?? '', 255);
                    $penjelasanC = $this->sanitizeCsvField($data[7] ?? 'Pilihan ini belum tepat.', 1000);
                    $opsiD = $this->sanitizeCsvField($data[8] ?? '', 255);
                    $penjelasanD = $this->sanitizeCsvField($data[9] ?? 'Pilihan ini belum tepat.', 1000);
                    $kunci = strtoupper(trim($data[10] ?? 'A'));
                    $durasi = (int) ($data[11] ?? 20);
                }

                if (! in_array($kunci, ['A', 'B', 'C', 'D'], true)) {
                    $kunci = 'A';
                }

                // Sanitasi dan validasi format URL gambar (anti SSRF & protokol berbahaya)
                $gambar = $this->sanitizeImageUrl($gambarRaw);

                // Batasi durasi soal antara 5 detik sampai 300 detik
                $durasi = max(5, min(300, $durasi));

                $questions[] = [
                    'nomor' => $nomor > 0 ? $nomor : count($questions) + 1,
                    'pertanyaan' => $pertanyaan,
                    'gambar' => $gambar,
                    'durasi' => $durasi,
                    'pilihan' => [
                        [
                            'kode' => 'A',
                            'teks' => $opsiA,
                            'benar' => $kunci === 'A',
                            'penjelasan' => $penjelasanA ?: ($kunci === 'A' ? 'Tepat sekali! Pilihan jawaban ini benar.' : 'Belum tepat.'),
                        ],
                        [
                            'kode' => 'B',
                            'teks' => $opsiB,
                            'benar' => $kunci === 'B',
                            'penjelasan' => $penjelasanB ?: ($kunci === 'B' ? 'Tepat sekali! Pilihan jawaban ini benar.' : 'Belum tepat.'),
                        ],
                        [
                            'kode' => 'C',
                            'teks' => $opsiC,
                            'benar' => $kunci === 'C',
                            'penjelasan' => $penjelasanC ?: ($kunci === 'C' ? 'Tepat sekali! Pilihan jawaban ini benar.' : 'Belum tepat.'),
                        ],
                        [
                            'kode' => 'D',
                            'teks' => $opsiD,
                            'benar' => $kunci === 'D',
                            'penjelasan' => $penjelasanD ?: ($kunci === 'D' ? 'Tepat sekali! Pilihan jawaban ini benar.' : 'Belum tepat.'),
                        ],
                    ],
                ];
            }
            fclose($handle);
        }

        if (empty($questions)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ditemukan butir soal valid dalam file. Pastikan menggunakan format template CSV yang disediakan.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => count($questions).' butir soal berhasil diimpor dengan aman dari file!',
            'questions' => $questions,
        ]);
    }

    /**
     * Sanitasi nilai kolom teks CSV:
     * 1. Menghapus tag HTML (Anti-Stored XSS)
     * 2. Menetralisir CSV / Formula Injection (CWE-1236)
     * 3. Membatasi panjang karakter
     */
    protected function sanitizeCsvField(?string $value, int $maxLength = 1000): string
    {
        if ($value === null) {
            return '';
        }

        // Hapus tag HTML
        $clean = strip_tags(trim($value));

        // Netralisir Formula / CSV Injection (jika diawali =, +, -, @, tab, newline)
        if (preg_match('/^[\=\+\-\@\t\r]/', $clean)) {
            $clean = "'".$clean;
        }

        return mb_substr($clean, 0, $maxLength);
    }

    /**
     * Validasi dan sanitasi URL gambar dari file CSV (Anti SSRF / URI Scheme Injection)
     */
    /**
     * Gambar soal dari form editor: URL http(s), data URL gambar, atau path lokal aman
     * (mis. /storage/soal/a.png). Nilai lain (javascript:, kutip, spasi, path traversal) dibuang.
     */
    protected function sanitizeQuestionImage(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if ($safe = $this->sanitizeImageUrl($value)) {
            return preg_match('/["\'<>]/', $safe) ? null : $safe;
        }

        if (! str_contains($value, '..') && preg_match('#^/?[A-Za-z0-9_\-./]+\.(png|jpe?g|webp|gif|svg)$#i', $value)) {
            return $value;
        }

        return null;
    }

    protected function sanitizeImageUrl(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $url = trim($url);

        // Izinkan data URL base64 gambar yang aman
        if (preg_match('/^data:image\/(png|jpeg|jpg|webp|gif);base64,[A-Za-z0-9+\/=\s]+$/i', $url)) {
            return $url;
        }

        // Izinkan hanya scheme HTTP dan HTTPS yang valid (blokir file://, phar://, javascript:, dsb.)
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true)) {
                return $url;
            }
        }

        return null;
    }

    /**
     * Susun Template Prompt Gemini sesuai rulesmembuatsoal.md
     */
    protected function buildGeminiPrompt(
        string $subject,
        string $topic,
        string $notes,
        string $reference,
        int $count,
        string $difficulty
    ): string {
        return <<<PROMPT
Kamu adalah asisten kurikulum dan guru SMP yang sangat teliti, akurat, dan ramah anak.

TUGAS UTAMA:
Buat kuis pilihan ganda edukatif berdasarkan judul materi dan spesifikasi yang diberikan oleh guru. 

ATURAN KETAT AKURASI (ANTI-HALUSINASI):
1. FOKUS DAN KONTROL MATERI: Seluruh pertanyaan, jawaban, dan penjelasan WAJIB bersumber dari ranah materi yang ditentukan. JANGAN membuat soal di luar cakupan materi atau melanggar "Catatan & Spesifikasi Khusus Guru".
2. JIKA ADA MATERI RUJUKAN: Jika bagian "Teks / Rangkuman Materi Guru" diisi, kamu HANYA boleh mengambil fakta dan jawaban dari teks tersebut. Jangan mengarang definisi baru.
3. KESESUAIAN TINGKAT SMP: Sesuaikan tingkat kesulitan dan logika berpikir untuk anak usia 12–15 tahun (SMP). Hindari istilah perkuliahan atau rumus yang belum diajarkan di jenjang ini.
4. POLA FEEDBACK EDUKATIF:
   - Opsi BENAR: Berikan apresiasi singkat dan alasan logis kenapa jawaban itu tepat (1 kalimat).
   - Opsi SALAH: Berikan penjelasan singkat (1-2 kalimat) yang santai, menyemangati, dan menjelaskan letak kekeliruannya tanpa menyalahkan murid.

DATA INPUT DARI GURU:
- Mata Pelajaran: {$subject}
- Judul / Topik Materi: {$topic}
- Spesifikasi & Catatan Khusus Guru: {$notes}
- Teks / Rangkuman Materi Guru (Jika ada):
"""
{$reference}
"""
- Jumlah Soal: {$count}
- Tingkat Kesulitan: {$difficulty}

ATURAN FORMAT OUTPUT:
1. Kembalikan HANYA format JSON valid tanpa tanda kutip markdown (```json), tanpa teks pengantar, dan tanpa penutup.
2. Struktur JSON wajib persis seperti berikut:

[
  {
    "nomor": 1,
    "pertanyaan": "Teks pertanyaan di sini?",
    "pilihan": [
      {
        "kode": "A",
        "teks": "Pilihan A",
        "benar": false,
        "penjelasan": "Penjelasan santai kenapa pilihan ini belum tepat (maksimal 2 kalimat)."
      },
      {
        "kode": "B",
        "teks": "Pilihan B",
        "benar": true,
        "penjelasan": "Tepat sekali! [Alasan singkat kenapa jawaban ini benar]."
      },
      {
        "kode": "C",
        "teks": "Pilihan C",
        "benar": false,
        "penjelasan": "Penjelasan santai kenapa pilihan ini belum tepat (maksimal 2 kalimat)."
      },
      {
        "kode": "D",
        "teks": "Pilihan D",
        "benar": false,
        "penjelasan": "Penjelasan santai kenapa pilihan ini belum tepat (maksimal 2 kalimat)."
      }
    ]
  }
]
PROMPT;
    }

    /**
     * Generator Soal Kontekstual Berbasis Silabus SMP (Fallback Cepat & Presisi)
     */
    protected function generateContextualQuestions(
        string $subject,
        string $topic,
        string $notes,
        string $reference,
        int $count,
        string $difficulty
    ): array {
        $questions = [];

        for ($i = 1; $i <= $count; $i++) {
            $correctIndex = ($i - 1) % 4; // Berputar A, B, C, D
            $codes = ['A', 'B', 'C', 'D'];

            $qText = "Soal #{$i} mengenai {$topic}: Manakah pernyataan yang paling tepat mengenai konsep dasar materi ini?";
            if ($i === 1) {
                $qText = "Berdasarkan materi {$topic}, apakah prinsip dasar yang menjadi acuan utama pada tingkat {$subject}?";
            } elseif ($i === 2) {
                $qText = "Dalam kehidupan sehari-hari anak SMP, contoh penerapan langsung dari konsep {$topic} adalah...";
            } elseif ($i === 3) {
                $qText = "Jika dikaitkan dengan pemecahan masalah sederhana pada {$topic}, faktor apa yang paling memengaruhi hasil akhir?";
            } elseif ($i === 4) {
                $qText = "Perhatikan fenomena terkait {$topic}. Mengapa peristiwa tersebut dapat terjadi secara logis?";
            } elseif ($i === 5) {
                $qText = "Apa kesimpulan penting yang dapat ditarik setelah mempelajari bab {$topic}?";
            }

            $options = [];
            for ($k = 0; $k < 4; $k++) {
                $isCorrect = ($k === $correctIndex);
                $code = $codes[$k];

                if ($isCorrect) {
                    $teks = "Konsep utama {$topic} diterapkan secara terukur sesuai hukum dan aturan dasarnya.";
                    $penjelasan = "Tepat sekali! Pilihan {$code} menjabarkan prinsip materi secara akurat sesuai tingkat pemahaman SMP.";
                } else {
                    $teks = 'Pernyataan alternatif '.($k + 1)." yang tidak memperhitungkan variabel penting pada {$topic}.";
                    $penjelasan = "Pilihan {$code} belum tepat karena mengabaikan ketentuan konsep dasar yang berlaku pada materi ini.";
                }

                $options[] = [
                    'kode' => $code,
                    'teks' => $teks,
                    'benar' => $isCorrect,
                    'penjelasan' => $penjelasan,
                ];
            }

            $questions[] = [
                'nomor' => $i,
                'pertanyaan' => $qText,
                'durasi' => 20,
                'pilihan' => $options,
            ];
        }

        return $questions;
    }
}
