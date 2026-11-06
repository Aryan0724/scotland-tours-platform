<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Models\Quotation;
use App\Domain\Documents\Support\DocumentPdf;
use Elegantly\Invoices\Models\Invoice;
use Elegantly\Invoices\Pdf\PdfInvoice;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "Download PDF" buttons for receipts, booking confirmations and quotations. */
final class DocumentActions
{
    public static function receipt(string $name = 'receiptPdf'): Action
    {
        return self::make($name, 'PDF')
            ->action(fn (Invoice $record): StreamedResponse => self::download(app(DocumentPdf::class)->receipt($record), "Receipt {$record->serial_number}.pdf"));
    }

    public static function confirmation(): Action
    {
        return self::make('confirmationPdf', 'Confirmation PDF')
            ->authorize(fn (Booking $record): bool => auth()->user()->can('view', $record))
            ->visible(fn (Booking $record): bool => ! $record->isReturnLeg())
            ->action(fn (Booking $record): StreamedResponse => self::download(app(DocumentPdf::class)->confirmation($record), "Booking {$record->reference}.pdf"));
    }

    public static function quotation(): Action
    {
        return self::make('quotationPdf', 'PDF')
            ->action(fn (Quotation $record): StreamedResponse => self::download(app(DocumentPdf::class)->quotation($record), "Quotation {$record->number}.pdf"));
    }

    private static function make(string $name, string $label): Action
    {
        return Action::make($name)->label($label)->icon(Heroicon::OutlinedArrowDownTray)->color('gray');
    }

    private static function download(PdfInvoice $pdf, string $filename): StreamedResponse
    {
        $bytes = app(DocumentPdf::class)->render($pdf);

        return response()->streamDownload(function () use ($bytes): void {
            echo $bytes;
        }, $filename, ['Content-Type' => 'application/pdf']);
    }
}
