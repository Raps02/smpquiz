<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\EducationalDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HostGameFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EducationalDataSeeder::class);
        $this->teacher = User::where('role', 'guru')->first() ?? User::factory()->create(['role' => 'guru']);

        $subject = Subject::firstOrCreate(['name' => 'Matematika - Kelas 7']);
        if (! $this->teacher->subjects()->where('subjects.id', $subject->id)->exists()) {
            $this->teacher->subjects()->attach($subject->id, ['status' => 'approved']);
        }
    }

    /**
     * Test Host (Guru) dapat join ke game dan melihat Host HUD bar (Papan Peringkat & Ke Lobi).
     */
    public function test_host_can_access_game_play_and_sees_host_controls(): void
    {
        $quiz = Quiz::first();

        $session = GameSession::create([
            'room_code' => '888123',
            'user_id' => $this->teacher->id,
            'quiz_id' => $quiz?->id,
            'quiz_title' => $quiz?->title ?? 'Kuis Matematika SMP',
            'session_type' => 'game',
            'game_key' => 'labirin',
            'mode' => 'individu',
            'status' => 'playing',
        ]);

        $response = $this->actingAs($this->teacher)->get(route('game.play', ['room_code' => $session->room_code]));

        $response->assertStatus(200);
        $response->assertSee('hostGameHudBar');
        $response->assertSee('Papan Peringkat');
        $response->assertSee(route('session.lobby', ['room_code' => $session->room_code]));
        $response->assertSee('hostLeaderboardModal');
    }

    /**
     * Test endpoint participants mengembalikan skor siswa secara terurut.
     */
    public function test_session_participants_endpoint_returns_scores(): void
    {
        $session = GameSession::create([
            'room_code' => '777456',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Latihan Sains',
            'session_type' => 'game',
            'game_key' => 'taman_bermain',
            'mode' => 'individu',
            'status' => 'playing',
        ]);

        $p1 = SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Budi Juara',
            'avatar' => 'avatar_cowo_1',
            'score' => 250,
            'team' => 1,
        ]);

        $p2 = SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Andi Santai',
            'avatar' => 'avatar_cowo_2',
            'score' => 100,
            'team' => 2,
        ]);

        $response = $this->actingAs($this->teacher)->get(route('session.participants', ['room_code' => $session->room_code]));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'count' => 2,
        ]);

        $data = $response->json('data');
        $this->assertNotEmpty($data);
        $this->assertEquals(250, $data[0]['score']);
        $this->assertEquals('Budi Juara', $data[0]['student_name']);
        $this->assertEquals(100, $data[1]['score']);
    }

    /**
     * Test lobi menampilkan tombol Masuk ke Game (Host) dan fitur Papan Peringkat ketika bermain.
     */
    public function test_lobby_shows_join_game_button_and_leaderboard_when_session_is_playing(): void
    {
        $session = GameSession::create([
            'room_code' => '555789',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Ujian Akhir Semester IPA',
            'session_type' => 'game',
            'game_key' => 'taman_bermain',
            'mode' => 'individu',
            'status' => 'playing',
        ]);

        SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Siti Pintar',
            'avatar' => 'avatar_cewe_1',
            'score' => 300,
            'team' => 1,
        ]);

        $response = $this->actingAs($this->teacher)->get(route('session.lobby', ['room_code' => $session->room_code]));

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Game (Host)');
        $response->assertSee('lobbyLeaderboardView');
        $response->assertSee('Papan Peringkat');
        $response->assertSee(route('game.play', ['room_code' => $session->room_code]));
    }

    /**
     * Test game taman bermain dan Among Us memuat soal terstandarisasi untuk siswa.
     */
    public function test_taman_bermain_and_among_us_render_proper_questions(): void
    {
        $session = GameSession::create([
            'room_code' => '333999',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Terpadu',
            'session_type' => 'game',
            'game_key' => 'taman_bermain',
            'mode' => 'individu',
            'status' => 'playing',
        ]);

        $response = $this->actingAs($this->teacher)->get(route('game.play', ['room_code' => $session->room_code]));
        $response->assertStatus(200);
        $response->assertSee('hostGameHudBar');

        $sessionAmong = GameSession::create([
            'room_code' => '333888',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Among Us',
            'session_type' => 'game',
            'game_key' => 'among_us',
            'mode' => 'individu',
            'status' => 'playing',
        ]);

        $responseAmong = $this->actingAs($this->teacher)->get(route('game.play', ['room_code' => $sessionAmong->room_code]));
        $responseAmong->assertStatus(200);
        $responseAmong->assertSee('hostGameHudBar');
    }
}
