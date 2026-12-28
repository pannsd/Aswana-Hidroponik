<?php

namespace Tests\Feature;

use App\Models\BatchPlant;
use App\Models\PlantBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataTanamSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_tanam_seeder_berhasil_dijalankan(): void
    {
        $this->seed();

        $this->assertDatabaseHas('plant_batches', ['nama' => 'Usia 1']);
        $this->assertDatabaseHas('plant_batches', ['nama' => 'Usia 2']);
        $this->assertSame(2, PlantBatch::count());
        $this->assertGreaterThanOrEqual(3, BatchPlant::count());
    }
}
