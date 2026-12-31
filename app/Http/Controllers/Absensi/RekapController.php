<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\Kelas;
use App\Models\SchoolProfile;
use App\Models\TahunAjaran;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\Absensi\RekapService;
use App\Support\StudentSpreadsheetHelper;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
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
        $filters = $this->filters($request);

        $rekap = $this->rekapService->ringkasan($filters);

        $kelasPage = max(1, (int) $request->query('kelas_page', 1));
        $perKelas = $rekap['perKelas'];

        $rekap['perKelas'] = new LengthAwarePaginator(
            $perKelas->forPage($kelasPage, 15)->values()->all(),
            $perKelas->count(),
            15,
            $kelasPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $grafikHarian = $rekap['baris']
            ->groupBy(fn (Absensi $item): string => $item->tanggal->toDateString())
            ->map(function ($items, string $tanggal): array {
                $counts = [];

                foreach ($items as $item) {
                    $counts[$item->status] = ($counts[$item->status] ?? 0) + 1;
                }

                return [
                    'tanggal' => $tanggal,
                    'label' => Carbon::parse($tanggal)->translatedFormat('d M'),
                    'hadir' => $counts[Absensi::STATUS_HADIR] ?? 0,
                    'terlambat' => $counts[Absensi::STATUS_TERLAMBAT] ?? 0,
                    'sakit' => $counts[Absensi::STATUS_SAKIT] ?? 0,
                    'izin' => $counts[Absensi::STATUS_IZIN] ?? 0,
                    'alpa' => $counts[Absensi::STATUS_ALPA] ?? 0,
                ];
            })
            ->sortKeys()
            ->values()
            ->take(-14);

        return view('absensi.admin.rekap', [
            'rekap' => $rekap,
            'perSiswa' => $this->rekapService->perSiswa($filters),
            'grafikHarian' => $grafikHarian,
            'filters' => $filters,
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
            'tingkats' => Tingkat::query()->select(['id', 'kode_tingkat', 'nama_tingkat'])->orderBy('kode_tingkat')->get(),
            'kelas' => Kelas::query()->select(['id', 'nama_kelas', 'tingkat_id'])->orderBy('nama_kelas')->get(),
        ]);
    }

    /**
     * Show a printable preview of the recap before printing or downloading.
     */
    public function preview(Request $request): View
    {
        $filters = $this->filters($request);

        return view('absensi.admin.rekap_pratinjau', [
            'laporan' => $this->rekapService->laporan($filters),
            'filters' => $filters,
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
            'tingkats' => Tingkat::query()->select(['id', 'kode_tingkat', 'nama_tingkat'])->orderBy('kode_tingkat')->get(),
            'kelas' => Kelas::query()->select(['id', 'nama_kelas', 'tingkat_id'])->orderBy('nama_kelas')->get(),
            'preview' => true,
        ]);
    }

    /**
     * Show teacher attendance data without printing.
     */
    public function indexGuru(Request $request): View
    {
        $filters = $this->filters($request);

        return view('absensi.admin.rekap_guru', [
            'laporan' => $this->rekapService->laporanGuru($filters),
            'filters' => $filters,
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
            'slotBelumSelesai' => AbsensiGuruSlot::query()
                ->with(['user:id,name', 'kelas:id,nama_kelas', 'mataPelajaran:id,nama_mata_pelajaran', 'jamPelajaran:id,urutan'])
                ->where('status', AbsensiGuruSlot::STATUS_HADIR)
                ->whereNotNull('waktu_masuk')
                ->whereNull('waktu_selesai')
                ->whereDate('tanggal', '>=', Carbon::now('Asia/Jakarta')->subDays(7)->toDateString())
                ->orderByDesc('tanggal')
                ->orderBy('id')
                ->limit(30)
                ->get(),
        ]);
    }

    /**
     * Preview the teacher attendance report.
     */
    public function previewGuru(Request $request): View
    {
        $filters = $this->filters($request);

        return view('absensi.admin.rekap_guru_pratinjau', [
            'laporan' => $this->rekapService->laporanGuru($filters),
            'filters' => $filters,
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
        ]);
    }

    /**
     * Export the teacher report as PDF.
     */
    public function exportPdfGuru(Request $request)
    {
        $filters = $this->filters($request);

        return PDF::loadView('absensi.admin.rekap_guru_pdf', [
            'laporan' => $this->rekapService->laporanGuru($filters),
        ])->setPaper('a4', 'landscape')
            ->download('rekap-absensi-guru-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * Export the teacher report as XLSX.
     */
    public function exportExcelGuru(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);
        $laporan = $this->rekapService->laporanGuru($filters);
        $baris = $laporan['reports'][0]['rows'] ?? [];

        $rows = [
            [(string) config('school.name')],
            [(string) config('school.address')],
            ['REKAP ABSENSI GURU'],
            ['Periode: '.$laporan['periodeLabel']],
            [],
            ['No', 'ID', 'Nama', ...array_map(fn (Carbon $tanggal): string => $tanggal->format('d'), $laporan['reports'][0]['hari'] ?? []), 'H', 'T', 'S', 'I', 'A', 'Total', '% Hadir'],
        ];

        foreach ($baris as $row) {
            $cells = [(string) $row['no'], $row['kode'], $row['nama']];

            foreach ($laporan['reports'][0]['hari'] ?? [] as $tanggal) {
                $cells[] = $row['statuses'][$tanggal->toDateString()]['code'] ?? '';
            }

            foreach (['H', 'T', 'S', 'I', 'A'] as $kode) {
                $cells[] = (string) $row['counts'][$kode];
            }

            $cells[] = (string) $row['total'];
            $cells[] = $row['persen'].'%';
            $rows[] = $cells;
        }

        $path = StudentSpreadsheetHelper::createXlsxFile($rows, 7);

        return response()->download($path, 'rekap-absensi-guru-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Show a single teacher's detailed attendance for the chosen range.
     */
    public function detailGuru(Request $request, User $user): View
    {
        $detail = $this->detailGuruData($request, $user);
        $entri = collect($detail['entri']);

        $halaman = max(1, (int) $request->query('page', 1));
        $perHalaman = 15;
        $paginator = new LengthAwarePaginator(
            $entri->forPage($halaman, $perHalaman)->values()->all(),
            $entri->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('absensi.admin.rekap_guru_detail', [
            'detail' => $detail,
            'entriPage' => $paginator,
            'filters' => $this->detailFilters($request),
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
        ]);
    }

    /**
     * Export the single teacher's detail as PDF.
     */
    public function exportPdfGuruDetail(Request $request, User $user)
    {
        return PDF::loadView('absensi.admin.rekap_guru_detail_pdf', [
            'detail' => $this->detailGuruData($request, $user),
        ])->setPaper('a4', 'landscape')
            ->download('detail-absensi-guru-'.Str::slug($user->name).'-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * Export the single teacher's detail as XLSX.
     */
    public function exportExcelGuruDetail(Request $request, User $user): BinaryFileResponse
    {
        $detail = $this->detailGuruData($request, $user);

        $rows = [
            [(string) config('school.name')],
            [(string) config('school.address')],
            ['DETAIL ABSENSI GURU: '.$user->name],
            ['Periode: '.$detail['periodeLabel']],
            ['Hadir: '.$detail['counts']['H'].' | Sakit: '.$detail['counts']['S'].' | Izin: '.$detail['counts']['I'].' | % Hadir: '.$detail['persen'].'%'],
            [],
            ['Tanggal', 'Jenis', 'Keterangan', 'Masuk', 'Selesai', 'Status', 'Sumber'],
        ];

        foreach ($detail['entri'] as $item) {
            $rows[] = [
                $item['tanggal'],
                $item['jenis'],
                $item['keterangan'],
                $item['masuk'] ?? '-',
                $item['selesai'] ?? '-',
                $item['statusLabel'],
                $item['sumber'],
            ];
        }

        $path = StudentSpreadsheetHelper::createXlsxFile($rows, 6);

        return response()->download($path, 'detail-absensi-guru-'.Str::slug($user->name).'-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function detailGuruData(Request $request, User $user): array
    {
        abort_unless($user->hasRole([User::ROLE_ADMIN, User::ROLE_GURU]), 404);

        return $this->rekapService->detailGuru($user, $this->detailFilters($request));
    }

    /**
     * @return array<string, mixed>
     */
    private function detailFilters(Request $request): array
    {
        return $request->only(['rentang', 'tanggal', 'bulan', 'semester', 'tahun_ajaran_id']);
    }

    /**
     * Display the tendik attendance recap with scan room, time, and percentage bar.
     */
    public function indexTendik(Request $request): View
    {
        $filters = $this->filters($request);

        return view('absensi.admin.rekap_tendik', [
            'laporan' => $this->rekapService->laporanTendik($filters),
            'filters' => $filters,
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
        ]);
    }

    /**
     * Show one tendik's detailed attendance for the chosen range.
     */
    public function detailTendik(Request $request, User $user): View
    {
        $detail = $this->detailTendikData($request, $user);
        $entri = collect($detail['entri']);
        $halaman = max(1, (int) $request->query('page', 1));
        $perHalaman = 15;

        return view('absensi.admin.rekap_tendik_detail', [
            'detail' => $detail,
            'entriPage' => new LengthAwarePaginator(
                $entri->forPage($halaman, $perHalaman)->values()->all(),
                $entri->count(),
                $perHalaman,
                $halaman,
                ['path' => $request->url(), 'query' => $request->query()]
            ),
            'filters' => $this->detailFilters($request),
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
        ]);
    }

    /**
     * Export one tendik's detail as PDF.
     */
    public function exportPdfTendikDetail(Request $request, User $user)
    {
        return PDF::loadView('absensi.admin.rekap_tendik_detail_pdf', [
            'detail' => $this->detailTendikData($request, $user),
        ])->setPaper('a4', 'landscape')
            ->download('detail-absensi-tendik-'.Str::slug($user->name).'-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * Export one tendik's detail as XLSX.
     */
    public function exportExcelTendikDetail(Request $request, User $user): BinaryFileResponse
    {
        $detail = $this->detailTendikData($request, $user);

        $rows = [
            [(string) config('school.name')],
            [(string) config('school.address')],
            ['DETAIL ABSENSI TENDIK: '.$user->name],
            ['Periode: '.$detail['periodeLabel']],
            ['Hadir: '.$detail['counts']['H'].' | Sakit: '.$detail['counts']['S'].' | Izin: '.$detail['counts']['I'].' | % Hadir: '.$detail['persen'].'%'],
            [],
            ['Tanggal', 'Tempat Scan', 'Jam Scan', 'Status', 'Sumber', 'Alasan'],
        ];

        foreach ($detail['entri'] as $item) {
            $rows[] = [
                $item['tanggal'],
                $item['ruangan'],
                $item['waktu'],
                $item['statusLabel'],
                $item['sumber'],
                $item['alasan'] ?? '-',
            ];
        }

        $path = StudentSpreadsheetHelper::createXlsxFile($rows, 6);

        return response()->download($path, 'detail-absensi-tendik-'.Str::slug($user->name).'-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function detailTendikData(Request $request, User $user): array
    {
        abort_unless($user->hasRole(User::ROLE_TENDIK), 404);

        return $this->rekapService->detailTendik($user, $this->detailFilters($request));
    }

    /**
     * Export the filtered recap as PDF with school header and signature.
     */
    public function exportPdf(Request $request)
    {
        $filters = $this->filters($request);

        $pdf = PDF::loadView('absensi.admin.rekap_pdf', [
            'laporan' => $this->rekapService->laporan($filters),
            'filters' => $filters,
            'preview' => false,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('rekap-absensi-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * Export the filtered recap as XLSX using the existing native writer.
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);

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

    /**
     * Normalize report filters, including the chosen period and its date range.
     *
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        $filters = $request->only([
            'tahun_ajaran_id',
            'semester',
            'tingkat_id',
            'kelas_id',
            'tanggal_mulai',
            'tanggal_selesai',
            'status',
            'bulan',
            'periode',
        ]);

        $periode = strtolower((string) ($filters['periode'] ?? 'bulan'));
        $filters['periode'] = in_array($periode, ['bulan', 'semester', 'tahun'], true) ? $periode : 'bulan';

        if ($filters['periode'] !== 'bulan' && empty($filters['tanggal_mulai'])) {
            $tahun = ! empty($filters['tahun_ajaran_id'])
                ? TahunAjaran::find((int) $filters['tahun_ajaran_id'])
                : (TahunAjaran::where('is_active', true)->first() ?? TahunAjaran::orderByDesc('tanggal_mulai')->first());

            if ($tahun) {
                $mulai = Carbon::parse($tahun->tanggal_mulai);
                $akhir = Carbon::parse($tahun->tanggal_selesai);

                if ($filters['periode'] === 'semester') {
                    $ganjil = strtolower((string) ($filters['semester'] ?? 'ganjil')) === 'ganjil';
                    $mulai = $ganjil ? Carbon::create((int) $mulai->format('Y'), 7, 1) : Carbon::create((int) $mulai->format('Y'), 1, 1);
                    $akhir = $ganjil ? Carbon::create((int) $mulai->format('Y'), 12, 31) : Carbon::create((int) $mulai->format('Y'), 6, 30);
                }

                $filters['tanggal_mulai'] = $mulai->toDateString();
                $filters['tanggal_selesai'] = $akhir->toDateString();
            }
        }

        return $filters;
    }
}
