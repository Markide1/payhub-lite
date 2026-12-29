<?php

namespace App\Filament\Pages;

use App\Accounts\Actions\DeleteAccount as DeleteAccountAction;
use App\Models\User;
use App\Payments\Exceptions\RuleViolation;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class DeleteAccount extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'delete-account';

    protected static ?string $title = 'Delete my account';

    public function getSubheading(): ?string
    {
        return 'This permanently removes your name, email, password, two-factor setup and every sign-in session. '
            .'Payment, statement and audit records stay, because the merchant must keep them by law. '
            .'The merchant itself is not deleted.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('delete')
                ->label('Delete my account')
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->requiresConfirmation()
                ->modalHeading('Delete your account?')
                ->modalDescription('This cannot be undone. You will be signed out straight away.')
                ->schema([
                    TextInput::make('password')
                        ->label('Your current password')
                        ->password()
                        ->revealable(false)
                        ->required()
                        ->currentPassword(),
                ])
                ->action(function (): void {
                    /** @var User $user */
                    $user = auth()->user();
                    try {
                        app(DeleteAccountAction::class)->handle($user);
                    } catch (RuleViolation $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();

                        return;
                    }
                    // Do not call Auth::logout(): it saves the user again, which would bring the deleted row back.
                    Auth::guard()->forgetUser();
                    session()->invalidate();
                    session()->regenerateToken();
                    $this->redirect(Filament::getLoginUrl());
                }),
        ];
    }
}
