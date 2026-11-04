<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Host = pengamat: tidak bisa diklaim lewat URL, guru lain bukan host, dan host tidak bisa mengirim jawaban.
 */
class HostSpectatorSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $otherTeacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['role' => 'guru']);
        $this->otherTeacher = User::factory()->create(['role' => 'guru']);
    }

    private function gameSession(string $gameKey, string $code, string $mode = 'individu'): GameSession
    {
        return GameSession::create([
            'user_id' => $this->owner->id,
            'quiz_title' => 'Game '.$gameKey,
            'room_code' => $code,
            'session_type' => 'game',
            'game_key' => $gameKey,
            'mode' => $mode,
            'status' => 'playing',
            'questions_data' => [[
                'pertanyaan' => '2 x 3 = ?',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => '6', 'benar' => true],
                    ['kode' => 'B', 'teks' => '5', 'benar' => false],
                ],
                'jawaban' => 0,
            ]],
        ]);
    }

    public function test_url_host_param_does_not_grant_host_to_student(): void
    {
        $session = $this->gameSession('balap_lari', '410001');
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Ani', 'score' => 0]);

        $html = $this->withSession(['participant_id' => $student->id, 'room_code' => $session->room_code])
            ->get("/game/{$session->room_code}/play?host=1")
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('host-hud-bar', $html);
    }

    public function test_url_host_param_does_not_grant_host_in_kelompok_engine_games(): void
    {
        $session = $this->gameSession('arena', '410002', 'pvp_kelompok');
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Budi', 'score' => 0, 'team' => 1]);

        $html = $this->withSession(['participant_id' => $student->id, 'room_code' => $session->room_code])
            ->get("/game/{$session->room_code}/play?host=1")
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('host-hud-bar', $html);
    }

    public function test_other_teacher_is_not_host_of_someone_elses_session(): void
    {
        $session = $this->gameSession('balap_lari', '410003');

        // Pemilik sesi = host → Layar Monitor (game solo)
        $ownerHtml = $this->actingAs($this->owner)->get("/game/{$session->room_code}/play")->getContent();
        $this->assertStringContainsString('Layar Monitor Guru', $ownerHtml);

        // Guru lain bukan host: tidak mendapat monitor maupun kontrol host
        $this->app['auth']->forgetGuards();
        $otherHtml = $this->actingAs($this->otherTeacher)->get("/game/{$session->room_code}/play")->getContent();
        $this->assertStringNotContainsString('Layar Monitor Guru', $otherHtml);
        $this->assertStringNotContainsString('host-hud-bar', $otherHtml);
    }

    public function test_host_cannot_submit_answers_or_change_shared_progress(): void
    {
        $session = $this->gameSession('balap_lari', '410004');

        $this->actingAs($this->owner)
            ->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_0', 'option_index' => 0])
            ->assertStatus(403)
            ->assertJson(['success' => false, 'rejected' => true]);

        $settings = $session->fresh()->settings ?? [];
        $this->assertSame(0, (int) ($settings['completed_tasks'] ?? 0));
        $this->assertSame(100.0, (float) ($settings['boss_hp'] ?? 100));
    }

    public function test_non_participant_cannot_play_tebak_duel_as_first_student(): void
    {
        $session = $this->gameSession('tebak_angka', '410005');
        SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Citra', 'score' => 0]);

        $this->actingAs($this->owner)
            ->postJson("/game/{$session->room_code}/tebak-angka/guess", ['value' => 50])
            ->assertStatus(403);
    }
}
