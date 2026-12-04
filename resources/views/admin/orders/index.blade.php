@extends('layouts.admin')

@section('content')

    <div class="header-actions">
        <h1>Pesanan Masuk</h1>

        <form action="{{ route('admin.orders.index') }}" method="GET" style="display: flex; gap: 10px; align-items: center;">
            <select name="status" style="padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Order::STATUSES as $value => $label)
                    <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-secondary">Filter</button>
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
                <th>Pembayaran</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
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
                            background: {{ $order->status === 'pending' ? '#ffc107' : ($order->status === 'processing' ? '#17a2b8' : ($order->status === 'completed' ? '#28a745' : ($order->status === 'cancelled' ? '#dc3545' : '#6c757d'))) }};
                            color: {{ $order->status === 'pending' ? '#333' : '#fff' }};">
                            {{ $order->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn">Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center;">Belum ada pesanan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@endsection
