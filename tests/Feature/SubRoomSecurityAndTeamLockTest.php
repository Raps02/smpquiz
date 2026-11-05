<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit Sub-Room: kebocoran data progres, penyeimbangan arena, pemisahan arena di dunia game,
 * serta penguncian tim/nama murid di game kelompok.
 */
class SubRoomSecurityAndTeamLockTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['role' => 'guru']);
    }

    private function makeGameSession(array $attrs = []): GameSession
    {
        return GameSession::create(array_merge([
            'user_id' => $this->owner->id,
            'quiz_title' => 'Sub Room',
            'room_code' => '630001',
            'session_type' => 'game',
            'game_key' => 'labirin',
            'mode' => 'individu',
            'status' => 'playing',
        ], $attrs));
    }

    public function test_sync_progress_no_longer_leaks_student_data_to_strangers(): void
    {
        $session = $this->makeGameSession();
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Rahasia', 'score' => 300]);

        $this->getJson("/game/{$session->room_code}/sync-progress")->assertStatus(403);
        $this->getJson("/api/room/{$session->room_code}/progress")->assertStatus(403);

        $this->withSession(['participant_id' => $student->id])
            ->getJson("/game/{$session->room_code}/sync-progress")
            ->assertOk()
            ->assertJsonPath('participants.0.name', 'Rahasia');

        $this->app['session']->flush();
        $this->actingAs($this->owner)->getJson("/game/{$session->room_code}/sync-progress")->assertOk();
    }

    public function test_start_rebalances_auto_arenas_down_when_students_leave(): void
    {
        $session = $this->makeGameSession(['status' => 'waiting', 'settings' => ['auto_arena' => true, 'sub_rooms_enabled' => true, 'sub_rooms_count' => 2]]);
        SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'A', 'score' => 0, 'arena_id' => 1]);
        $lonely = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'B', 'score' => 0, 'arena_id' => 2]);

        $this->actingAs($this->owner)->post(route('session.start', ['room_code' => $session->room_code]))->assertRedirect();

        $settings = $session->fresh()->settings;
        $this->assertFalse((bool) $settings['sub_rooms_enabled']);
        $this->assertSame(1, (int) $settings['sub_rooms_count']);
        $this->assertSame(1, (int) $lonely->fresh()->arena_id);
    }

    public function test_auto_arena_on_join_keeps_teacher_settings_and_balances(): void
    {
        // Sesi individu: 8 murid per arena, jadi murid ke-9 membuka arena ke-2.
        // Setelan lain milik guru (mis. catatan khusus) tidak boleh tertimpa saat murid bergabung.
        $session = $this->makeGameSession(['status' => 'waiting', 'settings' => [
            'auto_arena' => true,
            'teacher_note' => 'jangan dihapus',
        ]]);
        for ($i = 1; $i <= 8; $i++) {
            SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => "Murid {$i}", 'score' => 0, 'arena_id' => 1]);
        }

        $this->postJson("/game/{$session->room_code}/register-player", ['student_name' => 'Murid Kesembilan', 'avatar' => 'siswa_putra_1'])
            ->assertOk();

        $fresh = $session->fresh();
        $this->assertTrue((bool) $fresh->settings['sub_rooms_enabled']);
        $this->assertSame(2, (int) $fresh->settings['sub_rooms_count']);
        $this->assertSame('jangan dihapus', $fresh->settings['teacher_note']);
        $this->assertSame(2, (int) SessionParticipant::where('student_name', 'Murid Kesembilan')->value('arena_id'));
    }

    public function test_shared_world_view_receives_server_arena(): void
    {
        $session = $this->makeGameSession(['settings' => ['sub_rooms_enabled' => true, 'sub_rooms_count' => 3]]);
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Citra', 'score' => 0, 'arena_id' => 2]);

        $html = $this->withSession(['participant_id' => $student->id, 'room_code' => $session->room_code])
            ->get("/game/{$session->room_code}/play")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('const SUB_ROOMS_ON = true;', $html);
        $this->assertStringContainsString('const MY_ARENA = 2;', $html);
        $this->assertStringContainsString('const SUB_ROOMS_COUNT = 3;', $html);
    }

    public function test_url_team_param_cannot_change_team_in_real_session(): void
    {
        $session = $this->makeGameSession(['game_key' => 'tarik_tambang', 'mode' => 'pvp_kelompok', 'room_code' => '630002']);
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Dodi', 'score' => 0, 'team' => 1]);

        $html = $this->withSession(['participant_id' => $student->id, 'room_code' => $session->room_code])
            ->get("/game/{$session->room_code}/play?team=2")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('myTeam: "red"', $html);
        $this->assertStringContainsString('const IDENTITY_LOCKED = true;', $html);
    }

    public function test_url_team_param_ignored_in_engine_games(): void
    {
        $session = $this->makeGameSession(['game_key' => 'arena', 'mode' => 'pvp_kelompok', 'room_code' => '630003']);
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Eka', 'score' => 0, 'team' => 3]);

        $html = $this->withSession(['participant_id' => $student->id, 'room_code' => $session->room_code])
            ->get("/game/{$session->room_code}/play?team=1")
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/team:\s*3,/', $html);
    }
}
