<?php

namespace Database\Seeders;

use App\Models\BatchPlant;
use App\Models\PlantingTable;
use App\Models\TablePlanting;
use Illuminate\Database\Seeder;

class PlantingSeeder extends Seeder
{
    public function run(): void
    {
        $tables = [
            ['kode_meja' => 'MEJA-01', 'kapasitas_lubang' => BatchPlant::KAPASITAS_MEJA, 'keterangan' => 'Rak hidroponik utama dekat pompa', 'zona' => PlantingTable::ZONA_AWAL],
            ['kode_meja' => 'MEJA-02', 'kapasitas_lubang' => BatchPlant::KAPASITAS_MEJA, 'keterangan' => 'Rak kedua area greenhouse', 'zona' => PlantingTable::ZONA_PEMBESARAN],
            ['kode_meja' => 'MEJA-03', 'kapasitas_lubang' => BatchPlant::KAPASITAS_MEJA, 'keterangan' => 'Rak kangkung dekat pintu masuk', 'zona' => PlantingTable::ZONA_AWAL],
            ['kode_meja' => 'MEJA-04', 'kapasitas_lubang' => BatchPlant::KAPASITAS_MEJA, 'keterangan' => 'Rak pakcoy area belakang', 'zona' => PlantingTable::ZONA_AWAL],
        ];

        foreach ($tables as $table) {
            PlantingTable::updateOrCreate(
                ['kode_meja' => $table['kode_meja']],
                $table
            );
        }

        $meja01 = PlantingTable::where('kode_meja', 'MEJA-01')->first();
        $meja02 = PlantingTable::where('kode_meja', 'MEJA-02')->first();
        $meja03 = PlantingTable::where('kode_meja', 'MEJA-03')->first();
        $meja04 = PlantingTable::where('kode_meja', 'MEJA-04')->first();

        $plantings = [
            [
                'planting_table_id' => $meja01->id,
                'nama_tanaman' => 'Selada',
                'jumlah_tanam' => 250,
                'tanggal_tanam' => now()->subDays(27)->toDateString(),
                'tanggal_panen' => now()->addDays(3)->toDateString(),
                'status' => 'aktif',
            ],
            [
                'planting_table_id' => $meja02->id,
                'nama_tanaman' => 'Cesim',
                'jumlah_tanam' => 200,
                'tanggal_tanam' => now()->subDays(20)->toDateString(),
                'tanggal_panen' => now()->addDays(10)->toDateString(),
                'status' => 'aktif',
            ],
            [
                'planting_table_id' => $meja03->id,
                'nama_tanaman' => 'Kangkung',
                'jumlah_tanam' => 300,
                'tanggal_tanam' => now()->subDays(14)->toDateString(),
                'tanggal_panen' => now()->addDays(16)->toDateString(),
                'status' => 'aktif',
            ],
            [
                'planting_table_id' => $meja04->id,
                'nama_tanaman' => 'Pakcoy',
                'jumlah_tanam' => 150,
                'tanggal_tanam' => now()->subDays(5)->toDateString(),
                'tanggal_panen' => now()->addDays(25)->toDateString(),
                'status' => 'aktif',
            ],
            [
                'planting_table_id' => $meja02->id,
                'nama_tanaman' => 'Selada Romaine',
                'jumlah_tanam' => 100,
                'tanggal_tanam' => now()->subDays(45)->toDateString(),
                'tanggal_panen' => now()->subDays(5)->toDateString(),
                'status' => 'panen',
            ],
        ];

        foreach ($plantings as $planting) {
            TablePlanting::updateOrCreate(
                [
                    'planting_table_id' => $planting['planting_table_id'],
                    'nama_tanaman' => $planting['nama_tanaman'],
                    'tanggal_tanam' => $planting['tanggal_tanam'],
                ],
                $planting
            );
        }
    }
}
