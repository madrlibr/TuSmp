<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TendikImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TendikImportController extends Controller
{
    /**
     * Unduh berkas template import data tendik (.xlsx atau .csv dengan UTF-8 BOM).
     */
    public function downloadTemplate(Request $request, TendikImportService $importService)
    {
        $format = strtolower((string) $request->query('format', 'csv'));

        if ($format === 'xlsx') {
            $xlsxPath = $importService->generateXlsxTemplateFile($request->user());

            return response()->download($xlsxPath, 'Format_Import_Data_Tendik.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        $csv = $importService->generateCsvTemplate($request->user());

        return response()->streamDownload(static function () use ($csv) {
            echo $csv;
        }, 'Format_Import_Data_Tendik.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Tahap 1 Import Real-Time: Validasi berkas & siapkan sesi potongan baris (chunk).
     */
    public function prepare(Request $request, TendikImportService $importService): JsonResponse
    {
        $this->validateUploadRequest($request);

        $result = $importService->prepareBatch(
            $request->file('file_import'),
            (int) $request->user()->id,
            $request->boolean('update_existing', true),
            $request->boolean('reset_password', false)
        );

        return response()->json($result, $result['status'] ? 200 : 422);
    }

    /**
     * Tahap 2 Import Real-Time: Eksekusi satu potongan baris (chunk) dan kembalikan progres aktual.
     */
    public function processChunk(Request $request, TendikImportService $importService): JsonResponse
    {
        @set_time_limit(120);

        $validated = $request->validate([
            'batch_id' => ['required', 'uuid'],
        ], [
            'batch_id.required' => 'Identitas sesi import tidak ditemukan.',
            'batch_id.uuid' => 'Format identitas sesi import tidak valid.',
        ]);

        $result = $importService->processBatchChunk(
            $validated['batch_id'],
            (int) $request->user()->id
        );

        return response()->json($result, $result['status'] ? 200 : 404);
    }

    /**
     * Batalkan proses import yang sedang berjalan dan bersihkan berkas batch sementara.
     */
    public function cancel(Request $request, string $batchId, TendikImportService $importService): JsonResponse
    {
        $deleted = $importService->cancelBatch($batchId, (int) $request->user()->id);

        return response()->json([
            'status' => true,
            'cancelled' => $deleted,
            'message' => 'Proses import telah dihentikan dan berkas sementara dibersihkan.',
        ]);
    }

    /**
     * Proses import penuh sekaligus (mendukung pengajuan form sinkron maupun JSON fallback).
     */
    public function import(Request $request, TendikImportService $importService)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $this->validateUploadRequest($request);

        $result = $importService->import(
            $request->file('file_import'),
            $request->boolean('update_existing', true),
            $request->boolean('reset_password', false)
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result, $result['status'] ? 200 : 422);
        }

        if (! $result['status']) {
            return redirect()->back()
                ->with('error', $result['message'])
                ->with('import_errors', $result['errors']);
        }

        $redirect = redirect()->route('admin.tendik.index')
            ->with('success', $result['message']);

        if (! empty($result['errors'])) {
            $redirect->with('import_warnings', $result['errors']);
        }

        return $redirect;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateUploadRequest(Request $request): array
    {
        return $request->validate([
            'file_import' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
            'update_existing' => ['nullable', 'boolean'],
            'reset_password' => ['nullable', 'boolean'],
        ], [
            'file_import.required' => 'Pilih file Excel (.xlsx) atau CSV terlebih dahulu.',
            'file_import.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'file_import.max' => 'Ukuran file maksimal 10MB.',
        ]);
    }
}
