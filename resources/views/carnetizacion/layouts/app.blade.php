<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50 dark:bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif Carnetización - SISCOE</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">

    <!-- Tailwind CSS CDN (Misma configuración que erp-layout) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        coe: {
                            DEFAULT: '#FF0066',
                            magenta: '#FF0066',
                            pink: '#FF0066',
                            hover: '#E6005C',
                            dark: '#18181B',
                            darker: '#121214',
                            surface: '#242426',
                            gold: '#EDD00A',
                            goldDark: '#CAAC08',
                            light: '#FFF0F5',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <!-- Estilos armonizados del módulo Carnetización -->
    <link rel="stylesheet" href="{{ asset('css/carnetizacion.css') }}?v={{ filemtime(public_path('css/carnetizacion.css')) }}">
    <script src="{{ asset('js/carnetizacion.js') }}?v={{ filemtime(public_path('js/carnetizacion.js')) }}" defer></script>

    <style>
        [x-cloak] { display: none !important; }
        @media print {
            aside, header, .no-print, .no-imprimir { display: none !important; }
            body, main { background: white !important; padding: 0 !important; margin: 0 !important; }
            .lg\:pl-64 { padding-left: 0 !important; }
        }
    </style>
</head>
<body class="h-full font-sans antialiased text-slate-800 dark:text-slate-100 flex" x-data="{ sidebarOpen: false }">

    <!-- Mobile Backdrop Overlay -->
    <div
        x-show="sidebarOpen"
        @click="sidebarOpen = false"
        x-cloak
        class="fixed inset-0 z-40 bg-slate-950/70 backdrop-blur-sm lg:hidden transition-opacity"
    ></div>

    <!-- Sidebar estilo ERP SISCOE -->
    <aside
        class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 border-r border-slate-800 flex flex-col justify-between transition-transform duration-200 ease-in-out lg:translate-x-0"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    >
        <div>
            <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800 bg-slate-950/60">
                <a href="{{ route('carnetizacion.inicio') }}" class="flex items-center gap-3 truncate">
                    <img src="{{ asset('images/logo-coe.jpg') }}" alt="Logo COE" class="h-10 w-10 rounded-xl object-cover shadow-lg border border-[#FF0066]/60 flex-shrink-0">
                    <div class="truncate">
                        <span class="block text-sm font-black tracking-wider text-white">SISCOE <span class="text-[#FF0066] font-bold">ERP</span></span>
                        <span class="block text-[10px] font-bold tracking-wider uppercase text-[#EDD00A] truncate">Carnetización COE</span>
                    </div>
                </a>

                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 focus:outline-none"
                    aria-label="Cerrar Menú Lateral"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="p-4 space-y-1 overflow-y-auto max-h-[calc(100vh-140px)]" aria-label="Menú Carnetización">
                <div class="pt-1 pb-1">
                    <span class="px-3.5 text-[10px] font-bold uppercase tracking-widest text-slate-500">Carnetización</span>
                </div>

                @foreach ($menu ?? [] as $item)
                    <a href="{{ $item['url'] }}"
                       class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all {{ $item['activo'] ? 'bg-[#FF0066] text-white shadow-md shadow-[#FF0066]/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <span>{{ $item['texto'] }}</span>
                        @if ($item['insignia'])
                            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ $item['activo'] ? 'bg-white text-[#FF0066]' : 'bg-[#FF0066] text-white' }}">
                                {{ number_format($item['insignia'], 0, ',', '.') }}
                            </span>
                        @endif
                    </a>
                @endforeach

                <div class="pt-4 pb-1">
                    <span class="px-3.5 text-[10px] font-bold uppercase tracking-widest text-slate-500">ERP Principal</span>
                </div>

                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-400 hover:text-white hover:bg-slate-800/60 transition-all">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Volver al ERP</span>
                </a>
            </nav>
        </div>

        <div class="p-4 border-t border-slate-800 bg-slate-950/30 flex items-center justify-between">
            <div class="flex items-center gap-3 truncate">
                <div class="h-9 w-9 rounded-xl bg-gradient-to-tr from-[#FF0066] to-[#C91459] text-white font-bold flex items-center justify-center text-xs shadow-md shadow-[#FF0066]/20 flex-shrink-0">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="truncate">
                    <span class="block text-xs font-bold text-white truncate">{{ auth()->user()->name ?? 'Usuario' }}</span>
                    <span class="block text-[10px] font-semibold text-[#EDD00A] uppercase tracking-wider">{{ auth()->user()->rol ?? 'INVITADO' }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-500 rounded-lg hover:bg-slate-800 transition-colors" title="Cerrar Sesión">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col pl-0 lg:pl-64 min-h-screen w-full min-w-0 transition-all duration-200">
        @include('organisms.layout.erp-topbar', ['title' => View::hasSection('title') ? View::getSection('title') . ' · Carnetización' : 'Carnetización COE'])

        <div class="px-6 pt-4">
            @if (session('exito'))
                @include('atoms.alert', ['type' => 'success', 'title' => 'Operación Exitosa', 'slot' => session('exito')])
            @endif

            @if (session('error'))
                @include('atoms.alert', ['type' => 'error', 'title' => 'Error', 'slot' => session('error')])
            @endif

            @if ($errors->any() && ! View::hasSection('sin-resumen-errores'))
                <div class="mb-3">
                    @include('atoms.alert', [
                        'type' => 'error',
                        'title' => 'Por favor verifique los siguientes errores:',
                        'slot' => 'Revise ' . ($errors->count() === 1 ? 'el campo marcado' : 'los ' . $errors->count() . ' campos marcados') . ' más abajo.'
                    ])
                </div>
            @endif
        </div>

        <main class="flex-1 p-6 carnetizacion-scope" id="contenido">
            @yield('content')
        </main>
    </div>

</body>
</html>
