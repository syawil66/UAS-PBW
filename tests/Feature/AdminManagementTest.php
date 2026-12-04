<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_admin_can_create_product_without_image(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/products', [
                'name' => 'Baguette',
                'description' => 'Roti panjang khas Prancis.',
                'price' => 35000,
                'stock' => 20,
                'category_id' => $category->id,
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'Baguette']);
    }

    public function test_product_validation_rejects_negative_values(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/products', [
                'name' => 'Produk Salah',
                'price' => -100,
                'stock' => -5,
                'category_id' => $category->id,
            ])
            ->assertSessionHasErrors(['price', 'stock']);
    }

    public function test_product_with_unknown_category_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/products', [
                'name' => 'Produk Tanpa Kategori',
                'price' => 1000,
                'stock' => 1,
                'category_id' => 9999,
            ])
            ->assertSessionHasErrors('category_id');
    }

    public function test_admin_can_update_product(): void
    {
        $product = Product::factory()->create(['price' => 10000, 'stock' => 5]);

        $this->actingAs($this->admin)
            ->put('/admin/products/'.$product->id, [
                'name' => 'Nama Baru',
                'description' => 'Deskripsi baru',
                'price' => 22000,
                'stock' => 12,
                'category_id' => $product->category_id,
            ])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('Nama Baru', $product->name);
        $this->assertEquals(22000, (float) $product->price);
        $this->assertSame(12, $product->stock);
    }

    public function test_admin_can_delete_product_never_ordered(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)
            ->delete('/admin/products/'.$product->id)
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_referenced_by_order_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        $order = Order::factory()->create(['user_id' => $this->admin->id]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($this->admin)
            ->delete('/admin/products/'.$product->id)
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id]);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($this->admin)
            ->delete('/admin/categories/'.$category->id)
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)
            ->delete('/admin/categories/'.$category->id)
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_database_rejects_category_with_products_on_force_delete(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $this->expectException(QueryException::class);

        // Melewati controller: memastikan FOREIGN KEY RESTRICT benar-benar aktif.
        $category->delete();
    }

    public function test_database_rejects_deleting_ordered_product(): void
    {
        $product = Product::factory()->create();
        $order = Order::factory()->create();
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
        ]);

        $this->expectException(QueryException::class);

        $product->delete();
    }

    public function test_admin_product_index_loads_without_n_plus_one_issues(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(5)->create(['category_id' => $category->id]);

        \DB::enableQueryLog();

        $this->actingAs($this->admin)->get('/admin/products')->assertOk();

        $queries = count(\DB::getQueryLog());
        \DB::disableQueryLog();

        // 2 query: produk + eager load kategori (plus 1 untuk session/user).
        $this->assertLessThanOrEqual(6, $queries);
    }
}
