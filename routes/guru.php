<?php

use App\Http\Controllers\Admin\BerkasGuruController;
use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\GuruImportController;
use App\Http\Controllers\Admin\LokasiArsipController;
use App\Http\Controllers\Admin\PegawaiDossierController;
use App\Http\Controllers\Admin\PegawaiDukController;

Route::prefix('guru')->as('guru.')->middleware('permission:guru')->group(function () {
    // Rute statis wajib sebelum /{guru}
    Route::get('/', [GuruController::class, 'index'])->name('index');
    Route::get('/create', [GuruController::class, 'create'])->name('create');
    Route::post('/', [GuruController::class, 'store'])->name('store');
    Route::delete('/hapus-semua', [GuruController::class, 'destroyAll'])->name('destroy-all');

    Route::get('/import-template', [GuruImportController::class, 'downloadTemplate'])->name('import-template');
    Route::post('/import', [GuruImportController::class, 'import'])->name('import');
    Route::post('/import/prepare', [GuruImportController::class, 'prepare'])->name('import.prepare');
    Route::post('/import/chunk', [GuruImportController::class, 'processChunk'])->name('import.chunk');
    Route::delete('/import/batch/{batchId}', [GuruImportController::class, 'cancel'])->name('import.cancel');

    Route::get('/duk', [PegawaiDukController::class, 'index'])->name('duk.index');
    Route::get('/duk/cetak', [PegawaiDukController::class, 'cetak'])->name('duk.cetak');
    Route::get('/duk/export', [PegawaiDukController::class, 'exportExcel'])->name('duk.export');

    Route::get('/arsip', [PegawaiDossierController::class, 'rekapArsip'])->name('arsip.index');

    // Detail & tab dossier
    Route::get('/{guru}', [GuruController::class, 'show'])->name('show');
    Route::get('/{guru}/edit', [GuruController::class, 'edit'])->name('edit');
    Route::put('/{guru}', [GuruController::class, 'update'])->name('update');
    Route::delete('/{guru}', [GuruController::class, 'destroy'])->name('destroy');

    Route::get('/{guru}/keluarga', [GuruController::class, 'keluarga'])->name('keluarga');
    Route::get('/{guru}/pendidikan', [GuruController::class, 'pendidikan'])->name('pendidikan');
    Route::get('/{guru}/jabatan', [GuruController::class, 'jabatan'])->name('jabatan');
    Route::get('/{guru}/berkas', [GuruController::class, 'berkas'])->name('berkas');

    Route::get('/{guru}/cetak-buku-induk', [GuruController::class, 'cetakBukuInduk'])->name('cetak-buku-induk');
    Route::get('/{guru}/cetak-kartu', [GuruController::class, 'cetakKartu'])->name('cetak-kartu');

    Route::post('/{guru}/foto', [GuruController::class, 'updateFoto'])->name('foto.update');
    Route::delete('/{guru}/foto', [GuruController::class, 'destroyFoto'])->name('foto.destroy');

    Route::patch('/{guru}/toggle-status', [GuruController::class, 'toggleStatus'])->name('toggle-status');
    Route::post('/{guru}/reset-password', [GuruController::class, 'resetPassword'])->name('reset-password');

    Route::post('/{guru}/arsip-lokasi', [PegawaiDossierController::class, 'updateLokasiFisik'])->name('arsip.lokasi');

    Route::post('/{guru}/keluarga', [PegawaiDossierController::class, 'storeKeluarga'])->name('keluarga.store');
    Route::delete('/{guru}/keluarga/{keluarga}', [PegawaiDossierController::class, 'destroyKeluarga'])->name('keluarga.destroy');

    Route::post('/{guru}/pendidikan', [PegawaiDossierController::class, 'storePendidikan'])->name('pendidikan.store');
    Route::delete('/{guru}/pendidikan/{pendidikan}', [PegawaiDossierController::class, 'destroyPendidikan'])->name('pendidikan.destroy');

    Route::post('/{guru}/jabatan', [PegawaiDossierController::class, 'storeJabatan'])->name('jabatan.store');
    Route::delete('/{guru}/jabatan/{jabatan}', [PegawaiDossierController::class, 'destroyJabatan'])->name('jabatan.destroy');

    Route::post('/{guru}/dokumen', [PegawaiDossierController::class, 'storeDokumen'])->name('dokumen.store');
    Route::get('/{guru}/dokumen/{dokumen}/download', [PegawaiDossierController::class, 'downloadDokumen'])->name('dokumen.download');
    Route::delete('/{guru}/dokumen/{dokumen}', [PegawaiDossierController::class, 'destroyDokumen'])->name('dokumen.destroy');
});

Route::prefix('berkas-guru')->as('berkas-guru.')->middleware('permission:berkas_guru')->group(function () {
    Route::get('/', [BerkasGuruController::class, 'index'])->name('index');
    Route::get('/create', [BerkasGuruController::class, 'create'])->name('create');
    Route::post('/', [BerkasGuruController::class, 'store'])->name('store');
    Route::get('/{berkasGuru}/edit', [BerkasGuruController::class, 'edit'])->name('edit');
    Route::put('/{berkasGuru}', [BerkasGuruController::class, 'update'])->name('update');
    Route::delete('/{berkasGuru}', [BerkasGuruController::class, 'destroy'])->name('destroy');
    Route::patch('/{berkasGuru}/toggle-wajib', [BerkasGuruController::class, 'toggleWajib'])->name('toggle-wajib');
    Route::patch('/{berkasGuru}/toggle-status', [BerkasGuruController::class, 'toggleStatus'])->name('toggle-status');
});

Route::prefix('lokasi-arsip')->as('lokasi-arsip.')->middleware('permission:lokasi_arsip')->group(function () {
    Route::get('/', [LokasiArsipController::class, 'index'])->name('index');
    Route::get('/create', [LokasiArsipController::class, 'create'])->name('create');
    Route::post('/', [LokasiArsipController::class, 'store'])->name('store');
    Route::get('/export', [LokasiArsipController::class, 'export'])->name('export');
    Route::get('/{lokasiArsip}', [LokasiArsipController::class, 'show'])->name('show');
    Route::get('/{lokasiArsip}/edit', [LokasiArsipController::class, 'edit'])->name('edit');
    Route::put('/{lokasiArsip}', [LokasiArsipController::class, 'update'])->name('update');
    Route::delete('/{lokasiArsip}', [LokasiArsipController::class, 'destroy'])->name('destroy');
    Route::post('/{lokasiArsip}/assign-pegawai', [LokasiArsipController::class, 'assignPegawai'])->name('assign-pegawai');
    Route::delete('/{lokasiArsip}/pegawai/{guru}', [LokasiArsipController::class, 'removePegawai'])->name('remove-pegawai');
    Route::get('/{lokasiArsip}/cetak-label', [LokasiArsipController::class, 'cetakLabel'])->name('cetak-label');
});
