<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\SchoolProfile;
use App\Models\Tingkat;
use App\Services\Absensi\QrKelasService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class KelasController extends Controller
{
    public function __construct(
        private readonly QrKelasService $qrKelas,
    ) {}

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

        $totalAllKelas = Kelas::query()->count();

        return view('admin.kelas.index', [
            'kelasList' => $kelasList,
            'tingkats' => $tingkats,
            'totalAllKelas' => $totalAllKelas,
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
     * Bulk update tingkat for the selected kelas records.
     */
    public function bulkUpdateTingkat(Request $request): RedirectResponse
    {
        $rawTingkatId = $request->input('tingkat_id');
        $isClearTingkat = $rawTingkatId === 'none';

        $validated = $request->validate([
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['required', 'integer', 'distinct', 'exists:kelas,id'],
            'tingkat_id' => $isClearTingkat
                ? ['required', Rule::in(['none'])]
                : ['required', 'integer', 'exists:tingkat,id'],
        ], [
            'kelas_ids.required' => 'Pilih minimal satu kelas terlebih dahulu.',
            'kelas_ids.min' => 'Pilih minimal satu kelas terlebih dahulu.',
            'tingkat_id.required' => 'Pilih tingkat yang akan diterapkan.',
        ]);

        $kelasIds = array_values(array_unique(array_map('intval', $validated['kelas_ids'])));
        $targetTingkatId = $isClearTingkat ? null : (int) $validated['tingkat_id'];

        $updatedCount = Kelas::query()
            ->whereIn('id', $kelasIds)
            ->update([
                'tingkat_id' => $targetTingkatId,
                'updated_at' => now(),
            ]);

        if ($targetTingkatId === null) {
            return redirect()
                ->route('admin.kelas.index', $this->redirectFilters($request))
                ->with('toast_success', 'Tingkat untuk '.$updatedCount.' kelas berhasil dikosongkan.');
        }

        $tingkat = Tingkat::query()->find($targetTingkatId, ['id', 'kode_tingkat', 'nama_tingkat']);
        $tingkatLabel = $tingkat ? $tingkat->kode_tingkat.' ('.$tingkat->nama_tingkat.')' : 'tingkat terpilih';

        return redirect()
            ->route('admin.kelas.index', $this->redirectFilters($request))
            ->with('toast_success', 'Tingkat '.$updatedCount.' kelas berhasil diatur ke '.$tingkatLabel.'.');
    }

    /**
     * Remove the selected kelas records from storage.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['required', 'integer', 'distinct', 'exists:kelas,id'],
        ], [
            'kelas_ids.required' => 'Pilih minimal satu kelas terlebih dahulu.',
            'kelas_ids.min' => 'Pilih minimal satu kelas terlebih dahulu.',
        ]);

        $kelasIds = array_values(array_unique(array_map('intval', $validated['kelas_ids'])));
        $deletedCount = Kelas::query()->whereIn('id', $kelasIds)->delete();

        return redirect()
            ->route('admin.kelas.index', $this->redirectFilters($request))
            ->with('toast_success', $deletedCount.' kelas terpilih berhasil dihapus.');
    }

    /**
     * Remove all kelas records from storage.
     */
    public function destroyAll(): RedirectResponse
    {
        $total = Kelas::query()->count();

        if ($total === 0) {
            return redirect()
                ->route('admin.kelas.index')
                ->with('toast_error', 'Tidak ada data kelas untuk dihapus.');
        }

        Kelas::query()->delete();

        return redirect()
            ->route('admin.kelas.index')
            ->with('toast_success', 'Seluruh data kelas ('.$total.' kelas) berhasil dihapus.');
    }

    /**
     * Show the printable QR code to be posted in this classroom.
     */
    public function qr(Kelas $kelas): View
    {
        $kelas->load('tingkat:id,nama_tingkat,kode_tingkat');

        return view('admin.kelas.qr', [
            'kelas' => $kelas,
            'payload' => $this->qrKelas->payload($kelas),
            'qrDataUri' => $this->qrKelas->qrDataUri($kelas),
            'profilSekolah' => SchoolProfile::current(),
        ]);
    }

    /**
     * Download a clean A5 PDF containing only the classroom QR card (no browser chrome).
     */
    public function qrPdf(Kelas $kelas): Response
    {
        $kelas->load('tingkat:id,nama_tingkat,kode_tingkat');
        $profil = SchoolProfile::current();

        return Pdf::loadView('admin.kelas.qr_pdf', [
            'kelas' => $kelas,
            'payload' => $this->qrKelas->payload($kelas),
            'matrix' => $this->qrKelas->qrMatrix($kelas),
            'logoBase64' => $profil?->logoDataUri(),
        ])->setPaper('a5', 'portrait')
            ->download('qr-kelas-'.Str::slug($kelas->nama_kelas).'-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * Rotate the classroom QR token so the previous printed QR becomes invalid.
     */
    public function resetQr(Kelas $kelas): RedirectResponse
    {
        $this->qrKelas->resetToken($kelas);

        return redirect()
            ->route('admin.kelas.qr', $kelas)
            ->with('toast_success', 'QR kelas berhasil diperbarui. QR lama tidak lagi berlaku.');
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
