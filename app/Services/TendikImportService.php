<?php

namespace App\Services;

use App\Models\Agama;
use App\Models\Tendik;
use App\Models\User;
use App\Services\TendikImport\TendikImportBatchStore;
use App\Services\TendikImport\TendikImportTemplateBuilder;
use App\Services\TendikImport\TendikSpreadsheetParser;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TendikImportService
{
    protected const TRANSACTION_BATCH_SIZE = 100;

    protected TendikSpreadsheetParser $parser;

    protected TendikImportTemplateBuilder $templateBuilder;

    protected TendikImportBatchStore $batchStore;

    public function __construct(
        ?TendikSpreadsheetParser $parser = null,
        ?TendikImportTemplateBuilder $templateBuilder = null,
        ?TendikImportBatchStore $batchStore = null
    ) {
        $this->parser = $parser ?? new TendikSpreadsheetParser;
        $this->templateBuilder = $templateBuilder ?? new TendikImportTemplateBuilder;
        $this->batchStore = $batchStore ?? new TendikImportBatchStore;
    }

    /**
     * Eksekusi penuh import data tendik dari berkas CSV atau Excel (.xlsx / .xls).
     *
     * @return array<string, mixed>
     */
    public function import(
        UploadedFile|string $file,
        bool $updateExisting = true,
        bool $resetPassword = false
    ): array {
        $parsed = $this->validateAndParseFile($file);
        if (! $parsed['status']) {
            return $parsed['error_response'];
        }

        $summary = $this->processPreparedRows(
            $parsed['rows'],
            $updateExisting,
            $resetPassword
        );

        return [
            'status' => true,
            'message' => $this->formatCompletionMessage($summary['imported'], $summary['updated'], $summary['accounts_created']),
            'total' => $summary['total'],
            'imported' => $summary['imported'],
            'updated' => $summary['updated'],
            'skipped' => $summary['skipped'],
            'accounts_created' => $summary['accounts_created'],
            'errors' => $summary['errors'],
        ];
    }

    /**
     * Tahap 1 Import Real-Time: Validasi & ekstrak seluruh baris spreadsheet ke sesi batch.
     *
     * @return array<string, mixed>
     */
    public function prepareBatch(
        UploadedFile $file,
        int $userId,
        bool $updateExisting = true,
        bool $resetPassword = false
    ): array {
        $parsed = $this->validateAndParseFile($file);
        if (! $parsed['status']) {
            return $parsed['error_response'];
        }

        $batch = $this->batchStore->create(
            $userId,
            $file->getClientOriginalName(),
            $parsed['rows'],
            [
                'update_existing' => $updateExisting,
                'reset_password' => $resetPassword,
            ],
            count($parsed['header_map'])
        );

        $totalRows = (int) $batch['total_rows'];
        $chunkSize = (int) $batch['chunk_size'];

        return [
            'status' => true,
            'batch_id' => $batch['batch_id'],
            'file_name' => $batch['file_name'],
            'total_rows' => $totalRows,
            'chunk_size' => $chunkSize,
            'total_chunks' => (int) ceil($totalRows / max(1, $chunkSize)),
            'detected_columns' => $batch['detected_columns'],
        ];
    }

    /**
     * Tahap 2 Import Real-Time: Proses satu potongan (chunk) baris tendik dan kembalikan progres aktual.
     *
     * @return array<string, mixed>
     */
    public function processBatchChunk(string $batchId, int $userId): array
    {
        $startedAt = microtime(true);
        $batch = $this->batchStore->getForUser($batchId, $userId);

        if (! $batch) {
            return [
                'status' => false,
                'message' => 'Sesi import tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang berkas.',
                'errors' => ['Sesi batch tidak valid atau telah berakhir.'],
            ];
        }

        $totalRows = (int) ($batch['total_rows'] ?? 0);
        $cursor = (int) ($batch['cursor'] ?? 0);
        $chunkSize = max(1, (int) ($batch['chunk_size'] ?? 50));
        $options = $batch['options'] ?? [];

        if ($cursor >= $totalRows) {
            $this->batchStore->delete($batchId);

            return $this->buildChunkResponse($batch, [], [], true, $startedAt);
        }

        $slice = array_slice($batch['rows'], $cursor, $chunkSize);

        $chunkSummary = $this->processPreparedRows(
            $slice,
            (bool) ($options['update_existing'] ?? true),
            (bool) ($options['reset_password'] ?? false)
        );

        $batch['cursor'] = min($totalRows, $cursor + count($slice));
        $batch['imported'] = (int) $batch['imported'] + $chunkSummary['imported'];
        $batch['updated'] = (int) $batch['updated'] + $chunkSummary['updated'];
        $batch['skipped'] = (int) $batch['skipped'] + $chunkSummary['skipped'];
        $batch['accounts_created'] = (int) $batch['accounts_created'] + $chunkSummary['accounts_created'];
        $batch['errors'] = array_merge($batch['errors'] ?? [], $chunkSummary['errors']);

        $completed = $batch['cursor'] >= $totalRows;

        if ($completed) {
            $this->batchStore->delete($batchId);
        } else {
            $this->batchStore->save($batchId, $batch);
        }

        return $this->buildChunkResponse(
            $batch,
            $chunkSummary['errors'],
            $chunkSummary['recent_rows'],
            $completed,
            $startedAt
        );
    }

    public function cancelBatch(string $batchId, int $userId): bool
    {
        return $this->batchStore->deleteForUser($batchId, $userId);
    }

    public function generateXlsxTemplateFile(?User $user = null): string
    {
        return $this->templateBuilder->generateXlsx($user);
    }

    public function generateCsvTemplate(?User $user = null): string
    {
        return $this->templateBuilder->generateCsv($user);
    }

    /**
     * @return array{
     *     status: bool,
     *     header_map?: array<string, int>,
     *     rows?: array<int, array{row_number: int, data: array<string, string>}>,
     *     error_response?: array<string, mixed>
     * }
     */
    protected function validateAndParseFile(UploadedFile|string $file): array
    {
        try {
            $rawRows = $this->parser->readRawRows($file);
        } catch (\Throwable $e) {
            Log::error('Gagal membaca berkas import tendik: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return [
                'status' => false,
                'error_response' => $this->failedImportResult(
                    'Gagal membaca isi file: '.$e->getMessage(),
                    ['File tidak dapat dibaca atau format tidak didukung.']
                ),
            ];
        }

        if (empty($rawRows)) {
            return [
                'status' => false,
                'error_response' => $this->failedImportResult(
                    'File kosong atau tidak memiliki data tendik.',
                    ['Tidak ada data baris yang ditemukan pada berkas.']
                ),
            ];
        }

        [$headerMap, $dataRows, $headerRowsCount] = $this->parser->resolveHeadersAndData($rawRows);

        if (! isset($headerMap['nama_lengkap'])) {
            return [
                'status' => false,
                'error_response' => $this->failedImportResult(
                    'Format file tidak sesuai: kolom "Nama" tidak ditemukan.',
                    ['Pastikan baris judul kolom memuat kolom "Nama" atau "Nama Lengkap".']
                ),
            ];
        }

        $preparedRows = [];
        $rowNumber = $headerRowsCount;

        foreach ($dataRows as $rawRow) {
            $rowNumber++;

            if ($this->parser->isEmptyRow($rawRow)) {
                continue;
            }

            $data = $this->parser->extractRowData($rawRow, $headerMap);
            $namaLengkap = trim($data['nama_lengkap'] ?? '');

            if (
                $namaLengkap === ''
                && $data['nuptk'] === ''
                && $data['nip'] === ''
                && $data['nik'] === ''
            ) {
                continue;
            }

            if ($namaLengkap !== '' && $this->parser->isFooterOrSignatureRow($namaLengkap)) {
                continue;
            }

            $preparedRows[] = [
                'row_number' => $rowNumber,
                'data' => $data,
            ];
        }

        if (empty($preparedRows)) {
            return [
                'status' => false,
                'error_response' => $this->failedImportResult(
                    'File kosong atau tidak memiliki data tendik.',
                    ['Tidak ada baris data tendik yang valid untuk diproses.']
                ),
            ];
        }

        return [
            'status' => true,
            'header_map' => $headerMap,
            'rows' => $preparedRows,
        ];
    }

    /**
     * @param  array<int, array{row_number: int, data: array<string, string>}>  $preparedRows
     * @return array<string, mixed>
     */
    public function processPreparedRows(
        array $preparedRows,
        bool $updateExisting = true,
        bool $resetPassword = false
    ): array {
        $agamaMap = $this->buildAgamaMap();
        $caches = $this->preloadCaches();
        $passwordHashCache = [];
        $bcryptRounds = min((int) config('hashing.bcrypt.rounds', 10), 10);
        $nextUserSeq = ((int) User::max('id')) + 1;

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $accountsCreated = 0;
        $errors = [];
        $recentRows = [];

        foreach (array_chunk($preparedRows, self::TRANSACTION_BATCH_SIZE) as $rowBatch) {
            DB::beginTransaction();
            try {
                foreach ($rowBatch as $item) {
                    $rowNumber = (int) $item['row_number'];
                    $data = $item['data'];
                    $namaLengkap = trim((string) ($data['nama_lengkap'] ?? ''));

                    if ($namaLengkap === '') {
                        $errors[] = "Baris {$rowNumber}: Nama kosong, baris dilewati.";
                        $skipped++;

                        continue;
                    }

                    $tanggalLahirRaw = trim((string) ($data['tanggal_lahir'] ?? ''));
                    $tanggalLahir = self::parseDate($tanggalLahirRaw);
                    if ($tanggalLahirRaw !== '' && $tanggalLahir === null) {
                        $errors[] = "Baris {$rowNumber} ({$namaLengkap}): Format tanggal lahir '{$tanggalLahirRaw}' tidak dikenali, dikosongkan sementara.";
                    }

                    $nuptk = $this->cleanNumericCode($data['nuptk'] ?? '', 25);
                    $nip = $this->cleanCode($data['nip'] ?? '', 35);
                    $nik = $this->cleanNumericCode($data['nik'] ?? '', 20);
                    $rawEmail = strtolower(trim((string) ($data['email'] ?? '')));
                    $validEmail = ($rawEmail !== '' && filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) ? $rawEmail : null;

                    $existing = $this->findExistingTendik($nuptk, $nip, $nik, $validEmail, $caches);

                    // Cegah duplikasi kolom UNIQUE nuptk terhadap record tendik lain
                    if ($nuptk !== null && isset($caches['by_nuptk'][$nuptk])) {
                        $owner = $caches['by_nuptk'][$nuptk];
                        if (! $existing || $owner->id !== $existing->id) {
                            $errors[] = "Baris {$rowNumber} ({$namaLengkap}): NUPTK '{$nuptk}' sudah dipakai oleh '{$owner->nama_lengkap}', kolom NUPTK dikosongkan.";
                            $nuptk = null;
                        }
                    }

                    $payload = $this->buildTendikPayload($data, $namaLengkap, $tanggalLahir, $nuptk, $nip, $nik, $agamaMap);

                    if ($existing) {
                        if (! $updateExisting) {
                            $skipped++;

                            continue;
                        }

                        DB::beginTransaction();
                        try {
                            $updateData = $this->mergeUpdatePayload($existing, $payload);
                            $user = $this->syncTendikUser(
                                $existing,
                                $updateData['nama_lengkap'],
                                $validEmail,
                                $updateData['tanggal_lahir'] ?? ($existing->tanggal_lahir ? $existing->tanggal_lahir->format('Y-m-d') : null),
                                $resetPassword,
                                $bcryptRounds,
                                $nextUserSeq,
                                $caches,
                                $passwordHashCache
                            );

                            $updateData['user_id'] = $user->id;
                            $updateData['email'] = $validEmail ?: ($existing->email ?: $user->email);

                            $existing->update($updateData);
                            $this->registerTendikInCache($existing, $caches);

                            DB::commit();
                            $updated++;
                            $accountsCreated++;
                            $this->pushRecentRow($recentRows, $rowNumber, $existing, 'updated');
                        } catch (\Throwable $e) {
                            DB::rollBack();
                            $errors[] = "Baris {$rowNumber} ({$namaLengkap}): Gagal memperbarui data tendik - ".$e->getMessage();
                            $skipped++;
                        }

                        continue;
                    }

                    DB::beginTransaction();
                    try {
                        $user = $this->createTendikUser(
                            $namaLengkap,
                            $validEmail,
                            $tanggalLahir,
                            $bcryptRounds,
                            $nextUserSeq,
                            $caches,
                            $passwordHashCache
                        );

                        $payload['user_id'] = $user->id;
                        $payload['email'] = $validEmail ?: $user->email;

                        $tendik = Tendik::create($payload);
                        $this->registerTendikInCache($tendik, $caches);

                        DB::commit();
                        $imported++;
                        $accountsCreated++;
                        $this->pushRecentRow($recentRows, $rowNumber, $tendik, 'imported');
                    } catch (\Throwable $e) {
                        DB::rollBack();
                        Log::error("Baris {$rowNumber} gagal import tendik: ".$e->getMessage());
                        $errors[] = "Baris {$rowNumber} ({$namaLengkap}): Gagal menyimpan - ".$e->getMessage();
                        $skipped++;
                    }
                }

                DB::commit();
            } catch (\Throwable $batchError) {
                DB::rollBack();
                throw $batchError;
            }
        }

        return [
            'total' => $imported + $updated + $skipped,
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'accounts_created' => $accountsCreated,
            'errors' => $errors,
            'recent_rows' => array_slice($recentRows, -6),
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function buildAgamaMap(): array
    {
        $map = [];
        foreach (Agama::all() as $agama) {
            $key = preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $agama->nama))) ?? '';
            if ($key !== '') {
                $map[$key] = (int) $agama->id;
            }
        }

        if (isset($map['kristenprotestan']) && ! isset($map['kristen'])) {
            $map['kristen'] = $map['kristenprotestan'];
        }
        if (isset($map['kristen']) && ! isset($map['protestan'])) {
            $map['protestan'] = $map['kristen'];
        }
        if (isset($map['katholik']) && ! isset($map['katolik'])) {
            $map['katolik'] = $map['katholik'];
        }

        return $map;
    }

    /**
     * @return array<string, mixed>
     */
    protected function preloadCaches(): array
    {
        $caches = [
            'by_nuptk' => [],
            'by_nip' => [],
            'by_nik' => [],
            'by_email' => [],
            'users_by_id' => [],
            'users_by_email' => [],
        ];

        foreach (Tendik::all() as $tendik) {
            $this->registerTendikInCache($tendik, $caches);
        }

        foreach (User::select(['id', 'name', 'email', 'role'])->get() as $user) {
            $caches['users_by_id'][$user->id] = $user;
            $caches['users_by_email'][strtolower($user->email)] = $user;
        }

        return $caches;
    }

    /**
     * @param  array<string, mixed>  $caches
     */
    protected function registerTendikInCache(Tendik $tendik, array &$caches): void
    {
        if (! empty($tendik->nuptk)) {
            $caches['by_nuptk'][(string) $tendik->nuptk] = $tendik;
        }
        if (! empty($tendik->nip)) {
            $caches['by_nip'][(string) $tendik->nip] = $tendik;
        }
        if (! empty($tendik->nik)) {
            $caches['by_nik'][(string) $tendik->nik] = $tendik;
        }
        if (! empty($tendik->email)) {
            $caches['by_email'][strtolower((string) $tendik->email)] = $tendik;
        }
    }

    /**
     * @param  array<string, mixed>  $caches
     */
    protected function findExistingTendik(
        ?string $nuptk,
        ?string $nip,
        ?string $nik,
        ?string $email,
        array $caches
    ): ?Tendik {
        if ($nuptk !== null && isset($caches['by_nuptk'][$nuptk])) {
            return $caches['by_nuptk'][$nuptk];
        }
        if ($nip !== null && isset($caches['by_nip'][$nip])) {
            return $caches['by_nip'][$nip];
        }
        if ($nik !== null && isset($caches['by_nik'][$nik])) {
            return $caches['by_nik'][$nik];
        }
        if ($email !== null && isset($caches['by_email'][$email])) {
            return $caches['by_email'][$email];
        }

        return null;
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<string, int>  $agamaMap
     * @return array<string, mixed>
     */
    protected function buildTendikPayload(
        array $data,
        string $namaLengkap,
        ?string $tanggalLahir,
        ?string $nuptk,
        ?string $nip,
        ?string $nik,
        array $agamaMap
    ): array {
        $agamaKey = preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) ($data['agama'] ?? '')))) ?? '';
        $agamaId = ($agamaKey !== '' && isset($agamaMap[$agamaKey])) ? $agamaMap[$agamaKey] : null;

        return [
            'nama_lengkap' => Str::limit($namaLengkap, 255, ''),
            'nuptk' => $nuptk,
            'jenis_kelamin' => $this->normalizeGender($data['jenis_kelamin'] ?? 'L'),
            'tempat_lahir' => $this->nullableLimit($data['tempat_lahir'] ?? '', 100),
            'tanggal_lahir' => $tanggalLahir,
            'nip' => $nip,
            'status_kepegawaian' => $this->nullableLimit($data['status_kepegawaian'] ?? '', 100),
            'jenis_ptk' => $this->nullableLimit($data['jenis_ptk'] ?? '', 100),
            'agama_id' => $agamaId,
            'alamat_jalan' => trim((string) ($data['alamat_jalan'] ?? '')) !== '' ? trim((string) $data['alamat_jalan']) : null,
            'rt' => $this->nullableLimit($data['rt'] ?? '', 10),
            'rw' => $this->nullableLimit($data['rw'] ?? '', 10),
            'nama_dusun' => $this->nullableLimit($data['nama_dusun'] ?? '', 100),
            'desa_kelurahan' => $this->nullableLimit($data['desa_kelurahan'] ?? '', 100),
            'kecamatan' => $this->nullableLimit($data['kecamatan'] ?? '', 100),
            'kode_pos' => $this->nullableLimit($data['kode_pos'] ?? '', 10),
            'telepon' => $this->nullableLimit($data['telepon'] ?? '', 30),
            'hp' => $this->nullableLimit($data['hp'] ?? '', 30),
            'tugas_tambahan' => $this->nullableLimit($data['tugas_tambahan'] ?? '', 150),
            'sk_cpns' => $this->nullableLimit($data['sk_cpns'] ?? '', 150),
            'tanggal_cpns' => self::parseDate($data['tanggal_cpns'] ?? null),
            'sk_pengangkatan' => $this->nullableLimit($data['sk_pengangkatan'] ?? '', 150),
            'tmt_pengangkatan' => self::parseDate($data['tmt_pengangkatan'] ?? null),
            'lembaga_pengangkatan' => $this->nullableLimit($data['lembaga_pengangkatan'] ?? '', 150),
            'pangkat_golongan' => $this->nullableLimit($data['pangkat_golongan'] ?? '', 50),
            'sumber_gaji' => $this->nullableLimit($data['sumber_gaji'] ?? '', 100),
            'nama_ibu_kandung' => $this->nullableLimit($data['nama_ibu_kandung'] ?? '', 255),
            'status_perkawinan' => $this->nullableLimit($data['status_perkawinan'] ?? '', 50),
            'nama_suami_istri' => $this->nullableLimit($data['nama_suami_istri'] ?? '', 255),
            'nip_suami_istri' => $this->cleanCode($data['nip_suami_istri'] ?? '', 35),
            'pekerjaan_suami_istri' => $this->nullableLimit($data['pekerjaan_suami_istri'] ?? '', 100),
            'tmt_pns' => self::parseDate($data['tmt_pns'] ?? null),
            'sudah_lisensi_kepala_sekolah' => $this->normalizeBoolean($data['sudah_lisensi_kepala_sekolah'] ?? ''),
            'pernah_diklat_kepengawasan' => $this->normalizeBoolean($data['pernah_diklat_kepengawasan'] ?? ''),
            'keahlian_braille' => $this->normalizeBoolean($data['keahlian_braille'] ?? ''),
            'keahlian_bahasa_isyarat' => $this->normalizeBoolean($data['keahlian_bahasa_isyarat'] ?? ''),
            'npwp' => $this->nullableLimit($data['npwp'] ?? '', 35),
            'nama_wajib_pajak' => $this->nullableLimit($data['nama_wajib_pajak'] ?? '', 255),
            'kewarganegaraan' => $this->nullableLimit($data['kewarganegaraan'] ?? '', 50) ?? 'ID',
            'bank' => $this->nullableLimit($data['bank'] ?? '', 100),
            'nomor_rekening_bank' => $this->nullableLimit($data['nomor_rekening_bank'] ?? '', 50),
            'rekening_atas_nama' => $this->nullableLimit($data['rekening_atas_nama'] ?? '', 255),
            'nik' => $nik,
            'no_kk' => $this->cleanNumericCode($data['no_kk'] ?? '', 20),
            'karpeg' => $this->nullableLimit($data['karpeg'] ?? '', 50),
            'karis_karsu' => $this->nullableLimit($data['karis_karsu'] ?? '', 50),
            'lintang' => $this->nullableLimit($data['lintang'] ?? '', 30),
            'bujur' => $this->nullableLimit($data['bujur'] ?? '', 30),
            'nuks' => $this->nullableLimit($data['nuks'] ?? '', 50),
            'status_aktif' => true,
        ];
    }

    /**
     * Pertahankan nilai lama pada record Tendik apabila sel di berkas import kosong.
     *
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    protected function mergeUpdatePayload(Tendik $existing, array $incoming): array
    {
        $merged = $incoming;

        foreach ($incoming as $key => $value) {
            if ($value === null && $existing->getAttribute($key) !== null) {
                $existingVal = $existing->getAttribute($key);
                $merged[$key] = $existingVal instanceof Carbon ? $existingVal->format('Y-m-d') : $existingVal;
            }
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $caches
     * @param  array<string, string>  $passwordHashCache
     */
    protected function createTendikUser(
        string $namaLengkap,
        ?string $preferredEmail,
        ?string $tanggalLahir,
        int $bcryptRounds,
        int &$nextUserSeq,
        array &$caches,
        array &$passwordHashCache
    ): User {
        $email = $preferredEmail;
        if (! $email || isset($caches['users_by_email'][$email])) {
            $email = $this->generateUniqueTendikEmail($namaLengkap, $nextUserSeq, $caches);
        }

        $plainPassword = $tanggalLahir ?: '1990-01-01';
        $passwordHashCache[$plainPassword] ??= Hash::make($plainPassword, ['rounds' => $bcryptRounds]);

        $user = User::create([
            'name' => $namaLengkap,
            'email' => $email,
            'password' => $passwordHashCache[$plainPassword],
            'role' => User::ROLE_TENDIK,
            'email_verified_at' => now(),
        ]);

        $caches['users_by_id'][$user->id] = $user;
        $caches['users_by_email'][strtolower($user->email)] = $user;

        return $user;
    }

    /**
     * @param  array<string, mixed>  $caches
     * @param  array<string, string>  $passwordHashCache
     */
    protected function syncTendikUser(
        Tendik $tendik,
        string $namaLengkap,
        ?string $preferredEmail,
        ?string $tanggalLahir,
        bool $resetPassword,
        int $bcryptRounds,
        int &$nextUserSeq,
        array &$caches,
        array &$passwordHashCache
    ): User {
        $existingUser = $tendik->user_id ? ($caches['users_by_id'][$tendik->user_id] ?? User::find($tendik->user_id)) : null;

        if (! $existingUser) {
            return $this->createTendikUser(
                $namaLengkap,
                $preferredEmail,
                $tanggalLahir,
                $bcryptRounds,
                $nextUserSeq,
                $caches,
                $passwordHashCache
            );
        }

        $updates = [
            'name' => $namaLengkap,
        ];

        if ($preferredEmail && strtolower($existingUser->email) !== $preferredEmail && ! isset($caches['users_by_email'][$preferredEmail])) {
            unset($caches['users_by_email'][strtolower($existingUser->email)]);
            $updates['email'] = $preferredEmail;
            $caches['users_by_email'][$preferredEmail] = $existingUser;
        }

        if ($resetPassword) {
            $plainPassword = $tanggalLahir ?: '1990-01-01';
            $passwordHashCache[$plainPassword] ??= Hash::make($plainPassword, ['rounds' => $bcryptRounds]);
            $updates['password'] = $passwordHashCache[$plainPassword];
        }

        $existingUser->update($updates);
        $caches['users_by_id'][$existingUser->id] = $existingUser;

        return $existingUser;
    }

    /**
     * @param  array<string, mixed>  $caches
     */
    protected function generateUniqueTendikEmail(string $namaLengkap, int &$nextUserSeq, array $caches): string
    {
        $cleanName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $namaLengkap) ?? '');
        if ($cleanName === '') {
            $cleanName = 'tendik';
        }

        $candidate = $cleanName.$nextUserSeq.'@gmail.com';
        while (isset($caches['users_by_email'][$candidate])) {
            $nextUserSeq++;
            $candidate = $cleanName.$nextUserSeq.'@gmail.com';
        }
        $nextUserSeq++;

        return $candidate;
    }

    protected function normalizeGender(string $value): string
    {
        $clean = strtolower(trim($value));
        if (in_array($clean, ['p', 'perempuan', 'wanita', 'female', 'f', 'pr'], true)) {
            return 'P';
        }

        return 'L';
    }

    protected function normalizeBoolean(string $value): bool
    {
        $clean = strtolower(trim($value));

        return in_array($clean, ['ya', 'yes', '1', 'true', 'sudah', 'pernah', 'v', 'ada'], true);
    }

    protected function cleanNumericCode(string $value, int $maxLength): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-' || $trimmed === '0') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $trimmed) ?? '';
        if ($digits === '') {
            return null;
        }

        return substr($digits, 0, $maxLength);
    }

    protected function cleanCode(string $value, int $maxLength): ?string
    {
        $trimmed = trim(preg_replace('/\s+/', '', $value) ?? '');
        if ($trimmed === '' || $trimmed === '-' || $trimmed === '0') {
            return null;
        }

        return substr($trimmed, 0, $maxLength);
    }

    protected function nullableLimit(string $value, int $maxLength): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        return Str::limit($trimmed, $maxLength, '');
    }

    public static function parseDate($value): ?string
    {
        return GuruImportService::parseDate($value);
    }

    /**
     * @param  array<int, array<string, mixed>>  $recentRows
     */
    protected function pushRecentRow(array &$recentRows, int $rowNumber, Tendik $tendik, string $action): void
    {
        $identitas = $tendik->nip ?: ($tendik->nuptk ?: ($tendik->nik ?: '-'));

        $recentRows[] = [
            'row' => $rowNumber,
            'nama' => $tendik->nama_lengkap,
            'identitas' => $identitas,
            'jabatan' => $tendik->jenis_ptk ?: 'Tendik',
            'action' => $action,
        ];
    }

    /**
     * @param  array<string, mixed>  $batch
     * @param  array<int, string>  $chunkErrors
     * @param  array<int, array<string, mixed>>  $recentRows
     * @return array<string, mixed>
     */
    protected function buildChunkResponse(
        array $batch,
        array $chunkErrors,
        array $recentRows,
        bool $completed,
        float $startedAt
    ): array {
        $total = max(1, (int) $batch['total_rows']);
        $processed = (int) $batch['cursor'];
        $percentage = $completed ? 100 : min(99, (int) round(($processed / $total) * 100));

        return [
            'status' => true,
            'batch_id' => $batch['batch_id'],
            'processed' => $processed,
            'total' => (int) $batch['total_rows'],
            'percentage' => $percentage,
            'imported' => (int) $batch['imported'],
            'updated' => (int) $batch['updated'],
            'skipped' => (int) $batch['skipped'],
            'accounts_created' => (int) $batch['accounts_created'],
            'chunk_errors' => $chunkErrors,
            'errors' => $completed ? ($batch['errors'] ?? []) : $chunkErrors,
            'recent_rows' => $recentRows,
            'completed' => $completed,
            'elapsed_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'message' => $completed
                ? $this->formatCompletionMessage((int) $batch['imported'], (int) $batch['updated'], (int) $batch['accounts_created'])
                : "Memproses {$processed} dari {$batch['total_rows']} baris data tendik...",
        ];
    }

    protected function formatCompletionMessage(int $imported, int $updated, int $accountsCreated): string
    {
        return "Proses import selesai. {$imported} data tendik baru ditambahkan, {$updated} data diperbarui, {$accountsCreated} akun login berhasil disinkronkan.";
    }

    /**
     * @param  array<int, string>  $errors
     * @return array<string, mixed>
     */
    protected function failedImportResult(string $message, array $errors): array
    {
        return [
            'status' => false,
            'message' => $message,
            'total' => 0,
            'imported' => 0,
            'updated' => 0,
            'skipped' => 0,
            'accounts_created' => 0,
            'errors' => $errors,
        ];
    }
}
