<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Balap Perahu: murid yang belum dibagi kelompok (tim 0) harus masuk perahu yang sama
 * di HP-nya dan di layar guru (ID ganjil = perahu 1, genap = perahu 2), dan kamera hanya untuk guru.
 */
class BalapPerahuTeamTest extends TestCase
{
    use RefreshDatabase;

    private function makeSession(User $teacher): GameSession
    {
        return GameSession::create([
            'user_id' => $teacher->id,
            'quiz_title' => 'Uji Perahu',
            'room_code' => '552211',
            'session_type' => 'game',
            'game_key' => 'balap_perahu',
            'mode' => 'pvp_kelompok',
            'status' => 'playing',
        ]);
    }

    private function playAs(GameSession $session, SessionParticipant $p)
    {
        return $this->withSession([
            'participant_id' => $p->id,
            'room_code' => $session->room_code,
            'student_name' => $p->student_name,
        ])->get("/game/{$session->room_code}/play");
    }

    public function test_unassigned_students_get_boat_from_participant_id_without_camera(): void
    {
        $session = $this->makeSession(User::factory()->create(['role' => 'guru']));
        $make = fn (string $name) => SessionParticipant::create([
            'game_session_id' => $session->id, 'student_name' => $name, 'score' => 0, 'team' => 0,
        ]);
        $a = $make('Aisyah');
        $b = $make('Bima');
        [$odd, $even] = $a->id % 2 === 1 ? [$a, $b] : [$b, $a];

        $this->playAs($session, $odd)->assertOk()
            ->assertSee('teamId: 1,', false)
            ->assertDontSee('id="laneSwitcherContainer"', false);
        $this->playAs($session, $even)->assertOk()->assertSee('teamId: 2,', false);
    }

    public function test_assigned_team_is_kept_and_teacher_sees_camera(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $session = $this->makeSession($teacher);
        $p = SessionParticipant::create([
            'game_session_id' => $session->id, 'student_name' => 'Citra', 'score' => 0, 'team' => 3,
        ]);

        $this->playAs($session, $p)->assertOk()->assertSee('teamId: 3,', false);
        $this->actingAs($teacher)->get("/game/{$session->room_code}/play")
            ->assertOk()
            ->assertSee('id="laneSwitcherContainer"', false);
    }
}
