<?php

namespace App\Services\GuruImport;

class GuruImportSchema
{
    /**
     * Header kolom template resmi Import Data Guru & PTK (46 kolom).
     */
    public const HEADERS = [
        'No',
        'Nama Lengkap',
        'Gelar',
        'JK',
        'NIK',
        'NUPTK',
        'NIP',
        'NIP Yayasan',
        'Tempat Lahir',
        'Tanggal Lahir',
        'Agama',
        'Status Perkawinan',
        'Nomor KK',
        'Telepon / HP',
        'Email',
        'Alamat',
        'RT',
        'RW',
        'Desa/Kelurahan',
        'Kecamatan',
        'Kabupaten/Kota',
        'Provinsi',
        'Kode Pos',
        'Status Kepegawaian',
        'Jabatan',
        'Unit Kerja',
        'Pendidikan Terakhir',
        'Jurusan/Prodi',
        'Nama Institusi',
        'Tahun Lulus',
        'No SK Pengangkatan',
        'Tanggal SK',
        'TMT Kerja',
        'Pangkat Golongan',
        'TMT Golongan',
        'TMT Jabatan',
        'Masa Kerja Tahun',
        'Masa Kerja Bulan',
        'Karpeg',
        'Karis/Karsu',
        'Nomor Taspen',
        'Nomor BPJS',
        'Nomor Serdik',
        'Nomor NPWP',
        'Lokasi Arsip Fisik',
        'Status Aktif',
    ];

    /**
     * Contoh baris data guru standar pada berkas template.
     */
    public const SAMPLE_ROW = [
        '1',
        'Budi Santoso',
        'S.Pd.',
        'L',
        '3203011505850001',
        '1847763664200012',
        '198505152010011005',
        'YYS-2020-001',
        'Cianjur',
        '1985-05-15',
        'Islam',
        'Menikah',
        '3203011001100002',
        '081234567890',
        'budisantoso@gmail.com',
        'Jl. Raya Cianjur No. 12',
        '001',
        '004',
        'Selajambe',
        'Sukaluyu',
        'Cianjur',
        'Jawa Barat',
        '43284',
        'Tetap Yayasan',
        'Guru Pengajar',
        'SMK',
        'S1',
        'Pendidikan Matematika',
        'Universitas Pendidikan Indonesia',
        '2008',
        'SK/YYS/001/2015',
        '2015-07-01',
        '2015-07-15',
        'III/b',
        '2019-04-01',
        '2015-07-15',
        '9',
        '4',
        '',
        '',
        '',
        '',
        '',
        '',
        'Lemari A-01',
        'Aktif',
    ];

