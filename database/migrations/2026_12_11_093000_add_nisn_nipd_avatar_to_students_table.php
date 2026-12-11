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
        Schema::table('students', function (Blueprint $table) {
            $table->string('nisn', 20)->nullable()->unique()->after('kelas_id');
            $table->string('nipd', 30)->nullable()->unique()->after('nisn');
            $table->string('avatar')->nullable()->after('nipd');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['nisn']);
            $table->dropUnique(['nipd']);
            $table->dropColumn(['nisn', 'nipd', 'avatar']);
        });
    }
};
