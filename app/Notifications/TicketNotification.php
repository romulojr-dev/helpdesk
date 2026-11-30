<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * An email about one ticket, sent from the queue. The body is fixed wording:
 * it is rendered as Markdown, so nothing a visitor typed goes into it.
 */
abstract class TicketNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** A ticket removed before the email goes out needs no email. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Ticket $ticket) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Ticket #:number: :subject', ['number' => $this->ticket->id, 'subject' => $this->ticket->subject]))
            ->line($this->message())
            ->action(__('View ticket'), route('tickets.show', $this->ticket));
    }

    abstract protected function message(): string;
}
