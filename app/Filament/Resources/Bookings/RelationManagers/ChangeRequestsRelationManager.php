<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\RelationManagers;

use App\Domain\Booking\Actions\ReviewChangeRequest;
use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingChangeRequest;
use App\Domain\Payments\Actions\SendPaymentLink;
use App\Domain\Pricing\Engine\Money;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Change requests from customers and partners, waiting for staff approval. */
class ChangeRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'changeRequests';

    protected static ?string $title = 'Change requests';

    /** Shown on the record's view page, where Filament makes relation tabs read-only by default. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        if (! $ownerRecord instanceof Booking) {
            return null;
        }

        $pending = $ownerRecord->changeRequests()->where('status', ChangeRequestStatus::Pending)->count();

        return $pending > 0 ? "{$pending} pending" : null;
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return 'warning';
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['booking']))
            ->columns([
                TextColumn::make('created_at')->label('Requested')->since(),
                TextColumn::make('requested_by')->label('By'),
                TextColumn::make('changes')
                    ->label('Changes')
                    ->state(fn (BookingChangeRequest $r): string => collect($r->changes)->map(fn ($v, $k): string => str_replace('_', ' ', (string) $k).': '.(is_array($v) ? ($v['address'] ?? json_encode($v)) : $v))->implode(' · '))
                    ->wrap(),
                TextColumn::make('new_total_pence')
                    ->label('New fare')
                    ->state(fn (BookingChangeRequest $r): string => $r->new_total_pence === null ? 'No change' : Money::pence($r->new_total_pence)->format().' (was '.Money::pence($r->booking->total_pence)->format().')'),
                TextColumn::make('status')->badge(),
                TextColumn::make('review_note')->label('Note')->placeholder('-'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(function (BookingChangeRequest $record): string {
                        $booking = $record->booking;
                        if ($record->new_total_pence === null) {
                            return 'Approving will update the booking and email the customer confirmation.';
                        }

                        $newTotal = Money::pence($record->new_total_pence)->format();
                        $oldTotal = Money::pence($booking->total_pence)->format();
                        $balanceAfter = max(0, $record->new_total_pence - $booking->paid_pence + $booking->refunded_pence);
                        $overpaidAfter = max(0, $booking->paid_pence - $booking->refunded_pence - $record->new_total_pence);

                        if ($balanceAfter > 0 && $booking->paid_pence > 0) {
                            return "New total is {$newTotal} (was {$oldTotal}). Customer has already paid ".Money::pence($booking->paid_pence)->format().', leaving '.Money::pence($balanceAfter)->format().' extra to collect.';
                        }

                        if ($overpaidAfter > 0) {
                            return "New total is {$newTotal} (was {$oldTotal}). Customer has overpaid by ".Money::pence($overpaidAfter)->format().' — refund the difference after approving if needed.';
                        }

                        return "New total is {$newTotal} (was {$oldTotal}). Approving will update the booking and notify the customer.";
                    })
                    ->schema(function (BookingChangeRequest $record): array {
                        $booking = $record->booking;
                        $balanceAfter = $record->new_total_pence !== null
                            ? max(0, $record->new_total_pence - $booking->paid_pence + $booking->refunded_pence)
                            : $booking->balancePence();

                        $canSendLink = $balanceAfter > 0
                            && ! $booking->isReturnLeg()
                            && ! in_array($booking->payment_status, [PaymentStatus::PayDriver, PaymentStatus::Invoice, PaymentStatus::CoveredByParent], true)
                            && auth()->user()->can('sendPaymentLink', $booking);

                        return $canSendLink ? [
                            Checkbox::make('send_payment_link')
                                ->label('Send Stripe payment link for '.Money::pence($balanceAfter)->format().' extra balance now')
                                ->default($booking->paid_pence > 0),
                        ] : [];
                    })
                    ->visible(fn (BookingChangeRequest $r): bool => $r->status === ChangeRequestStatus::Pending && auth()->user()->can('approveChanges', $r->booking))
                    ->action(function (BookingChangeRequest $record, array $data): void {
                        try {
                            /** @var User $user */
                            $user = auth()->user();
                            $approved = app(ReviewChangeRequest::class)->approve($record, $user);
                            $booking = $approved->booking->refresh();

                            if (($data['send_payment_link'] ?? false) && $booking->balancePence() > 0) {
                                try {
                                    app(SendPaymentLink::class)->handle($booking, $user);
                                    Notification::make()->success()
                                        ->title('Change approved and '.Money::pence($booking->balancePence())->format().' payment link sent.')
                                        ->body('The customer and driver have been notified.')
                                        ->send();

                                    return;
                                } catch (BookingRuleViolation $linkException) {
                                    Notification::make()->warning()
                                        ->title('Change approved, but payment link failed')
                                        ->body($linkException->getMessage())
                                        ->persistent()
                                        ->send();

                                    return;
                                }
                            }

                            $overpaid = max(0, $booking->paid_pence - $booking->refunded_pence - $booking->total_pence);
                            $body = $overpaid > 0
                                ? 'Customer has overpaid by '.Money::pence($overpaid)->format().' — use Refund to return the difference.'
                                : ($booking->balancePence() > 0 && $booking->paid_pence > 0
                                    ? 'Remaining balance due: '.Money::pence($booking->balancePence())->format().'. Use More → Send payment link to collect it.'
                                    : null);

                            Notification::make()->success()
                                ->title('Change approved. The customer and driver have been told.')
                                ->body($body)
                                ->send();
                        } catch (BookingRuleViolation $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->send();
                        }
                    }),
                Action::make('reject')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (BookingChangeRequest $r): bool => $r->status === ChangeRequestStatus::Pending && auth()->user()->can('approveChanges', $r->booking))
                    ->schema([Textarea::make('note')->label('Reason (sent to the customer)')->required()])
                    ->action(function (BookingChangeRequest $record, array $data): void {
                        /** @var User $user */
                        $user = auth()->user();
                        app(ReviewChangeRequest::class)->reject($record, $user, $data['note']);
                        Notification::make()->success()->title('Change rejected')->send();
                    }),
            ])
            ->emptyStateHeading('No change requests');
    }
}
