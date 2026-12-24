<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('riwayat_wali_kelas')) {
            Schema::create('riwayat_wali_kelas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
                $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajaran')->nullOnDelete();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->string('status', 20)->default('aktif');
                $table->string('keterangan', 255)->nullable();
                $table->timestamps();

                $table->index(['kelas_id', 'status']);
                $table->index(['guru_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_wali_kelas');
    }
};
