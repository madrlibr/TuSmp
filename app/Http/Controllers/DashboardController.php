<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\User;
use App\Services\Akademik\AcademicYearService;
use App\Services\StudentDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const ICON_USERS = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg>';

    private const ICON_BOOK = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20"/></svg>';

    private const ICON_FILE = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>';

    private const ICON_CHECK = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>';

    public function __construct(
        private readonly StudentDataService $studentData,
        private readonly AcademicYearService $academicYear,
    ) {}

    /**
     * Admin dashboard with real user and attendance counts.
     */
    public function admin(): View
    {
        $hariIni = Carbon::today();
        $absensiHariIni = Absensi::query()->whereDate('tanggal', $hariIni)->count();

        return view('dashboard', [
            'roleTitle' => 'Dashboard Admin',
            'roleDescription' => 'Kelola pengguna, konfigurasi sistem, dan seluruh data sekolah.',
            'cards' => [
                $this->kartu('Total Pengguna', User::count(), '100%', 'semua role aktif', self::ICON_USERS),
                $this->kartu('Data Guru', User::where('role', User::ROLE_GURU)->count(), 'Aktif', 'pendidik terdaftar', self::ICON_BOOK),
                $this->kartu('Data Siswa', $this->academicYear->activeStudentCount(), 'Aktif', 'peserta didik', self::ICON_CHECK),
                $this->kartu('Absensi Hari Ini', $absensiHariIni, 'Hari ini', 'catatan kehadiran', self::ICON_FILE),
                $this->kartu(
                    'Kehadiran',
                    $this->persentase(Absensi::query()->whereYear('tanggal', $hariIni->year)->whereMonth('tanggal', $hariIni->month)->get(['status'])).'%',
                    'Bulan ini',
                    'rekap kehadiran sekolah',
                    self::ICON_CHECK
                ),
            ],
        ]);
    }

    /**
     * Teacher dashboard with today's real attendance numbers.
     */
    public function guru(): View
    {
        $hariIni = Carbon::today();

        $harian = Absensi::query()->whereDate('tanggal', $hariIni)->get(['status']);
        $bulanan = Absensi::query()
            ->whereYear('tanggal', $hariIni->year)
            ->whereMonth('tanggal', $hariIni->month)
            ->get(['status']);

        return view('dashboard', [
            'roleTitle' => 'Dashboard Guru',
            'roleDescription' => 'Kelola materi pembelajaran, absensi, dan penilaian siswa.',
            'cards' => [
                $this->kartu('Total Siswa', $this->academicYear->activeStudentCount(), 'Aktif', 'siswa terdaftar', self::ICON_USERS),
                $this->kartu('Hadir Hari Ini', $harian->where('status', Absensi::STATUS_HADIR)->count(), 'Hari ini', 'siswa hadir', self::ICON_CHECK),
                $this->kartu('Terlambat Hari Ini', $harian->where('status', Absensi::STATUS_TERLAMBAT)->count(), 'Hari ini', 'siswa terlambat', self::ICON_BOOK),
                $this->kartu('Alpa Hari Ini', $harian->where('status', Absensi::STATUS_ALPA)->count(), 'Hari ini', 'siswa alpa', self::ICON_FILE),
                $this->kartu('Kehadiran', $this->persentase($bulanan).'%', 'Bulan ini', 'rekap kehadiran sekolah', self::ICON_CHECK),
            ],
        ]);
    }

    /**
     * Student dashboard using only the logged-in student's own data.
     */
    public function siswa(Request $request): View
    {
        $siswa = $this->studentData->resolveForUser($request->user());
        $bulanan = Absensi::query()
            ->where('student_id', $siswa->id)
            ->whereYear('tanggal', Carbon::now()->year)
            ->whereMonth('tanggal', Carbon::now()->month)
            ->get(['status']);

        return view('dashboard', [
            'roleTitle' => 'Dashboard Siswa',
            'roleDescription' => 'Lihat jadwal pelajaran, materi, tugas, dan informasi akademik.',
            'cards' => [
                $this->kartu('Kehadiran', $this->persentase($bulanan).'%', 'Bulan ini', 'rekap kehadiran Anda', self::ICON_CHECK),
                $this->kartu('Hadir', $bulanan->where('status', Absensi::STATUS_HADIR)->count(), 'Bulan ini', 'status hadir', self::ICON_BOOK),
                $this->kartu('Terlambat', $bulanan->where('status', Absensi::STATUS_TERLAMBAT)->count(), 'Bulan ini', 'status terlambat', self::ICON_FILE),
                $this->kartu('Alpa', $bulanan->where('status', Absensi::STATUS_ALPA)->count(), 'Bulan ini', 'status alpa', self::ICON_USERS),
            ],
        ]);
    }

    /**
     * @param  mixed  $value
     * @return array<string, mixed>
     */
    private function kartu(string $label, $value, string $delta, string $note, string $icon): array
    {
        return [
            'label' => $label,
            'value' => is_int($value)
                ? number_format($value)
                : (is_float($value) ? number_format($value, 1) : (string) $value),
            'delta' => $delta,
            'trend' => 'up',
            'note' => $note,
            'icon' => $icon,
        ];
    }

    /**
     * @param  Collection<int, Absensi>  $rows
     */
    private function persentase($rows): float
    {
        $total = $rows->count();

        if ($total === 0) {
            return 0;
        }

        $hadir = $rows->where('status', Absensi::STATUS_HADIR)->count()
            + $rows->where('status', Absensi::STATUS_TERLAMBAT)->count();

        return round($hadir / $total * 100, 1);
    }
}
