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
        Schema::create('alumni', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nama', 150)->index();
            $table->string('nisn', 20)->nullable()->index();
            $table->string('nik', 20)->nullable();
            $table->string('nipd', 30)->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('no_telepon', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('kelas_terakhir', 100)->nullable();
            $table->string('tingkat_terakhir', 50)->nullable();
            $table->unsignedSmallInteger('tahun_lulus')->index();
            $table->date('tanggal_lulus')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alumni');
    }
};
