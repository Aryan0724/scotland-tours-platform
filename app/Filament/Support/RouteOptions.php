<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Domain\Catalog\Models\TransferRoute;

/** "Edinburgh Airport → Edinburgh city centre" options for route selects. */
final class RouteOptions
{
    /** @return array<int, string> */
    public static function all(): array
    {
        return TransferRoute::query()
            ->with(['pickupLocation', 'pickupZone', 'dropoffLocation', 'dropoffZone'])
            ->get()
            ->mapWithKeys(fn (TransferRoute $r): array => [$r->id => $r->pickupLabel().' → '.$r->dropoffLabel()])
            ->sort()
            ->all();
    }
}
