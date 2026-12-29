<?php

namespace App\Filament\Resources\Merchants\Pages;

use App\Accounts\Actions\InviteMerchantUser;
use App\Filament\Resources\Merchants\MerchantResource;
use App\Models\Merchant;
use App\Payments\Exceptions\RuleViolation;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateMerchant extends CreateRecord
{
    protected static string $resource = MerchantResource::class;

    /** The contact gets an invitation to create their own account for this merchant. */
    protected function afterCreate(): void
    {
        /** @var Merchant $merchant */
        $merchant = $this->getRecord();
        try {
            app(InviteMerchantUser::class)->handle($merchant, (string) $merchant->contact_email, auth()->id());
            Notification::make()->title('Invitation sent to '.$merchant->contact_email)->success()->send();
        } catch (RuleViolation $e) {
            Notification::make()->title('Merchant created, but no invitation was sent: '.$e->getMessage())->warning()->send();
        }
    }
}
