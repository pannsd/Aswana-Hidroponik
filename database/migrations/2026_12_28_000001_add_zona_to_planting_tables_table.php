<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('planting_tables', 'zona')) {
            return;
        }

        Schema::table('planting_tables', function (Blueprint $table) {
            $table->enum('zona', ['awal', 'pembesaran'])->default('awal')->after('jumlah_baris');
        });

        $tables = DB::table('planting_tables')->pluck('id');

        foreach ($tables as $tableId) {
            $row = DB::table('batch_plants')
                ->where('planting_table_id', $tableId)
                ->where('status', 'aktif')
                ->selectRaw("COALESCE(SUM(CASE WHEN zona = 'pembesaran' THEN jumlah_lubang ELSE 0 END), 0) AS pembesaran")
                ->selectRaw("COALESCE(SUM(CASE WHEN zona = 'awal' THEN jumlah_lubang ELSE 0 END), 0) AS awal")
                ->first();

            if ((int) ($row->pembesaran ?? 0) === 0 && (int) ($row->awal ?? 0) === 0) {
                $row = DB::table('batch_plants')
                    ->where('planting_table_id', $tableId)
                    ->selectRaw("COALESCE(SUM(CASE WHEN zona = 'pembesaran' THEN jumlah_lubang ELSE 0 END), 0) AS pembesaran")
                    ->selectRaw("COALESCE(SUM(CASE WHEN zona = 'awal' THEN jumlah_lubang ELSE 0 END), 0) AS awal")
                    ->first();
            }

            $zona = (int) ($row->pembesaran ?? 0) > (int) ($row->awal ?? 0)
                ? 'pembesaran'
                : 'awal';

            DB::table('planting_tables')->where('id', $tableId)->update(['zona' => $zona]);

            DB::table('batch_plants')
                ->where('planting_table_id', $tableId)
                ->update(['zona' => $zona]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('planting_tables', 'zona')) {
            return;
        }

        Schema::table('planting_tables', function (Blueprint $table) {
            $table->dropColumn('zona');
        });
    }
};
