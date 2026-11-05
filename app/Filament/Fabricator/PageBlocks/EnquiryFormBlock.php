<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Domain\Crm\Enums\LeadService;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Enquiry form: A quote request form. Enquiries arrive in Sales › Leads. */
final class EnquiryFormBlock extends PageBlock
{
    protected static string $name = 'enquiry_form';

    protected static ?string $component = 'site.blocks.enquiry-form';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Enquiry form')
            ->schema([
                TextInput::make('heading')->default('Tell us about your trip')->maxLength(120),
                Textarea::make('intro')->rows(2)->maxLength(300),
                Select::make('service')->label('Preselected service')->options(LeadService::options())->placeholder('Let the customer choose'),
            ]);
    }
}
