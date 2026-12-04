<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Riwayat pesanan milik pengguna yang sedang login.
     */
    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->latest()
            ->get();

        return view('orders.index', ['orders' => $orders]);
    }

    /**
     * Detail satu pesanan. Pesanan milik pengguna lain diperlakukan sebagai
     * tidak ditemukan agar keberadaannya tidak bocor.
     */
    public function show(Request $request, Order $order)
    {
        if ((int) $order->user_id !== (int) $request->user()->id) {
            abort(404);
        }

        $order->load(['items.product']);

        return view('orders.show', ['order' => $order]);
    }
}
