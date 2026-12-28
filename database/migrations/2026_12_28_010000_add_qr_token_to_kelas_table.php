<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->string('qr_token', 32)->nullable()->unique('kelas_qr_token_unique')->after('nama_kelas');
        });

        $used = DB::table('kelas')->pluck('qr_token')->filter()->all();

        foreach (DB::table('kelas')->select('id')->pluck('id') as $id) {
            do {
                $token = Str::random(16);
            } while (in_array($token, $used, true));

            $used[] = $token;
            DB::table('kelas')->where('id', $id)->update(['qr_token' => $token]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropUnique('kelas_qr_token_unique');
            $table->dropColumn('qr_token');
        });
    }
};
