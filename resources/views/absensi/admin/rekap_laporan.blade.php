@php
    $profil = $laporan['profil'] ?? null;
    $logoBase64 = $profil?->logoDataUri();
    $namaSekolah = (string) config('school.name');
    $alamatSekolah = (string) config('school.address');
    $npsn = (string) config('school.npsn');
    $tahunPembelajaran = $laporan['tahunAjaran']?->tahun_ajaran
        ?? $laporan['tahunAjaran']?->nama
        ?? '-';
    $periodeLabel = $laporan['periodeLabel'] ?? '';
    $semesterLabel = $laporan['semesterLabel'] ?? '-';
    $tglCetak = \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y');
    $namaKs = $profil?->principal_name ?? '........................';
    $nipKs = $profil?->principal_title ?? '........................';
@endphp

{{-- RINGKASAN PERIODE: SEMESTER / TAHUN AJARAN --}}
@foreach($laporan['summaryGroups'] ?? [] as $group)
    <div class="class-sheet">
        <table class="header-row">
            <tr>
                <td class="header-logo">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Logo Sekolah">
                    @else
                        <div class="header-logo-placeholder">LOGO</div>
                    @endif
                </td>
                <td class="header-title">
                    <h1>Rekapitulasi Absensi Siswa — {{ $periodeLabel }}</h1>
                    <h2>{{ strtoupper($namaSekolah) }} &mdash; TAHUN PELAJARAN {{ strtoupper($tahunPembelajaran) }}</h2>
                </td>
                <td class="header-logo"></td>
            </tr>
        </table>

        <table class="sub-header-table">
            <tr>
                <td class="sub-header-left">Nama Rombel: {{ optional($group['kelas'])->nama_kelas ?? '-' }}</td>
                <td class="sub-header-right">Periode: <strong>{{ $periodeLabel }}</strong></td>
            </tr>
            <tr>
                <td class="sub-header-left">NPSN: {{ $npsn }} &nbsp;|&nbsp; {{ $alamatSekolah }}</td>
                <td class="sub-header-right">Semester: {{ $group['semester'] !== '-' ? $group['semester'] : $semesterLabel }}</td>
            </tr>
        </table>

        <table class="summary">
            <thead>
                <tr>
                    <th style="width:22pt;">No</th>
                    <th style="width:62pt;">NISN / NIPD</th>
                    <th style="width:130pt;">NAMA</th>
                    <th style="width:18pt;">L/P</th>
                    <th class="th-h">H</th>
                    <th class="th-t">T</th>
                    <th class="th-s">S</th>
                    <th class="th-i">I</th>
                    <th class="th-a">A</th>
                    <th style="width:30pt;">TOTAL</th>
                    <th style="width:34pt;">% Hadir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($group['rows'] as $row)
                    <tr>
                        <td>{{ $row['no'] }}</td>
                        <td>{{ $row['kode'] ?: '-' }}</td>
                        <td class="nama-sum" title="{{ $row['nama'] }}">{{ $row['nama'] }}</td>
                        <td>{{ $row['jk'] ?: '-' }}</td>
                        <td>{{ $row['counts']['H'] }}</td>
                        <td>{{ $row['counts']['T'] }}</td>
                        <td>{{ $row['counts']['S'] }}</td>
                        <td>{{ $row['counts']['I'] }}</td>
                        <td>{{ $row['counts']['A'] }}</td>
                        <td class="col-total">{{ $row['total'] }}</td>
                        <td class="col-persen">{{ $row['persen'] }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="11" style="padding:10pt; text-align:center; color:#64748b;">Tidak ada data pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="legend-line">Keterangan: H = Hadir &nbsp;|&nbsp; T = Terlambat &nbsp;|&nbsp; S = Sakit &nbsp;|&nbsp; I = Izin &nbsp;|&nbsp; A = Alpa &nbsp;|&nbsp; % Hadir = (Hadir + Terlambat) &divide; total &times; 100.</div>

        <table class="signature-table">
            <tr>
                <td class="sig-left">
                    <div class="sig-box">
                        <div>Mengetahui,</div>
                        <div>Kepala Sekolah {{ $namaSekolah }}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $namaKs }}</div>
                        <div class="sig-nip">{{ $nipKs }}</div>
                    </div>
                </td>
                <td class="sig-center"></td>
                <td class="sig-right">
                    <div class="sig-box">
                        <div>Dicetak pada: {{ $tglCetak }}</div>
                        <div>Wali Kelas {{ optional($group['kelas'])->nama_kelas ?? '' }}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">........................</div>
                        <div class="sig-nip">NIP. ........................</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
@endforeach

