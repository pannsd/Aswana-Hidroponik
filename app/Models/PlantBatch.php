<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlantBatch extends Model
{
    protected $fillable = ['nama', 'tanggal_semai', 'catatan', 'user_id'];

    protected function casts(): array
    {
        return [
            'tanggal_semai' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function semaiEntries(): HasMany
    {
        return $this->hasMany(SemaiEntry::class);
    }

    public function plants(): HasMany
    {
        return $this->hasMany(BatchPlant::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(PlantActivity::class);
    }

    /** Nama default batch berikutnya: "Usia N" (lanjut dari nomor terbesar yang ada). */
    public static function nextDefaultName(): string
    {
        $highest = static::count();

        foreach (static::pluck('nama') as $nama) {
            if (preg_match('/^Usia\s+(\d+)$/i', trim((string) $nama), $match)) {
                $highest = max($highest, (int) $match[1]);
            }
        }

        return 'Usia ' . ($highest + 1);
    }

    public function getUmurHariAttribute(): int
    {
        if (! $this->tanggal_semai) {
            return 0;
        }

        return max(0, (int) $this->tanggal_semai->copy()->startOfDay()->diffInDays(now()->startOfDay(), false));
    }

    /** Sisa bibit yang masih berada di semai. */
    public function getSemaiAktifAttribute()
    {
        return $this->semaiEntries->filter(fn (SemaiEntry $entry) => $entry->sisa > 0)->values();
    }

    public function getSemaiSelesaiAttribute()
    {
        return $this->semaiEntries->filter(fn (SemaiEntry $entry) => $entry->sisa === 0)->values();
    }

    public function getTanamanAktifAttribute()
    {
        return $this->plants->where('status', 'aktif')->values();
    }

    public function getTotalLubangAttribute(): int
    {
        return (int) $this->tanaman_aktif->sum('jumlah_lubang');
    }

    public function getSiapPindahAttribute(): bool
    {
        if ($this->umur_hari < 20) {
            return false;
        }

        return $this->tanaman_aktif->contains(function (BatchPlant $plant) {
            return $plant->zona === 'awal' && $plant->butuh_pindah;
        });
    }

    /** @return array{label: string, class: string} */
    public function getStatusAttribute(): array
    {
        $aktif = $this->tanaman_aktif;
        $semaiAktif = $this->semai_aktif;

        if ($aktif->isEmpty()) {
            return $semaiAktif->isNotEmpty()
                ? ['label' => 'Masa semai', 'class' => 'green']
                : ['label' => 'Kosong', 'class' => 'line'];
        }

        if ($this->siap_pindah) {
            return ['label' => 'Siap pindah', 'class' => 'amber'];
        }

        return ['label' => 'Di Meja', 'class' => 'green'];
    }
}
