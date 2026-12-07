<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings;

use App\Domain\Booking\Actions\AssignDriver;
use App\Domain\Booking\Actions\CancelBooking;
use App\Domain\Booking\Actions\ChangeFare;
use App\Domain\Booking\Actions\RefundBooking;
use App\Domain\Booking\Actions\TransitionBooking;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\CancelledBy;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Domain\Payments\Actions\SendPaymentLink;
use App\Domain\Pricing\Engine\Money;
use App\Models\User;
use App\Settings\IntegrationSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\HtmlString;

/**
 * The booking actions from the admin guide (section 5), shared by the table and the
 * booking page. Visibility follows the BookingPolicy, so each role only sees what it may do.
 */
final class BookingActions
{
    public static function assignDriver(): Action
    {
        return Action::make('assignDriver')
            ->label(fn (Booking $record): string => $record->driver_id ? 'Change driver' : 'Assign driver')
            ->icon(Heroicon::OutlinedTruck)
            ->color('primary')
            ->authorize(fn (Booking $record): bool => auth()->user()->can('assignDriver', $record))
            ->modalHeading(fn (Booking $record): string => "Assign a driver to {$record->reference}")
            ->modalDescription(fn (Booking $record): string => $record->pickup_at->format('D j M, H:i').' · '.$record->journeyLabel().' · '.$record->passengers.' passengers')
            ->schema([
                Select::make('driver_id')
                    ->label('Driver')
                    ->options(fn (): array => Driver::query()->active()->with('vehicle')->orderBy('first_name')->get()->mapWithKeys(fn (Driver $d): array => [$d->id => $d->name.($d->vehicle ? " · {$d->vehicle->registration}" : '')])->all())
                    ->searchable()
                    ->required()
                    ->live(),
                Select::make('vehicle_id')
                    ->label('Vehicle')
                    ->helperText("Leave empty to use the driver's usual vehicle.")
                    ->options(fn (): array => Vehicle::query()->where('status', 'active')->get()->mapWithKeys(fn (Vehicle $v): array => [$v->id => $v->label()])->all())
                    ->searchable()
                    ->live(),
                TextEntry::make('checks')
                    ->label('Checks')
                    ->state(function (Get $get, Booking $record): HtmlString|string {
                        if (! $get('driver_id')) {
                            return 'Choose a driver to check documents, capacity and clashes.';
                        }

                        $driver = Driver::query()->find($get('driver_id'));
                        $vehicle = $get('vehicle_id') ? Vehicle::query()->find($get('vehicle_id')) : null;
                        $result = app(AssignDriver::class)->check($record, $driver, $vehicle);

                        $lines = array_merge(
                            array_map(fn (string $p): string => '<li style="color:var(--danger-600)">✕ '.e($p).'</li>', $result->blocking),
                            array_map(fn (string $w): string => '<li style="color:var(--warning-600)">! '.e($w).'</li>', $result->warnings),
                        );

                        return new HtmlString($lines === [] ? '<span style="color:var(--success-600)">✓ All checks passed.</span>' : '<ul>'.implode('', $lines).'</ul>');
                    }),
            ])
            ->action(function (array $data, Booking $record): void {
                try {
                    $driver = Driver::query()->findOrFail($data['driver_id']);
                    $vehicle = isset($data['vehicle_id']) ? Vehicle::query()->find($data['vehicle_id']) : null;
                    $result = app(AssignDriver::class)->handle($record, $driver, self::user(), $vehicle);

                    Notification::make()
                        ->success()
                        ->title("{$driver->name} assigned to {$record->reference}")
                        ->body($result->warnings !== [] ? implode(' ', $result->warnings) : 'The driver has been notified.')
                        ->send();
                } catch (BookingRuleViolation $exception) {
                    self::fail($exception);
                }
            });
    }

    public static function unassignDriver(): Action
    {
        return Action::make('unassignDriver')
            ->label('Remove driver')
            ->icon(Heroicon::OutlinedUserMinus)
            ->color('gray')
            ->requiresConfirmation()
            ->authorize(fn (Booking $record): bool => auth()->user()->can('assignDriver', $record) && $record->driver_id !== null && $record->status !== BookingStatus::Confirmed)
            ->action(function (Booking $record): void {
                app(TransitionBooking::class)->handle($record, BookingStatus::Confirmed, self::user(), 'Driver removed');
                Notification::make()->success()->title('Driver removed. The job needs a driver again.')->send();
            });
    }

