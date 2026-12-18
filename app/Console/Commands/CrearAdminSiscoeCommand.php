<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CrearAdminSiscoeCommand extends Command
{
    protected $signature = 'siscoe:crear-admin
                            {--name= : Nombre completo del usuario}
                            {--email= : Correo electrónico institucional}
                            {--rol=ADMIN : Rol (ADMIN, CAJERO, USUARIO, GUARDIA, SUPERVISOR_GUARDIA, GUARDIA_SALONERO)}';

    protected $description = 'Crea de forma segura un usuario inicial (por defecto ADMIN) sin almacenar contraseñas en el código fuente.';

    private const ROLES_PERMITIDOS = [
        'ADMIN',
        'CAJERO',
        'CAJAS',
        'USUARIO',
        'GUARDIA',
        'SUPERVISOR_GUARDIA',
        'GUARDIA_SALONERO',
    ];

    public function handle(): int
    {
        $rol = strtoupper(trim((string) $this->option('rol')));
        if (!in_array($rol, self::ROLES_PERMITIDOS, true)) {
            $this->error('Rol inválido. Permitidos: ' . implode(', ', self::ROLES_PERMITIDOS));
            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Nombre completo', 'Administrador COE')));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Correo electrónico institucional'))));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Debe ingresar un correo electrónico válido.');
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error("Ya existe un usuario registrado con el correo {$email}.");
            return self::FAILURE;
        }

        $password = (string) $this->secret('Contraseña (mínimo 8 caracteres)');
        if (mb_strlen($password) < 8) {
            $this->error('La contraseña debe tener al menos 8 caracteres.');
            return self::FAILURE;
        }

        $confirmacion = (string) $this->secret('Confirmar contraseña');
        if ($password !== $confirmacion) {
            $this->error('Las contraseñas no coinciden.');
            return self::FAILURE;
        }

        User::create([
            'name'              => $name,
            'email'             => $email,
            'password'          => Hash::make($password),
            'rol'               => $rol,
            'email_verified_at' => now(),
        ]);

        $this->info("Usuario {$name} ({$email}) creado correctamente con rol {$rol}.");
        return self::SUCCESS;
    }
}
