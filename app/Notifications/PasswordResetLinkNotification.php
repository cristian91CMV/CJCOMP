<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetLinkNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = [
            'name' => $notifiable->name,
            'url' => route('password.reset', [
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]),
            'expiration' => config('auth.passwords.users.expire'),
            'appName' => 'CJCOMP',
            'logoPath' => public_path('assets/img/logo-email.png'),
        ];

        return (new MailMessage)
            ->subject('Restablecimiento de contraseña | CJCOMP')
            ->view('emails.password-reset', $data)
            ->text('emails.password-reset-text', $data);
    }
}
