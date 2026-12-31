<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SurveyController extends Controller
{
    /**
     * Display a paginated, searchable, and filterable list of surveys.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $surveys = Survey::query()
            ->withCount('kategoris')
            ->select(['id', 'judul', 'deskripsi', 'status', 'created_at'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('judul', 'like', '%'.$search.'%')
                        ->orWhere('deskripsi', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($status, [Survey::STATUS_AKTIF, Survey::STATUS_NONAKTIF], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.survey.index', [
            'surveys' => $surveys,
            'search' => $search,
            'selectedStatus' => $status,
        ]);
    }

    /**
     * Show the form for creating a new survey.
     */
    public function create(): View
    {
        return view('admin.survey.create');
    }

    /**
     * Store a newly created survey in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSurvey($request);

        Survey::create($validated);

        return redirect()
            ->route('admin.survey.index')
            ->with('toast_success', 'Data survey berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified survey.
     */
    public function edit(Request $request, Survey $survey): View
    {
        return view('admin.survey.edit', [
            'survey' => $survey,
            'filters' => array_filter(
                $request->only(['search', 'status', 'page']),
                fn ($value) => filled($value)
            ),
        ]);
    }

    /**
     * Update the specified survey in storage.
     */
    public function update(Request $request, Survey $survey): RedirectResponse
    {
        $validated = $this->validateSurvey($request);

        $survey->update($validated);

        return redirect()
            ->route('admin.survey.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data survey berhasil diperbarui.');
    }

    /**
     * Remove the specified survey from storage.
     */
    public function destroy(Request $request, Survey $survey): RedirectResponse
    {
        $survey->delete();

        return redirect()
            ->route('admin.survey.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data survey berhasil dihapus.');
    }

    /**
     * Normalize and validate survey request data.
     *
     * @return array<string, mixed>
     */
    private function validateSurvey(Request $request): array
    {
        $request->merge([
            'judul' => trim((string) $request->input('judul', '')),
            'deskripsi' => filled($request->input('deskripsi')) ? trim((string) $request->input('deskripsi')) : null,
        ]);

        return $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in([Survey::STATUS_AKTIF, Survey::STATUS_NONAKTIF])],
        ], [
            'judul.required' => 'Judul survey wajib diisi.',
            'judul.max' => 'Judul survey maksimal 150 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 1000 karakter.',
            'status.required' => 'Status survey wajib dipilih.',
            'status.in' => 'Status survey tidak valid.',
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
            'status' => $request->input('filter_status'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
