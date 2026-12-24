<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label Lokasi Arsip - {{ $lokasiArsip->kode_lokasi }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            padding: 20px;
        }

        .no-print {
            max-width: 650px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn {
            background-color: #2563eb;
            color: #ffffff;
            border: none;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
        }

        .btn:hover {
            background-color: #1d4ed8;
        }

        .btn-back {
            background-color: #64748b;
        }

        .btn-back:hover {
            background-color: #475569;
        }

        /* Label Container (Sticker format ~ 14cm x 9.5cm) */
        .label-card {
            max-width: 580px;
            margin: 0 auto;
            background: #ffffff;
            border: 3px solid #0f172a;
            border-radius: 8px;
            padding: 16px 20px;
            position: relative;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .header {
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }

        .header img {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }

        .header-text h3 {
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .header-text p {
            font-size: 10px;
            color: #475569;
            margin-top: 2px;
        }

        .badge-title {
            display: inline-block;
            background: #0f172a;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 3px 8px;
            border-radius: 3px;
            margin-bottom: 8px;
        }

        .main-code {
            text-align: center;
            background: #f8fafc;
            border: 2px dashed #94a3b8;
            border-radius: 6px;
            padding: 10px;
            margin: 8px 0;
        }

        .main-code .code {
            font-family: 'Courier New', Courier, monospace;
            font-size: 32px;
            font-weight: 900;
            color: #1e3a8a;
            letter-spacing: 3px;
        }

        .main-code .name {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 4px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin: 12px 0;
            font-size: 11px;
        }

        .detail-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 6px 10px;
            border-radius: 4px;
        }

        .detail-item .label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
        }

        .detail-item .val {
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            margin-top: 8px;
            font-size: 9px;
            color: #64748b;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .no-print {
                display: none;
            }

            .label-card {
                box-shadow: none;
                border: 2.5px solid #000000;
                margin: 0;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <a href="{{ route('admin.lokasi-arsip.show', $lokasiArsip) }}" class="btn btn-back">&larr; Kembali</a>
        <button onclick="window.print()" class="btn">Cetak Label (Ctrl+P)</button>
    </div>

    <div class="label-card">
        <div class="header">
            @if(!empty($profilSekolah->logo))
                <img src="{{ asset('storage/' . $profilSekolah->logo) }}" alt="Logo">
            @endif
            <div class="header-text">
                <h3>{{ $profilSekolah->nama_sekolah ?? 'SMK NURUL ISLAM CIANJUR' }}</h3>
                <p>Sistem Informasi Tata Usaha &bull; Unit Kearsipan Sekolah</p>
            </div>
        </div>

        <div style="text-align: center;">
            <span class="badge-title">Label Lokasi Penyimpanan Fisik</span>
        </div>

        <div class="main-code">
            <div class="code">{{ $lokasiArsip->kode_lokasi }}</div>
            <div class="name">{{ $lokasiArsip->nama_lokasi }}</div>
        </div>

        <div class="details-grid">
            <div class="detail-item">
                <div class="label">Gedung / Ruangan</div>
                <div class="val">{{ $lokasiArsip->gedung_ruang ?: 'Ruang Tata Usaha' }}</div>
            </div>
            <div class="detail-item">
                <div class="label">Tipe Penyimpanan</div>
                <div class="val">{{ $lokasiArsip->tipe_penyimpanan }}</div>
            </div>
            <div class="detail-item">
                <div class="label">Baris / Rak / Posisi</div>
                <div class="val">{{ $lokasiArsip->baris_kolom ?: '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="label">Kategori Berkas</div>
                <div class="val">{{ $lokasiArsip->kategori }}</div>
            </div>
        </div>

        <div class="footer">
            <span>Kapasitas: {{ $lokasiArsip->kapasitas > 0 ? $lokasiArsip->kapasitas . ' Berkas' : 'Tak Terbatas' }}</span>
            <span>Dicetak: {{ now()->translatedFormat('d F Y') }}</span>
        </div>
    </div>

</body>
</html>
