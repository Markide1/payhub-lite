<?php

namespace App\Filament\Resources\Merchants\RelationManagers;

use App\Filament\Resources\Merchants\Schemas\StatementUploadForm;
use App\Models\Merchant;
use App\Models\Payment;
use App\Models\ProviderConnection;
use App\Models\TillTransaction;
use App\Payments\Actions\IgnoreTillRow;
use App\Payments\Actions\ImportStatement;
use App\Payments\Actions\ResolveTillMatch;
use App\Payments\Actions\TillSuggestions;
use App\Payments\Exceptions\RuleViolation;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

/** Statement rows that nobody has claimed yet, with a decision for each. */
class TillRowsRelationManager extends RelationManager
{
    protected static string $relationship = 'tillTransactions';

    protected static ?string $title = 'M-PESA Till statement';

    protected static ?string $recordTitleAttribute = 'receipt_reference';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->whereIn('match_status', ['unmatched', 'ambiguous'])->orderBy('paid_at'))
            ->emptyStateHeading('Nothing waiting')
            ->emptyStateDescription('Import a statement to see rows that need a decision.')
            ->columns([
                TextColumn::make('receipt_reference')->label('Receipt')->copyable()->searchable(),
                TextColumn::make('amount_minor')->label('KES')
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2)),
                TextColumn::make('paid_at')->label('Paid (UTC)')->dateTime(),
                TextColumn::make('payer_phone_masked')->label('Phone')->placeholder('-'),
                TextColumn::make('match_status')->label('Status')->badge()
                    ->color(fn (string $state): string => $state === 'ambiguous' ? 'warning' : 'gray'),
                TextColumn::make('suggestions')->label('Could be')
                    ->state(fn (TillTransaction $record): string => app(TillSuggestions::class)->for($record)->pluck('public_id')->implode(', ') ?: '-'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Import statement')
                    ->schema(StatementUploadForm::fields($this->merchant()))
                    ->action(fn (array $data) => $this->import($data))
                    ->modalSubmitActionLabel('Import'),
            ])
            ->recordActions([
                Action::make('match')
                    ->label('Match to payment')
                    ->icon('heroicon-o-link')
                    ->schema([
                        Select::make('payment')
                            ->label('Payment')
                            ->options(fn (TillTransaction $record) => app(TillSuggestions::class)->for($record)
                                ->mapWithKeys(fn (Payment $p) => [$p->public_id => $p->public_id.' · '.number_format($p->amount_minor / 100, 2)])
                                ->all())
                            ->helperText('Only payments with the same amount, connection and time appear here.')
                            ->required(),
                        TextInput::make('reason')->required()->maxLength(190),
                    ])
                    ->action(function (TillTransaction $record, array $data): void {
                        $payment = Payment::where('public_id', $data['payment'])->firstOrFail();
                        $this->guard(fn () => app(ResolveTillMatch::class)->handle($record, $payment, auth()->id(), $data['reason']));
                    }),
                Action::make('ignore')
                    ->label('Not ours')
                    ->color('gray')
                    ->schema([TextInput::make('reason')->required()->maxLength(190)->placeholder('Cash sale, not via Payhub')])
                    ->action(fn (TillTransaction $record, array $data) => $this->guard(
                        fn () => app(IgnoreTillRow::class)->handle($record, auth()->id(), $data['reason']),
                    )),
            ]);
    }

    /** @param  array<string, mixed>  $data */
    private function import(array $data): void
    {
        /** @var ProviderConnection $connection */
        $connection = ProviderConnection::query()
            ->where('merchant_id', $this->merchant()->getKey())   // never another merchant's Till, even if the request is edited
            ->findOrFail($data['connection']);
        // Filament hands back the stored path as a string, or as a one-item list depending on how the field is set up.
        $stored = is_array($data['statement']) ? (string) reset($data['statement']) : (string) $data['statement'];
        $path = Storage::disk('local')->path($stored);
        $this->guard(function () use ($connection, $path): void {
            $import = app(ImportStatement::class)->handle($connection, $path, auth()->id());
            Notification::make()->title("Imported {$import->rows_new} new row(s) of {$import->rows_total}")->success()->send();
        });
    }

    private function merchant(): Merchant
    {
        /** @var Merchant $merchant */
        $merchant = $this->getOwnerRecord();

        return $merchant;
    }

    /** Shows a refusal on the page instead of an error screen. */
    private function guard(Closure $action): void
    {
        try {
            $action();
        } catch (RuleViolation $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            throw new Halt;
        }
    }
}
