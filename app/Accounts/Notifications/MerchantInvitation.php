<?php

namespace App\Accounts\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MerchantInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $merchantName,
        public string $url,
        public int $hours,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('You are invited to '.config('payhub.brand'))
            ->markdown('mail.accounts.invitation', [
                'merchantName' => $this->merchantName,
                'url' => $this->url,
                'hours' => $this->hours,
            ]);
    }
}