    public static function confirm(): Action
    {
        return Action::make('confirm')
            ->label('Confirm booking')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('Use this for enquiries you have approved or bookings paid by another method.')
            ->authorize(fn (Booking $record): bool => $record->status === BookingStatus::Pending && auth()->user()->can('update', $record))
            ->action(function (Booking $record): void {
                app(TransitionBooking::class)->handle($record, BookingStatus::Confirmed, self::user(), 'Confirmed by staff');
                Notification::make()->success()->title('Booking confirmed. The customer has been sent their confirmation.')->send();
            });
    }

    public static function changeFare(): Action
    {
        return Action::make('changeFare')
            ->label('Change fare')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning')
            ->authorize(fn (Booking $record): bool => auth()->user()->can('changeFare', $record))
            ->fillForm(fn (Booking $record): array => ['total' => number_format($record->total_pence / 100, 2, '.', '')])
            ->schema([
                TextInput::make('total')->label('New fare')->prefix('£')->numeric()->minValue(0)->required(),
                Textarea::make('reason')->label('Reason')->helperText('Required. Saved in the activity log with your name.')->required()->maxLength(255),
            ])
            ->action(function (array $data, Booking $record): void {
                try {
                    app(ChangeFare::class)->handle($record, Money::pounds($data['total'])->pence, $data['reason'], self::user());
                    Notification::make()->success()->title('Fare changed to '.Money::pounds($data['total'])->format())->send();
                } catch (BookingRuleViolation $exception) {
                    self::fail($exception);
                }
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label(fn (Booking $record): string => auth()->user()->can('cancel', $record) ? 'Cancel booking' : 'Request cancellation')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->authorize(fn (Booking $record): bool => auth()->user()->can('cancel', $record) || auth()->user()->can('requestCancellation', $record))
            ->modalHeading(fn (Booking $record): string => "Cancel {$record->reference}?")
            ->schema(fn (Booking $record): array => [
                TextEntry::make('policy')
                    ->label('Cancellation policy')
                    ->state(function () use ($record): string {
                        $outcome = app(CancelBooking::class)->preview($record);

                        return $outcome->summary().' Refund due: '.Money::pence($outcome->refundPence)->format().'.';
                    }),
                Select::make('cancelled_by')->label('Cancelled by')->options(CancelledBy::options())->default(CancelledBy::Customer->value)->required(),
                Textarea::make('reason')->label('Reason')->required()->maxLength(255),
                Toggle::make('refund_now')
                    ->label('Refund now')
                    ->helperText('Sends the refund back through the payment provider.')
                    ->default(true)
                    ->visible(fn (): bool => auth()->user()->can('refund', $record)),
                TextInput::make('refund_override')
                    ->label('Refund a different amount')
                    ->prefix('£')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue($record->refundablePence() / 100)
                    ->visible(fn (Get $get): bool => (bool) $get('refund_now') && auth()->user()->can('refund', $record)),
            ])
            ->action(function (array $data, Booking $record): void {
                $user = self::user();

                if (! $user->can('cancel', $record)) {
                    // Booking agents and support staff can only request a cancellation.
                    $record->forceFill(['internal_notes' => trim(($record->internal_notes ?? '')."\n[Cancellation requested by {$user->name}: {$data['reason']}]")])->save();
                    activity('booking')->performedOn($record)->causedBy($user)->withProperties(['reason' => $data['reason']])->log('Cancellation requested');
                    Notification::make()->success()->title('Cancellation requested. A manager will review it.')->send();

                    return;
                }

                try {
                    $outcome = app(CancelBooking::class)->handle(
                        $record,
                        CancelledBy::from($data['cancelled_by']),
                        $data['reason'],
                        $user,
                        refundNow: (bool) ($data['refund_now'] ?? false),
                        refundOverridePence: filled($data['refund_override'] ?? null) ? Money::pounds($data['refund_override'])->pence : null,
                    );
                    Notification::make()->success()->title("{$record->reference} cancelled")->body($outcome->summary())->send();
                } catch (BookingRuleViolation $exception) {
                    self::fail($exception);
                }
            });
    }

    public static function refund(): Action
    {
        return Action::make('refund')
            ->label('Refund')
            ->icon(Heroicon::OutlinedReceiptRefund)
            ->color('warning')
            ->authorize(fn (Booking $record): bool => auth()->user()->can('refund', $record))
            ->visible(fn (Booking $record): bool => $record->refundablePence() > 0) // nothing paid, nothing to refund
            ->fillForm(fn (Booking $record): array => ['amount' => number_format($record->refundablePence() / 100, 2, '.', '')])
            ->schema(fn (Booking $record): array => [
                TextInput::make('amount')
                    ->label('Amount to refund')
                    ->prefix('£')
                    ->numeric()
                    ->minValue(0.01)
                    ->maxValue($record->refundablePence() / 100)
                    ->helperText('Up to '.Money::pence($record->refundablePence())->format().' can be refunded.')
                    ->required(),
                Textarea::make('reason')->required()->maxLength(255),
            ])
            ->requiresConfirmation()
            ->action(function (array $data, Booking $record): void {
                try {
                    app(RefundBooking::class)->handle($record, Money::pounds($data['amount'])->pence, $data['reason'], self::user());
                    Notification::make()->success()->title('Refunded '.Money::pounds($data['amount'])->format())->send();
                } catch (BookingRuleViolation $exception) {
                    self::fail($exception);
                }
            });
    }

    public static function sendPaymentLink(): Action
    {
        return Action::make('sendPaymentLink')
            ->label('Send payment link')
            ->icon(Heroicon::OutlinedCreditCard)
            ->authorize(fn (Booking $record): bool => auth()->user()->can('sendPaymentLink', $record))
            ->requiresConfirmation()
            ->modalDescription(fn (Booking $record): string => 'Emails and texts '.Money::pence($record->balancePence())->format().' payment link to '.$record->customer->name.'.')
            ->action(function (Booking $record): void {
                try {
                    app(SendPaymentLink::class)->handle($record, self::user());
                    Notification::make()->success()->title('Payment link sent')->send();
                } catch (BookingRuleViolation $exception) {
                    self::fail($exception);
                }
            });
    }

    public static function resendConfirmation(): Action
    {
        return Action::make('resend')
            ->label('Resend email')
            ->icon(Heroicon::OutlinedEnvelope)
            ->authorize(fn (Booking $record): bool => auth()->user()->can('view', $record))
            ->fillForm(fn (Booking $record): array => ['template' => 'booking_confirmed', 'email' => $record->loadMissing('customer')->customer->email])
            ->schema([
                Select::make('template')
                    ->label('Message')
                    ->options(fn (Booking $record): array => array_filter([
                        'booking_confirmed' => 'Booking confirmation (PDF attached)',
                        'payment_receipt' => $record->paid_pence > 0 ? 'Payment receipt (PDF attached)' : null,
                        'trip_reminder' => 'Trip reminder',
                        'driver_assigned' => $record->driver_id ? 'Driver details' : null,
                    ]))
                    ->required(),
                TextInput::make('email')
                    ->label('Send to')
                    ->email()
                    ->required()
                    ->helperText('The customer\'s email. Change it to send a copy somewhere else, for example a travel agent.'),
            ])
            ->action(function (array $data, Booking $record): void {
                $record->loadMissing('customer');
                $to = strtolower(trim((string) $data['email']));
                $notification = new TemplatedNotification($data['template'], $record);

                $to === strtolower((string) $record->customer->email)
                    ? $record->customer->notify($notification)
                    : NotificationFacade::route('mail', $to)->notify($notification);

                activity('booking')->performedOn($record)->causedBy(self::user())->withProperties(['to' => $to])->log("Resent: {$data['template']}");

                $provider = app(IntegrationSettings::class)->mail_provider;
                if ($provider === 'log') {
                    Notification::make()->warning()
                        ->title("Email written to log only (not sent to {$to})")
                        ->body('Configure SMTP, Postmark or Mailgun under Settings → Email and SMS providers to send live emails.')
                        ->persistent()
                        ->send();

                    return;
                }

                Notification::make()->success()->title("Email sent to {$to}")->send();
            });
    }

    private static function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    private static function fail(BookingRuleViolation $exception): void
    {
        Notification::make()->danger()->title('That could not be done')->body($exception->getMessage())->persistent()->send();
    }
}
