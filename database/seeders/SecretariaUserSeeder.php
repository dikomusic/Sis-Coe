<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SecretariaUserSeeder extends Seeder
{
    /**
     * Crea un usuario de Secretaría COE para gestionar el cronograma de eventos.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'secretaria@siscoe.bo'],
            [
                'name' => 'Secretaría COE',
                'password' => Hash::make('Secretaria2026*'),
                'rol' => 'SECRETARIA',
                'email_verified_at' => now(),
            ]
        );
    }
}
