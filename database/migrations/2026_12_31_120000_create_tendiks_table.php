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
        Schema::create('tendiks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // 1. Data Identitas
            $table->string('nama_lengkap');
            $table->string('nuptk', 25)->nullable()->unique();
            $table->enum('jenis_kelamin', ['L', 'P'])->default('L');
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('nip', 35)->nullable();
            $table->string('status_kepegawaian', 100)->nullable();
            $table->string('jenis_ptk', 100)->nullable();
            $table->foreignId('agama_id')->nullable()->constrained('agama')->nullOnDelete();
            $table->string('foto')->nullable();

            // 2. Data Alamat & Kontak
            $table->text('alamat_jalan')->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->string('nama_dusun', 100)->nullable();
            $table->string('desa_kelurahan', 100)->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('hp', 30)->nullable();
            $table->string('email')->nullable();

            // 3. Data Kepegawaian & SK
            $table->string('tugas_tambahan', 150)->nullable();
            $table->string('sk_cpns', 150)->nullable();
            $table->date('tanggal_cpns')->nullable();
            $table->string('sk_pengangkatan', 150)->nullable();
            $table->date('tmt_pengangkatan')->nullable();
            $table->string('lembaga_pengangkatan', 150)->nullable();
            $table->string('pangkat_golongan', 50)->nullable();
            $table->string('sumber_gaji', 100)->nullable();
            $table->date('tmt_pns')->nullable();
            $table->string('nuks', 50)->nullable();

            // 4. Data Keluarga
            $table->string('nama_ibu_kandung', 255)->nullable();
            $table->string('status_perkawinan', 50)->nullable();
            $table->string('nama_suami_istri', 255)->nullable();
            $table->string('nip_suami_istri', 35)->nullable();
            $table->string('pekerjaan_suami_istri', 100)->nullable();

            // 5. Lisensi & Keahlian
            $table->boolean('sudah_lisensi_kepala_sekolah')->default(false);
            $table->boolean('pernah_diklat_kepengawasan')->default(false);
            $table->boolean('keahlian_braille')->default(false);
            $table->boolean('keahlian_bahasa_isyarat')->default(false);

            // 6. Data Pajak, Bank & Identitas Kedinasan
            $table->string('npwp', 35)->nullable();
            $table->string('nama_wajib_pajak', 255)->nullable();
            $table->string('kewarganegaraan', 50)->default('ID');
            $table->string('bank', 100)->nullable();
            $table->string('nomor_rekening_bank', 50)->nullable();
            $table->string('rekening_atas_nama', 255)->nullable();
            $table->string('nik', 20)->nullable();
            $table->string('no_kk', 20)->nullable();
            $table->string('karpeg', 50)->nullable();
            $table->string('karis_karsu', 50)->nullable();

            // 7. Koordinat & Status
            $table->string('lintang', 30)->nullable();
            $table->string('bujur', 30)->nullable();
            $table->boolean('status_aktif')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tendiks');
    }
};
