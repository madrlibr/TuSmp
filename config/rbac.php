<?php

return [
    /*
     * Daftar modul RBAC bawaan. Dipakai oleh migration/seed agar setiap
     * instalasi memiliki modul yang sama dan dapat diperbarui ulang lewat
     * `php artisan db:seed --class=RbacSeeder`.
     */
    'modules' => [
        [
            'kode' => 'dashboard',
            'nama' => 'Dashboard',
            'grup' => 'Umum',
            'deskripsi' => 'Akses halaman dashboard sesuai role pengguna.',
            'urutan' => 1,
        ],
        [
            'kode' => 'users',
            'nama' => 'Kelola User',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Pengelolaan akun Admin, Guru, Tendik, dan Siswa.',
            'urutan' => 2,
        ],
        [
            'kode' => 'students',
            'nama' => 'Data Siswa',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Data induk siswa, orang tua, pendidikan, kegemaran, dan berkas.',
            'urutan' => 3,
        ],
        [
            'kode' => 'documents',
            'nama' => 'Document Siswa',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Master jenis dokumen yang wajib diunggah siswa.',
            'urutan' => 4,
        ],
        [
            'kode' => 'kelas',
            'nama' => 'Kelas',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Data rombongan belajar dan jumlah siswa per kelas.',
            'urutan' => 5,
        ],
        [
            'kode' => 'tingkat',
            'nama' => 'Tingkat',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Data tingkatan kelas VII, VIII, dan IX.',
            'urutan' => 6,
        ],
        [
            'kode' => 'tahun_ajaran',
            'nama' => 'Tahun Ajaran',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Periode tahun ajaran aktif dan riwayatnya.',
            'urutan' => 7,
        ],
        [
            'kode' => 'jadwal_harian',
            'nama' => 'Jadwal Harian',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Jam masuk, pulang, toleransi, dan hari libur mingguan.',
            'urutan' => 8,
        ],
        [
            'kode' => 'kalender_libur',
            'nama' => 'Kalender Libur',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Agenda libur sekolah dan hari besar.',
            'urutan' => 9,
        ],
        [
            'kode' => 'profile_sekolah',
            'nama' => 'Profil Sekolah',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Konten halaman publik sekolah: banner, berita, galeri, dan CTA.',
            'urutan' => 10,
        ],
        [
            'kode' => 'naik_kelas',
            'nama' => 'Naik Kelas',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Proses kenaikan kelas dan enrolmen siswa.',
            'urutan' => 11,
        ],
        [
            'kode' => 'alumni',
            'nama' => 'Alumni',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Data dan arsip siswa lulusan.',
            'urutan' => 12,
        ],
        [
            'kode' => 'cetak_kartu',
            'nama' => 'Cetak Kartu Massal',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Cetak kartu siswa dan kartu absensi secara massal.',
            'urutan' => 13,
        ],
        [
            'kode' => 'guru',
            'nama' => 'Data Guru',
            'grup' => 'Kepegawaian',
            'deskripsi' => 'Data induk guru dan tenaga pendidik.',
            'urutan' => 14,
        ],
        [
            'kode' => 'berkas_guru',
            'nama' => 'Jenis Berkas Guru',
            'grup' => 'Kepegawaian',
            'deskripsi' => 'Master jenis berkas kepegawaian guru.',
            'urutan' => 15,
        ],
        [
            'kode' => 'lokasi_arsip',
            'nama' => 'Lokasi Arsip',
            'grup' => 'Kepegawaian',
            'deskripsi' => 'Lokasi penyimpanan arsip fisik sekolah.',
            'urutan' => 16,
        ],
        [
            'kode' => 'absensi_scan',
            'nama' => 'Scan Absensi',
            'grup' => 'Absensi',
            'deskripsi' => 'Scan QR kartu siswa untuk presensi masuk dan pulang.',
            'urutan' => 17,
        ],
        [
            'kode' => 'absensi_manual',
            'nama' => 'Absensi Manual',
            'grup' => 'Absensi',
            'deskripsi' => 'Pencatatan kehadiran secara manual.',
            'urutan' => 18,
        ],
        [
            'kode' => 'absensi_koreksi',
            'nama' => 'Koreksi Absensi',
            'grup' => 'Absensi',
            'deskripsi' => 'Perbaikan data absensi yang sudah tercatat.',
            'urutan' => 19,
        ],
        [
            'kode' => 'absensi_koreksi_massal',
            'nama' => 'Koreksi Massal',
            'grup' => 'Absensi',
            'deskripsi' => 'Koreksi absensi untuk banyak siswa sekaligus.',
            'urutan' => 20,
        ],
        [
            'kode' => 'absensi_rekap',
            'nama' => 'Rekap Absensi',
            'grup' => 'Absensi',
            'deskripsi' => 'Rekapitulasi dan ekspor laporan kehadiran siswa dan guru.',
            'urutan' => 21,
        ],
        [
            'kode' => 'absensi_import',
            'nama' => 'Impor Absensi',
            'grup' => 'Absensi',
            'deskripsi' => 'Impor data absensi dari berkas spreadsheet.',
            'urutan' => 22,
        ],
        [
            'kode' => 'pengaturan_lokasi',
            'nama' => 'Pengaturan Lokasi & Jadwal',
            'grup' => 'Absensi',
            'deskripsi' => 'Titik koordinat sekolah dan radius izin scan.',
            'urutan' => 23,
        ],
        [
            'kode' => 'portal_siswa',
            'nama' => 'Portal Siswa',
            'grup' => 'Portal Siswa',
            'deskripsi' => 'Akses siswa ke data pribadi, berkas, dan riwayat absensi.',
            'urutan' => 24,
        ],
        [
            'kode' => 'hak_akses',
            'nama' => 'Hak Akses RBAC',
            'grup' => 'Keamanan',
            'deskripsi' => 'Pengelolaan hak akses CRUD per user per modul.',
            'urutan' => 25,
        ],
        [
            'kode' => 'manajemen_password',
            'nama' => 'Manajemen Password',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Ubah password siswa per kelas, ekspor, dan cetak akun siswa.',
            'urutan' => 26,
        ],
        [
            'kode' => 'mata_pelajaran',
            'nama' => 'Mata Pelajaran',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Data mata pelajaran, kode, guru pengajar, dan statusnya.',
            'urutan' => 27,
        ],
        [
            'kode' => 'jam_pelajaran',
            'nama' => 'Jam Pelajaran',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Slot waktu kegiatan belajar, istirahat, dan hari berlakunya.',
            'urutan' => 28,
        ],
        [
            'kode' => 'jadwal_pelajaran',
            'nama' => 'Jadwal Pelajaran',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Penyusunan jadwal mata pelajaran per hari, kelas, dan jam.',
            'urutan' => 29,
        ],
        [
            'kode' => 'wali_kelas',
            'nama' => 'Wali Kelas',
            'grup' => 'Administrasi TU',
            'deskripsi' => 'Penugasan guru sebagai wali kelas beserta tahun ajaran dan statusnya.',
            'urutan' => 30,
        ],
        [
            'kode' => 'survey',
            'nama' => 'Data Survey',
            'grup' => 'Manajemen Survey',
            'deskripsi' => 'Pengelolaan data induk survey sekolah.',
            'urutan' => 31,
        ],
        [
            'kode' => 'kategori_survey',
            'nama' => 'Kategori Survey',
            'grup' => 'Manajemen Survey',
            'deskripsi' => 'Pengelolaan kategori berdasarkan data survey.',
            'urutan' => 32,
        ],
        [
            'kode' => 'pertanyaan_survey',
            'nama' => 'Pertanyaan Survey',
            'grup' => 'Manajemen Survey',
            'deskripsi' => 'Pengelolaan pertanyaan survey berdasarkan kategori.',
            'urutan' => 33,
        ],
        [
            'kode' => 'hasil_survey',
            'nama' => 'Hasil Survey',
            'grup' => 'Manajemen Survey',
            'deskripsi' => 'Rekap hasil pengisian survey per kelas dan detail per siswa.',
            'urutan' => 34,
        ],
    ],

    /*
     * Izin default berdasarkan role. Role admin selalu memiliki akses penuh
     * (ditangani di HakAksesService) dan baris pada rbac_permissions berfungsi
     * sebagai penimpa (override) izin default tersebut.
     */
    'role_defaults' => [
        'guru' => [
            'dashboard' => ['view'],
            'absensi_scan' => ['view', 'create'],
            'absensi_manual' => ['view', 'create'],
            'absensi_koreksi' => ['view', 'update'],
            'absensi_koreksi_massal' => ['view', 'create'],
            'absensi_rekap' => ['view'],
            'absensi_import' => ['view', 'create'],
        ],
        'tendik' => [
            'dashboard' => ['view'],
        ],
        'siswa' => [
            'dashboard' => ['view'],
            'portal_siswa' => ['view', 'create', 'update', 'delete'],
        ],
    ],
];
