<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Alumni;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\TahunAjaran;
use App\Models\Tingkat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromosiKelasTest extends TestCase
{
    use RefreshDatabase;

    private function kelas(string $nama): Kelas
    {
        return Kelas::query()->where('nama_kelas', $nama)->firstOrFail();
    }

    private function tingkat(string $kode): Tingkat
    {
        return Tingkat::query()->where('kode_tingkat', $kode)->firstOrFail();
    }

    private function rawStudent(int $id): ?Student
    {
        return Student::query()->withoutGlobalScopes()->find($id);
    }

    private function switchActiveYear(User $admin, TahunAjaran $year): void
    {
        $this->actingAs($admin)
            ->put(route('admin.tahun-ajaran.update', $year), [
                'nama' => $year->nama,
                'semester' => $year->semester,
                'tanggal_mulai' => $year->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $year->tanggal_selesai->toDateString(),
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.tahun-ajaran.index'))
            ->assertSessionHas('toast_success');
    }

    public function test_guru_tidak_bisa_mengakses_naik_kelas_dan_alumni(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)->get(route('admin.naik-kelas.index'))->assertForbidden();
        $this->actingAs($guru)->post(route('admin.naik-kelas.store'), [])->assertForbidden();
        $this->actingAs($guru)->get(route('admin.alumni.index'))->assertForbidden();
    }

    public function test_admin_bisa_melihat_halaman_naik_kelas(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.naik-kelas.index'))
            ->assertOk()
            ->assertSee('Naik Kelas')
            ->assertSee('2026/2027 - Ganjil')
            ->assertSee('2027/2028')
            ->assertSee('Tingkat VII')
            ->assertSee('Tingkat VIII')
            ->assertSee('Tingkat IX')
            ->assertSee('VII A')
            ->assertSee('VIII A')
            ->assertSee('IX A')
            ->assertSee('Alumni (Lulus)')
            ->assertSee('Rolling acak')
            ->assertSee('name="tingkat_ids[]"', false)
            ->assertDontSee('name="tujuan[', false);
    }

    public function test_siswa_dirolling_acak_dan_merata_ke_semua_kelas_tingkat_berikutnya(): void
    {
        $this->seed();

        // Hilangkan siswa bawaan seeder agar jumlah yang diuji eksak.
        Student::query()->get()->each->delete();

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $tingkat7 = $this->tingkat('VII');
        $tingkat8 = $this->tingkat('VIII');

        // Nama kelas sengaja berbeda dari tingkatnya (seperti data nyata yang berotasi).
        $tujuanTambahan8 = [
            Kelas::create(['tingkat_id' => $tingkat8->id, 'nama_kelas' => '9B', 'jumlah_siswa' => 0]),
            Kelas::create(['tingkat_id' => $tingkat8->id, 'nama_kelas' => '9C', 'jumlah_siswa' => 0]),
        ];
        $tujuanTambahan9 = [
            Kelas::create(['tingkat_id' => $this->tingkat('IX')->id, 'nama_kelas' => '7B', 'jumlah_siswa' => 0]),
        ];

        $kelas8Tujuan = Kelas::query()
            ->where('tingkat_id', $tingkat8->id)
            ->orderBy('id')
            ->get();
        $kelas9Tujuan = Kelas::query()
            ->where('tingkat_id', $this->tingkat('IX')->id)
            ->orderBy('id')
            ->get();

        $siswa7 = collect();
        $nisn = 1700000000;

        foreach (['VII A', 'VII B'] as $namaKelas) {
            for ($i = 0; $i < 6; $i++) {
                $siswa7->push(Student::factory()->withNama('Siswa Tujuh '.$namaKelas.' '.$i)->create([
                    'nisn' => (string) ++$nisn,
                    'kelas_id' => $this->kelas($namaKelas)->id,
                ]));
            }
        }

        $siswa8 = collect();
        $sumber8 = ['VIII A', 'VIII A', '9B', '9B', '9C'];

        foreach ($sumber8 as $i => $namaKelas) {
            $siswa8->push(Student::factory()->withNama('Siswa Delapan '.$i)->create([
                'nisn' => (string) ++$nisn,
                'kelas_id' => $this->kelas($namaKelas)->id,
            ]));
        }

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tingkat_ids' => [$tingkat7->id, $tingkat8->id],
                'tahun_lulus' => 2027,
            ])
            ->assertRedirect(route('admin.naik-kelas.index'))
            ->assertSessionHas('toast_success');

        $this->assertCount(4, $kelas8Tujuan);
        $this->assertCount(3, $kelas9Tujuan);
        $this->assertNotEmpty($tujuanTambahan8);
        $this->assertNotEmpty($tujuanTambahan9);

        // Tahun ajaran aktif otomatis maju ke tahun berikutnya.
        $this->assertSame('2027/2028 - Ganjil', TahunAjaran::active()?->nama);

        // Tingkat VIII diproses lebih dulu, lalu 12 siswa tingkat VII di-rolling ke 4 kelas kosong.
        $this->assertSame(
            12,
            Student::query()->whereIn('id', $siswa7->pluck('id'))->whereIn('kelas_id', $kelas8Tujuan->pluck('id'))->count()
        );

        foreach ($kelas8Tujuan as $kelas) {
            $this->assertSame(
                3,
                Student::query()->whereIn('id', $siswa7->pluck('id'))->where('kelas_id', $kelas->id)->count(),
                'Setiap kelas tingkat VIII harus menerima pembagian merata.'
            );
            $this->assertSame(3, $kelas->refresh()->jumlah_siswa);
        }

        // 5 siswa tingkat VIII naik ke 3 kelas tingkat IX dengan pembagian 2, 2, dan 1.
        $this->assertSame(
            5,
            Student::query()->whereIn('id', $siswa8->pluck('id'))->whereIn('kelas_id', $kelas9Tujuan->pluck('id'))->count()
        );

        $jumlah9 = $kelas9Tujuan
            ->map(fn (Kelas $kelas) => Student::query()->where('kelas_id', $kelas->id)->count())
            ->sort()
            ->values()
            ->all();

        $this->assertSame([1, 2, 2], $jumlah9);

        foreach ($kelas9Tujuan as $kelas) {
            $this->assertSame(
                Student::query()->where('kelas_id', $kelas->id)->count(),
                $kelas->refresh()->jumlah_siswa
            );
        }

        $this->assertDatabaseCount('alumni', 0);
    }

    public function test_siswa_kelas_9_naik_kelas_menjadi_alumni_dan_tidak_bisa_absensi(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $oldYear = TahunAjaran::active();

        $siswa9 = Student::factory()->withNama('Siswa Sembilan')->create([
            'nisn' => '1911111111',
            'kelas_id' => $this->kelas('IX A')->id,
        ]);
        $userId = $siswa9->user_id;

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tingkat_ids' => [$this->tingkat('IX')->id],
                'tahun_lulus' => 2027,
                'tanggal_lulus' => '2027-06-20',
            ])
            ->assertRedirect(route('admin.naik-kelas.index'))
            ->assertSessionHas('toast_success');

        $newYear = TahunAjaran::active();

        $this->assertNotNull($newYear);
        $this->assertNotSame($oldYear->id, $newYear->id);
        $this->assertSame('2027/2028 - Ganjil', $newYear->nama);
        $this->assertFalse($oldYear->refresh()->is_active);

        // Data siswa dan akun tetap disimpan agar bisa dipulihkan saat tahun ajaran dimundurkan.
        $this->assertDatabaseHas('students', ['id' => $siswa9->id]);
        $this->assertDatabaseHas('users', ['id' => $userId]);
        $this->assertDatabaseHas('alumni', [
            'student_id' => $siswa9->id,
            'nama' => 'Siswa Sembilan',
            'nisn' => '1911111111',
            'kelas_terakhir' => 'IX A',
            'tahun_lulus' => 2027,
            'tahun_ajaran_id' => $newYear->id,
        ]);

        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $siswa9->id,
            'tahun_ajaran_id' => $oldYear->id,
            'kelas_id' => $this->kelas('IX A')->id,
            'status' => StudentEnrollment::STATUS_AKTIF,
        ]);
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $siswa9->id,
            'tahun_ajaran_id' => $newYear->id,
            'status' => StudentEnrollment::STATUS_ALUMNI,
        ]);

        $alumni = Alumni::query()->where('nisn', '1911111111')->firstOrFail();
        $this->assertSame('Siswa Sembilan', $alumni->data['nama'] ?? null);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertDontSee('Siswa Sembilan')
            ->assertDontSee('1911111111');

        $this->actingAs($admin)
            ->get(route('admin.alumni.index'))
            ->assertOk()
            ->assertSee('Siswa Sembilan')
            ->assertSee('1911111111');

        $this->actingAs($admin)
            ->get(route('admin.alumni.show', $alumni))
            ->assertOk()
            ->assertSee('Siswa Sembilan')
            ->assertSee('IX A');

        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->post(route('absensi.scan.store'), [
                'jenis' => 'siswa',
                'kode_qr' => 'S:1911111111',
                'mode' => Absensi::MODE_MASUK,
                'latitude' => -6.8312345,
                'longitude' => 107.4212345,
            ])
            ->assertSessionHas('toast_error', 'Siswa sudah lulus (alumni) dan tidak dapat melakukan absensi lagi.');

        $this->assertDatabaseCount('absensi', 0);

        // Mundur ke tahun ajaran sebelumnya: alumni kembali menjadi siswa kelas IX.
        $this->switchActiveYear($admin, $oldYear);

        $this->assertTrue($oldYear->refresh()->is_active);
        $this->assertFalse($newYear->refresh()->is_active);
        $this->assertSame($this->kelas('IX A')->id, $this->rawStudent($siswa9->id)?->kelas_id);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Siswa Sembilan')
            ->assertSee('1911111111');

        $this->actingAs($admin)
            ->get(route('admin.alumni.index'))
            ->assertOk()
            ->assertDontSee('Siswa Sembilan');

        // Majukan lagi ke tahun tujuan: data alumni pulih dan siswa kembali tersembunyi.
        $this->switchActiveYear($admin, $newYear);

        $this->assertNull($this->rawStudent($siswa9->id)?->kelas_id);
        $this->assertNull(Student::query()->find($siswa9->id));

        $this->actingAs($admin)
            ->get(route('admin.alumni.index'))
            ->assertOk()
            ->assertSee('Siswa Sembilan');
    }

    public function test_naik_kelas_mengaktifkan_tahun_berikutnya_dan_bisa_dikembalikan_penuh(): void
    {
        $this->seed();
        Student::query()->withoutGlobalScopes()->get()->each->delete();

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $oldYear = TahunAjaran::active();

        $siswa7 = Student::factory()->withNama('Siswa Tujuh')->create([
            'nisn' => '1711111111',
            'kelas_id' => $this->kelas('VII A')->id,
        ]);
        $siswa8 = Student::factory()->withNama('Siswa Delapan')->create([
            'nisn' => '1811111111',
            'kelas_id' => $this->kelas('VIII A')->id,
        ]);
        $siswa9 = Student::factory()->withNama('Siswa Sembilan')->create([
            'nisn' => '1911111112',
            'kelas_id' => $this->kelas('IX A')->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tingkat_ids' => [$this->tingkat('VII')->id, $this->tingkat('VIII')->id, $this->tingkat('IX')->id],
                'tahun_lulus' => 2027,
            ])
            ->assertRedirect(route('admin.naik-kelas.index'))
            ->assertSessionHas('toast_success');

        $newYear = TahunAjaran::active();

        $this->assertSame('2027/2028 - Ganjil', $newYear?->nama);

        // Tahun baru: VII -> VIII, VIII -> IX, IX -> Alumni.
        $this->assertSame('VIII', $this->rawStudent($siswa7->id)?->kelas?->tingkat?->kode_tingkat);
        $this->assertSame('IX', $this->rawStudent($siswa8->id)?->kelas?->tingkat?->kode_tingkat);
        $this->assertNull($this->rawStudent($siswa9->id)?->kelas_id);
        $this->assertNull(Student::query()->find($siswa9->id));

        // Kembali ke 2026/2027: semua posisi kelas dan status siswa dipulihkan.
        $this->switchActiveYear($admin, $oldYear);

        $this->assertSame($this->kelas('VII A')->id, $this->rawStudent($siswa7->id)?->kelas_id);
        $this->assertSame($this->kelas('VIII A')->id, $this->rawStudent($siswa8->id)?->kelas_id);
        $this->assertSame($this->kelas('IX A')->id, $this->rawStudent($siswa9->id)?->kelas_id);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Siswa Tujuh')
            ->assertSee('Siswa Delapan')
            ->assertSee('Siswa Sembilan');

        $this->actingAs($admin)
            ->get(route('admin.alumni.index'))
            ->assertOk()
            ->assertDontSee('Siswa Sembilan');

        // Maju lagi ke 2027/2028: hasil promosi tetap sama.
        $this->switchActiveYear($admin, $newYear);

        $this->assertSame('VIII', $this->rawStudent($siswa7->id)?->kelas?->tingkat?->kode_tingkat);
        $this->assertSame('IX', $this->rawStudent($siswa8->id)?->kelas?->tingkat?->kode_tingkat);
        $this->assertNull($this->rawStudent($siswa9->id)?->kelas_id);
        $this->assertTrue(Alumni::query()->where('student_id', $siswa9->id)->exists());
    }

    public function test_siswa_yang_tidak_terdaftar_di_tahun_ajaran_aktif_tidak_muncul(): void
    {
        $this->seed();
        Student::query()->withoutGlobalScopes()->get()->each->delete();

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $oldYear = TahunAjaran::active();

        $siswa7 = Student::factory()->withNama('Siswa Ikut Naik')->create([
            'nisn' => '1711111113',
            'kelas_id' => $this->kelas('VII A')->id,
        ]);
        $siswa8 = Student::factory()->withNama('Siswa Tidak Ikut')->create([
            'nisn' => '1811111113',
            'kelas_id' => $this->kelas('VIII A')->id,
        ]);

        // Hanya tingkat VII yang diproses, sehingga siswa VIII tidak terdaftar di tahun baru.
        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tingkat_ids' => [$this->tingkat('VII')->id],
                'tahun_lulus' => 2027,
            ])
            ->assertRedirect(route('admin.naik-kelas.index'))
            ->assertSessionHas('toast_success');

        $newYear = TahunAjaran::active();

        $this->assertNotNull(Student::query()->find($siswa7->id));
        $this->assertNull(Student::query()->find($siswa8->id));
        $this->assertNotNull(Student::query()->withoutGlobalScopes()->find($siswa8->id));
        $this->assertFalse(StudentEnrollment::query()
            ->where('student_id', $siswa8->id)
            ->where('tahun_ajaran_id', $newYear->id)
            ->exists());

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Siswa Ikut Naik')
            ->assertDontSee('Siswa Tidak Ikut');

        // Saat tahun sebelumnya aktif kembali, siswa tersebut muncul lagi.
        $this->switchActiveYear($admin, $oldYear);

        $this->assertNotNull(Student::query()->find($siswa8->id));
        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Siswa Ikut Naik')
            ->assertSee('Siswa Tidak Ikut');
    }

    public function test_tidak_bisa_memproses_tingkat_tanpa_kelas_tujuan(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $siswa7 = Student::factory()->withNama('Siswa Tujuh')->create([
            'nisn' => '1711111112',
            'kelas_id' => $this->kelas('VII A')->id,
        ]);

        $tingkat7 = $this->tingkat('VII');

        Kelas::query()->where('tingkat_id', $this->tingkat('VIII')->id)->delete();

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tingkat_ids' => [$tingkat7->id],
                'tahun_lulus' => 2027,
            ])
            ->assertSessionHasErrors('tingkat_ids');

        $this->assertSame($this->kelas('VII A')->id, $siswa7->refresh()->kelas_id);

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [])
            ->assertSessionHasErrors('tingkat_ids');

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tingkat_ids' => [999999],
                'tahun_lulus' => 2027,
            ])
            ->assertSessionHasErrors('tingkat_ids.0');

        $this->assertDatabaseHas('students', ['id' => $siswa7->id]);
    }
}
