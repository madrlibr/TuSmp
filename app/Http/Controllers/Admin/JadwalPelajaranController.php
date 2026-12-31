<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuruPengajar;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\SchoolProfile;
use App\Models\TahunAjaran;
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
     * Display the full interactive timetable matrix with teacher code legend and conflict highlighting.
     */
    public function index(Request $request): View
    {
        $hariFilter = strtolower(trim((string) $request->query('hari', '')));
        $tingkatId = trim((string) $request->query('tingkat_id', ''));
        $kelasList = $this->service->kelasList($tingkatId);
        $tingkatGroups = $this->service->groupedKelasByTingkat($kelasList);

        $hariList = in_array($hariFilter, JamPelajaran::HARI_ORDER, true)
            ? [$hariFilter]
            : JamPelajaran::HARI_ORDER;

        $matrix = $this->service->buildMatrixData($hariList, $kelasList);

        $guruPengajarList = GuruPengajar::query()
            ->with([
                'guru:id,nama_lengkap,gelar',
                'mataPelajaran:id,kode_pelajaran,nama_mata_pelajaran',
            ])
            ->orderByRaw('LENGTH(kode_guru), kode_guru')
            ->get();

        $linkedMapelIds = $guruPengajarList->pluck('mata_pelajaran_id')->unique()->all();

        $pickerItems = $guruPengajarList->map(static function (GuruPengajar $gp): array {
            return [
                'type' => 'guru_pengajar',
                'guru_pengajar_id' => (int) $gp->id,
                'mata_pelajaran_id' => (int) $gp->mata_pelajaran_id,
                'guru_id' => (int) $gp->guru_id,
                'kode_guru' => (string) $gp->kode_guru,
                'display_code' => (string) $gp->kode_guru,
                'nama_guru' => (string) ($gp->guru?->nama_gelar ?? ''),
                'kode_mapel' => (string) ($gp->mataPelajaran?->kode_pelajaran ?? ''),
                'nama_mapel' => (string) ($gp->mataPelajaran?->nama_mata_pelajaran ?? ''),
                'teacher_key' => 'g-'.$gp->guru_id,
            ];
        })->values()->all();

        $standaloneMapels = MataPelajaran::query()
            ->select(['id', 'kode_pelajaran', 'nama_mata_pelajaran', 'guru_id', 'status'])
            ->with(['guru:id,nama_lengkap,gelar'])
            ->whereNotIn('id', $linkedMapelIds ?: [0])
            ->orderBy('kode_pelajaran')
            ->orderBy('id')
            ->get();

        foreach ($standaloneMapels as $mapel) {
            $pickerItems[] = [
                'type' => 'mapel',
                'guru_pengajar_id' => null,
                'mata_pelajaran_id' => (int) $mapel->id,
                'guru_id' => $mapel->guru_id ? (int) $mapel->guru_id : null,
                'kode_guru' => '',
                'display_code' => (string) ($mapel->kode_pelajaran ?? '?'),
                'nama_guru' => (string) ($mapel->guru?->nama_gelar ?? ''),
                'kode_mapel' => (string) ($mapel->kode_pelajaran ?? ''),
                'nama_mapel' => (string) ($mapel->nama_mata_pelajaran ?? ''),
                'teacher_key' => $mapel->guru_id ? 'g-'.$mapel->guru_id : '',
            ];
        }

        $schoolProfile = SchoolProfile::current();
        $tahunAjaranAktif = TahunAjaran::query()->where('is_active', true)->first();

        return view('admin.jadwal-pelajaran.index', [
            'hariFilter' => in_array($hariFilter, JamPelajaran::HARI_ORDER, true) ? $hariFilter : '',
            'hariOptions' => JamPelajaran::HARI_OPTIONS,
            'tingkats' => $this->tingkatOptions(),
            'selectedTingkatId' => $tingkatId,
            'kelasList' => $kelasList,
            'tingkatGroups' => $tingkatGroups,
            'matrixDays' => $matrix['days'],
            'conflictKeys' => $matrix['conflict_keys'],
            'conflictCount' => $matrix['conflict_count'],
            'guruPengajarList' => $guruPengajarList,
            'pickerItems' => $pickerItems,
            'schoolProfile' => $schoolProfile,
            'tahunAjaranAktif' => $tahunAjaranAktif,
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
            'guru_pengajar_id' => ['nullable', 'integer', 'exists:guru_pengajar,id'],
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

        $guruPengajar = ! empty($validated['guru_pengajar_id'])
            ? GuruPengajar::query()->with(['guru:id,nama_lengkap,gelar', 'mataPelajaran:id,kode_pelajaran,nama_mata_pelajaran'])->find($validated['guru_pengajar_id'])
            : null;

        $mataPelajaranId = $guruPengajar?->mata_pelajaran_id ?? ($validated['mata_pelajaran_id'] ?? null);

        if (empty($mataPelajaranId)) {
            JadwalPelajaran::query()
                ->where('hari', $validated['hari'])
                ->where('kelas_id', $validated['kelas_id'])
                ->where('jam_pelajaran_id', $validated['jam_pelajaran_id'])
                ->delete();

            $message = 'Mata pelajaran pada sel jadwal berhasil dikosongkan.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'cell' => null,
                    'mata_pelajaran' => null,
                ]);
            }

            return redirect()
                ->route('admin.jadwal-pelajaran.index', $redirectParams)
                ->with('toast_success', $message);
        }

        $entry = JadwalPelajaran::query()->updateOrCreate(
            [
                'hari' => $validated['hari'],
                'kelas_id' => $validated['kelas_id'],
                'jam_pelajaran_id' => $validated['jam_pelajaran_id'],
            ],
            [
                'mata_pelajaran_id' => $mataPelajaranId,
                'guru_pengajar_id' => $guruPengajar?->id,
            ]
        );

        $message = 'Jadwal pelajaran berhasil disimpan.';

        if ($request->expectsJson()) {
            $mapel = $guruPengajar?->mataPelajaran ?? MataPelajaran::query()
                ->with(['guru:id,nama_lengkap,gelar,nuptk,nip'])
                ->find($mataPelajaranId);

            $guru = $guruPengajar?->guru ?? $mapel?->guru;
            $teacherKey = '';
            if ($guruPengajar?->guru_id) {
                $teacherKey = 'g-'.$guruPengajar->guru_id;
            } elseif ($mapel?->guru_id) {
                $teacherKey = 'g-'.$mapel->guru_id;
            } elseif ($guruPengajar) {
                $teacherKey = 'gp-'.$guruPengajar->id;
            }

            $displayCode = $guruPengajar?->kode_guru ?: ($mapel?->kode_pelajaran ?? '?');

            return response()->json([
                'message' => $message,
                'cell' => [
                    'id' => (int) $entry->id,
                    'hari' => (string) $entry->hari,
                    'jam_pelajaran_id' => (int) $entry->jam_pelajaran_id,
                    'kelas_id' => (int) $entry->kelas_id,
                    'guru_pengajar_id' => $guruPengajar?->id ? (int) $guruPengajar->id : null,
                    'mata_pelajaran_id' => $mapel?->id ? (int) $mapel->id : null,
                    'kode_guru' => (string) ($guruPengajar?->kode_guru ?? ''),
                    'kode_mapel' => (string) ($mapel?->kode_pelajaran ?? ''),
                    'nama_mapel' => (string) ($mapel?->nama_mata_pelajaran ?? ''),
                    'nama_guru' => (string) ($guru?->nama_gelar ?? ''),
                    'display_code' => (string) $displayCode,
                    'teacher_key' => $teacherKey,
                ],
                'mata_pelajaran' => [
                    'id' => (int) $mapel->id,
                    'kode' => (string) ($mapel->kode_pelajaran ?? ''),
                    'nama' => (string) ($mapel->nama_mata_pelajaran ?? ''),
                    'guru' => $guru?->nama_gelar ?? '',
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
     * Download the colored timetable PDF matching the on-screen matrix layout.
     */
    public function exportPdf(Request $request): Response
    {
        $hariParam = strtolower(trim((string) $request->query('hari', '')));
        $semua = $request->boolean('semua', $hariParam === '');
        $tingkatId = trim((string) $request->query('tingkat_id', ''));
        $kelasList = $this->service->kelasList($tingkatId);
        $tingkatGroups = $this->service->groupedKelasByTingkat($kelasList);

        $hariList = $semua || ! in_array($hariParam, JamPelajaran::HARI_ORDER, true)
            ? JamPelajaran::HARI_ORDER
            : [$hariParam];

        $matrix = $this->service->buildMatrixData($hariList, $kelasList);
        $guruPengajarList = GuruPengajar::query()
            ->with(['guru:id,nama_lengkap,gelar', 'mataPelajaran:id,kode_pelajaran,nama_mata_pelajaran'])
            ->orderByRaw('LENGTH(kode_guru), kode_guru')
            ->get();

        $schoolProfile = SchoolProfile::current();
        $tahunAjaranAktif = TahunAjaran::query()->where('is_active', true)->first();

        $judul = $semua
            ? 'Jadwal Proses Belajar Mengajar'
            : 'Jadwal Pelajaran Hari '.(JamPelajaran::HARI_OPTIONS[$hariParam] ?? ucfirst($hariParam));

        $pdf = PDF::loadView('admin.jadwal-pelajaran.pdf', [
            'days' => $matrix['days'],
            'conflictKeys' => $matrix['conflict_keys'],
            'kelasList' => $kelasList,
            'tingkatGroups' => $tingkatGroups,
            'guruPengajarList' => $guruPengajarList,
            'schoolProfile' => $schoolProfile,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'judul' => $judul,
        ])->setPaper('a4', 'landscape');

        $filename = $semua
            ? 'jadwal-pelajaran-semua-hari-'.now()->format('Ymd-His').'.pdf'
            : 'jadwal-pelajaran-'.$hariParam.'-'.now()->format('Ymd-His').'.pdf';

        return $pdf->stream($filename);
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
