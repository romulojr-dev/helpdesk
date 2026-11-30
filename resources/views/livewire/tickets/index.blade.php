<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-page font-extrabold">{{ __('My tickets') }}</h1>

        <flux:button variant="primary" icon:trailing="arrow-right" :href="route('tickets.create')" class="h-12! px-6! text-base!" wire:navigate>
            {{ __('New ticket') }}
        </flux:button>
    </div>

    @if ($tickets->total() === 0)
        <div class="border-t-2 border-sign pt-8">
            <h2 class="mb-2 text-row font-extrabold">{{ __('No tickets yet') }}</h2>
            <p class="mb-8 max-w-[60ch]">{{ __('When something breaks, send a ticket. It then travels three stops:') }}</p>
            <x-ticket.journey :reply-hours="\App\Enums\TicketPriority::Medium->firstReplyHours()" />
        </div>
    @else
        <ul class="mb-2 flex flex-wrap gap-x-7 gap-y-1 text-detail" aria-label="{{ __('Department colours') }}">
            @foreach ($departments as $department)
                <li class="flex items-center gap-2" data-line="{{ $department->line() }}">
                    <span class="h-2 w-7 bg-(--line)" aria-hidden="true"></span>
                    {{ $department->name }}
                </li>
            @endforeach
        </ul>

        <ul>
            @foreach ($tickets as $ticket)
                <li
                    wire:key="ticket-{{ $ticket->id }}"
                    data-line="{{ $ticket->category->department->line() }}"
                    class="ticket-row relative grid grid-cols-[0.5rem_minmax(0,1fr)] gap-x-4 gap-y-4 border-b-2 border-sign py-5 lg:grid-cols-[0.625rem_minmax(16rem,1fr)_minmax(0,32.5rem)_14.5rem] lg:items-center lg:gap-x-7"
                >
                    <span class="row-span-3 bg-(--line) lg:row-span-1 lg:h-16" aria-hidden="true"></span>

                    <div class="min-w-0">
                        <h2 class="text-row font-extrabold wrap-anywhere">
                            <a href="{{ route('tickets.show', $ticket) }}" class="after:absolute after:inset-0" wire:navigate>
                                {{ $ticket->subject }}
                            </a>
                        </h2>
                        <ul class="mt-1 flex flex-wrap gap-x-4 text-detail text-muted tabular-nums">
                            <li>#{{ $ticket->id }}</li>
                            <li>{{ $ticket->category->department->name }}, {{ $ticket->category->name }}</li>
                            <li>{{ __(':priority priority', ['priority' => $ticket->priority->label()]) }}</li>
                            <li class="basis-full">{{ __('Handled by :name', ['name' => $ticket->assignee?->name ?? __('Support team')]) }}</li>
                        </ul>
                    </div>

                    <x-ticket.line :$ticket />

                    <div>
                        <x-ticket.state :$ticket />

                        @if ($ticket->firstReplyIsLate())
                            <p class="mt-1 text-detail text-muted">{{ __('Reply was due') }} <x-local-time :at="$ticket->firstReplyDueAt()" class="whitespace-nowrap" /></p>
                        @elseif ($ticket->status === \App\Enums\TicketStatus::Resolved)
                            <p class="mt-1 text-detail text-muted">{{ __('Reply to reopen') }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($tickets->hasPages())
            <div class="mt-6">
                <flux:pagination :paginator="$tickets" />
            </div>
        @endif
    @endif
</div>
