<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; font-family: 'DejaVu Sans', Arial, sans-serif; color: #0b1e3f; }
    @page { margin: 0; }

    .kartu-depan {
        width: 50mm;
        height: 80mm;
        padding: 4mm;
        border: 0.4mm solid #0b1e3f;
        background: #ffffff;
        position: relative;
        page-break-inside: avoid;
        margin: 0 auto 4mm auto;
    }
    .kartu-belakang {
        width: 80mm;
        height: 50mm;
        padding: 4mm;
        border: 0.4mm solid #0b1e3f;
        background: #ffffff;
        position: relative;
        page-break-inside: avoid;
        margin: 0 auto 4mm auto;
    }
    .kartu-depan + .kartu-depan,
    .kartu-belakang + .kartu-belakang { page-break-before: always; }

    .kop { text-align: center; border-bottom: 0.4mm solid #0b1e3f; padding-bottom: 1.5mm; margin-bottom: 2mm; }
    .sekolah { font-size: 7pt; font-weight: bold; line-height: 1.2; text-transform: uppercase; }
    .alamat-sekolah { font-size: 4pt; color: #475569; margin-top: 0.3mm; }
    .judul { font-size: 8pt; font-weight: bold; text-align: center; margin: 1.5mm 0; letter-spacing: 0.3mm; }
    .foto { width: 16mm; height: 18mm; border: 0.3mm solid #94a3b8; text-align: center; margin: 0 auto 2mm auto; overflow: hidden; }
    .foto img { width: 100%; height: 100%; object-fit: cover; }
    .foto .initial { font-size: 16pt; font-weight: bold; color: #0b1e3f; line-height: 18mm; }
    .baris { margin: 0.8mm 0; white-space: nowrap; }
    .label { font-size: 4.5pt; color: #64748b; text-transform: uppercase; letter-spacing: 0.2mm; }
    .nilai { font-size: 7pt; font-weight: bold; }
    .qr { width: 18mm; height: 18mm; margin: 2mm auto 0 auto; border: 0.3mm solid #cbd5e1; padding: 1mm; }
    .qr svg { width: 100%; height: 100%; display: block; }
    .qr-label { font-size: 4.5pt; text-align: center; color: #64748b; margin-top: 1mm; }

    .back-header { display: table; width: 100%; border-bottom: 0.4mm solid #0b1e3f; padding-bottom: 1.5mm; margin-bottom: 2mm; }
    .back-title { display: table-cell; vertical-align: middle; font-size: 9pt; font-weight: bold; line-height: 1.2; }
    .back-title small { display: block; font-size: 5pt; font-weight: normal; color: #475569; }
    .back-body { display: table; width: 100%; }
    .back-left { display: table-cell; width: 52%; vertical-align: top; padding-right: 3mm; }
    .back-right { display: table-cell; width: 48%; vertical-align: top; border-left: 0.3mm dashed #94a3b8; padding-left: 3mm; }
    .back-row { margin: 1.6mm 0; }
    .back-value { font-size: 7.5pt; font-weight: bold; }
    .kredensial { background: #f1f5f9; border: 0.3mm solid #cbd5e1; padding: 2mm; margin-top: 2mm; }
    .kredensial .back-value { font-size: 8pt; }
    .footer { position: absolute; bottom: 3mm; left: 4mm; right: 4mm; border-top: 0.2mm solid #cbd5e1; padding-top: 1mm; font-size: 4pt; color: #64748b; text-align: center; }
</style>
