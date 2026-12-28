<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class StudentPasswordService
{
    public const MODE_ACAK = 'acak';

    public const MODE_NISN = 'nisn';

    public const MODE_TANGGAL_LAHIR = 'tanggal_lahir';

    public const MODE_CUSTOM = 'custom';

    /**
     * Supported password modes for class-wide password updates.
     *
     * @var list<string>
     */
    public const MODES = [
        self::MODE_ACAK,
        self::MODE_NISN,
        self::MODE_TANGGAL_LAHIR,
        self::MODE_CUSTOM,
    ];

    /**
     * Human-readable labels for each password mode.
     *
     * @var array<string, string>
     */
    public const MODE_LABELS = [
        self::MODE_ACAK => 'Acak',
        self::MODE_NISN => 'Kembalikan ke NISN',
        self::MODE_TANGGAL_LAHIR => 'Tanggal Lahir (ddmmyyyy)',
        self::MODE_CUSTOM => 'Custom',
    ];

    private const RANDOM_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Normalize filter inputs used by the listing, export, and print pages.
     *
     * @return array{search: string, tingkat_id: string, kelas_id: string}
     */
    public function normalizeFilters(array $filters): array
    {
        $tingkatId = (string) ($filters['tingkat_id'] ?? '');
        $kelasId = (string) ($filters['kelas_id'] ?? '');

        return [
            'search' => trim((string) ($filters['search'] ?? '')),
            'tingkat_id' => ctype_digit($tingkatId) ? $tingkatId : '',
            'kelas_id' => ctype_digit($kelasId) ? $kelasId : '',
        ];
    }

    /**
     * Build the filtered student query for password account management.
     */
    public function queryForFilters(array $filters): Builder
    {
        $filters = $this->normalizeFilters($filters);

        return Student::query()
            ->select([
                'students.id',
                'students.user_id',
                'students.kelas_id',
                'students.nisn',
                'students.tanggal_lahir',
            ])
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $search = $filters['search'];

                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('nisn', 'like', '%'.$search.'%')
                        ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                            $userQuery->where('name', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($filters['tingkat_id'] !== '', function (Builder $query) use ($filters): void {
                $query->whereHas('kelas', function (Builder $kelasQuery) use ($filters): void {
                    $kelasQuery->where('tingkat_id', (int) $filters['tingkat_id']);
                });
            })
            ->when($filters['kelas_id'] !== '', function (Builder $query) use ($filters): void {
                $query->where('kelas_id', (int) $filters['kelas_id']);
            });
    }

    /**
     * Load all filtered students with their account and class relations.
     *
     * @return Collection<int, Student>
     */
    public function studentsForFilters(array $filters): Collection
    {
        return $this->queryForFilters($filters)
            ->with($this->relations())
            ->orderBy(User::select('name')->whereColumn('users.id', 'students.user_id'))
            ->orderBy('id')
            ->get();
    }

    /**
     * Relations required to render account credentials.
     *
     * @return array<int|string, mixed>
     */
    public function relations(): array
    {
        return [
            'user:id,name,email,password,password_plain,role',
            'kelas:id,tingkat_id,nama_kelas',
            'kelas.tingkat:id,kode_tingkat,nama_tingkat',
        ];
    }

    /**
     * Resolve the plain-text password of a student account when it can be verified.
     *
     * Managed passwords are stored encrypted in users.password_plain. For legacy
     * accounts without that record, fall back to the birth-date default only when
     * its hash actually matches the stored password.
     */
    public function plainPasswordFor(Student $student): ?string
    {
        $user = $student->user;

        if (! $user || $user->role !== User::ROLE_SISWA) {
            return null;
        }

        $tracked = $user->password_plain;
        if (is_string($tracked) && $tracked !== '') {
            return $tracked;
        }

        $candidate = StudentDataService::resolvePasswordFromBirthDate($student->tanggal_lahir);
        $hash = (string) $user->password;

        if ($hash !== '' && Hash::check($candidate, $hash)) {
            return $candidate;
        }

        return null;
    }

    /**
     * Transform students into flat account rows for export and print views.
     *
     * @param  Collection<int, Student>  $students
     * @return list<array{nisn: string, nama: string, kelas: string, tingkat: string, username: string, password: string}>
     */
    public function accountRows(Collection $students): array
    {
        return $students
            ->map(function (Student $student): array {
                return [
                    'nisn' => (string) ($student->nisn ?? '-'),
                    'nama' => (string) ($student->nama ?: '-'),
                    'kelas' => (string) ($student->kelas?->nama_kelas ?? '-'),
                    'tingkat' => (string) ($student->kelas?->tingkat?->kode_tingkat ?? '-'),
                    'username' => (string) ($student->user?->email ?? '-'),
                    'password' => $this->plainPasswordFor($student) ?? '',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Update every active student's password in a single class.
     *
     * @return array{updated: int, skipped: int}
     */
    public function updateByKelas(Kelas $kelas, string $mode, ?string $customPassword = null): array
    {
        return $this->updateByScope($kelas, $mode, $customPassword);
    }

    /**
     * Update every active student's password in one class, or across all classes when null.
     *
     * @return array{updated: int, skipped: int}
     */
    public function updateByScope(?Kelas $kelas, string $mode, ?string $customPassword = null): array
    {
        $query = Student::query()
            ->with(['user:id,name,email,role,password,password_plain']);

        if ($kelas instanceof Kelas) {
            $query->where('kelas_id', $kelas->id);
        }

        $students = $query->get();

        $updated = 0;
        $skipped = 0;
        $usedRandomPasswords = [];

        DB::transaction(function () use (
            $students,
            $mode,
            $customPassword,
            &$updated,
            &$skipped,
            &$usedRandomPasswords
        ): void {
            foreach ($students as $student) {
                $user = $student->user;

                if (! $user || $user->role !== User::ROLE_SISWA) {
                    $skipped++;

                    continue;
                }

                if ($mode === self::MODE_NISN) {
                    $password = trim((string) $student->nisn);

                    if ($password === '') {
                        $skipped++;

                        continue;
                    }
                } elseif ($mode === self::MODE_TANGGAL_LAHIR) {
                    $password = $student->tanggal_lahir?->format('dmY') ?? '';

                    if ($password === '') {
                        $skipped++;

                        continue;
                    }
                } elseif ($mode === self::MODE_CUSTOM) {
                    $password = trim((string) $customPassword);

                    if ($password === '') {
                        $skipped++;

                        continue;
                    }
                } else {
                    do {
                        $password = $this->generateRandomPassword();
                    } while (isset($usedRandomPasswords[$password]));

                    $usedRandomPasswords[$password] = true;
                }

                $user->update([
                    'password' => Hash::make($password),
                    'password_plain' => $password,
                ]);

                $updated++;
            }
        });

        return [
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * Update the login password for a single student account.
     */
    public function updateForStudent(Student $student, string $password): bool
    {
        $user = $student->user;

        if (! $user || $user->role !== User::ROLE_SISWA) {
            return false;
        }

        $user->update([
            'password' => Hash::make($password),
            'password_plain' => $password,
        ]);

        return true;
    }

    /**
     * Generate a readable random password without ambiguous characters.
     */
    public function generateRandomPassword(int $length = 8): string
    {
        $alphabet = self::RANDOM_ALPHABET;
        $maxIndex = strlen($alphabet) - 1;
        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= $alphabet[random_int(0, $maxIndex)];
        }

        return $password;
    }
}
