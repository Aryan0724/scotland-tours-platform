<?php

declare(strict_types=1);

use App\Domain\Booking\Actions\AssignDriver;
use App\Domain\Booking\Actions\TransitionBooking;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Helpdesk\Actions\SendChatMessage;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\ThreadKind;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Settings\BusinessSettings;
use App\Support\Api\ManageToken;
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

it('opens the trip chat when the driver accepts, and not before', function (): void {
    $driver = hdDriver();
    $job = hdJob($driver);
    $customer = hdCustomerAccount($job);

    Sanctum::actingAs($customer, ['customer']);
    $this->getJson("/api/v1/bookings/{$job->reference}/chat")
        ->assertOk()
        ->assertJsonPath('thread.kind', 'trip')
        ->assertJsonPath('thread.can_reply', false)
        ->assertJsonPath('thread.title', 'Your driver Morag');
    $this->postJson("/api/v1/bookings/{$job->reference}/chat/messages", ['body' => 'Hello?'])->assertStatus(409);

    Sanctum::actingAs($driver->user, ['driver']);
    $this->postJson("/api/v1/driver/jobs/{$job->id}/accept")->assertOk();

    Sanctum::actingAs($customer, ['customer']);
    $this->postJson("/api/v1/bookings/{$job->reference}/chat/messages", ['body' => 'We are at the main exit.'])
        ->assertCreated()
        ->assertJsonPath('message.mine', true)
        ->assertJsonPath('message.from', 'customer');

    Sanctum::actingAs($driver->user, ['driver']);
    $this->getJson("/api/v1/driver/jobs/{$job->id}/chat")
        ->assertOk()
        ->assertJsonPath('thread.title', 'Your passenger James')
        ->assertJsonPath('thread.unread', 1)
        ->assertJsonPath('messages.0.body', 'We are at the main exit.')
        ->assertJsonPath('messages.0.from_name', 'James')
        ->assertJsonPath('messages.0.mine', false)
        ->assertJsonMissingPath('messages.0.phone');

    $this->postJson("/api/v1/driver/jobs/{$job->id}/chat/read")->assertOk();
    $this->postJson("/api/v1/driver/jobs/{$job->id}/chat/messages", ['body' => 'Two minutes away.'])->assertCreated();
    $this->getJson('/api/v1/me/chats')->assertOk()->assertJsonPath('data.0.unread', 0)->assertJsonPath('data.0.last_message.from', 'driver');

    Sanctum::actingAs($customer, ['customer']);
    $this->getJson('/api/v1/me/chats')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.unread', 1);

    // Queues run straight away in tests, so the unread reminder text goes at once.
    Notification::assertSentTo($job->customer, TemplatedNotification::class, fn (TemplatedNotification $n): bool => $n->templateKey === 'chat_unread');
    expect(ChatThread::query()->where('kind', ThreadKind::Trip)->count())->toBe(1);
});

it('lets a guest chat with the manage token only', function (): void {
    $driver = hdDriver();
    $job = hdJob($driver);
    app(TransitionBooking::class)->handle($job, BookingStatus::Accepted, $driver);

    $this->getJson("/api/v1/bookings/{$job->reference}/chat")->assertNotFound();
    $this->getJson("/api/v1/bookings/{$job->reference}/chat", ['X-Manage-Token' => 'wrong'])->assertNotFound();

    $token = ManageToken::for($job);
    $this->postJson("/api/v1/bookings/{$job->reference}/chat/messages", ['body' => 'Is there a child seat?'], ['X-Manage-Token' => $token])->assertCreated();
    $this->getJson("/api/v1/bookings/{$job->reference}/chat", ['X-Manage-Token' => $token])
        ->assertOk()
        ->assertJsonPath('thread.can_reply', true)
        ->assertJsonCount(1, 'messages');
});

it('closes the trip chat a while after drop-off, but the office can still write', function (): void {
    config(['scotland.helpdesk.trip_chat_hours_after_completion' => 6]);
    $driver = hdDriver();
    $job = hdJob($driver);
    foreach ([BookingStatus::Accepted, BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress, BookingStatus::Completed] as $status) {
        $job = app(TransitionBooking::class)->handle($job, $status, $driver);
    }

    Sanctum::actingAs($driver->user, ['driver']);
    $this->postJson("/api/v1/driver/jobs/{$job->id}/chat/messages", ['body' => 'Found a scarf on the back seat.'])->assertCreated();

    $this->travel(7)->hours();
    $this->postJson("/api/v1/driver/jobs/{$job->id}/chat/messages", ['body' => 'Still have it.'])
        ->assertStatus(409)
        ->assertJsonPath('message', 'This chat has closed. If you need anything, please contact us.');

    $thread = ChatThread::query()->where('booking_id', $job->id)->sole();
    app(SendChatMessage::class)->handle($thread, staff(Role::SupportStaff), 'We will call you about the scarf.');
    expect($thread->refresh()->last_message_by)->toBe(Party::Staff);
});

