<?php

namespace App\Services\Absensi;

use App\Models\AbsensiGuruSlot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class AbsensiManualGuruSlotService
{
    public function __construct(
        private readonly JadwalPelajaranSlotResolver $slotResolver,
    ) {}

    /**
     * Record manual teacher attendance per teaching slot with an audit trail.
     *
     * @param  array<string, mixed>  $validated
     * @return array{tersimpan: int, ditolak: int, error: ?string}
     */
    public function catat(array $validated, User $actor): array
    {
        $tanggal = (string) $validated['tanggal'];
        $waktu = Carbon::parse($validated['waktu']);
        $waktuJadwal = Carbon::parse($tanggal.' '.$waktu->format('H:i:s'));
        $status = (string) $validated['status'];
        $alasan = (string) $validated['alasan'];
        $jamIds = array_values(array_unique(array_map('intval', (array) $validated['jam_pelajaran_ids'])));
        $userIds = array_values(array_unique(array_map('intval', $validated['user_ids'] ?? [$validated['user_id']])));

        $rencana = [];

        foreach ($userIds as $userId) {
            $target = User::findOrFail($userId);

            if (! $target->hasRole([User::ROLE_ADMIN, User::ROLE_GURU])) {
                return ['tersimpan' => 0, 'ditolak' => 0, 'error' => 'Target yang dipilih bukan akun guru.'];
            }

            $jadwalGuru = $this->slotResolver->slotsUntukGuru($target, $waktuJadwal);

            foreach ($jamIds as $jamId) {
                $jadwal = $jadwalGuru->first(fn ($item): bool => $item->jam_pelajaran_id === $jamId);

                if (! $jadwal) {
                    return [
                        'tersimpan' => 0,
                        'ditolak' => 0,
                        'error' => 'Jadwal mengajar '.$target->name.' pada jam ke-'.$jamId.' tidak ditemukan untuk tanggal ini.',
                    ];
                }

                $rencana[] = ['user' => $target, 'jadwal' => $jadwal];
            }
        }

        $tersimpan = 0;
        $ditolak = 0;

        DB::transaction(function () use ($rencana, $tanggal, $waktu, $status, $alasan, $actor, &$tersimpan, &$ditolak): void {
            foreach ($rencana as $item) {
                /** @var User $user */
                $user = $item['user'];
                $jadwal = $item['jadwal'];

                $sudahAda = AbsensiGuruSlot::query()
                    ->untukTanggal($tanggal)
                    ->where('user_id', $user->id)
                    ->where('jam_pelajaran_id', $jadwal->jam_pelajaran_id)
                    ->exists();

                if ($sudahAda) {
                    $ditolak++;

                    continue;
                }

                $lengkap = $status === AbsensiGuruSlot::STATUS_HADIR;

                $slot = AbsensiGuruSlot::create([
                    'tanggal' => $tanggal,
                    'user_id' => $user->id,
                    'guru_id' => $jadwal->mataPelajaran?->guru_id,
                    'kelas_id' => $jadwal->kelas_id,
                    'mata_pelajaran_id' => $jadwal->mata_pelajaran_id,
                    'jam_pelajaran_id' => $jadwal->jam_pelajaran_id,
                    'jam_mulai' => $jadwal->jamPelajaran?->jam_mulai,
                    'jam_selesai' => $jadwal->jamPelajaran?->jam_selesai,
                    'status' => $status,
                    'sumber' => AbsensiGuruSlot::SUMBER_MANUAL,
                    'waktu_masuk' => $lengkap ? $this->waktuSlot($tanggal, $jadwal->jamPelajaran?->jam_mulai, $waktu) : null,
                    'waktu_selesai' => $lengkap ? $this->waktuSlot($tanggal, $jadwal->jamPelajaran?->jam_selesai, $waktu) : null,
                    'alasan' => $alasan,
                    'created_by' => $actor->id,
                ]);

                $slot->koreksiLogs()->create([
                    'field_diubah' => 'created',
                    'nilai_lama' => null,
                    'nilai_baru' => $status,
                    'alasan' => $alasan,
                    'aktor_id' => $actor->id,
                ]);

                $tersimpan++;
            }
        });

        return ['tersimpan' => $tersimpan, 'ditolak' => $ditolak, 'error' => null];
    }

    private function waktuSlot(string $tanggal, ?string $jam, Carbon $fallback): string
    {
        if (filled($jam)) {
            $bagian = explode(':', $jam);

            return $tanggal.' '.(count($bagian) === 2 ? $jam.':00' : substr($jam, 0, 8));
        }

        return $tanggal.' '.$fallback->format('H:i:s');
    }
}
