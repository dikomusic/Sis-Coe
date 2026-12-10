<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GuardiaUsersSeeder extends Seeder
{
    /**
     * Crea los 3 usuarios iniciales con rol GUARDIA.
     */
    public function run(): void
    {
        $guardias = [
            [
                'name' => 'Guardia 1',
                'email' => 'guardia1@siscoe.bo',
                'password' => 'Guardia2026*',
                'rol' => 'GUARDIA',
            ],
            [
                'name' => 'Guardia 2',
                'email' => 'guardia2@siscoe.bo',
                'password' => 'Guardia2026*',
                'rol' => 'GUARDIA',
            ],
            [
                'name' => 'Guardia 3',
                'email' => 'guardia3@siscoe.bo',
                'password' => 'Guardia2026*',
                'rol' => 'GUARDIA',
            ],
        ];

        foreach ($guardias as $guardia) {
            User::updateOrCreate(
                ['email' => $guardia['email']],
                [
                    'name' => $guardia['name'],
                    'password' => Hash::make($guardia['password']),
                    'rol' => $guardia['rol'],
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
