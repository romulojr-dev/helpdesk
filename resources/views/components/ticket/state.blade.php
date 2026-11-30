@props(['ticket'])

@php
    $isStaff = auth()->user()->isStaff();
    $yourTurn = ! $isStaff && $ticket->status === \App\Enums\TicketStatus::Pending;
@endphp

<p {{ $attributes->class(['text-row font-extrabold', 'w-fit rounded-sm bg-turn px-3.5 py-1.5' => $yourTurn]) }}>
    {{ __($isStaff ? $ticket->status->label() : $ticket->status->requesterLabel()) }}
</p>
