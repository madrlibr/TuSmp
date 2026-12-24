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
        Schema::create('lokasi_arsips', function (Blueprint $table) {
            $table->id();
            $table->string('kode_lokasi', 50)->unique();
            $table->string('nama_lokasi', 150);
            $table->string('gedung_ruang', 100)->nullable();
            $table->string('tipe_penyimpanan', 50)->default('Lemari');
            $table->string('kategori', 50)->default('Pegawai & Guru');
            $table->string('baris_kolom', 100)->nullable();
            $table->unsignedInteger('kapasitas')->default(0);
            $table->text('keterangan')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::table('gurus', function (Blueprint $table) {
            $table->foreignId('lokasi_arsip_id')
                ->nullable()
                ->after('lokasi_arsip_fisik')
                ->constrained('lokasi_arsips')
                ->nullOnDelete();
        });

        Schema::table('pegawai_dokumens', function (Blueprint $table) {
            $table->foreignId('lokasi_arsip_id')
                ->nullable()
                ->after('lokasi_fisik')
                ->constrained('lokasi_arsips')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pegawai_dokumens', function (Blueprint $table) {
            $table->dropForeign(['lokasi_arsip_id']);
            $table->dropColumn('lokasi_arsip_id');
        });

        Schema::table('gurus', function (Blueprint $table) {
            $table->dropForeign(['lokasi_arsip_id']);
            $table->dropColumn('lokasi_arsip_id');
        });

        Schema::dropIfExists('lokasi_arsips');
    }
};
