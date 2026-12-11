<?php

namespace Database\Factories;

use App\Models\Tingkat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tingkat>
 */
class TingkatFactory extends Factory
{
    protected $model = Tingkat::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999);

        return [
            'nama_tingkat' => 'Tingkat '.$number,
            'kode_tingkat' => 'T'.$number,
        ];
    }
}
