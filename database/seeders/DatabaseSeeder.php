<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Carga siempre los catálogos oficiales de negocio (sin contraseñas en código).
     * Los usuarios reales se crean con `php artisan siscoe:crear-admin` y el módulo `/usuarios`.
     */
    public function run(): void
    {
        $this->call([
            CajasCatalogoOficialSeeder::class,
            GuardiaInicialSeeder::class,
        ]);

        // Seeders opcionales de usuarios de desarrollo: solo fuera de producción y si .env define las claves
        if (!app()->isProduction()) {
            $this->call([
                GuardiaUsersSeeder::class,
                SupervisorGuardiaSeeder::class,
                GuardiaSaloneroSeeder::class,
            ]);
        }
    }
}
