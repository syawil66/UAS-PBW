<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function prepareCheckout(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'delivery_type' => 'pickup',
            'checkout_token' => 'test-token',
            'payment_method' => 'cod',
        ], $overrides);
    }

    private function prepareCartSession(User $user, Product $product): void
    {
        $this->actingAs($user)->withSession([
            Cart::SESSION_KEY => [$product->id => 1],
            'checkout_token' => 'test-token',
        ]);
    }

    public function test_checkout_stores_selected_bank_transfer_payment_method(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5, 'price' => 20000]);

        $this->prepareCartSession($user, $product);

        $this->post('/checkout', $this->prepareCheckout([
            'payment_method' => 'bank_transfer',
        ]))->assertRedirect(route('checkout.success'));

        $order = Order::sole();
        $this->assertSame('bank_transfer', $order->payment_method);
        $this->assertSame('Transfer Bank', $order->paymentMethodLabel());
    }

    public function test_checkout_defaults_to_cod_when_payment_method_is_omitted(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->prepareCartSession($user, $product);

        $payload = $this->prepareCheckout();
        unset($payload['payment_method']);

        $this->post('/checkout', $payload)->assertRedirect(route('checkout.success'));

        $this->assertSame('cod', Order::sole()->payment_method);
    }

    public function test_checkout_rejects_unknown_payment_method(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->prepareCartSession($user, $product);

        $this->post('/checkout', $this->prepareCheckout([
            'payment_method' => 'credit_card',
        ]))->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_cod_checkout_creates_order_with_unpaid_payment_status(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5, 'price' => 20000]);

        $this->prepareCartSession($user, $product);

        $this->post('/checkout', $this->prepareCheckout([
            'payment_method' => 'cod',
        ]))->assertRedirect(route('checkout.success'));

        $order = Order::sole();
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending', $order->status);
    }

    public function test_bank_transfer_checkout_creates_order_with_unpaid_payment_status(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5, 'price' => 20000]);

        $this->prepareCartSession($user, $product);

        $this->post('/checkout', $this->prepareCheckout([
            'payment_method' => 'bank_transfer',
        ]))->assertRedirect(route('checkout.success'));

        $order = Order::sole();
        $this->assertSame('bank_transfer', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNull($order->payment_proof_path);
    }

    public function test_success_page_displays_bank_transfer_instructions(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5, 'name' => 'Roti Manis']);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'unpaid',
            'status' => 'pending',
            'total_price' => 20000,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 20000,
        ]);

        $this->actingAs($user)
            ->withSession(['last_order_id' => $order->id])
            ->get('/checkout/success')
            ->assertOk()
            ->assertSee('Instruksi Transfer Bank')
            ->assertSee(config('payment.bank.name'))
            ->assertSee(config('payment.bank.account_holder'))
            ->assertSee(config('payment.bank.account_number'))
            ->assertSee('Rp20.000')
            ->assertSee('Unggah Bukti');
    }

    public function test_success_page_displays_cod_payment_explanation(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5, 'name' => 'Roti Manis']);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => 'pending',
            'total_price' => 20000,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 20000,
        ]);

        $this->actingAs($user)
            ->withSession(['last_order_id' => $order->id])
            ->get('/checkout/success')
            ->assertOk()
            ->assertSee('Pembayaran COD')
            ->assertSee('Bayar tunai saat pesanan diterima');
    }

    public function test_success_page_displays_payment_method_and_status(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5, 'name' => 'Roti Manis']);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'payment_method' => 'bank_transfer',
            'status' => 'pending',
            'total_price' => 20000,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 20000,
        ]);

        $this->actingAs($user)
            ->withSession(['last_order_id' => $order->id])
            ->get('/checkout/success')
            ->assertOk()
            ->assertSee('Transfer Bank')
            ->assertSee('Menunggu');
    }
}
