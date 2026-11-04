<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Backend khusus Balapan Matematika (urutan soal, aba-aba GO, waktu finis) dan Benteng Kuis (status tim).
 */
class RaceAndBentengStateTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->create(['role' => 'guru']);
    }

    private function questions(): array
    {
        return array_map(fn ($i) => [
            'nomor' => $i + 1,
            'pertanyaan' => "Berapa {$i} + 1?",
            'pilihan' => [
                ['kode' => 'A', 'teks' => (string) ($i + 1), 'benar' => true],
                ['kode' => 'B', 'teks' => (string) ($i + 2), 'benar' => false],
            ],
            'jawaban' => 0,
        ], range(0, 2));
    }

    private function makeSession(string $gameKey, array $settings = []): GameSession
    {
        return GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Uji '.$gameKey,
            'room_code' => (string) random_int(100000, 999999),
            'session_type' => 'game',
            'game_key' => $gameKey,
            'mode' => $gameKey === 'benteng_kuis' ? 'pvp_kelompok' : 'individu',
            'status' => 'playing',
            'settings' => $settings,
            'questions_data' => $this->questions(),
        ]);
    }

    private function student(GameSession $session, string $name, int $team = 1): SessionParticipant
    {
        return SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => $name,
            'avatar' => 'siswa_putra_1',
            'score' => 0,
            'team' => $team,
        ]);
    }

    private function asStudent(SessionParticipant $p)
    {
        return $this->withSession([
            'participant_id' => $p->id,
            'room_code' => GameSession::find($p->game_session_id)->room_code,
            'student_name' => $p->student_name,
        ]);
    }

    private function answer(SessionParticipant $p, int $idx, int $option = 0)
    {
        $code = GameSession::find($p->game_session_id)->room_code;

        return $this->asStudent($p)->postJson("/game/{$code}/submit-task", ['task_id' => "q_{$idx}", 'option_index' => $option]);
    }

    public function test_race_rejects_answers_before_go_signal(): void
    {
        $session = $this->makeSession('balapan_matematika', ['started_at_ms' => now()->getTimestampMs()]);
        $p = $this->student($session, 'Ani');

        $this->answer($p, 0)->assertStatus(409);
        $this->assertSame(0, (int) $p->fresh()->score);
    }

    public function test_race_requires_questions_in_order_and_records_finish(): void
    {
        $session = $this->makeSession('balapan_matematika', ['started_at_ms' => now()->getTimestampMs() - 60000]);
        $p = $this->student($session, 'Budi');

        // Melompat ke soal 2 sebelum menjawab soal 0 ditolak.
        $this->answer($p, 2)->assertStatus(409)->assertJson(['next_index' => 0]);

        $this->answer($p, 0)->assertOk()->assertJson(['is_correct' => true]);
        $this->answer($p, 1, 1)->assertOk()->assertJson(['is_correct' => false]);
        $this->assertNull($p->fresh()->race_finish_ms);

        $last = $this->answer($p, 2)->assertOk();
        $this->assertNotNull($last->json('finish_ms'));
        $this->assertNotNull($p->fresh()->race_finish_ms);

        $state = $this->asStudent($p)->getJson("/game/{$session->room_code}/race-state")->assertOk();
        $this->assertSame(3, $state->json('total'));
        $this->assertSame($p->id, $state->json('me'));
        $me = collect($state->json('players'))->firstWhere('id', $p->id);
        $this->assertSame(2, $me['correct']);
        $this->assertTrue($me['finished']);
        $this->assertTrue($state->json('allFinished'));
        $this->assertCount(3, $state->json('myAnswers'));
    }

    public function test_race_state_hides_answer_key_for_unanswered_questions(): void
    {
        $session = $this->makeSession('balapan_matematika', ['started_at_ms' => now()->getTimestampMs() - 60000]);
        $p = $this->student($session, 'Citra');
        $this->answer($p, 0)->assertOk();

        $state = $this->asStudent($p)->getJson("/game/{$session->room_code}/race-state")->assertOk();
        $this->assertSame([0], collect($state->json('myAnswers'))->pluck('question_index')->all());
    }

    public function test_race_play_page_does_not_leak_answer_key(): void
    {
        $session = $this->makeSession('balapan_matematika');
        $p = $this->student($session, 'Dodi');

        $this->asStudent($p)->get("/game/{$session->room_code}/play")
            ->assertOk()
            ->assertSee('MR_CONFIG', false)
            ->assertDontSee('"benar"', false)
            ->assertDontSee('"jawaban"', false);
    }

    public function test_state_endpoints_reject_outsiders_and_wrong_games(): void
    {
        $race = $this->makeSession('balapan_matematika');
        $benteng = $this->makeSession('benteng_kuis');

        $this->getJson("/game/{$race->room_code}/race-state")->assertStatus(403);
        $this->getJson("/game/{$benteng->room_code}/benteng-state")->assertStatus(403);
        $this->getJson("/game/{$race->room_code}/benteng-state")->assertStatus(404);
        $this->getJson("/game/{$benteng->room_code}/race-state")->assertStatus(404);

        $other = User::factory()->create(['role' => 'guru']);
        $this->actingAs($other)->getJson("/game/{$race->room_code}/race-state")->assertStatus(403);

        $this->actingAs($this->teacher)->getJson("/game/{$race->room_code}/race-state")->assertOk();
        $this->actingAs($this->teacher)->getJson("/game/{$benteng->room_code}/benteng-state")->assertOk();
    }

    public function test_benteng_state_counts_team_damage(): void
    {
        $session = $this->makeSession('benteng_kuis');
        $red = $this->student($session, 'Merah', 1);
        $blue = $this->student($session, 'Biru', 2);

        $this->answer($red, 0)->assertOk();
        $this->answer($red, 1)->assertOk();
        $this->answer($blue, 0, 1)->assertOk();

        $state = $this->asStudent($red)->getJson("/game/{$session->room_code}/benteng-state")->assertOk();
        $teams = $state->json('teams');
        $this->assertSame(2, $teams['red']['correct']);
        $this->assertSame(0, $teams['blue']['correct']);
        $this->assertEquals(round(2 / 3 * 100, 1), $teams['red']['damage']);
        $this->assertEquals(100, $teams['red']['hp']);
        $this->assertEquals(round(100 - 2 / 3 * 100, 1), $teams['blue']['hp']);
        $this->assertCount(2, $state->json('recent'));
    }

    public function test_session_start_records_start_time(): void
    {
        $session = $this->makeSession('balapan_matematika');
        $session->update(['status' => 'waiting', 'settings' => []]);

        $this->actingAs($this->teacher)->post(route('session.start', $session->room_code));

        $this->assertNotNull($session->fresh()->settings['started_at_ms'] ?? null);
    }
}
