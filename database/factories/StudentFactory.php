<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\User;
use App\Services\StudentDataService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();
        $nisn = fake()->unique()->numerify('00########');
        $tanggalLahir = fake()->dateTimeBetween('-15 years', '-12 years')->format('Y-m-d');

        return [
            'user_id' => fn (array $attributes) => User::factory()->withRole(User::ROLE_SISWA)->create([
                'name' => $firstName.' '.$lastName,
                'email' => StudentDataService::buildLoginEmail((string) ($attributes['nisn'] ?? $nisn)),
                'password' => Hash::make(StudentDataService::resolvePasswordFromBirthDate($attributes['tanggal_lahir'] ?? $tanggalLahir)),
            ])->id,
            'nisn' => $nisn,
            'nik' => fake()->unique()->numerify('3217############'),
            'no_kk' => fake()->numerify('3217############'),
            'nipd' => null,
            'nama_panggilan' => $firstName,
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => $tanggalLahir,
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'anak_ke' => fake()->numberBetween(1, 3),
            'jumlah_saudara_kandung' => fake()->numberBetween(0, 3),
            'jumlah_saudara_tiri' => 0,
            'jumlah_saudara_angkat' => 0,
            'status_anak' => 'Anak Kandung',
            'bahasa_sehari_hari' => 'Indonesia / Sunda',
            'alamat' => fake()->address(),
            'no_telepon' => '08'.fake()->numerify('##########'),
            'tinggal_dengan' => 'Orang Tua',
            'jarak_ke_sekolah_km' => fake()->randomFloat(1, 0.5, 8.0),
            'golongan_darah' => fake()->randomElement(['A', 'B', 'AB', 'O']),
            'tinggi_badan_cm' => fake()->numberBetween(140, 170),
            'berat_badan_kg' => fake()->numberBetween(35, 65),
            'lingkar_kepala_cm' => fake()->numberBetween(50, 58),
        ];
    }

    /**
     * Set the linked user's full name for this student factory instance.
     */
    public function withNama(string $nama): static
    {
        return $this->state([
            'user_id' => fn (array $attributes) => User::factory()->withRole(User::ROLE_SISWA)->create([
                'name' => $nama,
                'email' => StudentDataService::buildLoginEmail((string) ($attributes['nisn'] ?? fake()->unique()->numerify('00########'))),
                'password' => Hash::make(StudentDataService::resolvePasswordFromBirthDate($attributes['tanggal_lahir'] ?? null)),
            ])->id,
        ]);
    }
}
