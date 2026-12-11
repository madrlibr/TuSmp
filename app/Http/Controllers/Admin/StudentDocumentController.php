<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentDocumentController extends Controller
{
    /**
     * Display an optimized, paginated, searchable, and filterable list of student documents.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $requiredFilter = (string) $request->query('required', '');

        $documents = StudentDocument::query()
            ->select(['id', 'name', 'description', 'max_size_mb', 'is_required', 'created_at'])
            ->withCount('submissions')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($requiredFilter === 'wajib', fn ($query) => $query->where('is_required', true))
            ->when($requiredFilter === 'optional', fn ($query) => $query->where('is_required', false))
            ->orderByDesc('is_required')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $totalStudents = User::query()
            ->where('role', User::ROLE_SISWA)
            ->count();

        return view('admin.documents.index', [
            'documents' => $documents,
            'totalStudents' => $totalStudents,
            'search' => $search,
            'selectedRequired' => in_array($requiredFilter, ['wajib', 'optional'], true) ? $requiredFilter : '',
        ]);
    }

    /**
     * Show the form for creating a new student document requirement.
     */
    public function create(): View
    {
        return view('admin.documents.create');
    }

    /**
     * Store a newly created student document requirement in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDocument($request);

        StudentDocument::create($validated);

        return redirect()
            ->route('admin.documents.index')
            ->with('toast_success', 'Dokumen siswa baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified student document requirement.
     */
    public function edit(Request $request, StudentDocument $document): View
    {
        $document->loadCount('submissions');

        return view('admin.documents.edit', [
            'document' => $document,
            'filters' => array_filter($request->only(['search', 'required', 'page']), fn ($value) => filled($value)),
        ]);
    }

    /**
     * Update the specified student document requirement in storage.
     */
    public function update(Request $request, StudentDocument $document): RedirectResponse
    {
        $validated = $this->validateDocument($request, $document);

        $document->update($validated);

        return redirect()
            ->route('admin.documents.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data dokumen siswa berhasil diperbarui.');
    }

    /**
     * Remove the specified student document requirement from storage.
     */
    public function destroy(Request $request, StudentDocument $document): RedirectResponse
    {
        $document->delete();

        return redirect()
            ->route('admin.documents.index', $this->redirectFilters($request))
            ->with('toast_success', 'Dokumen siswa berhasil dihapus.');
    }

    /**
     * Validate and normalize student document request data.
     *
     * @return array<string, mixed>
     */
    private function validateDocument(Request $request, ?StudentDocument $document = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'description' => ($desc = trim((string) $request->input('description', ''))) !== '' ? $desc : null,
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('student_documents', 'name')->ignore($document?->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'max_size_mb' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'is_required' => ['required', 'boolean'],
        ]);

        $validated['is_required'] = (bool) $validated['is_required'];
        $validated['max_size_mb'] = round((float) $validated['max_size_mb'], 2);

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
            'required' => $request->input('filter_required'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
