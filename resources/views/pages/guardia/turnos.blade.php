@php
    $usuarioActualNombre = auth()->user()?->fresh()?->name ?? auth()->user()?->name;
    $guardiaEnCursoNombre = $turnoEnCurso?->guardia_asignado && $turnoEnCurso->guardia_asignado !== 'Por asignar'
        ? $turnoEnCurso->guardia_asignado
        : null;
    $guardiaDefaultSaliente = ($usuarioActualNombre && $guardias->contains($usuarioActualNombre))
        ? $usuarioActualNombre
        : ($guardiaEnCursoNombre ?? ($guardias->first() ?? ($usuarioActualNombre ?? 'Guardia de turno')));
    $guardiaDefaultEntrante = $esSalonero
        ? 'Por definir'
        : ($guardias->first(fn ($g) => $g !== $guardiaDefaultSaliente) ?? 'Por definir');
    $puedeAsignarTurnos = auth()->user()?->puedeGestionarGuardia() ?? false;
    $enHorario = auth()->user()?->enHorarioGuardia() ?? true;

    $informesJson = $informes->map(function ($inf) {
        $novedadesSnapshot = collect($inf->novedades_snapshot ?? [])->map(function ($n) {
            return [
                'tipo' => $n['tipo'] ?? 'Observación',
                'hora' => $n['hora'] ?? '',
                'responsable' => $n['responsable'] ?? $n['usuario'] ?? '',
                'vehiculo' => $n['vehiculo'] ?? null,
                'descripcion' => $n['descripcion'] ?? $n['detalle'] ?? '',
                'foto' => $n['foto'] ?? null,
            ];
        })->values()->all();

        return [
            'id' => $inf->id,
            'numero' => $inf->numero,
            'fecha' => $inf->fecha_cierre?->locale('es')->isoFormat('DD MMM YYYY'),
            'turno' => $inf->turno,
            'es_salonero' => $inf->turno === 'Turno Salonero',
            'horario_texto' => $inf->horario_texto,
            'guardia_saliente' => $inf->guardia_saliente,
            'guardia_entrante' => $inf->guardia_entrante,
            'hora_cierre' => $inf->hora_cierre,
            'generado_en' => $inf->generado_en,
            'estado_documento' => $inf->estado_documento,
            'estado_notificacion' => $inf->estado_notificacion,
            'destinatario' => $inf->destinatario,
            'whatsapp_enviado' => (bool) $inf->whatsapp_enviado,
            'huella_digital' => $inf->huella_digital,
            'observaciones' => $inf->observaciones,
            'novedades_importantes' => $inf->novedades_importantes,
            'ingresos_count' => count($inf->ingresos_snapshot ?? []),
            'salidas_count' => count($inf->salidas_snapshot ?? []),
            'dentro_count' => count($inf->vehiculos_dentro_snapshot ?? []),
            'novedades_count' => count($novedadesSnapshot),
            'novedades' => $novedadesSnapshot,
            'rectifica_numero' => $inf->rectifica_numero,
            'pdf_url' => route('guardia.informes.pdf', $inf->id),
            'retry_url' => route('guardia.informes.reintentar', $inf->id),
            'whatsapp_url' => route('guardia.informes.whatsapp', $inf->id),
            'rectify_url' => route('guardia.informes.rectificar', $inf->id),
        ];
    })->keyBy('id');

    $selectedReportInit = $informeSeleccionado ? ($informesJson[$informeSeleccionado->id] ?? null) : null;
@endphp

