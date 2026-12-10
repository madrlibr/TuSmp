<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Administrator',
                'email' => 'admin@tusmp.sch.id',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Budi Santoso, S.Pd.',
                'email' => 'guru@tusmp.sch.id',
                'password' => 'password',
                'role' => User::ROLE_GURU,
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'tendik@tusmp.sch.id',
                'password' => 'password',
                'role' => User::ROLE_TENDIK,
            ],
            [
                'name' => 'Ahmad Fauzi',
                'email' => 'siswa@tusmp.sch.id',
                'password' => 'password',
                'role' => User::ROLE_SISWA,
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => $data['password'],
                    'role' => $data['role'],
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
