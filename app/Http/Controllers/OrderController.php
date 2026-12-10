<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    private const DRAFT_KEY = 'pesanan_draft';

    private const STATUSES = ['perlu_dipersiapkan', 'diproses', 'selesai', 'dibatalkan'];

    private const VARIETIES = [
        'Selada',
        'Selada Romaine',
        'Cesim',
        'Pakcoy',
        'Kangkung',
        'Bayam',
        'Sawi',
    ];

    public function index(Request $request)
    {
        $filter = $request->query('status');
        $filter = in_array($filter, ['semua', 'proses', 'selesai', 'laporan'], true)
            ? $filter
            : 'semua';

        $query = Order::with('items')->latest();

        if ($filter === 'proses') {
            $query->whereIn('status', ['perlu_dipersiapkan', 'diproses']);
        } elseif ($filter === 'selesai' || $filter === 'laporan') {
            $query->where('status', 'selesai');
        }

        $orders = $query->get();

        $hitung = [
            'semua' => Order::count(),
            'proses' => Order::whereIn('status', ['perlu_dipersiapkan', 'diproses'])->count(),
            'selesai' => Order::where('status', 'selesai')->count(),
        ];

        $hariIni = now()->toDateString();

        $pesananHariIni = Order::whereDate('tanggal_pesanan', $hariIni)->count();
        $omzetHariIni = (int) Order::whereDate('tanggal_pesanan', $hariIni)->sum('total_harga');

        $selesaiHariIni = Order::whereDate('tanggal_pesanan', $hariIni)
            ->where('status', 'selesai');
        $jumlahSelesaiHariIni = (clone $selesaiHariIni)->count();
        $omzetSelesaiHariIni = (int) (clone $selesaiHariIni)->sum('total_harga');

        return view('orders.index', compact(
            'orders',
            'filter',
            'hitung',
            'pesananHariIni',
            'omzetHariIni',
            'jumlahSelesaiHariIni',
            'omzetSelesaiHariIni'
        ));
    }

    public function create()
    {
        $draft = session(self::DRAFT_KEY, []);

        if (empty($draft['items']) || ! is_array($draft['items'])) {
            $draft['items'] = [$this->emptyItem()];
            session([self::DRAFT_KEY => $draft]);
        }

        $todayOrders = Order::with('items')
            ->whereDate('created_at', now()->toDateString())
            ->latest()
            ->get();

        return view('orders.create', [
            'draft' => $draft,
            'varieties' => self::VARIETIES,
            'todayOrders' => $todayOrders,
            'summary' => $this->ringkasanDraft($draft),
        ]);
    }

    public function addItem(Request $request)
    {
        $draft = $this->syncDraft($request);
        $draft['items'][] = $this->emptyItem();

        session([self::DRAFT_KEY => $draft]);

        return redirect()->route('pesanan.create');
    }

    public function removeItem(Request $request)
    {
        $draft = $this->syncDraft($request);
        $index = (int) $request->input('item_index', -1);

        if ($index >= 0 && array_key_exists($index, $draft['items'])) {
            unset($draft['items'][$index]);
        }

        $draft['items'] = array_values($draft['items']);

        if ($draft['items'] === []) {
            $draft['items'][] = $this->emptyItem();
        }

        session([self::DRAFT_KEY => $draft]);

        return redirect()->route('pesanan.create');
    }

    public function store(Request $request)
    {
        $draft = $this->syncDraft($request);

        // Simpan draf lebih dulu agar input kembali terisi jika validasi gagal.
        session([self::DRAFT_KEY => $draft]);

        $payload = [
            'nama_pesanan' => $draft['nama_pesanan'] ?? null,
            'nama_penerima' => $draft['nama_penerima'] ?? null,
            'total_harga' => $draft['total_harga'] ?? null,
            'tanggal_pesanan' => $draft['tanggal_pesanan'] ?? null,
            'jam_pesanan' => $draft['jam_pesanan'] ?? null,
            'items' => $draft['items'] ?? [],
        ];

        $validated = Validator::make($payload, [
            'nama_pesanan' => ['required', 'string', 'max:255'],
            'nama_penerima' => ['required', 'string', 'max:255'],
            'total_harga' => ['required', 'integer', 'min:0'],
            'tanggal_pesanan' => ['required', 'date'],
            'jam_pesanan' => ['required', 'date_format:H:i'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.nama_tanaman' => ['required', 'string', 'max:255'],
            'items.*.jumlah_ikat' => ['required', 'integer', 'min:1'],
        ], [
            'nama_pesanan.required' => 'Nama pesanan wajib diisi.',
            'nama_penerima.required' => 'Nama penerima wajib diisi.',
            'total_harga.required' => 'Keterangan harga wajib diisi.',
            'total_harga.integer' => 'Keterangan harga harus berupa angka.',
            'tanggal_pesanan.required' => 'Tanggal pesanan wajib diisi.',
            'jam_pesanan.required' => 'Jam pesanan wajib diisi.',
            'jam_pesanan.date_format' => 'Format jam tidak valid.',
            'items.required' => 'Minimal satu jenis sayur harus diisi.',
            'items.min' => 'Minimal satu jenis sayur harus diisi.',
            'items.*.nama_tanaman.required' => 'Jenis tanaman wajib dipilih.',
            'items.*.jumlah_ikat.required' => 'Jumlah ikat wajib diisi.',
            'items.*.jumlah_ikat.integer' => 'Jumlah ikat harus berupa angka.',
            'items.*.jumlah_ikat.min' => 'Jumlah ikat minimal 1.',
        ])->validate();

        $items = collect($validated['items']);
        $totalJenis = $items->count();
        $totalIkat = (int) $items->sum('jumlah_ikat');

        DB::transaction(function () use ($validated, $items, $totalJenis, $totalIkat) {
            $order = Order::create([
                'user_id' => auth()->id(),
                'nama_pesanan' => $validated['nama_pesanan'],
                'nama_penerima' => $validated['nama_penerima'],
                'total_harga' => $validated['total_harga'],
                'total_jenis' => $totalJenis,
                'total_ikat' => $totalIkat,
                'tanggal_pesanan' => $validated['tanggal_pesanan'],
                'jam_pesanan' => $validated['jam_pesanan'],
            ]);

            $order->items()->createMany(
                $items->map(fn ($item) => [
                    'nama_tanaman' => $item['nama_tanaman'],
                    'jumlah_ikat' => (int) $item['jumlah_ikat'],
                ])->all()
            );
        });

        session()->forget(self::DRAFT_KEY);

        return redirect()->route('pesanan.create')
            ->with('success', 'Pesanan berhasil disimpan.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', self::STATUSES)],
        ]);

        $order->update(['status' => $validated['status']]);

        return redirect()->route('pesanan')->with('success', 'Status pesanan diperbarui.');
    }

    private function emptyItem(): array
    {
        return ['nama_tanaman' => '', 'jumlah_ikat' => ''];
    }

    private function ringkasanDraft(array $draft): array
    {
        $items = collect($draft['items'] ?? [])
            ->filter(fn ($item) => filled($item['nama_tanaman'] ?? null) || filled($item['jumlah_ikat'] ?? null));

        return [
            'jenis' => $items->count(),
            'ikat' => (int) $items->sum(fn ($item) => (int) ($item['jumlah_ikat'] ?? 0)),
        ];
    }

    private function syncDraft(Request $request): array
    {
        $draft = session(self::DRAFT_KEY, []);

        foreach (['nama_pesanan', 'nama_penerima', 'total_harga', 'jam_pesanan', 'tanggal_pesanan'] as $field) {
            if ($request->has($field)) {
                $draft[$field] = (string) $request->input($field);
            }
        }

        $items = $request->input('items', []);

        if (is_array($items) && $items !== []) {
            $draft['items'] = array_values(array_map(
                fn ($item) => [
                    'nama_tanaman' => (string) ($item['nama_tanaman'] ?? ''),
                    'jumlah_ikat' => (string) ($item['jumlah_ikat'] ?? ''),
                ],
                $items
            ));
        }

        if (empty($draft['items']) || ! is_array($draft['items'])) {
            $draft['items'] = [$this->emptyItem()];
        }

        return $draft;
    }
}
