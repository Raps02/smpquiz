<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Akun guru hanya dibuat oleh admin: tidak ada pendaftaran mandiri, kata sandi dari
 * admin wajib diganti saat pertama masuk, dan admin pertama dibuat lewat perintah artisan.
 */
class AccountProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_registration_is_closed(): void
    {
        $this->get('/daftar')->assertRedirect(route('login'));

        $this->post('/daftar', [
            'name' => 'Penyusup',
            'email' => 'penyusup@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertStatus(405);

        $this->assertDatabaseMissing('users', ['email' => 'penyusup@contoh.test']);
    }

    public function test_login_page_has_no_register_link_and_offers_forgot_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Daftar sebagai guru')
            ->assertSee('Lupa kata sandi?')
            ->assertSee('Akun guru dibuat oleh admin sekolah');
    }

    public function test_admin_created_teacher_must_change_password_before_using_the_app(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Bu Sari',
            'email' => 'sari@sekolah.test',
            'role' => 'guru',
            'password' => 'sementara1',
            'password_confirmation' => 'sementara1',
        ])->assertRedirect(route('admin.users.index'));

        $teacher = User::where('email', 'sari@sekolah.test')->firstOrFail();
        $this->assertTrue($teacher->must_change_password);

        // Semua halaman lain diarahkan ke halaman ganti kata sandi.
        $this->actingAs($teacher)->get(route('dashboard'))
            ->assertRedirect(route('settings.index', ['tab' => 'password']));
        $this->actingAs($teacher)->getJson(route('quiz.index'))->assertStatus(403);

        // Halaman ganti kata sandi tetap bisa dibuka.
        $this->actingAs($teacher)->get(route('settings.index'))->assertOk()->assertSee('Kata sandi Anda masih yang diberikan admin');

        // Kata sandi baru tidak boleh sama dengan yang lama.
        $this->actingAs($teacher)->post(route('settings.password.update'), [
            'current_password' => 'sementara1',
            'password' => 'sementara1',
            'password_confirmation' => 'sementara1',
        ])->assertSessionHasErrors('password');

        $this->actingAs($teacher)->post(route('settings.password.update'), [
            'current_password' => 'sementara1',
            'password' => 'milikSari99',
            'password_confirmation' => 'milikSari99',
        ])->assertRedirect(route('settings.index'));

        $teacher->refresh();
        $this->assertFalse($teacher->must_change_password);
        $this->assertTrue(Hash::check('milikSari99', $teacher->password));
        $this->actingAs($teacher)->get(route('dashboard'))->assertOk();
    }

    public function test_admin_password_reset_requires_change_again_but_not_for_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'guru', 'email' => 'budi@sekolah.test']);

        $this->actingAs($admin)->put(route('admin.users.update', $teacher), [
            'name' => $teacher->name,
            'email' => $teacher->email,
            'role' => 'guru',
            'password' => 'resetBaru1',
            'password_confirmation' => 'resetBaru1',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertTrue($teacher->fresh()->must_change_password);

        // Mengubah data tanpa mengisi kata sandi tidak memaksa ganti kata sandi.
        $other = User::factory()->create(['role' => 'guru']);
        $this->actingAs($admin)->put(route('admin.users.update', $other), [
            'name' => 'Nama Baru',
            'email' => $other->email,
            'role' => 'guru',
        ]);
        $this->assertFalse($other->fresh()->must_change_password);

        // Admin mengatur kata sandinya sendiri: tidak perlu dipaksa ganti lagi.
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
            'password' => 'adminBaru1',
            'password_confirmation' => 'adminBaru1',
        ]);
        $this->assertFalse($admin->fresh()->must_change_password);
    }

    public function test_admin_cannot_set_password_shorter_than_eight_characters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Pak Dedi',
            'email' => 'dedi@sekolah.test',
            'role' => 'guru',
            'password' => 'pendek1',
            'password_confirmation' => 'pendek1',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'dedi@sekolah.test']);
    }

    public function test_create_admin_command_creates_first_admin_once(): void
    {
        $this->artisan('app:create-admin', [
            '--name' => 'Admin Sekolah',
            '--email' => 'Admin@Sekolah.test',
            '--password' => 'adminPertama1',
            '--if-none' => true,
            '--must-change' => true,
            '--no-interaction' => true,
        ])->assertSuccessful();

        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue(Hash::check('adminPertama1', $admin->password));

        // Deploy berikutnya: admin sudah ada, jadi tidak membuat akun baru.
        $this->artisan('app:create-admin', [
            '--email' => 'lain@sekolah.test',
            '--password' => 'adminKedua12',
            '--if-none' => true,
            '--no-interaction' => true,
        ])->assertSuccessful();
        $this->assertDatabaseMissing('users', ['email' => 'lain@sekolah.test']);
    }

    public function test_create_admin_command_rejects_short_password(): void
    {
        $this->artisan('app:create-admin', [
            '--email' => 'admin@sekolah.test',
            '--password' => 'pendek',
            '--no-interaction' => true,
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'admin@sekolah.test']);
    }
}
