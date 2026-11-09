<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Ganti email lewat formulir khusus, sakelar ganti soal otomatis/manual, tombol Tutup sesi di lobi,
 * dan panel status jawaban di layar guru.
 */
class HostQuizControlsTest extends TestCase
{
    use RefreshDatabase;

    private function guru(): User
    {
        return User::factory()->create(['role' => 'guru', 'email' => 'guru@gmail.com', 'password' => Hash::make('rahasia123')]);
    }

    private function sesi(User $g, string $type = 'kuis', string $mode = 'individu'): GameSession
    {
        return GameSession::create([
            'user_id' => $g->id, 'quiz_title' => 'Kuis Uji', 'room_code' => (string) random_int(100000, 999999),
            'session_type' => $type, 'mode' => $mode, 'status' => 'waiting', 'settings' => [],
            'questions_data' => [['pertanyaan' => 'Soal?', 'pilihan' => [['kode' => 'A', 'teks' => 'Ya', 'benar' => true], ['kode' => 'B', 'teks' => 'Tidak']], 'jawaban' => 0]],
        ]);
    }

    public function test_change_email_requires_password_and_confirmation(): void
    {
        $g = $this->guru();

        // kata sandi salah
        $this->actingAs($g)->post(route('settings.email.update'), ['new_email' => 'baru@gmail.com', 'new_email_confirmation' => 'baru@gmail.com', 'email_current_password' => 'salah'])
            ->assertSessionHasErrors('email_current_password');
        // ulangan tidak sama
        $this->actingAs($g)->post(route('settings.email.update'), ['new_email' => 'baru@gmail.com', 'new_email_confirmation' => 'beda@gmail.com', 'email_current_password' => 'rahasia123'])
            ->assertSessionHasErrors('new_email');
        // sudah dipakai akun lain
        User::factory()->create(['email' => 'terpakai@gmail.com']);
        $this->actingAs($g)->post(route('settings.email.update'), ['new_email' => 'terpakai@gmail.com', 'new_email_confirmation' => 'terpakai@gmail.com', 'email_current_password' => 'rahasia123'])
            ->assertSessionHasErrors('new_email');
        $this->assertSame('guru@gmail.com', $g->fresh()->email);

        // benar
        $this->actingAs($g)->post(route('settings.email.update'), ['new_email' => 'Baru@Gmail.com', 'new_email_confirmation' => 'Baru@Gmail.com', 'email_current_password' => 'rahasia123'])
            ->assertRedirect(route('settings.index'))->assertSessionHas('success');
        $this->assertSame('baru@gmail.com', $g->fresh()->email);
    }

    public function test_settings_page_shows_email_as_text_with_change_button(): void
    {
        $g = $this->guru();
        $this->actingAs($g)->get(route('settings.index'))->assertOk()
            ->assertSee('id="btnOpenChangeEmail"', false)
            ->assertSee('id="modalChangeEmail"', false)
            ->assertDontSee('name="email"', false);
    }

    public function test_auto_advance_switch_is_saved_and_only_by_owner(): void
    {
        $g = $this->guru();
        $s = $this->sesi($g);

        $this->actingAs($g)->postJson(route('session.auto_advance', $s->room_code), ['auto' => false])
            ->assertOk()->assertJson(['auto_advance' => false]);
        $this->assertFalse($s->fresh()->settings['auto_advance']);

        $other = User::factory()->create(['role' => 'guru']);
        $this->actingAs($other)->postJson(route('session.auto_advance', $s->room_code), ['auto' => true])->assertForbidden();
        $this->assertFalse($s->fresh()->settings['auto_advance']);

        // Layar proyektor guru membaca pengaturan ini
        $s->update(['status' => 'playing']);
        $this->actingAs($g)->get("/game/{$s->room_code}/play")->assertOk()
            ->assertSee('const AUTO_ADVANCE = IS_DEMO || false', false)
            ->assertSee('id="answerStatusBtn"', false);
    }

    public function test_lobby_has_switch_for_quiz_and_close_button_next_to_start(): void
    {
        $g = $this->guru();
        $kuis = $this->sesi($g);
        $this->actingAs($g)->get(route('session.lobby', $kuis->room_code))->assertOk()
            ->assertSee('id="switchAutoAdvance"', false)
            ->assertSee('id="btnCloseSession"', false);

        $game = $this->sesi($g, 'game');
        $kuis->update(['status' => 'finished']);
        $this->actingAs($g)->get(route('session.lobby', $game->room_code))->assertOk()
            ->assertDontSee('id="switchAutoAdvance"', false)
            ->assertSee('id="btnCloseSession"', false);
    }

    public function test_student_page_has_no_answer_status_panel(): void
    {
        $g = $this->guru();
        $s = $this->sesi($g, 'kuis', 'pvp_kelompok');
        $s->update(['status' => 'playing']);
        $p = SessionParticipant::create(['game_session_id' => $s->id, 'student_name' => 'Ani', 'avatar' => 'avatar_cowo_1', 'score' => 0, 'team' => 1]);
        $this->withSession(['participant_id' => $p->id, 'room_code' => $s->room_code, 'student_name' => 'Ani'])
            ->get("/game/{$s->room_code}/play")->assertOk()
            ->assertDontSee('id="answerStatusBtn"', false);
    }
}
