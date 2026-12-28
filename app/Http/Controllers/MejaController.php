<?php

namespace App\Http\Controllers;

use App\Models\BatchPlant;
use App\Models\PlantingTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MejaController extends Controller
{
    public function index(): View
    {
        $mejas = PlantingTable::with(['batchPlants.batch'])
            ->withCount([
                'batchPlants as aktif' => fn ($query) => $query->where('status', 'aktif'),
            ])
            ->orderBy('kode_meja')
            ->get();

        return view('meja.index', compact('mejas'));
    }

    public function create(): View
    {
        $next = PlantingTable::formatKodeMeja((string) (PlantingTable::count() + 1));

        return view('meja.create', compact('next'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'kode_meja' => PlantingTable::formatKodeMeja($request->input('kode_meja')),
        ]);

        $validated = $request->validate([
            'kode_meja' => ['required', 'string', 'max:50', 'unique:planting_tables,kode_meja'],
            'keterangan' => ['nullable', 'string', 'max:100'],
            'zona' => ['nullable', Rule::in([PlantingTable::ZONA_AWAL, PlantingTable::ZONA_PEMBESARAN])],
        ], [
            'kode_meja.required' => 'Kode meja wajib diisi.',
            'kode_meja.unique' => 'Kode meja sudah digunakan.',
            'zona.in' => 'Zona PPM tidak valid.',
        ]);

        $meja = PlantingTable::create([
            'kode_meja' => $validated['kode_meja'],
            'keterangan' => $validated['keterangan'] ?? null,
            'kapasitas_lubang' => BatchPlant::KAPASITAS_MEJA,
            'jumlah_baris' => BatchPlant::BARIS_MAKS,
            'zona' => $validated['zona'] ?? PlantingTable::ZONA_AWAL,
        ]);

        return redirect()->route('meja.index')
            ->with('success', "{$meja->label} ({$meja->zona_label}) ditambahkan (8 baris × 40 lubang).");
    }

    public function edit(PlantingTable $meja): View
    {
        return view('meja.edit', compact('meja'));
    }

    public function update(Request $request, PlantingTable $meja): RedirectResponse
    {
        $request->merge([
            'kode_meja' => PlantingTable::formatKodeMeja($request->input('kode_meja')),
        ]);

        $validated = $request->validate([
            'kode_meja' => [
                'required',
                'string',
                'max:50',
                Rule::unique('planting_tables', 'kode_meja')->ignore($meja->id),
            ],
            'keterangan' => ['nullable', 'string', 'max:100'],
            'zona' => ['nullable', Rule::in([PlantingTable::ZONA_AWAL, PlantingTable::ZONA_PEMBESARAN])],
        ], [
            'kode_meja.required' => 'Kode meja wajib diisi.',
            'kode_meja.unique' => 'Kode meja sudah digunakan.',
            'zona.in' => 'Zona PPM tidak valid.',
        ]);

        $zonaLama = $meja->zona;
        $zonaBaru = $validated['zona'] ?? $zonaLama;

        if ($zonaBaru !== $zonaLama) {
            $aktif = $meja->batchPlants()->where('status', 'aktif')->count();

            if ($aktif > 0) {
                throw ValidationException::withMessages([
                    'zona' => "{$meja->label} masih berisi {$aktif} tanaman aktif. Pindahkan atau panen dulu sebelum mengubah zona PPM.",
                ]);
            }
        }

        $meja->update([
            'kode_meja' => $validated['kode_meja'],
            'keterangan' => $validated['keterangan'] ?? null,
            'zona' => $zonaBaru,
        ]);

        if ($zonaBaru !== $zonaLama) {
            $meja->batchPlants()->update(['zona' => $zonaBaru]);
        }

        return redirect()->route('meja.index')
            ->with('success', "{$meja->label} ({$meja->zona_label}) diperbarui.");
    }

    public function destroy(PlantingTable $meja): RedirectResponse
    {
        $aktif = $meja->batchPlants()->where('status', 'aktif')->count();

        if ($aktif > 0) {
            return back()->with(
                'error',
                "{$meja->label} masih memiliki {$aktif} tanaman aktif. Panen atau hapus dulu tanamannya."
            );
        }

        $label = $meja->label;
        $meja->delete();

        return redirect()->route('meja.index')
            ->with('success', "{$label} dihapus.");
    }
}
