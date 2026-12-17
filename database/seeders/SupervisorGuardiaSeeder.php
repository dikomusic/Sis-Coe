<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SupervisorGuardiaSeeder extends Seeder
{
    /**
     * Crea un usuario de prueba con rol SUPERVISOR_GUARDIA.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'supervisor.guardia@siscoe.bo'],
            [
                'name' => 'Supervisor Guardia',
                'password' => Hash::make('Supervisor2026*'),
                'rol' => 'SUPERVISOR_GUARDIA',
                'email_verified_at' => now(),
            ]
        );
    }
}
