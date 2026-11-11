<?php

use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentGameController;
use App\Models\GameSession;
use App\Models\SessionParticipant;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Portal Kuis SMP Islam Parung
|--------------------------------------------------------------------------
*/

// 1. Landing Page Siswa & Tamu
Route::get('/', function () {
    $activeSession = null;
    $activeParticipant = null;

    $roomCode = session('room_code');
    $participantId = session('participant_id');

    if ($roomCode) {
        $activeSession = GameSession::where('room_code', $roomCode)->first();
        if (! $activeSession || $activeSession->status === 'finished') {
            $activeSession = null;
            session()->forget(['participant_id', 'room_code', 'student_name', 'avatar', 'player_team', 'arena_id']);
        } elseif ($participantId) {
            $activeParticipant = SessionParticipant::where('game_session_id', $activeSession->id)
                ->where('id', $participantId)
                ->first();
            if (! $activeParticipant || $activeParticipant->finished_at !== null) {
                // Murid yang sudah selesai tidak ditawari "Lanjut Main" (tidak boleh mengulang dari awal).
                if ($activeParticipant) {
                    $finished = (array) session('finished_rooms', []);
                    $finished[] = (string) $activeSession->room_code;
                    session(['finished_rooms' => array_values(array_unique(array_slice($finished, -20)))]);
                }
                $activeSession = null;
                $activeParticipant = null;
                session()->forget(['participant_id', 'room_code', 'student_name', 'avatar', 'player_team', 'arena_id']);
            }
        }
    }

    return view('landing', compact('activeSession', 'activeParticipant'));
})->name('landing');

