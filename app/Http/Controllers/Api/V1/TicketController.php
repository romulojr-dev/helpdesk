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

class TicketController extends Controller
{
    private const array RELATIONS = ['category.department', 'requester', 'assignee'];

    private const int PER_PAGE = 20;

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

    public function store(StoreTicketRequest $request, CreateTicket $createTicket): TicketResource
    {
        /** @var User $user */
        $user = $request->user();

        $ticket = $createTicket->handle($user, $request->ticketAttributes());

        return new TicketResource($ticket->load(self::RELATIONS));
    }

    public function show(Ticket $ticket): TicketResource
    {
        return new TicketResource($ticket->load([
            ...self::RELATIONS,
            'comments' => fn ($query) => $query->with('author')->oldest()->oldest('id'),
        ]));
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket, UpdateTicket $updateTicket): TicketResource
    {
        /** @var User $user */
        $user = $request->user();

        $updated = $updateTicket->handle($ticket, $user, $request->changes());

        return new TicketResource($updated->load(self::RELATIONS));
    }
}
