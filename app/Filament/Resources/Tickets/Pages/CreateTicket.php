<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tickets\Pages;

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Actions\RaiseTicket;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\TicketPriority;
use App\Filament\Resources\Tickets\TicketResource;
use Coderflex\LaravelTicket\Models\Category;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** A ticket staff open themselves, for example after a phone call. Same action as the apps. */
class CreateTicket extends CreateRecord
{
    protected static string $resource = TicketResource::class;

    protected static ?string $title = 'New ticket';

    protected function handleRecordCreation(array $data): Model
    {
        $booking = filled($data['booking_id'] ?? null) ? Booking::query()->with(['customer', 'driver'])->find($data['booking_id']) : null;

        return app(RaiseTicket::class)->handle(
            raisedBy: auth()->user(),
            source: Party::Staff,
            title: (string) $data['title'],
            description: (string) $data['description'],
            category: Category::query()->find($data['category_id']),
            booking: $booking,
            customer: filled($data['customer_id'] ?? null) ? Customer::query()->find($data['customer_id']) : null,
            driver: filled($data['driver_id'] ?? null) ? Driver::query()->find($data['driver_id']) : $booking?->driver,
            priority: TicketPriority::from((string) $data['priority']),
        );
    }

    protected function getRedirectUrl(): string
    {
        return TicketResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
