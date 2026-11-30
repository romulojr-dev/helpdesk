<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Small, readable data set for the live demo. Safe to run more than once, and
 * free of Faker so it runs in production.
 */
class DemoSeeder extends Seeder
{
    /** @var array<string, array{string, UserRole}> email => [name, role] */
    public const array DEMO_ACCOUNTS = [
        'customer@demo.test' => ['Demo Customer', UserRole::Customer],
        'agent@demo.test' => ['Demo Agent', UserRole::Agent],
        'admin@demo.test' => ['Demo Admin', UserRole::Admin],
    ];

    /** @var array<string, array{string, UserRole}> email => [name, role] */
    private const array OTHER_USERS = [
        'maria@example.com' => ['Maria Santos', UserRole::Customer],
        'jon@example.com' => ['Jon Reyes', UserRole::Customer],
        'priya@example.com' => ['Priya Nair', UserRole::Customer],
        'alex@example.com' => ['Alex Cruz', UserRole::Agent],
        'sam@example.com' => ['Sam Lee', UserRole::Agent],
    ];

    /** @var array<string, list<string>> category => subjects */
    private const array SUBJECTS = [
        'Hardware' => ['Laptop does not turn on', 'Second monitor flickers', 'Keyboard keys are stuck', 'Docking station not detected', 'Printer prints blank pages'],
        'Software' => ['Spreadsheet app crashes on save', 'Cannot install the design tool', 'Video calls have no audio', 'Email client keeps asking for a password'],
        'Network' => ['Wi-Fi drops every few minutes', 'VPN will not connect from home', 'Shared drive is very slow', 'No internet in meeting room B'],
        'Account access' => ['Locked out after failed logins', 'Need access to the finance folder', 'Password reset link expired', 'New hire needs an account'],
        'Invoices' => ['Invoice shows the wrong company name', 'Missing invoice for October', 'Need a copy of last quarter invoices'],
        'Payments' => ['Payment charged twice', 'Card payment keeps failing', 'Update our billing card'],
        'Refunds' => ['Refund not yet received', 'Request refund for unused licence'],
        'Maintenance' => ['Air conditioner is leaking', 'Broken chair in the lobby', 'Ceiling light is out'],
        'Office supplies' => ['Out of printer toner', 'Need more whiteboard markers'],
    ];

    /** @var list<array{string, string, string, TicketPriority, int}> category, subject, description, priority, minutes ago */
    private const array RECENT = [
        [
            'Invoices',
            'Receipt shows our old billing address',
            'The latest receipt still has our previous office address. Can it be reissued?',
            TicketPriority::Medium,
            50,
        ],
        [
            'Maintenance',
            'Meeting room door will not lock',
            'The lock on meeting room A spins without catching. We keep equipment in there.',
            TicketPriority::High,
            20,
        ],
    ];

    public function run(): void
    {
        $this->call(CatalogSeeder::class);

        $users = collect(self::DEMO_ACCOUNTS + self::OTHER_USERS)
            ->map(fn (array $details, string $email): User => $this->user($email, $details[0], $details[1]));

        if (Ticket::query()->exists()) {
            return;
        }

        $customers = $users->filter(fn (User $user): bool => $user->role === UserRole::Customer)->values();
        $agents = $users->filter(fn (User $user): bool => $user->role === UserRole::Agent)->values();
        $categories = Category::query()->get()->keyBy('name');
        $now = CarbonImmutable::now();
        $number = 0;

        foreach (self::SUBJECTS as $categoryName => $subjects) {
            foreach ($subjects as $subject) {
                $status = TicketStatus::cases()[$number % 4];
                // The demo customer owns every third ticket so their list is not empty.
                $requester = $number % 3 === 0 ? $customers[0] : $customers[$number % $customers->count()];
                $agent = $agents[$number % $agents->count()];

                $createdAt = $now->subDays(($number * 7) % 28 + 2)->subHours($number % 9);
                $respondedAt = $status === TicketStatus::Open
                    ? null
                    : $createdAt->addMinutes(20 + ($number * 37) % 600);
                $resolvedAt = in_array($status, [TicketStatus::Resolved, TicketStatus::Closed], true)
                    ? $respondedAt?->addMinutes(60 + ($number * 113) % 1200)
                    : null;

                $ticket = new Ticket([
                    'category_id' => $categories->firstOrFail('name', $categoryName)->id,
                    'subject' => $subject,
                    'description' => "{$subject}. This started recently and is blocking my work. Could someone take a look?",
                ]);
                $ticket->forceFill([
                    'requester_id' => $requester->id,
                    'assignee_id' => $agent->id,
                    'status' => $status,
                    'priority' => TicketPriority::cases()[($number * 3 + intdiv($number, 4)) % 4],
                    'first_responded_at' => $respondedAt,
                    'resolved_at' => $resolvedAt,
                    'created_at' => $createdAt,
                    'updated_at' => $resolvedAt ?? $respondedAt ?? $createdAt,
                ])->save();

                if ($respondedAt !== null) {
                    $this->comment($ticket, $agent, 'Thanks for reporting this. I am looking into it now.', $respondedAt);
                }

                if ($resolvedAt !== null) {
                    $closing = $status === TicketStatus::Closed
                        ? 'This is fixed, so I am closing the ticket.'
                        : 'This is fixed on our side. Reply here if it happens again.';

                    $this->comment($ticket, $agent, $closing, $resolvedAt);
                }

                $number++;
            }
        }

        $this->recentTickets($customers[0], $agents[0], $categories, $now);
    }

    /**
     * Unanswered tickets young enough to still be inside their reply target, so
     * the demo shows both a reply that is due and one that is running late.
     *
     * @param  Collection<int|string, Category>  $categories
     */
    private function recentTickets(User $customer, User $agent, Collection $categories, CarbonImmutable $now): void
    {
        foreach (self::RECENT as [$categoryName, $subject, $description, $priority, $minutesAgo]) {
            $createdAt = $now->subMinutes($minutesAgo);

            $ticket = new Ticket([
                'category_id' => $categories->firstOrFail('name', $categoryName)->id,
                'subject' => $subject,
                'description' => $description,
            ]);
            $ticket->forceFill([
                'requester_id' => $customer->id,
                'assignee_id' => $agent->id,
                'priority' => $priority,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }
    }

    private function user(string $email, string $name, UserRole $role): User
    {
        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            return $existing;
        }

        $isDemo = array_key_exists($email, self::DEMO_ACCOUNTS);

        $user = new User([
            'name' => $name,
            'email' => $email,
            // Demo accounts have a published password for the API. Nobody can log into the others.
            'password' => $isDemo ? 'password' : Str::random(40),
        ]);
        $user->forceFill([
            'role' => $role,
            'is_demo' => $isDemo,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function comment(Ticket $ticket, User $author, string $body, CarbonImmutable $at): void
    {
        $comment = new Comment(['body' => $body]);
        $comment->forceFill([
            'ticket_id' => $ticket->id,
            'user_id' => $author->id,
            'created_at' => $at,
            'updated_at' => $at,
        ])->save();
    }
}
