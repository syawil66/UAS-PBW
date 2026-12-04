<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Order;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan bukti transfer dari disk privat hanya setelah pemanggil
 * memverifikasi bahwa pengguna berhak melihat pesanan tersebut.
 */
trait StreamsPaymentProof
{
    protected function paymentProofResponse(Order $order): StreamedResponse
    {
        $disk = config('payment.proof.disk', 'local');
        $path = $order->payment_proof_path;

        // Path harus berada di folder bukti transfer. Ini mencegah penyajian
        // file privat lain seandainya data path di database dimanipulasi.
        if (! $order->hasPaymentProof()
            || ! str_starts_with((string) $path, 'payment-proofs/')
            || ! Storage::disk($disk)->exists($path)) {
            abort(404);
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';

        return Storage::disk($disk)->response(
            $path,
            'bukti-transfer-'.$order->id.'.'.$extension,
            [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
