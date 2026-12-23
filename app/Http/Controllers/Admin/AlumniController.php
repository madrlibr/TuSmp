<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\TahunAjaran;
use App\Services\Akademik\AcademicYearService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlumniController extends Controller
{
    public function __construct(private readonly AcademicYearService $academicYear) {}

    /**
     * Display a searchable and filterable list of alumni visible for the active
     * academic year.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $tahunLulus = (string) $request->query('tahun_lulus', '');
        $baseQuery = $this->visibleAlumniQuery();

        $alumnis = (clone $baseQuery)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('nama', 'like', '%'.$search.'%')
                        ->orWhere('nisn', 'like', '%'.$search.'%')
                        ->orWhere('nik', 'like', '%'.$search.'%')
                        ->orWhere('nipd', 'like', '%'.$search.'%')
                        ->orWhere('kelas_terakhir', 'like', '%'.$search.'%');
                });
            })
            ->when($tahunLulus !== '' && ctype_digit($tahunLulus), function ($query) use ($tahunLulus): void {
                $query->where('tahun_lulus', (int) $tahunLulus);
            })
            ->orderByDesc('tahun_lulus')
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $tahunList = (clone $baseQuery)
            ->select('tahun_lulus')
            ->distinct()
            ->orderByDesc('tahun_lulus')
            ->pluck('tahun_lulus');

        return view('admin.alumni.index', [
            'alumnis' => $alumnis,
            'tahunList' => $tahunList,
            'search' => $search,
            'selectedTahun' => $tahunLulus,
            'totalAlumni' => (clone $baseQuery)->count(),
            'activeYear' => $this->academicYear->active(),
        ]);
    }

    /**
     * Show the archived detail of one alumnus.
     */
    public function show(Alumni $alumni): View
    {
        if (! $this->visibleAlumniQuery()->whereKey($alumni->getKey())->exists()) {
            abort(404);
        }

        return view('admin.alumni.show', [
            'alumni' => $alumni,
            'data' => (array) ($alumni->data ?? []),
        ]);
    }

    /**
     * Alumni whose graduation year is not later than the active academic year.
     * Alumni created for a future academic year (for example before switching
     * back to the previous year) stay hidden until that year is active again.
     */
    private function visibleAlumniQuery(): Builder
    {
        $query = Alumni::query();
        $activeYear = $this->academicYear->active();

        if (! $activeYear) {
            return $query;
        }

        $activeStart = $activeYear->academicYearStart();
        $visibleYearIds = TahunAjaran::query()
            ->get()
            ->filter(fn (TahunAjaran $tahun) => $tahun->academicYearStart() <= $activeStart)
            ->pluck('id')
            ->all();

        return $query->where(function (Builder $subQuery) use ($visibleYearIds): void {
            $subQuery->whereNull('tahun_ajaran_id');

            if ($visibleYearIds !== []) {
                $subQuery->orWhereIn('tahun_ajaran_id', $visibleYearIds);
            }
        });
    }
}
