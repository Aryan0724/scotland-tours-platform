<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Support\Fields;
use App\Settings\PartnerSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManagePartners extends BaseSettingsPage
{
    protected static string $settings = PartnerSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Partners';

    protected static ?int $navigationSort = 5;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Fields::percent('default_commission_bps', 'Default commission for new partners')->required(),
            TextInput::make('default_payment_terms_days')->label('Default invoice terms')->suffix('days')->numeric()->minValue(0)->required(),
            TextInput::make('statement_day_of_month')->label('Build statements on day')->numeric()->minValue(1)->maxValue(28)->required()
                ->helperText('Drafts for last month are built on this day.'),
            TextInput::make('overdue_hold_after_days')->label('Pause bookings when an invoice is overdue by')->suffix('days')->numeric()->minValue(1)->required(),
        ]);
    }
}
