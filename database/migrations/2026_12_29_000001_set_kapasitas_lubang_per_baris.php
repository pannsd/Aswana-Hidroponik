<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('planting_tables')->update(['kapasitas_lubang' => 320]);
    }

    public function down(): void
    {
    }
};
