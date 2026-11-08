<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email untuk guru yang akunnya baru dibuat admin: tautan "Buat kata sandi" (berlaku 7 hari).
 * Kata sandi tidak pernah dikirim lewat email.
 */
class AkunGuruDibuat extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email, 'akun' => 1]);

        return (new MailMessage)
            ->subject('Akun QuizMaster Anda sudah dibuat')
            ->view(['emails.aksi', 'emails.aksi-teks'], [
                'judul' => 'Akun Anda sudah siap',
                'preheader' => 'Buat kata sandi untuk mulai memakai QuizMaster SMP Islam Parung.',
                'sapaan' => 'Assalamu\'alaikum, '.rtrim($notifiable->name, '.').'.',
                'paragraf' => ['Admin sekolah telah membuatkan akun QuizMaster SMP Islam Parung untuk Anda. Buat kata sandi terlebih dahulu, lalu Anda bisa langsung masuk dan membuat kuis.'],
                'info' => ['Email masuk' => $notifiable->email],
                'tombol' => ['label' => 'Buat kata sandi', 'url' => $url],
                'catatan' => [
                    'Tautan ini berlaku 7 hari dan hanya bisa dipakai sekali.',
                    'Jika tautan kedaluwarsa, pakai menu "Lupa kata sandi?" di halaman masuk atau minta admin mengirim ulang.',
                ],
            ]);
    }
}
