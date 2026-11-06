<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Domain\Crm\Models\Lead;
use App\Domain\Crm\Models\Quotation;
use App\Domain\Documents\Support\DocumentPdf;
use App\Settings\DocumentSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Logo, colour and wording for receipts, booking confirmations and quotations (PDF). */
class ManageDocuments extends BaseSettingsPage
{
    protected static string $settings = DocumentSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Receipts and quotations';

    protected static ?string $title = 'Receipts and quotations';

    protected static ?int $navigationSort = 6;

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Branding')->description('Company details come from Business details.')->columns(2)->columnSpanFull()->schema([
                FileUpload::make('logo_path')->label('Logo')->image()->disk('public')->directory('branding')->maxSize(2048)
                    ->helperText('PNG or JPG, wide rather than tall. Without a logo the trading name is printed.'),
                ColorPicker::make('accent_colour')->label('Accent colour')->regex('/^#[0-9a-fA-F]{6}$/')->required(),
            ]),
            Section::make('Receipt')->columns(2)->columnSpanFull()->schema([
                Textarea::make('receipt_intro')->label('Opening text')->rows(3),
                Textarea::make('receipt_footer')->label('Closing text')->rows(3),
            ]),
            Section::make('Booking confirmation')->columns(2)->columnSpanFull()->schema([
                Textarea::make('confirmation_intro')->label('Opening text')->rows(3),
                Textarea::make('confirmation_footer')->label('Closing text')->rows(3),
            ]),
            Section::make('Quotation')->columns(2)->columnSpanFull()->schema([
                Textarea::make('quotation_intro')->label('Opening text')->rows(3),
                Textarea::make('quotation_footer')->label('Closing text')->rows(3),
                Textarea::make('quotation_terms')->label('Standard terms')->rows(4)->helperText('Printed after any terms written on the quotation itself.'),
                Textarea::make('payment_details')->label('How to pay')->rows(4)->placeholder("Bank: ...\nSort code: ...\nAccount: ...")->helperText('Bank details for quotations. Leave empty to leave them off.'),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sample')
                ->label('Download sample quotation')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(function (): StreamedResponse {
                    $quotation = new Quotation([
                        'number' => 'Q-SAMPLE',
                        'items' => [
                            ['label' => 'Executive car, Edinburgh Airport to St Andrews', 'quantity' => 1, 'unit_pence' => 14500],
                            ['label' => 'Full-day chauffeur, Highlands tour', 'quantity' => 2, 'unit_pence' => 52000],
                        ],
                        'total_pence' => 118500,
                        'valid_until' => now()->addDays(14),
                        'terms' => null,
                    ]);
                    $quotation->setRelation('lead', new Lead(['name' => 'Sample Customer', 'email' => 'customer@example.com', 'company' => null, 'phone' => null]));

                    $pdf = app(DocumentPdf::class);
                    $bytes = $pdf->render($pdf->quotation($quotation));

                    return response()->streamDownload(function () use ($bytes): void {
                        echo $bytes;
                    }, 'Sample quotation.pdf', ['Content-Type' => 'application/pdf']);
                }),
        ];
    }
}
