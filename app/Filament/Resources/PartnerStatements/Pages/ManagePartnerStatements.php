<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerStatements\Pages;

use App\Filament\Resources\PartnerStatements\PartnerStatementResource;
use Filament\Resources\Pages\ManageRecords;

class ManagePartnerStatements extends ManageRecords
{
    protected static string $resource = PartnerStatementResource::class;

    protected function getHeaderActions(): array
    {
        return [PartnerStatementResource::buildAction()];
    }
}
