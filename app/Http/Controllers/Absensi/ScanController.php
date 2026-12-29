<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\ScanRequest;
use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\AbsensiKoordinatManualLog;
use App\Models\Alumni;
use App\Models\PengaturanAbsensi;
use App\Models\Student;
use App\Models\User;
use App\Services\Absensi\AbsensiGuruSlotService;
use App\Services\Absensi\AbsensiToleransiService;
use App\Services\Absensi\GeoLocationService;
use App\Services\Absensi\JadwalEfektif;
use App\Services\Absensi\JadwalResolver;
use App\Services\Absensi\QrCodeParser;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class ScanController extends Controller
{
    private string $pesanPenolakanTerakhir = '';

    private ?AbsensiKoordinatManualLog $logKoordinat = null;

    public function __construct(
        private readonly QrCodeParser $qr,
        private readonly JadwalResolver $jadwalResolver,
        private readonly AbsensiToleransiService $toleransi,
        private readonly GeoLocationService $geo,
        private readonly AbsensiGuruSlotService $slotService,
    ) {}

    /**
     * Show the scan form for teachers and piket admins.
     */
    public function index(): View
    {
        $waktu = Carbon::now('Asia/Jakarta');
        $jadwal = $this->jadwalResolver->resolve($waktu, null, null);

        $terakhir = Absensi::query()
            ->with(['student.kelas', 'student.user'])
            ->whereDate('tanggal', $waktu->toDateString())
            ->whereNotNull('student_id')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $toleransiSelesai = $jadwal->jam_masuk !== null && $jadwal->toleransi_terlambat !== null
            ? Carbon::createFromFormat('H:i', $jadwal->jam_masuk, 'Asia/Jakarta')
                ->addMinutes($jadwal->toleransi_terlambat)
                ->toIso8601String()
            : null;

        $pulangMulai = $jadwal->jam_mulai_pulang !== null
            ? Carbon::createFromFormat('H:i', $jadwal->jam_mulai_pulang, 'Asia/Jakarta')
            : null;

        $pulangSelesai = $pulangMulai?->copy()->addMinutes($jadwal->durasi_pulang ?? 0)->toIso8601String();

        return view('absensi.guru.scan', [
            'pengaturan' => PengaturanAbsensi::current(),
            'terakhir' => $terakhir,
            'jadwal' => $jadwal,
            'toleransiSelesai' => $toleransiSelesai,
            'pulangMulai' => $pulangMulai?->toIso8601String(),
            'pulangSelesai' => $pulangSelesai,
        ]);
    }

    /**
     * Record an attendance scan via POST + CSRF.
     */
    public function scan(ScanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();
        $waktu = Carbon::now();
        $tanggal = $waktu->toDateString();
        $override = (bool) ($validated['piket_override'] ?? false);
        $bolehOverride = $override && $actor->canAksesModul('absensi_scan', 'update');
        $manual = (bool) ($validated['koordinat_manual'] ?? false);

        $this->logKoordinat = null;

        if ($manual) {
            if (! $actor->can('absensi.manual_koordinat')) {
                $this->catatKoordinatManual(
                    $request,
                    'ditolak',
                    'Tidak memiliki permission absensi.manual_koordinat.'
                );

                abort(403, 'Akses ditolak. Anda tidak memiliki izin input koordinat manual.');
            }

            $this->catatKoordinatManual($request, 'diterima');
        }

        if ($validated['jenis'] === 'guru') {
            try {
                $hasil = $this->slotService->scan(
                    $actor,
                    (string) $validated['kode_qr'],
                    $waktu,
                    $validated['latitude'] !== null ? (float) $validated['latitude'] : null,
                    $validated['longitude'] !== null ? (float) $validated['longitude'] : null,
                    $manual,
                    $validated['alasan'] ?? null,
                );
            } catch (InvalidArgumentException $exception) {
                return $this->tolak($exception->getMessage());
            }

            return back()
                ->with('toast_success', $hasil['pesan'])
                ->with('scan_berhasil', [
                    'nama' => $actor->name,
                    'nisn' => 'Guru',
                    'status' => AbsensiGuruSlot::STATUS_HADIR,
                    'mode' => $hasil['fase'],
                    'foto' => null,
                ]);
        }

        try {
            $nisn = $this->qr->parse((string) $validated['kode_qr']);
        } catch (InvalidArgumentException $exception) {
            return $this->tolak($exception->getMessage());
        }

        $siswa = Student::with('kelas')->where('nisn', $nisn)->first();

        if (! $siswa) {
            if (Alumni::query()->where('nisn', $nisn)->exists()) {
                return $this->tolak('Siswa sudah lulus (alumni) dan tidak dapat melakukan absensi lagi.');
            }

            if (Student::query()->withoutGlobalScopes()->where('nisn', $nisn)->exists()) {
                return $this->tolak('Siswa tidak terdaftar pada tahun ajaran aktif.');
            }

            return $this->tolak('NISN tidak ditemukan dalam data siswa.');
        }

        $guru = null;
        $mode = $validated['mode'];
        $kelasId = $siswa->kelas_id;
        $tingkatId = $siswa->kelas?->tingkat_id;

        $jadwal = $this->jadwalResolver->resolve($waktu, $kelasId, $tingkatId);

        if ($jadwal->is_libur) {
            return $this->tolak($this->pesanLibur($jadwal->sumber));
        }

        $pengaturan = PengaturanAbsensi::current();

        if (! $pengaturan) {
            return $this->tolak('Pengaturan lokasi sekolah belum tersedia.');
        }

        if ($validated['latitude'] === null || $validated['longitude'] === null) {
            return $this->tolak('Koordinat lokasi tidak tersedia. Aktifkan GPS pada perangkat.');
        }

        if (! $this->geo->dalamRadius(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $pengaturan->sekolah_latitude,
            $pengaturan->sekolah_longitude,
            $pengaturan->radius_izin_scan,
        )) {
            return $this->tolak('Scan ditolak. Lokasi Anda di luar radius sekolah.');
        }

        if ($mode === Absensi::MODE_PULANG && $siswa !== null
            && ! Absensi::entry($tanggal, Absensi::MODE_MASUK, $siswa->id, null)->exists()) {
            return $this->tolak('Absensi pulang ditolak. Siswa belum melakukan absen masuk hari ini.');
        }

        $status = $this->tentukanStatus($waktu, $jadwal, $mode, $bolehOverride, $siswa !== null);

        if ($status === null) {
            return $this->tolak($this->pesanPenolakanTerakhir);
        }

        $absensi = Absensi::entry($tanggal, $mode, $siswa?->id, $guru?->id)->first();

        if ($absensi) {
            return $this->tolak('Absensi '.$mode.' sudah tercatat untuk hari ini.');
        }

        $absensi = new Absensi;

        $absensi->fill([
            'tanggal' => $tanggal,
            'student_id' => $siswa?->id,
            'user_id' => $guru?->id,
            'mode' => $mode,
            'waktu' => $waktu,
            'status' => $status,
            'sumber' => $bolehOverride ? Absensi::SUMBER_KOREKSI : Absensi::SUMBER_SCAN,
            'piket_override' => $bolehOverride,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'koordinat_manual' => $manual,
            'created_by' => $actor->id,
        ])->save();

        if ($this->logKoordinat) {
            $this->logKoordinat->update(['absensi_id' => $absensi->id]);
        }

        if ($bolehOverride) {
            $absensi->koreksiLogs()->create([
                'field_diubah' => 'created',
                'nilai_lama' => null,
                'nilai_baru' => $status,
                'alasan' => 'Piket override admin setelah batas waktu scan.',
                'aktor_id' => $actor->id,
            ]);
        }

        return back()
            ->with('toast_success', 'Absensi '.$mode.' tercatat: '.$status.' pukul '.$waktu->format('H:i').'.')
            ->with('scan_berhasil', [
                'nama' => $siswa?->nama ?? $guru?->name ?? '-',
                'nisn' => $siswa?->nisn ?? 'Guru',
                'status' => $status,
                'mode' => $mode,
                'foto' => $siswa?->avatarThumbUrl(),
            ]);
    }

    /**
     * Log every manual coordinate submission, including rejected ones.
     */
    private function catatKoordinatManual(
        ScanRequest $request,
        string $hasil,
        ?string $alasanPenolakan = null,
    ): void {
        $this->logKoordinat = AbsensiKoordinatManualLog::create([
            'user_id' => $request->user()->id,
            'latitude' => (float) $request->input('latitude'),
            'longitude' => (float) $request->input('longitude'),
            'alasan' => (string) $request->input('alasan', ''),
            'hasil' => $hasil,
            'alasan_penolakan' => $alasanPenolakan,
            'ip_address' => $request->ip(),
        ]);
    }

    /**
     * Reject with a toast while finalizing an existing coordinate audit log.
     */
    private function tolak(string $pesan): RedirectResponse
    {
        if ($this->logKoordinat) {
            $this->logKoordinat->update([
                'hasil' => 'ditolak',
                'alasan_penolakan' => $pesan,
            ]);
        }

        return back()->with('toast_error', $pesan);
    }

    /**
     * Determine the final status. Returns null when the scan must be rejected;
     * the rejection message is kept in $pesanPenolakanTerakhir.
     */
    private function tentukanStatus(
        Carbon $waktu,
        JadwalEfektif $jadwal,
        string $mode,
        bool $bolehOverride,
        bool $untukSiswa,
    ): ?string {
        if (! $untukSiswa) {
            return Absensi::STATUS_HADIR;
        }

        if ($mode === Absensi::MODE_MASUK) {
            $status = $this->toleransi->evaluasi(
                $jadwal->jam_masuk,
                $jadwal->toleransi_terlambat,
                $waktu
            );

            if ($status === AbsensiToleransiService::STATUS_DITOLAK) {
                if (! $bolehOverride) {
                    $this->pesanPenolakanTerakhir = $this->toleransi->pesanDitolak();

                    return null;
                }

                return Absensi::STATUS_TERLAMBAT;
            }

            return $status;
        }

        $mulai = Carbon::parse($jadwal->jam_mulai_pulang);
        $akhir = $mulai->copy()->addMinutes($jadwal->durasi_pulang);

        if ($waktu->lessThan($mulai) || $waktu->greaterThan($akhir)) {
            if (! $bolehOverride) {
                $this->pesanPenolakanTerakhir = 'Scan pulang ditolak. Jendela waktu pulang adalah '
                    .$mulai->format('H:i').' sampai '.$akhir->format('H:i').'.';

                return null;
            }
        }

        return Absensi::STATUS_HADIR;
    }

    private function pesanLibur(string $sumber): string
    {
        return match ($sumber) {
            'libur_penuh' => 'Hari ini sekolah libur. Tidak ada absensi.',
            'tidak_ada_jadwal' => 'Tidak ada jadwal absensi untuk hari ini.',
            default => 'Jadwal hari ini ditandai libur. Tidak ada absensi.',
        };
    }
}
