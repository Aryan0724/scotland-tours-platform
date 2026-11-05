<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers;

use App\Domain\Customer\Models\Customer;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

final class CustomerExporter extends Exporter
{
    protected static ?string $model = Customer::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name'),
            ExportColumn::make('email'),
            ExportColumn::make('phone'),
            ExportColumn::make('company'),
            ExportColumn::make('country'),
            ExportColumn::make('tags')->formatStateUsing(fn ($state): string => implode(', ', (array) $state)),
            ExportColumn::make('marketing_opt_in')->label('Marketing opt-in')->formatStateUsing(fn ($state): string => $state ? 'Yes' : 'No'),
            ExportColumn::make('bookings_count')->label('Bookings')->counts('bookings'),
            ExportColumn::make('created_at')->label('Customer since'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        activity('security')->causedBy($export->user)->withProperties(['exporter' => 'customers', 'rows' => $export->successful_rows])->log('Data exported');

        return 'Your customer export is ready: '.Number::format($export->successful_rows).' '.str('row')->plural($export->successful_rows).'.';
    }
}
