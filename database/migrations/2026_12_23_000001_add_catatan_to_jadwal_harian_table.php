<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_harian', function (Blueprint $table) {
            $table->string('catatan', 255)->nullable()->after('is_libur');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_harian', function (Blueprint $table) {
            $table->dropColumn('catatan');
        });
    }
};
