<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Membuat akun administrator. Karena tidak ada pendaftaran mandiri, perintah ini
 * dipakai untuk membuat admin pertama di server baru.
 *
 * Interaktif:   php artisan app:create-admin
 * Saat deploy:  php artisan app:create-admin --if-none --must-change --name=... --email=... --password=...
 */
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Nama admin}
        {--email= : Email untuk masuk}
        {--password= : Kata sandi (minimal 8 karakter)}
        {--if-none : Lewati tanpa error jika sudah ada akun admin}
        {--must-change : Wajibkan ganti kata sandi saat pertama masuk}';

    protected $description = 'Buat akun administrator sekolah';

    public function handle(): int
    {
        if ($this->option('if-none') && User::where('role', 'admin')->exists()) {
            $this->info('Akun admin sudah ada. Tidak ada yang dibuat.');

            return self::SUCCESS;
        }

        $interactive = $this->input->isInteractive();

        $name = $this->option('name') ?: ($interactive ? $this->ask('Nama admin', 'Administrator Sekolah') : 'Administrator Sekolah');
        $email = $this->option('email') ?: ($interactive ? $this->ask('Email') : null);
        $password = $this->option('password') ?: ($interactive ? $this->secret('Kata sandi (minimal 8 karakter)') : null);

        if ($interactive && ! $this->option('password')) {
            $confirm = $this->secret('Ulangi kata sandi');
            if ($confirm !== $password) {
                $this->error('Kata sandi tidak sama.');

                return self::FAILURE;
            }
        }

        $email = strtolower(trim((string) $email));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ],
            [
                'email.unique' => 'Email ini sudah dipakai akun lain.',
                'password.min' => 'Kata sandi minimal 8 karakter.',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => trim($name),
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);
        $user->forceFill(['must_change_password' => (bool) $this->option('must-change')])->save();

        // Keamanan: kata sandi tidak pernah dicetak ke log.
        $this->info("Akun admin dibuat untuk {$user->email}.");

        return self::SUCCESS;
    }
}
