@props(['title' => 'Garaje · Guardia'])

@php
    $user = auth()->user()?->fresh(['guardiaTurno']) ?? auth()->user();
    $nombreUsuario = $user?->name ?? 'Guardia COE';
    $partesNombre = preg_split('/\s+/', trim($nombreUsuario)) ?: ['G'];
    $iniciales = strtoupper(
        count($partesNombre) >= 2
            ? mb_substr($partesNombre[0], 0, 1) . mb_substr($partesNombre[1], 0, 1)
            : mb_substr($nombreUsuario, 0, 2)
    );

    $horaActual = now()->hour;
    $codigoTurnoActual = $horaActual >= 7 && $horaActual < 15
        ? 'MANANA'
        : ($horaActual >= 15 && $horaActual < 23 ? 'TARDE' : 'NOCHE');
    $turnoHorario = $horaActual >= 7 && $horaActual < 15
        ? '07:00 – 15:00'
        : ($horaActual >= 15 && $horaActual < 23 ? '15:00 – 23:00' : '23:00 – 07:00');

    $turnoEnCurso = \Illuminate\Support\Facades\Schema::hasTable('guardia_turnos')
        ? \App\Models\GuardiaTurno::with('usuario')->where('codigo', $codigoTurnoActual)->first()
        : null;

    $nombreEnCurso = $turnoEnCurso?->usuario?->name ?? $turnoEnCurso?->guardia_asignado;
    $turnoAsignadoUsuario = $user?->guardiaTurno;
    $estadoHorario = $user?->estadoHorarioGuardia() ?? ['en_horario' => true, 'mensaje' => null, 'horario' => null];
    $enHorarioGuardia = (bool) ($estadoHorario['en_horario'] ?? true);

    $perfilTurnoTexto = match (true) {
        $user && $user->isSecretaria() => 'Secretaría COE',
        $user && $user->isGuardiaSalonero() => 'Turno Salonero · 08:30 – 17:30',
        $user && $user->rol === 'GUARDIA' => ($turnoAsignadoUsuario ? "{$turnoAsignadoUsuario->nombre} · {$turnoAsignadoUsuario->horario}" : 'Sin turno asignado'),
        $user && $user->isSupervisorGuardia() => 'Supervisor de Guardia',
        default => "Turno actual · {$turnoHorario}",
    };

    $fechaHoyTexto = now()->locale('es')->isoFormat('DD MMM YYYY');

    $navItems = [];

    if ($user && $user->isSecretaria()) {
        $navItems[] = ['route' => 'guardia.eventos.index', 'match' => 'guardia.eventos*', 'label' => 'Cronograma de eventos', 'icon' => 'calendar'];
    } elseif ($user && $user->isGuardiaSalonero()) {
        $navItems[] = ['route' => 'guardia.novedades', 'match' => 'guardia.novedades*', 'label' => 'Novedades', 'icon' => 'bell'];
        $navItems[] = ['route' => 'guardia.turnos', 'match' => 'guardia.turnos*', 'label' => 'Turnos e informes', 'icon' => 'users'];
    } else {
        $navItems[] = ['route' => 'guardia.index', 'match' => 'guardia.index', 'label' => 'Panel principal', 'icon' => 'bar-chart'];

        if ($user && $user->puedeRegistrarIngresosGuardia()) {
            $navItems[] = [
                'route' => 'guardia.control',
                'match' => 'guardia.control*|guardia.ingreso*|guardia.salida*',
                'label' => 'Ingresos y salidas',
                'icon' => 'log-in',
            ];
        } else {
            $navItems[] = [
                'route' => 'guardia.dentro',
                'match' => 'guardia.dentro*',
                'label' => 'En sitio',
                'icon' => 'parking',
            ];
        }

        $navItems[] = ['route' => 'guardia.historial', 'match' => 'guardia.historial*', 'label' => 'Historial', 'icon' => 'history'];
        $navItems[] = ['route' => 'guardia.gestion', 'match' => 'guardia.gestion*', 'label' => 'Gestión de vehículos', 'icon' => 'car'];
        $navItems[] = ['route' => 'guardia.novedades', 'match' => 'guardia.novedades*', 'label' => 'Novedades', 'icon' => 'bell'];
        $navItems[] = ['route' => 'guardia.turnos', 'match' => 'guardia.turnos*', 'label' => 'Turnos e informes', 'icon' => 'users'];

        if ($user && ($user->puedeGestionarGuardia() || $user->isSecretaria())) {
            $navItems[] = [
                'route' => 'guardia.eventos.index',
                'match' => 'guardia.eventos*',
                'label' => 'Eventos COE',
                'icon' => 'calendar',
            ];
        }

        if ($user && $user->puedeGestionarGuardia()) {
            $navItems[] = [
                'route' => 'guardia.usuarios.index',
                'match' => 'guardia.usuarios*',
                'label' => 'Usuarios de Guardia',
                'icon' => 'shield-users',
            ];
        }
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - Garaje · Guardia COE</title>

    <script>
        (function () {
            try {
                if (localStorage.getItem('guardia_theme') === 'dark') {
                    document.documentElement.classList.add('guardia-dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"DM Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }

        * {
            scrollbar-width: thin;
            scrollbar-color: #adadad transparent;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            background: #f6f4f4;
            color: #26262b;
            font-family: "DM Sans", ui-sans-serif, system-ui, sans-serif;
            transition: background-color 0.2s, color 0.2s;
        }

        .guardia-form label {
            display: block;
            color: #55555e;
            font-size: 12px;
            font-weight: 600;
        }

        .guardia-form input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not(.sr-only),
        .guardia-form select,
        .guardia-form textarea {
            width: 100%;
            border: 1px solid #dedbdd;
            border-radius: 9px;
            background: #fff;
            padding: 10px 12px;
            color: #26262b;
            font-size: 13px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s, color 0.2s;
        }

        .guardia-form input::placeholder,
        .guardia-form textarea::placeholder {
            color: #a6a3a5;
        }

        .guardia-form input:focus,
        .guardia-form select:focus,
        .guardia-form textarea:focus {
            border-color: #e30262;
            box-shadow: 0 0 0 3px rgba(227, 2, 98, 0.09);
        }

        .guardia-form input:disabled,
        .guardia-form select:disabled {
            background: #f3f1f2;
            color: #77777f;
        }

        .guardia-table table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;
            font-size: 12px;
        }

        .guardia-table th {
            background: #faf8f8;
            padding: 11px 18px;
            color: #77777f;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-align: left;
            text-transform: uppercase;
        }

        .guardia-table td {
            border-top: 1px solid #ece9ea;
            padding: 13px 18px;
            color: #45454d;
        }

        .guardia-table td small {
            display: block;
            margin-top: 2px;
            color: #8c8c94;
            font-size: 9px;
        }

        .guardia-table tbody tr {
            transition: background-color 0.15s;
        }

        .guardia-table tbody tr:hover {
            background: #fdfbfb;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 9px;
            background: #e30262;
            padding: 10px 16px;
            color: white;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 0 5px 14px rgba(227, 2, 98, 0.14);
            transition: background-color 0.2s, transform 0.15s;
        }

        .btn-primary:hover {
            background: #b5014d;
        }

        .btn-primary:active {
            transform: translateY(1px);
        }

        .btn-primary:disabled {
            cursor: not-allowed;
            opacity: 0.6;
        }

        .btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: 1px solid #d9d6d7;
            border-radius: 9px;
            background: white;
            padding: 9px 15px;
            color: #45454d;
            font-size: 12px;
            font-weight: 700;
            transition: background-color 0.2s, border-color 0.2s, color 0.2s;
        }

        .btn-secondary:hover {
            background: #f6f4f4;
        }

        .btn-secondary:disabled {
            cursor: not-allowed;
            opacity: 0.6;
        }

        .text-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #e30262;
            font-size: 11px;
            font-weight: 700;
        }

        .text-link:hover {
            color: #b5014d;
        }

        .input-icon {
            position: relative;
            border-radius: 9px;
        }

        .input-icon > svg {
            position: absolute;
            top: 50%;
            left: 12px;
            z-index: 1;
            transform: translateY(-50%);
            color: #8c8c94;
            pointer-events: none;
        }

        .input-icon > input {
            padding-left: 38px !important;
        }

        .choice-card {
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid #dedbdd;
            border-radius: 12px;
            padding: 14px;
            color: #6c6c75;
            text-align: left;
            transition: all 0.2s;
            background: #fff;
        }

        .choice-card:hover,
        .choice-card.active {
            border-color: #e30262;
            background: #fff8fb;
            color: #e30262;
        }

        .choice-card span {
            display: flex;
            flex-direction: column;
        }

        .choice-card strong {
            color: #26262b;
            font-size: 12px;
        }

        .choice-card small {
            margin-top: 2px;
            color: #8c8c94;
            font-size: 10px;
        }

        .table-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid #e3dfe1;
            border-radius: 7px;
            padding: 6px 9px;
            color: #e30262;
            background: #fff;
            font-size: 10px;
            font-weight: 700;
            transition: all 0.2s;
        }

        .table-action:hover {
            border-color: #e30262;
            background: #fde8f1;
        }

        /* ================= MODO OSCURO SIRECOE ================= */
        html.guardia-dark body {
            background: #0b0b0d;
            color: #f5f5f7;
        }

        html.guardia-dark header.guardia-header {
            background: rgba(18, 18, 22, 0.95);
            border-color: #2b2b34;
        }

        html.guardia-dark .guardia-card,
        html.guardia-dark .guardia-modal-surface {
            background: #18181d !important;
            border-color: #2b2b34 !important;
            color: #f5f5f7 !important;
        }

        html.guardia-dark .guardia-form label {
            color: #d4d4d8;
        }

        html.guardia-dark .guardia-form input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not(.sr-only),
        html.guardia-dark .guardia-form select,
        html.guardia-dark .guardia-form textarea {
            background: #121216;
            border-color: #2f2f38;
            color: #f5f5f7;
            color-scheme: dark;
        }

        html.guardia-dark .guardia-form input::placeholder,
        html.guardia-dark .guardia-form textarea::placeholder {
            color: #71717a;
        }

        html.guardia-dark .guardia-form input:disabled,
        html.guardia-dark .guardia-form select:disabled {
            background: #141418;
            color: #71717a;
        }

        html.guardia-dark .guardia-form select option,
        html.guardia-dark .guardia-form select optgroup {
            background: #18181d;
            color: #f5f5f7;
        }

        html.guardia-dark .guardia-form select optgroup {
            color: #e30262;
            font-weight: 700;
        }

        html.guardia-dark .guardia-table th {
            background: #141418;
            color: #a1a1aa;
        }

        html.guardia-dark .guardia-table td {
            border-top-color: #26262e;
            color: #e4e4e7;
        }

        html.guardia-dark .guardia-table tbody tr:hover {
            background: #1f1f27;
        }

        html.guardia-dark .btn-secondary {
            background: #1f1f26;
            border-color: #32323d;
            color: #e4e4e7;
        }

        html.guardia-dark .btn-secondary:hover {
            background: #272730;
        }

        html.guardia-dark .choice-card {
            background: #141418;
            border-color: #2f2f38;
            color: #a1a1aa;
        }

        html.guardia-dark .choice-card strong {
            color: #f5f5f7;
        }

        html.guardia-dark .choice-card:hover,
        html.guardia-dark .choice-card.active {
            border-color: #e30262;
            background: rgba(227, 2, 98, 0.14);
            color: #ff4d94;
        }

        html.guardia-dark .table-action {
            background: #1f1f26;
            border-color: #32323d;
            color: #ff4d94;
        }

        html.guardia-dark .table-action:hover {
            background: rgba(227, 2, 98, 0.18);
            border-color: #e30262;
        }

        html.guardia-dark .text-\[\#17171b\],
        html.guardia-dark .text-\[\#26262b\] {
            color: #f5f5f7 !important;
        }

        html.guardia-dark .text-\[\#6c6c75\],
        html.guardia-dark .text-\[\#55555e\] {
            color: #a1a1aa !important;
        }

        html.guardia-dark .border-\[\#ece9ea\],
        html.guardia-dark .border-\[\#e3e0e1\],
        html.guardia-dark .border-\[\#e1dfe0\],
        html.guardia-dark .border-\[\#dedbdd\] {
            border-color: #2b2b34 !important;
        }

        html.guardia-dark .divide-\[\#ece9ea\] > :not([hidden]) ~ :not([hidden]) {
            border-color: #2b2b34 !important;
        }

        html.guardia-dark .bg-\[\#f6f4f4\],
        html.guardia-dark .bg-\[\#faf8f8\],
        html.guardia-dark .bg-\[\#e9e6e7\],
        html.guardia-dark .bg-white {
            background-color: #18181d !important;
        }

        html.guardia-dark .bg-\[\#eeeef0\] {
            background-color: #272730 !important;
            color: #d4d4d8 !important;
        }

        @media (max-width: 640px) {
            .guardia-table th,
            .guardia-table td {
                padding-right: 14px;
                padding-left: 14px;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-[#f6f4f4] text-[#26262b]" x-data="{
    sidebarOpen: false,
    passwordModal: @js($errors->hasAny(['current_password', 'password'])),
    darkMode: document.documentElement.classList.contains('guardia-dark'),
    nowTime: '',
    todayLabel: '',
    toastMessage: @js(session('guardia_toast', '')),
    syncClock() {
        const d = new Date();
        this.nowTime = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        try {
            this.todayLabel = new Intl.DateTimeFormat('es-BO', { day: '2-digit', month: 'short', year: 'numeric' }).format(d);
        } catch (e) {
            this.todayLabel = @js($fechaHoyTexto);
        }
    },
    toggleTheme() {
        this.darkMode = !this.darkMode;
        document.documentElement.classList.toggle('guardia-dark', this.darkMode);
        try {
            localStorage.setItem('guardia_theme', this.darkMode ? 'dark' : 'light');
        } catch (e) {}
    }
}" x-init="
    syncClock();
    setInterval(() => syncClock(), 1000);
    if (toastMessage) {
        setTimeout(() => toastMessage = '', 3500);
    }
">

    <!-- Backdrop móvil -->
    <div
        x-show="sidebarOpen"
        x-cloak
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-black/55 lg:hidden"
    ></div>

    <!-- Sidebar -->
    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-[260px] flex-col bg-[#19191e] text-white transition-transform duration-300 lg:translate-x-0"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    >
        <div class="flex h-[82px] items-center gap-3 border-b border-white/10 px-5">
            <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#e30262]">
                <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-[.2em] text-[#fcc803]">
                    Círculo de Oficiales
                </p>
                <p class="mt-0.5 text-base font-bold">SIRECOE · Guardia</p>
            </div>
            <button type="button" class="ml-auto text-white/60 lg:hidden" @click="sidebarOpen = false" aria-label="Cerrar menú">
                <svg class="h-[22px] w-[22px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="px-4 pt-5 text-[10px] font-semibold uppercase tracking-[.18em] text-white/35">
            Operaciones
        </div>

        <nav class="mt-2 flex-1 space-y-1 overflow-y-auto px-3">
            @foreach($navItems as $item)
                @php
                    $patterns = explode('|', $item['match']);
                    $isActive = request()->routeIs(...$patterns);
                @endphp
                <a
                    href="{{ route($item['route']) }}"
                    class="group flex w-full items-center gap-3 rounded-lg px-3.5 py-3 text-left text-[13px] font-medium transition {{ $isActive ? 'bg-[#e30262] text-white shadow-lg shadow-[#e30262]/15' : 'text-white/65 hover:bg-white/[.06] hover:text-white' }}"
                >
                    @switch($item['icon'])
                        @case('bar-chart')
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isActive ? '2.3' : '1.9' }}">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M9 17V9m4 8V5m4 12v-4" />
                            </svg>
                            @break
                        @case('log-in')
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isActive ? '2.3' : '1.9' }}">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                            </svg>
                            @break
                        @case('parking')
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isActive ? '2.3' : '1.9' }}">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 16V8h3a2.5 2.5 0 010 5h-3" />
                            </svg>
                            @break
                        @case('history')
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isActive ? '2.3' : '1.9' }}">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 103-6.7L3 8m0-5v5h5m4-1v5l3 2" />
                            </svg>
                            @break
                        @case('car')
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isActive ? '2.3' : '1.9' }}">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M6 12l2-5h8l2 5M5 17a1 1 0 01-1-1v-3a1 1 0 011-1h14a1 1 0 011 1v3a1 1 0 01-1 1M7 17v2m10-2v2" />
                            </svg>
                            @break
                        @case('bell')
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isActive ? '2.3' : '1.9' }}">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0" />
                            </svg>
                            @break
                        @case('users')
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isActive ? '2.3' : '1.9' }}">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zm14 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />
                            </svg>
                            @break
                        @case('shield-users')
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isActive ? '2.3' : '1.9' }}">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            @break
                        @case('calendar')
                            <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isActive ? '2.3' : '1.9' }}">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                <line x1="16" y1="2" x2="16" y2="6" />
                                <line x1="8" y1="2" x2="8" y2="6" />
                                <line x1="3" y1="10" x2="21" y2="10" />
                            </svg>
                            @break
                    @endswitch
                    <span>{{ $item['label'] }}</span>
                    @if($isActive)
                        <svg class="ml-auto h-[15px] w-[15px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6" />
                        </svg>
                    @endif
                </a>
            @endforeach

            @if($user && $user->isAdmin())
                <div class="pt-4">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="flex w-full items-center gap-3 rounded-lg border border-white/10 px-3.5 py-2.5 text-left text-[12px] font-medium text-white/70 transition hover:bg-white/[.06] hover:text-white"
                    >
                        <svg class="h-4 w-4 text-[#fcc803]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12" />
                        </svg>
                        <span>Volver a SISCOE Admin</span>
                    </a>
                </div>
            @endif
        </nav>

        <div class="m-4 rounded-xl border border-white/10 bg-[#0b0b0d] p-3.5 space-y-2.5">
            <div class="flex items-center gap-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#fcc803] text-xs font-bold text-[#19191e]">
                    {{ $iniciales }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold text-white">{{ $nombreUsuario }}</p>
                    <p class="mt-0.5 text-[10px] text-white/45">{{ $perfilTurnoTexto }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button
                        type="submit"
                        title="Cerrar sesión"
                        class="rounded-lg p-1.5 text-white/50 transition hover:bg-white/10 hover:text-[#e30262]"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
            <button
                type="button"
                @click="passwordModal = true; sidebarOpen = false"
                class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-white/15 bg-white/[.04] px-2.5 py-1.5 text-[11px] font-semibold text-white/80 transition hover:bg-white/10 hover:text-white"
            >
                <svg class="h-3.5 w-3.5 text-[#fcc803]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0110 0v4" />
                </svg>
                Cambiar mi contraseña
            </button>
        </div>
    </aside>

    <!-- Main wrapper -->
    <div class="min-h-screen lg:pl-[260px]">
        <header class="guardia-header sticky top-0 z-30 flex h-[70px] items-center border-b border-[#e1dfe0] bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-9">
            <button
                type="button"
                @click="sidebarOpen = true"
                class="mr-3 grid h-10 w-10 place-items-center rounded-lg border border-[#e1dfe0] lg:hidden"
                aria-label="Abrir menú"
            >
                <svg class="h-[21px] w-[21px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <div class="hidden items-center gap-2 text-sm text-[#6c6c75] sm:flex">
                <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                    <line x1="16" y1="2" x2="16" y2="6" />
                    <line x1="8" y1="2" x2="8" y2="6" />
                    <line x1="3" y1="10" x2="21" y2="10" />
                </svg>
                <span class="capitalize" x-text="todayLabel || @js($fechaHoyTexto)">{{ $fechaHoyTexto }}</span>
            </div>

            <div class="ml-auto flex items-center gap-2.5 sm:gap-3">
                <!-- Toggle Modo Oscuro / Modo Claro (estilo SIRECOE) -->
                <button
                    type="button"
                    @click="toggleTheme()"
                    class="inline-flex items-center gap-1.5 rounded-full border border-[#fcc803]/70 bg-[#19191e] px-3 py-1.5 text-xs font-bold text-[#fcc803] transition hover:brightness-110"
                    :title="darkMode ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
                >
                    <svg x-show="darkMode" x-cloak class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <circle cx="12" cy="12" r="4" />
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                    </svg>
                    <svg x-show="!darkMode" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <span x-text="darkMode ? 'Modo claro' : 'Modo oscuro'">Modo oscuro</span>
                </button>

                <button
                    type="button"
                    @click="syncClock()"
                    class="flex items-center gap-2 rounded-lg bg-[#f6f4f4] px-3 py-2 text-sm font-semibold text-[#26262b]"
                    title="Hora del dispositivo"
                >
                    <svg class="h-4 w-4 text-[#e30262]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2" />
                    </svg>
                    <span x-text="nowTime || '{{ now()->format('H:i') }}'">{{ now()->format('H:i') }}</span>
                </button>
                <div class="hidden h-8 w-px bg-[#e1dfe0] sm:block"></div>
                <div class="hidden text-right sm:block">
                    <p class="text-xs font-semibold">{{ ($nombreEnCurso && $nombreEnCurso !== 'Por asignar') ? $nombreEnCurso : $nombreUsuario }}</p>
                    <p class="text-[10px] text-emerald-600">● {{ $turnoEnCurso?->nombre ?? 'En servicio' }} ({{ $turnoHorario }})</p>
                </div>
            </div>
        </header>

        <main class="guardia-form guardia-table mx-auto max-w-[1500px] px-4 py-6 sm:px-6 md:py-8 lg:px-9">
            @if(($estadoHorario['prorroga_activa'] ?? false) && !empty($estadoHorario['prorroga_hasta']))
                <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm font-medium text-emerald-900">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <p class="font-bold">Prórroga de relevo activa · Hasta las {{ $estadoHorario['prorroga_hasta'] }}</p>
                        <p class="mt-0.5 text-xs">El Supervisor de Guardia extendió tu tiempo de turno por retraso del relevo. Puedes seguir registrando ingresos, salidas y novedades normalmente.</p>
                    </div>
                </div>
            @endif

            @if(! $enHorarioGuardia && $estadoHorario['mensaje'] && !($user && $user->isSecretaria()))
                <div class="mb-5 flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm font-medium text-amber-900">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <p class="font-bold">Modo solo lectura · Fuera de horario</p>
                        <p class="mt-0.5 text-xs">{{ $estadoHorario['mensaje'] }}</p>
                    </div>
                </div>
            @endif

            @if(session('guardia_error'))
                <div class="mb-5 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-semibold text-red-700">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <span>{{ session('guardia_error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="font-bold">Verifique los siguientes campos:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    <!-- Toast de confirmación -->
    <div
        x-show="toastMessage !== ''"
        x-cloak
        x-transition
        class="fixed bottom-6 right-4 z-[70] flex max-w-sm items-center gap-3 rounded-xl bg-[#19191e] px-4 py-3.5 text-sm font-medium text-white shadow-2xl"
    >
        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-emerald-500">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </span>
        <span x-text="toastMessage"></span>
    </div>

    <!-- Modal Cambiar Mi Contraseña -->
    <div x-show="passwordModal" x-cloak class="fixed inset-0 z-[80] grid place-items-center bg-black/60 p-4">
        <div class="guardia-modal-surface w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="passwordModal = false">
            <div class="flex items-center justify-between bg-[#19191e] px-5 py-4 text-white">
                <div>
                    <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Seguridad de cuenta</p>
                    <h2 class="mt-0.5 text-base font-bold">Cambiar mi contraseña</h2>
                </div>
                <button type="button" @click="passwordModal = false" class="text-white/60 hover:text-white">✕</button>
            </div>
            <form method="POST" action="{{ route('guardia.mi-contrasena') }}" class="guardia-form space-y-4 p-5">
                @csrf
                <div>
                    <label>Contraseña actual *</label>
                    <div class="mt-1.5">
                        <input type="password" name="current_password" required placeholder="Ingresa tu contraseña actual">
                    </div>
                </div>
                <div>
                    <label>Nueva contraseña *</label>
                    <div class="mt-1.5">
                        <input type="password" name="password" required minlength="6" placeholder="Mínimo 6 caracteres">
                    </div>
                </div>
                <div>
                    <label>Confirmar nueva contraseña *</label>
                    <div class="mt-1.5">
                        <input type="password" name="password_confirmation" required minlength="6" placeholder="Repetir nueva contraseña">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="passwordModal = false" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Guardar contraseña</button>
                </div>
            </form>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
