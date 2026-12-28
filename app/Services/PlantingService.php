<?php

namespace App\Services;

use App\Models\BatchPlant;
use App\Models\InventoryItem;
use App\Models\InventoryLog;
use App\Models\Plant;
use App\Models\PlantActivity;
use App\Models\PlantBatch;
use App\Models\PlantingTable;
use App\Models\SemaiEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlantingService
{
    public function defaultBatchName(): string
    {
        return PlantBatch::nextDefaultName();
    }

    public function createBatch(array $data, ?User $user = null): PlantBatch
    {
        return DB::transaction(function () use ($data, $user) {
            $nama = trim((string) ($data['nama'] ?? ''));
            if ($nama === '') {
                $nama = $this->defaultBatchName();
            }

            $batch = PlantBatch::create([
                'nama' => $nama,
                'tanggal_semai' => $data['tanggal_semai'],
                'catatan' => $this->nullableString($data['catatan'] ?? null),
                'user_id' => $user?->id,
            ]);

            foreach ($data['items'] ?? [] as $item) {
                $this->addSemai($batch, $item, $user);
            }

            return $batch->refresh();
        });
    }

    public function updateBatch(PlantBatch $batch, array $data, ?User $user = null): PlantBatch
    {
        $nama = trim((string) ($data['nama'] ?? ''));
        if ($nama === '') {
            $nama = $batch->nama;
        }

        $batch->update([
            'nama' => $nama,
            'tanggal_semai' => $data['tanggal_semai'] ?? $batch->tanggal_semai,
            'catatan' => $this->nullableString($data['catatan'] ?? null),
        ]);

        return $batch->refresh();
    }

    public function deleteBatch(PlantBatch $batch, ?User $user = null): void
    {
        DB::transaction(function () use ($batch, $user) {
            $entries = $batch->semaiEntries()->with('plant')->get();

            foreach ($entries as $entry) {
                if ((int) $entry->jumlah_ditanam === 0) {
                    $this->restoreSeedStock($entry, $this->entryGram($entry), 'Pembatalan semai (hapus batch)', $user);
                }
            }

            $batch->delete();
        });
    }

    public function addSemai(PlantBatch $batch, array $data, ?User $user = null): SemaiEntry
    {
        return DB::transaction(function () use ($batch, $data, $user) {
            $plant = Plant::findOrFail($data['plant_id']);
            $butir = max(1, (int) $data['jumlah_butir']);

            $gram = $this->normalizeGram($data['gram_dipakai'] ?? null);

            $item = $this->lockBenihItem($plant);
            $this->assertStock($item, $gram, $plant->nama);

            $item->forceFill(['stock' => round((float) $item->stock - $gram, 2)])->save();

            $log = $this->logStock(
                $item,
                $gram,
                'out',
                $batch->tanggal_semai?->toDateString() ?? now()->toDateString(),
                sprintf(
                    'Semai %s %d butir - %s gram (%s)',
                    $plant->nama,
                    $butir,
                    InventoryItem::formatStock($gram),
                    $batch->nama
                ),
                sprintf('Semai %s · %s', $plant->nama, $batch->nama),
                $user
            );

            $entry = SemaiEntry::create([
                'plant_batch_id' => $batch->id,
                'plant_id' => $plant->id,
                'nama_tanaman' => $plant->nama,
                'jumlah_butir' => $butir,
                'gram_dipakai' => $gram,
                'jumlah_ditanam' => 0,
                'jumlah_gagal' => 0,
                'tempat_semai' => $this->nullableString($data['tempat_semai'] ?? null),
                'inventory_log_id' => $log->id,
            ]);

            $this->logActivity(
                $batch,
                $plant->nama,
                'semai',
                $butir,
                null,
                $entry->tempat_semai,
                sprintf('Benih disemai; stok benih berkurang %s gram.', InventoryItem::formatStock($gram)),
                $user
            );

            return $entry->refresh();
        });
    }

    public function updateSemai(SemaiEntry $entry, array $data, ?User $user = null): SemaiEntry
    {
        return DB::transaction(function () use ($entry, $data, $user) {
            $entry->refresh()->loadMissing(['plant', 'batch']);

            $terpakai = (int) $entry->jumlah_ditanam + (int) $entry->jumlah_gagal;
            $newButir = max(1, (int) ($data['jumlah_butir'] ?? $entry->jumlah_butir));

            if ($newButir < $terpakai) {
                throw ValidationException::withMessages([
                    'jumlah_butir' => "Jumlah butir tidak boleh kurang dari yang sudah ditanam/gagal ({$terpakai} butir).",
                ]);
            }

            $oldGram = $this->entryGram($entry);
            $newGram = array_key_exists('gram_dipakai', $data)
                && $data['gram_dipakai'] !== null
                && $data['gram_dipakai'] !== ''
                    ? $this->normalizeGram($data['gram_dipakai'])
                    : $oldGram;
            $deltaGram = round($newGram - $oldGram, 2);

            if (abs($deltaGram) > 0.00001 && $entry->plant) {
                if ($deltaGram > 0) {
                    $item = $this->lockBenihItem($entry->plant);
                    $this->assertStock($item, $deltaGram, $entry->nama_tanaman);
                    $item->forceFill(['stock' => round((float) $item->stock - $deltaGram, 2)])->save();
                    $this->logStock(
                        $item,
                        $deltaGram,
                        'out',
                        $entry->batch?->tanggal_semai?->toDateString() ?? now()->toDateString(),
                        sprintf(
                            'Koreksi semai %s +%s gram (%s)',
                            $entry->nama_tanaman,
                            InventoryItem::formatStock($deltaGram),
                            $entry->batch?->nama
                        ),
                        sprintf('Koreksi semai %s · %s', $entry->nama_tanaman, $entry->batch?->nama),
                        $user
                    );
                } else {
                    $this->restoreSeedStock($entry, abs($deltaGram), 'Koreksi semai', $user);
                }
            }

            $delta = $newButir - (int) $entry->jumlah_butir;

            $entry->update([
                'jumlah_butir' => $newButir,
                'gram_dipakai' => $newGram,
                'tempat_semai' => $this->nullableString($data['tempat_semai'] ?? $entry->tempat_semai),
            ]);

            if ($delta !== 0 || abs($deltaGram) > 0.00001) {
                $pesan = abs($deltaGram) > 0.00001
                    ? sprintf(
                        'Koreksi semai menjadi %d butir / %s gram; stok benih disesuaikan.',
                        $newButir,
                        InventoryItem::formatStock($newGram)
                    )
                    : sprintf('Koreksi jumlah semai menjadi %d butir; stok benih tetap.', $newButir);

                $this->logActivity(
                    $entry->batch,
                    $entry->nama_tanaman,
                    'edit',
                    abs($delta) > 0 ? abs($delta) : (int) $newButir,
                    null,
                    null,
                    $pesan,
                    $user
                );
            }

            return $entry->refresh();
        });
    }

    public function deleteSemai(SemaiEntry $entry, ?User $user = null): void
    {
        DB::transaction(function () use ($entry, $user) {
            $entry->refresh()->loadMissing(['plant', 'batch']);

            if ((int) $entry->jumlah_ditanam > 0) {
                throw ValidationException::withMessages([
                    'semai' => "{$entry->nama_tanaman} sudah ditanam ke meja. Hapus dulu tanaman di mejanya bila salah input.",
                ]);
            }

            $gram = $this->entryGram($entry);
            $this->restoreSeedStock($entry, $gram, 'Pembatalan semai', $user);

            $this->logActivity(
                $entry->batch,
                $entry->nama_tanaman,
                'hapus',
                (int) $entry->jumlah_butir,
                'Semai',
                null,
                sprintf('Entri semai dihapus (salah input); stok benih dikembalikan %s gram.', InventoryItem::formatStock($gram)),
                $user
            );

            $entry->delete();
        });
    }

    public function plantSemai(SemaiEntry $entry, array $data, ?User $user = null): ?BatchPlant
    {
        return DB::transaction(function () use ($entry, $data, $user) {
            $entry->refresh()->loadMissing(['plant', 'batch']);

            $sisa = $entry->sisa;
            if ($sisa <= 0) {
                throw ValidationException::withMessages([
                    'jumlah_hidup' => 'Semai ini sudah selesai ditanam.',
                ]);
            }

            $meja = PlantingTable::findOrFail($data['planting_table_id']);
            $jalur = $entry->plant?->jalur ?? 'pindah';
            $zona = $jalur === 'langsung_1250'
                ? BatchPlant::ZONA_PEMBESARAN
                : BatchPlant::ZONA_AWAL;

            if ($meja->zona !== $zona) {
                throw ValidationException::withMessages([
                    'planting_table_id' => $zona === BatchPlant::ZONA_PEMBESARAN
                        ? "{$meja->label} adalah {$meja->zona_nama} ({$meja->zona_label}). {$entry->nama_tanaman} harus ditanam di meja 1.250 PPM."
                        : "{$meja->label} adalah {$meja->zona_nama} ({$meja->zona_label}). {$entry->nama_tanaman} harus ditanam di meja 750 PPM.",
                ]);
            }

            [$dari, $sampai] = $this->normalizeBaris($data['baris_dari'] ?? null, $data['baris_sampai'] ?? null, 'baris_dari');

            $hidup = max(0, (int) ($data['jumlah_hidup'] ?? 0));
            $selesai = (bool) ($data['selesai'] ?? true);

            if ($hidup > $sisa) {
                throw ValidationException::withMessages([
                    'jumlah_hidup' => "Jumlah hidup melebihi sisa bibit di semai ({$sisa} butir).",
                ]);
            }

            if ($hidup === 0 && ! $selesai) {
                throw ValidationException::withMessages([
                    'jumlah_hidup' => 'Isi jumlah hidup minimal 1, atau tandai sisa sebagai gagal semai.',
                ]);
            }

            if ($hidup > 0) {
                $this->assertBarisTersedia($meja, $dari, $sampai);
                $this->assertKapasitasBaris($dari, $sampai, $hidup, 'jumlah_hidup');
            }

            $gagal = $selesai ? ($sisa - $hidup) : 0;

            $entry->forceFill([
                'jumlah_ditanam' => (int) $entry->jumlah_ditanam + $hidup,
                'jumlah_gagal' => (int) $entry->jumlah_gagal + $gagal,
            ])->save();

            if ($gagal > 0) {
                $this->logActivity(
                    $entry->batch,
                    $entry->nama_tanaman,
                    'edit',
                    $gagal,
                    'Semai',
                    null,
                    sprintf('Gagal semai %d butir (tidak kembali ke stok).', $gagal),
                    $user
                );
            }

            if ($hidup <= 0) {
                return null;
            }

            $plant = BatchPlant::create([
                'plant_batch_id' => $entry->plant_batch_id,
                'semai_entry_id' => $entry->id,
                'plant_id' => $entry->plant_id,
                'planting_table_id' => $meja->id,
                'nama_tanaman' => $entry->nama_tanaman,
                'zona' => $zona,
                'baris_dari' => $dari,
                'baris_sampai' => $sampai,
                'jumlah_lubang' => $hidup,
                'status' => 'aktif',
                'tanggal_tanam' => $data['tanggal_tanam'] ?? now()->toDateString(),
            ]);

            $plant->setRelation('meja', $meja);

            $this->logActivity(
                $entry->batch,
                $entry->nama_tanaman,
                'tanam',
                $hidup,
                'Semai' . ($entry->tempat_semai ? ' · ' . $entry->tempat_semai : ''),
                $plant->lokasi . ' · ' . $plant->zona_ppm . ' PPM',
                sprintf('%d butir disemai → %d lubang hidup.', $entry->jumlah_butir, $hidup),
                $user
            );

            return $plant;
        });
    }

    public function updatePlant(BatchPlant $plant, array $data, ?User $user = null): BatchPlant
    {
        return DB::transaction(function () use ($plant, $data, $user) {
            $plant->refresh()->loadMissing(['meja', 'plant', 'batch']);

            $meja = PlantingTable::findOrFail($data['planting_table_id'] ?? $plant->planting_table_id);

            if ($meja->zona !== $plant->zona) {
                throw ValidationException::withMessages([
                    'planting_table_id' => "{$plant->nama_tanaman} berada di zona {$plant->zona_ppm} PPM. Pilih meja dengan zona yang sama.",
                ]);
            }

            [$dari, $sampai] = $this->normalizeBaris(
                $data['baris_dari'] ?? $plant->baris_dari,
                $data['baris_sampai'] ?? $plant->baris_sampai,
                'baris_dari'
            );

            $jumlah = max(1, (int) ($data['jumlah_lubang'] ?? $plant->jumlah_lubang));

            if ($plant->isAktif()) {
                $this->assertBarisTersedia($meja, $dari, $sampai, $plant->id);
            }

            $this->assertKapasitasBaris($dari, $sampai, $jumlah, 'jumlah_lubang');

            $lama = $plant->lokasi . ' (' . $plant->jumlah_lubang . ' lubang)';

            $plant->update([
                'planting_table_id' => $meja->id,
                'baris_dari' => $dari,
                'baris_sampai' => $sampai,
                'jumlah_lubang' => $jumlah,
            ]);

            $plant->setRelation('meja', $meja);

            $this->logActivity(
                $plant->batch,
                $plant->nama_tanaman,
                'edit',
                $jumlah,
                $lama,
                $plant->lokasi . ' (' . $jumlah . ' lubang)',
                'Data tanaman di meja dikoreksi. Stok benih tidak berubah.',
                $user
            );

            return $plant->refresh();
        });
    }

    public function deletePlant(BatchPlant $plant, ?User $user = null): void
    {
        DB::transaction(function () use ($plant, $user) {
            $plant->refresh()->loadMissing(['meja', 'batch']);

            $this->logActivity(
                $plant->batch,
                $plant->nama_tanaman,
                'hapus',
                (int) $plant->jumlah_lubang,
                $plant->lokasi . ' · ' . $plant->zona_ppm . ' PPM',
                null,
                'Tanaman dihapus dari meja. Stok benih tidak berubah.',
                $user
            );

            $plant->delete();
        });
    }

    public function moveToPembesaran(BatchPlant $plant, array $data, ?User $user = null): BatchPlant
    {
        return DB::transaction(function () use ($plant, $data, $user) {
            $plant->refresh()->loadMissing(['meja', 'plant', 'batch']);

            if ($plant->zona !== BatchPlant::ZONA_AWAL) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Tanaman ini sudah berada di Meja Pembesaran (1.250 PPM).',
                ]);
            }

            if (! $plant->butuh_pindah) {
                throw ValidationException::withMessages([
                    'jumlah' => "{$plant->nama_tanaman} tidak perlu dipindah (jalurnya tetap di zona ini).",
                ]);
            }

            if (! $plant->isAktif()) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Tanaman ini sudah dipanen.',
                ]);
            }

            $meja = PlantingTable::findOrFail($data['planting_table_id']);

            if ($meja->zona !== BatchPlant::ZONA_PEMBESARAN) {
                throw ValidationException::withMessages([
                    'planting_table_id' => "{$meja->label} adalah {$meja->zona_nama} ({$meja->zona_label}). Pilih meja tujuan dengan zona 1.250 PPM.",
                ]);
            }

            [$dari, $sampai] = $this->normalizeBaris($data['baris_dari'] ?? null, $data['baris_sampai'] ?? null, 'baris_dari');

            $jumlah = max(1, (int) ($data['jumlah'] ?? $plant->jumlah_lubang));

            if ($jumlah > (int) $plant->jumlah_lubang) {
                throw ValidationException::withMessages([
                    'jumlah' => "Jumlah dipindah melebihi jumlah tanaman di baris asal ({$plant->jumlah_lubang} tanaman).",
                ]);
            }

            $this->assertBarisTersedia($meja, $dari, $sampai);
            $this->assertKapasitasBaris($dari, $sampai, $jumlah, 'jumlah');

            $asal = $plant->lokasi;
            $asalLengkap = $asal . ' · 750 PPM';

            if ($jumlah >= (int) $plant->jumlah_lubang) {
                $plant->delete();
            } else {
                $plant->update(['jumlah_lubang' => (int) $plant->jumlah_lubang - $jumlah]);
            }

            $baru = BatchPlant::create([
                'plant_batch_id' => $plant->plant_batch_id,
                'semai_entry_id' => $plant->semai_entry_id,
                'plant_id' => $plant->plant_id,
                'planting_table_id' => $meja->id,
                'nama_tanaman' => $plant->nama_tanaman,
                'zona' => $meja->zona,
                'baris_dari' => $dari,
                'baris_sampai' => $sampai,
                'jumlah_lubang' => $jumlah,
                'status' => 'aktif',
                'tanggal_tanam' => $plant->tanggal_tanam->toDateString(),
            ]);

            $baru->setRelation('meja', $meja);

            $this->logActivity(
                $plant->batch,
                $plant->nama_tanaman,
                'pindah',
                $jumlah,
                $asalLengkap,
                $baru->lokasi . ' · 1.250 PPM',
                'Pindah manual; usia tetap mengikuti tanggal semai batch.',
                $user
            );

            return $baru;
        });
    }

    public function harvest(BatchPlant $plant, ?User $user = null): BatchPlant
    {
        if (! $plant->isAktif()) {
            throw ValidationException::withMessages([
                'plant' => 'Tanaman ini sudah tercatat panen.',
            ]);
        }

        $plant->refresh()->loadMissing(['meja', 'batch']);

        $plant->update([
            'status' => 'panen',
            'tanggal_panen' => now()->toDateString(),
        ]);

        $this->logActivity(
            $plant->batch,
            $plant->nama_tanaman,
            'panen',
            (int) $plant->jumlah_lubang,
            $plant->lokasi . ' · ' . $plant->zona_ppm . ' PPM',
            null,
            'Panen manual dicatat.',
            $user
        );

        return $plant->refresh();
    }

    public function ensureBenihItem(Plant $plant): InventoryItem
    {
        if ($plant->benih_item_id) {
            $item = InventoryItem::find($plant->benih_item_id);
            if ($item) {
                return $item;
            }
        }

        $item = $this->lockBenihItem($plant);

        return $item;
    }

    private function lockBenihItem(Plant $plant): InventoryItem
    {
        if ($plant->benih_item_id) {
            $existing = InventoryItem::whereKey($plant->benih_item_id)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }
        }

        $sku = 'BENIH-' . strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $plant->nama));
        $item = InventoryItem::where('sku', $sku)->lockForUpdate()->first();

        if (! $item) {
            $item = InventoryItem::create([
                'name' => 'Benih ' . $plant->nama,
                'category' => 'benih',
                'sku' => $sku,
                'unit' => 'gram',
                'stock' => 0,
                'min_stock' => 0,
                'description' => 'Stok benih ' . $plant->nama . ' (dipotong otomatis saat semai).',
            ]);
        }

        $plant->forceFill(['benih_item_id' => $item->id])->save();
        $plant->setRelation('benihItem', $item);

        return $item;
    }

    private function assertStock(InventoryItem $item, float $gram, string $namaTanaman): void
    {
        if (round((float) $item->stock, 2) < round($gram, 2)) {
            $pesan = (float) $item->stock <= 0
                ? sprintf('Stok benih %s habis. Tidak bisa menyimpan semai.', $namaTanaman)
                : sprintf(
                    'Stok benih %s tidak cukup. Sisa %s gram, dibutuhkan %s gram. Tidak bisa menyimpan semai.',
                    $namaTanaman,
                    InventoryItem::formatStock($item->stock),
                    InventoryItem::formatStock($gram)
                );

            throw ValidationException::withMessages([
                'gram_dipakai' => $pesan,
            ]);
        }
    }

    private function entryGram(SemaiEntry $entry): float
    {
        $gram = round((float) ($entry->gram_dipakai ?? 0), 2);

        return $gram > 0 ? $gram : InventoryItem::GRAM_PER_SEMAI;
    }

    private function normalizeGram(mixed $value): float
    {
        if ($value === null || $value === '') {
            return InventoryItem::GRAM_PER_SEMAI;
        }

        $gram = round((float) $value, 2);

        if ($gram < 0.01 || $gram > 100000) {
            throw ValidationException::withMessages([
                'gram_dipakai' => 'Pemakaian benih harus antara 0,01 sampai 100.000 gram.',
            ]);
        }

        return $gram;
    }

    private function restoreSeedStock(SemaiEntry $entry, float $gram, string $reason, ?User $user): void
    {
        if ($gram <= 0 || ! $entry->plant) {
            return;
        }

        $gram = round($gram, 2);
        $item = $this->lockBenihItem($entry->plant);
        $item->forceFill(['stock' => round((float) $item->stock + $gram, 2)])->save();

        $this->logStock(
            $item,
            $gram,
            'in',
            $entry->batch?->tanggal_semai?->toDateString() ?? now()->toDateString(),
            sprintf(
                '%s %s %d butir + %s gram (%s)',
                $reason,
                $entry->nama_tanaman,
                (int) $entry->jumlah_butir,
                InventoryItem::formatStock($gram),
                $entry->batch?->nama
            ),
            sprintf('Semai %s · %s', $entry->nama_tanaman, $entry->batch?->nama),
            $user
        );
    }

    private function logStock(
        InventoryItem $item,
        float $qty,
        string $type,
        string $date,
        string $note,
        string $usedFor,
        ?User $user
    ): InventoryLog {
        return InventoryLog::create([
            'inventory_item_id' => $item->id,
            'type' => $type,
            'quantity' => $qty,
            'purchase_date' => $date,
            'note' => $note,
            'used_for' => $usedFor,
            'user_id' => $user?->id,
        ]);
    }

    private function assertBarisTersedia(PlantingTable $meja, int $dari, int $sampai, ?int $ignorePlantId = null): void
    {
        $bentrok = BatchPlant::query()
            ->where('planting_table_id', $meja->id)
            ->where('status', 'aktif')
            ->when($ignorePlantId, fn ($query) => $query->where('id', '!=', $ignorePlantId))
            ->where('baris_dari', '<=', $sampai)
            ->where('baris_sampai', '>=', $dari)
            ->orderBy('baris_dari')
            ->orderBy('id')
            ->first();

        if (! $bentrok) {
            return;
        }

        $awal = max($dari, (int) $bentrok->baris_dari);
        $akhir = min($sampai, (int) $bentrok->baris_sampai);
        $label = $awal === $akhir ? "baris {$awal}" : "baris {$awal}–{$akhir}";

        throw ValidationException::withMessages([
            'baris_dari' => "{$meja->label} {$label} sudah terisi {$bentrok->nama_tanaman}. Pilih baris yang masih kosong.",
        ]);
    }

    private function assertKapasitasBaris(int $dari, int $sampai, int $jumlah, string $errorKey): void
    {
        $kapasitas = BatchPlant::kapasitasBaris($dari, $sampai);

        if ($jumlah <= $kapasitas) {
            return;
        }

        $label = $dari === $sampai ? "baris {$dari}" : "baris {$dari}–{$sampai}";

        throw ValidationException::withMessages([
            $errorKey => "Kapasitas {$label} maksimal {$kapasitas} lubang (" . BatchPlant::LUBANG_PER_BARIS . ' lubang per baris).',
        ]);
    }

    private function normalizeBaris(mixed $dari, mixed $sampai, string $errorKey): array
    {
        $dari = (int) $dari;
        $sampai = (int) ($sampai ?: $dari);

        if ($dari < 1 || $dari > BatchPlant::BARIS_MAKS || $sampai < 1 || $sampai > BatchPlant::BARIS_MAKS) {
            throw ValidationException::withMessages([
                $errorKey => 'Baris harus di antara 1 sampai 8.',
            ]);
        }

        if ($dari > $sampai) {
            throw ValidationException::withMessages([
                $errorKey => 'Baris awal tidak boleh lebih besar dari baris akhir.',
            ]);
        }

        return [$dari, $sampai];
    }

    private function logActivity(
        ?PlantBatch $batch,
        string $namaTanaman,
        string $tipe,
        int $jumlah,
        ?string $dari,
        ?string $ke,
        ?string $keterangan,
        ?User $user
    ): void {
        if (! $batch) {
            return;
        }

        PlantActivity::create([
            'plant_batch_id' => $batch->id,
            'nama_tanaman' => $namaTanaman,
            'tipe' => $tipe,
            'jumlah' => $jumlah,
            'dari' => $dari,
            'ke' => $ke,
            'keterangan' => $keterangan,
            'user_id' => $user?->id,
        ]);
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
