<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(private readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $frontendUrl = rtrim((string) config('dinozlink.frontend_url'), '/');
        $url = $frontendUrl.'/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);
        $expire = (int) config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject('Reset kata sandi DinozLink')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Kami menerima permintaan reset kata sandi untuk akun DinozLink Anda.')
            ->action('Reset kata sandi', $url)
            ->line("Tautan ini berlaku selama {$expire} menit.")
            ->line('Abaikan email ini bila Anda tidak meminta reset kata sandi.');
    }
}
