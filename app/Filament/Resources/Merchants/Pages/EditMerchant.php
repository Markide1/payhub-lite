<?php

namespace App\Filament\Resources\Merchants\Pages;

use App\Accounts\Actions\InviteMerchantUser;
use App\Filament\Resources\Merchants\MerchantResource;
use App\Models\Merchant;
use App\Models\User;
use App\Payments\Exceptions\RuleViolation;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditMerchant extends EditRecord
{
    protected static string $resource = MerchantResource::class;

    protected function getHeaderActions(): array
    {
        $operator = auth()->user() instanceof User && auth()->user()->isOperator();

        return [
            // Sends the contact a fresh invitation. Any older open invitation for that address stops working.
            Action::make('resendInvitation')
                ->label('Send invitation')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Emails the contact a new link to create their account. Older links for this address stop working.')
                ->visible($operator)
                ->action(function (): void {
                    /** @var Merchant $merchant */
                    $merchant = $this->getRecord();
                    try {
                        app(InviteMerchantUser::class)->handle($merchant, (string) $merchant->contact_email, auth()->id());
                        Notification::make()->title('Invitation sent to '.$merchant->contact_email)->success()->send();
                    } catch (RuleViolation $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
            // Only the Payhub team may delete a merchant.
            DeleteAction::make()->visible($operator),
        ];
    }
}
