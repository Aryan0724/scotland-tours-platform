<?php

declare(strict_types=1);

use App\Domain\Helpdesk\Actions\ManageTicket;
use App\Domain\Helpdesk\Actions\ReplyToTicket;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\TicketStatus;
use App\Domain\Helpdesk\Models\Ticket;
use App\Domain\Messaging\Notifications\StaffAlert;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Filament\Resources\Tickets\TicketResource;
use App\Support\Auth\Permission;
use App\Support\Auth\Role;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

use function Tests\Feature\Helpdesk\hdCustomerAccount;
use function Tests\Feature\Helpdesk\hdDriver;
use function Tests\Feature\Helpdesk\hdJob;
use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedPlatform();
    Notification::fake();
});

it('lets a customer report an issue about their booking', function (): void {
    $support = staff(Role::SupportStaff);
    $job = hdJob(hdDriver());
    $customer = hdCustomerAccount($job);
    Sanctum::actingAs($customer, ['customer']);

    $this->getJson('/api/v1/me/tickets/categories')->assertOk()->assertJsonPath('data.0.slug', 'lost-property');

    $response = $this->postJson('/api/v1/me/tickets', [
        'category' => 'lost-property',
        'title' => 'Left my jacket in the car',
        'description' => 'A navy jacket, back seat.',
        'booking_reference' => $job->reference,
    ])->assertCreated()
        ->assertJsonPath('ticket.status.label', 'Waiting for us')
        ->assertJsonPath('ticket.booking_reference', $job->reference)
        ->assertJsonPath('ticket.replies.0.body', 'A navy jacket, back seat.')
        ->assertJsonPath('ticket.replies.0.mine', true)
        ->assertJsonMissingPath('ticket.priority');

    $ticket = Ticket::query()->where('reference', $response->json('ticket.reference'))->sole();
    expect($ticket->reference)->toStartWith('TK-')
        ->and($ticket->source)->toBe(Party::Customer)
        ->and($ticket->customer_id)->toBe($job->customer_id)
        ->and($ticket->driver_id)->toBeNull(); // the driver never sees complaints about them

    Notification::assertSentTo($support, StaffAlert::class);
    Notification::assertSentTo($job->customer, TemplatedNotification::class, fn (TemplatedNotification $n): bool => $n->templateKey === 'ticket_received'
        && $n->extra['ticket_reference'] === $ticket->reference
        && $n->extra['customer_name'] === 'James');

    $this->getJson('/api/v1/me/tickets')->assertOk()->assertJsonPath('data.0.reference', $ticket->reference);
});

it('keeps internal notes from the customer and emails staff replies', function (): void {
    $support = staff(Role::SupportStaff);
    $job = hdJob(hdDriver());
    $customer = hdCustomerAccount($job);
    Sanctum::actingAs($customer, ['customer']);
    $reference = $this->postJson('/api/v1/me/tickets', ['category' => 'complaint', 'title' => 'Driver was late', 'description' => 'Twenty minutes late.'])
        ->assertCreated()->json('ticket.reference');
    $ticket = Ticket::query()->where('reference', $reference)->sole();

    app(ReplyToTicket::class)->handle($ticket, $support, Party::Staff, 'Checked the GPS: traffic on the A8.', internal: true);
    expect($ticket->refresh()->awaiting_reply)->toBeTrue();
    Notification::assertNotSentTo($job->customer, TemplatedNotification::class, fn (TemplatedNotification $n): bool => $n->templateKey === 'ticket_reply');

    app(ReplyToTicket::class)->handle($ticket, $support, Party::Staff, 'Sorry about that. We have refunded £5.');
    expect($ticket->refresh()->awaiting_reply)->toBeFalse();
    Notification::assertSentTo($job->customer, TemplatedNotification::class, fn (TemplatedNotification $n): bool => $n->templateKey === 'ticket_reply'
        && str_contains($n->extra['ticket_reply'], 'refunded'));

    $this->getJson("/api/v1/me/tickets/{$reference}")
        ->assertOk()
        ->assertJsonCount(2, 'ticket.replies')
        ->assertJsonPath('ticket.replies.1.from', 'staff')
        ->assertJsonPath('ticket.status.label', 'Waiting for you')
        ->assertDontSee('GPS');
});

