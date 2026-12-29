<?php

namespace App\Filament\Resources\Merchants\RelationManagers;

use App\Filament\Resources\Merchants\Schemas\ConnectionForm;
use App\Models\Merchant;
use App\Models\ProviderConnection;
use App\Payments\Actions\SaveConnection;
use App\Payments\Actions\VerifyConnection;
use App\Payments\Exceptions\RuleViolation;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConnectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'connections';

    protected static ?string $recordTitleAttribute = 'label';

    public function form(Schema $schema): Schema
    {
        return ConnectionForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->searchable(),
                TextColumn::make('provider')->badge(),
                TextColumn::make('mode')->badge(),
                TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => $state === 'verified' ? 'success' : 'warning'),
                TextColumn::make('till_number')->label('Till')->placeholder('-'),
                TextColumn::make('public_id')->label('ID')->copyable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(fn (array $data, $livewire) => $this->save($livewire->getOwnerRecord(), null, $data))
                    ->successNotificationTitle('Connection added. Verify it before taking payments.'),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Verify')
                    ->icon('heroicon-o-shield-check')
                    ->requiresConfirmation()
                    ->modalDescription('Makes one harmless call with the stored credentials.')
                    ->action(function (ProviderConnection $record): void {
                        $result = app(VerifyConnection::class)->handle($record, auth()->id());
                        Notification::make()->title($result['message'])
                            ->color($result['ok'] ? 'success' : 'danger')->send();
                    }),
                EditAction::make()
                    ->using(fn (ProviderConnection $record, array $data, $livewire) => $this->save($livewire->getOwnerRecord(), $record, $data)),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws Halt
     */
    private function save(Merchant $merchant, ?ProviderConnection $existing, array $data): ProviderConnection
    {
        try {
            return app(SaveConnection::class)->handle($merchant, $existing, $data, auth()->id());
        } catch (RuleViolation $e) {
            // Show the reason on the page and stop the action without an error page.
            Notification::make()->title($e->getMessage())->danger()->send();

            throw new Halt;
        }
    }
}
