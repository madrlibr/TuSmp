<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\StudentPasswordService;
use App\Support\StudentSpreadsheetHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ManajemenPasswordController extends Controller
{
    public function __construct(
        private readonly StudentPasswordService $passwordService,
    ) {}

    /**
     * Display all filtered student accounts with individual actions.
     */
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $students = $this->passwordService->queryForFilters($filters)
            ->with($this->passwordService->relations())
            ->orderBy(User::select('name')->whereColumn('users.id', 'students.user_id'))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $students->getCollection()->transform(function (Student $student): Student {
            $student->setAttribute('login_password', $this->passwordService->plainPasswordFor($student));

            return $student;
        });

        $kelasList = Kelas::query()
            ->with('tingkat:id,kode_tingkat')
            ->withCount('students')
            ->select(['id', 'tingkat_id', 'nama_kelas'])
            ->orderBy('tingkat_id')
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get();

        $filterQuery = array_filter($filters, fn ($value) => filled($value));
        $listQuery = $this->listQuery($filters, $request->query('page'));

        return view('admin.manajemen-password.index', [
            'students' => $students,
            'tingkats' => Tingkat::query()
                ->select(['id', 'kode_tingkat', 'nama_tingkat'])
                ->orderBy('kode_tingkat')
                ->orderBy('id')
                ->get(),
            'kelasList' => $kelasList,
            'filters' => $filters,
            'filterQuery' => $filterQuery,
            'listQuery' => $listQuery,
            'totalSiswa' => $students->total(),
            'aturUrl' => route('admin.manajemen-password.atur', array_filter([
                'kelas_id' => $filters['kelas_id'],
            ])),
        ]);
    }

    /**
     * Display the class-wide password configuration page with the affected students.
     */
    public function atur(Request $request): View
    {
        $rawKelasId = (string) $request->query('kelas_id', '');
        $selectedKelasId = ctype_digit($rawKelasId) ? $rawKelasId : '';
        $selectedKelas = $selectedKelasId !== ''
            ? Kelas::query()->with('tingkat:id,kode_tingkat')->find((int) $selectedKelasId)
            : null;

        if ($selectedKelasId !== '' && ! $selectedKelas) {
            $selectedKelasId = '';
        }

        $scopeFilters = [
            'search' => '',
            'tingkat_id' => '',
            'kelas_id' => $selectedKelasId,
        ];

        $students = $this->passwordService->queryForFilters($scopeFilters)
            ->with($this->passwordService->relations())
            ->orderBy(User::select('name')->whereColumn('users.id', 'students.user_id'))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $students->getCollection()->transform(function (Student $student): Student {
            $student->setAttribute('login_password', $this->passwordService->plainPasswordFor($student));

            return $student;
        });

        $totalTarget = $this->passwordService->queryForFilters($scopeFilters)->count();
        $totalSemua = $this->passwordService->queryForFilters([
            'search' => '',
            'tingkat_id' => '',
            'kelas_id' => '',
        ])->count();

        $kelasList = Kelas::query()
            ->with('tingkat:id,kode_tingkat')
            ->withCount('students')
            ->select(['id', 'tingkat_id', 'nama_kelas'])
            ->orderBy('tingkat_id')
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get();

        return view('admin.manajemen-password.atur', [
            'selectedKelasId' => $selectedKelasId,
            'selectedKelas' => $selectedKelas,
            'scopeLabel' => $selectedKelas
                ? 'Kelas '.$this->kelasLabel($selectedKelas)
                : 'Semua Kelas',
            'students' => $students,
            'totalTarget' => $totalTarget,
            'totalSemua' => $totalSemua,
            'kelasList' => $kelasList,
            'modes' => StudentPasswordService::MODE_LABELS,
            'backUrl' => route('admin.manajemen-password.index'),
        ]);
    }

    /**
     * Show the password edit form for a single student account.
     */
    public function editSiswa(Request $request, Student $student): View
    {
        $filters = $this->filters($request);
        $listQuery = $this->listQuery($filters, $request->query('page'));

        $student->load([
            'user:id,name,email,password,password_plain,role',
            'kelas:id,tingkat_id,nama_kelas',
            'kelas.tingkat:id,kode_tingkat,nama_tingkat',
        ]);

        return view('admin.manajemen-password.siswa', [
            'student' => $student,
            'loginPassword' => $this->passwordService->plainPasswordFor($student),
            'tanggalLahirPassword' => $student->tanggal_lahir?->format('dmY'),
            'backUrl' => route('admin.manajemen-password.index', $listQuery),
            'listQuery' => $listQuery,
        ]);
    }

    /**
     * Update the password for a single student account.
     */
    public function updateSiswa(Request $request, Student $student): RedirectResponse
    {
        $request->merge([
            'password' => trim((string) $request->input('password', '')),
        ]);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.string' => 'Password baru harus berupa teks.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.max' => 'Password baru maksimal 100 karakter.',
        ]);

        $student->loadMissing(['user:id,name,email,role,password,password_plain']);

        $redirect = redirect()
            ->route('admin.manajemen-password.index', $this->redirectFilters($request));

        if (! $this->passwordService->updateForStudent($student, $validated['password'])) {
            return $redirect->with(
                'toast_error',
                'Password siswa '.$student->nama.' gagal diubah karena akun login tidak ditemukan.'
            );
        }

        return $redirect->with(
            'toast_success',
            'Password siswa '.$student->nama.' berhasil diubah.'
        );
    }

    /**
     * Export the filtered student accounts as XLSX or PDF.
     */
    public function export(Request $request): Response
    {
        $filters = $this->filters($request);
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $students = $this->passwordService->studentsForFilters($filters);
        $accountRows = $this->passwordService->accountRows($students);
        $filterLabel = $this->filterLabel($filters);

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('admin.manajemen-password.pdf', [
                'accountRows' => $accountRows,
                'filterLabel' => $filterLabel,
                'profilSekolah' => SchoolProfile::current(),
            ])->setPaper('a4', 'landscape');

            return $pdf->download('akun-siswa-'.now()->format('Ymd-His').'.pdf');
        }

        $rows = [
            ['DAFTAR AKUN SISWA'],
            [(string) config('school.name')],
            ['Filter: '.$filterLabel],
            [],
            ['No', 'NISN', 'Nama Siswa', 'Kelas', 'Tingkat', 'Username', 'Password'],
        ];

        foreach ($accountRows as $index => $row) {
            $rows[] = [
                (string) ($index + 1),
                $row['nisn'],
                $row['nama'],
                $row['kelas'],
                $row['tingkat'],
                $row['username'],
                $row['password'] !== '' ? $row['password'] : 'Perlu diatur',
            ];
        }

        if ($students->isEmpty()) {
            $rows[] = ['-', '-', 'Tidak ada data siswa', '-', '-', '-', '-'];
        }

        $path = StudentSpreadsheetHelper::createXlsxFile($rows, 4);

        return response()
            ->download($path, 'akun-siswa-'.now()->format('Ymd-His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Show a printable page of login cards for the filtered students.
     */
    public function cetak(Request $request): View
    {
        $filters = $this->filters($request);
        $students = $this->passwordService->studentsForFilters($filters);
        $filterQuery = array_filter($filters, fn ($value) => filled($value));

        return view('admin.manajemen-password.cetak', [
            'accountRows' => $this->passwordService->accountRows($students),
            'filterLabel' => $this->filterLabel($filters),
            'profilSekolah' => SchoolProfile::current(),
            'backUrl' => route('admin.manajemen-password.index', $filterQuery),
            'pdfUrl' => route('admin.manajemen-password.export', array_merge(['format' => 'pdf'], $filterQuery)),
        ]);
    }

    /**
     * Show a printable login card for a single student.
     */
    public function cetakSiswa(Request $request, Student $student): View
    {
        $filters = $this->filters($request);
        $listQuery = $this->listQuery($filters, $request->query('page'));

        $student->load([
            'user:id,name,email,password,password_plain,role',
            'kelas:id,tingkat_id,nama_kelas',
            'kelas.tingkat:id,kode_tingkat,nama_tingkat',
        ]);

        return view('admin.manajemen-password.cetak', [
            'accountRows' => $this->passwordService->accountRows(collect([$student])),
            'filterLabel' => 'Kartu Login · '.($student->nama ?: '-').' · '.($student->kelas?->nama_kelas ?? '-'),
            'profilSekolah' => SchoolProfile::current(),
            'backUrl' => route('admin.manajemen-password.index', $listQuery),
            'pdfUrl' => null,
        ]);
    }

    /**
     * Update all student passwords in a selected class, or all classes when no class is chosen.
     */
    public function update(Request $request): RedirectResponse
    {
        $mode = (string) $request->input('mode', '');

        if ($mode === StudentPasswordService::MODE_CUSTOM) {
            $request->merge([
                'custom_password' => trim((string) $request->input('custom_password', '')),
            ]);
        }

        $validated = $request->validate([
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
            'mode' => ['required', Rule::in(StudentPasswordService::MODES)],
            'custom_password' => [
                'nullable',
                'required_if:mode,'.StudentPasswordService::MODE_CUSTOM,
                'string',
                'min:6',
                'max:100',
            ],
        ], [
            'kelas_id.integer' => 'Kelas yang dipilih tidak valid.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'mode.required' => 'Pilih mode password terlebih dahulu.',
            'mode.in' => 'Mode password yang dipilih tidak valid.',
            'custom_password.required_if' => 'Password custom wajib diisi saat memilih mode Custom.',
            'custom_password.string' => 'Password custom harus berupa teks.',
            'custom_password.min' => 'Password custom minimal 6 karakter.',
            'custom_password.max' => 'Password custom maksimal 100 karakter.',
        ]);

        $kelasId = filled($validated['kelas_id'] ?? null)
            ? (int) $validated['kelas_id']
            : null;
        $kelas = $kelasId !== null
            ? Kelas::query()->findOrFail($kelasId)
            : null;

        $result = $this->passwordService->updateByScope(
            $kelas,
            $validated['mode'],
            $validated['custom_password'] ?? null
        );

        $scopeLabel = $kelas
            ? 'Kelas '.$this->kelasLabel($kelas)
            : 'Semua Kelas';

        $redirect = redirect()
            ->route('admin.manajemen-password.atur', $kelas ? ['kelas_id' => $kelas->id] : []);

        if ($result['updated'] === 0) {
            return $redirect->with(
                'toast_error',
                'Tidak ada password siswa yang diubah pada '.$scopeLabel.'. Pastikan siswa memiliki akun dan data yang diperlukan (NISN/tanggal lahir).'
            );
        }

        $message = 'Password '.$result['updated'].' siswa '.$scopeLabel
            .' berhasil diubah (mode '.StudentPasswordService::MODE_LABELS[$validated['mode']].').';

        if ($result['skipped'] > 0) {
            $message .= ' '.$result['skipped'].' siswa dilewati karena belum memiliki akun atau data NISN/tanggal lahir.';
        }

        return $redirect->with('toast_success', $message);
    }

    /**
     * Extract normalized filters from the current request query string.
     *
     * @return array{search: string, tingkat_id: string, kelas_id: string}
     */
    private function filters(Request $request): array
    {
        return $this->passwordService->normalizeFilters([
            'search' => $request->query('search', ''),
            'tingkat_id' => $request->query('tingkat_id', ''),
            'kelas_id' => $request->query('kelas_id', ''),
        ]);
    }

    /**
     * Build the index query string that preserves filters and pagination.
     *
     * @param  array{search: string, tingkat_id: string, kelas_id: string}  $filters
     * @return array<string, string>
     */
    private function listQuery(array $filters, mixed $page = null): array
    {
        return array_filter([
            'search' => $filters['search'],
            'tingkat_id' => $filters['tingkat_id'],
            'kelas_id' => $filters['kelas_id'],
            'page' => is_scalar($page) ? (string) $page : '',
        ], fn ($value) => filled($value));
    }

    /**
     * Build a readable class label including its tingkat code.
     */
    private function kelasLabel(Kelas $kelas): string
    {
        return (string) $kelas->nama_kelas
            .($kelas->tingkat?->kode_tingkat ? ' ('.$kelas->tingkat->kode_tingkat.')' : '');
    }

    /**
     * Build a readable description of the active filters for exports and printouts.
     *
     * @param  array{search: string, tingkat_id: string, kelas_id: string}  $filters
     */
    private function filterLabel(array $filters): string
    {
        $parts = [];

        if ($filters['search'] !== '') {
            $parts[] = 'Pencarian: '.$filters['search'];
        }

        if ($filters['tingkat_id'] !== '') {
            $tingkat = Tingkat::query()->find((int) $filters['tingkat_id']);
            $parts[] = 'Tingkat: '.($tingkat?->kode_tingkat ?? $filters['tingkat_id']);
        }

        if ($filters['kelas_id'] !== '') {
            $kelas = Kelas::query()->with('tingkat:id,kode_tingkat')->find((int) $filters['kelas_id']);
            $label = $kelas?->nama_kelas ?? $filters['kelas_id'];
            if ($kelas?->tingkat?->kode_tingkat) {
                $label .= ' ('.$kelas->tingkat->kode_tingkat.')';
            }
            $parts[] = 'Kelas: '.$label;
        }

        return $parts !== [] ? implode(' · ', $parts) : 'Semua siswa';
    }

    /**
     * Extract non-empty index filters submitted with the password forms.
     *
     * @return array<string, mixed>
     */
    private function redirectFilters(Request $request): array
    {
        return array_filter([
            'search' => $request->input('filter_search'),
            'tingkat_id' => $request->input('filter_tingkat_id'),
            'kelas_id' => $request->input('filter_kelas_id'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
