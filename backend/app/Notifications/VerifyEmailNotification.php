<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('dinozlink.security.email_verification_expire_minutes', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );

        return (new MailMessage)
            ->subject('Verifikasi email DinozLink')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Klik tombol berikut untuk memverifikasi alamat email akun DinozLink Anda.')
            ->action('Verifikasi email', $url)
            ->line('Tautan ini berlaku selama 60 menit. Abaikan email ini bila Anda tidak membuat akun DinozLink.');
    }
}
