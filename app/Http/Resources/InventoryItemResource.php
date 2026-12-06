<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'category'       => $this->category,
            'category_label' => $this->category_label,
            'sku'            => $this->sku,
            'unit'           => $this->unit,
            'stock'          => $this->stock,
            'min_stock'      => $this->min_stock,
            'is_low_stock'   => $this->is_low,
            'level'          => $this->level,
            'description'  => $this->description,
            'created_at'   => $this->created_at,
            'updated_at'   => $this->updated_at,
        ];
    }
}