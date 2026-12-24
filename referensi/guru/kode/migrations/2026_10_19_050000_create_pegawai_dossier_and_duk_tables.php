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
        // 1. Tambah kolom kepangkatan, DUK, identitas kedinasan di tabel gurus
        Schema::table('gurus', function (Blueprint $table) {
            $table->string('pangkat_golongan', 50)->nullable()->after('status_kepegawaian');
            $table->date('tmt_golongan')->nullable()->after('pangkat_golongan');
            $table->date('tmt_jabatan')->nullable()->after('tmt_golongan');
            $table->unsignedSmallInteger('masa_kerja_tahun')->default(0)->after('tmt_jabatan');
            $table->unsignedSmallInteger('masa_kerja_bulan')->default(0)->after('masa_kerja_tahun');
            $table->string('karpeg', 50)->nullable()->after('nomor_kk');
            $table->string('karis_karsu', 50)->nullable()->after('karpeg');
            $table->string('nomor_taspen', 50)->nullable()->after('karis_karsu');
            $table->string('nomor_bpjs', 50)->nullable()->after('nomor_taspen');
            $table->string('nomor_serdik', 50)->nullable()->after('nomor_bpjs');
            $table->string('nomor_npwp', 30)->nullable()->after('nomor_serdik');
            $table->string('lokasi_arsip_fisik', 150)->nullable()->after('unit_kerja');
        });

        // 2. Susunan Anggota Keluarga Pegawai (Buku Induk Pegawai)
        Schema::create('pegawai_keluargas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->string('hubungan', 50); // Suami, Istri, Anak, Orang Tua, Tanggungan
            $table->string('nama', 255);
            $table->string('nik', 20)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->default('L');
            $table->string('pekerjaan', 100)->nullable();
            $table->string('status_perkawinan', 50)->nullable();
            $table->boolean('dapat_tunjangan')->default(false);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        // 3. Riwayat Jenjang Pendidikan Pegawai (Buku Induk Pegawai)
        Schema::create('pegawai_riwayat_pendidikans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->string('jenjang', 50); // SD, SMP, SMA/SMK, D1, D2, D3, D4, S1, S2, S3
            $table->string('nama_institusi', 255);
            $table->string('jurusan_prodi', 255)->nullable();
            $table->string('tahun_masuk', 4)->nullable();
            $table->string('tahun_lulus', 4);
            $table->string('nomor_ijazah', 100)->nullable();
            $table->string('gelar', 50)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        // 4. Riwayat Jabatan / Kepangkatan / SK Pegawai (Buku Induk Pegawai & DUK)
        Schema::create('pegawai_riwayat_jabatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->string('jenis', 50)->default('Jabatan'); // Jabatan, Kepangkatan, Kenaikan Gaji Berkala, Mutasi
            $table->string('nama_jabatan_pangkat', 255);
            $table->string('golongan_ruang', 50)->nullable();
            $table->string('no_sk', 150);
            $table->date('tanggal_sk')->nullable();
            $table->date('tmt');
            $table->string('pejabat_penetap', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        // 5. Arsip Dokumen Digital / File Perorangan Pegawai
        Schema::create('pegawai_dokumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->string('kategori_dokumen', 50); // sk_pengangkatan, karpeg, karis_karsu, taspen, bpjs, serdik, ijazah, transkrip, ktp, kk, npwp, sertifikat_diklat, lainnya
            $table->string('nama_dokumen', 255);
            $table->string('nomor_dokumen', 150)->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->string('file_path', 255);
            $table->string('file_nama_asli', 255)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_ext', 10)->nullable();
            $table->string('lokasi_fisik', 150)->nullable(); // Misal: Bantex Lemari A-03 / Box File Pegawai
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pegawai_dokumens');
        Schema::dropIfExists('pegawai_riwayat_jabatans');
        Schema::dropIfExists('pegawai_riwayat_pendidikans');
        Schema::dropIfExists('pegawai_keluargas');

        Schema::table('gurus', function (Blueprint $table) {
            $table->dropColumn([
                'pangkat_golongan',
                'tmt_golongan',
                'tmt_jabatan',
                'masa_kerja_tahun',
                'masa_kerja_bulan',
                'karpeg',
                'karis_karsu',
                'nomor_taspen',
                'nomor_bpjs',
                'nomor_serdik',
                'nomor_npwp',
                'lokasi_arsip_fisik',
            ]);
        });
    }
};
