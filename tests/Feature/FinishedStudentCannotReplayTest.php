<?php

namespace Tests\Feature;

use App\Http\Controllers\StudentGameController;
use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Murid yang sudah selesai (menekan "Selesai" atau menjawab semua soal game)
 * tidak boleh masuk lagi dengan PIN yang sama dan mengulang dari awal.
 */
class FinishedStudentCannotReplayTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->create(['role' => 'guru']);
    }

    private function makeSession(string $type = 'game', string $code = '610001'): GameSession
    {
        return GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Uji Selesai',
            'room_code' => $code,
            'session_type' => $type,
            'game_key' => $type === 'game' ? 'block_blast' : null,
            'mode' => 'individu',
            'status' => 'playing',
            'is_locked' => true,
            'questions_data' => array_map(fn ($i) => [
                'nomor' => $i + 1,
                'pertanyaan' => "Soal $i",
                'pilihan' => [['kode' => 'A', 'teks' => 'Benar', 'benar' => true], ['kode' => 'B', 'teks' => 'Salah', 'benar' => false]],
                'jawaban' => 0,
            ], range(0, 1)),
        ]);
    }

    private function student(GameSession $session, string $name = 'Dina'): SessionParticipant
    {
        return SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => $name, 'score' => 0, 'team' => 0]);
    }

    private function browserOf(SessionParticipant $p, GameSession $session): array
    {
        return ['participant_id' => $p->id, 'room_code' => $session->room_code, 'student_name' => $p->student_name];
    }

    public function test_finish_button_marks_finished_and_blocks_rejoin_with_same_pin(): void
    {
        $session = $this->makeSession();
        $p = $this->student($session);

        $this->withSession($this->browserOf($p, $session))
            ->post(route('game.finish', $session->room_code))
            ->assertRedirect(route('landing'))
            ->assertSessionMissing('participant_id');

        $this->assertNotNull($p->fresh()->finished_at);

        // Masuk lagi dengan PIN yang sama dari browser yang sama: ditolak.
        $this->post(route('game.join'), ['pin' => $session->room_code])
            ->assertRedirect('/')
            ->assertSessionHasErrors(['pin' => StudentGameController::FINISHED_MESSAGE]);
    }

    public function test_finished_participant_cannot_open_waiting_or_play_or_resume_card(): void
    {
        $session = $this->makeSession();
        $p = $this->student($session);
        $p->forceFill(['finished_at' => now()])->save();
        $browser = $this->browserOf($p, $session);

        $this->withSession($browser)->get(route('game.play', $session->room_code))
            ->assertRedirect('/')->assertSessionHasErrors('pin');
        $this->withSession($browser)->get(route('game.waiting', $session->room_code))
            ->assertRedirect(route('landing'))->assertSessionHasErrors('pin');
        $this->withSession($browser)->get('/')
            ->assertOk()->assertDontSee('Lanjut Main');
        $this->withSession($browser)->postJson(route('game.register_player', $session->room_code), ['student_name' => 'Dina', 'avatar' => 'siswa_putra_1'])
            ->assertStatus(422)->assertJson(['message' => StudentGameController::FINISHED_MESSAGE]);
    }

    public function test_answering_all_game_questions_marks_finished_but_live_quiz_does_not(): void
    {
        $game = $this->makeSession('game', '610002');
        $p = $this->student($game);
        $browser = $this->browserOf($p, $game);

        $this->withSession($browser)->postJson("/game/{$game->room_code}/submit-task", ['task_id' => 'q_0', 'option_index' => 0])->assertOk();
        $this->assertNull($p->fresh()->finished_at);
        $this->withSession($browser)->postJson("/game/{$game->room_code}/submit-task", ['task_id' => 'q_1', 'option_index' => 1])->assertOk();
        $this->assertNotNull($p->fresh()->finished_at);

        $quiz = $this->makeSession('kuis', '610003');
        $q = $this->student($quiz, 'Eko');
        $qBrowser = $this->browserOf($q, $quiz);
        foreach ([0, 1] as $i) {
            $this->withSession($qBrowser)->postJson("/game/{$quiz->room_code}/submit-task", ['task_id' => "q_$i", 'option_index' => 0]);
        }
        $this->assertNull($q->fresh()->finished_at);
    }

    public function test_unfinished_student_can_still_reconnect_and_teacher_is_unaffected(): void
    {
        $session = $this->makeSession();
        $p = $this->student($session);

        $this->withSession($this->browserOf($p, $session))->get(route('game.play', $session->room_code))->assertOk();

        $p->forceFill(['finished_at' => now()])->save();
        $this->actingAs($this->teacher)->get(route('game.play', $session->room_code))->assertOk();
    }
}
