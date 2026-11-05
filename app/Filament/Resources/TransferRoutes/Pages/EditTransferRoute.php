<?php

declare(strict_types=1);

namespace App\Filament\Resources\TransferRoutes\Pages;

use App\Filament\Resources\TransferRoutes\TransferRouteResource;
use Filament\Resources\Pages\EditRecord;

class EditTransferRoute extends EditRecord
{
    protected static string $resource = TransferRouteResource::class;
}
