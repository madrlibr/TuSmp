<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berita', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('kategori')->default('berita');
            $table->text('ringkasan')->nullable();
            $table->text('isi')->nullable();
            $table->string('image_path')->nullable();
            $table->date('tanggal_terbit');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'tanggal_terbit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita');
    }
};
