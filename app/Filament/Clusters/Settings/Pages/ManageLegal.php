<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\LegalSettings;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Forms\Components\RichEditor;

class ManageLegal extends BaseSettingsPage
{
    protected static string $settings = LegalSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $navigationLabel = 'Legal pages';

    protected static ?int $navigationSort = 8;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            RichEditor::make('terms')->label('Terms and conditions')->columnSpanFull(),
            RichEditor::make('privacy_policy')->label('Privacy policy')->columnSpanFull(),
            RichEditor::make('cookie_policy')->label('Cookie policy')->columnSpanFull(),
        ]);
    }
}
