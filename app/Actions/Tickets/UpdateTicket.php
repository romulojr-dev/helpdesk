<?php

namespace App\Actions\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Jobs\SendUrgentTicketAlert;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Staff changes to a ticket: status, priority and assignee. Only the keys given
 * are changed.
 */
final class UpdateTicket
{
    /**
     * @param  array{status?: TicketStatus, priority?: TicketPriority, assignee_id?: int|null}  $changes
     */
    public function handle(Ticket $ticket, User $actor, array $changes): Ticket
    {
        $updated = DB::transaction(function () use ($ticket, $actor, $changes): Ticket {
            $current = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            Gate::forUser($actor)->authorize('update', $current);

            if (isset($changes['status'])) {
                $this->moveTo($current, $changes['status']);
            }

            if (isset($changes['priority'])) {
                $current->priority = $changes['priority'];
            }

            if (array_key_exists('assignee_id', $changes)) {
                $this->assign($current, $changes['assignee_id']);
            }

            $current->save();

            return $current;
        });

        // Nobody needs an email about a ticket they just took themselves.
        if ($updated->wasChanged('assignee_id') && $updated->assignee_id !== $actor->id) {
            $updated->assignee?->notify(new TicketAssigned($updated));
        }

        if ($this->needsAlert($updated)) {
            SendUrgentTicketAlert::dispatch($updated);
        }

        return $updated;
    }

    /**
     * An unfinished ticket that has just become urgent, once an hour at most, so
     * that switching the priority back and forth cannot flood the channel.
     */
    private function needsAlert(Ticket $ticket): bool
    {
        return filled(config('helpdesk.alerts.webhook_url'))
            && $ticket->wasChanged('priority')
            && $ticket->priority === TicketPriority::Urgent
            && in_array($ticket->status, TicketStatus::unresolved(), true)
            && Cache::add("urgent-alert:{$ticket->id}", true, now()->addHour());
    }

    /**
     * Closing counts as resolving; going back to open or pending reopens.
     */
    private function moveTo(Ticket $ticket, TicketStatus $status): void
    {
        $ticket->status = $status;
        $ticket->resolved_at = in_array($status, TicketStatus::unresolved(), true)
            ? null
            : $ticket->resolved_at ?? now()->toImmutable();
    }

    private function assign(Ticket $ticket, ?int $assigneeId): void
    {
        // An assignee who has since become inactive may stay, but cannot be chosen.
        if ($assigneeId !== null
            && $assigneeId !== $ticket->assignee_id
            && User::query()->activeAgents()->whereKey($assigneeId)->doesntExist()) {
            throw ValidationException::withMessages(['assignee_id' => __('Choose an active agent.')]);
        }

        $ticket->assignee_id = $assigneeId;
    }
}
