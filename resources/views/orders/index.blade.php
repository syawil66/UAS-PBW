@extends('layouts.app')

@section('content')

<div class="container" style="padding-top: 50px; padding-bottom: 50px; min-height: 50vh;">

    <h1 style="font-family: serif; font-weight: normal; font-size: 48px; margin-bottom: 30px;">
        Pesanan Saya
    </h1>

    @forelse ($orders as $order)
        @php
            $orderBadge = $order->statusBadge();
            $paymentBadge = $order->paymentStatusBadge();
        @endphp

        <div style="background: #2a2a2a; border: 1px solid #444; border-radius: 15px; padding: 25px; margin-bottom: 20px;">
            <div style="display: flex; justify-content: space-between; gap: 20px; flex-wrap: wrap; align-items: center;">
                <div>
                    <h2 style="font-family: serif; font-weight: normal; font-size: 24px; margin-bottom: 5px;">
                        Pesanan #{{ $order->id }}
                    </h2>
                    <p style="color: #A0A0A0; font-size: 14px;">
                        {{ $order->created_at->format('d M Y H:i') }}
                        &middot; {{ $order->items_count }} item
                        &middot; {{ $order->paymentMethodLabel() }}
                    </p>
                </div>

                <div style="text-align: right;">
                    <p style="font-size: 20px; font-weight: bold; margin-bottom: 8px;">
                        Rp{{ number_format((float) $order->total_price, 0, ',', '.') }}
                    </p>
                    <div style="display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap;">
                        <span style="display: inline-block; padding: 5px 14px; border-radius: 20px; font-size: 13px; font-weight: bold;
                            background: {{ $orderBadge['background'] }}; color: {{ $orderBadge['color'] }};">
                            {{ $order->statusLabel() }}
                        </span>
                        <span style="display: inline-block; padding: 5px 14px; border-radius: 20px; font-size: 13px; font-weight: bold;
                            background: {{ $paymentBadge['background'] }}; color: {{ $paymentBadge['color'] }};">
                            {{ $order->paymentStatusLabel() }}
                        </span>
                    </div>
                </div>
            </div>

            <a href="{{ route('orders.show', $order) }}" class="btn-white" style="margin-top: 20px; display: inline-block;">
                Lihat Detail &amp; Bukti Transaksi
            </a>
        </div>
    @empty
        <div style="text-align: center; padding: 60px 20px; color: #A0A0A0;">
            <p style="margin-bottom: 20px;">Anda belum memiliki pesanan.</p>
            <a href="{{ route('shop.index') }}" class="btn-white">Mulai Belanja</a>
        </div>
    @endforelse

</div>
@endsection
