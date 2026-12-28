<?php

namespace Database\Seeders;

use App\Models\Tandon;
use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlantSeeder::class);

        if (! Tandon::query()->exists()) {
            $this->call(NutritionSeeder::class);
        }
    }
}
