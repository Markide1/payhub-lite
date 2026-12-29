<?php

namespace App\Filament\Widgets;

use App\Models\Merchant;
use App\Models\Payment;
use App\Models\TillTransaction;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Services\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperatorOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $today = Payment::query()->where('status', S::Succeeded->value)->where('succeeded_at', '>=', now()->startOfDay());
        $todayCount = (clone $today)->count();
        $todayTotal = (int) (clone $today)->sum('amount_minor');
        $review = Payment::query()->where('status', S::RequiresReview->value)->count();
        $rows = TillTransaction::query()->whereIn('match_status', ['unmatched', 'ambiguous'])->count();

        return [
            Stat::make('Merchants', Merchant::query()->count())
                ->description(Merchant::query()->where('status', 'suspended')->count().' suspended'),
            Stat::make('Paid today', $todayCount)
                ->description(Money::minor($todayTotal)->format())
                ->color('success'),
            Stat::make('Under review', $review)
                ->color($review > 0 ? 'danger' : 'gray'),
            Stat::make('M-PESA rows to decide', $rows)
                ->color($rows > 0 ? 'warning' : 'gray'),
        ];
    }
}
