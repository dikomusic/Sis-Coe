<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Documentos;

use App\Http\Controllers\Controller;
use App\Models\DocumentoRespaldo;
use App\Models\Persona;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Documentos\GuardarDocumento;
use App\Modules\Carnetizacion\Http\Requests\SubirDocumentoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoController extends Controller
{
    public function store(SubirDocumentoRequest $request, SocioTitular $socio, GuardarDocumento $guardar): RedirectResponse
    {
        $datos = $request->validated();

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
            'Cache-Control' => 'private, max-age=3600',
        ], 'inline');
    }

    public function destroy(DocumentoRespaldo $documento): RedirectResponse
    {
        $ruta = ltrim(preg_replace('#^storage/#', '', (string) $documento->ruta_archivo), '/');
        if ($ruta !== '') {
            foreach (['local', 'public'] as $disco) {
                if (Storage::disk($disco)->exists($ruta)) {
                    Storage::disk($disco)->delete($ruta);
                }
            }
        }

        $documento->delete();

        return back()->with('exito', 'Documento de respaldo eliminado.');
    }

    public function foto(Persona $persona): StreamedResponse
    {
        $ruta = ltrim(preg_replace('#^storage/#', '', (string) $persona->foto), '/');
        abort_unless($ruta !== '' && Storage::disk('public')->exists($ruta), 404);

        $etag = '"'.md5($ruta.'|'.Storage::disk('public')->lastModified($ruta)).'"';

        return Storage::disk('public')->response($ruta, null, [
            'Cache-Control' => 'private, max-age=86400',
            'ETag' => $etag,
        ]);
    }
}
