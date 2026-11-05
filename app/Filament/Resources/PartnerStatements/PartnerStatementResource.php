<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerStatements;

use App\Domain\Partner\Actions\GeneratePartnerStatement;
use App\Domain\Partner\Actions\SendPartnerStatement;
use App\Domain\Partner\Enums\StatementStatus;
use App\Domain\Partner\Models\Partner;
use App\Domain\Partner\Models\PartnerStatement;
use App\Domain\Partner\Support\StatementPdf;
use App\Filament\Resources\PartnerStatements\Pages\ManagePartnerStatements;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Carbon\CarbonImmutable;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Monthly partner statements (admin guide section 9). Drafts are built automatically on the
 * statement day; the Super Admin reviews, approves, sends and finally marks them paid.
 */
class PartnerStatementResource extends Resource
{
    protected static ?string $model = PartnerStatement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Customers;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Partner statements';

    public static function getNavigationBadge(): ?string
    {
        $drafts = PartnerStatement::query()->where('status', StatementStatus::Draft)->where('bookings_count', '>', 0)->count();

        return $drafts > 0 ? (string) $drafts : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('partner'))
            ->defaultSort('period_start', 'desc')
            ->columns([
                TextColumn::make('number')->searchable()->weight('semibold'),
                TextColumn::make('partner.company_name')->label('Partner')->searchable(),
                TextColumn::make('period_start')->label('Month')->date('F Y')->sortable(),
                TextColumn::make('bookings_count')->label('Trips')->alignCenter(),
                TextColumn::make('bookings_value_pence')->label('Trip value')->money('GBP', divideBy: 100),
                TextColumn::make('commission_pence')->label('Commission')->money('GBP', divideBy: 100),
                TextColumn::make('invoice_total_pence')->label('Invoice')->money('GBP', divideBy: 100)->placeholder('-')
                    ->formatStateUsing(fn (int $state): ?string => $state > 0 ? '£'.number_format($state / 100, 2) : null),
                TextColumn::make('status')->badge(),
                TextColumn::make('sent_at')->label('Sent')->since()->placeholder('-')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(StatementStatus::options()),
                SelectFilter::make('partner_id')->label('Partner')->relationship('partner', 'company_name')->searchable(),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(function (PartnerStatement $record): StreamedResponse {
                        $pdf = app(StatementPdf::class);
                        $bytes = $pdf->render($record);

                        return response()->streamDownload(function () use ($bytes): void {
                            echo $bytes;
                        }, $pdf->filename($record), ['Content-Type' => 'application/pdf']);
                    }),
                ActionGroup::make([
                    Action::make('refresh')
                        ->label('Rebuild draft')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->visible(fn (PartnerStatement $r): bool => $r->status === StatementStatus::Draft)
                        ->authorize(fn (): bool => auth()->user()->can('manageStatements', Partner::class))
                        ->action(function (PartnerStatement $record): void {
                            app(GeneratePartnerStatement::class)->handle($record->partner, CarbonImmutable::parse($record->period_start));
                            Notification::make()->success()->title('Statement rebuilt from the latest trips')->send();
                        }),
                    Action::make('approve')
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->visible(fn (PartnerStatement $r): bool => $r->status === StatementStatus::Draft)
                        ->authorize(fn (): bool => auth()->user()->can('manageStatements', Partner::class))
                        ->requiresConfirmation()
                        ->modalDescription('Approved statements are locked. Later changes to these trips will not alter it.')
                        ->action(function (PartnerStatement $record): void {
                            app(GeneratePartnerStatement::class)->approve($record, (int) auth()->id());
                            Notification::make()->success()->title('Statement approved')->send();
                        }),
                    Action::make('send')
                        ->label(fn (PartnerStatement $r): string => $r->sent_at ? 'Send again' : 'Send to partner')
                        ->icon(Heroicon::OutlinedPaperAirplane)
                        ->visible(fn (PartnerStatement $r): bool => $r->status !== StatementStatus::Draft)
                        ->authorize(fn (): bool => auth()->user()->can('manageStatements', Partner::class))
                        ->requiresConfirmation()
                        ->modalDescription(fn (PartnerStatement $r): string => 'The PDF will be emailed to '.($r->partner->email ?: 'the partner').'.')
                        ->action(function (PartnerStatement $record, Action $action): void {
                            try {
                                app(SendPartnerStatement::class)->handle($record);
                            } catch (DomainException $e) {
                                Notification::make()->danger()->title($e->getMessage())->send();
                                $action->halt();
                            }
                            Notification::make()->success()->title('Statement sent')->send();
                        }),
                    Action::make('markPaid')
                        ->label('Mark as paid')
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->visible(fn (PartnerStatement $r): bool => in_array($r->status, [StatementStatus::Approved, StatementStatus::Sent], true))
                        ->authorize(fn (): bool => auth()->user()->can('manageStatements', Partner::class))
                        ->requiresConfirmation()
                        ->modalDescription('Marks the commission as paid and, for invoiced partners, the invoice as settled.')
                        ->action(function (PartnerStatement $record): void {
                            app(GeneratePartnerStatement::class)->markPaid($record);
                            Notification::make()->success()->title('Statement marked as paid')->send();
                        }),
                ]),
            ]);
    }

    /** Header action: build a statement for any partner and month on demand. */
    public static function buildAction(): Action
    {
        return Action::make('build')
            ->label('Build statement')
            ->icon(Heroicon::OutlinedPlus)
            ->authorize(fn (): bool => auth()->user()->can('manageStatements', Partner::class))
            ->schema([
                Select::make('partner_id')->label('Partner')->options(fn (): array => Partner::query()->orderBy('company_name')->pluck('company_name', 'id')->all())->searchable()->required(),
                Select::make('month')->options(function (): array {
                    $months = [];
                    for ($i = 0; $i < 12; $i++) {
                        $m = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow($i);
                        $months[$m->format('Y-m')] = $m->format('F Y');
                    }

                    return $months;
                })->default(CarbonImmutable::now()->subMonthNoOverflow()->format('Y-m'))->required(),
            ])
            ->action(function (array $data): void {
                $statement = app(GeneratePartnerStatement::class)->handle(
                    Partner::findOrFail($data['partner_id']),
                    CarbonImmutable::createFromFormat('Y-m', $data['month'])->startOfMonth(),
                );
                Notification::make()->success()->title("Statement {$statement->number} is ready")->send();
            });
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManagePartnerStatements::route('/')];
    }
}
