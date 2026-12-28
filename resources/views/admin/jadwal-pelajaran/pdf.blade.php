<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <style>
        @page { margin: 22px 18px; }
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 9px; }
        .header { margin-bottom: 12px; text-align: center; }
        .header h1 { margin: 0; font-size: 15px; letter-spacing: 0.04em; text-transform: uppercase; }
        .header p { margin: 3px 0 0; font-size: 10px; color: #475569; }
        .day { margin-bottom: 16px; page-break-inside: avoid; }
        .day-title { margin: 0 0 5px; font-size: 11px; font-weight: bold; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #334155; padding: 4px 5px; vertical-align: middle; }
        th { background: #e2e8f0; font-size: 8px; font-weight: bold; text-align: center; }
        td.center { text-align: center; }
        td.time { white-space: nowrap; text-align: center; }
        .break-cell { background: #f1f5f9; font-weight: bold; text-align: center; text-transform: uppercase; letter-spacing: 0.03em; }
        .mapel-kode { display: block; font-size: 8px; font-weight: bold; color: #1e40af; }
        .mapel-nama { display: block; margin-top: 1px; font-size: 7px; color: #334155; }
        .empty { margin-top: 20px; text-align: center; font-size: 10px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ strtoupper((string) config('school.name', 'SMPN 3 CIPATAT')) }}</h1>
        <p>{{ $judul }}</p>
    </div>

    @forelse ($days as $day)
        <div class="day">
            <div class="day-title">Hari {{ $day['label'] }}</div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 42px;">Jam</th>
                        <th style="width: 82px;">Waktu</th>
                        @foreach ($kelasList as $kelas)
                            <th>{{ $kelas->nama_kelas }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($day['rows'] as $row)
                        @php $jam = $row['jam']; @endphp
                        @if ($row['type'] === 'istirahat')
                            <tr>
                                <td class="center">-</td>
                                <td class="time">{{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}</td>
                                <td colspan="{{ max(1, $kelasList->count()) }}" class="break-cell">
                                    {{ $jam->nama_kegiatan }}@if ($jam->kbm_menit > 0) ({{ $jam->kbmLabel() }})@endif
                                </td>
                            </tr>
                        @else
                            <tr>
                                <td class="center">{{ $jam->urutan }}</td>
                                <td class="time">{{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}</td>
                                @foreach ($kelasList as $kelas)
                                    @php $mapel = $row['cells'][(int) $kelas->id] ?? null; @endphp
                                    <td>
                                        @if ($mapel)
                                            <span class="mapel-kode">{{ $mapel->kode_pelajaran }}</span>
                                            <span class="mapel-nama">{{ $mapel->nama_mata_pelajaran }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <div class="empty">Belum ada jadwal pelajaran yang terisi untuk cakupan yang dipilih.</div>
    @endforelse
</body>
</html>
