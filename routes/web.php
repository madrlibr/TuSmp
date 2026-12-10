<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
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

    Route::middleware('role:'.User::ROLE_ADMIN)->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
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
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
