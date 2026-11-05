<?php

declare(strict_types=1);

namespace App\Filament\Resources\TransferRoutes\Pages;

use App\Domain\Catalog\Models\TransferRoute;
use App\Filament\Resources\TransferRoutes\RouteFareImporter;
use App\Filament\Resources\TransferRoutes\TransferRouteResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListTransferRoutes extends ListRecords
{
    protected static string $resource = TransferRouteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make()
                ->label('Import fares from CSV')
                ->importer(RouteFareImporter::class)
                ->authorize('create', TransferRoute::class),
            CreateAction::make(),
        ];
    }
}
