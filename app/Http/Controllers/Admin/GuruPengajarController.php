<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\GuruPengajar;
use App\Models\MataPelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuruPengajarController extends Controller
{
    /**
     * Display a paginated, searchable, and filterable list of guru pengajar.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $guruId = (string) $request->query('guru_id', '');
        $mapelId = (string) $request->query('mata_pelajaran_id', '');

        $guruPengajarList = GuruPengajar::query()
            ->with([
                'guru:id,nama_lengkap,gelar,nip',
                'mataPelajaran:id,kode_pelajaran,nama_mata_pelajaran',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($subQuery) use ($like) {
                    $subQuery->where('kode_guru', 'like', $like)
                        ->orWhereHas('guru', fn ($guruQuery) => $guruQuery->where('nama_lengkap', 'like', $like))
                        ->orWhereHas('mataPelajaran', function ($mapelQuery) use ($like) {
                            $mapelQuery->where('kode_pelajaran', 'like', $like)
                                ->orWhere('nama_mata_pelajaran', 'like', $like);
                        });
                });
            })
            ->when($guruId !== '' && ctype_digit($guruId), fn ($query) => $query->where('guru_id', (int) $guruId))
            ->when($mapelId !== '' && ctype_digit($mapelId), fn ($query) => $query->where('mata_pelajaran_id', (int) $mapelId))
            ->orderBy('kode_guru')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $filterQuery = array_filter([
            'search' => $search,
            'guru_id' => ctype_digit($guruId) ? $guruId : '',
            'mata_pelajaran_id' => ctype_digit($mapelId) ? $mapelId : '',
        ], fn ($value) => filled($value));

        return view('admin.guru-pengajar.index', [
            'guruPengajarList' => $guruPengajarList,
            'gurus' => $this->guruOptions(),
            'mataPelajaranList' => $this->mataPelajaranOptions(),
            'search' => $search,
            'selectedGuruId' => $guruId,
            'selectedMapelId' => $mapelId,
            'filterQuery' => $filterQuery,
            'totalAll' => GuruPengajar::query()->count(),
        ]);
    }

    /**
     * Show the form for creating a new guru pengajar.
     */
    public function create(): View
    {
        return view('admin.guru-pengajar.create', [
            'gurus' => $this->guruOptions(),
            'mataPelajaranList' => $this->mataPelajaranOptions(),
        ]);
    }

    /**
     * Store a newly created guru pengajar in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        GuruPengajar::create($this->validatedData($request));

        return redirect()
            ->route('admin.guru-pengajar.index')
            ->with('toast_success', 'Data guru pengajar berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified guru pengajar.
     */
    public function edit(Request $request, GuruPengajar $guruPengajar): View
    {
        return view('admin.guru-pengajar.edit', [
            'guruPengajar' => $guruPengajar,
            'gurus' => $this->guruOptions(),
            'mataPelajaranList' => $this->mataPelajaranOptions(),
            'filters' => array_filter(
                $request->only(['search', 'guru_id', 'mata_pelajaran_id', 'page']),
                fn ($value) => filled($value)
            ),
        ]);
    }

    /**
     * Update the specified guru pengajar in storage.
     */
    public function update(Request $request, GuruPengajar $guruPengajar): RedirectResponse
    {
        $guruPengajar->update($this->validatedData($request, $guruPengajar->id));

        return redirect()
            ->route('admin.guru-pengajar.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data guru pengajar berhasil diperbarui.');
    }

    /**
     * Remove the specified guru pengajar from storage.
     */
    public function destroy(Request $request, GuruPengajar $guruPengajar): RedirectResponse
    {
        $guruPengajar->delete();

        return redirect()
            ->route('admin.guru-pengajar.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data guru pengajar berhasil dihapus.');
    }

    /**
     * Validate and normalize guru pengajar request input.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'kode_guru' => strtoupper(trim((string) $request->input('kode_guru', ''))),
        ]);

        return $request->validate([
            'kode_guru' => [
                'required',
                'string',
                'max:30',
                Rule::unique('guru_pengajar', 'kode_guru')->ignore($ignoreId),
            ],
            'guru_id' => ['required', 'integer', 'exists:gurus,id'],
            'mata_pelajaran_id' => ['required', 'integer', 'exists:mata_pelajaran,id'],
        ], [
            'kode_guru.required' => 'Kode guru wajib diisi.',
            'kode_guru.max' => 'Kode guru maksimal 30 karakter.',
            'kode_guru.unique' => 'Kode guru sudah digunakan.',
            'guru_id.required' => 'Nama guru wajib dipilih.',
            'guru_id.exists' => 'Data guru yang dipilih tidak valid.',
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
            'mata_pelajaran_id.exists' => 'Data mata pelajaran yang dipilih tidak valid.',
        ]);
    }

    /**
     * Get active teachers ordered alphabetically.
     *
     * @return Collection<int, Guru>
     */
    private function guruOptions(): Collection
    {
        return Guru::query()
            ->select(['id', 'nama_lengkap', 'gelar', 'nip'])
            ->orderBy('nama_lengkap')
            ->orderBy('id')
            ->get();
    }

    /**
     * Get subjects ordered by code.
     *
     * @return Collection<int, MataPelajaran>
     */
    private function mataPelajaranOptions(): Collection
    {
        return MataPelajaran::query()
            ->select(['id', 'kode_pelajaran', 'nama_mata_pelajaran', 'status'])
            ->orderBy('kode_pelajaran')
            ->orderBy('id')
            ->get();
    }

    /**
     * Preserve active index filters across redirects.
     *
     * @return array<string, string>
     */
    private function redirectFilters(Request $request): array
    {
        return array_filter([
            'search' => trim((string) $request->input('filter_search', '')),
            'guru_id' => (string) $request->input('filter_guru_id', ''),
            'mata_pelajaran_id' => (string) $request->input('filter_mata_pelajaran_id', ''),
            'page' => (string) $request->input('filter_page', ''),
        ], fn ($value) => filled($value));
    }
}
