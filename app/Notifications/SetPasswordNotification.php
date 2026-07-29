<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent both when a school is first onboarded (invite) and on a normal
 * forgot-password request. The token comes from Laravel's built-in
 * password broker (password_reset_tokens table), we just point the link
 * at the Next.js frontend instead of a Laravel-rendered view.
 */
class SetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $token,
        public bool $isInvite = false,
        public ?string $schoolSlug = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $frontendUrl = rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');
        $path = $this->schoolSlug ? "/{$this->schoolSlug}/set-password" : '/set-password';
        $url = "{$frontendUrl}{$path}?token={$this->token}&email=" . urlencode($notifiable->getEmailForPasswordReset());

        $message = (new MailMessage)
            ->subject($this->isInvite ? 'Welcome to Sembly — set your password' : 'Reset your Sembly password')
            ->greeting($this->isInvite ? "Welcome, {$notifiable->name}!" : "Hi {$notifiable->name},");

        if ($this->isInvite) {
            $message->line('Your school has been set up on Sembly. Click below to create your password and log in.');
        } else {
            $message->line('You requested a password reset for your Sembly account.');
        }

        return $message
            ->action($this->isInvite ? 'Set your password' : 'Reset password', $url)
            ->line('This link expires in 60 minutes.')
            ->line($this->isInvite ? "If you didn't expect this, you can ignore this email." : "If you didn't request this, you can ignore this email.");
    }
}