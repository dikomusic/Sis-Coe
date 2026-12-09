@php
    $usuarioActualNombre = auth()->user()?->fresh()?->name ?? auth()->user()?->name;
    $guardiaEnCursoNombre = $turnoEnCurso?->guardia_asignado && $turnoEnCurso->guardia_asignado !== 'Por asignar'
        ? $turnoEnCurso->guardia_asignado
        : null;
    $guardiaDefaultSaliente = ($usuarioActualNombre && $guardias->contains($usuarioActualNombre))
        ? $usuarioActualNombre
        : ($guardiaEnCursoNombre ?? ($guardias->first() ?? 'Guardia saliente'));
    $guardiaDefaultEntrante = $guardias->first(fn ($g) => $g !== $guardiaDefaultSaliente) ?? ($guardias->first() ?? 'Guardia entrante');

    $informesJson = $informes->map(function ($inf) {
        return [
            'id' => $inf->id,
            'numero' => $inf->numero,
            'fecha' => $inf->fecha_cierre?->locale('es')->isoFormat('DD MMM YYYY'),
            'turno' => $inf->turno,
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
            'novedades_count' => count($inf->novedades_snapshot ?? []),
            'rectifica_numero' => $inf->rectifica_numero,
            'pdf_url' => route('guardia.informes.pdf', $inf->id),
            'retry_url' => route('guardia.informes.reintentar', $inf->id),
            'whatsapp_url' => route('guardia.informes.whatsapp', $inf->id),
            'rectify_url' => route('guardia.informes.rectificar', $inf->id),
        ];
    })->keyBy('id');

    $selectedReportInit = $informeSeleccionado ? ($informesJson[$informeSeleccionado->id] ?? null) : null;
@endphp

