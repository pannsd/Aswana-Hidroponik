<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('semai_entries', 'gram_dipakai')) {
            return;
        }

        Schema::table('semai_entries', function (Blueprint $table) {
            $table->decimal('gram_dipakai', 12, 2)->default(0.25)->after('jumlah_butir');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('semai_entries', 'gram_dipakai')) {
            return;
        }

        Schema::table('semai_entries', function (Blueprint $table) {
            $table->dropColumn('gram_dipakai');
        });
    }
};
