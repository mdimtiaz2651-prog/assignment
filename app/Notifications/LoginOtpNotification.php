<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginOtpNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $code) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Lumen Store login code')
            ->greeting('Hello '.$notifiable->name)
            ->line('Use the code below to sign in to Lumen Store. It expires in five minutes.')
            ->line('**'.$this->code.'**')
            ->line('If you did not request this code, you can ignore this email.');
    }
}
