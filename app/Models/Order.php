<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Status pemrosesan pesanan. Nilai ini disimpan sebagai string pada
     * kolom "status" yang sudah ada, sehingga tidak perlu tabel baru.
     */
    public const STATUSES = [
        'pending' => 'Menunggu',
        'processing' => 'Diproses',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    /**
     * Status pembayaran terpisah dari status pemrosesan pesanan.
     */
    public const PAYMENT_STATUSES = [
        'unpaid' => 'Belum Dibayar',
        'pending_verification' => 'Menunggu Verifikasi',
        'paid' => 'Lunas',
        'failed' => 'Pembayaran Gagal',
        'refunded' => 'Dikembalikan',
    ];

    public const PAYMENT_METHODS = [
        'cod' => 'Cash on Delivery (COD)',
        'bank_transfer' => 'Transfer Bank',
    ];

    /**
     * Nilai default di level model berguna saat pesanan baru dibuat tetapi
     * belum di-refresh dari database. Database tetap memiliki default yang sama.
     */
    protected $attributes = [
        'status' => 'pending',
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
    ];

    /**
     * Kolom pembayaran sengaja tidak dimasukkan ke $fillable. Nilai status
     * pembayaran hanya boleh diubah oleh controller melalui forceFill(),
     * bukan dari input massal pelanggan.
     */
    protected $fillable = [
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_address',
        'delivery_type',
        'payment_method',
        'total_price',
        'status',
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'payment_proof_uploaded_at' => 'datetime',
        'payment_verified_at' => 'datetime',
    ];

    /**
     * Label status yang ramah dibaca. Nilai tak dikenal tetap ditampilkan
     * apa adanya agar data lama tidak rusak.
     */
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucfirst((string) $this->payment_status);
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? 'Tidak diketahui';
    }

    /**
     * Warna badge untuk ditampilkan pada Blade tanpa mengulang logika status.
     *
     * @return array{background: string, color: string}
     */
    public function statusBadge(): array
    {
        return match ($this->status) {
            'pending' => ['background' => '#ffc107', 'color' => '#1A1A1A'],
            'processing' => ['background' => '#17a2b8', 'color' => '#fff'],
            'completed' => ['background' => '#28a745', 'color' => '#fff'],
            'cancelled' => ['background' => '#dc3545', 'color' => '#fff'],
            default => ['background' => '#6c757d', 'color' => '#fff'],
        };
    }

    /**
     * @return array{background: string, color: string}
     */
    public function paymentStatusBadge(): array
    {
        return match ($this->payment_status) {
            'unpaid' => ['background' => '#ffc107', 'color' => '#1A1A1A'],
            'pending_verification' => ['background' => '#17a2b8', 'color' => '#fff'],
            'paid' => ['background' => '#28a745', 'color' => '#fff'],
            'failed' => ['background' => '#dc3545', 'color' => '#fff'],
            'refunded' => ['background' => '#6c757d', 'color' => '#fff'],
            default => ['background' => '#6c757d', 'color' => '#fff'],
        };
    }

    public function isCod(): bool
    {
        return $this->payment_method === 'cod';
    }

    public function isBankTransfer(): bool
    {
        return $this->payment_method === 'bank_transfer';
    }

    public function hasPaymentProof(): bool
    {
        return is_string($this->payment_proof_path) && $this->payment_proof_path !== '';
    }

    /**
     * Pelanggan hanya boleh mengunggah bukti untuk transfer bank yang belum
     * lunas dan pesanannya tidak dibatalkan. Status "failed" mengizinkan
     * unggah ulang setelah penolakan admin.
     */
    public function canUploadPaymentProof(): bool
    {
        return $this->isBankTransfer()
            && $this->status !== 'cancelled'
            && in_array($this->payment_status, ['unpaid', 'failed'], true);
    }

    /**
     * Admin hanya dapat mengonfirmasi transfer bank yang sedang menunggu
     * verifikasi, memiliki bukti, dan pesanannya belum dibatalkan.
     */
    public function canBeConfirmedByAdmin(): bool
    {
        return $this->isBankTransfer()
            && $this->payment_status === 'pending_verification'
            && $this->status !== 'cancelled'
            && $this->hasPaymentProof();
    }

    public function canBeRejectedByAdmin(): bool
    {
        return $this->isBankTransfer()
            && $this->payment_status === 'pending_verification'
            && $this->status !== 'cancelled'
            && $this->hasPaymentProof();
    }

    /**
     * COD tetap "unpaid" sampai admin menerima uang secara langsung.
     */
    public function canCodBeMarkedPaid(): bool
    {
        return $this->isCod()
            && $this->payment_status === 'unpaid'
            && $this->status !== 'cancelled';
    }

    /**
     * Nomor transaksi deterministik yang dapat dicetak pada bukti transaksi.
     * Berasal dari data yang sudah tersimpan (tanggal + id pesanan).
     */
    public function transactionNumber(): string
    {
        $date = $this->created_at?->format('Ymd') ?? '00000000';

        return 'BB-'.$date.'-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentVerifier()
    {
        return $this->belongsTo(User::class, 'payment_verified_by');
    }
}
