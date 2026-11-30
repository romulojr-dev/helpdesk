<?php

namespace App\Models;

use App\Enums\ExportStatus;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A CSV file an admin asked for. The file itself is temporary: the host drops
 * local files when it restarts.
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $from_date
 * @property CarbonImmutable $to_date
 * @property ExportStatus $status
 * @property string|null $path
 * @property int|null $row_count
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read User $user
 */
class Export extends Model
{
    /** A pending export older than this is assumed lost, and a new one may start. */
    public const int STALE_AFTER_MINUTES = 10;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_date' => 'date',
            'to_date' => 'date',
            'status' => ExportStatus::class,
            'row_count' => 'integer',
        ];
    }

    public function range(): DateRange
    {
        return DateRange::days($this->from_date->toDateString(), $this->to_date->toDateString());
    }

    public function isBeingPrepared(): bool
    {
        return $this->status === ExportStatus::Pending
            && $this->created_at->isAfter(now()->subMinutes(self::STALE_AFTER_MINUTES));
    }

    public function hasFile(): bool
    {
        return $this->status === ExportStatus::Ready
            && $this->path !== null
            && Storage::disk('local')->exists($this->path);
    }

    public function downloadName(): string
    {
        return "tickets-{$this->from_date->toDateString()}-to-{$this->to_date->toDateString()}.csv";
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
