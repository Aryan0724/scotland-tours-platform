<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\PaymentSettings;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManagePayments extends BaseSettingsPage
{
    protected static string $settings = PaymentSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Payments';

    protected static ?int $navigationSort = 4;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('gateway_info')->label('Card payments')->columnSpanFull()
                ->state(fn (): string => config('scotland.payments.gateway') === 'stripe'
                    ? 'Stripe. Keys are set on the server (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET), never here.'
                    : 'Test mode: no real payments are taken.'),
            CheckboxList::make('accepted_methods')->label('Shown at checkout')
                ->options(['card' => 'Card', 'apple_pay' => 'Apple Pay', 'google_pay' => 'Google Pay', 'pay_driver' => 'Pay the driver'])->columns(2),
            // Deposits (require_full_payment / deposit_bps) are stored but not offered yet: online
            // bookings are paid in full so they can be confirmed automatically.
            TextInput::make('payment_link_valid_hours')->label('Payment links expire after')->suffix('hours')->numeric()->minValue(1)->maxValue(720)->required(),
        ]);
    }
}
