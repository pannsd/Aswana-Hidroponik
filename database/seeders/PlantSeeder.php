<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\Plant;
use Illuminate\Database\Seeder;

class PlantSeeder extends Seeder
{
    /**
     * Master tanaman + item benih di inventaris (satuan butir).
     */
    public function run(): void
    {
        $plants = [
            ['nama' => 'Selada', 'jalur' => 'tetap_750', 'stok_benih' => 2500],
            ['nama' => 'Siomak', 'jalur' => 'tetap_750', 'stok_benih' => 2500],
            ['nama' => 'Mint', 'jalur' => 'langsung_1250', 'stok_benih' => 1000],
            ['nama' => 'Kangkung', 'jalur' => 'pindah', 'stok_benih' => 3000],
            ['nama' => 'Pakcoy', 'jalur' => 'pindah', 'stok_benih' => 3000],
            ['nama' => 'Sawi', 'jalur' => 'pindah', 'stok_benih' => 3000],
            ['nama' => 'Bayam', 'jalur' => 'pindah', 'stok_benih' => 2500],
            ['nama' => 'Cabai', 'jalur' => 'pindah', 'stok_benih' => 500],
            ['nama' => 'Tomat', 'jalur' => 'pindah', 'stok_benih' => 500],
            ['nama' => 'Terong', 'jalur' => 'pindah', 'stok_benih' => 500],
        ];

        foreach ($plants as $data) {
            $plant = Plant::firstOrCreate(
                ['nama' => $data['nama']],
                ['jalur' => $data['jalur']]
            );

            if ($plant->benih_item_id) {
                continue;
            }

            $sku = 'BENIH-' . strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $plant->nama));

            $item = InventoryItem::firstOrCreate(
                ['sku' => $sku],
                [
                    'name' => 'Benih ' . $plant->nama,
                    'category' => 'benih',
                    'unit' => 'butir',
                    'stock' => $data['stok_benih'],
                    'min_stock' => 100,
                    'description' => 'Stok benih ' . $plant->nama . ' (1 butir = 1 benih; dipotong otomatis saat semai).',
                ]
            );

            // Stok awal hanya diberikan bila item baru dibuat dan masih 0.
            if ($item->wasRecentlyCreated === false && (int) $item->stock === 0) {
                // Biarkan 0 bila memang habis; pemilik bisa menambah stok via Inventaris.
            }

            $plant->forceFill(['benih_item_id' => $item->id])->save();
        }
    }
}
