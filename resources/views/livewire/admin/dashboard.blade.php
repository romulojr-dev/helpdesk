@php
    use App\Enums\ExportStatus;
    use App\Enums\TicketPriority;
    use App\Support\Duration;
@endphp

<div>
    <h1 class="mb-6 text-page font-extrabold">{{ __('Dashboard') }}</h1>

    @if (config('helpdesk.demo_mode'))
        <p class="mb-6 flex max-w-[70ch] items-start gap-3 rounded-md border-2 border-sign px-4 py-3">
            <flux:icon.information-circle aria-hidden="true" class="shrink-0" />
            <span><strong class="font-extrabold">{{ __('Demo data.') }}</strong> {{ __('These figures come from sample tickets, not from real support work.') }}</span>
        </p>
    @endif

    <div class="flex flex-wrap items-start gap-x-8 gap-y-4">
        <div role="group" aria-label="{{ __('Ready-made ranges') }}" class="flex flex-wrap gap-1 rounded-md border-2 border-sign p-1 sm:mt-6">
            @foreach (\App\Livewire\Admin\Dashboard::PRESETS as $value => $label)
                <button
                    type="button"
                    wire:click="preset('{{ $value }}')"
                    aria-pressed="{{ (string) $value === (string) $chosen ? 'true' : 'false' }}"
                    class="min-h-10 cursor-pointer rounded-sm px-3.5 font-semibold aria-pressed:bg-sign aria-pressed:text-white"
                >
                    {{ __($label) }}
                </button>
            @endforeach
        </div>

        <div class="grid w-full grid-cols-1 items-start gap-4 min-[24rem]:grid-cols-2 sm:w-auto sm:grid-cols-[repeat(2,12rem)]">
            <flux:input type="date" wire:model.live="from" :label="__('First day')" min="2000-01-01" max="2099-12-31" />
            <flux:input type="date" wire:model.live="to" :label="__('Last day')" min="2000-01-01" max="2099-12-31" />
        </div>
    </div>

    <p class="mt-3 text-detail text-muted">{{ __('Both days are included. Days run midnight to midnight, UTC.') }}</p>

    @if ($metrics === null)
        <div class="mt-8 border-t-2 border-sign pt-8">
            <h2 class="text-row font-extrabold">{{ __('Choose a range to see the figures') }}</h2>
        </div>
    @else
        @php
            $answered = trans_choice('{1} Over 1 answered ticket resolved in the range|[2,*] Over :count answered tickets resolved in the range', $metrics->answered);
            $resolved = trans_choice('{1} Over 1 ticket resolved in the range|[2,*] Over :count tickets resolved in the range', $metrics->resolved);
            $figures = [
                [__('Tickets created'), (string) $metrics->created, __('Sent in the range')],
                [__('Tickets resolved'), (string) $metrics->resolved, __('Resolved or closed in the range')],
                [__('Average first reply'), $metrics->averageFirstResponse === null ? null : Duration::human($metrics->averageFirstResponse), $answered],
                [__('Average resolution'), $metrics->averageResolution === null ? null : Duration::human($metrics->averageResolution), $resolved],
                [
                    __('Met both targets'),
                    $metrics->compliance() === null ? null : $metrics->compliance().'%',
                    trans_choice('{1} :met of 1 resolved ticket|[2,*] :met of :count resolved tickets', $metrics->resolved, ['met' => $metrics->compliant]),
                ],
            ];
        @endphp

        <dl class="mt-8 border-t-2 border-sign" wire:loading.class="opacity-50" wire:target="from,to,preset">
            @foreach ($figures as [$label, $value, $basis])
                <div class="flex flex-col gap-x-8 gap-y-1 border-b-2 border-sign py-5 sm:flex-row sm:items-center sm:justify-between">
                    <dt class="min-w-0">
                        <span class="block text-row font-extrabold">{{ $label }}</span>
                        @if ($value !== null)
                            <span class="block text-detail text-muted">{{ $basis }}</span>
                        @endif
                    </dt>
                    @if ($value === null)
                        <dd class="text-row text-muted">
                            {{ $metrics->resolved === 0 ? __('No tickets resolved') : __('No tickets answered') }}
                        </dd>
                    @else
                        <dd class="text-page font-extrabold tabular-nums">{{ $value }}</dd>
                    @endif
                </div>
            @endforeach
        </dl>

        <section class="mt-8" aria-labelledby="targets-heading">
            <h2 id="targets-heading" class="mb-1 font-extrabold">{{ __('Targets') }}</h2>
            <p class="mb-3 max-w-[70ch] text-detail text-muted">
                {{ __('Hours from when a ticket is sent. A ticket meets them when both the first staff reply and the resolution are on time, judged by its current priority.') }}
            </p>
            <dl class="flex flex-wrap gap-x-10 gap-y-2 tabular-nums">
                @foreach (array_reverse(TicketPriority::cases()) as $priority)
                    <div>
                        <dt class="font-extrabold">{{ $priority->label() }}</dt>
                        <dd class="text-detail">
                            {{ __('Reply :reply h, resolve :resolve h', [
                                'reply' => $priority->firstReplyHours(),
                                'resolve' => config()->integer("helpdesk.sla.{$priority->value}.resolution"),
                            ]) }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="mt-10 border-t-2 border-sign pt-8" aria-labelledby="export-heading" @if ($export?->isBeingPrepared()) wire:poll.3s @endif>
            <h2 id="export-heading" class="mb-1 text-row font-extrabold">{{ __('Export') }}</h2>
            <p class="mb-4 max-w-[70ch] text-detail text-muted">{{ __('A CSV file with one row for each ticket created or resolved in the range.') }}</p>

            <flux:button
                variant="primary"
                icon:trailing="arrow-down-tray"
                wire:click="export"
                :disabled="(bool) $export?->isBeingPrepared()"
                class="h-12! px-6! text-base!"
            >
                {{ __('Export CSV') }}
            </flux:button>

            <div role="status" class="mt-4 empty:hidden">
                @if ($export)
                    @php($days = __(':from to :to', ['from' => $export->from_date->isoFormat('D MMM YYYY'), 'to' => $export->to_date->isoFormat('D MMM YYYY')]))

                    @if ($export->isBeingPrepared())
                        <p class="font-extrabold">{{ __('Preparing the CSV for :days.', ['days' => $days]) }}</p>
                    @elseif ($export->hasFile())
                        <p>
                            <a href="{{ route('exports.download', $export) }}" class="inline-flex min-h-11 items-center font-extrabold underline underline-offset-4 wrap-anywhere" download>
                                {{ __('Download :name', ['name' => $export->downloadName()]) }}
                            </a>
                        </p>
                        <p class="text-detail text-muted">
                            {{ trans_choice('{1} 1 ticket, :days.|[0,*] :count tickets, :days.', $export->row_count, ['days' => $days]) }}
                        </p>
                    @elseif ($export->status === ExportStatus::Ready)
                        <p>{{ __('That file is no longer available. Export it again.') }}</p>
                    @elseif ($export->status === ExportStatus::Failed)
                        <p class="font-extrabold">{{ __('The export failed. Try again.') }}</p>
                    @else
                        <p>{{ __('The last export is taking too long. Try again.') }}</p>
                    @endif
                @endif
            </div>
        </section>
    @endif
</div>
