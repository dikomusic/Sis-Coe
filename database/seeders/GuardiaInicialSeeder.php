<?php

namespace Database\Seeders;

use App\Models\GuardiaTurno;
use App\Models\GuardiaVehiculo;
use App\Models\User;
use Illuminate\Database\Seeder;

class GuardiaInicialSeeder extends Seeder
{
    public function run(): void
    {
        $guardias = User::where('rol', 'GUARDIA')->orderBy('id')->get();

        $turnos = [
            [
                'codigo' => 'MANANA',
                'nombre' => 'Turno mañana',
                'horario' => '07:00 – 15:00',
                'orden' => 1,
                'user' => $guardias->get(0),
            ],
            [
                'codigo' => 'TARDE',
                'nombre' => 'Turno tarde',
                'horario' => '15:00 – 23:00',
                'orden' => 2,
                'user' => $guardias->get(1),
            ],
            [
                'codigo' => 'NOCHE',
                'nombre' => 'Turno noche',
                'horario' => '23:00 – 07:00',
                'orden' => 3,
                'user' => $guardias->get(2),
            ],
        ];

        foreach ($turnos as $turno) {
            GuardiaTurno::updateOrCreate(
                ['codigo' => $turno['codigo']],
                [
                    'nombre' => $turno['nombre'],
                    'horario' => $turno['horario'],
                    'orden' => $turno['orden'],
                    'guardia_asignado' => $turno['user']?->name ?? 'Por asignar',
                    'user_id' => $turno['user']?->id,
                ]
            );
        }

        $vehiculosBase = [
            [
                'placa' => '5842-KYX',
                'tipo' => 'Automóvil',
                'marca' => 'Toyota',
                'modelo' => 'Corolla 2022',
                'color' => 'Plata',
                'propietario_vigente' => 'Carlos Mendoza R.',
                'conductores_autorizados' => ['Carlos Mendoza R.', 'Elena Mendoza'],
                'historial_propietarios' => ['Carlos Mendoza R. · propietario vigente'],
                'historial_conductores' => ['Elena Mendoza · autorizado', 'Carlos Mendoza R. · propietario'],
            ],
            [
                'placa' => '3127-UGP',
                'tipo' => 'Vagoneta',
                'marca' => 'Nissan',
                'modelo' => 'X-Trail 2021',
                'color' => 'Negro',
                'propietario_vigente' => 'María Fernanda López',
                'conductores_autorizados' => ['María Fernanda López'],
                'historial_propietarios' => ['María Fernanda López · propietario vigente'],
                'historial_conductores' => ['María Fernanda López · autorizado'],
            ],
            [
                'placa' => 'COE-014',
                'tipo' => 'Institucional',
                'marca' => 'Toyota',
                'modelo' => 'Hilux 2023',
                'color' => 'Verde olivo',
                'propietario_vigente' => 'Círculo de Oficiales del Ejército',
                'conductores_autorizados' => ['Sgto. Luis Vargas', 'Cbo. David Flores', 'Tte. Marco Lima'],
                'historial_propietarios' => ['Círculo de Oficiales del Ejército · propietario vigente'],
                'historial_conductores' => ['Sgto. Luis Vargas · autorizado', 'Cbo. David Flores · autorizado'],
            ],
            [
                'placa' => '7250-ARB',
                'tipo' => 'Automóvil',
                'marca' => 'Suzuki',
                'modelo' => 'Ciaz 2020',
                'color' => 'Blanco',
                'propietario_vigente' => 'Ana Belén Rojas',
                'conductores_autorizados' => ['Ana Belén Rojas', 'Roberto Rojas'],
                'historial_propietarios' => ['Ana Belén Rojas · propietario vigente'],
                'historial_conductores' => ['Roberto Rojas · autorizado'],
            ],
            [
                'placa' => '2387-ZAM',
                'tipo' => 'Automóvil',
                'marca' => 'Suzuki',
                'modelo' => 'Swift',
                'color' => 'Blanco',
                'propietario_vigente' => 'Marta Arias',
                'conductores_autorizados' => ['Marta Arias'],
                'historial_propietarios' => ['Marta Arias · propietario vigente'],
                'historial_conductores' => ['Marta Arias · autorizado'],
            ],
        ];

        foreach ($vehiculosBase as $vehiculo) {
            GuardiaVehiculo::firstOrCreate(
                ['placa' => $vehiculo['placa']],
                $vehiculo
            );
        }
    }
}
