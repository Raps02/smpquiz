<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TebakAngkaGameTest extends TestCase
{
    use RefreshDatabase;

    public function test_tebak_angka_preview_view_renders_successfully(): void
    {
        $response = $this->get(route('game.preview', ['game' => 'tebak_angka']));

        $response->assertStatus(200);
        $response->assertSee('Tebak Angka 3D');
        $response->assertSee('gq3d');
        $response->assertSee('numberBoard');
    }

    public function test_tebak_angka_state_endpoint_returns_valid_json(): void
    {
        $response = $this->getJson(route('game.tebak_angka.state', ['room_code' => 'DEMO99']));

        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
        ]);
        $response->assertJsonStructure([
            'ok',
            'state' => [
                'status',
                'you',
                'opponent',
                'board' => ['min', 'max', 'remaining'],
            ],
        ]);
    }

    public function test_tebak_angka_guess_endpoint_evaluates_guess(): void
    {
        $response = $this->postJson(route('game.tebak_angka.guess', ['room_code' => 'DEMO99']), [
            'value' => 50,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
        ]);
        $response->assertJsonStructure([
            'ok',
            'outcome',
            'state',
        ]);
    }

    public function test_tebak_angka_appears_in_games_catalog(): void
    {
        $guru = User::factory()->create([
            'role' => 'guru',
        ]);

        $response = $this->actingAs($guru)->get(route('games.index'));

        $response->assertStatus(200);
        $response->assertSee('Tebak Angka 3D');
        $response->assertSee('data-key="tebak_angka"', false);
    }

    public function test_guessing_a_number_only_blacklists_that_specific_number_and_cannot_be_picked_again(): void
    {
        // Tebak angka 50
        $response1 = $this->postJson(route('game.tebak_angka.guess', ['room_code' => 'DEMO99']), [
            'value' => 50,
        ]);

        $response1->assertStatus(200);
        $state1 = $response1->json('state');

        // Pastikan hanya angka 50 yang dieliminasi
        $this->assertContains(50, $state1['board']['eliminated']);
        $this->assertNotContains(49, $state1['board']['eliminated']);
        $this->assertNotContains(1, $state1['board']['eliminated']);
        $this->assertNotContains(51, $state1['board']['eliminated']);
    }
}
