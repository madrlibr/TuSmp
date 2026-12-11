<?php

namespace Database\Factories;

use App\Models\Kelas;
use App\Models\Tingkat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Kelas>
 */
class KelasFactory extends Factory
{
    protected $model = Kelas::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999);

        return [
            'tingkat_id' => Tingkat::factory(),
            'nama_kelas' => 'Kelas '.$number,
            'jumlah_siswa' => fake()->numberBetween(20, 36),
        ];
    }
}
