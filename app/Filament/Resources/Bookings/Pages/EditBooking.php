<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Support\Auth\Permission;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edits notes, flags and contact details. Journey changes go through "Change journey"
 * on the booking page so the fare is recalculated and the driver told.
 */
class EditBooking extends EditRecord
{
    protected static string $resource = BookingResource::class;

    private const FULL = ['flight_number', 'lead_passenger_name', 'lead_passenger_phone', 'luggage', 'customer_notes', 'internal_notes', 'flags'];

    private const LIMITED = ['lead_passenger_name', 'lead_passenger_phone', 'customer_notes', 'internal_notes'];

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $allowed = auth()->user()->can(Permission::BookingsUpdate) ? self::FULL : self::LIMITED;

        return array_intersect_key($data, array_flip($allowed));
    }

    protected function getRedirectUrl(): string
    {
        return BookingResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
