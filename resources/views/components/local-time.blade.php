@props(['at', 'compact' => false])

{{-- The server prints UTC; the browser rewrites it in the visitor's time zone. --}}
<time datetime="{{ $at->toIso8601String() }}" wire:ignore x-data x-init="$el.textContent = window.localTime($el.dateTime, {{ $compact ? 'true' : 'false' }})" {{ $attributes }}>{{ $at->format($compact ? 'D H:i' : 'D, M j, H:i') }} UTC</time>