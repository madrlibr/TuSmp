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
        if (! Schema::hasTable('riwayat_wali_kelas')) {
            Schema::create('riwayat_wali_kelas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
                $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajarans')->nullOnDelete();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->string('status', 20)->default('aktif'); // 'aktif', 'selesai'
                $table->string('keterangan', 255)->nullable();
                $table->timestamps();

                $table->index(['kelas_id', 'status']);
                $table->index(['guru_id', 'status']);
            });
        }

        // Backfill penetapan saat ini dari tabel kelas
        $kelasList = DB::table('kelas')->whereNotNull('guru_id')->get();
        $activeTaId = DB::table('tahun_ajarans')->where('is_active', true)->value('id')
            ?? DB::table('tahun_ajarans')->orderByDesc('id')->value('id');
        $prevTaId = DB::table('tahun_ajarans')->where('tahun_ajaran', '2025/2026')->value('id') ?? 9;

        foreach ($kelasList as $kelas) {
            // Catat penetapan aktif saat ini
            DB::table('riwayat_wali_kelas')->insert([
                'kelas_id' => $kelas->id,
                'guru_id' => $kelas->guru_id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id ?: $activeTaId,
                'tanggal_mulai' => $kelas->updated_at ? date('Y-m-d', strtotime($kelas->updated_at)) : '2026-07-15',
                'tanggal_selesai' => null,
                'status' => 'aktif',
                'keterangan' => 'Penetapan Wali Kelas',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Tambahkan riwayat masa lalu (2025/2026) sebagai demonstrasi riwayat guru yang pernah mengajar
        $samplePastTeachers = [
            1 => 2, // X DKV 1 pernah diajar guru id 2 (H. Mulyadi)
            2 => 4, // X TKJ 1 pernah diajar guru id 4 (Siti Nurhaliza)
            3 => 1, // X TKJ 2 pernah diajar guru id 1 (Ahmad Yusuf)
            6 => 6, // XI RPL 1 pernah diajar guru id 6 (Dewi Anggraini)
            7 => 5, // XI TKJ 1 pernah diajar guru id 5 (Budi Santoso)
        ];

        foreach ($samplePastTeachers as $kId => $gId) {
            if (DB::table('kelas')->where('id', $kId)->exists() && DB::table('gurus')->where('id', $gId)->exists()) {
                DB::table('riwayat_wali_kelas')->insert([
                    'kelas_id' => $kId,
                    'guru_id' => $gId,
                    'tahun_ajaran_id' => $prevTaId,
                    'tanggal_mulai' => '2025-07-14',
                    'tanggal_selesai' => '2026-06-20',
                    'status' => 'selesai',
                    'keterangan' => 'Selesai masa tugas tahun ajaran 2025/2026',
                    'created_at' => now()->subYear(),
                    'updated_at' => now()->subYear(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_wali_kelas');
    }
};
