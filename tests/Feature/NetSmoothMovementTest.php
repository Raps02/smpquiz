<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Gerakan pemain lain dihaluskan oleh public/js/net-smooth.js (interpolasi berbuffer),
 * dan game kelompok memakai channel per arena saat Sub-Room aktif.
 */
class NetSmoothMovementTest extends TestCase
{
    use RefreshDatabase;

    private function makeSession(string $gameKey, string $mode): GameSession
    {
        $teacher = User::factory()->create(['role' => 'guru']);

        return GameSession::create([
            'user_id' => $teacher->id,
            'quiz_title' => 'Uji gerak',
            'room_code' => (string) random_int(100000, 999999),
            'session_type' => 'game',
            'game_key' => $gameKey,
            'mode' => $mode,
            'status' => 'playing',
            'settings' => ['sub_rooms_enabled' => true, 'sub_rooms_count' => 2],
        ]);
    }

    private function studentGet(GameSession $session, int $arena)
    {
        $p = SessionParticipant::create([
            'game_session_id' => $session->id, 'student_name' => 'Ani', 'avatar' => 'siswa_putra_1',
            'score' => 0, 'team' => 1, 'arena_id' => $arena,
        ]);

        return $this->withSession(['participant_id' => $p->id, 'room_code' => $session->room_code, 'student_name' => 'Ani', 'arena_id' => $arena])
            ->get("/game/{$session->room_code}/play");
    }

    public function test_helper_file_exists_and_exposes_api(): void
    {
        $js = file_get_contents(public_path('js/net-smooth.js'));
        $this->assertStringContainsString('window.NetSmooth', $js);
        $this->assertStringContainsString('netdebug', $js);
    }

    public function test_movement_games_load_the_smoothing_helper(): void
    {
        foreach (['taman_bermain' => 'individu', 'labirin' => 'individu', 'arena' => 'pvp_kelompok'] as $game => $mode) {
            $this->studentGet($this->makeSession($game, $mode), 1)
                ->assertOk()
                ->assertSee('js/net-smooth.js', false);
        }
    }

    public function test_group_engine_gets_own_arena_channel_suffix(): void
    {
        $this->studentGet($this->makeSession('arena', 'pvp_kelompok'), 2)
            ->assertOk()
            ->assertSee('arenaSuffix: ".a2"', false);

        $engine = file_get_contents(public_path('asset-kelompok-games/shared/engine.js'));
        $this->assertStringContainsString("'mv.' + room + (MV.cfg.arenaSuffix || '')", $engine);
    }
}
