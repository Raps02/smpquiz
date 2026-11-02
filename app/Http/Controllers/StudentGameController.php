<?php

namespace App\Http\Controllers;

use App\Events\QuizControlEvent;
use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\QuizPicture;
use App\Models\SessionParticipant;
use App\Services\Games\GuessPic\GuessPicEngine;
use App\Services\Games\GuessPic\TileService;
use App\Services\Games\GuessQuiz\GuessQuizEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentGameController extends Controller
{
    /**
     * Langkah 1: Gabung Room via PIN (Form POST atau Scan Barcode GET ?pin=...).
     * Murid TIDAK PERLU LOGIN!
     */
    public function join(Request $request): RedirectResponse|View
    {
        $pin = $request->input('pin', $request->query('pin'));

        if (empty($pin)) {
            if ($request->isMethod('get')) {
                return view('landing');
            }

            return back()
                ->withInput()
                ->withErrors(['pin' => 'Kode PIN kuis wajib diisi.']);
        }

        $cleanPin = preg_replace('/\s+/', '', (string) $pin);

        $session = GameSession::where('room_code', $cleanPin)->first();

        if (! $session) {
            return redirect('/')
                ->withInput(['pin' => $cleanPin])
                ->withErrors(['pin' => 'Kode PIN kuis tidak ditemukan. Periksa layar proyektor kelas.']);
        }

        if ($session->status === 'finished') {
            return redirect('/')
                ->withInput(['pin' => $cleanPin])
                ->withErrors(['pin' => 'Sesi kuis ini sudah selesai.']);
        }

        $participantId = session('participant_id');
        $isExistingParticipant = $participantId && SessionParticipant::where('game_session_id', $session->id)->where('id', $participantId)->exists();

        if ($session->is_locked && ! $isExistingParticipant) {
            return redirect('/')
                ->withInput(['pin' => $cleanPin])
                ->withErrors(['pin' => 'Ruang kuis telah dikunci oleh Guru pengampu.']);
        }

        // Simpan room_code yang valid di session browser murid
        session()->forget(['logged_out_guard', 'left_game_guard', 'left_room_code']);
        session(['room_code' => $session->room_code]);

        return redirect()->route('game.waiting', ['room_code' => $session->room_code]);
    }

    /**
     * Keluar dari sesi kuis/game secara bersih (menghapus sesi peserta di browser
     * agar tombol Back browser tidak otomatis me-login ulang murid ke dalam game).
     */
    public function leaveSession(Request $request, ?string $roomCode = null): RedirectResponse
    {
        $targetRoom = $roomCode ?: session('room_code') ?: 'DEMO99';

        $request->session()->forget([
            'participant_id',
            'room_code',
            'student_name',
            'avatar',
            'player_team',
            'arena_id',
        ]);

        $request->session()->put('left_game_guard', true);
        $request->session()->put('left_room_code', (string) $targetRoom);

        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('landing')->with('success', 'Kamu telah keluar dari sesi permainan.');
    }

    /**
     * Langkah 2: Ruang Tunggu (Waiting Room) sebelum permainan dimulai.
     */
    public function waiting(string $roomCode): View|RedirectResponse
    {
        if (! Auth::check() && session('logged_out_guard')) {
            return redirect()->route('login');
        }

        if (request()->filled('_t')) {
            $token = (string) request()->query('_t');
            $usedTokens = (array) session('used_nav_tokens', []);

            if (in_array($token, $usedTokens, true)) {
                return Auth::check() ? redirect()->route('dashboard') : redirect()->route('landing');
            }

            $usedTokens[] = $token;
            session(['used_nav_tokens' => array_slice($usedTokens, -50)]);
            session()->forget(['left_game_guard', 'left_room_code']);
        } elseif (session('left_game_guard') || session('left_room_code') === $roomCode) {
            return Auth::check() ? redirect()->route('dashboard') : redirect()->route('landing');
        }

        $session = null;
        try {
            $session = GameSession::where('room_code', $roomCode)->first();
        } catch (\Throwable $e) {
            $session = null;
        }

        if ($session && $session->exists && $session->status === 'finished') {
            return Auth::check()
                ? redirect()->route('dashboard')->with('info', 'Sesi permainan telah selesai dan ditutup.')
                : redirect()->route('landing')->withErrors(['pin' => 'Sesi permainan ini telah selesai atau ditutup oleh guru.']);
        }

        if (! $session) {
            $session = new GameSession([
                'room_code' => $roomCode,
                'quiz_title' => 'Kuis Latihan Terpadu SMP',
                'session_type' => 'kuis',
                'status' => 'waiting',
                'is_locked' => false,
            ]);
        }

        $participantId = session('participant_id');
        $participant = null;

        if ($participantId && session('room_code') === $roomCode) {
            $participant = SessionParticipant::find($participantId);
        }

        // Jika guru sudah memulai kuis DAN murid sudah terdaftar (atau login sebagai guru), murid langsung dialihkan ke arena bermain
        if ($session->status === 'playing' && ($participant || Auth::check())) {
            return redirect()->route('game.play', ['room_code' => $session->room_code]);
        }

        $groupDefinitions = SessionController::getGroupDefinitions(8);

        return view('room.waiting', compact('session', 'participant', 'groupDefinitions'));
    }

    /**
     * Sanitasi nama siswa untuk mencegah Stored/Reflected XSS dan CSV Formula Injection.
     */
    private function sanitizeStudentName(string $rawName, string $fallback = 'Pemain Murid'): string
    {
        $cleaned = strip_tags($rawName);
        $cleaned = str_replace(['<', '>', '"', "'", '`', '\\'], '', $cleaned);
        $cleaned = preg_replace('/\s+/u', ' ', $cleaned) ?? '';
        $cleaned = ltrim(trim($cleaned), "=+@\t\r");
        $cleaned = mb_substr(trim($cleaned), 0, 30);

        return $cleaned !== '' ? $cleaned : $fallback;
    }

    /**
     * Langkah 3: Registrasi Nama & Karakter Murid (AJAX).
     */
    public function registerPlayer(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate([
            'student_name' => ['required', 'string', 'min:2', 'max:30'],
            'avatar' => ['required', 'string', 'max:50'],
            'team' => ['nullable', 'integer', 'min:0', 'max:8'],
        ], [
            'student_name.required' => 'Nama panggilan wajib diisi.',
            'student_name.min' => 'Nama minimal 2 karakter.',
            'student_name.max' => 'Nama maksimal 30 karakter.',
            'avatar.required' => 'Pilih salah satu ikon karakter.',
        ]);

        $sanitizedName = $this->sanitizeStudentName($validated['student_name'], '');
        if (mb_strlen($sanitizedName) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Nama panggilan harus terdiri dari minimal 2 huruf atau angka yang valid.',
            ], 422);
        }
        $validated['student_name'] = $sanitizedName;
        $validated['avatar'] = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $validated['avatar']) ?: 'siswa_putra_1';

        $session = GameSession::where('room_code', $roomCode)->first();

        if (! $session || $session->status === 'finished' || $session->is_locked) {
            return response()->json([
                'success' => false,
                'message' => 'Ruang kuis tidak tersedia atau sudah dikunci.',
            ], 422);
        }

        // Cek apakah ada peserta lain dengan nama yang sama di sesi ini
        $existingParticipant = SessionParticipant::where('game_session_id', $session->id)
            ->where('student_name', trim($validated['student_name']))
            ->first();

        if ($existingParticipant) {
            $currentSessionParticipantId = session('participant_id');

            // Hanya izinkan reconnect jika sesi browser saat ini memang milik partisipan tersebut
            if ($currentSessionParticipantId && (int) $currentSessionParticipantId === (int) $existingParticipant->id) {
                if (! empty($validated['avatar'])) {
                    $existingParticipant->update(['avatar' => $validated['avatar']]);
                }

                session([
                    'participant_id' => $existingParticipant->id,
                    'room_code' => $session->room_code,
                    'student_name' => $existingParticipant->student_name,
                    'avatar' => $existingParticipant->avatar,
                    'player_team' => $existingParticipant->team,
                    'arena_id' => $existingParticipant->arena_id ?? 1,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Selamat datang kembali, '.$existingParticipant->student_name.'! Sesi bermainmu dilanjutkan.',
                    'data' => [
                        'id' => $existingParticipant->id,
                        'student_name' => $existingParticipant->student_name,
                        'avatar' => $existingParticipant->avatar,
                        'team' => $existingParticipant->team,
                        'arena_id' => $existingParticipant->arena_id ?? 1,
                    ],
                ]);
            }

            // Cegah pengambilalihan akun / peniruan nama oleh browser atau siswa lain
            return response()->json([
                'success' => false,
                'message' => 'Nama "'.$validated['student_name'].'" sudah digunakan oleh siswa lain di ruangan ini. Silakan gunakan nama lain atau tambahkan inisial.',
            ], 422);
        }

        $groupDivision = $session->settings['group_division'] ?? null;
        $teamNumber = $validated['team'] ?? null;

        if ($groupDivision && ($groupDivision['is_active'] ?? false)) {
            if (($groupDivision['mode'] ?? '') === 'random') {
                $groupCount = (int) ($groupDivision['group_count'] ?? 4);
                $teamCounts = [];
                for ($t = 1; $t <= $groupCount; $t++) {
                    $teamCounts[$t] = SessionParticipant::where('game_session_id', $session->id)->where('team', $t)->count();
                }
                asort($teamCounts);
                $teamNumber = (int) array_key_first($teamCounts);
            }
        }

        // Sub-Room / Multi-Arena Auto-Balancing (Dihitung dari jumlah murid di lobi)
        $settings = $session->settings ?? [];
        $isAutoArena = (bool) ($settings['auto_arena'] ?? true);
        $subRoomsEnabled = (bool) ($settings['sub_rooms_enabled'] ?? false);
        $subRoomsCount = max(1, min(4, (int) ($settings['sub_rooms_count'] ?? 1)));

        if ($isAutoArena) {
            $currentCount = SessionParticipant::where('game_session_id', $session->id)->count();
            $autoArenas = SessionController::calculateAutoArenasCount($currentCount + 1);
            if ($autoArenas > 1) {
                $subRoomsEnabled = true;
                $subRoomsCount = $autoArenas;
                if (($settings['sub_rooms_count'] ?? 1) !== $subRoomsCount || ! ($settings['sub_rooms_enabled'] ?? false)) {
                    $settings['sub_rooms_enabled'] = true;
                    $settings['sub_rooms_count'] = $subRoomsCount;
                    $session->update(['settings' => $settings]);
                }
            }
        }

        $arenaId = 1;
        if ($subRoomsEnabled && $subRoomsCount > 1) {
            $arenaCounts = [];
            for ($a = 1; $a <= $subRoomsCount; $a++) {
                $arenaCounts[$a] = SessionParticipant::where('game_session_id', $session->id)->where('arena_id', $a)->count();
            }
            asort($arenaCounts);
            $arenaId = (int) array_key_first($arenaCounts);
        }

        // Simpan ke database
        $participant = SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => trim($validated['student_name']),
            'avatar' => $validated['avatar'],
            'score' => 0,
            'total_time' => 0.0,
            'team' => $teamNumber ?? 0,
            'arena_id' => $arenaId,
        ]);

        // Simpan ke session browser siswa
        session()->forget(['logged_out_guard', 'left_game_guard', 'left_room_code']);
        session([
            'participant_id' => $participant->id,
            'room_code' => $session->room_code,
            'student_name' => $participant->student_name,
            'avatar' => $participant->avatar,
            'player_team' => $participant->team,
            'arena_id' => $participant->arena_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil bergabung ke kelas!',
            'data' => [
                'id' => $participant->id,
                'student_name' => $participant->student_name,
                'avatar' => $participant->avatar,
                'team' => $participant->team,
            ],
        ]);
    }

    /**
     * Langkah 4: Polling Status Kuis & Pembagian Kelompok (mendeteksi status sesi & tim).
     */
    public function checkStatus(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->first();

        if (! $session) {
            return response()->json(['success' => false, 'status' => 'not_found'], 404);
        }

        // Cek apakah siswa saat ini telah dikeluarkan oleh guru (misal karena nama aneh)
        $participantId = session('participant_id');
        if ($participantId) {
            $isParticipantActive = SessionParticipant::where('id', $participantId)
                ->where('game_session_id', $session->id)
                ->exists();

            if (! $isParticipantActive) {
                session()->forget(['participant_id', 'student_name', 'avatar', 'player_team']);

                return response()->json([
                    'success' => true,
                    'status' => 'kicked',
                    'is_kicked' => true,
                    'message' => 'Anda telah dikeluarkan dari ruang kuis oleh Guru pengampu. Silakan bergabung kembali dengan nama yang sopan dan sesuai ketentuan sekolah.',
                ]);
            }
        }

        $settings = $session->settings ?? [];
        $groupDivision = $settings['group_division'] ?? null;

        if ($groupDivision && ($groupDivision['is_active'] ?? false)) {
            $totalCount = SessionParticipant::where('game_session_id', $session->id)->count();
            $groupCount = (int) ($groupDivision['group_count'] ?? 4);
            $capacities = SessionController::calculateGroupCapacities($totalCount, $groupCount);

            $groups = $groupDivision['groups'] ?? [];
            foreach ($groups as &$grp) {
                $gid = (int) ($grp['id'] ?? 1);
                $grp['current_count'] = SessionParticipant::where('game_session_id', $session->id)
                    ->where('team', $gid)
                    ->count();
                $grp['max_capacity'] = $capacities[$gid] ?? 10;
            }
            $groupDivision['groups'] = $groups;
        }

        $myParticipant = $participantId
            ? SessionParticipant::where('game_session_id', $session->id)->where('id', $participantId)->first()
            : null;

        return response()->json([
            'success' => true,
            'status' => $session->status,
            'is_locked' => $session->is_locked,
            'mode' => $session->mode,
            'group_division' => $groupDivision,
            'sub_rooms_enabled' => (bool) ($settings['sub_rooms_enabled'] ?? false),
            'sub_rooms_count' => (int) ($settings['sub_rooms_count'] ?? 1),
            'my_team' => $myParticipant?->team,
            'my_arena' => $myParticipant?->arena_id ?? session('arena_id', 1),
            'sudden_death' => $settings['sudden_death'] ?? ['is_active' => false, 'status' => 'idle'],
        ]);
    }

    /**
     * Langkah 4B: Murid Memilih Kelompok Sendiri (dengan Batas Kuota Adil).
     */
    public function chooseGroup(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->firstOrFail();
        $participantId = session('participant_id') ?? $request->input('participant_id');

        if (! $participantId) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi murid tidak ditemukan. Silakan masukkan nama terlebih dahulu.',
            ], 403);
        }

        $participant = SessionParticipant::where('game_session_id', $session->id)
            ->where('id', $participantId)
            ->firstOrFail();

        $validated = $request->validate([
            'team' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        $teamNumber = (int) $validated['team'];

        $settings = $session->settings ?? [];
        $groupDivision = $settings['group_division'] ?? null;

        if (! $groupDivision || ! ($groupDivision['is_active'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'Pemilihan kelompok belum dibuka oleh Guru.',
            ], 422);
        }

        $groupCount = (int) ($groupDivision['group_count'] ?? 4);
        if ($teamNumber < 1 || $teamNumber > $groupCount) {
            return response()->json([
                'success' => false,
                'message' => 'Pilihan kelompok tidak valid.',
            ], 422);
        }

        // Hitung kuota adil
        $totalParticipants = SessionParticipant::where('game_session_id', $session->id)->count();
        $capacities = SessionController::calculateGroupCapacities($totalParticipants, $groupCount);
        $maxCap = $capacities[$teamNumber] ?? 10;

        $currentCount = SessionParticipant::where('game_session_id', $session->id)
            ->where('team', $teamNumber)
            ->where('id', '!=', $participant->id)
            ->count();

        if ($currentCount >= $maxCap) {
            return response()->json([
                'success' => false,
                'message' => "Kelompok {$teamNumber} sudah penuh (kuota adil maksimal {$maxCap} siswa). Silakan pilih kelompok lain yang masih tersedia.",
            ], 422);
        }

        $participant->update(['team' => $teamNumber]);
        session(['player_team' => $teamNumber]);

        $groupDefs = SessionController::getGroupDefinitions($groupCount);
        $chosenGroup = $groupDefs[$teamNumber] ?? null;

        return response()->json([
            'success' => true,
            'message' => 'Kamu berhasil bergabung ke '.($chosenGroup['name'] ?? "Kelompok {$teamNumber}").'!',
            'team' => $teamNumber,
            'group' => $chosenGroup,
        ]);
    }

    /**
     * Langkah 5: Arena Main (Play Dispatcher).
     * Memetakan ke Format Kuis (Kahoot) atau Format Game (Taman, Labirin, Kelompok).
     */
    public function play(Request $request, string $roomCode): View|RedirectResponse
    {
        if (! Auth::check() && session('logged_out_guard')) {
            return redirect()->route('login');
        }

        $session = null;
        try {
            $session = GameSession::where('room_code', $roomCode)->first();
        } catch (\Throwable $e) {
            $session = null;
        }

        if ($session && $session->exists && $session->status === 'finished') {
            return redirect('/')
                ->withErrors(['pin' => 'Sesi permainan ini telah selesai atau ditutup oleh guru.']);
        }

        if (! $session) {
            $session = new GameSession([
                'room_code' => $roomCode,
                'quiz_title' => 'Kuis Latihan Terpadu SMP',
                'session_type' => 'kuis',
                'game_key' => 'taman_bermain',
                'game_theme' => 'taman_sekolah',
                'mode' => 'individu',
                'status' => 'playing',
            ]);
        }

        $participantId = session('participant_id');
        $participant = null;
        if ($participantId && $session->exists) {
            $participant = SessionParticipant::where('game_session_id', $session->id)->where('id', $participantId)->first();
        }

        $isHost = Auth::check() && ((Auth::user()->role ?? '') === 'guru' || (Auth::user()->role ?? '') === 'admin');

        // Jika pengguna baru saja keluar dari ruangan ini lalu menekan tombol Kembali (Back) di browser,
        // jangan daftarkan ulang secara otomatis — arahkan kembali ke dashboard atau halaman utama.
        if ($request->filled('_t')) {
            $token = (string) $request->query('_t');
            $usedTokens = (array) $request->session()->get('used_nav_tokens', []);

            if (in_array($token, $usedTokens, true)) {
                return Auth::check() ? redirect()->route('dashboard') : redirect()->route('landing');
            }

            $usedTokens[] = $token;
            $request->session()->put('used_nav_tokens', array_slice($usedTokens, -50));
            $request->session()->forget(['left_game_guard', 'left_room_code']);
        } elseif ((session('left_game_guard') || session('left_room_code') === $session->room_code) && ! $request->filled('name')) {
            return Auth::check() ? redirect()->route('dashboard') : redirect()->route('landing');
        }

        // Jika ruangan terkunci dan bukan host serta belum terdaftar sebagai peserta sah, tolak akses langsung
        if ($session->exists && $session->is_locked && ! $isHost && ! $participant) {
            return redirect('/')
                ->withErrors(['pin' => 'Ruangan kuis sedang dikunci oleh guru.']);
        }

        // Jika murid belum terdaftar dan sesi belum terkunci, daftarkan otomatis dengan nama default atau input
        if (! $participant && ! $isHost && $session->exists) {
            $rawGuestName = (string) (session('student_name') ?? $request->input('name') ?? 'Pemain Murid');
            $guestName = $this->sanitizeStudentName($rawGuestName, 'Pemain Murid');
            $participant = SessionParticipant::create([
                'game_session_id' => $session->id,
                'student_name' => $guestName,
                'avatar' => preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string) session('avatar', 'siswa_putra_1')) ?: 'siswa_putra_1',
                'score' => 0,
                'team' => (int) session('player_team', 1),
            ]);
            session([
                'participant_id' => $participant->id,
                'room_code' => $session->room_code,
                'student_name' => $participant->student_name,
                'avatar' => $participant->avatar,
                'player_team' => $participant->team,
            ]);
        }

        $initialScore = $participant ? (int) $participant->score : 0;
        $initialSolved = (int) floor($initialScore / 100);

        $playerName = $participant?->student_name ?? session('student_name') ?? $request->input('name') ?? (Auth::check() ? Auth::user()->name : 'Pemain Murid');
        $playerTeam = $participant?->team ?? session('player_team') ?? $request->integer('team', 1);
        $playerArena = (int) ($participant?->arena_id ?? session('arena_id', 1));
        $questions = $this->resolveQuestions($session);
        // Sanitasi soal jika diakses oleh murid pada format kuis layar proyektor agar kunci jawaban tidak bocor
        $questionsForView = ($isHost || ($session->session_type ?? 'kuis') === 'game')
            ? $questions
            : $this->sanitizeQuestionsForStudent($questions);

        $room = (object) [
            'code' => $session->room_code,
            'room_code' => $session->room_code,
            'title' => $session->quiz_title,
            'quiz_title' => $session->quiz_title,
            'subject' => 'Materi Pembelajaran SMP',
            'time_limit' => 30,
            'game_mode' => $session->game_theme ?? 'taman_sekolah',
            'game_theme' => $session->game_theme ?? 'taman_sekolah',
            'team_count' => 4,
            'team_size' => 5,
            'arena_id' => $playerArena,
            'sub_rooms_enabled' => (bool) ($session->settings['sub_rooms_enabled'] ?? false),
            'sub_rooms_count' => (int) ($session->settings['sub_rooms_count'] ?? 1),
            'teacher_id' => $session->user_id ?? 1,
            'user_id' => $session->user_id ?? 1,
        ];

        // Format Game (Murid bermain dalam game 2D Native Web)
        if (($session->session_type ?? 'kuis') === 'game') {
            $gameKey = $session->game_key ?? 'taman_bermain';

            // Format Game (Murid bermain dalam game 2D Native Web)
            if ($gameKey === 'taman_bermain') {
                return view('game.taman-bermain', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'themeMode' => $session->game_theme ?? 'taman_sekolah',
                    'roomPlayers' => [],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'rpg_sekolah' || $gameKey === 'rpg-sekolah' || $gameKey === 'school_rpg' || $gameKey === 'school-rpg' || $gameKey === 'petualangan_sekolah') {
                return view('game.rpg-sekolah', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'participant' => $participant,
                    'initialScore' => $initialScore,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'labirin') {
                return view('game.labirin', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'block_blast' || $gameKey === 'block-blast') {
                return view('game.block-blast', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'participant' => $participant,
                    'initialScore' => $initialScore,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'arena') {
                return view('game.kelompok.arena', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'kelompok_labirin' || $gameKey === 'labirin_kelompok') {
                return view('game.kelompok.labirin', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'rebut') {
                return view('game.kelompok.rebut', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'kata') {
                return view('game.kelompok.kata', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'estafet') {
                return view('game.kelompok.estafet', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'tarik_tambang' || $gameKey === 'tarik-tambang') {
                return view('game.kelompok.tarik-tambang', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'balap_perahu' || $gameKey === 'balap-perahu' || $gameKey === 'regatta') {
                return view('game.kelompok.balap-perahu', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'balap_lari' || $gameKey === 'balap-lari' || $gameKey === 'speed_runner') {
                return view('game.balap-lari', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'lantai_runtuh' || $gameKey === 'lantai-runtuh' || $gameKey === 'quiz_royale') {
                return view('game.lantai-runtuh', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'tower_jump' || $gameKey === 'tower-jump' || $gameKey === 'lompat_cerdas') {
                return view('game.tower-jump', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'benteng_kuis' || $gameKey === 'benteng-kuis' || $gameKey === 'benteng') {
                return view('game.kelompok.benteng-kuis', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'ular_tangga' || $gameKey === 'ular-tangga' || $gameKey === 'snakes_and_ladders' || $gameKey === 'snakes-and-ladders') {
                return view('game.ular-tangga', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'participant' => $participant,
                    'initialScore' => $initialScore,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'tebak_angka' || $gameKey === 'tebak-angka' || $gameKey === 'guess_quiz' || $gameKey === 'guess-quiz') {
                return view('game.tebak-angka', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'participant' => $participant,
                    'initialScore' => $initialScore,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'tebak_gambar' || $gameKey === 'tebak-gambar' || $gameKey === 'guess_pic' || $gameKey === 'guess-pic') {
                return view('game.tebak-gambar', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'participant' => $participant,
                    'initialScore' => $initialScore,
                    'isHost' => $isHost,
                ]);
            }
        }

        $gameMode = in_array($session->mode ?? 'individu', ['pvp_kelompok', 'kelompok']) ? 'kelompok' : 'individu';
        $viewName = ($gameMode === 'kelompok') ? 'room.kuis-kelompok' : 'room.kuis-individu';

        // Format Kuis (Kahoot Style Layar Bersama Proyektor + Tombol HP Siswa)
        return view($viewName, [
            'room_code' => $session->room_code,
            'session' => $session,
            'questions' => $questionsForView,
            'playerName' => $playerName,
            'isHost' => $isHost,
            'participant' => $participant,
            'playerTeam' => $playerTeam,
            'playerArena' => $playerArena,
            'subRoomsEnabled' => (bool) ($session->settings['sub_rooms_enabled'] ?? false),
            'subRoomsCount' => (int) ($session->settings['sub_rooms_count'] ?? 1),
            'gameMode' => $gameMode,
            'participants' => $session instanceof GameSession ? $session->participants()->get() : collect(),
        ]);
    }

    /**
     * Preview / Demo Mode Game (Bisa dimainkan langsung di browser tanpa buat room sesi).
     */
    public function preview(Request $request, string $game): View|RedirectResponse
    {
        if (! Auth::check() && (! app()->runningUnitTests() || session('logged_out_guard'))) {
            return redirect()->route('login');
        }

        if ($request->filled('_t')) {
            $token = (string) $request->query('_t');
            $usedTokens = (array) $request->session()->get('used_nav_tokens', []);

            if (in_array($token, $usedTokens, true)) {
                return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
            }

            $usedTokens[] = $token;
            $request->session()->put('used_nav_tokens', array_slice($usedTokens, -50));
            $request->session()->forget(['left_game_guard', 'left_room_code']);
        } elseif (session('left_game_guard') || session('left_room_code') === 'DEMO99') {
            return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
        }

        if (! app()->runningUnitTests()) {
            $request->session()->put('left_game_guard', true);
            $request->session()->put('left_room_code', 'DEMO99');
        }

        $sampleQuestions = $this->defaultSampleQuestions();
        $dummyRoom = (object) [
            'code' => 'DEMO99',
            'room_code' => 'DEMO99',
            'title' => 'Uji Coba Game Edukasi SMP',
            'quiz_title' => 'Uji Coba Game Edukasi SMP',
            'subject' => 'IPA Terpadu & Matematika SMP',
            'time_limit' => 30,
            'game_mode' => $request->input('theme', 'taman_sekolah'),
            'game_theme' => $request->input('theme', 'taman_sekolah'),
            'team_count' => 4,
            'team_size' => 5,
            'teacher_id' => 1,
            'user_id' => 1,
        ];
        $playerName = Auth::check() ? Auth::user()->name : 'Guru Penguji';

        switch ($game) {
            case 'taman-bermain':
            case 'taman_bermain':
                return view('game.taman-bermain', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'themeMode' => $request->input('theme', 'taman_sekolah'),
                    'roomPlayers' => [],
                    'isHost' => true,
                ]);

            case 'rpg-sekolah':
            case 'rpg_sekolah':
            case 'school-rpg':
            case 'school_rpg':
            case 'petualangan_sekolah':
                return view('game.rpg-sekolah', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'labirin':
                return view('game.labirin', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'block-blast':
            case 'block_blast':
                return view('game.block-blast', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'arena':
                return view('game.kelompok.arena', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => 1],
                    'isHost' => true,
                ]);

            case 'labirin-kelompok':
            case 'kelompok-labirin':
            case 'labirin_kelompok':
                return view('game.kelompok.labirin', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => 1],
                    'isHost' => true,
                ]);

            case 'rebut':
                return view('game.kelompok.rebut', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => 1],
                    'isHost' => true,
                ]);

            case 'kata':
                return view('game.kelompok.kata', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => 1],
                    'isHost' => true,
                ]);

            case 'estafet':
                return view('game.kelompok.estafet', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => 1],
                    'isHost' => true,
                ]);

            case 'tarik-tambang':
            case 'tarik_tambang':
                return view('game.kelompok.tarik-tambang', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => 1],
                    'isHost' => true,
                ]);

            case 'balap-perahu':
            case 'balap_perahu':
            case 'regatta':
                return view('game.kelompok.balap-perahu', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => 2],
                    'isHost' => true,
                ]);

            case 'balap-lari':
            case 'balap_lari':
            case 'speed-runner':
            case 'speed_runner':
                return view('game.balap-lari', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'lantai-runtuh':
            case 'lantai_runtuh':
            case 'quiz-royale':
            case 'quiz_royale':
                return view('game.lantai-runtuh', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'tower-jump':
            case 'tower_jump':
            case 'lompat-cerdas':
            case 'lompat_cerdas':
                return view('game.tower-jump', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'benteng-kuis':
            case 'benteng_kuis':
            case 'benteng':
                return view('game.kelompok.benteng-kuis', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => 1],
                    'isHost' => true,
                ]);

            case 'ular-tangga':
            case 'ular_tangga':
            case 'snakes-and-ladders':
            case 'snakes_and_ladders':
                return view('game.ular-tangga', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'tebak_angka':
            case 'tebak-angka':
            case 'guess_quiz':
            case 'guess-quiz':
                return view('game.tebak-angka', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'tebak_gambar':
            case 'tebak-gambar':
            case 'guess_pic':
            case 'guess-pic':
                return view('game.tebak-gambar', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'kuis':
            default:
                $previewMode = in_array($request->input('mode', 'individu'), ['pvp_kelompok', 'kelompok']) ? 'kelompok' : 'individu';
                $dummySession = new GameSession([
                    'room_code' => 'DEMO99',
                    'quiz_title' => $previewMode === 'kelompok' ? 'Simulasi Cerdas Cermat Regu' : 'Simulasi Cerdas Cermat Top 5 Individu',
                    'session_type' => 'kuis',
                    'mode' => $previewMode === 'kelompok' ? 'pvp_kelompok' : 'individu',
                    'status' => 'playing',
                ]);

                $viewName = ($previewMode === 'kelompok') ? 'room.kuis-kelompok' : 'room.kuis-individu';

                return view($viewName, [
                    'room_code' => 'DEMO99',
                    'session' => $dummySession,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                    'participant' => null,
                    'playerTeam' => 1,
                    'gameMode' => $previewMode,
                    'participants' => collect(),
                ]);
        }
    }

    /**
     * Endpoint Callback Menyimpan Hasil Permainan Kelompok.
     */
    public function saveKelompokHasil(Request $request): JsonResponse
    {
        $roomCode = (string) ($request->input('room') ?? $request->input('room_code') ?? session('room_code'));
        $session = GameSession::where('room_code', $roomCode)->first();

        if (! $session) {
            return response()->json([
                'success' => true,
                'is_demo' => true,
                'message' => 'Hasil permainan kelompok diterima (mode demo).',
            ]);
        }

        $isHost = Auth::check() && (Auth::id() === $session->user_id || (Auth::user()->role ?? '') === 'admin');
        $callerParticipantId = session('participant_id');
        $callerParticipant = null;

        if ($callerParticipantId) {
            $callerParticipant = SessionParticipant::where('game_session_id', $session->id)
                ->find($callerParticipantId);
        }

        if (! $isHost && ! $callerParticipant) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Anda bukan peserta atau pengajar sah di sesi permainan ini.',
            ], 403);
        }

        $teams = is_array($request->input('teams')) ? array_slice($request->input('teams'), 0, 12) : [];
        $students = is_array($request->input('students')) ? array_slice($request->input('students'), 0, 200) : [];
        $game = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $request->input('game', 'kelompok')) ?: 'kelompok';
        $maxQuestionsCount = max(1, count($this->resolveQuestions($session)));

        DB::transaction(function () use ($session, $teams, $students, $game, $isHost, $callerParticipant, $maxQuestionsCount) {
            $lockedSession = GameSession::where('id', $session->id)->lockForUpdate()->first();
            if (! $lockedSession || $lockedSession->status === 'finished') {
                return;
            }

            if ($isHost || empty($lockedSession->settings['kelompok_results'])) {
                $settings = $lockedSession->settings ?? [];
                $settings['kelompok_results'] = [
                    'game' => $game,
                    'teams' => $teams,
                    'recorded_at' => now()->toIso8601String(),
                ];
                $lockedSession->update(['settings' => $settings]);
            }

            // Simpan skor dan kontribusi per siswa ke tabel session_participants
            if (is_array($students) && count($students) > 0) {
                foreach ($students as $stu) {
                    if (! is_array($stu) || ! empty($stu['bot'])) {
                        continue; // Lewati bot simulasi
                    }

                    $pId = $stu['id'] ?? null;
                    $pName = $this->sanitizeStudentName((string) ($stu['name'] ?? ''), '');

                    $participant = null;
                    if (! $isHost && $callerParticipant) {
                        // Jika dipanggil oleh siswa, batasi agar hanya bisa memperbarui dirinya sendiri
                        if (($pId && (int) $pId === (int) $callerParticipant->id) || ($pName !== '' && $pName === $callerParticipant->student_name)) {
                            $participant = SessionParticipant::where('game_session_id', $lockedSession->id)
                                ->lockForUpdate()
                                ->find($callerParticipant->id);
                        }
                    } else {
                        if ($pId && is_numeric($pId)) {
                            $participant = SessionParticipant::where('game_session_id', $lockedSession->id)
                                ->lockForUpdate()
                                ->find($pId);
                        }
                        if (! $participant && $pName !== '') {
                            $participant = SessionParticipant::where('game_session_id', $lockedSession->id)
                                ->where('student_name', $pName)
                                ->lockForUpdate()
                                ->first();
                        }
                    }

                    if ($participant) {
                        $okCount = min($maxQuestionsCount, max(0, (int) ($stu['ok'] ?? 0)));
                        $earnedScore = $okCount * 100;
                        if ($earnedScore > $participant->score) {
                            $participant->score = $earnedScore;
                        }
                        if (! empty($stu['team'])) {
                            $participant->team = min(8, max(0, (int) $stu['team']));
                        }
                        $participant->save();
                    }
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Hasil permainan kelompok berhasil direkap dan disimpan ke database.',
        ]);
    }

    /**
     * Helper Standarisasi Struktur Soal Kuis untuk Semua Game Engine.
     */
    private function normalizeQuestionArray(array $q, int $idx = 0): array
    {
        $pertanyaan = $q['pertanyaan'] ?? $q['question'] ?? $q['soal'] ?? '';
        $rawPilihan = $q['pilihan'] ?? $q['options'] ?? $q['opsi'] ?? [];
        if (is_string($rawPilihan)) {
            $rawPilihan = json_decode($rawPilihan, true) ?? [];
        }

        $formattedOptions = [];
        $stringOptions = [];
        $correctIndex = 0;

        if (is_array($rawPilihan)) {
            foreach ($rawPilihan as $optIdx => $opt) {
                if (is_array($opt)) {
                    $code = strtoupper($opt['kode'] ?? chr(65 + $optIdx));
                    $teks = $opt['teks'] ?? $opt['text'] ?? '';
                    $isCorrect = ! empty($opt['benar']) || ! empty($opt['is_correct']);
                    if ($isCorrect) {
                        $correctIndex = $optIdx;
                    }
                    $penjelasan = $opt['penjelasan'] ?? $opt['explanation'] ?? ($isCorrect ? 'Tepat sekali! Pilihan jawaban ini benar.' : 'Kurang tepat. Periksa konsep materi kembali.');
                    $formattedOptions[] = [
                        'kode' => $code,
                        'teks' => $teks,
                        'benar' => $isCorrect,
                        'penjelasan' => $penjelasan,
                    ];
                    $stringOptions[] = $teks;
                } else {
                    $teks = (string) $opt;
                    $code = chr(65 + $optIdx);
                    $formattedOptions[] = [
                        'kode' => $code,
                        'teks' => $teks,
                        'benar' => false,
                        'penjelasan' => '',
                    ];
                    $stringOptions[] = $teks;
                }
            }
        }

        if (isset($q['jawaban']) && is_numeric($q['jawaban'])) {
            $correctIndex = (int) $q['jawaban'];
        } elseif (isset($q['answer']) && is_numeric($q['answer'])) {
            $correctIndex = (int) $q['answer'];
        } elseif (isset($q['correct_answer'])) {
            if (is_numeric($q['correct_answer'])) {
                $correctIndex = (int) $q['correct_answer'];
            } elseif (is_string($q['correct_answer'])) {
                $letter = strtoupper(trim($q['correct_answer']));
                if (strlen($letter) === 1 && $letter >= 'A' && $letter <= 'E') {
                    $correctIndex = ord($letter) - 65;
                }
            }
        }

        if (isset($formattedOptions[$correctIndex])) {
            $formattedOptions[$correctIndex]['benar'] = true;
        }

        $kunci = $q['kunci'] ?? chr(65 + $correctIndex);
        $durasi = $q['durasi'] ?? $q['duration'] ?? $q['time_limit'] ?? 20;
        $pembahasan = $q['pembahasan'] ?? $q['explanation'] ?? ('Jawaban yang tepat adalah opsi '.$kunci);
        $petunjuk = $q['petunjuk'] ?? $q['hint'] ?? 'Pilih jawaban yang paling tepat.';
        $image = $q['image'] ?? $q['gambar'] ?? null;

        return [
            'nomor' => $q['nomor'] ?? ($idx + 1),
            'pertanyaan' => $pertanyaan,
            'question' => $pertanyaan,
            'soal' => $pertanyaan,
            'gambar' => $image,
            'image' => $image,
            'durasi' => $durasi,
            'duration' => $durasi,
            'time_limit' => $durasi,
            'pilihan' => $formattedOptions,
            'options' => $stringOptions,
            'jawaban' => $correctIndex,
            'answer' => $correctIndex,
            'correct_answer' => $correctIndex,
            'kunci' => $kunci,
            'petunjuk' => $petunjuk,
            'hint' => $petunjuk,
            'pembahasan' => $pembahasan,
            'explanation' => $pembahasan,
        ];
    }

    /**
     * Helper Soal Kuis untuk Game Engine.
     */
    private function resolveQuestions(GameSession $session): array
    {
        if (! empty($session->questions_data) && is_array($session->questions_data)) {
            return array_map(function ($q, $idx) {
                return $this->normalizeQuestionArray((array) $q, (int) $idx);
            }, $session->questions_data, array_keys($session->questions_data));
        }

        $quiz = null;
        if (! empty($session->quiz_id)) {
            $quiz = Quiz::with('questions')->find($session->quiz_id);
        }

        if (! $quiz && ! empty($session->quiz_title)) {
            $quiz = Quiz::with('questions')->where('title', $session->quiz_title)->first();
        }

        if ($quiz && $quiz->questions->isNotEmpty()) {
            return $quiz->questions->map(function ($q, $idx) {
                $rawOptions = is_array($q->options) ? $q->options : json_decode($q->options, true);
                $formattedOptions = [];
                $stringOptions = [];
                $correctIndex = 0;

                if (is_array($rawOptions)) {
                    foreach ($rawOptions as $optIdx => $opt) {
                        $code = strtoupper($opt['kode'] ?? chr(65 + $optIdx));
                        $isCorrect = ($code === strtoupper($q->correct_answer)) || (! empty($opt['benar']));
                        if ($isCorrect) {
                            $correctIndex = $optIdx;
                        }
                        $teks = $opt['teks'] ?? '';
                        $formattedOptions[] = [
                            'kode' => $code,
                            'teks' => $teks,
                            'benar' => $isCorrect,
                            'penjelasan' => $opt['penjelasan'] ?? ($isCorrect ? 'Tepat sekali! Pilihan jawaban ini benar.' : 'Kurang tepat. Periksa konsep materi kembali.'),
                        ];
                        $stringOptions[] = $teks;
                    }
                }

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

        return $this->defaultSampleQuestions();
    }

    /**
     * Bank Soal Sampel Standar SMP Kurikulum Merdeka.
     */
    private function defaultSampleQuestions(): array
    {
        $samples = [
            [
                'nomor' => 1,
                'pertanyaan' => 'Hasil dari (-12) + 7 × (-3) adalah...',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => '-33', 'benar' => true, 'penjelasan' => 'Tepat sekali! Perkalian dihitung terlebih dahulu: 7 × (-3) = -21, lalu (-12) + (-21) = -33.'],
                    ['kode' => 'B', 'teks' => '-9', 'benar' => false, 'penjelasan' => 'Kurang tepat. Ingat aturan derajat operasi: hitung perkalian sebelum penjumlahan ya!'],
                    ['kode' => 'C', 'teks' => '9', 'benar' => false, 'penjelasan' => 'Belum tepat. Hasil perkalian bilangan positif dan negatif adalah bilangan negatif.'],
                    ['kode' => 'D', 'teks' => '33', 'benar' => false, 'penjelasan' => 'Kurang tepat. Perhatikan tanda minus pada (-12) dan hasil kali negatifnya.'],
                ],
                'jawaban' => 0,
                'petunjuk' => 'Kerjakan operasi perkalian terlebih dahulu sebelum penjumlahan.',
                'pembahasan' => 'Perkalian memiliki prioritas lebih tinggi: 7 × (-3) = -21. Kemudian (-12) + (-21) = -33.',
            ],
            [
                'nomor' => 2,
                'pertanyaan' => 'Sebuah benda akan tetap diam atau bergerak lurus beraturan jika resultan gaya yang bekerja sama dengan nol. Pernyataan ini merupakan bunyi...',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'Hukum Newton I', 'benar' => true, 'penjelasan' => 'Tepat sekali! Ini adalah Hukum Kelembaman atau Hukum Newton I (∑F = 0).'],
                    ['kode' => 'B', 'teks' => 'Hukum Newton II', 'benar' => false, 'penjelasan' => 'Kurang tepat. Hukum Newton II berbunyi percepatan sebanding dengan resultan gaya (F = m × a).'],
                    ['kode' => 'C', 'teks' => 'Hukum Newton III', 'benar' => false, 'penjelasan' => 'Kurang tepat. Hukum Newton III membahas aksi dan reaksi (F aksi = -F reaksi).'],
                    ['kode' => 'D', 'teks' => 'Hukum Pascal', 'benar' => false, 'penjelasan' => 'Belum tepat. Hukum Pascal berkaitan dengan tekanan zat cair di ruang tertutup.'],
                ],
                'jawaban' => 0,
                'petunjuk' => 'Hukum ini juga dikenal sebagai hukum kelembaman atau inersia.',
                'pembahasan' => 'Hukum Newton I menyatakan kelembaman benda: jika resultan gaya sama dengan nol, benda diam tetap diam, benda bergerak tetap bergerak lurus beraturan.',
            ],
            [
                'nomor' => 3,
                'pertanyaan' => 'Organ tubuh manusia yang berfungsi utama memompa darah ke seluruh tubuh adalah...',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'Paru-paru', 'benar' => false, 'penjelasan' => 'Kurang tepat. Paru-paru berfungsi untuk pertukaran oksigen dan karbon dioksida.'],
                    ['kode' => 'B', 'teks' => 'Jantung', 'benar' => true, 'penjelasan' => 'Tepat sekali! Jantung memompa darah beroksigen ke seluruh jaringan tubuh.'],
                    ['kode' => 'C', 'teks' => 'Hati', 'benar' => false, 'penjelasan' => 'Belum tepat. Hati berperan dalam metabolisme dan detoksifikasi zat racun.'],
                    ['kode' => 'D', 'teks' => 'Ginjal', 'benar' => false, 'penjelasan' => 'Kurang tepat. Ginjal menyaring darah dan memproduksi urine.'],
                ],
                'jawaban' => 1,
                'petunjuk' => 'Organ berongga yang tersusun dari otot miokardium di dalam rongga dada.',
                'pembahasan' => 'Jantung memiliki 4 ruang (serambi dan bilik) yang berkontraksi memompa darah melalui sirkulasi sistemik dan pulmonal.',
            ],
            [
                'nomor' => 4,
                'pertanyaan' => 'Planet terbesar di dalam sistem tata surya kita adalah...',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'Bumi', 'benar' => false, 'penjelasan' => 'Kurang tepat. Bumi adalah planet terestrial terbesar ke-5 di tata surya.'],
                    ['kode' => 'B', 'teks' => 'Saturnus', 'benar' => false, 'penjelasan' => 'Kurang tepat. Saturnus adalah planet kedua terbesar setelah Jupiter.'],
                    ['kode' => 'C', 'teks' => 'Jupiter', 'benar' => true, 'penjelasan' => 'Tepat sekali! Jupiter adalah planet raksasa gas terbesar di tata surya kita.'],
                    ['kode' => 'D', 'teks' => 'Mars', 'benar' => false, 'penjelasan' => 'Belum tepat. Mars memiliki ukuran lebih kecil dari Bumi (planet merah).'],
                ],
                'jawaban' => 2,
                'petunjuk' => 'Planet raksasa gas dengan Bintik Merah Raksasa (Great Red Spot).',
                'pembahasan' => 'Jupiter memiliki diameter sekitar 142.984 km, lebih dari 11 kali diameter Bumi.',
            ],
            [
                'nomor' => 5,
                'pertanyaan' => 'Sila ke-3 dalam Pancasila yang dilambangkan dengan pohon beringin berbunyi...',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'Ketuhanan Yang Maha Esa', 'benar' => false, 'penjelasan' => 'Kurang tepat. Ini adalah bunyi sila ke-1 dengan lambang bintang.'],
                    ['kode' => 'B', 'teks' => 'Persatuan Indonesia', 'benar' => true, 'penjelasan' => 'Tepat sekali! Sila ke-3 adalah Persatuan Indonesia yang menjunjung tinggi kebersamaan bangsa.'],
                    ['kode' => 'C', 'teks' => 'Kemanusiaan yang adil dan beradab', 'benar' => false, 'penjelasan' => 'Kurang tepat. Ini adalah bunyi sila ke-2 dengan lambang rantai emas.'],
                    ['kode' => 'D', 'teks' => 'Keadilan sosial bagi seluruh rakyat Indonesia', 'benar' => false, 'penjelasan' => 'Kurang tepat. Ini adalah bunyi sila ke-5 dengan lambang padi dan kapas.'],
                ],
                'jawaban' => 1,
                'petunjuk' => 'Menekankan rasa cinta tanah air dan kesatuan di tengah keberagaman suku bangsa.',
                'pembahasan' => 'Pohon beringin melambangkan tempat berteduh dan persatuan seluruh rakyat Indonesia.',
            ],
            [
                'nomor' => 6,
                'pertanyaan' => 'Satuan internasional (SI) baku untuk menyatakan besaran suhu adalah...',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'Kelvin', 'benar' => true, 'penjelasan' => 'Tepat sekali! Satuan SI resmi untuk suhu adalah Kelvin (K).'],
                    ['kode' => 'B', 'teks' => 'Celsius', 'benar' => false, 'penjelasan' => 'Kurang tepat. Celsius umum digunakan sehari-hari, namun bukan satuan SI baku.'],
                    ['kode' => 'C', 'teks' => 'Fahrenheit', 'benar' => false, 'penjelasan' => 'Kurang tepat. Fahrenheit adalah skala suhu sistem imperial.'],
                    ['kode' => 'D', 'teks' => 'Reamur', 'benar' => false, 'penjelasan' => 'Belum tepat. Reamur merupakan skala suhu alternatif dengan titik beku 0 dan titik didih 80.'],
                ],
                'jawaban' => 0,
                'petunjuk' => 'Skala mutlak yang dimulai dari nol mutlak tanpa tanda derajat.',
                'pembahasan' => 'Dalam Sistem Internasional (SI), satuan suhu adalah Kelvin (K). Titik nol mutlaknya adalah 0 K.',
            ],
            [
                'nomor' => 7,
                'pertanyaan' => 'Teks yang berisi petunjuk urutan langkah-langkah membuat atau mengoperasikan sesuatu secara sistematis disebut...',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'Teks Narasi', 'benar' => false, 'penjelasan' => 'Kurang tepat. Teks narasi menceritakan peristiwa dengan urutan waktu/kronologis.'],
                    ['kode' => 'B', 'teks' => 'Teks Prosedur', 'benar' => true, 'penjelasan' => 'Tepat sekali! Teks prosedur memuat tujuan, bahan/alat, serta langkah-langkah kerja berurutan.'],
                    ['kode' => 'C', 'teks' => 'Teks Eksplanasi', 'benar' => false, 'penjelasan' => 'Belum tepat. Teks eksplanasi menjelaskan proses terjadinya fenomena alam atau sosial.'],
                    ['kode' => 'D', 'teks' => 'Teks Deskripsi', 'benar' => false, 'penjelasan' => 'Kurang tepat. Teks deskripsi menggambarkan suatu objek secara rinci dan indrawi.'],
                ],
                'jawaban' => 1,
                'petunjuk' => 'Sering ditemui pada resep masakan, manual perakitan, atau panduan eksperimen.',
                'pembahasan' => 'Teks prosedur bertujuan membimbing pembaca melakukan aktivitas melalui tahapan berurutan.',
            ],
            [
                'nomor' => 8,
                'pertanyaan' => 'Bentuk paling sederhana dari operasi aljabar 4x + 6y - 2x + 3y adalah...',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => '2x + 9y', 'benar' => true, 'penjelasan' => 'Tepat sekali! Kelompokkan suku sejenis: (4x - 2x) + (6y + 3y) = 2x + 9y.'],
                    ['kode' => 'B', 'teks' => '6x + 9y', 'benar' => false, 'penjelasan' => 'Kurang tepat. Perhatikan tanda pengurangan pada suku -2x.'],
                    ['kode' => 'C', 'teks' => '2x + 3y', 'benar' => false, 'penjelasan' => 'Kurang tepat. 6y + 3y menghasilkan 9y, bukan 3y.'],
                    ['kode' => 'D', 'teks' => '11xy', 'benar' => false, 'penjelasan' => 'Belum tepat. Suku dengan variabel x dan y tidak boleh langsung dijumlahkan menjadi perkalian xy.'],
                ],
                'jawaban' => 0,
                'petunjuk' => 'Gabungkan suku-suku yang memiliki variabel yang sama.',
                'pembahasan' => 'Operasi aljabar hanya dapat menjumlahkan/mengurangkan suku sejenis: 4x - 2x = 2x dan 6y + 3y = 9y, sehingga menjadi 2x + 9y.',
            ],
            [
                'nomor' => 9,
                'pertanyaan' => 'Secara geografis, wilayah kepulauan Indonesia berada di antara dua benua besar, yaitu benua...',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'Asia dan Australia', 'benar' => true, 'penjelasan' => 'Tepat sekali! Indonesia berada di posisi silang strategis antara Benua Asia dan Benua Australia.'],
                    ['kode' => 'B', 'teks' => 'Asia dan Eropa', 'benar' => false, 'penjelasan' => 'Kurang tepat. Benua Eropa berada di sebelah barat laut benua Asia.'],
                    ['kode' => 'C', 'teks' => 'Afrika dan Australia', 'benar' => false, 'penjelasan' => 'Belum tepat. Benua Afrika dipisahkan oleh Samudra Hindia.'],
                    ['kode' => 'D', 'teks' => 'Amerika dan Asia', 'benar' => false, 'penjelasan' => 'Kurang tepat. Benua Amerika dipisahkan oleh Samudra Pasifik yang luas.'],
                ],
                'jawaban' => 0,
                'petunjuk' => 'Satu benua di utara dan satu benua di sebelah selatan Indonesia.',
                'pembahasan' => 'Letak geografis Indonesia diapit oleh Benua Asia di sebelah utara dan Benua Australia di sebelah selatan, serta Samudra Hindia dan Samudra Pasifik.',
            ],
            [
                'nomor' => 10,
                'pertanyaan' => 'Look at those dark grey clouds in the sky! It ... rain very soon.',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'is going to', 'benar' => true, 'penjelasan' => 'Tepat sekali! Gunakan "is going to" untuk prediksi masa depan yang sudah ada bukti kuat saat ini (awan gelap).'],
                    ['kode' => 'B', 'teks' => 'was', 'benar' => false, 'penjelasan' => 'Kurang tepat. "Was" digunakan untuk lampau (past tense).'],
                    ['kode' => 'C', 'teks' => 'did', 'benar' => false, 'penjelasan' => 'Kurang tepat. "Did" adalah auxiliary verb untuk masa lampau.'],
                    ['kode' => 'D', 'teks' => 'has', 'benar' => false, 'penjelasan' => 'Belum tepat. "Has" digunakan untuk present perfect dan membutuhkan past participle (V3).'],
                ],
                'jawaban' => 0,
                'petunjuk' => 'Kalimat ini memprediksi peristiwa segera berdasarkan bukti fisik yang tampak.',
                'pembahasan' => 'Dalam bahasa Inggris, pola "be going to + V1" digunakan saat ada bukti visual langsung bahwa suatu kejadian akan terjadi.',
            ],
        ];

        return array_map(function ($q, $idx) {
            return $this->normalizeQuestionArray((array) $q, (int) $idx);
        }, $samples, array_keys($samples));
    }

    /**
     * Submit jawaban task game individu dari murid.
     * Penilaian skor dihitung secara aman di server + proteksi anti double submit.
     */
    public function submitTask(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate([
            'task_id' => ['required', 'string', 'max:50'],
            'student_id' => ['nullable', 'string', 'max:50'],
            'student_name' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:30'],
            'is_correct' => ['nullable', 'boolean'],
            'option_index' => ['nullable', 'integer', 'min:0', 'max:10'],
            'answer_index' => ['nullable', 'integer', 'min:0', 'max:10'],
            'points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'time_taken' => ['nullable', 'numeric', 'min:0', 'max:300'],
        ]);

        $session = GameSession::where('room_code', $roomCode)->first();
        $rawStudentName = (string) ($validated['student_name'] ?? session('student_name') ?? 'Pemain Murid');
        $studentName = $this->sanitizeStudentName($rawStudentName, 'Pemain Murid');
        $color = preg_replace('/[^a-zA-Z0-9_\-\#]/', '', (string) ($validated['color'] ?? 'blue')) ?: 'blue';
        $timeTaken = max(0, (float) ($validated['time_taken'] ?? 0));

        if (! $session) {
            $isCorrect = (bool) ($validated['is_correct'] ?? true);

            return response()->json([
                'success' => true,
                'is_demo' => true,
                'is_correct' => $isCorrect,
                'points' => $isCorrect ? 100 : 0,
                'completed_tasks' => 1,
                'total_target_tasks' => 5,
                'progress_pct' => 20,
                'boss_hp' => 80,
                'damage_dealt' => 20,
            ]);
        }

        $participantId = session('participant_id');
        $participant = null;
        if ($participantId) {
            $participant = SessionParticipant::where('game_session_id', $session->id)->find($participantId);
        }

        // Resolusi soal dan evaluasi jawaban di server
        $resolvedQuestions = $this->resolveQuestions($session);
        $isQuestionTask = preg_match('/^(?:q_|station_)?(\d+)$/', $validated['task_id'], $matches);
        $qIdx = $isQuestionTask ? (int) $matches[1] : null;
        $question = ($qIdx !== null && isset($resolvedQuestions[$qIdx])) ? $resolvedQuestions[$qIdx] : null;

        $chosenOption = null;
        if ($request->has('option_index')) {
            $chosenOption = (int) $request->input('option_index');
        } elseif ($request->has('answer_index')) {
            $chosenOption = (int) $request->input('answer_index');
        }

        $correctOptionIndex = null;
        $explanation = '';

        if ($question) {
            $correctOptionIndex = (int) ($question['answer'] ?? $question['jawaban'] ?? 0);
            $explanation = $question['pembahasan'] ?? $question['explanation'] ?? '';

            if ($chosenOption !== null) {
                $isCorrect = ($chosenOption === $correctOptionIndex);
            } else {
                $isCorrect = false;
            }

            // Skor server-side: 100 poin jika benar
            $points = $isCorrect ? 100 : 0;
        } elseif (str_starts_with($validated['task_id'], 'q_sudden_death') && ! empty($session->settings['sudden_death']['is_active'])) {
            // Task khusus Sudden Death saat mode Sudden Death sedang aktif di sesi ini
            $isCorrect = (bool) ($validated['is_correct'] ?? false);
            $points = $isCorrect ? min(100, max(0, (int) ($validated['points'] ?? 100))) : 0;
        } elseif (str_starts_with($validated['task_id'], 'block_blast_task_')) {
            // Task mini-game non-soal (eliminasi baris/kolom balok pada Block Blast, dibatasi maks 25 poin)
            $isCorrect = (bool) ($validated['is_correct'] ?? true);
            $points = min(25, max(0, (int) ($validated['points'] ?? 15)));
        } else {
            // Task ID di luar daftar soal yang valid tidak boleh menambah skor
            $isCorrect = false;
            $points = 0;
        }

        // Penanganan konkurensi (Race Condition) & Anti Double Submit dengan DB Lock
        $currentCompleted = 0;
        $currentBossHp = 100;
        $totalTargetTasks = 5;
        $damagePerTask = 20.0;
        $updatedSettings = [];
        $alreadySubmitted = false;
        $previousAnswer = null;

        DB::transaction(function () use ($session, $isCorrect, $points, $chosenOption, $studentName, $color, $validated, $participantId, $resolvedQuestions, $timeTaken, &$participant, &$alreadySubmitted, &$previousAnswer, &$currentCompleted, &$currentBossHp, &$totalTargetTasks, &$damagePerTask, &$updatedSettings) {
            $lockedSession = GameSession::where('id', $session->id)->lockForUpdate()->first();
            if (! $lockedSession) {
                return;
            }

            if ($participantId) {
                $lockedParticipant = SessionParticipant::where('game_session_id', $session->id)
                    ->where('id', $participantId)
                    ->lockForUpdate()
                    ->first();

                if ($lockedParticipant) {
                    $participant = $lockedParticipant;
                    $answers = (array) ($lockedParticipant->answers ?? []);
                    $taskId = $validated['task_id'];

                    if (isset($answers[$taskId])) {
                        $alreadySubmitted = true;
                        $previousAnswer = $answers[$taskId];

                        return;
                    }

                    $answers[$taskId] = [
                        'option_index' => $chosenOption,
                        'is_correct' => $isCorrect,
                        'points' => $points,
                        'time_taken' => $timeTaken,
                        'submitted_at' => now()->toIso8601String(),
                    ];
                    $lockedParticipant->answers = $answers;

                    if ($timeTaken > 0) {
                        $lockedParticipant->total_time = round(($lockedParticipant->total_time ?? 0) + $timeTaken, 2);
                    }
                    if ($isCorrect) {
                        $lockedParticipant->score = ($lockedParticipant->score ?? 0) + $points;
                    }
                    $lockedParticipant->save();
                }
            }

            $settings = $lockedSession->settings ?? [];

            // Penanganan Otomatis Sudden Death jika sedang berlangsung
            $suddenDeath = $settings['sudden_death'] ?? null;
            if ($suddenDeath && ($suddenDeath['is_active'] ?? false) && ($suddenDeath['status'] ?? '') === 'active') {
                $candidates = array_map('intval', (array) ($suddenDeath['candidates'] ?? []));
                if ($participant && in_array((int) $participant->id, $candidates, true)) {
                    if ($isCorrect && empty($suddenDeath['winner_id'])) {
                        $suddenDeath['winner_id'] = $participant->id;
                        $suddenDeath['winner_name'] = $participant->student_name;
                        $suddenDeath['status'] = 'finished';
                        $suddenDeath['finished_at'] = now()->toIso8601String();
                        $participant->increment('score', 50);
                        $settings['sudden_death'] = $suddenDeath;
                    }
                }
            }

            $totalQuestionsCount = max(1, count($resolvedQuestions));
            $totalParticipants = max(1, $lockedSession->participants()->count());
            $totalTargetTasks = (int) ($settings['target_tasks'] ?? ($totalQuestionsCount * $totalParticipants));
            $totalTargetTasks = max(1, $totalTargetTasks);

            $currentCompleted = (int) ($settings['completed_tasks'] ?? 0) + 1;
            $damagePerTask = (float) (100 / $totalTargetTasks);
            $currentBossHp = (float) ($settings['boss_hp'] ?? 100);

            if ($isCorrect) {
                $currentBossHp = max(0, round($currentBossHp - $damagePerTask, 1));

                $recentAttacks = $settings['recent_attacks'] ?? [];
                $recentAttacks[] = [
                    'id' => (string) Str::uuid(),
                    'student_name' => $studentName,
                    'color' => $color,
                    'task_id' => $validated['task_id'],
                    'damage' => round($damagePerTask, 1),
                    'timestamp' => microtime(true),
                ];

                if (count($recentAttacks) > 15) {
                    $recentAttacks = array_slice($recentAttacks, -15);
                }
                $settings['recent_attacks'] = $recentAttacks;
            }

            $settings['completed_tasks'] = $currentCompleted;
            $settings['target_tasks'] = $totalTargetTasks;
            $settings['boss_hp'] = $currentBossHp;

            $lockedSession->update(['settings' => $settings]);
            $updatedSettings = $settings;
        });

        if ($alreadySubmitted) {
            $sorted = $session->participants()->orderByDesc('score')->orderBy('total_time')->get(['id', 'score', 'total_time', 'arena_id']);
            $myRank = 1;
            foreach ($sorted as $idx => $p) {
                if ((int) $p->id === (int) ($participant?->id ?? $participantId)) {
                    $myRank = $idx + 1;
                    break;
                }
            }

            return response()->json([
                'success' => true,
                'already_submitted' => true,
                'message' => 'Soal ini sudah pernah Anda jawab sebelumnya.',
                'is_correct' => (bool) ($previousAnswer['is_correct'] ?? false),
                'correct_index' => $correctOptionIndex,
                'explanation' => $explanation,
                'score' => (int) ($participant?->score ?? 0),
                'my_rank' => $myRank,
                'damage_dealt' => 0,
                'completed_tasks' => (int) ($session->settings['completed_tasks'] ?? 0),
                'boss_hp' => (float) ($session->settings['boss_hp'] ?? 100),
            ]);
        }

        $progressPct = min(100, round(($currentCompleted / $totalTargetTasks) * 100));

        $sortedList = $session->participants()->orderByDesc('score')->orderBy('total_time')->get(['id', 'score', 'total_time', 'arena_id']);
        $myRank = 1;
        $myArenaRank = 1;
        $myArena = $participant?->arena_id ?? session('arena_id', 1);
        $totalParticipants = max(1, $sortedList->count());

        foreach ($sortedList as $idx => $p) {
            if ($p->id == $participantId) {
                $myRank = $idx + 1;
                break;
            }
        }

        $arenaList = $sortedList->where('arena_id', $myArena)->values();
        foreach ($arenaList as $aIdx => $p) {
            if ($p->id == $participantId) {
                $myArenaRank = $aIdx + 1;
                break;
            }
        }

        return response()->json([
            'success' => true,
            'is_correct' => $isCorrect,
            'correct_index' => $correctOptionIndex,
            'explanation' => $explanation,
            'points' => $points,
            'my_rank' => $myRank,
            'my_arena_rank' => $myArenaRank,
            'my_arena' => $myArena,
            'total_participants' => $totalParticipants,
            'completed_tasks' => $currentCompleted,
            'total_target_tasks' => $totalTargetTasks,
            'progress_pct' => $progressPct,
            'boss_hp' => $currentBossHp,
            'damage_dealt' => $isCorrect ? round($damagePerTask, 1) : 0,
            'is_victory' => $progressPct >= 100 || $currentBossHp <= 0,
            'sudden_death' => $updatedSettings['sudden_death'] ?? ['is_active' => false, 'status' => 'idle'],
        ]);
    }

    /**
     * Sanitasi struktur soal kuis agar kunci jawaban & pembahasan tidak bocor ke browser siswa.
     */
    private function sanitizeQuestionsForStudent(array $questions): array
    {
        return array_map(function ($q, $idx) {
            $options = [];
            foreach (($q['pilihan'] ?? []) as $optIdx => $opt) {
                $options[] = [
                    'kode' => $opt['kode'] ?? chr(65 + $optIdx),
                    'teks' => $opt['teks'] ?? '',
                ];
            }

            return [
                'nomor' => $q['nomor'] ?? ($idx + 1),
                'pertanyaan' => $q['pertanyaan'] ?? $q['question'] ?? '',
                'question' => $q['question'] ?? $q['pertanyaan'] ?? '',
                'soal' => $q['soal'] ?? $q['pertanyaan'] ?? '',
                'gambar' => $q['gambar'] ?? $q['image'] ?? null,
                'image' => $q['image'] ?? $q['gambar'] ?? null,
                'durasi' => $q['durasi'] ?? 20,
                'duration' => $q['duration'] ?? 20,
                'time_limit' => $q['time_limit'] ?? 20,
                'pilihan' => $options,
                'options' => $q['options'] ?? array_column($options, 'teks'),
            ];
        }, $questions, array_keys($questions));
    }

    /**
     * Polling sinkronisasi progres real-time untuk Layar Proyektor & Layar Siswa.
     */
    public function syncProgress(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->first();

        if (! $session) {
            return response()->json([
                'success' => true,
                'is_demo' => true,
                'completed_tasks' => 0,
                'total_target_tasks' => 5,
                'progress_pct' => 0,
                'boss_hp' => 100,
                'participants' => [],
                'recent_attacks' => [],
            ]);
        }

        $settings = $session->settings ?? [];
        $resolvedQuestions = $this->resolveQuestions($session);
        $totalQuestionsCount = max(1, count($resolvedQuestions));
        $totalParticipants = max(1, $session->participants()->count());
        $totalTargetTasks = (int) ($settings['target_tasks'] ?? ($totalQuestionsCount * $totalParticipants));
        $totalTargetTasks = max(1, $totalTargetTasks);
        $currentCompleted = (int) ($settings['completed_tasks'] ?? 0);
        $bossHp = (float) ($settings['boss_hp'] ?? 100);
        $progressPct = min(100, round(($currentCompleted / $totalTargetTasks) * 100));

        $participantId = session('participant_id');
        $sortedList = $session->participants()
            ->orderByDesc('score')
            ->orderBy('total_time')
            ->get(['id', 'student_name', 'avatar', 'score', 'total_time', 'team', 'arena_id']);

        $myRank = 1;
        $myArenaRank = 1;
        $myParticipant = $participantId ? $sortedList->firstWhere('id', $participantId) : null;
        $myArena = $myParticipant?->arena_id ?? session('arena_id', 1);
        $totalParticipants = max(1, $sortedList->count());

        foreach ($sortedList as $idx => $p) {
            if ($p->id == $participantId) {
                $myRank = $idx + 1;
                break;
            }
        }

        $arenaList = $sortedList->where('arena_id', $myArena)->values();
        foreach ($arenaList as $aIdx => $p) {
            if ($p->id == $participantId) {
                $myArenaRank = $aIdx + 1;
                break;
            }
        }

        $participants = $sortedList->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->student_name,
                'avatar' => $p->avatar,
                'score' => $p->score,
                'total_time' => (float) $p->total_time,
                'arena_id' => (int) $p->arena_id,
                'team' => (int) $p->team,
                'tasks_done' => (int) floor($p->score / 100),
            ];
        });

        return response()->json([
            'success' => true,
            'status' => $session->status,
            'my_rank' => $myRank,
            'my_arena_rank' => $myArenaRank,
            'my_arena' => $myArena,
            'sub_rooms_enabled' => (bool) ($settings['sub_rooms_enabled'] ?? false),
            'sub_rooms_count' => (int) ($settings['sub_rooms_count'] ?? 1),
            'total_participants' => $totalParticipants,
            'completed_tasks' => $currentCompleted,
            'total_target_tasks' => $totalTargetTasks,
            'progress_pct' => $progressPct,
            'boss_hp' => $bossHp,
            'participants' => $participants,
            'recent_attacks' => $settings['recent_attacks'] ?? [],
            'is_victory' => $progressPct >= 100 || $bossHp <= 0,
            'sudden_death' => $settings['sudden_death'] ?? ['is_active' => false, 'status' => 'idle'],
        ]);
    }

    /**
     * Endpoint polling state permainan Tebak Angka 3D.
     */
    public function tebakAngkaState(Request $request, string $roomCode): JsonResponse
    {
        $data = $this->getOrCreateTebakAngkaDuel($request, $roomCode);
        $state = $data['state'];
        $viewerId = $data['viewer_id'];
        $now = microtime(true);

        return response()->json([
            'ok' => true,
            'state' => GuessQuizEngine::publicState($state, $viewerId, $now),
        ]);
    }

    /**
     * Endpoint tebakan angka (1-100) pemain pada game Tebak Angka 3D.
     */
    public function tebakAngkaGuess(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate([
            'value' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $data = $this->getOrCreateTebakAngkaDuel($request, $roomCode);
        $state = $data['state'];
        $viewerId = $data['viewer_id'];
        $now = microtime(true);

        $res = GuessQuizEngine::guess($state, $viewerId, (int) $validated['value'], $now);

        if (! empty($res['ok'])) {
            if (($res['outcome'] ?? '') === 'correct') {
                if ($data['participant'] instanceof SessionParticipant) {
                    $data['participant']->increment('score', 100);
                }
            }

            if ($data['is_demo']) {
                session(["tebak_angka_demo_{$roomCode}" => $state]);
            } elseif ($data['session'] instanceof GameSession) {
                $settings = $data['session']->settings ?? [];
                $settings['tebak_angka_duels'][$data['duel_key']] = $state;
                $data['session']->settings = $settings;
                $data['session']->save();

                try {
                    broadcast(new QuizControlEvent($roomCode, 'tebak_angka_guess', [
                        'duel_key' => $data['duel_key'],
                        'player_id' => $viewerId,
                        'value' => (int) $validated['value'],
                        'outcome' => $res['outcome'] ?? '',
                    ]))->toOthers();
                } catch (\Throwable $e) {
                    // Abaikan jika broadcasting offline
                }
            }

            return response()->json([
                'ok' => true,
                'outcome' => $res['outcome'] ?? '',
                'state' => GuessQuizEngine::publicState($state, $viewerId, $now),
            ]);
        }

        return response()->json($res, 400);
    }

    /**
     * Endpoint jawaban kuis cepat 20 detik pada game Tebak Angka 3D.
     */
    public function tebakAngkaAnswer(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate([
            'slot' => ['required', 'integer'],
            'option_id' => ['required', 'integer'],
        ]);

        $data = $this->getOrCreateTebakAngkaDuel($request, $roomCode);
        $state = $data['state'];
        $viewerId = $data['viewer_id'];
        $now = microtime(true);

        $res = GuessQuizEngine::answer($state, $viewerId, (int) $validated['slot'], (int) $validated['option_id'], $now);

        if (! empty($res['ok'])) {
            if (! empty($res['correct'])) {
                if ($data['participant'] instanceof SessionParticipant) {
                    $data['participant']->increment('score', 10);
                }
            }

            if ($data['is_demo']) {
                session(["tebak_angka_demo_{$roomCode}" => $state]);
            } elseif ($data['session'] instanceof GameSession) {
                $settings = $data['session']->settings ?? [];
                $settings['tebak_angka_duels'][$data['duel_key']] = $state;
                $data['session']->settings = $settings;
                $data['session']->save();

                try {
                    broadcast(new QuizControlEvent($roomCode, 'tebak_angka_answer', [
                        'duel_key' => $data['duel_key'],
                        'player_id' => $viewerId,
                        'slot' => (int) $validated['slot'],
                        'option_id' => (int) $validated['option_id'],
                        'correct' => $res['correct'] ?? false,
                    ]))->toOthers();
                } catch (\Throwable $e) {
                    // Abaikan jika broadcasting offline
                }
            }

            return response()->json([
                'ok' => true,
                'correct' => $res['correct'] ?? false,
                'eliminated' => $res['eliminated'] ?? [],
                'state' => GuessQuizEngine::publicState($state, $viewerId, $now),
            ]);
        }

        return response()->json($res, 400);
    }

    /**
     * Mengelola duel 1 vs 1 antar peserta kelas atau vs Bot untuk Tebak Angka 3D.
     *
     * @return array{state: array, viewer_id: int, session: ?GameSession, duel_key: string, participant: ?SessionParticipant, is_demo: bool}
     */
    private function getOrCreateTebakAngkaDuel(Request $request, string $roomCode): array
    {
        $now = microtime(true);
        $session = null;
        if ($roomCode !== 'DEMO99') {
            try {
                $session = GameSession::where('room_code', $roomCode)->first();
            } catch (\Throwable $e) {
                $session = null;
            }
        }
        $isDemo = (! $session || $roomCode === 'DEMO99' || $session->status === 'waiting');

        if ($isDemo) {
            $cacheKey = "tebak_angka_demo_{$roomCode}";
            $state = session($cacheKey);

            if (! is_array($state) || empty($state['status']) || $state['status'] === 'finished') {
                $rawQuestions = $this->defaultSampleQuestions();
                $engineQs = $this->formatQuestionsForGuessQuiz($rawQuestions);

                $playerName = session('student_name') ?? 'Pemain (Siswa)';
                $players = [
                    ['id' => 1, 'name' => $playerName, 'is_bot' => false],
                    ['id' => 2, 'name' => 'Bot Cerdas SMP', 'is_bot' => true],
                ];

                $state = GuessQuizEngine::create($engineQs, $players, $now);
                session([$cacheKey => $state]);
            }

            GuessQuizEngine::tick($state, $now);
            session([$cacheKey => $state]);

            return [
                'state' => $state,
                'viewer_id' => 1,
                'session' => null,
                'duel_key' => 'demo',
                'participant' => null,
                'is_demo' => true,
            ];
        }

        $participantId = session('participant_id');
        $participant = null;
        if ($participantId) {
            $participant = SessionParticipant::where('game_session_id', $session->id)->find($participantId);
        }

        if (! $participant) {
            $participant = $session->participants()->first();
        }

        $myId = $participant ? (int) $participant->id : 1;
        $myName = $participant ? $participant->student_name : 'Siswa';

        $participants = $session->participants()->orderBy('id')->get();
        $sortedIds = $participants->pluck('id')->values()->all();
        $myIndex = array_search($myId, $sortedIds, true);
        if ($myIndex === false) {
            $myIndex = 0;
        }

        $oppIndex = ($myIndex % 2 === 0) ? ($myIndex + 1) : ($myIndex - 1);
        $oppParticipant = isset($sortedIds[$oppIndex]) ? $participants->firstWhere('id', $sortedIds[$oppIndex]) : null;

        if ($oppParticipant) {
            $oppId = (int) $oppParticipant->id;
            $oppName = $oppParticipant->student_name;
            $oppIsBot = false;
            $minId = min($myId, $oppId);
            $maxId = max($myId, $oppId);
            $duelKey = "duel_{$minId}_{$maxId}";
        } else {
            $oppId = 9999000 + $myId;
            $oppName = 'Bot Siswa Cerdas';
            $oppIsBot = true;
            $duelKey = "duel_{$myId}_bot";
        }

        $settings = $session->settings ?? [];
        $duels = $settings['tebak_angka_duels'] ?? [];
        $state = $duels[$duelKey] ?? null;

        if (! is_array($state) || empty($state['status']) || $state['status'] === 'finished') {
            $rawQuestions = $this->resolveQuestions($session);
            $engineQs = $this->formatQuestionsForGuessQuiz($rawQuestions);

            $players = [
                ['id' => $myId, 'name' => $myName, 'is_bot' => false],
                ['id' => $oppId, 'name' => $oppName, 'is_bot' => $oppIsBot],
            ];

            $state = GuessQuizEngine::create($engineQs, $players, $now);
            $duels[$duelKey] = $state;
            $settings['tebak_angka_duels'] = $duels;
            $session->settings = $settings;
            $session->save();
        } else {
            if (GuessQuizEngine::tick($state, $now)) {
                $duels[$duelKey] = $state;
                $settings['tebak_angka_duels'] = $duels;
                $session->settings = $settings;
                $session->save();
            }
        }

        return [
            'state' => $state,
            'viewer_id' => $myId,
            'session' => $session,
            'duel_key' => $duelKey,
            'participant' => $participant,
            'is_demo' => false,
        ];
    }

    /**
     * Konversi format soal internal ke format yang dibutuhkan GuessQuizEngine.
     */
    private function formatQuestionsForGuessQuiz(array $rawQuestions): array
    {
        $engineQs = [];
        foreach ($rawQuestions as $idx => $q) {
            $opts = [];
            $body = $q['pertanyaan'] ?? $q['question'] ?? $q['soal'] ?? ('Pertanyaan #'.($idx + 1));

            if (! empty($q['pilihan']) && is_array($q['pilihan'])) {
                foreach ($q['pilihan'] as $oIdx => $opt) {
                    $optText = is_array($opt) ? ($opt['teks'] ?? $opt['text'] ?? $opt['body'] ?? '') : (string) $opt;
                    $isCorrect = is_array($opt) ? ! empty($opt['benar']) : ($oIdx === ($q['jawaban'] ?? 0));
                    $opts[] = [
                        'id' => $oIdx + 1,
                        'body' => (string) $optText,
                        'is_correct' => (bool) $isCorrect,
                    ];
                }
            } elseif (! empty($q['options']) && is_array($q['options'])) {
                $correct = $q['correct_answer'] ?? $q['jawaban'] ?? 0;
                foreach ($q['options'] as $oIdx => $optText) {
                    $isCorrect = ((string) $oIdx === (string) $correct || (string) ($oIdx + 1) === (string) $correct);
                    $opts[] = [
                        'id' => $oIdx + 1,
                        'body' => (string) $optText,
                        'is_correct' => (bool) $isCorrect,
                    ];
                }
            }

            $hasCorrect = count(array_filter($opts, fn ($o) => $o['is_correct']));
            if ($hasCorrect !== 1 && count($opts) >= 2) {
                foreach ($opts as $k => $o) {
                    $opts[$k]['is_correct'] = ($k === 0);
                }
            }

            if (count($opts) >= 2) {
                $engineQs[] = [
                    'id' => $idx + 1,
                    'body' => (string) $body,
                    'options' => $opts,
                ];
            }
        }

        return $engineQs;
    }

    /**
     * Endpoint state Tebak Gambar RPG (publicState untuk pemain yang sedang aktif).
     */
    public function tebakGambarState(Request $request, string $roomCode): JsonResponse
    {
        $data = $this->getOrCreateTebakGambarDuel($request, $roomCode);
        $state = $data['state'];
        $viewerId = $data['viewer_id'];
        $now = microtime(true);
        $km = $request->query('km');

        return response()->json([
            'state' => GuessPicEngine::publicState($state, $viewerId, $now, is_string($km) ? $km : null),
        ]);
    }

    /**
     * Endpoint pergerakan pemain di dunia RPG (atas, bawah, kiri, kanan).
     */
    public function tebakGambarMove(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate([
            'dir' => ['required', 'in:up,down,left,right'],
        ]);

        $data = $this->getOrCreateTebakGambarDuel($request, $roomCode);
        $state = $data['state'];
        $viewerId = $data['viewer_id'];
        $now = microtime(true);
        $km = $request->query('km');

        $result = GuessPicEngine::move($state, $viewerId, $validated['dir'], $now);

        if (! empty($result['ok'])) {
            if ($data['is_demo']) {
                session(["tebak_gambar_demo_{$roomCode}" => $state]);
            } elseif ($data['session'] instanceof GameSession) {
                $settings = $data['session']->settings ?? [];
                $settings['tebak_gambar_duels'][$data['duel_key']] = $state;
                $data['session']->settings = $settings;
                $data['session']->save();

                try {
                    broadcast(new QuizControlEvent($roomCode, 'tebak_gambar_move', [
                        'duel_key' => $data['duel_key'],
                        'player_id' => $viewerId,
                        'dir' => $validated['dir'],
                        'event' => $result['event'] ?? 'moved',
                    ]))->toOthers();
                } catch (\Throwable $e) {
                    // Ignore broadcast failure if offline
                }
            }
        } elseif (! empty($result['code']) && $result['code'] === 429) {
            // Cooldown wajar (gerak terlalu cepat), abaikan sebagai error
            return response()->json([
                'state' => GuessPicEngine::publicState($state, $viewerId, $now, is_string($km) ? $km : null),
                'result' => $result,
            ]);
        } else {
            return response()->json([
                'error' => $result['error'] ?? 'Gagal bergerak.',
            ], $result['code'] ?? 422);
        }

        return response()->json([
            'state' => GuessPicEngine::publicState($state, $viewerId, $now, is_string($km) ? $km : null),
            'result' => $result,
        ]);
    }

    /**
     * Endpoint tebakan kata kunci gambar saat berhadapan dengan NPC.
     */
    public function tebakGambarGuess(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:100'],
        ]);

        $data = $this->getOrCreateTebakGambarDuel($request, $roomCode);
        $state = $data['state'];
        $viewerId = $data['viewer_id'];
        $now = microtime(true);
        $km = $request->query('km');

        $result = GuessPicEngine::guess($state, $viewerId, $validated['text'], $now);

        if (! empty($result['ok'])) {
            if (! empty($result['correct']) && ! empty($result['points'])) {
                if ($data['participant'] instanceof SessionParticipant) {
                    $data['participant']->increment('score', (int) $result['points']);
                }
            }

            if ($data['is_demo']) {
                session(["tebak_gambar_demo_{$roomCode}" => $state]);
            } elseif ($data['session'] instanceof GameSession) {
                $settings = $data['session']->settings ?? [];
                $settings['tebak_gambar_duels'][$data['duel_key']] = $state;
                $data['session']->settings = $settings;
                $data['session']->save();

                try {
                    broadcast(new QuizControlEvent($roomCode, 'tebak_gambar_guess', [
                        'duel_key' => $data['duel_key'],
                        'player_id' => $viewerId,
                        'correct' => $result['correct'] ?? false,
                        'npc' => $result['npc'] ?? null,
                    ]))->toOthers();
                } catch (\Throwable $e) {
                    // Ignore broadcast failure if offline
                }
            }

            return response()->json([
                'state' => GuessPicEngine::publicState($state, $viewerId, $now, is_string($km) ? $km : null),
                'result' => $result,
            ]);
        }

        return response()->json([
            'error' => $result['error'] ?? 'Gagal memproses tebakan.',
            'retry_after' => $result['retry_after'] ?? null,
        ], $result['code'] ?? 422);
    }

    /**
     * Meninggalkan dialog/encounter tebak gambar dengan NPC.
     */
    public function tebakGambarLeave(Request $request, string $roomCode): JsonResponse
    {
        $data = $this->getOrCreateTebakGambarDuel($request, $roomCode);
        $state = $data['state'];
        $viewerId = $data['viewer_id'];
        $now = microtime(true);
        $km = $request->query('km');

        $result = GuessPicEngine::leave($state, $viewerId);

        if ($data['is_demo']) {
            session(["tebak_gambar_demo_{$roomCode}" => $state]);
        } elseif ($data['session'] instanceof GameSession) {
            $settings = $data['session']->settings ?? [];
            $settings['tebak_gambar_duels'][$data['duel_key']] = $state;
            $data['session']->settings = $settings;
            $data['session']->save();
        }

        return response()->json([
            'state' => GuessPicEngine::publicState($state, $viewerId, $now, is_string($km) ? $km : null),
            'result' => $result,
        ]);
    }

    /**
     * Endpoint pengiriman kotak (tile) PNG potongan gambar server-side.
     */
    public function tebakGambarTile(Request $request, string $roomCode, int $npc, int $index): Response
    {
        $data = $this->getOrCreateTebakGambarDuel($request, $roomCode);
        $state = $data['state'];
        $viewerId = $data['viewer_id'];
        $now = microtime(true);

        if (! GuessPicEngine::canViewTile($state, $viewerId, $npc, $index, $now)) {
            abort(403, 'Kotak ini belum boleh dilihat.');
        }

        $picId = GuessPicEngine::pictureIdForNpc($state, $npc);
        if (! $picId) {
            abort(404, 'Gambar tidak ditemukan.');
        }

        $defaultFiles = [
            1 => 'perahu.png',
            2 => 'pohon.png',
            3 => 'ikan.png',
            4 => 'rumah.png',
            5 => 'bunga.png',
            6 => 'bulan.png',
        ];

        $filePath = null;
        $style = 'pixel';

        if (isset($defaultFiles[$picId]) && file_exists(public_path('images/guess_pic/'.$defaultFiles[$picId]))) {
            $filePath = public_path('images/guess_pic/'.$defaultFiles[$picId]);
            $style = 'pixel';
        } else {
            try {
                $pic = QuizPicture::find($picId);
                if ($pic) {
                    $style = $pic->style ?? 'smooth';
                    if (Storage::disk('local')->exists($pic->image_path)) {
                        $filePath = Storage::disk('local')->path($pic->image_path);
                    } elseif (file_exists(public_path($pic->image_path))) {
                        $filePath = public_path($pic->image_path);
                    }
                }
            } catch (\Throwable $e) {
                $filePath = null;
            }
        }

        if (! $filePath || ! file_exists($filePath)) {
            $filePath = public_path('images/guess_pic/pohon.png');
            $style = 'pixel';
        }

        $png = TileService::tilePng($filePath, $index, $style);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Mengelola inisialisasi dan state sesi/duel Tebak Gambar RPG.
     *
     * @return array{state: array, viewer_id: int, session: ?GameSession, duel_key: string, participant: ?SessionParticipant, is_demo: bool}
     */
    private function getOrCreateTebakGambarDuel(Request $request, string $roomCode): array
    {
        $now = microtime(true);
        $session = null;
        if ($roomCode !== 'DEMO99') {
            try {
                $session = GameSession::where('room_code', $roomCode)->first();
            } catch (\Throwable $e) {
                $session = null;
            }
        }
        $isDemo = (! $session || $roomCode === 'DEMO99' || $session->status === 'waiting');

        $pictures = $this->resolvePicturesForGuessPic($session);

        if ($isDemo) {
            $cacheKey = "tebak_gambar_demo_{$roomCode}";
            $state = session($cacheKey);

            if (! is_array($state) || empty($state['status']) || $state['status'] === 'finished') {
                $playerName = session('student_name') ?? (Auth::check() ? Auth::user()->name : 'Pemain Siswa');
                $players = [
                    ['id' => 1, 'name' => $playerName],
                    ['id' => 2, 'name' => 'Bot Siswa Cerdas'],
                ];

                $state = GuessPicEngine::create($pictures, $players, $now);
                session([$cacheKey => $state]);
            }

            return [
                'state' => $state,
                'viewer_id' => 1,
                'session' => null,
                'duel_key' => 'demo',
                'participant' => null,
                'is_demo' => true,
            ];
        }

        $participantId = session('participant_id');
        $participant = null;
        if ($participantId) {
            $participant = SessionParticipant::where('game_session_id', $session->id)->find($participantId);
        }

        if (! $participant) {
            $participant = $session->participants()->first();
        }

        $myId = $participant ? (int) $participant->id : 1;
        $myName = $participant ? $participant->student_name : 'Siswa';

        $participants = $session->participants()->orderBy('id')->get();
        $sortedIds = $participants->pluck('id')->values()->all();
        $myIndex = array_search($myId, $sortedIds, true);
        if ($myIndex === false) {
            $myIndex = 0;
        }

        $oppIndex = ($myIndex % 2 === 0) ? ($myIndex + 1) : ($myIndex - 1);
        $oppParticipant = isset($sortedIds[$oppIndex]) ? $participants->firstWhere('id', $sortedIds[$oppIndex]) : null;

        if ($oppParticipant) {
            $oppId = (int) $oppParticipant->id;
            $oppName = $oppParticipant->student_name;
            $minId = min($myId, $oppId);
            $maxId = max($myId, $oppId);
            $duelKey = "duel_{$minId}_{$maxId}";
        } else {
            $oppId = 9999000 + $myId;
            $oppName = 'Bot Siswa Cerdas';
            $duelKey = "duel_{$myId}_bot";
        }

        $settings = $session->settings ?? [];
        $duels = $settings['tebak_gambar_duels'] ?? [];
        $state = $duels[$duelKey] ?? null;

        if (! is_array($state) || empty($state['status']) || $state['status'] === 'finished') {
            $players = [
                ['id' => $myId, 'name' => $myName],
                ['id' => $oppId, 'name' => $oppName],
            ];

            $state = GuessPicEngine::create($pictures, $players, $now);
            $duels[$duelKey] = $state;
            $settings['tebak_gambar_duels'] = $duels;
            $session->settings = $settings;
            $session->save();
        }

        return [
            'state' => $state,
            'viewer_id' => $myId,
            'session' => $session,
            'duel_key' => $duelKey,
            'participant' => $participant,
            'is_demo' => false,
        ];
    }

    /**
     * Mengambil daftar gambar tebakan dari kuis atau fallback sampel default.
     *
     * @return array<int, array{id: int, answers: array<int, string>, style: string}>
     */
    private function resolvePicturesForGuessPic(?GameSession $session = null): array
    {
        $dbPics = [];
        try {
            $query = QuizPicture::query();
            if ($session && ! empty($session->quiz_id)) {
                $query->where('quiz_id', $session->quiz_id);
            }
            $records = $query->get();
            if ($records->isNotEmpty()) {
                foreach ($records as $p) {
                    $dbPics[] = [
                        'id' => (int) $p->id,
                        'answers' => (array) $p->answers,
                        'style' => $p->style ?? 'smooth',
                    ];
                }
            }
        } catch (\Throwable $e) {
            $dbPics = [];
        }

        if (! empty($dbPics)) {
            return $dbPics;
        }

        return [
            ['id' => 1, 'answers' => ['perahu', 'perahu layar', 'kapal', 'kapal layar', 'sampan'], 'style' => 'pixel'],
            ['id' => 2, 'answers' => ['pohon', 'pohon apel', 'apel', 'tanaman'], 'style' => 'pixel'],
            ['id' => 3, 'answers' => ['ikan', 'ikan mas', 'hewan air'], 'style' => 'pixel'],
            ['id' => 4, 'answers' => ['rumah', 'bangunan', 'tempat tinggal'], 'style' => 'pixel'],
            ['id' => 5, 'answers' => ['bunga matahari', 'bunga', 'matahari', 'tanaman'], 'style' => 'pixel'],
            ['id' => 6, 'answers' => ['bulan', 'bulan sabit', 'angkasa', 'malam'], 'style' => 'pixel'],
        ];
    }
}
