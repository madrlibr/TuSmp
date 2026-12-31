<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\WaliKelas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliKelasSurveyController extends Controller
{
    /**
     * Display the survey completion list and accumulated points for a homeroom teacher's class.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $guru = Guru::query()->where('user_id', $user->id)->first();

        $assignedWali = collect();
        if ($guru) {
            $assignedWali = WaliKelas::query()
                ->aktif()
                ->with(['kelas:id,tingkat_id,nama_kelas', 'kelas.tingkat:id,kode_tingkat,nama_tingkat'])
                ->where('guru_id', $guru->id)
                ->orderBy('kelas_id')
                ->get()
                ->filter(fn (WaliKelas $item) => $item->kelas !== null)
                ->values();
        }

        [$periode, $periodeLabel, $startDate, $endDate] = $this->resolvePeriode($request);
        $surveyId = trim((string) $request->query('survey_id', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $surveys = Survey::query()
            ->select(['id', 'judul', 'status'])
            ->orderBy('judul')
            ->orderBy('id')
            ->get();

        if ($assignedWali->isEmpty()) {
            return view('guru.wali-kelas-survey.index', [
                'guru' => $guru,
                'assignedWali' => $assignedWali,
                'selectedKelas' => null,
                'studentRows' => collect(),
                'sudahMengisiList' => collect(),
                'belumMengisiList' => collect(),
                'summary' => [
                    'total_siswa' => 0,
                    'sudah_mengisi' => 0,
                    'belum_mengisi' => 0,
                    'total_poin' => 0,
                ],
                'surveys' => $surveys,
                'selectedSurveyId' => $surveyId,
                'statusFilter' => $statusFilter,
                'search' => $search,
                'periode' => $periode,
                'periodeLabel' => $periodeLabel,
            ]);
        }

        $requestedKelasId = (string) $request->query('kelas_id', '');
        $selectedWali = $requestedKelasId !== '' && ctype_digit($requestedKelasId)
            ? $assignedWali->firstWhere('kelas_id', (int) $requestedKelasId)
            : null;
        $selectedWali ??= $assignedWali->first();

        /** @var Kelas $selectedKelas */
        $selectedKelas = $selectedWali->kelas;

        $students = Student::query()
            ->with('user:id,name')
            ->select(['id', 'user_id', 'kelas_id', 'nisn'])
            ->where('kelas_id', $selectedKelas->id)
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
                ->selectRaw('student_id, COUNT(DISTINCT tanggal) as jumlah_hari, COUNT(*) as jumlah_jawaban, SUM(nilai) as total_poin')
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

        $allRows = $students->map(function (Student $student) use ($responseStats) {
            $stat = $responseStats->get($student->id);
            $jumlahJawaban = $stat ? (int) $stat->jumlah_jawaban : 0;
            $jumlahHari = $stat ? (int) $stat->jumlah_hari : 0;
            $totalPoin = $stat ? (int) $stat->total_poin : 0;
            $sudahMengisi = $jumlahJawaban > 0;
            $persenNilai = $jumlahJawaban > 0 ? round(($totalPoin / ($jumlahJawaban * 4)) * 100) : 0;

            return [
                'student' => $student,
                'sudah_mengisi' => $sudahMengisi,
                'jumlah_hari' => $jumlahHari,
                'total_poin' => $totalPoin,
                'persen_nilai' => (int) $persenNilai,
            ];
        });

        $sudahMengisiList = $allRows->where('sudah_mengisi', true)->values();
        $belumMengisiList = $allRows->where('sudah_mengisi', false)->values();

        $filteredRows = match ($statusFilter) {
            'sudah' => $sudahMengisiList,
            'belum' => $belumMengisiList,
            default => $allRows,
        };

        $summary = [
            'total_siswa' => $allRows->count(),
            'sudah_mengisi' => $sudahMengisiList->count(),
            'belum_mengisi' => $belumMengisiList->count(),
            'total_poin' => (int) $allRows->sum('total_poin'),
        ];

        return view('guru.wali-kelas-survey.index', [
            'guru' => $guru,
            'assignedWali' => $assignedWali,
            'selectedKelas' => $selectedKelas,
            'studentRows' => $filteredRows,
            'sudahMengisiList' => $sudahMengisiList,
            'belumMengisiList' => $belumMengisiList,
            'summary' => $summary,
            'surveys' => $surveys,
            'selectedSurveyId' => $surveyId,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'periode' => $periode,
            'periodeLabel' => $periodeLabel,
        ]);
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
