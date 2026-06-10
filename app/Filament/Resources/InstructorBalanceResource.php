<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InstructorBalanceResource\Pages;
use App\Models\InstructorBalance;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InstructorBalanceResource extends Resource
{
    protected static ?string $model = InstructorBalance::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Instructor Revenue';

    protected static ?string $navigationLabel = 'Balances';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('instructor.name')
                    ->label('Instructor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('currency')
                    ->badge()
                    ->sortable(),
                TextColumn::make('earned_cents')
                    ->label('Earned')
                    ->formatStateUsing(fn (int $state, InstructorBalance $record): string => static::money($state, $record->currency))
                    ->sortable(),
                TextColumn::make('paid_cents')
                    ->label('Paid')
                    ->formatStateUsing(fn (int $state, InstructorBalance $record): string => static::money($state, $record->currency))
                    ->sortable(),
                TextColumn::make('refunded_cents')
                    ->label('Refunded')
                    ->formatStateUsing(fn (int $state, InstructorBalance $record): string => static::money($state, $record->currency))
                    ->sortable(),
                TextColumn::make('available_cents')
                    ->label('Available')
                    ->formatStateUsing(fn (int $state, InstructorBalance $record): string => static::money($state, $record->currency))
                    ->sortable(),
                TextColumn::make('locked_cents')
                    ->label('Locked')
                    ->formatStateUsing(fn (int $state, InstructorBalance $record): string => static::money($state, $record->currency))
                    ->sortable(),
                TextColumn::make('recoverable_cents')
                    ->label('Recoverable')
                    ->formatStateUsing(fn (int $state, InstructorBalance $record): string => static::money($state, $record->currency))
                    ->sortable(),
                TextColumn::make('last_activity_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('available_cents', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstructorBalances::route('/'),
        ];
    }

    private static function money(int $cents, string $currency): string
    {
        return sprintf('%s %s', $currency, number_format($cents / 100, 2));
    }
}
