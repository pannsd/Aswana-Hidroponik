<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryLogController extends Controller
{
    public function index()
    {
        $logs  = InventoryLog::with(['item', 'user'])->latest()->paginate(15);
        $items = InventoryItem::orderBy('name')->get();

        $summary = [
            'in_month'  => InventoryLog::where('type', 'in')
                              ->whereMonth('created_at', now()->month)
                              ->whereYear('created_at', now()->year)
                              ->sum('quantity'),
            'out_month' => InventoryLog::where('type', 'out')
                              ->whereMonth('created_at', now()->month)
                              ->whereYear('created_at', now()->year)
                              ->sum('quantity'),
            'low_stock' => InventoryItem::lowStock()->count(),
        ];

        return view('inventory.logs', compact('logs', 'items', 'summary'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'type'              => 'required|in:in,out',
            'quantity'          => 'required|integer|min:1',
            'note'              => 'nullable|string|max:255',
        ]);

        // Pekerja hanya boleh mencatat barang keluar (pemakaian).
        if ($data['type'] === 'in' && $request->user()?->role !== 'owner') {
            abort(403, 'Hanya owner yang dapat mencatat barang masuk.');
        }

        DB::transaction(function () use ($data) {
            $item = InventoryItem::lockForUpdate()->findOrFail($data['inventory_item_id']);

            if ($data['type'] === 'out' && $item->stock < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak mencukupi. Stok saat ini: {$item->stock} {$item->unit}.",
                ]);
            }

            $item->stock += $data['type'] === 'in' ? $data['quantity'] : -$data['quantity'];
            $item->save();

            InventoryLog::create($data + ['user_id' => auth()->id()]);
        });

        return redirect()->route('inventory.logs')
            ->with('success', 'Mutasi stok berhasil dicatat.');
    }
}