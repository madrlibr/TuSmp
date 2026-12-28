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
        Schema::create('absensi_guru_slots', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('guru_id')->nullable()->constrained('gurus')->nullOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->nullable()->constrained('mata_pelajaran')->nullOnDelete();
            $table->foreignId('jam_pelajaran_id')->nullable()->constrained('jam_pelajaran')->nullOnDelete();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('status', 20)->default('hadir');
            $table->string('sumber', 20)->default('scan');
            $table->dateTime('waktu_masuk')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->decimal('latitude_masuk', 10, 7)->nullable();
            $table->decimal('longitude_masuk', 10, 7)->nullable();
            $table->decimal('latitude_selesai', 10, 7)->nullable();
            $table->decimal('longitude_selesai', 10, 7)->nullable();
            $table->boolean('koordinat_manual')->default(false);
            $table->string('alasan_koordinat', 500)->nullable();
            $table->string('alasan', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tanggal', 'user_id', 'jam_pelajaran_id'], 'absensi_guru_slot_unique');
            $table->index(['tanggal', 'user_id']);
            $table->index(['kelas_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_guru_slots');
    }
};
