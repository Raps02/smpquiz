<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengaturan "Atur Kelompok" di lobi hanya tersedia untuk sesi mode kelompok.
 */
class LobbyGroupSettingsByModeTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->create(['role' => 'guru']);
    }

    private function makeSession(string $mode, string $code): GameSession
    {
        return GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Mode '.$mode,
            'room_code' => $code,
            'session_type' => 'kuis',
            'mode' => $mode,
            'status' => 'waiting',
            'is_locked' => false,
        ]);
    }

    public function test_individual_lobby_does_not_render_group_settings(): void
    {
        $session = $this->makeSession('individu', '300001');

        $html = $this->actingAs($this->teacher)
            ->get(route('session.lobby', ['room_code' => $session->room_code]))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('id="btnOpenGroupModal"', $html);
        $this->assertStringNotContainsString('id="modalGroupDivision"', $html);
        $this->assertStringNotContainsString('id="modalMoveParticipant"', $html);
        $this->assertStringContainsString('const IS_KELOMPOK_SESSION = false;', $html);
    }

    public function test_kelompok_lobby_renders_group_settings(): void
    {
        $session = $this->makeSession('pvp_kelompok', '300002');

        $html = $this->actingAs($this->teacher)
            ->get(route('session.lobby', ['room_code' => $session->room_code]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="btnOpenGroupModal"', $html);
        $this->assertStringContainsString('id="modalGroupDivision"', $html);
        $this->assertStringContainsString('const IS_KELOMPOK_SESSION = true;', $html);
    }

    public function test_group_endpoints_rejected_for_individual_session_and_mode_unchanged(): void
    {
        $session = $this->makeSession('individu', '300003');
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Ani', 'score' => 0]);
        $code = $session->room_code;

        $requests = [
            ['session.groups.random', ['group_count' => 2]],
            ['session.groups.enable_choice', ['group_count' => 2]],
            ['session.groups.move_participant', ['participant_id' => $student->id, 'team' => 2]],
            ['session.groups.reset', []],
        ];

        foreach ($requests as [$route, $payload]) {
            $this->actingAs($this->teacher)
                ->postJson(route($route, ['room_code' => $code]), $payload)
                ->assertStatus(422)
                ->assertJson(['success' => false, 'not_kelompok' => true]);
        }

        $fresh = $session->fresh();
        $this->assertSame('individu', $fresh->mode);
        $this->assertArrayNotHasKey('group_division', $fresh->settings ?? []);
        $this->assertSame(0, (int) $student->fresh()->team);
    }

    public function test_kelompok_session_keeps_mode_after_divide_and_reset(): void
    {
        $session = $this->makeSession('pvp_kelompok', '300004');
        foreach (['A', 'B', 'C', 'D'] as $n) {
            SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => "Murid {$n}", 'score' => 0]);
        }

        $this->actingAs($this->teacher)
            ->postJson(route('session.groups.random', ['room_code' => $session->room_code]), ['group_count' => 2])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('pvp_kelompok', $session->fresh()->mode);
        $this->assertSame(0, $session->participants()->where('team', 0)->count());

        // Reset dulu membuat sesi kelompok berubah jadi individu — sekarang mode tetap kelompok.
        $this->actingAs($this->teacher)
            ->postJson(route('session.groups.reset', ['room_code' => $session->room_code]))
            ->assertOk();

        $fresh = $session->fresh();
        $this->assertSame('pvp_kelompok', $fresh->mode);
        $this->assertSame(4, $session->participants()->where('team', 0)->count());
    }

    public function test_individual_session_hides_group_data_from_students(): void
    {
        $session = $this->makeSession('individu', '300005');
        // Data lama (sebelum perbaikan) yang mungkin masih tersimpan
        $session->update(['settings' => ['group_division' => ['is_active' => true, 'mode' => 'student_choice', 'group_count' => 2, 'groups' => []]]]);

        $this->postJson("/game/{$session->room_code}/register-player", [
            'student_name' => 'Budi',
            'avatar' => 'siswa_putra_1',
            'team' => 2,
        ])->assertOk();

        $student = SessionParticipant::where('student_name', 'Budi')->firstOrFail();
        $this->assertSame(0, (int) $student->team);

        $this->withSession(['participant_id' => $student->id])
            ->getJson("/game/{$session->room_code}/status")
            ->assertOk()
            ->assertJsonPath('group_division', null);

        $this->withSession(['participant_id' => $student->id])
            ->postJson("/game/{$session->room_code}/choose-group", ['team' => 1])
            ->assertStatus(422);

        $this->actingAs($this->teacher)
            ->getJson(route('session.participants', ['room_code' => $session->room_code]))
            ->assertOk()
            ->assertJsonPath('group_division', null);
    }
}
