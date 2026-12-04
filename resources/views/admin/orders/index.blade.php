@extends('layouts.admin')

@section('content')

    <div class="header-actions" style="align-items: flex-end; gap: 15px;">
        <h1>Pesanan Masuk</h1>

        <form action="{{ route('admin.orders.index') }}" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <select name="status" style="padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                <option value="">Semua Status Pesanan</option>
                @foreach (\App\Models\Order::STATUSES as $value => $label)
                    <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <select name="payment_status" style="padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                <option value="">Semua Status Pembayaran</option>
                @foreach (\App\Models\Order::PAYMENT_STATUSES as $value => $label)
                    <option value="{{ $value }}" {{ $paymentStatus === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-secondary">Filter</button>

            <a href="{{ route('admin.orders.index', ['payment_status' => 'pending_verification']) }}"
                class="btn" style="background: #17a2b8; white-space: nowrap;">
                Menunggu Verifikasi
            </a>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Item</th>
                <th>Total</th>
                <th>Metode</th>
                <th>Status Bayar</th>
                <th>Status Pesanan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                @php
                    $orderBadge = $order->statusBadge();
                    $paymentBadge = $order->paymentStatusBadge();
                @endphp

                <tr style="{{ $order->payment_status === 'pending_verification' ? 'background: #fff8e1;' : '' }}">
                    <td>#{{ $order->id }}</td>
                    <td>{{ $order->created_at->format('d M Y H:i') }}</td>
                    <td>
                        {{ $order->customer_name }}
                        <br><small style="color: #888;">{{ $order->customer_phone }}</small>
                    </td>
                    <td>{{ $order->items_count }}</td>
                    <td>Rp{{ number_format((float) $order->total_price, 0, ',', '.') }}</td>
                    <td>{{ $order->paymentMethodLabel() }}</td>
                    <td>
                        <span style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold;
                            background: {{ $paymentBadge['background'] }}; color: {{ $paymentBadge['color'] }};">
                            {{ $order->paymentStatusLabel() }}
                        </span>
                    </td>
                    <td>
                        <span style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold;
                            background: {{ $orderBadge['background'] }}; color: {{ $orderBadge['color'] }};">
                            {{ $order->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn">Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center;">Belum ada pesanan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@endsection
