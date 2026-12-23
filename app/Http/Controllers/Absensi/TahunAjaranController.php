<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\TahunAjaranRequest;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TahunAjaranController extends Controller
{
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

        if (! empty($validated['is_active'])) {
            TahunAjaran::where('is_active', true)->update(['is_active' => false]);
        }

        TahunAjaran::create($validated);

        return redirect()
            ->route('admin.tahun-ajaran.index')
            ->with('toast_success', 'Tahun ajaran baru berhasil ditambahkan.');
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

        if (! empty($validated['is_active'])) {
            TahunAjaran::where('is_active', true)
                ->whereKeyNot($tahunAjaran->id)
                ->update(['is_active' => false]);
        }

        $tahunAjaran->update($validated);

        return redirect()
            ->route('admin.tahun-ajaran.index')
            ->with('toast_success', 'Data tahun ajaran berhasil diperbarui.');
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

        $tahunAjaran->delete();

        return redirect()
            ->route('admin.tahun-ajaran.index')
            ->with('toast_success', 'Tahun ajaran berhasil dihapus.');
    }
}
