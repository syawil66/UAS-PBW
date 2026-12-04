@extends('layouts.app')

@section('content')
<div class="container" style="padding-top: 50px; padding-bottom: 50px; min-height: 50vh; text-align: center;">

    <h1 style="font-size: 48px; font-family: serif; color: #E6E0D4; margin-bottom: 20px;">
        Thank You!
    </h1>

    @if ($order)
        @php
            $orderBadge = $order->statusBadge();
            $paymentBadge = $order->paymentStatusBadge();
        @endphp

        <p style="font-size: 18px; color: #A0A0A0; margin-bottom: 30px;">
            Pesanan <strong>#{{ $order->id }}</strong> telah kami terima dan akan segera kami proses.
        </p>

        <div style="max-width: 680px; margin: 0 auto 30px; text-align: left; background: #2a2a2a; border: 1px solid #444; border-radius: 15px; padding: 30px;">
            <h2 style="font-family: serif; font-weight: normal; font-size: 24px; margin-bottom: 20px;">Ringkasan Pesanan</h2>

            <p style="color: #A0A0A0; font-size: 14px; margin-bottom: 15px;">
                No. Transaksi: <strong style="color: #E6E0D4;">{{ $order->transactionNumber() }}</strong>
            </p>

            @foreach ($order->items as $item)
                <div style="display: flex; justify-content: space-between; gap: 15px; padding: 8px 0; border-bottom: 1px solid #3a3a3a; color: #E6E0D4;">
                    <span>
                        {{ $item->product->name ?? 'Produk telah dihapus' }}
                        <span style="color: #A0A0A0;">&times; {{ $item->quantity }}</span>
                    </span>
                    <span>Rp{{ number_format($item->lineTotal(), 0, ',', '.') }}</span>
                </div>
            @endforeach

            <div style="display: flex; justify-content: space-between; padding-top: 20px; font-size: 20px; font-weight: bold; color: #E6E0D4;">
                <span>Total</span>
                <span>Rp{{ number_format((float) $order->total_price, 0, ',', '.') }}</span>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px;">
                <span style="display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold;
                    background: {{ $orderBadge['background'] }}; color: {{ $orderBadge['color'] }};">
                    Status Pesanan: {{ $order->statusLabel() }}
                </span>
                <span style="display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold;
                    background: {{ $paymentBadge['background'] }}; color: {{ $paymentBadge['color'] }};">
                    Pembayaran: {{ $order->paymentStatusLabel() }}
                </span>
            </div>

            <p style="margin-top: 20px; color: #A0A0A0; font-size: 14px;">
                Pengiriman: {{ $order->delivery_type === 'deliver' ? 'Diantar ke alamat' : 'Ambil di toko' }}
                <br>Pembayaran: {{ $order->paymentMethodLabel() }}
                @if ($order->customer_address)
                    <br>{{ $order->customer_address }}
                @endif
            </p>
        </div>

        @if ($order->isBankTransfer())
            <div style="max-width: 680px; margin: 0 auto 30px; text-align: left;">
                @include('partials.payment-instructions', ['order' => $order])
            </div>

            <p style="max-width: 680px; margin: 0 auto 25px; color: #C9C2B6; font-size: 15px; line-height: 1.7; text-align: left;">
                Setelah melakukan transfer, buka halaman detail pesanan untuk mengunggah bukti transfer.
                Admin akan memverifikasi pembayaran; pesanan tidak otomatis menjadi lunas.
            </p>
        @else
            <div style="max-width: 680px; margin: 0 auto 30px; text-align: left; background: #1f1f1f; border: 1px solid #555; border-radius: 12px; padding: 20px; color: #C9C2B6; font-size: 14px; line-height: 1.7;">
                <strong style="color: #E6E0D4;">Pembayaran COD</strong><br>
                Bayar tunai saat pesanan diterima (delivery) atau diambil di toko (pickup).
                Status pembayaran tetap belum dibayar sampai admin menerima uang secara langsung.
            </div>
        @endif

        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <a href="{{ route('orders.show', $order) }}" class="btn-primary"
                style="background-color: #E6E0D4; color: #1A1A1A; padding: 15px 35px; border-radius: 30px; font-weight: bold; text-decoration: none;">
                {{ $order->isBankTransfer() ? 'Lihat Pesanan & Unggah Bukti' : 'Lihat Detail Pesanan' }}
            </a>

            <a href="{{ route('shop.index') }}" class="btn-white"
                style="padding: 15px 35px; border-radius: 30px; font-weight: bold; text-decoration: none;">
                Kembali ke Toko
            </a>
        </div>
    @else
        <p style="font-size: 18px; color: #A0A0A0; margin-bottom: 30px;">
            Pesanan Anda telah kami terima dan akan segera kami proses.
        </p>

        <a href="{{ route('shop.index') }}" class="btn-primary"
            style="background-color: #E6E0D4; color: #1A1A1A; padding: 15px 35px; border-radius: 30px; font-weight: bold; text-decoration: none;">
            Kembali ke Toko
        </a>
    @endif
</div>
@endsection