    /**
     * Nilai default baris terpetakan.
     */
    public const DEFAULT_ROW_DATA = [
        'nama_lengkap' => '',
        'gelar' => '',
        'jenis_kelamin' => '',
        'nik' => '',
        'nuptk' => '',
        'nip' => '',
        'nip_yayasan' => '',
        'tempat_lahir' => '',
        'tanggal_lahir' => '',
        'agama' => '',
        'status_perkawinan' => '',
        'nomor_kk' => '',
        'telepon' => '',
        'hp' => '',
        'email' => '',
        'alamat' => '',
        'rt' => '',
        'rw' => '',
        'desa' => '',
        'kecamatan' => '',
        'kabupaten' => '',
        'provinsi' => '',
        'kode_pos' => '',
        'status_kepegawaian' => '',
        'jabatan' => '',
        'unit_kerja' => '',
        'pendidikan_terakhir' => '',
        'jurusan_prodi' => '',
        'nama_institusi' => '',
        'tahun_lulus' => '',
        'no_sk_pengangkatan' => '',
        'tanggal_sk' => '',
        'tmt_kerja' => '',
        'pangkat_golongan' => '',
        'tmt_golongan' => '',
        'tmt_jabatan' => '',
        'masa_kerja_tahun' => '',
        'masa_kerja_bulan' => '',
        'karpeg' => '',
        'karis_karsu' => '',
        'nomor_taspen' => '',
        'nomor_bpjs' => '',
        'nomor_serdik' => '',
        'nomor_npwp' => '',
        'lokasi_arsip_fisik' => '',
        'status_aktif' => '',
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
            'nama_lengkap' => ['namalengkap', 'nama', 'namaguru', 'namaptk', 'namapegawai', 'namatenagapendidik'],
            'gelar' => ['gelar', 'gelarakademik', 'gelarbelakang'],
            'jenis_kelamin' => ['jk', 'jeniskelamin', 'lp', 'kelamin', 'gender'],
            'nik' => ['nik', 'noktp', 'nomorktp', 'nikktp'],
            'nuptk' => ['nuptk', 'nonuptk', 'nomornuptk'],
            'nip' => ['nip', 'nonip', 'nomornip'],
            'nip_yayasan' => ['nipyayasan', 'niy', 'nigk', 'niynigk', 'nomorinindukyayasan'],
            'tempat_lahir' => ['tempatlahir', 'tmplahir', 'kotalahir'],
            'tanggal_lahir' => ['tanggallahir', 'tgllahir', 'lahir'],
            'agama' => ['agama', 'kepercayaan'],
            'status_perkawinan' => ['statusperkawinan', 'statusnikah', 'statuskawin', 'perkawinan'],
            'nomor_kk' => ['nomorkk', 'nokk', 'kartukeluarga'],
            'telepon' => ['teleponhp', 'telepon', 'notelp', 'nomortelepon', 'telp'],
            'hp' => ['hp', 'nohp', 'nomorhp', 'nowa', 'nomorwa', 'whatsapp', 'handphone'],
            'email' => ['email', 'alamatemail', 'surel'],
            'alamat' => ['alamat', 'alamatjalan', 'alamatrumah', 'alamatlengkap'],
            'rt' => ['rt'],
            'rw' => ['rw'],
            'desa' => ['desakelurahan', 'desa', 'kelurahan'],
            'kecamatan' => ['kecamatan', 'kec'],
            'kabupaten' => ['kabupatenkota', 'kabupaten', 'kota', 'kabkota'],
            'provinsi' => ['provinsi', 'propinsi', 'prov'],
            'kode_pos' => ['kodepos', 'kdpos'],
            'status_kepegawaian' => ['statuskepegawaian', 'kepegawaian', 'statuspegawai'],
            'jabatan' => ['jabatan', 'jenisptk', 'jabatanstruktural', 'tugastambahan', 'posisi'],
            'unit_kerja' => ['unitkerja', 'satuanpendidikan', 'unit'],
            'pendidikan_terakhir' => ['pendidikanterakhir', 'jenjangpendidikan', 'pendidikan', 'ijazahterakhir'],
            'jurusan_prodi' => ['jurusanprodi', 'programstudi', 'prodi', 'jurusan', 'bidangstudi'],
            'nama_institusi' => ['namainstitusi', 'perguruantinggi', 'universitas', 'kampus', 'asalperguruantinggi', 'institusi'],
            'tahun_lulus' => ['tahunlulus', 'thnlulus'],
            'no_sk_pengangkatan' => ['noskpengangkatan', 'skpengangkatan', 'nosk', 'nomorsk', 'skawal'],
            'tanggal_sk' => ['tanggalsk', 'tglsk', 'tanggalskpengangkatan'],
            'tmt_kerja' => ['tmtkerja', 'tmtpengangkatan', 'tmtawal', 'tanggalmulaikerja'],
            'pangkat_golongan' => ['pangkatgolongan', 'golongan', 'pangkat', 'golonganruang'],
            'tmt_golongan' => ['tmtgolongan', 'tmtpangkat', 'tmtpns'],
            'tmt_jabatan' => ['tmtjabatan'],
            'masa_kerja_tahun' => ['masakerjatahun', 'mktahun', 'masakerjathn'],
            'masa_kerja_bulan' => ['masakerjabulan', 'mkbulan', 'masakerjabln'],
            'karpeg' => ['karpeg', 'nokarpeg', 'nomorkarpeg'],
            'karis_karsu' => ['kariskarsu', 'karis', 'karsu', 'nokariskarsu'],
            'nomor_taspen' => ['nomortaspen', 'notaspen', 'taspen'],
            'nomor_bpjs' => ['nomorbpjs', 'nobpjs', 'bpjs', 'bpjskesehatan'],
            'nomor_serdik' => ['nomorserdik', 'noserdik', 'serdik', 'nosertifikatpendidik', 'nrg'],
            'nomor_npwp' => ['nomornpwp', 'npwp', 'nonpwp'],
            'lokasi_arsip_fisik' => ['lokasiarsipfisik', 'lokasiarsip', 'arsipfisik', 'lemariarsip'],
            'status_aktif' => ['statusaktif', 'status', 'aktif', 'keaktifan'],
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
            'namaguru' => true,
            'namaptk' => true,
            'namapegawai' => true,
        ];
    }

    /**
     * @return array<string, bool>
     */
    public static function guruMarkerSet(): array
    {
        return [
            'nuptk' => true,
            'nip' => true,
            'nipyayasan' => true,
            'nik' => true,
            'jk' => true,
            'jeniskelamin' => true,
            'tempatlahir' => true,
            'tanggallahir' => true,
            'statuskepegawaian' => true,
            'jenisptk' => true,
            'jabatan' => true,
            'pendidikanterakhir' => true,
        ];
    }
}
