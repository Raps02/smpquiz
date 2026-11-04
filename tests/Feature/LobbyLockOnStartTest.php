<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Setelah guru memulai kuis: ruangan terkunci otomatis & pengaturan lobi tidak bisa diubah.
 */
class LobbyLockOnStartTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;

    protected GameSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'guru']);
        $this->session = GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Kunci Lobi',
            'room_code' => '123987',
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'waiting',
            'is_locked' => false,
            'questions_data' => [[
                'pertanyaan' => '1 + 1 = ?',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => '2', 'benar' => true],
                    ['kode' => 'B', 'teks' => '3', 'benar' => false],
                ],
                'jawaban' => 0,
            ]],
        ]);
    }

    private function startQuiz(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('session.start', ['room_code' => $this->session->room_code]))
            ->assertRedirect();
    }

    public function test_starting_quiz_locks_room_automatically(): void
    {
        $this->startQuiz();

        $fresh = $this->session->fresh();
        $this->assertSame('playing', $fresh->status);
        $this->assertTrue((bool) $fresh->is_locked);
    }

    public function test_lobby_settings_are_rejected_after_quiz_started(): void
    {
        $student = SessionParticipant::create(['game_session_id' => $this->session->id, 'student_name' => 'Ani', 'score' => 0]);
        $this->startQuiz();
        $code = $this->session->room_code;

        $requests = [
            ['session.toggle_lock', []],
            ['session.groups.random', ['group_count' => 2]],
            ['session.groups.enable_choice', ['group_count' => 2]],
            ['session.groups.move_participant', ['participant_id' => $student->id, 'team' => 2]],
            ['session.groups.reset', []],
            ['session.arenas.balance', ['count' => 2]],
        ];

        foreach ($requests as [$route, $payload]) {
            $this->actingAs($this->teacher)
                ->postJson(route($route, ['room_code' => $code]), $payload)
                ->assertStatus(423)
                ->assertJson(['success' => false, 'locked_by_game' => true]);
        }

        // Kunci tidak bisa dibuka kembali lewat toggle
        $this->assertTrue((bool) $this->session->fresh()->is_locked);
    }

    public function test_toggle_lock_still_works_before_start(): void
    {
        $this->actingAs($this->teacher)
            ->postJson(route('session.toggle_lock', ['room_code' => $this->session->room_code]))
            ->assertOk()
            ->assertJson(['success' => true, 'is_locked' => true]);
    }

    public function test_new_student_rejected_but_registered_student_can_reconnect_after_start(): void
    {
        $existing = SessionParticipant::create(['game_session_id' => $this->session->id, 'student_name' => 'Budi', 'score' => 0]);
        $this->startQuiz();
        $this->app['auth']->forgetGuards();
        $this->app['session']->flush();

        // Murid baru ditolak
        $this->postJson("/game/{$this->session->room_code}/register-player", [
            'student_name' => 'Murid Telat',
            'avatar' => 'siswa_putra_1',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->assertDatabaseMissing('session_participants', ['student_name' => 'Murid Telat']);

        // Murid yang sudah terdaftar (sesi browser sama) tetap bisa masuk kembali
        $this->withSession(['participant_id' => $existing->id, 'room_code' => $this->session->room_code])
            ->postJson("/game/{$this->session->room_code}/register-player", [
                'student_name' => 'Budi',
                'avatar' => 'siswa_putra_1',
            ])->assertOk()->assertJson(['success' => true]);

        $this->withSession(['participant_id' => $existing->id, 'room_code' => $this->session->room_code])
            ->get("/game/{$this->session->room_code}/play")
            ->assertOk();
    }

    public function test_student_cannot_change_group_after_start(): void
    {
        $student = SessionParticipant::create(['game_session_id' => $this->session->id, 'student_name' => 'Citra', 'score' => 0, 'team' => 1]);
        $this->session->update(['mode' => 'pvp_kelompok', 'settings' => ['group_division' => ['is_active' => true, 'mode' => 'choice', 'group_count' => 2]]]);
        $this->startQuiz();
        $this->app['auth']->forgetGuards();

        $this->withSession(['participant_id' => $student->id])
            ->postJson("/game/{$this->session->room_code}/choose-group", ['team' => 2])
            ->assertStatus(423);

        $this->assertSame(1, (int) $student->fresh()->team);
    }

    public function test_lobby_page_shows_locked_controls_while_playing(): void
    {
        $this->session->update(['mode' => 'pvp_kelompok']);
        $this->startQuiz();

        $html = $this->actingAs($this->teacher)
            ->get(route('session.lobby', ['room_code' => $this->session->room_code]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Terkunci · Kuis Berjalan', $html);
        $this->assertStringContainsString('Kelompok tidak dapat diubah setelah kuis dimulai', $html);
        $this->assertStringContainsString('id="lobbyGameLockBanner"', $html);
        $this->assertStringNotContainsString('id="lobbyGameLockBanner" class="hidden', $html);
    }
}
