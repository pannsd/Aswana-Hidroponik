<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with('items')->latest()->get();
        return view('orders.index', compact('orders'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'order_date'    => 'required|date',
            'status'        => 'required|in:pending,processed,completed,cancelled',
            'total_price'   => 'required|numeric|min:0',
            'notes'         => 'nullable|string',
        ]);

        $validated['user_id'] = auth()->id();
        Order::create($validated);

        return redirect()->route('pesanan')->with('success', 'Pesanan berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,processed,completed,cancelled',
        ]);

        $order->update(['status' => $request->status]);

        return redirect()->route('pesanan')->with('success', 'Status pesanan diperbarui.');
    }
}