<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Schemas;

use App\Domain\Booking\Actions\QuoteJourney;
use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Customer\Models\Customer;
use App\Domain\Partner\Enums\PartnerStatus;
use App\Domain\Partner\Models\Partner;
use App\Domain\Pricing\Engine\Exceptions\UnquotableJourney;
use App\Domain\Pricing\Engine\Money;
use App\Domain\Pricing\Engine\ServiceType;
use App\Domain\Pricing\Models\Extra;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Operation;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Phone, email and walk-in bookings (admin guide section 5, "Phone booking").
 * The fare is worked out live by the same pricing engine the website uses.
 */
final class BookingForm
{
    public const FLAGS = [
        'vip' => 'VIP guest',
        'wheelchair' => 'Wheelchair access',
        'delayed_flight' => 'Delayed flight',
        'meet_inside' => 'Meet inside terminal',
        'quiet_ride' => 'Quiet ride requested',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Trip details')
                ->description('Time, addresses, passengers and car are changed with "Change journey" on the booking, so the fare is recalculated.')
                ->columns(3)
                ->columnSpanFull()
                ->visibleOn(Operation::Edit)
                ->schema([
                    TextInput::make('flight_number')->label('Flight number')->maxLength(12),
                    TextInput::make('lead_passenger_name')->label('Lead passenger (name board)'),
                    TextInput::make('lead_passenger_phone')->label('Lead passenger phone')->tel(),
                    TextInput::make('luggage')->label('Large cases')->numeric()->minValue(0)->maxValue(16),
                ]),

            Section::make('Journey')
                ->columnSpan(2)
                ->columns(2)
                ->visibleOn(Operation::Create)
                ->schema(self::journeyComponents()),

            Section::make('Fare')
                ->columnSpan(1)
                ->visibleOn(Operation::Create)
                ->schema(self::fareComponents()),

            Section::make('Customer')
                ->columnSpan(2)
                ->columns(2)
                ->visibleOn(Operation::Create)
                ->schema([
                    Select::make('customer_id')
                        ->label('Existing customer')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => Customer::query()
                            ->notMerged()
                            ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                            ->limit(20)->get()->mapWithKeys(fn (Customer $c): array => [$c->id => trim("{$c->name} · {$c->email} {$c->phone}")])->all())
                        ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->find($value)?->name)
                        ->helperText('Search by name, email or phone. Leave empty to add a new customer.')
                        ->live()
                        ->columnSpanFull(),
                    TextInput::make('customer_name')->label('Name')->required(fn (Get $get): bool => ! $get('customer_id'))->visible(fn (Get $get): bool => ! $get('customer_id')),
                    TextInput::make('customer_email')->label('Email')->email()->visible(fn (Get $get): bool => ! $get('customer_id')),
                    TextInput::make('customer_phone')->label('Mobile')->tel()->required(fn (Get $get): bool => ! $get('customer_id'))->visible(fn (Get $get): bool => ! $get('customer_id')),
                    TextInput::make('lead_passenger_name')->label('Lead passenger (name board)'),
                    TextInput::make('lead_passenger_phone')->label('Lead passenger phone')->tel(),
                ]),

            Section::make('Booking')
                ->columnSpan(1)
                ->visibleOn(Operation::Create)
                ->schema([
                    Select::make('source')
                        ->options(collect(BookingSource::cases())->reject(fn (BookingSource $s): bool => in_array($s, [BookingSource::Website, BookingSource::App, BookingSource::PartnerLink], true))->mapWithKeys(fn (BookingSource $s): array => [$s->value => $s->getLabel()])->all())
                        ->default(BookingSource::Phone->value)
                        ->required(),
                    Select::make('partner_id')
                        ->label('Booked for a partner')
                        ->options(fn (): array => Partner::query()->where('status', PartnerStatus::Active)->orderBy('company_name')->pluck('company_name', 'id')->all())
                        ->searchable()
                        ->live(),
                    Select::make('payment_method')
                        ->label('Payment')
                        ->options([
                            PaymentMethod::PaymentLink->value => 'Send a payment link',
                            PaymentMethod::PayDriver->value => 'Pay the driver',
                            PaymentMethod::Invoice->value => 'Invoice later',
                        ])
                        ->default(PaymentMethod::PaymentLink->value)
                        ->required(),
                    Hidden::make('lead_id'),
                ]),

            Section::make('Notes and flags')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Textarea::make('customer_notes')->label('Notes from the customer (the driver sees these)')->rows(3),
                    Textarea::make('internal_notes')->label('Internal notes (staff only)')->rows(3),
                    CheckboxList::make('flags')->options(self::FLAGS)->columns(3)->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * Journey fields shared by the phone booking form and the price calculator.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    public static function journeyComponents(): array
    {
        return [
            ToggleButtons::make('service_type')
                ->label('Service')
                ->options([ServiceType::Transfer->value => 'Transfer', ServiceType::Hourly->value => 'By the hour'])
                ->default(ServiceType::Transfer->value)
                ->inline()
                ->live()
                ->columnSpanFull(),
            ...self::place('pickup', 'Pick-up'),
            ...self::place('dropoff', 'Drop-off', hiddenWhenHourly: true),
            DateTimePicker::make('pickup_at')
                ->label('Pick-up date and time')
                ->seconds(false)
                ->minutesStep(5)
                ->native(false)
                ->required()
                ->live(onBlur: true),
            TextInput::make('flight_number')->label('Flight number')->maxLength(12)->placeholder('e.g. BA1442'),
            TextInput::make('hours')
                ->label('Hours')
                ->numeric()
                ->minValue(1)
                ->maxValue(24)
                ->default(4)
                ->live(onBlur: true)
                ->visible(fn (Get $get): bool => $get('service_type') === ServiceType::Hourly->value),
            TextInput::make('passengers')->numeric()->minValue(1)->maxValue(16)->default(2)->required()->live(onBlur: true),
            TextInput::make('luggage')->label('Large cases')->numeric()->minValue(0)->maxValue(16)->default(2),
            Select::make('vehicle_type_id')
                ->label('Car')
                ->options(fn (): array => VehicleType::query()->orderBy('sort_order')->get()->mapWithKeys(fn (VehicleType $v): array => [$v->id => "{$v->name} (up to {$v->passengers})"])->all())
                ->required()
                ->live(),
            Toggle::make('return_journey')
                ->label('Add a return journey')
                ->live()
                ->visible(fn (Get $get): bool => $get('service_type') !== ServiceType::Hourly->value),
            DateTimePicker::make('return_at')
                ->label('Return pick-up')
                ->seconds(false)
                ->native(false)
                ->after('pickup_at')
                ->required(fn (Get $get): bool => (bool) $get('return_journey'))
                ->visible(fn (Get $get): bool => (bool) $get('return_journey'))
                ->live(onBlur: true),
            TextInput::make('return_flight_number')->label('Return flight number')->visible(fn (Get $get): bool => (bool) $get('return_journey')),
        ];
    }

    /** @return list<\Filament\Schemas\Components\Component> */
    public static function fareComponents(): array
    {
        return [
            Grid::make(1)->schema(self::extrasFields()),
            TextInput::make('extra_stops')->label('Extra stops')->numeric()->minValue(0)->maxValue(5)->default(0)->live(onBlur: true),
            TextInput::make('promo_code')->label('Promo code')->live(onBlur: true),
            TextEntry::make('fare_preview')
                ->label('Fare')
                ->state(fn (Get $get): HtmlString => self::fareBreakdown($get)),
        ];
    }

    /** @return list<\Filament\Schemas\Components\Component> */
    private static function place(string $name, string $label, bool $hiddenWhenHourly = false): array
    {
        $visible = fn (Get $get): bool => ! $hiddenWhenHourly || $get('service_type') !== ServiceType::Hourly->value;

        return [
            Select::make("{$name}_location_id")
                ->label("{$label} (known place)")
                ->options(fn (): array => Location::query()->where('is_active', true)->orderBy('type')->orderBy('name')->get()->groupBy(fn (Location $l): string => $l->type->getLabel())->map(fn ($group) => $group->pluck('name', 'id')->all())->all())
                ->searchable()
                ->live()
                ->visible($visible)
                ->helperText('Airports, stations, hotels and venues. Or enter an address below.'),
            TextInput::make("{$name}_address")
                ->label("{$label} address")
                ->required(fn (Get $get): bool => $visible($get) && ! $get("{$name}_location_id"))
                ->visible($visible)
                ->live(onBlur: true),
            Grid::make(3)->visible(fn (Get $get): bool => $visible($get) && ! $get("{$name}_location_id"))->schema([
                TextInput::make("{$name}_postcode")->label('Postcode')->live(onBlur: true),
                TextInput::make("{$name}_latitude")->label('Latitude')->numeric()->live(onBlur: true)->helperText('Filled by address search'),
                TextInput::make("{$name}_longitude")->label('Longitude')->numeric()->live(onBlur: true),
            ])->columnSpanFull(),
        ];
    }

    /** @return list<\Filament\Schemas\Components\Component> */
    private static function extrasFields(): array
    {
        try {
            $extras = Extra::query()->where('is_active', true)->orderBy('sort_order')->get();
        } catch (Throwable) {
            return []; // before migrations have run
        }

        return $extras->map(fn (Extra $extra) => TextInput::make("extras.{$extra->code}")
            ->label($extra->name.' ('.($extra->price_pence ? Money::pence($extra->price_pence)->format() : 'free').')')
            ->numeric()
            ->minValue(0)
            ->maxValue($extra->max_quantity)
            ->default(0)
            ->live(onBlur: true))->values()->all();
    }

    /** @param array<string, mixed> $data */
    public static function journeyFrom(array $data): JourneyData
    {
        $place = static fn (string $end): array => [
            'location_id' => $data["{$end}_location_id"] ?? null,
            'address' => $data["{$end}_address"] ?? null,
            'postcode' => $data["{$end}_postcode"] ?? null,
            'latitude' => filled($data["{$end}_latitude"] ?? null) ? (float) $data["{$end}_latitude"] : null,
            'longitude' => filled($data["{$end}_longitude"] ?? null) ? (float) $data["{$end}_longitude"] : null,
        ];

        $service = ServiceType::from($data['service_type'] ?? ServiceType::Transfer->value);

        return new JourneyData(
            service: $service,
            vehicleTypeId: (int) $data['vehicle_type_id'],
            pickup: $place('pickup'),
            dropoff: $service === ServiceType::Hourly ? null : $place('dropoff'),
            pickupAt: CarbonImmutable::parse($data['pickup_at'], config('app.timezone')),
            passengers: (int) ($data['passengers'] ?? 1),
            luggage: (int) ($data['luggage'] ?? 0),
            hours: (int) ($data['hours'] ?? 0),
            returnJourney: (bool) ($data['return_journey'] ?? false),
            returnAt: filled($data['return_at'] ?? null) ? CarbonImmutable::parse($data['return_at'], config('app.timezone')) : null,
            extras: array_filter(array_map('intval', $data['extras'] ?? [])),
            extraStops: (int) ($data['extra_stops'] ?? 0),
            promoCode: filled($data['promo_code'] ?? null) ? $data['promo_code'] : null,
            partnerId: filled($data['partner_id'] ?? null) ? (int) $data['partner_id'] : null,
            flightNumber: filled($data['flight_number'] ?? null) ? strtoupper(str_replace(' ', '', $data['flight_number'])) : null,
            returnFlightNumber: filled($data['return_flight_number'] ?? null) ? strtoupper(str_replace(' ', '', $data['return_flight_number'])) : null,
        );
    }

    public static function fareBreakdown(Get $get): HtmlString
    {
        $data = [];
        foreach (['service_type', 'vehicle_type_id', 'pickup_at', 'passengers', 'luggage', 'hours', 'return_journey', 'return_at', 'extras', 'extra_stops', 'promo_code', 'partner_id', 'flight_number'] as $key) {
            $data[$key] = $get($key);
        }
        foreach (['pickup', 'dropoff'] as $end) {
            foreach (['location_id', 'address', 'postcode', 'latitude', 'longitude'] as $part) {
                $data["{$end}_{$part}"] = $get("{$end}_{$part}");
            }
        }

        if (! $data['vehicle_type_id'] || ! $data['pickup_at']) {
            return new HtmlString('<span class="text-gray-500">Choose the journey, time and car to see the fare.</span>');
        }

        try {
            $quote = app(QuoteJourney::class)->handle(self::journeyFrom($data))['quote'];
        } catch (UnquotableJourney|\DomainException|\InvalidArgumentException $exception) {
            return new HtmlString('<span class="text-danger-600">'.e($exception->getMessage()).'</span>');
        }

        $rows = array_map(fn ($line): string => '<tr><td style="padding:2px 8px 2px 0">'.e($line->label).'</td><td style="text-align:right">'.e($line->amount->format()).'</td></tr>', $quote->lines);
        $promo = $quote->promo->rejectionReason ? '<p class="text-warning-600" style="margin-top:6px">'.e($quote->promo->rejectionReason).'</p>' : '';

        return new HtmlString(
            '<table style="width:100%;font-size:0.875rem">'.implode('', $rows).'</table>'
            .'<p style="margin-top:8px;font-size:1.25rem;font-weight:600">'.e($quote->total->format()).'</p>'
            .'<p class="text-gray-500" style="font-size:0.75rem">Includes VAT of '.e($quote->tax->format()).'. Free waiting: '.$quote->freeWaitingMinutes.' minutes.</p>'
            .$promo
        );
    }
}
