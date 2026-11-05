<?php

declare(strict_types=1);

namespace App\Filament\Resources\MessageTemplates;

use App\Domain\Booking\Models\Booking;
use App\Domain\Messaging\Enums\MessageChannel;
use App\Domain\Messaging\Models\MessageTemplate;
use App\Domain\Messaging\Support\MessageCatalogue;
use App\Domain\Messaging\Support\TemplateRenderer;
use App\Filament\Resources\MessageTemplates\Pages\ManageMessageTemplates;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/** Editable wording for every email and SMS the system sends (admin guide section 12). */
class MessageTemplateResource extends Resource
{
    protected static ?string $model = MessageTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Administration;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Messages';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('key')->label('Message')->options(MessageCatalogue::options())->required()->live()
                ->disabledOn('edit')
                ->helperText(fn (Get $get): ?string => $get('key') ? MessageCatalogue::describe((string) $get('key')) : null),
            Select::make('channel')->options(MessageChannel::class)->required()->live()->disabledOn('edit')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('key', $get('key'))),
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('send_offset_minutes')->label('Send before pick-up')->suffix('minutes')->numeric()->minValue(15)->maxValue(10_080)
                ->visible(fn (Get $get): bool => $get('key') === 'trip_reminder')
                ->helperText('1440 = 24 hours.'),
            TextInput::make('subject')->maxLength(190)->columnSpanFull()
                ->visible(fn (Get $get): bool => in_array($get('channel'), [MessageChannel::Mail, MessageChannel::Mail->value], true))
                ->required(fn (Get $get): bool => in_array($get('channel'), [MessageChannel::Mail, MessageChannel::Mail->value], true)),
            Textarea::make('body')->rows(10)->required()->columnSpanFull()
                ->helperText(fn (Get $get): ?string => in_array($get('channel'), [MessageChannel::Sms, MessageChannel::Sms->value], true)
                    ? 'SMS: keep under 160 characters where possible; longer messages are sent as several parts.'
                    : 'Emails: blank lines start a new paragraph. A "Pay securely" or "Manage your booking" button is added automatically.'),
            TextEntry::make('placeholders')
                ->label('Placeholders')
                ->state(new HtmlString(implode(' ', array_map(fn (string $p): string => '<code style="font-size:12px">{{'.$p.'}}</code>', TemplateRenderer::PLACEHOLDERS))))
                ->columnSpanFull(),
            Toggle::make('is_enabled')->label('Send this message')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('key')
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold')
                    ->description(fn (MessageTemplate $r): string => MessageCatalogue::describe($r->key)),
                TextColumn::make('audience')->state(fn (MessageTemplate $r): string => MessageCatalogue::MESSAGES[$r->key]['audience'] ?? '-')->badge()->color('gray'),
                TextColumn::make('channel')->badge(),
                ToggleColumn::make('is_enabled')->label('On'),
                TextColumn::make('updated_at')->label('Edited')->since()->toggleable(),
            ])
            ->filters([SelectFilter::make('channel')->options(MessageChannel::options())])
            ->recordActions([
                Action::make('preview')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->schema(fn (MessageTemplate $record): array => [
                        TextEntry::make('rendered')->label('Using the latest booking')
                            ->state(function () use ($record): HtmlString {
                                $renderer = app(TemplateRenderer::class);
                                $context = $renderer->contextFor(Booking::query()->latest()->first());
                                $subject = $record->subject ? '<p><strong>'.e($renderer->render($record->subject, $context)).'</strong></p>' : '';

                                return new HtmlString($subject.nl2br(e($renderer->render($record->body, $context))));
                            }),
                    ]),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMessageTemplates::route('/')];
    }
}
