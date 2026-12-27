<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Plant extends Model
{
    protected $fillable = ['nama', 'jalur', 'benih_item_id'];

    protected function casts(): array
    {
        return [
            'benih_item_id' => 'integer',
        ];
    }

    public function benihItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'benih_item_id');
    }

    public function butuhPindah(): bool
    {
        return $this->jalur === 'pindah';
    }

    public function langsungPembesaran(): bool
    {
        return $this->jalur === 'langsung_1250';
    }

    public function getJalurLabelAttribute(): string
    {
        return match ($this->jalur) {
            'tetap_750' => 'Tetap 750 PPM',
            'langsung_1250' => 'Langsung 1.250 PPM',
            default => '750 → pindah 1.250 PPM',
        };
    }

    public static function jalurLabel(string $jalur): string
    {
        return match ($jalur) {
            'tetap_750' => 'Tetap 750 PPM',
            'langsung_1250' => 'Langsung 1.250 PPM',
            default => '750 → pindah 1.250 PPM',
        };
    }

    /**
     * Pastikan setiap item inventaris kategori benih punya master tanaman
     * agar muncul di pilihan semai Data Tanam.
     */
    public static function syncFromBenihItems(): void
    {
        $items = InventoryItem::query()
            ->where('category', 'benih')
            ->whereNotIn('id', self::query()->whereNotNull('benih_item_id')->select('benih_item_id'))
            ->get();

        foreach ($items as $item) {
            $nama = Str::title(trim((string) preg_replace('/^benih\s+/i', '', trim((string) $item->name))));

            if ($nama === '') {
                $nama = Str::title(trim((string) $item->name));
            }

            if ($nama === '') {
                continue;
            }

            $plant = self::query()
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
                ->first();

            if ($plant) {
                if (! $plant->benih_item_id) {
                    $plant->forceFill(['benih_item_id' => $item->id])->save();
                }

                continue;
            }

            self::create([
                'nama' => $nama,
                'jalur' => 'pindah',
                'benih_item_id' => $item->id,
            ]);
        }
    }
}
