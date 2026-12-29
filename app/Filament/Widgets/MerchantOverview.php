<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use App\Models\ProviderConnection;
use App\Models\TillTransaction;
use App\Models\User;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Services\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Numbers for one merchant only. The merchant is always the signed-in user's own. */
class MerchantOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $user = auth()->user();
        $merchantId = $user instanceof User ? (int) $user->merchant_id : 0;
        $since = now()->subDays(30);

        $paid = Payment::query()->where('merchant_id', $merchantId)
            ->where('status', S::Succeeded->value)->where('succeeded_at', '>=', $since);
        $paidCount = (clone $paid)->count();
        $paidTotal = (int) (clone $paid)->sum('amount_minor');

        $review = Payment::query()->where('merchant_id', $merchantId)->where('status', S::RequiresReview->value)->count();
        $waiting = Payment::query()->where('merchant_id', $merchantId)->where('status', S::AwaitingReconciliation->value)->count();
        $connections = ProviderConnection::query()->where('merchant_id', $merchantId);
        $verified = (clone $connections)->where('status', 'verified')->count();
        $tillRows = TillTransaction::query()->whereIn('provider_connection_id', (clone $connections)->select('id'))
            ->whereIn('match_status', ['unmatched', 'ambiguous'])->count();

        return [
            Stat::make('Paid (last 30 days)', $paidCount)
                ->description(Money::minor($paidTotal)->format())
                ->color('success'),
            Stat::make('Waiting for an M-PESA statement', $waiting)
                ->description('Customers have sent a receipt code')
                ->color($waiting > 0 ? 'warning' : 'gray'),
            Stat::make('Under review', $review)
                ->description('Your Payhub team is checking these')
                ->color($review > 0 ? 'danger' : 'gray'),
            Stat::make('Connections ready', $verified.' of '.$connections->count())
                ->description($tillRows > 0 ? $tillRows.' statement rows need a decision' : 'Nothing waiting on statements')
                ->color($tillRows > 0 ? 'warning' : 'success'),
        ];
    }
}
