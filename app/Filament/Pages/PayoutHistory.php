<?php

namespace App\Filament\Pages;

use App\Models\Payout;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class PayoutHistory extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|UnitEnum|null $navigationGroup = 'Instructor Revenue';

    protected static ?string $navigationLabel = 'Payouts';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'payout-history';

    protected string $view = 'filament.pages.payout-history';

    public function getTitle(): string
    {
        return 'Payout History';
    }

    public function navItems(): array
    {
        return [
            ['label' => 'Overview', 'url' => route('filament.admin.pages.instructor-revenue'), 'active' => false],
            ['label' => 'Balances', 'url' => route('filament.admin.pages.instructor-balances'), 'active' => false],
            ['label' => 'Payouts', 'url' => route('filament.admin.pages.payout-history'), 'active' => true],
        ];
    }

    public function payouts(): Collection
    {
        return Payout::query()
            ->with('instructor')
            ->latest()
            ->get();
    }

    public function money(int $cents, string $currency = 'USD'): string
    {
        return sprintf('%s %s', $currency, number_format($cents / 100, 2));
    }
}
