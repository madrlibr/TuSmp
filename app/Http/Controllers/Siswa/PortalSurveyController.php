<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\KategoriSurvey;
use App\Models\PertanyaanSurvey;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Services\StudentDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PortalSurveyController extends Controller
{
    public function __construct(
        private readonly StudentDataService $studentData,
    ) {}

    /**
     * Display active surveys available for the logged-in student.
     */
    public function index(Request $request): View
    {
        $student = $this->studentData->resolveForUser($request->user());
        $today = now()->toDateString();

        $surveys = Survey::query()
            ->aktif()
            ->with([
                'kategoris' => function ($query) {
                    $query->orderBy('id')->withCount(['pertanyaans' => fn ($q) => $q->aktif()]);
                },
            ])
            ->orderBy('judul')
            ->orderBy('id')
            ->get()
            ->map(function (Survey $survey) {
                $survey->total_pertanyaan = (int) $survey->kategoris->sum('pertanyaans_count');

                return $survey;
            })
            ->filter(fn (Survey $survey) => $survey->total_pertanyaan > 0)
            ->values();

        $filledTodayIds = SurveyResponse::query()
            ->where('student_id', $student->id)
            ->whereDate('tanggal', $today)
            ->distinct()
            ->pluck('survey_id')
            ->all();

        $totalPoin = (int) SurveyResponse::query()
            ->where('student_id', $student->id)
            ->sum('nilai');

        return view('siswa.survey.index', [
            'surveys' => $surveys,
            'filledTodayIds' => $filledTodayIds,
            'totalPoin' => $totalPoin,
        ]);
    }

    /**
     * Show the interactive survey form with a live timer for the selected survey.
     */
    public function start(Request $request, Survey $survey): View|RedirectResponse
    {
        abort_if($survey->status !== Survey::STATUS_AKTIF, 404, 'Survey tidak tersedia.');

        $student = $this->studentData->resolveForUser($request->user());

        $survey->load([
            'kategoris' => function ($query) {
                $query->orderBy('id')->with([
                    'pertanyaans' => fn ($q) => $q->aktif()->orderBy('urutan')->orderBy('id'),
                ]);
            },
        ]);

        $kategoris = $survey->kategoris
            ->filter(fn (KategoriSurvey $kategori) => $kategori->pertanyaans->isNotEmpty())
            ->values();

        if ($kategoris->isEmpty()) {
            return redirect()
                ->route('siswa.survey.index')
                ->with('toast_error', 'Survey ini belum memiliki pertanyaan aktif.');
        }

        $sudahHariIni = SurveyResponse::query()
            ->where('student_id', $student->id)
            ->where('survey_id', $survey->id)
            ->whereDate('tanggal', now()->toDateString())
            ->exists();

        return view('siswa.survey.start', [
            'survey' => $survey,
            'kategoris' => $kategoris,
            'totalPertanyaan' => $kategoris->sum(fn (KategoriSurvey $k) => $k->pertanyaans->count()),
            'sudahHariIni' => $sudahHariIni,
            'tanggalHariIni' => now()->locale('id')->translatedFormat('l, d F Y'),
        ]);
    }

    /**
     * Store the student's survey responses and redirect to their history.
     */
    public function store(Request $request, Survey $survey): RedirectResponse
    {
        abort_if($survey->status !== Survey::STATUS_AKTIF, 404, 'Survey tidak tersedia.');

        $student = $this->studentData->resolveForUser($request->user());

        $pertanyaans = PertanyaanSurvey::query()
            ->aktif()
            ->whereHas('kategori', fn ($query) => $query->where('survey_id', $survey->id))
            ->get(['id', 'kategori_survey_id']);

        if ($pertanyaans->isEmpty()) {
            return redirect()
                ->route('siswa.survey.index')
                ->with('toast_error', 'Survey ini belum memiliki pertanyaan aktif.');
        }

        $rules = [
            'jawaban' => ['required', 'array'],
            'durasi_detik' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ];
        $messages = [
            'jawaban.required' => 'Silakan jawab seluruh pertanyaan terlebih dahulu.',
        ];

        foreach ($pertanyaans as $pertanyaan) {
            $rules['jawaban.'.$pertanyaan->id] = ['required', 'integer', 'between:1,4'];
            $messages['jawaban.'.$pertanyaan->id.'.required'] = 'Pertanyaan ini wajib dijawab.';
            $messages['jawaban.'.$pertanyaan->id.'.between'] = 'Nilai jawaban harus antara 1 sampai 4.';
        }

        $validated = $request->validate($rules, $messages);
        $durasiDetik = isset($validated['durasi_detik']) ? (int) $validated['durasi_detik'] : null;
        $today = now()->toDateString();
        $earnedPoints = 0;

        DB::transaction(function () use ($pertanyaans, $validated, $student, $survey, $today, $durasiDetik, &$earnedPoints) {
            // Hapus pengisian hari yang sama agar tidak duplikat jika siswa mengirim ulang
            SurveyResponse::query()
                ->where('student_id', $student->id)
                ->where('survey_id', $survey->id)
                ->whereDate('tanggal', $today)
                ->delete();

            foreach ($pertanyaans as $pertanyaan) {
                $nilai = (int) $validated['jawaban'][$pertanyaan->id];
                $earnedPoints += $nilai;

                SurveyResponse::create([
                    'survey_id' => $survey->id,
                    'kategori_survey_id' => $pertanyaan->kategori_survey_id,
                    'pertanyaan_survey_id' => $pertanyaan->id,
                    'student_id' => $student->id,
                    'tanggal' => $today,
                    'nilai' => $nilai,
                    'durasi_detik' => $durasiDetik,
                ]);
            }
        });

        return redirect()
            ->route('siswa.survey.riwayat')
            ->with('toast_success', 'Survey berhasil dikirim! Anda memperoleh '.$earnedPoints.' poin.');
    }

    /**
     * Display the student's survey history with points, timestamps, and selected answers.
     */
    public function riwayat(Request $request): View
    {
        $student = $this->studentData->resolveForUser($request->user());

        $responses = SurveyResponse::query()
            ->with([
                'survey:id,judul',
                'kategori:id,nama_kategori,skala_emoji',
                'pertanyaan:id,pertanyaan,urutan',
            ])
            ->where('student_id', $student->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $totalPoin = (int) $responses->sum('nilai');
        $totalHari = $responses->pluck('tanggal')->map(fn ($date) => $date->toDateString())->unique()->count();
        $totalJawaban = $responses->count();

        $sessions = $responses
            ->groupBy(fn (SurveyResponse $item) => $item->tanggal->toDateString().'|'.$item->survey_id)
            ->map(function ($items) {
                /** @var SurveyResponse $first */
                $first = $items->first();
                $poinSesi = (int) $items->sum('nilai');
                $maxPoin = $items->count() * 4;
                $persen = $maxPoin > 0 ? (int) round(($poinSesi / $maxPoin) * 100) : 0;

                return [
                    'tanggal' => $first->tanggal,
                    'tanggal_label' => $first->tanggal->copy()->locale('id')->translatedFormat('l, d F Y'),
                    'waktu_kirim' => $first->created_at?->format('H:i') ?? '-',
                    'durasi_detik' => $first->durasi_detik,
                    'survey_judul' => $first->survey?->judul ?? 'Survey',
                    'total_poin' => $poinSesi,
                    'persen' => $persen,
                    'items' => $items->sortBy(fn (SurveyResponse $r) => $r->pertanyaan?->urutan ?? 0)->values(),
                ];
            })
            ->values();

        return view('siswa.survey.riwayat', [
            'sessions' => $sessions,
            'summary' => [
                'total_poin' => $totalPoin,
                'total_hari' => $totalHari,
                'total_jawaban' => $totalJawaban,
            ],
        ]);
    }
}
