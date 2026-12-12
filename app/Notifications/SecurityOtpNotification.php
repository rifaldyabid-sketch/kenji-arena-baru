<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecurityOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $code,
        private readonly int $expiryMinutes = 5
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode Verifikasi Login (2FA) — Kenji Arena')
            ->greeting('Halo, '.($notifiable->name ?? 'Pengguna').'!')
            ->line('Gunakan kode OTP berikut untuk menyelesaikan proses login akun Kenji Arena Anda:')
            ->line('**'.$this->code.'**')
            ->line("Kode ini hanya berlaku selama {$this->expiryMinutes} menit dan hanya dapat digunakan satu kali.")
            ->line('Jika Anda tidak mencoba login, segera ganti password akun Anda.');
    }
}