<x-guardia::layout title="Turnos y relevos">
    <div x-data="{
        view: @js($view),
        closing: false,
        delivered: false,
        outgoing: @js($guardiaDefaultSaliente),
        incoming: @js($guardiaDefaultEntrante),
        notes: '',
        important: '',
        selectedReport: @js($selectedReportInit),
    }">
        <!-- Vista: Revisión antes de finalizar cierre de turno -->
        <div x-show="closing" x-cloak>
            <x-guardia::page-title
                eyebrow="Cierre de turno"
                title="Revisión antes de finalizar"
                description="Verifique la operación. Los vehículos pueden permanecer dentro después del cierre."
            >
                <x-slot:action>
                    <button type="button" @click="closing = false" class="btn-secondary">
                        <svg class="h-4 w-4 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7l7 7-7 7" />
                        </svg>
                        Volver a turnos
                    </button>
                </x-slot:action>
            </x-guardia::page-title>

            <div class="grid gap-5 xl:grid-cols-[1fr_360px]">
                <div class="space-y-5">
                    <x-guardia::card class="p-5 sm:p-6">
                        <x-guardia::step-title
                            number="1"
                            title="Responsables y horario"
                            subtitle="Información del turno que será cerrado"
                        />
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Guardia saliente</p>
                                <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="outgoing"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Guardia entrante</p>
                                <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="incoming"></p>
                            </div>
                            <x-guardia::summary-line label="Fecha y horario" :value="$horarioTextoActual" />
                            <x-guardia::summary-line label="Turno" :value="$turnoActual['label']" />
                        </div>
                    </x-guardia::card>

                    <x-guardia::card class="overflow-hidden">
                        <x-guardia::section-header title="Registros incluidos" subtitle="Datos compartidos con la operación actual" />
                        <div class="grid grid-cols-2 gap-px bg-[#ece9ea] sm:grid-cols-4">
                            <div class="bg-white p-5 text-center">
                                <p class="text-2xl font-bold">{{ $movimientosDia['ingresos']->count() }}</p>
                                <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ingresos</p>
                            </div>
                            <div class="bg-white p-5 text-center">
                                <p class="text-2xl font-bold">{{ $movimientosDia['salidas']->count() }}</p>
                                <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Salidas</p>
                            </div>
                            <div class="bg-white p-5 text-center">
                                <p class="text-2xl font-bold">{{ $movimientosDia['dentro']->count() }}</p>
                                <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Permanecen dentro</p>
                            </div>
                            <div class="bg-white p-5 text-center">
                                <p class="text-2xl font-bold">{{ $novedadesDia->count() }}</p>
                                <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Novedades</p>
                            </div>
                        </div>
                        <div class="border-t border-[#ece9ea] p-5">
                            <p class="text-xs font-bold">Observaciones y pendientes</p>
                            <p class="mt-2 text-sm leading-6 text-[#6c6c75]" x-text="notes || 'Sin observaciones registradas para el relevo.'"></p>
                            <div x-show="important.trim() !== ''" x-cloak class="mt-3 rounded-lg bg-[#fff8d8] p-3 text-xs text-[#6f5900]">
                                <strong>Novedades importantes:</strong> <span x-text="important"></span>
                            </div>
                        </div>
                    </x-guardia::card>

                    <x-guardia::card class="overflow-hidden">
                        <x-guardia::section-header
                            title="Vehículos que permanecerán dentro"
                            :subtitle="$movimientosDia['dentro']->count() . ' vehículos serán informados al siguiente turno'"
                        />
                        <div class="max-h-64 overflow-auto">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Placa</th>
                                        <th>Conductor</th>
                                        <th>Ingreso</th>
                                        <th>Destino</th>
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
                                            <td colspan="4" class="py-8 text-center text-xs text-[#6c6c75]">Ningún vehículo permanece dentro.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-guardia::card>
                </div>

                <x-guardia::card class="h-fit p-5 xl:sticky xl:top-[94px]">
                    <div class="grid h-12 w-12 place-items-center rounded-xl bg-[#fde8f1] text-[#e30262]">
                        <svg class="h-[23px] w-[23px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="mt-4 text-lg font-bold">Informe de cierre</h3>
                    <p class="mt-2 text-xs leading-5 text-[#6c6c75]">
                        Al confirmar se generará un PDF institucional definitivo con todos los registros revisados.
                    </p>
                    <div class="my-5 space-y-3 border-y border-[#ece9ea] py-5">
                        <div class="flex items-center gap-2 text-xs text-[#55555e]">
                            <svg class="h-[15px] w-[15px] text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Instantánea inalterable
                        </div>
                        <div class="flex items-center gap-2 text-xs text-[#55555e]">
                            <svg class="h-[15px] w-[15px] text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Huella digital única
                        </div>
                        <div class="flex items-center gap-2 text-xs text-[#55555e]">
                            <svg class="h-[15px] w-[15px] text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Envío institucional automático
                        </div>
                    </div>

                    <form method="POST" action="{{ route('guardia.turnos.cerrar') }}">
                        @csrf
                        <input type="hidden" name="guardia_saliente" :value="outgoing">
                        <input type="hidden" name="guardia_entrante" :value="incoming">
                        <input type="hidden" name="observaciones" :value="notes">
                        <input type="hidden" name="novedades_importantes" :value="important">
                        <button type="submit" class="btn-primary w-full justify-center">
                            <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5-3V7a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-3" />
                            </svg>
                            Confirmar y generar PDF
                        </button>
                    </form>

                    <p class="mt-3 text-center text-[10px] leading-4 text-[#8c8c94]">
                        Esta acción no puede deshacerse ni editar el documento generado.
                    </p>
                </x-guardia::card>
            </div>
        </div>

        <!-- Vista principal: Turnos y relevos / Informes de turnos -->
        <div x-show="!closing">
            <x-guardia::page-title
                eyebrow="Gestión de guardia"
                title="Turnos y relevos"
                description="Organice turnos, relevos y cierres con informes institucionales."
            >
                <x-slot:action>
                    <button type="button" @click="closing = true" class="btn-primary">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5-3V7a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-3" />
                        </svg>
                        Cerrar turno
                    </button>
                </x-slot:action>
            </x-guardia::page-title>

            <div class="mb-6 inline-flex rounded-xl border border-[#dedbdd] bg-white p-1">
                <button
                    type="button"
                    @click="view = 'turnos'"
                    class="rounded-lg px-4 py-2 text-xs font-bold transition"
                    :class="view === 'turnos' ? 'bg-[#19191e] text-white' : 'text-[#6c6c75]'"
                >
                    Turnos y relevos
                </button>
                <button
                    type="button"
                    @click="view = 'informes'"
                    class="rounded-lg px-4 py-2 text-xs font-bold transition"
                    :class="view === 'informes' ? 'bg-[#19191e] text-white' : 'text-[#6c6c75]'"
                >
                    Informes de turnos
                    <span class="ml-1 rounded-full bg-[#e30262] px-1.5 py-0.5 text-[9px] text-white">{{ $informes->count() }}</span>
                </button>
            </div>

            <!-- Pestaña Turnos y relevos -->
            <div x-show="view === 'turnos'">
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

                <div class="grid gap-5 lg:grid-cols-3">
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
                            </div>
                        </x-guardia::card>
                    @endforeach
                </div>

                <!-- Registrar relevo -->
                <x-guardia::card class="mt-5 p-5 sm:p-6">
                    <x-guardia::step-title
                        number="R"
                        title="Registrar relevo"
                        subtitle="Complete la entrega y recepción de la guardia"
                    />

                    <form method="POST" action="{{ route('guardia.relevos.store') }}" @submit="if (!delivered) { $event.preventDefault(); toastMessage = 'Primero debe confirmar la entrega del turno'; setTimeout(() => toastMessage = '', 3000); }">
                        @csrf
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label>Guardia saliente</label>
                                <div class="mt-1.5">
                                    <select name="guardia_saliente" x-model="outgoing">
                                        @foreach($guardias as $g)
                                            <option value="{{ $g }}">{{ $g }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label>Guardia entrante *</label>
                                <div class="mt-1.5">
                                    <select name="guardia_entrante" x-model="incoming">
                                        @foreach($guardias as $g)
                                            <option value="{{ $g }}">{{ $g }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="sm:col-span-2">
                                <label>Observaciones y pendientes</label>
                                <div class="mt-1.5">
                                    <textarea name="observaciones" rows="3" x-model="notes" placeholder="Pendientes, llaves entregadas, situaciones a considerar…"></textarea>
                                </div>
                            </div>
                            <div class="sm:col-span-2">
                                <label>Novedades importantes del turno</label>
                                <div class="mt-1.5">
                                    <textarea name="novedades_importantes" rows="3" x-model="important" placeholder="Situaciones que el guardia entrante debe conocer…"></textarea>
                                </div>
                            </div>
                            <div class="grid gap-3 rounded-xl bg-[#f6f4f4] p-4 sm:col-span-2 sm:grid-cols-2">
                                <x-guardia::summary-line label="Fecha del relevo" :value="now()->locale('es')->isoFormat('DD MMM YYYY')" />
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Hora del relevo</p>
                                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="nowTime + ' (automática)'"></p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-wrap justify-end gap-3">
                            <button
                                type="button"
                                @click="delivered = true; toastMessage = 'Entrega de turno confirmada'; setTimeout(() => toastMessage = '', 3000);"
                                class="btn-secondary"
                                :class="delivered ? '!border-emerald-500 !bg-emerald-50 !text-emerald-700' : ''"
                            >
                                <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span x-text="delivered ? 'Entrega confirmada' : 'Confirmar entrega'"></span>
                            </button>
                            <button type="submit" class="btn-primary">
                                <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zm14 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />
                                </svg>
                                Confirmar recepción
                            </button>
                        </div>
                    </form>
                </x-guardia::card>

                <!-- Historial de relevos -->
                <x-guardia::card class="mt-5 overflow-hidden">
                    <x-guardia::section-header title="Historial de relevos" subtitle="Entregas y recepciones anteriores" />
                    <div class="overflow-x-auto">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha y hora</th>
                                    <th>Guardia saliente</th>
                                    <th>Guardia entrante</th>
                                    <th>Observaciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($relevos as $relief)
                                    <tr>
                                        <td class="font-semibold">{{ $relief->fecha_recepcion->locale('es')->isoFormat('DD MMM YYYY · HH:mm') }}</td>
                                        <td>{{ $relief->guardia_saliente }}</td>
                                        <td>{{ $relief->guardia_entrante }}</td>
                                        <td class="max-w-md whitespace-normal">
                                            {{ trim(($relief->observaciones ?: 'Sin pendientes.') . ' ' . ($relief->novedades_importantes ?? '')) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-10 text-center text-sm text-[#6c6c75]">No hay relevos registrados aún.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-guardia::card>
            </div>

            <!-- Pestaña Informes de turnos -->
            <div x-show="view === 'informes'" x-cloak>
                <x-guardia::card class="mb-5 p-4">
                    <form method="GET" action="{{ route('guardia.turnos') }}" class="grid gap-3 sm:grid-cols-4">
                        <input type="hidden" name="tab" value="informes">
                        <input type="date" name="fecha" value="{{ $filtros['fecha'] ?? '' }}" aria-label="Filtrar por fecha">
                        <select name="turno" onchange="this.form.submit()">
                            @foreach(['Todos los turnos', 'Turno mañana', 'Turno tarde', 'Turno noche'] as $t)
                                <option value="{{ $t }}" @selected(($filtros['turno'] ?? 'Todos los turnos') === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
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
                    <x-guardia::section-header title="Informes de turnos" subtitle="Documentos definitivos e inalterables" />
                    <div class="overflow-x-auto">
                        <table>
                            <thead>
                                <tr>
                                    <th>N.º de informe</th>
                                    <th>Fecha</th>
                                    <th>Turno</th>
                                    <th>Responsable</th>
                                    <th>Cierre</th>
                                    <th>Documento</th>
                                    <th>Notificación</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($informes as $inf)
                                    @php
                                        $notTone = $inf->estado_notificacion === 'Enviado'
                                            ? 'green'
                                            : ($inf->estado_notificacion === 'Fallido' ? 'red' : 'gold');
                                    @endphp
                                    <tr>
                                        <td class="font-bold">
                                            {{ $inf->numero }}
                                            @if($inf->rectifica_numero)
                                                <small>Rectifica {{ $inf->rectifica_numero }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $inf->fecha_cierre?->locale('es')->isoFormat('DD MMM YYYY') }}</td>
                                        <td>{{ $inf->turno }}</td>
                                        <td>{{ $inf->guardia_saliente }}</td>
                                        <td>{{ $inf->hora_cierre }}</td>
                                        <td><x-guardia::badge tone="green">Definitivo</x-guardia::badge></td>
                                        <td><x-guardia::badge :tone="$notTone">{{ $inf->estado_notificacion }}</x-guardia::badge></td>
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
                                        <td colspan="8" class="py-12 text-center text-sm text-[#6c6c75]">No hay informes con los filtros seleccionados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-guardia::card>
            </div>
        </div>

        <!-- Visor Modal de Informe Definitivo (ReportViewer) -->
        <div x-show="selectedReport !== null" x-cloak class="fixed inset-0 z-[70] overflow-y-auto bg-black/70 p-4">
            <div class="mx-auto my-5 max-w-5xl overflow-hidden rounded-2xl bg-[#e9e7e7] shadow-2xl" x-if="selectedReport">
                <div class="flex flex-wrap items-center gap-3 bg-[#19191e] px-5 py-4 text-white">
                    <svg class="h-[21px] w-[21px] text-[#fcc803]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5-3V7a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-3" />
                    </svg>
                    <div>
                        <p class="text-sm font-bold" x-text="selectedReport.numero"></p>
                        <p class="text-[10px] text-white/50" x-text="selectedReport.estado_documento"></p>
                    </div>
                    <div class="ml-auto flex gap-2">
                        <a :href="selectedReport.pdf_url" class="btn-primary">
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

                <div class="grid gap-5 p-4 lg:grid-cols-[1fr_300px]">
                    <div class="min-h-[720px] bg-white p-7 shadow-sm sm:p-10">
                        <div class="border-b-4 border-[#e30262] bg-[#0b0b0d] p-6 text-white">
                            <p class="text-[10px] font-bold uppercase tracking-[.2em] text-[#fcc803]">Círculo de Oficiales del Ejército · COE</p>
                            <h2 class="mt-2 text-xl font-bold">Informe de cierre de turno – Garaje y Guardia</h2>
                            <p class="mt-2 text-xs text-white/55" x-text="selectedReport.numero"></p>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">Cerrado – Documento definitivo</span>
                            <p class="text-[10px] text-[#8c8c94]" x-text="'Generado: ' + selectedReport.generado_en"></p>
                        </div>

                        <div x-show="selectedReport.rectifica_numero" x-cloak class="mt-4 rounded-lg border border-[#fcc803] bg-[#fff8d8] p-3 text-xs font-semibold text-[#6f5900]" x-text="'Rectificación adicional del informe ' + selectedReport.rectifica_numero + '. El documento original permanece inalterado.'"></div>

                        <div class="mt-6 grid grid-cols-2 gap-5">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Horario</p>
                                <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selectedReport.horario_texto"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Responsables</p>
                                <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selectedReport.guardia_saliente + ' → ' + selectedReport.guardia_entrante"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ingresos / salidas</p>
                                <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selectedReport.ingresos_count + ' / ' + selectedReport.salidas_count"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ocupación al cierre</p>
                                <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selectedReport.dentro_count + ' de {{ $capacidad }}'"></p>
                            </div>
                        </div>

                        <div class="mt-7 border-t border-[#ece9ea] pt-5">
                            <h3 class="text-xs font-bold uppercase tracking-wider">Resumen del documento</h3>
                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div class="bg-[#f6f4f4] p-4 text-center rounded-xl">
                                    <p class="text-2xl font-bold" x-text="selectedReport.ingresos_count"></p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ingresos</p>
                                </div>
                                <div class="bg-[#f6f4f4] p-4 text-center rounded-xl">
                                    <p class="text-2xl font-bold" x-text="selectedReport.salidas_count"></p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Salidas</p>
                                </div>
                                <div class="bg-[#f6f4f4] p-4 text-center rounded-xl">
                                    <p class="text-2xl font-bold" x-text="selectedReport.dentro_count"></p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Dentro</p>
                                </div>
                                <div class="bg-[#f6f4f4] p-4 text-center rounded-xl">
                                    <p class="text-2xl font-bold" x-text="selectedReport.novedades_count"></p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Novedades</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-7">
                            <h3 class="text-xs font-bold uppercase tracking-wider">Observaciones del relevo</h3>
                            <p class="mt-2 text-sm leading-6 text-[#6c6c75]" x-text="selectedReport.observaciones || 'Sin observaciones.'"></p>
                        </div>

                        <div class="mt-8 flex items-center justify-between border-t border-[#ece9ea] pt-4 text-[9px] text-[#8c8c94]">
                            <span>Huella digital de verificación</span>
                            <strong class="font-mono text-[#26262b]" x-text="selectedReport.huella_digital"></strong>
                        </div>
                    </div>

                    <aside class="space-y-4">
                        <x-guardia::card class="p-5">
                            <div class="flex items-center gap-2">
                                <svg class="h-[18px] w-[18px] text-[#e30262]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <h3 class="text-sm font-bold">Notificación por correo</h3>
                            </div>
                            <p class="mt-3 text-[10px] uppercase tracking-wider text-[#8c8c94]">Destinatario</p>
                            <p class="mt-1 text-xs font-semibold" x-text="selectedReport.destinatario"></p>
                            <div class="mt-4 flex items-center justify-between">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                    :class="selectedReport.estado_notificacion === 'Enviado' ? 'bg-emerald-100 text-emerald-700' : (selectedReport.estado_notificacion === 'Fallido' ? 'bg-red-100 text-red-700' : 'bg-[#fff5c5] text-[#765e00]')"
                                    x-text="selectedReport.estado_notificacion"
                                ></span>
                                <form x-show="selectedReport.estado_notificacion === 'Fallido'" method="POST" :action="selectedReport.retry_url">
                                    @csrf
                                    <button type="submit" class="text-link">Reintentar</button>
                                </form>
                            </div>
                            <p class="mt-3 text-[10px] leading-4 text-[#8c8c94]">
                                El archivo permanece guardado independientemente del estado del envío.
                            </p>
                        </x-guardia::card>

                        <x-guardia::card class="p-5">
                            <div class="flex items-center gap-2">
                                <svg class="h-[18px] w-[18px] text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z" />
                                </svg>
                                <h3 class="text-sm font-bold">WhatsApp</h3>
                            </div>
                            <p class="mt-2 text-xs leading-5 text-[#6c6c75]">
                                Envíe un enlace seguro de consulta al encargado de guardias.
                            </p>
                            <form method="POST" :action="selectedReport.whatsapp_url">
                                @csrf
                                <button type="submit" :disabled="selectedReport.whatsapp_enviado" class="btn-secondary mt-4 w-full justify-center">
                                    <span x-text="selectedReport.whatsapp_enviado ? '✓ Notificación enviada' : 'Enviar enlace seguro'"></span>
                                </button>
                            </form>
                        </x-guardia::card>

                        <x-guardia::card class="p-5">
                            <h3 class="text-sm font-bold">Documento inalterable</h3>
                            <p class="mt-2 text-xs leading-5 text-[#6c6c75]">
                                No existen acciones para editar o eliminar este informe.
                            </p>
                            <form method="POST" :action="selectedReport.rectify_url">
                                @csrf
                                <button type="submit" class="btn-secondary mt-4 w-full justify-center">
                                    Generar rectificación
                                </button>
                            </form>
                        </x-guardia::card>
                    </aside>
                </div>
            </div>
        </div>
    </div>
</x-guardia::layout>
