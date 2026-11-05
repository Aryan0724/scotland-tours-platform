<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\MarketingSettings;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class ManageMarketing extends BaseSettingsPage
{
    protected static string $settings = MarketingSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Tracking';

    protected static ?int $navigationSort = 7;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('google_analytics_id')->label('Google Analytics 4 ID')->placeholder('G-XXXXXXXXXX')->regex('/^G-[A-Z0-9]+$/'),
            TextInput::make('google_ads_id')->label('Google Ads ID')->placeholder('AW-XXXXXXXXX')->regex('/^AW-[0-9]+$/'),
            TextInput::make('meta_pixel_id')->label('Meta Pixel ID')->numeric(),
            Toggle::make('cookie_banner_enabled')->label('Ask for cookie consent')
                ->helperText('Tracking only loads after the visitor agrees. Required under UK GDPR.'),
        ]);
    }
}
