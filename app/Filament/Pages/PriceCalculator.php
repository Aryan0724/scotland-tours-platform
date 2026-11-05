<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Partner\Models\Partner;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Schemas\BookingForm;
use App\Filament\Support\NavigationGroup;
use App\Support\Auth\Permission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Quote a journey without creating a booking (admin guide section 4, "Test a price").
 * Runs the same engine as the website, so staff can check a new rate before it goes live.
 */
class PriceCalculator extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Pricing;

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Price calculator';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->can(Permission::PricingView) || $user->can(Permission::BookingsCreate));
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Journey')->columnSpan(2)->columns(2)->schema(BookingForm::journeyComponents()),
                Section::make('Fare')->columnSpan(1)->schema([
                    Select::make('partner_id')
                        ->label('Price for a partner')
                        ->options(fn (): array => Partner::query()->orderBy('company_name')->pluck('company_name', 'id')->all())
                        ->searchable()
                        ->live(),
                    ...BookingForm::fareComponents(),
                ]),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedSchema::make('form')]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('book')
                ->label('Start a booking')
                ->icon(Heroicon::OutlinedPlus)
                ->url(BookingResource::getUrl('create'))
                ->visible(fn (): bool => BookingResource::canCreate()),
        ];
    }
}