<x-guardia::layout title="Turnos e informes">
    <div x-data="{
        view: @js($view),
        closing: false,
        relevoModal: false,
        showLimpieza: false,
        outgoing: @js($guardiaDefaultSaliente),
        incoming: @js($guardiaDefaultEntrante),
        notes: '',
        important: '',
        selectedReport: @js($selectedReportInit),
        relevo: @js($relevoInicial),
        camarasFalla: [],
        initRelevoHora() {
            const d = new Date();
            this.relevo.hora_relevo = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        },
        toggleCamara(num) {
            const idx = this.camarasFalla.indexOf(num);
            if (idx >= 0) {
                this.camarasFalla.splice(idx, 1);
            } else {
                this.camarasFalla.push(num);
            }
            this.camarasFalla.sort((a, b) => a - b);
            this.actualizarTextoCamaras();
        },
        limpiarCamaras() {
            this.camarasFalla = [];
            this.actualizarTextoCamaras();
        },
        actualizarTextoCamaras() {
            if (this.camarasFalla.length === 0) {
                this.relevo.camaras_texto = 'Todas las 42 cámaras se encuentran funcionando correctamente';
                return;
            }
            if (this.camarasFalla.length === 1) {
                this.relevo.camaras_texto = `camaras en falla ${this.camarasFalla[0]}.`;
                return;
            }
            const todasMenosUltima = this.camarasFalla.slice(0, -1).join(', ');
            const ultima = this.camarasFalla[this.camarasFalla.length - 1];
            this.relevo.camaras_texto = `camaras en falla ${todasMenosUltima} y ${ultima}.`;
        },
        marcarInstalacionesSinNovedad() {
            this.relevo.instalaciones_encabezado = 'Todas las instalaciones se encuentran sin novedad';
            this.relevo.instalaciones_detalles_texto = '';
        },
        marcarInstalacionesConNovedad() {
            this.relevo.instalaciones_encabezado = 'Parte de las instalaciones se encuentran con las siguientes novedades';
            if (!this.relevo.instalaciones_detalles_texto.trim()) {
                this.relevo.instalaciones_detalles_texto = [
                    'salón estrella dorada sin novedad',
                    'salón estrella plateada sin novedad',
                    'jardín parrillero sin novedad',
                    'salón infantil sin novedad',
                    'salón alto de la alianza sin novedad',
                    'salón reposo del guerrero sin novedad',
                    'snack cerrado',
                    'karaoke cerrado',
                ].join('\n');
            }
        }
    }">
        <!-- Vista: Generar informe de cierre de turno -->
        <div x-show="closing" x-cloak>
            <x-guardia::page-title
                eyebrow="Cierre de turno"
                :title="$esSalonero ? 'Generar informe · Salonero' : 'Generar informe de turno'"
                :description="$esSalonero ? 'Verifique las novedades registradas en su jornada y añada observaciones antes de emitir el PDF.' : 'Verifique los registros del turno y añada observaciones antes de emitir el PDF definitivo.'"
            >
                <x-slot:action>
                    <button type="button" @click="closing = false" class="btn-secondary w-full justify-center sm:w-auto">
                        <svg class="h-4 w-4 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7l7 7-7 7" />
                        </svg>
                        Volver a turnos
                    </button>
                </x-slot:action>
            </x-guardia::page-title>

            <div class="grid gap-4 sm:gap-5 xl:grid-cols-[1fr_360px]">
                <div class="space-y-4 sm:space-y-5">
                    <x-guardia::card class="p-4 sm:p-6">
                        <x-guardia::step-title
                            number="1"
                            title="Responsables y observaciones del cierre"
                            subtitle="Información del turno que finaliza"
                        />
                        <div class="mt-4 grid gap-4 sm:mt-5 sm:grid-cols-2">
                            <div>
                                <label>Guardia que finaliza el turno *</label>
                                <div class="mt-1.5">
                                    <select x-model="outgoing">
                                        @if(!$guardias->contains($guardiaDefaultSaliente))
                                            <option value="{{ $guardiaDefaultSaliente }}">{{ $guardiaDefaultSaliente }}</option>
                                        @endif
                                        @foreach($guardias as $g)
                                            <option value="{{ $g }}">{{ $g }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            @if(!$esSalonero)
                                <div>
                                    <label>Guardia entrante (opcional)</label>
                                    <div class="mt-1.5">
                                        <select x-model="incoming">
                                            <option value="Por definir">Por definir</option>
                                            @foreach($guardias as $g)
                                                <option value="{{ $g }}">{{ $g }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endif
                            <x-guardia::summary-line label="Fecha y horario" :value="$horarioTextoActual" />
                            <x-guardia::summary-line label="Turno" :value="$turnoActual['label']" />
                            <div class="sm:col-span-2">
                                <label>Observaciones del turno (opcional)</label>
                                <div class="mt-1.5">
                                    <textarea rows="3" x-model="notes" placeholder="Pendientes, novedades administrativas o llaves entregadas…"></textarea>
                                </div>
                            </div>
                            <div class="sm:col-span-2">
                                <label>Novedades importantes (opcional)</label>
                                <div class="mt-1.5">
                                    <textarea rows="2" x-model="important" placeholder="Situaciones relevantes a destacar en el informe…"></textarea>
                                </div>
                            </div>
                        </div>
                    </x-guardia::card>

                    @if(!$esSalonero)
                        <x-guardia::card class="overflow-hidden">
                            <x-guardia::section-header title="Registros incluidos" subtitle="Datos compartidos con la operación del día" />
                            <div class="grid grid-cols-2 gap-px bg-[#ece9ea] sm:grid-cols-4">
                                <div class="bg-white p-4 text-center sm:p-5">
                                    <p class="text-xl font-bold sm:text-2xl">{{ $movimientosDia['ingresos']->count() }}</p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ingresos</p>
                                </div>
                                <div class="bg-white p-4 text-center sm:p-5">
                                    <p class="text-xl font-bold sm:text-2xl">{{ $movimientosDia['salidas']->count() }}</p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Salidas</p>
                                </div>
                                <div class="bg-white p-4 text-center sm:p-5">
                                    <p class="text-xl font-bold sm:text-2xl">{{ $movimientosDia['dentro']->count() }}</p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">En sitio</p>
                                </div>
                                <div class="bg-white p-4 text-center sm:p-5">
                                    <p class="text-xl font-bold sm:text-2xl">{{ $novedadesDia->count() }}</p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Novedades</p>
                                </div>
                            </div>
                        </x-guardia::card>

                        <x-guardia::card class="overflow-hidden">
                            <x-guardia::section-header
                                title="Vehículos / personas que permanecen en sitio"
                                :subtitle="$movimientosDia['dentro']->count() . ' registros permanecerán abiertos tras emitir el informe'"
                            />
                            <div class="divide-y divide-[#ece9ea] md:hidden">
                                @forelse($movimientosDia['dentro']->take(12) as $v)
                                    <div class="p-3.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-bold text-[#26262b]">{{ $v->placa_display }}</span>
                                            <span class="text-xs font-semibold text-[#8c8c94]">{{ $v->fecha_ingreso->format('H:i') }}</span>
                                        </div>
                                        <p class="mt-1 text-xs font-semibold text-[#26262b]">{{ $v->conductor }}</p>
                                        <p class="text-[11px] text-[#6c6c75]">{{ $v->destino }}</p>
                                    </div>
                                @empty
                                    <p class="py-6 text-center text-xs text-[#6c6c75]">Ningún registro permanece en sitio.</p>
                                @endforelse
                            </div>
                            <div class="hidden max-h-64 overflow-auto md:block">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Placa / Modalidad</th>
                                            <th>Persona / Conductor</th>
                                            <th>Ingreso</th>
                                            <th>Lugar</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($movimientosDia['dentro']->take(12) as $v)
                                            <tr>
                                                <td class="font-bold">{{ $v->placa_display }}</td>
                                                <td>{{ $v->conductor }}</td>
                                                <td>{{ $v->fecha_ingreso->format('H:i') }}</td>
                                                <td>{{ $v->destino }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="py-8 text-center text-xs text-[#6c6c75]">Ningún registro permanece en sitio.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </x-guardia::card>
                    @endif

                    <x-guardia::card class="overflow-hidden">
                        <x-guardia::section-header
                            title="Novedades incluidas en el informe"
                            :subtitle="$novedadesDia->count() . ' registro(s) del día de hoy'"
                        />
                        <div class="divide-y divide-[#ece9ea]">
                            @forelse($novedadesDia as $n)
                                <div class="p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <x-guardia::badge :tone="$n->tipo === 'Incidente' ? 'red' : ($n->tipo === 'Situación relevante' ? 'gold' : 'neutral')">
                                            {{ $n->tipo }}
                                        </x-guardia::badge>
                                        <span class="text-xs text-[#8c8c94]">{{ ($n->fecha_registro ?? $n->created_at)?->format('H:i') }} · {{ $n->responsable ?? $n->usuario?->name ?? 'Guardia' }}</span>
                                    </div>
                                    <p class="mt-2 text-xs leading-5 text-[#26262b] sm:text-sm">{{ $n->descripcion }}</p>
                                    @if($n->foto_comprimida)
                                        <div class="mt-2.5">
                                            <img src="{{ $n->foto_comprimida }}" alt="Evidencia de novedad" class="h-24 w-auto rounded-lg border border-[#dedbdd] object-cover">
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="py-8 text-center text-xs text-[#6c6c75]">No hay novedades registradas hoy todavía.</p>
                            @endforelse
                        </div>
                    </x-guardia::card>
                </div>

                <x-guardia::card class="h-fit p-4 sm:p-5 xl:sticky xl:top-[94px]">
                    <div class="grid h-11 w-11 place-items-center rounded-xl bg-[#fde8f1] text-[#e30262] sm:h-12 sm:w-12">
                        <svg class="h-[23px] w-[23px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="mt-3 text-base font-bold sm:mt-4 sm:text-lg">Informe de cierre</h3>
                    <p class="mt-1.5 text-xs leading-5 text-[#6c6c75]">
                        Al confirmar se generará el documento institucional definitivo y podrás descargar el PDF.
                    </p>
                    <div class="my-4 space-y-2.5 border-y border-[#ece9ea] py-4 sm:my-5 sm:space-y-3 sm:py-5">
                        <div class="flex items-center gap-2 text-xs text-[#55555e]">
                            <svg class="h-[15px] w-[15px] text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Registro de turno y novedades del día
                        </div>
                        <div class="flex items-center gap-2 text-xs text-[#55555e]">
                            <svg class="h-[15px] w-[15px] text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Descarga directa en PDF
                        </div>
                    </div>

                    <form method="POST" action="{{ route('guardia.turnos.cerrar') }}">
                        @csrf
                        <input type="hidden" name="guardia_saliente" :value="outgoing">
                        <input type="hidden" name="guardia_entrante" :value="incoming">
                        <input type="hidden" name="observaciones" :value="notes">
                        <input type="hidden" name="novedades_importantes" :value="important">
                        <button type="submit" class="btn-primary min-h-12 w-full justify-center py-3 text-sm">
                            <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5-3V7a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-3" />
                            </svg>
                            Confirmar y generar informe
                        </button>
                    </form>

                    <p class="mt-3 text-center text-[10px] leading-4 text-[#8c8c94]">
                        El informe quedará disponible inmediatamente para visualizar y descargar en PDF.
                    </p>
                </x-guardia::card>
            </div>
        </div>

        <!-- Vista: Reporte de Relevo del Servicio de Seguridad (PDF) -->
        <div x-show="relevoModal" x-cloak>
            <x-guardia::page-title
                eyebrow="Relevo oficial"
                title="Reporte · Relevo del Servicio de Seguridad"
                description="Revise o edite los datos autollenados (personal, 42 cámaras, parqueo, eventos de Secretaría y consignas) y descargue el PDF."
            >
                <x-slot:action>
                    <button type="button" @click="relevoModal = false" class="btn-secondary w-full justify-center sm:w-auto">
                        <svg class="h-4 w-4 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7l7 7-7 7" />
                        </svg>
                        Volver a turnos
                    </button>
                </x-slot:action>
            </x-guardia::page-title>

            <form method="POST" action="{{ route('guardia.turnos.relevo-pdf') }}" class="space-y-5">
                @csrf

                <!-- Encabezado y 1. PERSONAL -->
                <x-guardia::card class="p-4 sm:p-6">
                    <div class="mb-4 rounded-xl bg-[#19191e] p-4 text-white">
                        <p class="text-[11px] font-bold tracking-wider text-[#fcc803]">CÍRCULO DE OFICIALES DEL EJÉRCITO · FILIAL "LA PAZ"</p>
                        <p class="mt-0.5 text-sm font-bold">RELEVO DEL SERVICIO DE SEGURIDAD</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label>Fecha (automática) *</label>
                            <div class="mt-1.5">
                                <input type="text" name="fecha_texto" x-model="relevo.fecha_texto" required>
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center justify-between">
                                <label>Hora de relevo / cierre *</label>
                                <button type="button" @click="initRelevoHora()" class="text-[11px] font-bold text-[#e30262] hover:underline">Hora actual</button>
                            </div>
                            <div class="mt-1.5">
                                <input type="text" name="hora_relevo" x-model="relevo.hora_relevo" required placeholder="07:00">
                            </div>
                        </div>
                        <div>
                            <label>1. Fiscal de servicio (editable) *</label>
                            <div class="mt-1.5">
                                <input type="text" name="fiscal_servicio" x-model="relevo.fiscal_servicio" required>
                            </div>
                        </div>
                        <div>
                            <label>Personal Saliente *</label>
                            <div class="mt-1.5">
                                <input type="text" name="personal_saliente" x-model="relevo.personal_saliente" required>
                            </div>
                        </div>
                        <div>
                            <label>Personal Entrante *</label>
                            <div class="mt-1.5">
                                <input type="text" name="personal_entrante" x-model="relevo.personal_entrante" required>
                            </div>
                        </div>
                        <div>
                            <label>Observación de personal</label>
                            <div class="mt-1.5">
                                <input type="text" name="personal_nota" x-model="relevo.personal_nota" placeholder="Sin novedad">
                            </div>
                        </div>
                    </div>
                </x-guardia::card>

                <!-- 2. NOVEDADES DE INSTALACIONES (incluye 42 cámaras rápidas) -->
                <x-guardia::card class="p-4 sm:p-6">
                    <h3 class="text-sm font-bold text-[#26262b]">2. NOVEDADES DE INSTALACIONES</h3>

                    <div class="mt-4 space-y-4">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label>Punto 1 · Puerta / ingreso peatonal *</label>
                                <div class="flex gap-1.5">
                                    <button type="button" @click="relevo.puerta_peatonal = 'ingreso peatonal abierto'" class="rounded-md border border-[#dedbdd] px-2.5 py-1 text-[11px] font-semibold hover:border-[#e30262]">
                                        Ingreso peatonal abierto
                                    </button>
                                    <button type="button" @click="relevo.puerta_peatonal = 'Puertas del peatonal cerrado'" class="rounded-md border border-[#dedbdd] px-2.5 py-1 text-[11px] font-semibold hover:border-[#e30262]">
                                        Puertas del peatonal cerrado
                                    </button>
                                </div>
                            </div>
                            <div class="mt-1.5">
                                <input type="text" name="puerta_peatonal" x-model="relevo.puerta_peatonal" required>
                            </div>
                        </div>

                        <!-- Selector rápido de las 42 cámaras -->
                        <div class="rounded-xl border border-[#dedbdd] bg-[#faf8f8] p-3.5 sm:p-4 guardia-card">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <label class="text-xs font-bold">Punto 2 · Estado de las 42 cámaras</label>
                                    <p class="text-[11px] text-[#6c6c75]">Toca únicamente los números de cámara que estén con falla (rojo).</p>
                                </div>
                                <button type="button" @click="limpiarCamaras()" class="btn-secondary !px-3 !py-1.5 !text-xs">
                                    Todas funcionando (42/42)
                                </button>
                            </div>

                            <div class="mt-3 grid grid-cols-7 gap-1.5 sm:grid-cols-[repeat(14,minmax(0,1fr))]">
                                <template x-for="num in 42" :key="num">
                                    <button
                                        type="button"
                                        @click="toggleCamara(num)"
                                        class="h-9 rounded-lg border text-xs font-bold transition"
                                        :class="camarasFalla.includes(num) ? 'border-red-600 bg-red-600 text-white shadow-sm' : 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:border-[#e30262]'"
                                        x-text="num"
                                    ></button>
                                </template>
                            </div>

                            <div class="mt-3">
                                <label class="text-[11px]">Texto generado para cámaras *</label>
                                <div class="mt-1">
                                    <input type="text" name="camaras_texto" x-model="relevo.camaras_texto" required>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label>Punto 3 · Instalaciones *</label>
                                <div class="flex gap-1.5">
                                    <button type="button" @click="marcarInstalacionesSinNovedad()" class="rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800">
                                        Todas sin novedad
                                    </button>
                                    <button type="button" @click="marcarInstalacionesConNovedad()" class="rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800">
                                        Detallar salones / áreas
                                    </button>
                                </div>
                            </div>
                            <div class="mt-1.5">
                                <input type="text" name="instalaciones_encabezado" x-model="relevo.instalaciones_encabezado" required>
                            </div>
                            <div class="mt-2">
                                <label class="text-[11px] text-[#6c6c75]">Detalle por ambiente (una línea por punto; déjalo vacío si todas están sin novedad)</label>
                                <textarea name="instalaciones_detalles_texto" rows="5" x-model="relevo.instalaciones_detalles_texto" class="mt-1"></textarea>
                            </div>
                        </div>
                    </div>
                </x-guardia::card>

                <!-- 3. NOVEDADES DE PARQUEO (autollenado desde BD, editable) -->
                <x-guardia::card class="p-4 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-[#26262b]">3. NOVEDADES DE PARQUEO</h3>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">
                            Autollenado según registros actuales (editable)
                        </span>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label>Vehículos parqueados *</label>
                            <div class="mt-1.5">
                                <input type="number" min="0" name="vehiculos_parqueados" x-model="relevo.vehiculos_parqueados" required>
                            </div>
                        </div>
                        <div>
                            <label>Parqueos libres *</label>
                            <div class="mt-1.5">
                                <input type="number" min="0" name="parqueos_libres" x-model="relevo.parqueos_libres" required>
                            </div>
                        </div>
                        <div>
                            <label>Vehículos del COE *</label>
                            <div class="mt-1.5">
                                <input type="number" min="0" name="vehiculos_coe" x-model="relevo.vehiculos_coe" required>
                            </div>
                        </div>
                        <div>
                            <label>Motos parqueados *</label>
                            <div class="mt-1.5">
                                <input type="number" min="0" name="motos_parqueados" x-model="relevo.motos_parqueados" required>
                            </div>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-4">
                            <label>Detalle de vehículos del COE dentro (una línea por vehículo, opcional)</label>
                            <div class="mt-1.5">
                                <textarea name="vehiculos_coe_detalles_texto" rows="2" x-model="relevo.vehiculos_coe_detalles_texto" placeholder="Ej.: Caldina (se encuentra parqueado en gerencia)"></textarea>
                            </div>
                        </div>
                    </div>
                </x-guardia::card>

                <!-- 4. ÁREAS EN FUNCIONAMIENTO -->
                <x-guardia::card class="p-4 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-[#26262b]">4. ÁREAS EN FUNCIONAMIENTO</h3>
                        <span class="text-[11px] text-[#6c6c75]">Marca las áreas que se encuentran en funcionamiento (✓)</span>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="(areaFunc, afIdx) in relevo.areas_funcionamiento" :key="afIdx">
                            <label
                                class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border p-3.5 transition guardia-card"
                                :class="areaFunc.activa ? 'border-emerald-400 bg-emerald-50/70' : 'border-[#ece9ea] bg-[#faf8f8]'"
                            >
                                <input type="hidden" :name="`areas_funcionamiento[${afIdx}][nombre]`" :value="areaFunc.nombre">
                                <input type="hidden" :name="`areas_funcionamiento[${afIdx}][activa]`" :value="areaFunc.activa ? 1 : 0">
                                <div class="flex items-center gap-2.5">
                                    <input type="checkbox" x-model="areaFunc.activa" class="h-4 w-4 accent-[#e30262]">
                                    <span class="text-sm font-semibold text-[#26262b]" x-text="areaFunc.nombre"></span>
                                </div>
                                <span
                                    class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold"
                                    :class="areaFunc.activa ? 'bg-emerald-600 text-white' : 'bg-red-100 text-red-600'"
                                    x-text="areaFunc.activa ? '✓' : '✗'"
                                ></span>
                            </label>
                        </template>
                    </div>
                </x-guardia::card>

                <!-- 5. EVENTOS PROGRAMADOS (completamente editable manualmente) -->
                <x-guardia::card class="p-4 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-[#26262b]">5. EVENTOS PROGRAMADOS</h3>
                            <p class="text-[11px] text-[#6c6c75]">Edita el estado de cada salón/área o añade nuevos puntos manualmente.</p>
                        </div>
                        <button type="button" @click="relevo.eventos_salones.push({ nombre: '', estado: 'sin novedad' })" class="text-xs font-bold text-[#e30262] hover:underline">
                            + Añadir salón
                        </button>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <template x-for="(salon, sIdx) in relevo.eventos_salones" :key="sIdx">
                            <div class="rounded-xl border border-[#ece9ea] bg-[#faf8f8] p-3 space-y-2 guardia-card">
                                <div class="flex items-center justify-between gap-2">
                                    <input type="text" :name="`eventos_salones[${sIdx}][nombre]`" x-model="salon.nombre" placeholder="Nombre del salón" class="text-xs font-bold">
                                    <button type="button" x-show="relevo.eventos_salones.length > 1" @click="relevo.eventos_salones.splice(sIdx, 1)" class="text-[11px] font-semibold text-red-600 hover:underline shrink-0">Quitar</button>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <input type="text" :name="`eventos_salones[${sIdx}][estado]`" x-model="salon.estado" placeholder="sin novedad / con actividad" class="flex-1">
                                    <button type="button" @click="salon.estado = 'sin novedad'" class="rounded border border-[#dedbdd] bg-white px-2 py-1 text-[10px] font-semibold text-[#6c6c75]">Sin nov.</button>
                                    <button type="button" @click="salon.estado = 'con actividad'" class="rounded border border-amber-300 bg-amber-50 px-2 py-1 text-[10px] font-semibold text-amber-800">Actividad</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-4 border-t border-[#ece9ea] pt-4">
                        <p class="mb-2 text-xs font-bold uppercase tracking-wider text-[#8c8c94]">OTRAS AREAS:</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <template x-for="(area, aIdx) in relevo.eventos_otras_areas" :key="aIdx">
                                <div class="rounded-xl border border-[#ece9ea] bg-[#faf8f8] p-3 guardia-card">
                                    <input type="hidden" :name="`eventos_otras_areas[${aIdx}][nombre]`" :value="area.nombre">
                                    <label class="text-xs font-bold" x-text="area.nombre"></label>
                                    <div class="mt-1 flex items-center gap-2">
                                        <input type="text" :name="`eventos_otras_areas[${aIdx}][estado]`" x-model="area.estado" class="flex-1">
                                        <button type="button" @click="area.estado = 'abierto'" class="rounded border border-emerald-300 bg-emerald-50 px-2 py-1 text-[10px] font-semibold text-emerald-700">abierto</button>
                                        <button type="button" @click="area.estado = 'cerrado'" class="rounded border border-red-200 bg-red-50 px-2 py-1 text-[10px] font-semibold text-red-700">cerrado</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </x-guardia::card>

                <!-- 6. CONSIGNAS -->
                <x-guardia::card class="p-4 sm:p-6">
                    <h3 class="text-sm font-bold text-[#26262b]">6. CONSIGNAS</h3>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label>Disposiciones / consignas *</label>
                            <div class="mt-1.5">
                                <textarea name="consignas_texto" rows="3" x-model="relevo.consignas_texto"></textarea>
                            </div>
                        </div>
                        <div class="rounded-xl border border-[#ece9ea] bg-[#faf8f8] p-3 text-xs text-[#6c6c75] guardia-card">
                            <p><strong>Pie automático del documento:</strong></p>
                            <p class="mt-1">Fecha: <span x-text="relevo.fecha_corta"></span></p>
                            <p>COE FILIAL "LA PAZ"</p>
                        </div>
                    </div>
                </x-guardia::card>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" @click="relevoModal = false" class="btn-secondary justify-center">Cancelar</button>
                    <button type="submit" class="btn-primary min-h-12 justify-center px-6 py-3 text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" />
                        </svg>
                        Generar y descargar Reporte PDF
                    </button>
                </div>
            </form>
        </div>

        <!-- Vista principal: Turnos / Informes de turnos -->
        <div x-show="!closing && !relevoModal">
            <x-guardia::page-title
                eyebrow="Gestión de guardia"
                title="Turnos e informes"
                :description="$esSalonero ? 'Horario diario de atención de lunes a domingo (08:30 – 17:30) y emisión de informes.' : 'Consulte la asignación de turnos y genere el informe institucional al finalizar su turno.'"
            >
                <x-slot:action>
                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                        <button type="button" @click="closing = true; relevoModal = false" class="btn-primary min-h-11 w-full justify-center sm:w-auto">
                            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5-3V7a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-3" />
                            </svg>
                            Cerrar turno y generar informe
                        </button>
                        <button type="button" @click="relevoModal = true; closing = false" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-[9px] bg-[#fcc803] px-4 py-2.5 text-[13px] font-bold text-[#19191e] transition hover:brightness-95 sm:w-auto">
                            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Reporte de relevo (PDF)
                        </button>
                    </div>
                </x-slot:action>
            </x-guardia::page-title>

            <div class="mb-5 flex w-full rounded-xl border border-[#dedbdd] bg-white p-1 guardia-card sm:mb-6 sm:inline-flex sm:w-auto">
                <button
                    type="button"
                    @click="view = 'turnos'"
                    class="flex-1 rounded-lg px-4 py-2 text-xs font-bold transition sm:flex-none"
                    :class="view === 'turnos' ? 'bg-[#e30262] text-white' : 'text-[#6c6c75]'"
                >
                    {{ $esSalonero ? 'Mi turno' : 'Turnos' }}
                </button>
                <button
                    type="button"
                    @click="view = 'informes'"
                    class="flex-1 rounded-lg px-4 py-2 text-xs font-bold transition sm:flex-none"
                    :class="view === 'informes' ? 'bg-[#e30262] text-white' : 'text-[#6c6c75]'"
                >
                    Informes de turnos
                    <span class="ml-1 rounded-full bg-[#19191e] px-1.5 py-0.5 text-[9px] text-white">{{ $informes->count() }}</span>
                </button>
            </div>

            <!-- Pestaña Turnos -->
            <div x-show="view === 'turnos'">
                @if($esSalonero)
                    <x-guardia::card class="mb-5 border-[#e30262]/30 bg-gradient-to-r from-[#19191e] to-[#26262e] p-5 text-white">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-[.2em] text-[#fcc803]">Guardia Salonero · Jornada única</p>
                                <h2 class="mt-1 text-lg font-bold">Turno Salonero · 08:30 – 17:30</h2>
                                <p class="mt-1 text-xs text-white/75">
                                    Cobertura: <strong class="text-white">Lunes a Domingo</strong> · Acceso exclusivo a Novedades e Informes de turno.
                                </p>
                            </div>
                            <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-xs">
                                <p class="text-[10px] uppercase tracking-wider text-white/60">Novedades registradas hoy</p>
                                <p class="mt-0.5 text-base font-bold text-[#fcc803]">{{ $novedadesDia->count() }}</p>
                            </div>
                        </div>
                    </x-guardia::card>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-guardia::card class="p-5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-[#8c8c94]">Horario asignado</p>
                            <p class="mt-1 text-2xl font-bold">08:30 – 17:30</p>
                            <p class="mt-2 text-xs text-[#6c6c75]">Vigente todos los días de la semana. Fuera de este horario el sistema permanece en modo solo lectura.</p>
                            <a href="{{ route('guardia.novedades') }}" class="btn-secondary mt-4 w-full justify-center sm:w-auto">
                                Ir a Novedades
                            </a>
                        </x-guardia::card>

                        <x-guardia::card class="p-5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-[#8c8c94]">Cierre de jornada</p>
                            <p class="mt-1 text-lg font-bold">Informe de novedades</p>
                            <p class="mt-2 text-xs text-[#6c6c75]">Al terminar tu turno puedes generar el documento PDF con todas las novedades y fotografías del día.</p>
                            <button type="button" @click="closing = true; relevoModal = false" class="btn-primary mt-4 w-full justify-center sm:w-auto">
                                Cerrar turno ahora
                            </button>
                        </x-guardia::card>
                    </div>
                @else
                    <!-- Resumen Turno Actual -->
                    <x-guardia::card class="mb-5 border-[#e30262]/30 bg-gradient-to-r from-[#19191e] to-[#26262e] p-5 text-white">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-[.2em] text-[#fcc803]">Turno actual en curso</p>
                                <h2 class="mt-1 text-lg font-bold">
                                    {{ $turnoActual['label'] }} · {{ $turnoActual['time'] }}
                                </h2>
                                <p class="mt-1 text-xs text-white/75">
                                    Guardia asignado al turno actual:
                                    <strong class="text-white">{{ $turnoEnCurso?->guardia_asignado ?? 'Por asignar' }}</strong>
                                </p>
                            </div>
                            @if(auth()->user()?->rol === 'GUARDIA')
                                <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-xs">
                                    <p class="text-[10px] uppercase tracking-wider text-white/60">Tu turno asignado ({{ $usuarioActualNombre }})</p>
                                    <p class="mt-0.5 font-bold text-[#fcc803]">
                                        {{ $miTurno ? "{$miTurno->nombre} ({$miTurno->horario})" : 'Sin turno asignado' }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </x-guardia::card>

                    <div class="grid gap-4 lg:grid-cols-3 lg:gap-5">
                        @foreach($turnos as $idx => $shift)
                            @php $active = $turnoActual['codigo'] === $shift->codigo; @endphp
                            <x-guardia::card class="overflow-hidden {{ $active ? 'border-[#e30262]' : '' }}">
                                <div class="h-1 {{ $active ? 'bg-[#e30262]' : 'bg-[#adadad]' }}"></div>
                                <div class="p-5">
                                    <div class="flex items-start justify-between">
                                        <span class="grid h-10 w-10 place-items-center rounded-xl {{ $active ? 'bg-[#fde8f1] text-[#e30262]' : 'bg-[#eeeef0] text-[#6c6c75]' }}">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <circle cx="12" cy="12" r="10" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2" />
                                            </svg>
                                        </span>
                                        <x-guardia::badge :tone="$active ? 'green' : 'neutral'">
                                            {{ $active ? 'En curso' : ($idx > $turnoActual['index'] ? 'Próximo' : 'Finalizado') }}
                                        </x-guardia::badge>
                                    </div>
                                    <p class="mt-5 text-xs font-semibold uppercase tracking-wider text-[#8c8c94]">{{ $shift->nombre }}</p>
                                    <p class="mt-1 text-xl font-bold">{{ $shift->horario }}</p>

                                    @if($puedeAsignarTurnos)
                                        <form method="POST" action="{{ route('guardia.turnos.asignar') }}" class="mt-4 flex items-center gap-2 border-t border-[#ece9ea] pt-4">
                                            @csrf
                                            <input type="hidden" name="codigo" value="{{ $shift->codigo }}">
                                            <svg class="h-[15px] w-[15px] shrink-0 text-[#8c8c94]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z" />
                                            </svg>
                                            <select
                                                name="guardia_asignado"
                                                onchange="this.form.submit()"
                                                class="!border-0 !bg-transparent !p-0 text-sm"
                                            >
                                                <option value="Por asignar" @selected($shift->guardia_asignado === 'Por asignar')>Por asignar</option>
                                                @foreach($guardias as $g)
                                                    <option value="{{ $g }}" @selected($shift->guardia_asignado === $g)>{{ $g }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <div class="mt-4 flex items-center gap-2 border-t border-[#ece9ea] pt-4 text-sm font-medium">
                                            <svg class="h-[15px] w-[15px] shrink-0 text-[#8c8c94]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z" />
                                            </svg>
                                            <span>{{ $shift->guardia_asignado }}</span>
                                        </div>
                                    @endif
                                </div>
                            </x-guardia::card>
                        @endforeach
                    </div>

                    @if($puedeAsignarTurnos)
                        @php
                            $guardiasConProrroga = $guardiasUsuarios->filter(fn ($u) => $u->tieneProrrogaActiva());
                        @endphp
                        <x-guardia::card class="mt-5 p-5">
                            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#e30262]">Cobertura por retraso de relevo</p>
                                    <h3 class="text-sm font-bold text-[#26262b]">Asignar prórroga de turno a un guardia</h3>
                                    <p class="text-xs text-[#6c6c75]">Si el guardia entrante se retrasa o falta, puede extender al guardia saliente desde 15 minutos hasta todo el turno completo del siguiente guardia (8 h / 9 h).</p>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('guardia.turnos.prorroga') }}" class="mt-4 grid gap-3 sm:grid-cols-[1fr_270px_auto]">
                                @csrf
                                <select name="user_id" required>
                                    @foreach($guardiasUsuarios as $gu)
                                        <option value="{{ $gu->id }}">
                                            {{ $gu->name }} — {{ $gu->rol === 'GUARDIA_SALONERO' ? 'Salonero (08:30–17:30)' : ($gu->guardiaTurno ? $gu->guardiaTurno->nombre : 'Sin turno') }}
                                        </option>
                                    @endforeach
                                </select>
                                <select name="minutos" required>
                                    <option value="15">+15 minutos</option>
                                    <option value="30" selected>+30 minutos</option>
                                    <option value="45">+45 minutos</option>
                                    <option value="60">+1 hora</option>
                                    <option value="120">+2 horas</option>
                                    <option value="180">+3 horas</option>
                                    <option value="240">+4 horas</option>
                                    <option value="360">+6 horas</option>
                                    <option value="480">+8 horas (Turno completo siguiente)</option>
                                    <option value="540">+9 horas (Turno completo Salonero)</option>
                                    <option value="0">Quitar prórroga</option>
                                </select>
                                <button type="submit" class="btn-primary justify-center">Asignar tiempo extra</button>
                            </form>

                            @if($guardiasConProrroga->isNotEmpty())
                                <div class="mt-4 space-y-2 border-t border-[#ece9ea] pt-3">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#8c8c94]">Prórrogas activas ahora</p>
                                    @foreach($guardiasConProrroga as $gp)
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2 text-xs">
                                            <span>
                                                <strong class="text-emerald-900">{{ $gp->name }}</strong>
                                                <span class="text-emerald-700">· habilitado hasta <strong>{{ $gp->prorroga_relevo_hasta->format('d/m H:i') }}</strong></span>
                                            </span>
                                            <form method="POST" action="{{ route('guardia.turnos.prorroga') }}">
                                                @csrf
                                                <input type="hidden" name="user_id" value="{{ $gp->id }}">
                                                <input type="hidden" name="minutos" value="0">
                                                <button type="submit" class="text-xs font-bold text-red-600 hover:underline">Finalizar prórroga</button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </x-guardia::card>
                    @endif
                @endif
            </div>

            <!-- Pestaña Informes de turnos -->
            <div x-show="view === 'informes'" x-cloak>
                <x-guardia::card class="mb-5 p-4">
                    <form method="GET" action="{{ route('guardia.turnos') }}" class="grid gap-3 sm:grid-cols-4">
                        <input type="hidden" name="tab" value="informes">
                        <input type="date" name="fecha" value="{{ $filtros['fecha'] ?? '' }}" aria-label="Filtrar por fecha">
                        @if(!$esSalonero)
                            <select name="turno" onchange="this.form.submit()">
                                @foreach(['Todos los turnos', 'Turno mañana', 'Turno tarde', 'Turno noche', 'Turno Salonero'] as $t)
                                    <option value="{{ $t }}" @selected(($filtros['turno'] ?? 'Todos los turnos') === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                        @endif
                        <select name="guardia" onchange="this.form.submit()">
                            <option value="Todos los guardias">Todos los guardias</option>
                            @foreach($guardias as $g)
                                <option value="{{ $g }}" @selected(($filtros['guardia'] ?? 'Todos los guardias') === $g)>{{ $g }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-secondary justify-center">Filtrar</button>
                    </form>
                </x-guardia::card>

                <x-guardia::card class="overflow-hidden">
                    <x-guardia::section-header title="Informes de turnos" subtitle="Visualice el resumen o descargue el documento en PDF">
                        @if($puedeAsignarTurnos && $informes->isNotEmpty())
                            <x-slot:right>
                                <button type="button" @click="showLimpieza = true" class="btn-secondary !border-red-300 !text-red-700 hover:!bg-red-50 !text-xs">
                                    Vaciar informes
                                </button>
                            </x-slot:right>
                        @endif
                    </x-guardia::section-header>
                    <!-- Vista Móvil (Tarjetas) -->
                    <div class="divide-y divide-[#ece9ea] md:hidden">
                        @forelse($informes as $inf)
                            <div class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-bold text-[#26262b]">{{ $inf->numero }}</p>
                                        <p class="text-xs text-[#6c6c75]">
                                            {{ $inf->fecha_cierre?->locale('es')->isoFormat('DD MMM YYYY') }} · {{ $inf->turno }}
                                        </p>
                                    </div>
                                    <span class="text-xs font-semibold text-[#8c8c94]">{{ $inf->hora_cierre }}</span>
                                </div>
                                <div class="text-xs text-[#6c6c75]">
                                    Resp.: <strong class="text-[#26262b]">{{ $inf->guardia_saliente }}</strong>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" @click="selectedReport = @js($informesJson[$inf->id])" class="table-action flex-1 justify-center py-2">
                                        Visualizar
                                    </button>
                                    <a href="{{ route('guardia.informes.pdf', $inf->id) }}" class="btn-primary flex-1 justify-center !py-2 !text-xs">
                                        PDF
                                    </a>
                                </div>
                            </div>
                        @empty
                            <p class="py-10 text-center text-sm text-[#6c6c75]">No hay informes con los filtros seleccionados.</p>
                        @endforelse
                    </div>

                    <!-- Vista Escritorio (Tabla) -->
                    <div class="hidden overflow-x-auto md:block">
                        <table>
                            <thead>
                                <tr>
                                    <th>N.º de informe</th>
                                    <th>Fecha</th>
                                    <th>Turno</th>
                                    <th>Responsable</th>
                                    <th>Cierre</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($informes as $inf)
                                    <tr>
                                        <td class="font-bold">{{ $inf->numero }}</td>
                                        <td>{{ $inf->fecha_cierre?->locale('es')->isoFormat('DD MMM YYYY') }}</td>
                                        <td>{{ $inf->turno }}</td>
                                        <td>{{ $inf->guardia_saliente }}</td>
                                        <td>{{ $inf->hora_cierre }}</td>
                                        <td>
                                            <div class="flex gap-2">
                                                <button type="button" @click="selectedReport = @js($informesJson[$inf->id])" class="table-action">
                                                    <svg class="h-[14px] w-[14px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                                        <circle cx="12" cy="12" r="3" />
                                                    </svg>
                                                    Visualizar
                                                </button>
                                                <a href="{{ route('guardia.informes.pdf', $inf->id) }}" class="table-action">
                                                    <svg class="h-[14px] w-[14px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" />
                                                    </svg>
                                                    PDF
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-12 text-center text-sm text-[#6c6c75]">No hay informes con los filtros seleccionados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-guardia::card>
            </div>
        </div>

        <!-- Visor Modal de Informe Definitivo (ReportViewer) -->
        <div x-show="selectedReport !== null" x-cloak class="fixed inset-0 z-[70] overflow-y-auto bg-black/70 p-2 sm:p-4">
            <div class="mx-auto my-2 max-w-5xl overflow-hidden rounded-2xl bg-[#e9e7e7] shadow-2xl sm:my-5" x-if="selectedReport">
                <div class="flex flex-wrap items-center gap-3 bg-[#19191e] px-4 py-3.5 text-white sm:px-5 sm:py-4">
                    <svg class="h-[21px] w-[21px] text-[#fcc803]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5-3V7a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-3" />
                    </svg>
                    <div>
                        <p class="text-sm font-bold" x-text="selectedReport.numero"></p>
                        <p class="text-[10px] text-white/50" x-text="selectedReport.turno + ' · ' + selectedReport.horario_texto"></p>
                    </div>
                    <div class="ml-auto flex gap-2">
                        <a :href="selectedReport.pdf_url" class="btn-primary !px-3 !py-2 !text-xs sm:!px-4 sm:!py-2.5 sm:!text-[13px]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" />
                            </svg>
                            Descargar PDF
                        </a>
                        <button type="button" @click="selectedReport = null" class="grid h-10 w-10 place-items-center rounded-lg bg-white/10 text-white hover:bg-white/20">
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="p-3 sm:p-5">
                    <div class="guardia-modal-surface rounded-xl bg-white p-5 shadow-sm sm:p-9">
                        <div class="border-b-4 border-[#e30262] bg-[#0b0b0d] p-5 text-white sm:p-6">
                            <p class="text-[10px] font-bold uppercase tracking-[.2em] text-[#fcc803]">Círculo de Oficiales del Ejército · COE</p>
                            <h2 class="mt-2 text-lg font-bold sm:text-xl" x-text="selectedReport.es_salonero ? 'Informe de turno – Guardia Salonero' : 'Informe de cierre de turno – Garaje y Guardia'"></h2>
                            <p class="mt-2 text-xs text-white/55" x-text="selectedReport.numero"></p>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 sm:mt-5">
                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">Informe generado</span>
                            <p class="text-[10px] text-[#8c8c94]" x-text="'Generado: ' + selectedReport.generado_en"></p>
                        </div>

                        <div class="mt-5 grid grid-cols-1 gap-4 sm:mt-6 sm:grid-cols-2 sm:gap-5">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Horario</p>
                                <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selectedReport.horario_texto"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Responsables</p>
                                <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selectedReport.guardia_saliente + (selectedReport.es_salonero ? '' : ' → ' + selectedReport.guardia_entrante)"></p>
                            </div>
                            <template x-if="!selectedReport.es_salonero">
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ingresos / salidas</p>
                                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selectedReport.ingresos_count + ' / ' + selectedReport.salidas_count"></p>
                                </div>
                            </template>
                            <template x-if="!selectedReport.es_salonero">
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ocupación al cierre</p>
                                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selectedReport.dentro_count + ' de {{ $capacidad }}'"></p>
                                </div>
                            </template>
                        </div>

                        <div class="mt-6 border-t border-[#ece9ea] pt-5 sm:mt-7">
                            <h3 class="text-xs font-bold uppercase tracking-wider">Resumen del documento</h3>
                            <div class="mt-3 grid gap-3" :class="selectedReport.es_salonero ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-2 sm:grid-cols-4'">
                                <template x-if="!selectedReport.es_salonero">
                                    <div class="rounded-xl bg-[#f6f4f4] p-4 text-center">
                                        <p class="text-2xl font-bold" x-text="selectedReport.ingresos_count"></p>
                                        <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ingresos</p>
                                    </div>
                                </template>
                                <template x-if="!selectedReport.es_salonero">
                                    <div class="rounded-xl bg-[#f6f4f4] p-4 text-center">
                                        <p class="text-2xl font-bold" x-text="selectedReport.salidas_count"></p>
                                        <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Salidas</p>
                                    </div>
                                </template>
                                <template x-if="!selectedReport.es_salonero">
                                    <div class="rounded-xl bg-[#f6f4f4] p-4 text-center">
                                        <p class="text-2xl font-bold" x-text="selectedReport.dentro_count"></p>
                                        <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Dentro</p>
                                    </div>
                                </template>
                                <div class="rounded-xl bg-[#f6f4f4] p-4 text-center">
                                    <p class="text-2xl font-bold" x-text="selectedReport.novedades_count"></p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Novedades</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 sm:mt-7">
                            <h3 class="text-xs font-bold uppercase tracking-wider">Observaciones del turno</h3>
                            <p class="mt-2 text-sm leading-6 text-[#6c6c75]" x-text="selectedReport.observaciones || 'Sin observaciones.'"></p>
                        </div>

                        <div class="mt-6 border-t border-[#ece9ea] pt-5 sm:mt-7">
                            <h3 class="text-xs font-bold uppercase tracking-wider">Novedades registradas</h3>
                            <div class="mt-3 space-y-3" x-show="(selectedReport.novedades || []).length > 0">
                                <template x-for="(nov, nIdx) in (selectedReport.novedades || [])" :key="nIdx">
                                    <div class="rounded-xl border border-[#ece9ea] bg-[#f9f8f8] p-3.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <span class="font-bold text-[#e30262]" x-text="nov.tipo"></span>
                                            <span class="text-[#8c8c94]" x-text="(nov.hora || '') + (nov.responsable ? ' · ' + nov.responsable : '')"></span>
                                        </div>
                                        <p class="mt-1.5 text-sm leading-5 text-[#26262b]" x-text="nov.descripcion"></p>
                                        <template x-if="nov.foto">
                                            <div class="mt-2.5">
                                                <img :src="nov.foto" alt="Evidencia fotográfica" class="max-h-56 w-auto rounded-lg border border-[#dedbdd] object-contain">
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            <p x-show="(selectedReport.novedades || []).length === 0" class="mt-2 text-xs text-[#8c8c94]">
                                Sin novedades registradas en este turno.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($puedeAsignarTurnos)
            <!-- Modal Vaciar Informes (Supervisor / Admin) -->
            <div x-show="showLimpieza" x-cloak class="fixed inset-0 z-[75] grid place-items-center bg-black/60 p-4">
                <div class="guardia-modal-surface w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="showLimpieza = false">
                    <div class="flex items-center justify-between bg-[#19191e] px-5 py-4 text-white">
                        <div>
                            <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Mantenimiento de base de datos</p>
                            <h2 class="mt-0.5 text-base font-bold">Vaciar informes de turnos</h2>
                        </div>
                        <button type="button" @click="showLimpieza = false" class="text-white/60 hover:text-white">✕</button>
                    </div>
                    <form method="POST" action="{{ route('guardia.informes.vaciar') }}" class="space-y-4 p-5" onsubmit="return confirm('¿Confirmar la eliminación de los informes seleccionados? Esta acción libera espacio en la base de datos y no se puede revertir.');">
                        @csrf
                        <p class="text-xs leading-5 text-[#6c6c75]">
                            Los informes almacenan copias de novedades e imágenes en la base de datos. Seleccione el alcance de limpieza:
                        </p>
                        <div class="space-y-2 text-xs">
                            <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#dedbdd] p-3">
                                <input type="radio" name="alcance" value="antiguos_30" checked class="mt-0.5">
                                <span>
                                    <strong class="block text-[#26262b]">Antiguos (más de 30 días)</strong>
                                    <span class="text-[#6c6c75]">Conserva los informes del último mes.</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-red-200 bg-red-50/60 p-3">
                                <input type="radio" name="alcance" value="todos" class="mt-0.5">
                                <span>
                                    <strong class="block text-red-700">Vaciar todos los informes</strong>
                                    <span class="text-red-600">Elimina todos los informes guardados hasta hoy.</span>
                                </span>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="showLimpieza = false" class="btn-secondary">Cancelar</button>
                            <button type="submit" class="btn-primary !bg-red-600 hover:!bg-red-700">Confirmar limpieza</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-guardia::layout>
