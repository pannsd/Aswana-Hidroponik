<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NutritionUsageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tandon' => [
                'id' => $this->tandon?->id,
                'name' => $this->tandon?->name,
                'type' => $this->tandon?->type,
                'target_ppm' => $this->tandon?->target_ppm,
            ],
            'usage_date' => $this->usage_date?->toDateString(),
            'session' => $this->session,
            'session_label' => $this->session_label,
            'dose_a' => $this->dose_a,
            'dose_b' => $this->dose_b,
            'ppm_before' => $this->ppm_before,
            'ppm_after' => $this->ppm_after,
            'note' => $this->note,
            'status' => $this->status,
            'is_void' => $this->is_void,
            'petugas' => $this->user?->name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
