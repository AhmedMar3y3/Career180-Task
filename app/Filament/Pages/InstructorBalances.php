<?php

namespace App\Filament\Pages;

use App\Models\InstructorBalance;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class InstructorBalances extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|UnitEnum|null $navigationGroup = 'Instructor Revenue';

    protected static ?string $navigationLabel = 'Balances';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'instructor-balances';

    protected string $view = 'filament.pages.instructor-balances';

    public function getTitle(): string
    {
        return 'Instructor Balances';
    }

    public function navItems(): array
    {
        return [
            ['label' => 'Overview', 'url' => route('filament.admin.pages.instructor-revenue'), 'active' => false],
            ['label' => 'Balances', 'url' => route('filament.admin.pages.instructor-balances'), 'active' => true],
            ['label' => 'Payouts', 'url' => route('filament.admin.pages.payout-history'), 'active' => false],
        ];
    }

    public function balances(): Collection
    {
        return InstructorBalance::query()
            ->with('instructor')
            ->orderByDesc('available_cents')
            ->get();
    }

    public function money(int $cents, string $currency = 'USD'): string
    {
        return sprintf('%s %s', $currency, number_format($cents / 100, 2));
    }
}
