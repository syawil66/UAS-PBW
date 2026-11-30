<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_only_products_with_stock(): void
    {
        $available = Product::factory()->create(['name' => 'Roti Tersedia', 'stock' => 5]);
        $soldOut = Product::factory()->outOfStock()->create(['name' => 'Roti Habis']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee($available->name);
        $response->assertDontSee($soldOut->name);
    }

    public function test_shop_page_lists_categories(): void
    {
        $category = Category::factory()->create(['name' => 'Pastry']);
        Product::factory()->count(2)->create(['category_id' => $category->id]);

        $response = $this->get('/shop');

        $response->assertOk();
        $response->assertSee('Pastry');
        $response->assertSee('2 produk');
    }

    public function test_category_page_lists_its_products(): void
    {
        $category = Category::factory()->create(['name' => 'Roti Manis']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Roti Coklat',
        ]);

        $response = $this->get('/shop/'.$category->slug);

        $response->assertOk();
        $response->assertSee('Roti Coklat');
        $response->assertSee($product->name);
    }

    public function test_category_without_products_shows_empty_state(): void
    {
        $category = Category::factory()->create(['name' => 'Kosong']);

        $this->get('/shop/'.$category->slug)
            ->assertOk()
            ->assertSee('Belum ada produk di kategori ini.');
    }

    public function test_unknown_category_returns_404(): void
    {
        $this->get('/shop/kategori-tidak-ada')->assertNotFound();
    }

    public function test_product_detail_page_renders(): void
    {
        $product = Product::factory()->create([
            'name' => 'Croissant Butter',
            'description' => 'Croissant dengan mentega asli.',
            'price' => 25000,
            'stock' => 7,
        ]);

        $response = $this->get('/product/'.$product->id);

        $response->assertOk();
        $response->assertSee('Croissant Butter');
        $response->assertSee('Croissant dengan mentega asli.');
        $response->assertSee('Rp25.000');
        $response->assertSee('Stok tersedia: 7');
    }

    public function test_product_detail_requires_login_to_buy(): void
    {
        $product = Product::factory()->create();

        $this->get('/product/'.$product->id)
            ->assertOk()
            ->assertSee('Login untuk membeli');
    }

    public function test_unknown_product_returns_404(): void
    {
        $this->get('/product/99999')->assertNotFound();
    }

    public function test_product_detail_hides_add_to_cart_when_out_of_stock(): void
    {
        $product = Product::factory()->outOfStock()->create();
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get('/product/'.$product->id)
            ->assertOk()
            ->assertSee('Stok habis')
            ->assertDontSee('Add To Cart');
    }
}
