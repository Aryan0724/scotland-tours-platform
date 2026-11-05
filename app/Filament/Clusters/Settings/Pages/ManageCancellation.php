<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\CancellationSettings;
use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class ManageCancellation extends BaseSettingsPage
{
    protected static string $settings = CancellationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static ?string $navigationLabel = 'Cancellations';

    protected static ?int $navigationSort = 3;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Repeater::make('rules')
                ->label('Refund by notice given')
                ->helperText('The first rule the cancellation meets applies, checked from the longest notice down. Example: 24 hours or more = 100%, less = 0%.')
                ->schema([
                    TextInput::make('hours_before')->label('At least')->suffix('hours before pick-up')->numeric()->minValue(0)->required(),
                    Fields::percent('refund_bps', 'Refund')->required(),
                ])
                ->columns(2)
                ->minItems(1)
                ->reorderable(false)
                ->columnSpanFull(),
            Toggle::make('refunds_need_approval')->label('Customer refunds need staff approval')
                ->helperText('Off: refunds for customer cancellations are sent automatically.')->columnSpanFull(),
        ]);
    }
}
