<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\BusinessSettings;
use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

class ManageBusiness extends BaseSettingsPage
{
    protected static string $settings = BusinessSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $navigationLabel = 'Business details';

    protected static ?int $navigationSort = 1;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Company')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Trading name')->required(),
                TextInput::make('legal_name')->label('Registered company name'),
                Textarea::make('address')->rows(3)->required(),
                TextInput::make('phone')->tel()->required(),
                TextInput::make('email')->email()->required(),
                TextInput::make('website_url')->label('Website')->url()->required(),
                TextInput::make('support_hours')->label('Phone hours')->placeholder('24/7, or 7am to 11pm'),
            ]),
            Section::make('Licensing')->description('Shown in the website footer and on invoices, as the council requires.')->columns(2)->columnSpanFull()->schema([
                TextInput::make('phv_operator_licence')->label('PHV operator licence number'),
                TextInput::make('licensing_authority')->label('Licensing council'),
            ]),
            Section::make('VAT')->columns(2)->columnSpanFull()->schema([
                Toggle::make('vat_registered')->label('VAT registered')->live(),
                TextInput::make('vat_number')->label('VAT number')->visible(fn (Get $get): bool => (bool) $get('vat_registered')),
                Fields::percent('vat_rate_bps', 'VAT rate')->visible(fn (Get $get): bool => (bool) $get('vat_registered'))->required(),
                Toggle::make('prices_include_vat')->label('Prices include VAT')->helperText('Off: VAT is added at checkout.')->visible(fn (Get $get): bool => (bool) $get('vat_registered')),
            ]),
        ]);
    }
}
