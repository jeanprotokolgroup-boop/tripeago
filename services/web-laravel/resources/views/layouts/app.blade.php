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

        // Utilidades de seguimiento y simulación GPS exacto por calles reales (OSRM / OSM)
        window.tripeagoRouteUtils = (function () {
            const EARTH_R = 6371000;
            const toRad = (deg) => (deg * Math.PI) / 180;
            const toDeg = (rad) => (rad * 180) / Math.PI;

            function haversineMeters(a, b) {
                const dLat = toRad(b[0] - a[0]);
                const dLng = toRad(b[1] - a[1]);
                const lat1 = toRad(a[0]);
                const lat2 = toRad(b[0]);
                const s = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * (Math.sin(dLng / 2) ** 2);
                return 2 * EARTH_R * Math.asin(Math.min(1, Math.sqrt(s)));
            }

            function computeBearing(a, b) {
                const lat1 = toRad(a[0]);
                const lat2 = toRad(b[0]);
                const dLng = toRad(b[1] - a[1]);
                const y = Math.sin(dLng) * Math.cos(lat2);
                const x = Math.cos(lat1) * Math.sin(lat2) - Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLng);
                return Math.round((toDeg(Math.atan2(y, x)) + 360) % 360);
            }

            function totalLengthMeters(polyline) {
                let sum = 0;
                for (let i = 0; i < polyline.length - 1; i++) {
                    sum += haversineMeters(polyline[i], polyline[i + 1]);
                }
                return sum;
            }

            // Remuestrea una polilínea de calles conservando esquinas y curvas con pasos uniformes
            function resamplePolyline(polyline, stepMeters = 60) {
                if (!Array.isArray(polyline) || polyline.length < 2) return polyline || [];
                const out = [polyline[0]];
                for (let i = 0; i < polyline.length - 1; i++) {
                    const a = polyline[i];
                    const b = polyline[i + 1];
                    const segLen = haversineMeters(a, b);
                    if (segLen > stepMeters) {
                        const steps = Math.ceil(segLen / stepMeters);
                        for (let s = 1; s < steps; s++) {
                            const t = s / steps;
                            out.push([
                                Number((a[0] + (b[0] - a[0]) * t).toFixed(6)),
                                Number((a[1] + (b[1] - a[1]) * t).toFixed(6)),
                            ]);
                        }
                    }
                    out.push(b);
                }
                return out;
            }

            // Proyecta un punto GPS sobre el segmento de calle más cercano
            function projectOntoPolyline(lat, lng, polyline) {
                if (!Array.isArray(polyline) || polyline.length < 2) {
                    return { point: [lat, lng], segmentIndex: 0, distanceMeters: 0, progressRatio: 0 };
                }
                const cosLat = Math.cos(toRad(lat));
                let bestDist = Infinity;
                let bestPoint = polyline[0];
                let bestSeg = 0;
                let bestCum = 0;
                let cumBefore = 0;
                const total = Math.max(1, totalLengthMeters(polyline));

                for (let i = 0; i < polyline.length - 1; i++) {
                    const a = polyline[i];
                    const b = polyline[i + 1];
                    const ax = a[1] * cosLat, ay = a[0];
                    const bx = b[1] * cosLat, by = b[0];
                    const px = lng * cosLat, py = lat;
                    const dx = bx - ax, dy = by - ay;
                    const lenSq = dx * dx + dy * dy;
                    let t = lenSq > 0 ? ((px - ax) * dx + (py - ay) * dy) / lenSq : 0;
                    t = Math.max(0, Math.min(1, t));
                    const proj = [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t];
                    const d = haversineMeters([lat, lng], proj);
                    const segLen = haversineMeters(a, b);
                    if (d < bestDist) {
                        bestDist = d;
                        bestPoint = proj;
                        bestSeg = i;
                        bestCum = cumBefore + segLen * t;
                    }
                    cumBefore += segLen;
                }
                return {
                    point: bestPoint,
                    segmentIndex: bestSeg,
                    distanceMeters: bestDist,
                    progressRatio: Math.max(0, Math.min(1, bestCum / total)),
                };
            }

            function slicePolylineUpTo(polyline, proj) {
                if (!Array.isArray(polyline) || polyline.length < 2) return polyline || [];
                const idx = Math.max(0, Math.min(polyline.length - 2, proj.segmentIndex || 0));
                const slice = polyline.slice(0, idx + 1);
                slice.push(proj.point);
                return slice;
            }

            function slicePolylineBetween(polyline, fromProj, toProj) {
                if (!Array.isArray(polyline) || polyline.length < 2 || !fromProj || !toProj) {
                    return toProj ? [toProj.point] : [];
                }
                if (toProj.progressRatio < fromProj.progressRatio) {
                    return [fromProj.point, toProj.point];
                }
                const pts = [fromProj.point];
                const startIdx = (fromProj.segmentIndex || 0) + 1;
                const endIdx = toProj.segmentIndex || 0;
                for (let i = startIdx; i <= endIdx && i < polyline.length; i++) {
                    pts.push(polyline[i]);
                }
                pts.push(toProj.point);
                return pts;
            }

            const animMap = new WeakMap();
            function animateMarker(marker, points, durationMs = 1400) {
                if (!marker || !Array.isArray(points) || points.length === 0) return;
                if (animMap.has(marker)) {
                    cancelAnimationFrame(animMap.get(marker));
                }
                if (points.length === 1) {
                    marker.setLatLng(points[0]);
                    return;
                }
                const cum = [0];
                let total = 0;
                for (let i = 0; i < points.length - 1; i++) {
                    total += haversineMeters(points[i], points[i + 1]);
                    cum.push(total);
                }
                if (total < 1) {
                    marker.setLatLng(points[points.length - 1]);
                    return;
                }
                const start = performance.now();
                function frame(now) {
                    const p = Math.min(1, (now - start) / durationMs);
                    const targetDist = total * p;
                    let i = 0;
                    while (i < cum.length - 2 && cum[i + 1] < targetDist) i++;
                    const segDist = Math.max(0.001, cum[i + 1] - cum[i]);
                    const localT = Math.max(0, Math.min(1, (targetDist - cum[i]) / segDist));
                    const a = points[i], b = points[i + 1];
                    marker.setLatLng([a[0] + (b[0] - a[0]) * localT, a[1] + (b[1] - a[1]) * localT]);
                    if (p < 1) {
                        animMap.set(marker, requestAnimationFrame(frame));
                    } else {
                        animMap.delete(marker);
                    }
                }
                animMap.set(marker, requestAnimationFrame(frame));
            }

            async function ensureStreetPolyline(initialPolyline, oLat, oLng, dLat, dLng) {
                if (Array.isArray(initialPolyline) && initialPolyline.length >= 3) {
                    return initialPolyline;
                }
                const coords = `${oLng},${oLat};${dLng},${dLat}`;
                const endpoints = [
                    `https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson`,
                    `https://routing.openstreetmap.de/routed-car/route/v1/driving/${coords}?overview=full&geometries=geojson`,
                ];
                for (const url of endpoints) {
                    try {
                        const ctrl = new AbortController();
                        const timer = setTimeout(() => ctrl.abort(), 5000);
                        const resp = await fetch(url, { signal: ctrl.signal });
                        clearTimeout(timer);
                        if (!resp.ok) continue;
                        const data = await resp.json();
                        const rawCoords = data?.routes?.[0]?.geometry?.coordinates;
                        if (Array.isArray(rawCoords) && rawCoords.length >= 3) {
                            return rawCoords.map(c => [Number(c[1].toFixed(6)), Number(c[0].toFixed(6))]);
                        }
                    } catch {
                        // probar siguiente servidor
                    }
                }
                return Array.isArray(initialPolyline) && initialPolyline.length >= 2
                    ? initialPolyline
                    : [[oLat, oLng], [dLat, dLng]];
            }

            // Devuelve el punto exacto sobre las calles reales a `targetMeters` desde el inicio
            function pointAtDistance(polyline, targetMeters) {
                if (!Array.isArray(polyline) || polyline.length === 0) {
                    return { point: [0, 0], segmentIndex: 0, distanceMeters: 0, progressRatio: 0, heading: 0 };
                }
                if (polyline.length === 1) {
                    return { point: polyline[0], segmentIndex: 0, distanceMeters: 0, progressRatio: 1, heading: 0 };
                }
                const total = Math.max(1, totalLengthMeters(polyline));
                const clamped = Math.max(0, Math.min(total, Number(targetMeters) || 0));
                let acc = 0;

                for (let i = 0; i < polyline.length - 1; i++) {
                    const a = polyline[i];
                    const b = polyline[i + 1];
                    const segLen = haversineMeters(a, b);
                    if (acc + segLen >= clamped || i === polyline.length - 2) {
                        const localT = segLen > 0 ? Math.max(0, Math.min(1, (clamped - acc) / segLen)) : 0;
                        const pt = [
                            Number((a[0] + (b[0] - a[0]) * localT).toFixed(6)),
                            Number((a[1] + (b[1] - a[1]) * localT).toFixed(6)),
                        ];
                        return {
                            point: pt,
                            segmentIndex: i,
                            distanceMeters: clamped,
                            progressRatio: Math.max(0, Math.min(1, clamped / total)),
                            heading: computeBearing(a, b),
                        };
                    }
                    acc += segLen;
                }
                const last = polyline[polyline.length - 1];
                const prev = polyline[polyline.length - 2];
                return {
                    point: last,
                    segmentIndex: polyline.length - 2,
                    distanceMeters: total,
                    progressRatio: 1,
                    heading: computeBearing(prev, last),
                };
            }

            // Devuelve todos los vértices/curvas reales de calle entre startMeters y endMeters
            function slicePolylineBetweenDistances(polyline, startMeters, endMeters) {
                if (!Array.isArray(polyline) || polyline.length < 2) return polyline || [];
                const fromD = Math.max(0, Number(startMeters) || 0);
                const toD = Math.max(fromD, Number(endMeters) || 0);
                const startPt = pointAtDistance(polyline, fromD);
                const endPt = pointAtDistance(polyline, toD);
                const pts = [startPt.point];

                let acc = 0;
                for (let i = 0; i < polyline.length - 1; i++) {
                    acc += haversineMeters(polyline[i], polyline[i + 1]);
                    if (acc > fromD + 0.5 && acc < toD - 0.5) {
                        pts.push(polyline[i + 1]);
                    }
                }
                pts.push(endPt.point);
                return pts;
            }

            return {
                haversineMeters,
                totalLengthMeters,
                computeBearing,
                resamplePolyline,
                projectOntoPolyline,
                slicePolylineUpTo,
                slicePolylineBetween,
                pointAtDistance,
                slicePolylineBetweenDistances,
                animateMarker,
                ensureStreetPolyline,
            };
        })();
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
            <div class="max-w-[1280px] mx-auto px-3 sm:px-4 lg:px-6 py-2.5 sm:py-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                <a href="{{ route('dashboard') }}" class="order-1 flex items-center gap-2 shrink-0">
                    <img src="/images/logo-tripeago.png" alt="TripeaGo" class="h-8 sm:h-10 w-auto object-contain drop-shadow-xs">
                    @if ($role === 'admin')
                        <span class="font-headline font-bold text-sm sm:text-base text-white whitespace-nowrap">Admin</span>
                    @elseif ($role === 'driver')
                        <span class="font-headline font-bold text-sm sm:text-base text-white whitespace-nowrap">Modo Chofer</span>
                    @endif
                </a>

                <!-- Menú de opciones fiel a Figma por rol -->
                <nav aria-label="Navegación principal" class="order-3 lg:order-2 w-full lg:w-auto lg:flex-1 min-w-0 flex items-center gap-1 overflow-x-auto no-scrollbar pb-0.5 lg:pb-0 text-xs sm:text-[13px] font-semibold">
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
                            <a href="{{ route('admin.tarifas') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ request()->routeIs('admin.tarifas') ? 'bg-light-surface text-rojo-cta' : 'text-blanco hover:bg-error' }}">
                                <span>Tarifas</span>
                            </a>
                        @endif
                    </nav>

                <!-- Controles derechos: ficha usuario + salir -->
                <div class="order-2 lg:order-3 flex items-center gap-2 shrink-0">
                    @yield('header-extra')
                    <button type="button"
                            onclick="window.tripeagoOpenAvatarStudio({ mode: 'self' })"
                            title="Cambiar mi foto o avatar"
                            class="hidden md:inline-flex items-center gap-2 px-3 py-1 rounded-full bg-light-surface text-azul-caribe hover:bg-aqua-tint cursor-pointer transition">
                        @if (!empty($navUser['avatar_url']))
                            <img src="{{ $navUser['avatar_url'] }}" alt="{{ $navUser['full_name'] ?? 'Perfil' }}"
                                 class="w-6 h-6 rounded-full object-cover border border-aqua-splash shrink-0">
                        @else
                            <span class="w-6 h-6 rounded-full bg-aqua-soft text-aqua-deep text-[11px] font-extrabold inline-flex items-center justify-center">{{ $initials }}</span>
                        @endif
                        <span class="text-[13px] font-semibold max-w-[160px] truncate">{{ $navUser['full_name'] ?? $navUser['email'] }}</span>
                        <span class="material-symbols-outlined text-[15px] text-rojo-cta">photo_camera</span>
                    </button>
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

    @if (session('user'))
        @include('partials.avatar-studio')
        <div id="tripeago-session-toast" role="alert" class="hidden fixed top-16 left-4 right-4 sm:left-auto sm:right-4 z-50 sm:max-w-md rounded-2xl border-2 px-4 py-3 shadow-xl text-sm flex items-start gap-3">
            <span id="tripeago-session-toast-icon" class="material-symbols-outlined text-[24px] shrink-0">gpp_maybe</span>
            <div class="flex-1 space-y-1">
                <p id="tripeago-session-toast-title" class="font-title font-bold text-sm"></p>
                <p id="tripeago-session-toast-msg" class="text-xs leading-relaxed"></p>
            </div>
            <button type="button" onclick="document.getElementById('tripeago-session-toast').classList.add('hidden')" class="text-xs font-bold opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>
        <script>
            window.tripeagoBindSessionSocketEvents = function (socket) {
                if (!socket || socket.__tripeagoSessionBound) return;
                socket.__tripeagoSessionBound = true;

                function showSessionToast(isRevoked, title, message) {
                    const box = document.getElementById('tripeago-session-toast');
                    const icon = document.getElementById('tripeago-session-toast-icon');
                    const titleEl = document.getElementById('tripeago-session-toast-title');
                    const msgEl = document.getElementById('tripeago-session-toast-msg');
                    if (!box || !titleEl || !msgEl) return;

                    box.className = 'fixed top-16 left-4 right-4 sm:left-auto sm:right-4 z-50 sm:max-w-md rounded-2xl border-2 px-4 py-3 shadow-xl text-sm flex items-start gap-3 ' +
                        (isRevoked
                            ? 'bg-rojo-cta border-blanco text-blanco'
                            : 'bg-amarillo-soft border-rojo-gotrip text-light-on-surface');
                    if (icon) icon.textContent = isRevoked ? 'block' : 'gpp_maybe';
                    titleEl.textContent = title;
                    msgEl.textContent = message;
                    box.classList.remove('hidden');
                }

                socket.on('auth:session_alert', function (evt) {
                    showSessionToast(
                        false,
                        evt?.title || 'Alerta: Sesión abierta detectada',
                        evt?.message || 'Alguien intentó iniciar sesión con tu correo y rol mientras esta sesión sigue abierta.'
                    );
                });

                socket.on('auth:session_revoked', function (evt) {
                    showSessionToast(
                        true,
                        'Sesión cerrada por nuevo acceso',
                        evt?.message || 'Tu sesión fue cerrada porque se inició sesión en otro navegador o dispositivo.'
                    );
                    setTimeout(function () {
                        window.location.href = @json(route('login'));
                    }, 1800);
                });
            };
        </script>
    @endif

    @stack('scripts')
</body>
</html>
