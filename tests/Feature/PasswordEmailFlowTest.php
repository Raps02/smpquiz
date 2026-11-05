<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AkunGuruDibuat;
use App\Notifications\ResetKataSandi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Lupa kata sandi & akun guru baru lewat email (Gmail guru), dikirim via API Brevo.
 */
class PasswordEmailFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_sends_link_without_revealing_registered_emails(): void
    {
        Notification::fake();
        $guru = User::factory()->create(['role' => 'guru', 'email' => 'bu.siti@gmail.com']);

        $this->post(route('password.email'), ['email' => 'Bu.Siti@gmail.com'])
            ->assertRedirect()->assertSessionHas('status');
        Notification::assertSentTo($guru, ResetKataSandi::class);

        // Email tidak terdaftar: pesan yang sama, tanpa email terkirim.
        $this->post(route('password.email'), ['email' => 'orang.lain@gmail.com'])
            ->assertRedirect()->assertSessionHas('status');
        Notification::assertSentTimes(ResetKataSandi::class, 1);
    }

    public function test_reset_link_sets_new_password_and_clears_forced_change(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $guru->forceFill(['must_change_password' => true])->save();
        $token = Password::broker('users')->createToken($guru);

        $this->get(route('password.reset', ['token' => $token, 'email' => $guru->email]))
            ->assertOk()->assertSee('Atur ulang kata sandi');

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $guru->email,
            'password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect(route('login'));

        $guru->refresh();
        $this->assertTrue(Hash::check('SandiBaru123', $guru->password));
        $this->assertFalse((bool) $guru->must_change_password);
    }

    public function test_admin_creates_teacher_without_password_and_invite_link_lasts_seven_days(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Pak Budi', 'email' => 'pak.budi@gmail.com', 'role' => 'guru',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHas('success');

        $guru = User::where('email', 'pak.budi@gmail.com')->firstOrFail();
        $token = null;
        Notification::assertSentTo($guru, AkunGuruDibuat::class, function (AkunGuruDibuat $n) use (&$token) {
            $token = $n->token;

            return true;
        });
        auth()->logout();

        // 2 hari kemudian: tautan akun baru masih berlaku (broker "invites" = 7 hari)...
        $this->travel(2)->days();
        $this->get(route('password.reset', ['token' => $token, 'email' => $guru->email, 'akun' => 1]))
            ->assertOk()->assertSee('Buat kata sandi');
        // ...tetapi tidak bisa dipakai sebagai tautan lupa sandi biasa (60 menit).
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $guru->email, 'password' => 'GuruBaru123', 'password_confirmation' => 'GuruBaru123',
        ])->assertSessionHasErrors('email');

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $guru->email, 'akun' => 1,
            'password' => 'GuruBaru123', 'password_confirmation' => 'GuruBaru123',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('GuruBaru123', $guru->fresh()->password));

        // Setelah 8 hari tautan baru (dikirim ulang) kedaluwarsa.
        $token2 = Password::broker('invites')->createToken($guru->fresh());
        $this->travel(8)->days();
        $this->post(route('password.update'), [
            'token' => $token2, 'email' => $guru->email, 'akun' => 1,
            'password' => 'Lagi12345', 'password_confirmation' => 'Lagi12345',
        ])->assertSessionHasErrors('email');
    }

    public function test_import_and_resend_send_account_emails(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $res = $this->actingAs($admin)->postJson(route('admin.users.import'), ['rows' => [
            ['row' => 2, 'name' => 'Guru Satu', 'email' => 'satu@gmail.com', 'password' => '', 'subjects' => ''],
            ['row' => 3, 'name' => 'Guru Dua', 'email' => 'dua@gmail.com', 'password' => '', 'subjects' => ''],
        ]])->assertOk();
        $this->assertSame([true, true], array_column($res->json('created'), 'emailed'));
        Notification::assertSentTimes(AkunGuruDibuat::class, 2);

        $satu = User::where('email', 'satu@gmail.com')->first();
        $this->actingAs($admin)->post(route('admin.users.send_invite', $satu))->assertSessionHas('success');
        Notification::assertSentTimes(AkunGuruDibuat::class, 3);

        // Guru biasa tidak bisa memicu pengiriman email akun.
        $guru = User::factory()->create(['role' => 'guru']);
        $this->actingAs($guru)->post(route('admin.users.send_invite', $satu))->assertRedirect(route('dashboard'));
        Notification::assertSentTimes(AkunGuruDibuat::class, 3);
    }

    public function test_failed_email_does_not_cancel_account_creation(): void
    {
        config(['mail.default' => 'brevo', 'mail.mailers.brevo.key' => null]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Bu Rina', 'email' => 'bu.rina@gmail.com', 'role' => 'guru',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['email' => 'bu.rina@gmail.com']);
    }

    public function test_brevo_transport_posts_to_api_with_key(): void
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);
        config([
            'mail.default' => 'brevo',
            'mail.mailers.brevo.key' => 'kunci-uji',
            'mail.from.address' => 'quizmaster.sekolah@gmail.com',
            'mail.from.name' => 'QuizMaster',
        ]);
        $guru = User::factory()->create(['email' => 'guru.uji@gmail.com', 'name' => 'Guru Uji']);

        $guru->notify(new ResetKataSandi('tok123'));

        Http::assertSent(function ($request) {
            $body = $request->data();

            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->header('api-key')[0] === 'kunci-uji'
                && $body['to'][0]['email'] === 'guru.uji@gmail.com'
                && $body['sender']['email'] === 'quizmaster.sekolah@gmail.com'
                && str_contains($body['htmlContent'], 'atur-sandi/tok123');
        });
    }

    public function test_login_page_links_to_forgot_password(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false);
    }
}
