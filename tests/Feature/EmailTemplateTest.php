<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AkunGuruDibuat;
use App\Notifications\ResetKataSandi;
use Tests\TestCase;

/** Email akun memakai template bermerek sekolah (bukan template bawaan Laravel). */
class EmailTemplateTest extends TestCase
{
    public function test_reset_and_invite_emails_use_school_template(): void
    {
        $user = new User(['name' => 'Fadly Ramadhan, S.Pd.', 'email' => 'fadly@gmail.com']);

        $reset = (string) (new ResetKataSandi('abc123'))->toMail($user)->render();
        $this->assertStringContainsString('logosmp.png', $reset);
        $this->assertStringContainsString('logo-unpam.png', $reset);
        $this->assertStringContainsString('Atur ulang kata sandi', $reset);
        $this->assertStringContainsString('Halo, Fadly Ramadhan, S.Pd.<', $reset); // tanpa titik ganda
        $this->assertStringContainsString('/atur-sandi/abc123', $reset);
        $this->assertStringNotContainsString('laravel.com', $reset);

        $akun = (string) (new AkunGuruDibuat('xyz789'))->toMail($user)->render();
        $this->assertStringContainsString('Buat kata sandi', $akun);
        $this->assertStringContainsString('fadly@gmail.com', $akun);
        $this->assertStringContainsString('akun=1', $akun);
    }

    public function test_names_are_escaped_in_html_email(): void
    {
        $user = new User(['name' => '<script>alert(1)</script>', 'email' => 'x@gmail.com']);
        $html = (string) (new ResetKataSandi('t'))->toMail($user)->render();
        $this->assertStringNotContainsString('<script>alert(1)', $html);
    }
}
