<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\NotificationSettings;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class ManageNotifications extends BaseSettingsPage
{
    protected static string $settings = NotificationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?string $navigationLabel = 'Alerts';

    protected static ?int $navigationSort = 6;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Staff alerts')->columns(2)->columnSpanFull()->schema([
                TagsInput::make('alert_emails')->label('Also email these addresses')->placeholder('ops@example.com')->nestedRecursiveRules(['email'])
                    ->helperText('Staff with "Gets alerts" ticked on their account are always included.')->columnSpanFull(),
                Toggle::make('alert_on_new_booking')->label('New booking'),
                Toggle::make('alert_on_new_lead')->label('New lead'),
                Toggle::make('alert_on_unassigned_job')->label('Job still has no driver'),
                TextInput::make('unassigned_alert_hours_before')->label('Warn when unassigned within')->suffix('hours of pick-up')->numeric()->minValue(1)->required(),
                CheckboxList::make('document_reminder_days')->label('Document expiry reminders')
                    ->options([30 => 'First reminder, 30 days before', 7 => 'Final reminder, 7 days before'])
                    ->dehydrateStateUsing(fn (?array $state): array => array_values(array_map('intval', $state ?? [])))
                    ->columns(2)->columnSpanFull(),
            ]),
            Section::make('Channels')->columns(2)->columnSpanFull()->schema([
                Toggle::make('sms_enabled')->label('Send SMS')->helperText('Uses the SMS provider set in Email and SMS providers.'),
                Toggle::make('whatsapp_enabled')->label('Send WhatsApp')->helperText('Needs an approved WhatsApp sender.'),
            ]),
        ]);
    }
}
