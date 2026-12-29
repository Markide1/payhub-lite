<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\MerchantOverview;
use App\Filament\Widgets\OperatorOverview;
use App\Models\User;
use Filament\Pages\Dashboard;

/** The front page. Operators see the whole business; a merchant user sees only their own merchant. */
class Home extends Dashboard
{
    /** @return array<class-string> */
    public function getWidgets(): array
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isOperator()
            ? [MerchantOverview::class]
            : [OperatorOverview::class];
    }
}
