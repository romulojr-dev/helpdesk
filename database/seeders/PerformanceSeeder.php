<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * A large data set for local performance measurements: a year of tickets with
 * their conversations, on top of the demo data. The same seed gives the same
 * shape every time. Never for a live installation.
 */
class PerformanceSeeder extends Seeder
{
    private const int BATCH = 1000;

    private const int CUSTOMERS = 2000;

    private const int EXTRA_AGENTS = 7;

    private const array SUBJECTS = [
        'Laptop does not turn on', 'Printer prints blank pages', 'VPN will not connect', 'Locked out of my account',
        'Invoice shows the wrong amount', 'Payment charged twice', 'Refund not yet received', 'Air conditioner is leaking',
        'Out of printer toner', 'Shared drive is very slow', 'Video calls have no audio', 'Password reset link expired',
    ];

    private Randomizer $random;

    public function run(int $tickets = 50_000): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The performance data set is for local measurements only.');
        }

        $this->call(DemoSeeder::class);

        // Already there: the demo tickets alone never come near the target.
        if (Ticket::query()->count() >= $tickets) {
            return;
        }

        $this->random = new Randomizer(new Mt19937(2026));

        $customers = $this->users('perf-customer', self::CUSTOMERS, UserRole::Customer);
        $this->users('perf-agent', self::EXTRA_AGENTS, UserRole::Agent);
        $agents = array_values(User::query()->activeAgents()->orderBy('id')->pluck('id')->all());
        $demoCustomer = User::query()->where('email', 'customer@demo.test')->value('id');
        $categories = array_values(Category::query()->orderBy('id')->pluck('id')->all());

        $now = CarbonImmutable::now()->startOfSecond();
        $nextId = (int) Ticket::query()->max('id') + 1;
        $remaining = $tickets;

        while ($remaining > 0) {
            $rows = [];
            $comments = [];

            for ($i = 0; $i < min(self::BATCH, $remaining); $i++, $nextId++) {
                // One ticket in a hundred belongs to the demo customer, so their list is long too.
                $requester = $nextId % 100 === 0 ? $demoCustomer : $this->pick($customers);

                [$row, $replies] = $this->ticket($nextId, $now, (int) $requester, $this->pick($agents), $this->pick($categories));

                $rows[] = $row;
                array_push($comments, ...$replies);
            }

            DB::transaction(function () use ($rows, $comments): void {
                DB::table('tickets')->insert($rows);

                foreach (array_chunk($comments, self::BATCH) as $chunk) {
                    DB::table('comments')->insert($chunk);
                }
            });

            $remaining -= count($rows);
        }
    }

    /**
     * One ticket and its replies. Recent tickets are mostly still in progress,
     * older ones mostly finished.
     *
     * @return array{array<string, mixed>, list<array<string, mixed>>}
     */
    private function ticket(int $id, CarbonImmutable $now, int $requester, int $agent, int $category): array
    {
        $minutesOld = $this->random->getInt(5, 365 * 24 * 60);
        $createdAt = $now->subMinutes($minutesOld);

        $status = $minutesOld < 14 * 24 * 60
            ? $this->weighted([[TicketStatus::Open, 35], [TicketStatus::Pending, 25], [TicketStatus::Resolved, 25], [TicketStatus::Closed, 15]])
            : $this->weighted([[TicketStatus::Open, 2], [TicketStatus::Pending, 3], [TicketStatus::Resolved, 15], [TicketStatus::Closed, 80]]);

        $priority = $this->weighted([
            [TicketPriority::Low, 30], [TicketPriority::Medium, 45], [TicketPriority::High, 18], [TicketPriority::Urgent, 7],
        ]);

        // Open tickets are still waiting for their first reply.
        $respondedAt = $status === TicketStatus::Open
            ? null
            : $createdAt->addMinutes($this->random->getInt(1, max(1, min($minutesOld - 1, 36 * 60))));

        $resolvedAt = $respondedAt === null || $status === TicketStatus::Pending
            ? null
            : $respondedAt->addMinutes($this->random->getInt(0, max(0, min((int) $respondedAt->diffInMinutes($now), 100 * 60))));

        $subject = $this->pick(self::SUBJECTS);
        $assignee = $this->random->getInt(1, 100) <= 3 ? null : $agent;
        $comments = [];

        if ($respondedAt !== null) {
            $last = $resolvedAt ?? $respondedAt;
            $comments[] = $this->comment($id, $agent, 'Thanks for reporting this. I am looking into it now.', $respondedAt);

            foreach (range(1, $this->random->getInt(0, 3)) as $reply) {
                if ($last->equalTo($respondedAt)) {
                    break;
                }

                $at = $respondedAt->addSeconds($this->random->getInt(0, (int) $respondedAt->diffInSeconds($last)));
                $comments[] = $this->comment($id, $reply % 2 === 1 ? $requester : $agent, 'Here is an update on this.', $at);
            }

            if ($resolvedAt !== null) {
                $comments[] = $this->comment($id, $agent, 'This is fixed on our side.', $resolvedAt);
            }
        }

        return [[
            'id' => $id,
            'requester_id' => $requester,
            'assignee_id' => $assignee,
            'category_id' => $category,
            'subject' => $subject,
            'description' => "{$subject}. This started recently and is blocking my work. Could someone take a look?",
            'status' => $status->value,
            'priority' => $priority->value,
            'first_responded_at' => $respondedAt,
            'resolved_at' => $resolvedAt,
            'created_at' => $createdAt,
            'updated_at' => $resolvedAt ?? $respondedAt ?? $createdAt,
        ], $comments];
    }

    /**
     * @return array<string, mixed>
     */
    private function comment(int $ticket, int $author, string $body, CarbonImmutable $at): array
    {
        return ['ticket_id' => $ticket, 'user_id' => $author, 'body' => $body, 'created_at' => $at, 'updated_at' => $at];
    }

    /**
     * Users nobody signs in as, inserted in bulk.
     *
     * @return list<int>
     */
    private function users(string $prefix, int $count, UserRole $role): array
    {
        $password = Hash::make(Str::random(40));
        $now = now();

        $rows = array_map(fn (int $number): array => [
            'name' => ucfirst(str_replace('-', ' ', $prefix))." {$number}",
            'email' => "{$prefix}-{$number}@example.com",
            'password' => $password,
            'role' => $role->value,
            'email_verified_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ], range(1, $count));

        foreach (array_chunk($rows, self::BATCH) as $chunk) {
            DB::table('users')->insertOrIgnore($chunk);
        }

        return array_values(
            User::query()->where('email', 'like', "{$prefix}-%@example.com")->orderBy('id')->get(['id'])
                ->map(fn (User $user): int => $user->id)
                ->all(),
        );
    }

    /**
     * @template T
     *
     * @param  list<T>  $values
     * @return T
     */
    private function pick(array $values): mixed
    {
        return $values[$this->random->getInt(0, count($values) - 1)];
    }

    /**
     * @template T
     *
     * @param  non-empty-list<array{T, int}>  $choices  value and weight, adding up to 100
     * @return T
     */
    private function weighted(array $choices): mixed
    {
        $roll = $this->random->getInt(1, 100);

        foreach ($choices as [$value, $weight]) {
            if (($roll -= $weight) <= 0) {
                return $value;
            }
        }

        return $choices[0][0];
    }
}
