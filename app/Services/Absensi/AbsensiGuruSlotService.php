<?php

namespace App\Services\Absensi;

use App\Models\AbsensiGuruSlot;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PengaturanAbsensi;
use App\Models\User;
use Carbon\Carbon;
use InvalidArgumentException;

final class AbsensiGuruSlotService
{
    public function __construct(
        private readonly QrCodeParser $qr,
        private readonly JadwalResolver $jadwalResolver,
        private readonly GeoLocationService $geo,
        private readonly JadwalPelajaranSlotResolver $slotResolver,
    ) {}

    /**
     * Record one of the two classroom QR scans for a teacher's teaching slot.
     *
     * @return array{fase: string, labelFase: string, detail: string, slot: AbsensiGuruSlot, pesan: string}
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
            $token = $this->qr->parseKelas($kodeQr);
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException('Format QR kelas tidak dikenali. Lapor ke piket.');
        }

        $kelas = Kelas::query()->with('tingkat:id,nama_tingkat')->where('qr_token', $token)->first();

        if (! $kelas) {
            throw new InvalidArgumentException('Kode QR kelas tidak ditemukan. Lapor ke piket.');
        }

        $jadwal = $this->jadwalResolver->resolve($waktu, $kelas->id, $kelas->tingkat_id);

        if ($jadwal->is_libur) {
            throw new InvalidArgumentException(match ($jadwal->sumber) {
                'libur_penuh' => 'Hari ini sekolah libur. Tidak ada absensi.',
                'tidak_ada_jadwal' => 'Tidak ada jadwal absensi untuk hari ini.',
                default => 'Jadwal hari ini ditandai libur. Tidak ada absensi.',
            });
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

        $tanggal = $waktu->toDateString();

        $slotBerjalan = AbsensiGuruSlot::query()
            ->with(['kelas:id,nama_kelas', 'mataPelajaran'])
            ->untukTanggal($tanggal)
            ->where('user_id', $actor->id)
            ->where('status', AbsensiGuruSlot::STATUS_HADIR)
            ->whereNotNull('waktu_masuk')
            ->whereNull('waktu_selesai')
            ->orderBy('id')
            ->first();

        $jamSelesaiIds = AbsensiGuruSlot::query()
            ->untukTanggal($tanggal)
            ->where('user_id', $actor->id)
            ->where(function ($query): void {
                $query->whereNotNull('waktu_selesai')
                    ->orWhere('status', '!=', AbsensiGuruSlot::STATUS_HADIR);
            })
            ->pluck('jam_pelajaran_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $jadwalSlot = $this->slotResolver->resolve(
            $actor,
            $kelas,
            $waktu,
            $slotBerjalan?->jam_pelajaran_id,
            $slotBerjalan?->kelas_id,
            $jamSelesaiIds,
        );

        $slot = AbsensiGuruSlot::query()
            ->untukTanggal($tanggal)
            ->firstOrNew([
                'user_id' => $actor->id,
                'jam_pelajaran_id' => $jadwalSlot->jam_pelajaran_id,
            ]);

        $slot->fill([
            'tanggal' => $tanggal,
            'guru_id' => Guru::query()->where('user_id', $actor->id)->value('id'),
            'kelas_id' => $jadwalSlot->kelas_id,
            'mata_pelajaran_id' => $jadwalSlot->mata_pelajaran_id,
            'jam_mulai' => $jadwalSlot->jamPelajaran?->jam_mulai,
            'jam_selesai' => $jadwalSlot->jamPelajaran?->jam_selesai,
            'status' => AbsensiGuruSlot::STATUS_HADIR,
            'sumber' => AbsensiGuruSlot::SUMBER_SCAN,
            'koordinat_manual' => $koordinatManual,
            'alasan_koordinat' => $alasanKoordinat,
        ]);

        if ($slot->waktu_masuk === null) {
            $fase = 'masuk';
            $slot->waktu_masuk = $waktu;
            $slot->latitude_masuk = $latitude;
            $slot->longitude_masuk = $longitude;
            $slot->created_by = $actor->id;
        } elseif ($slot->waktu_selesai === null) {
            $fase = 'selesai';
            $slot->waktu_selesai = $waktu;
            $slot->latitude_selesai = $latitude;
            $slot->longitude_selesai = $longitude;
            $slot->updated_by = $actor->id;
        } else {
            throw new InvalidArgumentException('Scan untuk jadwal ini sudah lengkap.');
        }

        $slot->save();

        $labelFase = $fase === 'masuk' ? 'Masuk' : 'Selesai';
        $mapel = $jadwalSlot->mataPelajaran?->labelJadwal() ?: 'Mengajar';

        $detail = $slot->kelas?->nama_kelas.' · '.$mapel.' · Jam ke-'.($jadwalSlot->jamPelajaran?->urutan ?? '-');

        return [
            'fase' => $fase,
            'labelFase' => 'Scan '.$labelFase,
            'detail' => $detail,
            'slot' => $slot,
            'pesan' => 'Absensi '.$labelFase.' tercatat: '.$detail.' pukul '.$waktu->format('H:i').'.',
        ];
    }
}
