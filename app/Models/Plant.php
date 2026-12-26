<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
