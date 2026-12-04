<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_non_admin_cannot_access_dashboard(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_dashboard_shows_total_and_pending_order_counts(): void
    {
        Order::factory()->count(2)->create(['status' => 'pending']);
        Order::factory()->create(['status' => 'completed']);
        Order::factory()->create(['status' => 'cancelled']);

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Total Pesanan')
            ->assertSee('Pesanan Menunggu')
            ->assertViewHas('totalOrders', 4)
            ->assertViewHas('pendingOrders', 2);
    }

    public function test_admin_root_redirects_to_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertRedirect(route('admin.dashboard'));
    }
}
