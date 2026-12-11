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
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropForeign(['tingkat_id']);
        });

        Schema::table('kelas', function (Blueprint $table) {
            $table->unsignedBigInteger('tingkat_id')->nullable()->change();
            $table->foreign('tingkat_id')->references('id')->on('tingkat')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropForeign(['tingkat_id']);
        });

        Schema::table('kelas', function (Blueprint $table) {
            $table->unsignedBigInteger('tingkat_id')->nullable(false)->change();
            $table->foreign('tingkat_id')->references('id')->on('tingkat')->restrictOnDelete();
        });
    }
};
