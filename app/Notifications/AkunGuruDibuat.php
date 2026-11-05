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
            ->greeting('Assalamu\'alaikum, '.$notifiable->name.'!')
            ->line('Admin sekolah telah membuatkan akun QuizMaster SMP Islam Parung untuk Anda, hasil kolaborasi SMP Islam Parung & Universitas Pamulang.')
            ->line('Email untuk masuk: '.$notifiable->email)
            ->action('Buat kata sandi', $url)
            ->line('Tautan ini berlaku 7 hari. Setelah kata sandi dibuat, Anda bisa langsung masuk.')
            ->line('Jika tautan kedaluwarsa, pakai menu "Lupa kata sandi?" di halaman masuk atau minta admin mengirim ulang.')
            ->salutation('Salam, Tim QuizMaster SMP Islam Parung');
    }
}
