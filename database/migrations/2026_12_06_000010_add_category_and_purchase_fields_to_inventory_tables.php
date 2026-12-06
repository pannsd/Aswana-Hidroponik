<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->string('category')->default('nutrisi')->after('name');
        });

        Schema::table('inventory_logs', function (Blueprint $table) {
            $table->date('purchase_date')->nullable()->after('quantity');
            $table->unsignedBigInteger('price')->nullable()->after('purchase_date');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_logs', function (Blueprint $table) {
            $table->dropColumn(['purchase_date', 'price']);
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
