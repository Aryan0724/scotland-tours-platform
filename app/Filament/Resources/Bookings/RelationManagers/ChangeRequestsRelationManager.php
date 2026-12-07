<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\RelationManagers;

use App\Domain\Booking\Actions\ReviewChangeRequest;
use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingChangeRequest;
use App\Domain\Pricing\Engine\Money;
use App\Models\User;
use Filament\Actions\Action;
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
                    ->visible(fn (BookingChangeRequest $r): bool => $r->status === ChangeRequestStatus::Pending && auth()->user()->can('approveChanges', $r->booking))
                    ->action(function (BookingChangeRequest $record): void {
                        try {
                            /** @var User $user */
                            $user = auth()->user();
                            app(ReviewChangeRequest::class)->approve($record, $user);
                            Notification::make()->success()->title('Change approved. The customer and driver have been told.')->send();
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
