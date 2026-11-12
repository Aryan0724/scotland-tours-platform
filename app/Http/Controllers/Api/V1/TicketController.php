<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Actions\RaiseTicket;
use App\Domain\Helpdesk\Actions\ReplyToTicket;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Models\Ticket;
use App\Domain\Helpdesk\Support\Participants;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\RaiseTicketRequest;
use App\Http\Requests\Api\TicketReplyRequest;
use App\Http\Resources\TicketResource;
use Coderflex\LaravelTicket\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * "Report an issue" in the customer and driver apps: lost property, complaints, refunds and
 * anything else that needs following up. Needs an account, so replies can reach the person.
 * Customers and drivers only see their own tickets, and never internal notes.
 */
final class TicketController extends BaseApiController
{
    public function categories(): JsonResponse
    {
        $categories = Category::query()->visible()->orderBy('id')->get(['slug', 'name']);

        return response()->json(['data' => $categories->map(fn (Category $c): array => ['slug' => $c->slug, 'name' => $c->name])->all()]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $party = $this->party($request);

        return TicketResource::collection(
            $this->visible(Ticket::query(), $party)
                ->with(['category', 'booking'])
                ->latest('last_reply_at')
                ->paginate(20)
        );
    }

    public function store(RaiseTicketRequest $request, RaiseTicket $raise): JsonResponse
    {
        $party = $this->party($request);
        $data = $request->validated();

        $booking = null;
        if (filled($data['booking_reference'] ?? null)) {
            $booking = Booking::query()->where('reference', strtoupper((string) $data['booking_reference']))->first();
            $mine = $booking !== null && ($party instanceof Customer ? $booking->customer_id === $party->id : $booking->driver_id === $party->id);
            if (! $mine) {
                return response()->json(['message' => 'We could not find that booking.', 'errors' => ['booking_reference' => ['We could not find that booking.']]], 422);
            }
        }

        $thread = null;
        if (filled($data['chat_id'] ?? null)) {
            $thread = ChatThread::query()->find((int) $data['chat_id']);
            if ($thread === null || ! Participants::canUse($thread, $party)) {
                return response()->json(['message' => 'We could not find that chat.', 'errors' => ['chat_id' => ['We could not find that chat.']]], 422);
            }
        }

        try {
            $ticket = $raise->handle(
                raisedBy: $request->user(),
                source: $party instanceof Customer ? Party::Customer : Party::Driver,
                title: (string) $data['title'],
                description: (string) $data['description'],
                category: Category::query()->where('slug', $data['category'])->first(),
                booking: $booking,
                customer: $party instanceof Customer ? $party : null,
                driver: $party instanceof Driver ? $party : null,
                thread: $thread,
            );
        } catch (HelpdeskRuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ticket' => TicketResource::make($ticket->load(['category', 'booking', 'publicReplies']))->resolve($request)], 201);
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        $ticket = $this->find($request, $reference);

        return response()->json(['ticket' => TicketResource::make($ticket->load(['category', 'booking', 'publicReplies']))->resolve($request)]);
    }

    public function reply(TicketReplyRequest $request, string $reference, ReplyToTicket $reply): JsonResponse
    {
        $party = $this->party($request);
        $ticket = $this->find($request, $reference);

        try {
            $reply->handle($ticket, $request->user(), $party instanceof Customer ? Party::Customer : Party::Driver, (string) $request->validated('body'));
        } catch (HelpdeskRuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(['ticket' => TicketResource::make($ticket->refresh()->load(['category', 'booking', 'publicReplies']))->resolve($request)], 201);
    }

    private function find(Request $request, string $reference): Ticket
    {
        return $this->visible(Ticket::query(), $this->party($request))
            ->where('reference', strtoupper($reference))
            ->firstOrFail();
    }

    /**
     * Tickets about this customer, or raised by this driver. A complaint a customer makes
     * about a driver is never shown to the driver.
     *
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    private function visible(Builder $query, Customer|Driver $party): Builder
    {
        return $party instanceof Customer
            ? $query->where('customer_id', $party->id)->where('source', '!=', Party::Driver->value)
            : $query->where('driver_id', $party->id)->where('source', Party::Driver->value);
    }

    private function party(Request $request): Customer|Driver
    {
        $user = $request->user();
        $party = $user !== null ? Participants::forAppUser($user) : null;
        abort_if($party === null, 403, 'Please sign in to report an issue.');
        abort_if($party instanceof Driver && $party->status !== DriverStatus::Active, 403, 'Your driver account is not active.');

        return $party;
    }
}
