<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Pages;

use App\Domain\Booking\Actions\RequestBookingChange;
use App\Domain\Booking\Actions\ReviewChangeRequest;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Pricing\Engine\Exceptions\UnquotableJourney;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Concerns\RefreshesRecordAfterActions;
use App\Filament\Resources\Bookings\BookingActions;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\DocumentActions;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewBooking extends ViewRecord
{
    use RefreshesRecordAfterActions;

    protected static string $resource = BookingResource::class;

    public function getTitle(): string
    {
        /** @var Booking $booking */
        $booking = $this->getRecord();

        return "Booking {$booking->reference}";
    }

    protected function getHeaderActions(): array
    {
        return $this->refreshingRecord([
            BookingActions::assignDriver(),
            BookingActions::confirm(),
            $this->changeJourney(),
            EditAction::make()->label('Edit notes'),
            ActionGroup::make([
                BookingActions::unassignDriver(),
                BookingActions::changeFare(),
                BookingActions::sendPaymentLink(),
                BookingActions::resendConfirmation(),
                DocumentActions::confirmation(),
                BookingActions::refund(),
                BookingActions::cancel(),
            ])->label('More')->button(),
        ]);
    }

    /** Staff change time, passengers or car; the fare is recalculated and shown before saving. */
    private function changeJourney(): Action
    {
        return Action::make('changeJourney')
            ->label('Change journey')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->authorize(fn (Booking $record): bool => auth()->user()->can('updateJourney', $record))
            ->fillForm(fn (Booking $record): array => [
                'pickup_at' => $record->pickup_at,
                'passengers' => $record->passengers,
                'vehicle_type_id' => $record->vehicle_type_id,
                'pickup_address' => $record->pickup_address,
                'dropoff_address' => $record->dropoff_address,
            ])
            ->schema([
                DateTimePicker::make('pickup_at')->label('Pick-up')->seconds(false)->native(false)->required(),
                TextInput::make('passengers')->numeric()->minValue(1)->maxValue(16)->required(),
                Select::make('vehicle_type_id')->label('Car')->options(fn (): array => VehicleType::query()->orderBy('sort_order')->pluck('name', 'id')->all())->required(),
                TextInput::make('pickup_address')->label('Pick-up address')->helperText('Address changes need the map position; ask the customer to use "Manage booking" or recreate the booking for a new address.')->disabled(),
                TextInput::make('dropoff_address')->label('Drop-off address')->disabled(),
            ])
            ->action(function (array $data, Booking $record): void {
                /** @var User $user */
                $user = auth()->user();
                $changes = array_filter([
                    'pickup_at' => $data['pickup_at'] !== $record->pickup_at->toDateTimeString() ? $data['pickup_at'] : null,
                    'passengers' => (int) $data['passengers'] !== $record->passengers ? (int) $data['passengers'] : null,
                    'vehicle_type_id' => (int) $data['vehicle_type_id'] !== $record->vehicle_type_id ? (int) $data['vehicle_type_id'] : null,
                ], fn ($v): bool => $v !== null);

                if ($changes === []) {
                    Notification::make()->info()->title('Nothing changed')->send();

                    return;
                }

                try {
                    $request = app(RequestBookingChange::class)->handle($record, $changes, 'staff');
                    app(ReviewChangeRequest::class)->approve($request, $user, 'Changed by staff');
                    $fare = $request->new_total_pence !== null ? ' New fare: '.Money::pence($request->new_total_pence)->format().'.' : '';
                    Notification::make()->success()->title('Journey updated')->body('The customer and driver have been told.'.$fare)->send();
                } catch (BookingRuleViolation|UnquotableJourney $exception) {
                    Notification::make()->danger()->title('That change could not be made')->body($exception->getMessage())->persistent()->send();
                }
            });
    }
}
