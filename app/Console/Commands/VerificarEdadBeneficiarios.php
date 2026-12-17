<?php

namespace App\Console\Commands;

use App\Models\BeneficiarioTitular;
use Carbon\Carbon;
use Illuminate\Console\Command;

class VerificarEdadBeneficiarios extends Command
{
    protected $signature = 'beneficiarios:verificar-edad';

    protected $description = 'Actualiza automáticamente a BAJA los beneficiarios hijos que cumplieron 25 años (normativa COE)';

    public function handle(): int
    {
        $beneficiarios = BeneficiarioTitular::with(['persona', 'parentescoRel'])
            ->where('estado_beneficiario', '!=', 'BAJA')
            ->whereHas('parentescoRel', fn($q) => $q->where('aplica_limite_edad', true))
            ->get();

        $contador = 0;

        foreach ($beneficiarios as $b) {
            $fechaNac = $b->persona?->fecha_nacimiento;
            if (!$fechaNac) {
                continue;
            }

            if (Carbon::parse($fechaNac)->age >= 25) {
                $b->verificarBajaPorEdad();
                $contador++;
            }
        }

        $this->info("Verificación completada (límite 25 años). Beneficiarios dados de baja: {$contador}");

        return Command::SUCCESS;
    }
}
