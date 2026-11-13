<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Pages;

use App\Domain\Customer\Models\Customer;
use App\Filament\Concerns\RefreshesRecordAfterActions;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewCustomer extends ViewRecord
{
    use RefreshesRecordAfterActions;

    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return $this->refreshingRecord([
            Action::make('newBooking')
                ->label('New booking')
                ->icon(Heroicon::OutlinedPlus)
                ->url(fn (Customer $record): string => BookingResource::getUrl('create', ['customer' => $record->getKey()]))
                ->visible(fn (): bool => BookingResource::canCreate()),
            EditAction::make(),
            ActionGroup::make([
                CustomerResource::mergeAction(),
                CustomerResource::blockAction(),
                CustomerResource::exportDataAction(),
                CustomerResource::eraseDataAction(),
            ]),
        ]);
    }
}
