<?php

namespace App\Jobs;

use App\Enums\ExportStatus;
use App\Models\Export;
use App\Models\Ticket;
use App\Support\CsvCell;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Writes the tickets created or resolved in the export's range to a CSV file,
 * reading them a chunk at a time so memory stays flat.
 */
class ExportTickets implements ShouldQueue
{
    use Queueable;

    public const int CHUNK = 500;

    /** Seconds. Must stay below the queue's retry_after, or a slow export runs twice. */
    public int $timeout = 300;

    public bool $deleteWhenMissingModels = true;

    private const array HEADINGS = [
        'Number', 'Subject', 'Requester', 'Department', 'Category', 'Priority', 'Status', 'Handled by',
        'Created (UTC)', 'First reply (UTC)', 'Resolved (UTC)',
    ];

    public function __construct(public Export $export) {}

    public function handle(): void
    {
        $file = tmpfile();

        if ($file === false) {
            throw new RuntimeException('Could not open a temporary file for the export.');
        }

        // The byte order mark makes spreadsheet programs read the file as UTF-8.
        fwrite($file, "\u{FEFF}");
        fputcsv($file, self::HEADINGS, escape: '');

        $count = 0;
        $range = $this->export->range();

        Ticket::query()
            ->with(['requester', 'assignee', 'category.department'])
            ->where(function (Builder $query) use ($range): void {
                $query->where(fn (Builder $query) => $query->where('created_at', '>=', $range->start())->where('created_at', '<', $range->end()))
                    ->orWhere(fn (Builder $query) => $query->where('resolved_at', '>=', $range->start())->where('resolved_at', '<', $range->end()));
            })
            ->chunkById(self::CHUNK, function ($tickets) use ($file, &$count): void {
                foreach ($tickets as $ticket) {
                    fputcsv($file, $this->row($ticket), escape: '');
                    $count++;
                }
            });

        rewind($file);

        // An unguessable name; the download route is the only way to the file.
        $path = 'exports/'.Str::ulid().'.csv';

        if (! Storage::disk('local')->writeStream($path, $file)) {
            throw new RuntimeException("Could not store the export at {$path}.");
        }

        fclose($file);

        $this->export->forceFill(['status' => ExportStatus::Ready, 'path' => $path, 'row_count' => $count])->save();
    }

    public function failed(?Throwable $exception): void
    {
        $this->export->forceFill(['status' => ExportStatus::Failed])->save();
    }

    /**
     * @return list<string>
     */
    private function row(Ticket $ticket): array
    {
        return array_map(CsvCell::escape(...), [
            (string) $ticket->id,
            $ticket->subject,
            $ticket->requester->name,
            $ticket->category->department->name,
            $ticket->category->name,
            $ticket->priority->label(),
            $ticket->status->label(),
            $ticket->assignee->name ?? '',
            $ticket->created_at->toDateTimeString(),
            $ticket->first_responded_at?->toDateTimeString() ?? '',
            $ticket->resolved_at?->toDateTimeString() ?? '',
        ]);
    }
}
