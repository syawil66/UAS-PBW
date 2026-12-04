<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * Daftar pesanan yang masuk, terbaru lebih dahulu.
     */
    public function index(Request $request)
    {
        $statusQuery = $request->query('status');
        $status = is_string($statusQuery) && array_key_exists($statusQuery, Order::STATUSES)
            ? $statusQuery
            : '';

        $orders = Order::query()
            ->withCount('items')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->get();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
        ]);
    }

    /**
     * Detail pesanan beserta produk, jumlah, total, dan data pelanggan.
     */
    public function show(Order $order)
    {
        $order->load(['items.product', 'user']);

        return view('admin.orders.show', ['order' => $order]);
    }

    /**
     * Perbarui status pesanan memakai daftar status yang sudah ada.
     */
    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(Order::STATUSES))],
        ]);

        $order->update(['status' => $validated['status']]);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Status pesanan #'.$order->id.' berhasil diperbarui menjadi '
                .$order->statusLabel().'.');
    }
}
