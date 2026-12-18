<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AbsensiKoreksiLog;
use App\Services\Absensi\JadwalResolver;
use App\Services\StudentDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalAbsensiController extends Controller
{
    public function __construct(
        private readonly StudentDataService $studentData,
        private readonly JadwalResolver $jadwalResolver,
    ) {}

    /**
     * Show the student's own attendance for today and the current month.
     */
    public function index(Request $request): View
    {
        $siswa = $this->studentData->resolveForUser($request->user());
        $siswa->load('kelas');

        $hariIni = Carbon::now();

        $jadwal = $this->jadwalResolver->resolve(
            $hariIni,
            $siswa->kelas_id,
            $siswa->kelas?->tingkat_id
        );

        $absensiHariIni = Absensi::query()
            ->whereDate('tanggal', $hariIni)
            ->where('student_id', $siswa->id)
            ->get(['mode', 'status', 'waktu', 'keterangan']);

        $harian = Absensi::query()
            ->where('student_id', $siswa->id)
            ->whereDate('tanggal', '>=', $hariIni->copy()->subDays(6))
            ->orderByDesc('tanggal')
            ->get(['tanggal', 'mode', 'status', 'waktu']);

        $bulanan = Absensi::query()
            ->where('student_id', $siswa->id)
            ->whereYear('tanggal', $hariIni->year)
            ->whereMonth('tanggal', $hariIni->month)
            ->get(['status']);

        $ringkasan = [
            Absensi::STATUS_HADIR => $bulanan->where('status', Absensi::STATUS_HADIR)->count(),
            Absensi::STATUS_TERLAMBAT => $bulanan->where('status', Absensi::STATUS_TERLAMBAT)->count(),
            Absensi::STATUS_SAKIT => $bulanan->where('status', Absensi::STATUS_SAKIT)->count(),
            Absensi::STATUS_IZIN => $bulanan->where('status', Absensi::STATUS_IZIN)->count(),
            Absensi::STATUS_ALPA => $bulanan->where('status', Absensi::STATUS_ALPA)->count(),
        ];

        return view('siswa.absensi.index', [
            'siswa' => $siswa,
            'jadwal' => $jadwal,
            'absensiHariIni' => $absensiHariIni,
            'harian' => $harian,
            'ringkasan' => $ringkasan,
            'bulan' => $hariIni->translatedFormat('F Y'),
        ]);
    }

    /**
     * Show the student's own correction history.
     */
    public function riwayat(Request $request): View
    {
        $siswa = $this->studentData->resolveForUser($request->user());

        $logs = AbsensiKoreksiLog::query()
            ->with('absensi:id,tanggal,mode,status,waktu')
            ->whereHas('absensi', fn ($query) => $query->where('student_id', $siswa->id))
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('siswa.absensi.riwayat', [
            'logs' => $logs,
            'siswa' => $siswa,
        ]);
    }
}
