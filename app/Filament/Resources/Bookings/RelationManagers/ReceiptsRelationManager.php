<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\RelationManagers;

use App\Domain\Booking\Models\Booking;
use App\Domain\Documents\Actions\IssueReceipt;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Filament\Support\DocumentActions;
use DomainException;

use function Elegantly\Invoices\format_money;

use Elegantly\Invoices\Models\Invoice;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** The receipts we issued for this booking, as sent to the customer. */
class ReceiptsRelationManager extends RelationManager
{
    protected static string $relationship = 'receipts';

    protected static ?string $title = 'Receipts';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Booking && ! $ownerRecord->isReturnLeg();
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('serial_number')->label('Receipt')->weight('semibold')->copyable(),
                TextColumn::make('created_at')->label('Issued')->dateTime('j M Y, H:i'),
                TextColumn::make('total_amount')->label('Total')->state(fn (Invoice $r): ?string => format_money($r->total_amount, 'en_GB'))->alignEnd(),
                TextColumn::make('state')->label('Status')->badge()->formatStateUsing(fn (string $state): string => ucfirst($state)),
            ])
            ->headerActions([
                Action::make('issue')
                    ->label('Issue receipt')
                    ->icon(Heroicon::OutlinedDocumentCheck)
                    ->visible(fn (): bool => $this->booking()->paid_pence > 0 && IssueReceipt::latestFor($this->booking()) === null)
                    ->action(function (): void {
                        try {
                            $invoice = app(IssueReceipt::class)->handle($this->booking());
                            Notification::make()->success()->title("Receipt {$invoice->serial_number} issued")->body('Use "Email receipt" to send it to the customer.')->send();
                        } catch (DomainException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ])
            ->recordActions([
                DocumentActions::receipt(),
                Action::make('email')
                    ->label('Email receipt')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->requiresConfirmation()
                    ->modalDescription(fn (): string => 'Sends the receipt PDF to '.($this->booking()->customer->email ?? 'the customer').'.')
                    ->action(function (): void {
                        $booking = $this->booking();
                        $booking->customer->notify(new TemplatedNotification('payment_receipt', $booking));
                        activity('booking')->performedOn($booking)->causedBy(auth()->user())->log('Resent: payment_receipt');
                        Notification::make()->success()->title('Receipt sent to '.$booking->customer->name)->send();
                    }),
            ])
            ->emptyStateHeading('No receipt yet')
            ->emptyStateDescription('A receipt is issued and emailed automatically once the booking is paid in full.');
    }

    private function booking(): Booking
    {
        /** @var Booking $booking */
        $booking = $this->getOwnerRecord();
        $booking->loadMissing('customer');

        return $booking;
    }
}
