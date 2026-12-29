<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentDocumentSubmission;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\Absensi\KartuSiswaService;
use App\Services\Akademik\BukuIndukSiswaService;
use App\Services\StudentDataService;
use App\Support\AvatarImageHelper;
use App\Support\StudentSpreadsheetHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class StudentController extends Controller
{
    public function __construct(private readonly StudentDataService $studentService) {}

    /**
     * Display a paginated, searchable, and filterable list of students with gender counts.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $tingkatId = (string) $request->query('tingkat_id', '');
        $kelasId = (string) $request->query('kelas_id', '');
        $jenisKelamin = (string) $request->query('jenis_kelamin', '');

        $baseQuery = $this->filteredStudentsQuery($search, $tingkatId, $kelasId, $jenisKelamin);

        $genderCounts = (clone $baseQuery)
            ->selectRaw("SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) as total_l, SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) as total_p")
            ->first();

        $students = (clone $baseQuery)
            ->with(['kelas:id,tingkat_id,nama_kelas', 'kelas.tingkat:id,kode_tingkat', 'user:id,name,email'])
            ->select([
                'id',
                'user_id',
                'kelas_id',
                'nisn',
                'nik',
                'nipd',
                'avatar',
                'nama_panggilan',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'no_telepon',
                'tinggal_dengan',
                'created_at',
            ])
            ->withCount('submissions')
            ->orderBy(User::select('name')->whereColumn('users.id', 'students.user_id'))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $tingkats = Tingkat::query()
            ->select(['id', 'nama_tingkat', 'kode_tingkat'])
            ->orderBy('kode_tingkat')
            ->orderBy('id')
            ->get();

        $kelasList = Kelas::query()
            ->with('tingkat:id,kode_tingkat')
            ->select(['id', 'tingkat_id', 'nama_kelas'])
            ->when($tingkatId !== '' && ctype_digit($tingkatId), fn ($query) => $query->where('tingkat_id', (int) $tingkatId))
            ->orderBy('nama_kelas')
            ->get();

        $totalDocumentTypes = StudentDocument::query()->count();
        $totalAllStudents = Student::query()->count();

        return view('admin.students.index', [
            'students' => $students,
            'tingkats' => $tingkats,
            'kelasList' => $kelasList,
            'totalDocumentTypes' => $totalDocumentTypes,
            'totalAllStudents' => $totalAllStudents,
            'countL' => (int) ($genderCounts->total_l ?? 0),
            'countP' => (int) ($genderCounts->total_p ?? 0),
            'search' => $search,
            'selectedTingkatId' => ctype_digit($tingkatId) ? $tingkatId : '',
            'selectedKelasId' => ctype_digit($kelasId) ? $kelasId : '',
            'selectedJenisKelamin' => in_array($jenisKelamin, ['L', 'P'], true) ? $jenisKelamin : '',
        ]);
    }

    /**
     * Export filtered students to XLSX or CSV.
     */
    public function export(Request $request): BinaryFileResponse|Response
    {
        $search = trim((string) $request->query('search', ''));
        $tingkatId = (string) $request->query('tingkat_id', '');
        $kelasId = (string) $request->query('kelas_id', '');
        $jenisKelamin = (string) $request->query('jenis_kelamin', '');
        $format = strtolower((string) $request->query('format', 'xlsx'));

        $students = $this->filteredStudentsQuery($search, $tingkatId, $kelasId, $jenisKelamin)
            ->with(['kelas:id,tingkat_id,nama_kelas', 'user:id,name,email'])
            ->orderBy(User::select('name')->whereColumn('users.id', 'students.user_id'))
            ->orderBy('id')
            ->get();

        $rows = StudentSpreadsheetHelper::buildExportRows($students, $request->user());
        $dateSuffix = now()->format('Y-m-d');

        if ($format === 'csv') {
            $csv = StudentSpreadsheetHelper::toCsvString($rows);

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="data-siswa-'.$dateSuffix.'.csv"',
            ]);
        }

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows, StudentSpreadsheetHelper::EXPORT_HEADER_ROW_INDEX);

        return response()
            ->download($xlsxPath, 'data-siswa-'.$dateSuffix.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Show the dedicated student import page.
     */
    public function importForm(): View
    {
        return view('admin.students.import', [
            'columns' => StudentSpreadsheetHelper::COLUMNS,
        ]);
    }

    /**
     * Download an import template file (.xlsx or .csv).
     */
    public function importTemplate(Request $request): BinaryFileResponse|Response
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $rows = StudentSpreadsheetHelper::buildTemplateRows($request->user());

        if ($format === 'csv') {
            $csv = StudentSpreadsheetHelper::toCsvString($rows);

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template-import-siswa.csv"',
            ]);
        }

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows, StudentSpreadsheetHelper::EXPORT_HEADER_ROW_INDEX);

        return response()
            ->download($xlsxPath, 'template-import-siswa.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Stage an uploaded XLSX or CSV file into chunks for real-time AJAX import.
     */
    public function importPrepare(Request $request): JsonResponse
    {
        [$uploadedFile, $extension] = $this->validateImportUpload($request);

        try {
            $staged = $this->studentService->prepareChunkedImport(
                $uploadedFile->getRealPath(),
                $extension,
                (int) $request->user()->id
            );
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['file' => [$e->getMessage()]],
            ], 422);
        }

        return response()->json($staged);
    }

    /**
     * Process a batch during real-time AJAX import with duplicate pause/skip/retry/cancel actions.
     */
    public function importProcess(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'uuid'],
            'resolution' => ['nullable', 'string', 'in:none,skip,retry,cancel'],
            'apply_to_all' => ['nullable', 'boolean'],
        ]);

        try {
            $result = $this->studentService->processImportChunk(
                $validated['token'],
                (int) $request->user()->id,
                (string) ($validated['resolution'] ?? 'none'),
                (bool) ($validated['apply_to_all'] ?? false)
            );
        } catch (\Throwable $e) {
            if ($e instanceof HttpExceptionInterface) {
                throw $e;
            }

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json($result);
    }

    /**
     * Generate and download an XLSX report for error rows or successfully imported rows.
     */
    public function importReport(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:errors,success'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.row_number' => ['nullable'],
            'rows.*.nisn' => ['nullable', 'string', 'max:50'],
            'rows.*.nik' => ['nullable', 'string', 'max:50'],
            'rows.*.nama' => ['nullable', 'string', 'max:200'],
            'rows.*.tanggal_lahir' => ['nullable', 'string', 'max:50'],
            'rows.*.kelas' => ['nullable', 'string', 'max:100'],
            'rows.*.reason' => ['nullable', 'string', 'max:500'],
        ]);

        $isErrors = $validated['type'] === 'errors';
        $tableRows = [
            $isErrors
                ? ['Baris', 'NISN', 'NIK', 'Nama Lengkap', 'Tanggal Lahir', 'Keterangan Error']
                : ['Baris', 'NISN', 'NIK', 'Nama Lengkap', 'Tanggal Lahir', 'Kelas'],
        ];

        foreach ($validated['rows'] as $row) {
            $tableRows[] = [
                (string) ($row['row_number'] ?? ''),
                (string) ($row['nisn'] ?? ''),
                (string) ($row['nik'] ?? ''),
                (string) ($row['nama'] ?? ''),
                (string) ($row['tanggal_lahir'] ?? ''),
                (string) ($isErrors ? ($row['reason'] ?? '') : ($row['kelas'] ?? '')),
            ];
        }

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($tableRows);
        $filename = $isErrors
            ? 'data-error-import-siswa.xlsx'
            : 'data-berhasil-import-siswa.xlsx';

        return response()
            ->download($xlsxPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Import student records synchronously from an uploaded XLSX or CSV file.
     */
    public function importStore(Request $request): RedirectResponse
    {
        [$uploadedFile, $extension] = $this->validateImportUpload($request);

        try {
            $result = $this->studentService->importStudents($uploadedFile->getRealPath(), $extension);
        } catch (\Throwable $e) {
            return back()
                ->withErrors(['file' => $e->getMessage()])
                ->withInput();
        }

        $message = sprintf(
            'Import selesai: %d siswa ditambahkan, %d baris dilewati.',
            $result['created'],
            $result['skipped'] + count($result['error_rows'])
        );

        return redirect()
            ->route('admin.students.index')
            ->with('toast_success', $message)
            ->with('import_warnings', $result['warnings']);
    }

    /**
     * Validate the uploaded import spreadsheet file and its extension.
     *
     * @return array{0: UploadedFile, 1: string}
     */
    private function validateImportUpload(Request $request): array
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ], [
            'file.required' => 'Silakan pilih file Excel (.xlsx) atau CSV terlebih dahulu.',
        ]);

        /** @var UploadedFile $uploadedFile */
        $uploadedFile = $request->file('file');
        $extension = strtolower((string) $uploadedFile->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            throw ValidationException::withMessages([
                'file' => ['Format file harus berupa .xlsx atau .csv.'],
            ]);
        }

        return [$uploadedFile, $extension];
    }

    /**
     * Show the form for creating a new student.
     */
    public function create(): View
    {
        return view('admin.students.create', [
            'kelasList' => $this->kelasOptions(),
        ]);
    }

    /**
     * Store a newly created student in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->studentService->validateDataSection($request, null, true);

        $student = $this->studentService->createStudentWithUser($validated);

        return redirect()
            ->route('admin.students.edit', $student)
            ->with('toast_success', 'Data siswa dan akun login berhasil ditambahkan. Silakan lengkapi bagian lainnya jika diperlukan.');
    }

    /**
     * Show the student attendance card (front & back) for viewing/printing.
     */
    public function kartu(Student $student): View
    {
        $card = app(KartuSiswaService::class)->buildCards(collect([$student]))->first();

        return view('admin.students.kartu', [
            'student' => $student,
            'card' => $card,
        ]);
    }

    /**
     * Preview or download the student's official Buku Induk Peserta Didik (SMPN) as a PDF.
     */
    public function bukuInduk(Request $request, Student $student, BukuIndukSiswaService $bukuIndukService): Response|View
    {
        $payload = $bukuIndukService->buildPayload($student);

        if ($request->boolean('download')) {
            $filename = $bukuIndukService->downloadFilename($student);

            return Pdf::loadView('admin.students.buku-induk-pdf', $payload)
                ->setPaper('a4', 'portrait')
                ->download($filename);
        }

        return view('admin.students.buku-induk-preview', array_merge($payload, [
            'downloadUrl' => route('admin.students.buku-induk', ['student' => $student, 'download' => 1]),
        ]));
    }

    public function edit(Request $request, Student $student): View
    {
        $student->loadMissing('user:id,name,email,role');

        return view('admin.students.edit', [
            'student' => $student,
            'kelasList' => $this->kelasOptions(),
            'filters' => $this->extractQueryFilters($request),
            'activeTab' => 'data',
        ]);
    }

    /**
     * Update Halaman 1: Data Siswa.
     */
    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $this->studentService->validateDataSection($request, $student, true);
        $this->studentService->updateStudentWithUser($student, $validated, true);

        return redirect()
            ->route('admin.students.edit', array_merge(['student' => $student], $this->hiddenFilters($request)))
            ->with('toast_success', 'Data siswa dan akun login berhasil diperbarui.');
    }

    /**
     * Generate a unique NIPD for the student when currently empty.
     */
    public function generateNipd(Request $request, Student $student): RedirectResponse
    {
        $redirectRoute = array_merge(['student' => $student], $this->hiddenFilters($request));

        if (filled($student->nipd)) {
            return redirect()
                ->route('admin.students.edit', $redirectRoute)
                ->with('toast_error', 'NIPD siswa sudah terisi ('.$student->nipd.').');
        }

        $lock = Cache::lock('generate-nipd:student:'.$student->id, 10);

        if (! $lock->get()) {
            return redirect()
                ->route('admin.students.edit', $redirectRoute)
                ->with('toast_error', 'Proses generate NIPD sedang berjalan, mohon tunggu.');
        }

        try {
            $student->refresh();

            if (filled($student->nipd)) {
                return redirect()
                    ->route('admin.students.edit', $redirectRoute)
                    ->with('toast_error', 'NIPD siswa sudah terisi ('.$student->nipd.').');
            }

            $nipd = $this->studentService->generateNipd($student);
        } finally {
            $lock->release();
        }

        return redirect()
            ->route('admin.students.edit', $redirectRoute)
            ->with('toast_success', 'NIPD berhasil digenerate: '.$nipd);
    }

    /**
     * Show Halaman 2: Data Orang Tua & Wali.
     */
    public function parents(Request $request, Student $student): View
    {
        return view('admin.students.parents', [
            'student' => $student,
            'filters' => $this->extractQueryFilters($request),
            'activeTab' => 'parents',
        ]);
    }

    /**
     * Update Halaman 2: Data Orang Tua & Wali.
     */
    public function updateParents(Request $request, Student $student): RedirectResponse
    {
        $validated = $this->studentService->validateParentsSection($request, $student);
        $student->update($validated);

        return redirect()
            ->route('admin.students.parents', array_merge(['student' => $student], $this->hiddenFilters($request)))
            ->with('toast_success', 'Data orang tua dan wali berhasil diperbarui.');
    }

    /**
     * Show Halaman 3: Riwayat Pendidikan.
     */
    public function education(Request $request, Student $student): View
    {
        return view('admin.students.education', [
            'student' => $student,
            'kelasList' => $this->kelasOptions(),
            'filters' => $this->extractQueryFilters($request),
            'activeTab' => 'education',
        ]);
    }

    /**
     * Update Halaman 3: Riwayat Pendidikan.
     */
    public function updateEducation(Request $request, Student $student): RedirectResponse
    {
        $validated = $this->studentService->validateEducationSection($request);
        $student->update($validated);

        return redirect()
            ->route('admin.students.education', array_merge(['student' => $student], $this->hiddenFilters($request)))
            ->with('toast_success', 'Data riwayat pendidikan berhasil diperbarui.');
    }

    /**
     * Show Halaman 4: Kegemaran & Prestasi.
     */
    public function hobbies(Request $request, Student $student): View
    {
        return view('admin.students.hobbies', [
            'student' => $student,
            'filters' => $this->extractQueryFilters($request),
            'activeTab' => 'hobbies',
        ]);
    }

    /**
     * Update Halaman 4: Kegemaran & Prestasi.
     */
    public function updateHobbies(Request $request, Student $student): RedirectResponse
    {
        $validated = $this->studentService->validateHobbiesSection($request);
        $student->update($validated);

        return redirect()
            ->route('admin.students.hobbies', array_merge(['student' => $student], $this->hiddenFilters($request)))
            ->with('toast_success', 'Data kegemaran dan prestasi siswa berhasil diperbarui.');
    }

    /**
     * Show Halaman 5: Berkas Siswa.
     */
    public function documents(Request $request, Student $student): View
    {
        $workspace = $this->studentService->documentWorkspaceData($student);

        return view('admin.students.documents', array_merge($workspace, [
            'student' => $student,
            'filters' => $this->extractQueryFilters($request),
            'activeTab' => 'documents',
        ]));
    }

    /**
     * Upload or replace a student document submission.
     */
    public function uploadDocument(Request $request, Student $student): RedirectResponse
    {
        $submission = $this->studentService->uploadDocument($request, $student);

        return redirect()
            ->route('admin.students.documents', array_merge(['student' => $student], $this->hiddenFilters($request)))
            ->with('toast_success', 'Berkas '.$submission->document->name.' berhasil diunggah.');
    }

    /**
     * Preview or download a student's submitted document file.
     */
    public function showDocumentFile(Request $request, Student $student, StudentDocumentSubmission $submission): StreamedResponse
    {
        $this->ensureSubmissionBelongsToStudent($student, $submission);

        return $this->studentService->streamSubmissionFile($submission, $request->boolean('download'));
    }

    /**
     * Delete a student's submitted document file.
     */
    public function destroyDocument(Request $request, Student $student, StudentDocumentSubmission $submission): RedirectResponse
    {
        $this->ensureSubmissionBelongsToStudent($student, $submission);
        $this->studentService->deleteSubmission($submission);

        return redirect()
            ->route('admin.students.documents', array_merge(['student' => $student], $this->hiddenFilters($request)))
            ->with('toast_success', 'Berkas siswa berhasil dihapus.');
    }

    /**
     * Remove the specified student from storage.
     */
    public function destroy(Request $request, Student $student): RedirectResponse
    {
        $this->studentService->purgeStudentFiles($student);
        $student->delete();

        return redirect()
            ->route('admin.students.index', $this->hiddenFilters($request))
            ->with('toast_success', 'Data siswa berhasil dihapus.');
    }

    /**
     * Remove all student records and their associated files from storage.
     */
    public function destroyAll(): RedirectResponse
    {
        $total = Student::query()->count();

        if ($total === 0) {
            return redirect()
                ->route('admin.students.index')
                ->with('toast_error', 'Tidak ada data siswa untuk dihapus.');
        }

        $this->studentService->purgeAllStudentFiles();

        $studentUserIds = Student::query()
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->all();

        if ($studentUserIds !== []) {
            User::query()
                ->whereIn('id', $studentUserIds)
                ->where('role', User::ROLE_SISWA)
                ->whereNotNull('avatar')
                ->select(['id', 'avatar'])
                ->chunkById(200, function ($users) {
                    foreach ($users as $user) {
                        AvatarImageHelper::deleteAvatarWithThumb($user->avatar);
                    }
                });
        }

        DB::transaction(function () use ($studentUserIds) {
            Student::query()->delete();

            if ($studentUserIds !== []) {
                User::query()
                    ->whereIn('id', $studentUserIds)
                    ->where('role', User::ROLE_SISWA)
                    ->delete();
            }
        });

        return redirect()
            ->route('admin.students.index')
            ->with('toast_success', 'Seluruh data siswa ('.$total.' siswa) berhasil dihapus.');
    }

    private function ensureSubmissionBelongsToStudent(Student $student, StudentDocumentSubmission $submission): void
    {
        $matchesStudent = $submission->student_id === $student->id;
        $matchesUser = $student->user_id !== null && $submission->user_id === $student->user_id;

        if (! $matchesStudent && ! $matchesUser) {
            abort(404);
        }
    }

    private function kelasOptions()
    {
        return Kelas::query()
            ->with('tingkat:id,kode_tingkat')
            ->select(['id', 'tingkat_id', 'nama_kelas'])
            ->orderBy('nama_kelas')
            ->get();
    }

    private function filteredStudentsQuery(string $search, string $tingkatId, string $kelasId, string $jenisKelamin): Builder
    {
        return Student::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->whereHas('user', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
                        ->orWhere('nama_panggilan', 'like', '%'.$search.'%')
                        ->orWhere('nisn', 'like', '%'.$search.'%')
                        ->orWhere('nik', 'like', '%'.$search.'%')
                        ->orWhere('no_kk', 'like', '%'.$search.'%')
                        ->orWhere('nipd', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('no_telepon', 'like', '%'.$search.'%')
                        ->orWhereHas('kelas', fn ($q) => $q->where('nama_kelas', 'like', '%'.$search.'%'));
                });
            })
            ->when($tingkatId !== '' && ctype_digit($tingkatId), function ($query) use ($tingkatId) {
                $query->whereHas('kelas', fn ($q) => $q->where('tingkat_id', (int) $tingkatId));
            })
            ->when($kelasId !== '' && ctype_digit($kelasId), fn ($query) => $query->where('kelas_id', (int) $kelasId))
            ->when(in_array($jenisKelamin, ['L', 'P'], true), fn ($query) => $query->where('jenis_kelamin', $jenisKelamin));
    }

    /**
     * @return array<string, mixed>
     */
    private function extractQueryFilters(Request $request): array
    {
        return array_filter(
            $request->only(['search', 'tingkat_id', 'kelas_id', 'jenis_kelamin', 'page']),
            fn ($value) => filled($value)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function hiddenFilters(Request $request): array
    {
        return array_filter([
            'search' => $request->input('filter_search'),
            'tingkat_id' => $request->input('filter_tingkat_id'),
            'kelas_id' => $request->input('filter_kelas_id'),
            'jenis_kelamin' => $request->input('filter_jenis_kelamin'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
