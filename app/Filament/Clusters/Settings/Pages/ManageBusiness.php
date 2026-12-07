<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Support\Fields;
use App\Settings\BusinessSettings;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageBusiness extends BaseSettingsPage
{
    protected static string $settings = BusinessSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $navigationLabel = 'Business details';

    protected static ?int $navigationSort = 1;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Branding')->description('Logo and icon displayed on the website and admin console.')->columns(2)->columnSpanFull()->schema([
                FileUpload::make('logo_path')->label('Logo')
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                    ->disk('public')->directory('branding')->maxSize(2048)
                    ->helperText('PNG, SVG or JPG. Shown in the website header/footer and admin sidebar. Defaults to pine stag crest if not uploaded.'),
                FileUpload::make('favicon_path')->label('Favicon')
                    ->acceptedFileTypes(['image/png', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/svg+xml'])
                    ->disk('public')->directory('branding')->maxSize(1024)
                    ->helperText('Square PNG or ICO for browser tab icon on website and admin. Defaults to standard icon if empty.'),
            ]),
            Section::make('Company & Contact')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Trading name')->required(),
                TextInput::make('legal_name')->label('Registered company name'),
                Textarea::make('address')->rows(3)->required(),
                TextInput::make('phone')->label('Dispatch phone')->tel()->required(),
                TextInput::make('whatsapp_number')->label('WhatsApp number')->tel()->placeholder('+44 7700 900123')
                    ->helperText('International format (+44...). Powers floating button and direct chat links.'),
                TextInput::make('email')->email()->required(),
                TextInput::make('website_url')->label('Website')->url()->required(),
                TextInput::make('support_hours')->label('Phone hours')->placeholder('24/7, or 08:00-22:00'),
            ]),
            Section::make('Social Media Links')->description('Displayed in the website footer and contact sections.')->columns(2)->columnSpanFull()->schema([
                TextInput::make('instagram_url')->label('Instagram URL')->url()->placeholder('https://instagram.com/scotlandtours'),
                TextInput::make('facebook_url')->label('Facebook URL')->url()->placeholder('https://facebook.com/scotlandtours'),
                TextInput::make('linkedin_url')->label('LinkedIn URL')->url()->placeholder('https://linkedin.com/company/scotlandtours'),
                TextInput::make('x_url')->label('X (Twitter) URL')->url()->placeholder('https://x.com/scotlandtours'),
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
