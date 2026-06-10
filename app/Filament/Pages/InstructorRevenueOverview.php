<?php

namespace App\Filament\Pages;

use App\Models\InstructorBalance;
use App\Models\Payout;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class InstructorRevenueOverview extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string|UnitEnum|null $navigationGroup = 'Instructor Revenue';

    protected static ?string $navigationLabel = 'Overview';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'instructor-revenue';

    protected string $view = 'filament.pages.instructor-revenue-overview';

    public function navItems(): array
    {
        return [
            ['label' => 'Overview', 'url' => route('filament.admin.pages.instructor-revenue'), 'active' => true],
            ['label' => 'Balances', 'url' => route('filament.admin.pages.instructor-balances'), 'active' => false],
            ['label' => 'Payouts', 'url' => route('filament.admin.pages.payout-history'), 'active' => false],
        ];
    }

    public function getTitle(): string
    {
        return 'Instructor Revenue Ledger';
    }

    public function stats(): array
    {
        return [
            [
                'label' => 'Total earned',
                'value' => $this->money((int) InstructorBalance::query()->sum('earned_cents')),
                'tone' => 'emerald',
            ],
            [
                'label' => 'Available to pay',
                'value' => $this->money((int) InstructorBalance::query()->sum('available_cents')),
                'tone' => 'sky',
            ],
            [
                'label' => 'Already paid',
                'value' => $this->money((int) InstructorBalance::query()->sum('paid_cents')),
                'tone' => 'indigo',
            ],
            [
                'label' => 'Recoverable',
                'value' => $this->money((int) InstructorBalance::query()->sum('recoverable_cents')),
                'tone' => 'rose',
            ],
        ];
    }

    public function topBalances(): Collection
    {
        return InstructorBalance::query()
            ->with('instructor')
            ->orderByDesc('available_cents')
            ->limit(6)
            ->get();
    }

    public function recentPayouts(): Collection
    {
        return Payout::query()
            ->with('instructor')
            ->latest()
            ->limit(6)
            ->get();
    }

    public function money(int $cents, string $currency = 'USD'): string
    {
        return sprintf('%s %s', $currency, number_format($cents / 100, 2));
    }
}
