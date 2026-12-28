<?php

use App\Models\JamPelajaran;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Recalculate existing KBM duration from the time range and activity type.
     */
    public function up(): void
    {
        JamPelajaran::query()
            ->chunkById(100, function ($items): void {
                foreach ($items as $jamPelajaran) {
                    $jamPelajaran->kbm_menit = JamPelajaran::hitungKbmMenit(
                        (string) $jamPelajaran->tipe,
                        $jamPelajaran->jam_mulai,
                        $jamPelajaran->jam_selesai
                    );
                    $jamPelajaran->saveQuietly();
                }
            });
    }

    /**
     * Manual KBM values from before this change cannot be reconstructed.
     */
    public function down(): void
    {
        //
    }
};
