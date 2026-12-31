@php
    $profil = $detail['profil'] ?? null;
    $logoBase64 = $profil?->logoDataUri();
    $tglCetak = \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Absensi Tendik — {{ $detail['tendik']->name }}</title>
    @include('absensi.admin.rekap_styles')
    <style>
        table.detail-tendik { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 7pt; }
        table.detail-tendik th, table.detail-tendik td { border: .8pt solid #1e293b; padding: 2.5pt 3pt; vertical-align: middle; word-wrap: break-word; }
        table.detail-tendik thead th { background: #e5e7eb; font-size: 6.8pt; text-align: center; }
        table.detail-tendik td.tgl { width: 66pt; text-align: center; }
        table.detail-tendik td.ruangan { text-align: left; }
        table.detail-tendik td.jam { width: 34pt; text-align: center; }
        table.detail-tendik td.status { width: 40pt; text-align: center; font-weight: bold; }
        table.detail-tendik td.sumber { width: 44pt; text-align: center; }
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
                <h1>Detail Absensi Tendik — {{ $detail['tendik']->name }}</h1>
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
    </table>

    <table class="detail-tendik">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Tempat Scan / Keterangan</th>
                <th>Jam Scan</th>
                <th>Status</th>
                <th>Sumber</th>
            </tr>
        </thead>
        <tbody>
            @forelse($detail['entri'] as $item)
                <tr>
                    <td class="tgl">{{ \Carbon\Carbon::parse($item['tanggal'])->translatedFormat('d F Y') }}</td>
                    <td class="ruangan">{{ $item['ruangan'] }}{{ $item['alasan'] ? ' · '.$item['alasan'] : '' }}</td>
                    <td class="jam">{{ $item['waktu'] }}</td>
                    <td class="status">{{ $item['statusLabel'] }}</td>
                    <td class="sumber">{{ ucfirst($item['sumber']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center; padding:10pt; color:#64748b;">Belum ada data absensi pada rentang ini.</td></tr>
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
                    <div>Tendik yang bersangkutan</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $detail['tendik']->name }}</div>
                </div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
