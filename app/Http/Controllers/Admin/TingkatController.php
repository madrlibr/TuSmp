<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tingkat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TingkatController extends Controller
{
    /**
     * Display a paginated and searchable list of tingkat.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $tingkats = Tingkat::query()
            ->select(['id', 'nama_tingkat', 'kode_tingkat', 'created_at'])
            ->withCount('kelas')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('nama_tingkat', 'like', '%'.$search.'%')
                        ->orWhere('kode_tingkat', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('kode_tingkat')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.tingkat.index', [
            'tingkats' => $tingkats,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new tingkat.
     */
    public function create(): View
    {
        return view('admin.tingkat.create');
    }

    /**
     * Store a newly created tingkat in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'nama_tingkat' => trim((string) $request->input('nama_tingkat', '')),
            'kode_tingkat' => trim((string) $request->input('kode_tingkat', '')),
        ]);

        $validated = $request->validate([
            'nama_tingkat' => ['required', 'string', 'max:100'],
            'kode_tingkat' => ['required', 'string', 'max:20', Rule::unique('tingkat', 'kode_tingkat')],
        ]);

        Tingkat::create($validated);

        return redirect()
            ->route('admin.tingkat.index')
            ->with('toast_success', 'Tingkat baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified tingkat.
     */
    public function edit(Request $request, Tingkat $tingkat): View
    {
        $tingkat->loadCount('kelas');

        return view('admin.tingkat.edit', [
            'tingkat' => $tingkat,
            'filters' => array_filter($request->only(['search', 'page']), fn ($value) => filled($value)),
        ]);
    }

    /**
     * Update the specified tingkat in storage.
     */
    public function update(Request $request, Tingkat $tingkat): RedirectResponse
    {
        $request->merge([
            'nama_tingkat' => trim((string) $request->input('nama_tingkat', '')),
            'kode_tingkat' => trim((string) $request->input('kode_tingkat', '')),
        ]);

        $validated = $request->validate([
            'nama_tingkat' => ['required', 'string', 'max:100'],
            'kode_tingkat' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tingkat', 'kode_tingkat')->ignore($tingkat->id),
            ],
        ]);

        $tingkat->update($validated);

        return redirect()
            ->route('admin.tingkat.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data tingkat berhasil diperbarui.');
    }

    /**
     * Remove the specified tingkat from storage.
     */
    public function destroy(Request $request, Tingkat $tingkat): RedirectResponse
    {
        $redirectQuery = $this->redirectFilters($request);

        if ($tingkat->kelas()->exists()) {
            return redirect()
                ->route('admin.tingkat.index', $redirectQuery)
                ->with('toast_error', 'Tingkat tidak dapat dihapus karena masih digunakan oleh data kelas.');
        }

        $tingkat->delete();

        return redirect()
            ->route('admin.tingkat.index', $redirectQuery)
            ->with('toast_success', 'Tingkat berhasil dihapus.');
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
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
