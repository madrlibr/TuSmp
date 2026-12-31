<?php

use App\Http\Controllers\Absensi\AbsensiMandiriGuruController;
use App\Http\Controllers\Absensi\AbsensiMandiriTendikController;
use App\Http\Controllers\Absensi\KoreksiSlotGuruController;
use App\Http\Controllers\Absensi\CetakKartuController;
use App\Http\Controllers\Absensi\ImportAbsensiController;
use App\Http\Controllers\Absensi\JadwalHarianController;
use App\Http\Controllers\Absensi\KalenderLiburController;
use App\Http\Controllers\Absensi\KoreksiController;
use App\Http\Controllers\Absensi\KoreksiMassalController;
use App\Http\Controllers\Absensi\ManualAbsensiController;
use App\Http\Controllers\Absensi\PengaturanLokasiController;
use App\Http\Controllers\Absensi\RekapController;
use App\Http\Controllers\Absensi\ScanController;
use App\Http\Controllers\Absensi\TahunAjaranController;
use App\Http\Controllers\Admin\AlumniController;
use App\Http\Controllers\Admin\BukuIndukController;
use App\Http\Controllers\Admin\HakAksesController;
use App\Http\Controllers\Admin\HasilSurveyController;
use App\Http\Controllers\Admin\GuruPengajarController;
use App\Http\Controllers\Admin\JadwalPelajaranController;
use App\Http\Controllers\Admin\JamPelajaranController;
use App\Http\Controllers\Admin\KategoriSurveyController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Admin\ManajemenPasswordController;
use App\Http\Controllers\Admin\MataPelajaranController;
use App\Http\Controllers\Admin\PertanyaanSurveyController;
use App\Http\Controllers\Admin\PromosiKelasController;
use App\Http\Controllers\Admin\SchoolProfileController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentDocumentController;
use App\Http\Controllers\Admin\SurveyController;
use App\Http\Controllers\Admin\TingkatController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WaliKelasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Guru\WaliKelasSurveyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Siswa\PortalAbsensiController;
use App\Http\Controllers\Siswa\PortalSurveyController;
use App\Http\Controllers\Siswa\StudentPortalController;
use App\Models\Berita;
use App\Models\GaleriSekolah;
use App\Models\KalenderLibur;
use App\Models\Kelas;
use App\Models\SchoolBanner;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Tingkat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $profile = SchoolProfile::current();

    $prestasiTercatat = Student::query()
        ->where(function ($query) {
            $query->where(function ($q) {
                $q->whereNotNull('prestasi_1')->where('prestasi_1', '!=', '');
            })
                ->orWhere(function ($q) {
                    $q->whereNotNull('prestasi_2')->where('prestasi_2', '!=', '');
                })
                ->orWhere(function ($q) {
                    $q->whereNotNull('prestasi_3')->where('prestasi_3', '!=', '');
                });
        })
        ->count();

    return view('welcome', [
        'banners' => SchoolBanner::query()
            ->active()
            ->ordered()
            ->get(),
        'profile' => $profile,
        'beritas' => Berita::query()
            ->active()
            ->published()
            ->latestFirst()
            ->limit(4)
            ->get(),
        'agendas' => KalenderLibur::query()
            ->where('cakupan', 'seluruh')
            ->whereDate('tanggal_selesai', '>=', now()->toDateString())
            ->orderBy('tanggal_mulai')
            ->limit(5)
            ->get(),
        'galeris' => GaleriSekolah::query()
            ->active()
            ->ordered()
            ->limit(6)
            ->get(),
        'stats' => [
            'siswa' => Student::query()->count(),
            'rombel' => Kelas::query()->count(),
            'tingkat' => Tingkat::query()->count(),
            'prestasi' => $profile?->achievement_count ?? $prestasiTercatat,
        ],
    ]);
});

Route::get('/berita/{berita}', function (int $berita) {
    $item = Berita::query()->active()->published()->findOrFail($berita);

    return view('publik-detail', [
        'profile' => SchoolProfile::current(),
        'kicker' => $item->kategoriLabel(),
        'title' => $item->judul,
        'meta' => $item->tanggal_terbit->translatedFormat('l, d F Y'),
        'imageUrl' => $item->imageUrl(),
        'imageAlt' => $item->judul,
        'videoEmbedUrl' => null,
        'body' => $item->isi ?: $item->ringkasan,
        'backUrl' => url('/#berita'),
        'backLabel' => 'Berita & Pengumuman',
    ]);
})->name('publik.berita.show');

