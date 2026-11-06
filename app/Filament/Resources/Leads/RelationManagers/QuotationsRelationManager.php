<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Domain\Crm\Actions\SendQuotation;
use App\Domain\Crm\Enums\QuotationStatus;
use App\Domain\Crm\Models\Lead;
use App\Domain\Crm\Models\Quotation;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\DocumentActions;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Written quotations for tours, weddings and corporate work. Items are free text with a
 * price, so staff can quote multi-day or multi-car jobs the online calculator cannot.
 */
class QuotationsRelationManager extends RelationManager
{
    protected static string $relationship = 'quotations';

    /** Shown on the record's view page, where Filament makes relation tabs read-only by default. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Repeater::make('items')
                ->schema([
                    TextInput::make('label')->label('Item')->required()->placeholder('Full-day Highlands tour, Mercedes V-Class, 8 hours')->columnSpan(4),
                    TextInput::make('quantity')->numeric()->minValue(1)->default(1)->required()->live(onBlur: true)->columnSpan(1),
                    TextInput::make('unit')->label('Price each')->prefix('£')->numeric()->minValue(0)->step(0.01)->required()->live(onBlur: true)->columnSpan(1),
                ])
                ->columns(6)
                ->minItems(1)
                ->defaultItems(1)
                ->reorderable()
                ->columnSpanFull(),
            TextEntry::make('total_preview')
                ->label('Total')
                ->state(fn (Get $get): string => Money::pence(self::totalPence($get('items') ?? []))->format()),
            DatePicker::make('valid_until')->default(now()->addDays(14))->minDate(today())->required(),
            Textarea::make('terms')->rows(3)->default('A 25% deposit secures the booking. Free cancellation up to 7 days before travel.')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->weight('semibold'),
                TextColumn::make('total_pence')->label('Total')->money('GBP', divideBy: 100),
                TextColumn::make('valid_until')->date('j M Y')
                    ->color(fn (Quotation $r): ?string => $r->valid_until->isPast() && $r->status === QuotationStatus::Sent ? 'danger' : null),
                TextColumn::make('status')->badge(),
                TextColumn::make('sent_at')->label('Sent')->since()->placeholder('-'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('New quotation')
                    ->visible(fn (): bool => ! $this->lead()->stage->isClosed())
                    ->mutateDataUsing(fn (array $data): array => [
                        ...self::normalise($data),
                        'number' => self::nextNumber(),
                        'status' => QuotationStatus::Draft,
                        'created_by' => auth()->id(),
                    ]),
            ])
            ->recordActions([
                DocumentActions::quotation(),
                Action::make('send')
                    ->label(fn (Quotation $r): string => $r->sent_at ? 'Resend' : 'Send')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (Quotation $r): bool => in_array($r->status, [QuotationStatus::Draft, QuotationStatus::Sent], true))
                    ->authorize(fn (): bool => auth()->user()->can('update', $this->lead()))
                    ->requiresConfirmation()
                    ->modalDescription(fn (): string => 'The quotation will be emailed to '.($this->lead()->email ?: 'the lead').'.')
                    ->action(function (Quotation $record, Action $action): void {
                        try {
                            app(SendQuotation::class)->handle($record, auth()->user());
                        } catch (DomainException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                            $action->halt();
                        }
                        Notification::make()->success()->title('Quotation sent')->send();
                    }),
                Action::make('accept')
                    ->label('Accepted: create booking')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Quotation $r): bool => $r->status === QuotationStatus::Sent && BookingResource::canCreate())
                    ->url(fn (Quotation $r): string => BookingResource::getUrl('create', ['lead' => $r->lead_id])),
                EditAction::make()
                    ->visible(fn (Quotation $r): bool => $r->status === QuotationStatus::Draft)
                    ->mutateRecordDataUsing(fn (array $data): array => [
                        ...$data,
                        'items' => array_map(fn (array $i): array => [...$i, 'unit' => number_format(((int) ($i['unit_pence'] ?? 0)) / 100, 2, '.', '')], $data['items'] ?? []),
                    ])
                    ->mutateDataUsing(fn (array $data): array => self::normalise($data)),
                DeleteAction::make()->visible(fn (Quotation $r): bool => $r->status === QuotationStatus::Draft),
            ]);
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    private function lead(): Lead
    {
        /** @var Lead */
        return $this->getOwnerRecord();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function normalise(array $data): array
    {
        $items = array_values(array_map(fn (array $i): array => [
            'label' => (string) $i['label'],
            'quantity' => max(1, (int) $i['quantity']),
            'unit_pence' => Money::pounds((string) $i['unit'])->pence,
        ], $data['items'] ?? []));

        unset($data['total_preview']);

        return [...$data, 'items' => $items, 'total_pence' => array_sum(array_map(fn (array $i): int => $i['quantity'] * $i['unit_pence'], $items))];
    }

    /** @param array<array-key, mixed> $items */
    private static function totalPence(array $items): int
    {
        $total = 0;
        foreach ($items as $i) {
            if (is_numeric($i['unit'] ?? null) && is_numeric($i['quantity'] ?? null)) {
                $total += (int) $i['quantity'] * Money::pounds((string) $i['unit'])->pence;
            }
        }

        return $total;
    }

    private static function nextNumber(): string
    {
        $prefix = 'Q-'.now()->format('ym').'-';
        $last = Quotation::query()->where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');
        $seq = $last ? ((int) substr((string) $last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
