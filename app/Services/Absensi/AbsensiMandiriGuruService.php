<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\AbsensiKoreksiLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class AbsensiMandiriGuruService
{
    public const CAKUPAN_HARIAN = 'harian';

    public const CAKUPAN_SLOT = 'slot';

    public function __construct(
        private readonly JadwalPelajaranSlotResolver $slotResolver,
    ) {}

    /**
     * Build the teacher self-attendance overview.
     *
     * @return array{entri_harian: ?Absensi, slot_hari_ini: \Illuminate\Support\Collection<int, AbsensiGuruSlot>, jadwal_hari_ini: \Illuminate\Support\Collection<int, \App\Models\JadwalPelajaran>, riwayat: \Illuminate\Support\Collection<int, AbsensiGuruSlot>}
     */
    public function ringkasan(User $guru, Carbon $waktu): array
    {
        $tanggal = $waktu->toDateString();

        return [
            'entri_harian' => Absensi::query()
                ->whereDate('tanggal', $tanggal)
                ->where('user_id', $guru->id)
                ->first(),
            'slot_hari_ini' => AbsensiGuruSlot::query()
                ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,kode_pelajaran,nama_mata_pelajaran', 'jamPelajaran:id,urutan,jam_mulai,jam_selesai'])
                ->untukTanggal($tanggal)
                ->where('user_id', $guru->id)
                ->orderBy('id')
                ->get(),
            'jadwal_hari_ini' => $this->slotResolver->slotsUntukGuru($guru, $waktu),
            'riwayat' => AbsensiGuruSlot::query()
                ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,kode_pelajaran,nama_mata_pelajaran'])
                ->where('user_id', $guru->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
        ];
    }

    /**
     * Record self-declared sakit/izin for the whole day or for one teaching slot.
     *
     * @throws InvalidArgumentException when the status is already recorded or invalid
     */
    public function catat(
        User $guru,
        string $cakupan,
        string $status,
        ?int $jamPelajaranId,
        string $alasan,
        Carbon $waktu,
    ): string {
        if (! in_array($status, [AbsensiGuruSlot::STATUS_SAKIT, AbsensiGuruSlot::STATUS_IZIN], true)) {
            throw new InvalidArgumentException('Absen mandiri hanya dapat mencatat sakit atau izin.');
        }

        $tanggal = $waktu->toDateString();

        if ($cakupan === self::CAKUPAN_HARIAN) {
            return $this->catatHarian($guru, $status, $alasan, $waktu, $tanggal);
        }

        return $this->catatSlot($guru, $status, $jamPelajaranId, $alasan, $waktu, $tanggal);
    }

    private function catatHarian(User $guru, string $status, string $alasan, Carbon $waktu, string $tanggal): string
    {
        if (Absensi::entry($tanggal, Absensi::MODE_MASUK, null, $guru->id)->exists()) {
            throw new InvalidArgumentException('Absensi '.$status.' untuk hari ini sudah tercatat. Hubungi TU untuk koreksi.');
        }

        $sudahScan = AbsensiGuruSlot::query()
            ->untukTanggal($tanggal)
            ->where('user_id', $guru->id)
            ->whereNotNull('waktu_masuk')
            ->exists();

        if ($sudahScan) {
            throw new InvalidArgumentException('Anda sudah memiliki scan kehadiran hari ini. Hubungi TU untuk koreksi.');
        }

        $label = $status === AbsensiGuruSlot::STATUS_SAKIT ? 'Sakit' : 'Izin';

        DB::transaction(function () use ($guru, $status, $alasan, $waktu, $tanggal): void {
            $absensi = Absensi::create([
                'tanggal' => $tanggal,
                'user_id' => $guru->id,
                'mode' => Absensi::MODE_MASUK,
                'waktu' => $waktu,
                'status' => $status,
                'sumber' => Absensi::SUMBER_MANUAL,
                'keterangan' => $alasan,
                'created_by' => $guru->id,
            ]);

            $absensi->koreksiLogs()->create([
                'field_diubah' => 'created',
                'nilai_lama' => null,
                'nilai_baru' => $status,
                'alasan' => $alasan,
                'aktor_id' => $guru->id,
            ]);

            $jadwalSlots = $this->slotResolver->slotsUntukGuru($guru, $waktu)
                ->unique('jam_pelajaran_id')
                ->values();

            $tercatat = AbsensiGuruSlot::query()
                ->untukTanggal($tanggal)
                ->where('user_id', $guru->id)
                ->pluck('jam_pelajaran_id')
                ->filter()
                ->map(fn ($id): int => (int) $id)
                ->all();

            foreach ($jadwalSlots as $jadwalSlot) {
                if (in_array($jadwalSlot->jam_pelajaran_id, $tercatat, true)) {
                    continue;
                }

                AbsensiGuruSlot::create([
                    'tanggal' => $tanggal,
                    'user_id' => $guru->id,
                    'guru_id' => $jadwalSlot->mataPelajaran?->guru_id,
                    'kelas_id' => $jadwalSlot->kelas_id,
                    'mata_pelajaran_id' => $jadwalSlot->mata_pelajaran_id,
                    'jam_pelajaran_id' => $jadwalSlot->jam_pelajaran_id,
                    'jam_mulai' => $jadwalSlot->jamPelajaran?->jam_mulai,
                    'jam_selesai' => $jadwalSlot->jamPelajaran?->jam_selesai,
                    'status' => $status,
                    'sumber' => AbsensiGuruSlot::SUMBER_MANDIRI,
                    'alasan' => $alasan,
                    'created_by' => $guru->id,
                ]);
            }
        });

        return 'Absen '.$label.' sehari penuh berhasil dicatat dan tercatat di audit.';
    }

    private function catatSlot(
        User $guru,
        string $status,
        ?int $jamPelajaranId,
        string $alasan,
        Carbon $waktu,
        string $tanggal,
    ): string {
        if ($jamPelajaranId === null) {
            throw new InvalidArgumentException('Jam pelajaran wajib dipilih.');
        }

        $jadwalSlot = $this->slotResolver->slotsUntukGuru($guru, $waktu)
            ->first(fn ($slot): bool => $slot->jam_pelajaran_id === $jamPelajaranId);

        if (! $jadwalSlot) {
            throw new InvalidArgumentException('Jadwal mengajar pada jam tersebut tidak ditemukan.');
        }

        $sudahAda = AbsensiGuruSlot::query()
            ->untukTanggal($tanggal)
            ->where('user_id', $guru->id)
            ->where('jam_pelajaran_id', $jamPelajaranId)
            ->exists();

        if ($sudahAda) {
            throw new InvalidArgumentException('Kehadiran untuk jam pelajaran ini sudah tercatat. Hubungi TU untuk koreksi.');
        }

        AbsensiGuruSlot::create([
            'tanggal' => $tanggal,
            'user_id' => $guru->id,
            'guru_id' => $jadwalSlot->mataPelajaran?->guru_id,
            'kelas_id' => $jadwalSlot->kelas_id,
            'mata_pelajaran_id' => $jadwalSlot->mata_pelajaran_id,
            'jam_pelajaran_id' => $jadwalSlot->jam_pelajaran_id,
            'jam_mulai' => $jadwalSlot->jamPelajaran?->jam_mulai,
            'jam_selesai' => $jadwalSlot->jamPelajaran?->jam_selesai,
            'status' => $status,
            'sumber' => AbsensiGuruSlot::SUMBER_MANDIRI,
            'alasan' => $alasan,
            'created_by' => $guru->id,
        ]);

        $label = $status === AbsensiGuruSlot::STATUS_SAKIT ? 'Sakit' : 'Izin';

        return 'Absen '.$label.' untuk jam ke-'.($jadwalSlot->jamPelajaran?->urutan ?? $jamPelajaranId).' berhasil dicatat.';
    }
}
