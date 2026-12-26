<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master tanaman: menentukan jalur zona & item benih di inventaris.
        Schema::create('plants', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->enum('jalur', ['tetap_750', 'langsung_1250', 'pindah'])->default('pindah');
            $table->foreignId('benih_item_id')
                ->nullable()
                ->constrained('inventory_items')
                ->nullOnDelete();
            $table->timestamps();
        });

        // Batch / "Usia": satu kelompok semai mingguan.
        Schema::create('plant_batches', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->date('tanggal_semai');
            $table->string('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Bibit yang disemai. Stok benih dipotong di sini (saat dicatat).
        Schema::create('semai_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_batch_id')
                ->constrained('plant_batches')
                ->cascadeOnDelete();
            $table->foreignId('plant_id')->constrained('plants');
            $table->string('nama_tanaman');
            $table->unsignedInteger('jumlah_butir');
            $table->unsignedInteger('jumlah_ditanam')->default(0);
            $table->unsignedInteger('jumlah_gagal')->default(0);
            $table->string('tempat_semai')->nullable();
            $table->foreignId('inventory_log_id')
                ->nullable()
                ->constrained('inventory_logs')
                ->nullOnDelete();
            $table->timestamps();
        });

        // Tanaman yang sudah berada di meja (750 PPM awal / 1.250 PPM pembesaran).
        Schema::create('batch_plants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_batch_id')
                ->constrained('plant_batches')
                ->cascadeOnDelete();
            $table->foreignId('semai_entry_id')
                ->nullable()
                ->constrained('semai_entries')
                ->nullOnDelete();
            $table->foreignId('plant_id')
                ->nullable()
                ->constrained('plants')
                ->nullOnDelete();
            $table->foreignId('planting_table_id')
                ->constrained('planting_tables')
                ->cascadeOnDelete();
            $table->string('nama_tanaman');
            $table->enum('zona', ['awal', 'pembesaran'])->default('awal');
            $table->unsignedTinyInteger('baris_dari');
            $table->unsignedTinyInteger('baris_sampai');
            $table->unsignedInteger('jumlah_lubang');
            $table->enum('status', ['aktif', 'panen'])->default('aktif');
            $table->date('tanggal_tanam');
            $table->date('tanggal_panen')->nullable();
            $table->timestamps();
        });

        // Riwayat: tanam ke meja, pindah, panen, hapus, edit.
        Schema::create('plant_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_batch_id')
                ->constrained('plant_batches')
                ->cascadeOnDelete();
            $table->string('nama_tanaman');
            $table->enum('tipe', ['semai', 'tanam', 'pindah', 'panen', 'hapus', 'edit']);
            $table->unsignedInteger('jumlah')->default(0);
            $table->string('dari')->nullable();
            $table->string('ke')->nullable();
            $table->string('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Meja fisik: 1 meja = 8 baris (baris 1–8). Kapasitas tidak dikunci.
        Schema::table('planting_tables', function (Blueprint $table) {
            $table->unsignedTinyInteger('jumlah_baris')->default(8)->after('keterangan');
        });

        Schema::table('planting_tables', function (Blueprint $table) {
            $table->unsignedInteger('kapasitas_lubang')->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('planting_tables', function (Blueprint $table) {
            $table->dropColumn('jumlah_baris');
        });

        Schema::dropIfExists('plant_activities');
        Schema::dropIfExists('batch_plants');
        Schema::dropIfExists('semai_entries');
        Schema::dropIfExists('plant_batches');
        Schema::dropIfExists('plants');
    }
};