Route::get('/agenda/{agenda}', function (int $agenda) {
    $item = KalenderLibur::query()
        ->where('cakupan', 'seluruh')
        ->findOrFail($agenda);

    $title = $item->keterangan ?: ($item->tipe === 'acara' ? 'Acara Sekolah' : 'Hari Libur');
    $meta = $item->tanggal_mulai->translatedFormat('l, d F Y')
        .($item->tanggal_selesai->ne($item->tanggal_mulai)
            ? ' — '.$item->tanggal_selesai->translatedFormat('l, d F Y')
            : '');

    return view('publik-detail', [
        'profile' => SchoolProfile::current(),
        'kicker' => 'Agenda / Kalender Akademik',
        'title' => $title,
        'meta' => $meta.' · '.($item->tipe === 'acara' ? 'Acara' : 'Libur'),
        'imageUrl' => null,
        'imageAlt' => $title,
        'videoEmbedUrl' => null,
        'body' => null,
        'backUrl' => url('/#agenda'),
        'backLabel' => 'Agenda',
    ]);
})->name('publik.agenda.show');

Route::get('/galeri/{galeri}', function (int $galeri) {
    $item = GaleriSekolah::query()->active()->findOrFail($galeri);

    return view('publik-detail', [
        'profile' => SchoolProfile::current(),
        'kicker' => 'Galeri',
        'title' => $item->judul ?: ($item->alt_text ?: 'Galeri Sekolah'),
        'meta' => $item->isVideo() ? 'Video kegiatan sekolah' : 'Foto kegiatan sekolah',
        'imageUrl' => $item->isVideo() ? null : $item->imageUrl(),
        'imageAlt' => $item->alt_text ?: $item->judul,
        'videoEmbedUrl' => $item->isVideo() ? $item->youtubeEmbedUrl() : null,
        'body' => $item->alt_text,
        'backUrl' => url('/#galeri'),
        'backLabel' => 'Galeri',
    ]);
})->name('publik.galeri.show');

