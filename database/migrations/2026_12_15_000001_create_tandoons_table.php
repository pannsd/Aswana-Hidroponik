<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tandoons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['awal', 'pembesaran'])->unique();
            // Standar PPM hanya acuan, bukan batas pemakaian nutrisi.
            $table->unsignedSmallInteger('target_ppm');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tandoons');
    }
};
