<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\StreamsPaymentProof;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    use StreamsPaymentProof;

    /**
     * Riwayat pesanan milik pengguna yang sedang login.
     */
    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->latest()
            ->get();

        return view('orders.index', ['orders' => $orders]);
    }

    /**
     * Detail satu pesanan. Pesanan milik pengguna lain diperlakukan sebagai
     * tidak ditemukan agar keberadaannya tidak bocor.
     */
    public function show(Request $request, Order $order)
    {
        $this->ensureOrderBelongsToUser($request, $order);

        $order->load(['items.product', 'paymentVerifier']);

        return view('orders.show', ['order' => $order]);
    }

    /**
     * Simpan bukti transfer pada disk privat dan ubah status pembayaran
     * menjadi "pending_verification". Status "paid" hanya dapat diubah admin.
     */
    public function uploadPaymentProof(Request $request, Order $order)
    {
        $this->ensureOrderBelongsToUser($request, $order);

        if (! $order->canUploadPaymentProof()) {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', $this->paymentProofUnavailableMessage($order));
        }

        $extensions = config('payment.proof.extensions', ['jpg', 'jpeg', 'png']);
        $mimetypes = config('payment.proof.mimetypes', ['image/jpeg', 'image/png']);
        $maxKb = (int) config('payment.proof.max_kb', 2048);

        $request->validate([
            'proof' => [
                'required',
                'file',
                'image',
                'max:'.$maxKb,
                'mimes:'.implode(',', $extensions),
                'mimetypes:'.implode(',', $mimetypes),
                'extensions:'.implode(',', $extensions),
            ],
        ], [
            'proof.required' => 'Pilih file bukti transfer terlebih dahulu.',
            'proof.file' => 'Bukti transfer tidak valid.',
            'proof.image' => 'Bukti transfer harus berupa file gambar yang valid.',
            'proof.max' => 'Ukuran bukti transfer maksimal '.$maxKb.' KB.',
            'proof.mimes' => 'Bukti transfer harus berupa gambar JPG, JPEG, atau PNG.',
            'proof.mimetypes' => 'Tipe file bukti transfer tidak valid.',
            'proof.extensions' => 'Ekstensi file harus JPG, JPEG, atau PNG.',
        ]);

        $disk = config('payment.proof.disk', 'local');
        $newPath = $request->file('proof')->store('payment-proofs', $disk);
        $oldPath = $order->payment_proof_path;

        // Kunci baris pesanan agar dua unggahan bersamaan tidak saling menimpa
        // atau menghasilkan status yang tidak konsisten.
        $updated = DB::transaction(function () use ($order, $newPath) {
            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canUploadPaymentProof()) {
                return false;
            }

            $locked->forceFill([
                'payment_status' => 'pending_verification',
                'payment_proof_path' => $newPath,
                'payment_proof_uploaded_at' => now(),
                'payment_verified_at' => null,
                'payment_verified_by' => null,
                'payment_rejection_reason' => null,
            ])->save();

            return true;
        });

        if (! $updated) {
            // Jangan tinggalkan file yatim jika status berubah di tengah proses.
            Storage::disk($disk)->delete($newPath);

            return redirect()
                ->route('orders.show', $order)
                ->with('error', 'Bukti pembayaran tidak dapat diunggah pada status pesanan saat ini.');
        }

        if (is_string($oldPath) && str_starts_with($oldPath, 'payment-proofs/') && $oldPath !== $newPath) {
            Storage::disk($disk)->delete($oldPath);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Bukti transfer berhasil diunggah. Pembayaran menunggu verifikasi admin.');
    }

    /**
     * Tampilkan bukti transfer hanya kepada pemilik pesanan.
     */
    public function showPaymentProof(Request $request, Order $order)
    {
        $this->ensureOrderBelongsToUser($request, $order);

        return $this->paymentProofResponse($order);
    }

    private function ensureOrderBelongsToUser(Request $request, Order $order): void
    {
        if ((int) $order->user_id !== (int) $request->user()->id) {
            abort(404);
        }
    }

    private function paymentProofUnavailableMessage(Order $order): string
    {
        if ($order->status === 'cancelled') {
            return 'Pesanan ini sudah dibatalkan sehingga bukti pembayaran tidak dapat diunggah.';
        }

        if (! $order->isBankTransfer()) {
            return 'Bukti transfer hanya diperlukan untuk pesanan dengan metode transfer bank.';
        }

        return match ($order->payment_status) {
            'pending_verification' => 'Bukti transfer sudah diunggah dan sedang menunggu verifikasi admin.',
            'paid' => 'Pembayaran pesanan ini sudah lunas.',
            'refunded' => 'Pembayaran pesanan ini sudah dikembalikan.',
            default => 'Bukti pembayaran tidak dapat diunggah pada status saat ini.',
        };
    }
}
