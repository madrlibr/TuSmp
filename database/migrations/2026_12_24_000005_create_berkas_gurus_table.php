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
        Schema::create('berkas_gurus', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama_berkas', 150);
            $table->string('kategori', 50)->default('Identitas Diri');
            $table->text('keterangan')->nullable();
            $table->string('format_diizinkan', 100)->default('pdf,jpg,jpeg,png');
            $table->unsignedInteger('max_size_mb')->default(5);
            $table->boolean('wajib')->default(false);
            $table->boolean('status')->default(true);
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();
        });

        // Seed data awal sesuai kategori dokumen arsip kepegawaian standar
        $defaults = [
            [
                'kode' => 'sk_pengangkatan',
                'nama_berkas' => 'SK Pengangkatan Awal / Berkala',
                'kategori' => 'Kepegawaian & SK',
                'keterangan' => 'Surat Keputusan pengangkatan guru tetap, honorer, atau SK kenaikan berkala.',
                'wajib' => true,
                'urutan' => 1,
            ],
            [
                'kode' => 'ktp',
                'nama_berkas' => 'Kartu Tanda Penduduk (KTP)',
                'kategori' => 'Identitas Diri',
                'keterangan' => 'Scan / foto e-KTP asli yang masih berlaku.',
                'wajib' => true,
                'urutan' => 2,
            ],
            [
                'kode' => 'kk',
                'nama_berkas' => 'Kartu Keluarga (KK)',
                'kategori' => 'Identitas Diri',
                'keterangan' => 'Scan Kartu Keluarga terbaru.',
                'wajib' => true,
                'urutan' => 3,
            ],
            [
                'kode' => 'ijazah',
                'nama_berkas' => 'Ijazah Pendidikan Terakhir',
                'kategori' => 'Kualifikasi & Ijazah',
                'keterangan' => 'Scan ijazah S1/S2/D4/D3 pendidikan terakhir yang telah dilegalisir.',
                'wajib' => true,
                'urutan' => 4,
            ],
            [
                'kode' => 'transkrip',
                'nama_berkas' => 'Transkrip Nilai Akademik',
                'kategori' => 'Kualifikasi & Ijazah',
                'keterangan' => 'Transkrip nilai jenjang pendidikan terakhir.',
                'wajib' => false,
                'urutan' => 5,
            ],
            [
                'kode' => 'npwp',
                'nama_berkas' => 'Kartu NPWP',
                'kategori' => 'Identitas Diri',
                'keterangan' => 'Kartu Nomor Pokok Wajib Pajak untuk administrasi penggajian dan pajak.',
                'wajib' => true,
                'urutan' => 6,
            ],
            [
                'kode' => 'karpeg',
                'nama_berkas' => 'Kartu Pegawai (Karpeg)',
                'kategori' => 'Kepegawaian & SK',
                'keterangan' => 'Kartu pegawai resmi yayasan atau kedinasan.',
                'wajib' => false,
                'urutan' => 7,
            ],
            [
                'kode' => 'karis_karsu',
                'nama_berkas' => 'Kartu Istri / Suami (Karis/Karsu)',
                'kategori' => 'Identitas Diri',
                'keterangan' => 'Bagi pegawai yang telah menikah.',
                'wajib' => false,
                'urutan' => 8,
            ],
            [
                'kode' => 'bpjs',
                'nama_berkas' => 'Kartu BPJS Kesehatan / Ketenagakerjaan',
                'kategori' => 'Kesejahteraan & Asuransi',
                'keterangan' => 'Bukti kepesertaan jaminan kesehatan & ketenagakerjaan.',
                'wajib' => false,
                'urutan' => 9,
            ],
            [
                'kode' => 'taspen',
                'nama_berkas' => 'Kartu Taspen',
                'kategori' => 'Kesejahteraan & Asuransi',
                'keterangan' => 'Bagi guru atau pegawai yang terdaftar Taspen.',
                'wajib' => false,
                'urutan' => 10,
            ],
            [
                'kode' => 'serdik',
                'nama_berkas' => 'Sertifikat Pendidik (Serdik)',
                'kategori' => 'Sertifikasi & Pelatihan',
                'keterangan' => 'Sertifikat guru profesional yang telah lulus PPG/Sertifikasi.',
                'wajib' => false,
                'urutan' => 11,
            ],
            [
                'kode' => 'sertifikat_diklat',
                'nama_berkas' => 'Sertifikat Pelatihan / Diklat',
                'kategori' => 'Sertifikasi & Pelatihan',
                'keterangan' => 'Sertifikat keahlian teknis, workshop, atau pelatihan guru.',
                'wajib' => false,
                'urutan' => 12,
            ],
            [
                'kode' => 'lainnya',
                'nama_berkas' => 'Dokumen Lainnya',
                'kategori' => 'Lainnya',
                'keterangan' => 'Dokumen pendukung lainnya seperti piagam penghargaan, SK tugas, dll.',
                'wajib' => false,
                'urutan' => 13,
            ],
        ];

        $now = now();
        foreach ($defaults as $d) {
            DB::table('berkas_gurus')->insert(array_merge($d, [
                'format_diizinkan' => 'pdf,jpg,jpeg,png',
                'max_size_mb' => 5,
                'status' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('berkas_gurus');
    }
};
