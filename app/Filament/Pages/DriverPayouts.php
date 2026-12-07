<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Fleet\Actions\RecordDriverSettlement;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Enums\LedgerEntryKind;
use App\Domain\Fleet\Enums\SettlementMethod;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Support\DriverLedger;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Drivers\DriverResource;
use App\Filament\Support\Fields;
use App\Filament\Support\NavigationGroup;
use App\Models\User;
use App\Support\Auth\Permission;
use BackedEnum;
use Bavix\Wallet\Models\Transaction;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Batch driver payouts page (admin guide section 6). Lists every active driver with their
 * current ledger balance and lets operations record payouts in bulk, reusing the proven
 * RecordDriverSettlement action for each payment.
 */
class DriverPayouts extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Fleet;

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Driver payouts';

    protected static ?string $navigationLabel = 'Payouts';

    protected string $view = 'filament.pages.driver-payouts';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can(Permission::FleetPayManage);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Driver::query()
                    ->where('status', DriverStatus::Active)
                    ->with(['vehicle', 'wallet'])
            )
            ->defaultSort('first_name')
            ->columns([
                TextColumn::make('name')
                    ->label('Driver')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(['first_name'])
                    ->weight('semibold'),
                TextColumn::make('vehicle.registration')
                    ->label('Vehicle')
                    ->placeholder('-'),
                TextColumn::make('balance')
                    ->label('Balance')
                    ->state(fn (Driver $r): string => DriverResource::balanceLabel(
                        app(DriverLedger::class)->summary($r)['balance_pence']
                    ))
                    ->color(fn (Driver $r): string => match (true) {
                        app(DriverLedger::class)->summary($r)['balance_pence'] > 0 => 'danger',
                        app(DriverLedger::class)->summary($r)['balance_pence'] < 0 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('pending')
                    ->label('Awaiting approval')
                    ->state(function (Driver $r): string {
                        $s = app(DriverLedger::class)->summary($r);

                        return $s['pending_count'] === 0
                            ? '-'
                            : Money::pence($s['pending_pence'])->format()." ({$s['pending_count']})";
                    }),
                TextColumn::make('last_payout')
                    ->label('Last payout')
                    ->state(function (Driver $r): ?string {
                        /** @var Transaction|null $last */
                        $last = app(DriverLedger::class)->entries($r)
                            ->where('meta->kind', LedgerEntryKind::Payout->value)
                            ->latest('id')
                            ->first();

                        return $last?->created_at?->format('j M Y');
                    })
                    ->placeholder('Never'),
            ])
            ->filters([
                SelectFilter::make('balance_filter')
                    ->label('Balance')
                    ->options([
                        'owed' => 'We owe the driver',
                        'owing' => 'Driver owes us',
                        'settled' => 'Settled',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        // Filter by wallet balance direction
                        return match ($data['value']) {
                            'owed' => $query->whereHas('wallet', fn (Builder $q) => $q->where('balance', '>', 0)),
                            'owing' => $query->whereHas('wallet', fn (Builder $q) => $q->where('balance', '<', 0)),
                            'settled' => $query->whereHas('wallet', fn (Builder $q) => $q->where('balance', 0)),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                $this->recordPayoutAction(),
            ])
            ->recordUrl(fn (Driver $r): string => DriverResource::getUrl('view', ['record' => $r]))
            ->emptyStateHeading('No active drivers')
            ->emptyStateDescription('Active drivers with pay balances appear here.');
    }

    private function recordPayoutAction(): Action
    {
        return Action::make('payout')
            ->label('Record payout')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('primary')
            ->fillForm(fn (Driver $record): array => [
                'amount' => max(0, app(DriverLedger::class)->summary($record)['balance_pence']),
                'method' => SettlementMethod::BankTransfer->value,
            ])
            ->schema([
                Fields::money('amount', 'Amount')->required()->minValue(0.01),
                Select::make('method')
                    ->label('Settled by')
                    ->options(SettlementMethod::class)
                    ->required(),
                TextInput::make('reference')
                    ->label('Reference')
                    ->required()
                    ->maxLength(80)
                    ->helperText('Bank or payment reference, so it can be traced.'),
                Textarea::make('note')->rows(2)->maxLength(250),
            ])
            ->action(function (array $data, Driver $record): void {
                /** @var User $user */
                $user = auth()->user();

                try {
                    app(RecordDriverSettlement::class)->handle(
                        $record,
                        LedgerEntryKind::Payout,
                        (int) $data['amount'],
                        $data['method'] instanceof SettlementMethod
                            ? $data['method']
                            : SettlementMethod::from((string) $data['method']),
                        (string) $data['reference'],
                        $data['note'] ?? null,
                        $user,
                    );
                    Notification::make()->success()->title("Payout recorded for {$record->name}")->send();
                } catch (DomainException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('batchPayout')
                ->label('Batch payout')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('primary')
                ->schema([
                    Select::make('driver_ids')
                        ->label('Drivers')
                        ->options(function (): array {
                            $ledger = app(DriverLedger::class);
                            $drivers = Driver::query()
                                ->where('status', DriverStatus::Active)
                                ->with(['wallet'])
                                ->orderBy('first_name')
                                ->get();

                            $options = [];
                            foreach ($drivers as $driver) {
                                $balance = $ledger->summary($driver)['balance_pence'];
                                if ($balance > 0) {
                                    $options[$driver->id] = $driver->name.' — '.Money::pence($balance)->format();
                                }
                            }

                            return $options;
                        })
                        ->multiple()
                        ->required()
                        ->helperText('Only drivers with a positive balance (owed money) are listed.'),
                    Select::make('method')
                        ->label('Settled by')
                        ->options(SettlementMethod::class)
                        ->default(SettlementMethod::BankTransfer->value)
                        ->required(),
                    TextInput::make('reference')
                        ->label('Reference')
                        ->required()
                        ->maxLength(80)
                        ->helperText('The same reference is used for every payout in this batch.'),
                    Textarea::make('note')->rows(2)->maxLength(250),
                ])
                ->requiresConfirmation()
                ->modalDescription('Each selected driver will be paid out their full balance. The same settlement method and reference are used for every payout.')
                ->action(function (array $data): void {
                    /** @var User $user */
                    $user = auth()->user();
                    $ledger = app(DriverLedger::class);
                    $settlement = app(RecordDriverSettlement::class);
                    $method = $data['method'] instanceof SettlementMethod
                        ? $data['method']
                        : SettlementMethod::from((string) $data['method']);

                    $paid = 0;
                    $errors = [];

                    foreach ($data['driver_ids'] as $driverId) {
                        $driver = Driver::query()->with(['wallet'])->findOrFail($driverId);
                        $balance = $ledger->summary($driver)['balance_pence'];

                        if ($balance <= 0) {
                            continue;
                        }

                        try {
                            $settlement->handle(
                                $driver,
                                LedgerEntryKind::Payout,
                                $balance,
                                $method,
                                (string) $data['reference'],
                                $data['note'] ?? null,
                                $user,
                            );
                            $paid++;
                        } catch (DomainException $e) {
                            $errors[] = "{$driver->name}: {$e->getMessage()}";
                        }
                    }

                    if ($paid > 0) {
                        Notification::make()->success()
                            ->title("{$paid} payout".($paid > 1 ? 's' : '').' recorded')
                            ->send();
                    }

                    if ($errors !== []) {
                        Notification::make()->danger()
                            ->title('Some payouts failed')
                            ->body(implode("\n", $errors))
                            ->send();
                    }
                }),
        ];
    }
}
