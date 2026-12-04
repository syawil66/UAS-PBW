<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan data verifikasi pembayaran manual ke pesanan.
 *
 * Status pembayaran sengaja dipisahkan dari status pesanan agar admin dapat
 * memproses pesanan tanpa mengubah status pembayaran, dan sebaliknya.
 * Kolom baru bersifat additive: pesanan lama otomatis menjadi "unpaid" dan
 * tidak ada data historis yang diubah atau dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status')
                ->default('unpaid')
                ->after('payment_method')
                ->index();

            // Path file disimpan relatif terhadap disk privat (storage/app/private).
            $table->string('payment_proof_path')->nullable()->after('payment_status');
            $table->timestamp('payment_proof_uploaded_at')->nullable()->after('payment_proof_path');

            $table->timestamp('payment_verified_at')->nullable()->after('payment_proof_uploaded_at');
            $table->foreignId('payment_verified_by')
                ->nullable()
                ->after('payment_verified_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->text('payment_rejection_reason')->nullable()->after('payment_verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_status']);
            $table->dropConstrainedForeignId('payment_verified_by');
            $table->dropColumn([
                'payment_status',
                'payment_proof_path',
                'payment_proof_uploaded_at',
                'payment_verified_at',
                'payment_rejection_reason',
            ]);
        });
    }
};
