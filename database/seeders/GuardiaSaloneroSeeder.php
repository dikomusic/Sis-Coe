<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GuardiaSaloneroSeeder extends Seeder
{
    /**
     * Crea un usuario de prueba GUARDIA_SALONERO únicamente en entornos no productivos
     * cuando SEED_SALONERO_PASSWORD está definido en .env.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $password = (string) env('SEED_SALONERO_PASSWORD', '');
        if ($password === '') {
            $this->command?->warn('GuardiaSaloneroSeeder omitido: defina SEED_SALONERO_PASSWORD en .env o use `php artisan siscoe:crear-admin`.');
            return;
        }

        User::firstOrCreate(
            ['email' => 'salonero@siscoe.bo'],
            [
                'name'              => 'Guardia Salonero',
                'password'          => Hash::make($password),
                'rol'               => 'GUARDIA_SALONERO',
                'email_verified_at' => now(),
            ]
        );
    }
}
