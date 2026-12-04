@extends('layouts.admin')

@section('content')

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
                <strong>Pengiriman:</strong> {{ $order->delivery_type === 'deliver' ? 'Diantar ke alamat' : 'Ambil di toko' }}
            </p>
        </div>

        <div class="form-wrapper">
            <h2 style="font-size: 18px; margin-bottom: 15px;">Pembayaran</h2>
            <p style="line-height: 1.8;">
                <strong>Metode:</strong> {{ $order->paymentMethodLabel() }}<br>
                <strong>Total:</strong> Rp{{ number_format((float) $order->total_price, 0, ',', '.') }}<br>
                <strong>Tanggal:</strong> {{ $order->created_at->format('d M Y H:i') }}<br>
                <strong>Akun:</strong> {{ $order->user->name ?? 'Tidak tersedia' }}
            </p>
        </div>

    </div>

    <div class="form-wrapper" style="margin-bottom: 25px;">
        <h2 style="font-size: 18px; margin-bottom: 15px;">Update Status</h2>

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
                <th>Harga</th>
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
