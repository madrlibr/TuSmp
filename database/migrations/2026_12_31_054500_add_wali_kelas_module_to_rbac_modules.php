<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('rbac_modules')) {
            return;
        }

        $module = collect(config('rbac.modules', []))->firstWhere('kode', 'wali_kelas');
        if (! $module) {
            return;
        }

        $exists = DB::table('rbac_modules')
            ->where('kode', 'wali_kelas')
            ->exists();

        if ($exists) {
            return;
        }

        $now = now();

        DB::table('rbac_modules')->insert([
            'kode' => $module['kode'],
            'nama' => $module['nama'],
            'grup' => $module['grup'] ?? 'Administrasi TU',
            'deskripsi' => $module['deskripsi'] ?? null,
            'urutan' => $module['urutan'] ?? 30,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('rbac_modules')) {
            return;
        }

        DB::table('rbac_modules')
            ->where('kode', 'wali_kelas')
            ->delete();
    }
};
