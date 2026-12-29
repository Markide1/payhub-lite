<?php

namespace App\Accounts\Notifications;

use Filament\Auth\Notifications\VerifyEmail as FilamentVerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class PayhubVerifyEmail extends FilamentVerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your email for '.config('payhub.brand'))
            ->markdown('mail.auth.verify-email', [
                'name' => (string) ($notifiable->name ?? ''),
                'url' => $this->url,
            ]);
    }
}
