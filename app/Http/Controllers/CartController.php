<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function __construct(private readonly Cart $cart) {}

    /**
     * Menampilkan halaman keranjang belanja.
     */
    public function index()
    {
        // Buang produk yang sudah dihapus / turunkan jumlah yang melebihi stok.
        $notices = $this->cart->reconcileWithStock();

        if ($notices !== []) {
            session()->flash('error', implode(' ', array_unique($notices)));
        }

        return view('cart', [
            'cartItems' => $this->cart->items(),
            'total' => $this->cart->subtotal(),
            'checkoutToken' => $this->checkoutToken(),
        ]);
    }

    /**
     * Menambahkan produk ke keranjang.
     */
    public function add(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_QUANTITY_PER_PRODUCT],
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $quantity = (int) ($validated['quantity'] ?? 1);

        $error = $this->cart->add($product, $quantity);

        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->back()->with('success', 'Produk berhasil ditambahkan ke keranjang!');
    }

    /**
     * Update kuantitas item di keranjang.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QUANTITY_PER_PRODUCT],
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $quantity = (int) $validated['quantity'];

        $error = $this->cart->update($product, $quantity);

        if ($error !== null) {
            return redirect()->route('cart.index')->with('error', $error);
        }

        $message = $quantity <= 0
            ? 'Produk berhasil dihapus dari keranjang!'
            : 'Kuantitas berhasil diupdate!';

        return redirect()->route('cart.index')->with('success', $message);
    }

    /**
     * Menghapus item dari keranjang.
     */
    public function remove(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        $this->cart->remove((int) $validated['product_id']);

        return redirect()->route('cart.index')->with('success', 'Produk berhasil dihapus!');
    }

    /**
     * Token sekali pakai untuk mencegah checkout ganda karena submit berulang.
     */
    private function checkoutToken(): string
    {
        $token = session('checkout_token');

        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            session(['checkout_token' => $token]);
        }

        return $token;
    }
}
