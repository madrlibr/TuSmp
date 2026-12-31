<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\ManualAbsensiRequest;
use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\AbsensiTendik;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\Ruangan;
use App\Models\Student;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\Absensi\AbsensiManualGuruSlotService;
use App\Services\Absensi\AbsensiTendikService;
use App\Support\StudentNameQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use InvalidArgumentException;

class ManualAbsensiController extends Controller
{
    public function __construct(
        private readonly AbsensiManualGuruSlotService $slotService,
        private readonly AbsensiTendikService $tendikService,
    ) {}

    /**
     * Show the manual attendance form with live monitoring.
     */
    public function index(): View
    {
        $tanggal = Carbon::now('Asia/Jakarta')->toDateString();

        $siswas = StudentNameQuery::orderByNama(
            Student::query()
                ->select(['id', 'user_id', 'nisn', 'kelas_id'])
                ->with(['user:id,name', 'kelas:id,nama_kelas,tingkat_id'])
        )->get();

        $entri = $this->entriTanggal($tanggal);
        $hari = JamPelajaran::HARI_ORDER[Carbon::now('Asia/Jakarta')->dayOfWeekIso - 1] ?? 'senin';
        $jamPelajaranHariIni = JamPelajaran::query()
            ->with(['jadwalPelajaran' => function ($query) use ($hari): void {
                $query->where('hari', $hari)
                    ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,kode_pelajaran,nama_mata_pelajaran']);
            }])
            ->where('status', JamPelajaran::STATUS_AKTIF)
            ->where('tipe', JamPelajaran::TIPE_PELAJARAN)
            ->whereJsonContains('hari', $hari)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $slotHariIni = AbsensiGuruSlot::query()
            ->with(['user:id,name', 'jamPelajaran:id,urutan', 'kelas:id,nama_kelas'])
            ->untukTanggal($tanggal)
            ->orderBy('id')
            ->get();

        $statistik = [
            'hadir' => $entri->where('status', Absensi::STATUS_HADIR)->count(),
            'terlambat' => $entri->where('status', Absensi::STATUS_TERLAMBAT)->count(),
            'sakit' => $entri->where('status', Absensi::STATUS_SAKIT)->count(),
            'izin' => $entri->where('status', Absensi::STATUS_IZIN)->count(),
            'alpa' => $entri->where('status', Absensi::STATUS_ALPA)->count(),
        ];

        return view('absensi.admin.manual', [
            'siswas' => $siswas,
            'gurus' => User::query()
                ->select(['id', 'name'])
                ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_GURU])
                ->orderBy('name')
                ->get(),
            'tendiks' => User::query()
                ->select(['id', 'name'])
                ->where('role', User::ROLE_TENDIK)
                ->orderBy('name')
                ->get(),
            'ruangans' => Ruangan::query()
                ->aktif()
                ->select(['id', 'kode_ruangan', 'nama_ruangan'])
                ->orderBy('nama_ruangan')
                ->get(),
            'tingkats' => Tingkat::query()->orderBy('nama_tingkat')->get(['id', 'nama_tingkat']),
            'kelases' => Kelas::query()->orderBy('nama_kelas')->get(['id', 'nama_kelas', 'tingkat_id']),
            'tanggalHariIni' => $tanggal,
            'statistik' => $statistik,
            'entri' => $entri->take(200)->values(),
            'jamPelajaranHariIni' => $jamPelajaranHariIni,
            'slotHariIni' => $slotHariIni,
        ]);
    }

    /**
     * Return the latest attendance rows for a date for the live table.
     */
    public function data(Request $request): JsonResponse
    {
        $tanggal = (string) $request->query('tanggal', Carbon::now('Asia/Jakarta')->toDateString());

        return response()->json(
            $this->entriTanggal($tanggal)
                ->take(200)
                ->map(fn (array $baris): array => Arr::except($baris, ['urutan']))
                ->values()
                ->all()
        );
    }

    /**
     * Store one attendance record per selected student, each with an audit trail.
     */
    public function store(ManualAbsensiRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        if ($validated['jenis'] === 'tendik') {
            $ids = $validated['user_ids'] ?? [$validated['user_id']];
            $ruangan = ! empty($validated['ruangan_id'])
                ? Ruangan::query()->aktif()->find((int) $validated['ruangan_id'])
                : null;
            $waktu = Carbon::parse($validated['waktu']);
            $tersimpan = 0;
            $ditolak = 0;

            foreach ($ids as $id) {
                $target = User::findOrFail($id);

                if (! $target->hasRole(User::ROLE_TENDIK)) {
                    return back()->with('toast_error', 'Target yang dipilih bukan akun tendik.');
                }

                try {
                    $this->tendikService->catat(
                        $target,
                        $validated['status'],
                        AbsensiTendik::SUMBER_MANUAL,
                        Carbon::parse($validated['tanggal']),
                        $validated['status'] === AbsensiTendik::STATUS_HADIR ? $waktu : null,
                        $validated['status'] === AbsensiTendik::STATUS_HADIR ? $ruangan : null,
                        $validated['alasan'],
                    );
                    $tersimpan++;
                } catch (InvalidArgumentException) {
                    $ditolak++;
                }
            }

            if ($tersimpan === 0) {
                return back()->with('toast_error', 'Absensi tendik pada tanggal tersebut sudah tercatat. Gunakan Koreksi Absensi.');
            }

            $pesan = $tersimpan.' absensi manual tendik berhasil dicatat: '.$validated['status'].'.';

            if ($ditolak > 0) {
                $pesan .= ' '.$ditolak.' entri dilewati karena sudah tercatat.';
            }

            return back()->with('toast_success', $pesan);
        }

        if ($validated['jenis'] === 'guru' && ($validated['cakupan'] ?? 'harian') === 'slot') {
            $hasil = $this->slotService->catat($validated, $actor);

            if ($hasil['error'] !== null) {
                return back()->with('toast_error', $hasil['error']);
            }

            if ($hasil['tersimpan'] === 0) {
                return back()->with('toast_error', 'Absensi slot pada tanggal tersebut sudah tercatat. Gunakan Koreksi Slot.');
            }

            $pesan = $hasil['tersimpan'].' absensi slot guru berhasil dicatat: '.$validated['status'].'.';

            if ($hasil['ditolak'] > 0) {
                $pesan .= ' '.$hasil['ditolak'].' entri dilewati karena sudah tercatat.';
            }

            return back()->with('toast_success', $pesan);
        }

        if ($validated['jenis'] === 'guru') {
            $ids = $validated['user_ids'] ?? [$validated['user_id']];
            $targets = [];

            foreach ($ids as $id) {
                $guru = User::findOrFail($id);

                if (! $guru->hasRole([User::ROLE_ADMIN, User::ROLE_GURU])) {
                    return back()->with('toast_error', 'Target yang dipilih bukan akun guru.');
                }

                $targets[] = ['student_id' => null, 'user_id' => $guru->id];
            }
        } else {
            $studentIds = $validated['student_ids'] ?? [$validated['student_id']];

            $targets = array_map(
                fn ($id): array => ['student_id' => (int) $id, 'user_id' => null],
                $studentIds
            );
        }

        $mode = $validated['mode'] ?? Absensi::MODE_MASUK;
        $tersimpan = 0;
        $ditolak = 0;

        foreach ($targets as $target) {
            $sudahAda = Absensi::entry(
                $validated['tanggal'],
                $mode,
                $target['student_id'],
                $target['user_id']
            )->exists();

            if ($sudahAda) {
                $ditolak++;

                continue;
            }

            $absensi = new Absensi;

            $absensi->fill([
                'tanggal' => $validated['tanggal'],
                'student_id' => $target['student_id'],
                'user_id' => $target['user_id'],
                'mode' => $mode,
                'waktu' => $validated['waktu'],
                'status' => $validated['status'],
                'sumber' => Absensi::SUMBER_MANUAL,
                'keterangan' => $validated['keterangan'] ?? null,
                'created_by' => $actor->id,
            ])->save();

            $absensi->koreksiLogs()->create([
                'field_diubah' => 'created',
                'nilai_lama' => null,
                'nilai_baru' => $validated['status'],
                'alasan' => $validated['alasan'],
                'aktor_id' => $actor->id,
            ]);

            $tersimpan++;
        }

        if ($tersimpan === 0) {
            return back()->with('toast_error', 'Absensi pada tanggal tersebut sudah tercatat. Gunakan Koreksi Absensi.');
        }

        $pesan = $tersimpan.' absensi manual berhasil dicatat: '.$validated['status'].'.';

        if ($ditolak > 0) {
            $pesan .= ' '.$ditolak.' entri dilewati karena sudah tercatat.';
        }

        return back()->with('toast_success', $pesan);
    }

    /**
     * Build a unified list of daily attendance and teacher slot rows.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function entriTanggal(string $tanggal): Collection
    {
        $absensiRows = Absensi::query()
            ->with(['student.kelas', 'guru'])
            ->whereDate('tanggal', $tanggal)
            ->get()
            ->map(fn (Absensi $item): array => $this->barisDataAbsensi($item));

        $slotRows = AbsensiGuruSlot::query()
            ->with([
                'user:id,name',
                'kelas:id,nama_kelas',
                'mataPelajaran:id,nama_mata_pelajaran',
                'jamPelajaran:id,urutan',
            ])
            ->untukTanggal($tanggal)
            ->get()
            ->map(fn (AbsensiGuruSlot $slot): array => $this->barisDataSlot($slot));

        return $absensiRows->concat($slotRows)->sortByDesc('urutan')->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function barisDataAbsensi(Absensi $item): array
    {
        return [
            'id' => $item->id,
            'jenis' => 'Harian',
            'nama' => $item->student?->nama ?? $item->guru?->name ?? '-',
            'nisn' => $item->student?->nisn ?? '-',
            'kelas' => $item->student?->kelas?->nama_kelas ?? '-',
            'mode' => ucfirst($item->mode),
            'status' => $item->status,
            'status_label' => ucfirst($item->status),
            'waktu' => $item->waktu?->format('H:i') ?? '-',
            'sumber' => $item->sumber,
            'urutan' => (($item->created_at?->timestamp ?? 0) * 1000) + $item->id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function barisDataSlot(AbsensiGuruSlot $slot): array
    {
        $lengkap = $slot->isLengkap();
        $waktu = $slot->waktu_masuk?->format('H:i');

        if ($waktu !== null && $slot->waktu_selesai !== null) {
            $waktu .= '–'.$slot->waktu_selesai->format('H:i');
        }

        return [
            'id' => $slot->id,
            'jenis' => 'Slot',
            'nama' => $slot->user?->name ?? '-',
            'nisn' => 'Guru',
            'kelas' => $slot->kelas?->nama_kelas ?? '-',
            'mode' => 'Jam ke-'.($slot->jamPelajaran?->urutan ?? '-'),
            'status' => $lengkap ? Absensi::STATUS_HADIR : $slot->status,
            'status_label' => $lengkap ? 'Hadir' : ($slot->status === AbsensiGuruSlot::STATUS_HADIR ? 'Belum selesai' : ucfirst($slot->status)),
            'waktu' => $waktu ?? '-',
            'sumber' => $slot->sumber,
            'urutan' => (($slot->waktu_masuk?->timestamp ?? $slot->created_at?->timestamp ?? 0) * 1000) + $slot->id,
        ];
    }
}
