<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requester_id' => User::factory(),
            'assignee_id' => null,
            'category_id' => Category::factory(),
            'subject' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Medium,
        ];
    }

    public function assignedTo(User $agent): static
    {
        return $this->state(['assignee_id' => $agent->id]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => TicketStatus::Pending,
            'first_responded_at' => now(),
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn (): array => [
            'status' => TicketStatus::Resolved,
            'first_responded_at' => now(),
            'resolved_at' => now(),
        ]);
    }

    public function closed(): static
    {
        return $this->resolved()->state(['status' => TicketStatus::Closed]);
    }
}
