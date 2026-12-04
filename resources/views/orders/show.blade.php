@extends('layouts.app')

@section('content')

<div class="container" style="padding-top: 50px; padding-bottom: 50px; min-height: 50vh;">

    <a href="{{ route('orders.index') }}" style="color: #C0A98E;">&larr; Kembali ke Pesanan Saya</a>

    <div style="display: flex; justify-content: space-between; gap: 20px; flex-wrap: wrap; align-items: center; margin: 20px 0 30px;">
        <h1 style="font-family: serif; font-weight: normal; font-size: 42px;">
            Pesanan #{{ $order->id }}
        </h1>

        <span style="display: inline-block; padding: 8px 20px; border-radius: 20px; font-size: 15px; font-weight: bold;
            background: {{ $order->status === 'pending' ? '#ffc107' : ($order->status === 'processing' ? '#17a2b8' : ($order->status === 'completed' ? '#28a745' : ($order->status === 'cancelled' ? '#dc3545' : '#6c757d'))) }};
            color: {{ $order->status === 'pending' ? '#1A1A1A' : '#fff' }};">
            {{ $order->statusLabel() }}
        </span>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div style="background: #2a2a2a; border: 1px solid #444; border-radius: 15px; padding: 25px;">
            <h2 style="font-family: serif; font-weight: normal; font-size: 20px; margin-bottom: 15px;">Informasi Pesanan</h2>
            <p style="color: #A0A0A0; line-height: 1.8; font-size: 14px;">
                Tanggal: {{ $order->created_at->format('d M Y H:i') }}<br>
                Pengiriman: {{ $order->delivery_type === 'deliver' ? 'Diantar ke alamat' : 'Ambil di toko' }}<br>
                Pembayaran: {{ $order->paymentMethodLabel() }}
                @if ($order->customer_address)
                    <br>Alamat: {{ $order->customer_address }}
                @endif
            </p>
        </div>

        <div style="background: #2a2a2a; border: 1px solid #444; border-radius: 15px; padding: 25px;">
            <h2 style="font-family: serif; font-weight: normal; font-size: 20px; margin-bottom: 15px;">Penerima</h2>
            <p style="color: #A0A0A0; line-height: 1.8; font-size: 14px;">
                Nama: {{ $order->customer_name }}<br>
                Telepon: {{ $order->customer_phone }}
            </p>
        </div>
    </div>

    <div style="background: #2a2a2a; border: 1px solid #444; border-radius: 15px; padding: 25px;">
        <h2 style="font-family: serif; font-weight: normal; font-size: 22px; margin-bottom: 15px;">Produk</h2>

        @foreach ($order->items as $item)
            <div style="display: flex; justify-content: space-between; gap: 15px; padding: 10px 0; border-bottom: 1px solid #3a3a3a;">
                <span>
                    {{ $item->product->name ?? 'Produk telah dihapus' }}
                    <span style="color: #A0A0A0;">&times; {{ $item->quantity }}</span>
                </span>
                <span>Rp{{ number_format($item->lineTotal(), 0, ',', '.') }}</span>
            </div>
        @endforeach

        <div style="display: flex; justify-content: space-between; padding-top: 20px; font-size: 20px; font-weight: bold;">
            <span>Total</span>
            <span>Rp{{ number_format((float) $order->total_price, 0, ',', '.') }}</span>
        </div>
    </div>

</div>
@endsection
