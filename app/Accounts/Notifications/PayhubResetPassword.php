<?php

namespace App\Accounts\Notifications;

use Filament\Auth\Notifications\ResetPassword as FilamentResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** Filament's reset email, in Payhub's wording. Bound in the container, so Filament sends this one. */
class PayhubResetPassword extends FilamentResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset your '.config('payhub.brand').' password')
            ->markdown('mail.auth.reset-password', [
                'name' => (string) ($notifiable->name ?? ''),
                'url' => $this->url,
                'minutes' => (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60),
            ]);
    }
}
