<?php

use App\Models\User;
use App\Services\StudentDataService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('students') && Schema::hasColumn('students', 'nama')) {
            $now = now()->format('Y-m-d H:i:s');
            $fallbackPasswordHash = Hash::make(StudentDataService::DEFAULT_FALLBACK_PASSWORD);

            DB::table('students')
                ->select(['id', 'user_id', 'nisn', 'nama', 'tanggal_lahir'])
                ->orderBy('id')
                ->chunkById(100, function ($students) use ($now, $fallbackPasswordHash) {
                    foreach ($students as $student) {
                        if ($student->user_id !== null) {
                            continue;
                        }

                        $name = trim((string) ($student->nama ?? ''));
                        if ($name === '') {
                            $name = 'Siswa '.$student->id;
                        }

                        $nisn = trim((string) ($student->nisn ?? ''));
                        $candidateEmail = $nisn !== ''
                            ? StudentDataService::buildLoginEmail($nisn)
                            : 'siswa-'.$student->id.'@'.StudentDataService::loginEmailDomain();

                        if (DB::table('users')->where('email', $candidateEmail)->exists()) {
                            $candidateEmail = 'siswa-'.$student->id.'@'.StudentDataService::loginEmailDomain();
                        }

                        $rawPassword = StudentDataService::resolvePasswordFromBirthDate($student->tanggal_lahir);
                        $passwordHash = $rawPassword === StudentDataService::DEFAULT_FALLBACK_PASSWORD
                            ? $fallbackPasswordHash
                            : Hash::make($rawPassword);

                        $userId = DB::table('users')->insertGetId([
                            'name' => $name,
                            'email' => $candidateEmail,
                            'role' => User::ROLE_SISWA,
                            'password' => $passwordHash,
                            'email_verified_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        DB::table('students')
                            ->where('id', $student->id)
                            ->update(['user_id' => $userId]);
                    }
                });

            Schema::table('students', function (Blueprint $table) {
                $table->dropIndex(['nama']);
                $table->dropColumn('nama');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('students') && ! Schema::hasColumn('students', 'nama')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('nama', 150)->nullable()->index()->after('kelas_id');
            });

            DB::table('students')
                ->join('users', 'users.id', '=', 'students.user_id')
                ->update(['students.nama' => DB::raw('users.name')]);
        }
    }
};
