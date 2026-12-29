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
        Schema::create('rbac_role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 50);
            $table->foreignId('rbac_module_id')->constrained('rbac_modules')->cascadeOnDelete();
            $table->boolean('can_view')->default(false);
            $table->boolean('can_create')->default(false);
            $table->boolean('can_update')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->timestamps();

            $table->unique(['role', 'rbac_module_id']);
            $table->index('role');
        });

        if (Schema::hasTable('rbac_modules')) {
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rbac_role_permissions');
    }
};
