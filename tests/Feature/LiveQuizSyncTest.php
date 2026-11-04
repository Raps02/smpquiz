<?php

namespace Tests\Feature;

use App\Http\Controllers\StudentGameController;
use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use App\Services\LiveQuizService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sinkronisasi real-time layar host & murid pada format Kuis Individu / Kuis Kelompok.
 */
class LiveQuizSyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'guru']);
    }

    private function makeSession(string $mode = 'individu', string $roomCode = '445566'): GameSession
    {
        $questions = [];
        for ($i = 0; $i < 3; $i++) {
            $questions[] = [
                'nomor' => $i + 1,
                'pertanyaan' => "Soal nomor {$i}",
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'Opsi A', 'benar' => $i === 0],
                    ['kode' => 'B', 'teks' => 'Opsi B', 'benar' => $i !== 0],
                    ['kode' => 'C', 'teks' => 'Opsi C', 'benar' => false],
                    ['kode' => 'D', 'teks' => 'Opsi D', 'benar' => false],
                ],
                'jawaban' => $i === 0 ? 0 : 1,
                'pembahasan' => "Pembahasan rahasia {$i}",
                'durasi' => 15,
            ];
        }

        return GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Sinkron',
            'room_code' => $roomCode,
            'session_type' => 'kuis',
            'mode' => $mode,
            'status' => 'playing',
            'questions_data' => $questions,
        ]);
    }

    private function control(GameSession $session, string $action, array $payload = []): array
    {
        $questions = app(StudentGameController::class)->resolveQuestions($session);

        return LiveQuizService::applyControl($session->fresh(), $action, $payload, $questions);
    }

    private function asStudent(SessionParticipant $p): static
    {
        return $this->withSession([
            'participant_id' => $p->id,
            'room_code' => $p->session->room_code ?? null,
            'student_name' => $p->student_name,
        ]);
    }

    public function test_host_control_persists_state_and_student_sees_same_question_and_deadline(): void
    {
        $session = $this->makeSession();
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Ani', 'score' => 0]);

        $hostResponse = $this->actingAs($this->teacher)
            ->postJson("/session/{$session->room_code}/quiz-control", [
                'action' => 'next_question',
                'payload' => ['questionIndex' => 1],
            ]);

        $hostResponse->assertOk()->assertJsonPath('state.index', 1)->assertJsonPath('state.phase', 'question');
        $hostDeadline = $hostResponse->json('state.deadline_ms');

        $this->app['auth']->forgetGuards();

        $studentResponse = $this->asStudent($student)->getJson("/game/{$session->room_code}/quiz-state");
        $studentResponse->assertOk()
            ->assertJsonPath('state.index', 1)
            ->assertJsonPath('state.phase', 'question')
            ->assertJsonPath('state.deadline_ms', $hostDeadline)
            ->assertJsonPath('state.duration', 15);

        // State murid tidak boleh membocorkan kunci / pembahasan / jawaban murid lain
        $raw = $studentResponse->getContent();
        $this->assertStringNotContainsString('Pembahasan rahasia', $raw);
        $this->assertArrayNotHasKey('participants', $studentResponse->json('state'));
    }

    public function test_quiz_state_requires_host_or_participant(): void
    {
        $session = $this->makeSession();

        $this->getJson("/game/{$session->room_code}/quiz-state")->assertStatus(403);
    }

    public function test_repeated_next_question_for_same_index_does_not_restart_timer(): void
    {
        $session = $this->makeSession();
        $first = $this->control($session, 'next_question', ['questionIndex' => 0]);
        $second = $this->control($session, 'next_question', ['questionIndex' => 0]);

        $this->assertSame($first['started_at_ms'], $second['started_at_ms']);
        $this->assertSame($first['version'], $second['version']);
    }

    public function test_submission_only_accepted_for_active_question_before_deadline(): void
    {
        $session = $this->makeSession();
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Budi', 'score' => 0]);

        $this->control($session, 'next_question', ['questionIndex' => 0]);

        // Soal yang belum aktif ditolak
        $this->asStudent($student)
            ->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_1', 'option_index' => 1])
            ->assertStatus(409)
            ->assertJson(['success' => false, 'rejected' => true]);

        // Soal aktif diterima & dinilai server
        $this->asStudent($student)
            ->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_0', 'option_index' => 0])
            ->assertOk()
            ->assertJson(['success' => true, 'is_correct' => true, 'points' => 100]);

        // Lanjut soal 1, lalu paksa deadline lewat
        $this->control($session, 'next_question', ['questionIndex' => 1]);
        $fresh = $session->fresh();
        $settings = $fresh->settings;
        $settings['live_quiz']['deadline_ms'] = LiveQuizService::nowMs() - 10000;
        $fresh->update(['settings' => $settings]);

        $this->asStudent($student)
            ->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_1', 'option_index' => 1])
            ->assertStatus(409);

        $this->assertSame(100, (int) $student->fresh()->score);

        // Fase efektif menjadi "locked" setelah deadline
        $this->asStudent($student)
            ->getJson("/game/{$session->room_code}/quiz-state")
            ->assertJsonPath('state.phase', 'locked');
    }

    public function test_correctness_hidden_until_reveal_and_review_given_at_finish(): void
    {
        $session = $this->makeSession();
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Citra', 'score' => 0]);

        $this->control($session, 'next_question', ['questionIndex' => 0]);
        $this->asStudent($student)->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_0', 'option_index' => 0])->assertOk();

        $this->asStudent($student)->getJson("/game/{$session->room_code}/quiz-state")
            ->assertJsonPath('state.me.answer.option_index', 0)
            ->assertJsonPath('state.me.answer.is_correct', null)
            ->assertJsonPath('state.answered_count', 1);

        $this->control($session, 'reveal_answer', ['questionIndex' => 0]);

        $this->asStudent($student)->getJson("/game/{$session->room_code}/quiz-state")
            ->assertJsonPath('state.phase', 'revealed')
            ->assertJsonPath('state.me.answer.is_correct', true);

        $this->control($session, 'quiz_finished');

        $finished = $this->asStudent($student)->getJson("/game/{$session->room_code}/quiz-state");
        $finished->assertJsonPath('state.phase', 'finished')
            ->assertJsonPath('state.review.0.isCorrect', true)
            ->assertJsonPath('state.review.0.correctKey', 'Opsi A')
            ->assertJsonPath('state.review.1.answered', false);
    }

    public function test_host_state_lists_real_participants_and_answers(): void
    {
        $session = $this->makeSession();
        $a = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Dodi', 'score' => 0]);
        SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Euis', 'score' => 0]);

        $this->control($session, 'next_question', ['questionIndex' => 0]);
        $this->asStudent($a)->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_0', 'option_index' => 0])->assertOk();

        $this->app['session']->flush();

        $response = $this->actingAs($this->teacher)->getJson("/game/{$session->room_code}/quiz-state");
        $response->assertOk()
            ->assertJsonPath('state.total_participants', 2)
            ->assertJsonPath('state.answered_count', 1)
            ->assertJsonCount(2, 'state.participants');

        $dodi = collect($response->json('state.participants'))->firstWhere('name', 'Dodi');
        $this->assertTrue($dodi['answered']);
        $this->assertTrue($dodi['is_correct']);
    }

    public function test_kelompok_only_server_chosen_responder_can_answer_and_turn_rotates(): void
    {
        $session = $this->makeSession('pvp_kelompok', '778899');
        $first = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Fajar', 'score' => 0, 'team' => 1]);
        $second = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Gita', 'score' => 0, 'team' => 1]);

        $this->control($session, 'next_question', ['questionIndex' => 0]);

        // Soal 0: perwakilan = anggota dengan ID terkecil
        $this->asStudent($second)->getJson("/game/{$session->room_code}/quiz-state")
            ->assertJsonPath('state.me.is_my_turn', false)
            ->assertJsonPath('state.me.responder.name', 'Fajar');

        $this->asStudent($second)
            ->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_0', 'option_index' => 0])
            ->assertStatus(409);

        $this->asStudent($first)
            ->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_0', 'option_index' => 0])
            ->assertOk()
            ->assertJson(['is_correct' => true]);

        // Rekan satu regu melihat jawaban perwakilan (terkunci), status tim di host ikut terisi
        $this->asStudent($second)->getJson("/game/{$session->room_code}/quiz-state")
            ->assertJsonPath('state.me.team_answer.by', 'Fajar')
            ->assertJsonPath('state.me.team_answer.option_index', 0)
            ->assertJsonPath('state.teams.1.answered', true)
            ->assertJsonPath('state.teams.1.members', 2);

        // Soal 1: giliran berpindah ke anggota berikutnya
        $this->control($session, 'next_question', ['questionIndex' => 1]);
        $this->asStudent($second)->getJson("/game/{$session->room_code}/quiz-state")
            ->assertJsonPath('state.me.is_my_turn', true);
    }

    public function test_submit_without_live_state_keeps_legacy_behaviour(): void
    {
        $session = $this->makeSession();
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Hana', 'score' => 0]);

        $this->asStudent($student)
            ->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_2', 'option_index' => 1])
            ->assertOk()
            ->assertJson(['success' => true, 'is_correct' => true]);
    }
}
