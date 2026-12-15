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
<div class="w-full max-w-[1280px] mx-auto px-3 sm:px-4 lg:px-6 py-4 sm:py-6 flex flex-col gap-4 sm:gap-5">
    <!-- Encabezado de página (Figma 10._central_gotrip_admin) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-azul-caribe leading-tight">Central TripeaGo — Control y Telemetría</h1>
            <p class="text-xs sm:text-sm text-light-on-surface-variant mt-0.5">Monitoreo GPS al pelo • Alta Vista, Puerto Ordaz, Edo. Bolívar</p>
        </div>

        <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-aqua-soft text-aqua-deep max-w-full">
            <span class="w-2.5 h-2.5 rounded-full bg-success shrink-0"></span>
            <span id="admin-wss-status" class="text-xs sm:text-[13px] font-semibold">Socket.IO al pelo (conectando...)</span>
        </div>
    </div>

    <div id="admin-pending-doc-banner" class="{{ $pendingDrivers->count() > 0 ? '' : 'hidden' }} p-4 rounded-2xl bg-amarillo-soft border-2 border-amarillo-sol shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
            <span class="w-10 h-10 rounded-full bg-amarillo-sol text-on-warning flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">assignment_late</span>
            </span>
            <div class="min-w-0">
                <p class="text-xs font-extrabold uppercase tracking-wide text-on-warning">Alerta de Solicitud Pendiente por Aprobar (Documentación / Vehículo)</p>
                <p class="text-xs text-light-on-surface">
                    Tienes <strong id="admin-pending-doc-count">{{ $pendingDrivers->count() }}</strong> conductor(es) con vehículo o modificación pendiente de revisión documental para habilitar su ruedo.
                    <span id="admin-pending-doc-detail" class="font-semibold text-azul-caribe"></span>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="#conductores" class="px-3.5 py-1.5 rounded-full bg-light-surface border border-amarillo-sol text-azul-caribe text-xs font-bold hover:bg-aqua-tint">
                Ver aquí abajo
            </a>
            <a href="{{ route('admin.conductores') }}" class="px-3.5 py-1.5 rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco text-xs font-bold">
                Ir a Conductores →
            </a>
        </div>
    </div>

    <!-- Tarjetas KPI fieles a Figma 10 -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4 items-stretch">
        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Viajes rodando</span>
                <span class="material-symbols-outlined text-rojo-gotrip text-[22px] shrink-0">route</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $tripMetrics['active_trips'] ?? count($activeTrips) }}</span>
                <span class="text-xs sm:text-[13px] font-semibold text-success tabular-nums leading-snug">
                    {{ $tripMetrics['in_progress_trips'] ?? 0 }} en ruta • {{ $tripMetrics['completed_trips'] ?? 0 }} listos
                </span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Panas en la calle</span>
                <span class="material-symbols-outlined text-success text-[22px] shrink-0">directions_car</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $driverMetrics['online_drivers'] ?? 0 }}</span>
                <span class="text-xs text-light-on-surface-variant tabular-nums leading-snug">
                    {{ $driverMetrics['approved_drivers'] ?? 0 }} aprobados • {{ $driverMetrics['pending_drivers'] ?? 0 }} pendientes
                </span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Alertas activas</span>
                <span class="material-symbols-outlined text-error text-[22px] shrink-0">warning</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span id="admin-kpi-alert-counter" class="font-display text-3xl sm:text-4xl font-extrabold text-error tabular-nums">{{ ($alertMetrics['total_alerts'] ?? count($alerts)) + $pendingDrivers->count() }}</span>
                <span class="text-xs sm:text-[13px] font-semibold text-error tabular-nums leading-snug">
                    <span id="admin-kpi-pending-count">{{ $pendingDrivers->count() }}</span> por aprobar • {{ $alertMetrics['speeding_alerts'] ?? 0 }} pata al fondo • {{ $alertMetrics['signal_loss_alerts'] ?? 0 }} sin GPS
                </span>
            </div>
        </article>
    </section>

    <!-- Sección principal Figma 10: Mapa en vivo + Tabla Vueltas en monitoreo -->
    <section id="mapa" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Mapa en vivo (toda la flota) -->
        <article class="lg:col-span-7 bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-xs flex flex-col gap-3">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-title font-bold text-base text-azul-caribe">Mapa en vivo (toda la flota)</h2>
                <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-light-on-surface-variant">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-success"></span> En viaje</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-azul-caribe"></span> Disponible</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rojo-gotrip"></span> Alerta</span>
                    <button type="button" id="btn-fit-fleet" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-light-surface-ivory border border-light-outline-variant text-azul-caribe hover:bg-aqua-soft transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">center_focus_strong</span>
                        Ver toda la flota
                    </button>
                </div>
            </header>
            <div id="admin-live-map" class="w-full flex-1 min-h-[360px] rounded-xl overflow-hidden border border-light-outline-variant"></div>
            <div id="admin-fleet-chips" class="flex flex-wrap items-center gap-2 pt-0.5 text-xs"></div>
        </article>

        <!-- Tabla Vueltas en monitoreo (CU-16) -->
        <article id="viajes" class="scroll-mt-24 lg:col-span-5 bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-xs flex flex-col gap-3 min-w-0">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-title font-bold text-base text-azul-caribe">Vueltas en monitoreo</h2>
                <span class="text-[11px] font-semibold text-light-on-surface-variant">WSS cada 3–5 s</span>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[460px] text-left border-collapse text-xs">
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
                            <tr data-trip-row="{{ $t['id'] }}" class="cursor-pointer hover:bg-light-surface-ivory transition-colors" title="Centrar viaje en el mapa">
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
        <article id="alertas" class="scroll-mt-24 bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col gap-3 min-w-0">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-title font-bold text-base text-azul-caribe">Alertas recientes (trip_events)</h2>
                <span class="text-xs font-bold text-error tabular-nums shrink-0"><span id="admin-feed-alert-counter">{{ count($alerts) + $pendingDrivers->count() }}</span> registradas</span>
            </header>

            <div id="admin-alerts-feed" class="flex flex-col gap-2.5 max-h-[340px] overflow-y-auto">
                @foreach ($pendingDrivers as $pd)
                    <div class="p-3.5 rounded-xl bg-amarillo-soft border border-amarillo-sol flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <p class="text-[13px] font-bold text-on-warning break-words">
                                Documentación / Actualización • {{ $pd['full_name'] }}
                            </p>
                            <p class="text-xs text-light-on-surface break-words">
                                Lic. {{ $pd['license_number'] }} • {{ $pd['plate'] ? "{$pd['brand']} {$pd['model']} ({$pd['plate']} - {$pd['category']})" : 'Sin vehículo' }}
                            </p>
                        </div>
                        <a href="{{ route('admin.conductores') }}" class="px-2.5 py-1 rounded-full bg-amarillo-sol text-on-warning text-[11px] font-bold whitespace-nowrap shrink-0 hover:opacity-90">
                            DOC / APROBAR
                        </a>
                    </div>
                @endforeach

                @forelse ($alerts as $al)
                    <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold text-azul-caribe tabular-nums break-words">
                                #TG-{{ strtoupper(substr($al['trip_id'] ?? '', 0, 4)) }} • {{ $al['driver_name'] ?? 'Conductor' }}
                            </p>
                            <p class="text-xs text-light-on-surface-variant break-words">{{ $al['message'] }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-amarillo-soft text-error text-[11px] font-bold whitespace-nowrap shrink-0">
                            {{ $al['event_type'] }}
                        </span>
                    </div>
                @empty
                    @if ($pendingDrivers->isEmpty())
                        <p id="empty-alerts" class="text-xs text-light-on-surface-variant text-center py-6">Sin alertas registradas todavía.</p>
                    @endif
                @endforelse
            </div>
        </article>

        <!-- Panas por aprobar (CU-15) -->
        <article id="conductores" class="scroll-mt-24 bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col gap-3 min-w-0">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-title font-bold text-base text-azul-caribe">Panas por aprobar</h2>
                <a href="{{ route('admin.conductores') }}" class="text-xs font-semibold text-azul-caribe hover:underline tabular-nums shrink-0"><span id="admin-pending-drivers-count">{{ $pendingDrivers->count() }}</span> pendientes • Ver todos →</a>
            </header>

            <div id="admin-pending-drivers-list" class="flex flex-col gap-2.5 max-h-[340px] overflow-y-auto">
                @forelse ($pendingDrivers as $d)
                    <div data-pending-driver-id="{{ $d['user_id'] }}" class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-wrap items-center justify-between gap-3">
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
                    <p id="empty-pending-drivers" class="text-xs text-light-on-surface-variant text-center py-6">Todos los conductores están revisados. <a href="{{ route('admin.conductores') }}" class="text-azul-caribe font-semibold underline">Ver flota completa</a></p>
                @endforelse
            </div>
        </article>
    </section>

    <!-- Toast flotante de alertas en vivo (llegada al destino / anomalías) -->
    <div id="admin-live-toast" class="hidden fixed top-20 left-4 right-4 sm:left-auto sm:right-4 z-[600] sm:max-w-sm bg-light-surface rounded-2xl p-4 shadow-xl border-2"></div>
</div>
@endsection

@push('scripts')
<script>
const activeTrips = @json($activeTrips);
const fleetDrivers = @json($drivers);
const socketToken = @json($socketToken);
const wsUrl = @json($wsUrl);
const routeUtils = window.tripeagoRouteUtils;

const map = L.map('admin-live-map').setView([8.2974, -62.7421], 14);
window.tripeagoAttachMapLayers(map);

const tripMarkers = {};
const driverMarkers = {};
const tripTrails = {};
const tripPlannedLines = {};
const tripStreetPaths = {};
const fleetEntries = {};

function escapeHtml(val) {
    return String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function sourceLabel(source, zoneLabel) {
    switch (source) {
        case 'live_gps': return 'GPS en vivo';
        case 'last_telemetry': return 'Último GPS registrado';
        case 'last_trip': return 'Último viaje';
        case 'base_zone': return zoneLabel ? `Zona base (${zoneLabel})` : 'Zona base (sin GPS reciente)';
        default: return 'Punto de origen';
    }
}

function buildVehicleIcon({ mode, category, badgeText }) {
    const bg = mode === 'alert' ? '#E34245' : (mode === 'trip' ? '#14696C' : '#176078');
    const iconName = category === 'moto' ? 'two_wheeler' : 'directions_car';
    const labelHtml = badgeText
        ? `<span style="margin-top:2px;padding:1px 6px;border-radius:9999px;background:rgba(255,255,255,0.96);color:#0F2E3D;border:1px solid ${bg};font-size:10px;font-weight:700;line-height:1.25;white-space:nowrap;box-shadow:0 1px 4px rgba(0,0,0,0.18);">${escapeHtml(badgeText)}</span>`
        : '';

    return L.divIcon({
        className: 'tripeago-fleet-pin',
        iconSize: [110, 48],
        iconAnchor: [55, 18],
        popupAnchor: [0, -18],
        html: `<div style="display:flex;flex-direction:column;align-items:center;pointer-events:auto;">
            <div style="width:32px;height:32px;border-radius:9999px;background:${bg};border:2.5px solid #FFFFFF;color:#FFFFFF;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 10px rgba(0,0,0,0.28);">
                <span class="material-symbols-outlined" style="font-size:18px;line-height:1;">${iconName}</span>
            </div>
            ${labelHtml}
        </div>`,
    });
}

function focusMapOnMarker(marker) {
    if (!marker) return;
    const ll = marker.getLatLng();
    map.flyTo(ll, Math.max(map.getZoom(), 15), { duration: 0.55 });
    marker.openPopup();
}

function fitFleetBounds() {
    const coords = [];
    Object.values(tripMarkers).forEach((m) => coords.push(m.getLatLng()));
    Object.values(driverMarkers).forEach((m) => coords.push(m.getLatLng()));
    if (coords.length >= 2) {
        map.fitBounds(L.latLngBounds(coords), { padding: [45, 45], maxZoom: 15 });
    } else if (coords.length === 1) {
        map.setView(coords[0], 15);
    } else {
        map.setView([8.2974, -62.7421], 14);
    }
}

function renderFleetChips() {
    const container = document.getElementById('admin-fleet-chips');
    if (!container) return;
    const entries = Object.values(fleetEntries);
    if (entries.length === 0) {
        container.innerHTML = '<span class="text-[11px] text-light-on-surface-variant">Sin vehículos en línea o viajes activos visibles en el mapa.</span>';
        return;
    }

    container.innerHTML = `<span class="text-[11px] font-semibold text-light-on-surface-variant mr-1">En mapa (${entries.length}):</span>`;
    entries.forEach((entry) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-light-surface-ivory border border-light-outline-variant hover:bg-aqua-soft text-azul-caribe font-semibold text-[11px] cursor-pointer transition-colors';
        const dotClass = entry.mode === 'alert' ? 'bg-rojo-gotrip' : (entry.mode === 'trip' ? 'bg-success' : 'bg-azul-caribe');
        btn.innerHTML = `<span class="w-2 h-2 rounded-full ${dotClass}"></span><span>${escapeHtml(entry.chipLabel)}</span>`;
        btn.addEventListener('click', () => {
            const m = entry.kind === 'trip' ? tripMarkers[entry.id] : driverMarkers[entry.id];
            focusMapOnMarker(m);
        });
        container.appendChild(btn);
    });
}

function upsertTripMarker(tripId, lat, lng, label, opts = {}) {
    const numLat = Number(lat);
    const numLng = Number(lng);
    if (!Number.isFinite(numLat) || !Number.isFinite(numLng)) return;

    const isAlert = Boolean(opts.isAlert);
    const category = opts.category || 'standard';
    const badgeText = opts.badgeText || `#TG-${String(tripId).slice(0, 4).toUpperCase()}`;
    const chipLabel = opts.chipLabel || badgeText;
    const mode = isAlert ? 'alert' : 'trip';

    let targetPoint = [numLat, numLng];
    const streetPath = tripStreetPaths[tripId];

    if (!isAlert && routeUtils && Array.isArray(streetPath) && streetPath.length >= 2) {
        const proj = routeUtils.projectOntoPolyline(numLat, numLng, streetPath);
        if (proj.distanceMeters <= 120) {
            targetPoint = proj.point;
            if (!tripTrails[tripId]) {
                tripTrails[tripId] = L.polyline(routeUtils.slicePolylineUpTo(streetPath, proj), { color: '#00E5FF', weight: 5 }).addTo(map);
            } else {
                tripTrails[tripId].setLatLngs(routeUtils.slicePolylineUpTo(streetPath, proj));
            }
        } else if (!tripTrails[tripId]) {
            tripTrails[tripId] = L.polyline([[numLat, numLng]], { color: '#00E5FF', weight: 5 }).addTo(map);
        } else {
            tripTrails[tripId].addLatLng([numLat, numLng]);
        }
    } else if (!tripTrails[tripId]) {
        tripTrails[tripId] = L.polyline([[numLat, numLng]], { color: '#00E5FF', weight: 5 }).addTo(map);
    } else {
        tripTrails[tripId].addLatLng([numLat, numLng]);
    }

    const icon = buildVehicleIcon({ mode, category, badgeText });
    if (tripMarkers[tripId]) {
        tripMarkers[tripId].setLatLng(targetPoint).setIcon(icon).setPopupContent(label);
    } else {
        tripMarkers[tripId] = L.marker(targetPoint, { icon }).addTo(map).bindPopup(label);
    }

    fleetEntries[`trip:${tripId}`] = { kind: 'trip', id: tripId, mode, chipLabel };
    renderFleetChips();
}

function upsertDriverMarker(driver, pos) {
    if (!driver || !pos || !Number.isFinite(Number(pos.lat)) || !Number.isFinite(Number(pos.lng))) return;
    const driverId = String(driver.user_id);
    const numLat = Number(pos.lat);
    const numLng = Number(pos.lng);
    const plateOrName = driver.plate ? driver.plate : (driver.full_name || 'Pana').split(' ')[0];
    const vehicleDesc = driver.plate
        ? `${driver.brand || ''} ${driver.model || ''} (${driver.plate})`.trim()
        : 'Sin vehículo asignado';
    const srcText = sourceLabel(pos.source, pos.zone_label);
    const speedTxt = Number(pos.speed_kmh || 0) > 0 ? ` • ${Number(pos.speed_kmh).toFixed(0)} km/h` : '';

    const popupHtml = `
        <div class="text-xs leading-snug">
            <strong class="text-azul-caribe">${escapeHtml(driver.full_name || 'Conductor')}</strong><br>
            <span>${escapeHtml(vehicleDesc)}</span><br>
            <span style="color:#14696C;font-weight:600;">Disponible en la calle${speedTxt}</span><br>
            <span style="color:#64748B;">${escapeHtml(srcText)}</span>
        </div>
    `;

    const icon = buildVehicleIcon({
        mode: 'available',
        category: driver.category || 'standard',
        badgeText: plateOrName,
    });

    if (driverMarkers[driverId]) {
        driverMarkers[driverId].setLatLng([numLat, numLng]).setIcon(icon).setPopupContent(popupHtml);
    } else {
        driverMarkers[driverId] = L.marker([numLat, numLng], { icon }).addTo(map).bindPopup(popupHtml);
    }

    fleetEntries[`driver:${driverId}`] = {
        kind: 'driver',
        id: driverId,
        mode: 'available',
        chipLabel: `${driver.full_name || 'Conductor'}${driver.plate ? ' • ' + driver.plate : ''}`,
    };
    renderFleetChips();
}

function removeDriverMarker(driverId) {
    const id = String(driverId);
    if (driverMarkers[id]) {
        map.removeLayer(driverMarkers[id]);
        delete driverMarkers[id];
    }
    if (fleetEntries[`driver:${id}`]) {
        delete fleetEntries[`driver:${id}`];
        renderFleetChips();
    }
}

const activeTripById = {};
const activeTripDriverIds = new Set();

(activeTrips || []).forEach((t) => {
    activeTripById[t.id] = t;
    if (t.driver_id) activeTripDriverIds.add(String(t.driver_id));

    const lat = Number(t.last_position?.lat ?? t.origin_lat);
    const lng = Number(t.last_position?.lng ?? t.origin_lng);
    const shortCode = `#TG-${String(t.id).slice(0, 4).toUpperCase()}`;
    const srcText = t.last_position ? sourceLabel(t.last_position.source) : 'Punto de recogida';
    const badge = t.vehicle_plate || shortCode;
    const popup = `<strong>${shortCode}</strong> • ${escapeHtml(t.driver_name || 'Buscando chofer')}<br>${escapeHtml(t.origin_address || '')}<br><span style="color:#14696C;font-weight:600;">${escapeHtml(srcText)}</span>`;

    upsertTripMarker(t.id, lat, lng, popup, {
        category: t.vehicle_category || 'standard',
        badgeText: badge,
        chipLabel: `${shortCode} • ${t.driver_name || 'Sin chofer'}${t.vehicle_plate ? ' (' + t.vehicle_plate + ')' : ''}`,
    });

    if (routeUtils && t.origin_lat && t.destination_lat) {
        routeUtils.ensureStreetPolyline(null, Number(t.origin_lat), Number(t.origin_lng), Number(t.destination_lat), Number(t.destination_lng))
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

const driverById = {};
(fleetDrivers || []).forEach((d) => {
    driverById[String(d.user_id)] = d;
    if (d.is_online && d.approval_status === 'approved' && !activeTripDriverIds.has(String(d.user_id)) && d.last_position) {
        upsertDriverMarker(d, d.last_position);
    }
});

renderFleetChips();
fitFleetBounds();

document.getElementById('btn-fit-fleet')?.addEventListener('click', fitFleetBounds);
document.querySelectorAll('tr[data-trip-row]').forEach((row) => {
    row.addEventListener('click', () => {
        const id = row.getAttribute('data-trip-row');
        if (id && tripMarkers[id]) focusMapOnMarker(tripMarkers[id]);
    });
});

if (socketToken && typeof io !== 'undefined') {
    const socket = io(wsUrl, { auth: { token: socketToken }, transports: ['websocket', 'polling'] });
    if (window.tripeagoBindSessionSocketEvents) window.tripeagoBindSessionSocketEvents(socket);
    socket.on('connect', () => {
        const el = document.getElementById('admin-wss-status');
        if (el) el.textContent = 'Socket.IO al pelo (latencia < 2s)';
    });

    socket.on('trip:location', (pt) => {
        const trip = activeTripById[pt.trip_id];
        const shortCode = `#TG-${String(pt.trip_id).slice(0, 4).toUpperCase()}`;
        upsertTripMarker(
            pt.trip_id,
            pt.lat,
            pt.lng,
            `<strong>${shortCode} • ${Number(pt.speed_kmh || 0).toFixed(0)} km/h</strong><br>${escapeHtml(trip?.driver_name || '')}`,
            {
                category: trip?.vehicle_category || 'standard',
                badgeText: trip?.vehicle_plate || shortCode,
                chipLabel: `${shortCode} • ${trip?.driver_name || 'En viaje'}`,
            }
        );
        if (pt.driver_id) removeDriverMarker(pt.driver_id);
        const spdCell = document.querySelector(`[data-trip-speed="${pt.trip_id}"]`);
        if (spdCell) spdCell.textContent = Number(pt.speed_kmh || 0).toFixed(0);
    });

    socket.on('driver:location', (pt) => {
        const driverId = String(pt.driver_id || '');
        if (!driverId || activeTripDriverIds.has(driverId)) return;
        const driver = driverById[driverId] || {
            user_id: driverId,
            full_name: pt.full_name || 'Conductor en línea',
            approval_status: 'approved',
            is_online: true,
        };
        driver.is_online = true;
        upsertDriverMarker(driver, pt);
    });

    socket.on('driver:availability', (ev) => {
        const driverId = String(ev?.driver_id || '');
        if (!driverId) return;
        if (!ev.is_online) {
            removeDriverMarker(driverId);
        } else if (driverById[driverId]?.last_position && !activeTripDriverIds.has(driverId)) {
            driverById[driverId].is_online = true;
            upsertDriverMarker(driverById[driverId], driverById[driverId].last_position);
        }
    });

    let adminToastTimer = null;
    function showAdminToast(variant, title, body, linkHref = null) {
        const toast = document.getElementById('admin-live-toast');
        if (!toast) return;
        const borderCls = variant === 'arrival'
            ? 'border-success'
            : (variant === 'doc_review' ? 'border-amarillo-sol' : 'border-rojo-gotrip');
        const iconBgCls = variant === 'arrival'
            ? 'bg-success text-blanco'
            : (variant === 'doc_review' ? 'bg-amarillo-sol text-on-warning' : 'bg-rojo-cta text-blanco');
        const titleCls = variant === 'arrival'
            ? 'text-success'
            : (variant === 'doc_review' ? 'text-on-warning' : 'text-error');
        const iconName = variant === 'arrival'
            ? 'flag'
            : (variant === 'doc_review' ? 'assignment_late' : 'warning');

        toast.className = `fixed top-20 left-4 right-4 sm:left-auto sm:right-4 z-[600] sm:max-w-sm bg-light-surface rounded-2xl p-4 shadow-xl border-2 flex items-start gap-3 ${borderCls}`;
        toast.innerHTML = `
            <span class="w-10 h-10 rounded-full ${iconBgCls} flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[20px]">${iconName}</span>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-extrabold uppercase ${titleCls}">${escapeHtml(title)}</p>
                <p class="text-xs text-light-on-surface mt-0.5">${escapeHtml(body)}</p>
                ${linkHref ? `<a href="${escapeHtml(linkHref)}" class="inline-block mt-1.5 text-[11px] font-bold text-azul-caribe underline">Revisar y aprobar ahora →</a>` : ''}
            </div>
        `;
        clearTimeout(adminToastTimer);
        adminToastTimer = setTimeout(() => { toast.classList.add('hidden'); }, 10000);
    }

    socket.on('driver:pending_approval', (al) => {
        if (!al?.driver_id) return;
        removeDriverMarker(al.driver_id);

        const banner = document.getElementById('admin-pending-doc-banner');
        if (banner) banner.classList.remove('hidden');

        const detailEl = document.getElementById('admin-pending-doc-detail');
        if (detailEl && al.driver_name) {
            const changedTxt = Array.isArray(al.changed_fields) && al.changed_fields.length > 0
                ? al.changed_fields.join(', ')
                : 'Datos del vehículo';
            detailEl.textContent = `Última solicitud: ${al.driver_name} (${changedTxt} • ${al.plate || ''}).`;
        }

        const list = document.getElementById('admin-pending-drivers-list');
        if (list) {
            const existingRow = list.querySelector(`[data-pending-driver-id="${CSS.escape(String(al.driver_id))}"]`);
            if (!existingRow) {
                const emptyRow = document.getElementById('empty-pending-drivers');
                if (emptyRow) emptyRow.remove();

                ['admin-pending-doc-count', 'admin-pending-drivers-count', 'admin-kpi-pending-count'].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = String(Number(el.textContent || 0) + 1);
                });

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const approvalUrl = `/admin/drivers/${encodeURIComponent(String(al.driver_id))}/approval`;
                const changedFieldsBadge = Array.isArray(al.changed_fields) && al.changed_fields.length > 0
                    ? ` • Cambio: ${escapeHtml(al.changed_fields.join(', '))}`
                    : '';
                const row = document.createElement('div');
                row.setAttribute('data-pending-driver-id', String(al.driver_id));
                row.className = 'p-3.5 rounded-xl bg-amarillo-soft/60 border border-amarillo-sol flex flex-wrap items-center justify-between gap-3';
                row.innerHTML = `
                    <div class="min-w-0">
                        <p class="text-[13px] font-semibold text-azul-caribe">${escapeHtml(al.driver_name || 'Conductor')}</p>
                        <p class="text-xs text-light-on-surface-variant tabular-nums">
                            Lic. ${escapeHtml(al.license_number || 'N/A')} • ${escapeHtml(`${al.brand || ''} ${al.model || ''}`.trim())} (${escapeHtml(al.plate || '')})${changedFieldsBadge}
                        </p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <form method="POST" action="${approvalUrl}">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                            <input type="hidden" name="_method" value="PATCH">
                            <input type="hidden" name="approval_status" value="approved">
                            <button type="submit" class="px-4 py-1.5 rounded-full bg-success hover:bg-aqua-deep text-blanco text-xs font-semibold cursor-pointer">¡Aprobar!</button>
                        </form>
                        <form method="POST" action="${approvalUrl}">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                            <input type="hidden" name="_method" value="PATCH">
                            <input type="hidden" name="approval_status" value="rejected">
                            <button type="submit" class="px-3 py-1.5 rounded-full border border-rojo-gotrip text-error text-xs font-semibold hover:bg-amarillo-soft cursor-pointer">Rechazar</button>
                        </form>
                    </div>
                `;
                list.prepend(row);
            }
        }
    });

    socket.on('trip:status', (updated) => {
        if (!updated || !updated.id) return;
        if (updated.status === 'completed' || updated.status === 'cancelled') {
            if (tripMarkers[updated.id]) {
                map.removeLayer(tripMarkers[updated.id]);
                delete tripMarkers[updated.id];
            }
            if (tripPlannedLines[updated.id]) {
                map.removeLayer(tripPlannedLines[updated.id]);
                delete tripPlannedLines[updated.id];
            }
            if (tripTrails[updated.id]) {
                map.removeLayer(tripTrails[updated.id]);
                delete tripTrails[updated.id];
            }
            delete fleetEntries[`trip:${updated.id}`];
            renderFleetChips();

            const row = document.querySelector(`tr[data-trip-row="${updated.id}"]`);
            if (row) {
                const badge = row.querySelector('td:nth-child(4) span');
                if (badge) {
                    badge.textContent = updated.status === 'completed' ? 'Completado' : 'Cancelado';
                    badge.className = `inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap ${updated.status === 'completed' ? 'bg-aqua-soft text-aqua-deep' : 'bg-amarillo-soft text-error'}`;
                }
            }
        }
    });

    socket.on('admin:alert', (al) => {
        const isArrival = al.event_type === 'trip_arrived';
        const isDocReview = al.event_type === 'driver_doc_review';
        const empty = document.getElementById('empty-alerts');
        if (empty) empty.remove();
        const kpiCounter = document.getElementById('admin-kpi-alert-counter');
        if (kpiCounter) kpiCounter.textContent = String(Number(kpiCounter.textContent || 0) + 1);
        const feedCounter = document.getElementById('admin-feed-alert-counter');
        if (feedCounter) feedCounter.textContent = String(Number(feedCounter.textContent || 0) + 1);

        const feed = document.getElementById('admin-alerts-feed');
        const card = document.createElement('div');
        card.className = isArrival
            ? 'p-3.5 rounded-xl bg-aqua-tint border-2 border-success flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-2.5'
            : (isDocReview
                ? 'p-3.5 rounded-xl bg-amarillo-soft border-2 border-amarillo-sol flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-2.5'
                : 'p-3.5 rounded-xl bg-amarillo-soft border border-rojo-gotrip flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-2.5');

        const headerText = isDocReview
            ? `Documentación / Actualización • ${escapeHtml(al.driver_name || 'Conductor')}`
            : `#TG-${String(al.trip_id || '').slice(0, 4).toUpperCase()} • EN VIVO`;

        const badgeHtml = isDocReview
            ? `<a href="{{ route('admin.conductores') }}" class="px-2.5 py-1 rounded-full bg-amarillo-sol text-on-warning text-[11px] font-bold whitespace-nowrap shrink-0 hover:opacity-90">DOC / APROBAR</a>`
            : `<span class="px-2.5 py-1 rounded-full ${isArrival ? 'bg-success' : 'bg-rojo-cta'} text-blanco text-[11px] font-bold whitespace-nowrap shrink-0">${isArrival ? 'LLEGADA' : escapeHtml(al.event_type)}</span>`;

        card.innerHTML = `
            <div class="min-w-0">
                <p class="text-[13px] font-bold text-azul-caribe tabular-nums break-words">${headerText}</p>
                <p class="text-xs text-light-on-surface break-words">${escapeHtml(al.message)}</p>
            </div>
            ${badgeHtml}
        `;
        feed.prepend(card);

        if (isDocReview) {
            showAdminToast('doc_review', 'Documentación y Vehículo por Aprobar', al.message, "{{ route('admin.conductores') }}");
        } else {
            showAdminToast(
                isArrival ? 'arrival' : 'alert',
                isArrival ? 'Alerta de Llegada al Destino' : `Alerta en Ruta (${al.event_type})`,
                al.message
            );
        }

        if (!isArrival && !isDocReview && al.lat && al.lng) {
            const trip = activeTripById[al.trip_id];
            upsertTripMarker(al.trip_id, al.lat, al.lng, `<strong>ALERTA: ${escapeHtml(al.event_type)}</strong><br>${escapeHtml(al.message)}`, {
                isAlert: true,
                category: trip?.vehicle_category || 'standard',
                badgeText: trip?.vehicle_plate || `#TG-${String(al.trip_id).slice(0, 4).toUpperCase()}`,
            });
            tripMarkers[al.trip_id]?.openPopup();
        }
    });
}
</script>
@endpush
