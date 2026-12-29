<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Identitas Sekolah
    |--------------------------------------------------------------------------
    |
    | Digunakan pada kop export / template Daftar Peserta Didik serta format
    | generate NIPD siswa: {2 digit tahun}{NPSN}{3 digit nomor urut}.
    |
    */
    'name' => env('SCHOOL_NAME', 'SMPN 3 CIPATAT'),
    'address' => env('SCHOOL_ADDRESS', 'Jl. Raya Cipatat, Kec. Cipatat, Kab. Bandung Barat'),
    'npsn' => env('SCHOOL_NPSN', '01234'),
    'dinas_region' => env('SCHOOL_DINAS_REGION', 'KABUPATEN BANDUNG BARAT'),
    'email_domain' => env('SCHOOL_EMAIL_DOMAIN', 'smpn3cipatat.sch.id'),
];
