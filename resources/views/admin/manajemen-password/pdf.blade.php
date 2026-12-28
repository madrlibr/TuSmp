<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Akun Siswa — {{ config('school.name') }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm 11mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; font-size: 8pt; color: #0f172a; }
        .kop { text-align: center; border-bottom: 1.5pt solid #0f172a; padding-bottom: 5pt; margin-bottom: 7pt; }
        .kop .sekolah { font-size: 11pt; font-weight: 800; text-transform: uppercase; letter-spacing: .4pt; }
        .kop .alamat { margin-top: 1pt; font-size: 7.5pt; color: #475569; }
        .judul { margin: 7pt 0 2pt; text-align: center; font-size: 9.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: .4pt; }
        .filter { margin-bottom: 6pt; text-align: center; font-size: 7.5pt; color: #475569; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: .7pt solid #64748b; padding: 3pt 4pt; text-align: left; vertical-align: middle; word-wrap: break-word; overflow-wrap: anywhere; }
        thead th { background: #e2e8f0; color: #0f172a; font-size: 7.5pt; font-weight: 700; text-align: center; text-transform: uppercase; }
        td.center { text-align: center; }
        td.mono { font-family: 'Courier New', Courier, monospace; font-size: 7.5pt; }
        td.password { font-family: 'Courier New', Courier, monospace; font-size: 8pt; font-weight: 700; }
        .col-no { width: 5%; }
        .col-nisn { width: 12%; }
        .col-nama { width: 25%; }
        .col-kelas { width: 11%; }
        .col-tingkat { width: 8%; }
        .col-username { width: 23%; }
        .col-password { width: 16%; }
        tfoot td { border: none; padding-top: 6pt; font-size: 7.5pt; color: #475569; }
        .kosong { padding: 16pt; text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="sekolah">{{ config('school.name') }}</div>
        <div class="alamat">{{ config('school.address') }} · NPSN {{ config('school.npsn') }}</div>
    </div>

    <div class="judul">Daftar Akun Siswa</div>
    <div class="filter">{{ $filterLabel }}</div>

    <table>
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-nisn">NISN</th>
                <th class="col-nama">Nama Siswa</th>
                <th class="col-kelas">Kelas</th>
                <th class="col-tingkat">Tingkat</th>
                <th class="col-username">Username</th>
                <th class="col-password">Password</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($accountRows as $index => $row)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td class="center mono">{{ $row['nisn'] }}</td>
                    <td>{{ $row['nama'] }}</td>
                    <td class="center">{{ $row['kelas'] }}</td>
                    <td class="center">{{ $row['tingkat'] }}</td>
                    <td class="mono">{{ $row['username'] }}</td>
                    <td class="password">{{ $row['password'] !== '' ? $row['password'] : 'Perlu diatur' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="kosong">Tidak ada data siswa yang sesuai dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7">
                    Total: {{ count($accountRows) }} siswa · Dicetak: {{ now()->translatedFormat('d F Y H:i') }}
                </td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
