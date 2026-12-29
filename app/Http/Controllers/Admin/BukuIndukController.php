<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\Akademik\BukuIndukSiswaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BukuIndukController extends Controller
{
    public function __construct(private readonly BukuIndukSiswaService $bukuIndukService) {}

    /**
     * Display the Buku Induk index page with a student table and PDF download actions.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $tingkatId = (string) $request->query('tingkat_id', '');
        $kelasId = (string) $request->query('kelas_id', '');
        $jenisKelamin = (string) $request->query('jenis_kelamin', '');

        $baseQuery = $this->filteredStudentsQuery($search, $tingkatId, $kelasId, $jenisKelamin);

        $students = (clone $baseQuery)
            ->with(['kelas:id,tingkat_id,nama_kelas', 'kelas.tingkat:id,kode_tingkat', 'user:id,name,email'])
            ->select([
                'id',
                'user_id',
                'kelas_id',
                'nisn',
                'nipd',
                'avatar',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
            ])
            ->orderBy(User::select('name')->whereColumn('users.id', 'students.user_id'))
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $tingkats = Tingkat::query()
            ->select(['id', 'nama_tingkat', 'kode_tingkat'])
            ->orderBy('kode_tingkat')
            ->orderBy('id')
            ->get();

        $kelasList = Kelas::query()
            ->with('tingkat:id,kode_tingkat')
            ->select(['id', 'tingkat_id', 'nama_kelas'])
            ->when($tingkatId !== '' && ctype_digit($tingkatId), fn ($q) => $q->where('tingkat_id', (int) $tingkatId))
            ->orderBy('nama_kelas')
            ->get();

        return view('admin.buku-induk.index', [
            'students' => $students,
            'tingkats' => $tingkats,
            'kelasList' => $kelasList,
            'search' => $search,
            'selectedTingkatId' => ctype_digit($tingkatId) ? $tingkatId : '',
            'selectedKelasId' => ctype_digit($kelasId) ? $kelasId : '',
            'selectedJenisKelamin' => in_array($jenisKelamin, ['L', 'P'], true) ? $jenisKelamin : '',
        ]);
    }

    /**
     * Display the interactive book-style Buku Induk Kurikulum Merdeka SMP view.
     */
    public function kurikulumMerdeka(Request $request): View
    {
        $students = Student::query()
            ->with(['kelas.tingkat', 'user:id,name,email,avatar', 'tahunAjaran', 'enrollments.tahunAjaran', 'enrollments.kelas.tingkat'])
            ->orderBy(User::select('name')->whereColumn('users.id', 'students.user_id'))
            ->orderBy('id')
            ->get();

        $payloads = $students->map(fn (Student $student) => $this->bukuIndukService->buildPayload($student))->values();

        $profile = SchoolProfile::current();
        $school = $payloads->first()['school'] ?? [
            'name' => (string) config('school.name', 'SMPN 3 CIPATAT'),
            'npsn' => (string) config('school.npsn', '01234'),
            'address' => $profile ? $profile->displayAddress() : (string) config('school.address', 'Kec. Cipatat, Kab. Bandung Barat'),
            'region' => (string) config('school.dinas_region', 'KABUPATEN BANDUNG BARAT'),
            'logo_data_uri' => null,
        ];

        $mapelList = MataPelajaran::query()
            ->select(['id', 'nama_mata_pelajaran'])
            ->orderBy('id')
            ->pluck('nama_mata_pelajaran')
            ->all();

        if ($mapelList === []) {
            $mapelList = [
                'Pendidikan Agama dan Budi Pekerti',
                'Pendidikan Pancasila dan Kewarganegaraan',
                'Bahasa Indonesia',
                'Matematika',
                'Ilmu Pengetahuan Alam',
                'Ilmu Pengetahuan Sosial',
                'Bahasa Inggris',
                'PJOK',
                'Teknologi Informasi & Komunikasi / Informatika',
                'Seni Budaya & Keterampilan',
                'Prakarya',
                'Bimbingan Konseling',
            ];
        }

        $requestedStudentId = (int) $request->query('student_id', 0);
        $initialPage = 0; // 0 = Cover, 1 = Nomor Urut Register, 2+ = Lembar & Nilai per siswa

        if ($requestedStudentId > 0) {
            $foundIndex = $students->search(fn (Student $s) => $s->id === $requestedStudentId);
            if ($foundIndex !== false) {
                $initialPage = 2 + ($foundIndex * 2);
            }
        }

        return view('admin.buku-induk.kurikulum-merdeka', [
            'school' => $school,
            'kepalaSekolah' => $profile?->principal_name ?: '-',
            'students' => $students,
            'payloads' => $payloads,
            'mapelList' => $mapelList,
            'initialPage' => $initialPage,
        ]);
    }

    /**
     * Download Buku Induk Kurikulum Merdeka SMP as PDF (current page or all pages including cover).
     */
    public function downloadKurikulumMerdekaPdf(Request $request): Response
    {
        $scope = (string) $request->query('scope', 'all');
        $pageType = (string) $request->query('page_type', 'cover');
        $studentId = (int) $request->query('student_id', 0);

        $studentsQuery = Student::query()
            ->with(['kelas.tingkat', 'user:id,name,email,avatar', 'tahunAjaran', 'enrollments.tahunAjaran', 'enrollments.kelas.tingkat'])
            ->orderBy(User::select('name')->whereColumn('users.id', 'students.user_id'))
            ->orderBy('id');

        if ($scope === 'page' && in_array($pageType, ['lembar', 'nilai'], true) && $studentId > 0) {
            $studentsQuery->whereKey($studentId);
        }

        $students = $studentsQuery->get();
        $payloads = $students->map(fn (Student $student) => $this->bukuIndukService->buildPayload($student))->values();

        $profile = SchoolProfile::current();
        $school = $payloads->first()['school'] ?? [
            'name' => (string) config('school.name', 'SMPN 3 CIPATAT'),
            'npsn' => (string) config('school.npsn', '01234'),
            'address' => $profile ? $profile->displayAddress() : (string) config('school.address', 'Kec. Cipatat, Kab. Bandung Barat'),
            'region' => (string) config('school.dinas_region', 'KABUPATEN BANDUNG BARAT'),
            'logo_data_uri' => null,
        ];

        $mapelList = MataPelajaran::query()
            ->select(['id', 'nama_mata_pelajaran'])
            ->orderBy('id')
            ->pluck('nama_mata_pelajaran')
            ->all();

        if ($mapelList === []) {
            $mapelList = [
                'Pendidikan Agama dan Budi Pekerti',
                'Pendidikan Pancasila dan Kewarganegaraan',
                'Bahasa Indonesia',
                'Matematika',
                'Ilmu Pengetahuan Alam',
                'Ilmu Pengetahuan Sosial',
                'Bahasa Inggris',
                'PJOK',
                'Teknologi Informasi & Komunikasi / Informatika',
                'Seni Budaya & Keterampilan',
                'Prakarya',
                'Bimbingan Konseling',
            ];
        }

        $filename = $scope === 'page'
            ? 'buku-induk-kurikulum-merdeka-'.$pageType.($studentId > 0 ? '-'.$studentId : '').'.pdf'
            : 'buku-induk-kurikulum-merdeka-lengkap.pdf';

        return Pdf::loadView('admin.buku-induk.kurikulum-merdeka-pdf', [
            'scope' => $scope,
            'pageType' => $pageType,
            'school' => $school,
            'kepalaSekolah' => $profile?->principal_name ?: '-',
            'students' => $students,
            'payloads' => $payloads,
            'mapelList' => $mapelList,
        ])
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    private function filteredStudentsQuery(string $search, string $tingkatId, string $kelasId, string $jenisKelamin): Builder
    {
        return Student::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->whereHas('user', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
                        ->orWhere('nisn', 'like', '%'.$search.'%')
                        ->orWhere('nipd', 'like', '%'.$search.'%')
                        ->orWhereHas('kelas', fn ($q) => $q->where('nama_kelas', 'like', '%'.$search.'%'));
                });
            })
            ->when($tingkatId !== '' && ctype_digit($tingkatId), function ($query) use ($tingkatId) {
                $query->whereHas('kelas', fn ($q) => $q->where('tingkat_id', (int) $tingkatId));
            })
            ->when($kelasId !== '' && ctype_digit($kelasId), fn ($query) => $query->where('kelas_id', (int) $kelasId))
            ->when(in_array($jenisKelamin, ['L', 'P'], true), fn ($query) => $query->where('jenis_kelamin', $jenisKelamin));
    }
}
