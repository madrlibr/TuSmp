<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <style>
        @page { margin: 16px 14px; }
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 8px; margin: 0; }
        .kop-table { width: 100%; border-collapse: collapse; background: #1e40af; color: #ffffff; }
        .kop-table td { vertical-align: middle; padding: 8px 10px; }
        .kop-logo { width: 50px; text-align: left; }
        .kop-logo img { width: 42px; height: 42px; object-fit: contain; background: #ffffff; padding: 2px; }
        .kop-text { text-align: center; }
        .kop-region { font-size: 8px; font-weight: bold; color: #dbeafe; letter-spacing: 0.06em; text-transform: uppercase; }
        .kop-school { font-size: 13px; font-weight: bold; color: #ffffff; margin: 2px 0; text-transform: uppercase; }
        .kop-addr { font-size: 7.5px; color: #dbeafe; }
        .kop-contact { font-size: 7px; color: #bfdbfe; margin-top: 1px; }
        .banner { background: #334155; color: #ffffff; text-align: center; padding: 4px 10px; margin-bottom: 8px; }
        .banner .b-title { font-size: 9px; font-weight: bold; color: #ffffff; text-transform: uppercase; letter-spacing: 0.05em; }
        .banner .b-sub { font-size: 7.5px; color: #e2e8f0; margin-top: 1px; }
        .layout { width: 100%; border-collapse: collapse; }
        .layout > tbody > tr > td { vertical-align: top; padding: 0; }
        .legend-col { width: 22%; padding-right: 8px !important; }
        .grid-col { width: 78%; }
        table.legend, table.schedule { width: 100%; border-collapse: collapse; }
        table.legend th, table.legend td { border: 1px solid #94a3b8; padding: 2px 4px; font-size: 7px; }
        table.legend th { background: #f1f5f9; text-align: center; font-weight: bold; }
        table.legend td.kode { text-align: center; color: #dc2626; font-weight: bold; width: 32px; }
        table.schedule { margin-bottom: 8px; page-break-inside: avoid; }
        table.schedule th, table.schedule td { border: 1px solid #94a3b8; padding: 2.5px 2px; text-align: center; vertical-align: middle; font-size: 7px; }
        table.schedule th.base { background: #f1f5f9; font-weight: bold; text-transform: uppercase; }
        td.hari-cell { font-weight: bold; color: #dc2626; text-transform: uppercase; width: 42px; }
        td.waktu-cell { color: #334155; white-space: nowrap; width: 62px; }
        td.jam-cell { font-weight: bold; width: 22px; }
        td.break-cell { background: #f8fafc; color: #64748b; font-weight: bold; text-transform: uppercase; font-size: 6.5px; }
        td.conflict-cell { background: #dc2626 !important; color: #ffffff !important; font-weight: bold; }
        .empty { text-align: center; color: #64748b; padding: 20px; font-size: 9px; }
    </style>
</head>
<body>
    @php
        $dinasRegion = strtoupper((string) config('school.dinas_region', 'KABUPATEN BANDUNG BARAT'));
        $schoolName = strtoupper((string) config('school.name', 'SMPN 3 CIPATAT'));
        $schoolAddress = $schoolProfile?->displayAddress() ?: (string) config('school.address', '-');
        $logoDataUri = $schoolProfile?->logoDataUri();
        $schoolContacts = array_filter([
            filled($schoolProfile?->phone) ? 'Telp: '.$schoolProfile->phone : null,
            filled($schoolProfile?->email) ? 'Email: '.$schoolProfile->email : null,
        ]);
        $tahunNama = trim((string) ($tahunAjaranAktif?->nama ?? ''));
        $tahunSemester = trim((string) ($tahunAjaranAktif?->semester ?? ''));
        $tahunLabel = $tahunNama !== ''
            ? $tahunNama.(($tahunSemester !== '' && ! str_contains(strtolower($tahunNama), strtolower($tahunSemester))) ? ' - '.ucfirst($tahunSemester) : '')
            : now()->year.' / '.(now()->year + 1);
        $totalClassCols = max(1, collect($tingkatGroups)->sum(fn ($g) => count($g['classes'])));
    @endphp

    <table class="kop-table">
        <tr>
            @if ($logoDataUri)
                <td class="kop-logo">
                    <img src="{{ $logoDataUri }}" alt="Logo">
                </td>
            @endif
            <td class="kop-text">
                <div class="kop-region">PEMERINTAH {{ $dinasRegion }}</div>
                <div class="kop-school">{{ $schoolName }}</div>
                <div class="kop-addr">{{ $schoolAddress }}</div>
                @if (! empty($schoolContacts))
                    <div class="kop-contact">{{ implode('  ·  ', $schoolContacts) }}</div>
                @endif
            </td>
            @if ($logoDataUri)
                <td class="kop-logo"></td>
            @endif
        </tr>
    </table>

    <div class="banner">
        <div class="b-title">{{ strtoupper($judul) }}</div>
        <div class="b-sub">TAHUN PELAJARAN {{ $tahunLabel }}</div>
    </div>

    <table class="layout">
        <tbody>
            <tr>
                <td class="legend-col">
                    <table class="legend">
                        <thead>
                            <tr>
                                <th style="width: 32px;">Kode</th>
                                <th>Nama Guru</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($guruPengajarList as $gp)
                                <tr>
                                    <td class="kode">{{ $gp->kode_guru }}</td>
                                    <td>{{ $gp->guru?->nama_gelar ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" style="text-align: center; color: #64748b;">Belum ada data guru pengajar</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td class="grid-col">
                    @forelse ($days as $day)
                        @php $rowCount = count($day['rows']); $jpCounter = 0; @endphp
                        <table class="schedule">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="base" style="width: 42px; background: #1e293b; color: #ffffff;">HARI</th>
                                    <th rowspan="2" class="base" style="width: 62px; background: #1e293b; color: #ffffff;">WAKTU</th>
                                    <th rowspan="2" class="base" style="width: 22px; background: #1e293b; color: #ffffff;">JAM</th>
                                    @foreach ($tingkatGroups as $group)
                                        <th colspan="{{ count($group['classes']) }}" style="background: {{ $group['theme']['pdf_header_bg'] }}; color: {{ $group['theme']['pdf_header_text'] ?? '#0f172a' }}; font-weight: bold;">
                                            {{ $group['label'] }}
                                        </th>
                                    @endforeach
                                </tr>
                                <tr>
                                    @foreach ($tingkatGroups as $group)
                                        @foreach ($group['classes'] as $cls)
                                            <th style="background: {{ $group['theme']['pdf_header_bg'] }}; color: {{ $group['theme']['pdf_header_text'] ?? '#0f172a' }}; font-weight: bold;">
                                                {{ $cls['short_label'] }}
                                            </th>
                                        @endforeach
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($day['rows'] as $rowIndex => $row)
                                    @php
                                        $jam = $row['jam'];
                                        $isBreak = $row['type'] === 'istirahat';
                                        if (! $isBreak) {
                                            $jpCounter++;
                                        }
                                    @endphp
                                    <tr>
                                        @if ($rowIndex === 0)
                                            <td rowspan="{{ $rowCount }}" class="hari-cell" style="background: #e2e8f0;">{{ $day['label'] }}</td>
                                        @endif
                                        <td class="waktu-cell" style="background: {{ $isBreak ? '#e2e8f0' : '#f8fafc' }}; color: {{ $isBreak ? '#334155' : '#b91c1c' }}; font-weight: bold;">{{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}</td>
                                        <td class="jam-cell" style="background: {{ $isBreak ? '#e2e8f0' : '#f8fafc' }};">{{ $isBreak ? '0' : $jpCounter }}</td>
                                        @if ($isBreak)
                                            <td colspan="{{ $totalClassCols }}" class="break-cell" style="background: #e2e8f0; color: #334155;">{{ $jam->nama_kegiatan }}</td>
                                        @else
                                            @foreach ($tingkatGroups as $group)
                                                @foreach ($group['classes'] as $cls)
                                                    @php
                                                        $cellKey = $day['hari'].'|'.$jam->id.'|'.$cls['id'];
                                                        $cell = $row['cells'][$cls['id']] ?? null;
                                                        $isConflict = isset($conflictKeys[$cellKey]);
                                                    @endphp
                                                    <td
                                                        class="{{ $isConflict ? 'conflict-cell' : '' }}"
                                                        style="background: {{ $isConflict ? '#dc2626' : $group['theme']['pdf_cell_bg'] }}; {{ $cell ? 'font-weight: bold;' : '' }}"
                                                    >
                                                        {{ $cell['display_code'] ?? '' }}
                                                    </td>
                                                @endforeach
                                            @endforeach
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @empty
                        <div class="empty">Belum ada jam pelajaran aktif untuk dicetak.</div>
                    @endforelse
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>
