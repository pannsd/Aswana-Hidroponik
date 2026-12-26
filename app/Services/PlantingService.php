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

/**
 * Satu-satunya tempat stok benih & data tanam boleh berubah.
 *
 * Aturan:
 * - Stok benih dipotong saat SEMAI dicatat (bukan saat tanam ke meja).
 * - Stok kurang -> tolak, stok tidak berubah.
 * - Benih gagal semai tidak mengembalikan stok.
 * - Edit jumlah semai / hapus semai yang belum ditanam -> koreksi selisih + log.
 * - Pindah 750 -> 1.250, panen, dan hapus tanaman tidak menyentuh stok.
 */
class PlantingService
{
    /* ------------------------------------------------------------------ batch */

    public function defaultBatchName(): string
    {
        return PlantBatch::nextDefaultName();
    }

    /**
     * @param  array{tanggal_semai: string, nama?: ?string, catatan?: ?string, items: array<int, array{plant_id: int, jumlah_butir: int, tempat_semai?: ?string}>}  $data
     */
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

    /**
     * Hapus batch beserta seluruh isinya. Stok benih hanya dikembalikan untuk
     * bibit yang belum pernah ditanam ke meja (ditanam = 0).
     */
    public function deleteBatch(PlantBatch $batch, ?User $user = null): void
    {
        DB::transaction(function () use ($batch, $user) {
            $entries = $batch->semaiEntries()->with('plant')->get();

            foreach ($entries as $entry) {
                if ((int) $entry->jumlah_ditanam === 0) {
                    $this->restoreSeedStock(
                        $entry,
                        (int) $entry->jumlah_butir,
                        'Pembatalan semai (hapus batch)',
                        $user
                    );
                }
            }

            $batch->delete();
        });
    }

    /* ------------------------------------------------------------------ semai */

    /**
     * @param  array{plant_id: int, jumlah_butir: int, tempat_semai?: ?string}  $data
     */
    public function addSemai(PlantBatch $batch, array $data, ?User $user = null): SemaiEntry
    {
        return DB::transaction(function () use ($batch, $data, $user) {
            $plant = Plant::findOrFail($data['plant_id']);
            $butir = max(1, (int) $data['jumlah_butir']);

            $item = $this->lockBenihItem($plant);
            $this->assertStock($item, $butir, $plant->nama);

            $item->forceFill(['stock' => (int) $item->stock - $butir])->save();

            $log = $this->logStock(
                $item,
                $butir,
                'out',
                $batch->tanggal_semai?->toDateString() ?? now()->toDateString(),
                sprintf('Semai %s %d butir (%s)', $plant->nama, $butir, $batch->nama),
                sprintf('Semai %s · %s', $plant->nama, $batch->nama),
                $user
            );

            $entry = SemaiEntry::create([
                'plant_batch_id' => $batch->id,
                'plant_id' => $plant->id,
                'nama_tanaman' => $plant->nama,
                'jumlah_butir' => $butir,
                'jumlah_ditanam' => 0,
                'jumlah_gagal' => 0,
                'tempat_semai' => $this->nullableString($data['tempat_semai'] ?? null),
                'inventory_log_id' => $log->id,
            ]);

            $this->logActivity($batch, $plant->nama, 'semai', $butir, null, $entry->tempat_semai, 'Benih disemai; stok benih berkurang.', $user);

            return $entry->refresh();
        });
    }

    /**
     * Koreksi jumlah butir / tempat semai. Selisih jumlah butir menyesuaikan
     * stok benih (kurang -> potong lagi, lebih -> kembalikan).
     */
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

            $delta = $newButir - (int) $entry->jumlah_butir;

            if ($delta !== 0 && $entry->plant) {
                if ($delta > 0) {
                    $item = $this->lockBenihItem($entry->plant);
                    $this->assertStock($item, $delta, $entry->nama_tanaman);

                    $item->forceFill(['stock' => (int) $item->stock - $delta])->save();
                    $this->logStock(
                        $item,
                        $delta,
                        'out',
                        $entry->batch?->tanggal_semai?->toDateString() ?? now()->toDateString(),
                        sprintf('Koreksi semai %s +%d butir (%s)', $entry->nama_tanaman, $delta, $entry->batch?->nama),
                        sprintf('Koreksi semai %s · %s', $entry->nama_tanaman, $entry->batch?->nama),
                        $user
                    );
                } else {
                    $this->restoreSeedStock($entry, abs($delta), 'Koreksi semai', $user);
                }
            }

            $entry->update([
                'jumlah_butir' => $newButir,
                'tempat_semai' => $this->nullableString($data['tempat_semai'] ?? $entry->tempat_semai),
            ]);

            if ($delta !== 0) {
                $this->logActivity(
                    $entry->batch,
                    $entry->nama_tanaman,
                    'edit',
                    abs($delta),
                    null,
                    null,
                    sprintf('Koreksi jumlah semai menjadi %d butir.', $newButir),
                    $user
                );
            }

