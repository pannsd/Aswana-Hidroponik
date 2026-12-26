<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nutrition_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tandon_id')
                  ->constrained('tandoons')
                  ->cascadeOnDelete();

            $table->date('usage_date');
            $table->enum('session', ['pagi', 'sore']);

            // Jumlah aktual yang dikonfirmasi petugas (default 200 ml).
            $table->unsignedInteger('dose_a')->default(0);
            $table->unsignedInteger('dose_b')->default(0);

            $table->unsignedSmallInteger('ppm_before')->nullable();
            $table->unsignedSmallInteger('ppm_after')->nullable();

            $table->string('note')->nullable();

            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            // Jejak mutasi stok yang dibuat otomatis saat konfirmasi.
            $table->foreignId('inventory_log_a_id')
                  ->nullable()
                  ->constrained('inventory_logs')
                  ->nullOnDelete();
            $table->foreignId('inventory_log_b_id')
                  ->nullable()
                  ->constrained('inventory_logs')
                  ->nullOnDelete();

            $table->enum('status', ['confirmed', 'voided'])->default('confirmed');
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->timestamps();

            // Satu tandon hanya boleh dicatat sekali per sesi per hari.
            // Tidak dibuat unique index agar sesi yang dibatalkan bisa dicatat ulang.
            $table->index(['tandon_id', 'usage_date', 'session']);
            $table->index(['usage_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nutrition_usages');
    }
};
