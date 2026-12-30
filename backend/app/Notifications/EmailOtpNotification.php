<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailOtpNotification extends Notification
{
    public function __construct(
        private readonly string $code,
        private readonly int $expiresInMinutes = 10,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP verifikasi email DinozLink: '.$this->code)
            ->view(
                ['emails.email-otp', 'emails.email-otp-text'],
                [
                    'name' => $notifiable->name,
                    'code' => $this->code,
                    'expiresInMinutes' => $this->expiresInMinutes,
                ]
            );
    }
}
