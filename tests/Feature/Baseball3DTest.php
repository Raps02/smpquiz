<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Baseball Kuis 3D (game kelompok): layar guru menjadi wasit dan memegang kunci;
 * perangkat murid tidak boleh menerima daftar soal/kunci.
 */
class Baseball3DTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->create(['role' => 'guru']);
    }

    private function makeSession(): GameSession
    {
        return GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Uji Baseball',
            'room_code' => (string) random_int(100000, 999999),
            'session_type' => 'game',
            'game_key' => 'baseball_3d',
            'mode' => 'pvp_kelompok',
            'status' => 'playing',
            'settings' => [],
            'questions_data' => [[
                'nomor' => 1,
                'pertanyaan' => 'Ibu kota Jawa Barat adalah?',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => 'Bandung', 'benar' => true],
                    ['kode' => 'B', 'teks' => 'Bogor', 'benar' => false],
                ],
                'jawaban' => 0,
            ]],
        ]);
    }

    public function test_student_page_does_not_receive_questions_or_answer_key(): void
    {
        $session = $this->makeSession();
        $p = SessionParticipant::create([
            'game_session_id' => $session->id, 'student_name' => 'Ani', 'avatar' => 'siswa_putra_1', 'score' => 0, 'team' => 1,
        ]);

        $this->withSession(['participant_id' => $p->id, 'room_code' => $session->room_code, 'student_name' => 'Ani'])
            ->get("/game/{$session->room_code}/play")
            ->assertOk()
            ->assertSee('baseball3d-pvp.js', false)
            ->assertDontSee('Ibu kota Jawa Barat', false)
            ->assertDontSee('"benar"', false);
    }

    public function test_teacher_screen_gets_questions_as_referee(): void
    {
        $session = $this->makeSession();

        $this->actingAs($this->teacher)
            ->get("/game/{$session->room_code}/play")
            ->assertOk()
            ->assertSee('Ibu kota Jawa Barat', false)
            ->assertSee("role: IS_HOST ? 'host' : 'player'", false);
    }

    public function test_preview_uses_single_player_mode(): void
    {
        $this->actingAs($this->teacher)
            ->get('/game/preview/baseball_3d')
            ->assertOk()
            ->assertSee('/assets/baseball3d/baseball3d.js', false);
    }
}
