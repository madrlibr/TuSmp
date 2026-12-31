<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriSurvey;
use App\Models\Survey;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriSurveyController extends Controller
{
    /**
     * Display a paginated, searchable, and filterable list of survey categories.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $surveyId = trim((string) $request->query('survey_id', ''));

        $kategoris = KategoriSurvey::query()
            ->with(['survey:id,judul,status'])
            ->select(['id', 'survey_id', 'nama_kategori', 'deskripsi', 'skala_emoji', 'created_at'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('nama_kategori', 'like', '%'.$search.'%')
                        ->orWhere('deskripsi', 'like', '%'.$search.'%')
                        ->orWhereHas('survey', function ($surveyQuery) use ($search) {
                            $surveyQuery->where('judul', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($surveyId !== '' && ctype_digit($surveyId), function ($query) use ($surveyId) {
                $query->where('survey_id', (int) $surveyId);
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $surveys = Survey::query()
            ->select(['id', 'judul', 'status'])
            ->orderBy('judul')
            ->orderBy('id')
            ->get();

        return view('admin.kategori-survey.index', [
            'kategoris' => $kategoris,
            'surveys' => $surveys,
            'search' => $search,
            'selectedSurveyId' => $surveyId,
        ]);
    }

    /**
     * Show the form for creating a new survey category.
     */
    public function create(): View
    {
        return view('admin.kategori-survey.create', [
            'surveys' => $this->surveyOptions(),
        ]);
    }

    /**
     * Store a newly created survey category in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateKategori($request);

        KategoriSurvey::create($validated);

        return redirect()
            ->route('admin.kategori-survey.index')
            ->with('toast_success', 'Kategori survey berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified survey category.
     */
    public function edit(Request $request, KategoriSurvey $kategoriSurvey): View
    {
        return view('admin.kategori-survey.edit', [
            'kategoriSurvey' => $kategoriSurvey,
            'surveys' => $this->surveyOptions(),
            'filters' => array_filter(
                $request->only(['search', 'survey_id', 'page']),
                fn ($value) => filled($value)
            ),
        ]);
    }

    /**
     * Update the specified survey category in storage.
     */
    public function update(Request $request, KategoriSurvey $kategoriSurvey): RedirectResponse
    {
        $validated = $this->validateKategori($request, $kategoriSurvey->id);

        $kategoriSurvey->update($validated);

        return redirect()
            ->route('admin.kategori-survey.index', $this->redirectFilters($request))
            ->with('toast_success', 'Kategori survey berhasil diperbarui.');
    }

    /**
     * Remove the specified survey category from storage.
     */
    public function destroy(Request $request, KategoriSurvey $kategoriSurvey): RedirectResponse
    {
        $kategoriSurvey->delete();

        return redirect()
            ->route('admin.kategori-survey.index', $this->redirectFilters($request))
            ->with('toast_success', 'Kategori survey berhasil dihapus.');
    }

    /**
     * Fetch ordered survey options for create and edit forms.
     *
     * @return Collection<int, Survey>
     */
    private function surveyOptions()
    {
        return Survey::query()
            ->select(['id', 'judul', 'status'])
            ->orderBy('judul')
            ->orderBy('id')
            ->get();
    }

    /**
     * Normalize and validate survey category request data.
     *
     * @return array<string, mixed>
     */
    private function validateKategori(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'nama_kategori' => trim((string) $request->input('nama_kategori', '')),
            'deskripsi' => filled($request->input('deskripsi')) ? trim((string) $request->input('deskripsi')) : null,
        ]);

        $surveyId = $request->input('survey_id');

        $validated = $request->validate([
            'survey_id' => ['required', 'integer', 'exists:surveys,id'],
            'nama_kategori' => [
                'required',
                'string',
                'max:150',
                Rule::unique('kategori_surveys', 'nama_kategori')
                    ->where(fn ($query) => $query->where('survey_id', $surveyId))
                    ->ignore($ignoreId),
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'skala_emoji' => ['nullable', 'array'],
            'skala_emoji.*.emoji' => ['nullable', 'string', 'max:16'],
            'skala_emoji.*.label' => ['nullable', 'string', 'max:50'],
        ], [
            'survey_id.required' => 'Pilih data survey terlebih dahulu.',
            'survey_id.exists' => 'Data survey yang dipilih tidak ditemukan.',
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 150 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah ada pada survey yang dipilih.',
            'deskripsi.max' => 'Deskripsi maksimal 1000 karakter.',
            'skala_emoji.*.emoji.max' => 'Emoji maksimal 16 karakter.',
            'skala_emoji.*.label.max' => 'Label skala maksimal 50 karakter.',
        ]);

        $rawSkala = is_array($validated['skala_emoji'] ?? null) ? $validated['skala_emoji'] : [];
        $normalizedSkala = [];

        foreach (KategoriSurvey::DEFAULT_SKALA as $nilai => $default) {
            $entry = $rawSkala[$nilai] ?? $rawSkala[(string) $nilai] ?? [];
            $emoji = trim((string) ($entry['emoji'] ?? ''));
            $label = trim((string) ($entry['label'] ?? ''));

            $normalizedSkala[$nilai] = [
                'emoji' => $emoji !== '' ? $emoji : $default['emoji'],
                'label' => $label !== '' ? $label : $default['label'],
            ];
        }

        $validated['skala_emoji'] = $normalizedSkala;

        return $validated;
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
            'survey_id' => $request->input('filter_survey_id'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
