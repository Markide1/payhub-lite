<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/** The profile page, with a clear hint on the email field: changing it needs the current password. */
class EditAccount extends EditProfile
{
    protected function getEmailFormComponent(): Component
    {
        /** @var TextInput $email */
        $email = parent::getEmailFormComponent();

        return $email
            ->helperText('To change your email, also enter your current password below. We then send a link to the new address to confirm it.');
    }
}
