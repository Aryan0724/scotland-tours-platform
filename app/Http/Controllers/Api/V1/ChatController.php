<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Actions\MarkChatRead;
use App\Domain\Helpdesk\Actions\OpenTripThread;
use App\Domain\Helpdesk\Actions\SendChatMessage;
use App\Domain\Helpdesk\Actions\StartSupportChat;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Support\Participants;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\SendChatMessageRequest;
use App\Http\Requests\Api\StartChatRequest;
use App\Http\Resources\ChatPresenter;
use App\Support\Api\ManageToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Chats in the customer and driver apps.
 *
 * - /me/chats: a signed-in customer's or driver's chats: trip chats and chats with the office.
 * - /bookings/{reference}/chat: the trip chat with the driver, for the booking's customer
 *   (their app token, or the X-Manage-Token from lookup when they have no account).
 * - /driver/jobs/{booking}/chat: the trip chat with the passenger, for the job's driver.
 *
 * Who may write when is decided by SendChatMessage; this controller only works out who is asking.
 */
final class ChatController extends BaseApiController
{
    public function __construct(private readonly ChatPresenter $presenter) {}

    public function index(Request $request): JsonResponse
    {
        $party = $this->party($request);

        $threads = ChatThread::query()
            ->visibleTo($party)
            ->with(['booking', 'customer', 'driver'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            // Trip chats only while this person is still the booking's customer or driver.
            ->filter(fn (ChatThread $t): bool => Participants::canUse($t, $party));

        return response()->json(['data' => $this->presenter->threads($threads, $party)]);
    }

    public function store(StartChatRequest $request, StartSupportChat $start): JsonResponse
    {
        $party = $this->party($request);

        $booking = null;
        if (filled($request->validated('booking_reference'))) {
            $booking = Booking::query()->where('reference', strtoupper((string) $request->validated('booking_reference')))->first();
            $mine = $booking !== null && ($party instanceof Customer ? $booking->customer_id === $party->id : $booking->driver_id === $party->id);
            abort_unless($mine, 422, 'We could not find that booking.');
        }

        try {
            $thread = $start->handle($party, (string) $request->validated('body'), $booking);
        } catch (HelpdeskRuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->conversation($request, $thread, $party, 201);
    }

    public function show(Request $request, ChatThread $thread): JsonResponse
    {
        $party = $this->party($request);
        abort_unless(Participants::canUse($thread, $party), 404);

        return $this->conversation($request, $thread, $party);
    }

    public function send(SendChatMessageRequest $request, ChatThread $thread, SendChatMessage $send): JsonResponse
    {
        $party = $this->party($request);
        abort_unless(Participants::canUse($thread, $party), 404);

        return $this->post($request, $thread, $party, $send);
    }

    public function read(Request $request, ChatThread $thread, MarkChatRead $read): JsonResponse
    {
        $party = $this->party($request);
        abort_unless(Participants::canUse($thread, $party), 404);
        $read->handle($thread, $party);

        return response()->json(['unread' => 0]);
    }

    // The booking's customer: app token or manage token.

    public function bookingShow(Request $request, string $reference, OpenTripThread $open): JsonResponse
    {
        $booking = $this->customerBooking($request, $reference);

        return $this->conversation($request, $open->handle($booking), $booking->customer);
    }

    public function bookingSend(SendChatMessageRequest $request, string $reference, OpenTripThread $open, SendChatMessage $send): JsonResponse
    {
        $booking = $this->customerBooking($request, $reference);

        return $this->post($request, $open->handle($booking), $booking->customer, $send);
    }

    public function bookingRead(Request $request, string $reference, OpenTripThread $open, MarkChatRead $read): JsonResponse
    {
        $booking = $this->customerBooking($request, $reference);
        $read->handle($open->handle($booking), $booking->customer);

        return response()->json(['unread' => 0]);
    }

    // The job's driver.

    public function jobShow(Request $request, Booking $booking, OpenTripThread $open): JsonResponse
    {
        $driver = $this->jobDriver($request, $booking);

        return $this->conversation($request, $open->handle($booking), $driver);
    }

    public function jobSend(SendChatMessageRequest $request, Booking $booking, OpenTripThread $open, SendChatMessage $send): JsonResponse
    {
        $driver = $this->jobDriver($request, $booking);

        return $this->post($request, $open->handle($booking), $driver, $send);
    }

    public function jobRead(Request $request, Booking $booking, OpenTripThread $open, MarkChatRead $read): JsonResponse
    {
        $driver = $this->jobDriver($request, $booking);
        $read->handle($open->handle($booking), $driver);

        return response()->json(['unread' => 0]);
    }

    private function conversation(Request $request, ChatThread $thread, Customer|Driver $viewer, int $status = 200): JsonResponse
    {
        $before = $request->integer('before') ?: null;
        $page = ChatPresenter::page($thread, $before);
        $thread->loadMissing(['booking', 'customer', 'driver']);

        return response()->json([
            'thread' => $this->presenter->thread($thread, $viewer),
            'messages' => $this->presenter->messages($page['messages'], $viewer),
            'has_more' => $page['has_more'],
        ], $status);
    }

    private function post(Request $request, ChatThread $thread, Customer|Driver $sender, SendChatMessage $send): JsonResponse
    {
        try {
            $message = $send->handle($thread, $sender, (string) $request->input('body'));
        } catch (HelpdeskRuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $message->load(Participants::authorRelations());

        return response()->json(['message' => $this->presenter->messages([$message], $sender)[0]], 201);
    }

    /** The customer or driver behind an app token (or a website session). */
    private function party(Request $request): Customer|Driver
    {
        $user = $request->user();
        $party = $user !== null ? Participants::forAppUser($user) : null;
        abort_if($party === null, 403, 'Chats are for customers and drivers.');
        abort_if($party instanceof Driver && $party->status !== DriverStatus::Active, 403, 'Your driver account is not active.');

        return $party;
    }

    /** Same rule as BookingController: the owner's token, or the manage token. */
    private function customerBooking(Request $request, string $reference): Booking
    {
        $booking = Booking::query()->where('reference', strtoupper($reference))->with('customer')->firstOrFail();

        $user = $request->user('sanctum');
        $ownsIt = $user !== null && $booking->customer->user_id !== null && $booking->customer->user_id === $user->id;

        abort_unless($ownsIt || ManageToken::valid($booking, $request->header('X-Manage-Token')), 404);

        return $booking;
    }

    private function jobDriver(Request $request, Booking $booking): Driver
    {
        $driver = $request->user()?->driver;
        abort_if($driver === null || $driver->status !== DriverStatus::Active, 403, 'Your driver account is not active.');
        abort_unless($booking->driver_id === $driver->id, 404);

        return $driver;
    }
}
