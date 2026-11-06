<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Branding and wording for the PDFs we send: receipts, booking confirmations and quotations.
 * The layout is fixed in code (resources/views/vendor/invoices/scotland); staff edit these.
 */
class DocumentSettings extends Settings
{
    /** Path on the public disk, or null to print the business name instead. */
    public ?string $logo_path;

    /** Hex colour for headings and the totals bar, e.g. #1F4E46. */
    public string $accent_colour;

    public ?string $receipt_intro;

    public ?string $receipt_footer;

    public ?string $confirmation_intro;

    public ?string $confirmation_footer;

    public ?string $quotation_intro;

    public ?string $quotation_terms;

    public ?string $quotation_footer;

    /** Bank details printed on quotations, one per line. */
    public ?string $payment_details;

    public static function group(): string
    {
        return 'documents';
    }
}
