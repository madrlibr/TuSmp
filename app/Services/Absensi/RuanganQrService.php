<?php

namespace App\Services\Absensi;

use App\Models\Ruangan;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;

final class RuanganQrService
{
    /**
     * Ensure the room has a QR token and return its canonical payload.
     */
    public function payload(Ruangan $ruangan): string
    {
        if (! filled($ruangan->qr_token)) {
            $ruangan->forceFill(['qr_token' => Ruangan::generateQrToken()])->save();
        }

        return 'R:'.$ruangan->qr_token;
    }

    /**
     * Render the room QR as an SVG string.
     */
    public function qrSvg(Ruangan $ruangan): string
    {
        $renderer = new ImageRenderer(new RendererStyle(180), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($this->payload($ruangan));
    }

    /**
     * Render the room QR as a base64 data URI.
     */
    public function qrDataUri(Ruangan $ruangan): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->qrSvg($ruangan));
    }

    /**
     * Return the QR matrix as rows of booleans for PDF table rendering.
     *
     * @return list<list<bool>>
     */
    public function qrMatrix(Ruangan $ruangan): array
    {
        $qr = Encoder::encode($this->payload($ruangan), ErrorCorrectionLevel::M());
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
     * Rotate the room QR token so previously printed QR codes stop working.
     */
    public function resetToken(Ruangan $ruangan): string
    {
        return DB::transaction(function () use ($ruangan): string {
            $ruangan->forceFill(['qr_token' => Ruangan::generateQrToken()])->save();

            return 'R:'.$ruangan->qr_token;
        });
    }
}
