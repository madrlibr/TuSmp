<?php

namespace App\Services\TendikImport;

class TendikImportSchema
{
    /**
     * Header kolom template resmi Import Data Tendik (51 kolom sesuai format Dapodik PTK).
     */
    public const HEADERS = [
        'No',
        'Nama',
        'NUPTK',
        'JK',
        'Tempat Lahir',
        'Tanggal Lahir',
        'NIP',
        'Status Kepegawaian',
        'Jenis PTK',
        'Agama',
        'Alamat Jalan',
        'RT',
        'RW',
        'Nama Dusun',
        'Desa/Kelurahan',
        'Kecamatan',
        'Kode Pos',
        'Telepon',
        'HP',
        'Email',
        'Tugas Tambahan',
        'SK CPNS',
        'Tanggal CPNS',
        'SK Pengangkatan',
        'TMT Pengangkatan',
        'Lembaga Pengangkatan',
        'Pangkat Golongan',
        'Sumber Gaji',
        'Nama Ibu Kandung',
        'Status Perkawinan',
        'Nama Suami/Istri',
        'NIP Suami/Istri',
        'Pekerjaan Suami/Istri',
        'TMT PNS',
        'Sudah Lisensi Kepala Sekolah',
        'Pernah Diklat Kepengawasan',
        'Keahlian Braille',
        'Keahlian Bahasa Isyarat',
        'NPWP',
        'Nama Wajib Pajak',
        'Kewarganegaraan',
        'Bank',
        'Nomor Rekening Bank',
        'Rekening Atas Nama',
        'NIK',
        'No KK',
        'Karpeg',
        'Karis/Karsu',
        'Lintang',
        'Bujur',
        'NUKS',
    ];

    /**
     * Contoh baris data tendik standar pada berkas template (51 kolom).
     */
    public const SAMPLE_ROW = [
        '1',
        'Dedi Suryadi',
        '1234567890123456',
        'L',
        'Bandung',
        '1988-03-12',
        '198803122015011002',
        'Tenaga Honor Sekolah',
        'Tenaga Administrasi Sekolah',
        'Islam',
        'Jl. Raya Cipatat No. 10',
        '002',
        '005',
        'Cipatat',
        'Cipatat',
        'Cipatat',
        '40554',
        '',
        '081234567890',
        'dedi.suryadi@tusmp.sch.id',
        'Operator Sekolah',
        '',
        '',
        'SK/TU/001/2018',
        '2018-07-01',
        'Kepala Sekolah',
        '',
        'BOS',
        'Siti Aminah',
        'Kawin',
        'Rina Kartika',
        '',
        'Ibu Rumah Tangga',
        '',
        'Tidak',
        'Tidak',
        'Tidak',
        'Tidak',
        '123456789012345',
        'Dedi Suryadi',
        'ID',
        'BJB',
        '0012345678901',
        'Dedi Suryadi',
        '3217011203880001',
        '3217010101100002',
        '',
        '',
        '-6.8351234',
        '107.3456789',
        '',
    ];

    /**
     * Nilai default baris terpetakan.
     */
    public const DEFAULT_ROW_DATA = [
        'nama_lengkap' => '',
        'nuptk' => '',
        'jenis_kelamin' => '',
        'tempat_lahir' => '',
        'tanggal_lahir' => '',
        'nip' => '',
        'status_kepegawaian' => '',
        'jenis_ptk' => '',
        'agama' => '',
        'alamat_jalan' => '',
        'rt' => '',
        'rw' => '',
        'nama_dusun' => '',
        'desa_kelurahan' => '',
        'kecamatan' => '',
        'kode_pos' => '',
        'telepon' => '',
        'hp' => '',
        'email' => '',
        'tugas_tambahan' => '',
        'sk_cpns' => '',
        'tanggal_cpns' => '',
        'sk_pengangkatan' => '',
        'tmt_pengangkatan' => '',
        'lembaga_pengangkatan' => '',
        'pangkat_golongan' => '',
        'sumber_gaji' => '',
        'nama_ibu_kandung' => '',
        'status_perkawinan' => '',
        'nama_suami_istri' => '',
        'nip_suami_istri' => '',
        'pekerjaan_suami_istri' => '',
        'tmt_pns' => '',
        'sudah_lisensi_kepala_sekolah' => '',
        'pernah_diklat_kepengawasan' => '',
        'keahlian_braille' => '',
        'keahlian_bahasa_isyarat' => '',
        'npwp' => '',
        'nama_wajib_pajak' => '',
        'kewarganegaraan' => '',
        'bank' => '',
        'nomor_rekening_bank' => '',
        'rekening_atas_nama' => '',
        'nik' => '',
        'no_kk' => '',
        'karpeg' => '',
        'karis_karsu' => '',
        'lintang' => '',
        'bujur' => '',
        'nuks' => '',
    ];

    /**
     * Awalan baris tanda tangan / catatan bawah tabel Dapodik yang diabaikan.
     */
    public const IGNORED_NAME_PREFIXES = [
        'mengetahui',
        'kepala sekolah',
        'total',
        'jumlah',
        'catatan',
        'dicetak',
        'keterangan',
    ];

