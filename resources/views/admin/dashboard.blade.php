@extends('layouts.admin')

@section('content')

    <h1 style="margin-bottom: 25px;">Dashboard</h1>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; max-width: 1050px;">

        <a href="{{ route('admin.orders.index') }}"
            style="display: block; background: white; border-radius: 8px; padding: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); color: #333; text-decoration: none;">
            <p style="color: #6c757d; font-size: 15px; margin-bottom: 10px;">Total Pesanan</p>
            <p style="font-size: 42px; font-weight: bold; color: #2c3e50;">{{ $totalOrders }}</p>
        </a>

        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}"
            style="display: block; background: white; border-radius: 8px; padding: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); color: #333; text-decoration: none;">
            <p style="color: #6c757d; font-size: 15px; margin-bottom: 10px;">Pesanan Menunggu</p>
            <p style="font-size: 42px; font-weight: bold; color: #ffc107;">{{ $pendingOrders }}</p>
        </a>

        <a href="{{ route('admin.orders.index', ['payment_status' => 'pending_verification']) }}"
            style="display: block; background: white; border-radius: 8px; padding: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); color: #333; text-decoration: none;">
            <p style="color: #6c757d; font-size: 15px; margin-bottom: 10px;">Menunggu Verifikasi Pembayaran</p>
            <p style="font-size: 42px; font-weight: bold; color: #17a2b8;">{{ $pendingVerifications }}</p>
        </a>

    </div>

    <p style="margin-top: 25px;">
        <a href="{{ route('admin.orders.index') }}" class="btn">Lihat Semua Pesanan</a>
    </p>

@endsection
