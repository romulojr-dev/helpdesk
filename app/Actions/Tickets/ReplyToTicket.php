<?php

namespace App\Actions\Tickets;

use App\Enums\TicketStatus;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\RequesterReplied;
use App\Notifications\StaffReplied;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ReplyToTicket
{
    public function handle(Ticket $ticket, User $author, string $body): Comment
    {
        $comment = DB::transaction(function () use ($ticket, $author, $body): Comment {
            // Locked and re-read, so a ticket closed a moment ago still refuses the reply.
            $current = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            Gate::forUser($author)->authorize('reply', $current);

            $comment = new Comment(['body' => $body]);
            $comment->ticket()->associate($current);
            $comment->author()->associate($author);
            $comment->save();

            $author->isStaff() ? $this->fromStaff($current) : $this->fromRequester($current);

            $current->updated_at = $comment->created_at;
            $current->save();

            return $comment;
        });

        $this->notifyOtherSide($comment->ticket, $author);

        return $comment;
    }

    /**
     * Staff replies reach the customer; customer replies reach the assigned agent.
     */
    private function notifyOtherSide(Ticket $ticket, User $author): void
    {
        $recipient = $author->isStaff() ? $ticket->requester : $ticket->assignee;

        if ($recipient?->is_active) {
            $recipient->notify($author->isStaff() ? new StaffReplied($ticket) : new RequesterReplied($ticket));
        }
    }

    private function fromStaff(Ticket $ticket): void
    {
        $ticket->first_responded_at ??= now()->toImmutable();

        if ($ticket->status === TicketStatus::Open) {
            $ticket->status = TicketStatus::Pending;
        }
    }

    private function fromRequester(Ticket $ticket): void
    {
        if (in_array($ticket->status, [TicketStatus::Pending, TicketStatus::Resolved], true)) {
            $ticket->status = TicketStatus::Open;
            $ticket->resolved_at = null;
        }
    }
}
