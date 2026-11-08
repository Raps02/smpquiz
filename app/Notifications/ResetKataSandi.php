<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email "Lupa kata sandi". Dikirim langsung (bukan antrean): di Render tidak ada queue worker.
 */
class ResetKataSandi extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);

        return (new MailMessage)
            ->subject('Atur ulang kata sandi QuizMaster')
            ->view(['emails.aksi', 'emails.aksi-teks'], [
                'judul' => 'Atur ulang kata sandi',
                'preheader' => 'Tautan untuk membuat kata sandi baru, berlaku 60 menit.',
                'sapaan' => 'Halo, '.rtrim($notifiable->name, '.').'.',
                'paragraf' => ['Kami menerima permintaan untuk mengatur ulang kata sandi akun QuizMaster SMP Islam Parung Anda. Tekan tombol di bawah untuk membuat kata sandi baru.'],
                'info' => ['Akun' => $notifiable->email],
                'tombol' => ['label' => 'Atur ulang kata sandi', 'url' => $url],
                'catatan' => [
                    'Tautan ini berlaku 60 menit dan hanya bisa dipakai sekali.',
                    'Jika Anda tidak meminta ini, abaikan email ini. Kata sandi Anda tidak berubah.',
                ],
            ]);
    }
}
