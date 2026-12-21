<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kartu Siswa</title>
@include('absensi.admin.kartu_styles')
</head>
<body>
@if ($sisi === 'belakang')
    @include('absensi.admin.kartu_belakang')
@else
    @include('absensi.admin.kartu_depan')
@endif
</body>
</html>
