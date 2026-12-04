@extends('layouts.app')

@section('content')

@php
    $orderBadge = $order->statusBadge();
    $paymentBadge = $order->paymentStatusBadge();
@endphp

<style>
    .receipt-page {
        max-width: 920px;
        padding-top: 40px;
        padding-bottom: 60px;
    }

    .receipt-card {
        background: #2a2a2a;
        border: 1px solid #444;
        border-radius: 15px;
        padding: 30px;
    }

    .receipt-header {
        display: flex;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
        border-bottom: 1px solid #444;
        padding-bottom: 20px;
        margin-bottom: 22px;
    }

    .receipt-header h1 {
        font-family: serif;
        font-weight: normal;
        font-size: 34px;
        margin-bottom: 4px;
    }

    .receipt-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 24px;
    }

    .receipt-info-grid h2 {
        font-family: serif;
        font-weight: normal;
        font-size: 19px;
        margin-bottom: 10px;
    }

    .receipt-info-grid p {
        color: #B9B2A6;
        font-size: 14px;
        line-height: 1.8;
    }

    .receipt-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .receipt-table th,
    .receipt-table td {
        padding: 11px 8px;
        border-bottom: 1px solid #3a3a3a;
        text-align: left;
        vertical-align: top;
    }

    .receipt-table th {
        color: #A0A0A0;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .receipt-table .money {
        text-align: right;
        white-space: nowrap;
    }

    .receipt-table tfoot td {
        border-bottom: none;
        padding-top: 16px;
        font-size: 18px;
        font-weight: bold;
    }

    .receipt-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 15px;
        margin-top: 22px;
        padding-top: 20px;
        border-top: 1px solid #444;
    }

    .receipt-summary span.label {
        display: block;
        color: #A0A0A0;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .receipt-note {
        margin-top: 20px;
        padding: 15px 18px;
        border-radius: 10px;
        border: 1px solid #555;
        background: #222;
        color: #C9C2B6;
        font-size: 14px;
        line-height: 1.7;
    }

    .receipt-note.success {
        border-color: #3a7a4a;
        background: #1f3a26;
        color: #c6f3d0;
    }

    .receipt-note.error {
        border-color: #7a3a3a;
        background: #3a1f1f;
        color: #f3c6c6;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: bold;
    }

    .payment-proof-link {
        display: inline-block;
        margin-top: 8px;
        color: #C0A98E;
        text-decoration: underline;
        font-weight: bold;
    }

    .payment-proof-link:hover {
        color: #E6E0D4;
    }

    .upload-box {
        background: #2a2a2a;
        border: 1px solid #444;
        border-radius: 15px;
        padding: 24px;
        margin-top: 20px;
    }

    .upload-box h2 {
        font-family: serif;
        font-weight: normal;
        font-size: 21px;
        margin-bottom: 10px;
    }

    .upload-box p,
    .upload-box small {
        color: #A0A0A0;
        font-size: 14px;
        line-height: 1.7;
    }

    .upload-box input[type="file"] {
        display: block;
        width: 100%;
        max-width: 420px;
        margin: 15px 0;
        padding: 11px;
        border: 1px solid #555;
        border-radius: 8px;
        background: #1f1f1f;
        color: #E6E0D4;
    }

    .receipt-action {
        display: inline-block;
        background: #fff;
        color: #1A1A1A;
        padding: 11px 24px;
        border-radius: 30px;
        font-weight: bold;
        border: none;
        cursor: pointer;
        font-size: 14px;
    }

    @media (max-width: 600px) {
        .receipt-card {
            padding: 20px;
        }

        .receipt-header h1 {
            font-size: 28px;
        }
    }

    @media print {
        @page {
            margin: 12mm;
        }

        html,
        body {
            background: #fff !important;
            color: #000 !important;
        }

        body {
            background-image: none !important;
        }

        header.no-print,
        footer.no-print,
        .no-print {
            display: none !important;
        }

        .receipt-page {
            max-width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .receipt-card {
            background: #fff !important;
            border: 1px solid #999 !important;
            box-shadow: none !important;
        }

        .receipt-card,
        .receipt-card * {
            color: #000 !important;
        }

        .receipt-card .receipt-table th,
        .receipt-card .receipt-table td,
        .receipt-card .receipt-header,
        .receipt-card .receipt-summary {
            border-color: #bbb !important;
        }

        .receipt-card .status-badge {
            background: #fff !important;
            color: #000 !important;
            border: 1px solid #333 !important;
        }

        .receipt-card .payment-instructions {
            background: #fff !important;
            border-color: #bbb !important;
        }

        .receipt-card .payment-instructions * {
            color: #000 !important;
        }

        .receipt-card .receipt-note {
            background: #fff !important;
            border-color: #bbb !important;
        }

        .receipt-card a {
            text-decoration: none !important;
        }
    }
</style>

<div class="container receipt-page">

    <div class="no-print" style="display: flex; justify-content: space-between; gap: 15px; flex-wrap: wrap; align-items: center; margin-bottom: 20px;">
        <a href="{{ route('orders.index') }}" style="color: #C0A98E;">&larr; Kembali ke Pesanan Saya</a>

        <button type="button" class="receipt-action" onclick="window.print()">
            Cetak Bukti Transaksi
        </button>
    </div>

    <div class="receipt-card">
        <div class="receipt-header">
            <div>
                <h1>Bake&Bite</h1>
                <p style="color: #A0A0A0; font-size: 14px;">Bukti Transaksi</p>
            </div>

            <div style="text-align: right;">
                <p style="color: #A0A0A0; font-size: 13px;">No. Transaksi</p>
                <p style="font-weight: bold; margin-bottom: 6px;">{{ $order->transactionNumber() }}</p>
                <p style="color: #A0A0A0; font-size: 13px;">No. Pesanan: <strong style="color: #E6E0D4;">#{{ $order->id }}</strong></p>
                <p style="color: #A0A0A0; font-size: 13px;">{{ $order->created_at->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="receipt-info-grid">
            <div>
                <h2>Pelanggan</h2>
                <p>
                    Nama: {{ $order->customer_name }}<br>
                    Telepon: {{ $order->customer_phone }}
                </p>
            </div>

            <div>
                <h2>Pengiriman</h2>
                <p>
                    Metode: {{ $order->delivery_type === 'deliver' ? 'Diantar ke alamat' : 'Ambil di toko' }}
                    @if ($order->customer_address)
                        <br>Alamat: {{ $order->customer_address }}
                    @endif
                </p>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="receipt-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th class="money">Harga</th>
                        <th class="money">Jumlah</th>
                        <th class="money">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->product->name ?? 'Produk telah dihapus' }}</td>
                            <td class="money">Rp{{ number_format((float) $item->price, 0, ',', '.') }}</td>
                            <td class="money">{{ $item->quantity }}</td>
                            <td class="money">Rp{{ number_format($item->lineTotal(), 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align: right;">Total Transaksi</td>
                        <td class="money">Rp{{ number_format((float) $order->total_price, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="receipt-summary">
            <div>
                <span class="label">Metode Pembayaran</span>
                <strong>{{ $order->paymentMethodLabel() }}</strong>
            </div>

            <div>
                <span class="label">Status Pembayaran</span>
                <span class="status-badge" style="background: {{ $paymentBadge['background'] }}; color: {{ $paymentBadge['color'] }};">
                    {{ $order->paymentStatusLabel() }}
                </span>
            </div>

            <div>
                <span class="label">Status Pesanan</span>
                <span class="status-badge" style="background: {{ $orderBadge['background'] }}; color: {{ $orderBadge['color'] }};">
                    {{ $order->statusLabel() }}
                </span>
            </div>
        </div>

        @if ($order->isBankTransfer())
            @if ($order->status === 'cancelled')
                <div class="receipt-note">
                    <strong>Pesanan ini dibatalkan.</strong>
                    @if ($order->payment_status === 'paid')
                        Pembayaran sebelumnya tercatat lunas. Hubungi toko untuk proses pengembalian dana.
                    @elseif ($order->payment_status === 'pending_verification')
                        Bukti transfer tidak lagi diproses karena pesanan dibatalkan.
                    @else
                        Tidak ada pembayaran yang perlu dilakukan.
                    @endif
                </div>
            @elseif ($order->payment_status === 'pending_verification')
                <div class="receipt-note">
                    <strong>Bukti transfer sedang menunggu verifikasi admin.</strong>
                    @if ($order->payment_proof_uploaded_at)
                        Diunggah pada {{ $order->payment_proof_uploaded_at->format('d M Y H:i') }}.
                    @endif
                    <br>Pembayaran belum lunas sampai admin memeriksa mutasi rekening toko.
                    @if ($order->hasPaymentProof())
                        <br><a class="payment-proof-link" href="{{ route('orders.payment-proof.show', $order) }}" target="_blank" rel="noopener">Lihat bukti transfer yang diunggah</a>
                    @endif
                </div>
            @elseif ($order->payment_status === 'failed')
                <div class="receipt-note error">
                    <strong>Bukti pembayaran ditolak.</strong>
                    @if ($order->payment_rejection_reason)
                        <br>{{ $order->payment_rejection_reason }}
                    @endif
                    @if ($order->payment_verified_at)
                        <br><small>Diperiksa pada {{ $order->payment_verified_at->format('d M Y H:i') }}.</small>
                    @endif
                    <br>Silakan unggah ulang bukti transfer yang benar di bawah ini.
                    @if ($order->hasPaymentProof())
                        <br><a class="payment-proof-link" href="{{ route('orders.payment-proof.show', $order) }}" target="_blank" rel="noopener">Lihat bukti transfer sebelumnya</a>
                    @endif
                </div>

                @include('partials.payment-instructions', ['order' => $order])
            @elseif ($order->payment_status === 'paid')
                <div class="receipt-note success">
                    <strong>Pembayaran telah dikonfirmasi oleh admin.</strong>
                    @if ($order->payment_verified_at)
                        Dikonfirmasi pada {{ $order->payment_verified_at->format('d M Y H:i') }}.
                    @endif
                </div>
            @elseif ($order->payment_status === 'refunded')
                <div class="receipt-note">
                    <strong>Pembayaran telah dikembalikan (refunded).</strong>
                </div>
            @else
                @include('partials.payment-instructions', ['order' => $order])
            @endif
        @else
            <div class="receipt-note">
                @if ($order->status === 'cancelled')
                    <strong>Pesanan ini dibatalkan.</strong>
                    @if ($order->payment_status === 'paid')
                        Pembayaran COD sebelumnya tercatat lunas. Hubungi toko untuk proses pengembalian dana.
                    @else
                        Tidak ada pembayaran yang perlu dilakukan.
                    @endif
                @elseif ($order->payment_status === 'paid')
                    <strong>Pembayaran COD telah dikonfirmasi admin.</strong>
                    @if ($order->payment_verified_at)
                        Dikonfirmasi pada {{ $order->payment_verified_at->format('d M Y H:i') }}.
                    @endif
                @else
                    <strong>Pembayaran dilakukan saat pesanan diterima atau diambil (COD).</strong>
                    Status pembayaran tetap belum dibayar sampai admin menerima uang secara langsung.
                @endif
            </div>
        @endif
    </div>

    <div class="no-print">
        @if ($order->isBankTransfer())
            @if ($order->canUploadPaymentProof())
                <div class="upload-box">
                    <h2>{{ $order->payment_status === 'failed' ? 'Unggah Ulang Bukti Transfer' : 'Unggah Bukti Transfer' }}</h2>
                    <p>
                        Unggah foto atau screenshot bukti transfer. Pastikan nominal, tanggal, dan rekening tujuan terlihat jelas.
                        Bukti akan diverifikasi admin; unggahan tidak otomatis membuat pesanan lunas.
                    </p>

                    <form action="{{ route('orders.payment-proof.upload', $order) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="proof" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                        <button type="submit" class="receipt-action">Kirim Bukti Transfer</button>
                    </form>

                    <small>Format JPG, JPEG, atau PNG. Ukuran maksimal {{ config('payment.proof.max_kb', 2048) }} KB.</small>
                </div>
            @elseif ($order->status === 'cancelled')
                <div class="receipt-note">
                    Pesanan sudah dibatalkan sehingga bukti pembayaran tidak dapat diunggah.
                </div>
            @elseif ($order->payment_status === 'pending_verification')
                <div class="receipt-note">
                    Bukti transfer sudah diterima. Anda tidak perlu mengunggah ulang selama proses verifikasi.
                </div>
            @elseif ($order->payment_status === 'paid')
                <div class="receipt-note success">
                    Pembayaran sudah lunas. Tidak ada tindakan pembayaran lagi yang diperlukan.
                </div>
            @elseif ($order->payment_status === 'refunded')
                <div class="receipt-note">
                    Pembayaran sudah dikembalikan. Hubungi toko bila ada pertanyaan.
                </div>
            @endif
        @endif

        @if ($order->hasPaymentProof())
            <div class="upload-box">
                <h2>Bukti Transfer</h2>
                <p>
                    Bukti transfer tersimpan secara privat dan hanya dapat dilihat oleh pemilik pesanan serta admin.
                </p>
                <a class="payment-proof-link" href="{{ route('orders.payment-proof.show', $order) }}" target="_blank" rel="noopener">
                    Lihat bukti transfer
                </a>
            </div>
        @endif
    </div>

</div>

@endsection