Route::get('/dashboard', function (Request $request) {
    return redirect()->route($request->user()->dashboardRouteName());
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    $iconUsers = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg>';
    $iconBook = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20"/></svg>';
    $iconFile = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>';
    $iconCheck = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>';

    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->middleware(['role:'.User::ROLE_ADMIN, 'permission:dashboard,view'])->name('admin.dashboard');

    Route::middleware('permission:absensi_scan')->group(function () {
        Route::get('absensi/scan', [ScanController::class, 'index'])->name('absensi.scan');
        Route::post('absensi/scan', [ScanController::class, 'scan'])->name('absensi.scan.store');
    });

    Route::middleware('permission:absensi_manual')->group(function () {
        Route::get('absensi/manual', [ManualAbsensiController::class, 'index'])->name('absensi.manual');
        Route::post('absensi/manual', [ManualAbsensiController::class, 'store'])->name('absensi.manual.store');
        Route::get('absensi/manual/data', [ManualAbsensiController::class, 'data'])->name('absensi.manual.data');
    });

    Route::middleware('permission:absensi_koreksi')->group(function () {
        Route::get('absensi/koreksi', [KoreksiController::class, 'index'])->name('absensi.koreksi.index');
        Route::put('absensi/koreksi/{absensi}', [KoreksiController::class, 'update'])->name('absensi.koreksi.update');
    });

    Route::middleware('permission:absensi_koreksi_massal')->group(function () {
        Route::get('absensi/koreksi-massal', [KoreksiMassalController::class, 'index'])->name('admin.koreksi-massal.index');
        Route::post('absensi/koreksi-massal/pratinjau', [KoreksiMassalController::class, 'preview'])->name('admin.koreksi-massal.preview');
        Route::post('absensi/koreksi-massal', [KoreksiMassalController::class, 'apply'])->name('admin.koreksi-massal.apply');
    });

    Route::middleware('permission:absensi_rekap,view')->group(function () {
        Route::get('absensi/rekap', [RekapController::class, 'index'])->name('admin.rekap.index');
        Route::get('absensi/rekap/pratinjau', [RekapController::class, 'preview'])->name('admin.rekap.preview');
        Route::post('absensi/guru/slots/{slot}/koreksi', [KoreksiSlotGuruController::class, 'update'])
            ->middleware('role:'.User::ROLE_ADMIN)
            ->name('admin.guru.slots.koreksi');
        Route::get('absensi/rekap/guru', [RekapController::class, 'indexGuru'])->name('admin.rekap.guru.index');
        Route::get('absensi/rekap/guru/pratinjau', [RekapController::class, 'previewGuru'])->name('admin.rekap.guru.preview');
        Route::get('absensi/rekap/guru/export-pdf', [RekapController::class, 'exportPdfGuru'])->name('admin.rekap.guru.export-pdf');
        Route::get('absensi/rekap/guru/export-excel', [RekapController::class, 'exportExcelGuru'])->name('admin.rekap.guru.export-excel');
        Route::get('absensi/rekap/tendik', [RekapController::class, 'indexTendik'])->name('admin.rekap.tendik.index');
        Route::get('absensi/rekap/tendik/{user}/detail', [RekapController::class, 'detailTendik'])->name('admin.rekap.tendik.detail');
        Route::get('absensi/rekap/tendik/{user}/detail/export-pdf', [RekapController::class, 'exportPdfTendikDetail'])->name('admin.rekap.tendik.detail.export-pdf');
        Route::get('absensi/rekap/tendik/{user}/detail/export-excel', [RekapController::class, 'exportExcelTendikDetail'])->name('admin.rekap.tendik.detail.export-excel');
        Route::get('absensi/rekap/guru/{user}/detail', [RekapController::class, 'detailGuru'])->name('admin.rekap.guru.detail');
        Route::get('absensi/rekap/guru/{user}/detail/export-pdf', [RekapController::class, 'exportPdfGuruDetail'])->name('admin.rekap.guru.detail.export-pdf');
        Route::get('absensi/rekap/guru/{user}/detail/export-excel', [RekapController::class, 'exportExcelGuruDetail'])->name('admin.rekap.guru.detail.export-excel');
        Route::get('absensi/rekap/export-excel', [RekapController::class, 'exportExcel'])->name('admin.rekap.export-excel');
        Route::get('absensi/rekap/export-pdf', [RekapController::class, 'exportPdf'])->name('admin.rekap.export-pdf');
    });

    Route::middleware('permission:absensi_import')->group(function () {
        Route::get('absensi/import', [ImportAbsensiController::class, 'index'])->name('admin.absensi-import.index');
        Route::post('absensi/import', [ImportAbsensiController::class, 'store'])->name('admin.absensi-import.store');
        Route::get('absensi/import/template', [ImportAbsensiController::class, 'template'])->name('admin.absensi-import.template');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('role:'.User::ROLE_ADMIN)->group(function () {
            Route::get('ruangan/{ruangan}/qr', [RuanganController::class, 'qr'])->name('ruangan.qr');
            Route::get('ruangan/{ruangan}/qr/pdf', [RuanganController::class, 'qrPdf'])->name('ruangan.qr.pdf');
            Route::post('ruangan/{ruangan}/qr/reset', [RuanganController::class, 'resetQr'])->name('ruangan.qr.reset');
            Route::resource('ruangan', RuanganController::class);
        });

        Route::middleware('permission:profile_sekolah')->group(function () {
            Route::get('profile_sekolah', [SchoolProfileController::class, 'index'])->name('profile_sekolah.index');
            Route::get('profile_sekolah/sambutan', [SchoolProfileController::class, 'sambutan'])->name('profile_sekolah.sambutan');
            Route::get('profile_sekolah/banners', [SchoolProfileController::class, 'banners'])->name('profile_sekolah.banners.index');
            Route::get('profile_sekolah/hero', [SchoolProfileController::class, 'hero'])->name('profile_sekolah.hero');
            Route::get('profile_sekolah/statistik', [SchoolProfileController::class, 'statistik'])->name('profile_sekolah.statistik');
            Route::get('profile_sekolah/kontak', [SchoolProfileController::class, 'kontak'])->name('profile_sekolah.kontak');
            Route::get('profile_sekolah/berita', [SchoolProfileController::class, 'berita'])->name('profile_sekolah.berita');
            Route::get('profile_sekolah/agenda', [SchoolProfileController::class, 'agenda'])->name('profile_sekolah.agenda');
            Route::get('profile_sekolah/galeri', [SchoolProfileController::class, 'galeri'])->name('profile_sekolah.galeri');
            Route::get('profile_sekolah/cta', [SchoolProfileController::class, 'cta'])->name('profile_sekolah.cta');
            Route::get('profile_sekolah/logo', [SchoolProfileController::class, 'logo'])->name('profile_sekolah.logo');
            Route::put('profile_sekolah', [SchoolProfileController::class, 'update'])->name('profile_sekolah.update');
            Route::put('profile_sekolah/kontak', [SchoolProfileController::class, 'updateContact'])->name('profile_sekolah.kontak.update');
            Route::put('profile_sekolah/hero', [SchoolProfileController::class, 'updateHero'])->name('profile_sekolah.hero.update');
            Route::put('profile_sekolah/statistik', [SchoolProfileController::class, 'updateStatistik'])->name('profile_sekolah.statistik.update');
            Route::put('profile_sekolah/cta', [SchoolProfileController::class, 'updateCallToAction'])->name('profile_sekolah.cta.update');
            Route::put('profile_sekolah/logo', [SchoolProfileController::class, 'updateLogo'])->name('profile_sekolah.logo.update');
            Route::post('profile_sekolah/banners', [SchoolProfileController::class, 'storeBanner'])->name('profile_sekolah.banners.store');
            Route::put('profile_sekolah/banners/{banner}', [SchoolProfileController::class, 'updateBanner'])->name('profile_sekolah.banners.update');
            Route::delete('profile_sekolah/banners/{banner}', [SchoolProfileController::class, 'destroyBanner'])->name('profile_sekolah.banners.destroy');
            Route::post('profile_sekolah/berita', [SchoolProfileController::class, 'storeBerita'])->name('profile_sekolah.berita.store');
            Route::put('profile_sekolah/berita/{berita}', [SchoolProfileController::class, 'updateBerita'])->name('profile_sekolah.berita.update');
            Route::delete('profile_sekolah/berita/{berita}', [SchoolProfileController::class, 'destroyBerita'])->name('profile_sekolah.berita.destroy');
            Route::post('profile_sekolah/galeri', [SchoolProfileController::class, 'storeGaleri'])->name('profile_sekolah.galeri.store');
            Route::put('profile_sekolah/galeri/{galeri}', [SchoolProfileController::class, 'updateGaleri'])->name('profile_sekolah.galeri.update');
            Route::delete('profile_sekolah/galeri/{galeri}', [SchoolProfileController::class, 'destroyGaleri'])->name('profile_sekolah.galeri.destroy');
        });

        Route::middleware('permission:users')->group(function () {
            Route::resource('users', UserController::class)->except(['show']);
        });

        Route::middleware('permission:hak_akses')->group(function () {
            Route::get('hak-akses', [HakAksesController::class, 'index'])->name('hak-akses.index');
            Route::get('hak-akses/role/{role}', [HakAksesController::class, 'editRole'])->name('hak-akses.role.edit');
            Route::put('hak-akses/role/{role}', [HakAksesController::class, 'updateRole'])->name('hak-akses.role.update');
            Route::delete('hak-akses/role/{role}', [HakAksesController::class, 'destroyRole'])->name('hak-akses.role.destroy');
            Route::get('hak-akses/{user}/atur', [HakAksesController::class, 'edit'])->name('hak-akses.edit');
            Route::put('hak-akses/{user}', [HakAksesController::class, 'update'])->name('hak-akses.update');
            Route::delete('hak-akses/{user}', [HakAksesController::class, 'destroy'])->name('hak-akses.destroy');
        });

        Route::middleware('permission:manajemen_password')
            ->prefix('manajemen-password')
            ->name('manajemen-password.')
            ->group(function () {
                Route::get('/', [ManajemenPasswordController::class, 'index'])->name('index');
                Route::get('atur', [ManajemenPasswordController::class, 'atur'])->name('atur');
                Route::get('export', [ManajemenPasswordController::class, 'export'])->name('export');
                Route::get('cetak', [ManajemenPasswordController::class, 'cetak'])->name('cetak');
                Route::get('cetak/siswa/{student}', [ManajemenPasswordController::class, 'cetakSiswa'])->name('cetak-siswa');
                Route::get('siswa/{student}/password', [ManajemenPasswordController::class, 'editSiswa'])->name('siswa.edit');
                Route::post('siswa/{student}/password', [ManajemenPasswordController::class, 'updateSiswa'])->name('siswa.update');
                Route::post('ubah', [ManajemenPasswordController::class, 'update'])->name('update');
            });

        Route::middleware('permission:tingkat')->group(function () {
            Route::resource('tingkat', TingkatController::class)->parameters(['tingkat' => 'tingkat'])->except(['show']);
        });

        Route::middleware('permission:mata_pelajaran')->group(function () {
            Route::prefix('mata-pelajaran')->name('mata-pelajaran.')->group(function () {
                Route::get('export', [MataPelajaranController::class, 'export'])->name('export');
                Route::get('export/download', [MataPelajaranController::class, 'exportDownload'])->name('export.download');
                Route::get('import', [MataPelajaranController::class, 'importForm'])->name('import');
                Route::post('import', [MataPelajaranController::class, 'importStore'])->name('import.store');
                Route::get('import-template', [MataPelajaranController::class, 'importTemplate'])->name('import-template');
            });
            Route::resource('mata-pelajaran', MataPelajaranController::class)
                ->parameters(['mata-pelajaran' => 'mataPelajaran'])
                ->except(['show']);
        });

        Route::middleware('permission:guru_pengajar')->group(function () {
            Route::resource('guru-pengajar', GuruPengajarController::class)
                ->parameters(['guru-pengajar' => 'guruPengajar'])
                ->except(['show']);
        });

        Route::middleware('permission:jam_pelajaran')->group(function () {
            Route::get('jam-pelajaran/data', [JamPelajaranController::class, 'data'])->name('jam-pelajaran.data');
            Route::post('jam-pelajaran/{jamPelajaran}/geser', [JamPelajaranController::class, 'move'])->middleware('permission:jam_pelajaran,update')->name('jam-pelajaran.move');
            Route::resource('jam-pelajaran', JamPelajaranController::class)
                ->parameters(['jam-pelajaran' => 'jamPelajaran'])
                ->except(['show']);
        });

        Route::middleware('permission:jadwal_pelajaran')->prefix('jadwal-pelajaran')->name('jadwal-pelajaran.')->group(function () {
            Route::get('/', [JadwalPelajaranController::class, 'index'])->name('index');
            Route::get('export', [JadwalPelajaranController::class, 'exportPage'])->name('export');
            Route::get('export/pdf', [JadwalPelajaranController::class, 'exportPdf'])->name('export.pdf');
            Route::get('export/excel', [JadwalPelajaranController::class, 'exportExcel'])->name('export.excel');
            Route::get('sel', [JadwalPelajaranController::class, 'edit'])->name('edit');
            Route::put('sel', [JadwalPelajaranController::class, 'update'])->name('cell.update');
            Route::delete('baris', [JadwalPelajaranController::class, 'clearRow'])->name('row.clear');
        });

        Route::middleware('permission:kelas')->group(function () {
            Route::patch('kelas/bulk-tingkat', [KelasController::class, 'bulkUpdateTingkat'])->name('kelas.bulk-tingkat');
            Route::delete('kelas/bulk-destroy', [KelasController::class, 'bulkDestroy'])->name('kelas.bulk-destroy');
            Route::delete('kelas/destroy-all', [KelasController::class, 'destroyAll'])->name('kelas.destroy-all');
            Route::get('kelas/{kelas}/qr', [KelasController::class, 'qr'])->name('kelas.qr');
            Route::get('kelas/{kelas}/qr/pdf', [KelasController::class, 'qrPdf'])->name('kelas.qr.pdf');
            Route::post('kelas/{kelas}/qr/reset', [KelasController::class, 'resetQr'])->name('kelas.qr.reset');
            Route::resource('kelas', KelasController::class)->parameters(['kelas' => 'kelas'])->except(['show']);
        });

        Route::middleware('permission:wali_kelas')->group(function () {
            Route::resource('wali-kelas', WaliKelasController::class)
                ->parameters(['wali-kelas' => 'waliKelas'])
                ->except(['show']);
        });

        Route::middleware('permission:survey')->group(function () {
            Route::resource('survey', SurveyController::class)
                ->parameters(['survey' => 'survey'])
                ->except(['show']);
        });

        Route::middleware('permission:kategori_survey')->group(function () {
            Route::resource('kategori-survey', KategoriSurveyController::class)
                ->parameters(['kategori-survey' => 'kategoriSurvey'])
                ->except(['show']);
        });

        Route::middleware('permission:pertanyaan_survey')->group(function () {
            Route::get('pertanyaan-survey/export', [PertanyaanSurveyController::class, 'exportDownload'])->name('pertanyaan-survey.export');
            Route::get('pertanyaan-survey/import', [PertanyaanSurveyController::class, 'importForm'])->name('pertanyaan-survey.import');
            Route::post('pertanyaan-survey/import', [PertanyaanSurveyController::class, 'importStore'])->name('pertanyaan-survey.import.store');
            Route::get('pertanyaan-survey/import-template', [PertanyaanSurveyController::class, 'importTemplate'])->name('pertanyaan-survey.import-template');
            Route::resource('pertanyaan-survey', PertanyaanSurveyController::class)
                ->parameters(['pertanyaan-survey' => 'pertanyaanSurvey'])
                ->except(['show']);
        });

        Route::middleware('permission:hasil_survey,view')->prefix('hasil-survey')->name('hasil-survey.')->group(function () {
            Route::get('/', [HasilSurveyController::class, 'index'])->name('index');
            Route::get('export-pdf', [HasilSurveyController::class, 'exportPdf'])->name('export-pdf');
            Route::get('export-excel', [HasilSurveyController::class, 'exportExcel'])->name('export-excel');
            Route::get('{kelas}/export-pdf', [HasilSurveyController::class, 'exportPdfKelas'])->name('show.export-pdf');
            Route::get('{kelas}/export-excel', [HasilSurveyController::class, 'exportExcelKelas'])->name('show.export-excel');
            Route::get('{kelas}', [HasilSurveyController::class, 'show'])->name('show');
        });

        Route::middleware('permission:documents')->group(function () {
            Route::resource('documents', StudentDocumentController::class)->parameters(['documents' => 'document'])->except(['show']);
        });

        Route::middleware('permission:naik_kelas')->group(function () {
            Route::get('naik-kelas', [PromosiKelasController::class, 'index'])->name('naik-kelas.index');
            Route::post('naik-kelas', [PromosiKelasController::class, 'store'])->name('naik-kelas.store');
        });

        Route::middleware('permission:alumni,view')->group(function () {
            Route::get('alumni', [AlumniController::class, 'index'])->name('alumni.index');
            Route::get('alumni/{alumni}', [AlumniController::class, 'show'])->name('alumni.show');
        });

        Route::middleware('permission:tahun_ajaran')->group(function () {
            Route::resource('tahun-ajaran', TahunAjaranController::class)
                ->parameters(['tahun-ajaran' => 'tahunAjaran'])
                ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        });

        Route::middleware('permission:jadwal_harian')->group(function () {
            Route::resource('jadwal-harian', JadwalHarianController::class)
                ->parameters(['jadwal-harian' => 'jadwalHarian'])
                ->only(['index', 'update']);
            Route::put('jadwal-harian', [JadwalHarianController::class, 'updateAll'])->name('jadwal-harian.update-all');
        });

        Route::middleware('permission:kalender_libur')->group(function () {
            Route::post('kalender-libur/hapus-banyak', [KalenderLiburController::class, 'hapusBanyak'])->middleware('permission:kalender_libur,delete')->name('kalender-libur.hapus-banyak');
            Route::get('kalender-libur/api', [KalenderLiburController::class, 'api'])->name('kalender-libur.api');
            Route::post('kalender-libur/api', [KalenderLiburController::class, 'simpanApi'])->name('kalender-libur.api.store');
            Route::resource('kalender-libur', KalenderLiburController::class)
                ->parameters(['kalender-libur' => 'kalenderLibur'])
                ->only(['index', 'store', 'update', 'destroy']);
        });

        Route::middleware('permission:cetak_kartu,view')->prefix('cetak-kartu-masal')->as('cetak-kartu-masal.')->group(function () {
            Route::get('/', [CetakKartuController::class, 'index'])->name('index');
            Route::match(['get', 'post'], 'preview', [CetakKartuController::class, 'preview'])->name('preview');
            Route::match(['get', 'post'], 'cetak', [CetakKartuController::class, 'cetak'])->name('cetak');
            Route::get('siswa-by-kelas/{kelas}', [CetakKartuController::class, 'getSiswaByKelas'])->name('siswa-by-kelas');
            Route::get('semua-siswa', [CetakKartuController::class, 'getSemuaSiswa'])->name('semua-siswa');
        });

        Route::middleware('permission:pengaturan_lokasi')->group(function () {
            Route::get('pengaturan-lokasi', [PengaturanLokasiController::class, 'index'])->name('pengaturan-lokasi.index');
            Route::put('pengaturan-lokasi', [PengaturanLokasiController::class, 'update'])->name('pengaturan-lokasi.update');
        });

        Route::middleware('permission:students')->group(function () {
            Route::get('students/{student}/kartu', [StudentController::class, 'kartu'])->name('students.kartu');
            Route::get('students/{student}/buku-induk', [StudentController::class, 'bukuInduk'])->name('students.buku-induk');

            Route::prefix('buku-induk')->name('buku-induk.')->group(function () {
                Route::get('/', [BukuIndukController::class, 'index'])->name('index');
                Route::get('kurikulum-merdeka', [BukuIndukController::class, 'kurikulumMerdeka'])->name('kurikulum-merdeka');
                Route::get('kurikulum-merdeka/pdf', [BukuIndukController::class, 'downloadKurikulumMerdekaPdf'])->name('kurikulum-merdeka.pdf');
            });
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
                ->middleware(['throttle:generate-nipd', 'permission:students,update'])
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

        require __DIR__.'/guru.php';
        require __DIR__.'/tendik.php';
    });

    Route::get('/guru/dashboard', [DashboardController::class, 'guru'])
        ->middleware(['role:'.User::ROLE_GURU, 'permission:dashboard,view'])->name('guru.dashboard');

    Route::middleware('role:'.User::ROLE_GURU)->group(function () {
        Route::get('/guru/absensi', [AbsensiMandiriGuruController::class, 'index'])->name('guru.absensi.index');
        Route::post('/guru/absensi/mandiri', [AbsensiMandiriGuruController::class, 'store'])->name('guru.absensi.mandiri.store');
        Route::get('/guru/wali-kelas/survey', [WaliKelasSurveyController::class, 'index'])->name('guru.wali-kelas.survey');
    });

    Route::middleware('role:'.User::ROLE_TENDIK)->group(function () {
        Route::get('/tendik/absensi', [AbsensiMandiriTendikController::class, 'index'])->name('tendik.absensi.index');
        Route::post('/tendik/absensi/mandiri', [AbsensiMandiriTendikController::class, 'store'])->name('tendik.absensi.mandiri.store');
    });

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
    })->middleware(['role:'.User::ROLE_TENDIK, 'permission:dashboard,view'])->name('tendik.dashboard');

    Route::get('/siswa/dashboard', [DashboardController::class, 'siswa'])
        ->middleware(['role:'.User::ROLE_SISWA, 'permission:dashboard,view'])->name('siswa.dashboard');

    Route::middleware(['role:'.User::ROLE_SISWA, 'permission:portal_siswa'])->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('data', [StudentPortalController::class, 'show'])->name('data.show');
        Route::get('data/biodata', [StudentPortalController::class, 'biodata'])->name('data.biodata');
        Route::get('data/edit', [StudentPortalController::class, 'edit'])->name('data.edit');
        Route::put('data', [StudentPortalController::class, 'update'])->name('data.update');
        Route::get('data/orang-tua', [StudentPortalController::class, 'parents'])->name('data.parents');
        Route::put('data/orang-tua', [StudentPortalController::class, 'updateParents'])->name('data.parents.update');
        Route::get('data/pendidikan', [StudentPortalController::class, 'education'])->name('data.education');
        Route::put('data/pendidikan', [StudentPortalController::class, 'updateEducation'])->name('data.education.update');
        Route::get('data/kegemaran', [StudentPortalController::class, 'hobbies'])->name('data.hobbies');
        Route::put('data/kegemaran', [StudentPortalController::class, 'updateHobbies'])->name('data.hobbies.update');

        Route::get('absensi', [PortalAbsensiController::class, 'index'])->name('absensi');
        Route::get('absensi/riwayat', [PortalAbsensiController::class, 'riwayat'])->name('absensi.riwayat');

        Route::get('survey', [PortalSurveyController::class, 'index'])->name('survey.index');
        Route::get('survey/riwayat', [PortalSurveyController::class, 'riwayat'])->name('survey.riwayat');
        Route::get('survey/{survey}/mulai', [PortalSurveyController::class, 'start'])->name('survey.start');
        Route::post('survey/{survey}/kirim', [PortalSurveyController::class, 'store'])->name('survey.store');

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
