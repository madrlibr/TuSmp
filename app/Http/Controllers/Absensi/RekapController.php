<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\SchoolProfile;
use App\Models\TahunAjaran;
use App\Models\Tingkat;
use App\Services\Absensi\RekapService;
use App\Support\StudentSpreadsheetHelper;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RekapController extends Controller
{
    public function __construct(
        private readonly RekapService $rekapService,
    ) {}

    /**
     * Display the attendance recap with filters.
     */
    public function index(Request $request): View
    {
        $filters = $request->only([
            'tahun_ajaran_id',
            'semester',
            'tingkat_id',
            'kelas_id',
            'tanggal_mulai',
            'tanggal_selesai',
            'status',
        ]);

        return view('absensi.admin.rekap', [
            'rekap' => $this->rekapService->ringkasan($filters),
            'filters' => $filters,
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
            'tingkats' => Tingkat::query()->select(['id', 'kode_tingkat', 'nama_tingkat'])->orderBy('kode_tingkat')->get(),
            'kelas' => Kelas::query()->select(['id', 'nama_kelas', 'tingkat_id'])->orderBy('nama_kelas')->get(),
        ]);
    }

    /**
     * Export the filtered recap as PDF with school header and signature.
     */
    public function exportPdf(Request $request)
    {
        $filters = $request->only([
            'tahun_ajaran_id',
            'semester',
            'tingkat_id',
            'kelas_id',
            'tanggal_mulai',
            'tanggal_selesai',
            'status',
        ]);

        $pdf = PDF::loadView('absensi.admin.rekap_pdf', [
            'rekap' => $this->rekapService->ringkasan($filters),
            'filters' => $filters,
            'sekolah' => [
                'nama' => (string) config('school.name'),
                'alamat' => (string) config('school.address'),
                'npsn' => (string) config('school.npsn'),
            ],
            'kepalaSekolah' => SchoolProfile::current()?->principal_name ?? '........................',
        ])->setPaper('a4', 'landscape');

        return $pdf->download('rekap-absensi-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * Export the filtered recap as XLSX using the existing native writer.
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only([
            'tahun_ajaran_id',
            'semester',
            'tingkat_id',
            'kelas_id',
            'tanggal_mulai',
            'tanggal_selesai',
            'status',
        ]);

        $rekap = $this->rekapService->ringkasan($filters);
        $periode = trim(
            (string) ($filters['tanggal_mulai'] ?? '')
            .' s.d. '.(string) ($filters['tanggal_selesai'] ?? '')
        );

        $rows = [
            [(string) config('school.name')],
            [(string) config('school.address')],
            ['NPSN: '.(string) config('school.npsn')],
            [],
            ['REKAP ABSENSI'],
            [trim($periode) === 's.d.' ? 'Periode: Semua tanggal' : 'Periode: '.$periode],
            [],
            ['No', 'Tanggal', 'NISN', 'Nama', 'Rombel', 'Tingkat', 'Mode', 'Status', 'Keterangan'],
        ];

        $nomor = 1;

        foreach ($rekap['baris'] as $item) {
            $rows[] = [
                (string) $nomor++,
                $item->tanggal->translatedFormat('d F Y'),
                (string) ($item->student?->nisn ?? '-'),
                (string) ($item->student?->nama ?? $item->guru?->name ?? '-'),
                (string) ($item->student?->kelas?->nama_kelas ?? '-'),
                (string) ($item->student?->kelas?->tingkat?->kode_tingkat ?? '-'),
                ucfirst($item->mode),
                ucfirst($item->status),
                (string) ($item->keterangan ?? ''),
            ];
        }

        $rows[] = [];
        $rows[] = ['RINGKASAN'];
        $rows[] = ['Hadir', 'Terlambat', 'Sakit', 'Izin', 'Alpa'];
        $rows[] = [
            (string) $rekap['sekolah']['counts'][Absensi::STATUS_HADIR],
            (string) $rekap['sekolah']['counts']['terlambat'],
            (string) $rekap['sekolah']['counts']['sakit'],
            (string) $rekap['sekolah']['counts']['izin'],
            (string) $rekap['sekolah']['counts']['alpa'],
        ];
        $rows[] = ['Total', (string) $rekap['sekolah']['total'], 'Kehadiran', $rekap['sekolah']['persentase'].'%'];
        $rows[] = [];
        $rows[] = ['Mengetahui,'];
        $rows[] = ['Kepala Sekolah'];
        $rows[] = [];
        $rows[] = [];
        $rows[] = [(string) (SchoolProfile::current()?->principal_name ?? '........................')];

        $path = StudentSpreadsheetHelper::createXlsxFile($rows, 7);

        return response()->download(
            $path,
            'rekap-absensi-'.now()->format('Ymd-His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }
}
