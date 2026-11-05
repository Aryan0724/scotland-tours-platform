<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Fleet\Models\Document;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Filament\Resources\Drivers\DriverResource;
use App\Filament\Resources\Vehicles\VehicleResource;
use App\Support\Auth\Permission;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Licences, insurance and MOTs expiring within 30 days or already expired. */
class ExpiringDocuments extends TableWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Documents to renew';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::FleetView);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Document::query()->with('documentable')->whereDate('expires_on', '<=', now()->addDays(30))->orderBy('expires_on')->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('owner')->state(fn (Document $r): string => match (true) {
                    $r->documentable instanceof Driver => $r->documentable->name,
                    $r->documentable instanceof Vehicle => $r->documentable->registration,
                    default => '-',
                }),
                TextColumn::make('type')->badge(),
                TextColumn::make('expires_on')->label('Expires')->date('j M Y')
                    ->color(fn (Document $r): string => $r->isExpiredOn(now()) ? 'danger' : 'warning'),
            ])
            ->recordUrl(fn (Document $r): ?string => match (true) {
                $r->documentable instanceof Driver => DriverResource::getUrl('view', ['record' => $r->documentable]),
                $r->documentable instanceof Vehicle => VehicleResource::getUrl('edit', ['record' => $r->documentable]),
                default => null,
            })
            ->emptyStateHeading('Nothing due in the next 30 days');
    }
}
