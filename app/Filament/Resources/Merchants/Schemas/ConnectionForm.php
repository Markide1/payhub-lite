<?php

namespace App\Filament\Resources\Merchants\Schemas;

use App\Payments\Enums\Mode;
use App\Payments\Enums\Provider;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/** Secret fields are write-only: never prefilled, and blank means "keep what is stored". */
class ConnectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('provider')
                ->options([
                    Provider::Paystack->value => 'Paystack (card and M-PESA checkout)',
                    Provider::DarajaStk->value => 'Safaricom Daraja (M-PESA prompt)',
                    Provider::TillManual->value => 'M-PESA Till (manual statement matching)',
                ])
                ->required()
                ->live(),
            Select::make('mode')
                ->options([Mode::Test->value => 'Test', Mode::Live->value => 'Live'])
                ->required()
                ->default(Mode::Test->value),
            TextInput::make('label')->required()->maxLength(80),
            TextInput::make('till_number')
                ->label('Till number')
                ->visible(fn (Get $get): bool => in_array($get('provider'), [Provider::TillManual->value, Provider::DarajaStk->value], true)),
            TextInput::make('shortcode')
                ->label('Shortcode (Daraja)')
                ->visible(fn (Get $get): bool => $get('provider') === Provider::DarajaStk->value),
            TextInput::make('secret_key')
                ->label('Paystack secret key')
                ->password()->revealable(false)
                ->helperText('Leave blank to keep the stored key.')
                ->visible(fn (Get $get): bool => $get('provider') === Provider::Paystack->value),
            TextInput::make('webhook_signing_secret')
                ->label('Paystack webhook signing secret (optional)')
                ->password()->revealable(false)
                ->visible(fn (Get $get): bool => $get('provider') === Provider::Paystack->value),
            TextInput::make('consumer_key')
                ->label('Daraja consumer key')
                ->password()->revealable(false)
                ->visible(fn (Get $get): bool => $get('provider') === Provider::DarajaStk->value),
            TextInput::make('consumer_secret')
                ->label('Daraja consumer secret')
                ->password()->revealable(false)
                ->visible(fn (Get $get): bool => $get('provider') === Provider::DarajaStk->value),
            TextInput::make('passkey')
                ->label('Daraja passkey')
                ->password()->revealable(false)
                ->visible(fn (Get $get): bool => $get('provider') === Provider::DarajaStk->value),
        ]);
    }
}
