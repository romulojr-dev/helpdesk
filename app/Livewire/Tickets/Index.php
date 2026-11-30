<?php

namespace App\Livewire\Tickets;

use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * A customer's own tickets, the ones waiting for them first.
 */
#[Title('My tickets')]
class Index extends Component
{
    use WithPagination;

    public const int PER_PAGE = 20;

    public function mount(): void
    {
        $this->authorize('create', Ticket::class);
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('livewire.tickets.index', [
            'tickets' => $user->requestedTickets()
                ->with(['category.department', 'assignee'])
                ->orderByRaw('case status when ? then 0 when ? then 1 else 2 end', [
                    TicketStatus::Pending->value,
                    TicketStatus::Open->value,
                ])
                ->latest()
                ->latest('id')
                ->paginate(self::PER_PAGE),
            'departments' => Department::query()->orderBy('id')->get(),
        ]);
    }
}
