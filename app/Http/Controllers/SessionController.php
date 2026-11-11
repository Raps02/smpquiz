<?php

namespace App\Http\Controllers;

use App\Events\GameSessionFinished;
use App\Events\QuizControlEvent;
use App\Http\Controllers\Concerns\FiltersByDateRange;
use App\Models\Classroom;
use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Notifications\AppNotification;
use App\Services\GradeService;
use App\Services\LiveQuizService;
use App\Services\PeekService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SessionController extends Controller
{
    use FiltersByDateRange;

    /**
     * Menampilkan daftar riwayat dan sesi kuis aktif dari database.
     */
    public function index(Request $request): View
    {
        $currentUser = Auth::user();
        $userId = Auth::id();

        $query = GameSession::with('participants')->latest();

        // Riwayat sesi per akun masing-masing:
        // Guru hanya melihat sesinya sendiri.
        // Admin melihat sesinya sendiri secara default, atau seluruh sesi sekolah jika scope=all.
        if (! $currentUser || $currentUser->role !== 'admin' || $request->get('scope') !== 'all') {
            $query->where('user_id', $userId);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'live') {
                $query->whereIn('status', ['waiting', 'playing']);
            } elseif ($request->status === 'finished') {
                $query->where('status', 'finished');
            }
        }

        if ($request->filled('class_name') && $request->class_name !== 'all') {
            $query->where('class_name', $request->class_name);
        }

        ReportController::applyModeFilter($query, $request->query('mode'));

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('room_code', 'like', "%{$search}%")
                    ->orWhere('quiz_title', 'like', "%{$search}%")
                    ->orWhere('class_name', 'like', "%{$search}%");
            });
        }

        $this->applyDateRange($query, $request);

        $sessions = $query->paginate(12)->withQueryString();

        // Daftar kelas untuk opsi filter dropdown
        $availableClasses = Classroom::where('is_active', true)->orderBy('level')->orderBy('name')->pluck('name')->toArray();
        $sessionClasses = GameSession::whereNotNull('class_name')->distinct()->pluck('class_name')->toArray();
        $allClassOptions = array_values(array_unique(array_merge($availableClasses, $sessionClasses)));
        sort($allClassOptions);

        return view('sessions.index', compact('sessions', 'allClassOptions'));
    }

    /**
     * Membuat sesi kuis baru dan generate 6 digit PIN.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'quiz_id' => ['nullable', 'integer'],
            'quiz_title' => ['required', 'string', 'max:255'],
            'class_name' => ['nullable', 'string', 'max:100'],
            'session_type' => ['nullable', 'string', 'in:kuis,game,kuis_proyektor,game_rpg'],
            'game_key' => ['nullable', 'string', 'max:50'],
            'game_theme' => ['nullable', 'string', 'max:50'],
            'mode' => ['required', 'in:individu,pvp_kelompok'],
            'sub_rooms_count' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_ARENAS],
        ]);

        $currentUser = Auth::user();
        $userId = Auth::id();

        // Aturan 1: Guru hanya boleh memiliki maksimal 1 sesi aktif (waiting atau playing).
        // Admin dikecualikan (dapat membuat lebih dari 1 sesi).
        if ($currentUser && $currentUser->role !== 'admin') {
            $existingActiveSession = GameSession::where('user_id', $userId)
                ->whereIn('status', ['waiting', 'playing'])
                ->latest()
                ->first();

            if ($existingActiveSession) {
                return redirect()->route('session.lobby', ['room_code' => $existingActiveSession->room_code])
                    ->with('warning', 'Anda masih memiliki 1 sesi kuis aktif (PIN: '.$existingActiveSession->room_code.'). Selesaikan atau tutup sesi tersebut terlebih dahulu sebelum membuat sesi baru.');
            }
        }

        $rawType = $validated['session_type'] ?? 'kuis';
        $sessionType = ($rawType === 'game' || $rawType === 'game_rpg') ? 'game' : 'kuis';
        $gameKey = $validated['game_key'] ?? ($sessionType === 'game' ? 'taman_bermain' : null);
        $gameTheme = $validated['game_theme'] ?? null;

        // Generate 6 digit PIN unik
        do {
            $roomCode = (string) random_int(100000, 999999);
        } while (GameSession::where('room_code', $roomCode)->exists());

        // Ambil data soal dari Bank Soal (Quiz) berdasarkan ID atau Judul, prioritaskan milik guru yang sedang login
        $quiz = null;
        if (! empty($validated['quiz_id'])) {
            $quiz = Quiz::where('user_id', Auth::id())->with('questions')->find((int) $validated['quiz_id'])
                ?? (Auth::user()?->role === 'admin' ? Quiz::with('questions')->find((int) $validated['quiz_id']) : null);
        }
        if (! $quiz) {
            $quiz = Quiz::where('user_id', Auth::id())->where('title', $validated['quiz_title'])->with('questions')->first()
                ?? (Auth::user()?->role === 'admin' ? Quiz::where('title', $validated['quiz_title'])->with('questions')->first() : null);
        }
        if (! $quiz && is_numeric($validated['quiz_title'])) {
            $quiz = Quiz::where('user_id', Auth::id())->with('questions')->find((int) $validated['quiz_title'])
                ?? (Auth::user()?->role === 'admin' ? Quiz::with('questions')->find((int) $validated['quiz_title']) : null);
        }
        // Keamanan (IDOR): tidak ada fallback ke paket soal milik guru lain. Sebelumnya quiz_id / judul
        // milik guru mana pun diterima sehingga soal, kunci, dan pembahasannya tersalin ke sesi ini.

        // Sesi sekolah wajib memakai paket soal guru yang berisi soal (tidak ada soal bawaan/demo).
        if (! $quiz || $quiz->questions->isEmpty()) {
            return back()->withInput()->with('error', $quiz
                ? 'Paket soal "'.$quiz->title.'" belum berisi soal. Tambahkan soal dulu di Bank Soal.'
                : 'Pilih paket soal Anda sendiri. Kalau belum punya, buat dulu di Bank Soal.');
        }

        $quizId = $quiz?->id;
        $questionsData = null;

        if ($quiz && $quiz->questions->isNotEmpty()) {
            $questionsData = $quiz->questions->map(function ($q, $idx) {
                $rawOptions = is_array($q->options) ? $q->options : json_decode($q->options, true);
                $formattedOptions = [];
                $correctIndex = 0;

                if (is_array($rawOptions)) {
                    foreach ($rawOptions as $optIdx => $opt) {
                        $code = strtoupper($opt['kode'] ?? chr(65 + $optIdx));
                        $isCorrect = ($code === strtoupper($q->correct_answer)) || (! empty($opt['benar']));
                        if ($isCorrect) {
                            $correctIndex = $optIdx;
                        }
                        $formattedOptions[] = [
                            'kode' => $code,
                            'teks' => $opt['teks'] ?? '',
                            'benar' => $isCorrect,
                            'penjelasan' => $opt['penjelasan'] ?? ($isCorrect ? 'Tepat sekali! Pilihan jawaban ini benar.' : 'Kurang tepat. Periksa konsep materi kembali.'),
                        ];
                    }
                }

                $stringOptions = array_map(function ($opt) {
                    return $opt['teks'] ?? '';
                }, $formattedOptions);

                return [
                    'nomor' => $idx + 1,
                    'pertanyaan' => $q->question,
                    'question' => $q->question,
                    'soal' => $q->question,
                    'gambar' => $q->image,
                    'image' => $q->image,
                    'durasi' => $q->duration ?? 20,
                    'duration' => $q->duration ?? 20,
                    'time_limit' => $q->duration ?? 20,
                    'pilihan' => $formattedOptions,
                    'options' => $stringOptions,
                    'jawaban' => $correctIndex,
                    'answer' => $correctIndex,
                    'correct_answer' => $correctIndex,
                    'kunci' => $q->correct_answer ?? chr(65 + $correctIndex),
                    'petunjuk' => 'Pilih jawaban yang paling tepat.',
                    'hint' => 'Pilih jawaban yang paling tepat.',
                    'pembahasan' => $q->explanation ?? 'Jawaban yang tepat adalah opsi '.$q->correct_answer,
                    'explanation' => $q->explanation ?? 'Jawaban yang tepat adalah opsi '.$q->correct_answer,
                    // PC 3D Lab: komponen yang dibahas & mode jawab klik 3D
                    'komponen' => $q->pc_component,
                    'jawab_klik' => (bool) $q->pc_click,
                ];
            })->toArray();
        }

        $subRoomsCount = max(1, min(self::MAX_ARENAS, (int) ($validated['sub_rooms_count'] ?? 1)));
        $subRoomsEnabled = $subRoomsCount > 1;

        $initialSettings = [
            'sub_rooms_enabled' => $subRoomsEnabled,
            'sub_rooms_count' => $subRoomsCount,
            'sudden_death' => [
                'is_active' => false,
                'status' => 'idle',
                'candidates' => [],
                'winner_id' => null,
                'winner_name' => null,
            ],
        ];

        $session = GameSession::create([
            'room_code' => $roomCode,
            'user_id' => $userId,
            'quiz_id' => $quizId,
            'quiz_title' => $quiz ? $quiz->title : $validated['quiz_title'],
            'class_name' => ! empty($validated['class_name']) ? trim($validated['class_name']) : null,
            'session_type' => $sessionType,
            'game_key' => $gameKey,
            'game_theme' => $gameTheme,
            'mode' => $validated['mode'],
            'status' => 'waiting',
            'is_locked' => false,
            'settings' => $initialSettings,
            'questions_data' => $questionsData,
        ]);

        $request->session()->forget(['left_game_guard', 'left_room_code']);

        if ($currentUser) {
            try {
                $currentUser->notify(new AppNotification(
                    title: 'Sesi Permainan Dibuat',
                    message: "Sesi \"{$session->quiz_title}\" berhasil dibuat dengan PIN {$session->room_code}.",
                    url: route('session.lobby', ['room_code' => $session->room_code]),
                    type: 'success',
                    icon: 'gamepad-2'
                ));
            } catch (\Throwable $e) {
                // Jangan gagalkan pembuatan sesi jika notifikasi/broadcasting belum terkonfigurasi
            }
        }

        return redirect()->route('session.lobby', ['room_code' => $session->room_code])
            ->with('success', 'Sesi permainan berhasil dibuat!');
    }

    /**
     * Halaman Lobi Layar Proyektor Guru.
     */
    public function lobby(string $roomCode): View|RedirectResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);

        if ($session->status === 'finished') {
            return redirect()->route('dashboard')
                ->with('info', 'Sesi permainan (PIN: '.$session->room_code.') telah selesai dan ditutup.');
        }

        if (request()->filled('_t')) {
            $token = (string) request()->query('_t');
            $usedTokens = (array) session('used_nav_tokens', []);

            if (in_array($token, $usedTokens, true)) {
                return redirect()->route('dashboard');
            }

            $usedTokens[] = $token;
            session(['used_nav_tokens' => array_slice($usedTokens, -50)]);
            session()->forget(['left_game_guard', 'left_room_code']);
        } elseif (session('left_game_guard') || session('left_room_code') === $session->room_code) {
            return redirect()->route('dashboard')
                ->with('info', 'Sesi permainan (PIN: '.$session->room_code.') telah ditinggalkan.');
        }

        $user = Auth::user();

        $participants = $session->participants()->latest()->get();

        $joinUrl = url('/join?pin='.$session->room_code);

        return view('sessions.lobby', compact('session', 'user', 'participants', 'joinUrl'));
    }

    /**
     * Endpoint polling data peserta untuk layar proyektor.
     */
    public function getParticipants(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);

        $participants = $session->participants()
            ->orderByDesc('score')
            ->orderBy('total_time')
            ->latest()
            ->get(['id', 'student_name', 'avatar', 'score', 'total_time', 'team', 'arena_id', 'created_at', 'finished_at', 'answers']);

        // Nilai 0–100 dari jawaban benar (bukan poin). Kecepatan hanya penentu bila nilai sama.
        $gradeRows = GradeService::participants($session, $participants);
        $gradeById = $gradeRows->keyBy('id');
        $participants->each(function (SessionParticipant $p) use ($gradeById) {
            $g = $gradeById[(int) $p->id] ?? null;
            $p->setAttribute('grade', $g['grade'] ?? 0);
            $p->setAttribute('correct', $g['correct'] ?? 0);
            $p->setAttribute('answered', $g['answered'] ?? 0);
            $p->setAttribute('total_questions', $g['total'] ?? 0);
            $p->setAttribute('grade_rank', $g['rank'] ?? null);
            if (isset($g['turn_correct'])) {
                $p->setAttribute('turn_correct', $g['turn_correct']);
                $p->setAttribute('turn_answered', $g['turn_answered']);
            }
        });
        $participants->makeHidden('answers');
        $teamGrades = $session->mode === 'pvp_kelompok'
            ? GradeService::teams($gradeRows)->map(fn ($t) => [
                'team' => $t['team'],
                'rank' => $t['rank'],
                'grade' => $t['grade'],
                'count' => $t['count'],
                'passed' => $t['passed'],
                'top_name' => $t['top']['name'] ?? null,
                'top_grade' => $t['top']['grade'] ?? null,
            ])->values()
            : collect();

        // Status online/offline dari heartbeat murid (lihat PeekService & middleware ResolveParticipantUser).
        $now = time();
        $participants->each(function (SessionParticipant $p) use ($session, $now) {
            $lastSeen = PeekService::lastSeen($session, (int) $p->id);
            $p->setAttribute('online', $lastSeen !== null && ($now - $lastSeen) <= PeekService::ONLINE_WINDOW_SECONDS);
            $p->setAttribute('last_seen_seconds', $lastSeen ? max(0, $now - $lastSeen) : null);
            $p->setAttribute('is_finished', $p->finished_at !== null);
        });
        $onlineCount = $participants->where('online', true)->count();

        $settings = $session->settings ?? [];
        // Sesi individu tidak memiliki pembagian kelompok (data lama diabaikan).
        $groupDivision = $session->mode === 'pvp_kelompok' ? ($settings['group_division'] ?? null) : null;
        $subRoomsEnabled = (bool) ($settings['sub_rooms_enabled'] ?? false);
        $subRoomsCount = max(1, min(self::MAX_ARENAS, (int) ($settings['sub_rooms_count'] ?? 1)));

        $arenas = [];
        if ($subRoomsEnabled && $subRoomsCount > 1) {
            for ($a = 1; $a <= $subRoomsCount; $a++) {
                $aParticipants = $participants->where('arena_id', $a)->values();
                $arenas[$a] = [
                    'arena_id' => $a,
                    'name' => "Arena {$a}",
                    'count' => $aParticipants->count(),
                    'top_participant' => $aParticipants->first(),
                    'participants' => $aParticipants,
                ];
            }
        }

        // Cek kandidat tie-breaker & Sudden Death
        $topScore = $participants->first()?->score ?? 0;
        $topTied = ($topScore > 0)
            ? $participants->where('score', $topScore)->values()
            : collect();
        $hasTopTie = $topTied->count() > 1;

        $arenaWinners = [];
        if ($subRoomsEnabled && $subRoomsCount > 1) {
            foreach ($arenas as $aData) {
                if (! empty($aData['top_participant']) && $aData['top_participant']->score > 0) {
                    $arenaWinners[] = [
                        'id' => $aData['top_participant']->id,
                        'name' => $aData['top_participant']->student_name,
                        'avatar' => $aData['top_participant']->avatar,
                        'score' => $aData['top_participant']->score,
                        'total_time' => $aData['top_participant']->total_time,
                        'arena_id' => $aData['arena_id'],
                    ];
                }
            }
        }

        if ($groupDivision && ($groupDivision['is_active'] ?? false)) {
            $totalCount = $participants->count();
            $groupCount = (int) ($groupDivision['group_count'] ?? 4);
            $capacities = self::calculateGroupCapacities($totalCount, $groupCount);

            $groups = $groupDivision['groups'] ?? [];
            foreach ($groups as &$grp) {
                $gid = (int) ($grp['id'] ?? 1);
                $grp['current_count'] = $participants->where('team', $gid)->count();
                $grp['max_capacity'] = $capacities[$gid] ?? 10;
            }
            $groupDivision['groups'] = $groups;
        }

        return response()->json([
            'success' => true,
            'count' => $participants->count(),
            'online_count' => $onlineCount,
            'team_grades' => $teamGrades,
            'is_team_quiz' => GradeService::isTeamQuiz($session),
            'kkm' => GradeService::KKM,
            'is_locked' => (bool) $session->is_locked,
            'status' => $session->status,
            'mode' => $session->mode,
            'group_division' => $groupDivision,
            'sub_rooms_enabled' => $subRoomsEnabled,
            'sub_rooms_count' => $subRoomsCount,
            'auto_arenas_count' => self::autoArenasFor($session, $participants->count()),
            'arenas' => $arenas,
            'has_top_tie' => $hasTopTie,
            'arena_winners' => $arenaWinners,
            'sudden_death' => $settings['sudden_death'] ?? ['is_active' => false, 'status' => 'idle'],
            'data' => $participants,
        ]);
    }

    /**
     * Guru mengeluarkan peserta dari sesi (antisipasi nama aneh / tidak pantas).
     */
    public function removeParticipant(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);

        $participantId = $request->input('participant_id', $request->route('participant_id'));

        $participant = SessionParticipant::where('game_session_id', $session->id)
            ->where('id', $participantId)
            ->first();

        if (! $participant) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta tidak ditemukan atau sudah dikeluarkan.',
            ], 404);
        }

        $studentName = $participant->student_name;
        $participant->delete();

        return response()->json([
            'success' => true,
            'message' => "Peserta '{$studentName}' berhasil dikeluarkan dari ruangan.",
            'participant_id' => $participantId,
            'remaining_count' => $session->participants()->count(),
        ]);
    }

    /**
     * Kunci / buka ruangan kuis.
     */
    public function toggleLock(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);
        $this->ensureLobbyEditable($session);

        $session->update(['is_locked' => ! $session->is_locked]);

        return response()->json([
            'success' => true,
            'is_locked' => $session->is_locked,
            'message' => $session->is_locked ? 'Ruangan dikunci.' : 'Ruangan dibuka kembali.',
        ]);
    }

    /**
     * Format kuis: soal berganti otomatis (setelah kunci jawaban tampil) atau manual (guru menekan
     * "Soal Berikutnya"). Disimpan di pengaturan sesi; dibaca layar proyektor guru.
     */
    public function setAutoAdvance(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate(['auto' => ['required', 'boolean']]);
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();
        $this->authorizeSessionHost($session);

        $auto = (bool) $validated['auto'];
        // Kunci baris: pengaturan sesi juga ditulis alur kuis langsung (live_quiz), jangan saling menimpa.
        DB::transaction(function () use ($session, $auto) {
            $locked = GameSession::whereKey($session->id)->lockForUpdate()->first();
            $settings = $locked->settings ?? [];
            $settings['auto_advance'] = $auto;
            $locked->update(['settings' => $settings]);
        });

        return response()->json([
            'success' => true,
            'auto_advance' => $auto,
            'message' => $auto ? 'Soal berganti otomatis.' : 'Soal berganti manual oleh guru.',
        ]);
    }

    /**
     * Memulai babak penentuan Sudden Death ketika ada skor seri di posisi puncak / juara arena.
     */
    public function triggerSuddenDeath(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);

        $settings = $session->settings ?? [];
        $candidates = $request->input('candidates', []);

        if (empty($candidates)) {
            // Otomatis ambil kandidat dengan skor tertinggi
            $participants = $session->participants()->orderByDesc('score')->orderBy('total_time')->get();
            $topScore = $participants->first()?->score ?? 0;
            if ($topScore > 0) {
                $candidates = $participants->where('score', $topScore)->pluck('id')->toArray();
            }

            // Jika dalam mode sub-room dan peserta seri <= 1, ambil juara 1 dari tiap arena
            if (count($candidates) <= 1 && ($settings['sub_rooms_enabled'] ?? false)) {
                $subRoomsCount = (int) ($settings['sub_rooms_count'] ?? 1);
                $arenaFinalists = [];
                for ($a = 1; $a <= $subRoomsCount; $a++) {
                    $topA = $session->participants()->where('arena_id', $a)->orderByDesc('score')->orderBy('total_time')->first();
                    if ($topA) {
                        $arenaFinalists[] = $topA->id;
                    }
                }
                $candidates = array_values(array_unique($arenaFinalists));
            }
        }

        $settings['sudden_death'] = [
            'is_active' => true,
            'status' => 'active',
            'started_at' => now()->toIso8601String(),
            'candidates' => array_map('intval', (array) $candidates),
            'winner_id' => null,
            'winner_name' => null,
        ];

        // Atomik: hanya kunci 'sudden_death' yang diterapkan ke settings terbaru (tidak menimpa perubahan lain)
        $session->mutateSettings(function (array $fresh) use ($settings) {
            $fresh['sudden_death'] = $settings['sudden_death'];

            return $fresh;
        });

        return response()->json([
            'success' => true,
            'message' => 'Babak Sudden Death dimulai! Finalis telah ditetapkan.',
            'sudden_death' => $settings['sudden_death'],
        ]);
    }

    /**
     * Membatalkan / menyelesaikan babak Sudden Death.
     */
    public function cancelSuddenDeath(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);

        $settings = $session->settings ?? [];
        $settings['sudden_death'] = [
            'is_active' => false,
            'status' => 'cancelled',
            'candidates' => [],
            'winner_id' => null,
            'winner_name' => null,
        ];

        // Atomik: hanya kunci 'sudden_death' yang diterapkan ke settings terbaru (tidak menimpa perubahan lain)
        $session->mutateSettings(function (array $fresh) use ($settings) {
            $fresh['sudden_death'] = $settings['sudden_death'];

            return $fresh;
        });

        return response()->json([
            'success' => true,
            'message' => 'Babak Sudden Death dibatalkan.',
            'sudden_death' => $settings['sudden_death'],
        ]);
    }

    /**
     * Guru menekan tombol Mulai Kuis.
     */
    public function start(string $roomCode): RedirectResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);

        $settings = $session->settings ?? [];
        $totalStudents = $session->participants()->count();

        // Sub-arena selalu otomatis: dihitung ulang dari isi lobi final saat kuis dimulai
        // (8 murid per arena; game kelompok: 2 kelompok utuh per arena).
        if ($totalStudents > 0) {
            self::balanceParticipantsToArenas($session, self::autoArenasFor($session, $totalStudents));
            $session->refresh();
        }

        // Kuis dimulai: ruangan otomatis dikunci agar tidak ada murid baru yang bergabung.
        // Murid yang sudah terdaftar tetap bisa reconnect (refresh / sinyal putus).
        // started_at_ms: patokan aba-aba GO & stopwatch game berwaktu (Balapan Matematika).
        $session->update([
            'status' => 'playing',
            'is_locked' => true,
            'settings' => array_merge($session->settings ?? [], ['started_at_ms' => now()->getTimestampMs()]),
        ]);
        session()->forget(['left_game_guard', 'left_room_code']);

        return redirect()->route('game.play', ['room_code' => $session->room_code])
            ->with('info', 'Permainan kuis resmi dimulai!');
    }

    /**
     * Guru menutup sesi.
     */
    public function close(string $roomCode): RedirectResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);

        $session->update(['status' => 'finished']);
        session([
            'left_game_guard' => true,
            'left_room_code' => $roomCode,
        ]);

        try {
            broadcast(new GameSessionFinished($roomCode));
        } catch (\Throwable $e) {
            // Abaikan jika server reverb belum dinyalakan saat testing lokal
        }

        $teacher = Auth::user();
        if ($teacher) {
            try {
                $teacher->notify(new AppNotification(
                    title: 'Sesi Permainan Ditutup',
                    message: "Sesi \"{$session->quiz_title}\" (PIN: {$roomCode}) telah selesai. Laporan nilai siap ditinjau.",
                    url: route('reports.index'),
                    type: 'info',
                    icon: 'clipboard-check'
                ));
            } catch (\Throwable $e) {
                // Abaikan jika tabel notifikasi belum di-migrate
            }
        }

        return redirect()->route('dashboard')
            ->with('success', 'Sesi permainan telah ditutup.');
    }

    /**
     * Definisi palet warna dan nama untuk kelompok.
     */
    public static function getGroupDefinitions(int $count = 4): array
    {
        $palettes = [
            1 => ['name' => 'Kelompok 1 (Merah)', 'label' => 'Kelompok 1', 'color_name' => 'Merah', 'color' => 'rose', 'hex' => '#f43f5e', 'bg_class' => 'bg-rose-500', 'border_class' => 'border-rose-400', 'text_class' => 'text-rose-400', 'badge_bg' => 'bg-rose-500/15'],
            2 => ['name' => 'Kelompok 2 (Biru)', 'label' => 'Kelompok 2', 'color_name' => 'Biru', 'color' => 'sky', 'hex' => '#0ea5e9', 'bg_class' => 'bg-sky-500', 'border_class' => 'border-sky-400', 'text_class' => 'text-sky-400', 'badge_bg' => 'bg-sky-500/15'],
            3 => ['name' => 'Kelompok 3 (Hijau)', 'label' => 'Kelompok 3', 'color_name' => 'Hijau', 'color' => 'emerald', 'hex' => '#10b981', 'bg_class' => 'bg-emerald-500', 'border_class' => 'border-emerald-400', 'text_class' => 'text-emerald-400', 'badge_bg' => 'bg-emerald-500/15'],
            4 => ['name' => 'Kelompok 4 (Kuning)', 'label' => 'Kelompok 4', 'color_name' => 'Kuning', 'color' => 'amber', 'hex' => '#f59e0b', 'bg_class' => 'bg-amber-500', 'border_class' => 'border-amber-400', 'text_class' => 'text-amber-400', 'badge_bg' => 'bg-amber-500/15'],
            5 => ['name' => 'Kelompok 5 (Ungu)', 'label' => 'Kelompok 5', 'color_name' => 'Ungu', 'color' => 'purple', 'hex' => '#8b5cf6', 'bg_class' => 'bg-purple-500', 'border_class' => 'border-purple-400', 'text_class' => 'text-purple-400', 'badge_bg' => 'bg-purple-500/15'],
            6 => ['name' => 'Kelompok 6 (Oranye)', 'label' => 'Kelompok 6', 'color_name' => 'Oranye', 'color' => 'orange', 'hex' => '#f97316', 'bg_class' => 'bg-orange-500', 'border_class' => 'border-orange-400', 'text_class' => 'text-orange-400', 'badge_bg' => 'bg-orange-500/15'],
            7 => ['name' => 'Kelompok 7 (Teal)', 'label' => 'Kelompok 7', 'color_name' => 'Teal', 'color' => 'teal', 'hex' => '#14b8a6', 'bg_class' => 'bg-teal-500', 'border_class' => 'border-teal-400', 'text_class' => 'text-teal-400', 'badge_bg' => 'bg-teal-500/15'],
            8 => ['name' => 'Kelompok 8 (Pink)', 'label' => 'Kelompok 8', 'color_name' => 'Pink', 'color' => 'pink', 'hex' => '#ec4899', 'bg_class' => 'bg-pink-500', 'border_class' => 'border-pink-400', 'text_class' => 'text-pink-400', 'badge_bg' => 'bg-pink-500/15'],
        ];

        $groups = [];
        for ($i = 1; $i <= $count; $i++) {
            $def = $palettes[$i] ?? [
                'name' => "Kelompok {$i}",
                'label' => "Kelompok {$i}",
                'color_name' => 'Warna Tim',
                'color' => 'slate',
                'hex' => '#64748b',
                'bg_class' => 'bg-slate-500',
                'border_class' => 'border-slate-400',
                'text_class' => 'text-slate-400',
                'badge_bg' => 'bg-slate-500/15',
            ];
            $def['id'] = $i;
            $groups[$i] = $def;
        }

        return $groups;
    }

    /**
     * Hitung kapasitas maksimal adil per kelompok (misal 40 dibagi 4 = 10, jika 41 = satu 11, tiga 10).
     */
    public static function calculateGroupCapacities(int $totalParticipants, int $groupCount): array
    {
        $groupCount = max(1, $groupCount);
        $total = max(0, $totalParticipants);
        $base = intdiv($total, $groupCount);
        $remainder = $total % $groupCount;
        $capacities = [];

        for ($i = 1; $i <= $groupCount; $i++) {
            $cap = $base + ($i <= $remainder ? 1 : 0);
            $capacities[$i] = max(1, $cap);
        }

        return $capacities;
    }

    /** Batas jumlah Sub-Arena (kelas 38–40 murid = 5 arena; cadangan sampai 48 murid). */
    public const MAX_ARENAS = 6;

    /** Isi ideal satu Sub-Arena untuk game individu / kuis. */
    public const PLAYERS_PER_ARENA = 8;

    /**
     * Jumlah arena otomatis per orang: 8 murid per arena (dibulatkan ke atas), 1–6 arena.
     * Contoh: 8 murid = 1 arena, 9–16 = 2, 33–40 = 5.
     */
    public static function calculateAutoArenasCount(int $studentCount): int
    {
        return max(1, min(self::MAX_ARENAS, (int) ceil(max(1, $studentCount) / self::PLAYERS_PER_ARENA)));
    }

    /** Game kelompok (bukan kuis layar bersama): arena dibagi per kelompok, bukan per orang. */
    public static function isGroupGameSession(GameSession $session): bool
    {
        return ($session->session_type ?? 'kuis') === 'game' && ($session->mode ?? 'individu') === 'pvp_kelompok';
    }

    /** Nomor kelompok (> 0) yang punya anggota, urut naik. */
    private static function sessionGroupIds(GameSession $session): array
    {
        return $session->participants()->where('team', '>', 0)
            ->distinct()->orderBy('team')->pluck('team')
            ->map(fn ($t) => (int) $t)->values()->all();
    }

    /**
     * Saran jumlah arena untuk sesi ini. Game kelompok: 2 kelompok utuh per arena (kelompok ganjil
     * terakhir ikut arena terakhir). Selain itu: 8 murid per arena.
     */
    public static function autoArenasFor(GameSession $session, ?int $studentCount = null): int
    {
        if (self::isGroupGameSession($session)) {
            return max(1, min(self::MAX_ARENAS, intdiv(count(self::sessionGroupIds($session)), 2)));
        }

        return self::calculateAutoArenasCount($studentCount ?? $session->participants()->count());
    }

    /**
     * Bagi murid ke arena. Game kelompok: tiap kelompok utuh di satu arena, berpasangan (2 kelompok
     * per arena) dan dibagi rata bila arena lebih sedikit dari pasangan. Lainnya: bergiliran per orang.
     * Mengembalikan jumlah arena yang benar-benar dipakai.
     */
    public static function balanceParticipantsToArenas(GameSession $session, int $arenasCount): int
    {
        $arenasCount = max(1, min(self::MAX_ARENAS, $arenasCount));
        $participants = $session->participants()->orderBy('id')->get();

        if ($arenasCount > 1 && self::isGroupGameSession($session)) {
            $groupIds = self::sessionGroupIds($session);
            $pairs = max(1, intdiv(count($groupIds), 2));
            $arenasCount = max(1, min($arenasCount, $pairs));
            $arenaOfGroup = [];
            foreach ($groupIds as $i => $gid) {
                $pairIndex = min(intdiv($i, 2), $pairs - 1);
                $arenaOfGroup[$gid] = intdiv($pairIndex * $arenasCount, $pairs) + 1;
            }
            foreach ($participants as $p) {
                // Belum punya kelompok: arena 1 (guru sebaiknya membagi kelompok sebelum mulai).
                $p->update(['arena_id' => $arenaOfGroup[(int) $p->team] ?? 1]);
            }
        } elseif ($arenasCount === 1) {
            $session->participants()->update(['arena_id' => 1]);
        } else {
            $arenaIdx = 1;
            foreach ($participants as $p) {
                $p->update(['arena_id' => $arenaIdx]);
                $arenaIdx = ($arenaIdx % $arenasCount) + 1;
            }
        }

        // Hanya kunci sub-arena yang diubah, atomik (tidak menimpa setelan lain).
        $session->mutateSettings(function (array $settings) use ($arenasCount) {
            $settings['sub_rooms_enabled'] = $arenasCount > 1;
            $settings['sub_rooms_count'] = $arenasCount;

            return $settings;
        });

        return $arenasCount;
    }

    /**
     * Aturan 1: Acak Otomatis (Auto Random Shuffle).
     */
    public function divideGroupsRandom(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);
        $this->ensureLobbyEditable($session);
        $this->ensureKelompokSession($session);

        $validated = $request->validate([
            'group_count' => ['required', 'integer', 'min:2', 'max:8'],
        ]);

        $groupCount = (int) $validated['group_count'];
        $participants = $session->participants()->get();

        if ($participants->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada siswa yang masuk ke ruangan lobi untuk dibagi kelompok.',
            ], 422);
        }

        $shuffled = $participants->shuffle();
        $total = $shuffled->count();
        $capacities = self::calculateGroupCapacities($total, $groupCount);

        $counts = array_fill(1, $groupCount, 0);
        $groupIndex = 1;

        foreach ($shuffled as $participant) {
            $loopLimit = 0;
            while ($counts[$groupIndex] >= $capacities[$groupIndex] && $loopLimit < $groupCount) {
                $groupIndex = ($groupIndex % $groupCount) + 1;
                $loopLimit++;
            }

            $participant->update(['team' => $groupIndex]);
            $counts[$groupIndex]++;

            $groupIndex = ($groupIndex % $groupCount) + 1;
        }

        $groupDefs = self::getGroupDefinitions($groupCount);
        foreach ($groupDefs as $gid => &$gdef) {
            $gdef['max_capacity'] = $capacities[$gid] ?? 0;
            $gdef['current_count'] = $counts[$gid] ?? 0;
        }

        $settings = $session->settings ?? [];
        $settings['group_division'] = [
            'is_active' => true,
            'mode' => 'random',
            'group_count' => $groupCount,
            'groups' => array_values($groupDefs),
            'updated_at' => now()->toIso8601String(),
        ];

        // Mode sesi tidak diubah di sini: pengaturan kelompok hanya tersedia untuk sesi kelompok.
        // Atomik: hanya kunci 'group_division' yang diterapkan ke settings terbaru (tidak menimpa perubahan lain)
        $session->mutateSettings(function (array $fresh) use ($settings) {
            $fresh['group_division'] = $settings['group_division'];

            return $fresh;
        });

        // Sub-Arena otomatis: kelompok baru langsung dipasangkan ke arena (2 kelompok utuh per arena).
        if (self::isGroupGameSession($session)) {
            self::balanceParticipantsToArenas($session, self::autoArenasFor($session));
        }

        return response()->json([
            'success' => true,
            'message' => "Berhasil membagi {$total} siswa ke dalam {$groupCount} kelompok secara acak dan seimbang!",
            'group_division' => $settings['group_division'],
        ]);
    }

    /**
     * Aturan 2: Buka Pemilihan Kelompok Sendiri untuk Murid (Dengan Batas Kuota Adil).
     */
    public function enableGroupChoice(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);
        $this->ensureLobbyEditable($session);
        $this->ensureKelompokSession($session);

        $validated = $request->validate([
            'group_count' => ['required', 'integer', 'min:2', 'max:8'],
        ]);

        $groupCount = (int) $validated['group_count'];
        $total = $session->participants()->count();
        $capacities = self::calculateGroupCapacities($total, $groupCount);

        $groupDefs = self::getGroupDefinitions($groupCount);
        foreach ($groupDefs as $gid => &$gdef) {
            $gdef['max_capacity'] = $capacities[$gid] ?? 0;
            $gdef['current_count'] = SessionParticipant::where('game_session_id', $session->id)->where('team', $gid)->count();
        }

        $settings = $session->settings ?? [];
        $settings['group_division'] = [
            'is_active' => true,
            'mode' => 'student_choice',
            'group_count' => $groupCount,
            'groups' => array_values($groupDefs),
            'updated_at' => now()->toIso8601String(),
        ];

        // Mode sesi tidak diubah di sini: pengaturan kelompok hanya tersedia untuk sesi kelompok.
        // Atomik: hanya kunci 'group_division' yang diterapkan ke settings terbaru (tidak menimpa perubahan lain)
        $session->mutateSettings(function (array $fresh) use ($settings) {
            $fresh['group_division'] = $settings['group_division'];

            return $fresh;
        });

        return response()->json([
            'success' => true,
            'message' => 'Pemilihan kelompok oleh murid telah dibuka! Murid dapat memilih kelompok di HP masing-masing.',
            'group_division' => $settings['group_division'],
        ]);
    }

    /**
     * Guru memindahkan murid ke kelompok lain secara manual di lobi proyektor.
     */
    public function moveParticipantGroup(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);
        $this->ensureLobbyEditable($session);
        $this->ensureKelompokSession($session);

        $validated = $request->validate([
            'participant_id' => ['required', 'integer'],
            'team' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        $participant = SessionParticipant::where('game_session_id', $session->id)
            ->where('id', $validated['participant_id'])
            ->firstOrFail();

        $participant->update(['team' => $validated['team']]);

        $groupDefs = self::getGroupDefinitions(8);
        $targetName = $groupDefs[$validated['team']]['name'] ?? "Kelompok {$validated['team']}";

        return response()->json([
            'success' => true,
            'message' => "Peserta {$participant->student_name} berhasil dipindahkan ke {$targetName}.",
            'participant' => [
                'id' => $participant->id,
                'name' => $participant->student_name,
                'team' => $participant->team,
            ],
        ]);
    }

    /**
     * Guru mereset pembagian anggota kelompok (sesi tetap mode kelompok).
     */
    public function resetGroups(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);
        $this->ensureLobbyEditable($session);
        $this->ensureKelompokSession($session);

        // Kolom `team` NOT NULL (default 0): 0 = belum masuk tim. Sebelumnya `null` → error 500.
        $session->participants()->update(['team' => 0]);

        $settings = $session->settings ?? [];
        unset($settings['group_division']);

        // Mode sesi tetap kelompok; hanya pembagian anggota yang dikosongkan.
        // Atomik: hanya hapus 'group_division' dari settings terbaru
        $session->mutateSettings(function (array $fresh) {
            unset($fresh['group_division']);

            return $fresh;
        });

        return response()->json([
            'success' => true,
            'message' => 'Pembagian kelompok telah di-reset. Silakan bagi ulang kelompok sebelum memulai kuis.',
        ]);
    }

    /**
     * Kontrol kuis terotentikasi dari Host Guru (Soal Berikutnya, Buka Jawaban, Selesai).
     */
    public function controlQuiz(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $this->authorizeSessionHost($session);

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:next_question,reveal_answer,reset_question,quiz_finished'],
            'payload' => ['nullable', 'array'],
        ]);

        $action = $validated['action'];
        $payload = $validated['payload'] ?? $request->except(['action', '_token']);

        // State kuis disimpan di server (sumber kebenaran tunggal) sebelum disiarkan,
        // sehingga murid yang telat join / refresh / kehilangan WebSocket tetap sinkron via polling.
        $questions = app(StudentGameController::class)->resolveQuestions($session);
        LiveQuizService::applyControl($session, $action, $payload, $questions);
        $state = LiveQuizService::publicState($session, $questions, false, null);

        try {
            QuizControlEvent::dispatch($roomCode, $action, array_merge($payload, ['state' => $state]));
        } catch (\Throwable $e) {
            // Reverb tidak aktif: murid tetap tersinkron lewat polling /game/{room}/quiz-state
        }

        return response()->json([
            'success' => true,
            'action' => $action,
            'room_code' => $roomCode,
            'state' => LiveQuizService::publicState($session, $questions, true, null),
        ]);
    }

    /**
     * Data Layar Monitor Guru (game solo): progres tiap murid, status online, dan target intip.
     */
    public function monitorData(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();
        $this->authorizeSessionHost($session);

        $questions = app(StudentGameController::class)->resolveQuestions($session);
        $totalQuestions = count($questions);
        $peekTarget = PeekService::target($session);

        $participants = $session->participants()
            ->orderByDesc('score')
            ->orderBy('total_time')
            ->get()
            ->values()
            ->map(function (SessionParticipant $p, int $rank) use ($session, $totalQuestions, $peekTarget) {
                $progress = array_fill(0, $totalQuestions, null);
                $answered = 0;
                $correct = 0;
                $lastAnswerAt = null;

                foreach ((array) ($p->answers ?? []) as $taskId => $answer) {
                    if (! preg_match('/^(?:q_|station_)?(\d+)$/', (string) $taskId, $m)) {
                        continue;
                    }
                    $answered++;
                    $isCorrect = (bool) ($answer['is_correct'] ?? false);
                    if ($isCorrect) {
                        $correct++;
                    }
                    $idx = (int) $m[1];
                    if ($idx < $totalQuestions) {
                        $progress[$idx] = $isCorrect;
                    }
                    $at = $answer['submitted_at'] ?? null;
                    if ($at && (! $lastAnswerAt || $at > $lastAnswerAt)) {
                        $lastAnswerAt = $at;
                    }
                }

                $lastSeen = PeekService::lastSeen($session, (int) $p->id);

                return [
                    'id' => (int) $p->id,
                    'rank' => $rank + 1,
                    'name' => $p->student_name,
                    'avatar' => $p->avatar,
                    'score' => (int) $p->score,
                    'arena_id' => (int) ($p->arena_id ?? 1),
                    'answered' => $answered,
                    'correct' => $correct,
                    'progress' => $progress,
                    'last_answer_at' => $lastAnswerAt,
                    'last_seen_seconds' => $lastSeen ? max(0, time() - $lastSeen) : null,
                    'online' => PeekService::isOnline($session, (int) $p->id),
                    'is_peeked' => $peekTarget === (int) $p->id,
                ];
            });

        return response()->json([
            'success' => true,
            'status' => $session->status,
            'game_key' => $session->game_key,
            'total_questions' => $totalQuestions,
            'peek_target' => $peekTarget,
            'participants' => $participants,
        ]);
    }

    /**
     * Guru memilih murid yang ingin diintip layarnya (null = berhenti mengintip).
     */
    public function setPeek(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();
        $this->authorizeSessionHost($session);

        $validated = $request->validate([
            'participant_id' => ['nullable', 'integer'],
        ]);

        $participantId = $validated['participant_id'] ?? null;
        if ($participantId !== null) {
            $exists = $session->participants()->where('id', $participantId)->exists();
            if (! $exists) {
                return response()->json(['success' => false, 'message' => 'Murid tidak ditemukan di sesi ini.'], 404);
            }
        }

        PeekService::setTarget($session, $participantId !== null ? (int) $participantId : null);

        // Beri tahu murid secara instan (fallback: murid tetap mengecek status setiap beberapa detik).
        try {
            QuizControlEvent::dispatch($roomCode, 'peek_request', ['participant_id' => $participantId]);
        } catch (\Throwable $e) {
            // Reverb tidak aktif
        }

        return response()->json(['success' => true, 'peek_target' => $participantId]);
    }

    /**
     * Frame layar terakhir dari murid yang sedang diintip (dipanggil berkala oleh monitor guru).
     */
    public function peekFrame(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();
        $this->authorizeSessionHost($session);

        PeekService::touchTarget($session);
        $target = PeekService::target($session);

        if ($target === null) {
            return response()->json(['success' => true, 'peek_target' => null, 'frame' => null]);
        }

        $frame = PeekService::frame($session, $target);
        $seq = (int) ($frame['seq'] ?? 0);
        $unchanged = $frame && $request->filled('since') && (int) $request->query('since') === $seq;

        return response()->json([
            'success' => true,
            'peek_target' => $target,
            'online' => PeekService::isOnline($session, $target),
            'frame' => $frame ? [
                'seq' => $seq,
                'unchanged' => $unchanged,
                'image' => $unchanged ? null : $frame['image'],
                'meta' => $frame['meta'],
                'age_seconds' => max(0, time() - (int) $frame['at']),
            ] : null,
        ]);
    }

    /**
     * Pengaturan kelompok hanya berlaku untuk sesi mode kelompok. Sesi individu menolak
     * agar pembagian tim tidak menempel ke murid dan memicu bug giliran/skor regu.
     */
    private function ensureKelompokSession(GameSession $session): void
    {
        if ($session->mode !== 'pvp_kelompok') {
            abort(response()->json([
                'success' => false,
                'not_kelompok' => true,
                'message' => 'Pengaturan kelompok hanya tersedia untuk sesi mode kelompok.',
            ], 422));
        }
    }

    /**
     * Pengaturan lobi (kunci ruang, kelompok, sub-arena) hanya boleh diubah sebelum kuis dimulai.
     * Setelah dimulai, perubahan bisa merusak giliran regu, skor arena, dan sinkronisasi layar.
     */
    private function ensureLobbyEditable(GameSession $session): void
    {
        if (in_array($session->status, ['playing', 'finished'], true)) {
            abort(response()->json([
                'success' => false,
                'locked_by_game' => true,
                'message' => 'Kuis sudah dimulai. Pengaturan lobi dikunci dan tidak dapat diubah lagi.',
            ], 423));
        }
    }

    /**
     * Memastikan hanya Guru pembuat sesi atau Administrator yang dapat mengelola sesi ini.
     */
    private function authorizeSessionHost(GameSession $session): void
    {
        if (! Auth::check()) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        $userId = Auth::id();
        $role = Auth::user()->role ?? '';
        $teacherId = $session->user_id ?? $session->teacher_id;

        if ($role !== 'admin' && (int) $teacherId !== (int) $userId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola sesi ini.');
        }
    }
}
