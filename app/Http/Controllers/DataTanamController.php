<?php

namespace App\Http\Controllers;

use App\Models\BatchPlant;
use App\Models\InventoryItem;
use App\Models\Plant;
use App\Models\PlantActivity;
use App\Models\PlantBatch;
use App\Models\PlantingTable;
use App\Models\SemaiEntry;
use App\Services\PlantingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataTanamController extends Controller
{
    public function __construct(private readonly PlantingService $service)
    {
    }

    public function index(): View
    {
        $batches = PlantBatch::with([
            'semaiEntries.plant.benihItem',
            'plants.meja',
            'plants.plant',
            'plants.semaiEntry',
        ])
            ->withCount('activities')
            ->orderBy('tanggal_semai')
            ->orderBy('id')
            ->get();

        Plant::syncFromBenihItems();

        $mejas = PlantingTable::with([
            'batchPlants' => fn ($query) => $query->where('status', 'aktif')->orderBy('baris_dari')->orderBy('id'),
        ])->orderBy('kode_meja')->get();
        $plants = Plant::with('benihItem')->orderBy('nama')->get();
        $recentActivities = PlantActivity::with(['user', 'batch'])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('tables.index', compact('batches', 'mejas', 'plants', 'recentActivities'));
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_semai' => ['required', 'date'],
            'nama' => ['nullable', 'string', 'max:60'],
            'catatan' => ['nullable', 'string', 'max:150'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.plant_id' => ['required', 'exists:plants,id'],
            'items.*.jumlah_butir' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.gram_dipakai' => ['nullable', 'numeric', 'min:0.01', 'max:100000'],
            'items.*.tempat_semai' => ['nullable', 'string', 'max:60'],
        ], [
            'tanggal_semai.required' => 'Tanggal semai wajib diisi.',
            'items.required' => 'Tambahkan minimal satu tanaman yang disemai.',
            'items.min' => 'Tambahkan minimal satu tanaman yang disemai.',
            'items.*.plant_id.required' => 'Pilih jenis tanaman.',
            'items.*.plant_id.exists' => 'Jenis tanaman tidak ditemukan.',
            'items.*.jumlah_butir.required' => 'Jumlah butir disemai wajib diisi.',
            'items.*.jumlah_butir.min' => 'Jumlah butir disemai minimal 1.',
            'items.*.gram_dipakai.numeric' => 'Pemakaian benih harus berupa angka gram.',
            'items.*.gram_dipakai.min' => 'Pemakaian benih minimal 0,01 gram.',
        ]);

        $batch = $this->service->createBatch($data, $request->user());

        return redirect()->route('tables.index')
            ->with('success', "Batch {$batch->nama} tersimpan. Stok benih sudah dipotong sesuai pemakaian gram tiap semai (default 0,25 gram).");
    }

    public function updateBatch(Request $request, PlantBatch $batch): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_semai' => ['required', 'date'],
            'nama' => ['nullable', 'string', 'max:60'],
            'catatan' => ['nullable', 'string', 'max:150'],
        ], [
            'tanggal_semai.required' => 'Tanggal semai wajib diisi.',
        ]);

        $batch = $this->service->updateBatch($batch, $data, $request->user());

        return redirect()->route('tables.index')
            ->with('success', "Batch {$batch->nama} diperbarui. Usia dihitung ulang dari tanggal semai {$batch->tanggal_semai->translatedFormat('d M Y')}.");
    }

    public function destroyBatch(Request $request, PlantBatch $batch): RedirectResponse
    {
        $nama = $batch->nama;
        $this->service->deleteBatch($batch, $request->user());

        return redirect()->route('tables.index')
            ->with('success', "Batch {$nama} dihapus. Stok benih semai yang belum ditanam dikembalikan sesuai gram yang tercatat.");
    }

    public function storeSemai(Request $request, PlantBatch $batch): RedirectResponse
    {
        $data = $request->validate([
            'plant_id' => ['required', 'exists:plants,id'],
            'jumlah_butir' => ['required', 'integer', 'min:1', 'max:100000'],
            'gram_dipakai' => ['nullable', 'numeric', 'min:0.01', 'max:100000'],
            'tempat_semai' => ['nullable', 'string', 'max:60'],
        ], [
            'plant_id.required' => 'Pilih jenis tanaman.',
            'jumlah_butir.required' => 'Jumlah butir disemai wajib diisi.',
            'jumlah_butir.min' => 'Jumlah butir disemai minimal 1.',
            'gram_dipakai.numeric' => 'Pemakaian benih harus berupa angka gram.',
            'gram_dipakai.min' => 'Pemakaian benih minimal 0,01 gram.',
        ]);

        $entry = $this->service->addSemai($batch, $data, $request->user());

        return back()->with('success', "Benih {$entry->nama_tanaman} {$entry->jumlah_butir} butir ditambahkan ke {$batch->nama}. Stok benih berkurang " . InventoryItem::formatStock($entry->gram_dipakai) . ' gram.');
    }

    public function updateSemai(Request $request, SemaiEntry $semai): RedirectResponse
    {
        $data = $request->validate([
            'jumlah_butir' => ['required', 'integer', 'min:1', 'max:100000'],
            'gram_dipakai' => ['nullable', 'numeric', 'min:0.01', 'max:100000'],
            'tempat_semai' => ['nullable', 'string', 'max:60'],
        ], [
            'jumlah_butir.required' => 'Jumlah butir disemai wajib diisi.',
            'jumlah_butir.min' => 'Jumlah butir disemai minimal 1.',
            'gram_dipakai.numeric' => 'Pemakaian benih harus berupa angka gram.',
            'gram_dipakai.min' => 'Pemakaian benih minimal 0,01 gram.',
        ]);

        $entry = $this->service->updateSemai($semai, $data, $request->user());

        return back()->with('success', "Semai {$entry->nama_tanaman} diperbarui menjadi {$entry->jumlah_butir} butir / " . InventoryItem::formatStock($entry->gram_dipakai) . ' gram. Stok benih dikoreksi bila pemakaian gram berubah.');
    }

    public function destroySemai(Request $request, SemaiEntry $semai): RedirectResponse
    {
        $nama = $semai->nama_tanaman;
        $butir = (int) $semai->jumlah_butir;
        $gram = InventoryItem::formatStock($semai->gram_dipakai ?? InventoryItem::GRAM_PER_SEMAI);
        $this->service->deleteSemai($semai, $request->user());

        return back()->with('success', "Semai {$nama} ({$butir} butir) dihapus. Stok benih dikembalikan {$gram} gram.");
    }

    public function plantSemai(Request $request, SemaiEntry $semai): RedirectResponse
    {
        $data = $request->validate([
            'planting_table_id' => ['required', 'exists:planting_tables,id'],
            'baris_dari' => ['required', 'integer', 'min:1', 'max:8'],
            'baris_sampai' => ['required', 'integer', 'min:1', 'max:8', 'gte:baris_dari'],
            'jumlah_hidup' => ['required', 'integer', 'min:0', 'max:100000'],
            'selesai' => ['nullable', 'boolean'],
            'tanggal_tanam' => ['nullable', 'date'],
        ], [
            'planting_table_id.required' => 'Pilih meja tujuan.',
            'baris_dari.required' => 'Baris awal wajib diisi.',
            'baris_dari.min' => 'Baris harus di antara 1 sampai 8.',
            'baris_dari.max' => 'Baris harus di antara 1 sampai 8.',
            'baris_sampai.required' => 'Baris akhir wajib diisi.',
            'baris_sampai.max' => 'Baris harus di antara 1 sampai 8.',
            'baris_sampai.gte' => 'Baris akhir tidak boleh lebih kecil dari baris awal.',
            'jumlah_hidup.required' => 'Jumlah hidup wajib diisi.',
            'jumlah_hidup.min' => 'Jumlah hidup minimal 0.',
        ]);

        $data['selesai'] = $request->boolean('selesai');
        $gagal = 0;
        if ($data['selesai']) {
            $gagal = max(0, $semai->sisa - (int) $data['jumlah_hidup']);
        }

        $plant = $this->service->plantSemai($semai, $data, $request->user());

        $pesan = $plant
            ? "{$plant->nama_tanaman} {$plant->jumlah_lubang} lubang ditanam di {$plant->lokasi} ({$plant->zona_ppm} PPM)."
            : "Semai {$semai->nama_tanaman} selesai.";

        if ($gagal > 0) {
            $pesan .= " {$gagal} butir dicatat gagal semai, stok benih tidak kembali.";
        }

        return back()->with('success', $pesan);
    }

    public function updatePlant(Request $request, BatchPlant $plant): RedirectResponse
    {
        $data = $request->validate([
            'planting_table_id' => ['required', 'exists:planting_tables,id'],
            'baris_dari' => ['required', 'integer', 'min:1', 'max:8'],
            'baris_sampai' => ['required', 'integer', 'min:1', 'max:8', 'gte:baris_dari'],
            'jumlah_lubang' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'planting_table_id.required' => 'Pilih meja.',
            'baris_dari.min' => 'Baris harus di antara 1 sampai 8.',
            'baris_dari.max' => 'Baris harus di antara 1 sampai 8.',
            'baris_sampai.gte' => 'Baris akhir tidak boleh lebih kecil dari baris awal.',
            'jumlah_lubang.required' => 'Jumlah lubang wajib diisi.',
            'jumlah_lubang.min' => 'Jumlah lubang minimal 1.',
        ]);

        $plant = $this->service->updatePlant($plant, $data, $request->user());

        return back()->with('success', "{$plant->nama_tanaman} diperbarui: {$plant->jumlah_lubang} lubang di {$plant->lokasi}.");
    }

    public function destroyPlant(Request $request, BatchPlant $plant): RedirectResponse
    {
        $nama = $plant->nama_tanaman;
        $this->service->deletePlant($plant, $request->user());

        return back()->with('success', "Tanaman {$nama} dihapus dari meja. Stok benih tidak berubah.");
    }

    public function movePlant(Request $request, BatchPlant $plant): RedirectResponse
    {
        $data = $request->validate([
            'planting_table_id' => ['required', 'exists:planting_tables,id'],
            'baris_dari' => ['required', 'integer', 'min:1', 'max:8'],
            'baris_sampai' => ['required', 'integer', 'min:1', 'max:8', 'gte:baris_dari'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'planting_table_id.required' => 'Pilih meja tujuan.',
            'baris_dari.min' => 'Baris harus di antara 1 sampai 8.',
            'baris_dari.max' => 'Baris harus di antara 1 sampai 8.',
            'baris_sampai.gte' => 'Baris akhir tidak boleh lebih kecil dari baris awal.',
            'jumlah.required' => 'Jumlah dipindah wajib diisi.',
            'jumlah.min' => 'Jumlah dipindah minimal 1 tanaman.',
        ]);

        $baru = $this->service->moveToPembesaran($plant, $data, $request->user());

        return back()->with('success', "{$baru->nama_tanaman} {$baru->jumlah_lubang} tanaman dipindah ke {$baru->lokasi} (1.250 PPM). Usia tetap mengikuti batch.");
    }

    public function harvestPlant(Request $request, BatchPlant $plant): RedirectResponse
    {
        $plant = $this->service->harvest($plant, $request->user());

        return back()->with('success', "Panen {$plant->nama_tanaman} {$plant->jumlah_lubang} lubang di {$plant->lokasi} berhasil dicatat.");
    }
}
