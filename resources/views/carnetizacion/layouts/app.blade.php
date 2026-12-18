<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50 dark:bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif Carnetización - SISCOE</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">

    <!-- Tailwind CSS Local (Offline-Ready) -->
    <script src="{{ asset('vendor/tailwindcss.min.js') }}"></script>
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

    <!-- Alpine.js Local (Offline-Ready) -->
    <script defer src="{{ asset('vendor/alpine.min.js') }}"></script>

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

    <!-- Organismo único: Sidebar ERP SISCOE -->
    @include('organisms.layout.erp-sidebar')

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col pl-0 lg:pl-64 min-h-screen w-full min-w-0 transition-all duration-200">
        @include('organisms.layout.erp-topbar', ['title' => View::hasSection('title') ? View::getSection('title') . ' · Carnetización' : 'Carnetización COE'])

        <div class="no-print px-6 pt-4">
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
