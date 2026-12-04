<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_boots_and_home_page_returns_successful_response(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_health_check_endpoint_is_available(): void
    {
        $this->get('/up')->assertOk();
    }

    /**
     * Semua nama route yang dipakai di Blade harus benar-benar terdaftar.
     */
    public function test_all_named_routes_referenced_in_views_exist(): void
    {
        $names = ['home', 'about', 'contact', 'shop.index', 'shop.category', 'product.show',
            'login', 'register', 'logout', 'cart.index', 'cart.add', 'cart.update',
            'cart.remove', 'checkout.store', 'checkout.success',
            'orders.index', 'orders.show', 'orders.payment-proof.upload', 'orders.payment-proof.show',
            'admin.dashboard', 'admin.orders.index', 'admin.orders.show', 'admin.orders.update',
            'admin.orders.payment-proof', 'admin.orders.payment.confirm', 'admin.orders.payment.reject',
            'admin.orders.payment.cod-paid',
            'admin.products.index', 'admin.categories.index'];

        foreach ($names as $name) {
            $this->assertTrue(Route::has($name), 'Route "'.$name.'" tidak terdaftar.');
        }
    }

    /**
     * Setiap view yang dipanggil controller harus ada di disk. Ini mencegah
     * "View [home] not found" pada filesystem Linux yang case-sensitive.
     */
    public function test_every_view_referenced_by_controllers_exists(): void
    {
        $views = [
            'home', 'about', 'contact', 'cart', 'checkout-success',
            'shop.index', 'shop.category', 'shop.show',
            'orders.index', 'orders.show',
            'partials.payment-instructions',
            'auth.login', 'auth.register',
            'admin.dashboard', 'admin.orders.index', 'admin.orders.show',
            'admin.products.index', 'admin.products.create', 'admin.products.edit',
            'admin.categories.index', 'admin.categories.create', 'admin.categories.edit',
            'layouts.app', 'layouts.app2', 'layouts.admin',
        ];

        foreach ($views as $view) {
            $this->assertTrue(
                view()->exists($view),
                'View "'.$view.'" tidak ditemukan (periksa kapitalisasi nama file).'
            );
        }
    }

    public function test_no_uppercase_blade_filenames_remain(): void
    {
        $files = glob(resource_path('views/*.blade.php')) ?: [];

        foreach ($files as $file) {
            $basename = basename($file);

            $this->assertSame(
                strtolower($basename),
                $basename,
                'Nama file Blade harus lowercase agar aman di Linux: '.$basename
            );
        }
    }
}
