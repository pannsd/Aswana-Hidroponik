<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\TablePlanting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    private const STATUS_PROGRESS = ['perlu_dipersiapkan', 'diproses'];

    /**
     * Daftar pesanan + mode laporan mingguan.
     */
    public function index(Request $request)
    {
        $mode = $request->query('mode') === 'laporan' ? 'laporan' : 'daftar';
        $status = (string) $request->query('status', 'semua');
        $q = trim((string) $request->query('q', ''));

        if (! in_array($status, ['semua', 'proses', 'selesai', 'dibatalkan'], true)) {
            $status = 'semua';
        }

        $counts = [
            'semua' => Order::count(),
            'proses' => Order::whereIn('status', self::STATUS_PROGRESS)->count(),
            'selesai' => Order::where('status', 'selesai')->count(),
        ];

        $query = Order::query()->with('items');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_pesanan', 'like', "%{$q}%")
                    ->orWhere('nama_penerima', 'like', "%{$q}%")
                    ->orWhere('id', 'like', "%{$q}%");
            });
        }

        $weekStart = null;
        $weekEnd = null;
        $summary = null;

        if ($mode === 'laporan') {
            $anchor = $request->filled('minggu')
                ? Carbon::parse($request->query('minggu'))
                : now();

            $weekStart = $anchor->copy()->startOfWeek();
            $weekEnd = $weekStart->copy()->endOfWeek();

            $query->whereBetween('tanggal_pesanan', [
                $weekStart->toDateString(),
                $weekEnd->toDateString(),
            ]);

            $summary = [
                'total' => (clone $query)->count(),
                'nilai' => (int) (clone $query)->sum('total_harga'),
            ];
        }

        if ($status === 'proses') {
            $query->whereIn('status', self::STATUS_PROGRESS);
        } elseif ($status === 'selesai') {
            $query->where('status', 'selesai');
        } elseif ($status === 'dibatalkan') {
            $query->where('status', 'dibatalkan');
        }

        $orders = $query
            ->orderByDesc('tanggal_pesanan')
            ->orderByDesc('jam_pesanan')
            ->orderByDesc('id')
            ->get();

        $commodities = $this->commodities();

        return view('orders.index', [
            'orders' => $orders,
            'counts' => $counts,
            'mode' => $mode,
            'status' => $status,
            'q' => $q,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'summary' => $summary,
            'periodShort' => $weekStart ? $this->periodShort($weekStart, $weekEnd) : null,
            'periodLong' => $weekStart ? $this->periodLong($weekStart, $weekEnd) : null,
            'commodities' => $commodities,
        ]);
    }

    /**
     * Form input pesanan baru.
     */
    public function create()
    {
        return view('orders.create', [
            'commodities' => $this->commodities(),
            'todayOrders' => Order::query()
                ->with('items')
                ->whereDate('tanggal_pesanan', now()->toDateString())
                ->orderByDesc('jam_pesanan')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        // Terima input harga dengan pemisah ribuan (mis. 375.000).
        $request->merge([
            'total_harga' => (int) preg_replace('/[^\d]/', '', (string) $request->input('total_harga')),
        ]);

        $validated = $request->validate($this->orderRules(), $this->orderMessages());

        $order = DB::transaction(function () use ($validated) {
            $order = Order::create([
                'user_id' => auth()->id(),
                'nama_pesanan' => $validated['nama_pesanan'],
                'nama_penerima' => $validated['nama_penerima'],
                'total_harga' => $validated['total_harga'],
                'total_jenis' => count($validated['items']),
                'total_ikat' => collect($validated['items'])->sum('jumlah_ikat'),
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

            return $order;
        });

        return redirect()->route('pesanan')
            ->with('success', 'Pesanan berhasil disimpan')
            ->with('toast_detail', $this->orderCode($order->id).' • '.$order->nama_penerima)
            ->with('toast_action_url', route('pesanan.show', $order))
            ->with('toast_action_label', 'Lihat Detail');
    }

    /**
     * Detail satu pesanan (Read).
     */
    public function show(Order $order)
    {
        return view('orders.show', [
            'order' => $order->load('items'),
        ]);
    }

    /**
     * Form edit pesanan (Update).
     */
    public function edit(Order $order)
    {
        return view('orders.edit', [
            'order' => $order->load('items'),
            'commodities' => $this->commodities(),
        ]);
    }

    /**
     * Perbarui data pesanan beserta item-itemnya (Update).
     */
    public function update(Request $request, Order $order)
    {
        // Samakan penanganan harga dengan store() (mis. 375.000).
        $request->merge([
            'total_harga' => (int) preg_replace('/[^\d]/', '', (string) $request->input('total_harga')),
        ]);

        $validated = $request->validate($this->orderRules(), $this->orderMessages());

        DB::transaction(function () use ($order, $validated) {
            $order->update([
                'nama_pesanan' => $validated['nama_pesanan'],
                'nama_penerima' => $validated['nama_penerima'],
                'total_harga' => $validated['total_harga'],
                'total_jenis' => count($validated['items']),
                'total_ikat' => collect($validated['items'])->sum('jumlah_ikat'),
                'tanggal_pesanan' => $validated['tanggal_pesanan'],
                'jam_pesanan' => $validated['jam_pesanan'],
            ]);

            $order->items()->delete();

            foreach ($validated['items'] as $item) {
                $order->items()->create([
                    'nama_tanaman' => $item['nama_tanaman'],
                    'jumlah_ikat' => $item['jumlah_ikat'],
                ]);
            }
        });

        return redirect()->route('pesanan.show', $order)
            ->with('success', 'Perubahan pesanan tersimpan')
            ->with('toast_detail', $this->orderCode($order->id).' • '.$order->nama_penerima);
    }

    /**
     * Batalkan pesanan (Delete secara bisnis, baris tetap tersimpan).
     */
    public function destroy(Order $order)
    {
        $detail = $this->orderCode($order->id).' • '.$order->nama_penerima;
        $order->update(['status' => 'dibatalkan']);

        return redirect()->route('pesanan')
            ->with('success', 'Pesanan dibatalkan')
            ->with('toast_detail', $detail);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:perlu_dipersiapkan,diproses,selesai,dibatalkan',
        ]);

        $statusLabels = [
            'perlu_dipersiapkan' => 'Perlu Dipersiapkan',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai & Diterima',
            'dibatalkan' => 'Dibatalkan',
        ];

        $order->update(['status' => $request->status]);

        return redirect()->route('pesanan')
            ->with('success', 'Status pesanan diperbarui')
            ->with('toast_detail', $this->orderCode($order->id).' • '.($statusLabels[$order->status] ?? $order->status));
    }

    private function orderCode(int $id): string
    {
        return '#ORD-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    private function orderRules(): array
    {
        return [
            'nama_pesanan' => ['required', 'string', 'max:255'],
            'nama_penerima' => ['required', 'string', 'max:255'],
            'total_harga' => ['required', 'integer', 'min:0'],
            'tanggal_pesanan' => ['required', 'date'],
            'jam_pesanan' => ['required', 'date_format:H:i'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.nama_tanaman' => ['required', 'string', 'max:100'],
            'items.*.jumlah_ikat' => ['required', 'integer', 'min:1'],
        ];
    }

    private function orderMessages(): array
    {
        return [
            'nama_pesanan.required' => 'Nama pesanan wajib diisi.',
            'nama_penerima.required' => 'Nama penerima wajib diisi.',
            'total_harga.required' => 'Keterangan harga wajib diisi.',
            'items.required' => 'Tambahkan minimal satu jenis sayur.',
            'items.*.nama_tanaman.required' => 'Jenis tanaman wajib dipilih.',
            'items.*.jumlah_ikat.required' => 'Jumlah wajib diisi.',
            'items.*.jumlah_ikat.min' => 'Jumlah minimal 1 ikat.',
        ];
    }

    private function commodities(): array
    {
        $defaults = ['Selada', 'Pakcoy', 'Bayam', 'Kangkung', 'Siomak', 'Mint', 'Kailan', 'Cesim'];

        $fromPlants = TablePlanting::query()
            ->whereNotNull('nama_tanaman')
            ->distinct()
            ->pluck('nama_tanaman')
            ->all();

        return collect($defaults)
            ->merge($fromPlants)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function periodShort(Carbon $start, Carbon $end): string
    {
        $months = $this->months();

        return $start->format('d').' '.$months[(int) $start->format('n')]
            .' – '.$end->format('d').' '.$months[(int) $end->format('n')]
            .' '.$end->format('Y');
    }

    private function periodLong(Carbon $start, Carbon $end): string
    {
        $months = $this->monthsLong();

        return $start->format('d').' '.$months[(int) $start->format('n')]
            .' – '.$end->format('d').' '.$months[(int) $end->format('n')]
            .' '.$end->format('Y');
    }

    private function months(): array
    {
        return [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    }

    private function monthsLong(): array
    {
        return [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    }
}