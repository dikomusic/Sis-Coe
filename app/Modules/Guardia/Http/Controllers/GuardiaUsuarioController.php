<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\GuardiaContratoFinalizadoMail;
use App\Models\GuardiaTurno;
use App\Models\User;
use App\Modules\Seguridad\Services\UsuarioService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuardiaUsuarioController extends Controller
{
    public function __construct(
        protected UsuarioService $usuarioService
    ) {}

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->get('q', ''));

        $query = User::with('guardiaTurno')
            ->whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO']);

        if ($busqueda !== '') {
            $query->where(function ($sub) use ($busqueda) {
                $sub->where('name', 'ilike', "%{$busqueda}%")
                    ->orWhere('email', 'ilike', "%{$busqueda}%");
            });
        }

        UsuarioService::asegurarTurnosBase();

        $guardias = $query->orderBy('name')->get();
        $turnos = GuardiaTurno::orderBy('orden')->get();

        return view('pages.guardia.usuarios', compact('guardias', 'turnos', 'busqueda'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
            'rol' => 'nullable|in:GUARDIA,GUARDIA_SALONERO',
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
            'lapso_tipo' => 'nullable|in:sin_limite,7_dias,15_dias,1_mes,3_meses,6_meses,1_anio,fecha_personalizada',
            'acceso_hasta' => 'nullable|date',
        ]);

        $rol = $request->input('rol', 'GUARDIA');
        $turnoCodigo = $rol === 'GUARDIA' ? ($request->input('turno_codigo') ?: '') : '';
        $accesoHasta = $this->resolverAccesoHasta($request->input('lapso_tipo'), $request->input('acceso_hasta'));

        $user = $this->usuarioService->registrarUsuario([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'rol' => $rol,
            'acceso_hasta' => $accesoHasta,
        ], $turnoCodigo);

        return redirect()
            ->route('guardia.usuarios.index')
            ->with('guardia_toast', "Guardia {$user->name} creado correctamente");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $guardia = User::whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO'])->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($guardia->id)],
            'rol' => 'nullable|in:GUARDIA,GUARDIA_SALONERO',
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
            'lapso_tipo' => 'nullable|in:sin_limite,7_dias,15_dias,1_mes,3_meses,6_meses,1_anio,fecha_personalizada',
            'acceso_hasta' => 'nullable|date',
        ]);

        $rol = $request->input('rol', $guardia->rol);
        $turnoCodigo = $rol === 'GUARDIA' ? ($request->input('turno_codigo') ?? '') : '';
        $accesoHasta = $this->resolverAccesoHasta($request->input('lapso_tipo'), $request->input('acceso_hasta'));

        $this->usuarioService->actualizarUsuario(
            $guardia->id,
            [
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'rol' => $rol,
                'acceso_hasta' => $accesoHasta,
            ],
            $turnoCodigo
        );

        return redirect()
            ->route('guardia.usuarios.index')
            ->with('guardia_toast', "Guardia {$request->input('name')} actualizado correctamente (su contraseña solo puede cambiarla el propio guardia)");
    }

    public function asignarTurno(Request $request, int $id): RedirectResponse
    {
        $guardia = User::where('rol', 'GUARDIA')->findOrFail($id);

        $request->validate([
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
        ]);

        $this->usuarioService->asignarTurnoGuardia($guardia->id, $request->input('turno_codigo') ?? '');

        return redirect()
            ->route('guardia.usuarios.index')
            ->with('guardia_toast', "Turno de {$guardia->name} actualizado");
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $guardia = User::whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO'])->findOrFail($id);

        $validated = $request->validate([
            'motivo' => 'required|string|max:1000',
            'documento_contrato' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
        ], [
            'motivo.required' => 'Debes indicar el motivo de eliminación / finalización de contrato.',
            'documento_contrato.required' => 'Debes adjuntar el documento de contrato finalizado.',
        ]);

        $archivo = $request->file('documento_contrato');
        $nombreOriginal = $archivo->getClientOriginalName();
        $mime = $archivo->getMimeType();
        $rutaRelativa = $archivo->store('contratos_finalizados', 'local');
        $rutaAbsoluta = Storage::disk('local')->path($rutaRelativa);

        $nombre = $guardia->name;
        $correo = $guardia->email;
        $mailerActual = (string) config('mail.default', 'log');

        try {
            Mail::to($correo)->send(new GuardiaContratoFinalizadoMail(
                nombreGuardia: $nombre,
                correoGuardia: $correo,
                motivo: trim($validated['motivo']),
                rutaArchivo: $rutaAbsoluta,
                nombreOriginal: $nombreOriginal,
                mimeArchivo: $mime,
            ));
        } catch (\Throwable $e) {
            Log::error("Error SMTP al enviar contrato finalizado a {$correo}: " . $e->getMessage());

            return back()->with('guardia_error', "No se pudo enviar el correo real a {$correo}: {$e->getMessage()}. Revisa la configuración MAIL_MAILER/SMTP en .env; el usuario no fue eliminado.");
        }

        $this->usuarioService->eliminarUsuario($guardia->id);

        $msg = in_array($mailerActual, ['log', 'array'], true)
            ? "Guardia {$nombre} eliminado. Correo generado en log local (MAIL_MAILER={$mailerActual}); configura SMTP en .env para entrega al buzón real."
            : "Guardia {$nombre} eliminado y contrato enviado por correo real a {$correo}";

        return redirect()
            ->route('guardia.usuarios.index')
            ->with('guardia_toast', $msg);
    }

    protected function resolverAccesoHasta(?string $lapsoTipo, ?string $fechaPersonalizada): ?Carbon
    {
        return match ($lapsoTipo) {
            '7_dias' => now()->addDays(7)->endOfDay(),
            '15_dias' => now()->addDays(15)->endOfDay(),
            '1_mes' => now()->addMonth()->endOfDay(),
            '3_meses' => now()->addMonths(3)->endOfDay(),
            '6_meses' => now()->addMonths(6)->endOfDay(),
            '1_anio' => now()->addYear()->endOfDay(),
            'fecha_personalizada' => $fechaPersonalizada ? Carbon::parse($fechaPersonalizada)->endOfDay() : null,
            default => null,
        };
    }
}
