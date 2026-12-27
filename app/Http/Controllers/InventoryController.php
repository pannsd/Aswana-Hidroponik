<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryLog;
use App\Models\Plant;
use App\Models\TablePlanting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $group = (string) $request->query('grup', 'nutrisi_instalasi');

        if (! in_array($group, ['nutrisi_instalasi', 'benih', 'semua'], true)) {
            $group = 'nutrisi_instalasi';
        }

        $q = trim((string) $request->query('q'));

        $items = InventoryItem::query()
            ->inGroup($group === 'semua' ? null : $group)
            ->search($q)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $groupLabel = match ($group) {
            'benih' => 'Benih Tanaman',
            'semua' => 'Semua Barang',
            default => 'Nutrisi & Instalasi',
        };

        return view('inventory.index', compact('items', 'group', 'groupLabel', 'q'));
    }

    public function create()
    {
        abort_unless(auth()->user()?->role === 'owner', 403, 'Hanya owner yang dapat menambah barang.');

        $categories = InventoryItem::CATEGORIES;
        $lastLog = InventoryLog::with('item')->latest()->first();

        return view('inventory.create', compact('categories', 'lastLog'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->role === 'owner', 403, 'Hanya owner yang dapat menambah stok barang.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(InventoryItem::CATEGORIES))],
            'quantity' => ['required', 'integer', 'min:1'],
            'purchase_date' => ['required', 'date'],
            'price' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [
            'name.required' => 'Nama barang wajib diisi.',
            'category.required' => 'Kategori barang wajib dipilih.',
            'quantity.required' => 'Jumlah masuk wajib diisi.',
            'quantity.min' => 'Jumlah masuk minimal 1.',
            'purchase_date.required' => 'Tanggal pembelian wajib diisi.',
            'purchase_date.date' => 'Tanggal pembelian tidak valid.',
        ]);

        $unit = InventoryItem::unitForCategory($data['category']);

        DB::transaction(function () use ($data, $unit) {
            $item = InventoryItem::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])
                ->first();

            if ($item) {
                $isNutrientStock = in_array($item->sku, [
                    \App\Services\NutritionUsageService::SKU_A,
                    \App\Services\NutritionUsageService::SKU_B,
                ], true);

                $item->update([
                    'category' => $data['category'],
                    'unit' => $isNutrientStock ? $item->unit : $unit,
                ]);
            } else {
                $item = InventoryItem::create([
                    'name' => $data['name'],
                    'category' => $data['category'],
                    'sku' => $this->makeSku($data['category']),
                    'unit' => $unit,
                    'stock' => 0,
                    'min_stock' => 1,
                ]);
            }

            $item->increment('stock', (int) $data['quantity']);

            InventoryLog::create([
                'inventory_item_id' => $item->id,
                'type' => 'in',
                'quantity' => (int) $data['quantity'],
                'purchase_date' => $data['purchase_date'],
                'price' => $data['price'] ?? null,
                'note' => ($data['note'] ?? null) ?: 'Pembelian barang',
                'user_id' => auth()->id(),
            ]);

            if ($data['category'] === 'benih') {
                Plant::syncFromBenihItems();
            }
        });

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Pembelian ' . $data['name'] . ' berhasil disimpan. Stok diperbarui otomatis.');
    }

    public function stok(Request $request, InventoryItem $inventory)
    {
        $mode = $request->query('mode') === 'kurang' ? 'kurang' : 'tambah';

        // Pekerja hanya boleh mencatat pemakaian (mengurangi stok).
        if ($request->user()?->role !== 'owner') {
            $mode = 'kurang';
        }

        $usageOptions = TablePlanting::query()
            ->with('plantingTable')
            ->where('status', 'aktif')
            ->get()
            ->map(function (TablePlanting $planting) {
                $meja = str_replace('MEJA-', 'Meja ', (string) $planting->plantingTable?->kode_meja);

                return trim($meja . ' - ' . $planting->nama_tanaman);
            })
            ->filter()
            ->unique()
            ->values();

        if ($usageOptions->isEmpty()) {
            $usageOptions = collect(['Perawatan umum']);
        }

        return view('inventory.stok', [
            'item' => $inventory,
            'mode' => $mode,
            'usageOptions' => $usageOptions,
        ]);
    }

    public function updateStok(Request $request, InventoryItem $inventory)
    {
        $mode = $request->input('mode') === 'kurang' ? 'kurang' : 'tambah';

        // Pekerja hanya boleh mengurangi stok (pemakaian).
        if ($mode === 'tambah' && $request->user()?->role !== 'owner') {
            abort(403, 'Hanya owner yang dapat menambah stok.');
        }

        $rules = [
            'quantity' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:200'],
        ];

        if ($mode === 'kurang') {
            $rules['used_for'] = ['required', 'string', 'max:255'];
        }

        $data = $request->validate($rules, [
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.min' => 'Jumlah minimal 1.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Tanggal tidak valid.',
            'used_for.required' => 'Pilih penggunaan barang.',
        ]);

        $quantity = (int) $data['quantity'];

        if ($mode === 'kurang' && $quantity > (int) $inventory->stock) {
            throw ValidationException::withMessages([
                'quantity' => "Stok tidak mencukupi. Stok saat ini {$inventory->stock} {$inventory->unit}.",
            ]);
        }

        DB::transaction(function () use ($inventory, $data, $mode, $quantity) {
            $item = InventoryItem::lockForUpdate()->findOrFail($inventory->id);

            $item->update([
                'stock' => $mode === 'kurang'
                    ? max(0, (int) $item->stock - $quantity)
                    : (int) $item->stock + $quantity,
            ]);

            InventoryLog::create([
                'inventory_item_id' => $item->id,
                'type' => $mode === 'kurang' ? 'out' : 'in',
                'quantity' => $quantity,
                'purchase_date' => $data['tanggal'],
                'note' => ($data['note'] ?? null) ?: ($mode === 'kurang' ? 'Pemakaian stok' : 'Penambahan stok'),
                'used_for' => $mode === 'kurang' ? $data['used_for'] : null,
                'user_id' => auth()->id(),
            ]);
        });

        $message = $mode === 'kurang'
            ? 'Pemakaian ' . $inventory->name . ' berhasil dicatat. Stok diperbarui.'
            : 'Stok ' . $inventory->name . ' berhasil ditambahkan.';

        return redirect()
            ->route('inventory.index')
            ->with('success', $message);
    }

    public function laporan(Request $request)
    {
        $flow = $request->query('aliran') === 'keluar' ? 'keluar' : 'masuk';
        $start = $this->parseDate($request->query('dari'), now()->subDays(6));
        $end = $this->parseDate($request->query('sampai'), now());

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        $type = $flow === 'keluar' ? 'out' : 'in';

        $logs = InventoryLog::query()
            ->with(['item', 'user'])
            ->where('type', $type)
            ->whereRaw(
                'COALESCE(purchase_date, DATE(created_at)) BETWEEN ? AND ?',
                [$start->toDateString(), $end->toDateString()]
            )
            ->orderByDesc(DB::raw('COALESCE(purchase_date, DATE(created_at))'))
            ->orderByDesc('id')
            ->get();

        // Laporan dikelompokkan per barang agar tampil seperti desain
        // "Daftar Barang Masuk/Keluar" (satu baris per jenis barang).
        $summary = $logs
            ->groupBy(fn (InventoryLog $log) => ($log->item?->name ?? 'Barang dihapus')
                . '|' . ($log->item?->unit ?? ''))
            ->map(function ($group) {
                $first = $group->first();

                return (object) [
                    'name' => $first->item?->name ?? 'Barang dihapus',
                    'unit' => $first->item?->unit ?? '',
                    'quantity' => (int) $group->sum('quantity'),
                ];
            })
            ->values();

        $flowLabel = $flow === 'keluar' ? 'Barang Keluar' : 'Barang Masuk';
        $totalItems = $summary->count();
        $totalQty = (int) $logs->sum('quantity');
        $rentang = $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M Y');

        return view('inventory.laporan', compact(
            'logs',
            'summary',
            'flow',
            'flowLabel',
            'start',
            'end',
            'rentang',
            'totalItems',
            'totalQty'
        ));
    }

    private function makeSku(string $category): string
    {
        $prefix = match ($category) {
            'nutrisi' => 'NUT',
            'benih' => 'BEN',
            'media' => 'MED',
            'alat' => 'ALT',
            'instalasi' => 'INS',
            default => 'INV',
        };

        do {
            $sku = $prefix . '-' . strtoupper(Str::random(5));
        } while (InventoryItem::where('sku', $sku)->exists());

        return $sku;
    }

    private function parseDate(?string $value, Carbon $fallback): Carbon
    {
        if (! $value) {
            return $fallback->copy()->startOfDay();
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return $fallback->copy()->startOfDay();
        }
    }
}
