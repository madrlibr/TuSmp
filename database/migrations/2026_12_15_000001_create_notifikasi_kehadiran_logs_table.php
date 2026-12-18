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
        Schema::create('notifikasi_kehadiran_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('email');
            $table->unsignedInteger('jumlah_alpa')->default(0);
            $table->unsignedInteger('jumlah_terlambat')->default(0);
            $table->date('rentang_mulai');
            $table->date('rentang_selesai');
            $table->timestamp('created_at')->nullable();

            $table->unique(['student_id', 'rentang_selesai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifikasi_kehadiran_logs');
    }
};
