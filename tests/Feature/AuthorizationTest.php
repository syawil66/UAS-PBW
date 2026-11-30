<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_public_pages(): void
    {
        $this->get('/')->assertOk();
        $this->get('/about')->assertOk();
        $this->get('/contact')->assertOk();
        $this->get('/shop')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_guest_is_redirected_to_login_from_admin_pages(): void
    {
        $this->get('/admin/products')->assertRedirect('/login');
        $this->get('/admin/categories')->assertRedirect('/login');
    }

    public function test_customer_cannot_access_admin_pages(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);

        $this->actingAs($customer)
            ->get('/admin/products')
            ->assertForbidden();

        $this->actingAs($customer)
            ->get('/admin/categories')
            ->assertForbidden();

        $this->actingAs($customer)
            ->get('/admin/products/create')
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_pages(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->actingAs($admin)->get('/admin/products/create')->assertOk();
        $this->actingAs($admin)->get('/admin/categories/create')->assertOk();
    }

    public function test_admin_middleware_blocks_non_admin_writes(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);
        $category = Category::factory()->create();

        $this->actingAs($customer)
            ->post('/admin/categories', ['name' => 'Hacked'])
            ->assertForbidden();

        $this->assertDatabaseMissing('categories', ['name' => 'Hacked']);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_registration_ignores_is_admin_flag(): void
    {
        $response = $this->post('/register', [
            'name' => 'Escalation Attempt',
            'email' => 'escalate@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_admin' => 1,
        ]);

        $response->assertRedirect('/');

        $user = User::where('email', 'escalate@example.com')->firstOrFail();
        $this->assertFalse($user->is_admin);
    }

    public function test_password_is_hashed_on_registration(): void
    {
        $this->post('/register', [
            'name' => 'Hash Check',
            'email' => 'hash@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/');

        $user = User::where('email', 'hash@example.com')->firstOrFail();

        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(password_verify('password123', $user->password));
    }

    public function test_customer_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_admin_is_redirected_to_admin_panel_after_login(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
            'is_admin' => true,
        ]);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('admin.products.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_cart_requires_authentication(): void
    {
        $product = Product::factory()->create();

        $this->get('/cart')->assertRedirect('/login');

        $this->post('/cart/add', ['product_id' => $product->id])
            ->assertRedirect('/login');
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        User::factory()->create([
            'email' => 'throttle@example.com',
            'password' => 'password123',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'email' => 'throttle@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        // Percobaan keenam diblokir, bahkan dengan password yang benar.
        $this->post('/login', [
            'email' => 'throttle@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_cannot_revisit_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect();

        $this->actingAs($user)
            ->get('/register')
            ->assertRedirect();
    }
}
