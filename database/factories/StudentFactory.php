<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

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

        return [
            'nisn' => fake()->unique()->numerify('00########'),
            'nik' => fake()->unique()->numerify('3217############'),
            'no_kk' => fake()->numerify('3217############'),
            'nipd' => null,
            'nama' => $firstName.' '.fake()->lastName(),
            'nama_panggilan' => $firstName,
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->dateTimeBetween('-15 years', '-12 years')->format('Y-m-d'),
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
}
