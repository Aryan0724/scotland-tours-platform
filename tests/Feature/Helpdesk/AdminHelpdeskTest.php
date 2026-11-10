<?php

declare(strict_types=1);

use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\TicketPriority;
use App\Domain\Helpdesk\Enums\TicketStatus;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Models\Ticket;
use App\Filament\Pages\ChatInbox;
use App\Filament\Resources\Tickets\Pages\CreateTicket;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Support\Auth\Role;
use Coderflex\LaravelTicket\Models\Category;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

use function Tests\Feature\Helpdesk\hdCustomerAccount;
use function Tests\Feature\Helpdesk\hdDriver;
use function Tests\Feature\Helpdesk\hdJob;
use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

/*
 * The admin screens driven the way staff use them: forms filled in and buttons pressed,
 * so a form field that returns an unexpected type fails here rather than in production.
 */

beforeEach(function (): void {
    seedPlatform();
    Notification::fake();
    Filament::setCurrentPanel('admin');
});

it('creates a ticket from the admin form', function (): void {
    $job = hdJob(hdDriver());
    $this->actingAs(staff(Role::SupportStaff), 'web');

    Livewire::test(CreateTicket::class)
        ->fillForm([
            'category_id' => Category::query()->where('slug', 'lost-property')->value('id'),
            'title' => 'Phone left in the car',
            'description' => 'Customer called about a black phone.',
            'priority' => TicketPriority::High->value,
            'booking_id' => $job->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $ticket = Ticket::query()->sole();
    expect($ticket->priority)->toBe(TicketPriority::High)
        ->and($ticket->source)->toBe(Party::Staff)
        ->and($ticket->customer_id)->toBe($job->customer_id)
        ->and($ticket->driver_id)->toBe($job->driver_id);
});

it('fills the customer and driver from the booking on the ticket form', function (): void {
    $job = hdJob(hdDriver());
    $this->actingAs(staff(Role::SupportStaff), 'web');

    Livewire::test(CreateTicket::class)
        ->set('data.booking_id', $job->id)
        ->assertFormSet([
            'customer_id' => $job->customer_id,
            'driver_id' => $job->driver_id,
        ]);
});

it('handles a ticket with the header buttons', function (): void {
    $job = hdJob(hdDriver());
    $customer = hdCustomerAccount($job);
    Sanctum::actingAs($customer, ['customer']);
    $reference = $this->postJson('/api/v1/me/tickets', ['category' => 'complaint', 'title' => 'Late pick-up', 'description' => 'Fifteen minutes late.'])
        ->assertCreated()->json('ticket.reference');

    $support = staff(Role::SupportStaff);
    $this->actingAs($support, 'web');
    $page = fn () => Livewire::test(ViewTicket::class, ['record' => $reference]);

    $page()->callAction('note', data: ['body' => 'Traffic on the bypass.'])->assertHasNoActionErrors();
    $page()->callAction('reply', data: ['body' => 'Sorry about the wait.'])->assertHasNoActionErrors();
    $page()->callAction('assign', data: ['assigned_to' => $support->id, 'priority' => TicketPriority::High->value, 'category_id' => null])->assertHasNoActionErrors();

    $ticket = Ticket::query()->where('reference', $reference)->sole();
    expect($ticket->replies()->count())->toBe(3)
        ->and($ticket->replies()->where('is_internal', true)->count())->toBe(1)
        ->and($ticket->assigned_to)->toBe($support->id)
        ->and($ticket->priority)->toBe(TicketPriority::High)
        ->and($ticket->awaiting_reply)->toBeFalse();

    $page()->callAction('close', data: ['resolved' => true, 'lock' => false])->assertHasNoActionErrors();
    expect($ticket->refresh()->status)->toBe(TicketStatus::Closed)->and($ticket->is_resolved)->toBeTrue();

    $page()->callAction('reopen')->assertHasNoActionErrors();
    expect($ticket->refresh()->status)->toBe(TicketStatus::Open);

    $page()->callAction('archive')->assertHasNoActionErrors();
    expect($ticket->refresh()->status)->toBe(TicketStatus::Archived);
});

it('answers a chat and raises a ticket from the inbox', function (): void {
    $job = hdJob(hdDriver());
    $customer = hdCustomerAccount($job);
    Sanctum::actingAs($customer, ['customer']);
    $id = $this->postJson('/api/v1/me/chats', ['body' => 'I left my umbrella.', 'booking_reference' => $job->reference])
        ->assertCreated()->json('thread.id');

    $support = staff(Role::SupportStaff);
    $this->actingAs($support, 'web');

    Livewire::test(ChatInbox::class)
        ->assertSee('I left my umbrella.')
        ->call('open', $id)
        ->call('assignToMe')
        ->set('reply', 'We have it at the office.')
        ->call('send')
        ->assertSee('We have it at the office.')
        ->callAction('raiseTicket', data: [
            'category_id' => Category::query()->where('slug', 'lost-property')->value('id'),
            'title' => 'Umbrella',
            'priority' => TicketPriority::Normal->value,
            'description' => 'Black umbrella, back seat.',
        ])
        ->assertHasNoActionErrors()
        ->call('close');

    $thread = ChatThread::query()->findOrFail($id);
    expect($thread->assigned_to)->toBe($support->id)
        ->and($thread->awaiting_reply)->toBeFalse()
        ->and($thread->isOpen())->toBeFalse()
        ->and(Ticket::query()->where('thread_id', $id)->sole()->booking_id)->toBe($job->id);
});
