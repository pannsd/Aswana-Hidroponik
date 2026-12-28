<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();$table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('nama_pesanan');$table->string('nama_penerima');
            $table->unsignedBigInteger('total_harga');$table->unsignedInteger('total_jenis');
            $table->unsignedInteger('total_ikat');$table->date('tanggal_pesanan');
            $table->time('jam_pesanan');$table->enum('status', ['perlu_dipersiapkan', 'diproses', 'selesai', 'dibatalkan'])
            ->default('perlu_dipersiapkan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
