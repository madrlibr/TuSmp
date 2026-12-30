<?php

namespace App\Services\Absensi;

use App\Models\Kelas;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;

final class QrKelasService
{
    /**
     * Ensure the class has a QR token and return its canonical payload.
     */
    public function payload(Kelas $kelas): string
    {
        if (! filled($kelas->qr_token)) {
            $kelas->forceFill(['qr_token' => Kelas::generateQrToken()])->save();
        }

        return 'K:'.$kelas->qr_token;
    }

    /**
     * Render the classroom QR as an SVG string.
     */
    public function qrSvg(Kelas $kelas): string
    {
        $renderer = new ImageRenderer(new RendererStyle(180), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($this->payload($kelas));
    }

    /**
     * Render the classroom QR as a base64 data URI.
     */
    public function qrDataUri(Kelas $kelas): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->qrSvg($kelas));
    }

    /**
     * Return the QR matrix as rows of booleans for PDF table rendering.
     *
     * @return list<list<bool>>
     */
    public function qrMatrix(Kelas $kelas): array
    {
        $qr = Encoder::encode($this->payload($kelas), ErrorCorrectionLevel::M());
        $matrix = [];

        foreach ($qr->getMatrix()->getArray() as $baris) {
            $sel = [];

            foreach ($baris as $nilai) {
                $sel[] = (bool) $nilai;
            }

            $matrix[] = $sel;
        }

        return $matrix;
    }

    /**
     * Rotate the class QR token so previously printed QR codes stop working.
     */
    public function resetToken(Kelas $kelas): string
    {
        return DB::transaction(function () use ($kelas): string {
            $kelas->forceFill(['qr_token' => Kelas::generateQrToken()])->save();

            return 'K:'.$kelas->qr_token;
        });
    }
}