it('reopens a closed ticket when the customer replies, unless it is closed for replies', function (): void {
    $job = hdJob(hdDriver());
    $customer = hdCustomerAccount($job);
    Sanctum::actingAs($customer, ['customer']);
    $reference = $this->postJson('/api/v1/me/tickets', ['category' => 'other', 'title' => 'Receipt', 'description' => 'Please resend my receipt.'])->json('ticket.reference');
    $ticket = Ticket::query()->where('reference', $reference)->sole();

    app(ManageTicket::class)->close($ticket, resolved: true);
    expect($ticket->refresh()->status)->toBe(TicketStatus::Closed)->and($ticket->is_resolved)->toBeTrue();

    $this->postJson("/api/v1/me/tickets/{$reference}/messages", ['body' => 'Still not arrived.'])->assertCreated()
        ->assertJsonPath('ticket.status.value', 'open');
    expect($ticket->refresh()->is_resolved)->toBeFalse();

    app(ManageTicket::class)->close($ticket, resolved: true);
    app(ManageTicket::class)->lock($ticket, true);
    $this->postJson("/api/v1/me/tickets/{$reference}/messages", ['body' => 'Hello?'])->assertStatus(409);
});

it('shows people only their own tickets', function (): void {
    $driver = hdDriver();
    $job = hdJob($driver);
    $customer = hdCustomerAccount($job);

    Sanctum::actingAs($customer, ['customer']);
    $complaint = $this->postJson('/api/v1/me/tickets', ['category' => 'driver-vehicle', 'title' => 'Car smelled of smoke', 'description' => 'Strong smell.', 'booking_reference' => $job->reference])
        ->assertCreated()->json('ticket.reference');

    Sanctum::actingAs($driver->user, ['driver']);
    $own = $this->postJson('/api/v1/me/tickets', ['category' => 'app-problem', 'title' => 'App froze', 'description' => 'At drop-off.', 'booking_reference' => $job->reference])
        ->assertCreated()->json('ticket.reference');
    $this->getJson('/api/v1/me/tickets')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.reference', $own);
    $this->getJson("/api/v1/me/tickets/{$complaint}")->assertNotFound();

    Sanctum::actingAs($customer, ['customer']);
    $this->getJson("/api/v1/me/tickets/{$own}")->assertNotFound();
    $this->postJson('/api/v1/me/tickets', ['category' => 'other', 'title' => 'x', 'description' => 'y', 'booking_reference' => hdJob(null, 'someone@example.com')->reference])
        ->assertUnprocessable()->assertJsonValidationErrors('booking_reference');
    $this->postJson('/api/v1/me/tickets', ['category' => 'nope', 'title' => 'x', 'description' => 'y'])->assertJsonValidationErrors('category');
});

it('gives the built-in roles the right chat and ticket access', function (): void {
    $agent = staff(Role::BookingAgent);

    expect(staff(Role::SupportStaff)->can(Permission::HelpdeskManage))->toBeTrue()
        ->and($agent->can(Permission::HelpdeskReply))->toBeTrue()
        ->and($agent->can(Permission::HelpdeskManage))->toBeFalse()
        ->and(staff(Role::SalesExecutive)->can(Permission::HelpdeskView))->toBeFalse();
});

it('renders the ticket screens for support staff', function (): void {
    $job = hdJob(hdDriver());
    $customer = hdCustomerAccount($job);
    Sanctum::actingAs($customer, ['customer']);
    $reference = $this->postJson('/api/v1/me/tickets', ['category' => 'other', 'title' => 'Question about my trip', 'description' => 'Can we bring a dog?'])->json('ticket.reference');

    $this->actingAs(staff(Role::SupportStaff), 'web');
    $this->get(TicketResource::getUrl('index'))->assertOk()->assertSee($reference);
    $this->get(TicketResource::getUrl('view', ['record' => $reference]))->assertOk()->assertSee('Can we bring a dog?');
    $this->get(TicketResource::getUrl('create'))->assertOk();

    $this->flushSession(); // a new sign-in, as Filament checks the session belongs to the user
    $this->actingAs(staff(Role::SalesExecutive), 'web');
    $this->get(TicketResource::getUrl('index'))->assertForbidden();
});
