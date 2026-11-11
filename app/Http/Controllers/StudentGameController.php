<?php

namespace App\Http\Controllers;

use App\Events\QuizControlEvent;
use App\Models\GameSession;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Services\Games\GuessQuiz\GuessQuizEngine;
use App\Services\LiveQuizService;
use App\Services\PeekService;
use App\Support\PlayerCookie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentGameController extends Controller
{
    /**
     * Game solo (tiap murid bermain sendiri di perangkatnya). Untuk game ini guru di sesi asli
     * diarahkan ke Layar Monitor, bukan ikut bermain.
     *
     * @var array<string, string>
     */
    /**
     * Game kelompok realtime: saat Sub-Room aktif, tiap arena memakai channel sendiri
     * (`{prefix}.{pin}.a{arena}`) sehingga tiap arena menjadi pertandingan terpisah.
     *
     * @var array<string, string>
     */
    public const ARENA_REALTIME_GAMES = [
        'arena' => 'Arena Zona Kelompok',
        'kelompok_labirin' => 'Labirin Beregu', 'labirin_kelompok' => 'Labirin Beregu',
        'rebut' => 'Rebut Pos Bendera',
        'kata' => 'Susun Kata Kuis',
        'estafet' => 'Estafet Gerbang',
        'tarik_tambang' => 'Tarik Tambang', 'tarik-tambang' => 'Tarik Tambang',
        'balap_perahu' => 'Balap Perahu Naga', 'balap-perahu' => 'Balap Perahu Naga', 'regatta' => 'Balap Perahu Naga',
        'benteng_kuis' => 'Benteng Kuis', 'benteng-kuis' => 'Benteng Kuis', 'benteng' => 'Benteng Kuis',
        'baseball_3d' => 'Baseball Kuis 3D', 'baseball-3d' => 'Baseball Kuis 3D', 'baseball3d' => 'Baseball Kuis 3D',
    ];

    /** Game Balapan Matematika: guru melihat lintasan di proyektor (bukan monitor solo). */
    public const RACE_GAME = 'balapan_matematika';

    /** Jeda dari guru menekan Mulai sampai aba-aba GO (ruang tunggu murid mengecek status tiap 2,5 detik). */
    public const RACE_START_DELAY_MS = 10000;

    public const SOLO_MONITOR_GAMES = [
        'balap_lari' => 'Balap Lari 2D', 'balap-lari' => 'Balap Lari 2D', 'speed_runner' => 'Balap Lari 2D',
        'lantai_runtuh' => 'Lantai Runtuh Royale', 'lantai-runtuh' => 'Lantai Runtuh Royale', 'quiz_royale' => 'Lantai Runtuh Royale',
        'tower_jump' => 'Lompat Cerdas Tower', 'tower-jump' => 'Lompat Cerdas Tower', 'lompat_cerdas' => 'Lompat Cerdas Tower',
        'block_blast' => 'Block Blast', 'block-blast' => 'Block Blast',
        'pc_3d_lab' => 'PC 3D Lab', 'pc-3d-lab' => 'PC 3D Lab',
        'ular_tangga' => 'Ular Tangga', 'ular-tangga' => 'Ular Tangga', 'snakes_and_ladders' => 'Ular Tangga', 'snakes-and-ladders' => 'Ular Tangga',
        'rpg_sekolah' => 'Petualangan Sekolah RPG', 'rpg-sekolah' => 'Petualangan Sekolah RPG', 'school_rpg' => 'Petualangan Sekolah RPG', 'school-rpg' => 'Petualangan Sekolah RPG', 'petualangan_sekolah' => 'Petualangan Sekolah RPG',
        'tebak_angka' => 'Tebak Angka', 'tebak-angka' => 'Tebak Angka', 'guess_quiz' => 'Tebak Angka', 'guess-quiz' => 'Tebak Angka',
    ];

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

        if ($this->hasFinishedRoom($session)) {
            return redirect('/')
                ->withInput(['pin' => $cleanPin])
                ->withErrors(['pin' => self::FINISHED_MESSAGE]);
        }

        $participantId = session('participant_id');
        $isExistingParticipant = $participantId && SessionParticipant::where('game_session_id', $session->id)->where('id', $participantId)->exists();

        // Identitas peserta dari ruangan LAIN (mis. komputer lab dipakai kelas sebelumnya) tidak boleh
        // terbawa ke ruangan ini: dulu membuat murid tampil dengan nama orang lain lalu "dikeluarkan".
        if (! $isExistingParticipant) {
            session()->forget(['participant_id', 'student_name', 'avatar', 'player_team', 'arena_id']);
            $cookieRef = PlayerCookie::read($request);
            if ($cookieRef && $cookieRef['r'] !== $session->room_code) {
                PlayerCookie::forget();
            }
        }

        // Ruangan terkunci tetap dibuka sampai form nama: murid yang SUDAH terdaftar bisa masuk lagi
        // dengan nama yang sama (registerPlayer menolak nama baru selama ruangan terkunci).
        session()->forget(['logged_out_guard', 'left_game_guard', 'left_room_code']);
        session(['room_code' => $session->room_code]);

        return redirect()->route('game.waiting', ['room_code' => $session->room_code]);
    }

    /**
     * Keluar dari sesi kuis/game secara bersih (menghapus sesi peserta di browser
     * agar tombol Back browser tidak otomatis me-login ulang murid ke dalam game).
     */
    /**
     * Contoh soal bertanda komponen untuk pratinjau PC 3D Lab: 1 soal pilihan ganda (RAM)
     * dan 2 soal klik komponen 3D, agar guru bisa mencoba kedua cara menjawab.
     */
    private static function pcLabDemoQuestions(): array
    {
        $make = fn (string $q, array $opts, string $key, bool $click, string $why) => [
            'pertanyaan' => $q,
            'pilihan' => array_map(fn ($t, $i) => ['kode' => chr(65 + $i), 'teks' => $t, 'benar' => $i === 0], $opts, array_keys($opts)),
            'jawaban' => 0,
            'pembahasan' => $why,
            'komponen' => $key,
            'jawab_klik' => $click,
        ];

        return [
            $make('Dua keping RAM identik yang dipasang bersama akan bekerja dalam mode...', ['Dual channel', 'Single channel', 'RAID', 'Overclock'], 'ram', false,
                'Dua keping RAM identik di slot yang tepat bekerja dalam mode dual channel sehingga lebih cepat.'),
            $make('Klik komponen yang berfungsi sebagai "otak" komputer.', ['CPU (Prosesor)', 'RAM', 'PSU', 'VGA'], 'cpu', true,
                'CPU menjalankan instruksi program dan melakukan perhitungan.'),
            $make('Klik komponen yang mengubah listrik AC dari stop kontak menjadi listrik DC.', ['PSU (Power Supply)', 'Motherboard', 'Kipas', 'SSD'], 'psu', true,
                'PSU mengubah listrik AC menjadi DC (+12V, +5V, +3.3V) untuk semua komponen.'),
        ];
    }

    public const FINISHED_MESSAGE = 'Kamu sudah menyelesaikan kuis ini. Nilaimu sudah tersimpan untuk guru.';

    /**
     * Murid menekan "Selesai": tandai selesai di server, lalu keluar dari ruangan.
     * Setelah ini PIN yang sama tidak bisa dipakai lagi untuk mengulang dari awal.
     */
    public function finishSession(Request $request, string $roomCode): RedirectResponse
    {
        $session = GameSession::where('room_code', $roomCode)->first();
        $participantId = session('participant_id');

        if ($session && $participantId) {
            $participant = SessionParticipant::where('game_session_id', $session->id)->find($participantId);
            if ($participant) {
                $this->markParticipantFinished($participant);
                PeekService::markOffline($session, (int) $participant->id);
            }
        }

        PlayerCookie::forget();

        $finishedRooms = (array) $request->session()->get('finished_rooms', []);
        $finishedRooms[] = (string) $roomCode;
        $request->session()->put('finished_rooms', array_values(array_unique(array_slice($finishedRooms, -20))));
        $request->session()->forget(['participant_id', 'room_code', 'student_name', 'avatar', 'player_team', 'arena_id']);
        $request->session()->put('left_game_guard', true);
        $request->session()->put('left_room_code', (string) $roomCode);

        return redirect()->route('landing')->with('success', 'Terima kasih! Nilaimu sudah tersimpan untuk guru.');
    }

    private function markParticipantFinished(SessionParticipant $participant): void
    {
        if ($participant->finished_at === null) {
            $participant->forceFill(['finished_at' => now()])->save();
        }
    }

    /**
     * Browser ini sudah menyelesaikan ruangan tersebut: lewat tombol Selesai (dicatat di sesi browser)
     * atau peserta yang tersimpan di sesi browser sudah ditandai selesai di server.
     */
    private function hasFinishedRoom(GameSession $session): bool
    {
        if (in_array((string) $session->room_code, (array) session('finished_rooms', []), true)) {
            return true;
        }

        $participantId = session('participant_id');

        return $participantId && SessionParticipant::where('game_session_id', $session->id)
            ->whereKey($participantId)
            ->whereNotNull('finished_at')
            ->exists();
    }

    public function leaveSession(Request $request, ?string $roomCode = null): RedirectResponse
    {
        $targetRoom = $roomCode ?: session('room_code') ?: 'DEMO99';

        // Murid keluar dengan sengaja: langsung tampil offline di layar guru.
        $leavingId = session('participant_id');
        if ($leavingId && ! Auth::check()) {
            $leavingRoom = GameSession::where('room_code', session('room_code') ?: $targetRoom)->first();
            if ($leavingRoom) {
                PeekService::markOffline($leavingRoom, (int) $leavingId);
            }
        }
        PlayerCookie::forget();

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

            // Token bekas (halaman di-refresh / dimuat ulang oleh game) tidak boleh melempar murid
            // yang sah ke beranda — dulu inilah penyebab murid "tiba-tiba mental" ke landing page.
            if (in_array($token, $usedTokens, true) && ! $this->isRegisteredIn($roomCode)) {
                return Auth::check() ? redirect()->route('dashboard') : redirect()->route('landing');
            }

            $usedTokens[] = $token;
            session(['used_nav_tokens' => array_slice($usedTokens, -50)]);
            session()->forget(['left_game_guard', 'left_room_code']);
        } elseif ((session('left_game_guard') || session('left_room_code') === $roomCode) && ! $this->isRegisteredIn($roomCode)) {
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

        if (! Auth::check() && $session->exists && $this->hasFinishedRoom($session)) {
            return redirect()->route('landing')->withErrors(['pin' => self::FINISHED_MESSAGE]);
        }

        $participantId = session('participant_id');
        $participant = null;

        if ($participantId && session('room_code') === $roomCode && $session->exists) {
            $participant = SessionParticipant::where('game_session_id', $session->id)->find($participantId);
        }

        // Jika guru sudah memulai kuis DAN murid sudah terdaftar (atau login sebagai guru), murid langsung dialihkan ke arena bermain
        if ($session->status === 'playing' && ($participant || Auth::check())) {
            return redirect()->route('game.play', ['room_code' => $session->room_code]);
        }

        $groupDefinitions = SessionController::getGroupDefinitions(8);
        // Ruangan terkunci & belum terdaftar di browser ini: hanya boleh masuk lagi dengan nama lama.
        $rejoinOnly = ! $participant && ! Auth::check() && $session->exists && $session->is_locked;

        return view('room.waiting', compact('session', 'participant', 'groupDefinitions', 'rejoinOnly'));
    }

    /**
     * Browser ini memegang peserta sah (belum selesai) di ruangan tersebut.
     */
    private function isRegisteredIn(string $roomCode): bool
    {
        if (Auth::check()) {
            return false;
        }

        $participantId = session('participant_id');
        if (! $participantId || session('room_code') !== $roomCode) {
            return false;
        }

        return SessionParticipant::whereKey($participantId)
            ->whereNull('finished_at')
            ->whereHas('session', fn ($q) => $q->where('room_code', $roomCode)->where('status', '!=', 'finished'))
            ->exists();
    }

    /**
     * Simpan identitas peserta ke sesi browser + cookie cadangan.
     */
    private function rememberParticipant(SessionParticipant $participant, GameSession $session): void
    {
        session()->forget(['logged_out_guard', 'left_game_guard', 'left_room_code']);
        session([
            'participant_id' => $participant->id,
            'room_code' => $session->room_code,
            'student_name' => $participant->student_name,
            'avatar' => $participant->avatar,
            'player_team' => $participant->team,
            'arena_id' => $participant->arena_id ?? 1,
        ]);
        PlayerCookie::remember($participant, (string) $session->room_code);
        PeekService::heartbeat($session, (int) $participant->id);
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

        if (! $session || $session->status === 'finished') {
            return response()->json([
                'success' => false,
                'message' => 'Ruang kuis tidak tersedia atau sudah ditutup.',
            ], 422);
        }

        // Cek apakah ada peserta lain dengan nama yang sama di sesi ini
        $existingParticipant = SessionParticipant::where('game_session_id', $session->id)
            ->where('student_name', trim($validated['student_name']))
            ->first();

        if ($existingParticipant) {
            $currentSessionParticipantId = session('participant_id');
            $ownedByThisBrowser = $currentSessionParticipantId && (int) $currentSessionParticipantId === (int) $existingParticipant->id;

            if ($ownedByThisBrowser && $existingParticipant->finished_at !== null) {
                return response()->json(['success' => false, 'message' => self::FINISHED_MESSAGE], 422);
            }

            // Masuk kembali dengan nama yang sama setelah tidak sengaja menekan Back / menutup browser /
            // pindah komputer. Diizinkan bila nama itu sedang OFFLINE (tidak ada perangkat lain yang
            // masih aktif memakainya) dan murid tersebut belum menyelesaikan kuis.
            $canReclaim = ! $ownedByThisBrowser
                && $existingParticipant->finished_at === null
                && ! PeekService::isOnline($session, (int) $existingParticipant->id);

            if (! $ownedByThisBrowser && $existingParticipant->finished_at === null && ! $canReclaim) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nama "'.$existingParticipant->student_name.'" sedang aktif di perangkat lain. Jika itu memang kamu, tutup perangkat lama lalu tunggu ±15 detik dan coba lagi. Jika bukan, gunakan nama lain atau tambahkan inisial.',
                ], 422);
            }

            if ($ownedByThisBrowser || $canReclaim) {
                if (! empty($validated['avatar'])) {
                    $existingParticipant->update(['avatar' => $validated['avatar']]);
                }

                $this->rememberParticipant($existingParticipant, $session);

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

        // Ruangan terkunci (dikunci guru / kuis sudah dimulai): hanya reconnect di atas yang diizinkan.
        if ($session->is_locked) {
            return response()->json([
                'success' => false,
                'message' => $session->status === 'playing'
                    ? 'Kuis sudah dimulai dan ruangan dikunci. Peserta baru tidak dapat bergabung.'
                    : 'Ruangan sedang dikunci oleh guru.',
            ], 422);
        }

        $isKelompokSession = $session->mode === 'pvp_kelompok';
        $groupDivision = $isKelompokSession ? ($session->settings['group_division'] ?? null) : null;
        // Sesi individu: murid tidak masuk tim mana pun.
        $teamNumber = $isKelompokSession ? ($validated['team'] ?? null) : null;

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

        // Sub-Room / Multi-Arena Auto-Balancing (Dihitung dari jumlah murid di lobi).
        // Dijalankan dalam satu transaksi dengan row lock sesi: murid yang bergabung bersamaan
        // tidak lagi menumpuk di arena yang sama, dan pembaruan `settings` tidak menimpa
        // perubahan guru (mis. pembagian kelompok) yang disimpan pada saat yang sama.
        $participant = DB::transaction(function () use ($session, $validated, $teamNumber) {
            $locked = GameSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            $settings = $locked->settings ?? [];
            $subRoomsEnabled = (bool) ($settings['sub_rooms_enabled'] ?? false);
            $subRoomsCount = max(1, min(SessionController::MAX_ARENAS, (int) ($settings['sub_rooms_count'] ?? 1)));
            $isGroupGame = SessionController::isGroupGameSession($locked);

            // Game kelompok: arena ditentukan per kelompok saat kelompok dibagi / kuis dimulai.
            if (! $isGroupGame) {
                $currentCount = SessionParticipant::where('game_session_id', $locked->id)->count();
                $autoArenas = SessionController::calculateAutoArenasCount($currentCount + 1);
                if ($autoArenas > 1) {
                    $subRoomsEnabled = true;
                    $subRoomsCount = $autoArenas;
                    if (($settings['sub_rooms_count'] ?? 1) !== $subRoomsCount || ! ($settings['sub_rooms_enabled'] ?? false)) {
                        $settings['sub_rooms_enabled'] = true;
                        $settings['sub_rooms_count'] = $subRoomsCount;
                        $locked->settings = $settings;
                        $locked->save();
                    }
                }
            }

            $arenaId = 1;
            if ($subRoomsEnabled && $subRoomsCount > 1 && ! $isGroupGame) {
                $arenaCounts = [];
                for ($a = 1; $a <= $subRoomsCount; $a++) {
                    $arenaCounts[$a] = SessionParticipant::where('game_session_id', $locked->id)->where('arena_id', $a)->count();
                }
                asort($arenaCounts);
                $arenaId = (int) array_key_first($arenaCounts);
            }

            return SessionParticipant::create([
                'game_session_id' => $locked->id,
                'student_name' => trim($validated['student_name']),
                'avatar' => $validated['avatar'],
                'score' => 0,
                'total_time' => 0.0,
                'team' => $teamNumber ?? 0,
                'arena_id' => $arenaId,
            ]);
        });

        // Simpan ke session browser siswa (+ cookie cadangan untuk masuk kembali)
        $this->rememberParticipant($participant, $session);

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

            // Peserta milik ruangan LAIN (sisa sesi lama di browser ini) bukan berarti dikeluarkan guru.
            if (! $isParticipantActive && SessionParticipant::whereKey($participantId)->exists()) {
                session()->forget(['participant_id', 'student_name', 'avatar', 'player_team', 'arena_id']);
                $participantId = null;
            } elseif (! $isParticipantActive) {
                session()->forget(['participant_id', 'student_name', 'avatar', 'player_team', 'arena_id']);
                PlayerCookie::forget();

                return response()->json([
                    'success' => true,
                    'status' => 'kicked',
                    'is_kicked' => true,
                    'message' => 'Anda telah dikeluarkan dari ruang kuis oleh Guru pengampu. Silakan bergabung kembali dengan nama yang sopan dan sesuai ketentuan sekolah.',
                ]);
            }
        }

        $settings = $session->settings ?? [];
        $groupDivision = $session->mode === 'pvp_kelompok' ? ($settings['group_division'] ?? null) : null;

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

        // Pindah kelompok setelah kuis dimulai akan mengacaukan giliran & skor regu.
        if (in_array($session->status, ['playing', 'finished'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis sudah dimulai. Kelompok tidak dapat diubah lagi.',
            ], 423);
        }

        if ($session->mode !== 'pvp_kelompok') {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ini dimainkan secara individu, tidak ada pembagian kelompok.',
            ], 422);
        }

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

        if (! Auth::check() && $session->exists && $this->hasFinishedRoom($session)) {
            return redirect('/')->withErrors(['pin' => self::FINISHED_MESSAGE]);
        }

        $participantId = session('participant_id');
        $participant = null;
        if ($participantId && $session->exists) {
            $participant = SessionParticipant::where('game_session_id', $session->id)->where('id', $participantId)->first();
        }

        // Host = guru pemilik sesi atau admin. Sebelumnya guru MANA PUN dianggap host sesi orang lain.
        // Untuk ruang demo (sesi belum tersimpan) guru/admin tetap boleh menjadi host uji coba.
        $userRole = Auth::user()->role ?? '';
        $isHost = Auth::check() && ($session->exists
            ? ((int) Auth::id() === (int) $session->user_id || $userRole === 'admin')
            : in_array($userRole, ['guru', 'admin'], true));

        // Jika pengguna baru saja keluar dari ruangan ini lalu menekan tombol Kembali (Back) di browser,
        // jangan daftarkan ulang secara otomatis — arahkan kembali ke dashboard atau halaman utama.
        if ($request->filled('_t')) {
            $token = (string) $request->query('_t');
            $usedTokens = (array) $request->session()->get('used_nav_tokens', []);

            // Murid sah yang me-refresh halaman game (URL masih membawa token lama) tetap di permainan.
            if (in_array($token, $usedTokens, true) && ! $participant) {
                return Auth::check() ? redirect()->route('dashboard') : redirect()->route('landing');
            }

            $usedTokens[] = $token;
            $request->session()->put('used_nav_tokens', array_slice($usedTokens, -50));
            $request->session()->forget(['left_game_guard', 'left_room_code']);
        } elseif ((session('left_game_guard') || session('left_room_code') === $session->room_code) && ! $request->filled('name') && ! $participant) {
            return Auth::check() ? redirect()->route('dashboard') : redirect()->route('landing');
        }

        // Ruangan terkunci & browser ini belum terdaftar: arahkan ke form nama. Murid yang pernah masuk
        // bisa melanjutkan dengan nama yang sama; nama baru tetap ditolak (terlambat bergabung).
        if ($session->exists && $session->is_locked && ! $isHost && ! $participant) {
            if (Auth::check()) {
                return redirect('/')->withErrors(['pin' => 'Ruangan kuis sedang dikunci oleh guru.']);
            }
            session(['room_code' => $session->room_code]);

            return redirect()->route('game.waiting', ['room_code' => $session->room_code]);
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
                // Kolom `team` NOT NULL (default 0): 0 = tanpa tim (sesi individu).
                'team' => ($session->mode ?? 'individu') === 'pvp_kelompok' ? (int) session('player_team', 1) : 0,
            ]);
            $this->rememberParticipant($participant, $session);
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

            // Game solo di sesi asli: guru tidak ikut bermain, tetapi membuka Layar Monitor
            // (progres tiap murid + fitur "Intip 1 Siswa").
            // Sub-Room untuk game kelompok realtime: murid → channel arenanya sendiri;
            // guru → layar bertab (satu tab = satu arena) atau satu arena via ?arena=N.
            $settingsNow = $session->settings ?? [];
            $arenaCount = max(1, min(SessionController::MAX_ARENAS, (int) ($settingsNow['sub_rooms_count'] ?? 1)));
            $subRoomsActive = $session->exists && ! empty($settingsNow['sub_rooms_enabled']) && $arenaCount > 1;
            $viewArena = $isHost ? $request->integer('arena', 0) : $playerArena;
            $arenaChannelSuffix = ($subRoomsActive && $viewArena >= 1 && $viewArena <= $arenaCount) ? '.a'.$viewArena : '';
            view()->share([
                'arenaChannelSuffix' => $arenaChannelSuffix,
                'viewArena' => $arenaChannelSuffix !== '' ? $viewArena : null,
                'isEmbeddedArenaView' => $isHost && $arenaChannelSuffix !== '' && $request->boolean('embed'),
            ]);

            if ($isHost && $subRoomsActive && $arenaChannelSuffix === '' && isset(self::ARENA_REALTIME_GAMES[$gameKey])) {
                return view('game.host-arenas', [
                    'room' => $room,
                    'session' => $session,
                    'gameName' => self::ARENA_REALTIME_GAMES[$gameKey],
                    'arenaCount' => $arenaCount,
                    'isHost' => true,
                ]);
            }

            $soloGameNames = self::SOLO_MONITOR_GAMES;
            if ($isHost && $session->exists && isset($soloGameNames[$gameKey])) {
                return view('game.host-monitor', [
                    'room' => $room,
                    'session' => $session,
                    'gameKey' => $gameKey,
                    'gameName' => $soloGameNames[$gameKey],
                    'isHost' => true,
                    'totalQuestions' => count($questions),
                ]);
            }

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
                    // Balapan serentak per sub-room: aba-aba GO = guru menekan Mulai + jeda (sama seperti Balapan Matematika).
                    'raceStartAt' => $this->raceStartMs($session),
                    'serverNowMs' => now()->getTimestampMs(),
                    'participantId' => $participant?->id,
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

            if ($gameKey === 'baseball_3d' || $gameKey === 'baseball-3d' || $gameKey === 'baseball3d') {
                // Layar guru = wasit (memegang kunci & menilai); murid tidak menerima daftar soal sama sekali.
                return view('game.kelompok.baseball-3d', [
                    'room' => $room,
                    'questions' => $isHost ? $questionsForView : [],
                    'playerName' => $playerName,
                    'participantId' => $participant?->id,
                    'isHost' => $isHost,
                ]);
            }

            if ($gameKey === 'pc_3d_lab' || $gameKey === 'pc-3d-lab') {
                // Soal guru lengkap (dengan penanda komponen) dikirim seperti game individu lain; nilai dihitung server.
                return view('game.pc-3d-lab', [
                    'room' => $room,
                    'questions' => $questionsForView,
                    'playerName' => $playerName,
                    'participant' => $participant,
                    'isHost' => $isHost,
                    'isDemo' => false,
                ]);
            }

            if ($gameKey === self::RACE_GAME) {
                // Balapan Matematika: kunci jawaban tidak dikirim ke browser; server menilai tiap jawaban.
                return view('game.balapan-matematika', [
                    'room' => $room,
                    'questions' => $this->sanitizeQuestionsForStudent($questions),
                    'playerName' => $playerName,
                    'participant' => $participant,
                    'isHost' => $isHost,
                    'isDemo' => false,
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

            case 'pc_3d_lab':
            case 'pc-3d-lab':
                return view('game.pc-3d-lab', [
                    'room' => $dummyRoom,
                    'questions' => self::pcLabDemoQuestions(),
                    'playerName' => $playerName,
                    'participant' => null,
                    'isHost' => true,
                    'isDemo' => true,
                ]);

            case 'balapan_matematika':
            case 'balapan-matematika':
            case 'math_race':
                return view('game.balapan-matematika', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'participant' => null,
                    'isHost' => false,
                    'isDemo' => true,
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
                    'isDemo' => true,
                ]);

            case 'baseball_3d':
            case 'baseball-3d':
            case 'baseball3d':
                // Pratinjau: mode individu melawan tim komputer (mode kelompok butuh murid sungguhan).
                return view('game.kelompok.baseball-3d', [
                    'room' => $dummyRoom,
                    'questions' => $sampleQuestions,
                    'playerName' => $playerName,
                    'isHost' => true,
                    'isDemo' => true,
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
        $arena = min(SessionController::MAX_ARENAS, max(0, (int) $request->input('arena', 0)));

        DB::transaction(function () use ($session, $teams, $students, $game, $isHost, $maxQuestionsCount, $arena) {
            $lockedSession = GameSession::where('id', $session->id)->lockForUpdate()->first();
            if (! $lockedSession || $lockedSession->status === 'finished') {
                return;
            }

            if ($isHost || empty($lockedSession->settings['kelompok_results'])) {
                $settings = $lockedSession->settings ?? [];
                $result = [
                    'game' => $game,
                    'teams' => $teams,
                    'arena' => $arena ?: null,
                    'recorded_at' => now()->toIso8601String(),
                ];
                $settings['kelompok_results'] = $result;
                // Sub-Room: tiap arena adalah pertandingan sendiri → hasil disimpan per arena (tidak saling menimpa)
                if ($isHost && $arena > 0) {
                    $settings['kelompok_results_by_arena'] = (array) ($settings['kelompok_results_by_arena'] ?? []);
                    $settings['kelompok_results_by_arena'][$arena] = $result;
                }
                $lockedSession->update(['settings' => $settings]);
            }

            // Skor & tim per siswa hanya boleh ditulis oleh host (engine game kelompok berjalan di browser host).
            // Sebelumnya murid bisa mengirim `ok` & `team` sembarang untuk menaikkan skor (ok × 100)
            // dan mengganti timnya sendiri di server.
            if (! $isHost) {
                return;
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
            'komponen' => Question::normalizePcTag($q['komponen'] ?? null, $q['jawab_klik'] ?? false)[0],
            'jawab_klik' => Question::normalizePcTag($q['komponen'] ?? null, $q['jawab_klik'] ?? false)[1],
        ];
    }

    /**
     * Helper Soal Kuis untuk Game Engine.
     */
    public function resolveQuestions(GameSession $session): array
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
            // Keamanan (IDOR): cari berdasarkan judul hanya di antara paket soal milik pemilik sesi.
            $quiz = Quiz::with('questions')
                ->where('user_id', $session->user_id)
                ->where('title', $session->quiz_title)
                ->first();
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
                    // PC 3D Lab: komponen yang dibahas & mode jawab klik 3D
                    'komponen' => $q->pc_component,
                    'jawab_klik' => (bool) $q->pc_click,
                ];
            })->toArray();
        }

        // Soal bawaan hanya untuk pratinjau guru. Sesi asli tanpa soal tidak boleh diisi soal demo.
        if (! $session->exists || $session->room_code === 'DEMO99') {
            return $this->defaultSampleQuestions();
        }

        return [];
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

        // Hanya peserta sah yang boleh mengirim jawaban. Host/guru (penonton) dan pengunjung tanpa
        // sesi peserta ditolak; sebelumnya kiriman mereka tetap mengurangi HP boss & progres bersama.
        if (! $participant) {
            return response()->json([
                'success' => false,
                'rejected' => true,
                'message' => 'Hanya peserta terdaftar yang dapat mengirim jawaban. Guru berperan sebagai pengamat.',
                'points' => 0,
            ], 403);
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

        // Balapan Matematika: jawaban dibuka saat aba-aba GO dan harus berurutan (tidak bisa loncat soal).
        $isRace = $this->isRaceSession($session);
        if ($isRace && $qIdx !== null) {
            $raceStart = $this->raceStartMs($session);
            if ($raceStart !== null && now()->getTimestampMs() < $raceStart) {
                return response()->json(['success' => false, 'rejected' => true, 'message' => 'Tunggu aba-aba GO!', 'points' => 0], 409);
            }

            $answeredCount = count(self::answeredQuestions($participant->fresh()));
            if ((int) $qIdx > $answeredCount) {
                return response()->json([
                    'success' => false,
                    'rejected' => true,
                    'message' => 'Jawab soal secara berurutan.',
                    'next_index' => $answeredCount,
                    'points' => 0,
                ], 409);
            }
        }

        // Format kuis live: jawaban hanya diterima untuk soal yang sedang aktif di layar host
        // dan sebelum deadline server. Waktu menjawab dihitung server, bukan dari klien.
        $isLiveQuiz = $question
            && ($session->session_type ?? 'kuis') !== 'game'
            && str_starts_with($validated['task_id'], 'q_')
            && (int) (LiveQuizService::rawState($session)['version'] ?? 0) > 0;

        if ($isLiveQuiz) {
            $rejection = LiveQuizService::rejectSubmission($session, (int) $qIdx, $participant);
            if ($rejection !== null) {
                return response()->json([
                    'success' => false,
                    'rejected' => true,
                    'message' => $rejection,
                    'points' => 0,
                ], 409);
            }

            $timeTaken = LiveQuizService::serverTimeTaken($session) ?? $timeTaken;
        }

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

        if ($isLiveQuiz) {
            // Beri tahu layar host secara instan (host lalu menarik state terbaru dari server).
            try {
                broadcast(new QuizControlEvent($roomCode, 'answer_submitted', [
                    'questionIndex' => (int) $qIdx,
                    'participant_id' => (int) ($participant?->id ?? 0),
                    'team' => (int) ($participant?->team ?? 0),
                ]));
            } catch (\Throwable $e) {
                // Reverb tidak aktif: host tetap menerima lewat polling quiz-state
            }
        }

        $progressPct = min(100, round(($currentCompleted / $totalTargetTasks) * 100));

        $raceFinishMs = null;
        if ($isRace && $participant) {
            $raceFinishMs = $this->recordRaceFinish($session, $participant->fresh(), count($resolvedQuestions));
        }

        // Format game: semua soal sudah dijawab = murid selesai (tidak bisa masuk lagi & mengulang).
        // Kuis layar bersama tidak, karena tempo & hasil akhirnya dikendalikan guru.
        if (($session->session_type ?? 'kuis') === 'game' && $participant && count($resolvedQuestions) > 0
            && count(self::answeredQuestions($participant->fresh())) >= count($resolvedQuestions)) {
            $this->markParticipantFinished($participant->fresh());
        }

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

        return response()->json(array_merge([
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
        ], $isRace ? ['finish_ms' => $raceFinishMs] : []));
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
     * Heartbeat murid + cek apakah guru sedang mengintip layar murid ini (Layar Monitor game solo).
     */
    /**
     * Status online/offline murid untuk layar guru.
     * GET  = heartbeat ("aku masih di ruangan").
     * POST state=leaving = halaman ditutup / pindah (sendBeacon) → offline beberapa detik kemudian
     * bila tidak ada halaman ruangan yang segera mengirim heartbeat lagi.
     */
    public function presence(Request $request, string $roomCode): JsonResponse
    {
        [$session, $participant] = $this->resolvePeekParticipant($roomCode);
        if (! $session || ! $participant) {
            return response()->json(['success' => false, 'registered' => false]);
        }

        if ($request->isMethod('post') && $request->input('state') === 'leaving') {
            PeekService::markLeaving($session, (int) $participant->id);
        } else {
            PeekService::heartbeat($session, (int) $participant->id);
        }

        return response()->json(['success' => true, 'registered' => true, 'status' => $session->status]);
    }

    public function peekStatus(string $roomCode): JsonResponse
    {
        [$session, $participant] = $this->resolvePeekParticipant($roomCode);
        if (! $participant) {
            return response()->json(['success' => false, 'peek' => false], 403);
        }

        PeekService::heartbeat($session, (int) $participant->id);

        return response()->json([
            'success' => true,
            'peek' => PeekService::target($session) === (int) $participant->id,
        ]);
    }

    /**
     * Murid yang sedang diintip mengirim tangkapan layar game (JPEG kecil) untuk monitor guru.
     */
    public function peekUpload(Request $request, string $roomCode): JsonResponse
    {
        [$session, $participant] = $this->resolvePeekParticipant($roomCode);
        if (! $participant) {
            return response()->json(['success' => false, 'peek' => false], 403);
        }

        PeekService::heartbeat($session, (int) $participant->id);

        // Hanya murid yang sedang dipilih guru yang frame-nya disimpan.
        if (PeekService::target($session) !== (int) $participant->id) {
            return response()->json(['success' => true, 'peek' => false]);
        }

        $validated = $request->validate([
            'image' => ['nullable', 'string', 'max:'.PeekService::MAX_FRAME_BYTES],
            'note' => ['nullable', 'string', 'max:160'],
            'width' => ['nullable', 'integer', 'min:0', 'max:4000'],
            'height' => ['nullable', 'integer', 'min:0', 'max:4000'],
        ]);

        PeekService::storeFrame($session, (int) $participant->id, PeekService::sanitizeImage($validated['image'] ?? null), [
            'note' => isset($validated['note']) ? strip_tags($validated['note']) : null,
            'width' => $validated['width'] ?? null,
            'height' => $validated['height'] ?? null,
        ]);

        return response()->json(['success' => true, 'peek' => true]);
    }

    /**
     * @return array{0: ?GameSession, 1: ?SessionParticipant}
     */
    private function resolvePeekParticipant(string $roomCode): array
    {
        $session = GameSession::where('room_code', $roomCode)->first();
        $participantId = session('participant_id');
        if (! $session || ! $participantId) {
            return [$session, null];
        }

        return [$session, SessionParticipant::where('game_session_id', $session->id)->find($participantId)];
    }

    /**
     * State kuis live (format Kuis Individu / Kelompok) dari server.
     * Dipakai layar host & murid sebagai sumber kebenaran tunggal (polling + pelengkap WebSocket).
     */
    public function quizState(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->first();

        if (! $session) {
            return response()->json(['success' => true, 'is_demo' => true]);
        }

        $isHost = Auth::check() && ((int) Auth::id() === (int) $session->user_id || (Auth::user()->role ?? '') === 'admin');
        $participantId = session('participant_id');
        $viewer = $participantId
            ? SessionParticipant::where('game_session_id', $session->id)->find($participantId)
            : null;

        if (! $isHost && ! $viewer) {
            return response()->json(['success' => false, 'message' => 'Anda bukan peserta sesi ini.'], 403);
        }

        $state = LiveQuizService::publicState($session, $this->resolveQuestions($session), $isHost, $viewer);

        return response()->json(['success' => true, 'state' => $state]);
    }

    /**
     * Polling sinkronisasi progres real-time untuk Layar Proyektor & Layar Siswa.
     */
    /**
     * Soal yang sudah dijawab peserta (dari kolom answers, kunci "q_{nomor}"), urut nomor soal.
     *
     * @return array<int, array{answer_index: int|null, is_correct: bool}>
     */
    public static function answeredQuestions(?SessionParticipant $participant): array
    {
        $result = [];
        foreach ((array) ($participant?->answers ?? []) as $taskId => $answer) {
            if (preg_match('/^q_(\d+)$/', (string) $taskId, $m)) {
                $result[(int) $m[1]] = [
                    'answer_index' => isset($answer['option_index']) ? (int) $answer['option_index'] : null,
                    'is_correct' => (bool) ($answer['is_correct'] ?? false),
                ];
            }
        }
        ksort($result);

        return $result;
    }

    /**
     * Status Balapan Matematika untuk layar murid & proyektor guru.
     * Hanya peserta sesi ini atau guru pengelola yang boleh melihat (memuat nama & skor seluruh kelas).
     */
    public function raceState(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->first();

        if (! $session || ! $this->isRaceSession($session)) {
            return response()->json(['success' => false, 'message' => 'Sesi balapan tidak ditemukan.'], 404);
        }

        $me = $this->stateViewerParticipant($session);
        if (! $me && ! $this->isStateViewerHost($session)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $questions = $this->resolveQuestions($session);
        $total = count($questions);

        // Urutan klasemen: sudah finis dulu -> poin tertinggi -> waktu tercepat -> soal terbanyak.
        $players = $session->participants()
            ->orderBy('id')
            ->get(['id', 'student_name', 'score', 'race_finish_ms', 'answers'])
            ->values()
            ->map(function (SessionParticipant $p, int $i) use ($total) {
                $answered = self::answeredQuestions($p);
                $count = count($answered);

                return [
                    'id' => $p->id,
                    'name' => $p->student_name,
                    'car' => $i % 8,
                    'index' => $count,
                    'correct' => count(array_filter($answered, fn ($a) => $a['is_correct'])),
                    'points' => (int) $p->score,
                    'finished' => $p->race_finish_ms !== null,
                    'finishMs' => $p->race_finish_ms,
                    'progress' => $total ? min(1, $count / $total) : 0,
                ];
            })
            ->sort(fn (array $a, array $b) => [$b['finished'], $b['points'], $a['finishMs'] ?? 0, $b['index'], $a['id']]
                <=> [$a['finished'], $a['points'], $b['finishMs'] ?? 0, $a['index'], $b['id']])
            ->values()
            ->map(fn (array $p, int $i) => $p + ['rank' => $i + 1]);

        // Kunci hanya untuk soal yang sudah dijawab murid ini.
        $myAnswers = collect(self::answeredQuestions($me))
            ->map(fn (array $a, int $idx) => [
                'question_index' => $idx,
                'answer_index' => $a['answer_index'],
                'is_correct' => $a['is_correct'],
                'correct_index' => (int) ($questions[$idx]['answer'] ?? $questions[$idx]['jawaban'] ?? 0),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'status' => $session->status,
            'title' => $session->quiz_title,
            'code' => $session->room_code,
            'total' => $total,
            'pointsPerCorrect' => 100,
            'startAt' => $this->raceStartMs($session),
            'serverNow' => now()->getTimestampMs(),
            'me' => $me?->id,
            'players' => $players,
            'allFinished' => $players->isNotEmpty() && $players->every(fn (array $p) => $p['finished']),
            'myAnswers' => $myAnswers,
        ]);
    }

    /**
     * Status Benteng Kuis: tiap murid menjawab semua soal; jawaban benar timnya merusak benteng lawan.
     * Kerusakan = persentase jawaban benar tim (total benar / (anggota x soal)), jadi besar tim tidak berpengaruh.
     */
    public function bentengState(string $roomCode): JsonResponse
    {
        $session = GameSession::where('room_code', $roomCode)->first();

        if (! $session || ($session->session_type ?? 'kuis') !== 'game' || ! in_array($session->game_key, ['benteng_kuis', 'benteng-kuis', 'benteng'], true)) {
            return response()->json(['success' => false, 'message' => 'Sesi Benteng Kuis tidak ditemukan.'], 404);
        }

        $me = $this->stateViewerParticipant($session);
        if (! $me && ! $this->isStateViewerHost($session)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $total = count($this->resolveQuestions($session));
        $participants = $session->participants()->orderBy('id')->get(['id', 'student_name', 'team', 'answers']);
        $stats = $participants->mapWithKeys(function (SessionParticipant $p) {
            $answered = self::answeredQuestions($p);

            return [$p->id => [
                'answered' => count($answered),
                'correct' => count(array_filter($answered, fn ($a) => $a['is_correct'])),
            ]];
        });

        $teams = [];
        foreach (['red', 'blue'] as $side) {
            $members = $participants->filter(fn (SessionParticipant $p) => self::bentengSide($p) === $side);
            $teams[$side] = [
                'members' => $members->count(),
                'correct' => (int) $members->sum(fn ($p) => $stats[$p->id]['correct']),
                'answered' => (int) $members->sum(fn ($p) => $stats[$p->id]['answered']),
                'finished' => $members->filter(fn ($p) => $stats[$p->id]['answered'] >= $total)->count(),
            ];
            $teams[$side]['damage'] = $members->count() && $total
                ? round($teams[$side]['correct'] / ($members->count() * $total) * 100, 1)
                : 0;
        }
        $teams['red']['hp'] = max(0, round(100 - $teams['blue']['damage'], 1));
        $teams['blue']['hp'] = max(0, round(100 - $teams['red']['damage'], 1));

        // Serangan terbaru: jawaban benar terakhir (urut waktu kirim) untuk animasi di layar.
        $recent = $participants
            ->flatMap(function (SessionParticipant $p) {
                return collect((array) ($p->answers ?? []))
                    ->filter(fn ($a, $taskId) => preg_match('/^q_\d+$/', (string) $taskId) && ! empty($a['is_correct']))
                    ->map(fn ($a, $taskId) => [
                        'id' => $p->id.'-'.$taskId,
                        'name' => $p->student_name,
                        'team' => self::bentengSide($p),
                        'at' => (string) ($a['submitted_at'] ?? ''),
                    ])
                    ->values();
            })
            ->sortBy('at')
            ->take(-12)
            ->map(fn ($a) => ['id' => $a['id'], 'name' => $a['name'], 'team' => $a['team']])
            ->values();

        return response()->json([
            'success' => true,
            'status' => $session->status,
            'total' => $total,
            'me' => $me ? ['id' => $me->id, 'team' => self::bentengSide($me)] : null,
            'teams' => $teams,
            'allFinished' => $participants->isNotEmpty()
                && $participants->every(fn ($p) => $stats[$p->id]['answered'] >= $total),
            'recent' => $recent,
        ]);
    }

    /**
     * Kelompok ganjil = Benteng Merah, genap = Benteng Biru; murid tanpa kelompok dibagi berdasarkan urutan id.
     */
    public static function bentengSide(SessionParticipant $p): string
    {
        $key = (int) $p->team > 0 ? (int) $p->team : (int) $p->id;

        return $key % 2 === 1 ? 'red' : 'blue';
    }

    private function isRaceSession(GameSession $session): bool
    {
        return ($session->session_type ?? 'kuis') === 'game'
            && str_replace('-', '_', strtolower((string) $session->game_key)) === self::RACE_GAME;
    }

    /**
     * Waktu aba-aba GO (ms): saat guru menekan Mulai + jeda agar HP murid sempat pindah dari ruang tunggu.
     */
    private function raceStartMs(GameSession $session): ?int
    {
        $startedAt = $session->settings['started_at_ms'] ?? null;

        return $startedAt ? (int) $startedAt + self::RACE_START_DELAY_MS : null;
    }

    /**
     * Catat waktu finis sekali, saat murid sudah menjawab semua soal. Mengembalikan waktu finis (ms) bila ada.
     */
    private function recordRaceFinish(GameSession $session, SessionParticipant $participant, int $total): ?int
    {
        if ($participant->race_finish_ms !== null) {
            return (int) $participant->race_finish_ms;
        }
        if ($total < 1 || count(self::answeredQuestions($participant)) < $total) {
            return null;
        }

        $start = $this->raceStartMs($session) ?? now()->getTimestampMs();
        $finishMs = max(0, now()->getTimestampMs() - $start);
        $participant->forceFill(['race_finish_ms' => $finishMs])->save();

        return $finishMs;
    }

    /** Peserta sah sesi ini yang sedang membuka halaman (dari sesi browser), atau null. */
    private function stateViewerParticipant(GameSession $session): ?SessionParticipant
    {
        $id = session('participant_id');

        return $id ? SessionParticipant::where('game_session_id', $session->id)->find($id) : null;
    }

    /** Guru pemilik sesi atau admin. */
    private function isStateViewerHost(GameSession $session): bool
    {
        return Auth::check()
            && ((int) Auth::id() === (int) $session->user_id || (Auth::user()->role ?? '') === 'admin');
    }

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

        // Data progres berisi nama & skor seluruh murid: hanya untuk peserta sesi ini atau guru pemilik.
        // Sebelumnya endpoint ini terbuka untuk siapa pun yang mengetahui PIN (6 digit, mudah ditebak).
        $viewerParticipantId = session('participant_id');
        $isViewerParticipant = $viewerParticipantId
            && SessionParticipant::where('game_session_id', $session->id)->whereKey($viewerParticipantId)->exists();
        $isViewerHost = Auth::check()
            && ((int) Auth::id() === (int) $session->user_id || (Auth::user()->role ?? '') === 'admin');
        if (! $isViewerParticipant && ! $isViewerHost) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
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
            ->get(['id', 'student_name', 'avatar', 'score', 'total_time', 'team', 'arena_id', 'answers']);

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

        $participants = $sortedList->map(function ($p) use ($session) {
            $questionAnswers = array_filter((array) ($p->answers ?? []), fn ($k) => (bool) preg_match('/^q_\d+$/', (string) $k), ARRAY_FILTER_USE_KEY);

            return [
                'id' => $p->id,
                'name' => $p->student_name,
                'avatar' => $p->avatar,
                'score' => $p->score,
                'total_time' => (float) $p->total_time,
                'arena_id' => (int) $p->arena_id,
                'team' => (int) $p->team,
                'tasks_done' => (int) floor($p->score / 100),
                // Jumlah soal yang sudah dijawab & yang benar (dipakai game kelompok untuk tahu kapan
                // sebuah tim selesai), serta status online (anggota yang keluar tidak ditunggu).
                'answered' => count($questionAnswers),
                'correct' => count(array_filter($questionAnswers, fn ($a) => is_array($a) && ! empty($a['is_correct']))),
                'online' => PeekService::isOnline($session, (int) $p->id),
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

            // Catat benar/salah per soal (dipakai untuk NILAI murid, bukan poin). Soal berulang setelah
            // semua soal keluar: yang dicatat hanya jawaban pertama untuk soal tersebut.
            if (! $data['is_demo'] && $data['participant'] instanceof SessionParticipant && ! empty($state['questions'])) {
                $qIdx = ((int) $validated['slot'] - 1) % count($state['questions']);
                $p = $data['participant'];
                $answers = (array) ($p->answers ?? []);
                if ($qIdx >= 0 && ! isset($answers['q_'.$qIdx])) {
                    $answers['q_'.$qIdx] = [
                        'option_index' => (int) $validated['option_id'],
                        'is_correct' => (bool) ($res['correct'] ?? false),
                        'points' => ! empty($res['correct']) ? 10 : 0,
                        'submitted_at' => now()->toIso8601String(),
                    ];
                    $p->answers = $answers;
                    $p->save();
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

        // Non-peserta (guru/pengunjung) tidak boleh "meminjam" identitas murid lain.
        // Sebelumnya fallback ke participants()->first() sehingga guru bisa bermain atas nama murid pertama.
        if (! $participant) {
            abort(response()->json([
                'ok' => false,
                'success' => false,
                'message' => 'Hanya peserta terdaftar yang dapat bermain. Guru berperan sebagai pengamat.',
            ], 403));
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
}
