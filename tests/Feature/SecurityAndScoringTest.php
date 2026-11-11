<?php

namespace Tests\Feature;

use App\Events\QuizControlEvent;
use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SecurityAndScoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher1;

    protected User $teacher2;

    protected Subject $subject;

    protected GameSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = Subject::create([
            'name' => 'Informatika SMP',
            'code' => 'INF',
        ]);

        $this->teacher1 = User::factory()->create([
            'role' => 'guru',
            'name' => 'Guru Satu',
            'email' => 'guru1@sekolah.sch.id',
        ]);
        $this->teacher1->subjects()->attach($this->subject->id, ['status' => 'approved']);

        $this->teacher2 = User::factory()->create([
            'role' => 'guru',
            'name' => 'Guru Dua',
            'email' => 'guru2@sekolah.sch.id',
        ]);
        $this->teacher2->subjects()->attach($this->subject->id, ['status' => 'approved']);

        $this->session = GameSession::create([
            'user_id' => $this->teacher1->id,
            'quiz_title' => 'Kuis Algoritma',
            'room_code' => '889900',
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'waiting',
            'questions_data' => [
                [
                    'nomor' => 1,
                    'pertanyaan' => 'Apa hasil 2 + 2?',
                    'pilihan' => [
                        ['kode' => 'A', 'teks' => '3', 'benar' => false],
                        ['kode' => 'B', 'teks' => '4', 'benar' => true],
                        ['kode' => 'C', 'teks' => '5', 'benar' => false],
                        ['kode' => 'D', 'teks' => '6', 'benar' => false],
                    ],
                    'jawaban' => 1,
                    'pembahasan' => '2 + 2 = 4',
                ],
                [
                    'nomor' => 2,
                    'pertanyaan' => 'Ibukota Indonesia sekarang adalah...',
                    'pilihan' => [
                        ['kode' => 'A', 'teks' => 'Jakarta', 'benar' => false],
                        ['kode' => 'B', 'teks' => 'IKN', 'benar' => true],
                        ['kode' => 'C', 'teks' => 'Surabaya', 'benar' => false],
                        ['kode' => 'D', 'teks' => 'Bandung', 'benar' => false],
                    ],
                    'jawaban' => 1,
                    'pembahasan' => 'Ibukota Nusantara (IKN)',
                ],
            ],
        ]);
    }

    public function test_server_side_scoring_and_cannot_spoof_is_correct(): void
    {
        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Siswa Cerdas',
            'avatar' => 'siswa_putra_1',
            'score' => 0,
        ]);

        // Siswa menjawab benar: opsi 1 (B) pada soal 0
        $responseCorrect = $this->withSession([
            'participant_id' => $participant->id,
            'room_code' => $this->session->room_code,
            'student_name' => $participant->student_name,
        ])->postJson("/game/{$this->session->room_code}/submit-task", [
            'task_id' => 'q_0',
            'option_index' => 1,
        ]);

        $responseCorrect->assertStatus(200);
        $responseCorrect->assertJson([
            'success' => true,
            'is_correct' => true,
            'points' => 100,
        ]);

        $participant->refresh();
        $this->assertEquals(100, $participant->score);

        // Siswa mencoba mencurangi jawaban dengan spoofing is_correct: true padahal option_index salah (opsi 0 = salah)
        $responseSpoof = $this->withSession([
            'participant_id' => $participant->id,
            'room_code' => $this->session->room_code,
            'student_name' => $participant->student_name,
        ])->postJson("/game/{$this->session->room_code}/submit-task", [
            'task_id' => 'q_1',
            'option_index' => 0,
            'is_correct' => true,
        ]);

        $responseSpoof->assertStatus(200);
        $responseSpoof->assertJson([
            'success' => true,
            'is_correct' => false,
            'points' => 0,
        ]);

        $participant->refresh();
        $this->assertEquals(100, $participant->score);
    }

    public function test_anti_double_submit_prevents_answering_same_task_twice(): void
    {
        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Siswa Rajin',
            'avatar' => 'siswa_putra_1',
            'score' => 0,
        ]);

        // Submit pertama kali
        $res1 = $this->withSession([
            'participant_id' => $participant->id,
            'room_code' => $this->session->room_code,
            'student_name' => $participant->student_name,
        ])->postJson("/game/{$this->session->room_code}/submit-task", [
            'task_id' => 'q_0',
            'option_index' => 1,
        ]);

        $res1->assertStatus(200);
        $res1->assertJson(['is_correct' => true, 'points' => 100]);

        // Submit kedua kali untuk soal yang sama
        $res2 = $this->withSession([
            'participant_id' => $participant->id,
            'room_code' => $this->session->room_code,
            'student_name' => $participant->student_name,
        ])->postJson("/game/{$this->session->room_code}/submit-task", [
            'task_id' => 'q_0',
            'option_index' => 1,
        ]);

        $res2->assertStatus(200);
        $res2->assertJson([
            'success' => true,
            'already_submitted' => true,
            'damage_dealt' => 0,
        ]);

        $participant->refresh();
        $this->assertEquals(100, $participant->score);
    }

    public function test_answer_keys_are_hidden_from_student_view(): void
    {
        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Siswa Teliti',
            'avatar' => 'siswa_putri_1',
            'score' => 0,
        ]);

        // Siswa mengakses arena bermain
        $responseStudent = $this->withSession([
            'participant_id' => $participant->id,
            'room_code' => $this->session->room_code,
            'student_name' => $participant->student_name,
        ])->get("/game/{$this->session->room_code}/play");

        $responseStudent->assertStatus(200);
        $content = $responseStudent->getContent();

        // Kunci jawaban dan pembahasan tidak boleh bocor pada script siswa
        $this->assertStringNotContainsString('"kunci"', $content);
        $this->assertStringNotContainsString('Ibukota Nusantara (IKN)', $content);
        $this->assertStringNotContainsString('2 + 2 = 4', $content);

        // Sebaliknya, guru (pemilik) yang mengakses play melihat data lengkap
        $responseHost = $this->actingAs($this->teacher1)
            ->get("/game/{$this->session->room_code}/play");

        $responseHost->assertStatus(200);
        $hostContent = $responseHost->getContent();
        $this->assertStringContainsString('2 + 2 = 4', $hostContent);
    }

    public function test_host_quiz_control_authorization_and_broadcasting(): void
    {
        Event::fake([QuizControlEvent::class]);

        // 1. Host yang sah mengirim perintah kontrol
        $responseHost = $this->actingAs($this->teacher1)
            ->postJson("/session/{$this->session->room_code}/quiz-control", [
                'action' => 'next_question',
                'payload' => ['question_index' => 1],
            ]);

        $responseHost->assertStatus(200);
        $responseHost->assertJson(['success' => true]);

        Event::assertDispatched(QuizControlEvent::class, function ($event) {
            return $event->roomCode === $this->session->room_code
                && $event->action === 'next_question'
                && ($event->payload['question_index'] ?? null) === 1;
        });

        // 2. Guru lain tidak berhak mengontrol sesi ini
        $responseOtherTeacher = $this->actingAs($this->teacher2)
            ->postJson("/session/{$this->session->room_code}/quiz-control", [
                'action' => 'next_question',
                'question_index' => 1,
            ]);

        $responseOtherTeacher->assertStatus(403);

        // 3. Siswa tanpa login ditolak
        $responseGuest = $this->postJson("/session/{$this->session->room_code}/quiz-control", [
            'action' => 'quiz_finished',
        ]);

        $responseGuest->assertStatus(403);
    }

    public function test_student_cannot_impersonate_by_spoofing_participant_id_header(): void
    {
        $victim = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Korban',
            'score' => 50,
        ]);

        $attacker = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Penyerang',
            'score' => 0,
        ]);

        // Penyerang mengirim header palsu X-Participant-ID milik korban
        $response = $this->withSession([
            'participant_id' => $attacker->id,
            'room_code' => $this->session->room_code,
            'student_name' => $attacker->student_name,
        ])->withHeaders([
            'X-Participant-ID' => (string) $victim->id,
        ])->postJson("/game/{$this->session->room_code}/submit-task", [
            'task_id' => 'q_0',
            'option_index' => 1,
        ]);

        $response->assertStatus(200);

        // Skor penyerang yang bertambah, korban tetap 50
        $victim->refresh();
        $attacker->refresh();
        $this->assertEquals(50, $victim->score);
        $this->assertEquals(100, $attacker->score);
    }

    public function test_room_name_impersonation_protection(): void
    {
        // Siswa 1 mendaftar dengan nama 'Ahmad Dani'
        $res1 = $this->postJson(route('game.register_player', $this->session->room_code), [
            'student_name' => 'Ahmad Dani',
            'avatar' => 'siswa_putra_1',
        ]);
        $res1->assertStatus(200);
        $res1->assertJson(['success' => true]);

        // Browser lain mencoba mendaftar dengan nama yang sama di ruangan yang sama
        $this->flushSession();
        $res2 = $this->postJson(route('game.register_player', $this->session->room_code), [
            'student_name' => 'Ahmad Dani',
            'avatar' => 'siswa_putra_2',
        ]);

        $res2->assertStatus(422);
        $res2->assertJson([
            'success' => false,
        ]);
        // Pemilik nama masih online (baru mendaftar) sehingga browser lain tidak bisa mengambil alih.
        $this->assertStringContainsString('sedang aktif di perangkat lain', $res2->json('message'));
    }

    public function test_session_lobby_ownership_protection(): void
    {
        // Guru 2 mencoba mengakses lobi sesi Guru 1
        $response = $this->actingAs($this->teacher2)
            ->get("/session/{$this->session->room_code}/lobby");
        $response->assertStatus(403);

        // Guru 2 mencoba mengambil daftar peserta sesi Guru 1
        $responseParticipants = $this->actingAs($this->teacher2)
            ->getJson("/session/{$this->session->room_code}/participants");
        $responseParticipants->assertStatus(403);
    }

    public function test_report_export_data_isolation(): void
    {
        $session2 = GameSession::create([
            'user_id' => $this->teacher2->id,
            'quiz_title' => 'Kuis Guru Dua',
            'room_code' => '778899',
            'session_type' => 'kuis',
            'status' => 'finished',
        ]);

        SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Siswa Guru Satu',
            'score' => 100,
        ]);

        SessionParticipant::create([
            'game_session_id' => $session2->id,
            'student_name' => 'Siswa Rahasia Guru Dua',
            'score' => 90,
        ]);

        // Guru 1 mengekspor seluruh laporan tanpa filter session_id
        $response = $this->actingAs($this->teacher1)->get(route('reports.export'));
        $response->assertStatus(200);

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Siswa Guru Satu', $csv);
        $this->assertStringNotContainsString('Siswa Rahasia Guru Dua', $csv);
    }

    public function test_kkm_scaling_logic(): void
    {
        // Kuis dengan total 5 soal (skor maksimal 500)
        $session5Soal = GameSession::create([
            'user_id' => $this->teacher1->id,
            'quiz_title' => 'Kuis 5 Soal',
            'room_code' => '554433',
            'session_type' => 'kuis',
            'status' => 'finished',
            'questions_data' => array_fill(0, 5, [
                'nomor' => 1,
                'pertanyaan' => 'Soal',
                'pilihan' => [],
                'jawaban' => 0,
            ]),
        ]);

        // Siswa A hanya benar 1 soal (skor 100 dari 500 = 20%) -> BELUM TUNTAS
        $p1 = SessionParticipant::create([
            'game_session_id' => $session5Soal->id,
            'student_name' => 'Siswa Skor Rendah',
            'score' => 100,
        ]);

        // Siswa B benar 4 soal (skor 400 dari 500 = 80%) -> TUNTAS (KKM 75)
        $p2 = SessionParticipant::create([
            'game_session_id' => $session5Soal->id,
            'student_name' => 'Siswa Skor Tinggi',
            'score' => 400,
        ]);

        $response = $this->actingAs($this->teacher1)->get(route('reports.index', ['session_id' => $session5Soal->id]));
        $response->assertStatus(200);

        // Tanpa catatan jawaban per soal, jumlah benar diambil dari poin (100 per soal benar).
        $p1View = $response->viewData('gradeRows')->firstWhere('id', $p1->id);
        $p2View = $response->viewData('gradeRows')->firstWhere('id', $p2->id);

        $this->assertEquals(20, $p1View['grade']);
        $this->assertEquals(80, $p2View['grade']);
        $this->assertEquals(1, $response->viewData('passedCount'));
        $this->assertEquals(1, $response->viewData('remedialCount'));
        $this->assertEquals(50, $response->viewData('passRate'));
    }

    public function test_cannot_cancel_approved_subject_request(): void
    {
        // Mapel sudah approved untuk teacher1
        $responseApproved = $this->actingAs($this->teacher1)
            ->delete(route('settings.subject.cancel', $this->subject->id));

        $responseApproved->assertRedirect(route('settings.index'));
        $responseApproved->assertSessionHas('error', 'Hanya pengajuan mata pelajaran dengan status pending yang dapat dibatalkan.');
        $this->assertDatabaseHas('subject_user', [
            'user_id' => $this->teacher1->id,
            'subject_id' => $this->subject->id,
            'status' => 'approved',
        ]);

        // Mapel berstatus pending dapat dibatalkan
        $pendingSubject = Subject::create([
            'name' => 'Bahasa Sunda',
            'code' => 'SUN',
        ]);
        $this->teacher1->subjects()->attach($pendingSubject->id, ['status' => 'pending']);

        $responsePending = $this->actingAs($this->teacher1)
            ->delete(route('settings.subject.cancel', $pendingSubject->id));

        $responsePending->assertRedirect(route('settings.index'));
        $responsePending->assertSessionHas('success');
        $this->assertDatabaseMissing('subject_user', [
            'user_id' => $this->teacher1->id,
            'subject_id' => $pendingSubject->id,
        ]);
    }

    public function test_logout_invalidates_session_clears_remember_token_and_prevents_cached_back_navigation(): void
    {
        $this->teacher1->setRememberToken('initial_remember_token_12345');
        $this->teacher1->save();

        // 1. Guru mengakses dashboard & lobi sesi: pastikan header anti-cache terkirim
        $dashResponse = $this->actingAs($this->teacher1)->get(route('dashboard'));
        $dashResponse->assertStatus(200);
        $this->assertStringContainsString('no-store', (string) $dashResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', (string) $dashResponse->headers->get('Cache-Control'));

        // 2. Guru melakukan logout
        $logoutResponse = $this->actingAs($this->teacher1)->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();

        // Pastikan remember_token lama di database sudah dihapus/dirotasi
        $this->teacher1->refresh();
        $this->assertEmpty($this->teacher1->remember_token);
        $this->assertNotSame('initial_remember_token_12345', $this->teacher1->getRememberToken());

        // 3. Simulasikan klik tombol Back / akses kembali rute terproteksi setelah logout
        $backDash = $this->get(route('dashboard'));
        $backDash->assertRedirect(route('login'));

        $backLobby = $this->get(route('session.lobby', ['room_code' => $this->session->room_code]));
        $backLobby->assertRedirect(route('login'));
    }

    public function test_student_leave_session_clears_participant_and_blocks_back_button_auto_rejoin(): void
    {
        $this->session->update(['status' => 'playing']);

        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Rina Permata',
            'avatar' => 'avatar_cewe_1',
            'score' => 100,
        ]);

        // Siswa keluar dari sesi permainan
        $leaveResponse = $this->withSession([
            'participant_id' => $participant->id,
            'room_code' => $this->session->room_code,
            'student_name' => $participant->student_name,
        ])->get(route('game.leave', ['room_code' => $this->session->room_code]));

        $leaveResponse->assertRedirect(route('landing'));
        $leaveResponse->assertSessionMissing('participant_id');
        $leaveResponse->assertSessionMissing('room_code');
        $leaveResponse->assertSessionHas('left_room_code', $this->session->room_code);

        // Jika siswa menekan tombol Back di browser ke /game/{room_code}/play, tidak boleh otomatis login ulang
        $backPlayResponse = $this->withSession([
            'left_room_code' => $this->session->room_code,
        ])->get(route('game.play', ['room_code' => $this->session->room_code]));

        $backPlayResponse->assertRedirect(route('landing'));
        $this->assertEquals(1, SessionParticipant::where('game_session_id', $this->session->id)->count());
    }

    public function test_locked_session_allows_registered_participants_to_play_while_blocking_strangers(): void
    {
        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Dedi Kurniawan',
            'avatar' => 'avatar_cowo_1',
            'score' => 0,
        ]);

        $this->session->update([
            'status' => 'playing',
            'is_locked' => true,
        ]);

        // Peserta yang sudah terdaftar di lobi tetap bisa masuk ke halaman bermain saat ruangan dikunci
        $registeredPlay = $this->withSession([
            'participant_id' => $participant->id,
            'room_code' => $this->session->room_code,
        ])->get(route('game.play', ['room_code' => $this->session->room_code]));
        $registeredPlay->assertStatus(200);

        // Pengunjung yang belum terdaftar di browser ini diarahkan ke form nama (masuk kembali)...
        $this->flushSession();
        $strangerPlay = $this->get(route('game.play', ['room_code' => $this->session->room_code]));
        $strangerPlay->assertRedirect(route('game.waiting', ['room_code' => $this->session->room_code]));

        // ...tetapi nama baru tetap ditolak karena ruangan terkunci (terlambat bergabung).
        $this->postJson(route('game.register_player', $this->session->room_code), [
            'student_name' => 'Murid Telat',
            'avatar' => 'avatar_cowo_1',
        ])->assertStatus(422)->assertJson(['success' => false]);
        $this->assertSame(1, SessionParticipant::where('game_session_id', $this->session->id)->count());
    }

    public function test_save_kelompok_hasil_requires_membership_and_caps_score_tampering(): void
    {
        $studentA = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Siswa A',
            'score' => 0,
            'team' => 1,
        ]);

        $studentB = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Siswa B',
            'score' => 0,
            'team' => 2,
        ]);

        // 1. Pihak luar tanpa sesi ditolak (403)
        $unauthRes = $this->postJson(route('game.kelompok.hasil'), [
            'room' => $this->session->room_code,
            'students' => [
                ['id' => $studentA->id, 'name' => 'Siswa A', 'ok' => 99999],
            ],
        ]);
        $unauthRes->assertStatus(403);
        $this->assertEquals(0, $studentA->fresh()->score);

        // 2. Siswa tidak boleh menulis skor sama sekali lewat endpoint hasil kelompok (bahkan untuk dirinya
        //    sendiri): skor sah berasal dari submit-task (dinilai server) atau dari engine host.
        //    Sebelumnya siswa bisa mengklaim 'ok' maksimal (2 soal = 200 poin) tanpa menjawab apa pun.
        $studentRes = $this->withSession([
            'participant_id' => $studentA->id,
            'room_code' => $this->session->room_code,
        ])->postJson(route('game.kelompok.hasil'), [
            'room' => $this->session->room_code,
            'students' => [
                ['id' => $studentA->id, 'name' => 'Siswa A', 'ok' => 99999],
                ['id' => $studentB->id, 'name' => 'Siswa B', 'ok' => 99999],
            ],
        ]);
        $studentRes->assertStatus(200);
        $this->assertEquals(0, $studentA->fresh()->score);
        $this->assertEquals(0, $studentB->fresh()->score);
    }

    public function test_submit_task_rejects_unknown_non_question_task_id_from_farming_points(): void
    {
        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Siswa Jujur',
            'score' => 0,
        ]);

        $response = $this->withSession([
            'participant_id' => $participant->id,
            'room_code' => $this->session->room_code,
        ])->postJson("/game/{$this->session->room_code}/submit-task", [
            'task_id' => 'arbitrary_fake_task_999',
            'is_correct' => true,
            'points' => 100,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['points' => 0, 'is_correct' => false]);
        $this->assertEquals(0, $participant->fresh()->score);
    }

    public function test_register_player_sanitizes_xss_and_formula_injection_in_student_name(): void
    {
        $response = $this->postJson(route('game.register_player', $this->session->room_code), [
            'student_name' => '=+<script>Budi</script>',
            'avatar' => 'siswa_putra_1',
        ]);

        $response->assertStatus(200);
        $participant = SessionParticipant::where('game_session_id', $this->session->id)->first();
        $this->assertNotNull($participant);
        $this->assertEquals('Budi', $participant->student_name);
    }

    public function test_report_export_prevents_csv_formula_injection(): void
    {
        SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => '=CMD|\' /C calc\'!A0',
            'score' => 100,
        ]);

        $response = $this->actingAs($this->teacher1)->get(route('reports.export', [
            'session_id' => $this->session->id,
        ]));

        $response->assertStatus(200);
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=CMD|' /C calc'!A0", $csv);
    }

    public function test_after_logout_back_button_cannot_access_games_demo_games_or_session_rooms(): void
    {
        $logoutResponse = $this->actingAs($this->teacher1)->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();

        // Kembali ke /games harus diarahkan ke /masuk
        $this->get(route('games.index'))->assertRedirect(route('login'));

        // Kembali ke demo games (/game/preview/...) setelah logout harus diarahkan ke /masuk
        $this->get(route('game.preview', ['game' => 'ular_tangga']))->assertRedirect(route('login'));

        // Kembali ke lobi sesi (/session/{room_code}/lobby) harus diarahkan ke /masuk
        $this->get(route('session.lobby', ['room_code' => $this->session->room_code]))->assertRedirect(route('login'));

        // Kembali ke ruang main (/game/{room_code}/play) atau waiting (/game/{room_code}/waiting) harus diarahkan ke /masuk
        $this->get(route('game.play', ['room_code' => $this->session->room_code]))->assertRedirect(route('login'));
        $this->get(route('game.waiting', ['room_code' => $this->session->room_code]))->assertRedirect(route('login'));
    }

    public function test_after_leaving_or_closing_session_and_demo_game_back_button_redirects_to_dashboard(): void
    {
        // 1. Guru keluar dari demo game (DEMO99) lalu menekan Back ke /game/preview/ular_tangga
        $leaveDemo = $this->actingAs($this->teacher1)->get(route('game.leave', ['room_code' => 'DEMO99']));
        $leaveDemo->assertRedirect(route('dashboard'));

        $this->actingAs($this->teacher1)
            ->get(route('game.preview', ['game' => 'ular_tangga']))
            ->assertRedirect(route('dashboard'));

        // 2. Guru keluar dari lobi sesi via game.leave lalu menekan Back ke /session/{room_code}/lobby atau /game/{room_code}/play
        $leaveRoom = $this->actingAs($this->teacher1)->get(route('game.leave', ['room_code' => $this->session->room_code]));
        $leaveRoom->assertRedirect(route('dashboard'));

        $this->actingAs($this->teacher1)
            ->get(route('session.lobby', ['room_code' => $this->session->room_code]))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($this->teacher1)
            ->get(route('game.play', ['room_code' => $this->session->room_code]))
            ->assertRedirect(route('dashboard'));

        // 3. Guru menutup sesi via session.close lalu menekan Back ke /session/{room_code}/lobby
        $closeResp = $this->actingAs($this->teacher1)->post(route('session.close', ['room_code' => $this->session->room_code]));
        $closeResp->assertRedirect(route('dashboard'));

        $this->actingAs($this->teacher1)
            ->get(route('session.lobby', ['room_code' => $this->session->room_code]))
            ->assertRedirect(route('dashboard'));
    }

    public function test_one_time_navigation_token_blocks_replayed_back_button_requests(): void
    {
        // Kunjungan pertama dengan token _t berhasil (200 OK)
        $this->actingAs($this->teacher1)
            ->get(route('games.index', ['_t' => 'tok_games_1']))
            ->assertStatus(200);

        // Kunjungan kedua (replay dari Back button dengan token _t yang sama) langsung diarahkan ke dashboard
        $this->actingAs($this->teacher1)
            ->get(route('games.index', ['_t' => 'tok_games_1']))
            ->assertRedirect(route('dashboard'));

        // Sama untuk demo games
        $this->actingAs($this->teacher1)
            ->get(route('game.preview', ['game' => 'ular_tangga', '_t' => 'tok_demo_1']))
            ->assertStatus(200);

        $this->actingAs($this->teacher1)
            ->get(route('game.preview', ['game' => 'ular_tangga', '_t' => 'tok_demo_1']))
            ->assertRedirect(route('dashboard'));

        // Sama untuk session lobby
        $this->actingAs($this->teacher1)
            ->get(route('session.lobby', ['room_code' => $this->session->room_code, '_t' => 'tok_lobby_1']))
            ->assertStatus(200);

        $this->actingAs($this->teacher1)
            ->get(route('session.lobby', ['room_code' => $this->session->room_code, '_t' => 'tok_lobby_1']))
            ->assertRedirect(route('dashboard'));
    }
}
