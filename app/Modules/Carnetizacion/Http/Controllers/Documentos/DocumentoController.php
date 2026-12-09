<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Documentos;

use App\Http\Controllers\Controller;
use App\Models\DocumentoRespaldo;
use App\Models\Persona;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Documentos\GuardarDocumento;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoController extends Controller
{
    public function store(Request $request, SocioTitular $socio, GuardarDocumento $guardar): RedirectResponse
    {
        $personas = $socio->beneficiarios()->pluck('persona_id')->push($socio->persona_id);

        $datos = $request->validate([
            'persona_id' => ['required', 'integer', Rule::in($personas->all())],
            'tipo_documento' => ['required', Rule::in(array_keys(CatalogosCarnetizacion::TIPOS_DOCUMENTO))],
            'archivo' => ['required', 'file', 'mimes:'.GuardarDocumento::MIMES, 'max:'.GuardarDocumento::MAX_KB],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ], [], [
            'persona_id' => 'persona',
            'tipo_documento' => 'tipo de documento',
            'archivo' => 'archivo',
            'descripcion' => 'descripción',
        ]);

        $guardar->handle(
            Persona::findOrFail($datos['persona_id']),
            $datos['tipo_documento'],
            $request->file('archivo'),
            $request->user(),
            $datos['descripcion'] ?? null
        );

        return redirect()->route('carnetizacion.socios.show', [$socio, 'seccion' => 'documentos'])
            ->with('exito', 'Documento subido correctamente.');
    }

    public function show(DocumentoRespaldo $documento): StreamedResponse
    {
        $ruta = ltrim(preg_replace('#^storage/#', '', (string) $documento->ruta_archivo), '/');
        $disco = collect(['local', 'public'])->first(fn ($d) => $ruta !== '' && Storage::disk($d)->exists($ruta));
        abort_if($disco === null, 404, 'El archivo no se encuentra en el servidor.');

        return Storage::disk($disco)->response($ruta, basename($ruta), [
            'Content-Type' => Storage::disk($disco)->mimeType($ruta) ?: 'application/octet-stream',
        ], 'inline');
    }

    public function foto(Persona $persona): StreamedResponse
    {
        $ruta = ltrim(preg_replace('#^storage/#', '', (string) $persona->foto), '/');
        abort_unless($ruta !== '' && Storage::disk('public')->exists($ruta), 404);

        return Storage::disk('public')->response($ruta);
    }
}
