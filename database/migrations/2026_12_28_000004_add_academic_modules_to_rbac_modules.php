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

        $now = now();

        foreach (config('rbac.modules', []) as $module) {
            $exists = DB::table('rbac_modules')
                ->where('kode', $module['kode'])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('rbac_modules')->insert([
                'kode' => $module['kode'],
                'nama' => $module['nama'],
                'grup' => $module['grup'] ?? 'Umum',
                'deskripsi' => $module['deskripsi'] ?? null,
                'urutan' => $module['urutan'] ?? 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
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
            ->whereIn('kode', ['mata_pelajaran', 'jam_pelajaran', 'jadwal_pelajaran'])
            ->delete();
    }
};
