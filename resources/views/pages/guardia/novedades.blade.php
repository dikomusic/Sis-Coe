@php
    $enHorario = auth()->user()?->enHorarioGuardia() ?? true;
    $puedeRegistrarNovedades = (auth()->user()?->puedeRegistrarNovedadesGuardia() ?? false) && $enHorario;
    $esSupervisor = auth()->user()?->puedeGestionarGuardia() ?? false;
    $tiposNovedad = \App\Modules\Guardia\Support\GuardiaCatalogos::TIPOS_NOVEDAD;
@endphp

<x-guardia::layout title="Novedades">
    <div x-data="novedadesPageApp()">
        <x-guardia::page-title
            eyebrow="Bitácora de guardia"
            title="Novedades"
            description="Incidentes y observaciones ocurridos durante el turno."
        >
            <x-slot:action>
                <div class="flex flex-wrap items-center gap-2">
                    @if($esSupervisor && $novedades->isNotEmpty())
                        <button type="button" @click="showLimpieza = true" class="btn-secondary !border-red-300 !text-red-700 hover:!bg-red-50">
                            Vaciar novedades
                        </button>
                    @endif
                    @if($puedeRegistrarNovedades)
                        <button type="button" @click="showForm = !showForm" class="btn-primary">
                            <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            Nueva novedad
                        </button>
                    @elseif($esSupervisor)
                        <span class="rounded-lg border border-[#dedbdd] bg-[#faf8f8] px-3 py-2 text-xs font-semibold text-[#6c6c75]">Solo lectura</span>
                    @endif
                </div>
            </x-slot:action>
        </x-guardia::page-title>

        @if($puedeRegistrarNovedades)
            <!-- Formulario Nueva Novedad -->
            <x-guardia::card x-show="showForm" x-cloak class="mb-5 p-5 sm:p-6">
                <form method="POST" action="{{ route('guardia.novedades.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="foto_comprimida" :value="fotoDataUrl">

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label>Tipo de novedad</label>
                            <div class="mt-1.5">
                                <select name="tipo">
                                    @foreach($tiposNovedad as $tipoItem)
                                        <option value="{{ $tipoItem }}" @selected(old('tipo') === $tipoItem)>{{ $tipoItem }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label>Guardia responsable *</label>
                            <div class="mt-1.5">
                                <select name="responsable" required>
                                    @foreach($guardias as $g)
                                        <option value="{{ $g }}" @selected((auth()->user()->name ?? '') === $g)>{{ $g }}</option>
                                    @endforeach
                                    @if(!$guardias->contains(auth()->user()->name ?? ''))
                                        <option value="{{ auth()->user()->name ?? 'Guardia activo' }}" selected>{{ auth()->user()->name ?? 'Guardia activo' }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label>Descripción *</label>
                            <div class="mt-1.5">
                                <textarea name="descripcion" required rows="3" placeholder="Describa la situación ocurrida…">{{ old('descripcion') }}</textarea>
                            </div>
                        </div>

                        @if(!$esSalonero)
                            <div>
                                <label>Vehículo relacionado (opcional)</label>
                                <div class="mt-1.5">
                                    <select name="vehiculo_placa">
                                        <option value="">Sin vehículo relacionado</option>
                                        @foreach($vehiculosDentro as $v)
                                            <option value="{{ $v->placa_display }}">{{ $v->placa_display }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif

                        <div class="{{ $esSalonero ? 'md:col-span-2' : '' }}">
                            <label>Observaciones adicionales</label>
                            <div class="mt-1.5">
                                <textarea name="observaciones_adicionales" rows="2" placeholder="Información complementaria o acciones realizadas…">{{ old('observaciones_adicionales') }}</textarea>
                            </div>
                        </div>

                        <!-- Fotografía del incidente (comprimida automáticamente) -->
                        <div class="md:col-span-2 rounded-xl border border-[#dedbdd] bg-[#faf8f8] p-4 guardia-card">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-[#26262b]">Fotografía de respaldo (opcional)</p>
                                    <p class="mt-0.5 text-[11px] text-[#6c6c75]">Se comprime automáticamente a formato ligero para la base de datos e informe PDF.</p>
                                </div>
                                <span x-show="fotoKb !== null" x-cloak class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700" x-text="'Comprimida: ' + fotoKb + ' KB'"></span>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <label class="btn-secondary cursor-pointer !py-2">
                                    <svg class="h-4 w-4 text-[#e30262]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z" />
                                        <circle cx="12" cy="13" r="4" />
                                    </svg>
                                    Tomar foto
                                    <input
                                        type="file"
                                        accept="image/*"
                                        capture="environment"
                                        class="sr-only"
                                        @change="procesarFoto($event)"
                                    >
                                </label>

                                <label class="btn-secondary cursor-pointer !py-2">
                                    Elegir imagen
                                    <input
                                        type="file"
                                        name="foto_archivo"
                                        accept="image/*"
                                        class="sr-only"
                                        @change="procesarFoto($event)"
                                    >
                                </label>

                                <button
                                    type="button"
                                    x-show="fotoDataUrl !== ''"
                                    x-cloak
                                    @click="limpiarFoto()"
                                    class="btn-secondary !py-2 !text-red-600"
                                >
                                    Quitar foto
                                </button>
                            </div>

                            <p x-show="procesandoFoto" x-cloak class="mt-2 text-xs text-[#6c6c75]">Comprimiendo imagen…</p>
                            <div x-show="fotoDataUrl !== ''" x-cloak class="mt-3">
                                <img :src="fotoDataUrl" alt="Vista previa" class="max-h-48 rounded-lg border border-[#dedbdd] object-contain">
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end gap-3">
                        <button type="button" @click="showForm = false" class="btn-secondary">Cancelar</button>
                        <button type="submit" :disabled="procesandoFoto" class="btn-primary">
                            <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Guardar novedad
                        </button>
                    </div>
                </form>
            </x-guardia::card>
        @endif

        <!-- Filtros -->
        <x-guardia::card class="mb-5 p-4">
            <form method="GET" action="{{ route('guardia.novedades') }}" class="grid gap-3 sm:grid-cols-4">
                <input
                    type="date"
                    name="fecha"
                    value="{{ $filtros['fecha'] ?? '' }}"
                    aria-label="Filtrar novedades por fecha"
                >
                <select name="tipo" onchange="this.form.submit()">
                    <option value="Todos" @selected(($filtros['tipo'] ?? 'Todos') === 'Todos')>Todos</option>
                    @foreach($tiposNovedad as $t)
                        <option value="{{ $t }}" @selected(($filtros['tipo'] ?? 'Todos') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
                <select name="responsable" onchange="this.form.submit()">
                    <option value="Todos">Todos</option>
                    @foreach($guardias as $g)
                        <option value="{{ $g }}" @selected(($filtros['responsable'] ?? 'Todos') === $g)>{{ $g }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-secondary justify-center">Filtrar</button>
            </form>
        </x-guardia::card>

        <!-- Tarjetas de Novedades -->
        <div class="grid gap-4">
            @forelse($novedades as $n)
                @php
                    $fechaTexto = $n->fecha_registro->locale('es')->isoFormat('DD MMM YYYY');
                    $horaTexto = $n->fecha_registro->format('H:i');
                    $payload = [
                        'tipo' => $n->tipo,
                        'fecha_hora' => "{$fechaTexto} · {$horaTexto}",
                        'responsable' => $n->responsable,
                        'vehiculo' => $n->vehiculo_placa ?: 'No relacionado',
                        'descripcion' => $n->descripcion,
                        'extra' => $n->observaciones_adicionales,
                        'foto' => $n->foto_comprimida,
                    ];
                @endphp
                <x-guardia::card class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $n->tipo === 'Incidente' ? 'bg-red-100 text-red-600' : 'bg-[#fff5c5] text-[#907100]' }}">
                        @if($n->tipo === 'Incidente')
                            <svg class="h-[21px] w-[21px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                            </svg>
                        @else
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0" />
                            </svg>
                        @endif
                    </span>

                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-bold text-[#26262b]">{{ $n->tipo }}</h3>
                            <x-guardia::badge :tone="$n->tipo === 'Incidente' ? 'red' : 'gold'">
                                {{ $fechaTexto }} · {{ $horaTexto }}
                            </x-guardia::badge>
                            @if($n->foto_comprimida)
                                <x-guardia::badge tone="pink">Con foto</x-guardia::badge>
                            @endif
                        </div>
                        <p class="mt-2 text-sm leading-6 text-[#55555e]">{{ $n->descripcion }}</p>

                        @if($n->foto_comprimida)
                            <div class="mt-3">
                                <img
                                    src="{{ $n->foto_comprimida }}"
                                    alt="Foto de novedad"
                                    @click="detailItem = @js($payload)"
                                    class="h-24 w-auto cursor-pointer rounded-lg border border-[#dedbdd] object-cover transition hover:opacity-90"
                                >
                            </div>
                        @endif

                        <p class="mt-3 text-xs text-[#8c8c94]">
                            Registrado por <strong>{{ $n->responsable }}</strong>
                            @if($n->vehiculo_placa)
                                · Vehículo <strong>{{ $n->vehiculo_placa }}</strong>
                            @endif
                        </p>
                    </div>

                    <button type="button" @click="detailItem = @js($payload)" class="table-action shrink-0">
                        <svg class="h-[14px] w-[14px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        Detalle
                    </button>
                </x-guardia::card>
            @empty
                <x-guardia::card class="py-12 text-center text-sm text-[#6c6c75]">
                    No hay novedades registradas con los filtros seleccionados.
                </x-guardia::card>
            @endforelse
        </div>

        <!-- Modal Detalle Novedad -->
        <div x-show="detailItem !== null" x-cloak class="fixed inset-0 z-[65] grid place-items-center overflow-y-auto bg-black/60 p-4">
            <div class="guardia-modal-surface my-8 w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="detailItem = null">
                <div class="flex items-center justify-between bg-[#19191e] px-6 py-5 text-white">
                    <div>
                        <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Información registrada</p>
                        <h2 class="mt-1 text-lg font-bold" x-text="'Novedad · ' + (detailItem?.tipo || '')"></h2>
                    </div>
                    <button type="button" @click="detailItem = null" class="text-white/60 hover:text-white">
                        <svg class="h-[22px] w-[22px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="space-y-5 p-6" x-if="detailItem">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Fecha y hora</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.fecha_hora"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Responsable</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.responsable"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Tipo</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.tipo"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Vehículo</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.vehiculo"></p>
                        </div>
                    </div>
                    <div>
                        <p class="text-xs font-bold">Descripción detallada</p>
                        <p class="mt-2 text-sm leading-6 text-[#55555e]" x-text="detailItem.descripcion"></p>
                    </div>
                    <div x-show="detailItem.extra" class="rounded-lg bg-[#f6f4f4] p-4 text-sm text-[#6c6c75]" x-text="detailItem.extra"></div>
                    <div x-show="detailItem.foto" x-cloak>
                        <p class="text-xs font-bold mb-2">Fotografía adjunta</p>
                        <img :src="detailItem.foto" alt="Fotografía de novedad" class="max-h-96 w-full rounded-xl border border-[#dedbdd] object-contain bg-[#f6f4f4]">
                    </div>
                </div>
            </div>
        </div>

        @if($esSupervisor)
            <!-- Modal Vaciar Novedades (Supervisor / Admin) -->
            <div x-show="showLimpieza" x-cloak class="fixed inset-0 z-[75] grid place-items-center bg-black/60 p-4">
                <div class="guardia-modal-surface w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="showLimpieza = false">
                    <div class="flex items-center justify-between bg-[#19191e] px-5 py-4 text-white">
                        <div>
                            <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Mantenimiento de base de datos</p>
                            <h2 class="mt-0.5 text-base font-bold">Limpiar o vaciar novedades</h2>
                        </div>
                        <button type="button" @click="showLimpieza = false" class="text-white/60 hover:text-white">✕</button>
                    </div>
                    <form method="POST" action="{{ route('guardia.novedades.vaciar') }}" class="space-y-4 p-5" onsubmit="return confirm('¿Confirmar la limpieza seleccionada? Esta acción no se puede deshacer.');">
                        @csrf
                        <p class="text-xs leading-5 text-[#6c6c75]">
                            Las novedades y fotografías se acumulan en PostgreSQL. Elija qué desea limpiar:
                        </p>
                        <div class="space-y-2 text-xs">
                            <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#dedbdd] p-3">
                                <input type="radio" name="alcance" value="solo_fotos" checked class="mt-0.5">
                                <span>
                                    <strong class="block text-[#26262b]">Solo borrar fotos antiguas (&gt; 30 días)</strong>
                                    <span class="text-[#6c6c75]">Conserva todo el texto de las novedades y libera espacio de imágenes.</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#dedbdd] p-3">
                                <input type="radio" name="alcance" value="antiguos_30" class="mt-0.5">
                                <span>
                                    <strong class="block text-[#26262b]">Eliminar novedades mayores a 30 días</strong>
                                    <span class="text-[#6c6c75]">Borra texto y fotos de hace más de un mes.</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-red-200 bg-red-50/60 p-3">
                                <input type="radio" name="alcance" value="todas" class="mt-0.5">
                                <span>
                                    <strong class="block text-red-700">Vaciar todas las novedades</strong>
                                    <span class="text-red-600">Deja la bitácora de novedades completamente en cero.</span>
                                </span>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="showLimpieza = false" class="btn-secondary">Cancelar</button>
                            <button type="submit" class="btn-primary !bg-red-600 hover:!bg-red-700">Ejecutar limpieza</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
    <script>
        function novedadesPageApp() {
            return {
                showForm: false,
                showLimpieza: false,
                detailItem: null,
                fotoDataUrl: '',
                fotoKb: null,
                procesandoFoto: false,

                limpiarFoto() {
                    this.fotoDataUrl = '';
                    this.fotoKb = null;
                },

                async procesarFoto(event) {
                    const file = event.target.files?.[0];
                    if (!file) return;
                    this.procesandoFoto = true;

                    try {
                        const imgUrl = URL.createObjectURL(file);
                        const img = await new Promise((resolve, reject) => {
                            const image = new Image();
                            image.onload = () => resolve(image);
                            image.onerror = reject;
                            image.src = imgUrl;
                        });

                        const maxSide = 720;
                        let width = img.naturalWidth || img.width;
                        let height = img.naturalHeight || img.height;

                        if (width > maxSide || height > maxSide) {
                            const ratio = Math.min(maxSide / width, maxSide / height);
                            width = Math.max(1, Math.round(width * ratio));
                            height = Math.max(1, Math.round(height * ratio));
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, width, height);
                        ctx.drawImage(img, 0, 0, width, height);
                        URL.revokeObjectURL(imgUrl);

                        const compressed = canvas.toDataURL('image/jpeg', 0.60);
                        this.fotoDataUrl = compressed;
                        this.fotoKb = Math.round((compressed.length * 3) / 4 / 1024);
                    } catch (e) {
                        this.limpiarFoto();
                    } finally {
                        this.procesandoFoto = false;
                    }
                }
            };
        }
    </script>
    @endpush
</x-guardia::layout>
