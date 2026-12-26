<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryLog;
use App\Models\NutritionUsage;
use App\Models\Tandon;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat stok Nutrisi A/B boleh berkurang karena pencatatan nutrisi.
 *
 * Aturan penting:
 * - Stok TIDAK pernah dipotong oleh jadwal/jam. Hanya saat petugas konfirmasi.
 * - Jumlah 200 ml hanya nilai awal di form, tidak pernah dipaksa di sini.
 * - Stok A dan B dicatat terpisah, walaupun pemakaiannya per tandon.
 */
class NutritionUsageService
{
    public const SKU_A = 'NTR-AB-A';
    public const SKU_B = 'NTR-AB-B';

    public const DEFAULT_DOSE = 200;

    public const ITEM_NAMES = [
        'A' => 'Nutrisi AB Mix A',
        'B' => 'Nutrisi AB Mix B',
    ];

    /**
     * Daftar item stok nutrisi (A & B). Item dibuat otomatis bila belum ada
     * supaya pencatatan tidak gagal hanya karena master barang belum diisi.
     *
     * @return array{A: InventoryItem, B: InventoryItem}
     */
    public function stockItems(): array
    {
        $items = InventoryItem::query()
            ->whereIn('sku', [self::SKU_A, self::SKU_B])
            ->get()
            ->keyBy('sku');

        return [
            'A' => $items->get(self::SKU_A) ?? $this->createItem(self::SKU_A, self::ITEM_NAMES['A']),
            'B' => $items->get(self::SKU_B) ?? $this->createItem(self::SKU_B, self::ITEM_NAMES['B']),
        ];
    }

    /**
     * Konfirmasi pemakaian nutrisi: stok A dan B langsung berkurang.
     */
    public function confirm(array $data, ?User $user = null): NutritionUsage
    {
        return DB::transaction(function () use ($data, $user) {
            $tandon = Tandon::findOrFail($data['tandon_id']);
            $stock = $this->lockStock();

            $this->guardDuplicate($tandon, $data);

            $doseA = max(0, (int) $data['dose_a']);
            $doseB = max(0, (int) $data['dose_b']);

            $this->assertEnough($stock['A'], $doseA, 'A');
            $this->assertEnough($stock['B'], $doseB, 'B');

            $usage = NutritionUsage::create([
                'tandon_id' => $tandon->id,
                'usage_date' => $data['usage_date'],
                'session' => $data['session'],
                'dose_a' => $doseA,
                'dose_b' => $doseB,
                'ppm_before' => $this->nullableInt($data['ppm_before'] ?? null),
                'ppm_after' => $this->nullableInt($data['ppm_after'] ?? null),
                'note' => $this->nullableString($data['note'] ?? null),
                'user_id' => $user?->id,
                'status' => 'confirmed',
            ]);

            $usage->setRelation('tandon', $tandon);

            $logA = $this->applyDose($stock['A'], $doseA, $usage, 'A', $user);
            $logB = $this->applyDose($stock['B'], $doseB, $usage, 'B', $user);

            $usage->forceFill([
                'inventory_log_a_id' => $logA?->id,
                'inventory_log_b_id' => $logB?->id,
            ])->save();

            return $usage->refresh();
        });
    }

    /**
     * Koreksi jumlah pada catatan yang sudah dikonfirmasi.
     * Stok hanya disesuaikan sebesar selisihnya, bukan dihitung ulang.
     */
    public function revise(NutritionUsage $usage, array $data, ?User $user = null): NutritionUsage
    {
        if ($usage->is_void) {
            throw ValidationException::withMessages([
                'dose_a' => 'Catatan ini sudah dibatalkan dan tidak bisa diubah.',
            ]);
        }

        return DB::transaction(function () use ($usage, $data, $user) {
            $usage->refresh()->loadMissing('tandon');

            $stock = $this->lockStock();

            $newA = max(0, (int) $data['dose_a']);
            $newB = max(0, (int) $data['dose_b']);
            $deltaA = $newA - $usage->dose_a;
            $deltaB = $newB - $usage->dose_b;

            if ($deltaA > 0) {
                $this->assertEnough($stock['A'], $deltaA, 'A');
            }

            if ($deltaB > 0) {
                $this->assertEnough($stock['B'], $deltaB, 'B');
            }

            $this->applyDelta($stock['A'], $deltaA, $usage, 'A', $user);
            $this->applyDelta($stock['B'], $deltaB, $usage, 'B', $user);

            $usage->forceFill([
                'dose_a' => $newA,
                'dose_b' => $newB,
                'ppm_before' => $this->nullableInt($data['ppm_before'] ?? null),
                'ppm_after' => $this->nullableInt($data['ppm_after'] ?? null),
                'note' => $this->nullableString($data['note'] ?? null),
            ])->save();

            return $usage->refresh();
        });
    }

