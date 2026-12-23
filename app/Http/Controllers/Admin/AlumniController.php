<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlumniController extends Controller
{
    /**
     * Display a searchable and filterable list of alumni.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $tahunLulus = (string) $request->query('tahun_lulus', '');

        $alumnis = Alumni::query()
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

        $tahunList = Alumni::query()
            ->select('tahun_lulus')
            ->distinct()
            ->orderByDesc('tahun_lulus')
            ->pluck('tahun_lulus');

        return view('admin.alumni.index', [
            'alumnis' => $alumnis,
            'tahunList' => $tahunList,
            'search' => $search,
            'selectedTahun' => $tahunLulus,
            'totalAlumni' => Alumni::query()->count(),
        ]);
    }

    /**
     * Show the archived detail of one alumnus.
     */
    public function show(Alumni $alumni): View
    {
        return view('admin.alumni.show', [
            'alumni' => $alumni,
            'data' => (array) ($alumni->data ?? []),
        ]);
    }
}
