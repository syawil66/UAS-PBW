@extends('layouts.app')

@section('content')
<div class="container" style="padding-top: 50px; padding-bottom: 50px; min-height: 50vh; text-align: center;">

    <h1 style="font-size: 48px; font-family: serif; color: #E6E0D4; margin-bottom: 20px;">
        Thank You!
    </h1>

    @if ($order)
        <p style="font-size: 18px; color: #A0A0A0; margin-bottom: 30px;">
            Pesanan <strong>#{{ $order->id }}</strong> telah kami terima dan akan segera kami proses.
        </p>

        <div style="max-width: 600px; margin: 0 auto 40px; text-align: left; background: #2a2a2a; border: 1px solid #444; border-radius: 15px; padding: 30px;">
            <h2 style="font-family: serif; font-weight: normal; font-size: 24px; margin-bottom: 20px;">Ringkasan Pesanan</h2>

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

            <p style="margin-top: 20px; color: #A0A0A0; font-size: 14px;">
                Metode: {{ $order->delivery_type === 'deliver' ? 'Diantar ke alamat' : 'Ambil di toko' }}
                <br>Pembayaran: {{ $order->paymentMethodLabel() }}
                <br>Status: {{ $order->statusLabel() }}
                @if ($order->customer_address)
                    <br>{{ $order->customer_address }}
                @endif
            </p>
        </div>
    @else
        <p style="font-size: 18px; color: #A0A0A0; margin-bottom: 30px;">
            Pesanan Anda telah kami terima dan akan segera kami proses.
        </p>
    @endif

    <a href="{{ route('shop.index') }}" class="btn-primary"
        style="background-color: #E6E0D4; color: #1A1A1A; padding: 15px 35px; border-radius: 30px; font-weight: bold; text-decoration: none;">
        Kembali ke Toko
    </a>
</div>
@endsection
