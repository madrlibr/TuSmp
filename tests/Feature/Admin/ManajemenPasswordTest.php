<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\RbacModule;
use App\Models\RbacPermission;
use App\Models\Student;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\StudentDataService;
use App\Support\StudentSpreadsheetHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManajemenPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function buatSiswa(
        Kelas $kelas,
        string $nama,
        string $nisn,
        string $tanggalLahir = '2011-05-12',
        ?string $password = null,
        bool $simpanPlain = true
    ): Student {
        $password ??= StudentDataService::resolvePasswordFromBirthDate($tanggalLahir);

        $user = User::factory()->withRole(User::ROLE_SISWA)->create([
            'name' => $nama,
            'email' => StudentDataService::buildLoginEmail($nisn),
            'password' => Hash::make($password),
            'password_plain' => $simpanPlain ? $password : null,
        ]);

        $student = Student::factory()->create([
            'user_id' => $user->id,
            'kelas_id' => $kelas->id,
            'nisn' => $nisn,
            'tanggal_lahir' => $tanggalLahir,
        ]);

        return $student->setRelation('user', $user->fresh());
    }

    /**
     * Create two classes in different tingkat for filter tests.
     *
     * @return array{0: Tingkat, 1: Kelas, 2: Tingkat, 3: Kelas}
     */
    private function buatKelas(): array
    {
        $tingkatVii = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $tingkatViii = Tingkat::factory()->create(['kode_tingkat' => 'VIII', 'nama_tingkat' => 'Kelas VIII']);
        $kelasA = Kelas::factory()->create(['tingkat_id' => $tingkatVii->id, 'nama_kelas' => 'VII A']);
        $kelasB = Kelas::factory()->create(['tingkat_id' => $tingkatViii->id, 'nama_kelas' => 'VIII A']);

        return [$tingkatVii, $kelasA, $tingkatViii, $kelasB];
    }

    public function test_non_admin_cannot_access_student_password_management(): void
    {
        [$tingkat, $kelasA] = $this->buatKelas();
        $siswa = $this->buatSiswa($kelasA, 'Alya Putri', '0135482901');
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)->get(route('admin.manajemen-password.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('admin.manajemen-password.atur'))->assertForbidden();
        $this->actingAs($guru)->get(route('admin.manajemen-password.export'))->assertForbidden();
        $this->actingAs($guru)->get(route('admin.manajemen-password.cetak'))->assertForbidden();
        $this->actingAs($guru)
            ->get(route('admin.manajemen-password.cetak-siswa', ['student' => $siswa->id]))
            ->assertForbidden();
        $this->actingAs($guru)
            ->get(route('admin.manajemen-password.siswa.edit', ['student' => $siswa->id]))
            ->assertForbidden();
        $this->actingAs($guru)
            ->post(route('admin.manajemen-password.siswa.update', ['student' => $siswa->id]), ['password' => 'PasswordBaru1'])
            ->assertForbidden();
        $this->actingAs($guru)
            ->post(route('admin.manajemen-password.update'), ['kelas_id' => $kelasA->id, 'mode' => 'acak'])
            ->assertForbidden();

        $this->assertNotNull($tingkat);
    }

    public function test_rbac_module_manajemen_password_is_registered_and_enforced(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $module = RbacModule::query()->where('kode', 'manajemen_password')->firstOrFail();

        $this->assertTrue($admin->canAksesModul('manajemen_password', 'view'));
        $this->assertTrue($admin->canAksesModul('manajemen_password', 'update'));

        RbacPermission::query()->create([
            'user_id' => $admin->id,
            'rbac_module_id' => $module->id,
            'can_view' => false,
            'can_create' => false,
            'can_update' => false,
            'can_delete' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.index'))
            ->assertForbidden();
    }

    public function test_admin_sees_account_table_directly_with_filters_and_action_links(): void
    {
        [$tingkatVii, $kelasA, , $kelasB] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        // Password belum tersimpan di password_plain, tetapi cocok dengan default tanggal lahir.
        $alya = $this->buatSiswa($kelasA, 'Alya Putri', '0135482901', '2011-05-12', '12052011', false);
        $bima = $this->buatSiswa($kelasB, 'Bima Pratama', '0135482902', '2010-06-01', 'RahasiaB1');
        $candra = $this->buatSiswa($kelasB, 'Candra Wijaya', '0135482903', '2011-07-01', 'BukanTanggalLahir', false);

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.index'))
            ->assertOk()
            ->assertSee('Manajemen Password Siswa')
            ->assertSee('Atur per Kelas')
            ->assertSee('Unduh Excel')
            ->assertSee('Unduh PDF')
            ->assertSee('Cetak Kartu Login')
            ->assertSee('Ubah Password')
            ->assertSee('>Manajemen Password</span>', false)
            ->assertSee('Alya Putri')
            ->assertSee('0135482901')
            ->assertSee($alya->user->email)
            ->assertSee('12052011')
            ->assertSee('Bima Pratama')
            ->assertSee('0135482902')
            ->assertSee('RahasiaB1')
            ->assertSee('Candra Wijaya')
            ->assertSee('Perlu diatur')
            ->assertSee('VII A')
            ->assertSee(route('admin.manajemen-password.atur'))
            ->assertSee(route('admin.manajemen-password.siswa.edit', ['student' => $alya->id]))
            ->assertSee(route('admin.manajemen-password.cetak-siswa', ['student' => $alya->id]));

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.index', ['kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertDontSee('Bima Pratama')
            ->assertDontSee('RahasiaB1')
            ->assertDontSee('Candra Wijaya')
            ->assertSee(route('admin.manajemen-password.atur', ['kelas_id' => $kelasA->id]));

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.index', ['tingkat_id' => $tingkatVii->id]))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertDontSee('Bima Pratama');

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.index', ['search' => 'Alya']))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertDontSee('Bima Pratama');

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.index', ['search' => '0135482902']))
            ->assertOk()
            ->assertDontSee('Alya Putri')
            ->assertSee('Bima Pratama');

        $this->assertNotNull($bima);
        $this->assertNotNull($candra);
    }

    public function test_admin_can_filter_accounts_by_class_and_tingkat(): void
    {
        [, $kelasA, , $kelasB] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->buatSiswa($kelasB, 'Bima Pratama', '0135482910', '2010-06-01', 'RahasiaB1');

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.index', ['kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertDontSee('Bima Pratama')
            ->assertSee('Belum ada siswa yang cocok.');

        $this->assertNotNull($kelasB);
    }

    public function test_admin_can_open_class_password_page_for_all_or_selected_class(): void
    {
        [, $kelasA, , $kelasB] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $alya = $this->buatSiswa($kelasA, 'Alya Putri', '0135482911', '2011-05-12', 'PasswordAlya1');
        $bima = $this->buatSiswa($kelasB, 'Bima Pratama', '0135482912', '2010-06-01', 'PasswordBima2');

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.atur'))
            ->assertOk()
            ->assertSee('Atur Password per Kelas')
            ->assertSee('1. Pilih Kelas')
            ->assertSee('2. Data Siswa')
            ->assertSee('3. Atur Password')
            ->assertSee('Semua Kelas')
            ->assertSee('Kembalikan ke NISN')
            ->assertSee('Tanggal Lahir (ddmmyyyy)')
            ->assertSee('ddmmyyyy')
            ->assertSee('Alya Putri')
            ->assertSee('PasswordAlya1')
            ->assertSee('Bima Pratama')
            ->assertSee('PasswordBima2')
            ->assertSee('Simpan Password 2 Siswa');

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.atur', ['kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertSee($alya->user->email)
            ->assertDontSee('Bima Pratama')
            ->assertDontSee('PasswordBima2')
            ->assertSee('Simpan Password 1 Siswa');

        $this->assertNotNull($bima);
    }

    public function test_admin_can_update_class_passwords_with_random_mode(): void
    {
        [, $kelasA, , $kelasB] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $siswaA1 = $this->buatSiswa($kelasA, 'Alya Putri', '0135482921', '2011-05-12', 'PasswordLama1');
        $siswaA2 = $this->buatSiswa($kelasA, 'Ahmad Fauzi', '0135482922', '2011-06-13', 'PasswordLama2');
        $siswaB = $this->buatSiswa($kelasB, 'Bima Pratama', '0135482923', '2010-06-01', 'PasswordLain');

        $hashLamaA1 = $siswaA1->user->password;
        $hashLamaB = $siswaB->user->password;

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.update'), [
                'kelas_id' => $kelasA->id,
                'mode' => 'acak',
            ])
            ->assertRedirect(route('admin.manajemen-password.atur', ['kelas_id' => $kelasA->id]))
            ->assertSessionHas('toast_success');

        $userA1 = $siswaA1->user->fresh();
        $userA2 = $siswaA2->user->fresh();
        $userB = $siswaB->user->fresh();

        $plainA1 = (string) $userA1->password_plain;
        $plainA2 = (string) $userA2->password_plain;

        $this->assertSame(8, strlen($plainA1));
        $this->assertSame(8, strlen($plainA2));
        $this->assertNotSame($plainA1, $plainA2);
        $this->assertTrue(Hash::check($plainA1, $userA1->password));
        $this->assertTrue(Hash::check($plainA2, $userA2->password));
        $this->assertNotSame($hashLamaA1, $userA1->password);
        $this->assertNotSame($plainA1, $userA1->getRawOriginal('password_plain'));

        // Siswa di kelas lain tidak ikut berubah.
        $this->assertSame('PasswordLain', $userB->password_plain);
        $this->assertSame($hashLamaB, $userB->password);

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.index', ['kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertSee($plainA1)
            ->assertSee($plainA2);
    }

    public function test_admin_can_reset_passwords_to_nisn_and_set_custom_password(): void
    {
        [, $kelasA] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $siswa1 = $this->buatSiswa($kelasA, 'Alya Putri', '0135482931', '2011-05-12', 'PasswordLama1');
        $siswa2 = $this->buatSiswa($kelasA, 'Ahmad Fauzi', '0135482932', '2011-06-13', 'PasswordLama2');
        $tanpaNisn = $this->buatSiswa($kelasA, 'Tanpa NISN', '0135482933', '2011-07-14', 'PasswordLama3');
        $tanpaNisn->update(['nisn' => null]);

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.update'), [
                'kelas_id' => $kelasA->id,
                'mode' => 'nisn',
            ])
            ->assertRedirect(route('admin.manajemen-password.atur', ['kelas_id' => $kelasA->id]))
            ->assertSessionHas('toast_success');

        $this->assertSame('0135482931', $siswa1->user->fresh()->password_plain);
        $this->assertTrue(Hash::check('0135482931', $siswa1->user->fresh()->password));
        $this->assertSame('0135482932', $siswa2->user->fresh()->password_plain);
        $this->assertSame('PasswordLama3', $tanpaNisn->user->fresh()->password_plain);

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.update'), [
                'kelas_id' => $kelasA->id,
                'mode' => 'custom',
                'custom_password' => '  RahasiaKelas123  ',
            ])
            ->assertRedirect(route('admin.manajemen-password.atur', ['kelas_id' => $kelasA->id]))
            ->assertSessionHas('toast_success');

        foreach ([$siswa1, $siswa2, $tanpaNisn] as $siswa) {
            $user = $siswa->user->fresh();
            $this->assertSame('RahasiaKelas123', $user->password_plain);
            $this->assertTrue(Hash::check('RahasiaKelas123', $user->password));
        }
    }

    public function test_admin_can_update_all_classes_using_birth_date_mode(): void
    {
        [, $kelasA, , $kelasB] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $alya = $this->buatSiswa($kelasA, 'Alya Putri', '0135482941', '2011-05-12', 'PasswordLamaA');
        $bima = $this->buatSiswa($kelasB, 'Bima Pratama', '0135482942', '2010-06-01', 'PasswordLamaB');
        $tanpaTanggal = $this->buatSiswa($kelasB, 'Tanpa Tanggal', '0135482943', '2011-07-14', 'PasswordLamaC');
        $tanpaTanggal->update(['tanggal_lahir' => null]);

        $response = $this->actingAs($admin)
            ->post(route('admin.manajemen-password.update'), [
                'kelas_id' => '',
                'mode' => 'tanggal_lahir',
            ]);

        $response
            ->assertRedirect(route('admin.manajemen-password.atur'))
            ->assertSessionHas('toast_success');

        $this->assertSame('12052011', $alya->user->fresh()->password_plain);
        $this->assertTrue(Hash::check('12052011', $alya->user->fresh()->password));
        $this->assertSame('01062010', $bima->user->fresh()->password_plain);
        $this->assertTrue(Hash::check('01062010', $bima->user->fresh()->password));
        $this->assertSame('PasswordLamaC', $tanpaTanggal->user->fresh()->password_plain);

        $message = (string) session('toast_success');
        $this->assertStringContainsString('Semua Kelas', $message);
        $this->assertStringContainsString('1 siswa dilewati', $message);
    }

    public function test_bulk_password_update_validates_input_and_keeps_passwords_on_error(): void
    {
        [, $kelasA] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $siswa = $this->buatSiswa($kelasA, 'Alya Putri', '0135482951', '2011-05-12', 'PasswordAwal');

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.update'), [])
            ->assertSessionHasErrors(['mode'])
            ->assertSessionDoesntHaveErrors(['kelas_id']);

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.update'), [
                'kelas_id' => 999999,
                'mode' => 'nisn',
            ])
            ->assertSessionHasErrors('kelas_id');

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.update'), [
                'kelas_id' => $kelasA->id,
                'mode' => 'tidak-ada',
            ])
            ->assertSessionHasErrors('mode');

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.update'), [
                'kelas_id' => $kelasA->id,
                'mode' => 'custom',
                'custom_password' => '123',
            ])
            ->assertSessionHasErrors('custom_password');

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.update'), [
                'kelas_id' => $kelasA->id,
                'mode' => 'custom',
                'custom_password' => '      ',
            ])
            ->assertSessionHasErrors('custom_password');

        $this->assertSame('PasswordAwal', $siswa->user->fresh()->password_plain);
    }

    public function test_admin_can_update_single_student_password_with_validation(): void
    {
        [, $kelasA, , $kelasB] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $alya = $this->buatSiswa($kelasA, 'Alya Putri', '0135482961', '2011-05-12', 'PasswordAwal');
        $bima = $this->buatSiswa($kelasB, 'Bima Pratama', '0135482962', '2010-06-01', 'PasswordBima');

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.siswa.edit', [
                'student' => $alya->id,
                'kelas_id' => $kelasA->id,
            ]))
            ->assertOk()
            ->assertSee('Ubah Password Siswa')
            ->assertSee('Alya Putri')
            ->assertSee('0135482961')
            ->assertSee($alya->user->email)
            ->assertSee('PasswordAwal')
            ->assertSee('Isi dengan NISN')
            ->assertSee('Isi tanggal lahir (12052011)')
            ->assertSee(route('admin.manajemen-password.siswa.update', ['student' => $alya->id]));

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.siswa.update', ['student' => $alya->id]), [
                'password' => '  SandiBaru123  ',
                'filter_search' => 'Alya',
                'filter_kelas_id' => $kelasA->id,
                'filter_page' => '2',
            ])
            ->assertRedirect(route('admin.manajemen-password.index', [
                'search' => 'Alya',
                'kelas_id' => $kelasA->id,
                'page' => '2',
            ]))
            ->assertSessionHas('toast_success');

        $alyaUser = $alya->user->fresh();
        $this->assertSame('SandiBaru123', $alyaUser->password_plain);
        $this->assertTrue(Hash::check('SandiBaru123', $alyaUser->password));
        $this->assertSame('PasswordBima', $bima->user->fresh()->password_plain);

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.siswa.update', ['student' => $alya->id]), [
                'password' => '123',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)
            ->post(route('admin.manajemen-password.siswa.update', ['student' => $alya->id]), [
                'password' => '      ',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame('SandiBaru123', $alya->user->fresh()->password_plain);
    }

    public function test_admin_can_export_accounts_to_xlsx_and_pdf_with_class_or_tingkat_filter(): void
    {
        [$tingkatVii, $kelasA, , $kelasB] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $siswaA = $this->buatSiswa($kelasA, 'Alya Putri', '0135482971', '2011-05-12', 'KunciAlya1');
        $siswaB = $this->buatSiswa($kelasB, 'Bima Pratama', '0135482972', '2010-06-01', 'KunciBima2');

        $response = $this->actingAs($admin)
            ->get(route('admin.manajemen-password.export', [
                'format' => 'xlsx',
                'kelas_id' => $kelasA->id,
            ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = $response->getFile()->getPathname();
        $this->assertStringStartsWith('PK', file_get_contents($path));

        $rows = StudentSpreadsheetHelper::readRows($path, 'xlsx');
        $teks = json_encode($rows);

        $this->assertStringContainsString('Username', $teks);
        $this->assertStringContainsString('Password', $teks);
        $this->assertStringContainsString('Alya Putri', $teks);
        $this->assertStringContainsString('0135482971', $teks);
        $this->assertStringContainsString($siswaA->user->email, $teks);
        $this->assertStringContainsString('KunciAlya1', $teks);
        $this->assertStringNotContainsString('Bima Pratama', $teks);
        $this->assertStringNotContainsString('KunciBima2', $teks);

        $tingkatResponse = $this->actingAs($admin)
            ->get(route('admin.manajemen-password.export', [
                'format' => 'xlsx',
                'tingkat_id' => $tingkatVii->id,
            ]));

        $tingkatResponse->assertOk();
        $tingkatPath = $tingkatResponse->getFile()->getPathname();
        $tingkatRows = StudentSpreadsheetHelper::readRows($tingkatPath, 'xlsx');
        $tingkatTeks = json_encode($tingkatRows);

        $this->assertStringContainsString('Alya Putri', $tingkatTeks);
        $this->assertStringContainsString('KunciAlya1', $tingkatTeks);
        $this->assertStringNotContainsString('Bima Pratama', $tingkatTeks);
        $this->assertStringNotContainsString('KunciBima2', $tingkatTeks);

        $pdfResponse = $this->actingAs($admin)
            ->get(route('admin.manajemen-password.export', [
                'format' => 'pdf',
                'kelas_id' => $kelasA->id,
            ]));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $this->assertNotNull($siswaB);
    }

    public function test_admin_can_print_login_cards_for_filtered_students_or_single_student(): void
    {
        [, $kelasA, , $kelasB] = $this->buatKelas();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $siswaA = $this->buatSiswa($kelasA, 'Alya Putri', '0135482981', '2011-05-12', 'KunciAlya1');
        $siswaB = $this->buatSiswa($kelasB, 'Bima Pratama', '0135482982', '2010-06-01', 'KunciBima2');
        $tanpaPassword = $this->buatSiswa($kelasA, 'Tanpa Password', '0135482983', '2011-08-15', 'BukanTanggalLahir', false);

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.cetak', ['kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertSee('Kartu Login Siswa')
            ->assertSee('Alya Putri')
            ->assertSee('0135482981')
            ->assertSee($siswaA->user->email)
            ->assertSee('KunciAlya1')
            ->assertSee('Tanpa Password')
            ->assertSee('Perlu diatur')
            ->assertSee('onclick="window.print()"', false)
            ->assertSee('Kembali ke Daftar Akun')
            ->assertSee('Unduh PDF')
            ->assertSee(route('admin.manajemen-password.index', ['kelas_id' => $kelasA->id]))
            ->assertDontSee('Bima Pratama')
            ->assertDontSee('KunciBima2');

        $this->actingAs($admin)
            ->get(route('admin.manajemen-password.cetak-siswa', [
                'student' => $siswaA->id,
                'kelas_id' => $kelasA->id,
            ]))
            ->assertOk()
            ->assertSee('Kartu Login Siswa')
            ->assertSee('Alya Putri')
            ->assertSee('0135482981')
            ->assertSee($siswaA->user->email)
            ->assertSee('KunciAlya1')
            ->assertSee('onclick="window.print()"', false)
            ->assertSee('Kembali ke Daftar Akun')
            ->assertSee(route('admin.manajemen-password.index', ['kelas_id' => $kelasA->id]))
            ->assertDontSee('Bima Pratama')
            ->assertDontSee('KunciBima2')
            ->assertDontSee('Tanpa Password')
            ->assertDontSee('Unduh PDF');

        $this->assertNotNull($siswaB);
        $this->assertNotNull($tanpaPassword);
    }
}
