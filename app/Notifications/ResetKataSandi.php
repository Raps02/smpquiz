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
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun QuizMaster SMP Islam Parung Anda.')
            ->action('Atur ulang kata sandi', $url)
            ->line('Tautan ini berlaku 60 menit dan hanya bisa dipakai sekali.')
            ->line('Jika Anda tidak meminta ini, abaikan email ini. Kata sandi Anda tidak berubah.')
            ->salutation('Salam, Tim QuizMaster SMP Islam Parung');
    }
}
