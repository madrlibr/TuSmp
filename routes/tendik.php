<?php

use App\Http\Controllers\Admin\TendikController;
use App\Http\Controllers\Admin\TendikImportController;

Route::prefix('tendik')->as('tendik.')->middleware('permission:tendik')->group(function () {
    // Rute statis wajib sebelum /{tendik}
    Route::get('/', [TendikController::class, 'index'])->name('index');
    Route::get('/create', [TendikController::class, 'create'])->name('create');
    Route::post('/', [TendikController::class, 'store'])->name('store');
    Route::delete('/hapus-semua', [TendikController::class, 'destroyAll'])->name('destroy-all');

    Route::get('/import-template', [TendikImportController::class, 'downloadTemplate'])->name('import-template');
    Route::post('/import', [TendikImportController::class, 'import'])->name('import');
    Route::post('/import/prepare', [TendikImportController::class, 'prepare'])->name('import.prepare');
    Route::post('/import/chunk', [TendikImportController::class, 'processChunk'])->name('import.chunk');
    Route::delete('/import/batch/{batchId}', [TendikImportController::class, 'cancel'])->name('import.cancel');

    Route::get('/{tendik}', [TendikController::class, 'show'])->name('show');
    Route::get('/{tendik}/edit', [TendikController::class, 'edit'])->name('edit');
    Route::put('/{tendik}', [TendikController::class, 'update'])->name('update');
    Route::delete('/{tendik}', [TendikController::class, 'destroy'])->name('destroy');

    Route::patch('/{tendik}/toggle-status', [TendikController::class, 'toggleStatus'])->name('toggle-status');
    Route::post('/{tendik}/reset-password', [TendikController::class, 'resetPassword'])->name('reset-password');
});
