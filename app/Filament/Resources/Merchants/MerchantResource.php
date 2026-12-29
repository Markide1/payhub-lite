<?php

namespace App\Filament\Resources\Merchants;

use App\Filament\Resources\Merchants\Pages\CreateMerchant;
use App\Filament\Resources\Merchants\Pages\EditMerchant;
use App\Filament\Resources\Merchants\Pages\ListMerchants;
use App\Filament\Resources\Merchants\RelationManagers\ApiKeysRelationManager;
use App\Filament\Resources\Merchants\RelationManagers\ConnectionsRelationManager;
use App\Filament\Resources\Merchants\RelationManagers\TillRowsRelationManager;
use App\Filament\Resources\Merchants\Schemas\MerchantForm;
use App\Filament\Resources\Merchants\Tables\MerchantsTable;
use App\Models\Merchant;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MerchantResource extends Resource
{
    protected static ?string $model = Merchant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Merchant';

    public static function form(Schema $schema): Schema
    {
        return MerchantForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MerchantsTable::configure($table);
    }

    /** Operators see every merchant. A merchant user sees only their own. */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();
        if ($user instanceof User && ! $user->isOperator()) {
            $query->whereKey($user->merchant_id);
        }

        return $query;
    }

    /** Only the Payhub team creates merchants. A merchant gets its account from an invitation. */
    public static function canCreate(): bool
    {
        return auth()->user() instanceof User && auth()->user()->isOperator();
    }

    public static function getRelations(): array
    {
        return [
            ConnectionsRelationManager::class,
            ApiKeysRelationManager::class,
            TillRowsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMerchants::route('/'),
            'create' => CreateMerchant::route('/create'),
            'edit' => EditMerchant::route('/{record}/edit'),
        ];
    }
}
