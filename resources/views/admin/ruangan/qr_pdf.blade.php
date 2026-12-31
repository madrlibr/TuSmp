<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>QR Absen Tendik — {{ $ruangan->nama_ruangan }}</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
        body { margin: 0; padding: 0; color: #0f172a; text-align: center; }
        .logo { height: 48pt; width: 48pt; margin: 0 auto 10pt; }
        .logo img { max-height: 48pt; max-width: 48pt; }
        .sekolah { font-size: 9pt; font-weight: bold; letter-spacing: 1.4pt; text-transform: uppercase; color: #475569; margin: 0; }
        .ruangan { font-size: 22pt; font-weight: 800; text-transform: uppercase; letter-spacing: .5pt; margin: 6pt 0 3pt; color: #0f172a; }
        .label { font-size: 8pt; font-weight: bold; letter-spacing: 1pt; text-transform: uppercase; color: #1e40af; margin: 0 0 18pt; }
        .qr-box { display: inline-block; padding: 10pt; border: .8pt solid #cbd5e1; border-radius: 6pt; background: #fff; margin-bottom: 16pt; }
        table.qr-matrix { border-collapse: collapse; margin: 0 auto; }
        table.qr-matrix td { width: 3pt; height: 3pt; padding: 0; }
        .payload { font-family: 'Courier New', monospace; font-size: 11pt; font-weight: bold; letter-spacing: .8pt; color: #0f172a; margin: 0 0 10pt; }
        .petunjuk { font-size: 8pt; line-height: 1.5; color: #475569; margin: 0 auto; max-width: 260pt; }
    </style>
</head>
<body>
    @if($logoBase64)
        <div class="logo"><img src="{{ $logoBase64 }}" alt="Logo Sekolah"></div>
    @endif

    <p class="sekolah">{{ strtoupper((string) config('school.name')) }}</p>
    <h1 class="ruangan">{{ $ruangan->nama_ruangan }}</h1>
    <p class="label">Kode QR Absen Tendik · {{ $ruangan->kode_ruangan }}</p>

    <div class="qr-box">
        <table class="qr-matrix" cellpadding="0" cellspacing="0">
            @foreach($matrix as $baris)
                <tr>
                    @foreach($baris as $sel)
                        <td style="background: {{ $sel ? '#000000' : '#ffffff' }};"></td>
                    @endforeach
                </tr>
            @endforeach
        </table>
    </div>

    <p class="payload">{{ $payload }}</p>
    <p class="petunjuk">Pindai QR ini sekali dalam sehari saat bertugas di {{ $ruangan->nama_ruangan }}, dalam radius sekolah.</p>
</body>
</html>
