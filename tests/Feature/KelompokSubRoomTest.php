<?php

namespace Tests\Feature;

use App\Http\Controllers\StudentGameController;
use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use App\Services\LiveQuizService;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sub-Room untuk game kelompok: channel per arena, layar host bertab, Kuis Kelompok per arena,
 * dan penolakan manipulasi skor/tim lewat endpoint hasil kelompok.
 */
class KelompokSubRoomTest extends TestCase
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
            'quiz_title' => 'Kelompok Sub Room',
            'room_code' => '740001',
            'session_type' => 'game',
            'game_key' => 'arena',
            'mode' => 'pvp_kelompok',
            'status' => 'playing',
            'settings' => ['sub_rooms_enabled' => true, 'sub_rooms_count' => 2],
            'questions_data' => [
                ['pertanyaan' => 'Q1', 'pilihan' => [['kode' => 'A', 'teks' => 'Ya', 'benar' => true], ['kode' => 'B', 'teks' => 'Tidak', 'benar' => false]], 'jawaban' => 0],
                ['pertanyaan' => 'Q2', 'pilihan' => [['kode' => 'A', 'teks' => 'Ya', 'benar' => true], ['kode' => 'B', 'teks' => 'Tidak', 'benar' => false]], 'jawaban' => 0],
            ],
        ], $attrs));
    }

    private function useReverbBroadcaster(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb' => [
                'driver' => 'reverb',
                'key' => 'test-key',
                'secret' => 'test-secret',
                'app_id' => '1',
                'options' => ['host' => '127.0.0.1', 'port' => 8080, 'scheme' => 'http', 'useTLS' => false],
            ],
        ]);
        app(BroadcastManager::class)->purge('reverb');
        require base_path('routes/channels.php');
    }

    private function authChannel(string $channel)
    {
        return $this->postJson('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'presence-'.$channel]);
    }

    public function test_student_can_only_join_own_arena_channel(): void
    {
        $this->useReverbBroadcaster();
        $session = $this->makeGameSession();
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Ani', 'score' => 0, 'team' => 1, 'arena_id' => 2]);

        $this->withSession(['participant_id' => $student->id])->authChannel("mv.{$session->room_code}.a2")->assertOk();
        $this->withSession(['participant_id' => $student->id])->authChannel("mv.{$session->room_code}.a1")->assertForbidden();
        $this->withSession(['participant_id' => $student->id])->authChannel("tug-of-war.{$session->room_code}.a1")->assertForbidden();

        $this->app['session']->flush();
        $this->actingAs($this->owner)->authChannel("mv.{$session->room_code}.a1")->assertOk();
    }

    public function test_host_gets_arena_tabs_and_each_tab_uses_arena_channel(): void
    {
        $session = $this->makeGameSession();

        $tabs = $this->actingAs($this->owner)->get("/game/{$session->room_code}/play")->assertOk()->getContent();
        $this->assertStringContainsString('Host Sub-Arena', $tabs);
        $this->assertStringContainsString('arena=2', $tabs);

        $frame = $this->actingAs($this->owner)->get("/game/{$session->room_code}/play?arena=2&embed=1")->assertOk()->getContent();
        $this->assertStringContainsString('arenaSuffix: ".a2"', $frame);
        $this->assertStringNotContainsString('host-hud-bar', $frame);
    }

    public function test_student_channel_suffix_comes_from_server_arena(): void
    {
        $session = $this->makeGameSession(['game_key' => 'tarik_tambang', 'room_code' => '740002']);
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Budi', 'score' => 0, 'team' => 1, 'arena_id' => 2]);

        $html = $this->withSession(['participant_id' => $student->id, 'room_code' => $session->room_code])
            ->get("/game/{$session->room_code}/play?arena=1")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('const ARENA_SUFFIX = ".a2";', $html);
    }

    public function test_no_arena_suffix_when_sub_rooms_disabled(): void
    {
        $session = $this->makeGameSession(['room_code' => '740003', 'settings' => ['sub_rooms_enabled' => false, 'sub_rooms_count' => 1]]);

        $html = $this->actingAs($this->owner)->get("/game/{$session->room_code}/play")->assertOk()->getContent();
        $this->assertStringNotContainsString('Host Sub-Arena', $html);
        $this->assertStringContainsString('arenaSuffix: ""', $html);
    }

    public function test_kuis_kelompok_turns_and_teams_are_per_arena(): void
    {
        $session = $this->makeGameSession(['session_type' => 'kuis', 'game_key' => null, 'room_code' => '740004']);
        $a1 = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Arena1 Tim1', 'score' => 0, 'team' => 1, 'arena_id' => 1]);
        $a2 = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Arena2 Tim1', 'score' => 0, 'team' => 1, 'arena_id' => 2]);

        LiveQuizService::applyControl($session->fresh(), 'next_question', ['questionIndex' => 0], app(StudentGameController::class)->resolveQuestions($session));

        // Tiap arena punya perwakilan Tim 1 sendiri → keduanya boleh menjawab
        $this->withSession(['participant_id' => $a1->id])->getJson("/game/{$session->room_code}/quiz-state")
            ->assertJsonPath('state.me.is_my_turn', true)
            ->assertJsonPath('state.teams.1.members', 1);
        $this->withSession(['participant_id' => $a2->id])->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_0', 'option_index' => 0])
            ->assertOk()->assertJson(['is_correct' => true]);

        // Arena 1 belum menjawab meskipun Tim 1 di Arena 2 sudah
        $this->withSession(['participant_id' => $a1->id])->getJson("/game/{$session->room_code}/quiz-state")
            ->assertJsonPath('state.teams.1.answered', false);

        $this->app['session']->flush();
        $this->actingAs($this->owner)->getJson("/game/{$session->room_code}/quiz-state")
            ->assertJsonPath('state.arena_count', 2)
            ->assertJsonPath('state.arenas.1.1.answered', false)
            ->assertJsonPath('state.arenas.2.1.answered', true)
            ->assertJsonPath('state.arenas.2.1.score', 100);
    }

    public function test_student_cannot_inflate_score_or_change_team_via_kelompok_results(): void
    {
        $session = $this->makeGameSession(['room_code' => '740005']);
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Curang', 'score' => 0, 'team' => 1]);

        $this->withSession(['participant_id' => $student->id])->postJson('/game/kelompok/hasil', [
            'room' => $session->room_code,
            'students' => [['id' => $student->id, 'name' => 'Curang', 'ok' => 99, 'team' => 3]],
        ])->assertOk();

        $fresh = $student->fresh();
        $this->assertSame(0, (int) $fresh->score);
        $this->assertSame(1, (int) $fresh->team);

        // Host (engine game) tetap bisa mencatat hasil per arena
        $this->app['session']->flush();
        $this->actingAs($this->owner)->postJson('/game/kelompok/hasil', [
            'room' => $session->room_code,
            'arena' => 2,
            'teams' => [['team' => 1, 'score' => 300]],
            'students' => [['id' => $student->id, 'name' => 'Curang', 'ok' => 2]],
        ])->assertOk();

        $this->assertSame(200, (int) $student->fresh()->score);
        $this->assertArrayHasKey(2, $session->fresh()->settings['kelompok_results_by_arena']);
    }
}
