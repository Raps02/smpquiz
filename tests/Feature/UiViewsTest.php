<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\EducationalDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiViewsTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EducationalDataSeeder::class);
        $this->teacher = User::where('role', 'guru')->first() ?? User::first();

        $subject = Subject::firstOrCreate(['name' => 'IPA (Fisika) - Kelas 8 SMP']);
        if (! $this->teacher->subjects()->where('subjects.id', $subject->id)->exists()) {
            $this->teacher->subjects()->attach($subject->id, ['status' => 'approved']);
        }

        $subjectMtk = Subject::firstOrCreate(['name' => 'Matematika - Kelas 7']);
        if (! $this->teacher->subjects()->where('subjects.id', $subjectMtk->id)->exists()) {
            $this->teacher->subjects()->attach($subjectMtk->id, ['status' => 'approved']);
        }

        foreach (Quiz::pluck('subject')->unique() as $subName) {
            if ($subName) {
                $s = Subject::firstOrCreate(['name' => $subName]);
                if (! $this->teacher->subjects()->where('subjects.id', $s->id)->exists()) {
                    $this->teacher->subjects()->attach($s->id, ['status' => 'approved']);
                }
            }
        }
    }

    /**
     * Test Landing page returns 200 OK.
     */
    public function test_landing_page_renders_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Portal Kuis Interaktif');
        $response->assertDontSee('PvP Duel 1 vs 1');
    }

    /**
     * Test Login page returns 200 OK.
     */
    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/masuk');
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang, Guru!');
    }

    /**
     * Test Register page returns 200 OK.
     */
    public function test_register_page_renders_successfully(): void
    {
        $response = $this->get('/daftar');
        $response->assertStatus(200);
        $response->assertSee('Daftar Akun Pengajar');
    }

    public function test_guest_cannot_access_protected_teacher_routes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/games')->assertRedirect(route('login'));
        $this->get('/quiz')->assertRedirect(route('login'));
        $this->get('/reports')->assertRedirect(route('login'));
        $this->get('/sessions')->assertRedirect(route('login'));
        $this->get('/settings')->assertRedirect(route('login'));
        $this->get('/session/682910/lobby')->assertRedirect(route('login'));
    }

    /**
     * Test Dashboard page renders successfully.
     */
    public function test_dashboard_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Ringkasan Aktivitas');
    }

    /**
     * Test Games selection page renders successfully.
     */
    public function test_games_selection_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/games');
        $response->assertStatus(200);
        $response->assertSee('Pilihan Kuis & Game Edukasi');
        $response->assertSee('Format Kuis');
        $response->assertSee('Taman Bermain Kuis 2D');
        $response->assertSee('Labirin Kuis 2D');
        $response->assertSee('Merge & Harvest', false);
        $response->assertSee('Cat Them All');
        $response->assertSee('Night Lake');
        $response->assertSee('Bubble Pop Frenzy');
        $response->assertSee('Arena Zona Kelompok');
        $response->assertDontSee('PvP Gladiator Arena 3D');
    }

    /**
     * Test Student can access /join route directly without login.
     */
    public function test_student_can_access_join_route_without_login(): void
    {
        $response = $this->get('/join');
        $response->assertStatus(200);
        $response->assertSee('Masukkan PIN Permainan');
    }

    /**
     * Test Game preview pages render without error.
     */
    public function test_game_preview_pages_render_successfully(): void
    {
        $this->get('/game/preview/taman-bermain')->assertStatus(200);
        $this->get('/game/preview/labirin')->assertStatus(200);
        $this->get('/game/preview/among-us')->assertStatus(200);
        $this->get('/game/preview/merge_harvest')->assertStatus(200);
        $this->get('/game/preview/cat_them_all')->assertStatus(200);
        $this->get('/game/preview/night_lake')->assertStatus(200);
        $this->get('/game/preview/bubble_pop_frenzy')->assertStatus(200);
        $this->get('/game/preview/arena')->assertStatus(200);
        $this->get('/game/preview/rebut')->assertStatus(200);
        $this->get('/game/preview/kata')->assertStatus(200);
        $this->get('/game/preview/estafet')->assertStatus(200);
        $this->get('/game/preview/kuis')->assertStatus(200);
    }

    /**
     * Test Quiz Bank page renders successfully.
     */
    public function test_quiz_bank_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/quiz');
        $response->assertStatus(200);
        $response->assertSee('Bank Soal Kuis');
    }

    /**
     * Test Quiz Editor page renders successfully.
     */
    public function test_quiz_create_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/quiz/create');
        $response->assertStatus(200);
        $response->assertSee('Editor & Generator Soal');
    }

    /**
     * Test Excel Template download endpoint.
     */
    public function test_quiz_excel_template_download(): void
    {
        $response = $this->actingAs($this->teacher)->get('/quiz/template/excel');
        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename="format-contoh-soal-kuis-smp.csv"');
    }

    /**
     * Test AI Generator API endpoint.
     */
    public function test_quiz_ai_generator_endpoint(): void
    {
        $response = $this->actingAs($this->teacher)->postJson('/quiz/ai-generate', [
            'subject' => 'IPA (Fisika) - Kelas 8 SMP',
            'topic' => 'Hukum Newton tentang Gerak',
            'notes' => 'Fokus Hukum Newton I dan II',
            'question_count' => 5,
            'difficulty' => 'Sedang',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonStructure([
            'success',
            'source',
            'questions' => [
                '*' => [
                    'nomor',
                    'pertanyaan',
                    'pilihan' => [
                        '*' => ['kode', 'teks', 'benar', 'penjelasan'],
                    ],
                ],
            ],
        ]);
    }

    /**
     * Test Reports page renders successfully.
     */
    public function test_reports_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/reports');
        $response->assertStatus(200);
        $response->assertSee('Laporan Nilai');
    }

    /**
     * Test Sessions history page renders successfully.
     */
    public function test_sessions_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/sessions');
        $response->assertStatus(200);
        $response->assertSee('Riwayat Sesi Kuis');
    }

    /**
     * Test Settings page renders successfully.
     */
    public function test_settings_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/settings');
        $response->assertStatus(200);
        $response->assertSee('Pengaturan & Preferensi');
    }

    /**
     * Test Projector Lobby page renders successfully.
     */
    public function test_session_lobby_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/session/682910/lobby');
        $response->assertStatus(200);
        $response->assertSee('Lobi Layar Proyektor');
    }

    /**
     * Test Student Game Arena page renders successfully.
     */
    public function test_student_game_play_page_renders_successfully(): void
    {
        $response = $this->get('/game/682910/play');
        $response->assertStatus(200);
        $response->assertSee('Arena Kuis');
    }

    /**
     * Test Unity Game Arena page renders successfully.
     */
    public function test_unity_game_arena_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/games/arena');
        $response->assertStatus(200);
        $response->assertSee('Arena Game Unity 3D');
        $response->assertSee('webgl-build.loader.js');

        $playResponse = $this->actingAs($this->teacher)->get('/games/play');
        $playResponse->assertStatus(200);
        $playResponse->assertSee('Arena Game Unity 3D');
    }

    /**
     * Test Quiz Store saves quiz and questions to database.
     */
    public function test_quiz_store_saves_quiz_and_questions_to_database(): void
    {
        $response = $this->actingAs($this->teacher)->postJson('/quiz', [
            'title' => 'Kuis Uji Coba Matematika',
            'subject' => 'Matematika - Kelas 7',
            'grade' => '7',
            'topic' => 'Aljabar Dasar',
            'difficulty' => 'Mudah',
            'questions' => [
                [
                    'nomor' => 1,
                    'pertanyaan' => 'Berapa nilai 2x + 3 jika x = 4?',
                    'durasi' => 20,
                    'kunci' => 'B',
                    'pilihan' => [
                        ['kode' => 'A', 'teks' => '9', 'benar' => false, 'penjelasan' => 'Kurang tepat.'],
                        ['kode' => 'B', 'teks' => '11', 'benar' => true, 'penjelasan' => 'Benar, 2(4) + 3 = 11.'],
                        ['kode' => 'C', 'teks' => '14', 'benar' => false, 'penjelasan' => 'Kurang tepat.'],
                        ['kode' => 'D', 'teks' => '15', 'benar' => false, 'penjelasan' => 'Kurang tepat.'],
                    ],
                ],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('quizzes', [
            'title' => 'Kuis Uji Coba Matematika',
        ]);
    }

    /**
     * Test Quiz Edit page renders with quiz data.
     */
    public function test_quiz_edit_page_renders_with_quiz_data(): void
    {
        $quiz = Quiz::first();
        $this->assertNotNull($quiz);

        $response = $this->actingAs($this->teacher)->get(route('quiz.edit', $quiz->id));
        $response->assertStatus(200);
        $response->assertSee($quiz->title);
    }

    /**
     * Test Quiz Update modifies quiz and questions in database.
     */
    public function test_quiz_update_modifies_quiz_and_questions_in_database(): void
    {
        $quiz = Quiz::first();
        $this->assertNotNull($quiz);

        $response = $this->actingAs($this->teacher)->putJson(route('quiz.update', $quiz->id), [
            'title' => 'Judul Kuis Diperbarui',
            'subject' => $quiz->subject,
            'grade' => '8',
            'topic' => 'Topik Diperbarui',
            'difficulty' => 'Sulit',
            'questions' => [
                [
                    'nomor' => 1,
                    'pertanyaan' => 'Pertanyaan Baru Hasil Edit?',
                    'durasi' => 30,
                    'kunci' => 'C',
                    'pilihan' => [
                        ['kode' => 'A', 'teks' => 'Salah 1', 'penjelasan' => 'Kurang tepat.'],
                        ['kode' => 'B', 'teks' => 'Salah 2', 'penjelasan' => 'Kurang tepat.'],
                        ['kode' => 'C', 'teks' => 'Benar 1', 'penjelasan' => 'Tepat sekali.'],
                        ['kode' => 'D', 'teks' => 'Salah 3', 'penjelasan' => 'Kurang tepat.'],
                    ],
                ],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'title' => 'Judul Kuis Diperbarui',
        ]);

        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'question' => 'Pertanyaan Baru Hasil Edit?',
        ]);
    }

    /**
     * Test Reports CSV export downloads correctly.
     */
    public function test_reports_csv_export(): void
    {
        $response = $this->actingAs($this->teacher)->get('/reports/export');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }

    /**
     * Test Logout route redirects cleanly to login page without error.
     */
    public function test_logout_redirects_cleanly(): void
    {
        $response = $this->actingAs($this->teacher)->post('/logout');
        $response->assertRedirect(route('login'));

        $getResponse = $this->actingAs($this->teacher)->get('/logout');
        $getResponse->assertRedirect(route('login'));
    }

    /**
     * Test Teacher can kick participant from lobby.
     */
    public function test_teacher_can_kick_participant_from_lobby(): void
    {
        $session = GameSession::where('room_code', '682910')->first();
        $this->assertNotNull($session);

        $participant = SessionParticipant::where('game_session_id', $session->id)->first();
        $this->assertNotNull($participant);

        $response = $this->actingAs($this->teacher)->postJson("/session/{$session->room_code}/kick-participant", [
            'participant_id' => $participant->id,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseMissing('session_participants', [
            'id' => $participant->id,
        ]);
    }

    /**
     * Test Student waiting room detects if kicked by teacher.
     */
    public function test_kicked_student_detected_in_check_status(): void
    {
        $session = GameSession::where('room_code', '682910')->first();

        // Simulate student session with non-existent participant ID (e.g. was kicked)
        $response = $this->withSession([
            'participant_id' => 999999,
            'room_code' => $session->room_code,
        ])->getJson("/game/{$session->room_code}/status");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_kicked' => true,
            'status' => 'kicked',
        ]);
    }

    /**
     * Test Waiting room renders gender selector and 52 PNG avatars (cowo & cewe).
     */
    public function test_waiting_room_renders_avatar_gender_options(): void
    {
        $session = GameSession::where('room_code', '682910')->first();
        $response = $this->get("/game/{$session->room_code}/waiting");

        $response->assertStatus(200);
        $response->assertSee('btnGenderCowo');
        $response->assertSee('btnGenderCewe');
        $response->assertSee('avatar_cowo_1.png');
        $response->assertSee('avatar_cewe_1.png');
        $response->assertDontSee('lightning.svg');
        $response->assertDontSee('bx-zap');
    }

    /**
     * Test Student can register with custom PNG avatar name.
     */
    public function test_student_can_register_with_avatar(): void
    {
        $session = GameSession::where('room_code', '682910')->first();

        $response = $this->postJson("/game/{$session->room_code}/register-player", [
            'student_name' => 'Fathan 7A',
            'avatar' => 'avatar_cowo_5',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'student_name' => 'Fathan 7A',
                'avatar' => 'avatar_cowo_5',
            ],
        ]);

        $this->assertDatabaseHas('session_participants', [
            'game_session_id' => $session->id,
            'student_name' => 'Fathan 7A',
            'avatar' => 'avatar_cowo_5',
        ]);
    }

    /**
     * Test Projector Lobby renders copy elements and participant avatar.
     */
    public function test_lobby_renders_copy_elements_and_participant_avatar(): void
    {
        $session = GameSession::where('room_code', '682910')->first();
        $response = $this->actingAs($this->teacher)->get("/session/{$session->room_code}/lobby");

        $response->assertStatus(200);
        $response->assertSee('btnCopyJoinLink');
        $response->assertSee('btnCopyPin');
        $response->assertSee('lobbyPinDisplay');
        $response->assertSee('avatars/');
    }

    /**
     * Test Among Us game preview renders successfully.
     */
    public function test_among_us_preview_renders_successfully(): void
    {
        $response = $this->get('/game/preview/among-us');

        $response->assertStatus(200);
        $response->assertSee('Among Us: Task to Quiz');
        $response->assertSee('gameCanvas');
        $response->assertSee('taskProgressBar');
        $response->assertSee('TOTAL TASKS COMPLETED');
        $response->assertSee('dpadContainer');
        $response->assertSee('btnUseTask');
    }

    /**
     * Test Games Index lists Among Us as individual game.
     */
    public function test_games_index_lists_among_us_card(): void
    {
        $response = $this->actingAs($this->teacher)->get('/games');

        $response->assertStatus(200);
        $response->assertSee('Among Us: Task to Quiz');
        $response->assertSee('data-key="among_us"', false);
    }

    /**
     * Test Among Us submit task endpoint updates progress and damages boss.
     */
    public function test_among_us_submit_task_updates_progress_and_boss_hp(): void
    {
        $session = GameSession::where('room_code', '682910')->first();
        $this->assertNotNull($session);

        $response = $this->postJson("/game/{$session->room_code}/submit-task", [
            'task_id' => 'task_1',
            'student_name' => 'Ahmad Test',
            'color' => 'cyan',
            'is_correct' => true,
            'points' => 100,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'completed_tasks' => 1,
        ]);
        $this->assertLessThanOrEqual(100, $response->json('boss_hp'));
    }

    /**
     * Test Among Us sync progress returns real-time game state.
     */
    public function test_among_us_sync_progress_returns_realtime_state(): void
    {
        $session = GameSession::where('room_code', '682910')->first();
        $this->assertNotNull($session);

        $response = $this->getJson("/game/{$session->room_code}/sync-progress");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'completed_tasks',
            'total_target_tasks',
            'progress_pct',
            'boss_hp',
            'sabotage',
            'emergency_meeting',
            'participants',
        ]);
    }

    /**
     * Test Among Us sabotage trigger and resolve flow.
     */
    public function test_among_us_sabotage_trigger_and_resolve(): void
    {
        $session = GameSession::where('room_code', '682910')->first();
        $this->assertNotNull($session);

        $triggerResp = $this->postJson("/game/{$session->room_code}/trigger-sabotage", [
            'type' => 'O2_DEPLETION',
            'duration' => 45,
        ]);
        $triggerResp->assertStatus(200);
        $triggerResp->assertJson(['success' => true]);

        $syncResp = $this->getJson("/game/{$session->room_code}/sync-progress");
        $this->assertTrue($syncResp->json('sabotage.active'));

        $resolveResp = $this->postJson("/game/{$session->room_code}/resolve-sabotage");
        $resolveResp->assertStatus(200);
        $resolveResp->assertJson(['success' => true]);

        $syncAfterResp = $this->getJson("/game/{$session->room_code}/sync-progress");
        $this->assertFalse($syncAfterResp->json('sabotage.active'));
    }

    /**
     * Test Among Us emergency meeting trigger.
     */
    public function test_among_us_emergency_meeting_trigger(): void
    {
        $session = GameSession::where('room_code', '682910')->first();
        $this->assertNotNull($session);

        $meetingResp = $this->postJson("/game/{$session->room_code}/emergency-meeting", [
            'caller' => 'Guru Penguji',
        ]);
        $meetingResp->assertStatus(200);
        $meetingResp->assertJson(['success' => true, 'called_by' => 'Guru Penguji']);

        $syncResp = $this->getJson("/game/{$session->room_code}/sync-progress");
        $this->assertTrue($syncResp->json('emergency_meeting.active'));
    }

    /**
     * Test exit button directs to games catalog for authenticated user and landing page for guests.
     */
    public function test_game_exit_button_redirects_correctly_based_on_authentication(): void
    {
        // 1. Guest (unauthenticated) sees link to landing page url('/') and "Keluar"
        $guestResp = $this->get('/game/preview/merge_harvest');
        $guestResp->assertStatus(200);
        $guestResp->assertSee(url('/'));
        $guestResp->assertSee('Keluar');

        // 2. Authenticated teacher/host sees link to route('games.index') and "Katalog Game"
        $authResp = $this->actingAs($this->teacher)->get('/game/preview/merge_harvest');
        $authResp->assertStatus(200);
        $authResp->assertSee(route('games.index'));
        $authResp->assertSee('Katalog Game');
    }

    /**
     * Test landing page displays active session resume banner when room_code is in session.
     */
    public function test_landing_page_displays_active_session_rejoin_banner(): void
    {
        $session = GameSession::where('room_code', '682910')->first();
        $this->assertNotNull($session);

        $response = $this->withSession([
            'room_code' => $session->room_code,
            'student_name' => 'Budi Siswa',
        ])->get('/');

        $response->assertStatus(200);
        $response->assertSee('Sesi Aktif');
        $response->assertSee('Lanjut Main');
        $response->assertSee($session->room_code);
    }

    /**
     * Test student rejoining active game session preserves participant score.
     */
    public function test_student_rejoining_active_game_session_preserves_score(): void
    {
        $session = GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Merge & Harvest IPA',
            'room_code' => '778899',
            'session_type' => 'game',
            'game_key' => 'merge_harvest',
            'status' => 'playing',
        ]);

        $participant = SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Ahmad Rabbani',
            'score' => 300,
            'status' => 'active',
        ]);

        $response = $this->withSession([
            'room_code' => $session->room_code,
            'participant_id' => $participant->id,
            'student_name' => $participant->student_name,
        ])->get("/game/{$session->room_code}/play");

        $response->assertStatus(200);
        $response->assertSee('Ahmad Rabbani');
        $response->assertSee('INITIAL_SCORE = 300', false);
        $response->assertSee('INITIAL_SOLVED = 3', false);
    }

    /**
     * Test Battle Tarik Tambang preview renders successfully.
     */
    public function test_tarik_tambang_preview_renders_successfully(): void
    {
        $response = $this->actingAs($this->teacher)->get('/game/preview/tarik_tambang');
        $response->assertStatus(200);
        $response->assertSee('Battle Kuis Tarik Tambang');
        $response->assertSee('TIM MERAH');
        $response->assertSee('TIM BIRU');
        $response->assertSee('Katalog Game');
    }

    /**
     * Test Battle Tarik Tambang play session renders successfully.
     */
    public function test_tarik_tambang_play_session_renders_successfully(): void
    {
        $session = GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Battle Kuis Tarik Tambang',
            'room_code' => '556677',
            'session_type' => 'game',
            'game_key' => 'tarik_tambang',
            'status' => 'playing',
        ]);

        $response = $this->withSession([
            'room_code' => $session->room_code,
            'student_name' => 'Siti Murid',
            'player_team' => 1,
        ])->get("/game/{$session->room_code}/play");

        $response->assertStatus(200);
        $response->assertSee('Battle Kuis Tarik Tambang');
        $response->assertSee('TIM MERAH');
        $response->assertSee('TIM BIRU');
    }
}
