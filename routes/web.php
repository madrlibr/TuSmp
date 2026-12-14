<?php

use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\SchoolProfileController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentDocumentController;
use App\Http\Controllers\Admin\TingkatController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Absensi\JadwalHarianController;
use App\Http\Controllers\Absensi\KalenderLiburController;
use App\Http\Controllers\Absensi\KoreksiController;
use App\Http\Controllers\Absensi\ManualAbsensiController;
use App\Http\Controllers\Absensi\RekapController;
use App\Http\Controllers\Absensi\ScanController;
use App\Http\Controllers\Absensi\TahunAjaranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Siswa\PortalAbsensiController;
use App\Http\Controllers\Siswa\StudentPortalController;
use App\Models\SchoolBanner;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'banners' => SchoolBanner::query()
            ->active()
            ->ordered()
            ->get(),
        'profile' => SchoolProfile::current(),
    ]);
});

Route::get('/dashboard', function (Request $request) {
    return redirect()->route($request->user()->dashboardRouteName());
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    $iconUsers = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg>';
    $iconBook = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20"/></svg>';
    $iconFile = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>';
    $iconCheck = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>';

    Route::get('/admin/dashboard', function () use ($iconUsers, $iconBook, $iconFile, $iconCheck) {
        return view('dashboard', [
            'roleTitle' => 'Dashboard Admin',
            'roleDescription' => 'Kelola pengguna, konfigurasi sistem, dan seluruh data sekolah.',
            'cards' => [
                [
                    'label' => 'Total Pengguna',
                    'value' => number_format(User::count()),
                    'delta' => '100%',
                    'trend' => 'up',
                    'note' => 'semua role aktif',
                    'icon' => $iconUsers,
                ],
                [
                    'label' => 'Data Guru',
                    'value' => number_format(User::where('role', User::ROLE_GURU)->count()),
                    'delta' => 'Aktif',
                    'trend' => 'up',
                    'note' => 'pendidik terdaftar',
                    'icon' => $iconBook,
                ],
                [
                    'label' => 'Data Tendik',
                    'value' => number_format(User::where('role', User::ROLE_TENDIK)->count()),
                    'delta' => 'Aktif',
                    'trend' => 'up',
                    'note' => 'tenaga kependidikan',
                    'icon' => $iconFile,
                ],
                [
                    'label' => 'Data Siswa',
                    'value' => number_format(User::where('role', User::ROLE_SISWA)->count()),
                    'delta' => 'Aktif',
                    'trend' => 'up',
                    'note' => 'peserta didik',
                    'icon' => $iconCheck,
                ],
            ],
        ]);
    })->middleware('role:'.User::ROLE_ADMIN)->name('admin.dashboard');

    Route::middleware(['role:'.User::ROLE_ADMIN.','.User::ROLE_GURU])->group(function () {
        Route::get('absensi/scan', [ScanController::class, 'index'])->name('absensi.scan');
        Route::post('absensi/scan', [ScanController::class, 'scan'])->name('absensi.scan.store');
        Route::get('absensi/manual', [ManualAbsensiController::class, 'index'])->name('absensi.manual');
        Route::post('absensi/manual', [ManualAbsensiController::class, 'store'])->name('absensi.manual.store');
        Route::get('absensi/koreksi', [KoreksiController::class, 'index'])->name('absensi.koreksi.index');
        Route::put('absensi/koreksi/{absensi}', [KoreksiController::class, 'update'])->name('absensi.koreksi.update');
        Route::get('absensi/rekap', [RekapController::class, 'index'])->name('admin.rekap.index');
        Route::get('absensi/rekap/export-excel', [RekapController::class, 'exportExcel'])->name('admin.rekap.export-excel');
    });

    Route::middleware('role:'.User::ROLE_ADMIN)->prefix('admin')->name('admin.')->group(function () {
        Route::get('profile_sekolah', [SchoolProfileController::class, 'index'])->name('profile_sekolah.index');
        Route::put('profile_sekolah', [SchoolProfileController::class, 'update'])->name('profile_sekolah.update');
        Route::post('profile_sekolah/banners', [SchoolProfileController::class, 'storeBanner'])->name('profile_sekolah.banners.store');
        Route::put('profile_sekolah/banners/{banner}', [SchoolProfileController::class, 'updateBanner'])->name('profile_sekolah.banners.update');
        Route::delete('profile_sekolah/banners/{banner}', [SchoolProfileController::class, 'destroyBanner'])->name('profile_sekolah.banners.destroy');

        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('tingkat', TingkatController::class)->parameters(['tingkat' => 'tingkat'])->except(['show']);
        Route::resource('kelas', KelasController::class)->parameters(['kelas' => 'kelas'])->except(['show']);
        Route::resource('documents', StudentDocumentController::class)->parameters(['documents' => 'document'])->except(['show']);

        Route::resource('tahun-ajaran', TahunAjaranController::class)
            ->parameters(['tahun-ajaran' => 'tahunAjaran'])
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('jadwal-harian', JadwalHarianController::class)
            ->parameters(['jadwal-harian' => 'jadwalHarian'])
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('kalender-libur', KalenderLiburController::class)
            ->parameters(['kalender-libur' => 'kalenderLibur'])
            ->only(['index', 'store', 'update', 'destroy']);

        Route::get('students/export', [StudentController::class, 'export'])->name('students.export');
        Route::get('students/import', [StudentController::class, 'importForm'])->name('students.import');
        Route::post('students/import', [StudentController::class, 'importStore'])->name('students.import.store');
        Route::post('students/import/prepare', [StudentController::class, 'importPrepare'])->name('students.import.prepare');
        Route::post('students/import/process', [StudentController::class, 'importProcess'])->name('students.import.process');
        Route::post('students/import/report', [StudentController::class, 'importReport'])->name('students.import.report');
        Route::get('students/import-template', [StudentController::class, 'importTemplate'])->name('students.import-template');
        Route::delete('students/destroy-all', [StudentController::class, 'destroyAll'])->name('students.destroy-all');

        Route::resource('students', StudentController::class)->parameters(['students' => 'student'])->except(['show']);
        Route::post('students/{student}/generate-nipd', [StudentController::class, 'generateNipd'])
            ->middleware('throttle:generate-nipd')
            ->name('students.generate-nipd');
        Route::get('students/{student}/orang-tua', [StudentController::class, 'parents'])->name('students.parents');
        Route::put('students/{student}/orang-tua', [StudentController::class, 'updateParents'])->name('students.parents.update');
        Route::get('students/{student}/pendidikan', [StudentController::class, 'education'])->name('students.education');
        Route::put('students/{student}/pendidikan', [StudentController::class, 'updateEducation'])->name('students.education.update');
        Route::get('students/{student}/kegemaran', [StudentController::class, 'hobbies'])->name('students.hobbies');
        Route::put('students/{student}/kegemaran', [StudentController::class, 'updateHobbies'])->name('students.hobbies.update');
        Route::get('students/{student}/berkas', [StudentController::class, 'documents'])->name('students.documents');
        Route::post('students/{student}/berkas', [StudentController::class, 'uploadDocument'])->name('students.documents.store');
        Route::get('students/{student}/berkas/{submission}', [StudentController::class, 'showDocumentFile'])->name('students.documents.file');
        Route::delete('students/{student}/berkas/{submission}', [StudentController::class, 'destroyDocument'])->name('students.documents.destroy');
    });

    Route::get('/guru/dashboard', function () use ($iconUsers, $iconBook, $iconFile, $iconCheck) {
        return view('dashboard', [
            'roleTitle' => 'Dashboard Guru',
            'roleDescription' => 'Kelola materi pembelajaran, absensi, dan penilaian siswa.',
            'cards' => [
                [
                    'label' => 'Kelas Diampu',
                    'value' => '6',
                    'delta' => '100%',
                    'trend' => 'up',
                    'note' => 'jadwal semester ini',
                    'icon' => $iconBook,
                ],
                [
                    'label' => 'Total Siswa',
                    'value' => number_format(User::where('role', User::ROLE_SISWA)->count()),
                    'delta' => 'Aktif',
                    'trend' => 'up',
                    'note' => 'siswa terdaftar',
                    'icon' => $iconUsers,
                ],
                [
                    'label' => 'Modul Ajar',
                    'value' => '12',
                    'delta' => '2 baru',
                    'trend' => 'up',
                    'note' => 'bulan ini',
                    'icon' => $iconFile,
                ],
                [
                    'label' => 'Kehadiran',
                    'value' => '98%',
                    'delta' => '1.5%',
                    'trend' => 'up',
                    'note' => 'vs bulan lalu',
                    'icon' => $iconCheck,
                ],
            ],
        ]);
    })->middleware('role:'.User::ROLE_GURU)->name('guru.dashboard');

    Route::get('/tendik/dashboard', function () use ($iconUsers, $iconBook, $iconFile, $iconCheck) {
        return view('dashboard', [
            'roleTitle' => 'Dashboard Tendik',
            'roleDescription' => 'Kelola administrasi sekolah, surat menyurat, dan layanan tata usaha.',
            'cards' => [
                [
                    'label' => 'Surat Masuk',
                    'value' => '18',
                    'delta' => '12.5%',
                    'trend' => 'up',
                    'note' => 'vs bulan lalu',
                    'icon' => $iconFile,
                ],
                [
                    'label' => 'Surat Keluar',
                    'value' => '14',
                    'delta' => '8.0%',
                    'trend' => 'up',
                    'note' => 'arsip resmi TU',
                    'icon' => $iconBook,
                ],
                [
                    'label' => 'Layanan Siswa',
                    'value' => number_format(User::where('role', User::ROLE_SISWA)->count()),
                    'delta' => 'Aktif',
                    'trend' => 'up',
                    'note' => 'data terverifikasi',
                    'icon' => $iconUsers,
                ],
                [
                    'label' => 'Berkas Selesai',
                    'value' => '32',
                    'delta' => '100%',
                    'trend' => 'up',
                    'note' => 'dokumen terarsip',
                    'icon' => $iconCheck,
                ],
            ],
        ]);
    })->middleware('role:'.User::ROLE_TENDIK)->name('tendik.dashboard');

    Route::get('/siswa/dashboard', function () use ($iconUsers, $iconBook, $iconFile, $iconCheck) {
        return view('dashboard', [
            'roleTitle' => 'Dashboard Siswa',
            'roleDescription' => 'Lihat jadwal pelajaran, materi, tugas, dan informasi akademik.',
            'cards' => [
                [
                    'label' => 'Mata Pelajaran',
                    'value' => '10',
                    'delta' => 'Aktif',
                    'trend' => 'up',
                    'note' => 'semester berjalan',
                    'icon' => $iconBook,
                ],
                [
                    'label' => 'Tugas Aktif',
                    'value' => '3',
                    'delta' => '2 segera',
                    'trend' => 'down',
                    'note' => 'minggu ini',
                    'icon' => $iconFile,
                ],
                [
                    'label' => 'Kehadiran',
                    'value' => '96%',
                    'delta' => '2.0%',
                    'trend' => 'up',
                    'note' => 'rekap semester',
                    'icon' => $iconCheck,
                ],
                [
                    'label' => 'Pengumuman TU',
                    'value' => '2',
                    'delta' => 'Terbaru',
                    'trend' => 'up',
                    'note' => 'informasi sekolah',
                    'icon' => $iconUsers,
                ],
            ],
        ]);
    })->middleware('role:'.User::ROLE_SISWA)->name('siswa.dashboard');

    Route::middleware('role:'.User::ROLE_SISWA)->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('data', [StudentPortalController::class, 'edit'])->name('data.edit');
        Route::put('data', [StudentPortalController::class, 'update'])->name('data.update');
        Route::get('data/orang-tua', [StudentPortalController::class, 'parents'])->name('data.parents');
        Route::put('data/orang-tua', [StudentPortalController::class, 'updateParents'])->name('data.parents.update');
        Route::get('data/pendidikan', [StudentPortalController::class, 'education'])->name('data.education');
        Route::put('data/pendidikan', [StudentPortalController::class, 'updateEducation'])->name('data.education.update');
        Route::get('data/kegemaran', [StudentPortalController::class, 'hobbies'])->name('data.hobbies');
        Route::put('data/kegemaran', [StudentPortalController::class, 'updateHobbies'])->name('data.hobbies.update');

        Route::get('absensi', [PortalAbsensiController::class, 'index'])->name('absensi');
        Route::get('absensi/riwayat', [PortalAbsensiController::class, 'riwayat'])->name('absensi.riwayat');

        Route::get('berkas', [StudentPortalController::class, 'documents'])->name('berkas.index');
        Route::post('berkas', [StudentPortalController::class, 'uploadDocument'])->name('berkas.store');
        Route::get('berkas/{submission}', [StudentPortalController::class, 'showDocumentFile'])->name('berkas.file');
        Route::delete('berkas/{submission}', [StudentPortalController::class, 'destroyDocument'])->name('berkas.destroy');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
