<?php

namespace App\Services\Absensi;

use App\Models\AbsensiTendik;
use App\Models\PengaturanAbsensi;
use App\Models\Ruangan;
use App\Models\Tendik;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class AbsensiTendikService
{
    public function __construct(
        private readonly QrCodeParser $qr,
        private readonly GeoLocationService $geo,
    ) {}

    /**
     * Record one daily classroom/room QR scan for a tendik.
     *
     * @return array{absensi: AbsensiTendik, detail: string, labelFase: string, pesan: string}
     *
     * @throws InvalidArgumentException when the scan must be rejected
     */
    public function scan(
        User $actor,
        string $kodeQr,
        Carbon $waktu,
        ?float $latitude,
        ?float $longitude,
        bool $koordinatManual = false,
        ?string $alasanKoordinat = null,
    ): array {
        try {
            $token = $this->qr->parseRuangan($kodeQr);
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException('Format QR ruangan tidak dikenali. Lapor ke piket.');
        }

        $ruangan = Ruangan::query()->aktif()->where('qr_token', $token)->first();

        if (! $ruangan) {
            throw new InvalidArgumentException('Kode QR ruangan tidak ditemukan atau ruangan nonaktif. Lapor ke piket.');
        }

        $pengaturan = PengaturanAbsensi::current();

        if (! $pengaturan) {
            throw new InvalidArgumentException('Pengaturan lokasi sekolah belum tersedia.');
        }

        if ($latitude === null || $longitude === null) {
            throw new InvalidArgumentException('Koordinat lokasi tidak tersedia. Aktifkan GPS pada perangkat.');
        }

        if (! $this->geo->dalamRadius(
            $latitude,
            $longitude,
            $pengaturan->sekolah_latitude,
            $pengaturan->sekolah_longitude,
            $pengaturan->radius_izin_scan,
        )) {
            throw new InvalidArgumentException('Scan ditolak. Lokasi Anda di luar radius sekolah.');
        }

        $absensi = $this->catat(
            $actor,
            AbsensiTendik::STATUS_HADIR,
            AbsensiTendik::SUMBER_SCAN,
            $waktu,
            $waktu,
            $ruangan,
            null,
            $latitude,
            $longitude,
            $koordinatManual,
            $alasanKoordinat,
        );

        $detail = $ruangan->nama_ruangan.' ('.$ruangan->kode_ruangan.')';

        return [
            'absensi' => $absensi,
            'detail' => $detail,
            'labelFase' => 'Scan Hadir',
            'pesan' => 'Absensi tendik tercatat di '.$detail.' pukul '.$waktu->format('H:i').'.',
        ];
    }

    /**
     * Create one daily tendik attendance row with an audit trail.
     *
     * @throws InvalidArgumentException when the status is invalid or already recorded
     */
    public function catat(
        User $actor,
        string $status,
        string $sumber,
        Carbon $waktu,
        ?Carbon $waktuAbsensi,
        ?Ruangan $ruangan,
        ?string $alasan,
        ?float $latitude = null,
        ?float $longitude = null,
        bool $koordinatManual = false,
        ?string $alasanKoordinat = null,
    ): AbsensiTendik {
        if (! array_key_exists($status, AbsensiTendik::STATUS_OPTIONS)) {
            throw new InvalidArgumentException('Status absensi tendik hanya boleh hadir, sakit, atau izin.');
        }

        $tanggal = $waktu->toDateString();

        if (AbsensiTendik::query()->untukTanggal($tanggal)->where('user_id', $actor->id)->exists()) {
            throw new InvalidArgumentException('Absensi tendik hari ini sudah tercatat. Hubungi TU untuk koreksi.');
        }

        return DB::transaction(function () use (
            $actor,
            $status,
            $sumber,
            $tanggal,
            $waktuAbsensi,
            $ruangan,
            $alasan,
            $latitude,
            $longitude,
            $koordinatManual,
            $alasanKoordinat,
        ): AbsensiTendik {
            $absensi = AbsensiTendik::create([
                'tanggal' => $tanggal,
                'user_id' => $actor->id,
                'tendik_id' => Tendik::query()->where('user_id', $actor->id)->value('id'),
                'ruangan_id' => $ruangan?->id,
                'waktu' => $waktuAbsensi,
                'status' => $status,
                'sumber' => $sumber,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'koordinat_manual' => $koordinatManual,
                'alasan_koordinat' => $alasanKoordinat,
                'alasan' => $alasan,
                'created_by' => $actor->id,
            ]);

            $absensi->koreksiLogs()->create([
                'field_diubah' => 'created',
                'nilai_lama' => null,
                'nilai_baru' => $status,
                'alasan' => $alasan ?: ($alasanKoordinat ?: 'Scan QR ruangan'),
                'aktor_id' => $actor->id,
            ]);

            return $absensi;
        });
    }
}
