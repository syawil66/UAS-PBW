<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyimpan metode pembayaran yang dipilih pelanggan saat checkout.
 *
 * Nilai default "cod" dipakai agar pesanan lama (dan permintaan lama yang
 * belum mengirim payment_method) tetap valid tanpa mengubah data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method')
                ->default('cod')
                ->after('delivery_type');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }
};
