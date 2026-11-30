@php
    use App\Enums\TicketPriority;
    use App\Enums\TicketStatus;

    $viewer = auth()->user();
    $isStaff = $viewer->isStaff();
    $department = $ticket->category->department;
    $handler = $ticket->assignee?->name;
    $messages = collect([[
        'key' => 'description',
        'author' => $ticket->requester,
        'body' => $ticket->description,
        'at' => $ticket->created_at,
    ]])->concat($ticket->comments->map(fn ($comment) => [
        'key' => "comment-{$comment->id}",
        'author' => $comment->author,
        'body' => $comment->body,
        'at' => $comment->created_at,
    ]));
@endphp

<div>
    <a href="{{ route($isStaff ? 'dashboard' : 'tickets.index') }}" class="mb-4 inline-flex min-h-11 items-center gap-2 font-semibold underline" wire:navigate>
        <flux:icon.arrow-left variant="mini" aria-hidden="true" />
        {{ $isStaff ? __('Dashboard') : __('My tickets') }}
    </a>

    @if ($justSent)
        <div role="status" class="mb-6 flex items-start gap-3 rounded-md border-2 border-sign px-4 py-3">
            <flux:icon.check-circle aria-hidden="true" class="shrink-0" />
            <p>
                <strong class="font-extrabold">{{ __('Ticket sent.') }}</strong>
                {{ __(':handler will handle it.', ['handler' => $handler ?? __('The support team')]) }}
            </p>
        </div>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-x-8 gap-y-3">
        <h1 class="max-w-[30ch] min-w-0 text-page font-extrabold wrap-anywhere">{{ $ticket->subject }}</h1>
        <x-ticket.state :$ticket />
    </div>

    @if ($ticket->isAwaitingFirstReply())
        <p class="mt-2">
            @if (! $ticket->firstReplyIsLate())
                {{ __('First reply expected by') }} <x-local-time :at="$ticket->firstReplyDueAt()" class="font-extrabold" />.
            @else
                {{ __('First reply was due') }} <x-local-time :at="$ticket->firstReplyDueAt()" class="font-extrabold" />.
                {{ $isStaff ? __('It is overdue.') : __("We're running late.") }}
            @endif
        </p>
    @endif

    <x-ticket.line :$ticket large :arriving="$justSent" class="mt-8 mb-10" />

    <div class="grid gap-10 border-t-2 border-sign pt-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-16">
        <section class="lg:order-2" aria-labelledby="details-heading">
            <h2 id="details-heading" class="mb-3 text-row font-extrabold">{{ __('Ticket details') }}</h2>

            <dl class="grid grid-cols-2 gap-x-4 sm:grid-cols-3 lg:grid-cols-1">
                {{-- Staff change priority and handler with the controls below, so those rows are left out for them. --}}
                @foreach (array_filter([
                    __('Number') => "#{$ticket->id}",
                    __('Department') => $department->name,
                    __('Category') => $ticket->category->name,
                    __('Priority') => $canUpdate ? null : $ticket->priority->label(),
                    __('Handled by') => $canUpdate ? null : $handler ?? __('Support team'),
                ]) as $term => $value)
                    <div class="border-b border-track py-2.5">
                        <dt class="text-detail text-muted">{{ $term }}</dt>
                        <dd class="flex items-center gap-2 font-extrabold wrap-anywhere tabular-nums">
                            @if ($term === __('Department'))
                                <span class="h-2 w-6 shrink-0 bg-(--line)" data-line="{{ $department->line() }}" aria-hidden="true"></span>
                            @endif
                            {{ $value }}
                        </dd>
                    </div>
                @endforeach
            </dl>

            @if ($canUpdate)
                <div class="mt-5 grid gap-4 sm:grid-cols-3 lg:grid-cols-1">
                    <flux:select wire:model.live="status" wire:loading.attr="disabled" wire:target="status,priority,assigneeId" :label="__('Status')">
                        @foreach (TicketStatus::cases() as $option)
                            <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="priority" wire:loading.attr="disabled" wire:target="status,priority,assigneeId" :label="__('Priority')">
                        @foreach (TicketPriority::cases() as $option)
                            <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="assigneeId" wire:loading.attr="disabled" wire:target="status,priority,assigneeId" :label="__('Handled by')">
                        <flux:select.option value="">{{ __('Unassigned') }}</flux:select.option>
                        @if ($ticket->assignee && ! $agents->contains($ticket->assignee))
                            <flux:select.option :value="$ticket->assignee->id" disabled>{{ __(':name (unavailable)', ['name' => $ticket->assignee->name]) }}</flux:select.option>
                        @endif
                        @foreach ($agents as $agent)
                            <flux:select.option :value="$agent->id">{{ $agent->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            @endif
        </section>

        <section class="min-w-0 lg:order-1" aria-labelledby="conversation-heading">
            <h2 id="conversation-heading" class="mb-4 text-row font-extrabold">{{ __('Conversation') }}</h2>

            <ol class="flex flex-col gap-4">
                @foreach ($messages as $message)
                    @php($fromSupport = $message['author']->isStaff())
                    <li
                        wire:key="{{ $message['key'] }}"
                        @class(['rounded-md px-4 py-3.5 sm:px-5', 'bg-panel' => $fromSupport, 'border-2 border-sign' => ! $fromSupport])
                    >
                        <p class="mb-1.5 flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
                            <strong class="font-extrabold">{{ $message['author']->is($viewer) ? __('You') : $message['author']->name }}</strong>
                            @if ($fromSupport)
                                <span class="rounded-sm bg-sign px-1.5 text-detail font-semibold text-white">{{ __('Support') }}</span>
                            @endif
                            <x-local-time :at="$message['at']" class="text-detail text-muted" />
                        </p>
                        <p class="max-w-[70ch] wrap-anywhere whitespace-pre-line">{{ $message['body'] }}</p>
                    </li>
                @endforeach
            </ol>

            @if ($ticket->status === TicketStatus::Closed)
                <div class="mt-8 border-t-2 border-sign pt-6">
                    <p class="font-extrabold">{{ __('This ticket is closed, so it takes no more replies.') }}</p>
                    @can('create', \App\Models\Ticket::class)
                        <p class="mt-1 mb-4">{{ __('Still need help? Send a new ticket.') }}</p>
                        <flux:button variant="primary" icon:trailing="arrow-right" :href="route('tickets.create')" class="h-12! px-6! text-base!" wire:navigate>
                            {{ __('New ticket') }}
                        </flux:button>
                    @endcan
                </div>
            @else
                <form wire:submit="reply" class="mt-8 flex flex-col gap-4" novalidate>
                    <flux:textarea
                        wire:model="body"
                        :label="__('Your reply')"
                        :description="! $isStaff && $ticket->status === TicketStatus::Resolved ? __('Replying reopens this ticket.') : null"
                        rows="4"
                        maxlength="5000"
                        required
                    />

                    <flux:button type="submit" variant="primary" icon:trailing="arrow-right" class="h-12! self-start px-6! text-base!">
                        {{ __('Send reply') }}
                    </flux:button>
                </form>
            @endif
        </section>
    </div>
</div>