            return $entry->refresh();
        });
    }

    /**
     * Hapus entri semai. Hanya boleh jika belum ada yang ditanam ke meja;
     * stok benih dikembalikan penuh + log.
     */
    public function deleteSemai(SemaiEntry $entry, ?User $user = null): void
    {
        DB::transaction(function () use ($entry, $user) {
            $entry->refresh()->loadMissing(['plant', 'batch']);

            if ((int) $entry->jumlah_ditanam > 0) {
                throw ValidationException::withMessages([
                    'semai' => "{$entry->nama_tanaman} sudah ditanam ke meja. Hapus dulu tanaman di mejanya bila salah input.",
                ]);
            }

            $this->restoreSeedStock($entry, (int) $entry->jumlah_butir, 'Pembatalan semai', $user);

            $this->logActivity(
                $entry->batch,
                $entry->nama_tanaman,
                'hapus',
                (int) $entry->jumlah_butir,
                'Semai',
                null,
                'Entri semai dihapus; stok benih dikembalikan.',
                $user
            );

            $entry->delete();
        });
    }

    /**
     * Tanam bibit dari semai ke meja (750 PPM / langsung 1.250 PPM untuk Mint).
     * Tidak memotong stok benih lagi. Selisih yang gagal dicatat saat selesai.
     *
     * @param  array{planting_table_id: int, baris_dari: int, baris_sampai: int, jumlah_hidup: int, selesai?: bool, tanggal_tanam?: ?string}  $data
     */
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

            $jalur = $entry->plant?->jalur ?? 'pindah';
            $zona = $jalur === 'langsung_1250' ? BatchPlant::ZONA_PEMBESARAN : BatchPlant::ZONA_AWAL;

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

    /* ------------------------------------------------------------------ tanaman di meja */

    public function updatePlant(BatchPlant $plant, array $data, ?User $user = null): BatchPlant
    {
        return DB::transaction(function () use ($plant, $data, $user) {
            $plant->refresh()->loadMissing(['meja', 'plant', 'batch']);

            $meja = PlantingTable::findOrFail($data['planting_table_id'] ?? $plant->planting_table_id);
            [$dari, $sampai] = $this->normalizeBaris(
                $data['baris_dari'] ?? $plant->baris_dari,
                $data['baris_sampai'] ?? $plant->baris_sampai,
                'baris_dari'
            );

            $jumlah = max(1, (int) ($data['jumlah_lubang'] ?? $plant->jumlah_lubang));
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

    /**
     * Pindah 750 -> 1.250 PPM. Boleh sebagian; sisa tetap di Meja Awal sebagai
     * baris terpisah. Usia batch tidak direset dan stok tidak tersentuh.
     *
     * @param  array{planting_table_id: int, baris_dari: int, baris_sampai: int, jumlah: int}  $data
     */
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
            [$dari, $sampai] = $this->normalizeBaris($data['baris_dari'] ?? null, $data['baris_sampai'] ?? null, 'baris_dari');

            $jumlah = max(1, (int) ($data['jumlah'] ?? $plant->jumlah_lubang));

            if ($jumlah > (int) $plant->jumlah_lubang) {
                throw ValidationException::withMessages([
                    'jumlah' => "Jumlah dipindah melebihi jumlah tanaman di baris asal ({$plant->jumlah_lubang} tanaman).",
                ]);
            }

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
                'zona' => BatchPlant::ZONA_PEMBESARAN,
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

    /* ------------------------------------------------------------------ stok benih */

    /** Ambil (atau buat) item inventaris benih untuk tanaman ini. */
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
                'unit' => 'butir',
                'stock' => 0,
                'min_stock' => 0,
                'description' => 'Stok benih ' . $plant->nama . ' (dipotong otomatis saat semai).',
            ]);
        }

        $plant->forceFill(['benih_item_id' => $item->id])->save();
        $plant->setRelation('benihItem', $item);

        return $item;
    }

    private function assertStock(InventoryItem $item, int $butir, string $namaTanaman): void
    {
        if ((int) $item->stock < $butir) {
            $pesan = (int) $item->stock <= 0
                ? sprintf('Stok benih %s habis. Tidak bisa menyimpan semai.', $namaTanaman)
                : sprintf(
                    'Stok benih %s tidak cukup. Sisa %s %s, dibutuhkan %s %s. Tidak bisa menyimpan semai.',
                    $namaTanaman,
                    number_format((int) $item->stock, 0, ',', '.'),
                    $item->unit,
                    number_format($butir, 0, ',', '.'),
                    $item->unit
                );

            throw ValidationException::withMessages([
                'jumlah_butir' => $pesan,
            ]);
        }
    }

    private function restoreSeedStock(SemaiEntry $entry, int $butir, string $reason, ?User $user): void
    {
        if ($butir <= 0 || ! $entry->plant) {
            return;
        }

        $item = $this->lockBenihItem($entry->plant);
        $item->forceFill(['stock' => (int) $item->stock + $butir])->save();

        $this->logStock(
            $item,
            $butir,
            'in',
            $entry->batch?->tanggal_semai?->toDateString() ?? now()->toDateString(),
            sprintf('%s %s %d butir (%s)', $reason, $entry->nama_tanaman, $butir, $entry->batch?->nama),
            sprintf('Semai %s · %s', $entry->nama_tanaman, $entry->batch?->nama),
            $user
        );
    }

    private function logStock(
        InventoryItem $item,
        int $qty,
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

    /* ------------------------------------------------------------------ util */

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
