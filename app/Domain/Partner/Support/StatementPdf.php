<?php

declare(strict_types=1);

namespace App\Domain\Partner\Support;

use App\Domain\Partner\Models\PartnerStatement;
use App\Settings\BusinessSettings;
use Spatie\LaravelPdf\Enums\Format;
use Spatie\LaravelPdf\Facades\Pdf;

/**
 * Renders a partner statement as a PDF. Uses the driver set in config/laravel-pdf.php;
 * the project defaults to DomPDF so no headless Chrome is needed on the server.
 */
final readonly class StatementPdf
{
    public function __construct(private BusinessSettings $business) {}

    public function filename(PartnerStatement $statement): string
    {
        return "{$statement->number}.pdf";
    }

    /** Raw PDF bytes. */
    public function render(PartnerStatement $statement): string
    {
        $statement->loadMissing(['partner', 'commissions.booking']);

        $base64 = Pdf::view('pdf.partner-statement', [
            'statement' => $statement,
            'partner' => $statement->partner,
            'business' => $this->business,
            'lines' => $statement->commissions->sortBy(fn ($c) => $c->booking?->completed_at)->values(),
        ])->format(Format::A4)->base64();

        return (string) base64_decode($base64, true);
    }
}
