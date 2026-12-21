<?php

namespace App\Services\Absensi;

use App\Models\Student;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;

final class KartuSiswaService
{
    public function qrPayload(string $nisn): string
    {
        return 'S:'.trim($nisn);
    }

    public function qrCodeSvg(string $nisn): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(140),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($this->qrPayload($nisn));
    }

    /**
     * @param  Collection<int, Student>  $siswas
     * @return Collection<int, array<string, mixed>>
     */
    public function buildCards(Collection $siswas): Collection
    {
        return $siswas->map(function (Student $siswa): array {
            $nisn = (string) $siswa->nisn;

            return [
                'siswa' => $siswa,
                'nama' => $siswa->nama,
                'nisn' => $nisn,
                'kelas' => $siswa->kelas?->nama_kelas ?? '-',
                'ttl' => trim(($siswa->tempat_lahir ?? '').', '.($siswa->tanggal_lahir?->translatedFormat('d F Y') ?? ''), ', '),
                'alamat' => $siswa->alamat ?? '-',
                'foto' => $siswa->avatar,
                'qr' => $this->qrCodeSvg($nisn),
                'qr_payload' => $this->qrPayload($nisn),
                'username' => $siswa->user?->email ?? $nisn,
                'password' => $siswa->tanggal_lahir?->format('Y-m-d') ?? '-',
            ];
        });
    }
}
