<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\Tandon;
use App\Services\NutritionUsageService;
use Illuminate\Database\Seeder;

class NutritionSeeder extends Seeder
{
    public function run(): void
    {
        Tandon::updateOrCreate(
            ['type' => 'awal'],
            [
                'name' => Tandon::TYPES['awal'],
                'target_ppm' => 750,
                'is_active' => true,
            ]
        );

        Tandon::updateOrCreate(
            ['type' => 'pembesaran'],
            [
                'name' => Tandon::TYPES['pembesaran'],
                'target_ppm' => 1250,
                'is_active' => true,
            ]
        );

        $items = [
            [NutritionUsageService::SKU_A, NutritionUsageService::ITEM_NAMES['A']],
            [NutritionUsageService::SKU_B, NutritionUsageService::ITEM_NAMES['B']],
        ];

        foreach ($items as [$sku, $name]) {
            $item = InventoryItem::firstOrCreate(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'category' => 'nutrisi',
                    'unit' => 'ml',
                    'stock' => 5000,
                    'min_stock' => 1000,
                    'description' => 'Stok nutrisi AB Mix untuk pencatatan otomatis pemakaian tandon.',
                ]
            );

            // Jaga-jaga bila item sudah ada tetapi belum punya stok sama sekali
            // (mis. sempat dibuat otomatis oleh halaman nutrisi sebelum seeder).
            if ($item->wasRecentlyCreated === false) {
                $item->forceFill([
                    'name' => $name,
                    'category' => 'nutrisi',
                    'unit' => 'ml',
                    'stock' => $item->stock > 0 ? $item->stock : 5000,
                    'min_stock' => $item->min_stock > 0 ? $item->min_stock : 1000,
                ])->save();
            }
        }
    }
}
