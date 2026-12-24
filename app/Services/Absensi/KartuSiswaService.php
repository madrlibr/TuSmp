<?php

namespace App\Services\Absensi;

use App\Models\Student;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class KartuSiswaService
{
    public const SUMBER_SEMUA = 'semua';

    public const SUMBER_AKAK = 'acak';

    public const SUMBER_TERTENTU = 'tertentu';

    public const SUMBER_KELAS = 'kelas';

    public const PASSWORD_TANGGAL_LAHIR = 'tanggal_lahir';

    public const PASSWORD_ACAK = 'acak';

    public const PASSWORD_TETAP = 'tetap';

    /**
     * @param  array<string, mixed>  $filter
     * @return Collection<int, Student>
     */
    public function resolveSiswas(array $filter): Collection
    {
        $sumber = $filter['sumber'] ?? self::SUMBER_KELAS;
        $query = Student::query()->with(['kelas.tingkat', 'user:id,name']);

        switch ($sumber) {
            case self::SUMBER_TERTENTU:
                $ids = array_filter(array_map('intval', (array) ($filter['siswa_ids'] ?? [])));
                $query->whereIn('id', $ids ?: [0]);
                break;

            case self::SUMBER_KELAS:
                $kelasId = (int) ($filter['kelas_id'] ?? 0);
                $query->where('kelas_id', $kelasId ?: 0);
                break;

            case self::SUMBER_AKAK:
                $jumlah = max(1, min(200, (int) ($filter['jumlah'] ?? 10)));
                $query->inRandomOrder()->limit($jumlah);
                break;

            case self::SUMBER_SEMUA:
            default:
                break;
        }

        return $query->get()->sortBy('nama')->values();
    }

    /**
     * @return array{username: string, password: string}
     */
    public function credentialFor(Student $siswa, string $mode, ?string $fixedPassword = null): array
    {
        $username = (string) ($siswa->nisn ?? '');

        if ($mode === self::PASSWORD_TETAP && is_string($fixedPassword) && $fixedPassword !== '') {
            $siswa->user?->update(['password' => Hash::make($fixedPassword)]);

            return ['username' => $username, 'password' => $fixedPassword];
        }

        if ($mode === self::PASSWORD_ACAK) {
            $sessionKey = 'kartu_password_'.$siswa->id;
            $plain = session()->get($sessionKey);

            if (! is_string($plain) || $plain === '') {
                $plain = Str::upper(Str::random(2)).Str::lower(Str::random(6)).Str::random(2);
                session()->put($sessionKey, $plain);
                $siswa->user?->update(['password' => Hash::make($plain)]);
            }

            return ['username' => $username, 'password' => $plain];
        }

        $tanggalLahir = $siswa->tanggal_lahir
            ? Carbon::parse((string) $siswa->tanggal_lahir)->format('Y-m-d')
            : '-';

        return ['username' => $username, 'password' => $tanggalLahir];
    }

    public function qrPayload(string $nisn): string
    {
        return 'S:'.trim($nisn);
    }

    public function qrCodeSvg(string $nisn): string
    {
        $renderer = new ImageRenderer(new RendererStyle(140), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($this->qrPayload($nisn));
    }

    public function qrDataUri(string $nisn): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->qrCodeSvg($nisn));
    }

    /**
     * @param  Collection<int, Student>  $siswas
     * @return Collection<int, array<string, mixed>>
     */
    public function buildCards(Collection $siswas, string $passwordMode = self::PASSWORD_TANGGAL_LAHIR, ?string $fixedPassword = null): Collection
    {
        return $siswas->map(function (Student $siswa) use ($passwordMode, $fixedPassword): array {
            $nisn = (string) $siswa->nisn;
            $kredensial = $this->credentialFor($siswa, $passwordMode, $fixedPassword);

            return [
                'siswa' => $siswa,
                'nisn' => $nisn,
                'nama' => $siswa->nama,
                'kelas' => $siswa->kelas?->nama_kelas ?? '-',
                'kejuruan' => '-',
                'foto' => $siswa->avatar,
                'qr' => $this->qrCodeSvg($nisn),
                'username' => $kredensial['username'],
                'password' => $kredensial['password'],
            ];
        });
    }
}