    /**
     * Kamus alias nama kolom spreadsheet (Dapodik PTK maupun template internal) ke field internal.
     *
     * @return array<string, string>
     */
    public static function aliasLookup(): array
    {
        static $lookup = null;
        if ($lookup !== null) {
            return $lookup;
        }

        $aliases = [
            'nama_lengkap' => ['nama', 'namalengkap', 'namatendik', 'namaptk', 'namapegawai', 'namatenagakependidikan'],
            'nuptk' => ['nuptk', 'nonuptk', 'nomornuptk'],
            'jenis_kelamin' => ['jk', 'jeniskelamin', 'lp', 'kelamin', 'gender'],
            'tempat_lahir' => ['tempatlahir', 'tmplahir', 'kotalahir'],
            'tanggal_lahir' => ['tanggallahir', 'tgllahir', 'lahir'],
            'nip' => ['nip', 'nonip', 'nomornip'],
            'status_kepegawaian' => ['statuskepegawaian', 'kepegawaian', 'statuspegawai'],
            'jenis_ptk' => ['jenisptk', 'jabatan', 'posisi'],
            'agama' => ['agama', 'kepercayaan'],
            'alamat_jalan' => ['alamatjalan', 'alamat', 'alamatrumah', 'alamatlengkap'],
            'rt' => ['rt'],
            'rw' => ['rw'],
            'nama_dusun' => ['namadusun', 'dusun'],
            'desa_kelurahan' => ['desakelurahan', 'desa', 'kelurahan'],
            'kecamatan' => ['kecamatan', 'kec'],
            'kode_pos' => ['kodepos', 'kdpos'],
            'telepon' => ['telepon', 'notelp', 'nomortelepon', 'telp'],
            'hp' => ['hp', 'nohp', 'nomorhp', 'nowa', 'nomorwa', 'whatsapp', 'handphone', 'teleponhp'],
            'email' => ['email', 'alamatemail', 'surel'],
            'tugas_tambahan' => ['tugastambahan'],
            'sk_cpns' => ['skcpns', 'noskcpns'],
            'tanggal_cpns' => ['tanggalcpns', 'tglcpns'],
            'sk_pengangkatan' => ['skpengangkatan', 'noskpengangkatan', 'nosk', 'nomorsk', 'skawal'],
            'tmt_pengangkatan' => ['tmtpengangkatan', 'tmtkerja', 'tmtawal', 'tanggalmulaikerja'],
            'lembaga_pengangkatan' => ['lembagapengangkatan', 'lembaga'],
            'pangkat_golongan' => ['pangkatgolongan', 'golongan', 'pangkat', 'golonganruang'],
            'sumber_gaji' => ['sumbergaji'],
            'nama_ibu_kandung' => ['namaibukandung', 'ibukandung', 'namaibu'],
            'status_perkawinan' => ['statusperkawinan', 'statusnikah', 'statuskawin', 'perkawinan'],
            'nama_suami_istri' => ['namasuamiistri', 'suamiistri', 'namapasangan'],
            'nip_suami_istri' => ['nipsuamiistri', 'nippasangan'],
            'pekerjaan_suami_istri' => ['pekerjaansuamiistri', 'pekerjaanpasangan'],
            'tmt_pns' => ['tmtpns', 'tmtgolongan', 'tmtpangkat'],
            'sudah_lisensi_kepala_sekolah' => ['sudahlisensikepalasekolah', 'lisensikepalasekolah', 'lisensikepsek'],
            'pernah_diklat_kepengawasan' => ['pernahdiklatkepengawasan', 'diklatkepengawasan'],
            'keahlian_braille' => ['keahlianbraille', 'braille'],
            'keahlian_bahasa_isyarat' => ['keahlianbahasaisyarat', 'bahasaisyarat'],
            'npwp' => ['npwp', 'nonpwp', 'nomornpwp'],
            'nama_wajib_pajak' => ['namawajibpajak', 'wajibpajak'],
            'kewarganegaraan' => ['kewarganegaraan', 'warganegara'],
            'bank' => ['bank', 'namabank'],
            'nomor_rekening_bank' => ['nomorrekeningbank', 'norekeningbank', 'norekening', 'rekeningbank'],
            'rekening_atas_nama' => ['rekeningatasnama', 'atasnama', 'namarekening'],
            'nik' => ['nik', 'noktp', 'nomorktp', 'nikktp'],
            'no_kk' => ['nokk', 'nomorkk', 'kartukeluarga'],
            'karpeg' => ['karpeg', 'nokarpeg', 'nomorkarpeg'],
            'karis_karsu' => ['kariskarsu', 'karis', 'karsu', 'nokariskarsu'],
            'lintang' => ['lintang', 'latitude', 'lat'],
            'bujur' => ['bujur', 'longitude', 'lng', 'lon'],
            'nuks' => ['nuks', 'nonuks'],
        ];

        $lookup = [];
        foreach ($aliases as $canonical => $variants) {
            foreach ($variants as $variant) {
                $lookup[$variant] = $canonical;
            }
        }

        return $lookup;
    }

    /**
     * @return array<string, bool>
     */
    public static function nameMarkerSet(): array
    {
        return [
            'nama' => true,
            'namalengkap' => true,
            'namatendik' => true,
            'namaptk' => true,
            'namapegawai' => true,
        ];
    }

    /**
     * @return array<string, bool>
     */
    public static function tendikMarkerSet(): array
    {
        return [
            'nuptk' => true,
            'nip' => true,
            'nik' => true,
            'jk' => true,
            'jeniskelamin' => true,
            'tempatlahir' => true,
            'tanggallahir' => true,
            'statuskepegawaian' => true,
            'jenisptk' => true,
            'nuks' => true,
        ];
    }
}
