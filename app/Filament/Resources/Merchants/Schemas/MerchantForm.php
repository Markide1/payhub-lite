<?php

namespace App\Filament\Resources\Merchants\Schemas;

use App\Models\User;
use App\Payments\Enums\MerchantStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MerchantForm
{
    /** Status and return hosts are the Payhub team's decisions. A merchant user cannot change them. */
    private static function isOperator(): bool
    {
        return auth()->user() instanceof User && auth()->user()->isOperator();
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Business')
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('contact_email')
                        ->label('Contact email')
                        ->email()
                        ->required()
                        ->maxLength(190),
                    Select::make('status')
                        ->visible(fn (): bool => self::isOperator())
                        ->dehydrated(fn (): bool => self::isOperator())
                        ->options(MerchantStatus::class)
                        ->required()
                        ->default(MerchantStatus::Active->value)
                        ->helperText('A suspended merchant cannot create payments or use its API keys.'),
                ])
                ->columns(2),
            Section::make('Hosted pages')
                ->schema([
                    TagsInput::make('allowed_return_hosts')
                        ->visible(fn (): bool => self::isOperator())
                        ->dehydrated(fn (): bool => self::isOperator())
                        ->label('Return hosts')
                        ->placeholder('shop.example.com')
                        ->helperText('Hosts a payment may send the payer back to. Type a host and press Enter. HTTPS only.')
                        ->nestedRecursiveRules(['max:190']),
                ]),
        ]);
    }
}
