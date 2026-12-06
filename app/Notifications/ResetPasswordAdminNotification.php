<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordAdminNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('admin.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Reset Password Admin - '.config('app.name', 'Kenji Arena'))
            ->greeting('Halo, '.($notifiable->name ?? 'Admin').'!')
            ->line('Kami menerima permintaan untuk mereset password akun admin Anda.')
            ->action('Reset Password Sekarang', $url)
            ->line("Link reset password ini berlaku selama {$expire} menit.")
            ->line('Jika Anda tidak meminta reset password, silakan abaikan email ini.');
    }
}
