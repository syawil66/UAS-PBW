<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\StreamsPaymentProof;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    use StreamsPaymentProof;

    /**
     * Daftar pesanan yang masuk, terbaru lebih dahulu.
     */
    public function index(Request $request)
    {
        $statusQuery = $request->query('status');
        $status = is_string($statusQuery) && array_key_exists($statusQuery, Order::STATUSES)
            ? $statusQuery
            : '';

        $paymentStatusQuery = $request->query('payment_status');
        $paymentStatus = is_string($paymentStatusQuery)
            && array_key_exists($paymentStatusQuery, Order::PAYMENT_STATUSES)
            ? $paymentStatusQuery
            : '';

        $orders = Order::query()
            ->withCount('items')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($paymentStatus !== '', fn ($query) => $query->where('payment_status', $paymentStatus))
            ->latest()
            ->get();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
        ]);
    }

    /**
     * Detail pesanan beserta produk, jumlah, total, dan data pelanggan.
     */
    public function show(Order $order)
    {
        $order->load(['items.product', 'user', 'paymentVerifier']);

        return view('admin.orders.show', ['order' => $order]);
    }

    /**
     * Perbarui status pesanan memakai daftar status yang sudah ada.
     */
    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(Order::STATUSES))],
        ]);

        $order->update(['status' => $validated['status']]);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Status pesanan #'.$order->id.' berhasil diperbarui menjadi '
                .$order->statusLabel().'.');
    }

    /**
     * Konfirmasi pembayaran transfer bank setelah admin memeriksa mutasi
     * rekening toko. Bukti unggahan saja tidak pernah otomatis melunasi.
     */
    public function confirmPayment(Order $order)
    {
        $confirmed = DB::transaction(function () use ($order) {
            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canBeConfirmedByAdmin()) {
                return false;
            }

            $locked->forceFill([
                'payment_status' => 'paid',
                'payment_verified_at' => now(),
                'payment_verified_by' => auth()->id(),
                'payment_rejection_reason' => null,
            ])->save();

            return true;
        });

        if (! $confirmed) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('error', $this->confirmationErrorMessage($order->fresh()));
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Pembayaran pesanan #'.$order->id.' berhasil dikonfirmasi sebagai lunas.');
    }

    /**
     * Tolak bukti pembayaran beserta alasan yang akan terlihat pelanggan.
     */
    public function rejectPayment(Request $request, Order $order)
    {
        if (! $order->canBeRejectedByAdmin()) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('error', $this->rejectionErrorMessage($order));
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'reason.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $rejected = DB::transaction(function () use ($order, $validated) {
            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canBeRejectedByAdmin()) {
                return false;
            }

            $locked->forceFill([
                'payment_status' => 'failed',
                'payment_verified_at' => now(),
                'payment_verified_by' => auth()->id(),
                'payment_rejection_reason' => $validated['reason'],
            ])->save();

            return true;
        });

        if (! $rejected) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('error', $this->rejectionErrorMessage($order->fresh()));
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Bukti pembayaran pesanan #'.$order->id.' ditolak. '
                .'Alasan penolakan telah dicatat dan dapat dilihat pelanggan.');
    }

    /**
     * COD dibayar saat pesanan diterima/diambil. Admin menandai lunas secara
     * manual setelah uang benar-benar diterima.
     */
    public function markCodAsPaid(Order $order)
    {
        $paid = DB::transaction(function () use ($order) {
            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canCodBeMarkedPaid()) {
                return false;
            }

            $locked->forceFill([
                'payment_status' => 'paid',
                'payment_verified_at' => now(),
                'payment_verified_by' => auth()->id(),
                'payment_rejection_reason' => null,
            ])->save();

            return true;
        });

        if (! $paid) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('error', $this->codErrorMessage($order->fresh()));
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Pembayaran COD pesanan #'.$order->id.' berhasil ditandai lunas.');
    }

    /**
     * Tampilkan bukti transfer kepada admin yang berwenang.
     */
    public function showPaymentProof(Order $order)
    {
        return $this->paymentProofResponse($order);
    }

    private function confirmationErrorMessage(Order $order): string
    {
        if ($order->status === 'cancelled') {
            return 'Pesanan ini sudah dibatalkan sehingga pembayaran tidak dapat dikonfirmasi.';
        }

        if ($order->payment_status === 'paid') {
            return 'Pembayaran pesanan ini sudah dikonfirmasi sebelumnya.';
        }

        return 'Pembayaran belum dapat dikonfirmasi. Pastikan bukti transfer sudah diunggah '
            .'dan status pembayaran menunggu verifikasi.';
    }

    private function rejectionErrorMessage(Order $order): string
    {
        if ($order->status === 'cancelled') {
            return 'Pesanan ini sudah dibatalkan sehingga pembayaran tidak dapat ditolak.';
        }

        if ($order->payment_status === 'paid') {
            return 'Pembayaran pesanan ini sudah lunas dan tidak dapat ditolak.';
        }

        return 'Bukti pembayaran tidak dapat ditolak pada status saat ini.';
    }

    private function codErrorMessage(Order $order): string
    {
        if (! $order->isCod()) {
            return 'Tindakan ini hanya berlaku untuk pesanan dengan metode COD.';
        }

        if ($order->status === 'cancelled') {
            return 'Pesanan ini sudah dibatalkan sehingga pembayaran COD tidak dapat ditandai lunas.';
        }

        if ($order->payment_status === 'paid') {
            return 'Pembayaran COD pesanan ini sudah ditandai lunas sebelumnya.';
        }

        return 'Pembayaran COD tidak dapat ditandai lunas pada status saat ini.';
    }
}
