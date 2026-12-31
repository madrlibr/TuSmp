<?php

namespace App\Services\TendikImport;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class TendikImportBatchStore
{
    protected const TTL_SECONDS = 7200;

    /**
     * @param  array<int, array{row_number: int, data: array<string, string>}>  $rows
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function create(int $userId, string $fileName, array $rows, array $options = [], int $detectedColumns = 0): array
    {
        $this->pruneExpired();

        $batchId = (string) Str::uuid();
        $totalRows = count($rows);
        $chunkSize = $this->resolveAdaptiveChunkSize($totalRows);

        $payload = [
            'batch_id' => $batchId,
            'user_id' => $userId,
            'file_name' => $fileName,
            'created_at' => time(),
            'detected_columns' => $detectedColumns,
            'total_rows' => $totalRows,
            'chunk_size' => $chunkSize,
            'cursor' => 0,
            'imported' => 0,
            'updated' => 0,
            'skipped' => 0,
            'accounts_created' => 0,
            'errors' => [],
            'options' => [
                'update_existing' => (bool) ($options['update_existing'] ?? true),
                'reset_password' => (bool) ($options['reset_password'] ?? false),
            ],
            'rows' => array_values($rows),
        ];

        $this->writePayload($batchId, $payload);

        return $payload;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getForUser(string $batchId, int $userId): ?array
    {
        if (! Str::isUuid($batchId)) {
            return null;
        }

        $path = $this->filePath($batchId);
        if (! File::exists($path)) {
            return null;
        }

        $decoded = json_decode((string) File::get($path), true);
        if (! is_array($decoded) || (int) ($decoded['user_id'] ?? 0) !== $userId) {
            return null;
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function save(string $batchId, array $payload): void
    {
        if (! Str::isUuid($batchId)) {
            return;
        }

        $this->writePayload($batchId, $payload);
    }

    public function deleteForUser(string $batchId, int $userId): bool
    {
        $batch = $this->getForUser($batchId, $userId);
        if (! $batch) {
            return false;
        }

        return File::delete($this->filePath($batchId));
    }

    public function delete(string $batchId): void
    {
        if (! Str::isUuid($batchId)) {
            return;
        }

        $path = $this->filePath($batchId);
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    public function pruneExpired(int $ttlSeconds = self::TTL_SECONDS): void
    {
        $dir = $this->directoryPath();
        if (! File::isDirectory($dir)) {
            return;
        }

        $cutoff = time() - $ttlSeconds;
        foreach (File::files($dir) as $file) {
            if ($file->getMTime() < $cutoff) {
                @unlink($file->getPathname());
            }
        }
    }

    public function resolveAdaptiveChunkSize(int $totalRows): int
    {
        if ($totalRows <= 40) {
            return max(5, (int) ceil($totalRows / 4));
        }

        if ($totalRows <= 200) {
            return 25;
        }

        if ($totalRows <= 800) {
            return 50;
        }

        return 100;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function writePayload(string $batchId, array $payload): void
    {
        $dir = $this->directoryPath();
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        File::put(
            $this->filePath($batchId),
            json_encode($payload, JSON_UNESCAPED_UNICODE),
            true
        );
    }

    protected function directoryPath(): string
    {
        return storage_path('app/tendik-import-batches');
    }

    protected function filePath(string $batchId): string
    {
        return $this->directoryPath().DIRECTORY_SEPARATOR.$batchId.'.json';
    }
}
