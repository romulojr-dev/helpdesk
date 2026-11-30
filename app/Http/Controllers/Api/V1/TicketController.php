<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\UpdateTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexTicketsRequest;
use App\Http\Requests\Api\V1\StoreTicketRequest;
use App\Http\Requests\Api\V1\UpdateTicketRequest;
use App\Http\Resources\Api\V1\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Tickets
 */
class TicketController extends Controller
{
    private const array RELATIONS = ['category.department', 'requester', 'assignee'];

    private const int PER_PAGE = 20;

    /**
     * List tickets
     *
     * Customers get their own tickets, staff get every ticket. Newest first.
     *
     * @apiResourceCollection App\Http\Resources\Api\V1\TicketResource
     *
     * @apiResourceModel App\Models\Ticket with=category.department,requester paginate=20
     */
    public function index(IndexTicketsRequest $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $tickets = Ticket::query()
            ->visibleTo($user)
            ->with(self::RELATIONS)
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->value()))
            ->when($request->filled('priority'), fn ($query) => $query->where('priority', $request->string('priority')->value()))
            ->latest()
            ->latest('id')
            ->paginate($request->integer('per_page', self::PER_PAGE))
            ->withQueryString();

        return TicketResource::collection($tickets);
    }

    /**
     * Open a ticket
     *
     * Customers only. The ticket starts open with medium priority and is
     * assigned to an agent. Category ids are shown on existing tickets.
     *
     * @apiResource App\Http\Resources\Api\V1\TicketResource status=201
     *
     * @apiResourceModel App\Models\Ticket with=category.department,requester
     *
     * @response 403 scenario="Staff" {"message": "This action is unauthorized."}
     */
    public function store(StoreTicketRequest $request, CreateTicket $createTicket): TicketResource
    {
        /** @var User $user */
        $user = $request->user();

        $ticket = $createTicket->handle($user, $request->ticketAttributes());

        return new TicketResource($ticket->load(self::RELATIONS));
    }

    /**
     * Show a ticket
     *
     * Includes the conversation, oldest reply first.
     *
     * @urlParam id integer required The ticket number. Example: 1
     *
     * @apiResource App\Http\Resources\Api\V1\TicketResource
     *
     * @apiResourceModel App\Models\Ticket with=category.department,requester,comments.author
     *
     * @response 403 scenario="Another customer's ticket" {"message": "This action is unauthorized."}
     * @response 404 {"message": "Not found."}
     */
    public function show(Ticket $ticket): TicketResource
    {
        return new TicketResource($ticket->load([
            ...self::RELATIONS,
            'comments' => fn ($query) => $query->with('author')->oldest()->oldest('id'),
        ]));
    }

    /**
     * Change a ticket
     *
     * Staff only. Send any of status, priority and assignee_id. A null
     * assignee_id unassigns the ticket. Resolving or closing records the
     * resolved time; reopening clears it.
     *
     * @urlParam id integer required The ticket number. Example: 1
     *
     * @apiResource App\Http\Resources\Api\V1\TicketResource
     *
     * @apiResourceModel App\Models\Ticket with=category.department,requester
     *
     * @response 403 scenario="Customer" {"message": "This action is unauthorized."}
     */
    public function update(UpdateTicketRequest $request, Ticket $ticket, UpdateTicket $updateTicket): TicketResource
    {
        /** @var User $user */
        $user = $request->user();

        $updated = $updateTicket->handle($ticket, $user, $request->changes());

        return new TicketResource($updated->load(self::RELATIONS));
    }
}
