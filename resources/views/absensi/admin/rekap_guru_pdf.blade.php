<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekapitulasi Absensi Guru — {{ $laporan['periodeLabel'] ?? '' }}</title>
@include('absensi.admin.rekap_styles')
</head>
<body>
@include('absensi.admin.rekap_guru_laporan')
</body>
</html>
