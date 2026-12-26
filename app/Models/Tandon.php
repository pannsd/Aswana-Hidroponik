<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tandon extends Model
{
    use HasFactory;

    /**
     * Nama tabel diminta eksplisit karena bentuk jamak otomatis Laravel
     * untuk "Tandon" adalah "tandons", sedangkan migrasi memakai "tandoons".
     */
    protected $table = 'tandoons';

    public const TYPES = [
        'awal' => 'Tandon Meja Awal',
        'pembesaran' => 'Tandon Meja Pembesaran',
    ];

    public const STANDARD_NOTES = [
        'awal' => 'Selada & tanaman muda',
        'pembesaran' => 'Tanaman dewasa / lainnya',
    ];

    protected $fillable = [
        'name',
        'type',
        'target_ppm',
        'is_active',
    ];

    protected $casts = [
        'target_ppm' => 'integer',
        'is_active' => 'boolean',
    ];

    public function usages(): HasMany
    {
        return $this->hasMany(NutritionUsage::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? 'Tandon';
    }

    public function getStandardNoteAttribute(): string
    {
        return self::STANDARD_NOTES[$this->type] ?? 'Acuan PPM';
    }

    public function getPpmLabelAttribute(): string
    {
        return number_format($this->target_ppm, 0, ',', '.') . ' PPM';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Cek apakah jadwal pagi/sore tandon ini sudah dicatat pada tanggal tertentu.
     */
    public function usageFor(string $date, string $session): ?NutritionUsage
    {
        return $this->usages()
            ->whereDate('usage_date', $date)
            ->where('session', $session)
            ->where('status', 'confirmed')
            ->first();
    }
}
