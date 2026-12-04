<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Publik
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    // Tampilkan produk yang benar-benar tersedia agar tidak menawarkan stok kosong.
    $topSellers = Product::query()
        ->where('stock', '>', 0)
        ->latest()
        ->take(3)
        ->get();

    return view('home', ['topSellers' => $topSellers]);
})->name('home');

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::get('/contact', function () {
    return view('contact');
})->name('contact');

/*
|--------------------------------------------------------------------------
| Rute Shop & Produk
|--------------------------------------------------------------------------
*/

Route::get('/shop', [ProductController::class, 'index'])->name('shop.index');
Route::get('/shop/{category:slug}', [ProductController::class, 'showCategory'])->name('shop.category');
Route::get('/product/{product}', [ProductController::class, 'show'])->name('product.show');

/*
|--------------------------------------------------------------------------
| Rute Autentikasi
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Rute pengguna yang sudah login
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');

    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('checkout.success');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/payment-proof', [OrderController::class, 'uploadPaymentProof'])
        ->name('orders.payment-proof.upload');
    Route::get('/orders/{order}/payment-proof', [OrderController::class, 'showPaymentProof'])
        ->name('orders.payment-proof.show');
});

/*
|--------------------------------------------------------------------------
| Rute Admin
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::redirect('/', '/admin/dashboard')->name('index');
    Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('orders', AdminOrderController::class)->only(['index', 'show', 'update']);
    Route::get('orders/{order}/payment-proof', [AdminOrderController::class, 'showPaymentProof'])
        ->name('orders.payment-proof');
    Route::patch('orders/{order}/payment/confirm', [AdminOrderController::class, 'confirmPayment'])
        ->name('orders.payment.confirm');
    Route::patch('orders/{order}/payment/reject', [AdminOrderController::class, 'rejectPayment'])
        ->name('orders.payment.reject');
    Route::patch('orders/{order}/payment/cod-paid', [AdminOrderController::class, 'markCodAsPaid'])
        ->name('orders.payment.cod-paid');
    Route::resource('products', AdminProductController::class);
    Route::resource('categories', AdminCategoryController::class);
});
