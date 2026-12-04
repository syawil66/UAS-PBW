<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;

class DashboardController extends Controller
{
    /**
     * Ringkasan singkat pesanan untuk halaman utama admin.
     */
    public function index()
    {
        return view('admin.dashboard', [
            'totalOrders' => Order::count(),
            'pendingOrders' => Order::where('status', 'pending')->count(),
            'pendingVerifications' => Order::where('payment_status', 'pending_verification')
                ->where('status', '!=', 'cancelled')
                ->count(),
        ]);
    }
}
