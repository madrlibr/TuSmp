<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Support\StudentSpreadsheetHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class HasilSurveyController extends Controller
{
    /**
     * Display the survey summary table grouped by class.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $surveyId = trim((string) $request->query('survey_id', ''));
        [$periode, $periodeLabel, $startDate, $endDate] = $this->resolvePeriode($request);

        $kelasList = Kelas::query()
            ->with('tingkat:id,kode_tingkat,nama_tingkat')
            ->select(['id', 'tingkat_id', 'nama_kelas', 'jumlah_siswa'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where('nama_kelas', 'like', '%'.$search.'%');
            })
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $kelasRows = $this->buildKelasRows($kelasList->getCollection(), $startDate, $endDate, $surveyId);

        $surveys = Survey::query()
            ->select(['id', 'judul', 'status'])
            ->orderBy('judul')
            ->orderBy('id')
            ->get();

        return view('admin.hasil-survey.index', [
            'kelasList' => $kelasList,
            'kelasRows' => $kelasRows,
            'surveys' => $surveys,
            'search' => $search,
            'selectedSurveyId' => $surveyId,
            'periode' => $periode,
            'periodeLabel' => $periodeLabel,
        ]);
    }

    /**
     * Export the survey summary grouped by class as a PDF file.
     */
    public function exportPdf(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $surveyId = trim((string) $request->query('survey_id', ''));
        [$periode, $periodeLabel, $startDate, $endDate] = $this->resolvePeriode($request);

        $kelasCollection = Kelas::query()
            ->with('tingkat:id,kode_tingkat,nama_tingkat')
            ->select(['id', 'tingkat_id', 'nama_kelas', 'jumlah_siswa'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where('nama_kelas', 'like', '%'.$search.'%');
            })
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get();

        $kelasRows = $this->buildKelasRows($kelasCollection, $startDate, $endDate, $surveyId);

        $selectedSurvey = ($surveyId !== '' && ctype_digit($surveyId))
            ? Survey::query()->select(['id', 'judul'])->find((int) $surveyId)
            : null;

        $filename = 'hasil-survey-per-kelas-'.$periode.'.pdf';

        return Pdf::loadView('admin.hasil-survey.pdf-kelas', [
            'kelasRows' => $kelasRows,
            'periodeLabel' => $periodeLabel,
            'selectedSurvey' => $selectedSurvey,
            'profilSekolah' => SchoolProfile::current(),
            'dicetakPada' => now()->locale('id')->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape')->download($filename);
    }

    /**
     * Export the survey summary grouped by class as an XLSX file.
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $search = trim((string) $request->query('search', ''));
        $surveyId = trim((string) $request->query('survey_id', ''));
        [$periode, , $startDate, $endDate] = $this->resolvePeriode($request);

        $kelasCollection = Kelas::query()
            ->with('tingkat:id,kode_tingkat,nama_tingkat')
            ->select(['id', 'tingkat_id', 'nama_kelas', 'jumlah_siswa'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where('nama_kelas', 'like', '%'.$search.'%');
            })
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get();

        $kelasRows = $this->buildKelasRows($kelasCollection, $startDate, $endDate, $surveyId);

        $rows = [['No', 'Nama Kelas', 'Total Siswa', 'Siswa Mengerjakan', '% Pengerjaan (Keaktifan)', 'Akumulasi Total Nilai', '% Nilai Tercapai']];

        foreach ($kelasRows as $index => $row) {
            $rows[] = [
                (string) ($index + 1),
                (string) $row['kelas']->nama_kelas,
                (string) $row['total_siswa'],
                (string) $row['siswa_mengerjakan'],
                $row['persen_pengerjaan'].'%',
                (string) $row['total_nilai'],
                $row['persen_nilai'].'%',
            ];
        }

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows);
        $filename = 'hasil-survey-per-kelas-'.$periode.'.xlsx';

        return response()
            ->download($xlsxPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Display the student-level survey results for a specific class and period.
     */
    public function show(Request $request, Kelas $kelas): View
    {
        $surveyId = trim((string) $request->query('survey_id', ''));
        $search = trim((string) $request->query('search', ''));
        [$periode, $periodeLabel, $startDate, $endDate] = $this->resolvePeriode($request);

        $kelas->load('tingkat:id,kode_tingkat,nama_tingkat');

        $studentRows = $this->buildStudentRows($kelas, $startDate, $endDate, $surveyId, $search);

        $surveys = Survey::query()
            ->select(['id', 'judul', 'status'])
            ->orderBy('judul')
            ->orderBy('id')
            ->get();

        $selectedSurvey = ($surveyId !== '' && ctype_digit($surveyId))
            ? $surveys->firstWhere('id', (int) $surveyId)
            : null;

        return view('admin.hasil-survey.show', [
            'kelas' => $kelas,
            'studentRows' => $studentRows,
            'surveys' => $surveys,
            'selectedSurvey' => $selectedSurvey,
            'selectedSurveyId' => $surveyId,
            'search' => $search,
            'periode' => $periode,
            'periodeLabel' => $periodeLabel,
        ]);
    }

    /**
     * Export the student-level survey results for a specific class as a PDF file.
     */
    public function exportPdfKelas(Request $request, Kelas $kelas): Response
    {
        $surveyId = trim((string) $request->query('survey_id', ''));
        $search = trim((string) $request->query('search', ''));
        [$periode, $periodeLabel, $startDate, $endDate] = $this->resolvePeriode($request);

        $kelas->load('tingkat:id,kode_tingkat,nama_tingkat');

        $studentRows = $this->buildStudentRows($kelas, $startDate, $endDate, $surveyId, $search);

        $selectedSurvey = ($surveyId !== '' && ctype_digit($surveyId))
            ? Survey::query()->select(['id', 'judul'])->find((int) $surveyId)
            : null;

        $kelasSlug = Str::slug($kelas->nama_kelas);
        $filename = 'hasil-survey-kelas-'.$kelasSlug.'-'.$periode.'.pdf';

        return Pdf::loadView('admin.hasil-survey.pdf-siswa', [
            'kelas' => $kelas,
            'studentRows' => $studentRows,
            'periodeLabel' => $periodeLabel,
            'selectedSurvey' => $selectedSurvey,
            'profilSekolah' => SchoolProfile::current(),
            'dicetakPada' => now()->locale('id')->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'portrait')->download($filename);
    }

    /**
     * Export the student-level survey results for a specific class as an XLSX file.
     */
    public function exportExcelKelas(Request $request, Kelas $kelas): BinaryFileResponse
    {
        $surveyId = trim((string) $request->query('survey_id', ''));
        $search = trim((string) $request->query('search', ''));
        [$periode, , $startDate, $endDate] = $this->resolvePeriode($request);

        $studentRows = $this->buildStudentRows($kelas, $startDate, $endDate, $surveyId, $search);

        $rows = [['No', 'Nama Siswa', 'Status Pengerjaan', 'Jumlah Hari Mengisi', 'Total Nilai Diperoleh', 'Persentase Nilai (%)']];

        foreach ($studentRows as $index => $row) {
            $rows[] = [
                (string) ($index + 1),
                (string) $row['student']->nama,
                $row['sudah_mengerjakan'] ? 'Sudah Mengerjakan' : 'Belum Mengerjakan',
                $row['jumlah_hari'].' Hari',
                (string) $row['total_nilai'],
                $row['persen_nilai'].'%',
            ];
        }

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows);
        $kelasSlug = Str::slug($kelas->nama_kelas);
        $filename = 'hasil-survey-kelas-'.$kelasSlug.'-'.$periode.'.xlsx';

        return response()
            ->download($xlsxPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Aggregate survey statistics per class for a given period.
     *
     * @param  Collection<int, Kelas>  $kelasCollection
     * @return Collection<int, array<string, mixed>>
     */
    private function buildKelasRows(Collection $kelasCollection, string $startDate, string $endDate, string $surveyId): Collection
    {
        $kelasIds = $kelasCollection->pluck('id')->all();

        $studentCounts = Student::query()
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->whereIn('kelas_id', $kelasIds)
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $studentIdsByKelas = Student::query()
            ->select(['id', 'kelas_id'])
            ->whereIn('kelas_id', $kelasIds)
            ->get()
            ->groupBy('kelas_id');

        $allStudentIds = $studentIdsByKelas->flatten()->pluck('id')->all();

        $responseStats = collect();
        if (! empty($allStudentIds)) {
            $responseStats = SurveyResponse::query()
                ->selectRaw('student_id, COUNT(*) as jumlah_jawaban, SUM(nilai) as total_nilai')
                ->whereIn('student_id', $allStudentIds)
                ->whereDate('tanggal', '>=', $startDate)
                ->whereDate('tanggal', '<=', $endDate)
                ->when($surveyId !== '' && ctype_digit($surveyId), function ($query) use ($surveyId) {
                    $query->where('survey_id', (int) $surveyId);
                })
                ->groupBy('student_id')
                ->get()
                ->keyBy('student_id');
        }

        return $kelasCollection->map(function (Kelas $kelas) use ($studentCounts, $studentIdsByKelas, $responseStats) {
            $totalSiswa = (int) ($studentCounts->get($kelas->id) ?? 0);
            $siswaIds = $studentIdsByKelas->get($kelas->id, collect())->pluck('id');

            $siswaMengerjakan = 0;
            $totalNilai = 0;
            $jumlahJawaban = 0;

            foreach ($siswaIds as $studentId) {
                $stat = $responseStats->get($studentId);
                if (! $stat) {
                    continue;
                }
                $siswaMengerjakan++;
                $totalNilai += (int) $stat->total_nilai;
                $jumlahJawaban += (int) $stat->jumlah_jawaban;
            }

            $persenPengerjaan = $totalSiswa > 0 ? round(($siswaMengerjakan / $totalSiswa) * 100) : 0;
            $persenNilai = $jumlahJawaban > 0 ? round(($totalNilai / ($jumlahJawaban * 4)) * 100) : 0;

            return [
                'kelas' => $kelas,
                'total_siswa' => $totalSiswa,
                'siswa_mengerjakan' => $siswaMengerjakan,
                'persen_pengerjaan' => (int) $persenPengerjaan,
                'total_nilai' => $totalNilai,
                'persen_nilai' => (int) $persenNilai,
            ];
        });
    }

    /**
     * Aggregate survey statistics per student inside a class for a given period.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function buildStudentRows(Kelas $kelas, string $startDate, string $endDate, string $surveyId, string $search): Collection
    {
        $students = Student::query()
            ->with('user:id,name')
            ->select(['id', 'user_id', 'kelas_id', 'nisn'])
            ->where('kelas_id', $kelas->id)
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', '%'.$search.'%');
                });
            })
            ->get()
            ->sortBy(fn (Student $student) => mb_strtolower((string) $student->nama))
            ->values();

        $studentIds = $students->pluck('id')->all();

        $responseStats = collect();
        if (! empty($studentIds)) {
            $responseStats = SurveyResponse::query()
                ->selectRaw('student_id, COUNT(DISTINCT tanggal) as jumlah_hari, COUNT(*) as jumlah_jawaban, SUM(nilai) as total_nilai')
                ->whereIn('student_id', $studentIds)
                ->whereDate('tanggal', '>=', $startDate)
                ->whereDate('tanggal', '<=', $endDate)
                ->when($surveyId !== '' && ctype_digit($surveyId), function ($query) use ($surveyId) {
                    $query->where('survey_id', (int) $surveyId);
                })
                ->groupBy('student_id')
                ->get()
                ->keyBy('student_id');
        }

        return $students->map(function (Student $student) use ($responseStats) {
            $stat = $responseStats->get($student->id);
            $jumlahJawaban = $stat ? (int) $stat->jumlah_jawaban : 0;
            $jumlahHari = $stat ? (int) $stat->jumlah_hari : 0;
            $totalNilai = $stat ? (int) $stat->total_nilai : 0;
            $sudahMengerjakan = $jumlahJawaban > 0;
            $persenNilai = $jumlahJawaban > 0 ? round(($totalNilai / ($jumlahJawaban * 4)) * 100) : 0;

            return [
                'student' => $student,
                'sudah_mengerjakan' => $sudahMengerjakan,
                'jumlah_hari' => $jumlahHari,
                'total_nilai' => $totalNilai,
                'persen_nilai' => (int) $persenNilai,
            ];
        });
    }

    /**
     * Resolve and validate the requested month period (YYYY-MM).
     *
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    private function resolvePeriode(Request $request): array
    {
        $raw = trim((string) $request->query('periode', ''));
        $date = null;

        if (preg_match('/^\d{4}-\d{2}$/', $raw) === 1) {
            try {
                $date = Carbon::createFromFormat('Y-m-d', $raw.'-01')->startOfMonth();
            } catch (\Throwable) {
                $date = null;
            }
        }

        if (! $date) {
            $date = now()->startOfMonth();
        }

        return [
            $date->format('Y-m'),
            $date->copy()->locale('id')->translatedFormat('F Y'),
            $date->copy()->startOfMonth()->toDateString(),
            $date->copy()->endOfMonth()->toDateString(),
        ];
    }
}
