<?php

namespace App\Modules\Carnetizacion\Actions\Credenciales;

use App\Models\Credencial;
use App\Models\Persona;
use App\Modules\Carnetizacion\Exceptions\ReglaDeNegocioException;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use App\Modules\Carnetizacion\Support\TokenVerificacion;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Genera el PDF CR80 (85.6 × 54 mm) listo para impresora de tarjetas (Zebra),
 * leyendo únicamente de `credenciales`, `personas`, `socios_titulares`,
 * `beneficiarios_titulares`, `grados` y `parentescos`.
 */
final class GenerarPdfCredenciales
{
    public const ANCHO_PT = 242.65;

    public const ALTO_PT = 153.07;

    public const LADOS = ['ambos', 'anverso'];

    /**
     * @param  Collection<int, Credencial>|Credencial  $credenciales
     */
    public function handle(Collection|Credencial $credenciales, string $lados = 'ambos'): DomPdf
    {
        $credenciales = new EloquentCollection($credenciales instanceof Credencial ? [$credenciales] : $credenciales->all());
        $credenciales->loadMissing([
            'persona.socio.gradoRel',
            'persona.beneficiario.parentescoRel',
            'persona.beneficiario.socioTitular.persona',
            'persona.beneficiario.socioTitular.gradoRel',
        ]);

        $noImprimibles = $credenciales->reject(fn (Credencial $c) => $c->estado === 'ACTIVO' && ! ($c->fecha_vencimiento?->isPast() ?? false));
        if ($noImprimibles->isNotEmpty()) {
            $numeros = $noImprimibles->map(fn (Credencial $c) => CatalogosCarnetizacion::numeroCredencial($c->id))->join(', ');
            throw new ReglaDeNegocioException('Solo se imprimen credenciales activas y vigentes (no vencidas). Revise: '.$numeros.'.');
        }

        File::ensureDirectoryExists(storage_path('fonts'));

        $tarjetas = $credenciales->map(fn (Credencial $c) => $this->datos($c))->all();

        $rutaEscudo = file_exists(resource_path('images/coe-escudo.jpg'))
            ? resource_path('images/coe-escudo.jpg')
            : public_path('images/logo-coe.jpg');

        return Pdf::setOptions([
            'chroot' => resource_path(),
            'fontDir' => storage_path('fonts'),
            'fontCache' => storage_path('fonts'),
            'isRemoteEnabled' => false,
            'dpi' => 300,
            'defaultMediaType' => 'print',
        ])
            ->setPaper([0, 0, self::ANCHO_PT, self::ALTO_PT])
            ->loadView('carnetizacion.credenciales.pdf', [
                'tarjetas' => $tarjetas,
                'reverso' => $lados === 'ambos',
                'estrella' => $this->svg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 2l2.6 6.6L21 9.3l-5 4.4 1.6 6.8L12 17l-5.6 3.5L8 13.7 3 9.3l6.4-.7z" fill="#D7AE36"/></svg>'),
                'escudo' => 'data:image/jpeg;base64,'.base64_encode(file_get_contents($rutaEscudo)),
            ]);
    }

    /** @return array<string, mixed> */
    private function datos(Credencial $c): array
    {
        $persona = $c->persona;
        $beneficiario = $persona?->beneficiario;
        $socio = $beneficiario?->socioTitular ?? $persona?->socio;
        $grado = $socio?->gradoRel?->abreviatura ?: $socio?->gradoRel?->nombre;

        if ($beneficiario) {
            $parentesco = $beneficiario->parentescoRel?->nombre ?? 'Beneficiario';
            $tipo = 'BENEFICIARIO';
            $rol = Str::upper($parentesco).' DE '.trim(($grado ? $grado.' ' : '').($socio?->persona?->paterno ?? ''));
            $cossmil = $beneficiario->codigo_cossmil ?: ($socio?->codigo_cossmil ?? '—');
        } else {
            $tipo = 'SOCIO';
            $rol = trim(($grado ? $grado.' · ' : '').'SOCIO TITULAR');
            $cossmil = $socio?->codigo_cossmil ?? '—';
        }

        $apellidos = Str::upper(trim(($persona?->paterno ?? '').' '.($persona?->materno ?? '')));
        $nombres = Str::upper((string) ($persona?->nombres ?? ''));
        $largo = max(mb_strlen($apellidos), mb_strlen($nombres));

        $token = TokenVerificacion::generar($c->id);

        return [
            'numero' => CatalogosCarnetizacion::numeroCredencial($c->id),
            'tipo' => $tipo,
            'apellidos' => $apellidos,
            'nombres' => $nombres,
            'tamano_nombre' => match (true) {
                $largo > 32 => 7,
                $largo > 26 => 8.5,
                $largo > 20 => 10,
                default => 12,
            },
            'rol' => $rol,
            'ci' => $persona?->ci ? $persona->ci_completo : '—',
            'sangre' => $persona?->tipo_sangre ?: '—',
            'cossmil' => $cossmil,
            'emitida' => $c->fecha_emision->format('d/m/Y'),
            'vence' => $c->fecha_vencimiento->format('d/m/Y'),
            'foto' => $persona ? $this->foto($persona) : null,
            'qr' => $this->svg(QrCode::format('svg')->size(300)->margin(0)->errorCorrection('M')
                ->generate(route('carnetizacion.credenciales.verificar', $token))),
            'codigo_corto' => TokenVerificacion::codigoCorto($c->id),
        ];
    }

    private function foto(Persona $persona): ?string
    {
        if (! $persona->foto) {
            return null;
        }

        $ruta = ltrim(preg_replace('#^storage/#', '', $persona->foto), '/');
        $disco = Storage::disk('public');
        if (! $disco->exists($ruta)) {
            return null;
        }

        $mime = $disco->mimeType($ruta);

        return in_array($mime, ['image/jpeg', 'image/png'], true)
            ? 'data:'.$mime.';base64,'.base64_encode($disco->get($ruta))
            : null;
    }

    private function svg(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
