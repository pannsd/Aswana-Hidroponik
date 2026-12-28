<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['items', 'user:id,name,role'])->latest();

        if ($request->query('filter') === 'hari_ini') {
            $query->whereDate('created_at', today());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $orders = $query->get();

        return response()->json([
            'status' => 'success',
            'total' => $orders->count(),
            'data' => $orders,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_pesanan' => ['required', 'string', 'max:255'],
            'nama_penerima' => ['required', 'string', 'max:255'],
            'total_harga' => ['required', 'integer', 'min:0'],
            'tanggal_pesanan' => ['required', 'date'],
            'jam_pesanan' => ['required', 'date_format:H:i'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.nama_tanaman' => ['required', 'string', 'max:100'],
            'items.*.jumlah_ikat' => ['required', 'integer', 'min:1'],
        ]);

        $order = DB::transaction(function () use ($validated, $request) {
            $totalJenis = count($validated['items']);
            $totalIkat = collect($validated['items'])->sum('jumlah_ikat');

            $order = Order::create([
                'user_id' => $request->user()->id,
                'nama_pesanan' => $validated['nama_pesanan'],
                'nama_penerima' => $validated['nama_penerima'],
                'total_harga' => $validated['total_harga'],
                'total_jenis' => $totalJenis,
                'total_ikat' => $totalIkat,
                'tanggal_pesanan' => $validated['tanggal_pesanan'],
                'jam_pesanan' => $validated['jam_pesanan'],
                'status' => 'perlu_dipersiapkan',
            ]);

            foreach ($validated['items'] as $item) {
                $order->items()->create([
                    'nama_tanaman' => $item['nama_tanaman'],
                    'jumlah_ikat' => $item['jumlah_ikat'],
                ]);
            }

            return $order->load('items');
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Data pesanan berhasil disimpan.',
            'data' => $order,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $order = Order::with(['items', 'user:id,name,role'])->find($id);

        if (! $order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pesanan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $order,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $order = Order::find($id);

        if (! $order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pesanan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'nama_pesanan' => ['sometimes', 'string', 'max:255'],
            'nama_penerima' => ['sometimes', 'string', 'max:255'],
            'total_harga' => ['sometimes', 'integer', 'min:0'],
            'tanggal_pesanan' => ['sometimes', 'date'],
            'jam_pesanan' => ['sometimes', 'date_format:H:i'],
            'status' => ['sometimes', 'in:perlu_dipersiapkan,diproses,selesai,dibatalkan'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.nama_tanaman' => ['required_with:items', 'string', 'max:100'],
            'items.*.jumlah_ikat' => ['required_with:items', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            if (isset($validated['items'])) {
                $order->items()->delete();
                foreach ($validated['items'] as $item) {
                    $order->items()->create([
                        'nama_tanaman' => $item['nama_tanaman'],
                        'jumlah_ikat' => $item['jumlah_ikat'],
                    ]);
                }
                $validated['total_jenis'] = count($validated['items']);
                $validated['total_ikat'] = collect($validated['items'])->sum('jumlah_ikat');
            }

            $order->update($validated);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Data pesanan berhasil diperbarui.',
            'data' => $order->fresh('items'),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $order = Order::find($id);

        if (! $order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pesanan tidak ditemukan.',
            ], 404);
        }

        $order->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data pesanan berhasil dihapus.',
        ]);
    }
}
