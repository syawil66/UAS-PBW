<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    private function makeOrder(array $attributes = [], array $itemAttributes = []): Order
    {
        $order = Order::factory()->create($attributes);
        OrderItem::factory()->create(array_merge([
            'order_id' => $order->id,
        ], $itemAttributes));

        return $order;
    }

    public function test_guest_is_redirected_to_login_from_admin_orders(): void
    {
        $this->get('/admin/orders')->assertRedirect('/login');
    }

    public function test_non_admin_cannot_access_admin_orders(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);
        $order = $this->makeOrder();

        $this->actingAs($customer)->get('/admin/orders')->assertForbidden();
        $this->actingAs($customer)->get('/admin/orders/'.$order->id)->assertForbidden();
        $this->actingAs($customer)
            ->patch('/admin/orders/'.$order->id, ['status' => 'processing'])
            ->assertForbidden();

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_admin_can_see_orders_and_filter_by_status(): void
    {
        $pending = $this->makeOrder(['customer_name' => 'Pelanggan Pending', 'status' => 'pending']);
        $completed = $this->makeOrder(['customer_name' => 'Pelanggan Selesai', 'status' => 'completed']);

        $this->actingAs($this->admin)
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee('Pelanggan Pending')
            ->assertSee('Pelanggan Selesai');

        $this->actingAs($this->admin)
            ->get('/admin/orders?status=pending')
            ->assertOk()
            ->assertSee('Pelanggan Pending')
            ->assertDontSee('Pelanggan Selesai');
    }

    public function test_admin_can_view_order_details(): void
    {
        $product = Product::factory()->create(['name' => 'Baguette']);
        $order = $this->makeOrder([
            'customer_name' => 'Andi',
            'customer_phone' => '081200000000',
            'customer_address' => 'Jl. Melati 5',
            'payment_method' => 'bank_transfer',
            'total_price' => 45000,
        ], [
            'product_id' => $product->id,
            'quantity' => 3,
            'price' => 15000,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/orders/'.$order->id)
            ->assertOk()
            ->assertSee('Baguette')
            ->assertSee('Andi')
            ->assertSee('081200000000')
            ->assertSee('Jl. Melati 5')
            ->assertSee('Transfer Bank')
            ->assertSee('Rp45.000');
    }

    public function test_admin_can_update_order_status_and_customer_sees_it(): void
    {
        $customer = User::factory()->create();
        $order = $this->makeOrder(['user_id' => $customer->id, 'status' => 'pending']);

        $this->actingAs($this->admin)
            ->patch('/admin/orders/'.$order->id, ['status' => 'processing'])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame('processing', $order->fresh()->status);

        $this->actingAs($customer)
            ->get('/orders/'.$order->id)
            ->assertOk()
            ->assertSee('Diproses');
    }

    public function test_admin_cannot_set_unknown_status(): void
    {
        $order = $this->makeOrder(['status' => 'pending']);

        $this->actingAs($this->admin)
            ->patch('/admin/orders/'.$order->id, ['status' => 'shipped-to-moon'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $order->fresh()->status);
    }
}
