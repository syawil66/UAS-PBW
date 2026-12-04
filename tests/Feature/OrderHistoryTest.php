<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(User $user, array $orderAttributes = [], array $itemAttributes = []): Order
    {
        $order = Order::factory()->create(array_merge([
            'user_id' => $user->id,
            'status' => 'pending',
            'payment_method' => 'cod',
        ], $orderAttributes));

        OrderItem::factory()->create(array_merge([
            'order_id' => $order->id,
            'quantity' => 2,
            'price' => 15000,
        ], $itemAttributes));

        return $order;
    }

    public function test_guest_is_redirected_to_login_from_orders(): void
    {
        $this->get('/orders')->assertRedirect('/login');
        $this->get('/orders/1')->assertRedirect('/login');
    }

    public function test_customer_sees_own_orders_with_status(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, ['status' => 'processing']);

        $this->actingAs($user)
            ->get('/orders')
            ->assertOk()
            ->assertSee('Pesanan #'.$order->id)
            ->assertSee('Diproses');
    }

    public function test_customer_sees_order_details(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Croissant Butter']);
        $order = $this->makeOrder($user, [
            'status' => 'completed',
            'payment_method' => 'bank_transfer',
            'customer_name' => 'Siti',
        ], [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 15000,
        ]);

        $this->actingAs($user)
            ->get('/orders/'.$order->id)
            ->assertOk()
            ->assertSee('Croissant Butter')
            ->assertSee('Selesai')
            ->assertSee('Transfer Bank')
            ->assertSee('Siti')
            ->assertSee('Rp30.000');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $order = $this->makeOrder($owner);

        $this->actingAs($intruder)
            ->get('/orders/'.$order->id)
            ->assertNotFound();
    }

    public function test_order_list_only_contains_own_orders(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $ownOrder = $this->makeOrder($user, [], ['product_id' => Product::factory()->create(['name' => 'Roti Saya'])->id]);
        $otherOrder = $this->makeOrder($other, [], ['product_id' => Product::factory()->create(['name' => 'Roti Orang Lain'])->id]);

        $this->actingAs($user)
            ->get('/orders')
            ->assertOk()
            ->assertSee('Pesanan #'.$ownOrder->id)
            ->assertDontSee('Pesanan #'.$otherOrder->id);
    }
}
