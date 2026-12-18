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
        Schema::create('kalender_libur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajaran')->nullOnDelete();
            $table->enum('jenis', ['satuan', 'rentang']);
            $table->enum('cakupan', ['seluruh', 'tingkat', 'kelas']);
            $table->enum('tipe', ['acara', 'libur_penuh']);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->foreignId('target_tingkat_id')->nullable()->constrained('tingkat')->nullOnDelete();
            $table->foreignId('target_kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kalender_libur');
    }
};
