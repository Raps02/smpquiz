<?php

namespace App\Http\Controllers;

use App\Events\GameSessionFinished;
use App\Models\Classroom;
use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
{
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

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('room_code', 'like', "%{$search}%")
                    ->orWhere('quiz_title', 'like', "%{$search}%")
                    ->orWhere('class_name', 'like', "%{$search}%");
            });
        }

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
            'quiz_title' => ['required', 'string', 'max:255'],
            'class_name' => ['nullable', 'string', 'max:100'],
            'session_type' => ['nullable', 'string', 'in:kuis,game,kuis_proyektor,game_rpg'],
            'game_key' => ['nullable', 'string', 'max:50'],
            'game_theme' => ['nullable', 'string', 'max:50'],
            'mode' => ['required', 'in:individu,pvp_kelompok'],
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

        // Ambil data soal dari Bank Soal (Quiz) berdasarkan judul atau ID
        $quiz = Quiz::where('title', $validated['quiz_title'])->with('questions')->first();
        if (! $quiz && is_numeric($validated['quiz_title'])) {
            $quiz = Quiz::with('questions')->find((int) $validated['quiz_title']);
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
                ];
            })->toArray();
        }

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
            'questions_data' => $questionsData,
        ]);

        return redirect()->route('session.lobby', ['room_code' => $session->room_code])
            ->with('success', 'Sesi permainan berhasil dibuat!');
    }

    /**
     * Halaman Lobi Layar Proyektor Guru.
     */
    public function lobby(string $roomCode): View
    {
        $session = null;
        try {
            $session = GameSession::where('room_code', $roomCode)->first();
        } catch (\Throwable $e) {
            $session = null;
        }

        if (! $session) {
            $session = (object) [
                'id' => 1,
                'room_code' => $roomCode,
                'quiz_title' => 'Matematika Dasar Kelas 7 - Bilangan Bulat',
                'mode' => 'individu',
                'status' => 'waiting',
                'is_locked' => false,
            ];
        }

        $user = Auth::user();

        $participants = $session instanceof GameSession
            ? $session->participants()->latest()->get()
            : collect();

        $joinUrl = url('/join?pin='.$session->room_code);

        return view('sessions.lobby', compact('session', 'user', 'participants', 'joinUrl'));
    }

    /**
     * Endpoint polling data peserta untuk layar proyektor.
     */
    public function getParticipants(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        $participants = $session->participants()
            ->orderByDesc('score')
            ->latest()
            ->get(['id', 'student_name', 'avatar', 'score', 'team', 'created_at']);

        $settings = $session->settings ?? [];
        $groupDivision = $settings['group_division'] ?? null;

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
            'is_locked' => (bool) $session->is_locked,
            'status' => $session->status,
            'mode' => $session->mode,
            'group_division' => $groupDivision,
            'data' => $participants,
        ]);
    }

    /**
     * Guru mengeluarkan peserta dari sesi (antisipasi nama aneh / tidak pantas).
     */
    public function removeParticipant(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        if (Auth::check() && Auth::user()->role !== 'admin' && ($session->user_id ?? $session->teacher_id) !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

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

        if (Auth::check() && Auth::user()->role !== 'admin' && ($session->user_id ?? $session->teacher_id) !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $session->update(['is_locked' => ! $session->is_locked]);

        return response()->json([
            'success' => true,
            'is_locked' => $session->is_locked,
            'message' => $session->is_locked ? 'Ruangan dikunci.' : 'Ruangan dibuka kembali.',
        ]);
    }

    /**
     * Guru menekan tombol Mulai Kuis.
     */
    public function start(string $roomCode): RedirectResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        if (Auth::check() && Auth::user()->role !== 'admin' && ($session->user_id ?? $session->teacher_id) !== Auth::id()) {
            abort(403);
        }

        $session->update(['status' => 'playing']);

        return redirect()->route('game.play', ['room_code' => $session->room_code])
            ->with('info', 'Permainan kuis resmi dimulai!');
    }

    /**
     * Guru menutup sesi.
     */
    public function close(string $roomCode): RedirectResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        if (Auth::check() && Auth::user()->role !== 'admin' && ($session->user_id ?? $session->teacher_id) !== Auth::id()) {
            abort(403);
        }

        $session->update(['status' => 'finished']);

        try {
            broadcast(new GameSessionFinished($roomCode));
        } catch (\Throwable $e) {
            // Abaikan jika server reverb belum dinyalakan saat testing lokal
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

    /**
     * Aturan 1: Acak Otomatis (Auto Random Shuffle).
     */
    public function divideGroupsRandom(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        if (Auth::check() && Auth::user()->role !== 'admin' && ($session->user_id ?? $session->teacher_id) !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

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

        $session->update([
            'mode' => 'pvp_kelompok',
            'settings' => $settings,
        ]);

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

        if (Auth::check() && Auth::user()->role !== 'admin' && ($session->user_id ?? $session->teacher_id) !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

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

        $session->update([
            'mode' => 'pvp_kelompok',
            'settings' => $settings,
        ]);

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

        if (Auth::check() && Auth::user()->role !== 'admin' && ($session->user_id ?? $session->teacher_id) !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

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
     * Guru mereset pembagian kelompok kembali ke mode individu.
     */
    public function resetGroups(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();

        if (Auth::check() && Auth::user()->role !== 'admin' && ($session->user_id ?? $session->teacher_id) !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $session->participants()->update(['team' => null]);

        $settings = $session->settings ?? [];
        unset($settings['group_division']);

        $session->update([
            'mode' => 'individu',
            'settings' => $settings,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pembagian kelompok telah di-reset kembali ke mode individu.',
        ]);
    }
}
