<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghubungkan pesanan dengan akun pelanggan yang membuatnya.
 *
 * Sebelumnya tabel orders tidak menyimpan pemilik pesanan sehingga halaman
 * "checkout sukses" tidak bisa menampilkan ringkasan yang aman (tidak ada
 * cara memastikan pesanan milik pengguna yang sedang login).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
