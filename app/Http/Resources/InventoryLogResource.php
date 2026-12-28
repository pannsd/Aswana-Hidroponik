<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'item'       => [
                'id'   => $this->item?->id,
                'name' => $this->item?->name,
                'sku'  => $this->item?->sku,
            ],
            'type'       => $this->type,
            'quantity'   => $this->quantity,
            'note'       => $this->note,
            'user'       => $this->user?->name,
            'created_at' => $this->created_at,
        ];
    }
}
