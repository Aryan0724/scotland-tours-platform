<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Schemas;

use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Drivers\DriverResource;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Journey')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('status')->badge(),
                TextEntry::make('payment_status')->label('Payment')->badge(),
                TextEntry::make('pickup_at')->label('Pick-up')->dateTime('l j F Y, H:i'),
                TextEntry::make('flight_number')->label('Flight')->placeholder('None'),
                TextEntry::make('pickup_address')->label('From'),
                TextEntry::make('dropoff_address')->label('To')->placeholder('By the hour'),
                TextEntry::make('estimate')
                    ->label('Distance and time')
                    ->state(fn (Booking $r): string => $r->hours ? "{$r->hours} hours" : trim(($r->estimated_miles ? "{$r->estimated_miles} miles" : '').($r->estimated_minutes ? " · about {$r->estimated_minutes} min" : ''))),
                TextEntry::make('party')
                    ->label('Party')
                    ->state(fn (Booking $r): string => "{$r->passengers} passengers · {$r->luggage} large cases"),
                TextEntry::make('vehicleType.name')->label('Car'),
                TextEntry::make('returnInfo')
                    ->label('Return')
                    ->state(fn (Booking $r): ?string => $r->returnLeg ? "{$r->returnLeg->reference} on ".$r->returnLeg->pickup_at->format('D j M, H:i') : ($r->outward ? "Return leg of {$r->outward->reference}" : null))
                    ->placeholder('One way'),
                TextEntry::make('flags')->badge()->placeholder('None')->columnSpanFull(),
                TextEntry::make('changes_notice')
                    ->label('Changes')
                    ->badge()
                    ->state(function (Booking $r): ?string {
                        $pending = (int) ($r->getAttribute('pending_change_requests_count') ?? $r->changeRequests()->where('status', ChangeRequestStatus::Pending)->count());
                        if ($pending > 0) {
                            return "{$pending} pending — review in the Change requests tab below";
                        }

                        $approved = (int) ($r->getAttribute('approved_change_requests_count') ?? $r->changeRequests()->where('status', ChangeRequestStatus::Approved)->count());

                        return $approved > 0 ? 'Amended via approved change request' : null;
                    })
                    ->color(fn (Booking $r): string => ((int) ($r->getAttribute('pending_change_requests_count') ?? $r->changeRequests()->where('status', ChangeRequestStatus::Pending)->count())) > 0 ? 'warning' : 'info')
                    ->visible(fn (Booking $r): bool => ((int) ($r->getAttribute('pending_change_requests_count') ?? $r->changeRequests()->where('status', ChangeRequestStatus::Pending)->count())) > 0
                        || ((int) ($r->getAttribute('approved_change_requests_count') ?? $r->changeRequests()->where('status', ChangeRequestStatus::Approved)->count())) > 0)
                    ->columnSpanFull(),
                TextEntry::make('customer_notes')->label('Customer notes')->placeholder('None')->columnSpanFull(),
                TextEntry::make('internal_notes')->label('Internal notes')->placeholder('None')->columnSpanFull(),
            ]),

            Grid::make(1)->columnSpan(1)->schema([
                Section::make('Customer')->schema([
                    TextEntry::make('customer.name')->label('Name')->url(fn (Booking $r): string => CustomerResource::getUrl('view', ['record' => $r->customer_id])),
                    TextEntry::make('customer.phone')->label('Phone')->copyable(),
                    TextEntry::make('customer.email')->label('Email')->copyable(),
                    TextEntry::make('lead_passenger_name')->label('Lead passenger')->placeholder('Same as customer'),
                    TextEntry::make('partner.company_name')->label('Partner')->placeholder('Direct booking'),
                    TextEntry::make('source')->badge(),
                ]),
                Section::make('Driver')->schema([
                    TextEntry::make('driver.name')
                        ->label('Driver')
                        ->placeholder('Needs a driver')
                        ->url(fn (Booking $r): ?string => $r->driver_id ? DriverResource::getUrl('view', ['record' => $r->driver_id]) : null),
                    TextEntry::make('driver.phone')->label('Driver phone')->placeholder('-')->copyable(),
                    TextEntry::make('vehicle.registration')->label('Vehicle')->placeholder('-')
                        ->state(fn (Booking $r): ?string => $r->vehicle?->label()),
                ]),
                Section::make('Fare')->schema([
                    RepeatableEntry::make('fare_lines')
                        ->hiddenLabel()
                        ->state(fn (Booking $r): array => $r->quote_snapshot['lines'] ?? [])
                        ->schema([
                            TextEntry::make('label')->hiddenLabel(),
                            TextEntry::make('amount_pence')->hiddenLabel()->formatStateUsing(fn (int $state): string => Money::pence($state)->format())->alignEnd(),
                        ])
                        ->columns(2)
                        ->contained(false),
                    TextEntry::make('total_pence')->label('Total')->money('GBP', divideBy: 100)->weight('bold')->size('lg'),
                    TextEntry::make('fare_override_reason')
                        ->label('Fare changed by staff')
                        ->visible(fn (Booking $r): bool => $r->fare_override_reason !== null)
                        ->state(fn (Booking $r): string => 'Quoted '.Money::pence($r->quoted_total_pence)->format().'. Reason: '.$r->fare_override_reason),
                    TextEntry::make('paid_pence')->label('Paid')->money('GBP', divideBy: 100),
                    TextEntry::make('balance_due')
                        ->label('Balance due')
                        ->state(fn (Booking $r): string => Money::pence($r->balancePence())->format())
                        ->color('danger')
                        ->weight('bold')
                        ->visible(fn (Booking $r): bool => $r->balancePence() > 0),
                    TextEntry::make('refunded_pence')->label('Refunded')->money('GBP', divideBy: 100)->visible(fn (Booking $r): bool => $r->refunded_pence > 0),
                    TextEntry::make('tax_pence')->label('Includes VAT')->money('GBP', divideBy: 100),
                ]),
            ]),
        ]);
    }
}
