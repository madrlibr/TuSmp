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
        Schema::create('jadwal_harian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->enum('hari', ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu']);
            $table->time('jam_masuk');
            $table->unsignedInteger('toleransi_terlambat');
            $table->time('jam_auto_alpa');
            $table->time('jam_mulai_pulang');
            $table->unsignedInteger('durasi_pulang');
            $table->boolean('is_libur')->default(false);
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'hari']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_harian');
    }
};
