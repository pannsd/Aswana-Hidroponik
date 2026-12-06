<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\InventoryLog;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Nutrisi AB Mix 5 Liter', 'category' => 'nutrisi', 'sku' => 'NUT-001', 'unit' => 'liter', 'stock' => 3, 'min_stock' => 2, 'price' => 85000],
            ['name' => 'Pupuk Organik', 'category' => 'nutrisi', 'sku' => 'NUT-002', 'unit' => 'gram', 'stock' => 500, 'min_stock' => 200, 'price' => 45000],
            ['name' => 'Benih Kangkung', 'category' => 'benih', 'sku' => 'BEN-001', 'unit' => 'gram', 'stock' => 150, 'min_stock' => 50, 'price' => 25000],
            ['name' => 'Benih Selada', 'category' => 'benih', 'sku' => 'BEN-002', 'unit' => 'gram', 'stock' => 80, 'min_stock' => 40, 'price' => 30000],
            ['name' => 'Rockwool', 'category' => 'media', 'sku' => 'MED-001', 'unit' => 'pack', 'stock' => 1, 'min_stock' => 2, 'price' => 35000],
            ['name' => 'Net Pot', 'category' => 'media', 'sku' => 'MED-002', 'unit' => 'pcs', 'stock' => 20, 'min_stock' => 50, 'price' => 15000],
            ['name' => 'pH Meter Digital', 'category' => 'alat', 'sku' => 'ALT-001', 'unit' => 'unit', 'stock' => 2, 'min_stock' => 1, 'price' => 175000],
            ['name' => 'Pipa PVC', 'category' => 'instalasi', 'sku' => 'INS-001', 'unit' => 'batang', 'stock' => 3, 'min_stock' => 5, 'price' => 42000],
            ['name' => 'Selang Irigasi', 'category' => 'instalasi', 'sku' => 'INS-002', 'unit' => 'meter', 'stock' => 5, 'min_stock' => 10, 'price' => 8000],
            ['name' => 'Kain Flanel', 'category' => 'instalasi', 'sku' => 'INS-003', 'unit' => 'meter', 'stock' => 2, 'min_stock' => 5, 'price' => 6000],
        ];

        $outgoing = [
            'NUT-001' => [['quantity' => 1, 'days_ago' => 2, 'note' => 'Pemakaian rutin nutrisi', 'used_for' => 'Meja 01 - Selada']],
            'BEN-001' => [['quantity' => 20, 'days_ago' => 1, 'note' => 'Penyemaian mingguan', 'used_for' => 'Meja 03 - Kangkung']],
            'MED-001' => [['quantity' => 1, 'days_ago' => 0, 'note' => 'Pemakaian media tanam', 'used_for' => 'Meja 02 - Cesim']],
            'INS-001' => [['quantity' => 2, 'days_ago' => 3, 'note' => 'Perbaikan instalasi pipa', 'used_for' => 'Meja 04 - Pakcoy']],
        ];

        foreach ($items as $data) {
            $price = $data['price'];
            unset($data['price']);

            $item = InventoryItem::firstOrCreate(['sku' => $data['sku']], $data);

            if ($item->logs()->exists()) {
                continue;
            }

            $outs = $outgoing[$item->sku] ?? [];
            $initialStock = (int) $item->stock + (int) array_sum(array_column($outs, 'quantity'));

            InventoryLog::create([
                'inventory_item_id' => $item->id,
                'type' => 'in',
                'quantity' => $initialStock,
                'purchase_date' => now()->subDays(6)->toDateString(),
                'price' => $price,
                'note' => 'Stok awal (seeder)',
                'user_id' => null,
            ]);

            foreach ($outs as $out) {
                InventoryLog::create([
                    'inventory_item_id' => $item->id,
                    'type' => 'out',
                    'quantity' => $out['quantity'],
                    'purchase_date' => now()->subDays($out['days_ago'])->toDateString(),
                    'note' => $out['note'],
                    'used_for' => $out['used_for'] ?? null,
                    'user_id' => null,
                ]);
            }
        }
    }
}
