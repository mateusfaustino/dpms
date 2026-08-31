<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_admin_area()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->has('dashboard.summary.cards', 5)
                ->has('dashboard.summary.cards.0.previousValue')
                ->has('dashboard.summary.statusDistribution')
                ->has('dashboard.stageMetrics')
                ->has('dashboard.delivery.previousRate')
                ->has('dashboard.attention.previousStalledTotal')
                ->has('dashboard.forecast.today')
                ->has('dashboard.forecast.tomorrow')
                ->has('dashboard.forecast.nextSevenDays')
                ->has('dashboard.forecast.atRisk')
                ->has('dashboard.forecast.averageProbability')
                ->has('dashboard.forecast.items')
                ->has('dashboard.forecast.method')
                ->has('dashboard.flow.throughput.previousTotal')
                ->has('dashboard.flow.throughput.receivedTrend')
                ->has('dashboard.flow.throughput.backlogTrend')
                ->has('dashboard.flow.leadTime.distribution')
                ->has('dashboard.financial')
                ->has('dashboard.options'));
    }

    public function test_dashboard_route_redirects_to_admin()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }
}