{{-- RINCIAN HARIAN PER BULAN --}}
@foreach($laporan['reports'] ?? [] as $report)
    <div class="class-sheet">
        <table class="header-row">
            <tr>
                <td class="header-logo">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Logo Sekolah">
                    @else
                        <div class="header-logo-placeholder">LOGO</div>
                    @endif
                </td>
                <td class="header-title">
                    <h1>Daftar Hadir &amp; Rekapitulasi Absensi Siswa</h1>
                    <h2>{{ strtoupper($namaSekolah) }} &mdash; TAHUN PELAJARAN {{ strtoupper($tahunPembelajaran) }}</h2>
                </td>
                <td class="header-logo"></td>
            </tr>
        </table>

        <table class="sub-header-table">
            <tr>
                <td class="sub-header-left">Nama Rombel: {{ optional($report['kelas'])->nama_kelas ?? '-' }}</td>
                <td class="sub-header-right">Periode: <strong>{{ $periodeLabel }}</strong> &nbsp;|&nbsp; Semester: {{ $semesterLabel }}</td>
            </tr>
            <tr>
                <td class="sub-header-left">NPSN: {{ $npsn }} &nbsp;|&nbsp; {{ $alamatSekolah }}</td>
                <td class="sub-header-right">Jumlah Siswa: {{ $report['summary']['total_siswa'] ?? 0 }}</td>
            </tr>
        </table>

        <table class="table-absensi">
            <thead>
                <tr>
                    <th rowspan="2" class="col-no th-main">No</th>
                    <th rowspan="2" class="col-nisn th-main">NISN / NIPD</th>
                    <th rowspan="2" class="col-nama th-main">Nama Siswa</th>
                    <th rowspan="2" class="col-lp th-main">L/P</th>
                    <th colspan="{{ $report['daysInMonth'] }}" class="th-main">Bulan {{ $report['bulanLabel'] }}</th>
                    <th colspan="5" class="th-main">Total</th>
                </tr>
                <tr>
                    @foreach($report['dayColumns'] as $col)
                        <th class="th-day">{{ $col['day'] }}</th>
                    @endforeach
                    <th class="th-day th-tot-h">H</th>
                    <th class="th-day th-tot-t">T</th>
                    <th class="th-day th-tot-s">S</th>
                    <th class="th-day th-tot-i">I</th>
                    <th class="th-day th-tot-a">A</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report['rows'] as $row)
                    <tr>
                        <td class="col-no">{{ $row['no'] }}</td>
                        <td class="col-nisn">
                            <div class="nisn-top">{{ $row['kode'] ?: '-' }}</div>
                            <div class="nipd-bottom">{{ $row['kode2'] ?: '-' }}</div>
                        </td>
                        <td class="col-nama" title="{{ $row['nama'] }}">{{ $row['nama'] }}</td>
                        <td class="col-lp">{{ $row['jk'] ?: '-' }}</td>
                        @foreach($report['dayColumns'] as $col)
                            @php $cell = $row['statuses'][$col['day']] ?? ['code' => null]; @endphp
                            <td class="col-day-cell">{{ $cell['code'] ?? '' }}</td>
                        @endforeach
                        <td class="col-tot-h">{{ $row['counts']['H'] > 0 ? $row['counts']['H'] : '-' }}</td>
                        <td class="col-tot-t">{{ $row['counts']['T'] > 0 ? $row['counts']['T'] : '-' }}</td>
                        <td class="col-tot-s">{{ $row['counts']['S'] > 0 ? $row['counts']['S'] : '-' }}</td>
                        <td class="col-tot-i">{{ $row['counts']['I'] > 0 ? $row['counts']['I'] : '-' }}</td>
                        <td class="col-tot-a">{{ $row['counts']['A'] > 0 ? $row['counts']['A'] : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 4 + $report['daysInMonth'] + 5 }}" style="padding:12px; text-align:center; color:#64748b;">
                            Belum ada siswa terdaftar di rombel ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="legend-line">Keterangan: H = Hadir &nbsp;|&nbsp; T = Terlambat &nbsp;|&nbsp; S = Sakit &nbsp;|&nbsp; I = Izin &nbsp;|&nbsp; A = Alpa &nbsp;·&nbsp; Kolom kosong = tidak ada catatan absensi.</div>

        @php
            $s = $report['summary'];
        @endphp
        <table class="signature-table">
            <tr>
                <td class="sig-left">
                    <div class="sig-box">
                        <div>Mengetahui,</div>
                        <div>Kepala Sekolah {{ $namaSekolah }}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $namaKs }}</div>
                        <div class="sig-nip">{{ $nipKs }}</div>
                    </div>
                </td>
                <td class="sig-center">
                    <div class="rekap-box">
                        <strong>Rekapitulasi:</strong><br>
                        L: {{ $s['total_l'] ?? 0 }} &nbsp;|&nbsp; P: {{ $s['total_p'] ?? 0 }} &nbsp;|&nbsp; Jml: {{ $s['total_siswa'] ?? 0 }}<br>
                        Total H: {{ $s['H'] ?? 0 }} | T: {{ $s['T'] ?? 0 }} | S: {{ $s['S'] ?? 0 }} | I: {{ $s['I'] ?? 0 }} | A: {{ $s['A'] ?? 0 }}
                    </div>
                </td>
                <td class="sig-right">
                    <div class="sig-box">
                        <div>Dicetak pada: {{ $tglCetak }}</div>
                        <div>Wali Kelas {{ optional($report['kelas'])->nama_kelas ?? '' }}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">........................</div>
                        <div class="sig-nip">NIP. ........................</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
@endforeach

@if(empty($laporan['summaryGroups']) && empty($laporan['reports']))
    <div class="class-sheet">
        <table class="header-row">
            <tr>
                <td class="header-logo">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Logo Sekolah">
                    @else
                        <div class="header-logo-placeholder">LOGO</div>
                    @endif
                </td>
                <td class="header-title">
                    <h1>Rekapitulasi Absensi Siswa</h1>
                    <h2>{{ strtoupper($namaSekolah) }} &mdash; TAHUN PELAJARAN {{ strtoupper($tahunPembelajaran) }}</h2>
                </td>
                <td class="header-logo"></td>
            </tr>
        </table>
        <p style="text-align:center; padding:40px 0; color:#64748b;">Tidak ada rombel yang sesuai dengan filter yang dipilih.</p>
    </div>
@endif
