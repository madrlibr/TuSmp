<?php

namespace App\Services\Absensi;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class JadwalPelajaranSlotResolver
{
    /**
     * Resolve the teaching slot a teacher is scanning for, based on their
     * schedule and the classroom QR. Rejects with Indonesian messages when
     * the teacher, class, or slot does not match.
     *
     * @param  list<int>  $jamSelesaiIds  jam_pelajaran_id yang sudah selesai atau berstatus sakit/izin
     *
     * @throws InvalidArgumentException when the scan must be rejected
     */
    public function resolve(
        User $guru,
        Kelas $kelas,
        Carbon $waktu,
        ?int $jamBerjalanId = null,
        ?int $kelasBerjalanId = null,
        array $jamSelesaiIds = [],
    ): JadwalPelajaran {
        $guruRecord = Guru::query()->where('user_id', $guru->id)->first();

        if (! $guruRecord) {
            throw new InvalidArgumentException('Akun Anda belum terhubung dengan data guru.');
        }

        $hari = JamPelajaran::HARI_ORDER[$waktu->dayOfWeekIso - 1] ?? 'senin';

        $slots = $this->slotsHariIni($hari);
        $milikGuru = $this->filterGuru($slots, $guruRecord->id);

        if ($jamBerjalanId !== null) {
            $berjalan = $milikGuru->first(
                fn (JadwalPelajaran $slot): bool => $slot->jam_pelajaran_id === $jamBerjalanId
            );

            if (! $berjalan) {
                throw new InvalidArgumentException('Scan ditolak. Jadwal di kelas ini bukan milik Anda.');
            }

            if ($kelasBerjalanId !== $kelas->id) {
                $kelasBerjalan = $berjalan->kelas?->nama_kelas
                    ?? Kelas::query()->where('id', $kelasBerjalanId)->value('nama_kelas')
                    ?? '-';

                throw new InvalidArgumentException('Scan ditolak. Jadwal Anda saat ini di kelas '.$kelasBerjalan.'.');
            }

            return $berjalan;
        }

        $tersisa = $milikGuru->filter(
            fn (JadwalPelajaran $slot): bool => ! in_array($slot->jam_pelajaran_id, $jamSelesaiIds, true)
        )->values();

        if ($tersisa->isEmpty()) {
            $pesan = $milikGuru->isEmpty()
                ? 'Scan ditolak. Tidak ada jadwal mengajar pada jam ini.'
                : 'Jadwal mengajar hari ini sudah selesai.';

            throw new InvalidArgumentException($pesan);
        }

        $sorted = $tersisa->sortBy([
            fn (JadwalPelajaran $a, JadwalPelajaran $b): int => $this->jarakMenit($waktu, $a->jamPelajaran)
                <=> $this->jarakMenit($waktu, $b->jamPelajaran),
            fn (JadwalPelajaran $a, JadwalPelajaran $b): int => ($a->jamPelajaran?->urutan ?? 0)
                <=> ($b->jamPelajaran?->urutan ?? 0),
            fn (JadwalPelajaran $a, JadwalPelajaran $b): int => $a->id <=> $b->id,
        ])->values();

        /** @var JadwalPelajaran $terdekat */
        $terdekat = $sorted->first();
        $jamId = $terdekat->jam_pelajaran_id;

        $bentrok = $tersisa->filter(fn (JadwalPelajaran $slot): bool => $slot->jam_pelajaran_id === $jamId)->count() > 1;

        if ($bentrok) {
            throw new InvalidArgumentException('Jadwal mengajar Anda bentrok pada jam ini. Hubungi TU.');
        }

        $diKelasQr = $slots->first(
            fn (JadwalPelajaran $slot): bool => $slot->kelas_id === $kelas->id
                && $slot->jam_pelajaran_id === $jamId
        );

        if ($diKelasQr && $diKelasQr->mataPelajaran?->guru_id !== $guruRecord->id) {
            throw new InvalidArgumentException('Scan ditolak. Jadwal di kelas ini bukan milik Anda.');
        }

        if (! $diKelasQr) {
            throw new InvalidArgumentException('Scan ditolak. Jadwal Anda saat ini di kelas '.($terdekat->kelas?->nama_kelas ?? '-').'.');
        }

        return $diKelasQr;
    }

    /**
     * Get active teaching slots assigned to this teacher on the given date.
     *
     * @return Collection<int, JadwalPelajaran>
     */
    public function slotsUntukGuru(User $guru, Carbon $waktu): Collection
    {
        $guruId = Guru::query()->where('user_id', $guru->id)->value('id');

        if ($guruId === null) {
            return collect();
        }

        $hari = JamPelajaran::HARI_ORDER[$waktu->dayOfWeekIso - 1] ?? 'senin';

        return $this->filterGuru($this->slotsHariIni($hari), (int) $guruId);
    }

    /**
     * @param  Collection<int, JadwalPelajaran>  $slots
     * @return Collection<int, JadwalPelajaran>
     */
    private function filterGuru(Collection $slots, int $guruId): Collection
    {
        return $slots->filter(
            fn (JadwalPelajaran $slot): bool => $slot->mataPelajaran?->guru_id === $guruId
        )->values();
    }

    /**
     * Load all active teaching slots for a given day.
     *
     * @return Collection<int, JadwalPelajaran>
     */
    private function slotsHariIni(string $hari): Collection
    {
        return JadwalPelajaran::query()
            ->with(['kelas:id,nama_kelas', 'jamPelajaran', 'mataPelajaran'])
            ->where('hari', $hari)
            ->whereHas('jamPelajaran', function ($query) use ($hari): void {
                $query->where('status', JamPelajaran::STATUS_AKTIF)
                    ->where('tipe', JamPelajaran::TIPE_PELAJARAN)
                    ->whereJsonContains('hari', $hari);
            })
            ->whereHas('mataPelajaran', function ($query): void {
                $query->where('status', MataPelajaran::STATUS_AKTIF);
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Distance in minutes from the scan time to the teaching slot interval.
     */
    private function jarakMenit(Carbon $waktu, ?JamPelajaran $jam): int
    {
        if (! $jam) {
            return PHP_INT_MAX;
        }

        $sekarang = ($waktu->hour * 60) + $waktu->minute;
        $mulai = $this->menit($jam->jam_mulai);
        $selesai = $this->menit($jam->jam_selesai);

        if ($mulai === null || $selesai === null) {
            return PHP_INT_MAX;
        }

        if ($sekarang >= $mulai && $sekarang <= $selesai) {
            return 0;
        }

        return $sekarang < $mulai ? $mulai - $sekarang : $sekarang - $selesai;
    }

    private function menit(?string $jam): ?int
    {
        if (! filled($jam)) {
            return null;
        }

        $bagian = explode(':', substr($jam, 0, 5));

        if (count($bagian) !== 2 || ! ctype_digit($bagian[0]) || ! ctype_digit($bagian[1])) {
            return null;
        }

        return ((int) $bagian[0] * 60) + (int) $bagian[1];
    }
}
