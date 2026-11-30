@props(['ticket', 'large' => false, 'arriving' => false])

@php
    $isStaff = auth()->user()->isStaff();
    $spoken = ['done' => __('done'), 'current' => __('next'), 'skipped' => __('skipped'), 'ahead' => __('not reached')];
@endphp

<ol
    aria-label="{{ __('Progress') }}"
    data-line="{{ $ticket->category->department->line() }}"
    {{ $attributes->class(['line', 'line-large' => $large, 'line-arriving' => $arriving]) }}
>
    @foreach (\App\Support\TicketLine::stops($ticket) as $stop)
        <li class="stop" data-state="{{ $stop['state'] }}" wire:key="stop-{{ $loop->index }}">
            <span class="dot" aria-hidden="true"></span>

            <span>
                @if ($stop['label'] === 'Answered' && $stop['state'] === 'current')
                    <span class="sr-only">{{ __('Answered') }}:</span>
                    @if ($ticket->firstReplyIsLate())
                        {{ $isStaff ? __('Reply overdue') : __('Running late') }}
                    @else
                        {{ __('Reply by') }} <x-local-time :at="$ticket->firstReplyDueAt()" compact class="whitespace-nowrap" />
                    @endif
                @elseif ($stop['state'] === 'skipped')
                    <span class="sr-only">{{ __('Answered') }}:</span>
                    {{ __('No reply') }}
                @else
                    {{ __($stop['label']) }}
                @endif
                <span class="sr-only">({{ $spoken[$stop['state']] }})</span>
            </span>
        </li>
    @endforeach
</ol>
