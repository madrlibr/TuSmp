<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\ImportAbsensiRequest;
use App\Models\TahunAjaran;
use App\Services\Absensi\AbsensiImportService;
use App\Support\StudentSpreadsheetHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImportAbsensiController extends Controller
{
    public function __construct(
        private readonly AbsensiImportService $service,
    ) {}

    /**
     * Show the import form and recent import history.
     */
    public function index(): View
    {
        return view('absensi.admin.import', [
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
        ]);
    }

    /**
     * Store imported attendance rows.
     */
    public function store(ImportAbsensiRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $hasil = $this->service->impor(
            $request->file('file'),
            ! empty($validated['tahun_ajaran_id']) ? (int) $validated['tahun_ajaran_id'] : null,
            $request->user()->id
        );

        return back()->with(
            'toast_success',
            'Impor selesai: '.$hasil['jumlah_berhasil'].' berhasil, '.$hasil['jumlah_gagal'].' gagal.'
        );
    }

    /**
     * Download the XLSX import template.
     */
    public function template(): BinaryFileResponse
    {
        $path = StudentSpreadsheetHelper::createXlsxFile([
            ['nisn', 'tanggal', 'mode', 'waktu', 'status', 'keterangan'],
            ['0135482910', '2026-12-14', 'masuk', '07:00', 'hadir', 'Contoh'],
            ['0135482910', '2026-12-15', 'pulang', '15:10', 'hadir', ''],
        ]);

        return response()->download($path, 'template-impor-absensi.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
