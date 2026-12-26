<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Tingkat;
use App\Services\Absensi\KartuSiswaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CetakKartuController extends Controller
{
    public function __construct(
        private readonly KartuSiswaService $service,
    ) {}

    public function index(Request $request): View
    {
        $kelasList = Kelas::query()->with('tingkat')->orderBy('tingkat_id')->orderBy('nama_kelas')->get();

        foreach ($kelasList as $kelas) {
            $kelas->total_siswa = Student::where('kelas_id', $kelas->id)->count();
        }

        $kelasIdsInput = (array) ($request->input('kelas_ids', $request->input('kelas_id') ? [$request->input('kelas_id')] : []));
        $selectedKelasIds = array_values(array_filter(array_map('intval', $kelasIdsInput)));
        $selectedSiswaIds = array_values(array_filter(array_map('intval', (array) $request->input('siswa_ids', []))));

        $selectedKelasList = Kelas::query()->with('tingkat')->whereIn('id', $selectedKelasIds ?: [0])->get();

        $siswas = collect();

        if ($selectedKelasIds) {
            $siswas = Student::query()->with(['kelas.tingkat', 'user'])
                ->whereIn('kelas_id', $selectedKelasIds)
                ->get()
                ->sortBy('nama')
                ->values();
        }

        if ($selectedSiswaIds) {
            $siswas = $siswas->concat(
                Student::query()->with(['kelas.tingkat', 'user'])->whereIn('id', $selectedSiswaIds)->get()
            )->unique('id')->sortBy('nama')->values();
        }

        return view('absensi.admin.kartu_masal_index', [
            'kelasList' => $kelasList,
            'tingkatList' => Tingkat::query()->orderBy('nama_tingkat')->get(),
            'profilSekolah' => $this->profilSekolah(),
            'selectedKelas' => $selectedKelasList->first(),
            'selectedKelasList' => $selectedKelasList,
            'selectedKelasIds' => $selectedKelasIds,
            'selectedSiswaIds' => $selectedSiswaIds,
            'siswas' => $siswas,
            'jurusanList' => collect(),
        ]);
    }

    public function preview(Request $request): View
    {
        $kelasIdsInput = (array) ($request->input('kelas_ids', $request->input('kelas_id') ? [$request->input('kelas_id')] : []));
        $kelasIds = array_values(array_filter(array_map('intval', $kelasIdsInput)));
        $kelas = Kelas::query()->with('tingkat')->whereIn('id', $kelasIds ?: [0])->get();
        $kelasLabel = $kelas->isNotEmpty() ? $kelas->pluck('nama_kelas')->join(', ') : 'Siswa Terpilih';

        $siswaIds = $request->input('siswa_ids', []);

        if (is_string($siswaIds)) {
            $siswaIds = explode(',', $siswaIds);
        }

        $siswaIds = array_values(array_filter(array_map('intval', (array) $siswaIds)));

        if ($request->filled('sumber')) {
            $siswas = $this->service->resolveSiswas($request->all());
        } elseif ($siswaIds) {
            $siswas = Student::query()->with(['kelas.tingkat', 'user'])->whereIn('id', $siswaIds)->get()->sortBy('nama')->values();
        } elseif ($kelasIds) {
            $siswas = Student::query()->with(['kelas.tingkat', 'user'])->whereIn('kelas_id', $kelasIds)->get()->sortBy('nama')->values();
        } else {
            $siswas = collect();
        }

        $format = $request->input('format', 'front');
        $layout = $request->input('layout', 'grid2x5');
        $output = $request->input('output') === 'pisah' ? 'pisah' : 'satuan';
        $passwordMode = $request->input('password_mode', KartuSiswaService::PASSWORD_TANGGAL_LAHIR);

        if (! in_array($passwordMode, [KartuSiswaService::PASSWORD_TANGGAL_LAHIR, KartuSiswaService::PASSWORD_ACAK, KartuSiswaService::PASSWORD_TETAP], true)) {
            $passwordMode = KartuSiswaService::PASSWORD_TANGGAL_LAHIR;
        }

        $fixedPassword = $passwordMode === KartuSiswaService::PASSWORD_TETAP
            ? (string) $request->input('fixed_password', '')
            : null;

        if ($passwordMode === KartuSiswaService::PASSWORD_TETAP && $fixedPassword === '') {
            return redirect()->route('admin.cetak-kartu-masal.index')->with('error', 'Password tetap wajib diisi.');
        }

        $kredensial = [];
        $qrData = [];

        foreach ($siswas as $siswa) {
            $kredensial[$siswa->id] = $this->service->credentialFor($siswa, $passwordMode, $fixedPassword);
            $qrData[$siswa->id] = $this->service->qrDataUri((string) $siswa->nisn);
        }

        return view('absensi.admin.kartu_masal_preview', [
            'kelas' => $kelas,
            'kelasLabel' => $kelasLabel,
            'siswas' => $siswas,
            'format' => $format,
            'layout' => $layout,
            'profilSekolah' => $this->profilSekolah(),
            'kelasById' => Kelas::query()->pluck('nama_kelas', 'id'),
            'kredensial' => $kredensial,
            'qrData' => $qrData,
            'output' => $output,
        ]);
    }

    public function cetak(Request $request): Response
    {
        $validated = $request->validate([
            'sumber' => ['required', Rule::in([
                KartuSiswaService::SUMBER_SEMUA,
                KartuSiswaService::SUMBER_AKAK,
                KartuSiswaService::SUMBER_TERTENTU,
                KartuSiswaService::SUMBER_KELAS,
            ])],
            'kelas_id' => ['nullable', 'integer'],
            'siswa_ids' => ['nullable', 'array'],
            'siswa_ids.*' => ['integer'],
            'jumlah' => ['nullable', 'integer', 'min:1', 'max:200'],
            'password_mode' => ['required', Rule::in([
                KartuSiswaService::PASSWORD_TANGGAL_LAHIR,
                KartuSiswaService::PASSWORD_ACAK,
            ])],
            'format' => ['nullable', Rule::in(['both', 'front', 'back'])],
        ]);

        $cards = $this->service->buildCards($this->service->resolveSiswas($validated), $validated['password_mode']);
        $profilSekolah = $this->profilSekolah();
        $format = $validated['format'] ?? 'both';
        $nama = 'kartu-siswa-'.now()->format('YmdHis');
        $view = 'absensi.admin.kartu_5x8';

        $depan = Pdf::loadView($view, ['cards' => $cards, 'profilSekolah' => $profilSekolah, 'format' => 'front'])
            ->setPaper([0, 0, 141.73, 226.77], 'portrait')->output();

        $belakang = Pdf::loadView($view, ['cards' => $cards, 'profilSekolah' => $profilSekolah, 'format' => 'back'])
            ->setPaper([0, 0, 226.77, 141.73], 'landscape')->output();

        if ($format === 'front') {
            return response($depan, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$nama.'-depan.pdf"',
            ]);
        }

        if ($format === 'back') {
            return response($belakang, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$nama.'-belakang.pdf"',
            ]);
        }

        $zipPath = sys_get_temp_dir().'/kartu_'.Str::random(12).'.zip';
        $zip = new \ZipArchive;

        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            return response($depan, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$nama.'-depan.pdf"',
            ]);
        }

        $zip->addFromString('kartu-depan.pdf', $depan);
        $zip->addFromString('kartu-belakang.pdf', $belakang);
        $zip->close();

        return response()->download($zipPath, $nama.'.zip')->deleteFileAfterSend(true);
    }

    public function getSiswaByKelas(Kelas $kelas): JsonResponse
    {
        $siswas = Student::query()->where('kelas_id', $kelas->id)->with(['kelas.tingkat', 'user'])->get()->sortBy('nama')->values();

        return response()->json([
            'kelas' => [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'tingkat' => $kelas->tingkat?->nama_tingkat ?? '-',
                'kejuruan' => '-',
                'wali_kelas' => '-',
                'total_siswa' => $siswas->count(),
            ],
            'siswas' => $siswas->map(fn (Student $s): array => [
                'id' => $s->id,
                'nama' => $s->nama,
                'nisn' => $s->nisn ?: '-',
                'nipd' => $s->nipd ?: '-',
                'jenis_kelamin' => $s->jenis_kelamin ?? '-',
                'telepon' => $s->no_telepon ?: '-',
            ]),
        ]);
    }

    public function getSemuaSiswa(): JsonResponse
    {
        $siswas = Student::query()->with(['kelas.tingkat', 'user'])->get(['id', 'user_id', 'nisn', 'kelas_id'])->sortBy('nama')->values();

        return response()->json([
            'siswas' => $siswas->map(fn (Student $s): array => [
                'id' => $s->id,
                'nama' => $s->nama,
                'nisn' => $s->nisn ?: '-',
                'kelas' => $s->kelas?->nama_kelas ?? '-',
                'jurusan' => '-',
            ]),
        ]);
    }

    /**
     * @return object<string, mixed>
     */
    private function profilSekolah(): object
    {
        $profil = SchoolProfile::current();

        return (object) [
            'logo_url' => $profil?->logo_url,
            'nama_sekolah' => config('school.name'),
            'alamat_lengkap' => config('school.address'),
            'visi' => $profil?->welcome_message ?: 'Terwujudnya insan beriman, berakhlak mulia, kompeten, dan berdaya saing global.',
            'misi' => null,
            'website' => config('app.url'),
            'npsn' => config('school.npsn'),
        ];
    }
}
