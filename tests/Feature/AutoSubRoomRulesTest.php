<?php

namespace Tests\Feature;

use App\Http\Controllers\SessionController;
use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sub-Room otomatis: individu = 8 murid per arena (maks. 6 arena);
 * game kelompok = 2 kelompok utuh per arena (kelompok tidak pernah terpecah).
 */
class AutoSubRoomRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->create(['role' => 'guru']);
    }

    private function makeSession(string $mode, array $settings = ['auto_arena' => true]): GameSession
    {
        return GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Uji Sub-Room',
            'room_code' => (string) random_int(100000, 999999),
            'session_type' => 'game',
            'game_key' => $mode === 'pvp_kelompok' ? 'tarik_tambang' : 'labirin',
            'mode' => $mode,
            'status' => 'waiting',
            'settings' => $settings,
        ]);
    }

    /** @param array<int,int> $groupSizes  nomor kelompok => jumlah anggota */
    private function addGroups(GameSession $session, array $groupSizes): void
    {
        foreach ($groupSizes as $team => $size) {
            for ($i = 1; $i <= $size; $i++) {
                SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => "K{$team}-{$i}", 'score' => 0, 'team' => $team, 'arena_id' => 1]);
            }
        }
    }

    private function start(GameSession $session): GameSession
    {
        $this->actingAs($this->teacher)->post(route('session.start', $session->room_code))->assertRedirect();

        return $session->fresh();
    }

    /** @return array<int,int> nomor kelompok => arena */
    private function arenaOfGroups(GameSession $session): array
    {
        $map = [];
        foreach ($session->participants()->get() as $p) {
            $map[$p->team][] = $p->arena_id;
        }
        foreach ($map as $team => $arenas) {
            $this->assertCount(1, array_unique($arenas), "Kelompok {$team} terpecah ke beberapa arena");
            $map[$team] = $arenas[0];
        }
        ksort($map);

        return $map;
    }

    public function test_individual_rule_is_eight_per_arena_capped_at_six(): void
    {
        $this->assertSame(1, SessionController::calculateAutoArenasCount(8));
        $this->assertSame(2, SessionController::calculateAutoArenasCount(9));
        $this->assertSame(5, SessionController::calculateAutoArenasCount(38));
        $this->assertSame(5, SessionController::calculateAutoArenasCount(40));
        $this->assertSame(6, SessionController::calculateAutoArenasCount(48));
        $this->assertSame(6, SessionController::calculateAutoArenasCount(60));
    }

    public function test_forty_individual_students_start_in_five_arenas_of_eight(): void
    {
        $session = $this->makeSession('individu');
        for ($i = 1; $i <= 40; $i++) {
            SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => "M{$i}", 'score' => 0, 'arena_id' => 1]);
        }

        $fresh = $this->start($session);

        $this->assertSame(5, (int) $fresh->settings['sub_rooms_count']);
        $counts = collect(range(1, 5))->map(fn ($a) => $fresh->participants()->where('arena_id', $a)->count())->all();
        $this->assertSame([8, 8, 8, 8, 8], $counts);
    }

    public function test_group_game_pairs_two_whole_groups_per_arena(): void
    {
        $session = $this->makeSession('pvp_kelompok');
        $this->addGroups($session, [1 => 5, 2 => 5, 3 => 5, 4 => 5, 5 => 5, 6 => 5]);

        $fresh = $this->start($session);

        $this->assertSame(3, (int) $fresh->settings['sub_rooms_count']);
        $this->assertSame([1 => 1, 2 => 1, 3 => 2, 4 => 2, 5 => 3, 6 => 3], $this->arenaOfGroups($fresh));
    }

    public function test_odd_group_joins_last_arena_instead_of_playing_alone(): void
    {
        $session = $this->makeSession('pvp_kelompok');
        $this->addGroups($session, [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4]);

        $fresh = $this->start($session);

        $this->assertSame(2, (int) $fresh->settings['sub_rooms_count']);
        $this->assertSame([1 => 1, 2 => 1, 3 => 2, 4 => 2, 5 => 2], $this->arenaOfGroups($fresh));
    }

    public function test_old_manual_setting_is_ignored_and_eight_groups_get_four_arenas(): void
    {
        $session = $this->makeSession('pvp_kelompok', ['auto_arena' => false, 'sub_rooms_enabled' => true, 'sub_rooms_count' => 2]);
        $this->addGroups($session, [1 => 3, 2 => 3, 3 => 3, 4 => 3, 5 => 3, 6 => 3, 7 => 3, 8 => 3]);

        $fresh = $this->start($session);

        $this->assertSame(4, (int) $fresh->settings['sub_rooms_count']);
        $this->assertSame([1 => 1, 2 => 1, 3 => 2, 4 => 2, 5 => 3, 6 => 3, 7 => 4, 8 => 4], $this->arenaOfGroups($fresh));
    }

    public function test_two_groups_play_in_one_arena_and_join_does_not_split_groups(): void
    {
        $session = $this->makeSession('pvp_kelompok');
        $this->addGroups($session, [1 => 10, 2 => 10]);

        $this->postJson("/game/{$session->room_code}/register-player", ['student_name' => 'Murid Baru', 'avatar' => 'siswa_putra_1'])->assertOk();
        $this->assertSame(1, (int) SessionParticipant::where('student_name', 'Murid Baru')->value('arena_id'));

        $fresh = $this->start($session);
        $this->assertFalse((bool) $fresh->settings['sub_rooms_enabled']);
        $this->assertSame(1, (int) $fresh->settings['sub_rooms_count']);
    }
}
