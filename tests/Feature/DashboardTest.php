<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_admins_can_visit_the_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_agents_are_sent_to_the_inbox(): void
    {
        $this->actingAs(User::factory()->agent()->create());

        $this->get(route('dashboard'))->assertRedirect(route('inbox'));
    }

    public function test_customers_are_sent_to_their_tickets(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))->assertRedirect(route('tickets.index'));
    }
}
