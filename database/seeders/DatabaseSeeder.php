<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['name' => 'Owner Aswana'],
            ['password' => 'password', 'role' => 'owner']
        );

        User::updateOrCreate(
            ['name' => 'Pekerja Kebun'],
            ['password' => 'password', 'role' => 'pekerja']
        );

        $this->call(PlantingSeeder::class);
        $this->call(PlantSeeder::class);
        $this->call(InventorySeeder::class);
        $this->call(NutritionSeeder::class);
        $this->call(DataTanamSeeder::class);
    }
}
