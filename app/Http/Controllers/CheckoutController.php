<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(private readonly Cart $cart) {}

    /**
     * Proses dan simpan pesanan.
     */
    public function store(Request $request)
    {
        // 1. Validasi data form. Hanya kolom ini yang boleh masuk ke pesanan.
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'delivery_type' => ['required', 'string', 'in:deliver,pickup'],
            'customer_address' => ['nullable', 'required_if:delivery_type,deliver', 'string', 'max:500'],
            // Default "cod" menjaga kompatibilitas permintaan lama; form selalu
            // mengirim salah satu nilai yang diizinkan.
            'payment_method' => ['nullable', 'string', 'in:cod,bank_transfer'],
            'checkout_token' => ['required', 'string'],
        ]);

        // 2. Keranjang harus berisi minimal satu produk.
        $rawCart = $this->cart->raw();

        if ($rawCart === []) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang Anda kosong. Silakan tambahkan produk terlebih dahulu.');
        }

        // 3. Cegah submit ganda (double click / refresh setelah checkout).
        $this->guardAgainstDuplicateSubmission($request, $validated['checkout_token']);

        // 4. Buat pesanan di dalam satu transaksi database.
        try {
            $order = DB::transaction(function () use ($validated, $rawCart) {
                // Kunci baris produk agar stok tidak berubah di tengah transaksi.
                $products = Product::whereIn('id', array_keys($rawCart))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $orderItems = [];
                $totalPrice = 0.0;

                foreach ($rawCart as $productId => $quantity) {
                    $quantity = (int) $quantity;

                    if ($quantity < 1) {
                        throw ValidationException::withMessages([
                            'cart' => 'Jumlah produk tidak valid. Silakan perbarui keranjang Anda.',
                        ]);
                    }

                    /** @var Product|null $product */
                    $product = $products->get($productId);

                    if (! $product) {
                        throw ValidationException::withMessages([
                            'cart' => 'Salah satu produk di keranjang Anda sudah tidak tersedia. Silakan perbarui keranjang.',
                        ]);
                    }

                    // Harga dan ketersediaan selalu berasal dari database,
                    // bukan dari session yang bisa dimanipulasi klien.
                    if ($product->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'cart' => $product->stock <= 0
                                ? 'Produk "'.$product->name.'" sudah habis. Silakan hapus dari keranjang.'
                                : 'Stok "'.$product->name.'" tidak mencukupi. Tersisa '.$product->stock.' buah.',
                        ]);
                    }

                    $unitPrice = (float) $product->price;
                    $totalPrice += $unitPrice * $quantity;

                    $orderItems[] = [
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'price' => $unitPrice,
                    ];
                }

                $order = Order::create([
                    'user_id' => auth()->id(),
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'customer_address' => $validated['customer_address'] ?? null,
                    'delivery_type' => $validated['delivery_type'],
                    'payment_method' => $validated['payment_method'] ?? 'cod',
                    'total_price' => $totalPrice,
                    'status' => 'pending',
                    // payment_status tidak diisi dari input pelanggan. Default
                    // model/database selalu "unpaid"; hanya admin yang boleh
                    // mengubahnya setelah verifikasi.
                ]);

                foreach ($orderItems as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        // Snapshot harga saat pembelian; perubahan harga produk
                        // di masa depan tidak mengubah riwayat pesanan ini.
                        'price' => $item['price'],
                    ]);

                    // Kurangi stok secara atomik dan tolak bila stok tidak cukup.
                    $affected = Product::whereKey($item['product_id'])
                        ->where('stock', '>=', $item['quantity'])
                        ->decrement('stock', $item['quantity']);

                    if ($affected === 0) {
                        throw ValidationException::withMessages([
                            'cart' => 'Stok produk berubah saat checkout. Silakan periksa keranjang Anda.',
                        ]);
                    }
                }

                // Pastikan total pesanan sama dengan jumlah seluruh item.
                $itemsTotal = (float) $order->items()->sum(DB::raw('price * quantity'));

                if (abs($itemsTotal - (float) $order->total_price) > 0.01) {
                    throw new \RuntimeException('Total pesanan tidak konsisten dengan item pesanan.');
                }

                return $order;
            });
        } catch (ValidationException $e) {
            // Kesalahan yang bisa diperbaiki pengguna (stok habis, produk hilang).
            // Arahkan selalu ke halaman keranjang agar pesan error terlihat.
            return redirect()->route('cart.index')
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Throwable $e) {
            // Jangan bocorkan detail internal ke pelanggan, tetapi tetap catat.
            Log::error('Checkout gagal', [
                'user_id' => auth()->id(),
                'exception' => $e,
            ]);

            return redirect()->route('cart.index')
                ->with('error', 'Terjadi kesalahan saat memproses pesanan Anda. Silakan coba lagi.');
        }

        // 5. Bersihkan keranjang dan token hanya setelah transaksi berhasil.
        $this->cart->clear();
        $request->session()->forget('checkout_token');
        $request->session()->put('last_order_id', $order->id);

        return redirect()->route('checkout.success');
    }

    /**
     * Tampilkan halaman sukses beserta ringkasan pesanan milik pengguna.
     */
    public function success(Request $request)
    {
        $orderId = $request->session()->get('last_order_id');

        $order = $orderId
            ? Order::with('items.product')
                ->whereKey($orderId)
                ->where('user_id', $request->user()->id)
                ->first()
            : null;

        return view('checkout-success', ['order' => $order]);
    }

    /**
     * Tolak submit ulang dengan token yang sudah dipakai.
     */
    private function guardAgainstDuplicateSubmission(Request $request, string $token): void
    {
        $expected = $request->session()->get('checkout_token');

        if (! is_string($expected) || $expected === '' || ! hash_equals($expected, $token)) {
            throw ValidationException::withMessages([
                'cart' => 'Sesi checkout Anda sudah tidak berlaku. Silakan periksa keranjang dan coba lagi.',
            ]);
        }
    }
}
