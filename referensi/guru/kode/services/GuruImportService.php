<?php

namespace App\Services;

use App\Models\Agama;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\User;
use App\Services\GuruImport\GuruImportBatchStore;
use App\Services\GuruImport\GuruImportTemplateBuilder;
use App\Services\GuruImport\GuruSpreadsheetParser;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GuruImportService
{
    protected const TRANSACTION_BATCH_SIZE = 100;

    protected GuruSpreadsheetParser $parser;

    protected GuruImportTemplateBuilder $templateBuilder;

    protected GuruImportBatchStore $batchStore;

    public function __construct(
        ?GuruSpreadsheetParser $parser = null,
        ?GuruImportTemplateBuilder $templateBuilder = null,
        ?GuruImportBatchStore $batchStore = null
    ) {
        $this->parser = $parser ?? new GuruSpreadsheetParser;
        $this->templateBuilder = $templateBuilder ?? new GuruImportTemplateBuilder;
        $this->batchStore = $batchStore ?? new GuruImportBatchStore;
    }

    /**
     * Eksekusi penuh import data guru dari berkas CSV atau Excel (.xlsx / .xls).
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
     * Tahap 2 Import Real-Time: Proses satu potongan (chunk) baris guru dan kembalikan progres aktual.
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
            Log::error('Gagal membaca berkas import guru: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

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
                    'File kosong atau tidak memiliki data guru.',
                    ['Tidak ada data baris yang ditemukan pada berkas.']
                ),
            ];
        }

        [$headerMap, $dataRows, $headerRowsCount] = $this->parser->resolveHeadersAndData($rawRows);

        if (! isset($headerMap['nama_lengkap'])) {
            return [
                'status' => false,
                'error_response' => $this->failedImportResult(
                    'Format file tidak sesuai: kolom "Nama Lengkap" atau "Nama" tidak ditemukan.',
                    ['Pastikan baris judul kolom memuat kolom "Nama Lengkap" atau "Nama".']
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
                && $data['nip_yayasan'] === ''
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
                    'File kosong atau tidak memiliki data guru.',
                    ['Tidak ada baris data guru yang valid untuk diproses.']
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
                        $errors[] = "Baris {$rowNumber}: Nama lengkap kosong, baris dilewati.";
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
                    $nipYayasan = $this->cleanCode($data['nip_yayasan'] ?? '', 35);
                    $nik = $this->cleanNumericCode($data['nik'] ?? '', 16);
                    $rawEmail = strtolower(trim((string) ($data['email'] ?? '')));
                    $validEmail = ($rawEmail !== '' && filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) ? $rawEmail : null;

                    $existing = $this->findExistingGuru($nuptk, $nip, $nipYayasan, $nik, $validEmail, $caches);

                    // Cegah duplikasi kolom UNIQUE nuptk terhadap record guru lain
                    if ($nuptk !== null && isset($caches['by_nuptk'][$nuptk])) {
                        $owner = $caches['by_nuptk'][$nuptk];
                        if (! $existing || $owner->id !== $existing->id) {
                            $errors[] = "Baris {$rowNumber} ({$namaLengkap}): NUPTK '{$nuptk}' sudah dipakai oleh '{$owner->nama_lengkap}', kolom NUPTK dikosongkan.";
                            $nuptk = null;
                        }
                    }

                    $payload = $this->buildGuruPayload($data, $namaLengkap, $tanggalLahir, $nuptk, $nip, $nipYayasan, $nik, $agamaMap);

                    if ($existing) {
                        if (! $updateExisting) {
                            $skipped++;

                            continue;
                        }

                        DB::beginTransaction();
                        try {
                            $updateData = $this->mergeUpdatePayload($existing, $payload);
                            $user = $this->syncGuruUser(
                                $existing,
                                $updateData['nama_lengkap'],
                                $validEmail,
                                $updateData['tanggal_lahir'] ?? ($existing->tanggal_lahir ? $existing->tanggal_lahir->format('Y-m-d') : null),
                                (bool) $updateData['status_aktif'],
                                $resetPassword,
                                $bcryptRounds,
                                $nextUserSeq,
                                $caches,
                                $passwordHashCache
                            );

                            $updateData['user_id'] = $user->id;
                            $updateData['email'] = $validEmail ?: ($existing->email ?: $user->email);

                            $existing->update($updateData);
                            $this->registerGuruInCache($existing, $caches);

                            Kelas::where('guru_id', $existing->id)->update([
                                'wali_kelas' => $existing->nama_gelar,
                            ]);

                            DB::commit();
                            $updated++;
                            $accountsCreated++;
                            $this->pushRecentRow($recentRows, $rowNumber, $existing, 'updated');
                        } catch (\Throwable $e) {
                            DB::rollBack();
                            $errors[] = "Baris {$rowNumber} ({$namaLengkap}): Gagal memperbarui data guru - ".$e->getMessage();
                            $skipped++;
                        }

                        continue;
                    }

                    DB::beginTransaction();
                    try {
                        $user = $this->createGuruUser(
                            $namaLengkap,
                            $validEmail,
                            $tanggalLahir,
                            (bool) $payload['status_aktif'],
                            $bcryptRounds,
                            $nextUserSeq,
                            $caches,
                            $passwordHashCache
                        );

                        $payload['user_id'] = $user->id;
                        $payload['email'] = $validEmail ?: $user->email;

                        $guru = Guru::create($payload);
                        $this->registerGuruInCache($guru, $caches);

                        DB::commit();
                        $imported++;
                        $accountsCreated++;
                        $this->pushRecentRow($recentRows, $rowNumber, $guru, 'imported');
                    } catch (\Throwable $e) {
                        DB::rollBack();
                        Log::error("Baris {$rowNumber} gagal import guru: ".$e->getMessage());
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

        // Alias umum penulisan agama di Dapodik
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
            'by_nip_yayasan' => [],
            'by_nik' => [],
            'by_email' => [],
            'users_by_id' => [],
            'users_by_email' => [],
        ];

        foreach (Guru::all() as $guru) {
            $this->registerGuruInCache($guru, $caches);
        }

        foreach (User::select(['id', 'name', 'email', 'role', 'aktif'])->get() as $user) {
            $caches['users_by_id'][$user->id] = $user;
            $caches['users_by_email'][strtolower($user->email)] = $user;
        }

        return $caches;
    }

    /**
     * @param  array<string, mixed>  $caches
     */
    protected function registerGuruInCache(Guru $guru, array &$caches): void
    {
        if (! empty($guru->nuptk)) {
            $caches['by_nuptk'][(string) $guru->nuptk] = $guru;
        }
        if (! empty($guru->nip)) {
            $caches['by_nip'][(string) $guru->nip] = $guru;
        }
        if (! empty($guru->nip_yayasan)) {
            $caches['by_nip_yayasan'][(string) $guru->nip_yayasan] = $guru;
        }
        if (! empty($guru->nik)) {
            $caches['by_nik'][(string) $guru->nik] = $guru;
        }
        if (! empty($guru->email)) {
            $caches['by_email'][strtolower((string) $guru->email)] = $guru;
        }
    }

    /**
     * @param  array<string, mixed>  $caches
     */
    protected function findExistingGuru(
        ?string $nuptk,
        ?string $nip,
        ?string $nipYayasan,
        ?string $nik,
        ?string $email,
        array $caches
    ): ?Guru {
        if ($nuptk !== null && isset($caches['by_nuptk'][$nuptk])) {
            return $caches['by_nuptk'][$nuptk];
        }
        if ($nip !== null && isset($caches['by_nip'][$nip])) {
            return $caches['by_nip'][$nip];
        }
        if ($nipYayasan !== null && isset($caches['by_nip_yayasan'][$nipYayasan])) {
            return $caches['by_nip_yayasan'][$nipYayasan];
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
    protected function buildGuruPayload(
        array $data,
        string $namaLengkap,
        ?string $tanggalLahir,
        ?string $nuptk,
        ?string $nip,
        ?string $nipYayasan,
        ?string $nik,
        array $agamaMap
    ): array {
        $agamaKey = preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) ($data['agama'] ?? '')))) ?? '';
        $agamaId = ($agamaKey !== '' && isset($agamaMap[$agamaKey])) ? $agamaMap[$agamaKey] : null;

        $telepon = trim((string) ($data['hp'] ?: ($data['telepon'] ?? '')));
        $statusKepegawaian = trim((string) ($data['status_kepegawaian'] ?? ''));
        $jabatan = trim((string) ($data['jabatan'] ?? ''));
        $pendidikan = trim((string) ($data['pendidikan_terakhir'] ?? ''));
        $statusPerkawinan = trim((string) ($data['status_perkawinan'] ?? ''));

        $mkTahun = is_numeric($data['masa_kerja_tahun'] ?? null)
            ? max(0, min(60, (int) $data['masa_kerja_tahun']))
            : 0;
        $mkBulan = is_numeric($data['masa_kerja_bulan'] ?? null)
            ? max(0, min(11, (int) $data['masa_kerja_bulan']))
            : 0;

        $tahunLulusRaw = preg_replace('/\D+/', '', (string) ($data['tahun_lulus'] ?? '')) ?? '';
        $tahunLulus = strlen($tahunLulusRaw) >= 4 ? substr($tahunLulusRaw, 0, 4) : null;

        return [
            'nama_lengkap' => Str::limit($namaLengkap, 255, ''),
            'gelar' => $this->nullableLimit($data['gelar'] ?? '', 50),
            'jenis_kelamin' => $this->normalizeGender($data['jenis_kelamin'] ?? 'L'),
            'nik' => $nik,
            'nuptk' => $nuptk,
            'nip' => $nip,
            'nip_yayasan' => $nipYayasan,
            'tempat_lahir' => $this->nullableLimit($data['tempat_lahir'] ?? '', 100),
            'tanggal_lahir' => $tanggalLahir,
            'agama_id' => $agamaId,
            'status_perkawinan' => $statusPerkawinan !== '' ? Str::limit($statusPerkawinan, 50, '') : 'Belum Menikah',
            'nomor_kk' => $this->cleanNumericCode($data['nomor_kk'] ?? '', 16),
            'telepon' => $this->nullableLimit($telepon, 30),
            'alamat' => trim((string) ($data['alamat'] ?? '')) !== '' ? trim((string) $data['alamat']) : null,
            'rt' => $this->nullableLimit($data['rt'] ?? '', 10),
            'rw' => $this->nullableLimit($data['rw'] ?? '', 10),
            'desa' => $this->nullableLimit($data['desa'] ?? '', 100),
            'kecamatan' => $this->nullableLimit($data['kecamatan'] ?? '', 100),
            'kabupaten' => $this->nullableLimit($data['kabupaten'] ?? '', 100),
            'provinsi' => $this->nullableLimit($data['provinsi'] ?? '', 100),
            'kode_pos' => $this->nullableLimit($data['kode_pos'] ?? '', 10),
            'status_kepegawaian' => $statusKepegawaian !== '' ? Str::limit($statusKepegawaian, 50, '') : 'Tetap Yayasan',
            'jabatan' => $jabatan !== '' ? Str::limit($jabatan, 100, '') : 'Guru Pengajar',
            'unit_kerja' => $this->nullableLimit($data['unit_kerja'] ?? '', 100),
            'pendidikan_terakhir' => $pendidikan !== '' ? Str::limit($pendidikan, 50, '') : 'S1',
            'jurusan_prodi' => $this->nullableLimit($data['jurusan_prodi'] ?? '', 150),
            'nama_institusi' => $this->nullableLimit($data['nama_institusi'] ?? '', 150),
            'tahun_lulus' => $tahunLulus,
            'no_sk_pengangkatan' => $this->nullableLimit($data['no_sk_pengangkatan'] ?? '', 100),
            'tanggal_sk' => self::parseDate($data['tanggal_sk'] ?? null),
            'tmt_kerja' => self::parseDate($data['tmt_kerja'] ?? null),
            'pangkat_golongan' => $this->nullableLimit($data['pangkat_golongan'] ?? '', 50),
            'tmt_golongan' => self::parseDate($data['tmt_golongan'] ?? null),
            'tmt_jabatan' => self::parseDate($data['tmt_jabatan'] ?? null),
            'masa_kerja_tahun' => $mkTahun,
            'masa_kerja_bulan' => $mkBulan,
            'karpeg' => $this->nullableLimit($data['karpeg'] ?? '', 50),
            'karis_karsu' => $this->nullableLimit($data['karis_karsu'] ?? '', 50),
            'nomor_taspen' => $this->nullableLimit($data['nomor_taspen'] ?? '', 50),
            'nomor_bpjs' => $this->nullableLimit($data['nomor_bpjs'] ?? '', 50),
            'nomor_serdik' => $this->nullableLimit($data['nomor_serdik'] ?? '', 50),
            'nomor_npwp' => $this->nullableLimit($data['nomor_npwp'] ?? '', 30),
            'lokasi_arsip_fisik' => $this->nullableLimit($data['lokasi_arsip_fisik'] ?? '', 150),
            'status_aktif' => $this->normalizeStatusAktif($data['status_aktif'] ?? ''),
        ];
    }

    /**
     * Pertahankan nilai lama pada record Guru apabila sel di berkas import kosong.
     *
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    protected function mergeUpdatePayload(Guru $existing, array $incoming): array
    {
        $merged = $incoming;

        foreach ($incoming as $key => $value) {
            if ($value === null && $existing->getAttribute($key) !== null) {
                $existingVal = $existing->getAttribute($key);
                $merged[$key] = $existingVal instanceof Carbon ? $existingVal->format('Y-m-d') : $existingVal;
            }
        }

        if (($incoming['masa_kerja_tahun'] ?? 0) === 0 && (int) $existing->masa_kerja_tahun > 0) {
            $merged['masa_kerja_tahun'] = (int) $existing->masa_kerja_tahun;
        }
        if (($incoming['masa_kerja_bulan'] ?? 0) === 0 && (int) $existing->masa_kerja_bulan > 0) {
            $merged['masa_kerja_bulan'] = (int) $existing->masa_kerja_bulan;
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $caches
     * @param  array<string, string>  $passwordHashCache
     */
    protected function createGuruUser(
        string $namaLengkap,
        ?string $preferredEmail,
        ?string $tanggalLahir,
        bool $aktif,
        int $bcryptRounds,
        int &$nextUserSeq,
        array &$caches,
        array &$passwordHashCache
    ): User {
        $email = $preferredEmail;
        if (! $email || isset($caches['users_by_email'][$email])) {
            $email = $this->generateUniqueGuruEmail($namaLengkap, $nextUserSeq, $caches);
        }

        $plainPassword = $tanggalLahir ?: '1990-01-01';
        $passwordHashCache[$plainPassword] ??= Hash::make($plainPassword, ['rounds' => $bcryptRounds]);

        $user = User::create([
            'name' => $namaLengkap,
            'email' => $email,
            'password' => $passwordHashCache[$plainPassword],
            'role' => 'guru',
            'aktif' => $aktif,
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
    protected function syncGuruUser(
        Guru $guru,
        string $namaLengkap,
        ?string $preferredEmail,
        ?string $tanggalLahir,
        bool $aktif,
        bool $resetPassword,
        int $bcryptRounds,
        int &$nextUserSeq,
        array &$caches,
        array &$passwordHashCache
    ): User {
        $existingUser = $guru->user_id ? ($caches['users_by_id'][$guru->user_id] ?? User::find($guru->user_id)) : null;

        if (! $existingUser) {
            return $this->createGuruUser(
                $namaLengkap,
                $preferredEmail,
                $tanggalLahir,
                $aktif,
                $bcryptRounds,
                $nextUserSeq,
                $caches,
                $passwordHashCache
            );
        }

        $updates = [
            'name' => $namaLengkap,
            'aktif' => $aktif,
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
    protected function generateUniqueGuruEmail(string $namaLengkap, int &$nextUserSeq, array $caches): string
    {
        $cleanName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $namaLengkap) ?? '');
        if ($cleanName === '') {
            $cleanName = 'guru';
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

    protected function normalizeStatusAktif(string $value): bool
    {
        $clean = strtolower(trim($value));
        if ($clean === '') {
            return true;
        }

        if (in_array($clean, ['0', 'tidak', 'nonaktif', 'non-aktif', 'tidak aktif', 'false', 'keluar', 'pensiun'], true)) {
            return false;
        }

        return true;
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
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }

        $value = trim((string) $value);
        $maxYear = (int) date('Y') + 1;

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if ($year >= 1940 && $year <= $maxYear && checkdate($month, $day, $year)) {
                return $value;
            }
        }

        if (is_numeric($value) && (int) $value > 1000 && (int) $value < 100000) {
            try {
                return Carbon::create(1899, 12, 30)->addDays((int) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                // Lanjut ke pencocokan string
            }
        }

        $formats = ['!d/m/Y', '!d-m-Y', '!Y/m/d', '!d.m.Y', '!d F Y', '!d M Y'];
        foreach ($formats as $fmt) {
            try {
                $parsed = Carbon::createFromFormat($fmt, $value);
                if ($parsed && $parsed->year >= 1940 && $parsed->year <= $maxYear) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // Lanjut ke format berikutnya
            }
        }

        try {
            $parsed = Carbon::parse($value);
            if ($parsed && $parsed->year >= 1940 && $parsed->year <= $maxYear) {
                return $parsed->format('Y-m-d');
            }
        } catch (\Throwable $e) {
            // Tidak valid
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $recentRows
     */
    protected function pushRecentRow(array &$recentRows, int $rowNumber, Guru $guru, string $action): void
    {
        $identitas = $guru->nip ?: ($guru->nuptk ?: ($guru->nip_yayasan ?: ($guru->nik ?: '-')));

        $recentRows[] = [
            'row' => $rowNumber,
            'nama' => $guru->nama_gelar,
            'identitas' => $identitas,
            'jabatan' => $guru->jabatan ?: 'Guru Pengajar',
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
                : "Memproses {$processed} dari {$batch['total_rows']} baris data guru...",
        ];
    }

    protected function formatCompletionMessage(int $imported, int $updated, int $accountsCreated): string
    {
        return "Proses import selesai. {$imported} data guru baru ditambahkan, {$updated} data diperbarui, {$accountsCreated} akun login berhasil disinkronkan.";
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
