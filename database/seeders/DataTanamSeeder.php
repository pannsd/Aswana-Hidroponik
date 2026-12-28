<?php

namespace Database\Seeders;

use App\Models\Plant;
use App\Models\PlantBatch;
use App\Models\PlantingTable;
use App\Services\PlantingService;
use Illuminate\Database\Seeder;

class DataTanamSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(PlantingService::class);

        $legacyNames = [
            'Selada Pagi' => 'Usia 1',
            'Kangkung & Mint' => 'Usia 2',
            'Pakcoy & Sawi' => 'Usia 3',
            'Bayam' => 'Usia 4',
        ];
        foreach ($legacyNames as $old => $new) {
            PlantBatch::where('nama', $old)->update(['nama' => $new]);
        }

        if (PlantBatch::count() > 0) {
            return;
        }

        $batch1 = PlantBatch::create([
            'nama' => 'Usia 1',
            'tanggal_semai' => now()->toDateString(),
            'catatan' => 'Semai di baki A',
        ]);

        $selada = Plant::where('nama', 'Selada')->first();
        if ($selada) {
            $service->addSemai($batch1, [
                'plant_id' => $selada->id,
                'jumlah_butir' => 120,
                'tempat_semai' => 'Baki A',
            ]);
        }

        $kangkung = Plant::where('nama', 'Kangkung')->first();
        $mint = Plant::where('nama', 'Mint')->first();
        $mejaAwal = PlantingTable::where('zona', PlantingTable::ZONA_AWAL)->orderBy('kode_meja')->value('id');
        $mejaPembesaran = PlantingTable::where('zona', PlantingTable::ZONA_PEMBESARAN)->orderBy('kode_meja')->value('id');

        if (! $mejaAwal || ! $mejaPembesaran) {
            return;
        }

        $batch2 = PlantBatch::create([
            'nama' => 'Usia 2',
            'tanggal_semai' => now()->subDays(25)->toDateString(),
            'catatan' => 'Contoh batch tersebar di beberapa meja',
        ]);

        if ($kangkung) {
            $entry = $service->addSemai($batch2, [
                'plant_id' => $kangkung->id,
                'jumlah_butir' => 160,
                'tempat_semai' => 'Baki B',
            ]);

            $tanam = $service->plantSemai($entry, [
                'planting_table_id' => $mejaAwal,
                'baris_dari' => 1,
                'baris_sampai' => 1,
                'jumlah_hidup' => 30,
                'selesai' => false,
                'tanggal_tanam' => now()->subDays(14)->toDateString(),
            ]);

            if ($tanam) {
                $service->moveToPembesaran($tanam, [
                    'planting_table_id' => $mejaPembesaran,
                    'baris_dari' => 3,
                    'baris_sampai' => 3,
                    'jumlah' => 10,
                ]);
            }

            $entry->refresh();
            if ($entry->sisa > 0) {
                $service->plantSemai($entry, [
                    'planting_table_id' => $mejaAwal,
                    'baris_dari' => 2,
                    'baris_sampai' => 4,
                    'jumlah_hidup' => $entry->sisa - 12,
                    'selesai' => true,
                    'tanggal_tanam' => now()->subDays(10)->toDateString(),
                ]);
            }
        }

        if ($mint) {
            $entry = $service->addSemai($batch2, [
                'plant_id' => $mint->id,
                'jumlah_butir' => 60,
                'tempat_semai' => 'Baki C',
            ]);

            $service->plantSemai($entry, [
                'planting_table_id' => $mejaPembesaran,
                'baris_dari' => 4,
                'baris_sampai' => 5,
                'jumlah_hidup' => 48,
                'selesai' => true,
                'tanggal_tanam' => now()->subDays(12)->toDateString(),
            ]);
        }
    }
}
