<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja berbasis session.
 *
 * Session hanya menyimpan pasangan [product_id => quantity]. Nama, harga,
 * gambar, dan stok *selalu* diambil ulang dari database supaya harga yang
 * dikirim klien tidak pernah dipercaya. Ini menutup celah manipulasi harga
 * lewat session/cookie dan menjaga konsistensi data antar halaman.
 */
class Cart
{
    public const SESSION_KEY = 'cart';

    /**
     * Batas jumlah unit per produk dalam satu keranjang.
     */
    public const MAX_QUANTITY_PER_PRODUCT = 999;

    /**
     * Isi keranjang mentah: [product_id => quantity].
     *
     * @return array<int, int>
     */
    public function raw(): array
    {
        $cart = session()->get(self::SESSION_KEY, []);

        if (! is_array($cart)) {
            return [];
        }

        $normalized = [];

        foreach ($cart as $productId => $value) {
            // Format lama menyimpan array detail produk; hanya ambil quantity-nya.
            $quantity = is_array($value) ? ($value['quantity'] ?? 0) : $value;
            $productId = (int) $productId;
            $quantity = (int) $quantity;

            if ($productId > 0 && $quantity > 0) {
                $normalized[$productId] = $quantity;
            }
        }

        return $normalized;
    }

    /**
     * Jumlah unit total di keranjang (dipakai untuk badge navbar).
     */
    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function isEmpty(): bool
    {
        return $this->raw() === [];
    }

    /**
     * Produk di keranjang, dilengkapi kuantitas dan harga terbaru dari database.
     *
     * @return Collection<int, array{product: Product, quantity: int, line_total: float}>
     */
    public function items(): Collection
    {
        $raw = $this->raw();

        if ($raw === []) {
            return collect();
        }

        $products = Product::with('category')
            ->whereIn('id', array_keys($raw))
            ->get()
            ->keyBy('id');

        return collect($raw)
            ->map(function (int $quantity, int $productId) use ($products) {
                $product = $products->get($productId);

                if (! $product) {
                    return null;
                }

                return [
                    'product' => $product,
                    'quantity' => $quantity,
                    'line_total' => (float) $product->price * $quantity,
                ];
            })
            ->filter()
            ->values();
    }

    public function subtotal(): float
    {
        return (float) $this->items()->sum('line_total');
    }

    /**
     * ID produk yang sudah tidak ada lagi di database.
     *
     * @return array<int, int>
     */
    public function staleProductIds(): array
    {
        $raw = $this->raw();

        if ($raw === []) {
            return [];
        }

        $existing = Product::whereIn('id', array_keys($raw))->pluck('id')->all();

        return array_values(array_diff(array_keys($raw), $existing));
    }

    /**
     * Tambah satu unit produk. Mengembalikan pesan error bila tidak bisa.
     */
    public function add(Product $product, int $quantity = 1): ?string
    {
        if ($quantity < 1) {
            return 'Jumlah produk minimal 1.';
        }

        if (! $product->isAvailable()) {
            return 'Maaf, produk "'.$product->name.'" sedang habis.';
        }

        $raw = $this->raw();
        $current = $raw[$product->id] ?? 0;
        $target = $current + $quantity;

        if ($target > $product->stock) {
            return 'Stok "'.$product->name.'" hanya tersisa '.$product->stock.' buah.';
        }

        $raw[$product->id] = min($target, self::MAX_QUANTITY_PER_PRODUCT);
        $this->put($raw);

        return null;
    }

    /**
     * Ubah kuantitas produk. Kuantitas <= 0 menghapus item dari keranjang.
     */
    public function update(Product $product, int $quantity): ?string
    {
        $raw = $this->raw();

        if ($quantity <= 0) {
            unset($raw[$product->id]);
            $this->put($raw);

            return null;
        }

        if ($quantity > $product->stock) {
            return 'Stok "'.$product->name.'" hanya tersisa '.$product->stock.' buah.';
        }

        $raw[$product->id] = min($quantity, self::MAX_QUANTITY_PER_PRODUCT);
        $this->put($raw);

        return null;
    }

    public function remove(int $productId): void
    {
        $raw = $this->raw();
        unset($raw[$productId]);
        $this->put($raw);
    }

    /**
     * Sinkronkan keranjang dengan stok terbaru.
     *
     * Item yang produknya sudah dihapus dibuang, kuantitas yang melebihi
     * stok diturunkan, dan item tanpa stok dihapus. Pesan yang dikembalikan
     * menjelaskan apa yang berubah agar pengguna tidak kaget.
     *
     * @return array<int, string>
     */
    public function reconcileWithStock(): array
    {
        $raw = $this->raw();

        if ($raw === []) {
            return [];
        }

        $products = Product::whereIn('id', array_keys($raw))->get()->keyBy('id');
        $notices = [];
        $changed = false;

        foreach ($raw as $productId => $quantity) {
            $product = $products->get($productId);

            if (! $product) {
                unset($raw[$productId]);
                $changed = true;
                $notices[] = 'Salah satu produk di keranjang Anda sudah tidak tersedia dan telah dihapus.';

                continue;
            }

            if ($product->stock <= 0) {
                unset($raw[$productId]);
                $changed = true;
                $notices[] = 'Produk "'.$product->name.'" sedang habis dan telah dihapus dari keranjang.';

                continue;
            }

            if ($quantity > $product->stock) {
                $raw[$productId] = $product->stock;
                $changed = true;
                $notices[] = 'Jumlah "'.$product->name.'" disesuaikan menjadi '.$product->stock.' sesuai stok tersedia.';
            }
        }

        if ($changed) {
            $this->put($raw);
        }

        return $notices;
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * @param  array<int, int>  $raw
     */
    protected function put(array $raw): void
    {
        if ($raw === []) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        session()->put(self::SESSION_KEY, $raw);
    }
}
