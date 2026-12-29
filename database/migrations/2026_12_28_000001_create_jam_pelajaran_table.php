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
        Schema::create('jam_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('urutan');
            $table->string('nama_kegiatan', 100);
            $table->string('tipe', 20)->default('pelajaran');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedSmallInteger('kbm_menit')->default(0);
            $table->json('hari');
            $table->string('status', 20)->default('aktif');
            $table->timestamps();

            $table->index('urutan');
            $table->index('tipe');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jam_pelajaran');
    }
};
