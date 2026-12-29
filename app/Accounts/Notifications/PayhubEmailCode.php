<?php

namespace App\Accounts\Notifications;

use Filament\Auth\MultiFactor\Email\Notifications\VerifyEmailAuthentication;
use Illuminate\Notifications\Messages\MailMessage;

/** The sign-in code for email two-factor authentication. */
class PayhubEmailCode extends VerifyEmailAuthentication
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your sign-in code for '.config('payhub.brand'))
            ->markdown('mail.auth.email-code', [
                'code' => $this->code,
                'minutes' => $this->codeExpiryMinutes,
            ]);
    }
}
