@extends('layouts.admin')

@section('content')

    @php
        $orderBadge = $order->statusBadge();
        $paymentBadge = $order->paymentStatusBadge();
        $bank = config('payment.bank');
    @endphp

    <div class="header-actions">
        <h1>Pesanan #{{ $order->id }}</h1>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 25px;">

        <div class="form-wrapper">
            <h2 style="font-size: 18px; margin-bottom: 15px;">Pelanggan</h2>
            <p style="line-height: 1.8;">
                <strong>Nama:</strong> {{ $order->customer_name }}<br>
                <strong>Telepon:</strong> {{ $order->customer_phone }}<br>
                <strong>Alamat:</strong> {{ $order->customer_address ?? '-' }}<br>
                <strong>Pengiriman:</strong> {{ $order->delivery_type === 'deliver' ? 'Diantar ke alamat' : 'Ambil di toko' }}<br>
                <strong>Akun:</strong> {{ $order->user->name ?? 'Tidak tersedia' }}
            </p>
        </div>

        <div class="form-wrapper">
            <h2 style="font-size: 18px; margin-bottom: 15px;">Pembayaran</h2>
            <p style="line-height: 1.8;">
                <strong>Metode:</strong> {{ $order->paymentMethodLabel() }}<br>
                <strong>Total Tagihan:</strong> Rp{{ number_format((float) $order->total_price, 0, ',', '.') }}<br>
                <strong>Tanggal:</strong> {{ $order->created_at->format('d M Y H:i') }}<br>
                <strong>No. Transaksi:</strong> {{ $order->transactionNumber() }}
            </p>

            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px;">
                <span style="display: inline-block; padding: 5px 14px; border-radius: 20px; font-size: 12px; font-weight: bold;
                    background: {{ $paymentBadge['background'] }}; color: {{ $paymentBadge['color'] }};">
                    Pembayaran: {{ $order->paymentStatusLabel() }}
                </span>
                <span style="display: inline-block; padding: 5px 14px; border-radius: 20px; font-size: 12px; font-weight: bold;
                    background: {{ $orderBadge['background'] }}; color: {{ $orderBadge['color'] }};">
                    Pesanan: {{ $order->statusLabel() }}
                </span>
            </div>

            @if ($order->payment_proof_uploaded_at)
                <p style="margin-top: 12px; color: #6c757d; font-size: 14px;">
                    Bukti transfer diunggah: {{ $order->payment_proof_uploaded_at->format('d M Y H:i') }}
                </p>
            @endif

            @if ($order->payment_verified_at)
                <p style="margin-top: 6px; color: #6c757d; font-size: 14px;">
                    Diperiksa: {{ $order->payment_verified_at->format('d M Y H:i') }}
                    @if ($order->paymentVerifier)
                        oleh {{ $order->paymentVerifier->name }}
                    @endif
                </p>
            @endif
        </div>

    </div>

    <div class="form-wrapper" style="margin-bottom: 25px;">
        <h2 style="font-size: 18px; margin-bottom: 15px;">Verifikasi Pembayaran</h2>

        @if ($order->isBankTransfer())
            @if ($order->hasPaymentProof())
                <p style="margin-bottom: 15px;">
                    <a href="{{ route('admin.orders.payment-proof', $order) }}" target="_blank" rel="noopener" class="btn btn-secondary">
                        Lihat Bukti Transfer
                    </a>
                </p>
            @else
                <p style="margin-bottom: 15px; color: #6c757d;">
                    Pelanggan belum mengunggah bukti transfer.
                </p>
            @endif

            @if ($order->status === 'cancelled')
                <div style="background: #ffe6e6; color: #8a1f1f; padding: 14px; border-radius: 6px; border: 1px solid #f0b8b8;">
                    <strong>Pesanan ini dibatalkan.</strong>
                    Pembayaran tidak dapat dikonfirmasi atau ditolak melalui verifikasi normal.
                    @if ($order->payment_status === 'paid')
                        Pembayaran sebelumnya tercatat lunas; proses pengembalian dana ditangani di luar alur ini.
                    @endif
                </div>
            @elseif ($order->payment_status === 'pending_verification')
                <div style="background: #e8f6f8; border: 1px solid #b6e2e8; color: #0f5b66; padding: 14px; border-radius: 6px; margin-bottom: 18px;">
                    <strong>Menunggu verifikasi.</strong>
                    Periksa bukti transfer dan cocokkan dengan mutasi rekening
                    <strong>{{ $bank['name'] }}</strong> a.n. <strong>{{ $bank['account_holder'] }}</strong>
                    ({{ $bank['account_number'] }}) sebelum mengonfirmasi.
                </div>

                @if ($order->canBeConfirmedByAdmin())
                    <div style="display: flex; gap: 25px; flex-wrap: wrap; align-items: flex-start;">
                        <form action="{{ route('admin.orders.payment.confirm', $order) }}" method="POST"
                            onsubmit="return confirm('Konfirmasi pembayaran ini sebagai lunas? Pastikan mutasi rekening toko sudah diperiksa.');">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn" style="background: #28a745;">
                                Konfirmasi Pembayaran (Lunas)
                            </button>
                        </form>

                        <form action="{{ route('admin.orders.payment.reject', $order) }}" method="POST"
                            style="flex: 1; min-width: 260px;"
                            onsubmit="return confirm('Tolak bukti pembayaran ini? Alasan akan terlihat oleh pelanggan.');">
                            @csrf
                            @method('PATCH')

                            <div class="form-group" style="margin-bottom: 12px;">
                                <label for="reason">Alasan penolakan (wajib diisi)</label>
                                <textarea id="reason" name="reason" required minlength="5" maxlength="1000"
                                    style="min-height: 80px;"
                                    placeholder="Contoh: Nominal transfer tidak sesuai atau bukti tidak terbaca.">{{ old('reason') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-delete">
                                Tolak Bukti Pembayaran
                            </button>
                        </form>
                    </div>
                @else
                    <p style="color: #8a1f1f;">
                        Pembayaran belum dapat dikonfirmasi. Pastikan bukti transfer tersedia.
                    </p>
                @endif
            @elseif ($order->payment_status === 'paid')
                <p style="color: #155724;">
                    Pembayaran sudah dikonfirmasi lunas. Tidak ada tindakan verifikasi lagi yang diperlukan.
                </p>
            @elseif ($order->payment_status === 'failed')
                <div style="background: #ffe6e6; color: #8a1f1f; padding: 14px; border-radius: 6px; border: 1px solid #f0b8b8;">
                    <strong>Bukti pembayaran ditolak.</strong>
                    @if ($order->payment_rejection_reason)
                        <br>Alasan: {{ $order->payment_rejection_reason }}
                    @endif
                    <br>Pelanggan dapat mengunggah ulang bukti transfer yang benar.
                </div>
            @elseif ($order->payment_status === 'refunded')
                <p style="color: #6c757d;">
                    Pembayaran pesanan ini sudah dikembalikan (refunded).
                </p>
            @else
                <p style="color: #6c757d;">
                    Menunggu pelanggan melakukan transfer dan mengunggah bukti pembayaran.
                </p>
            @endif
        @else
            @if ($order->status === 'cancelled')
                <p style="color: #8a1f1f;">
                    Pesanan sudah dibatalkan sehingga pembayaran COD tidak dapat ditandai lunas.
                    @if ($order->payment_status === 'paid')
                        Pembayaran COD sebelumnya tercatat lunas; proses pengembalian dana ditangani di luar alur ini.
                    @endif
                </p>
            @elseif ($order->payment_status === 'paid')
                <p style="color: #155724;">
                    Pembayaran COD sudah ditandai lunas. Tidak ada tindakan pembayaran lagi yang diperlukan.
                </p>
            @elseif ($order->canCodBeMarkedPaid())
                <p style="margin-bottom: 15px; color: #6c757d;">
                    Tandai lunas hanya setelah uang COD benar-benar diterima.
                </p>

                <form action="{{ route('admin.orders.payment.cod-paid', $order) }}" method="POST"
                    onsubmit="return confirm('Tandai pembayaran COD pesanan ini sebagai lunas?');">
                    @csrf
                    @method('PATCH')

                    <button type="submit" class="btn" style="background: #28a745;">
                        Tandai Lunas (COD)
                    </button>
                </form>
            @else
                <p style="color: #6c757d;">
                    Status pembayaran COD saat ini: {{ $order->paymentStatusLabel() }}.
                </p>
            @endif
        @endif
    </div>

    <div class="form-wrapper" style="margin-bottom: 25px;">
        <h2 style="font-size: 18px; margin-bottom: 15px;">Update Status Pesanan</h2>

        <form action="{{ route('admin.orders.update', $order) }}" method="POST" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            @csrf
            @method('PATCH')

            <select name="status" style="padding: 12px; border: 1px solid #ccc; border-radius: 5px; min-width: 220px;">
                @foreach (\App\Models\Order::STATUSES as $value => $label)
                    <option value="{{ $value }}" {{ $order->status === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn">Simpan Status</button>

            <span style="color: #6c757d;">
                Status saat ini:
                <strong>{{ $order->statusLabel() }}</strong>
            </span>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>Produk</th>
                <th>Harga Satuan</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product->name ?? 'Produk telah dihapus' }}</td>
                    <td>Rp{{ number_format((float) $item->price, 0, ',', '.') }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>Rp{{ number_format($item->lineTotal(), 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="3" style="text-align: right; font-weight: bold;">Total</td>
                <td style="font-weight: bold;">Rp{{ number_format((float) $order->total_price, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

@endsection