// 2. Autentikasi Pengajar (Login). Akun guru hanya dibuat oleh admin, tidak ada pendaftaran mandiri.
Route::middleware('guest')->group(function () {
    Route::get('/masuk', function () {
        return view('loginpage.masuk');
    })->name('login');

    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');

    // Lupa kata sandi & buat kata sandi akun baru (tautan dikirim ke email guru)
    Route::get('/lupa-sandi', [\App\Http\Controllers\PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-sandi', [\App\Http\Controllers\PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/atur-sandi/{token}', [\App\Http\Controllers\PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/atur-sandi', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

// Pendaftaran mandiri ditutup: alamat lama /daftar diarahkan ke halaman masuk.
Route::get('/daftar', function () {
    return redirect()->route('login');
})->name('register');

// Alias rute masuk untuk kompatibilitas
Route::get('/login', function () {
    return redirect()->route('login');
})->name('masuk');

// 3. Alur Permainan Siswa (Guest Mode Tanpa Login)
// Murid hanya butuh scan barcode atau salin kode kuis PIN
Route::match(['get', 'post'], '/join', [StudentGameController::class, 'join'])->middleware('throttle:game-join')->name('join');
Route::match(['get', 'post'], '/game/join', [StudentGameController::class, 'join'])->middleware('throttle:game-join')->name('game.join');
Route::match(['get', 'post'], '/game/leave/{room_code?}', [StudentGameController::class, 'leaveSession'])->name('game.leave');
Route::post('/game/{room_code}/finish', [StudentGameController::class, 'finishSession'])->middleware('throttle:game-actions')->name('game.finish');
Route::get('/game/{room_code}/waiting', [StudentGameController::class, 'waiting'])->name('game.waiting');
Route::post('/game/{room_code}/register-player', [StudentGameController::class, 'registerPlayer'])->middleware('throttle:game-actions')->name('game.register_player');
Route::post('/game/{room_code}/choose-group', [StudentGameController::class, 'chooseGroup'])->middleware('throttle:game-actions')->name('game.choose_group');
Route::get('/game/{room_code}/status', [StudentGameController::class, 'checkStatus'])->name('game.status');
Route::get('/game/{room_code}/play', [StudentGameController::class, 'play'])->name('game.play');
Route::get('/game/preview/{game}', [StudentGameController::class, 'preview'])->name('game.preview');
Route::post('/game/kelompok/hasil', [StudentGameController::class, 'saveKelompokHasil'])->middleware('throttle:game-actions')->name('game.kelompok.hasil');
Route::post('/game/{room_code}/submit-task', [StudentGameController::class, 'submitTask'])->middleware('throttle:game-actions')->name('game.submit_task');
Route::get('/game/{room_code}/race-state', [StudentGameController::class, 'raceState'])->name('game.race_state');
Route::get('/game/{room_code}/benteng-state', [StudentGameController::class, 'bentengState'])->name('game.benteng_state');
Route::get('/game/{room_code}/quiz-state', [StudentGameController::class, 'quizState'])->name('game.quiz_state');
Route::match(['get', 'post'], '/game/{room_code}/presence', [StudentGameController::class, 'presence'])->middleware('throttle:presence')->name('game.presence');
Route::get('/game/{room_code}/peek-status', [StudentGameController::class, 'peekStatus'])->middleware('throttle:peek')->name('game.peek_status');
Route::post('/game/{room_code}/peek-frame', [StudentGameController::class, 'peekUpload'])->middleware('throttle:peek')->name('game.peek_upload');
Route::match(['get', 'post'], '/game/{room_code}/sync-progress', [StudentGameController::class, 'syncProgress'])->name('game.sync_progress');
Route::match(['get', 'post'], '/game/{room_code}/progress', [StudentGameController::class, 'syncProgress']);
Route::get('/api/room/{room_code}/status', [StudentGameController::class, 'checkStatus']);
Route::match(['get', 'post'], '/api/room/{room_code}/progress', [StudentGameController::class, 'syncProgress']);
Route::match(['get', 'post'], '/game/{room_code}/tebak-angka/state', [StudentGameController::class, 'tebakAngkaState'])->name('game.tebak_angka.state');
Route::post('/game/{room_code}/tebak-angka/guess', [StudentGameController::class, 'tebakAngkaGuess'])->middleware('throttle:game-actions')->name('game.tebak_angka.guess');
Route::post('/game/{room_code}/tebak-angka/answer', [StudentGameController::class, 'tebakAngkaAnswer'])->middleware('throttle:game-actions')->name('game.tebak_angka.answer');

// 4. Panel Dashboard & Modul Pengajar (Wajib Login)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/games', [GameController::class, 'index'])->name('games.index');

    Route::get('/games/arena', function () {
        return redirect()->route('games.index');
    })->name('games.arena');

    Route::get('/games/play', function () {
        return redirect()->route('games.index');
    })->name('games.play');

    Route::get('/quiz', [QuizController::class, 'index'])->name('quiz.index');
    Route::get('/quiz/create', [QuizController::class, 'create'])->name('quiz.create');
    Route::post('/quiz', [QuizController::class, 'store'])->name('quiz.store');
    Route::get('/quiz/{quiz}/edit', [QuizController::class, 'edit'])->name('quiz.edit');
    Route::put('/quiz/{quiz}', [QuizController::class, 'update'])->name('quiz.update');
    Route::delete('/quiz/{quiz}', [QuizController::class, 'destroy'])->name('quiz.destroy');
    Route::post('/quiz/{id}/restore', [QuizController::class, 'restore'])->name('quiz.restore');
    Route::delete('/quiz/{id}/force', [QuizController::class, 'forceDelete'])->name('quiz.forceDelete');
    Route::get('/quiz/template/excel', [QuizController::class, 'downloadExcelTemplate'])->name('quiz.template.excel');
    Route::post('/quiz/ai-generate', [QuizController::class, 'aiGenerate'])->middleware('throttle:ai-generate')->name('quiz.ai.generate');
    Route::post('/quiz/import-excel', [QuizController::class, 'importExcel'])->middleware('throttle:import-excel')->name('quiz.import.excel');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/sessions', [SessionController::class, 'index'])->name('sessions.index');

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings/profile', [SettingController::class, 'updateProfile'])->name('settings.profile.update');
    Route::delete('/settings/avatar', [SettingController::class, 'destroyAvatar'])->name('settings.avatar.destroy');
    Route::post('/settings/password', [SettingController::class, 'updatePassword'])->name('settings.password.update');
    Route::post('/settings/email', [SettingController::class, 'updateEmail'])->middleware('throttle:6,1')->name('settings.email.update');
    Route::post('/settings/request-subject', [SettingController::class, 'requestSubject'])->name('settings.subject.request');
    Route::delete('/settings/cancel-subject/{subject}', [SettingController::class, 'cancelSubjectRequest'])->name('settings.subject.cancel');

    // 5. Kelola Sesi Kuis & Layar Proyektor Guru
    Route::post('/session', [SessionController::class, 'store'])->name('session.store');
    Route::get('/session/{room_code}/lobby', [SessionController::class, 'lobby'])->name('session.lobby');
    Route::get('/session/{room_code}/monitor', [SessionController::class, 'lobby'])->name('game.teacher-monitor');
    Route::get('/session/{room_code}/participants', [SessionController::class, 'getParticipants'])->name('session.participants');
    Route::match(['delete', 'post'], '/session/{room_code}/kick-participant', [SessionController::class, 'removeParticipant'])->name('session.participants.kick');
    Route::post('/session/{room_code}/toggle-lock', [SessionController::class, 'toggleLock'])->name('session.toggle_lock');
    Route::post('/session/{room_code}/auto-advance', [SessionController::class, 'setAutoAdvance'])->name('session.auto_advance');
    Route::post('/session/{room_code}/start', [SessionController::class, 'start'])->name('session.start');
    Route::post('/session/{room_code}/close', [SessionController::class, 'close'])->name('session.close');
    Route::post('/session/{room_code}/groups/divide-random', [SessionController::class, 'divideGroupsRandom'])->name('session.groups.random');
    Route::post('/session/{room_code}/groups/enable-choice', [SessionController::class, 'enableGroupChoice'])->name('session.groups.enable_choice');
    Route::post('/session/{room_code}/groups/move-participant', [SessionController::class, 'moveParticipantGroup'])->name('session.groups.move_participant');
    Route::post('/session/{room_code}/groups/reset', [SessionController::class, 'resetGroups'])->name('session.groups.reset');
    Route::post('/session/{room_code}/sudden-death/trigger', [SessionController::class, 'triggerSuddenDeath'])->name('session.sudden_death.trigger');
    Route::post('/session/{room_code}/sudden-death/cancel', [SessionController::class, 'cancelSuddenDeath'])->name('session.sudden_death.cancel');
    Route::post('/session/{room_code}/quiz-control', [SessionController::class, 'controlQuiz'])->name('session.quiz_control');
    Route::get('/session/{room_code}/monitor-data', [SessionController::class, 'monitorData'])->name('session.monitor_data');
    Route::post('/session/{room_code}/peek', [SessionController::class, 'setPeek'])->name('session.peek');
    Route::get('/session/{room_code}/peek-frame', [SessionController::class, 'peekFrame'])->name('session.peek_frame');

    // 6. Notifikasi Pengguna (Realtime & Database Persisten)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark_all_read');
});

Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// 6. Panel Administrator (CRUD Mata Pelajaran & Kelola Akun)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Kelola Mata Pelajaran
    Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
    Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
    Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
    Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

    // Kelola Akun (Guru & Admin)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::post('/users/import', [UserController::class, 'import'])->middleware('throttle:10,1')->name('users.import');
    Route::post('/users/{user}/kirim-email-akun', [UserController::class, 'sendInvite'])->middleware('throttle:10,1')->name('users.send_invite');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Kelola Rombongan Belajar / Kelas
    Route::get('/classrooms', [ClassroomController::class, 'index'])->name('classrooms.index');
    Route::post('/classrooms', [ClassroomController::class, 'store'])->name('classrooms.store');
    Route::put('/classrooms/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');
    Route::delete('/classrooms/{classroom}', [ClassroomController::class, 'destroy'])->name('classrooms.destroy');

    // Persetujuan Pengajuan Mata Pelajaran Guru
    Route::post('/subject-requests/{user}/{subject}/approve', [UserController::class, 'approveSubjectRequest'])->name('subject_requests.approve');
    Route::post('/subject-requests/{user}/{subject}/reject', [UserController::class, 'rejectSubjectRequest'])->name('subject_requests.reject');
});
