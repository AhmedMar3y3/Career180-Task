<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PayoutResource\Pages;
use BackedEnum;
use App\Models\Payout;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PayoutResource extends Resource
{
    protected static ?string $model = Payout::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|\UnitEnum|null $navigationGroup = 'Instructor Revenue';

    protected static ?string $navigationLabel = 'Payout History';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('Payout')
                    ->sortable(),
                TextColumn::make('instructor.name')
                    ->label('Instructor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('currency')
                    ->badge()
                    ->sortable(),
                TextColumn::make('amount_cents')
                    ->label('Amount')
                    ->formatStateUsing(fn (int $state, Payout $record): string => static::money($state, $record->currency))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (BackedEnum|string $state): string => $state instanceof BackedEnum ? $state->value : $state)
                    ->sortable(),
                TextColumn::make('provider_transfer_id')
                    ->label('Provider Transfer')
                    ->placeholder('Pending'),
                TextColumn::make('locked_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('confirmed_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('failed_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayouts::route('/'),
        ];
    }

    private static function money(int $cents, string $currency): string
    {
        return sprintf('%s %s', $currency, number_format($cents / 100, 2));
    }
}
