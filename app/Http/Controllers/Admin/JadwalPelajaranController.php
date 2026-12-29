<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Tingkat;
use App\Services\Akademik\JadwalPelajaranService;
use App\Support\StudentSpreadsheetHelper;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class JadwalPelajaranController extends Controller
{
    public function __construct(
        private readonly JadwalPelajaranService $service,
    ) {}

    /**
     * Display the timetable grid for the selected day and class filter.
     */
    public function index(Request $request): View
    {
        $hari = $this->service->resolveIndexHari($request->query('hari'));
        $tingkatId = trim((string) $request->query('tingkat_id', ''));
        $kelasList = $this->service->kelasList($tingkatId);
        $jamList = $this->service->jamListForHari($hari);
        $scheduleMap = $this->service->scheduleMap($hari, $kelasList, $jamList);

        $mapels = MataPelajaran::query()
            ->select(['id', 'kode_pelajaran', 'nama_mata_pelajaran', 'guru_id', 'status'])
            ->with(['guru:id,nama_lengkap,gelar,nuptk,nip'])
            ->orderBy('nama_mata_pelajaran')
            ->orderBy('id')
            ->get();

        $mapelPickerData = $mapels
            ->map(static fn (MataPelajaran $mapel): array => [
                'id' => (int) $mapel->id,
                'kode' => (string) ($mapel->kode_pelajaran ?? ''),
                'nama' => (string) ($mapel->nama_mata_pelajaran ?? ''),
                'guru' => $mapel->guru?->nama_gelar ?? '',
                'nuptk' => (string) ($mapel->guru?->nuptk ?? ''),
                'nip' => (string) ($mapel->guru?->nip ?? ''),
                'aktif' => $mapel->status === MataPelajaran::STATUS_AKTIF,
            ])
            ->values()
            ->all();

        return view('admin.jadwal-pelajaran.index', [
            'hari' => $hari,
            'labelHari' => JamPelajaran::HARI_OPTIONS[$hari] ?? ucfirst($hari),
            'todayHari' => $this->service->todayHari(),
            'hariOptions' => JamPelajaran::HARI_OPTIONS,
            'tingkats' => $this->tingkatOptions(),
            'selectedTingkatId' => $tingkatId,
            'kelasList' => $kelasList,
            'jamList' => $jamList,
            'scheduleMap' => $scheduleMap,
            'mapelPickerData' => $mapelPickerData,
        ]);
    }

    /**
     * Show the separate page for assigning a subject to one timetable cell.
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $hari = $this->service->resolveHari($request->query('hari'));
        $kelasId = (int) $request->query('kelas_id', 0);
        $jamId = (int) $request->query('jam_pelajaran_id', 0);
        $tingkatId = trim((string) $request->query('tingkat_id', ''));

        $kelas = Kelas::query()->with(['tingkat:id,kode_tingkat,nama_tingkat'])->findOrFail($kelasId);
        $jam = JamPelajaran::query()->findOrFail($jamId);

        if ($jam->tipe === JamPelajaran::TIPE_ISTIRAHAT) {
            return redirect()
                ->route('admin.jadwal-pelajaran.index', array_filter([
                    'hari' => $hari,
                    'tingkat_id' => $tingkatId !== '' ? $tingkatId : null,
                ], fn ($value) => filled($value)))
                ->with('toast_error', 'Baris istirahat tidak dapat diisi mata pelajaran.');
        }

        if (! in_array($hari, $jam->hariList(), true)) {
            return redirect()
                ->route('admin.jadwal-pelajaran.index', array_filter([
                    'hari' => $hari,
                    'tingkat_id' => $tingkatId !== '' ? $tingkatId : null,
                ], fn ($value) => filled($value)))
                ->with('toast_error', 'Jam pelajaran ini tidak berlaku pada hari yang dipilih.');
        }

        $existing = JadwalPelajaran::query()
            ->where('hari', $hari)
            ->where('kelas_id', $kelas->id)
            ->where('jam_pelajaran_id', $jam->id)
            ->first();

        $mapels = MataPelajaran::query()
            ->select(['id', 'kode_pelajaran', 'nama_mata_pelajaran', 'status'])
            ->orderBy('nama_mata_pelajaran')
            ->orderBy('id')
            ->get();

        return view('admin.jadwal-pelajaran.edit', [
            'hari' => $hari,
            'labelHari' => JamPelajaran::HARI_OPTIONS[$hari] ?? ucfirst($hari),
            'kelas' => $kelas,
            'jam' => $jam,
            'existing' => $existing,
            'mapels' => $mapels,
            'selectedTingkatId' => $tingkatId,
        ]);
    }

    /**
     * Save or clear one timetable cell. Returns JSON for inline picker requests.
     */
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'hari' => ['required', Rule::in(JamPelajaran::HARI_ORDER)],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'jam_pelajaran_id' => ['required', 'integer', 'exists:jam_pelajaran,id'],
            'mata_pelajaran_id' => ['nullable', 'integer', 'exists:mata_pelajaran,id'],
            'tingkat_id' => ['nullable', 'string', 'max:20'],
        ], [
            'hari.required' => 'Hari wajib dipilih.',
            'hari.in' => 'Hari tidak valid.',
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'kelas_id.exists' => 'Kelas tidak ditemukan.',
            'jam_pelajaran_id.required' => 'Jam pelajaran wajib dipilih.',
            'jam_pelajaran_id.exists' => 'Jam pelajaran tidak ditemukan.',
            'mata_pelajaran_id.exists' => 'Mata pelajaran tidak ditemukan.',
        ]);

        $jam = JamPelajaran::query()->findOrFail($validated['jam_pelajaran_id']);

        if ($jam->tipe === JamPelajaran::TIPE_ISTIRAHAT) {
            $message = 'Baris istirahat tidak dapat diisi mata pelajaran.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['mata_pelajaran_id' => $message]);
        }

        if (! in_array($validated['hari'], $jam->hariList(), true)) {
            $message = 'Jam pelajaran ini tidak berlaku pada hari yang dipilih.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['hari' => $message]);
        }

        $redirectParams = array_filter([
            'hari' => $validated['hari'],
            'tingkat_id' => filled($validated['tingkat_id'] ?? null) ? $validated['tingkat_id'] : null,
        ], fn ($value) => filled($value));

        if (empty($validated['mata_pelajaran_id'])) {
            JadwalPelajaran::query()
                ->where('hari', $validated['hari'])
                ->where('kelas_id', $validated['kelas_id'])
                ->where('jam_pelajaran_id', $validated['jam_pelajaran_id'])
                ->delete();

            $message = 'Mata pelajaran pada sel jadwal berhasil dikosongkan.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'mata_pelajaran' => null,
                ]);
            }

            return redirect()
                ->route('admin.jadwal-pelajaran.index', $redirectParams)
                ->with('toast_success', $message);
        }

        JadwalPelajaran::query()->updateOrCreate(
            [
                'hari' => $validated['hari'],
                'kelas_id' => $validated['kelas_id'],
                'jam_pelajaran_id' => $validated['jam_pelajaran_id'],
            ],
            [
                'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
            ]
        );

        $message = 'Jadwal pelajaran berhasil disimpan.';

        if ($request->expectsJson()) {
            $mapel = MataPelajaran::query()
                ->with(['guru:id,nama_lengkap,gelar,nuptk,nip'])
                ->find($validated['mata_pelajaran_id']);

            return response()->json([
                'message' => $message,
                'mata_pelajaran' => [
                    'id' => (int) $mapel->id,
                    'kode' => (string) ($mapel->kode_pelajaran ?? ''),
                    'nama' => (string) ($mapel->nama_mata_pelajaran ?? ''),
                    'guru' => $mapel->guru?->nama_gelar ?? '',
                    'nuptk' => (string) ($mapel->guru?->nuptk ?? ''),
                    'nip' => (string) ($mapel->guru?->nip ?? ''),
                ],
            ]);
        }

        return redirect()
            ->route('admin.jadwal-pelajaran.index', $redirectParams)
            ->with('toast_success', $message);
    }

    /**
     * Clear all timetable cells in one time slot row for a day.
     */
    public function clearRow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hari' => ['required', Rule::in(JamPelajaran::HARI_ORDER)],
            'jam_pelajaran_id' => ['required', 'integer', 'exists:jam_pelajaran,id'],
            'tingkat_id' => ['nullable', 'string', 'max:20'],
        ], [
            'hari.required' => 'Hari wajib dipilih.',
            'hari.in' => 'Hari tidak valid.',
            'jam_pelajaran_id.required' => 'Jam pelajaran wajib dipilih.',
            'jam_pelajaran_id.exists' => 'Jam pelajaran tidak ditemukan.',
        ]);

        $deleted = JadwalPelajaran::query()
            ->where('hari', $validated['hari'])
            ->where('jam_pelajaran_id', $validated['jam_pelajaran_id'])
            ->delete();

        $redirectParams = array_filter([
            'hari' => $validated['hari'],
            'tingkat_id' => filled($validated['tingkat_id'] ?? null) ? $validated['tingkat_id'] : null,
        ], fn ($value) => filled($value));

        if ($deleted === 0) {
            return redirect()
                ->route('admin.jadwal-pelajaran.index', $redirectParams)
                ->with('toast_error', 'Tidak ada mata pelajaran pada baris tersebut untuk dikosongkan.');
        }

        return redirect()
            ->route('admin.jadwal-pelajaran.index', $redirectParams)
            ->with('toast_success', $deleted.' mata pelajaran pada baris tersebut berhasil dikosongkan.');
    }

    /**
     * Show the dedicated export page with scope and format options.
     */
    public function exportPage(Request $request): View
    {
        $hari = $this->service->resolveHari($request->query('hari'));
        $tingkatId = trim((string) $request->query('tingkat_id', ''));
        $kelasList = $this->service->kelasList($tingkatId);

        $singleDays = $this->service->buildExportDays([$hari], $kelasList);
        $allDays = $this->service->buildExportDays(JamPelajaran::HARI_ORDER, $kelasList);

        return view('admin.jadwal-pelajaran.export', [
            'hari' => $hari,
            'labelHari' => JamPelajaran::HARI_OPTIONS[$hari] ?? ucfirst($hari),
            'hariOptions' => JamPelajaran::HARI_OPTIONS,
            'tingkats' => $this->tingkatOptions(),
            'selectedTingkatId' => $tingkatId,
            'kelasList' => $kelasList,
            'singleDays' => $singleDays,
            'allDays' => $allDays,
        ]);
    }

    /**
     * Download the timetable PDF for one day or all days.
     */
    public function exportPdf(Request $request): Response
    {
        $semua = $request->boolean('semua');
        $hari = $this->service->resolveHari($request->query('hari'));
        $tingkatId = trim((string) $request->query('tingkat_id', ''));
        $kelasList = $this->service->kelasList($tingkatId);
        $hariList = $semua ? JamPelajaran::HARI_ORDER : [$hari];
        $days = $this->service->buildExportDays($hariList, $kelasList);
        $labelHari = JamPelajaran::HARI_OPTIONS[$hari] ?? ucfirst($hari);

        $pdf = PDF::loadView('admin.jadwal-pelajaran.pdf', [
            'days' => $days,
            'kelasList' => $kelasList,
            'judul' => $semua
                ? 'Jadwal Pelajaran Semua Hari'
                : 'Jadwal Pelajaran Hari '.$labelHari,
            'hariAktif' => $labelHari,
        ])->setPaper('a4', 'landscape');

        $filename = $semua
            ? 'jadwal-pelajaran-semua-hari-'.now()->format('Ymd-His').'.pdf'
            : 'jadwal-pelajaran-'.$hari.'-'.now()->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Download the timetable XLSX for one day or all days.
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $semua = $request->boolean('semua');
        $hari = $this->service->resolveHari($request->query('hari'));
        $tingkatId = trim((string) $request->query('tingkat_id', ''));
        $kelasList = $this->service->kelasList($tingkatId);
        $hariList = $semua ? JamPelajaran::HARI_ORDER : [$hari];
        $days = $this->service->buildExportDays($hariList, $kelasList);
        $rows = $this->service->buildExcelRows($days, $kelasList);

        $path = StudentSpreadsheetHelper::createXlsxFile($rows);
        $filename = $semua
            ? 'jadwal-pelajaran-semua-hari-'.now()->format('Y-m-d').'.xlsx'
            : 'jadwal-pelajaran-'.$hari.'-'.now()->format('Y-m-d').'.xlsx';

        return response()
            ->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Get tingkat options ordered by kode.
     */
    private function tingkatOptions()
    {
        return Tingkat::query()
            ->select(['id', 'kode_tingkat', 'nama_tingkat'])
            ->orderBy('kode_tingkat')
            ->orderBy('id')
            ->get();
    }
}