    /**
     * Batalkan catatan: stok A dan B dikembalikan seperti sebelum dicatat.
     * Data tidak dihapus supaya jejaknya tetap ada di riwayat.
     */
    public function void(NutritionUsage $usage, ?User $user = null): NutritionUsage
    {
        if ($usage->is_void) {
            return $usage;
        }

        return DB::transaction(function () use ($usage, $user) {
            $usage->refresh()->loadMissing('tandon');

            $stock = $this->lockStock();

            $this->restoreStock($stock['A'], $usage->dose_a, $usage, 'A', $user);
            $this->restoreStock($stock['B'], $usage->dose_b, $usage, 'B', $user);

            $usage->forceFill([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $user?->id,
            ])->save();

            return $usage->refresh();
        });
    }

    /**
     * Total pemakaian A & B pada rentang tanggal (hanya yang dikonfirmasi).
     *
     * @return array{a: int, b: int}
     */
    public function totalsBetween(string $start, string $end, ?int $tandonId = null): array
    {
        $query = NutritionUsage::query()
            ->confirmed()
            ->whereBetween('usage_date', [$start, $end]);

        if ($tandonId) {
            $query->where('tandon_id', $tandonId);
        }

        return [
            'a' => (int) (clone $query)->sum('dose_a'),
            'b' => (int) (clone $query)->sum('dose_b'),
        ];
    }

    /* ------------------------------------------------------------------ */

    /**
     * @return array{A: InventoryItem, B: InventoryItem}
     */
    private function lockStock(): array
    {
        /** @var Collection<string, InventoryItem> $items */
        $items = InventoryItem::query()
            ->whereIn('sku', [self::SKU_A, self::SKU_B])
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('sku');

        return [
            'A' => $items->get(self::SKU_A) ?? $this->createItem(self::SKU_A, self::ITEM_NAMES['A']),
            'B' => $items->get(self::SKU_B) ?? $this->createItem(self::SKU_B, self::ITEM_NAMES['B']),
        ];
    }

    private function createItem(string $sku, string $name): InventoryItem
    {
        return InventoryItem::create([
            'name' => $name,
            'category' => 'nutrisi',
            'sku' => $sku,
            'unit' => 'ml',
            'stock' => 0,
            'min_stock' => 1000,
            'description' => 'Stok nutrisi AB Mix untuk pencatatan otomatis pemakaian tandon.',
        ]);
    }

    private function guardDuplicate(Tandon $tandon, array $data): void
    {
        $exists = NutritionUsage::query()
            ->where('tandon_id', $tandon->id)
            ->whereDate('usage_date', $data['usage_date'])
            ->where('session', $data['session'])
            ->where('status', 'confirmed')
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'session' => 'Sesi ini sudah dicatat untuk tandon tersebut. Koreksi catatan yang ada, atau batalkan dulu.',
            ]);
        }
    }

    private function assertEnough(InventoryItem $item, int $dose, string $letter): void
    {
        if ($dose <= 0) {
            return;
        }

        if ((int) $item->stock < $dose) {
            throw ValidationException::withMessages([
                'dose_' . strtolower($letter) => sprintf(
                    'Stok Nutrisi %s tidak cukup. Sisa %s %s, dibutuhkan %s %s.',
                    $letter,
                    number_format((int) $item->stock, 0, ',', '.'),
                    $item->unit,
                    number_format($dose, 0, ',', '.'),
                    $item->unit
                ),
            ]);
        }
    }

    private function applyDose(InventoryItem $item, int $dose, NutritionUsage $usage, string $letter, ?User $user): ?InventoryLog
    {
        if ($dose <= 0) {
            return null;
        }

        $item->forceFill(['stock' => max(0, (int) $item->stock - $dose)])->save();

        return InventoryLog::create([
            'inventory_item_id' => $item->id,
            'type' => 'out',
            'quantity' => $dose,
            'purchase_date' => $usage->usage_date,
            'note' => sprintf('Pemakaian nutrisi %s (catatan #%d)', $letter, $usage->id),
            'used_for' => $this->usageLabel($usage, $letter),
            'user_id' => $user?->id,
        ]);
    }

    private function applyDelta(InventoryItem $item, int $delta, NutritionUsage $usage, string $letter, ?User $user): void
    {
        if ($delta === 0) {
            return;
        }

        if ($delta > 0) {
            $this->applyDose($item, $delta, $usage, $letter, $user);

            return;
        }

        $this->restoreStock($item, abs($delta), $usage, $letter, $user, 'Koreksi catatan nutrisi');
    }

    private function restoreStock(
        InventoryItem $item,
        int $dose,
        NutritionUsage $usage,
        string $letter,
        ?User $user,
        string $reason = 'Pembatalan catatan nutrisi'
    ): void {
        if ($dose <= 0) {
            return;
        }

        $item->forceFill(['stock' => (int) $item->stock + $dose])->save();

        InventoryLog::create([
            'inventory_item_id' => $item->id,
            'type' => 'in',
            'quantity' => $dose,
            'purchase_date' => $usage->usage_date,
            'note' => sprintf('%s %s (catatan #%d)', $reason, $letter, $usage->id),
            'used_for' => $this->usageLabel($usage, $letter),
            'user_id' => $user?->id,
        ]);
    }

    private function usageLabel(NutritionUsage $usage, string $letter): string
    {
        $tandon = $usage->tandon?->name ?? 'Tandon';

        return sprintf('Nutrisi %s · %s · %s', $letter, $tandon, $usage->sessionLabel);
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return max(0, (int) $value);
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
