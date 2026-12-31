@php
    $profil = $detail['profil'] ?? null;
    $logoBase64 = $profil?->logoDataUri();
    $tglCetak = \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Absensi Guru — {{ $detail['guru']->name }}</title>
    @include('absensi.admin.rekap_styles')
    <style>
        table.detail-guru { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 7pt; }
        table.detail-guru th, table.detail-guru td { border: .8pt solid #1e293b; padding: 2.5pt 3pt; vertical-align: middle; word-wrap: break-word; }
        table.detail-guru thead th { background: #e5e7eb; font-size: 6.8pt; text-align: center; }
        table.detail-guru td.tgl { width: 66pt; text-align: center; }
        table.detail-guru td.jenis { width: 64pt; text-align: center; }
        table.detail-guru td.ket { text-align: left; }
        table.detail-guru td.waktu { width: 34pt; text-align: center; }
        table.detail-guru td.status { width: 40pt; text-align: center; font-weight: bold; }
        table.detail-guru td.sumber { width: 44pt; text-align: center; }
    </style>
</head>
<body>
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
                <h1>Detail Absensi Guru — {{ $detail['guru']->name }}</h1>
                <h2>{{ strtoupper((string) config('school.name')) }} &mdash; {{ strtoupper($detail['periodeLabel']) }}</h2>
            </td>
            <td class="header-logo"></td>
        </tr>
    </table>

    <table class="sub-header-table">
        <tr>
            <td class="sub-header-left">{{ (string) config('school.address') }}</td>
            <td class="sub-header-right">Hadir: {{ $detail['counts']['H'] }} &nbsp;|&nbsp; Sakit: {{ $detail['counts']['S'] }} &nbsp;|&nbsp; Izin: {{ $detail['counts']['I'] }} &nbsp;|&nbsp; % Hadir: {{ $detail['persen'] }}%</td>
        </tr>
        <tr>
            <td class="sub-header-left">Slot Hadir Lengkap: {{ $detail['slotCounts']['hadir'] }} &nbsp;|&nbsp; Slot Sakit: {{ $detail['slotCounts']['sakit'] }} &nbsp;|&nbsp; Slot Izin: {{ $detail['slotCounts']['izin'] }}</td>
            <td class="sub-header-right">Total Catatan: {{ count($detail['entri']) }}</td>
        </tr>
    </table>

    <table class="detail-guru">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Jenis</th>
                <th>Keterangan</th>
                <th>Masuk</th>
                <th>Selesai</th>
                <th>Status</th>
                <th>Sumber</th>
            </tr>
        </thead>
        <tbody>
            @forelse($detail['entri'] as $item)
                <tr>
                    <td class="tgl">{{ \Carbon\Carbon::parse($item['tanggal'])->translatedFormat('d F Y') }}</td>
                    <td class="jenis">{{ $item['jenis'] }}</td>
                    <td class="ket">{{ $item['keterangan'] }}</td>
                    <td class="waktu">{{ $item['masuk'] ?? '-' }}</td>
                    <td class="waktu">{{ $item['selesai'] ?? '-' }}</td>
                    <td class="status">{{ $item['statusLabel'] }}</td>
                    <td class="sumber">{{ ucfirst($item['sumber']) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center; padding:10pt; color:#64748b;">Belum ada data absensi pada rentang ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signature-table">
        <tr>
            <td class="sig-left">
                <div class="sig-box">
                    <div>Mengetahui,</div>
                    <div>Kepala Sekolah {{ config('school.name') }}</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $profil?->principal_name ?? '........................' }}</div>
                    <div class="sig-nip">{{ $profil?->principal_title ?? '........................' }}</div>
                </div>
            </td>
            <td class="sig-center"></td>
            <td class="sig-right">
                <div class="sig-box">
                    <div>Dicetak pada: {{ $tglCetak }}</div>
                    <div>Guru yang bersangkutan</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $detail['guru']->name }}</div>
                </div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
