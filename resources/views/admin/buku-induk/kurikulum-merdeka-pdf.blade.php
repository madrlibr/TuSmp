<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Induk Register Peserta Didik SMP - Kurikulum Merdeka</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 15mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            line-height: 1.35;
            color: #111827;
        }
        .page-break { page-break-after: always; }
        .cover-frame {
            border: 26px solid #0f4c9a;
            padding: 46px 26px;
            text-align: center;
            background: #d8dde3;
        }
        .cover-logo img { max-width: 34mm; max-height: 34mm; }
        .cover-title { font-family: 'DejaVu Serif', Georgia, serif; font-size: 22pt; font-weight: bold; color: #0f3c7d; line-height: 1.45; margin-top: 24px; }
        .cover-smp { font-family: 'DejaVu Serif', Georgia, serif; font-size: 28pt; font-weight: bold; color: #0f3c7d; margin-top: 24px; letter-spacing: 2px; }
        .cover-km { font-size: 16pt; font-weight: bold; color: #5c3a1b; margin-top: 26px; line-height: 1.45; }
        .h-title { text-align: center; font-size: 10.5pt; font-weight: bold; text-transform: uppercase; margin-bottom: 8px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #1f2937; padding: 3px 4px; font-size: 8pt; }
        table.grid th { background: #f1f5f9; font-weight: bold; text-align: center; }
        table.induk { width: 100%; border-collapse: collapse; }
        table.induk td { padding: 1.8px 2px; font-size: 8pt; vertical-align: top; }
        table.induk td.val { border-bottom: 1px dotted #4b5563; }
        .sec-head { font-weight: bold; text-transform: uppercase; padding-top: 5px; font-size: 8.5pt; }
        .foto-box { width: 24mm; height: 32mm; border: 1px solid #374151; text-align: center; margin: 0 auto 3px auto; overflow: hidden; }
        .foto-box img { width: 24mm; height: 32mm; }
        .foto-cap { font-size: 6.5pt; text-align: center; color: #4b5563; margin-bottom: 8px; }
    </style>
</head>
<body>
    @php
        $showAll = $scope === 'all';
    @endphp

    @if ($showAll || $pageType === 'cover')
        <div class="cover-frame {{ $showAll ? 'page-break' : '' }}">
            <div class="cover-logo">
                @if (! empty($school['logo_data_uri']))
                    <img src="{{ $school['logo_data_uri'] }}" alt="Logo Sekolah">
                @endif
            </div>
            <div class="cover-title">
                BUKU INDUK<br>REGISTER<br>PESERTA DIDIK
            </div>
            <div class="cover-smp">SMP</div>
            <div class="cover-km">
                KURIKULUM MERDEKA<br>EDISI TERBARU
            </div>
        </div>
    @endif

    @if ($showAll || $pageType === 'register')
        <div class="{{ $showAll && $payloads->isNotEmpty() ? 'page-break' : '' }}">
            <div class="h-title">II. NOMOR URUT PESERTA DIDIK DALAM BUKU INDUK REGISTER</div>
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 34px;">No. Urut</th>
                        <th style="width: 75px;">Nomor Induk</th>
                        <th style="width: 85px;">NISN</th>
                        <th>Nama Peserta Didik</th>
                        <th style="width: 28px;">L/P</th>
                        <th style="width: 60px;">Kelas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payloads as $idx => $p)
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td style="text-align: center;">{{ $p['header']['nipd'] }}</td>
                            <td style="text-align: center;">{{ $p['header']['nisn'] }}</td>
                            <td>{{ strtoupper($p['peserta_didik']['nama_lengkap']) }}</td>
                            <td style="text-align: center;">{{ $p['student']->jenis_kelamin ?: '-' }}</td>
                            <td style="text-align: center;">{{ $p['pendidikan']['diterima_kelas'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align: center;">Belum ada data siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @foreach ($payloads as $idx => $p)
        @php $lembarKe = str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT); @endphp

        @if ($showAll || $pageType === 'lembar')
            <div class="{{ ($showAll || (! $loop->last && $pageType === 'lembar')) ? 'page-break' : '' }}">
                <div class="h-title">II. LEMBAR BUKU INDUK SISWA</div>
                <table style="width: 100%; margin-bottom: 6px; border-bottom: 1px solid #9ca3af; padding-bottom: 4px; font-size: 8pt;">
                    <tr>
                        <td>Nomor Induk Siswa : <strong>{{ $p['header']['nipd'] }}</strong><br>Nomor Induk Siswa Nasional : <strong>{{ $p['header']['nisn'] }}</strong></td>
                        <td style="text-align: right; vertical-align: bottom;">Lembar ke : <strong>{{ $lembarKe }}</strong></td>
                    </tr>
                </table>

                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 76%; vertical-align: top; padding-right: 8px;">
                            <table class="induk">
                                <tr><td colspan="4" class="sec-head">A. KETERANGAN TENTANG DIRI SISWA</td></tr>
                                <tr><td style="width: 18px;">1.</td><td style="width: 130px;">Nama Lengkap</td><td style="width: 8px;">:</td><td class="val">{{ $p['peserta_didik']['nama_lengkap'] }}</td></tr>
                                <tr><td></td><td>Nama Panggilan</td><td>:</td><td class="val">{{ $p['peserta_didik']['nama_panggilan'] }}</td></tr>
                                <tr><td>2.</td><td>Jenis Kelamin</td><td>:</td><td class="val">{{ $p['peserta_didik']['jenis_kelamin'] }}</td></tr>
                                <tr><td>3.</td><td>Tempat &amp; Tgl Lahir</td><td>:</td><td class="val">{{ $p['peserta_didik']['ttl'] }}</td></tr>
                                <tr><td>4.</td><td>Agama</td><td>:</td><td class="val">{{ $p['peserta_didik']['agama'] }}</td></tr>
                                <tr><td>5.</td><td>Kewarganegaraan</td><td>:</td><td class="val">{{ $p['peserta_didik']['kewarganegaraan'] }}</td></tr>
                                <tr><td>6.</td><td>Anak Keberapa</td><td>:</td><td class="val">{{ $p['peserta_didik']['anak_ke'] }}</td></tr>
                                <tr><td>7.</td><td>Saudara Kandung/Tiri/Angkat</td><td>:</td><td class="val">{{ $p['peserta_didik']['jumlah_saudara_kandung'] }} / {{ $p['peserta_didik']['jumlah_saudara_tiri'] }} / {{ $p['peserta_didik']['jumlah_saudara_angkat'] }}</td></tr>
                                <tr><td>8.</td><td>Bahasa Sehari-hari</td><td>:</td><td class="val">{{ $p['peserta_didik']['bahasa_sehari_hari'] }}</td></tr>

                                <tr><td colspan="4" class="sec-head">B. KETERANGAN TEMPAT TINGGAL</td></tr>
                                <tr><td>9.</td><td>Alamat</td><td>:</td><td class="val">{{ $p['tempat_tinggal']['alamat'] }}</td></tr>
                                <tr><td>10.</td><td>No. Telepon / Tinggal</td><td>:</td><td class="val">{{ $p['tempat_tinggal']['no_telepon'] }} / {{ $p['tempat_tinggal']['tinggal_dengan'] }}</td></tr>

                                <tr><td colspan="4" class="sec-head">C. KETERANGAN KESEHATAN</td></tr>
                                <tr><td>11.</td><td>Gol. Darah / TB / BB</td><td>:</td><td class="val">{{ $p['kesehatan']['golongan_darah'] }} / {{ $p['kesehatan']['tinggi_badan'] }} cm / {{ $p['kesehatan']['berat_badan'] }} kg</td></tr>

                                <tr><td colspan="4" class="sec-head">D. KETERANGAN PENDIDIKAN</td></tr>
                                <tr><td>12.</td><td>Asal SD/MI</td><td>:</td><td class="val">{{ $p['pendidikan']['tamatan_dari'] }}</td></tr>
                                <tr><td>13.</td><td>Diterima Kelas / Tgl</td><td>:</td><td class="val">{{ $p['pendidikan']['diterima_kelas'] }} / {{ $p['pendidikan']['tanggal_diterima'] }}</td></tr>

                                <tr><td colspan="4" class="sec-head">E. AYAH KANDUNG</td></tr>
                                <tr><td>14.</td><td>Nama / Pekerjaan</td><td>:</td><td class="val">{{ $p['ayah']['nama'] }} / {{ $p['ayah']['pekerjaan'] }}</td></tr>
                                <tr><td>15.</td><td>Alamat / No. HP</td><td>:</td><td class="val">{{ $p['ayah']['alamat'] }} / {{ $p['ayah']['no_telepon'] }}</td></tr>

                                <tr><td colspan="4" class="sec-head">F. IBU KANDUNG</td></tr>
                                <tr><td>16.</td><td>Nama / Pekerjaan</td><td>:</td><td class="val">{{ $p['ibu']['nama'] }} / {{ $p['ibu']['pekerjaan'] }}</td></tr>
                                <tr><td>17.</td><td>Alamat / No. HP</td><td>:</td><td class="val">{{ $p['ibu']['alamat'] }} / {{ $p['ibu']['no_telepon'] }}</td></tr>
                            </table>
                        </td>
                        <td style="width: 24%; vertical-align: top; text-align: center;">
                            <div class="foto-box">
                                @if (! empty($p['photo_masuk_data_uri']))
                                    <img src="{{ $p['photo_masuk_data_uri'] }}" alt="Pas Foto">
                                @else
                                    <div style="padding-top: 10mm; font-size: 7pt;">Pas Photo<br>3 x 4</div>
                                @endif
                            </div>
                            <div class="foto-cap">Waktu diterima di sekolah</div>

                            @for ($slot = 1; $slot <= 3; $slot++)
                                <div class="foto-box">
                                    <div style="padding-top: 10mm; font-size: 7pt;">Pas Photo<br>3 x 4</div>
                                </div>
                                <div class="foto-cap">tanda tangan siswa</div>
                            @endfor
                        </td>
                    </tr>
                </table>
            </div>
        @endif

        @if ($showAll || $pageType === 'nilai')
            <div class="{{ ! $loop->last ? 'page-break' : '' }}">
                <div class="h-title">IV. DATA NILAI KURIKULUM MERDEKA PESERTA DIDIK SISWA / SISWI SMP</div>
                <table style="width: 100%; margin-bottom: 6px; font-size: 8pt;">
                    <tr>
                        <td>NAMA SISWA : <strong>{{ strtoupper($p['peserta_didik']['nama_lengkap']) }}</strong></td>
                        <td>NISN : <strong>{{ $p['header']['nisn'] }}</strong></td>
                    </tr>
                    <tr>
                        <td>NO. INDUK : <strong>{{ $p['header']['nipd'] }}</strong></td>
                        <td>TAHUN PELAJARAN : <strong>{{ $p['pendidikan']['tahun_ajaran'] }}</strong></td>
                    </tr>
                </table>

                <div class="sec-head" style="margin-bottom: 3px;">A. PROFIL PELAJAR PANCASILA</div>
                <table class="grid" style="margin-bottom: 8px;">
                    <thead>
                        <tr>
                            <th>DIMENSI</th>
                            <th style="width: 70px;">ELEMEN</th>
                            <th style="width: 40px;">NILAI</th>
                            <th style="width: 70px;">SUB ELEMEN</th>
                            <th style="width: 40px;">NILAI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ([
                            '1. Beriman, bertakwa kepada Tuhan Yang Maha Esa dan berakhlak mulia',
                            '2. Berkebinekaan Global',
                            '3. Bergotong Royong',
                            '4. Mandiri',
                            '5. Bernalar Kritis',
                            '6. Kreatif',
                        ] as $dimensi)
                            <tr>
                                <td>{{ $dimensi }}</td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center;">-</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="sec-head" style="margin-bottom: 3px;">B. PENGETAHUAN DAN KETERAMPILAN</div>
                <table class="grid" style="margin-bottom: 8px;">
                    <thead>
                        <tr>
                            <th style="width: 24px;">NO</th>
                            <th>MATA PELAJARAN</th>
                            <th style="width: 45px;">SMT 1</th>
                            <th>CAPAIAN KOMPETENSI</th>
                            <th style="width: 45px;">SMT 2</th>
                            <th>CAPAIAN KOMPETENSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mapelList as $mIdx => $mapelNama)
                            <tr>
                                <td style="text-align: center;">{{ $mIdx + 1 }}</td>
                                <td>{{ $mapelNama }}</td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center;">-</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <table style="width: 100%; margin-top: 10px; font-size: 8pt;">
                    <tr>
                        <td style="width: 34%; vertical-align: top;">
                            <strong>KETIDAKHADIRAN</strong><br>
                            1. Sakit : - hari<br>
                            2. Izin : - hari<br>
                            3. Tanpa Keterangan : - hari
                        </td>
                        <td style="width: 33%; text-align: center; vertical-align: top;">
                            Mengetahui,<br><strong>Wali Kelas</strong><br><br><br>NIP. -
                        </td>
                        <td style="width: 33%; text-align: center; vertical-align: top;">
                            Mengetahui,<br><strong>Kepala Sekolah</strong><br><br><br><strong>{{ $kepalaSekolah }}</strong>
                        </td>
                    </tr>
                </table>
            </div>
        @endif
    @endforeach
</body>
</html>
