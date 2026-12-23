<?php

namespace App\Services\Akademik;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class AcademicYearService
{
    /**
     * Resolve the currently active academic year, if any.
     */
    public function active(): ?TahunAjaran
    {
        return TahunAjaran::active();
    }

    /**
     * Build the display label of the academic year after the given year.
     */
    public function nextYearLabel(TahunAjaran $from): string
    {
        $start = $from->academicYearStart() + 1;

        return $start.'/'.($start + 1);
    }

    /**
     * Find or create the academic year immediately following the given year.
     */
    public function resolveNextYear(TahunAjaran $from): TahunAjaran
    {
        $start = $from->academicYearStart() + 1;

        $existing = TahunAjaran::query()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get()
            ->first(fn (TahunAjaran $tahun) => $tahun->academicYearStart() === $start && $tahun->semester === 'ganjil')
            ?? TahunAjaran::query()
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->get()
                ->first(fn (TahunAjaran $tahun) => $tahun->academicYearStart() === $start);

        if ($existing) {
            return $existing;
        }

        $label = $start.'/'.($start + 1);
        $hasSemesterSuffix = preg_match('/\d{4}\s*\/\s*\d{4}\s*-\s*/u', (string) $from->nama) === 1
            || str_contains((string) $from->nama, ' - ');

        return TahunAjaran::create([
            'nama' => $hasSemesterSuffix ? $label.' - Ganjil' : $label,
            'semester' => 'ganjil',
            'tanggal_mulai' => Carbon::create($start, 7, 1)->toDateString(),
            'tanggal_selesai' => Carbon::create($start, 12, 31)->toDateString(),
            'is_active' => false,
        ]);
    }

    /**
     * Make the given academic year the only active year and project its
     * enrollments onto the students table.
     */
    public function activate(TahunAjaran $year): void
    {
        TahunAjaran::query()
            ->where('is_active', true)
            ->whereKeyNot($year->id)
            ->update(['is_active' => false]);

        if (! $year->is_active) {
            $year->forceFill(['is_active' => true])->save();
        }

        $this->syncProjection($year);
    }

    /**
     * Synchronize students.kelas_id / students.tahun_ajaran_id and cached
     * class counts with the active enrollments of the given academic year.
     */
    public function syncProjection(?TahunAjaran $year = null): void
    {
        $year ??= $this->active();

        if (! $year) {
            return;
        }

        $enrollments = StudentEnrollment::query()
            ->where('tahun_ajaran_id', $year->id)
            ->where('status', StudentEnrollment::STATUS_AKTIF)
            ->get(['student_id', 'kelas_id']);

        DB::transaction(function () use ($year, $enrollments): void {
            Student::query()
                ->withoutGlobalScopes()
                ->update([
                    'kelas_id' => null,
                    'tahun_ajaran_id' => null,
                ]);

            foreach ($enrollments->groupBy(fn (StudentEnrollment $enrollment) => $enrollment->kelas_id ?? 'null') as $kelasKey => $group) {
                $kelasId = $kelasKey === 'null' ? null : (int) $kelasKey;

                Student::query()
                    ->withoutGlobalScopes()
                    ->whereIn('id', $group->pluck('student_id'))
                    ->update([
                        'kelas_id' => $kelasId,
                        'tahun_ajaran_id' => $year->id,
                    ]);
            }

            $this->syncKelasCounts($enrollments);
        });
    }

    /**
     * Recalculate cached student counts for every class using the supplied
     * active enrollments, or the current active year when omitted.
     */
    public function syncKelasCounts(mixed $enrollments = null): void
    {
        if ($enrollments === null) {
            $year = $this->active();

            $enrollments = $year
                ? StudentEnrollment::query()
                    ->where('tahun_ajaran_id', $year->id)
                    ->where('status', StudentEnrollment::STATUS_AKTIF)
                    ->whereNotNull('kelas_id')
                    ->get(['kelas_id'])
                : Student::query()
                    ->whereNotNull('kelas_id')
                    ->get(['kelas_id']);
        }

        Kelas::query()->update(['jumlah_siswa' => 0]);

        $counts = collect($enrollments)
            ->filter(fn ($enrollment) => $enrollment->kelas_id !== null)
            ->countBy(fn ($enrollment) => (int) $enrollment->kelas_id);

        foreach ($counts as $kelasId => $total) {
            Kelas::query()
                ->whereKey($kelasId)
                ->update(['jumlah_siswa' => (int) $total]);
        }
    }

    /**
     * Count active students in the active academic year (or all students when
     * no academic year is active, preserving legacy behaviour).
     */
    public function activeStudentCount(): int
    {
        $year = $this->active();

        if (! $year) {
            return Student::query()->count();
        }

        return StudentEnrollment::query()
            ->where('tahun_ajaran_id', $year->id)
            ->where('status', StudentEnrollment::STATUS_AKTIF)
            ->count();
    }
}
