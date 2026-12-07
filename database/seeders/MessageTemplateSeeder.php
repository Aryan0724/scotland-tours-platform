<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Messaging\Enums\MessageChannel;
use App\Domain\Messaging\Models\MessageTemplate;
use App\Domain\Messaging\Support\MessageCatalogue;
use Illuminate\Database\Seeder;

/**
 * Default wording for every automatic email and SMS. Existing templates are never
 * overwritten, so the owner's edits survive a re-run; new message types are added.
 */
final class MessageTemplateSeeder extends Seeder
{
    /** key => [email subject or null, email body or null (no email), sms body or null (no text)] */
    private const TEMPLATES = [
        'booking_confirmed' => [
            'Booking confirmed: {{reference}}',
            "Hello {{customer_name}},\n\nThank you for booking with {{business_name}}. Your trip is confirmed.\n\n{{pickup_at}}\nFrom: {{pickup}}\nTo: {{dropoff}}\nCar: {{vehicle}} for {{passengers}}\nTotal: {{total}}\n\nWe will send your driver's details before pick-up. Free waiting: {{free_waiting_minutes}} minutes.",
            '{{business_name}}: booking {{reference}} confirmed for {{pickup_at}}. Manage it at {{manage_url}}',
        ],
        'payment_receipt' => [
            'Payment received: {{reference}}',
            "Hello {{customer_name}},\n\nWe have received your payment of {{total}} for booking {{reference}}. Thank you.",
            null,
        ],
        'payment_link' => [
            'Complete your booking {{reference}}',
            "Hello {{customer_name}},\n\nThank you for booking with {{business_name}}. Please pay {{balance}} using the secure link below for your trip on {{pickup_at}}.",
            '{{business_name}}: pay {{balance}} for booking {{reference}}: {{payment_url}}',
        ],
        'trip_reminder' => [
            'Your trip tomorrow: {{reference}}',
            "Hello {{customer_name}},\n\nA reminder of your trip on {{pickup_at}} from {{pickup}} to {{dropoff}}.\n\nIf your flight number or plans have changed, please let us know.",
            '{{business_name}}: reminder, pick-up {{pickup_at}} at {{pickup}}. Questions? Call {{business_phone}}',
        ],
        'driver_assigned' => [
            'Your driver for {{reference}}',
            "Hello {{customer_name}},\n\nYour driver is {{driver_name}} ({{driver_phone}}), in a {{vehicle_description}}, registration {{vehicle_plate}}.",
            '{{business_name}}: your driver is {{driver_name}}, {{vehicle_description}} {{vehicle_plate}}. Phone {{driver_phone}}',
        ],
        'driver_on_the_way' => [null, null, '{{business_name}}: {{driver_name}} is on the way in a {{vehicle_description}} ({{vehicle_plate}}).'],
        'driver_arrived' => [null, null, '{{business_name}}: {{driver_name}} has arrived at {{pickup}}. Phone {{driver_phone}}'],
        'booking_changed' => [
            'Change request accepted: {{reference}}',
            "Hello {{customer_name}},\n\nYour booking change request has been accepted and your trip details are updated:\n\n{{pickup_at}}\nFrom: {{pickup}}\nTo: {{dropoff}}\nTotal: {{total}}\nBalance due: {{balance}}",
            null,
        ],
        'booking_cancelled' => [
            'Booking cancelled: {{reference}}',
            "Hello {{customer_name}},\n\nYour booking {{reference}} for {{pickup_at}} has been cancelled. Any refund due will be sent to your original payment method.",
            null,
        ],
        'booking_refunded' => [
            'Refund issued: {{reference}}',
            "Hello {{customer_name}},\n\nWe have refunded {{refund_amount}} for booking {{reference}}. It usually reaches your account in 5 to 10 working days.",
            null,
        ],
        'review_request' => [
            'How was your trip?',
            "Hello {{customer_name}},\n\nThank you for travelling with {{business_name}}. If you have a minute, we would be grateful for a review: {{review_url}}",
            null,
        ],
        'driver_job_assigned' => [null, null, 'New job {{reference}}: {{pickup_at}}, {{pickup}} to {{dropoff}}. Open the driver app to accept.'],
        'driver_job_changed' => [null, null, 'Job {{reference}} has changed: {{pickup_at}}, {{pickup}} to {{dropoff}}. Check the driver app.'],
        'driver_job_removed' => [null, null, 'Job {{reference}} on {{pickup_at}} has been removed from your list.'],
        'document_expiring' => [
            'Your {{document}} expires on {{expires_on}}',
            "Hello,\n\nYour {{document}} expires on {{expires_on}}. Please send us the renewed document so we can keep giving you trips.",
            '{{business_name}}: your {{document}} expires {{expires_on}}. Please send the renewal to the office.',
        ],
        'chat_unread' => [
            null,
            null,
            '{{business_name}}: you have a new message from {{chat_from}}. Open the {{business_name}} app to read it.',
        ],
        'ticket_received' => [
            'We have your message: {{ticket_reference}}',
            "Hello {{customer_name}},\n\nThank you for getting in touch. We have logged \"{{ticket_title}}\" as {{ticket_reference}} and will reply as soon as we can.\n\nYou can follow it in the {{business_name}} app under Account, Help.",
            null,
        ],
        'ticket_reply' => [
            'Reply about {{ticket_reference}}',
            "Hello {{customer_name}},\n\nWe have replied about \"{{ticket_title}}\" ({{ticket_reference}}):\n\n{{ticket_reply}}\n\nYou can reply in the {{business_name}} app.",
            '{{business_name}}: we have replied about {{ticket_reference}}. Open the app to read it.',
        ],
    ];

    public function run(): void
    {
        foreach (self::TEMPLATES as $key => [$subject, $body, $sms]) {
            $name = MessageCatalogue::name($key);
            $offset = $key === 'trip_reminder' ? 1440 : null;

            if ($body !== null) {
                MessageTemplate::query()->firstOrCreate(['key' => $key, 'channel' => MessageChannel::Mail], [
                    'name' => $name, 'subject' => $subject, 'body' => $body, 'is_enabled' => true, 'send_offset_minutes' => $offset,
                ]);
            }
            if ($sms !== null) {
                MessageTemplate::query()->firstOrCreate(['key' => $key, 'channel' => MessageChannel::Sms], [
                    'name' => $name, 'body' => $sms, 'is_enabled' => true, 'send_offset_minutes' => $offset,
                ]);
            }
        }
    }
}
