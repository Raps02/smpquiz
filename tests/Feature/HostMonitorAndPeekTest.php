<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Layar Monitor Guru (game solo), fitur "Intip 1 Siswa", dan mode penonton game dunia bersama.
 */
class HostMonitorAndPeekTest extends TestCase
{
    use RefreshDatabase;

    private const FRAME = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP8=';

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['role' => 'guru']);
    }

    private function gameSession(string $gameKey, string $code, string $mode = 'individu'): GameSession
    {
        return GameSession::create([
            'user_id' => $this->owner->id,
            'quiz_title' => 'Monitor '.$gameKey,
            'room_code' => $code,
            'session_type' => 'game',
            'game_key' => $gameKey,
            'mode' => $mode,
            'status' => 'playing',
            'questions_data' => [
                ['pertanyaan' => 'Soal 1', 'pilihan' => [['kode' => 'A', 'teks' => 'Ya', 'benar' => true], ['kode' => 'B', 'teks' => 'Tidak', 'benar' => false]], 'jawaban' => 0],
                ['pertanyaan' => 'Soal 2', 'pilihan' => [['kode' => 'A', 'teks' => 'Ya', 'benar' => false], ['kode' => 'B', 'teks' => 'Tidak', 'benar' => true]], 'jawaban' => 1],
            ],
        ]);
    }

    private function asStudent(SessionParticipant $p): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withSession(['participant_id' => $p->id, 'room_code' => $p->session->room_code]);
    }

    public function test_host_gets_monitor_and_student_gets_game_with_peek_client(): void
    {
        $session = $this->gameSession('tower_jump', '520001');
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Ani', 'score' => 0]);

        $hostHtml = $this->actingAs($this->owner)->get("/game/{$session->room_code}/play")->assertOk()->getContent();
        $this->assertStringContainsString('Layar Monitor Guru', $hostHtml);
        $this->assertStringContainsString('Lompat Cerdas Tower', $hostHtml);

        $studentHtml = $this->asStudent($student)->get("/game/{$session->room_code}/play")->assertOk()->getContent();
        $this->assertStringNotContainsString('Layar Monitor Guru', $studentHtml);
        $this->assertStringContainsString('js/peek-client.js', $studentHtml);
    }

    public function test_monitor_data_reports_progress_and_requires_owner(): void
    {
        $session = $this->gameSession('balap_lari', '520002');
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Budi', 'score' => 0]);

        $this->asStudent($student)->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_0', 'option_index' => 0])->assertOk();
        $this->asStudent($student)->postJson("/game/{$session->room_code}/submit-task", ['task_id' => 'q_1', 'option_index' => 0])->assertOk();
        $this->asStudent($student)->getJson("/game/{$session->room_code}/peek-status")->assertOk();

        $this->app['session']->flush();
        $data = $this->actingAs($this->owner)->getJson(route('session.monitor_data', ['room_code' => $session->room_code]))
            ->assertOk()
            ->assertJsonPath('total_questions', 2)
            ->json('participants.0');

        $this->assertSame('Budi', $data['name']);
        $this->assertSame(2, $data['answered']);
        $this->assertSame(1, $data['correct']);
        $this->assertSame([true, false], $data['progress']);
        $this->assertTrue($data['online']);

        $other = User::factory()->create(['role' => 'guru']);
        $this->app['auth']->forgetGuards();
        $this->actingAs($other)->getJson(route('session.monitor_data', ['room_code' => $session->room_code]))->assertStatus(403);
    }

    public function test_peek_streams_only_selected_student_and_stops(): void
    {
        $session = $this->gameSession('lantai_runtuh', '520003');
        $target = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Citra', 'score' => 0]);
        $other = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Dodi', 'score' => 0]);
        $code = $session->room_code;

        $this->actingAs($this->owner)->postJson(route('session.peek', ['room_code' => $code]), ['participant_id' => $target->id])
            ->assertOk()->assertJson(['peek_target' => $target->id]);

        $this->asStudent($target)->getJson("/game/{$code}/peek-status")->assertJson(['peek' => true]);
        $this->asStudent($other)->getJson("/game/{$code}/peek-status")->assertJson(['peek' => false]);

        // Murid lain tidak bisa menyisipkan frame
        $this->asStudent($other)->postJson("/game/{$code}/peek-frame", ['image' => self::FRAME])->assertJson(['peek' => false]);

        $this->asStudent($target)->postJson("/game/{$code}/peek-frame", ['image' => self::FRAME, 'width' => 480, 'height' => 270])
            ->assertOk()->assertJson(['peek' => true]);

        $this->app['session']->flush();
        $this->actingAs($this->owner)->getJson(route('session.peek_frame', ['room_code' => $code]))
            ->assertOk()
            ->assertJsonPath('peek_target', $target->id)
            ->assertJsonPath('frame.image', self::FRAME)
            ->assertJsonPath('frame.seq', 1);

        // Monitor menanyakan "ada frame setelah nomor 1?": belum ada → tanpa gambar (hemat data)
        $this->actingAs($this->owner)->getJson(route('session.peek_frame', ['room_code' => $code]).'?since=1')
            ->assertJsonPath('frame.unchanged', true)
            ->assertJsonPath('frame.image', null);

        // Frame baru → nomor naik dan gambar dikirim lagi
        $this->asStudent($target)->postJson("/game/{$code}/peek-frame", ['image' => self::FRAME])->assertOk();
        $this->app['session']->flush();
        $this->actingAs($this->owner)->getJson(route('session.peek_frame', ['room_code' => $code]).'?since=1')
            ->assertJsonPath('frame.seq', 2)
            ->assertJsonPath('frame.unchanged', false)
            ->assertJsonPath('frame.image', self::FRAME);

        // Data bukan gambar ditolak (disimpan tanpa gambar)
        $this->asStudent($target)->postJson("/game/{$code}/peek-frame", ['image' => 'javascript:alert(1)'])->assertOk();
        $this->app['session']->flush();
        $this->actingAs($this->owner)->getJson(route('session.peek_frame', ['room_code' => $code]))
            ->assertJsonPath('frame.image', null);

        // Berhenti mengintip
        $this->actingAs($this->owner)->postJson(route('session.peek', ['room_code' => $code]), ['participant_id' => null])->assertOk();
        $this->asStudent($target)->getJson("/game/{$code}/peek-status")->assertJson(['peek' => false]);
    }

    public function test_peek_rejects_unknown_student_and_non_participants(): void
    {
        $session = $this->gameSession('ular_tangga', '520004');
        $foreign = $this->gameSession('ular_tangga', '520005');
        $outsider = SessionParticipant::create(['game_session_id' => $foreign->id, 'student_name' => 'Luar', 'score' => 0]);

        $this->actingAs($this->owner)->postJson(route('session.peek', ['room_code' => $session->room_code]), ['participant_id' => $outsider->id])
            ->assertStatus(404);

        $this->app['auth']->forgetGuards();
        $this->getJson("/game/{$session->room_code}/peek-status")->assertStatus(403);
    }

    public function test_shared_world_games_put_host_in_spectator_mode(): void
    {
        $session = $this->gameSession('tarik_tambang', '520006', 'pvp_kelompok');
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Eka', 'score' => 0, 'team' => 1]);

        $hostHtml = $this->actingAs($this->owner)->get("/game/{$session->room_code}/play")->assertOk()->getContent();
        $this->assertStringContainsString('const IS_SPECTATOR = true;', $hostHtml);

        $studentHtml = $this->asStudent($student)->get("/game/{$session->room_code}/play")->assertOk()->getContent();
        $this->assertStringContainsString('const IS_SPECTATOR = false;', $studentHtml);
    }
}
