<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Domain\Pricing\Engine\Money;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;

/**
 * Money is stored in pence and percentages in basis points, but staff type pounds
 * and percentages. These fields convert both ways so nobody has to think about it.
 */
final class Fields
{
    public static function money(string $name, ?string $label = null): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('£')
            ->numeric()
            ->minValue(0)
            ->step(0.01)
            ->formatStateUsing(fn ($state): ?string => $state === null ? null : number_format(((int) $state) / 100, 2, '.', ''))
            ->dehydrateStateUsing(fn ($state): ?int => blank($state) ? null : Money::pounds($state)->pence);
    }

    public static function percent(string $name, ?string $label = null): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->suffix('%')
            ->numeric()
            ->minValue(0)
            ->maxValue(100)
            ->step(0.01)
            ->formatStateUsing(fn ($state): ?string => $state === null ? null : rtrim(rtrim(number_format(((int) $state) / 100, 2, '.', ''), '0'), '.'))
            ->dehydrateStateUsing(fn ($state): ?int => blank($state) ? null : (int) round(((float) $state) * 100));
    }

    public static function moneyColumn(string $name, ?string $label = null): TextColumn
    {
        return TextColumn::make($name)->label($label)->money('GBP', divideBy: 100)->alignEnd();
    }

    /** Shows a percent (bps) or fixed (pence) adjustment, depending on its kind column. */
    public static function adjustmentLabel(string $kind, int $value): string
    {
        return $kind === 'percent'
            ? rtrim(rtrim(number_format($value / 100, 2), '0'), '.').'%'
            : Money::pence($value)->format();
    }
}
