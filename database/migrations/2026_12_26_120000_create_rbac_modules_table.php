<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rbac_modules', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 100)->unique();
            $table->string('nama');
            $table->string('grup', 100)->default('Umum');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['grup', 'urutan']);
        });

        $now = now();
        $modules = collect(config('rbac.modules', []))
            ->map(fn (array $module) => [
                'kode' => $module['kode'],
                'nama' => $module['nama'],
                'grup' => $module['grup'] ?? 'Umum',
                'deskripsi' => $module['deskripsi'] ?? null,
                'urutan' => $module['urutan'] ?? 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if ($modules !== []) {
            DB::table('rbac_modules')->insert($modules);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rbac_modules');
    }
};
