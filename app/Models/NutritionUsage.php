<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NutritionUsage extends Model
{
    use HasFactory;

    public const SESSIONS = [
        'pagi' => 'Pagi',
        'sore' => 'Sore',
    ];

    public const SESSION_TIME = [
        'pagi' => '06.00 – 10.00',
        'sore' => '15.00 – 17.00',
    ];

    protected $fillable = [
        'tandon_id',
        'usage_date',
        'session',
        'dose_a',
        'dose_b',
        'ppm_before',
        'ppm_after',
        'note',
        'user_id',
        'inventory_log_a_id',
        'inventory_log_b_id',
        'status',
        'voided_at',
        'voided_by',
    ];

    protected $casts = [
        'usage_date' => 'date',
        'dose_a' => 'integer',
        'dose_b' => 'integer',
        'ppm_before' => 'integer',
        'ppm_after' => 'integer',
        'voided_at' => 'datetime',
    ];

    public function tandon(): BelongsTo
    {
        return $this->belongsTo(Tandon::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function logA(): BelongsTo
    {
        return $this->belongsTo(InventoryLog::class, 'inventory_log_a_id');
    }

    public function logB(): BelongsTo
    {
        return $this->belongsTo(InventoryLog::class, 'inventory_log_b_id');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function getSessionLabelAttribute(): string
    {
        return self::SESSIONS[$this->session] ?? ucfirst((string) $this->session);
    }

    public function getIsVoidAttribute(): bool
    {
        return $this->status === 'voided';
    }

    public function getTotalDoseAttribute(): int
    {
        return $this->dose_a + $this->dose_b;
    }

    /**
     * Ringkasan singkat untuk riwayat stok, mis. "200 ml A + 200 ml B".
     */
    public function getDoseSummaryAttribute(): string
    {
        $parts = [];

        if ($this->dose_a > 0) {
            $parts[] = $this->dose_a . ' ml A';
        }

        if ($this->dose_b > 0) {
            $parts[] = $this->dose_b . ' ml B';
        }

        return $parts ? implode(' + ', $parts) : 'Tanpa nutrisi';
    }
}
