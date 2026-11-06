<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Support\Fields;
use App\Settings\BookingSettings;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageBooking extends BaseSettingsPage
{
    protected static string $settings = BookingSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Booking rules';

    protected static ?int $navigationSort = 2;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Taking bookings')->columns(2)->columnSpanFull()->schema([
                TextInput::make('minimum_notice_minutes')->label('Minimum notice')->suffix('minutes')->numeric()->minValue(0)->required()
                    ->helperText('Online bookings closer than this are refused and the customer is asked to call.'),
                TextInput::make('maximum_passengers')->label('Largest group online')->numeric()->minValue(1)->required()
                    ->helperText('Bigger groups are sent to the quote form.'),
                CheckboxList::make('instant_services')->label('Bookable online straight away')
                    ->options(['transfer' => 'Transfers', 'hourly' => 'By the hour', 'tour' => 'Tours'])
                    ->helperText('Unticked services go to the enquiry form instead.'),
                Toggle::make('hold_unpaid_bookings_as_pending')->label('Keep payment-link bookings pending until paid'),
            ]),
            Section::make('Waiting time and extras')->columns(2)->columnSpanFull()->schema([
                TextInput::make('free_waiting_minutes_airport')->label('Free waiting at airports')->suffix('minutes')->numeric()->minValue(0)->required(),
                TextInput::make('free_waiting_minutes_other')->label('Free waiting elsewhere')->suffix('minutes')->numeric()->minValue(0)->required(),
                TextInput::make('waiting_block_minutes')->label('Charge waiting per')->suffix('minutes')->numeric()->minValue(1)->required(),
                Fields::money('waiting_block_pence', 'Waiting charge per block')->required(),
                Fields::money('extra_stop_pence', 'Each extra stop')->required(),
                Fields::percent('return_leg_discount_bps', 'Return journey discount')->required(),
            ]),
            Section::make('Dispatch')->columns(2)->columnSpanFull()->schema([
                TextInput::make('dispatch_buffer_minutes')->label('Gap between a driver\'s jobs')->suffix('minutes')->numeric()->minValue(0)->required()
                    ->helperText('Used to warn about clashes when assigning.'),
                TextInput::make('reminder_hours_before')->label('Customer reminder')->suffix('hours before')->numeric()->minValue(1)->required(),
            ]),
        ]);
    }
}
