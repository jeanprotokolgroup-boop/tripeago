<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TripeaGo — Resuelve en un toque')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <!-- Leaflet 1.9.4 + Soporte OpenStreetMap (Leaflet Control Geocoder / Nominatim + Capas OSM y Satélite Híbrido) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" crossorigin="">
    <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js" crossorigin=""></script>
    <script>
        window.tripeagoAttachMapLayers = function (map, options) {
            const opts = options || {};

            const satBase = L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                { maxZoom: 19, attribution: 'Imágenes &copy; Esri, Maxar' }
            );
            const satRoads = L.tileLayer(
                'https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}',
                { maxZoom: 19, opacity: 0.9 }
            );
            const satLabels = L.tileLayer(
                'https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
                { maxZoom: 19, opacity: 0.95 }
            );
            const satelliteHybrid = L.layerGroup([satBase, satRoads, satLabels]);

            const osmStandard = L.tileLayer(
                'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }
            );

            const osmHot = L.tileLayer(
                'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
                { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors, Tiles style by HOT' }
            );

            const voyager = L.tileLayer(
                'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
                { maxZoom: 20, subdomains: 'abcd', attribution: '&copy; OpenStreetMap &copy; CARTO' }
            );

            // Capa por defecto: Satélite Híbrido con soporte completo OpenStreetMap
            satelliteHybrid.addTo(map);

            L.control.layers(
                {
                    'Satélite Real (Híbrido)': satelliteHybrid,
                    'OpenStreetMap (Calles)': osmStandard,
                    'OpenStreetMap Detallado (HOT)': osmHot,
                    'Mapa Urbano HD (OSM/CARTO)': voyager
                },
                null,
                { position: 'topright', collapsed: false }
            ).addTo(map);

            // Escala métrica (km / m)
            L.control.scale({ metric: true, imperial: false, position: 'bottomright' }).addTo(map);

            // Buscador / Geocodificador oficial OpenStreetMap Nominatim (limitado a Venezuela)
            if (L.Control && L.Control.geocoder) {
                const geocoder = L.Control.geocoder({
                    position: 'topleft',
                    placeholder: 'Buscar calle o lugar en Venezuela (OSM)...',
                    errorMessage: 'No encontrado en OpenStreetMap.',
                    defaultMarkGeocode: !opts.onGeocode,
                    geocoder: L.Control.Geocoder.nominatim({
                        geocodingQueryParams: {
                            countrycodes: 've',
                            'accept-language': 'es'
                        }
                    })
                }).addTo(map);

                if (typeof opts.onGeocode === 'function') {
                    geocoder.on('markgeocode', function (e) {
                        opts.onGeocode(e.geocode);
                    });
                }
            }
        };
    </script>

    <!-- Socket.IO Client 4.8.4 (WSS directo hacia Node :3001) -->
    <script src="https://cdn.socket.io/4.8.4/socket.io.min.js" crossorigin="anonymous"></script>

    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    @endif

    <style>
        html { scroll-behavior: smooth; }
        body { font-family: "Inter", sans-serif; background-color: #FFF7EC; color: #343E43; }
        h1, h2, h3, .font-display, .font-headline, .font-title { font-family: "Manrope", sans-serif; }
        .material-symbols-outlined { display: inline-block; line-height: 1 !important; vertical-align: middle; }
    </style>
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-light-surface-ivory text-light-on-surface antialiased">
    @if (session('user'))
        @php
            $navUser = session('user');
            $role = $navUser['role'] ?? 'passenger';
            $initials = collect(explode(' ', trim($navUser['full_name'] ?? 'TG')))
                ->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
        @endphp

        <!-- Barra superior Figma en Rojo GoTrip -->
        <header class="bg-rojo-cta text-blanco shadow-sm sticky top-0 z-30">
            <div class="max-w-[1280px] mx-auto px-4 lg:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-4 lg:gap-6 min-w-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0">
                        <img src="/images/logo-tripeago.png" alt="TripeaGo" class="h-10 w-auto object-contain drop-shadow-xs">
                        @if ($role === 'admin')
                            <span class="font-headline font-bold text-base text-white whitespace-nowrap">Admin</span>
                        @elseif ($role === 'driver')
                            <span class="font-headline font-bold text-base text-white whitespace-nowrap">Modo Chofer</span>
                        @endif
                    </a>

                    <!-- Menú de opciones fiel a Figma por rol -->
                    <nav aria-label="Navegación principal" class="flex items-center gap-1 overflow-x-auto max-w-full pb-0.5 text-[13px] font-semibold">
                        @if ($role === 'passenger')
                            <a href="{{ route('passenger.dashboard') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('passenger.dashboard') ? 'bg-light-surface text-rojo-cta' : 'text-blanco hover:bg-error' }}">
                                <span class="material-symbols-outlined text-[18px]">explore</span>
                                <span>Inicio</span>
                            </a>
                            <a href="{{ route('passenger.history') }}#viajes"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('passenger.history') ? 'bg-light-surface text-rojo-cta' : 'text-blanco hover:bg-error' }}">
                                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                                <span>Mis viajes</span>
                            </a>
                            <a href="{{ route('passenger.history') }}#perfil"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors text-blanco hover:bg-error">
                                <span class="material-symbols-outlined text-[18px]">person</span>
                                <span>Perfil</span>
                            </a>
                        @elseif ($role === 'driver')
                            <a href="{{ route('driver.dashboard') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('driver.dashboard') ? 'bg-light-surface text-azul-caribe shadow-xs' : 'text-blanco hover:bg-error' }}">
                                <span class="material-symbols-outlined text-[18px] {{ request()->routeIs('driver.dashboard') ? 'text-rojo-cta' : '' }}">dashboard</span>
                                <span>Panel del Chofer</span>
                            </a>
                            <a href="{{ route('driver.data') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('driver.data') ? 'bg-light-surface text-azul-caribe shadow-xs' : 'text-blanco hover:bg-error' }}">
                                <span class="material-symbols-outlined text-[18px] {{ request()->routeIs('driver.data') ? 'text-rojo-cta' : '' }}">badge</span>
                                <span>Tus datos</span>
                            </a>
                            <a href="{{ route('driver.wallet') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('driver.wallet') ? 'bg-light-surface text-azul-caribe shadow-xs' : 'text-blanco hover:bg-error' }}">
                                <span class="material-symbols-outlined text-[18px] {{ request()->routeIs('driver.wallet') ? 'text-rojo-cta' : '' }}">account_balance_wallet</span>
                                <span>Billetera y Pago</span>
                            </a>
                        @elseif ($role === 'admin')
                            <a href="{{ route('admin.dashboard') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-light-surface text-rojo-cta' : 'text-blanco hover:bg-error' }}">
                                <span>Mapa en vivo</span>
                            </a>
                            <a href="{{ route('admin.panas') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('admin.panas') ? 'bg-light-surface text-rojo-cta' : 'text-blanco hover:bg-error' }}">
                                <span>Panas</span>
                            </a>
                            <a href="{{ route('admin.conductores') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('admin.conductores') ? 'bg-light-surface text-rojo-cta' : 'text-blanco hover:bg-error' }}">
                                <span>Conductores</span>
                            </a>
                            <a href="{{ route('admin.viajes') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('admin.viajes') ? 'bg-light-surface text-rojo-cta' : 'text-blanco hover:bg-error' }}">
                                <span>Viajes</span>
                            </a>
                            <a href="{{ route('admin.dashboard') }}#alertas"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap text-blanco hover:bg-error">
                                <span>Alertas</span>
                            </a>
                            <a href="{{ route('admin.reportes') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('admin.reportes') ? 'bg-light-surface text-rojo-cta' : 'text-blanco hover:bg-error' }}">
                                <span>Reportes</span>
                            </a>
                            <a href="{{ route('admin.administradores') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('admin.administradores') ? 'bg-light-surface text-rojo-cta' : 'text-blanco hover:bg-error' }}">
                                <span>Administradores</span>
                            </a>
                        @endif
                    </nav>
                </div>

                <!-- Controles derechos: ficha usuario + salir -->
                <div class="flex items-center gap-2.5 shrink-0">
                    @yield('header-extra')
                    <div class="hidden md:inline-flex items-center gap-2 px-3 py-1 rounded-full bg-light-surface text-azul-caribe">
                        @if (!empty($navUser['avatar_url']))
                            <img src="{{ $navUser['avatar_url'] }}" alt="{{ $navUser['full_name'] ?? 'Perfil' }}"
                                 class="w-6 h-6 rounded-full object-cover border border-aqua-splash shrink-0">
                        @else
                            <span class="w-6 h-6 rounded-full bg-aqua-soft text-aqua-deep text-[11px] font-extrabold inline-flex items-center justify-center">{{ $initials }}</span>
                        @endif
                        <span class="text-[13px] font-semibold max-w-[160px] truncate">{{ $navUser['full_name'] ?? $navUser['email'] }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-light-surface text-azul-caribe text-xs font-bold hover:bg-aqua-tint cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">logout</span>
                            <span>Salir</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>
    @endif

    <!-- Alertas flash -->
    @if (session('success') || session('error') || $errors->any())
        <div class="max-w-[1280px] w-full mx-auto px-4 lg:px-6 pt-4 space-y-2">
            @if (session('success'))
                <div class="rounded-2xl bg-aqua-tint border border-aqua-splash text-aqua-deep px-4 py-3 text-sm font-semibold flex items-center gap-2 shadow-xs">
                    <span class="material-symbols-outlined text-[20px]">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-2xl bg-amarillo-soft border border-rojo-gotrip text-error px-4 py-3 text-sm font-semibold flex items-center gap-2 shadow-xs">
                    <span class="material-symbols-outlined text-[20px]">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="rounded-2xl bg-amarillo-soft border border-rojo-gotrip text-error px-4 py-3 text-sm shadow-xs">
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-1 w-full">
        @yield('content')
    </main>

    @if (session('user') && (session('user.role') === 'passenger'))
        <!-- Barra inferior móvil fiel a Figma (solo móvil/tablet) -->
        <nav aria-label="Navegación móvil" class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-light-surface border-t border-light-outline-variant px-4 py-2 grid grid-cols-3 gap-2 shadow-lg">
            <a href="{{ route('passenger.dashboard') }}" class="flex flex-col items-center gap-0.5 py-1 rounded-xl {{ request()->routeIs('passenger.dashboard') ? 'text-rojo-cta bg-amarillo-soft/50' : 'text-light-on-surface-variant' }}">
                <span class="material-symbols-outlined text-[22px]">explore</span>
                <span class="text-[11px] font-semibold">Inicio</span>
            </a>
            <a href="{{ route('passenger.history') }}#viajes" class="flex flex-col items-center gap-0.5 py-1 rounded-xl {{ request()->routeIs('passenger.history') ? 'text-rojo-cta bg-amarillo-soft/50' : 'text-light-on-surface-variant' }}">
                <span class="material-symbols-outlined text-[22px]">receipt_long</span>
                <span class="text-[11px] font-semibold">Mis viajes</span>
            </a>
            <a href="{{ route('passenger.history') }}#perfil" class="flex flex-col items-center gap-0.5 py-1 rounded-xl text-light-on-surface-variant">
                <span class="material-symbols-outlined text-[22px]">person</span>
                <span class="text-[11px] font-semibold">Perfil</span>
            </a>
        </nav>
    @endif

    @stack('scripts')
</body>
</html>
