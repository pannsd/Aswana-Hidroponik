<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'nutrisi'    => 'Nutrisi & Pupuk',
        'benih'      => 'Benih Tanaman',
        'media'      => 'Media Tanam',
        'alat'       => 'Alat Ukur PPH',
        'instalasi'  => 'Instalasi Pipa & Irigasi',
    ];

    public const GROUP_NUTRISI_INSTALASI = ['nutrisi', 'media', 'alat', 'instalasi'];

    public const CATEGORY_UNITS = [
        'nutrisi'   => 'pack',
        'benih'     => 'gram',
        'media'     => 'pcs',
        'alat'      => 'pcs',
        'instalasi' => 'pcs',
    ];

    public const UNITS = ['pack', 'gram', 'pcs'];

    public const SEMAI_PER_GRAM = 4;

    public const GRAM_PER_SEMAI = 0.25;

    protected function casts(): array
    {
        return [
            'min_stock' => 'integer',
        ];
    }

    public function getStockAttribute(mixed $value): int|float
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $number = round((float) $value, 2);

        return abs($number - round($number)) < 0.00001
            ? (int) round($number)
            : $number;
    }

    public static function unitForCategory(?string $category): string
    {
        return self::CATEGORY_UNITS[$category] ?? 'pcs';
    }

    protected $fillable = [
        'name',
        'category',
        'sku',
        'unit',
        'stock',
        'min_stock',
        'description',
    ];

    public function logs()
    {
        return $this->hasMany(InventoryLog::class);
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeInGroup($query, ?string $group)
    {
        return match ($group) {
            'benih' => $query->where('category', 'benih'),
            'nutrisi_instalasi' => $query->whereIn('category', self::GROUP_NUTRISI_INSTALASI),
            default => $query,
        };
    }

    public function scopeSearch($query, ?string $term)
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function ($sub) use ($term) {
            $sub->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%");
        });
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Lainnya';
    }

    public function getCategoryShortAttribute(): string
    {
        return match ($this->category) {
            'nutrisi' => 'Nutrisi',
            'benih' => 'Benih',
            'media' => 'Media Tanam',
            'alat' => 'Alat Ukur PPH',
            'instalasi' => 'Instalasi Pipa & Irigasi',
            default => 'Lainnya',
        };
    }

    public function getCategoryToneAttribute(): string
    {
        return match ($this->category) {
            'nutrisi' => '#3A6FD8',
            'benih' => '#2E7D5B',
            'media' => '#D98A1F',
            'alat' => '#7A5AF8',
            'instalasi' => '#C94F45',
            default => '#2E7D5B',
        };
    }

    public function getGroupAttribute(): string
    {
        return $this->category === 'benih' ? 'benih' : 'nutrisi_instalasi';
    }

    public function getIsLowAttribute(): bool
    {
        return (float) $this->stock <= (float) $this->min_stock;
    }

    public function getLevelAttribute(): float
    {
        $target = (float) $this->min_stock * 3;

        if ($target <= 0) {
            return (float) $this->stock > 0 ? 1.0 : 0.0;
        }

        return max(0.0, min(1.0, (float) $this->stock / $target));
    }

    public static function formatStock(mixed $value): string
    {
        $number = (float) $value;

        if (abs($number - round($number)) < 0.00001) {
            return number_format(round($number), 0, ',', '.');
        }

        return rtrim(rtrim(number_format($number, 2, ',', '.'), '0'), ',');
    }

    public function getStockLabelAttribute(): string
    {
        return self::formatStock($this->stock) . ' ' . $this->unit;
    }
}
