<?php

namespace App\Modules\Guardia\Support;

class GuardiaCatalogos
{
    public const GRADOS_AGRUPADOS = [
        'Oficiales' => [
            'Subteniente',
            'Teniente',
            'Capitán',
            'Mayor',
            'Teniente Coronel',
            'Coronel',
            'General de Brigada',
            'General de División',
            'General de Ejército',
        ],
        'Suboficiales y Sargentos' => [
            'Sargento Inicial',
            'Sargento Segundo',
            'Sargento Primero',
            'Suboficial Inicial',
            'Suboficial Segundo',
            'Suboficial Primero',
            'Suboficial Mayor',
            'Suboficial Maestre',
        ],
    ];

    public const TIPOS_VEHICULO = [
        'Automóvil',
        'Vagoneta',
        'Camioneta',
        'Minibus',
        'Compacto',
        'Microbus',
        'Bus',
        'Camión',
        'Motocicleta',
        'Cuadratrack',
        'Bicicleta/Monopatín',
        'Institucional',
    ];

    public const CATEGORIAS = [
        'Socio',
        'Beneficiario',
        'Particular',
        'Invitado',
        'Visitante',
        'Profesor/Instructor',
        'Administrativo',
        'Empleado',
        'Oficial',
        'Diplomático',
        'COE',
        'Servicio',
    ];

    public const CATEGORIAS_VALIDAS = [
        'Socio',
        'Socio activo',
        'Beneficiario',
        'Particular',
        'Invitado',
        'Visitante',
        'Profesor/Instructor',
        'Administrativo',
        'Empleado',
        'Oficial',
        'Diplomático',
        'COE',
        'Servicio',
        'Institucional',
    ];

    public const TIPOS_NOVEDAD = [
        'Observación',
        'Incidente',
        'Fiscal de eventos',
        'Seguridad',
        'Mantenimiento',
        'Entrega Material',
        'Otros',
    ];

    public const DESTINOS_AGRUPADOS = [
        'Salones' => [
            'Salón Estrella Dorada',
            'Salón Estrella Plateada',
            'Salón Jardín Parrillero',
            'Salón Infantil',
            'Salón Reposo del Guerrero',
            'Salón Alto de la Alianza',
            'Salón Ingavi',
            'Piano Bar',
            'Karaoke',
        ],
        'Canchas' => [
            'Cancha Polifuncional',
            'Cancha de Tenis',
            'Cancha de Frontón',
            'Wally',
        ],
        'Otros' => [
            'Piscina',
            'Sauna',
            'Hotel',
            'Gimnasio',
            'Gerencia',
            'Parqueo',
            'Snack',
            'Viviendas',
            'Caja e Informaciones',
            'Secretaría',
            'Barbería',
            'Fisioterapia',
            'Sanidad',
        ],
        'Salón Múltiple' => [
            'Taekwondo',
            'Zumba',
            'Yoga',
            'Fitness',
            'Ballet',
        ],
    ];

    public static function todosLosDestinos(): array
    {
        return array_merge(...array_values(self::DESTINOS_AGRUPADOS));
    }

    public static function normalizarGrado(?string $grado): string
    {
        $valor = trim((string) $grado);
        if ($valor === '' || strcasecmp($valor, 'Civil') === 0) {
            return 'Civil';
        }

        $mapa = [
            'SUBTENIENTE' => 'Subteniente',
            'TENIENTE' => 'Teniente',
            'CAPITAN' => 'Capitán',
            'MAYOR' => 'Mayor',
            'TENIENTE CORONEL' => 'Teniente Coronel',
            'CORONEL' => 'Coronel',
            'GENERAL DE BRIGADA' => 'General de Brigada',
            'GENERAL DE DIVISION' => 'General de División',
            'GENERAL DE EJERCITO' => 'General de Ejército',
            'SARGENTO INICIAL' => 'Sargento Inicial',
            'SARGENTO SEGUNDO' => 'Sargento Segundo',
            'SARGENTO PRIMERO' => 'Sargento Primero',
            'SUBOFICIAL INICIAL' => 'Suboficial Inicial',
            'SUBOFICIAL SEGUNDO' => 'Suboficial Segundo',
            'SUBOFICIAL PRIMERO' => 'Suboficial Primero',
            'SUBOFICIAL MAYOR' => 'Suboficial Mayor',
            'SUBOFICIAL MAESTRE' => 'Suboficial Maestre',
        ];

        $clave = mb_strtoupper(strtr($valor, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
        ]), 'UTF-8');

        return $mapa[$clave] ?? $valor;
    }
}
