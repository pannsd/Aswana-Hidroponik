<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchPlant extends Model
{
    public const ZONA_AWAL = 'awal';
    public const ZONA_PEMBESARAN = 'pembesaran';
    public const BARIS_MAKS = 8;
    public const LUBANG_PER_BARIS = 40;
    public const KAPASITAS_MEJA = self::BARIS_MAKS * self::LUBANG_PER_BARIS;

    public static function kapasitasBaris(int $dari, int $sampai): int
    {
        return max(0, $sampai - $dari + 1) * self::LUBANG_PER_BARIS;
    }

    protected $fillable = [
        'plant_batch_id',
        'semai_entry_id',
        'plant_id',
        'planting_table_id',
        'nama_tanaman',
        'zona',
        'baris_dari',
        'baris_sampai',
        'jumlah_lubang',
        'status',
        'tanggal_tanam',
        'tanggal_panen',
    ];

    protected function casts(): array
    {
        return [
            'baris_dari' => 'integer',
            'baris_sampai' => 'integer',
            'jumlah_lubang' => 'integer',
            'tanggal_tanam' => 'date',
            'tanggal_panen' => 'date',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PlantBatch::class, 'plant_batch_id');
    }

    public function semaiEntry(): BelongsTo
    {
        return $this->belongsTo(SemaiEntry::class);
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }

    public function meja(): BelongsTo
    {
        return $this->belongsTo(PlantingTable::class, 'planting_table_id');
    }

    public function getZonaLabelAttribute(): string
    {
        return $this->zona === self::ZONA_PEMBESARAN ? '1.250 PPM · Meja Pembesaran' : '750 PPM · Meja Awal';
    }

    public function getZonaDariMejaAttribute(): string
    {
        return $this->meja?->zona ?? $this->zona;
    }

    public function getZonaPpmAttribute(): int
    {
        return $this->zona === self::ZONA_PEMBESARAN ? 1250 : 750;
    }

    public function getLokasiAttribute(): string
    {
        $kode = $this->meja?->label ?? 'Meja ?';
        $baris = $this->baris_dari === $this->baris_sampai
            ? 'baris ' . $this->baris_dari
            : 'baris ' . $this->baris_dari . '–' . $this->baris_sampai;

        return $kode . ' ' . $baris;
    }

    public function getBarisLabelAttribute(): string
    {
        return $this->baris_dari === $this->baris_sampai
            ? 'Baris ' . $this->baris_dari
            : 'Baris ' . $this->baris_dari . '–' . $this->baris_sampai;
    }

    public function getButuhPindahAttribute(): bool
    {
        return $this->zona === self::ZONA_AWAL
            && ($this->plant?->jalur ?? 'pindah') === 'pindah';
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }
}
