<?php

declare(strict_types=1);

namespace App\Filament\Resources\Drivers\RelationManagers;

use App\Domain\Fleet\Actions\ApproveDriverEarning;
use App\Domain\Fleet\Actions\RecordDriverSettlement;
use App\Domain\Fleet\Enums\LedgerEntryKind;
use App\Domain\Fleet\Enums\SettlementMethod;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Support\DriverLedger;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Drivers\DriverResource;
use App\Filament\Support\Fields;
use App\Models\User;
use Bavix\Wallet\Models\Transaction;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * The driver's pay ledger. Each completed trip adds an earning "awaiting approval"; once a
 * manager approves it, it counts towards the balance. Fares the driver collected come off.
 * Payouts and payments from the driver are recorded with how they were settled and a reference.
 */
class LedgerRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static ?string $title = 'Pay and payouts';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->can('viewPay', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pay and payouts')
            ->description(function (): string {
                $s = app(DriverLedger::class)->summary($this->driver());

                return 'Balance: '.DriverResource::balanceLabel($s['balance_pence'])
                    .($s['pending_count'] > 0 ? ' · Awaiting approval: '.Money::pence($s['pending_pence'])->format()." ({$s['pending_count']})" : '');
            })
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('j M Y, H:i'),
                TextColumn::make('kind')->label('Type')->badge()
                    ->state(fn (Transaction $r): ?LedgerEntryKind => DriverLedger::kind($r)),
                TextColumn::make('description')->label('Details')->wrap()
                    ->state(fn (Transaction $r): string => (string) ($r->meta['description'] ?? '-'))
                    ->description(fn (Transaction $r): ?string => $r->meta['note'] ?? null),
                TextColumn::make('amount')->label('Amount')->alignEnd()
                    ->state(fn (Transaction $r): string => ($r->amountInt < 0 ? '−' : '+').Money::pence(abs($r->amountInt))->format())
                    ->color(fn (Transaction $r): string => $r->amountInt < 0 ? 'danger' : 'success'),
                TextColumn::make('confirmed')->label('Status')->badge()
                    ->state(fn (Transaction $r): string => $r->confirmed ? 'Approved' : 'Awaiting approval')
                    ->color(fn (Transaction $r): string => $r->confirmed ? 'success' : 'warning')
                    ->description(fn (Transaction $r): ?string => $r->meta['approved_by_name'] ?? $r->meta['recorded_by_name'] ?? null),
            ])
            ->filters([
                SelectFilter::make('kind')->label('Type')->options(LedgerEntryKind::class)
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null) ? $query->where('meta->kind', $data['value']) : $query),
                TernaryFilter::make('confirmed')->label('Status')->trueLabel('Approved')->falseLabel('Awaiting approval'),
            ])
            ->headerActions([
                $this->payoutAction(),
                $this->driverPaymentAction(),
                $this->adjustmentAction(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Transaction $r): bool => ! $r->confirmed && DriverLedger::kind($r) === LedgerEntryKind::Earning && $this->canManage())
                    ->action(function (Transaction $record): void {
                        app(ApproveDriverEarning::class)->handle($this->driver(), $record, $this->user());
                        Notification::make()->success()->title('Earning approved')->send();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('approveSelected')
                    ->label('Approve selected')
                    ->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->action(function (Collection $records): void {
                        $approved = 0;
                        foreach ($records as $record) {
                            if ($record instanceof Transaction && ! $record->confirmed && DriverLedger::kind($record) === LedgerEntryKind::Earning) {
                                app(ApproveDriverEarning::class)->handle($this->driver(), $record, $this->user());
                                $approved++;
                            }
                        }
                        Notification::make()->success()->title("{$approved} earnings approved")->send();
                    }),
            ])
            ->emptyStateHeading('No pay yet')
            ->emptyStateDescription('Completed trips appear here for approval.');
    }

    private function payoutAction(): Action
    {
        return $this->settlementAction('payout', 'Record payout', LedgerEntryKind::Payout, Heroicon::OutlinedBanknotes)
            ->fillForm(fn (): array => ['amount' => max(0, app(DriverLedger::class)->summary($this->driver())['balance_pence']), 'method' => SettlementMethod::BankTransfer->value]);
    }

    private function driverPaymentAction(): Action
    {
        return $this->settlementAction('driverPayment', 'Record payment from driver', LedgerEntryKind::DriverPayment, Heroicon::OutlinedArrowDownOnSquare)
            ->color('gray')
            ->fillForm(fn (): array => ['amount' => max(0, -app(DriverLedger::class)->summary($this->driver())['balance_pence']), 'method' => SettlementMethod::BankTransfer->value]);
    }

    private function settlementAction(string $name, string $label, LedgerEntryKind $kind, Heroicon $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->visible(fn (): bool => $this->canManage())
            ->modalDescription($kind === LedgerEntryKind::Payout
                ? 'Money you have paid to the driver. It comes off what the company owes them.'
                : 'Fares the driver collected and has now handed over. It comes off what they owe the company.')
            ->schema([
                Fields::money('amount', 'Amount')->required()->minValue(0.01),
                Select::make('method')->label('Settled by')->options(SettlementMethod::class)->required(),
                TextInput::make('reference')->label('Reference')->required()->maxLength(80)->helperText('Bank or payment reference, so it can be traced.'),
                Textarea::make('note')->rows(2)->maxLength(250),
            ])
            ->action(function (array $data) use ($kind, $label): void {
                try {
                    app(RecordDriverSettlement::class)->handle(
                        $this->driver(), $kind, (int) $data['amount'], $data['method'] instanceof SettlementMethod ? $data['method'] : SettlementMethod::from((string) $data['method']), (string) $data['reference'], $data['note'] ?? null, $this->user(),
                    );
                    Notification::make()->success()->title("{$label}: done")->send();
                } catch (DomainException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    private function adjustmentAction(): Action
    {
        return Action::make('adjust')
            ->label('Adjustment')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('gray')
            ->visible(fn (): bool => $this->canManage())
            ->schema([
                ToggleButtons::make('direction')->label('Type')->options(['credit' => 'Add to what we owe', 'debit' => 'Take off what we owe'])->default('credit')->inline()->required(),
                Fields::money('amount', 'Amount')->required()->minValue(0.01),
                TextInput::make('reference')->label('Reason')->required()->maxLength(80)->placeholder('Bonus for airport cover, fuel advance...'),
                Textarea::make('note')->rows(2)->maxLength(250),
            ])
            ->action(function (array $data): void {
                try {
                    app(RecordDriverSettlement::class)->handle(
                        $this->driver(), LedgerEntryKind::Adjustment, (int) $data['amount'], null, (string) $data['reference'], $data['note'] ?? null, $this->user(), $data['direction'] === 'credit',
                    );
                    Notification::make()->success()->title('Adjustment recorded')->send();
                } catch (DomainException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    private function canManage(): bool
    {
        return (bool) auth()->user()?->can('managePay', $this->driver());
    }

    private function driver(): Driver
    {
        /** @var Driver $driver */
        $driver = $this->getOwnerRecord();

        return $driver;
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
