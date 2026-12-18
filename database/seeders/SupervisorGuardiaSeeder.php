<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SupervisorGuardiaSeeder extends Seeder
{
    /**
     * Crea un usuario de prueba SUPERVISOR_GUARDIA únicamente en entornos no productivos
     * cuando SEED_SUPERVISOR_PASSWORD está definido en .env.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $password = (string) env('SEED_SUPERVISOR_PASSWORD', '');
        if ($password === '') {
            $this->command?->warn('SupervisorGuardiaSeeder omitido: defina SEED_SUPERVISOR_PASSWORD en .env o use `php artisan siscoe:crear-admin`.');
            return;
        }

        User::firstOrCreate(
            ['email' => 'supervisor.guardia@siscoe.bo'],
            [
                'name'              => 'Supervisor Guardia',
                'password'          => Hash::make($password),
                'rol'               => 'SUPERVISOR_GUARDIA',
                'email_verified_at' => now(),
            ]
        );
    }
}
