<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GuardiaSaloneroSeeder extends Seeder
{
    /**
     * Crea un usuario de prueba con rol GUARDIA_SALONERO (08:30 - 17:30 toda la semana).
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'salonero@siscoe.bo'],
            [
                'name' => 'Guardia Salonero',
                'password' => Hash::make('Salonero2026*'),
                'rol' => 'GUARDIA_SALONERO',
                'email_verified_at' => now(),
            ]
        );
    }
}
