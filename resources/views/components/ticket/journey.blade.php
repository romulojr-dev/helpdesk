{{-- What the three stops mean, for someone who has not travelled them yet. --}}
@props(['replyHours'])

@php
    $stops = [
        __('Sent') => __('Your ticket reaches our support team.'),
        __('Answered') => __('Expect a first reply within :hours hours. When support is waiting on you, the ticket says “Waiting for you”.', ['hours' => $replyHours]),
        __('Resolved') => __('The problem is fixed. Reply again if it comes back, until the ticket is closed.'),
    ];
@endphp

<ol {{ $attributes }}>
    @foreach ($stops as $name => $meaning)
        <li class="relative flex gap-4 pb-6 last:pb-0">
            @unless ($loop->last)
                <span class="absolute top-6 bottom-0 left-[0.5625rem] w-1.5 bg-track" aria-hidden="true"></span>
            @endunless
            <span class="relative mt-0.5 size-6 shrink-0 rounded-full border-[0.375rem] border-sign bg-white" aria-hidden="true"></span>
            <div>
                <p class="font-extrabold">{{ $name }}</p>
                <p class="max-w-[45ch] text-muted">{{ $meaning }}</p>
            </div>
        </li>
    @endforeach
</ol>