it('hides the chat from a driver taken off the job', function (): void {
    $first = hdDriver();
    $second = hdDriver('iain@test.local', 'Iain');
    $job = hdJob($first);
    app(TransitionBooking::class)->handle($job, BookingStatus::Accepted, $first);

    Sanctum::actingAs($first->user, ['driver']);
    $this->postJson("/api/v1/driver/jobs/{$job->id}/chat/messages", ['body' => 'On my way soon.'])->assertCreated();

    app(TransitionBooking::class)->handle($job->refresh(), BookingStatus::Confirmed, $first, 'Declined by driver');
    app(AssignDriver::class)->handle($job->refresh(), $second, staff(Role::OperationsManager));

    $this->getJson("/api/v1/driver/jobs/{$job->id}/chat")->assertNotFound();
    $this->getJson('/api/v1/me/chats')->assertOk()->assertJsonCount(0, 'data');

    $thread = ChatThread::query()->where('booking_id', $job->id)->sole();
    expect($thread->driver_id)->toBe($second->id);
    $this->getJson("/api/v1/me/chats/{$thread->id}")->assertNotFound();

    Sanctum::actingAs($second->user, ['driver']);
    $this->getJson("/api/v1/driver/jobs/{$job->id}/chat")
        ->assertOk()
        ->assertJsonPath('messages.0.from_name', 'Morag'); // earlier messages keep their author
});

it('lets a customer chat with the office, and staff answer from the inbox', function (): void {
    $driver = hdDriver();
    $job = hdJob($driver);
    $customer = hdCustomerAccount($job);

    Sanctum::actingAs($customer, ['customer']);
    $response = $this->postJson('/api/v1/me/chats', ['body' => 'Can I add a stop on the way?', 'booking_reference' => $job->reference])
        ->assertCreated()
        ->assertJsonPath('thread.kind', 'customer_support')
        ->assertJsonPath('thread.title', app(BusinessSettings::class)->name)
        ->assertJsonPath('thread.booking.reference', $job->reference);

    $thread = ChatThread::query()->findOrFail($response->json('thread.id'));
    expect($thread->awaiting_reply)->toBeTrue();

    // A second message about the same booking goes into the same chat.
    $this->postJson('/api/v1/me/chats', ['body' => 'Or two stops.', 'booking_reference' => $job->reference])
        ->assertCreated()->assertJsonPath('thread.id', $thread->id);

    $agent = staff(Role::SupportStaff);
    app(SendChatMessage::class)->handle($thread, $agent, 'Yes, we can add a stop. The price goes up by a little.');
    expect($thread->refresh()->awaiting_reply)->toBeFalse();

    $this->getJson("/api/v1/me/chats/{$thread->id}")
        ->assertOk()
        ->assertJsonCount(3, 'messages')
        ->assertJsonPath('messages.2.from', 'staff')
        ->assertJsonPath('messages.2.from_name', 'Support');

    // Someone else's booking, and someone else's chat, are off limits.
    $this->postJson('/api/v1/me/chats', ['body' => 'Hi', 'booking_reference' => hdJob(null, 'other@example.com')->reference])->assertUnprocessable();
    $stranger = hdCustomerAccount(Booking::query()->where('reference', '!=', $job->reference)->latest('id')->firstOrFail());
    Sanctum::actingAs($stranger, ['customer']);
    $this->getJson("/api/v1/me/chats/{$thread->id}")->assertNotFound();
});

it('keeps staff without chat access out of chats', function (): void {
    $driver = hdDriver();
    $job = hdJob($driver);
    $customer = hdCustomerAccount($job);
    Sanctum::actingAs($customer, ['customer']);
    $id = $this->postJson('/api/v1/me/chats', ['body' => 'Hello'])->assertCreated()->json('thread.id');

    $sales = staff(Role::SalesExecutive);
    expect(fn () => app(SendChatMessage::class)->handle(ChatThread::query()->findOrFail($id), $sales, 'Hi'))
        ->toThrow(HelpdeskRuleViolation::class);

    $this->actingAs($sales, 'web')->get('/admin/chats')->assertForbidden();
    $this->flushSession(); // a new sign-in, as Filament checks the session belongs to the user
    $this->actingAs(staff(Role::SupportStaff), 'web')->get('/admin/chats?show=open&chat='.$id)->assertOk()->assertSee('Hello');
});
