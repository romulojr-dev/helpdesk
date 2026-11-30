<?php

namespace App\Livewire\Tickets;

use App\Actions\Tickets\UpdateTicket;
use App\Enums\InboxTab;
use App\Enums\TicketPriority;
use App\Enums\TicketSort;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Every ticket, for staff: views, filters, search, sorting and quick status
 * changes. The filters live in the address so a view can be shared or reloaded.
 */
#[Title('Inbox')]
class Inbox extends Component
{
    use WithPagination;

    public const int PER_PAGE = 20;

    private const array FILTERS = ['status', 'priority', 'department', 'assignee', 'search'];

    #[Url(as: 'view', except: 'unresolved')]
    public string $tab = 'unresolved';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $priority = '';

    #[Url(except: '')]
    public string $department = '';

    #[Url(except: '')]
    public string $assignee = '';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'needs_reply')]
    public string $sort = 'needs_reply';

    /** @var array<int, string> The status select of each listed ticket. */
    public array $statuses = [];

    /** @var list<int> Tickets changed here stay listed until the filters change. */
    #[Locked]
    public array $kept = [];

    /** The newest ticket this page has announced. */
    #[Locked]
    public int $newestSeen = 0;

    public function mount(): void
    {
        $this->authorize('viewInbox', Ticket::class);

        $this->newestSeen = $this->newestId();
    }

    public function updated(string $property): void
    {
        if (! in_array($property, [...self::FILTERS, 'sort'], true)) {
            return;
        }

        $this->authorize('viewInbox', Ticket::class);

        // A finished status would match nothing among unresolved tickets.
        if ($property === 'status'
            && $this->currentTab() === InboxTab::Unresolved
            && $this->chosenStatus() !== null
            && ! in_array($this->chosenStatus(), TicketStatus::unresolved(), true)) {
            $this->tab = InboxTab::All->value;
        }

        if ($property === 'assignee' && $this->assignee !== '' && $this->currentTab()->choosesHandler()) {
            $this->tab = InboxTab::Unresolved->value;
        }

        $this->startOver();
    }

    public function updatedStatuses(string $value, ?string $key = null): void
    {
        if ($key === null) {
            return;
        }

        $ticket = Ticket::query()->findOrFail((int) $key);

        $this->authorize('update', $ticket);

        $status = TicketStatus::tryFrom($value);

        if ($status === null) {
            $this->addError("statuses.{$key}", __('Choose a status.'));

            return;
        }

        /** @var User $user */
        $user = Auth::user();

        app(UpdateTicket::class)->handle($ticket, $user, ['status' => $status]);

        $this->kept = array_values(array_unique([...$this->kept, $ticket->id]));

        Flux::toast(variant: 'success', text: __('Ticket #:number is now :status.', [
            'number' => $ticket->id,
            'status' => mb_strtolower($status->label()),
        ]));
    }

    public function showTab(string $tab): void
    {
        $this->authorize('viewInbox', Ticket::class);

        $this->tab = (InboxTab::tryFrom($tab) ?? InboxTab::Unresolved)->value;

        if ($this->currentTab()->choosesHandler()) {
            $this->assignee = '';
        }

        $this->startOver();
    }

    public function clearFilters(): void
    {
        $this->authorize('viewInbox', Ticket::class);

        $this->reset(self::FILTERS);
        $this->startOver();
    }

    /**
     * Polled while the page is open. The list refreshes with it.
     */
    public function checkForNewTickets(): void
    {
        $this->authorize('viewInbox', Ticket::class);

        $arrived = Ticket::query()->where('id', '>', $this->newestSeen)->count();

        if ($arrived === 0) {
            return;
        }

        $this->newestSeen = $this->newestId();

        Flux::toast(text: trans_choice('{1} 1 new ticket.|[2,*] :count new tickets.', $arrived));
    }

    public function render(): View
    {
        $this->authorize('viewInbox', Ticket::class);

        $tickets = $this->tickets();

        // The page asked for can empty out as tickets are resolved.
        if ($tickets->isEmpty() && $tickets->currentPage() > 1) {
            $this->setPage($tickets->lastPage());
            $tickets = $this->tickets();
        }

        $this->statuses = $tickets->getCollection()
            ->mapWithKeys(fn (Ticket $ticket): array => [$ticket->id => $ticket->status->value])
            ->all();

        return view('livewire.tickets.inbox', [
            'tickets' => $tickets,
            'currentTab' => $this->currentTab(),
            'filtering' => array_filter($this->only(self::FILTERS), fn (mixed $value): bool => $value !== '') !== [],
            'departments' => Department::query()->orderBy('id')->get(),
            'agents' => User::query()->where('role', UserRole::Agent)->orderBy('name')->get(),
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, Ticket>
     */
    private function tickets(): LengthAwarePaginator
    {
        /** @var User $user */
        $user = Auth::user();

        return Ticket::query()
            ->visibleTo($user)
            ->with(['category.department', 'requester', 'assignee'])
            ->where(function (Builder $query) use ($user): void {
                $query->where(function (Builder $query) use ($user): void {
                    /** @var Builder<Ticket> $query */
                    $this->applyFilters($query, $user);
                });

                if ($this->kept !== []) {
                    $query->orWhereIn('id', $this->kept);
                }
            })
            ->sortedBy(TicketSort::tryFrom($this->sort) ?? TicketSort::NeedsReply)
            ->paginate(self::PER_PAGE);
    }

    /**
     * Values from the address that mean nothing are ignored.
     *
     * @param  Builder<Ticket>  $query
     */
    private function applyFilters(Builder $query, User $user): void
    {
        $tab = $this->currentTab();
        $status = $this->chosenStatus();
        $priority = TicketPriority::tryFrom($this->priority);

        if ($tab === InboxTab::Mine) {
            $query->where('assignee_id', $user->id);
        }

        if ($tab === InboxTab::Unassigned) {
            $query->whereNull('assignee_id');
        }

        if ($status !== null) {
            $query->where('status', $status);
        } elseif ($tab !== InboxTab::All) {
            $query->unresolved();
        }

        if ($priority !== null) {
            $query->where('priority', $priority);
        }

        if (ctype_digit($this->department)) {
            $query->whereRelation('category', 'department_id', (int) $this->department);
        }

        if (ctype_digit($this->assignee)) {
            $query->where('assignee_id', (int) $this->assignee);
        }

        $query->search($this->search);
    }

    private function currentTab(): InboxTab
    {
        return InboxTab::tryFrom($this->tab) ?? InboxTab::Unresolved;
    }

    private function chosenStatus(): ?TicketStatus
    {
        return TicketStatus::tryFrom($this->status);
    }

    private function newestId(): int
    {
        return (int) Ticket::query()->max('id');
    }

    private function startOver(): void
    {
        $this->reset('kept');
        $this->resetPage();
    }
}
