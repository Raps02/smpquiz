<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TebakGambarGameTest extends TestCase
{
    use RefreshDatabase;

    public function test_tebak_gambar_preview_view_renders_successfully(): void
    {
        $response = $this->get(route('game.preview', ['game' => 'tebak_gambar']));

        $response->assertStatus(200);
        $response->assertSee('Tebak Gambar RPG');
        $response->assertSee('id="guess-pic"', false);
        $response->assertSee('guess-pic.js');
    }

    public function test_tebak_gambar_state_endpoint_returns_valid_structure(): void
    {
        $response = $this->getJson(route('game.tebak_gambar.state', ['room_code' => 'DEMO99']));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'state' => [
                'status',
                'map' => ['id', 'name', 'w', 'h'],
                'players',
                'npcs',
                'areas',
                'tiles' => ['cols', 'rows'],
            ],
        ]);
    }

    public function test_tebak_gambar_move_endpoint_updates_state(): void
    {
        $response = $this->postJson(route('game.tebak_gambar.move', ['room_code' => 'DEMO99']), [
            'dir' => 'down',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'state',
            'result',
        ]);
    }

    public function test_tebak_gambar_leave_endpoint_clears_encounter(): void
    {
        $response = $this->postJson(route('game.tebak_gambar.leave', ['room_code' => 'DEMO99']));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'state',
            'result' => ['ok'],
        ]);
        $this->assertTrue($response->json('result.ok'));
    }

    public function test_tebak_gambar_tile_endpoint_protects_unrevealed_tiles(): void
    {
        // Unrevealed tile should return 403
        $response = $this->get(route('game.tebak_gambar.tile', [
            'room_code' => 'DEMO99',
            'npc' => 1,
            'index' => 0,
        ]));

        $this->assertEquals(403, $response->getStatusCode());
    }

    public function test_tebak_gambar_appears_in_games_catalog(): void
    {
        $guru = User::factory()->create([
            'role' => 'guru',
        ]);

        $response = $this->actingAs($guru)->get(route('games.index'));

        $response->assertStatus(200);
        $response->assertSee('Tebak Gambar RPG');
        $response->assertSee('data-key="tebak_gambar"', false);
    }

    public function test_tebak_gambar_guess_and_tile_flow(): void
    {
        // Inisialisasi sesi DEMO99
        $this->getJson(route('game.tebak_gambar.state', ['room_code' => 'DEMO99']));

        $state = session('tebak_gambar_demo_DEMO99');
        $this->assertNotNull($state);

        // Simulasi memulai encounter dengan NPC 1
        $npc1 = $state['npcs'][1];
        $picId = $npc1['picture_id'];
        $correctAnswer = $state['pictures'][$picId]['answers'][0];

        $state['players'][1]['encounter'] = [
            'npc' => 1,
            'started_at' => microtime(true) - 10,
            'order' => range(0, 39),
            'locked_until' => 0.0,
        ];
        session(['tebak_gambar_demo_DEMO99' => $state]);

        // Tebakan salah
        $resWrong = $this->postJson(route('game.tebak_gambar.guess', ['room_code' => 'DEMO99']), [
            'text' => 'jawaban_salah_total',
        ]);
        $resWrong->assertStatus(200);
        $this->assertFalse($resWrong->json('result.correct'));

        // Reset lock untuk uji jawaban benar
        $state = session('tebak_gambar_demo_DEMO99');
        $state['players'][1]['encounter']['locked_until'] = 0.0;
        session(['tebak_gambar_demo_DEMO99' => $state]);

        // Tebakan benar
        $resCorrect = $this->postJson(route('game.tebak_gambar.guess', ['room_code' => 'DEMO99']), [
            'text' => $correctAnswer,
        ]);
        $resCorrect->assertStatus(200);
        $this->assertTrue($resCorrect->json('result.correct'));
        $this->assertGreaterThan(0, $resCorrect->json('result.points'));

        // Setelah dipecahkan, kotak gambar boleh diakses penuh (HTTP 200 PNG)
        $tileRes = $this->get(route('game.tebak_gambar.tile', [
            'room_code' => 'DEMO99',
            'npc' => 1,
            'index' => 0,
        ]));
        $tileRes->assertStatus(200);
        $this->assertEquals('image/png', $tileRes->headers->get('Content-Type'));
        $this->assertNotEmpty($tileRes->getContent());
    }
}
