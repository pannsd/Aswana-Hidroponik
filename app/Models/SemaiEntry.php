<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SemaiEntry extends Model
{
    protected $fillable = [
        'plant_batch_id',
        'plant_id',
        'nama_tanaman',
        'jumlah_butir',
        'gram_dipakai',
        'jumlah_ditanam',
        'jumlah_gagal',
        'tempat_semai',
        'inventory_log_id',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_butir' => 'integer',
            'gram_dipakai' => 'float',
            'jumlah_ditanam' => 'integer',
            'jumlah_gagal' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PlantBatch::class, 'plant_batch_id');
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }

    public function batchPlants(): HasMany
    {
        return $this->hasMany(BatchPlant::class);
    }

    public function getSisaAttribute(): int
    {
        return max(0, $this->jumlah_butir - $this->jumlah_ditanam - $this->jumlah_gagal);
    }

    public function getSelesaiAttribute(): bool
    {
        return $this->sisa === 0;
    }

    public function getButuhPindahAttribute(): bool
    {
        return ($this->plant?->jalur) === 'pindah';
    }
}
