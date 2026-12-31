<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\WaliKelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WaliKelasController extends Controller
{
    /**
     * Display a paginated, searchable, and filterable list of wali kelas.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $tahunAjaranId = trim((string) $request->query('tahun_ajaran_id', ''));

        $waliKelasList = WaliKelas::query()
            ->with([
                'guru:id,nama_lengkap,gelar,nip,nip_yayasan',
                'kelas:id,tingkat_id,nama_kelas',
                'kelas.tingkat:id,kode_tingkat,nama_tingkat',
                'tahunAjaran:id,nama,semester,is_active',
            ])
            ->select([
                'id',
                'kelas_id',
                'guru_id',
                'tahun_ajaran_id',
                'tanggal_mulai',
                'tanggal_selesai',
                'status',
                'keterangan',
                'created_at',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->whereHas('guru', function ($guruQuery) use ($search) {
                        $guruQuery->where('nama_lengkap', 'like', '%'.$search.'%')
                            ->orWhere('nip', 'like', '%'.$search.'%')
                            ->orWhere('nip_yayasan', 'like', '%'.$search.'%');
                    })->orWhereHas('kelas', function ($kelasQuery) use ($search) {
                        $kelasQuery->where('nama_kelas', 'like', '%'.$search.'%');
                    });
                });
            })
            ->when(in_array($status, [WaliKelas::STATUS_AKTIF, WaliKelas::STATUS_NONAKTIF], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($tahunAjaranId !== '' && ctype_digit($tahunAjaranId), function ($query) use ($tahunAjaranId) {
                $query->where('tahun_ajaran_id', (int) $tahunAjaranId);
            })
            ->orderBy('status')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $tahunAjarans = TahunAjaran::query()
            ->select(['id', 'nama', 'semester', 'is_active'])
            ->orderByDesc('is_active')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        return view('admin.wali-kelas.index', [
            'waliKelasList' => $waliKelasList,
            'tahunAjarans' => $tahunAjarans,
            'search' => $search,
            'selectedStatus' => $status,
            'selectedTahunAjaranId' => $tahunAjaranId,
        ]);
    }

    /**
     * Show the form for creating a new wali kelas assignment.
     */
    public function create(): View
    {
        return view('admin.wali-kelas.create', $this->formOptions());
    }

    /**
     * Store a newly created wali kelas assignment in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateWaliKelas($request);

        $this->ensureNoDuplicateActive($validated);

        WaliKelas::create($validated);

        return redirect()
            ->route('admin.wali-kelas.index')
            ->with('toast_success', 'Wali kelas berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified wali kelas assignment.
     */
    public function edit(Request $request, WaliKelas $waliKelas): View
    {
        return view('admin.wali-kelas.edit', [
            'waliKelas' => $waliKelas,
            ...$this->formOptions($waliKelas),
            'filters' => array_filter(
                $request->only(['search', 'status', 'tahun_ajaran_id', 'page']),
                fn ($value) => filled($value)
            ),
        ]);
    }

    /**
     * Update the specified wali kelas assignment in storage.
     */
    public function update(Request $request, WaliKelas $waliKelas): RedirectResponse
    {
        $validated = $this->validateWaliKelas($request);

        $this->ensureNoDuplicateActive($validated, $waliKelas->id);

        $waliKelas->update($validated);

        return redirect()
            ->route('admin.wali-kelas.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data wali kelas berhasil diperbarui.');
    }

    /**
     * Remove the specified wali kelas assignment from storage.
     */
    public function destroy(Request $request, WaliKelas $waliKelas): RedirectResponse
    {
        $waliKelas->delete();

        return redirect()
            ->route('admin.wali-kelas.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data wali kelas berhasil dihapus.');
    }

    /**
     * Prepare select options for create and edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(?WaliKelas $current = null): array
    {
        $gurus = Guru::query()
            ->select(['id', 'nama_lengkap', 'gelar', 'nip', 'nip_yayasan', 'status_aktif'])
            ->where(function ($query) use ($current) {
                $query->where('status_aktif', true);
                if ($current?->guru_id) {
                    $query->orWhere('id', $current->guru_id);
                }
            })
            ->orderBy('nama_lengkap')
            ->orderBy('id')
            ->get();

        $kelasList = Kelas::query()
            ->with('tingkat:id,kode_tingkat,nama_tingkat')
            ->select(['id', 'tingkat_id', 'nama_kelas'])
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get();

        $tahunAjarans = TahunAjaran::query()
            ->select(['id', 'nama', 'semester', 'is_active'])
            ->orderByDesc('is_active')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        $activeTahunAjaranId = $tahunAjarans->firstWhere('is_active', true)?->id;

        return [
            'gurus' => $gurus,
            'kelasList' => $kelasList,
            'tahunAjarans' => $tahunAjarans,
            'activeTahunAjaranId' => $activeTahunAjaranId,
        ];
    }

    /**
     * Normalize and validate request payload for wali kelas assignments.
     *
     * @return array<string, mixed>
     */
    private function validateWaliKelas(Request $request): array
    {
        $request->merge([
            'tahun_ajaran_id' => filled($request->input('tahun_ajaran_id')) ? $request->input('tahun_ajaran_id') : null,
            'tanggal_mulai' => filled($request->input('tanggal_mulai')) ? $request->input('tanggal_mulai') : null,
            'tanggal_selesai' => filled($request->input('tanggal_selesai')) ? $request->input('tanggal_selesai') : null,
            'keterangan' => filled($request->input('keterangan')) ? trim((string) $request->input('keterangan')) : null,
        ]);

        return $request->validate([
            'guru_id' => ['required', 'integer', 'exists:gurus,id'],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in([WaliKelas::STATUS_AKTIF, WaliKelas::STATUS_NONAKTIF])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'guru_id.required' => 'Pilih guru terlebih dahulu.',
            'guru_id.exists' => 'Guru yang dipilih tidak ditemukan.',
            'kelas_id.required' => 'Pilih kelas terlebih dahulu.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'tahun_ajaran_id.exists' => 'Tahun ajaran yang dipilih tidak ditemukan.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'status.required' => 'Pilih status penugasan.',
            'status.in' => 'Status penugasan tidak valid.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ]);
    }

    /**
     * Prevent more than one active wali kelas for the same class and academic year.
     *
     * @param  array<string, mixed>  $validated
     *
     * @throws ValidationException
     */
    private function ensureNoDuplicateActive(array $validated, ?int $ignoreId = null): void
    {
        if ($validated['status'] !== WaliKelas::STATUS_AKTIF) {
            return;
        }

        $exists = WaliKelas::query()
            ->where('kelas_id', (int) $validated['kelas_id'])
            ->where('status', WaliKelas::STATUS_AKTIF)
            ->when(
                $validated['tahun_ajaran_id'] !== null,
                fn ($query) => $query->where('tahun_ajaran_id', (int) $validated['tahun_ajaran_id']),
                fn ($query) => $query->whereNull('tahun_ajaran_id')
            )
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'kelas_id' => 'Kelas ini sudah memiliki wali kelas aktif pada tahun ajaran yang sama.',
            ]);
        }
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
            'tahun_ajaran_id' => $request->input('filter_tahun_ajaran_id'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
