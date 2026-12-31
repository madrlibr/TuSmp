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
        Schema::table('jadwal_pelajaran', function (Blueprint $table) {
            $table->foreignId('guru_pengajar_id')
                ->nullable()
                ->after('mata_pelajaran_id')
                ->constrained('guru_pengajar')
                ->nullOnDelete();

            $table->index('guru_pengajar_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jadwal_pelajaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guru_pengajar_id');
        });
    }
};
