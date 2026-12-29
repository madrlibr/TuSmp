@php
    $profil = $laporan['profil'] ?? null;
    $logoBase64 = $profil?->logoDataUri();
    $namaSekolah = (string) config('school.name');
    $alamatSekolah = (string) config('school.address');
    $tahun = $laporan['tahunAjaran']?->nama ?? $laporan['tahunAjaran']?->tahun_ajaran ?? '-';
    $periode = $laporan['periodeLabel'] ?? '';
    $bulanan = ($laporan['jenisLaporan'] ?? 'bulan') === 'bulan';
    $hari = $laporan['reports'][0]['hari'] ?? [];
    $baris = $laporan['reports'][0]['rows'] ?? [];
    $rekap = $laporan['summaryGroups'][0]['rekapitulasi'] ?? ['H' => 0, 'T' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
    $slotRekap = ['hadir' => 0, 'sakit' => 0, 'izin' => 0];
    foreach ($laporan['reports'][0]['rows'] ?? [] as $barisRekap) {
        foreach ($slotRekap as $kunciSlot => $nilaiSlot) {
            $slotRekap[$kunciSlot] += $barisRekap['slotCounts'][$kunciSlot] ?? 0;
        }
    }
@endphp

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
                <h1>Daftar Hadir &amp; Rekapitulasi Absensi Guru</h1>
                <h2>{{ strtoupper($namaSekolah) }} &mdash; TAHUN PELAJARAN {{ strtoupper($tahun) }}</h2>
            </td>
            <td class="header-logo"></td>
        </tr>
    </table>
    <table class="sub-header-table">
        <tr>
            <td class="sub-header-left">{{ $alamatSekolah }}</td>
            <td class="sub-header-right">Periode: <strong>{{ $periode }}</strong> &nbsp;|&nbsp; Semester: {{ $laporan['semesterLabel'] }}</td>
        </tr>
    </table>

    @if ($bulanan)
        <table class="table-absensi">
            <thead>
                <tr>
                    <th rowspan="2" class="col-no th-main">No</th>
                    <th rowspan="2" style="width:40pt;" class="th-main">ID</th>
                    <th rowspan="2" class="col-nama th-main">Nama Guru</th>
                    <th colspan="{{ count($hari) }}" class="th-main">{{ $laporan['reports'][0]['bulanLabel'] ?? '' }}</th>
                    <th colspan="5" class="th-main">Total</th>
                    <th rowspan="2" class="th-main">% Hadir</th>
                </tr>
                <tr>
                    @foreach($hari as $tanggal)
                        <th class="th-day" data-harian="{{ $tanggal->toDateString() }}">{{ $tanggal->format('d') }}</th>
                    @endforeach
                    <th class="th-day th-tot-h">H</th>
                    <th class="th-day th-tot-t">T</th>
                    <th class="th-day th-tot-s">S</th>
                    <th class="th-day th-tot-i">I</th>
                    <th class="th-day th-tot-a">A</th>
                    <th class="th-day">Jml</th>
                </tr>
            </thead>
            <tbody>
                @forelse($baris as $row)
                    <tr>
                        <td class="col-no">{{ $row['no'] }}</td>
                        <td>{{ $row['kode'] }}</td>
                        <td class="col-nama" title="{{ $row['nama'] }}">{{ $row['nama'] }}</td>
                        @foreach($hari as $tanggal)
                            <td class="col-day-cell">{{ $row['statuses'][$tanggal->toDateString()]['code'] ?? '' }}</td>
                        @endforeach
                        <td class="col-tot-h">{{ $row['counts']['H'] ?: '-' }}</td>
                        <td class="col-tot-t">{{ $row['counts']['T'] ?: '-' }}</td>
                        <td class="col-tot-s">{{ $row['counts']['S'] ?: '-' }}</td>
                        <td class="col-tot-i">{{ $row['counts']['I'] ?: '-' }}</td>
                        <td class="col-tot-a">{{ $row['counts']['A'] ?: '-' }}</td>
                        <td>{{ $row['total'] }}</td>
                        <td>{{ $row['persen'] }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ 3 + count($hari) + 6 }}" style="text-align:center; padding:10px; color:#64748b;">Tidak ada guru aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table class="summary">
            <thead>
                <tr>
                    <th style="width:22pt;">No</th>
                    <th style="width:40pt;">ID</th>
                    <th style="width:130pt;">NAMA</th>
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
                @forelse($baris as $row)
                    <tr>
                        <td>{{ $row['no'] }}</td>
                        <td>{{ $row['kode'] }}</td>
                        <td class="nama-sum" title="{{ $row['nama'] }}">{{ $row['nama'] }}</td>
                        <td>{{ $row['counts']['H'] }}</td>
                        <td>{{ $row['counts']['T'] }}</td>
                        <td>{{ $row['counts']['S'] }}</td>
                        <td>{{ $row['counts']['I'] }}</td>
                        <td>{{ $row['counts']['A'] }}</td>
                        <td class="col-total">{{ $row['total'] }}</td>
                        <td class="col-persen">{{ $row['persen'] }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="padding:10pt; text-align:center; color:#64748b;">Tidak ada data pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="legend-line">Keterangan: H = Hadir &nbsp;|&nbsp; T = Terlambat &nbsp;|&nbsp; S = Sakit &nbsp;|&nbsp; I = Izin &nbsp;|&nbsp; A = Alpa &nbsp;·&nbsp; % Hadir = (Hadir + Terlambat) &divide; total &times; 100.</div>

    <table class="signature-table">
        <tr>
            <td class="sig-left">
                <div class="sig-box">
                    <div>Mengetahui,</div>
                    <div>Kepala Sekolah {{ $namaSekolah }}</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $laporan['profil']?->principal_name ?? '........................' }}</div>
                    <div class="sig-nip">{{ $laporan['profil']?->principal_title ?? '........................' }}</div>
                </div>
            </td>
            <td class="sig-center">
                <div class="rekap-box">
                    <strong>Rekapitulasi:</strong><br>
                    H: {{ $rekap['H'] }} | T: {{ $rekap['T'] }} | S: {{ $rekap['S'] }} | I: {{ $rekap['I'] }} | A: {{ $rekap['A'] }}<br>
                    Slot hadir: {{ $slotRekap['hadir'] }} | sakit: {{ $slotRekap['sakit'] }} | izin: {{ $slotRekap['izin'] }}
                </div>
            </td>
            <td class="sig-right">
                <div class="sig-box">
                    <div>Dicetak pada: {{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y') }}</div>
                    <div>Wakil Kepala Sekolah</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">........................</div>
                    <div class="sig-nip">NIP. ........................</div>
                </div>
            </td>
        </tr>
    </table>
</div>
