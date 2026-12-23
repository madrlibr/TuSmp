<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\TahunAjaranRequest;
use App\Models\TahunAjaran;
use App\Services\Akademik\AcademicYearService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TahunAjaranController extends Controller
{
    public function __construct(private readonly AcademicYearService $academicYear) {}

    /**
     * Display a paginated and searchable list of academic years.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $tahunAjarans = TahunAjaran::query()
            ->select(['id', 'nama', 'semester', 'tanggal_mulai', 'tanggal_selesai', 'is_active'])
            ->withCount('jadwalHarian')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('nama', 'like', '%'.$search.'%')
                        ->orWhere('semester', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('absensi.admin.tahun_ajaran.index', [
            'tahunAjarans' => $tahunAjarans,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new academic year.
     */
    public function create(): View
    {
        return view('absensi.admin.tahun_ajaran.create');
    }

    /**
     * Store a newly created academic year.
     */
    public function store(TahunAjaranRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tahunAjaran = DB::transaction(function () use ($validated): TahunAjaran {
            if (! empty($validated['is_active'])) {
                TahunAjaran::where('is_active', true)->update(['is_active' => false]);
            }

            $tahunAjaran = TahunAjaran::create($validated);

            if ($tahunAjaran->is_active) {
                $this->academicYear->syncProjection($tahunAjaran);
            }

            return $tahunAjaran;
        });

        return redirect()
            ->route('admin.tahun-ajaran.index')
            ->with('toast_success', $tahunAjaran->is_active
                ? 'Tahun ajaran baru berhasil ditambahkan dan diaktifkan.'
                : 'Tahun ajaran baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified academic year.
     */
    public function edit(TahunAjaran $tahunAjaran): View
    {
        return view('absensi.admin.tahun_ajaran.edit', [
            'tahunAjaran' => $tahunAjaran,
        ]);
    }

    /**
     * Update the specified academic year.
     */
    public function update(TahunAjaranRequest $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $tahunAjaran): void {
            if (! empty($validated['is_active'])) {
                TahunAjaran::where('is_active', true)
                    ->whereKeyNot($tahunAjaran->id)
                    ->update(['is_active' => false]);
            }

            $tahunAjaran->update($validated);

            if ($tahunAjaran->is_active) {
                $this->academicYear->syncProjection($tahunAjaran);
            }
        });

        return redirect()
            ->route('admin.tahun-ajaran.index')
            ->with('toast_success', $tahunAjaran->is_active
                ? 'Data tahun ajaran berhasil diperbarui dan diaktifkan.'
                : 'Data tahun ajaran berhasil diperbarui.');
    }

    /**
     * Remove the specified academic year when it has no daily schedule.
     */
    public function destroy(TahunAjaran $tahunAjaran): RedirectResponse
    {
        if ($tahunAjaran->jadwalHarian()->exists()) {
            return redirect()
                ->route('admin.tahun-ajaran.index')
                ->with('toast_error', 'Tahun ajaran tidak dapat dihapus karena masih memiliki jadwal harian.');
        }

        if ($tahunAjaran->enrollments()->exists()) {
            return redirect()
                ->route('admin.tahun-ajaran.index')
                ->with('toast_error', 'Tahun ajaran tidak dapat dihapus karena masih memiliki data siswa.');
        }

        $tahunAjaran->delete();

        return redirect()
            ->route('admin.tahun-ajaran.index')
            ->with('toast_success', 'Tahun ajaran berhasil dihapus.');
    }
}
