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
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();

            // Identitas Pribadi
            $table->string('nama', 150)->index();
            $table->string('nama_panggilan', 80)->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->index();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('agama', 40)->nullable();
            $table->string('kewarganegaraan', 60)->nullable()->default('Indonesia');
            $table->unsignedTinyInteger('anak_ke')->nullable();
            $table->unsignedTinyInteger('jumlah_saudara_kandung')->nullable()->default(0);
            $table->unsignedTinyInteger('jumlah_saudara_tiri')->nullable()->default(0);
            $table->unsignedTinyInteger('jumlah_saudara_angkat')->nullable()->default(0);
            $table->string('status_anak', 40)->nullable();
            $table->string('bahasa_sehari_hari', 80)->nullable();

            // Keterangan Tempat Tinggal
            $table->text('alamat')->nullable();
            $table->string('no_telepon', 30)->nullable();
            $table->string('tinggal_dengan', 40)->nullable();
            $table->decimal('jarak_ke_sekolah_km', 5, 2)->nullable();

            // Keterangan Kesehatan
            $table->string('golongan_darah', 20)->nullable();
            $table->text('penyakit_pernah_diderita')->nullable();
            $table->text('kelainan_jasmani')->nullable();
            $table->decimal('tinggi_badan_cm', 5, 1)->nullable();
            $table->decimal('berat_badan_kg', 5, 1)->nullable();
            $table->decimal('lingkar_kepala_cm', 5, 1)->nullable();

            // Keterangan Pendidikan
            $table->string('tamatan_sd_mi', 150)->nullable();
            $table->date('tanggal_lulus_sd')->nullable();
            $table->string('nomor_sttb', 80)->nullable();
            $table->string('lama_belajar', 40)->nullable();
            $table->string('pindahan_dari_sekolah', 150)->nullable();
            $table->text('alasan_pindahan')->nullable();
            $table->date('tanggal_diterima')->nullable();

            // Keterangan Ayah Kandung
            $table->string('ayah_nama', 150)->nullable();
            $table->string('ayah_tempat_lahir', 100)->nullable();
            $table->date('ayah_tanggal_lahir')->nullable();
            $table->string('ayah_agama', 40)->nullable();
            $table->string('ayah_pendidikan', 80)->nullable();
            $table->string('ayah_pekerjaan', 100)->nullable();
            $table->string('ayah_penghasilan_per_bulan', 80)->nullable();
            $table->text('ayah_alamat')->nullable();
            $table->string('ayah_no_wa', 30)->nullable();
            $table->string('ayah_status_hidup', 30)->nullable();
            $table->unsignedSmallInteger('ayah_tahun_meninggal')->nullable();

            // Keterangan Ibu Kandung
            $table->string('ibu_nama', 150)->nullable();
            $table->string('ibu_tempat_lahir', 100)->nullable();
            $table->date('ibu_tanggal_lahir')->nullable();
            $table->string('ibu_agama', 40)->nullable();
            $table->string('ibu_pendidikan', 80)->nullable();
            $table->string('ibu_pekerjaan', 100)->nullable();
            $table->string('ibu_penghasilan_per_bulan', 80)->nullable();
            $table->text('ibu_alamat')->nullable();
            $table->string('ibu_no_wa', 30)->nullable();
            $table->string('ibu_status_hidup', 30)->nullable();
            $table->unsignedSmallInteger('ibu_tahun_meninggal')->nullable();

            // Keterangan Wali
            $table->string('wali_nama', 150)->nullable();
            $table->string('wali_tempat_lahir', 100)->nullable();
            $table->date('wali_tanggal_lahir')->nullable();
            $table->string('wali_agama', 40)->nullable();
            $table->string('wali_kewarganegaraan', 60)->nullable();
            $table->string('wali_pendidikan', 80)->nullable();
            $table->string('wali_pekerjaan', 100)->nullable();
            $table->string('wali_penghasilan_per_bulan', 80)->nullable();
            $table->text('wali_alamat')->nullable();
            $table->string('wali_no_wa', 30)->nullable();

            // Kegemaran Siswa
            $table->text('kegemaran_kesenian')->nullable();
            $table->text('kegemaran_olahraga')->nullable();
            $table->string('prestasi_1', 200)->nullable();
            $table->string('prestasi_2', 200)->nullable();
            $table->string('prestasi_3', 200)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
