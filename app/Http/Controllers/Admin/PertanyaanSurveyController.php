<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriSurvey;
use App\Models\PertanyaanSurvey;
use App\Support\StudentSpreadsheetHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class PertanyaanSurveyController extends Controller
{
    /**
     * Display a paginated, searchable, and filterable list of survey questions.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $kategoriId = trim((string) $request->query('kategori_survey_id', ''));
        $status = trim((string) $request->query('status', ''));

        $pertanyaans = $this->filteredQuery($search, $kategoriId, $status)
            ->orderBy('kategori_survey_id')
            ->orderBy('urutan')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.pertanyaan-survey.index', [
            'pertanyaans' => $pertanyaans,
            'kategoris' => $this->kategoriOptions(),
            'search' => $search,
            'selectedKategoriId' => $kategoriId,
            'selectedStatus' => $status,
        ]);
    }

    /**
     * Download the filtered survey questions list as XLSX or CSV.
     */
    public function exportDownload(Request $request): BinaryFileResponse|Response
    {
        $search = trim((string) $request->query('search', ''));
        $kategoriId = trim((string) $request->query('kategori_survey_id', ''));
        $status = trim((string) $request->query('status', ''));
        $format = strtolower((string) $request->query('format', 'xlsx'));

        $items = $this->filteredQuery($search, $kategoriId, $status)
            ->orderBy('kategori_survey_id')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $rows = [['No', 'Survey', 'Kategori', 'Pertanyaan', 'Urutan', 'Status']];

        foreach ($items as $index => $item) {
            $rows[] = [
                (string) ($index + 1),
                (string) ($item->kategori?->survey?->judul ?? ''),
                (string) ($item->kategori?->nama_kategori ?? ''),
                (string) $item->pertanyaan,
                (string) $item->urutan,
                (string) $item->status,
            ];
        }

        $dateSuffix = now()->format('Y-m-d');

        if ($format === 'csv') {
            return response(StudentSpreadsheetHelper::toCsvString($rows), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="data-pertanyaan-survey-'.$dateSuffix.'.csv"',
            ]);
        }

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows);

        return response()
            ->download($xlsxPath, 'data-pertanyaan-survey-'.$dateSuffix.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Show the survey question import page.
     */
    public function importForm(): View
    {
        return view('admin.pertanyaan-survey.import', [
            'kategoris' => $this->kategoriOptions(),
        ]);
    }

    /**
     * Download an import template file (.xlsx or .csv).
     */
    public function importTemplate(Request $request): BinaryFileResponse|Response
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $sampleKategori = KategoriSurvey::query()
            ->with('survey:id,judul')
            ->orderBy('id')
            ->first();

        $rows = [
            ['Survey', 'Kategori', 'Pertanyaan', 'Urutan', 'Status'],
            [
                $sampleKategori?->survey?->judul ?? 'Evaluasi Karakter Siswa Mingguan',
                $sampleKategori?->nama_kategori ?? 'Kedisiplinan & Kejujuran',
                'Siswa hadir tepat waktu ke sekolah.',
                '1',
                'aktif',
            ],
        ];

        if ($format === 'csv') {
            return response(StudentSpreadsheetHelper::toCsvString($rows), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template-import-pertanyaan-survey.csv"',
            ]);
        }

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows);

        return response()
            ->download($xlsxPath, 'template-import-pertanyaan-survey.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Import survey questions synchronously from an uploaded XLSX or CSV file.
     */
    public function importStore(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'kategori_survey_id' => ['nullable', 'integer', 'exists:kategori_surveys,id'],
        ], [
            'file.required' => 'Silakan pilih file Excel (.xlsx) atau CSV terlebih dahulu.',
            'file.max' => 'Ukuran file maksimal 5MB.',
            'kategori_survey_id.exists' => 'Kategori survey default tidak ditemukan.',
        ]);

        /** @var UploadedFile $uploadedFile */
        $uploadedFile = $request->file('file');
        $extension = strtolower((string) $uploadedFile->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            throw ValidationException::withMessages([
                'file' => ['Format file harus berupa .xlsx atau .csv.'],
            ]);
        }

        try {
            $rows = StudentSpreadsheetHelper::readRows($uploadedFile->getRealPath(), $extension);
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('toast_error', 'File tidak dapat dibaca. Pastikan format file sesuai template.');
        }

        if (count($rows) < 2) {
            return back()
                ->withInput()
                ->with('toast_error', 'File tidak berisi data pertanyaan untuk diimpor.');
        }

        $header = array_map(fn ($value) => mb_strtolower(trim((string) $value)), $rows[0]);
        $colSurvey = array_search('survey', $header, true);
        $colKategori = array_search('kategori', $header, true);
        $colPertanyaan = array_search('pertanyaan', $header, true);
        $colUrutan = array_search('urutan', $header, true);
        $colStatus = array_search('status', $header, true);

        if ($colPertanyaan === false) {
            return back()
                ->withInput()
                ->with('toast_error', 'Kolom "Pertanyaan" wajib ada pada baris header sesuai template.');
        }

        $defaultKategoriId = filled($request->input('kategori_survey_id'))
            ? (int) $request->input('kategori_survey_id')
            : null;

        $allKategoris = KategoriSurvey::query()
            ->with('survey:id,judul')
            ->select(['id', 'survey_id', 'nama_kategori'])
            ->get();

        $imported = 0;
        $skipped = 0;

        foreach (array_slice($rows, 1) as $row) {
            $pertanyaanText = trim((string) ($row[$colPertanyaan] ?? ''));
            if ($pertanyaanText === '') {
                $skipped++;

                continue;
            }

            $kategoriName = $colKategori !== false ? trim((string) ($row[$colKategori] ?? '')) : '';
            $surveyName = $colSurvey !== false ? trim((string) ($row[$colSurvey] ?? '')) : '';

            $kategoriId = $defaultKategoriId;
            if ($kategoriName !== '') {
                $matched = $allKategoris->first(function (KategoriSurvey $item) use ($kategoriName, $surveyName) {
                    $sameKategori = mb_strtolower($item->nama_kategori) === mb_strtolower($kategoriName);
                    if (! $sameKategori) {
                        return false;
                    }
                    if ($surveyName !== '') {
                        return mb_strtolower((string) ($item->survey?->judul ?? '')) === mb_strtolower($surveyName);
                    }

                    return true;
                });

                $kategoriId = $matched?->id;
            }

            if (! $kategoriId) {
                $skipped++;

                continue;
            }

            $rawUrutan = $colUrutan !== false ? trim((string) ($row[$colUrutan] ?? '')) : '';
            $urutan = (ctype_digit($rawUrutan) && (int) $rawUrutan >= 1) ? min((int) $rawUrutan, 1000) : 1;

            $rawStatus = $colStatus !== false ? mb_strtolower(trim((string) ($row[$colStatus] ?? ''))) : '';
            $status = $rawStatus === PertanyaanSurvey::STATUS_NONAKTIF
                ? PertanyaanSurvey::STATUS_NONAKTIF
                : PertanyaanSurvey::STATUS_AKTIF;

            PertanyaanSurvey::create([
                'kategori_survey_id' => $kategoriId,
                'pertanyaan' => mb_substr($pertanyaanText, 0, 1000),
                'urutan' => $urutan,
                'status' => $status,
            ]);

            $imported++;
        }

        if ($imported === 0) {
            return back()
                ->withInput()
                ->with('toast_error', 'Tidak ada pertanyaan yang berhasil diimpor. Periksa nama kategori pada file Anda.');
        }

        $message = $imported.' pertanyaan survey berhasil diimpor.';
        if ($skipped > 0) {
            $message .= ' '.$skipped.' baris dilewati.';
        }

        return redirect()
            ->route('admin.pertanyaan-survey.index')
            ->with('toast_success', $message);
    }

    /**
     * Build the filtered query for index and export.
     */
    private function filteredQuery(string $search, string $kategoriId, string $status): Builder
    {
        return PertanyaanSurvey::query()
            ->with([
                'kategori:id,survey_id,nama_kategori,skala_emoji',
                'kategori.survey:id,judul',
            ])
            ->select(['id', 'kategori_survey_id', 'pertanyaan', 'urutan', 'status', 'created_at'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('pertanyaan', 'like', '%'.$search.'%')
                        ->orWhereHas('kategori', function ($kategoriQuery) use ($search) {
                            $kategoriQuery->where('nama_kategori', 'like', '%'.$search.'%')
                                ->orWhereHas('survey', function ($surveyQuery) use ($search) {
                                    $surveyQuery->where('judul', 'like', '%'.$search.'%');
                                });
                        });
                });
            })
            ->when($kategoriId !== '' && ctype_digit($kategoriId), function ($query) use ($kategoriId) {
                $query->where('kategori_survey_id', (int) $kategoriId);
            })
            ->when(in_array($status, [PertanyaanSurvey::STATUS_AKTIF, PertanyaanSurvey::STATUS_NONAKTIF], true), function ($query) use ($status) {
                $query->where('status', $status);
            });
    }

    /**
     * Show the form for creating a new survey question.
     */
    public function create(): View
    {
        return view('admin.pertanyaan-survey.create', [
            'kategoris' => $this->kategoriOptions(),
        ]);
    }

    /**
     * Store a newly created survey question in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePertanyaan($request);

        PertanyaanSurvey::create($validated);

        return redirect()
            ->route('admin.pertanyaan-survey.index')
            ->with('toast_success', 'Pertanyaan survey berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified survey question.
     */
    public function edit(Request $request, PertanyaanSurvey $pertanyaanSurvey): View
    {
        return view('admin.pertanyaan-survey.edit', [
            'pertanyaanSurvey' => $pertanyaanSurvey,
            'kategoris' => $this->kategoriOptions(),
            'filters' => array_filter(
                $request->only(['search', 'kategori_survey_id', 'status', 'page']),
                fn ($value) => filled($value)
            ),
        ]);
    }

    /**
     * Update the specified survey question in storage.
     */
    public function update(Request $request, PertanyaanSurvey $pertanyaanSurvey): RedirectResponse
    {
        $validated = $this->validatePertanyaan($request);

        $pertanyaanSurvey->update($validated);

        return redirect()
            ->route('admin.pertanyaan-survey.index', $this->redirectFilters($request))
            ->with('toast_success', 'Pertanyaan survey berhasil diperbarui.');
    }

    /**
     * Remove the specified survey question from storage.
     */
    public function destroy(Request $request, PertanyaanSurvey $pertanyaanSurvey): RedirectResponse
    {
        $pertanyaanSurvey->delete();

        return redirect()
            ->route('admin.pertanyaan-survey.index', $this->redirectFilters($request))
            ->with('toast_success', 'Pertanyaan survey berhasil dihapus.');
    }

    /**
     * Fetch ordered survey category options with their parent survey title.
     *
     * @return Collection<int, KategoriSurvey>
     */
    private function kategoriOptions(): Collection
    {
        return KategoriSurvey::query()
            ->with('survey:id,judul')
            ->select(['id', 'survey_id', 'nama_kategori'])
            ->orderBy('survey_id')
            ->orderBy('nama_kategori')
            ->orderBy('id')
            ->get();
    }

    /**
     * Normalize and validate survey question request data.
     *
     * @return array<string, mixed>
     */
    private function validatePertanyaan(Request $request): array
    {
        $request->merge([
            'pertanyaan' => trim((string) $request->input('pertanyaan', '')),
            'urutan' => filled($request->input('urutan')) ? (int) $request->input('urutan') : 1,
        ]);

        return $request->validate([
            'kategori_survey_id' => ['required', 'integer', 'exists:kategori_surveys,id'],
            'pertanyaan' => ['required', 'string', 'max:1000'],
            'urutan' => ['required', 'integer', 'min:1', 'max:1000'],
            'status' => ['required', Rule::in([PertanyaanSurvey::STATUS_AKTIF, PertanyaanSurvey::STATUS_NONAKTIF])],
        ], [
            'kategori_survey_id.required' => 'Pilih kategori survey terlebih dahulu.',
            'kategori_survey_id.exists' => 'Kategori survey yang dipilih tidak ditemukan.',
            'pertanyaan.required' => 'Teks pertanyaan wajib diisi.',
            'pertanyaan.max' => 'Teks pertanyaan maksimal 1000 karakter.',
            'urutan.required' => 'Urutan pertanyaan wajib diisi.',
            'urutan.min' => 'Urutan pertanyaan minimal 1.',
            'status.required' => 'Status pertanyaan wajib dipilih.',
            'status.in' => 'Status pertanyaan tidak valid.',
        ]);
    }

    /**
     * Extract non-empty index query filters submitted with forms.
     *
     * @return array<string, mixed>
     */
    private function redirectFilters(Request $request): array
    {
        return array_filter([
            'search' => $request->input('filter_search'),
            'kategori_survey_id' => $request->input('filter_kategori_survey_id'),
            'status' => $request->input('filter_status'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
