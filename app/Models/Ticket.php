<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketSort;
use App\Enums\TicketStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $requester_id
 * @property int|null $assignee_id
 * @property int $category_id
 * @property string $subject
 * @property string $description
 * @property TicketStatus $status
 * @property TicketPriority $priority
 * @property CarbonImmutable|null $first_responded_at
 * @property CarbonImmutable|null $resolved_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read User $requester
 * @property-read User|null $assignee
 * @property-read Category $category
 */
#[Fillable(['category_id', 'subject', 'description'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /**
     * Defaults mirror the database so a new model is complete before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'open',
        'priority' => 'medium',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'first_responded_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function isAwaitingFirstReply(): bool
    {
        return $this->status === TicketStatus::Open && $this->first_responded_at === null;
    }

    public function firstReplyDueAt(): CarbonImmutable
    {
        return $this->created_at->addHours($this->priority->firstReplyHours());
    }

    public function firstReplyIsLate(): bool
    {
        return $this->isAwaitingFirstReply() && $this->firstReplyDueAt()->isPast();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    #[Scope]
    protected function unresolved(Builder $query): void
    {
        $query->whereIn('status', TicketStatus::unresolved());
    }

    /**
     * Match a subject or requester name, or a ticket number such as "#12".
     *
     * @param  Builder<Ticket>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $query) use ($term, $like): void {
            $query->whereLike('subject', $like)
                ->orWhereHas('requester', fn (Builder $requester) => $requester->whereLike('name', $like));

            if (preg_match('/^#?(\d{1,18})$/', $term, $number) === 1) {
                $query->orWhere($query->qualifyColumn('id'), (int) $number[1]);
            }
        });
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    #[Scope]
    protected function sortedBy(Builder $query, TicketSort $sort): void
    {
        match ($sort) {
            // Open tickets wait on staff, so they come before the ones waiting on the requester.
            TicketSort::NeedsReply => $query
                ->orderByRaw('field(status, ?, ?, ?, ?)', array_column(TicketStatus::cases(), 'value'))
                ->orderByRaw('field(priority, ?, ?, ?, ?) desc', array_column(TicketPriority::cases(), 'value'))
                ->oldest(),
            TicketSort::Newest => $query->latest(),
            TicketSort::Oldest => $query->oldest(),
            TicketSort::Priority => $query
                ->orderByRaw('field(priority, ?, ?, ?, ?) desc', array_column(TicketPriority::cases(), 'value'))
                ->oldest(),
            TicketSort::Updated => $query->latest('updated_at'),
        };

        // A last tie-breaker keeps pages stable.
        $query->orderBy('id', $sort === TicketSort::Oldest ? 'asc' : 'desc');
    }

    /**
     * Limit a listing to the tickets the user is allowed to see.
     *
     * @param  Builder<Ticket>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if (! $user->isStaff()) {
            $query->where('requester_id', $user->id);
        }
    }
}
