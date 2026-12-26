<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantActivity extends Model
{
    public const TIPE = [
        'semai' => 'Semai',
        'tanam' => 'Tanam ke meja',
        'pindah' => 'Pindah ke 1.250 PPM',
        'panen' => 'Panen',
        'hapus' => 'Hapus',
        'edit' => 'Edit',
    ];

    protected $fillable = [
        'plant_batch_id',
        'nama_tanaman',
        'tipe',
        'jumlah',
        'dari',
        'ke',
        'keterangan',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PlantBatch::class, 'plant_batch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTipeLabelAttribute(): string
    {
        return self::TIPE[$this->tipe] ?? ucfirst($this->tipe);
    }
}
