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
            // Prioritas Tinggi: Identitas kependudukan & keluarga
            $table->string('no_kk', 20)->nullable()->after('nik');
            $table->string('no_registrasi_akta_lahir', 60)->nullable()->after('no_kk');
            $table->string('email', 150)->nullable()->after('no_telepon');
            $table->string('alat_transportasi', 60)->nullable()->after('tinggal_dengan');

            // NIK & Tahun Lahir Orang Tua / Wali
            $table->string('ayah_nik', 20)->nullable()->after('ayah_nama');
            $table->unsignedSmallInteger('ayah_tahun_lahir')->nullable()->after('ayah_tanggal_lahir');

            $table->string('ibu_nik', 20)->nullable()->after('ibu_nama');
            $table->unsignedSmallInteger('ibu_tahun_lahir')->nullable()->after('ibu_tanggal_lahir');

            $table->string('wali_nik', 20)->nullable()->after('wali_nama');
            $table->unsignedSmallInteger('wali_tahun_lahir')->nullable()->after('wali_tanggal_lahir');

            // Prioritas Menengah: KIP / PIP & Rekening Penyaluran
            $table->boolean('penerima_kip')->default(false)->after('tanggal_diterima');
            $table->string('nomor_kip', 30)->nullable()->after('penerima_kip');
            $table->string('nama_di_kip', 150)->nullable()->after('nomor_kip');
            $table->boolean('layak_pip')->default(false)->after('nama_di_kip');
            $table->string('alasan_layak_pip', 255)->nullable()->after('layak_pip');
            $table->string('bank', 60)->nullable()->after('alasan_layak_pip');
            $table->string('nomor_rekening_bank', 40)->nullable()->after('bank');
            $table->string('rekening_atas_nama', 150)->nullable()->after('nomor_rekening_bank');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'no_kk',
                'no_registrasi_akta_lahir',
                'email',
                'alat_transportasi',
                'ayah_nik',
                'ayah_tahun_lahir',
                'ibu_nik',
                'ibu_tahun_lahir',
                'wali_nik',
                'wali_tahun_lahir',
                'penerima_kip',
                'nomor_kip',
                'nama_di_kip',
                'layak_pip',
                'alasan_layak_pip',
                'bank',
                'nomor_rekening_bank',
                'rekening_atas_nama',
            ]);
        });
    }
};
