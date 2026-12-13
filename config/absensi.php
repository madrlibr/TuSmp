<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pola QR Kartu Lama
    |--------------------------------------------------------------------------
    |
    | Setiap entri adalah regex PCRE dengan group bernama `nisn`, misalnya:
    |   '/absen\?nisn=(?P<nisn>\d{10})/'
    |
    | Format QR kartu lama belum diketahui, jadi array ini sengaja kosong.
    | Parser selalu menerima format `S:<NISN>` terlebih dahulu. Begitu contoh
    | kartu tersedia, tambahkan pola di sini tanpa mengubah aturan absensi.
    |
    */
    'qr_legacy_patterns' => [],

];
