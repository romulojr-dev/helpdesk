<?php

namespace App\Livewire\Tickets;

use App\Actions\Tickets\ReplyToTicket;
use App\Actions\Tickets\UpdateTicket;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * One ticket: where it stands, the conversation, the reply box and, for staff,
 * the status, priority and assignee controls.
 */
class Show extends Component
{
    public Ticket $ticket;

    public string $body = '';

    public string $status = '';

    public string $priority = '';

    /** Empty means unassigned. */
    public string $assigneeId = '';

    /** True only on the first view after the ticket was sent. */
    public bool $justSent = false;

    public function mount(Ticket $ticket): void
    {
        $this->authorize('view', $ticket);

        $this->ticket = $ticket;
        $this->justSent = (bool) session('ticket-created', false);
        $this->syncControls();
    }

    /**
     * Runs before the visitor's change is applied, so the other controls show
     * what is in the database now.
     */
    public function hydrate(): void
    {
        $this->syncControls();
    }

    public function updatedStatus(UpdateTicket $updateTicket): void
    {
        $this->authorize('update', $this->ticket);
        $this->validateOnly('status', ['status' => [Rule::enum(TicketStatus::class)]], ['status' => __('Choose a status.')]);

        $status = TicketStatus::from($this->status);

        $this->change($updateTicket, ['status' => $status], __('Status changed to :status.', ['status' => $status->label()]));
    }

    public function updatedPriority(UpdateTicket $updateTicket): void
    {
        $this->authorize('update', $this->ticket);
        $this->validateOnly('priority', ['priority' => [Rule::enum(TicketPriority::class)]], ['priority' => __('Choose a priority.')]);

        $priority = TicketPriority::from($this->priority);

        $this->change($updateTicket, ['priority' => $priority], __('Priority changed to :priority.', ['priority' => $priority->label()]));
    }

    public function updatedAssigneeId(UpdateTicket $updateTicket): void
    {
        $this->authorize('update', $this->ticket);
        $this->validateOnly('assigneeId', ['assigneeId' => ['nullable', 'integer']], ['assigneeId' => __('Choose an active agent.')]);

        $assigneeId = $this->assigneeId === '' ? null : (int) $this->assigneeId;

        try {
            $this->change($updateTicket, ['assignee_id' => $assigneeId], $assigneeId === null ? __('Ticket unassigned.') : __('Ticket assigned.'));
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['assigneeId' => $exception->validator->errors()->first()]);
        }
    }

    public function reply(ReplyToTicket $replyToTicket): void
    {
        $this->authorize('reply', $this->ticket);

        $this->body = trim($this->body);

        $this->validate(
            ['body' => ['required', 'string', 'max:5000']],
            [
                'body.required' => __('Write a reply before sending.'),
                'body.max' => __('Keep the reply under 5,000 characters.'),
            ],
        );

        /** @var User $user */
        $user = Auth::user();

        $replyToTicket->handle($this->ticket, $user, $this->body);

        $this->reset('body', 'justSent');
        $this->ticket->refresh();
        $this->syncControls();

        Flux::toast(variant: 'success', text: __('Reply sent.'));
    }

    public function render(): View
    {
        $this->authorize('view', $this->ticket);

        $this->ticket->load([
            'assignee',
            'requester',
            'category.department',
            'comments' => fn ($query) => $query->with('author')->oldest()->oldest('id'),
        ]);

        $canUpdate = Gate::allows('update', $this->ticket);

        return view('livewire.tickets.show', [
            'canUpdate' => $canUpdate,
            'agents' => $canUpdate ? User::query()->activeAgents()->orderBy('name')->get() : new Collection,
        ])->title($this->ticket->subject);
    }

    /**
     * @param  array{status?: TicketStatus, priority?: TicketPriority, assignee_id?: int|null}  $changes
     */
    private function change(UpdateTicket $updateTicket, array $changes, string $confirmation): void
    {
        /** @var User $user */
        $user = Auth::user();

        $updateTicket->handle($this->ticket, $user, $changes);

        $this->reset('justSent');
        $this->ticket->refresh();
        $this->syncControls();

        Flux::toast(variant: 'success', text: $confirmation);
    }

    private function syncControls(): void
    {
        $this->status = $this->ticket->status->value;
        $this->priority = $this->ticket->priority->value;
        $this->assigneeId = (string) $this->ticket->assignee_id;
    }
}
