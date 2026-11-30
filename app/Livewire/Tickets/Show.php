<?php

namespace App\Livewire\Tickets;

use App\Actions\Tickets\ReplyToTicket;
use App\Models\Ticket;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * One ticket: where it stands, the conversation and the reply box.
 */
class Show extends Component
{
    public Ticket $ticket;

    public string $body = '';

    /** True only on the first view after the ticket was sent. */
    public bool $justSent = false;

    public function mount(Ticket $ticket): void
    {
        $this->authorize('view', $ticket);

        $this->ticket = $ticket;
        $this->justSent = (bool) session('ticket-created', false);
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

        return view('livewire.tickets.show')->title($this->ticket->subject);
    }
}
