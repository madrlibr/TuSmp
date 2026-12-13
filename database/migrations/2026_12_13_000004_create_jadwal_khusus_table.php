<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jadwal_khusus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kalender_libur_id')->unique()->constrained('kalender_libur')->cascadeOnDelete();
            $table->time('jam_masuk')->nullable();
            $table->unsignedInteger('toleransi_terlambat')->nullable();
            $table->time('jam_auto_alpa')->nullable();
            $table->time('jam_mulai_pulang')->nullable();
            $table->unsignedInteger('durasi_pulang')->nullable();
            $table->boolean('is_libur')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_khusus');
    }
};
