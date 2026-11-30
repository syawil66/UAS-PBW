<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mengamankan integritas riwayat transaksi.
 *
 * Sebelumnya:
 *  - products.category_id memakai ON DELETE CASCADE  -> menghapus kategori
 *    ikut menghapus seluruh produknya, lalu...
 *  - order_items.product_id memakai ON DELETE CASCADE -> ...menghapus baris
 *    pesanan sehingga total pesanan historis menjadi tidak cocok.
 *
 * Setelah migrasi ini kedua relasi memakai RESTRICT:
 *  - Kategori yang masih memiliki produk tidak dapat dihapus.
 *  - Produk yang sudah pernah dipesan tidak dapat dihapus, sehingga
 *    order_items selalu utuh sebagai bukti transaksi.
 *
 * Tipe kolom tidak diubah (tetap NOT NULL) agar tidak ada data lama yang
 * kehilangan relasi. Data yang sudah ada tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->cascadeOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->cascadeOnDelete();
        });
    }
};
