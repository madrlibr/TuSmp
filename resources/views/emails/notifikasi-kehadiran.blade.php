<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Notifikasi Kehadiran Siswa</title>
</head>
<body style="font-family: Arial, sans-serif; font-size: 14px; color: #1e293b; line-height: 1.6;">
    <p>Yth. Orang Tua / Wali,</p>

    <p>
        Kami sampaikan notifikasi kehadiran untuk <strong>{{ $namaSiswa }}</strong> dalam rentang
        <strong>{{ $rentang }}</strong>:
    </p>

    <ul>
        <li>Alpa: <strong>{{ $jumlahAlpa }}</strong> kali</li>
        <li>Terlambat: <strong>{{ $jumlahTerlambat }}</strong> kali</li>
    </ul>

    <p>
        Mohon bantuannya agar siswa hadir tepat waktu dan menyampaikan keterangan kepada pihak sekolah
        apabila berhalangan. Data kehadiran resmi tercatat di sistem TU sekolah.
    </p>

    <p>Terima kasih.</p>

    <p>
        SMPN 3 Cipatat<br>
        {{ config('school.address') }}
    </p>
</body>
</html>
