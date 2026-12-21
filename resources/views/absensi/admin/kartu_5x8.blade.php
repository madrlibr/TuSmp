<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Kartu Siswa</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; font-family: 'DejaVu Sans', Arial, sans-serif; color: #0b1e3f; }

    @page { margin: 0; }

    .depan {
        width: 50mm;
        height: 80mm;
        padding: 4mm;
        border: 0.4mm solid #0b1e3f;
        background: #ffffff;
        position: relative;
    }
    .belakang {
        width: 80mm;
        height: 50mm;
        padding: 4mm;
        border: 0.4mm solid #0b1e3f;
        background: #ffffff;
        position: relative;
    }
    .page-break { page-break-after: always; }

    .header { text-align: center; border-bottom: 0.4mm solid #0b1e3f; padding-bottom: 2mm; margin-bottom: 3mm; }
    .logo { width: 13mm; height: auto; margin: 0 auto 1mm auto; }
    .sekolah { font-size: 7pt; font-weight: bold; line-height: 1.2; text-transform: uppercase; }
    .alamat { font-size: 4.5pt; color: #475569; margin-top: 0.5mm; }
    .judul { font-size: 8pt; font-weight: bold; text-align: center; margin: 2mm 0; letter-spacing: 0.3mm; }
    .foto { width: 22mm; height: 28mm; border: 0.3mm solid #94a3b8; text-align: center; margin: 0 auto 3mm auto; }
    .foto img { width: 100%; height: 100%; object-fit: cover; }
    .foto .initial { font-size: 22pt; font-weight: bold; color: #0b1e3f; line-height: 28mm; }
    .baris { margin: 1.8mm 0; }
    .label { font-size: 5pt; color: #64748b; text-transform: uppercase; letter-spacing: 0.2mm; }
    .nilai { font-size: 8pt; font-weight: bold; }
    .qr { width: 26mm; height: 26mm; margin: 3mm auto 0 auto; border: 0.3mm solid #cbd5e1; padding: 1mm; }
    .qr svg { width: 100%; height: 100%; display: block; }
    .qr-label { font-size: 4.5pt; text-align: center; color: #64748b; margin-top: 1mm; }

    .back-header { display: table; width: 100%; border-bottom: 0.4mm solid #0b1e3f; padding-bottom: 1.5mm; margin-bottom: 2mm; }
    .back-logo { display: table-cell; width: 12mm; vertical-align: middle; }
    .back-logo img { width: 11mm; height: auto; }
    .back-title { display: table-cell; vertical-align: middle; font-size: 9pt; font-weight: bold; line-height: 1.2; }
    .back-title small { display: block; font-size: 5pt; font-weight: normal; color: #475569; }
    .back-body { display: table; width: 100%; }
    .back-left { display: table-cell; width: 52%; vertical-align: top; padding-right: 3mm; }
    .back-right { display: table-cell; width: 48%; vertical-align: top; border-left: 0.3mm dashed #94a3b8; padding-left: 3mm; }
    .back-row { margin: 1.6mm 0; }
    .back-label { font-size: 4.5pt; color: #64748b; text-transform: uppercase; }
    .back-value { font-size: 7.5pt; font-weight: bold; }
    .kredensial { background: #f1f5f9; border: 0.3mm solid #cbd5e1; padding: 2mm; margin-top: 2mm; }
    .kredensial .back-label { font-size: 4pt; }
    .kredensial .back-value { font-size: 8pt; }
    .footer { position: absolute; bottom: 3mm; left: 4mm; right: 4mm; border-top: 0.2mm solid #cbd5e1; padding-top: 1mm; font-size: 4pt; color: #64748b; text-align: center; }
</style>
</head>
<body>
@foreach ($cards as $card)
    @if ($format === 'both' || $format === 'front')
        <section class="depan {{ $format === 'both' ? 'page-break' : '' }}">
            <div class="header">
                @if (! empty($profilSekolah->logo_url))
                    <img class="logo" src="{{ $profilSekolah->logo_url }}" alt="Logo">
                @endif
                <div class="sekolah">{{ $profilSekolah->nama_sekolah ?? 'SMK Nurul Islam Cianjur' }}</div>
                <div class="alamat">{{ $profilSekolah->alamat_lengkap ?? 'Cianjur, Jawa Barat' }}</div>
            </div>

            <div class="judul">KARTU ABSEN SISWA</div>

            <div class="foto">
                @if (! empty($card['foto']))
                    <img src="{{ str_starts_with($card['foto'], 'http') ? $card['foto'] : asset('storage/'.$card['foto']) }}" alt="Foto">
                @else
                    <span class="initial">{{ strtoupper(substr($card['nama'], 0, 1)) }}</span>
                @endif
            </div>

            <div class="baris">
                <div class="label">Nama Lengkap</div>
                <div class="nilai">{{ $card['nama'] }}</div>
            </div>
            <div class="baris">
                <div class="label">NISN</div>
                <div class="nilai">{{ $card['nisn'] ?: '-' }}</div>
            </div>
            <div class="baris">
                <div class="label">Kelas / Jurusan</div>
                <div class="nilai">{{ $card['kelas'] }} / {{ $card['kejuruan'] }}</div>
            </div>

            <div class="qr">{!! $card['qr'] !!}</div>
            <div class="qr-label">Pindai untuk absen masuk &amp; pulang</div>

            <div class="footer">Kartu ini milik sekolah, tidak boleh dipindahkan.</div>
        </section>
    @endif

    @if ($format === 'both' || $format === 'back')
        <section class="belakang {{ $format === 'both' && ! $loop->last ? 'page-break' : '' }}">
            <div class="back-header">
                <div class="back-logo">
                    @if (! empty($profilSekolah->logo_url))
                        <img src="{{ $profilSekolah->logo_url }}" alt="Logo">
                    @endif
                </div>
                <div class="back-title">
                    KARTU PELAJAR
                    <small>{{ $profilSekolah->nama_sekolah ?? 'SMK Nurul Islam Cianjur' }}</small>
                </div>
            </div>

            <div class="back-body">
                <div class="back-left">
                    <div class="back-row">
                        <div class="back-label">Nama</div>
                        <div class="back-value">{{ $card['nama'] }}</div>
                    </div>
                    <div class="back-row">
                        <div class="back-label">NISN</div>
                        <div class="back-value">{{ $card['nisn'] ?: '-' }}</div>
                    </div>
                    <div class="back-row">
                        <div class="back-label">Kelas</div>
                        <div class="back-value">{{ $card['kelas'] }}</div>
                    </div>
                    <div class="back-row">
                        <div class="back-label">Jurusan</div>
                        <div class="back-value">{{ $card['kejuruan'] }}</div>
                    </div>
                </div>
                <div class="back-right">
                    <div class="back-label">AKUN LOGIN SISTEM</div>
                    <div class="kredensial">
                        <div class="back-label">Username</div>
                        <div class="back-value">{{ $card['username'] }}</div>
                    </div>
                    <div class="kredensial">
                        <div class="back-label">Password</div>
                        <div class="back-value">{{ $card['password'] }}</div>
                    </div>
                </div>
            </div>

            <div class="footer">Simpan kartu ini. Username &amp; password bersifat rahasia.</div>
        </section>
    @endif
@endforeach
</body>
</html>
