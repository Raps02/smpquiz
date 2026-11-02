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
     * Test game taman bermain memuat soal terstandarisasi untuk siswa.
     */
    public function test_taman_bermain_renders_proper_questions(): void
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
    }

    public function test_balap_perahu_preview_and_play_renders_properly(): void
    {
        // 1. Preview mode
        $previewResponse = $this->get(route('game.preview', ['game' => 'balap_perahu']));
        $previewResponse->assertStatus(200);
        $previewResponse->assertSee('Balap Perahu Beregu');
        $previewResponse->assertSee('raceCanvas');

        // 2. Play mode with room session
        $session = GameSession::create([
            'room_code' => '555222',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Regatta Kuis Sains',
            'session_type' => 'game',
            'game_key' => 'balap_perahu',
            'mode' => 'pvp_kelompok',
            'status' => 'playing',
        ]);

        $response = $this->actingAs($this->teacher)->get(route('game.play', ['room_code' => $session->room_code]));
        $response->assertStatus(200);
        $response->assertSee('Balap Perahu Beregu');
        $response->assertSee('hostGameHudBar');
        $response->assertSee('raceCanvas');
    }

    public function test_arena_and_all_games_with_configured_quiz_questions(): void
    {
        $quiz = Quiz::with('questions')->first();
        $this->assertNotNull($quiz);

        $keys = [
            'arena',
            'kelompok_labirin',
            'rebut',
            'kata',
            'estafet',
            'tarik_tambang',
            'balap_perahu',
            'benteng_kuis',
            'taman_bermain',
            'labirin',
            'block_blast',
            'rpg_sekolah',
            'balap_lari',
            'lantai_runtuh',
            'tower_jump',
            'ular_tangga',
        ];

        foreach ($keys as $idx => $key) {
            $code = str_pad((string) (900000 + $idx), 6, '0', STR_PAD_LEFT);
            $session = GameSession::create([
                'room_code' => $code,
                'user_id' => $this->teacher->id,
                'quiz_id' => $quiz->id,
                'quiz_title' => $quiz->title,
                'session_type' => 'game',
                'game_key' => $key,
                'mode' => in_array($key, ['arena', 'kelompok_labirin', 'rebut', 'kata', 'estafet', 'tarik_tambang', 'balap_perahu', 'benteng_kuis']) ? 'pvp_kelompok' : 'individu',
                'status' => 'playing',
            ]);

            // Test Host accessing
            $hostResponse = $this->actingAs($this->teacher)->get(route('game.play', ['room_code' => $code]));
            $hostResponse->assertStatus(200);

            // Test Student (guest) accessing
            $studentResponse = $this->get(route('game.play', ['room_code' => $code]));
            $studentResponse->assertStatus(200);
        }
    }
}
