<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Induk Peserta Didik - {{ $peserta_didik['nama_lengkap'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 20mm 18mm 22mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            line-height: 1.42;
            color: #111827;
            background: #ffffff;
        }

        .page-break {
            page-break-after: always;
        }

        /* ==================== HALAMAN SAMPUL (COVER) ==================== */
        .cover-wrap {
            width: 100%;
            text-align: center;
            padding-top: 10mm;
        }

        .cover-logo {
            margin: 0 auto 14mm auto;
            text-align: center;
        }

        .cover-logo img {
            max-width: 32mm;
            max-height: 32mm;
            width: auto;
            height: auto;
        }

        .cover-title {
            font-size: 15.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            line-height: 1.8;
            text-transform: uppercase;
            color: #111827;
            margin-bottom: 22mm;
        }

        .cover-box {
            width: 90%;
            margin: 0 auto;
            border: 1px solid #111827;
            padding: 14px 18px 18px 18px;
            text-align: left;
        }

        .cover-box table {
            width: 100%;
            border-collapse: collapse;
        }

        .cover-box td {
            padding: 7px 4px 5px 4px;
            font-size: 10pt;
            vertical-align: bottom;
        }

        .cover-box td.cb-label {
            width: 28%;
            font-weight: normal;
            letter-spacing: 0.2px;
            white-space: nowrap;
        }

        .cover-box td.cb-colon {
            width: 3%;
            text-align: center;
        }

        .cover-box td.cb-val {
            width: 69%;
            font-weight: bold;
            border-bottom: 1px dotted #374151;
            padding-bottom: 3px;
        }

        .cover-footer {
            margin-top: 46mm;
            text-align: center;
            font-size: 14.5pt;
            font-weight: bold;
            line-height: 1.75;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        /* ==================== KATA PENGANTAR & PETUNJUK ==================== */
        .center-heading {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 12px 0;
            letter-spacing: 0.3px;
        }

        .intro-p {
            text-align: justify;
            margin: 0 0 8px 0;
            font-size: 9.2pt;
            line-height: 1.45;
        }

        .roman-heading {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            margin-bottom: 6px;
        }

        .roman-heading td {
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            vertical-align: top;
            padding: 0;
        }

        .sub-heading-spaced {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 8px 0 6px 26px;
            letter-spacing: 1.5px;
        }

        .sub-heading-bold {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 12px 0 6px 26px;
        }

        .petunjuk-group-title {
            font-size: 9.2pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 9px 0 3px 14px;
        }

        .guide-table {
            width: 100%;
            border-collapse: collapse;
            margin-left: 14px;
        }

        .guide-table td {
            font-size: 8.9pt;
            line-height: 1.38;
            padding: 1.2px 0;
            vertical-align: top;
        }

        .guide-table td.g-num {
            width: 24px;
        }

        .guide-table td.g-sub {
            width: 18px;
        }

        .guide-note {
            margin-top: 10px;
            margin-left: 26px;
            font-size: 8.9pt;
            line-height: 1.42;
        }

        .khusus-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .khusus-table td {
            font-size: 8.9pt;
            font-weight: bold;
            vertical-align: top;
            padding: 2px 0;
            line-height: 1.4;
        }

        /* ==================== II. LEMBAR BUKU INDUK ==================== */
        .lembar-header {
            text-align: center;
            margin-bottom: 14px;
        }

        .lembar-header .lh-title {
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .lembar-header .lh-sub {
            font-size: 9.5pt;
            font-weight: normal;
            text-transform: uppercase;
        }

        .lembar-header .lh-nisn {
            display: inline-block;
            margin-top: 4px;
            font-size: 10pt;
            font-weight: bold;
            border-bottom: 1px dotted #374151;
            padding: 0 18px 2px 18px;
        }

        .section-title {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            padding-top: 8px;
            padding-bottom: 3px;
        }

        .induk-table {
            width: 100%;
            border-collapse: collapse;
        }

        .induk-table td {
            padding: 2.2px 2px;
            font-size: 9.1pt;
            vertical-align: bottom;
            line-height: 1.36;
        }

        .induk-table td.c-sec {
            width: 20px;
            font-weight: bold;
            vertical-align: top;
        }

        .induk-table td.c-num {
            width: 24px;
            vertical-align: top;
        }

        .induk-table td.c-label {
            width: 44%;
            vertical-align: top;
        }

        .induk-table td.c-sublabel {
            width: 44%;
            padding-left: 16px;
            vertical-align: top;
        }

        .induk-table td.c-colon {
            width: 12px;
            text-align: center;
            vertical-align: top;
        }

        .induk-table td.c-val {
            border-bottom: 1px dotted #4b5563;
            font-weight: normal;
            color: #111827;
            padding-left: 4px;
            padding-bottom: 1px;
            word-wrap: break-word;
        }

        .beasiswa-line {
            font-size: 8.9pt;
            padding: 2px 0;
        }

        .beasiswa-inline {
            display: inline-block;
            min-width: 75px;
            border-bottom: 1px dotted #4b5563;
            padding: 0 4px;
            text-align: center;
        }

        /* ==================== KOTAK PAS FOTO 3 x 4 ==================== */
        .pasfoto-section {
            width: 100%;
            margin-top: 22px;
            page-break-inside: avoid;
        }

        .pasfoto-table {
            width: 100%;
            border-collapse: collapse;
        }

        .pasfoto-table td.pf-col {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }

        .pasfoto-frame {
            width: 30mm;
            height: 40mm;
            border: 1px solid #374151;
            margin: 0 auto;
            text-align: center;
            overflow: hidden;
        }

        .pasfoto-frame img {
            width: 30mm;
            height: 40mm;
            display: block;
        }

        .pasfoto-placeholder {
            padding-top: 13mm;
            font-size: 8.5pt;
            color: #1f2937;
            line-height: 1.6;
        }

        .pasfoto-caption {
            width: 33mm;
            border: 1.2px solid #111827;
            margin: 4mm auto 0 auto;
            padding: 5px 4px;
            font-size: 8pt;
            line-height: 1.35;
            text-align: center;
        }
    </style>
</head>
<body>

    {{-- ==================== HALAMAN 1: SAMPUL (COVER) ==================== --}}
    <div class="cover-wrap page-break">
        <div class="cover-logo">
            <img src="{{ $school['logo_data_uri'] }}" alt="Logo Sekolah">
        </div>

        <div class="cover-title">
            BUKU INDUK PESERTA DIDIK<br>
            SEKOLAH MENENGAH PERTAMA NEGERI<br>
            (SMPN)
        </div>

        <div class="cover-box">
            <table>
                <tr>
                    <td class="cb-label">NAMA SEKOLAH</td>
                    <td class="cb-colon">:</td>
                    <td class="cb-val">{{ $school['name'] }}</td>
                </tr>
                <tr>
                    <td class="cb-label">NSS/NPSN</td>
                    <td class="cb-colon">:</td>
                    <td class="cb-val">{{ $school['npsn'] }}</td>
                </tr>
                <tr>
                    <td class="cb-label">ALAMAT</td>
                    <td class="cb-colon">:</td>
                    <td class="cb-val">{{ $school['address'] }}</td>
                </tr>
                <tr>
                    <td class="cb-label">&nbsp;</td>
                    <td class="cb-colon">&nbsp;</td>
                    <td class="cb-val">&nbsp;</td>
                </tr>
            </table>
        </div>

        <div class="cover-footer">
            DINAS PENDIDIKAN<br>
            {{ $school['region'] }}
        </div>
    </div>

    {{-- ==================== HALAMAN 2–3: KATA PENGANTAR & I. PETUNJUK PENGISIAN ==================== --}}
    <div class="page-break">
        <div class="center-heading">KATA PENGANTAR</div>

        <p class="intro-p">
            BUKU INDUK ini berisi data dan informasi serta pengembangan prestasi-prestasi siswa yang digunakan untuk kepentingan tertib administrasi pengelolaan sekolah.
        </p>
        <p class="intro-p">
            Buku Induk ini disesuaikan dengan Kurikulum Tingkat SMPN, ketentuan-ketentuan yang berlaku dari Pusat Pengembangan Kurikulum, Direktorat Sekolah Menengah Pertama dan Direktorat Jenderal Pendidikan Anak Usia Dini, Pendidikan Dasar, dan Pendidikan Menengah.
        </p>
        <p class="intro-p">
            Perubahan dan Penyempurnaan Buku Induk ini tetap terbuka disesuaikan dengan perkembangan pendidikan.
        </p>
        <p class="intro-p">
            Semoga buku ini bermanfaat untuk peningkatan efisiensi pengelolaan sekolah.
        </p>

        <table class="roman-heading">
            <tr>
                <td style="width: 26px;">I.</td>
                <td>PETUNJUK PENGISIAN BUKU INDUK</td>
            </tr>
        </table>

        <div class="sub-heading-spaced">U M U M</div>

        <table class="guide-table" style="margin-left: 26px; width: 95%;">
            <tr>
                <td class="g-num">1.</td>
                <td>Buku induk ialah buku yang berisi data tentang diri peserta didik selama bersekolah di suatu sekolah, dan berlaku sejak peserta didik yang bersangkutan diterima di kelas VII dan sejak di sekolah yang bersangkutan.</td>
            </tr>
            <tr>
                <td class="g-num">2.</td>
                <td>Buku induk diisi sejak peserta didik diterima dan selanjutnya diikuti pencatatan perkembangan peserta didik sesuai dengan butir-butir dalam lembaran buku induk ini.</td>
            </tr>
            <tr>
                <td class="g-num">3.</td>
                <td>Pengisian dilakukan dengan tinta Hitam, dan tidak menggunakan bolpoin, serta tidak meragukan (bekas tipeks/tindasan).</td>
            </tr>
            <tr>
                <td class="g-num">4.</td>
                <td>Nama orang tua dan nama tempat tinggal ditulis seluruhnya dengan huruf besar/huruf kapital.</td>
            </tr>
            <tr>
                <td class="g-num">5.</td>
                <td>Hanya diisikan data yang dapat dijamin kebenarannya.</td>
            </tr>
            <tr>
                <td class="g-num">6.</td>
                <td>Pengelolaan buku induk menjadi tanggung jawab kepala sekolah.</td>
            </tr>
        </table>

        <div class="sub-heading-bold">KHUSUS LEMBAR BUKU INDUK SMPN</div>

        <div class="petunjuk-group-title">A. KETERANGAN TENTANG PESERTA DIDIK</div>
        <table class="guide-table">
            <tr><td class="g-num">1.</td><td>Peserta Didik</td></tr>
            <tr><td class="g-num">a.</td><td>Nama Lengkap diisi nama peserta didik berikut nama/gelar keluarga, suku atau lainnya (kalau ada) beserta NIK, Nomor KK, dan Nomor Registrasi Akta Lahir.</td></tr>
            <tr><td class="g-num">b.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">2.</td><td>Pilih sesuai jenis kelamin peserta didik (Laki-laki / Perempuan).</td></tr>
            <tr><td class="g-num">3.</td><td>Ditulis lengkap : Kabupaten / Kota dan tanggal, bulan, tahun lahir.</td></tr>
            <tr><td class="g-num">4.</td><td>Diisi agama yang dianut.</td></tr>
            <tr><td class="g-num">5.</td><td>Diisi menurut kewarganegaraan, misal : Indonesia dan lain-lain.</td></tr>
            <tr><td class="g-num">6.</td><td>Diisi dengan urutan kelahiran anak.</td></tr>
            <tr><td class="g-num">7.</td><td>Diisi dengan angka, sesuai dengan jumlah saudara kandung di luar yang bersangkutan dan yang dimaksud saudara kandung adalah saudara seayah dan seibu.</td></tr>
            <tr><td class="g-num">8.</td><td>Perlu keterangan.</td></tr>
            <tr><td class="g-num">9.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">10.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">11.</td><td>Cukup Jelas</td></tr>
        </table>

        <div class="petunjuk-group-title">B. KETERANGAN TEMPAT TINGGAL</div>
        <table class="guide-table">
            <tr><td class="g-num">12.</td><td>Diisi lengkap : Jalan, Gang, Nomor Rumah, RT, RW, Dusun, Desa/Kelurahan, Kecamatan dan Kode Pos.</td></tr>
            <tr><td class="g-num">13.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">14.</td><td>Tulis yang dipilih.</td></tr>
            <tr><td class="g-num">15.</td><td>Cukup Jelas.</td></tr>
        </table>

        <div class="petunjuk-group-title">C. KETERANGAN KESEHATAN</div>
        <table class="guide-table">
            <tr><td class="g-num">16.</td><td>Cukup Jelas.</td></tr>
            <tr><td class="g-num">17.</td><td>Tulis sesuai penyakit yang pernah diderita.</td></tr>
            <tr><td class="g-num">18.</td><td>Tulis sesuai kondisi fisik.</td></tr>
            <tr><td class="g-num">19.</td><td>Cukup Jelas.</td></tr>
        </table>

        <div class="petunjuk-group-title">D. KETERANGAN PENDIDIKAN</div>
        <table class="guide-table">
            <tr><td class="g-num">20.</td><td>Diisi riwayat pendidikan Sekolah Dasar (SD / MI) sebelumnya.</td></tr>
            <tr><td class="g-num">21.</td><td>Hanya diisi siswa pindahan dari SMP / MTs lain.</td></tr>
            <tr><td class="g-num">22.</td><td>Diisi kelas/tingkat, tanggal diterima, dan tahun pelajaran saat diterima di SMPN ini.</td></tr>
        </table>

        <div class="petunjuk-group-title">E. KETERANGAN TENTANG AYAH KANDUNG</div>
        <table class="guide-table">
            <tr><td class="g-num">23.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">24.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">25.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">26.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">27.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">28.</td><td>Bila Pegawai Swasta sebutkan nama kantor atau perusahaannya.</td></tr>
            <tr><td class="g-num">29.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">30.</td><td>Diisi lengkap : Jalan, Gang, Nomor Rumah, RT, RW, Desa/Kelurahan, Kota dan Kode Pos.</td></tr>
            <tr><td class="g-num">31.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">32.</td><td>Tulis sesuai keadaan.</td></tr>
        </table>

        <div class="petunjuk-group-title">F. KETERANGAN TENTANG IBU KANDUNG</div>
        <table class="guide-table">
            <tr><td class="g-num">33.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">34.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">35.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">36.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">37.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">38.</td><td>Bila Pegawai Swasta sebutkan nama kantor atau perusahaannya.</td></tr>
            <tr><td class="g-num">39.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">40.</td><td>Diisi lengkap : Jalan, Gang, Nomor Rumah, RT, RW, Desa/Kelurahan, Kota dan Kode Pos.</td></tr>
            <tr><td class="g-num">41.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">42.</td><td>Tulis sesuai keadaan.</td></tr>
        </table>

        <div class="petunjuk-group-title">G. KETERANGAN TENTANG WALI</div>
        <table class="guide-table">
            <tr><td class="g-num">43.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">44.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">45.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">46.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">47.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">48.</td><td>Bila Pegawai Swasta sebutkan nama kantor atau perusahaannya.</td></tr>
            <tr><td class="g-num">49.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">50.</td><td>Diisi lengkap : Jalan, Gang, Nomor Rumah, RT, RW, Desa/Kelurahan, Kota dan Kode Pos.</td></tr>
            <tr><td class="g-num">51.</td><td>Cukup Jelas</td></tr>
        </table>

        <div class="petunjuk-group-title">H. KEGEMARAN SISWA</div>
        <table class="guide-table">
            <tr><td class="g-num">52.</td><td>Tulis Seni Suara, Seni Lukis, Seni Tari, dsb.</td></tr>
            <tr><td class="g-num">53.</td><td>Tulis : Jelaskan olahraganya misal : Bulutangkis, Tenis Meja, Futsal, dsb.</td></tr>
            <tr><td class="g-num">54.</td><td>Cukup Jelas</td></tr>
            <tr><td class="g-num">55.</td><td>Diisi prestasi/kejuaraan atau kegemaran lainnya.</td></tr>
        </table>

        <div class="petunjuk-group-title">I. KETERANGAN PERKEMBANGAN SISWA</div>
        <table class="guide-table">
            <tr><td class="g-num">56.</td><td>Diisi lengkap tahun, kelas, dan nama Yayasan/Lembaga/Program pemberi beasiswa atau bantuan (KIP/PIP).</td></tr>
            <tr><td class="g-num">57.</td><td>Diisi untuk siswa yang pindah/keluar sebelum tamat.</td></tr>
            <tr><td class="g-num">58.</td><td>Cukup Jelas</td></tr>
        </table>

        <div class="petunjuk-group-title">J. KETERANGAN SETELAH SELESAI PENDIDIKAN</div>
        <table class="guide-table">
            <tr><td class="g-num">59.</td><td>Diisi sekolah lanjutan (SMA / SMK / MA / Sederajat).</td></tr>
            <tr><td class="g-num">60.</td><td>Cukup Jelas</td></tr>
        </table>

        <div class="guide-note">
            Penempatan pasfoto diusahakan agar tidak menumpuk di satu tempat dan dibubuhi stempel sekolah.
        </div>

        <table class="khusus-table">
            <tr>
                <td style="width: 72px;">KHUSUS :</td>
                <td style="width: 16px;">#</td>
                <td>LAPORAN PENILAIAN HASIL BELAJAR MENGIKUTI ISIAN RAPOR DARI PESERTA DIDIK YANG BERSANGKUTAN.</td>
            </tr>
            <tr>
                <td>&nbsp;</td>
                <td>#</td>
                <td>NILAI UJIAN SEKOLAH / PENILAIAN AKHIR JENJANG SMPN DIISI PADA KOLOM NILAI AKHIR PENDIDIKAN.</td>
            </tr>
        </table>
    </div>

    {{-- ==================== II. LEMBAR BUKU INDUK PESERTA DIDIK ==================== --}}
    <div>
        <div class="lembar-header">
            <div class="lh-title">II. &nbsp;&nbsp; LEMBAR BUKU INDUK PESERTA DIDIK</div>
            <div class="lh-sub">NOMOR INDUK SISWA NASIONAL / NO. INDUK SISWA SEKOLAH :</div>
            <div class="lh-nisn">{{ $header['nisn'] }} &nbsp;/&nbsp; {{ $header['nipd'] }}</div>
        </div>

        <table class="induk-table">
            {{-- A. KETERANGAN TENTANG PESERTA DIDIK --}}
            <tr>
                <td class="c-sec section-title">A.</td>
                <td colspan="4" class="section-title">KETERANGAN TENTANG PESERTA DIDIK</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">1.</td>
                <td class="c-label">Nama Lengkap Peserta Didik</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['nama_lengkap'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-label">Nama Panggilan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['nama_panggilan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. NIK</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['nik'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Nomor Kartu Keluarga (KK)</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['no_kk'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">c. No. Registrasi Akta Lahir</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['no_akta_lahir'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">2.</td>
                <td class="c-label">Jenis Kelamin</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['jenis_kelamin'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">3.</td>
                <td class="c-label">Tempat dan Tanggal Lahir</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['ttl'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">4.</td>
                <td class="c-label">Agama</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['agama'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">5.</td>
                <td class="c-label">Kewarganegaraan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['kewarganegaraan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">6.</td>
                <td class="c-label">Anak keberapa</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['anak_ke'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">7.</td>
                <td class="c-label">Jumlah Saudara Kandung</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['jumlah_saudara_kandung'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">8.</td>
                <td class="c-label">Jumlah Saudara Tiri</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['jumlah_saudara_tiri'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">9.</td>
                <td class="c-label">Jumlah saudara angkat</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['jumlah_saudara_angkat'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">10.</td>
                <td class="c-label">Anak yatim / piatu / yatim piatu</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['status_anak'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">11.</td>
                <td class="c-label">Bahasa sehari-hari di rumah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $peserta_didik['bahasa_sehari_hari'] }}</td>
            </tr>

            {{-- B. KETERANGAN TEMPAT TINGGAL --}}
            <tr>
                <td class="c-sec section-title">B.</td>
                <td colspan="4" class="section-title">KETERANGAN TEMPAT TINGGAL</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">12.</td>
                <td class="c-label">Alamat</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['alamat'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. RT / RW</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['rt_rw'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Dusun</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['dusun'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">c. Desa / Kelurahan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['kelurahan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">d. Kecamatan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['kecamatan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">e. Kode Pos</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['kode_pos'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">13.</td>
                <td class="c-label">Nomor Telepon / HP</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['no_telepon'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. E-Mail</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['email'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">14.</td>
                <td class="c-label">Tinggal dengan Orang Tua / Saudara / Di Asrama / Kost</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['tinggal_dengan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">15.</td>
                <td class="c-label">Jarak tempat tinggal ke sekolah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['jarak_ke_sekolah'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Alat Transportasi</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $tempat_tinggal['alat_transportasi'] }}</td>
            </tr>

            {{-- C. KETERANGAN KESEHATAN --}}
            <tr>
                <td class="c-sec section-title">C.</td>
                <td colspan="4" class="section-title">KETERANGAN KESEHATAN</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">16.</td>
                <td class="c-label">Golongan Darah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kesehatan['golongan_darah'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">17.</td>
                <td class="c-label">Penyakit yang pernah diderita</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kesehatan['penyakit_pernah_diderita'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">18.</td>
                <td class="c-label">Kelainan Jasmani</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kesehatan['kelainan_jasmani'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">19.</td>
                <td class="c-label">Tinggi dan berat badan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kesehatan['tinggi_badan'] }} cm / {{ $kesehatan['berat_badan'] }} kg</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Lingkar Kepala</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kesehatan['lingkar_kepala'] }}</td>
            </tr>

            {{-- D. KETERANGAN PENDIDIKAN --}}
            <tr>
                <td class="c-sec section-title">D.</td>
                <td colspan="4" class="section-title">KETERANGAN PENDIDIKAN</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">20.</td>
                <td colspan="3">Pendidikan sebelumnya</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Tamatan dari (SD / MI)</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['tamatan_dari'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Tanggal dan Nomor Ijazah / STTB</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['tanggal_dan_nomor_ijazah'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">c. Tanggal dan Nomor STL</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['tanggal_dan_nomor_stl'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">d. Lama Belajar</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['lama_belajar'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">21.</td>
                <td colspan="3">Pindahan</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Dari sekolah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['pindahan_dari_sekolah'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Alasan pindah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['alasan_pindahan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">22.</td>
                <td colspan="3">Diterima di sekolah ini</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Di Kelas</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['diterima_kelas'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Tingkat</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['diterima_tingkat'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">c. Pada Tanggal</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['tanggal_diterima'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">d. Tahun Pelajaran</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $pendidikan['tahun_ajaran'] }}</td>
            </tr>

            {{-- E. KETERANGAN TENTANG AYAH KANDUNG --}}
            <tr>
                <td class="c-sec section-title">E.</td>
                <td colspan="4" class="section-title">KETERANGAN TENTANG AYAH KANDUNG</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">23.</td>
                <td class="c-label">Nama</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['nama'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. NIK Ayah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['nik'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">24.</td>
                <td class="c-label">Tempat dan tanggal lahir</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['ttl'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">25.</td>
                <td class="c-label">Agama</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['agama'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">26.</td>
                <td class="c-label">Kewarganegaraan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['kewarganegaraan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">27.</td>
                <td class="c-label">Pendidikan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['pendidikan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">28.</td>
                <td class="c-label">Pekerjaan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['pekerjaan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">29.</td>
                <td class="c-label">Penghasilan per bulan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['penghasilan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">30.</td>
                <td class="c-label">Alamat Rumah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['alamat'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">31.</td>
                <td class="c-label">No. Telp./HP</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['no_telepon'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">32.</td>
                <td class="c-label">Masih Hidup / Meninggal dunia</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ayah['status_hidup'] }}</td>
            </tr>

            {{-- F. KETERANGAN TENTANG IBU KANDUNG --}}
            <tr>
                <td class="c-sec section-title">F.</td>
                <td colspan="4" class="section-title">KETERANGAN TENTANG IBU KANDUNG</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">33.</td>
                <td class="c-label">Nama</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['nama'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. NIK Ibu</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['nik'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">34.</td>
                <td class="c-label">Tempat dan tanggal lahir</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['ttl'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">35.</td>
                <td class="c-label">Agama</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['agama'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">36.</td>
                <td class="c-label">Kewarganegaraan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['kewarganegaraan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">37.</td>
                <td class="c-label">Pendidikan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['pendidikan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">38.</td>
                <td class="c-label">Pekerjaan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['pekerjaan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">39.</td>
                <td class="c-label">Penghasilan per bulan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['penghasilan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">40.</td>
                <td class="c-label">Alamat Rumah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['alamat'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">41.</td>
                <td class="c-label">No. Telp./HP</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['no_telepon'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">42.</td>
                <td class="c-label">Masih Hidup / Meninggal dunia</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $ibu['status_hidup'] }}</td>
            </tr>

            {{-- G. KETERANGAN TENTANG WALI --}}
            <tr>
                <td class="c-sec section-title">G.</td>
                <td colspan="4" class="section-title">KETERANGAN TENTANG WALI</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">43.</td>
                <td class="c-label">Nama</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['nama'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. NIK Wali</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['nik'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">44.</td>
                <td class="c-label">Tempat dan tanggal lahir</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['ttl'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">45.</td>
                <td class="c-label">Agama</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['agama'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">46.</td>
                <td class="c-label">Kewarganegaraan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['kewarganegaraan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">47.</td>
                <td class="c-label">Pendidikan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['pendidikan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">48.</td>
                <td class="c-label">Pekerjaan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['pekerjaan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">49.</td>
                <td class="c-label">Penghasilan per bulan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['penghasilan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">50.</td>
                <td class="c-label">Alamat Rumah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['alamat'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">51.</td>
                <td class="c-label">No. Telp./HP</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $wali['no_telepon'] }}</td>
            </tr>

            {{-- H. KEGEMARAN SISWA --}}
            <tr>
                <td class="c-sec section-title">H.</td>
                <td colspan="4" class="section-title">KEGEMARAN SISWA</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">52.</td>
                <td class="c-label">Kesenian</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kegemaran['kesenian'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">53.</td>
                <td class="c-label">Olah raga</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kegemaran['olahraga'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">54.</td>
                <td class="c-label">Kemasyarakatan / Organisasi</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kegemaran['organisasi'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">55.</td>
                <td colspan="3">Lain-lain / Prestasi yang Pernah Diraih</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Prestasi 1</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kegemaran['prestasi_1'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Prestasi 2</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kegemaran['prestasi_2'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">c. Prestasi 3</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $kegemaran['prestasi_3'] }}</td>
            </tr>

            {{-- I. KETERANGAN PERKEMBANGAN SISWA --}}
            <tr>
                <td class="c-sec section-title">I.</td>
                <td colspan="4" class="section-title">KETERANGAN PERKEMBANGAN SISWA</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">56.</td>
                <td colspan="3">Menerima Bea Siswa :</td>
            </tr>
            @foreach ($perkembangan['beasiswa_rows'] as $beaRow)
                <tr>
                    <td></td>
                    <td class="c-num"></td>
                    <td colspan="3" class="beasiswa-line">
                        Tahun <span class="beasiswa-inline">{{ $beaRow['tahun'] }}</span> / Kelas : <span class="beasiswa-inline">{{ $beaRow['kelas'] }}</span> dari : <span class="beasiswa-inline" style="min-width: 150px;">{{ $beaRow['dari'] }}</span>
                    </td>
                </tr>
            @endforeach
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Penerima KIP / Nomor / Nama di KIP</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $perkembangan['kip_status'] }} / {{ $perkembangan['nomor_kip'] }} / {{ $perkembangan['nama_di_kip'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Layak PIP / Alasan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $perkembangan['pip_status'] }} / {{ $perkembangan['alasan_layak_pip'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">c. Rekening Penyaluran</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $perkembangan['rekening_penyaluran'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">d. Riwayat Kelas</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $perkembangan['riwayat_kelas'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">57.</td>
                <td colspan="3">Meninggalkan Sekolah ini</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Tanggal meninggalkan sekolah ini</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $perkembangan['tanggal_meninggalkan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Alasan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $perkembangan['alasan_meninggalkan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">58.</td>
                <td colspan="3">Akhir Pendidikan</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Lulus</td>
                <td class="c-colon">:</td>
                <td class="c-val">Tahun {{ $perkembangan['lulus_tahun'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Nomor / Tanggal Ijazah</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $perkembangan['nomor_tanggal_ijazah'] }}</td>
            </tr>

            {{-- J. KETERANGAN SETELAH SELESAI PENDIDIKAN --}}
            <tr>
                <td class="c-sec section-title">J.</td>
                <td colspan="4" class="section-title">KETERANGAN SETELAH SELESAI PENDIDIKAN</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">59.</td>
                <td class="c-label">Melanjutkan ke</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $selesai_pendidikan['melanjutkan_ke'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num">60.</td>
                <td colspan="3">Bekerja di</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">a. Tanggal mulai bekerja</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $selesai_pendidikan['tanggal_mulai_bekerja'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">b. Nama Perusahaan / lembaga</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $selesai_pendidikan['nama_perusahaan'] }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="c-num"></td>
                <td class="c-sublabel">c. Penghasilan</td>
                <td class="c-colon">:</td>
                <td class="c-val">{{ $selesai_pendidikan['penghasilan'] }}</td>
            </tr>
        </table>

        {{-- ==================== KOTAK PAS FOTO AWAL MASUK & MENINGGALKAN SEKOLAH ==================== --}}
        <div class="pasfoto-section">
            <table class="pasfoto-table">
                <tr>
                    <td class="pf-col">
                        <div class="pasfoto-frame">
                            @if (! empty($photo_masuk_data_uri))
                                <img src="{{ $photo_masuk_data_uri }}" alt="Pas Foto {{ $peserta_didik['nama_lengkap'] }}">
                            @else
                                <div class="pasfoto-placeholder">
                                    Pas Foto<br>
                                    3 cm x 4 cm<br>
                                    -
                                </div>
                            @endif
                        </div>
                        <div class="pasfoto-caption">
                            Waktu diterima<br>
                            di sekolah ini
                        </div>
                    </td>
                    <td class="pf-col">
                        <div class="pasfoto-frame">
                            <div class="pasfoto-placeholder">
                                Pas Foto<br>
                                3 cm x 4 cm
                            </div>
                        </div>
                        <div class="pasfoto-caption">
                            Waktu<br>
                            Meninggalkan<br>
                            sekolah ini
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

</body>
</html>
