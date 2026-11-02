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
        $this->assertStringContainsString('sudah digunakan', $res2->json('message'));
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

        $p1View = $response->viewData('participants')->firstWhere('id', $p1->id);
        $p2View = $response->viewData('participants')->firstWhere('id', $p2->id);

        $this->assertEquals(20, $p1View->normalized_score);
        $this->assertEquals(80, $p2View->normalized_score);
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
}
