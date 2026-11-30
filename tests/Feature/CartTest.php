<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_can_be_added_to_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'price' => 15000]);

        $this->actingAs($user)
            ->post('/cart/add', ['product_id' => $product->id])
            ->assertRedirect();

        $this->assertSame([$product->id => 1], session(Cart::SESSION_KEY));
    }

    public function test_adding_same_product_increases_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id]);
        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id]);
        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2]);

        $this->assertSame([$product->id => 4], session(Cart::SESSION_KEY));
    }

    public function test_cannot_add_more_than_available_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 2, 'name' => 'Roti Terbatas']);

        $this->actingAs($user)
            ->post('/cart/add', ['product_id' => $product->id, 'quantity' => 5])
            ->assertSessionHas('error');

        $this->assertNull(session(Cart::SESSION_KEY));
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->outOfStock()->create(['name' => 'Roti Habis']);

        $this->actingAs($user)
            ->post('/cart/add', ['product_id' => $product->id])
            ->assertSessionHas('error');

        $this->assertEmpty(session(Cart::SESSION_KEY, []));
    }

    public function test_invalid_quantity_is_rejected(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)
            ->post('/cart/add', ['product_id' => $product->id, 'quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->actingAs($user)
            ->post('/cart/add', ['product_id' => $product->id, 'quantity' => -5])
            ->assertSessionHasErrors('quantity');

        $this->assertEmpty(session(Cart::SESSION_KEY, []));
    }

    public function test_cart_update_changes_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id]);
        $this->actingAs($user)
            ->post('/cart/update', ['product_id' => $product->id, 'quantity' => 4])
            ->assertRedirect(route('cart.index'));

        $this->assertSame([$product->id => 4], session(Cart::SESSION_KEY));
    }

    public function test_cart_update_cannot_exceed_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 3]);

        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id]);
        $this->actingAs($user)
            ->post('/cart/update', ['product_id' => $product->id, 'quantity' => 99])
            ->assertSessionHas('error');

        $this->assertSame([$product->id => 1], session(Cart::SESSION_KEY));
    }

    public function test_cart_update_with_zero_removes_item(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id]);
        $this->actingAs($user)
            ->post('/cart/update', ['product_id' => $product->id, 'quantity' => 0]);

        $this->assertNull(session(Cart::SESSION_KEY));
    }

    public function test_product_can_be_removed_from_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id]);
        $this->actingAs($user)
            ->post('/cart/remove', ['product_id' => $product->id])
            ->assertRedirect(route('cart.index'));

        $this->assertNull(session(Cart::SESSION_KEY));
    }

    public function test_cart_page_shows_empty_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/cart')
            ->assertOk()
            ->assertSee('Keranjang belanja Anda masih kosong.');
    }

    public function test_cart_page_uses_database_prices_not_session_prices(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 10000, 'stock' => 5]);

        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id]);

        // Harga produk berubah setelah masuk keranjang.
        $product->update(['price' => 20000]);

        $this->actingAs($user)
            ->get('/cart')
            ->assertOk()
            ->assertSee('Rp20.000')
            ->assertDontSee('Rp10.000');
    }

    public function test_deleted_product_is_removed_from_cart_on_view(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id]);

        $product->forceDelete();

        $this->actingAs($user)
            ->get('/cart')
            ->assertOk()
            ->assertSee('Keranjang belanja Anda masih kosong.');
    }
}
