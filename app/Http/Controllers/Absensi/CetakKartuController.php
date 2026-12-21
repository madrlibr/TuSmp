<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Tingkat;
use App\Services\Absensi\KartuSiswaService;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CetakKartuController extends Controller
{
    public function __construct(
        private readonly KartuSiswaService $service,
    ) {}

    public function index(Request $request): View
    {
        $tingkatId = (string) $request->query('tingkat_id', '');
        $kelasId = (string) $request->query('kelas_id', '');
        $q = trim((string) $request->query('q', ''));

        $siswas = Student::query()
            ->with(['kelas.tingkat', 'user'])
            ->when($tingkatId !== '', fn ($query) => $query->whereHas('kelas', fn ($sub) => $sub->where('tingkat_id', $tingkatId)))
            ->when($kelasId !== '', fn ($query) => $query->where('kelas_id', $kelasId))
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('nama', 'like', '%'.$q.'%')
                ->orWhere('nisn', 'like', '%'.$q.'%')))
            ->orderBy('nama')
            ->get();

        return view('absensi.admin.kartu_index', [
            'siswas' => $siswas,
            'tingkats' => Tingkat::query()->orderBy('nama_tingkat')->get(['id', 'nama_tingkat']),
            'kelases' => Kelas::query()->orderBy('nama_kelas')->get(['id', 'nama_kelas', 'tingkat_id']),
            'tingkatId' => $tingkatId,
            'kelasId' => $kelasId,
            'q' => $q,
        ]);
    }

    public function preview(Request $request): View
    {
        $cards = $this->cards($request);

        return view('absensi.admin.kartu_pratinjau', [
            'cards' => $cards,
        ]);
    }

    public function pdf(Request $request): Response
    {
        $validated = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1', 'max:200'],
            'siswa_ids.*' => ['integer', 'exists:students,id'],
            'sisi' => ['nullable', 'in:depan,belakang'],
        ]);

        $sisi = $validated['sisi'] ?? 'depan';
        $pdf = PDF::loadView('absensi.admin.kartu_pdf', [
            'cards' => $this->service->buildCards(
                Student::query()->with(['kelas.tingkat', 'user'])->whereIn('id', $validated['siswa_ids'])->orderBy('nama')->get()
            ),
            'sisi' => $sisi,
            'profil' => SchoolProfile::current(),
        ]);

        if ($sisi === 'depan') {
            $pdf->setPaper([0, 0, 141.73, 226.77], 'portrait');
        } else {
            $pdf->setPaper([0, 0, 226.77, 141.73], 'landscape');
        }

        return $pdf->download('kartu-siswa-'.$sisi.'-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function cards(Request $request): Collection
    {
        $validated = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1', 'max:200'],
            'siswa_ids.*' => ['integer', 'exists:students,id'],
        ]);

        return $this->service->buildCards(
            Student::query()->with(['kelas.tingkat', 'user'])->whereIn('id', $validated['siswa_ids'])->orderBy('nama')->get()
        );
    }
}
