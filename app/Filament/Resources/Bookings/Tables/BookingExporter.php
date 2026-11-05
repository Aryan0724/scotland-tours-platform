<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Tables;

use App\Domain\Booking\Models\Booking;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/** CSV/Excel export of bookings; needs the data export permission and is logged. */
final class BookingExporter extends Exporter
{
    protected static ?string $model = Booking::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('reference'),
            ExportColumn::make('pickup_at')->label('Pick-up'),
            ExportColumn::make('status')->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('payment_status')->label('Payment')->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('source')->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('customer.name')->label('Customer'),
            ExportColumn::make('customer.email')->label('Email'),
            ExportColumn::make('customer.phone')->label('Phone'),
            ExportColumn::make('pickup_address')->label('From'),
            ExportColumn::make('dropoff_address')->label('To'),
            ExportColumn::make('vehicleType.name')->label('Car'),
            ExportColumn::make('passengers'),
            ExportColumn::make('driver.name')->label('Driver'),
            ExportColumn::make('partner.company_name')->label('Partner'),
            ExportColumn::make('total_pence')->label('Fare (£)')->formatStateUsing(fn (?int $state): string => number_format(($state ?? 0) / 100, 2, '.', '')),
            ExportColumn::make('refunded_pence')->label('Refunded (£)')->formatStateUsing(fn (?int $state): string => number_format(($state ?? 0) / 100, 2, '.', '')),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        activity('security')->causedBy($export->user)->withProperties(['exporter' => 'bookings', 'rows' => $export->successful_rows])->log('Data exported');

        return 'Your bookings export is ready: '.Number::format($export->successful_rows).' '.str('row')->plural($export->successful_rows).'.';
    }
}
