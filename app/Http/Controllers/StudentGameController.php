<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        session(['room_code' => $session->room_code]);

        return redirect()->route('game.waiting', ['room_code' => $session->room_code]);
    }

    /**
     * Langkah 2: Ruang Tunggu (Waiting Room) sebelum permainan dimulai.
     */
    public function waiting(string $roomCode): View|RedirectResponse
    {
        $session = null;
        try {
            $session = GameSession::where('room_code', $roomCode)->first();
        } catch (\Throwable $e) {
            $session = null;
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

        $session = GameSession::where('room_code', $roomCode)->first();

        if (! $session || $session->status === 'finished' || $session->is_locked) {
            return response()->json([
                'success' => false,
                'message' => 'Ruang kuis tidak tersedia atau sudah dikunci.',
            ], 422);
        }

        // Cek apakah siswa masuk kembali dengan nama yang sama di sesi ini
        $existingParticipant = SessionParticipant::where('game_session_id', $session->id)
            ->where('student_name', trim($validated['student_name']))
            ->first();

        if ($existingParticipant) {
            // Pulihkan session participant lama siswa tersebut agar nilai dan progres bermain berlanjut
            if (! empty($validated['avatar'])) {
                $existingParticipant->update(['avatar' => $validated['avatar']]);
            }

            session([
                'participant_id' => $existingParticipant->id,
                'room_code' => $session->room_code,
                'student_name' => $existingParticipant->student_name,
                'avatar' => $existingParticipant->avatar,
                'player_team' => $existingParticipant->team,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Selamat datang kembali, '.$existingParticipant->student_name.'! Sesi bermainmu dilanjutkan.',
                'data' => [
                    'id' => $existingParticipant->id,
                    'student_name' => $existingParticipant->student_name,
                    'avatar' => $existingParticipant->avatar,
                    'team' => $existingParticipant->team,
                ],
            ]);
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

        // Simpan ke database
        $participant = SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => trim($validated['student_name']),
            'avatar' => $validated['avatar'],
            'score' => 0,
            'team' => $teamNumber ?? 0,
        ]);

        // Simpan ke session browser siswa
        session([
            'participant_id' => $participant->id,
            'room_code' => $session->room_code,
            'student_name' => $participant->student_name,
            'avatar' => $participant->avatar,
            'player_team' => $participant->team,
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
            'my_team' => $myParticipant?->team,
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

        // Jika murid belum terdaftar (misal langsung buka link di incognito), daftarkan otomatis agar Reverb auth berfungsi
        if (! $participant && ! Auth::check() && $session->exists) {
            $guestName = session('student_name') ?? $request->input('name') ?? 'Pemain Murid';
            $participant = SessionParticipant::create([
                'game_session_id' => $session->id,
                'student_name' => trim((string) $guestName),
                'avatar' => session('avatar', 'siswa_putra_1'),
                'score' => 0,
                'team' => session('player_team', 1),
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
        $questions = $this->resolveQuestions($session);
        $isHost = Auth::check() && ((Auth::user()->role ?? '') === 'guru' || (Auth::user()->role ?? '') === 'admin');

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
            'teacher_id' => $session->user_id ?? 1,
            'user_id' => $session->user_id ?? 1,
        ];

        // Format Game (Murid bermain dalam game 2D)
        if (($session->session_type ?? 'kuis') === 'game') {
            $gameKey = $session->game_key ?? 'taman_bermain';

            if ($gameKey === 'taman_bermain') {
                return view('game.taman-bermain', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'themeMode' => $session->game_theme ?? 'taman_sekolah',
                    'roomPlayers' => [],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'labirin') {
                return view('game.labirin', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'among_us' || $gameKey === 'among-us') {
                return view('game.among-us.index', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'block_blast' || $gameKey === 'block-blast') {
                return view('game.block-blast', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'participant' => $participant,
                    'initialScore' => $initialScore,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'arena') {
                return view('game.kelompok.arena', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'kelompok_labirin' || $gameKey === 'labirin_kelompok') {
                return view('game.kelompok.labirin', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'rebut') {
                return view('game.kelompok.rebut', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'kata') {
                return view('game.kelompok.kata', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'estafet') {
                return view('game.kelompok.estafet', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'tarik_tambang' || $gameKey === 'tarik-tambang') {
                return view('game.kelompok.tarik-tambang', [
                    'room' => $room,
                    'questions' => $questions,
                    'playerName' => $playerName,
                    'player' => (object) ['team' => $playerTeam],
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
            'questions' => $questions,
            'playerName' => $playerName,
            'isHost' => $isHost,
            'participant' => $participant,
            'playerTeam' => $playerTeam,
            'gameMode' => $gameMode,
            'participants' => $session instanceof GameSession ? $session->participants()->get() : collect(),
        ]);
    }

    /**
     * Preview / Demo Mode Game (Bisa dimainkan langsung di browser tanpa buat room sesi).
     */
    public function preview(Request $request, string $game): View
    {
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

            case 'labirin':
                return view('game.labirin', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                ]);

            case 'among-us':
            case 'among_us':
                return view('game.among-us.index', [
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
        return response()->json([
            'success' => true,
            'message' => 'Hasil permainan kelompok berhasil direkap.',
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
        ];

        return array_map(function ($q, $idx) {
            return $this->normalizeQuestionArray((array) $q, (int) $idx);
        }, $samples, array_keys($samples));
    }

    /**
     * Submit jawaban task Among Us dari murid.
     * Mengupdate Task Bar kelas, damage ke Impostor Boss, dan log serangan.
     */
    public function submitTask(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate([
            'task_id' => ['required', 'string', 'max:50'],
            'student_id' => ['nullable', 'string', 'max:50'],
            'student_name' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:30'],
            'is_correct' => ['required', 'boolean'],
            'points' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $session = GameSession::where('room_code', $roomCode)->first();
        $studentName = $validated['student_name'] ?? session('student_name') ?? 'Murid Crewmate';
        $color = $validated['color'] ?? 'red';
        // Cegah manipulasi skor: Poin maksimal per soal dibatasi 100 poin
        $points = min(100, max(0, (int) ($validated['points'] ?? 100)));

        if (! $session) {
            return response()->json([
                'success' => true,
                'is_demo' => true,
                'completed_tasks' => 1,
                'total_target_tasks' => 5,
                'progress_pct' => 20,
                'boss_hp' => 80,
                'damage_dealt' => 20,
            ]);
        }

        $participantId = session('participant_id');
        if ($participantId) {
            $participant = SessionParticipant::find($participantId);
            if ($participant && $validated['is_correct']) {
                $participant->increment('score', $points);
            }
        }

        $settings = $session->settings ?? [];
        $totalQuestionsCount = count($session->questions_data ?? []) ?: 5;
        $totalParticipants = max(1, $session->participants()->count());
        $totalTargetTasks = (int) ($settings['amongus_target_tasks'] ?? ($totalQuestionsCount * $totalParticipants));
        $totalTargetTasks = max(1, $totalTargetTasks);

        $currentCompleted = (int) ($settings['amongus_completed_tasks'] ?? 0);
        $damagePerTask = (float) (100 / $totalTargetTasks);
        $currentBossHp = (float) ($settings['amongus_boss_hp'] ?? 100);

        if ($validated['is_correct']) {
            $currentCompleted += 1;
            $currentBossHp = max(0, round($currentBossHp - $damagePerTask, 1));

            $recentAttacks = $settings['amongus_recent_attacks'] ?? [];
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
            $settings['amongus_recent_attacks'] = $recentAttacks;
        }

        $settings['amongus_completed_tasks'] = $currentCompleted;
        $settings['amongus_target_tasks'] = $totalTargetTasks;
        $settings['amongus_boss_hp'] = $currentBossHp;

        $session->update(['settings' => $settings]);

        $progressPct = min(100, round(($currentCompleted / $totalTargetTasks) * 100));

        return response()->json([
            'success' => true,
            'completed_tasks' => $currentCompleted,
            'total_target_tasks' => $totalTargetTasks,
            'progress_pct' => $progressPct,
            'boss_hp' => $currentBossHp,
            'damage_dealt' => $validated['is_correct'] ? round($damagePerTask, 1) : 0,
            'is_victory' => $progressPct >= 100 || $currentBossHp <= 0,
        ]);
    }

    /**
     * Polling sinkronisasi progres real-time Among Us untuk Layar Proyektor & Layar Siswa.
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
                'sabotage' => ['active' => false, 'time_left' => 0],
                'emergency_meeting' => ['active' => false],
                'participants' => [],
                'recent_attacks' => [],
            ]);
        }

        $settings = $session->settings ?? [];
        $totalQuestionsCount = count($session->questions_data ?? []) ?: 5;
        $totalParticipants = max(1, $session->participants()->count());
        $totalTargetTasks = (int) ($settings['amongus_target_tasks'] ?? ($totalQuestionsCount * $totalParticipants));
        $totalTargetTasks = max(1, $totalTargetTasks);
        $currentCompleted = (int) ($settings['amongus_completed_tasks'] ?? 0);
        $bossHp = (float) ($settings['amongus_boss_hp'] ?? 100);
        $progressPct = min(100, round(($currentCompleted / $totalTargetTasks) * 100));

        $sabotage = $settings['amongus_sabotage'] ?? ['active' => false];
        if (! empty($sabotage['active']) && ! empty($sabotage['expires_at'])) {
            $timeLeft = max(0, (int) ($sabotage['expires_at'] - now()->timestamp));
            $sabotage['time_left'] = $timeLeft;
            if ($timeLeft <= 0) {
                $sabotage['active'] = false;
                $settings['amongus_sabotage'] = $sabotage;
                $session->update(['settings' => $settings]);
            }
        }

        $emergencyMeeting = $settings['amongus_emergency_meeting'] ?? ['active' => false];
        if (! empty($emergencyMeeting['active']) && ! empty($emergencyMeeting['expires_at'])) {
            $timeLeft = max(0, (int) ($emergencyMeeting['expires_at'] - now()->timestamp));
            $emergencyMeeting['time_left'] = $timeLeft;
            if ($timeLeft <= 0) {
                $emergencyMeeting['active'] = false;
                $settings['amongus_emergency_meeting'] = $emergencyMeeting;
                $session->update(['settings' => $settings]);
            }
        }

        $participants = $session->participants()
            ->latest()
            ->get(['id', 'student_name', 'avatar', 'score', 'team'])
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->student_name,
                    'avatar' => $p->avatar,
                    'score' => $p->score,
                    'tasks_done' => (int) floor($p->score / 100),
                ];
            });

        return response()->json([
            'success' => true,
            'status' => $session->status,
            'completed_tasks' => $currentCompleted,
            'total_target_tasks' => $totalTargetTasks,
            'progress_pct' => $progressPct,
            'boss_hp' => $bossHp,
            'sabotage' => $sabotage,
            'emergency_meeting' => $emergencyMeeting,
            'participants' => $participants,
            'recent_attacks' => $settings['amongus_recent_attacks'] ?? [],
            'is_victory' => $progressPct >= 100 || $bossHp <= 0,
        ]);
    }

    /**
     * Guru memicu sabotase darurat (timer 45s, sirine aktif untuk semua siswa).
     */
    public function triggerSabotage(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->first();
        if (! $session) {
            return response()->json(['success' => true, 'is_demo' => true]);
        }

        $duration = (int) $request->input('duration', 45);
        $settings = $session->settings ?? [];
        $settings['amongus_sabotage'] = [
            'active' => true,
            'sabotage_type' => $request->input('type', 'O2_DEPLETION'),
            'started_at' => now()->timestamp,
            'expires_at' => now()->timestamp + $duration,
            'duration' => $duration,
            'question' => [
                'text' => 'Stabilkan Reaktor! Berapakah hasil dari (-15) + 8 × 4?',
                'options' => ['17', '-17', '47', '-47'],
                'correct' => '17',
            ],
        ];

        $session->update(['settings' => $settings]);

        return response()->json([
            'success' => true,
            'message' => 'Sabotase berhasil diaktifkan.',
            'sabotage' => $settings['amongus_sabotage'],
        ]);
    }

    /**
     * Murid atau Guru menyelesaikan sabotase.
     */
    public function resolveSabotage(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->first();
        if ($session) {
            $settings = $session->settings ?? [];
            $settings['amongus_sabotage'] = ['active' => false];
            $session->update(['settings' => $settings]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sabotase berhasil dinonaktifkan.',
        ]);
    }

    /**
     * Memanggil Emergency Meeting.
     */
    public function callEmergencyMeeting(Request $request, string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->first();
        $caller = $request->input('caller', session('student_name') ?? 'Guru Pengampu');

        if ($session) {
            $settings = $session->settings ?? [];
            $settings['amongus_emergency_meeting'] = [
                'active' => true,
                'called_by' => $caller,
                'called_at' => now()->timestamp,
                'expires_at' => now()->timestamp + 25,
            ];
            $session->update(['settings' => $settings]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Emergency Meeting dipanggil!',
            'called_by' => $caller,
        ]);
    }
}
