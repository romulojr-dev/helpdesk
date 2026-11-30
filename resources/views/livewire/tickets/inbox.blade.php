@php
    use App\Enums\InboxTab;
    use App\Enums\TicketPriority;
    use App\Enums\TicketSort;
    use App\Enums\TicketStatus;
    use Carbon\CarbonInterface;

    // One template for the column names and every row, from 64rem wide.
    $columns = 'lg:grid-cols-[0.625rem_minmax(14rem,1fr)_6rem_10rem_10rem_9rem] lg:gap-x-5';
@endphp

<div wire:poll.30s="checkForNewTickets" x-data="inboxShortcuts" x-on:keydown.window="handle($event)">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-page font-extrabold">{{ __('Inbox') }}</h1>

        <button type="button" class="min-h-11 cursor-pointer font-semibold underline underline-offset-4 max-sm:hidden" x-on:click="help = ! help" x-bind:aria-expanded="help" aria-controls="shortcut-help">
            {{ __('Keyboard shortcuts') }}
        </button>
    </div>

    <div id="shortcut-help" x-show="help" x-cloak class="mb-6 rounded-md border-2 border-sign px-4 py-3.5 sm:px-5">
        <dl class="grid max-w-xl grid-cols-[auto_minmax(0,1fr)] gap-x-6 gap-y-1">
            @foreach ([
                '/' => __('Search'),
                'j' => __('Next ticket'),
                'k' => __('Previous ticket'),
                'Enter' => __('Open the ticket in focus'),
                '?' => __('Show or hide this list'),
            ] as $key => $meaning)
                <dt><kbd class="font-sans font-extrabold">{{ $key }}</kbd></dt>
                <dd>{{ $meaning }}</dd>
            @endforeach
        </dl>

        <label class="mt-3 flex min-h-11 cursor-pointer items-center gap-3">
            <input type="checkbox" class="size-5" x-bind:checked="enabled" x-on:change="use($event.target.checked)">
            {{ __('Use single-key shortcuts') }}
        </label>
    </div>

    <div role="group" aria-label="{{ __('View') }}" class="mb-5 inline-flex flex-wrap gap-1 rounded-md border-2 border-sign p-1">
        @foreach (InboxTab::cases() as $option)
            <button
                type="button"
                wire:click="showTab('{{ $option->value }}')"
                aria-pressed="{{ $option === $currentTab ? 'true' : 'false' }}"
                class="min-h-10 cursor-pointer rounded-sm px-3.5 font-semibold aria-pressed:bg-sign aria-pressed:text-white"
            >
                {{ __($option->label()) }}
            </button>
        @endforeach
    </div>

    <search class="grid grid-cols-2 gap-x-4 gap-y-3 md:grid-cols-3 xl:grid-cols-[minmax(14rem,1fr)_repeat(5,10rem)]">
        <div class="col-span-2 md:col-span-3 xl:col-span-1">
            <flux:input
                type="search"
                wire:model.live.debounce.300ms="search"
                :label="__('Search')"
                :placeholder="__('Subject, requester or number')"
                data-shortcut="search"
            />
        </div>

        <flux:select wire:model.live="status" :label="__('Status')">
            <flux:select.option value="">{{ __('Any') }}</flux:select.option>
            @foreach (TicketStatus::cases() as $option)
                <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="priority" :label="__('Priority')">
            <flux:select.option value="">{{ __('Any') }}</flux:select.option>
            @foreach (TicketPriority::cases() as $option)
                <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="department" :label="__('Department')">
            <flux:select.option value="">{{ __('Any') }}</flux:select.option>
            @foreach ($departments as $option)
                <flux:select.option :value="$option->id">{{ $option->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="assignee" :label="__('Handled by')">
            <flux:select.option value="">{{ __('Anyone') }}</flux:select.option>
            @foreach ($agents as $option)
                <flux:select.option :value="$option->id">{{ $option->name }}</flux:select.option>
            @endforeach
        </flux:select>

        {{-- The longest option needs the whole row on a phone. --}}
        <div class="max-md:col-span-2">
            <flux:select wire:model.live="sort" :label="__('Sort by')">
                @foreach (TicketSort::cases() as $option)
                    <flux:select.option :value="$option->value">{{ __($option->label()) }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </search>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-x-7 gap-y-2">
        <div class="flex flex-wrap items-center gap-x-5">
            <p role="status" class="min-h-11 content-center font-extrabold tabular-nums">
                {{ trans_choice('{0} No tickets|{1} 1 ticket|[2,*] :count tickets', $tickets->total()) }}
            </p>
            @if ($filtering)
                <button type="button" wire:click="clearFilters" class="min-h-11 cursor-pointer font-semibold underline underline-offset-4">
                    {{ __('Clear filters') }}
                </button>
            @endif
        </div>

        <ul class="flex flex-wrap gap-x-7 gap-y-1 text-detail" aria-label="{{ __('Department colours') }}">
            @foreach ($departments as $legend)
                <li class="flex items-center gap-2" data-line="{{ $legend->line() }}">
                    <span class="h-2 w-7 bg-(--line)" aria-hidden="true"></span>
                    {{ $legend->name }}
                </li>
            @endforeach
        </ul>
    </div>

    @if ($tickets->isEmpty())
        <div class="mt-3 border-t-2 border-sign pt-8">
            @if ($filtering)
                <h2 class="mb-2 text-row font-extrabold">{{ __('No tickets match') }}</h2>
                <p>{{ __('Change the filters, or clear them to see the whole view.') }}</p>
            @else
                <h2 class="mb-2 text-row font-extrabold">
                    {{ match ($currentTab) {
                        InboxTab::Unresolved => __('Nothing waiting'),
                        InboxTab::Mine => __('Nothing assigned to you'),
                        InboxTab::Unassigned => __('Every open ticket has a handler'),
                        InboxTab::All => __('No tickets yet'),
                    } }}
                </h2>
                <p>{{ __('New tickets appear here by themselves.') }}</p>
            @endif
        </div>
    @else
        <div class="mt-3 hidden border-b-2 border-sign pb-2 text-detail text-muted lg:grid {{ $columns }}" aria-hidden="true">
            <span class="col-start-2">{{ __('Ticket') }}</span>
            <span>{{ __('Priority') }}</span>
            <span>{{ __('Handled by') }}</span>
            <span>{{ __('Status') }}</span>
            <span>{{ __('Reply') }}</span>
        </div>

        <ul class="max-lg:mt-3 max-lg:border-t-2 max-lg:border-sign">
            @foreach ($tickets as $ticket)
                @php
                    $department = $ticket->category->department;
                    $urgent = in_array($ticket->priority, [TicketPriority::High, TicketPriority::Urgent], true);
                @endphp
                <li
                    wire:key="ticket-{{ $ticket->id }}"
                    data-line="{{ $department->line() }}"
                    class="grid grid-cols-[0.5rem_minmax(0,1fr)] gap-x-4 gap-y-2 border-b-2 border-sign py-4 lg:items-center {{ $columns }}"
                >
                    <span class="row-span-3 bg-(--line) lg:row-span-1 lg:h-full" aria-hidden="true"></span>

                    <div class="min-w-0">
                        <h2 class="font-extrabold wrap-anywhere">
                            <a href="{{ route('tickets.show', $ticket) }}" class="underline-offset-4 hover:underline" data-ticket-link wire:navigate>
                                {{ $ticket->subject }}
                            </a>
                        </h2>
                        <ul class="flex flex-wrap gap-x-4 text-detail text-muted wrap-anywhere tabular-nums">
                            <li>#{{ $ticket->id }}</li>
                            <li>{{ $department->name }}, {{ $ticket->category->name }}</li>
                            <li>{{ $ticket->requester->name }}</li>
                        </ul>
                    </div>

                    <div class="col-start-2 flex flex-wrap gap-x-4 text-detail lg:contents">
                        <p @class(['font-extrabold' => $urgent])>
                            {{ $ticket->priority->label() }} <span class="lg:sr-only">{{ __('priority') }}</span>
                        </p>

                        <p class="min-w-0 wrap-anywhere">
                            <span class="sr-only">{{ __('Handled by') }}</span>
                            {{ $ticket->assignee?->name ?? __('Unassigned') }}
                        </p>

                        <div class="max-lg:order-last max-lg:basis-full max-lg:pt-1">
                            <flux:select
                                wire:model.live="statuses.{{ $ticket->id }}"
                                wire:loading.attr="disabled"
                                wire:target="statuses.{{ $ticket->id }}"
                                class="max-lg:max-w-48"
                                :aria-label="__('Status of ticket #:number', ['number' => $ticket->id])"
                            >
                                @foreach (TicketStatus::cases() as $option)
                                    <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="statuses.{{ $ticket->id }}" class="mt-1" />
                        </div>

                        <p class="tabular-nums">
                            @if (! $ticket->isAwaitingFirstReply())
                                <span class="text-muted">{{ __('Updated :time', ['time' => $ticket->updated_at->diffForHumans(short: true)]) }}</span>
                            @elseif ($ticket->firstReplyIsLate())
                                <strong class="font-extrabold">{{ __('Overdue by :time', ['time' => $ticket->firstReplyDueAt()->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE, short: true)]) }}</strong>
                            @else
                                {{ __('Reply due in :time', ['time' => $ticket->firstReplyDueAt()->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE, short: true)]) }}
                            @endif
                        </p>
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
