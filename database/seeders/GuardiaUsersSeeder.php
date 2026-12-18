<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GuardiaUsersSeeder extends Seeder
{
    /**
     * Crea usuarios iniciales de prueba con rol GUARDIA únicamente en entornos no productivos
     * y cuando la contraseña se define explícitamente en .env (SEED_GUARDIA_PASSWORD).
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $password = (string) env('SEED_GUARDIA_PASSWORD', '');
        if ($password === '') {
            $this->command?->warn('GuardiaUsersSeeder omitido: defina SEED_GUARDIA_PASSWORD en .env o use `php artisan siscoe:crear-admin`.');
            return;
        }

        $guardias = [
            ['name' => 'Guardia 1', 'email' => 'guardia1@siscoe.bo', 'rol' => 'GUARDIA'],
            ['name' => 'Guardia 2', 'email' => 'guardia2@siscoe.bo', 'rol' => 'GUARDIA'],
            ['name' => 'Guardia 3', 'email' => 'guardia3@siscoe.bo', 'rol' => 'GUARDIA'],
        ];

        foreach ($guardias as $guardia) {
            User::firstOrCreate(
                ['email' => $guardia['email']],
                [
                    'name'              => $guardia['name'],
                    'password'          => Hash::make($password),
                    'rol'               => $guardia['rol'],
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
