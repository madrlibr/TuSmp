<?php

namespace Database\Seeders;

use App\Models\RbacModule;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    /**
     * Seed the default RBAC modules.
     */
    public function run(): void
    {
        foreach (config('rbac.modules', []) as $module) {
            RbacModule::updateOrCreate(
                ['kode' => $module['kode']],
                [
                    'nama' => $module['nama'],
                    'grup' => $module['grup'] ?? 'Umum',
                    'deskripsi' => $module['deskripsi'] ?? null,
                    'urutan' => $module['urutan'] ?? 0,
                    'is_active' => true,
                ]
            );
        }
    }
}
