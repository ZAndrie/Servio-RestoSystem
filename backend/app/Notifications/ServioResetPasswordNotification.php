<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ServioResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $token)
    {
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $rawFrontend = (string) config('app.frontend_url', 'http://localhost:5173');
        $firstOrigin = explode(',', $rawFrontend)[0] ?: 'http://localhost:5173';
        $baseUrl = rtrim(trim($firstOrigin), '/');

        $email = method_exists($notifiable, 'getEmailForPasswordReset')
            ? $notifiable->getEmailForPasswordReset()
            : ($notifiable->email ?? '');

        $resetUrl = $baseUrl.'/reset-password?token='.urlencode($this->token).'&email='.urlencode((string) $email);
        $expireMinutes = (int) config('auth.passwords.users.expire', 60);
        $name = isset($notifiable->name) && is_string($notifiable->name) && trim($notifiable->name) !== ''
            ? trim($notifiable->name)
            : 'there';

        return (new MailMessage)
            ->subject('Reset your Servio password')
            ->greeting("Hi {$name},")
            ->line('We received a request to reset the password for your Servio restaurant account.')
            ->action('Reset Password', $resetUrl)
            ->line("This password reset link expires in {$expireMinutes} minutes.")
            ->line('If you did not request a password reset, you can safely ignore this email.');
    }
}
