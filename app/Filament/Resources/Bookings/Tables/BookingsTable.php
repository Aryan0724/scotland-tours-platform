<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Tables;

use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Bookings\BookingActions;
use App\Support\Auth\Permission;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** All / New / Unassigned / Upcoming / Completed / Cancelled, with the filters from the admin guide. */
final class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('pickup_at')
            ->columns([
                TextColumn::make('reference')
                    ->searchable()
                    ->copyable()
                    ->weight('semibold')
                    ->description(fn (Booking $r): ?string => $r->isReturnLeg() ? 'Return leg' : null),
                TextColumn::make('pickup_at')
                    ->label('Pick-up')
                    ->dateTime('D j M, H:i')
                    ->sortable()
                    ->description(fn (Booking $r): ?string => $r->flight_number ? "Flight {$r->flight_number}" : null),
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->searchable(['name', 'email', 'phone'])
                    ->description(fn (Booking $r): ?string => $r->customer->phone),
                TextColumn::make('journey')
                    ->label('Journey')
                    ->state(fn (Booking $r): string => $r->journeyLabel())
                    ->wrap()
                    ->limit(70),
                TextColumn::make('vehicleType.name')->label('Car')->toggleable(),
                TextColumn::make('passengers')->label('Pax')->alignCenter()->toggleable(),
                TextColumn::make('driver.name')
                    ->label('Driver')
                    ->placeholder('Needs a driver')
                    ->color(fn (Booking $r): ?string => $r->driver_id === null && $r->status === BookingStatus::Confirmed ? 'danger' : null),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('changes_state')
                    ->label('Changes')
                    ->badge()
                    ->state(function (Booking $r): ?string {
                        $pending = (int) ($r->getAttribute('pending_change_requests_count') ?? 0);
                        if ($pending > 0) {
                            return $pending === 1 ? '1 pending' : "{$pending} pending";
                        }

                        $approved = (int) ($r->getAttribute('approved_change_requests_count') ?? 0);

                        return $approved > 0 ? 'Amended' : null;
                    })
                    ->color(fn (Booking $r): string => ((int) ($r->getAttribute('pending_change_requests_count') ?? 0)) > 0 ? 'warning' : 'info')
                    ->placeholder('-'),
                TextColumn::make('payment_status')->label('Payment')->badge()->toggleable(),
                TextColumn::make('total_pence')
                    ->label('Fare')
                    ->money('GBP', divideBy: 100)
                    ->description(fn (Booking $r): ?string => $r->balancePence() > 0 && $r->paid_pence > 0 ? 'Due: '.Money::pence($r->balancePence())->format() : null)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('source')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('partner.company_name')->label('Partner')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('flags')
                    ->label('Flags')
                    ->state(fn (Booking $r): bool => ($r->flags ?? []) !== [])
                    ->boolean()
                    ->trueIcon('heroicon-o-flag')
                    ->falseIcon('')
                    ->tooltip(fn (Booking $r): ?string => ($r->flags ?? []) !== [] ? implode(', ', $r->flags) : null)
                    ->toggleable(),
            ])
            ->filters([
                Filter::make('pickup_date')
                    ->schema([
                        DatePicker::make('from')->label('Pick-up from'),
                        DatePicker::make('until')->label('Pick-up until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('pickup_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('pickup_at', '<=', $date)))
                    ->columns(2),
                SelectFilter::make('status')->options(BookingStatus::options())->multiple(),
                SelectFilter::make('payment_status')->label('Payment')->options(PaymentStatus::options())->multiple(),
                SelectFilter::make('driver')->relationship('driver', 'first_name')->searchable()->preload(),
                SelectFilter::make('vehicle_type')->label('Car')->relationship('vehicleType', 'name'),
                SelectFilter::make('airport')
                    ->label('Airport')
                    ->relationship('pickupLocation', 'name', fn (Builder $query) => $query->where('type', 'airport')),
                SelectFilter::make('source')->options(BookingSource::options())->multiple(),
                SelectFilter::make('partner')->relationship('partner', 'company_name')->searchable()->preload(),
                TernaryFilter::make('has_driver')
                    ->label('Driver assigned')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('driver_id'),
                        false: fn (Builder $q) => $q->whereNull('driver_id'),
                    ),
                Filter::make('pending_changes')
                    ->label('Pending change requests')
                    ->query(fn (Builder $q): Builder => $q->whereHas('changeRequests', fn (Builder $sub) => $sub->where('status', ChangeRequestStatus::Pending))),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    BookingActions::assignDriver(),
                    EditAction::make(),
                    BookingActions::sendPaymentLink(),
                    BookingActions::resendConfirmation(),
                    BookingActions::cancel(),
                    BookingActions::refund(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(BookingExporter::class)
                        ->visible(fn (): bool => auth()->user()?->can(Permission::DataExport) ?? false),
                ]),
            ])
            ->poll('60s');
    }
}
