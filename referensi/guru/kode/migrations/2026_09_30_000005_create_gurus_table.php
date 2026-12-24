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
        Schema::create('gurus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // 1. Data Identitas
            $table->string('nama_lengkap');
            $table->string('nik', 16)->nullable();
            $table->string('nuptk', 25)->nullable();
            $table->unique('nuptk');
            $table->string('nip', 35)->nullable();
            $table->string('nip_yayasan', 35)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->default('L');
            $table->foreignId('agama_id')->nullable()->constrained('agama')->nullOnDelete();
            $table->string('status_perkawinan', 50)->default('Belum Menikah');
            $table->string('nomor_kk', 16)->nullable();
            $table->string('foto')->nullable();

            // 2. Data Kontak & Alamat
            $table->string('telepon', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('alamat')->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->string('kabupaten', 100)->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->string('desa', 100)->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->string('kode_pos', 10)->nullable();

            // 3. Data Kepegawaian
            $table->string('status_kepegawaian', 50)->default('Tetap Yayasan'); // Tetap Yayasan, Tidak Tetap, Honorer, Kontrak, PNS DPK
            $table->string('jabatan', 100)->default('Guru Pengajar'); // Guru Pengajar, Kepala Sekolah, Wakil Kepala Sekolah, TU, Petugas
            $table->string('no_sk_pengangkatan', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->date('tmt_kerja')->nullable(); // Tanggal mulai bekerja
            $table->boolean('status_aktif')->default(true);
            $table->string('unit_kerja', 100)->nullable();

            // 4. Data Pendidikan
            $table->string('pendidikan_terakhir', 50)->default('S1'); // SMA/SMK, D3, D4, S1, S2, S3
            $table->string('jurusan_prodi', 150)->nullable();
            $table->string('nama_institusi', 150)->nullable();
            $table->string('tahun_lulus', 4)->nullable();
            $table->string('gelar', 50)->nullable(); // S.Pd., M.Kom., dll.

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gurus');
    }
};
