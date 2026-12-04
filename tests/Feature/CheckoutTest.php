<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
    }

    /**
     * Masukkan produk ke keranjang lewat session dan ambil token checkout.
     */
    private function prepareCart(array $items): string
    {
        $cart = [];
        foreach ($items as $productId => $quantity) {
            $cart[$productId] = $quantity;
        }

        $this->withSession([Cart::SESSION_KEY => $cart, 'checkout_token' => 'test-token']);

        return 'test-token';
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'delivery_type' => 'deliver',
            'customer_address' => 'Jl. Merdeka No. 1',
            'checkout_token' => 'test-token',
        ], $overrides);
    }

    public function test_cannot_checkout_with_empty_cart(): void
    {
        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload())
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_valid_checkout_creates_order_and_items(): void
    {
        $product = Product::factory()->create(['price' => 25000, 'stock' => 10]);

        $token = $this->prepareCart([$product->id => 3]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]))
            ->assertRedirect(route('checkout.success'));

        $order = Order::with('items')->sole();

        $this->assertSame($this->customer->id, $order->user_id);
        $this->assertEquals(75000, (float) $order->total_price);
        $this->assertCount(1, $order->items);
        $this->assertEquals(3, $order->items->first()->quantity);
        $this->assertEquals(25000, (float) $order->items->first()->price);
    }

    public function test_checkout_recalculates_price_from_database_not_session(): void
    {
        $product = Product::factory()->create(['price' => 10000, 'stock' => 10]);

        $token = $this->prepareCart([$product->id => 2]);

        // Harga berubah setelah item masuk keranjang.
        $product->update(['price' => 40000]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]))
            ->assertRedirect(route('checkout.success'));

        $order = Order::sole();

        // 2 x 40.000, bukan 2 x 10.000 dari session lama.
        $this->assertEquals(80000, (float) $order->total_price);
        $this->assertEquals(80000, (float) $order->items()->sum(\DB::raw('price * quantity')));
    }

    public function test_order_total_matches_sum_of_items(): void
    {
        $first = Product::factory()->create(['price' => 12500, 'stock' => 10]);
        $second = Product::factory()->create(['price' => 3333, 'stock' => 10]);

        $token = $this->prepareCart([$first->id => 2, $second->id => 3]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]));

        $order = Order::with('items')->sole();
        $expected = (12500 * 2) + (3333 * 3);

        $this->assertEquals($expected, (float) $order->total_price);
        $this->assertEquals($expected, (float) $order->items->sum(fn ($i) => (float) $i->price * $i->quantity));
    }

    public function test_insufficient_stock_is_rejected(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'name' => 'Roti Sedikit']);

        $token = $this->prepareCart([$product->id => 5]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]));

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_out_of_stock_product_is_rejected(): void
    {
        $product = Product::factory()->outOfStock()->create(['name' => 'Roti Habis']);

        $token = $this->prepareCart([$product->id => 1]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]));

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_fails_cleanly_when_product_was_deleted(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $token = $this->prepareCart([$product->id => 1]);

        $product->forceDelete();

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]));

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_partial_failure_rolls_back_the_whole_order(): void
    {
        $available = Product::factory()->create(['stock' => 10]);
        $short = Product::factory()->create(['stock' => 1, 'name' => 'Roti Kurang']);

        // Produk pertama valid, produk kedua stoknya tidak cukup.
        $token = $this->prepareCart([$available->id => 1, $short->id => 5]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]));

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);

        // Stok produk yang sempat diproses tidak boleh berkurang.
        $this->assertSame(10, $available->fresh()->stock);
        $this->assertSame(1, $short->fresh()->stock);
    }

    public function test_stock_is_reduced_after_successful_checkout(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $token = $this->prepareCart([$product->id => 4]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]))
            ->assertRedirect(route('checkout.success'));

        $this->assertSame(6, $product->fresh()->stock);
    }

    public function test_cart_is_cleared_after_successful_checkout(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $token = $this->prepareCart([$product->id => 1]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]));

        $this->assertNull(session(Cart::SESSION_KEY));
        $this->assertNull(session('checkout_token'));
    }

    public function test_stock_never_goes_negative(): void
    {
        $product = Product::factory()->create(['stock' => 2]);

        $token = $this->prepareCart([$product->id => 3]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]));

        $this->assertGreaterThanOrEqual(0, $product->fresh()->stock);
    }

    public function test_historical_order_price_is_not_changed_by_product_price_change(): void
    {
        $product = Product::factory()->create(['price' => 15000, 'stock' => 20]);

        $token = $this->prepareCart([$product->id => 2]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]));

        $order = Order::with('items')->sole();
        $orderItem = $order->items->first();

        $product->update(['price' => 99000]);

        // Snapshot harga di order_items tidak berubah.
        $this->assertEquals(15000, (float) $orderItem->fresh()->price);
        $this->assertEquals(30000, (float) $order->fresh()->total_price);
    }

    public function test_duplicate_submission_is_rejected(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $token = $this->prepareCart([$product->id => 1]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]))
            ->assertRedirect(route('checkout.success'));

        // Submit ulang dengan token lama dan keranjang kosong.
        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => $token]))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(9, $product->fresh()->stock);
    }

    public function test_invalid_checkout_token_is_rejected(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->prepareCart([$product->id => 1]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload(['checkout_token' => 'forged-token']))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_checkout_requires_valid_contact_data(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $token = $this->prepareCart([$product->id => 1]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload([
                'checkout_token' => $token,
                'customer_name' => '',
                'customer_phone' => 'not-a-phone',
                'delivery_type' => 'teleport',
            ]))
            ->assertSessionHasErrors(['customer_name', 'customer_phone', 'delivery_type']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_delivery_address_is_required_for_delivery_orders(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $token = $this->prepareCart([$product->id => 1]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload([
                'checkout_token' => $token,
                'delivery_type' => 'deliver',
                'customer_address' => '',
            ]))
            ->assertSessionHasErrors('customer_address');
    }

    public function test_address_is_optional_for_pickup_orders(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $token = $this->prepareCart([$product->id => 1]);

        $this->actingAs($this->customer)
            ->post('/checkout', $this->payload([
                'checkout_token' => $token,
                'delivery_type' => 'pickup',
                'customer_address' => null,
            ]))
            ->assertRedirect(route('checkout.success'));

        $this->assertDatabaseHas('orders', [
            'delivery_type' => 'pickup',
            'customer_address' => null,
        ]);
    }

    public function test_success_page_only_shows_own_order(): void
    {
        $other = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $otherOrder = Order::factory()->create([
            'user_id' => $other->id,
            'customer_name' => 'Orang Lain',
            'total_price' => 50000,
        ]);
        OrderItem::factory()->create([
            'order_id' => $otherOrder->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 50000,
        ]);

        $this->actingAs($this->customer)
            ->withSession(['last_order_id' => $otherOrder->id])
            ->get('/checkout/success')
            ->assertOk()
            ->assertDontSee('Orang Lain');
    }
}
