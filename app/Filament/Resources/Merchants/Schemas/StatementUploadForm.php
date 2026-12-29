<?php

namespace App\Filament\Resources\Merchants\Schemas;

use App\Models\Merchant;
use App\Models\ProviderConnection;
use App\Payments\Enums\Provider;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;

/** Fields for uploading one Till statement export: which Till it belongs to, and the file itself. */
class StatementUploadForm
{
    /** @return array<int, Component> */
    /** @return list<Select|FileUpload> */
    public static function fields(Merchant $merchant): array
    {
        return [
            Select::make('connection')
                ->label('Till connection')
                ->options(fn (): array => ProviderConnection::query()
                    ->where('merchant_id', $merchant->id)
                    ->where('provider', Provider::TillManual->value)
                    ->pluck('label', 'id')->all())
                ->required(),
            FileUpload::make('statement')
                ->label('Statement export (CSV)')
                ->disk('local')
                ->directory('statement-uploads')
                ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                ->maxSize(5120)
                ->required()
                ->helperText('Export from the M-PESA portal as an auditor. Never ask the merchant for their login.'),
        ];
    }
}
