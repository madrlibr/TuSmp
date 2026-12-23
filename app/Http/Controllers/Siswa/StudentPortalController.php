<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentDocumentSubmission;
use App\Services\StudentDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentPortalController extends Controller
{
    public function __construct(private readonly StudentDataService $studentService) {}

    /**
     * Show the read-only student profile overview.
     */
    public function show(Request $request): View
    {
        $student = $this->studentService->resolveForUser($request->user());

        return view('siswa.data.show', [
            'student' => $student,
            'persentase' => $this->hitungKelengkapan($student),
            'activeTab' => 'data',
        ]);
    }

    /**
     * Show the printable student biodata sheet.
     */
    public function biodata(Request $request): View
    {
        $student = $this->studentService->resolveForUser($request->user());
        $dokumens = StudentDocument::query()->orderBy('id')->get();
        $sudahDiunggah = StudentDocumentSubmission::query()
            ->where('student_id', $student->id)
            ->pluck('student_document_id')
            ->all();

        return view('siswa.data.biodata', [
            'student' => $student,
            'persentase' => $this->hitungKelengkapan($student),
            'dokumens' => $dokumens,
            'sudahDiunggah' => $sudahDiunggah,
        ]);
    }

    private function hitungKelengkapan(Student $student): int
    {
        $total = 0;
        $terisi = 0;

        foreach ($student->getAttributes() as $kunci => $nilai) {
            if (in_array($kunci, ['id', 'user_id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                continue;
            }

            $total++;

            if ($nilai !== null && $nilai !== '') {
                $terisi++;
            }
        }

        return $total > 0 ? round($terisi / $total * 100) : 0;
    }

    /**
     * Show Halaman 1: Data Siswa (Identitas, Tempat Tinggal, Kesehatan).
     */
    public function edit(Request $request): View
    {
        $student = $this->studentService->resolveForUser($request->user());

        return view('siswa.data.edit', [
            'student' => $student,
            'kelasList' => $this->kelasOptions(),
            'activeTab' => 'data',
        ]);
    }

    /**
     * Update Halaman 1: Data Siswa.
     */
    public function update(Request $request): RedirectResponse
    {
        $student = $this->studentService->resolveForUser($request->user());
        $validated = $this->studentService->validateDataSection($request, $student, false);
        $this->studentService->updateStudentWithUser($student, $validated, false);

        return redirect()
            ->route('siswa.data.edit')
            ->with('toast_success', 'Data pribadi, tempat tinggal, dan kesehatan berhasil disimpan.');
    }

    /**
     * Show Halaman 2: Orang Tua & Wali.
     */
    public function parents(Request $request): View
    {
        $student = $this->studentService->resolveForUser($request->user());

        return view('siswa.data.parents', [
            'student' => $student,
            'activeTab' => 'parents',
        ]);
    }

    /**
     * Update Halaman 2: Orang Tua & Wali.
     */
    public function updateParents(Request $request): RedirectResponse
    {
        $student = $this->studentService->resolveForUser($request->user());
        $validated = $this->studentService->validateParentsSection($request, $student);
        $student->update($validated);

        return redirect()
            ->route('siswa.data.parents')
            ->with('toast_success', 'Data orang tua dan wali berhasil disimpan.');
    }

    /**
     * Show Halaman 3: Riwayat Pendidikan.
     */
    public function education(Request $request): View
    {
        $student = $this->studentService->resolveForUser($request->user());

        return view('siswa.data.education', [
            'student' => $student,
            'kelasList' => $this->kelasOptions(),
            'activeTab' => 'education',
        ]);
    }

    /**
     * Update Halaman 3: Riwayat Pendidikan.
     */
    public function updateEducation(Request $request): RedirectResponse
    {
        $student = $this->studentService->resolveForUser($request->user());
        $validated = $this->studentService->validateEducationSection($request);
        $student->update($validated);

        return redirect()
            ->route('siswa.data.education')
            ->with('toast_success', 'Data riwayat pendidikan berhasil disimpan.');
    }

    /**
     * Show Halaman 4: Kegemaran & Prestasi.
     */
    public function hobbies(Request $request): View
    {
        $student = $this->studentService->resolveForUser($request->user());

        return view('siswa.data.hobbies', [
            'student' => $student,
            'activeTab' => 'hobbies',
        ]);
    }

    /**
     * Update Halaman 4: Kegemaran & Prestasi.
     */
    public function updateHobbies(Request $request): RedirectResponse
    {
        $student = $this->studentService->resolveForUser($request->user());
        $validated = $this->studentService->validateHobbiesSection($request);
        $student->update($validated);

        return redirect()
            ->route('siswa.data.hobbies')
            ->with('toast_success', 'Data kegemaran dan prestasi berhasil disimpan.');
    }

    /**
     * Show Halaman 5: Berkas Siswa (Upload dengan preview).
     */
    public function documents(Request $request): View
    {
        $student = $this->studentService->resolveForUser($request->user());
        $workspace = $this->studentService->documentWorkspaceData($student);

        return view('siswa.data.berkas', array_merge($workspace, [
            'student' => $student,
            'activeTab' => 'documents',
        ]));
    }

    /**
     * Upload or replace a document submission for the authenticated student.
     */
    public function uploadDocument(Request $request): RedirectResponse
    {
        $student = $this->studentService->resolveForUser($request->user());
        $submission = $this->studentService->uploadDocument($request, $student);

        return redirect()
            ->route('siswa.berkas.index')
            ->with('toast_success', 'Berkas '.$submission->document->name.' berhasil diunggah.');
    }

    /**
     * Preview or download the authenticated student's own submitted document.
     */
    public function showDocumentFile(Request $request, StudentDocumentSubmission $submission): StreamedResponse
    {
        $student = $this->studentService->resolveForUser($request->user());
        $this->ensureOwnSubmission($student, $submission, $request->user()->id);

        return $this->studentService->streamSubmissionFile($submission, $request->boolean('download'));
    }

    /**
     * Delete the authenticated student's own submitted document.
     */
    public function destroyDocument(Request $request, StudentDocumentSubmission $submission): RedirectResponse
    {
        $student = $this->studentService->resolveForUser($request->user());
        $this->ensureOwnSubmission($student, $submission, $request->user()->id);
        $this->studentService->deleteSubmission($submission);

        return redirect()
            ->route('siswa.berkas.index')
            ->with('toast_success', 'Berkas berhasil dihapus.');
    }

    private function ensureOwnSubmission(Student $student, StudentDocumentSubmission $submission, int $userId): void
    {
        if ($submission->student_id !== $student->id && $submission->user_id !== $userId) {
            abort(403);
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
}
