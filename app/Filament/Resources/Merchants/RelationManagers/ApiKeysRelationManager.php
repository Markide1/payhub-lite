<?php

namespace App\Filament\Resources\Merchants\RelationManagers;

use App\Models\ApiKey;
use App\Payments\Actions\IssueApiKey;
use App\Payments\Actions\RevokeApiKey;
use App\Payments\Enums\Mode;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ApiKeysRelationManager extends RelationManager
{
    protected static string $relationship = 'apiKeys';

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(80)->placeholder('Shop server'),
            Select::make('mode')
                ->options([Mode::Test->value => 'Test', Mode::Live->value => 'Live'])
                ->required()->default(Mode::Test->value),
            CheckboxList::make('scopes')
                ->options([
                    'payments:read' => 'Read payments',
                    'payments:write' => 'Create and cancel payments',
                ])
                ->default(['payments:read', 'payments:write'])
                ->helperText('Leave both ticked for full access.'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('prefix')->label('Key starts with')->fontFamily('mono'),
                TextColumn::make('mode')->badge(),
                TextColumn::make('scopes')->placeholder('all')->badge(),
                TextColumn::make('last_used_at')->dateTime()->placeholder('never'),
                TextColumn::make('revoked_at')->dateTime()->placeholder('active')
                    ->color('danger'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Issue key')
                    ->using(function (array $data, $livewire): ApiKey {
                        $issued = app(IssueApiKey::class)->handle(
                            $livewire->getOwnerRecord(),
                            Mode::from($data['mode']),
                            $data['name'],
                            $data['scopes'] ?? [],
                            auth()->id(),
                        );
                        // Shown exactly once. Only the hash is stored, so it cannot be recovered later.
                        Notification::make()
                            ->title('Copy this API key now')
                            ->body("It will not be shown again:\n\n{$issued['plain']}")
                            ->persistent()->warning()->send();

                        return $issued['key'];
                    }),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revoke')
                    ->color('danger')
                    ->icon('heroicon-o-no-symbol')
                    ->requiresConfirmation()
                    ->modalDescription('Any system using this key stops working immediately. This cannot be undone.')
                    ->visible(fn (ApiKey $record): bool => $record->isActive())
                    ->action(fn (ApiKey $record) => app(RevokeApiKey::class)->handle($record, auth()->id())),
            ]);
    }
}
