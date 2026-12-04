<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_can_search_products_by_name(): void
    {
        Product::factory()->create(['name' => 'Croissant Butter']);
        Product::factory()->create(['name' => 'Roti Gandum']);

        $this->get('/shop?q=Croissant')
            ->assertOk()
            ->assertSee('Croissant Butter')
            ->assertDontSee('Roti Gandum');
    }

    public function test_shop_can_filter_products_by_category(): void
    {
        $pastry = Category::factory()->create(['name' => 'Pastry', 'slug' => 'pastry']);
        $bread = Category::factory()->create(['name' => 'Roti', 'slug' => 'roti']);

        Product::factory()->create(['name' => 'Danish Almond', 'category_id' => $pastry->id]);
        Product::factory()->create(['name' => 'Baguette', 'category_id' => $bread->id]);

        $this->get('/shop?category=pastry')
            ->assertOk()
            ->assertSee('Danish Almond')
            ->assertDontSee('Baguette');
    }

    public function test_shop_combines_search_and_category_filter(): void
    {
        $pastry = Category::factory()->create(['name' => 'Pastry', 'slug' => 'pastry']);
        $bread = Category::factory()->create(['name' => 'Roti', 'slug' => 'roti']);

        Product::factory()->create(['name' => 'Croissant Coklat', 'category_id' => $pastry->id]);
        Product::factory()->create(['name' => 'Croissant Keju', 'category_id' => $bread->id]);

        $this->get('/shop?q=Croissant&category=pastry')
            ->assertOk()
            ->assertSee('Croissant Coklat')
            ->assertDontSee('Croissant Keju');
    }

    public function test_shop_shows_empty_state_when_nothing_matches(): void
    {
        Product::factory()->create(['name' => 'Roti Gandum']);

        $this->get('/shop?q=TidakAda')
            ->assertOk()
            ->assertSee('Tidak ada produk yang cocok');
    }

    public function test_category_page_has_search_form_for_its_category(): void
    {
        $category = Category::factory()->create(['slug' => 'pastry']);

        $this->get('/shop/pastry')
            ->assertOk()
            ->assertSee('Cari produk di kategori ini');
    }
}
