<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Tingkat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelasController extends Controller
{
    /**
     * Display a paginated, searchable, and filterable list of kelas.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $tingkatId = (string) $request->query('tingkat_id', '');

        $kelasList = Kelas::query()
            ->with(['tingkat:id,nama_tingkat,kode_tingkat'])
            ->select(['id', 'tingkat_id', 'nama_kelas', 'jumlah_siswa', 'created_at'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('nama_kelas', 'like', '%'.$search.'%')
                        ->orWhereHas('tingkat', function ($tingkatQuery) use ($search) {
                            $tingkatQuery->where('kode_tingkat', 'like', '%'.$search.'%')
                                ->orWhere('nama_tingkat', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($tingkatId !== '' && ctype_digit($tingkatId), function ($query) use ($tingkatId) {
                $query->where('tingkat_id', (int) $tingkatId);
            })
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $tingkats = Tingkat::query()
            ->select(['id', 'nama_tingkat', 'kode_tingkat'])
            ->orderBy('kode_tingkat')
            ->orderBy('id')
            ->get();

        return view('admin.kelas.index', [
            'kelasList' => $kelasList,
            'tingkats' => $tingkats,
            'search' => $search,
            'selectedTingkatId' => $tingkatId,
        ]);
    }

    /**
     * Show the form for creating a new kelas.
     */
    public function create(): View
    {
        $tingkats = Tingkat::query()
            ->select(['id', 'nama_tingkat', 'kode_tingkat'])
            ->orderBy('kode_tingkat')
            ->orderBy('id')
            ->get();

        return view('admin.kelas.create', [
            'tingkats' => $tingkats,
        ]);
    }

    /**
     * Store a newly created kelas in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'tingkat_id' => filled($request->input('tingkat_id')) ? $request->input('tingkat_id') : null,
            'nama_kelas' => trim((string) $request->input('nama_kelas', '')),
        ]);

        $validated = $request->validate([
            'tingkat_id' => ['nullable', 'integer', 'exists:tingkat,id'],
            'nama_kelas' => ['required', 'string', 'max:100', Rule::unique('kelas', 'nama_kelas')],
            'jumlah_siswa' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        Kelas::create($validated);

        return redirect()
            ->route('admin.kelas.index')
            ->with('toast_success', 'Kelas baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified kelas.
     */
    public function edit(Request $request, Kelas $kelas): View
    {
        $tingkats = Tingkat::query()
            ->select(['id', 'nama_tingkat', 'kode_tingkat'])
            ->orderBy('kode_tingkat')
            ->orderBy('id')
            ->get();

        return view('admin.kelas.edit', [
            'kelas' => $kelas,
            'tingkats' => $tingkats,
            'filters' => array_filter($request->only(['search', 'tingkat_id', 'page']), fn ($value) => filled($value)),
        ]);
    }

    /**
     * Update the specified kelas in storage.
     */
    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $request->merge([
            'tingkat_id' => filled($request->input('tingkat_id')) ? $request->input('tingkat_id') : null,
            'nama_kelas' => trim((string) $request->input('nama_kelas', '')),
        ]);

        $validated = $request->validate([
            'tingkat_id' => ['nullable', 'integer', 'exists:tingkat,id'],
            'nama_kelas' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kelas', 'nama_kelas')->ignore($kelas->id),
            ],
            'jumlah_siswa' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        $kelas->update($validated);

        return redirect()
            ->route('admin.kelas.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data kelas berhasil diperbarui.');
    }

    /**
     * Remove the specified kelas from storage.
     */
    public function destroy(Request $request, Kelas $kelas): RedirectResponse
    {
        $kelas->delete();

        return redirect()
            ->route('admin.kelas.index', $this->redirectFilters($request))
            ->with('toast_success', 'Kelas berhasil dihapus.');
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
            'tingkat_id' => $request->input('filter_tingkat_id'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
