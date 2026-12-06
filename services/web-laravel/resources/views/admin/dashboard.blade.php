@extends('layouts.app')
@section('title', 'TripeaGo Admin — Central de Control y Telemetría')

@php
    $tripMetrics = $metrics['trips'] ?? [];
    $driverMetrics = $metrics['drivers'] ?? [];
    $alertMetrics = $metrics['alerts'] ?? [];
    $bcvRate = $metrics['exchange_rate_bcv']['rate'] ?? 47.00;
    $pendingDrivers = collect($drivers)->where('approval_status', 'pending');
@endphp

@section('header-extra')
    <span class="hidden sm:inline-block px-3 py-1.5 rounded-full bg-light-surface text-rojo-cta text-[11px] font-bold tabular-nums whitespace-nowrap">
        BCV: Bs. {{ number_format((float) $bcvRate, 2) }} / USD
    </span>
@endsection

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-6 flex flex-col gap-5">
    <!-- Encabezado de página (Figma 10._central_gotrip_admin) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-headline text-2xl font-bold text-azul-caribe">Central TripeaGo — Control y Telemetría</h1>
            <p class="text-sm text-light-on-surface-variant">Monitoreo GPS al pelo • Alta Vista, Puerto Ordaz, Edo. Bolívar</p>
        </div>

        <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-aqua-soft text-aqua-deep">
            <span class="w-2.5 h-2.5 rounded-full bg-success shrink-0"></span>
            <span id="admin-wss-status" class="text-[13px] font-semibold whitespace-nowrap">Socket.IO al pelo (conectando...)</span>
        </div>
    </div>

    <!-- Tarjetas KPI fieles a Figma 10 -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-4 items-stretch">
        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Viajes rodando</span>
                <span class="material-symbols-outlined text-rojo-gotrip text-[22px]">route</span>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <span class="font-display text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $tripMetrics['active_trips'] ?? count($activeTrips) }}</span>
                <span class="text-[13px] font-semibold text-success tabular-nums">
                    {{ $tripMetrics['in_progress_trips'] ?? 0 }} en ruta • {{ $tripMetrics['completed_trips'] ?? 0 }} listos
                </span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Panas en la calle</span>
                <span class="material-symbols-outlined text-success text-[22px]">directions_car</span>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <span class="font-display text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $driverMetrics['online_drivers'] ?? 0 }}</span>
                <span class="text-xs text-light-on-surface-variant tabular-nums">
                    {{ $driverMetrics['approved_drivers'] ?? 0 }} aprobados • {{ $driverMetrics['pending_drivers'] ?? 0 }} pendientes
                </span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Alertas activas</span>
                <span class="material-symbols-outlined text-error text-[22px]">warning</span>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <span id="admin-alert-counter" class="font-display text-4xl font-extrabold text-error tabular-nums">{{ $alertMetrics['total_alerts'] ?? count($alerts) }}</span>
                <span class="text-[13px] font-semibold text-error tabular-nums">
                    {{ $alertMetrics['speeding_alerts'] ?? 0 }} pata al fondo • {{ $alertMetrics['signal_loss_alerts'] ?? 0 }} sin GPS
                </span>
            </div>
        </article>
    </section>

    <!-- Sección principal Figma 10: Mapa en vivo + Tabla Vueltas en monitoreo -->
    <section id="mapa" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Mapa en vivo (toda la flota) -->
        <article class="lg:col-span-7 bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-xs flex flex-col gap-3">
            <header class="flex items-center justify-between gap-2">
                <h2 class="font-title font-bold text-base text-azul-caribe">Mapa en vivo (toda la flota)</h2>
                <div class="flex items-center gap-4 text-[11px] font-semibold text-light-on-surface-variant">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-success"></span> Rodando</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rojo-gotrip"></span> Alerta</span>
                </div>
            </header>
            <div id="admin-live-map" class="w-full flex-1 min-h-[360px] rounded-xl overflow-hidden border border-light-outline-variant"></div>
        </article>

        <!-- Tabla Vueltas en monitoreo (CU-16) -->
        <article id="viajes" class="scroll-mt-24 lg:col-span-5 bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-xs flex flex-col gap-3">
            <header class="flex items-center justify-between">
                <h2 class="font-title font-bold text-base text-azul-caribe">Vueltas en monitoreo</h2>
                <span class="text-[11px] font-semibold text-light-on-surface-variant">WSS cada 3–5 s</span>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-light-outline-variant text-light-on-surface-variant">
                            <th class="py-2 pr-2 font-semibold">Viaje</th>
                            <th class="py-2 px-2 font-semibold">Conductor</th>
                            <th class="py-2 px-2 font-semibold">Pasajero</th>
                            <th class="py-2 px-2 font-semibold">Estado</th>
                            <th class="py-2 pl-2 text-right font-semibold">km/h</th>
                        </tr>
                    </thead>
                    <tbody id="monitoring-tbody" class="divide-y divide-light-outline-variant">
                        @forelse ($activeTrips as $t)
                            <tr data-trip-row="{{ $t['id'] }}">
                                <td class="py-3 pr-2 font-bold text-azul-caribe tabular-nums whitespace-nowrap">#TG-{{ strtoupper(substr($t['id'], 0, 4)) }}</td>
                                <td class="py-3 px-2 text-light-on-surface whitespace-nowrap">{{ $t['driver_name'] ?? 'Buscando...' }}</td>
                                <td class="py-3 px-2 text-light-on-surface-variant whitespace-nowrap">{{ $t['passenger_name'] ?? 'Pana' }}</td>
                                <td class="py-3 px-2">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap {{ $t['status'] === 'in_progress' ? 'bg-aqua-soft text-aqua-deep' : 'bg-light-primary-container text-light-on-primary-container' }}">
                                        {{ $t['status'] === 'in_progress' ? 'Rodando' : ($t['status'] === 'accepted' ? 'Aceptado' : 'Solicitado') }}
                                    </span>
                                </td>
                                <td class="py-3 pl-2 text-right font-bold text-azul-caribe tabular-nums" data-trip-speed="{{ $t['id'] }}">
                                    {{ isset($t['last_position']['speed_kmh']) ? number_format((float) $t['last_position']['speed_kmh'], 0) : '--' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-light-on-surface-variant">No hay viajes activos en este momento.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    <!-- Sección inferior Figma 10: Alertas recientes (CU-17) + Panas por aprobar (CU-15) -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
        <!-- Alertas recientes (trip_events) -->
        <article id="alertas" class="scroll-mt-24 bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col gap-3">
            <header class="flex items-center justify-between">
                <h2 class="font-title font-bold text-base text-azul-caribe">Alertas recientes (trip_events)</h2>
                <span class="text-xs font-bold text-error tabular-nums">{{ count($alerts) }} registradas</span>
            </header>

            <div id="admin-alerts-feed" class="flex flex-col gap-2.5 max-h-[340px] overflow-y-auto">
                @forelse ($alerts as $al)
                    <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold text-azul-caribe tabular-nums truncate">
                                #TG-{{ strtoupper(substr($al['trip_id'] ?? '', 0, 4)) }} • {{ $al['driver_name'] ?? 'Conductor' }}
                            </p>
                            <p class="text-xs text-light-on-surface-variant">{{ $al['message'] }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-amarillo-soft text-error text-[11px] font-bold whitespace-nowrap shrink-0">
                            {{ $al['event_type'] }}
                        </span>
                    </div>
                @empty
                    <p id="empty-alerts" class="text-xs text-light-on-surface-variant text-center py-6">Sin alertas registradas todavía.</p>
                @endforelse
            </div>
        </article>

        <!-- Panas por aprobar (CU-15) -->
        <article id="conductores" class="scroll-mt-24 bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col gap-3">
            <header class="flex items-center justify-between">
                <h2 class="font-title font-bold text-base text-azul-caribe">Panas por aprobar</h2>
                <a href="{{ route('admin.conductores') }}" class="text-xs font-semibold text-azul-caribe hover:underline tabular-nums">{{ $pendingDrivers->count() }} pendientes • Ver todos →</a>
            </header>

            <div class="flex flex-col gap-2.5 max-h-[340px] overflow-y-auto">
                @forelse ($pendingDrivers as $d)
                    <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold text-azul-caribe">{{ $d['full_name'] }}</p>
                            <p class="text-xs text-light-on-surface-variant tabular-nums">
                                Lic. {{ $d['license_number'] }} • {{ $d['plate'] ? "{$d['brand']} {$d['model']} ({$d['plate']})" : 'Sin vehículo' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <form method="POST" action="{{ route('admin.drivers.approval', ['id' => $d['user_id']]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="approval_status" value="approved">
                                <button type="submit" class="px-4 py-1.5 rounded-full bg-success hover:bg-aqua-deep text-blanco text-xs font-semibold cursor-pointer">¡Aprobar!</button>
                            </form>
                            <form method="POST" action="{{ route('admin.drivers.approval', ['id' => $d['user_id']]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="approval_status" value="rejected">
                                <button type="submit" class="px-3 py-1.5 rounded-full border border-rojo-gotrip text-error text-xs font-semibold hover:bg-amarillo-soft cursor-pointer">Rechazar</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-light-on-surface-variant text-center py-6">Todos los conductores están revisados. <a href="{{ route('admin.conductores') }}" class="text-azul-caribe font-semibold underline">Ver flota completa</a></p>
                @endforelse
            </div>
        </article>
    </section>
</div>
@endsection

@push('scripts')
<script>
const activeTrips = @json($activeTrips);
const socketToken = @json($socketToken);
const wsUrl = @json($wsUrl);
const routeUtils = window.tripeagoRouteUtils;

const map = L.map('admin-live-map').setView([8.2974, -62.7421], 15);
window.tripeagoAttachMapLayers(map);

const tripMarkers = {};
const tripTrails = {};
const tripPlannedLines = {};
const tripStreetPaths = {};
const tripLastProj = {};

function upsertMarker(tripId, lat, lng, label, isAlert = false) {
    const color = isAlert ? '#E34245' : '#14696C';
    let targetPoint = [lat, lng];
    const streetPath = tripStreetPaths[tripId];

    if (!isAlert && routeUtils && Array.isArray(streetPath) && streetPath.length >= 2) {
        const proj = routeUtils.projectOntoPolyline(lat, lng, streetPath);
        if (proj.distanceMeters <= 120) {
            targetPoint = proj.point;
            if (!tripTrails[tripId]) {
                tripTrails[tripId] = L.polyline(routeUtils.slicePolylineUpTo(streetPath, proj), { color: '#00E5FF', weight: 5 }).addTo(map);
            } else {
                tripTrails[tripId].setLatLngs(routeUtils.slicePolylineUpTo(streetPath, proj));
            }
            tripLastProj[tripId] = proj;
        } else {
            if (!tripTrails[tripId]) {
                tripTrails[tripId] = L.polyline([[lat, lng]], { color: '#00E5FF', weight: 5 }).addTo(map);
            } else {
                tripTrails[tripId].addLatLng([lat, lng]);
            }
        }
    } else {
        if (!tripTrails[tripId]) {
            tripTrails[tripId] = L.polyline([[lat, lng]], { color: '#00E5FF', weight: 5 }).addTo(map);
        } else {
            tripTrails[tripId].addLatLng([lat, lng]);
        }
    }

    if (tripMarkers[tripId]) {
        tripMarkers[tripId].setLatLng(targetPoint).setStyle({ fillColor: color }).setPopupContent(label);
    } else {
        tripMarkers[tripId] = L.circleMarker(targetPoint, {
            radius: 10, color: '#FFFFFF', weight: 3, fillColor: color, fillOpacity: 1
        }).addTo(map).bindPopup(label);
    }
}

(activeTrips || []).forEach(t => {
    const lat = t.last_position?.lat || t.origin_lat;
    const lng = t.last_position?.lng || t.origin_lng;
    upsertMarker(t.id, lat, lng, `<strong>#TG-${t.id.slice(0, 4).toUpperCase()}</strong><br>${t.driver_name || 'Sin chofer'}<br>${t.origin_address}`);

    if (routeUtils && t.origin_lat && t.destination_lat) {
        routeUtils.ensureStreetPolyline(null, t.origin_lat, t.origin_lng, t.destination_lat, t.destination_lng)
            .then((resolved) => {
                if (Array.isArray(resolved) && resolved.length >= 2) {
                    tripStreetPaths[t.id] = resolved;
                    tripPlannedLines[t.id] = L.polyline(resolved, {
                        color: '#176078', weight: 4, opacity: 0.55, dashArray: '6 6'
                    }).addTo(map);
                }
            });
    }
});

if (socketToken && typeof io !== 'undefined') {
    const socket = io(wsUrl, { auth: { token: socketToken }, transports: ['websocket', 'polling'] });
    socket.on('connect', () => {
        const el = document.getElementById('admin-wss-status');
        if (el) el.textContent = 'Socket.IO al pelo (latencia < 2s)';
    });

    socket.on('trip:location', (pt) => {
        upsertMarker(pt.trip_id, pt.lat, pt.lng, `<strong>#TG-${pt.trip_id.slice(0, 4).toUpperCase()} • ${Number(pt.speed_kmh || 0).toFixed(0)} km/h</strong>`);
        const spdCell = document.querySelector(`[data-trip-speed="${pt.trip_id}"]`);
        if (spdCell) spdCell.textContent = Number(pt.speed_kmh || 0).toFixed(0);
    });

    socket.on('admin:alert', (al) => {
        const empty = document.getElementById('empty-alerts');
        if (empty) empty.remove();
        const counter = document.getElementById('admin-alert-counter');
        if (counter) counter.textContent = String(Number(counter.textContent || 0) + 1);

        const feed = document.getElementById('admin-alerts-feed');
        const card = document.createElement('div');
        card.className = 'p-3.5 rounded-xl bg-amarillo-soft border border-rojo-gotrip flex items-center justify-between gap-3';
        card.innerHTML = `
            <div class="min-w-0">
                <p class="text-[13px] font-bold text-azul-caribe tabular-nums">#TG-${String(al.trip_id || '').slice(0, 4).toUpperCase()} • EN VIVO</p>
                <p class="text-xs text-light-on-surface">${al.message}</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-rojo-cta text-blanco text-[11px] font-bold whitespace-nowrap shrink-0">${al.event_type}</span>
        `;
        feed.prepend(card);

        if (al.lat && al.lng) {
            upsertMarker(al.trip_id, al.lat, al.lng, `<strong>ALERTA: ${al.event_type}</strong><br>${al.message}`, true);
            tripMarkers[al.trip_id]?.openPopup();
        }
    });
}
</script>
@endpush
