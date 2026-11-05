<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Domain\Messaging\Sms\SmsFailed;
use App\Domain\Messaging\Sms\SmsManager;
use App\Domain\Messaging\Support\MailConfigurator;
use App\Settings\IntegrationSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Email and SMS providers for sign-up codes and all automatic messages. Keys are stored
 * encrypted; leave a key field empty to keep the saved one. Use the test buttons after saving.
 */
class ManageIntegrations extends BaseSettingsPage
{
    protected static string $settings = IntegrationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Email and SMS providers';

    protected static ?int $navigationSort = 7;

    private const SECRETS = ['smtp_password', 'postmark_token', 'mailgun_secret', 'twilio_auth_token', 'vonage_api_secret'];

    public function form(Schema $schema): Schema
    {
        $secret = fn (string $name, string $label) => TextInput::make($name)->label($label)->password()->revealable()->autocomplete('new-password')
            ->placeholder(fn (): string => filled(app(IntegrationSettings::class)->{$name}) ? 'Saved. Leave empty to keep it.' : 'Not set');
        $is = fn (string $field, string $value) => fn (Get $get): bool => $get($field) === $value;

        return $schema->columns(2)->components([
            Section::make('Email')->columns(2)->columnSpanFull()->schema([
                Select::make('mail_provider')->label('Provider')->live()->required()->options([
                    'smtp' => 'SMTP (SendGrid, Brevo, Amazon SES, Microsoft 365, Gmail...)',
                    'postmark' => 'Postmark',
                    'mailgun' => 'Mailgun',
                    'log' => 'Do not send (write to the log, for testing)',
                ]),
                TextInput::make('mail_from_address')->label('Send from address')->email()->required(),
                TextInput::make('mail_from_name')->label('Send from name')->required(),
                TextInput::make('smtp_host')->label('SMTP server')->visible($is('mail_provider', 'smtp'))->required($is('mail_provider', 'smtp')),
                TextInput::make('smtp_port')->label('Port')->numeric()->visible($is('mail_provider', 'smtp')),
                Select::make('smtp_encryption')->label('Encryption')->options(['tls' => 'STARTTLS (port 587)', 'ssl' => 'SSL (port 465)'])->visible($is('mail_provider', 'smtp')),
                TextInput::make('smtp_username')->label('Username')->visible($is('mail_provider', 'smtp')),
                $secret('smtp_password', 'Password or API key')->visible($is('mail_provider', 'smtp')),
                $secret('postmark_token', 'Server API token')->visible($is('mail_provider', 'postmark')),
                TextInput::make('mailgun_domain')->label('Sending domain')->visible($is('mail_provider', 'mailgun')),
                Select::make('mailgun_endpoint')->label('Region')->options(['api.mailgun.net' => 'US', 'api.eu.mailgun.net' => 'EU'])->visible($is('mail_provider', 'mailgun')),
                $secret('mailgun_secret', 'API key')->visible($is('mail_provider', 'mailgun')),
            ]),
            Section::make('Text messages (SMS)')->columns(2)->columnSpanFull()->schema([
                Select::make('sms_provider')->label('Provider')->live()->required()->options([
                    'twilio' => 'Twilio',
                    'vonage' => 'Vonage',
                    'log' => 'Do not send (write to the log, for testing)',
                ]),
                TextInput::make('sms_from')->label('Sender')->helperText('Your SMS number in +44 format, or a name of up to 11 letters (e.g. ScotTours) where allowed.')
                    ->visible(fn (Get $get): bool => $get('sms_provider') !== 'log'),
                TextInput::make('twilio_account_sid')->label('Account SID')->visible($is('sms_provider', 'twilio')),
                $secret('twilio_auth_token', 'Auth token')->visible($is('sms_provider', 'twilio')),
                TextInput::make('twilio_messaging_service_sid')->label('Messaging service SID (optional)')->visible($is('sms_provider', 'twilio')),
                TextInput::make('vonage_api_key')->label('API key')->visible($is('sms_provider', 'vonage')),
                $secret('vonage_api_secret', 'API secret')->visible($is('sms_provider', 'vonage')),
            ]),
            Section::make('Sign-up codes')->columns(2)->columnSpanFull()->schema([
                TextInput::make('code_length')->label('Digits')->numeric()->minValue(4)->maxValue(8)->required(),
                TextInput::make('code_ttl_minutes')->label('Code works for')->suffix('minutes')->numeric()->minValue(2)->maxValue(60)->required(),
                TextInput::make('code_max_attempts')->label('Wrong tries allowed')->numeric()->minValue(3)->maxValue(10)->required(),
                TextInput::make('code_resend_seconds')->label('Wait before a new code')->suffix('seconds')->numeric()->minValue(30)->maxValue(600)->required(),
                Toggle::make('require_phone_verification')->label('Ask customers to confirm their mobile number when they add one'),
            ]),
        ]);
    }

    /** Secrets never go back to the browser. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (self::SECRETS as $key) {
            $data[$key] = null;
        }

        return $data;
    }

    /** An empty secret field keeps the saved value. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = app(IntegrationSettings::class);
        foreach (self::SECRETS as $key) {
            if (blank($data[$key] ?? null)) {
                $data[$key] = $current->{$key};
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        parent::afterSave();
        app(MailConfigurator::class)->apply(refresh: true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testEmail')
                ->label('Send test email')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->schema([TextInput::make('to')->email()->required()->default(fn () => auth()->user()?->email)])
                ->action(function (array $data): void {
                    app(MailConfigurator::class)->apply(refresh: true);
                    try {
                        Mail::raw('This is a test from your booking platform. Email is working.', fn ($m) => $m->to($data['to'])->subject('Test email'));
                        Notification::make()->success()->title('Test email sent to '.$data['to'])->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('The email could not be sent')->body($e->getMessage())->persistent()->send();
                    }
                }),
            Action::make('testSms')
                ->label('Send test SMS')
                ->icon(Heroicon::OutlinedDevicePhoneMobile)
                ->color('gray')
                ->schema([TextInput::make('to')->label('Mobile number')->tel()->required()->placeholder('+447700900000')])
                ->action(function (array $data): void {
                    app(IntegrationSettings::class)->refresh();
                    try {
                        $id = app(SmsManager::class)->send($data['to'], 'Test from your booking platform. Text messages are working.');
                        Notification::make()->success()->title('Test SMS sent')->body("Provider reference: {$id}")->send();
                    } catch (SmsFailed $e) {
                        Notification::make()->danger()->title('The SMS could not be sent')->body($e->getMessage())->persistent()->send();
                    }
                }),
        ];
    }
}
