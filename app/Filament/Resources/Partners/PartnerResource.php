<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Catalog\Models\Location;
use App\Domain\Partner\Enums\PartnerRateType;
use App\Domain\Partner\Enums\PartnerStatus;
use App\Domain\Partner\Enums\PartnerType;
use App\Domain\Partner\Enums\PaymentTerms;
use App\Domain\Partner\Models\Partner;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Partners\Pages\CreatePartner;
use App\Filament\Resources\Partners\Pages\EditPartner;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Filament\Resources\Partners\Pages\ViewPartner;
use App\Filament\Resources\Partners\RelationManagers\BookingsRelationManager;
use App\Filament\Resources\Partners\RelationManagers\CommissionRulesRelationManager;
use App\Filament\Resources\Partners\RelationManagers\RouteFaresRelationManager;
use App\Filament\Resources\Partners\RelationManagers\StatementsRelationManager;
use App\Filament\Support\Fields;
use App\Filament\Support\NavigationGroup;
use App\Models\User;
use App\Support\Auth\Role;
use BackedEnum;
use chillerlan\QRCode\QRCode;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Hotels, travel agents, venues and corporate accounts (admin guide section 9).
 * Rates and commission are commercial terms: only users with "manage partner terms"
 * (Super Admin by default) can see or change them.
 */
class PartnerResource extends Resource
{
    protected static ?string $model = Partner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Customers;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'company_name';

    public static function canManageTerms(): bool
    {
        return (bool) auth()->user()?->can('manageTerms', Partner::class);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Partner')->columnSpan(2)->columns(2)->schema([
                TextInput::make('company_name')->required()->maxLength(160),
                Select::make('type')->options(PartnerType::class)->required(),
                TextInput::make('contact_name')->maxLength(120),
                TextInput::make('email')->email()->helperText('Statements and booking alerts go here.'),
                TextInput::make('phone')->tel(),
                TextInput::make('vat_number')->label('VAT number'),
                Textarea::make('address')->rows(2)->columnSpanFull(),
                Select::make('pickup_location_id')
                    ->label('Default pick-up point')
                    ->helperText('For hotels: pre-filled on their booking link.')
                    ->options(fn (): array => Location::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                Select::make('account_manager_id')
                    ->label('Account manager')
                    ->options(fn (): array => User::query()->role([Role::SuperAdmin->value, Role::OperationsManager->value, Role::SalesExecutive->value])->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                Textarea::make('notes')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Status')->columnSpan(1)->schema([
                ToggleButtons::make('status')->options(PartnerStatus::class)->default(PartnerStatus::Active)->required(),
                Toggle::make('bookings_on_hold')
                    ->label('Bookings on hold')
                    ->helperText('Set automatically when an invoice is overdue. Their booking link stops taking new trips.'),
            ]),
            Section::make('Commercial terms')
                ->description('Visible only to staff who can manage partner terms.')
                ->columnSpan(2)->columns(2)
                ->visible(fn (): bool => self::canManageTerms())
                ->schema([
                    ToggleButtons::make('rate_type')->label('Customer pricing')->options(PartnerRateType::class)->default(PartnerRateType::None)->live()->inline()->required()->columnSpanFull(),
                    Fields::percent('discount_bps', 'Discount off public fares')
                        ->visible(fn (Get $get): bool => $get('rate_type') === PartnerRateType::Discount->value || $get('rate_type') === PartnerRateType::Discount)
                        ->required(),
                    Select::make('payment_terms')->options(PaymentTerms::class)->default(PaymentTerms::CardPerBooking)->live()->required(),
                    TextInput::make('payment_terms_days')->label('Invoice due after')->suffix('days')->numeric()->minValue(0)->maxValue(120)->default(30)
                        ->visible(fn (Get $get): bool => in_array($get('payment_terms'), [PaymentTerms::MonthlyInvoice, PaymentTerms::MonthlyInvoice->value], true)),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Partner')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('company_name'),
                TextEntry::make('type')->badge(),
                TextEntry::make('contact_name')->placeholder('-'),
                TextEntry::make('email')->copyable()->placeholder('-'),
                TextEntry::make('phone')->copyable()->placeholder('-'),
                TextEntry::make('accountManager.name')->label('Account manager')->placeholder('-'),
                TextEntry::make('status')->badge(),
                TextEntry::make('bookings_on_hold')->label('Bookings')->formatStateUsing(fn (bool $state): string => $state ? 'On hold' : 'Open')
                    ->badge()->color(fn (bool $state): string => $state ? 'danger' : 'success'),
                TextEntry::make('rate_type')->label('Customer pricing')->badge()->visible(fn (): bool => self::canManageTerms())
                    ->helperText(fn (Partner $r): ?string => $r->rate_type === PartnerRateType::Discount ? Fields::adjustmentLabel('percent', $r->discount_bps).' off' : null),
                TextEntry::make('payment_terms')->visible(fn (): bool => self::canManageTerms()),
            ]),
            Section::make('Booking link')->columnSpan(1)->schema([
                TextEntry::make('booking_link')->label('')->state(fn (Partner $r): string => $r->bookingUrl())->copyable()->url(fn (Partner $r): string => $r->bookingUrl(), true)
                    ->helperText('Give this link or QR code to the partner. Bookings made through it are credited to them.'),
                ImageEntry::make('qr')->label('')->state(fn (Partner $r): string => (new QRCode)->render($r->bookingUrl()))->imageSize(180),
            ]),
            Section::make('This month')->columnSpan(1)->schema([
                TextEntry::make('month_trips')->label('Completed trips')
                    ->state(fn (Partner $r): int => $r->bookings()->where('status', BookingStatus::Completed)->where('completed_at', '>=', now()->startOfMonth())->count()),
                TextEntry::make('month_value')->label('Trip value')
                    ->state(fn (Partner $r): string => Money::pence((int) $r->bookings()->where('status', BookingStatus::Completed)->where('completed_at', '>=', now()->startOfMonth())->sum('total_pence'))->format()),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('accountManager')->withCount([
                'bookings as month_bookings_count' => fn (Builder $b) => $b->where('created_at', '>=', now()->startOfMonth()),
            ]))
            ->defaultSort('company_name')
            ->columns([
                TextColumn::make('company_name')->label('Partner')->searchable()->sortable()->weight('semibold')
                    ->description(fn (Partner $r): ?string => $r->contact_name),
                TextColumn::make('type')->badge(),
                TextColumn::make('rate_type')->label('Pricing')->badge()->visible(fn (): bool => self::canManageTerms()),
                TextColumn::make('month_bookings_count')->label('Bookings this month')->alignCenter()->sortable(),
                TextColumn::make('accountManager.name')->label('Manager')->placeholder('-')->toggleable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('bookings_on_hold')->label('')->badge()->color('danger')
                    ->formatStateUsing(fn (bool $state): ?string => $state ? 'On hold' : null),
            ])
            ->filters([
                SelectFilter::make('type')->options(PartnerType::options()),
                SelectFilter::make('status')->options(PartnerStatus::options()),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            BookingsRelationManager::class,
            RouteFaresRelationManager::class,
            CommissionRulesRelationManager::class,
            StatementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartners::route('/'),
            'create' => CreatePartner::route('/create'),
            'view' => ViewPartner::route('/{record}'),
            'edit' => EditPartner::route('/{record}/edit'),
        ];
    }
}
