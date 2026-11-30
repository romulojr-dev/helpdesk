<?php

namespace App\Livewire\Admin;

use App\Actions\Reports\RequestTicketExport;
use App\Models\Export;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Metrics\TicketMetricsService;
use App\Support\DateRange;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The admin's figures for a range of days, kept in the address, and the CSV
 * export of that range.
 */
class Dashboard extends Component
{
    /** @var array<int|string, string> value => label */
    public const array PRESETS = ['7' => 'Last 7 days', '30' => 'Last 30 days', 'month' => 'This month'];

    // Kept in the address even when unchanged, so a shared link shows the same days tomorrow.
    #[Url(keep: true)]
    public string $from = '';

    #[Url(keep: true)]
    public string $to = '';

    public function mount(): void
    {
        $this->authorize('viewReports', Ticket::class);

        if ($this->from === '' && $this->to === '') {
            [$this->from, $this->to] = $this->presetDays('30');
        }
    }

    public function preset(string $preset): void
    {
        $this->authorize('viewReports', Ticket::class);

        [$this->from, $this->to] = $this->presetDays($preset);
    }

    public function export(RequestTicketExport $requestExport): void
    {
        $this->authorize('viewReports', Ticket::class);

        $range = $this->range();

        // One at a time, so repeated clicks cannot pile up work in the queue.
        if ($range === null || $this->latestExport()?->isBeingPrepared()) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();

        $requestExport->handle($user, $range);
    }

    public function render(TicketMetricsService $metrics): View
    {
        $this->authorize('viewReports', Ticket::class);

        $range = $this->range();

        return view('livewire.admin.dashboard', [
            'metrics' => $range === null ? null : $metrics->for($range),
            'export' => $this->latestExport(),
            'chosen' => array_find_key(self::PRESETS, fn (string $label, int|string $preset): bool => $this->presetDays((string) $preset) === [$this->from, $this->to]),
        ]);
    }

    private function latestExport(): ?Export
    {
        return Export::query()->where('user_id', Auth::id())->latest('id')->first();
    }

    /**
     * Null, with the problem shown beside the field, when the dates cannot be used.
     */
    private function range(): ?DateRange
    {
        $date = ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'];

        $validator = Validator::make(
            ['from' => $this->from, 'to' => $this->to],
            ['from' => $date, 'to' => [...$date, 'after_or_equal:from']],
            [
                'from.required' => __('Choose the first day.'),
                'to.required' => __('Choose the last day.'),
                'to.after_or_equal' => __('The last day cannot be before the first.'),
                '*' => __('Choose a date between 2000 and 2099.'),
            ],
        );

        $this->resetErrorBag();

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());

            return null;
        }

        return DateRange::days($this->from, $this->to);
    }

    /**
     * @return array{string, string} first and last day of a ready-made range
     */
    private function presetDays(string $preset): array
    {
        $today = now()->utc()->startOfDay();

        $from = match ($preset) {
            '7' => $today->subDays(6),
            'month' => $today->startOfMonth(),
            default => $today->subDays(29),
        };

        return [$from->toDateString(), $today->toDateString()];
    }
}
