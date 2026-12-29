<?php

namespace App\Filament\Resources\Merchants\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MerchantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('public_id')
                    ->label('ID')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('contact_email')
                    ->searchable(),
                TextColumn::make('connections_count')
                    ->counts('connections')
                    ->label('Connections'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
