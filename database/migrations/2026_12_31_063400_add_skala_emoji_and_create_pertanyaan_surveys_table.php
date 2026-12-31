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
        Schema::table('kategori_surveys', function (Blueprint $table) {
            $table->json('skala_emoji')->nullable()->after('deskripsi');
        });

        Schema::create('pertanyaan_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_survey_id')->constrained('kategori_surveys')->cascadeOnDelete();
            $table->text('pertanyaan');
            $table->unsignedInteger('urutan')->default(1);
            $table->string('status', 20)->default('aktif');
            $table->timestamps();

            $table->index(['kategori_survey_id', 'urutan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pertanyaan_surveys');

        Schema::table('kategori_surveys', function (Blueprint $table) {
            $table->dropColumn('skala_emoji');
        });
    }
};
