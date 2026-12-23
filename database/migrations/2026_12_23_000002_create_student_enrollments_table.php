<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->string('status', 20)->default('aktif')->index();
            $table->unsignedSmallInteger('tahun_lulus')->nullable();
            $table->date('tanggal_lulus')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'tahun_ajaran_id']);
            $table->index(['tahun_ajaran_id', 'status']);
            $table->index(['tahun_ajaran_id', 'kelas_id']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
        });

        Schema::table('alumni', function (Blueprint $table) {
            $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
        });

        $this->backfillExistingEnrollments();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->dropIndex(['tahun_ajaran_id']);
            $table->dropColumn('tahun_ajaran_id');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['tahun_ajaran_id']);
            $table->dropColumn('tahun_ajaran_id');
        });

        Schema::dropIfExists('student_enrollments');
    }

    /**
     * Adopt existing students and alumni into an active academic year without
     * touching databases that are migrated empty (for example during tests).
     */
    private function backfillExistingEnrollments(): void
    {
        $hasStudents = DB::table('students')->exists();
        $hasAlumni = DB::table('alumni')->exists();

        if (! $hasStudents && ! $hasAlumni) {
            return;
        }

        $now = now();
        $activeYearId = DB::table('tahun_ajaran')
            ->where('is_active', true)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->value('id');

        if (! $activeYearId && ! DB::table('tahun_ajaran')->exists()) {
            $startYear = (int) $now->format('n') >= 7
                ? (int) $now->format('Y')
                : (int) $now->format('Y') - 1;

            $activeYearId = DB::table('tahun_ajaran')->insertGetId([
                'nama' => $startYear.'/'.($startYear + 1).' - Ganjil',
                'semester' => 'ganjil',
                'tanggal_mulai' => sprintf('%d-07-13', $startYear),
                'tanggal_selesai' => sprintf('%d-12-19', $startYear),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (! $activeYearId && $hasStudents) {
            $latestYear = DB::table('tahun_ajaran')
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->first();

            if ($latestYear) {
                DB::table('tahun_ajaran')
                    ->where('id', $latestYear->id)
                    ->update(['is_active' => true, 'updated_at' => $now]);

                $activeYearId = $latestYear->id;
            }
        }

        if (! $activeYearId) {
            return;
        }

        if ($hasStudents) {
            $enrolledStudentIds = DB::table('student_enrollments')
                ->where('tahun_ajaran_id', $activeYearId)
                ->pluck('student_id')
                ->flip()
                ->all();

            $rows = [];

            DB::table('students')
                ->select(['id', 'kelas_id'])
                ->orderBy('id')
                ->chunk(500, function ($students) use (&$rows, $enrolledStudentIds, $activeYearId, $now): void {
                    foreach ($students as $student) {
                        if (isset($enrolledStudentIds[$student->id])) {
                            continue;
                        }

                        $rows[] = [
                            'student_id' => $student->id,
                            'tahun_ajaran_id' => $activeYearId,
                            'kelas_id' => $student->kelas_id,
                            'status' => 'aktif',
                            'tahun_lulus' => null,
                            'tanggal_lulus' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                });

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('student_enrollments')->insert($chunk);
            }

            DB::table('students')->update(['tahun_ajaran_id' => $activeYearId]);
        }

        if ($hasAlumni) {
            DB::table('alumni')
                ->whereNull('tahun_ajaran_id')
                ->update(['tahun_ajaran_id' => $activeYearId]);
        }

        $this->syncKelasCounts($activeYearId);
    }

    private function syncKelasCounts(int $activeYearId): void
    {
        DB::table('kelas')->update(['jumlah_siswa' => 0]);

        $counts = DB::table('student_enrollments')
            ->where('tahun_ajaran_id', $activeYearId)
            ->where('status', 'aktif')
            ->whereNotNull('kelas_id')
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        foreach ($counts as $kelasId => $total) {
            DB::table('kelas')
                ->where('id', $kelasId)
                ->update(['jumlah_siswa' => (int) $total]);
        }
    }
};
