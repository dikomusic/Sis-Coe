<!-- Molécula: Barra de Filtros y Ordenamiento del Directorio de Alumnos -->
<form method="GET" action="{{ route('cajas.alumnos') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3.5 shadow-sm space-y-2.5">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2">
        <div class="sm:col-span-2 lg:col-span-3">
            <input
                type="text"
                name="search"
                value="{{ $buscar }}"
                placeholder="Buscar nombre, apellido, CI o celular..."
                class="w-full py-2 px-3 rounded-lg text-xs font-medium border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white focus:border-[#FF0066] focus:ring-1 focus:ring-[#FF0066]"
            >
        </div>

        <div class="lg:col-span-2">
            <select name="estado" onchange="this.form.submit()" class="w-full py-2 px-2.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white">
                <option value="TODOS" @selected($estado === 'TODOS')>Todos los estados</option>
                <option value="ACTIVOS" @selected($estado === 'ACTIVOS')>Activos hoy</option>
                <option value="VENCIDOS" @selected($estado === 'VENCIDOS')>Vencidos / Inactivos</option>
                <option value="ANULADOS" @selected($estado === 'ANULADOS')>Con anulaciones</option>
            </select>
        </div>

        <div class="lg:col-span-2">
            <select name="tipo" onchange="this.form.submit()" class="w-full py-2 px-2.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white">
                <option value="TODOS" @selected($tipo === 'TODOS')>Todas categorías</option>
                <option value="PARTICULAR" @selected($tipo === 'PARTICULAR')>Particulares</option>
                <option value="SOCIO" @selected($tipo === 'SOCIO')>Socios</option>
                <option value="BENEFICIARIO" @selected($tipo === 'BENEFICIARIO')>Beneficiarios</option>
            </select>
        </div>

        <div class="lg:col-span-2">
            <select name="disciplina" onchange="this.form.submit()" class="w-full py-2 px-2.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white">
                <option value="">Todas disciplinas</option>
                @foreach($disciplinasFiltro as $discNombre)
                    <option value="{{ $discNombre }}" @selected($disciplina === $discNombre)>{{ $discNombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <select name="orden" onchange="this.form.submit()" class="w-full py-2 px-2.5 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white" title="Ordenar listado">
                <option value="mas_activos" @selected($orden === 'mas_activos')>Orden: Más activos</option>
                <option value="alfabetico" @selected($orden === 'alfabetico')>Orden: A – Z</option>
                <option value="recientes" @selected($orden === 'recientes')>Orden: Más recientes</option>
                <option value="mas_inversion" @selected($orden === 'mas_inversion')>Orden: Mayor inversión</option>
            </select>
        </div>

        <div class="lg:col-span-1 flex items-center gap-1.5">
            <button type="submit" class="flex-1 py-2 px-2.5 rounded-lg text-xs font-bold bg-slate-900 hover:bg-slate-800 dark:bg-white dark:text-slate-900 text-white">
                Ir
            </button>
            @if($buscar !== '' || $tipo !== 'TODOS' || $estado !== 'TODOS' || $disciplina !== '' || $orden !== 'mas_activos')
                <a href="{{ route('cajas.alumnos') }}" class="py-2 px-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100" title="Limpiar filtros">
                    ✕
                </a>
            @endif
        </div>
    </div>

    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-2 border-t border-slate-100 dark:border-slate-800">
        <span>
            Mostrando <strong class="text-slate-900 dark:text-white">{{ $alumnos->count() }}</strong> de <strong class="text-slate-900 dark:text-white">{{ number_format($alumnos->total()) }}</strong> alumno(s)
        </span>
        <span class="hidden sm:inline text-slate-400">Clic en cualquier nombre para abrir su expediente completo</span>
    </div>
</form>
