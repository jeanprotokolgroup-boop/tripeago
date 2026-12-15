@extends('layouts.app')
@section('title', 'TripeaGo — Panel del Chofer')

@php
    $isApproved = ($driverProfile['approval_status'] ?? 'pending') === 'approved';
    $isOnline = (bool) ($driverProfile['is_online'] ?? false);
    $completedHistory = collect($history)->where('status', 'completed');
    $earningsToday = $completedHistory->sum(fn ($h) => (float) ($h['final_fare_usd'] ?? $h['estimated_fare_usd'] ?? 0));
    $completedCount = $completedHistory->count();
@endphp

@section('header-extra')
    <form method="POST" action="{{ route('driver.availability.toggle') }}" class="hidden sm:block">
        @csrf
        @method('PATCH')
        <input type="hidden" name="is_online" value="{{ $isOnline ? '0' : '1' }}">
        <button type="submit" {{ !$isApproved ? 'disabled' : '' }}
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-azul-caribe text-xs font-bold shadow-xs cursor-pointer disabled:opacity-50">
            <span class="w-2.5 h-2.5 rounded-full {{ $isOnline ? 'bg-success' : 'bg-light-outline' }}"></span>
            <span>{{ $isOnline ? 'En el ruedo' : 'Desconectado' }}</span>
        </button>
    </form>
@endsection

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Columna izquierda (Figma 9._panel_del_chofer) -->
    <div id="panel" class="scroll-mt-24 lg:col-span-5 flex flex-col gap-5">
        <!-- Encabezado y toggle móvil/escritorio -->
        <div class="flex items-center justify-between gap-2">
            <div>
                <h1 class="font-headline text-2xl font-bold text-azul-caribe">Panel del Chofer</h1>
                <p class="text-sm text-light-on-surface-variant">
                    {{ $vehicle ? "{$vehicle['brand']} {$vehicle['model']} • {$vehicle['plate']}" : 'Sin nave registrada' }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-aqua-tint border border-aqua-splash text-xs font-bold text-aqua-deep tabular-nums">
                    {{ number_format((float) ($driverProfile['rating_avg'] ?? 5.0), 2) }} ★
                </span>
            </div>
        </div>

        <!-- Botón de disponibilidad visible en todos los tamaños (CU-10) -->
        <div class="flex items-center justify-between p-4 rounded-2xl bg-light-surface border border-light-outline-variant shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="w-3 h-3 rounded-full {{ $isOnline ? 'bg-success' : 'bg-light-outline' }}"></span>
                <div>
                    <p class="text-xs font-bold text-azul-caribe">Estado: {{ $isOnline ? 'En el ruedo' : 'Pausado' }}</p>
                    <p class="text-[11px] text-light-on-surface-variant">Aprobación: <strong class="uppercase">{{ $driverProfile['approval_status'] ?? 'pending' }}</strong></p>
                </div>
            </div>
            <form method="POST" action="{{ route('driver.availability.toggle') }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_online" value="{{ $isOnline ? '0' : '1' }}">
                <button type="submit" {{ !$isApproved ? 'disabled' : '' }}
                        class="px-4 py-2 rounded-full text-xs font-bold cursor-pointer {{ $isOnline ? 'bg-aqua-soft text-aqua-deep' : 'bg-rojo-cta text-blanco' }} disabled:opacity-40">
                    {{ $isOnline ? 'Pausar ruedo' : 'Activar ruedo' }}
                </button>
            </form>
        </div>

        <!-- Alerta de estatus suspendido por revisión documental / vehículo -->
        @if (session('warning_suspension') || !$isApproved)
            <div class="p-4 rounded-2xl bg-amarillo-soft border-2 border-amarillo-sol shadow-xs flex items-start gap-3">
                <span class="w-9 h-9 rounded-full bg-amarillo-sol text-on-warning flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">assignment_late</span>
                </span>
                <div class="min-w-0 flex-1 space-y-0.5">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-on-warning">Ruedo Suspendido — Presenta tus documentos ante Administración</p>
                    <p class="text-xs text-light-on-surface leading-snug">
                        {{ session('warning_suspension') ?? 'Tu cuenta permanece suspendida hasta presentar los documentos del cambio ante la Administración y recibir aprobación. No podrás activarte en el ruedo hasta ser aprobado.' }}
                    </p>
                </div>
            </div>
        @endif

        <!-- Alerta de Llegada al Destino al culminar la carrera -->
        @if (session('arrival_alert'))
            @php $arr = session('arrival_alert'); @endphp
            <div class="p-4 rounded-2xl bg-aqua-tint border-2 border-success shadow-sm flex items-start gap-3">
                <span class="w-10 h-10 rounded-full bg-success text-blanco flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">flag</span>
                </span>
                <div class="min-w-0 flex-1 space-y-0.5">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-success">Alerta de Llegada al Destino</p>
                    <p class="text-sm font-bold text-azul-caribe truncate">{{ $arr['destination'] ?? 'Destino alcanzado' }}</p>
                    <p class="text-xs text-light-on-surface">
                        Tarifa final: <strong class="tabular-nums">${{ $arr['final_usd'] }}</strong> (Bs. {{ $arr['final_ves'] }}) • Pasajero en pantalla de calificación y Central Admin notificado.
                    </p>
                </div>
            </div>
        @endif

        <!-- Tarjetas KPI del chofer (Figma 9) -->
        <section class="grid grid-cols-2 gap-3">
            <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-xs flex flex-col gap-1">
                <span class="text-[11px] font-semibold text-light-on-surface-variant">Lo que hiciste</span>
                <span class="font-headline text-2xl font-extrabold text-azul-caribe tabular-nums">${{ number_format($earningsToday, 2) }}</span>
            </article>
            <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-xs flex flex-col gap-1">
                <span class="text-[11px] font-semibold text-light-on-surface-variant">Carreritas listas</span>
                <span class="font-headline text-2xl font-extrabold text-azul-caribe tabular-nums">{{ $completedCount }}</span>
            </article>
        </section>

        <!-- Viaje Activo (CU-12 / CU-13) o Solicitud Entrante (CU-11) -->
        <section id="solicitudes" class="scroll-mt-24">
            @if ($activeTrip)
                <article class="w-full bg-light-surface border-2 border-aqua-splash rounded-3xl p-5 shadow-sm flex flex-col gap-4">
                    <header class="flex items-center justify-between gap-2">
                        <div>
                            <span class="inline-block px-3 py-0.5 rounded-full {{ $activeTrip['status'] === 'in_progress' ? 'bg-azul-caribe text-blanco' : 'bg-amarillo-sol text-on-warning' }} text-[11px] font-bold mb-1">
                                {{ $activeTrip['status'] === 'accepted' ? 'Rumbo al pasajero' : '¡En la vía! (GPS WSS activo)' }}
                            </span>
                            <h2 class="font-title font-bold text-base text-azul-caribe">{{ $activeTrip['passenger_name'] ?? 'Pasajero' }}</h2>
                        </div>
                        <span class="font-headline text-2xl font-extrabold text-azul-caribe tabular-nums">
                            ${{ number_format((float) $activeTrip['estimated_fare_usd'], 2) }}
                        </span>
                    </header>

                    @php
                        $activePayCash = ($activeTrip['payment_method'] ?? 'pago_movil') === 'cash';
                    @endphp
                    <div id="driver-payment-method-badge" class="px-3.5 py-2.5 rounded-xl border text-xs font-semibold flex items-center gap-2 {{ $activePayCash ? 'bg-amarillo-soft border-amarillo-sol text-on-warning' : 'bg-aqua-tint border-aqua-splash text-aqua-deep' }}">
                        <span class="material-symbols-outlined text-[18px]">payments</span>
                        <span id="driver-payment-method-text">
                            {{ $activePayCash ? '💵 El pasajero canceló el Pago Móvil y pagará en EFECTIVO.' : '📱 Tus datos de Pago Móvil fueron enviados al pasajero.' }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-2 text-sm p-3.5 rounded-2xl bg-light-surface-ivory border border-light-outline-variant">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-aqua-splash shrink-0"></span>
                            <p class="text-light-on-surface">Buscas en: {{ $activeTrip['origin_address'] }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-rojo-gotrip shrink-0"></span>
                            <p class="text-light-on-surface-variant">Dejas en: {{ $activeTrip['destination_address'] }}</p>
                        </div>
                    </div>

                    @if ($activeTrip['status'] === 'accepted')
                        <form method="POST" action="{{ route('driver.trips.start', ['id' => $activeTrip['id']]) }}">
                            @csrf
                            <button type="submit" class="w-full py-3.5 rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco font-semibold text-[15px] shadow-sm cursor-pointer">
                                ¡Arrancar viaje! (Activar GPS WSS)
                            </button>
                        </form>
                    @elseif ($activeTrip['status'] === 'in_progress')
                        <div class="p-3.5 rounded-2xl bg-aqua-tint border border-aqua-splash space-y-2.5 text-xs">
                            <div class="flex items-center justify-between gap-2 font-bold text-aqua-deep">
                                <span>Telemetría GPS en vivo (WSS)</span>
                                <span id="driver-wss-status">Conectando...</span>
                            </div>

                            <!-- Selector de fuente GPS: Simulador por calles reales vs GPS real del dispositivo -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="inline-flex rounded-full bg-light-surface border border-light-outline-variant p-0.5">
                                    <button type="button" data-gps-mode="sim" onclick="setGpsMode('sim')"
                                            class="gps-mode-btn px-3 py-1 rounded-full text-[11px] font-bold bg-azul-caribe text-blanco cursor-pointer transition">
                                        Simulador en calles
                                    </button>
                                    <button type="button" data-gps-mode="real" onclick="setGpsMode('real')"
                                            class="gps-mode-btn px-3 py-1 rounded-full text-[11px] font-bold text-azul-caribe hover:bg-aqua-tint cursor-pointer transition">
                                        GPS Real
                                    </button>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" id="driver-sim-toggle" onclick="toggleSimulation()"
                                            class="px-2.5 py-1 rounded-full bg-light-surface border border-aqua-splash text-azul-caribe font-bold text-[11px] cursor-pointer">
                                        ⏸ Pausar
                                    </button>
                                    <span id="driver-sim-progress" class="font-bold text-azul-caribe tabular-nums text-[11px]">0% • 0.0 km</span>
                                </div>
                            </div>

                            <div id="driver-gps-log" class="text-[11px] font-mono text-grafito/80">Preparando ruta por calles reales...</div>
                            <div class="flex flex-wrap gap-2 pt-0.5">
                                <button type="button" onclick="simulateSpeeding()" class="px-3 py-1 rounded-full bg-amarillo-sol text-on-warning font-bold cursor-pointer">
                                    Simular 122 km/h (alerta)
                                </button>
                                <button type="button" onclick="simulateDeviation()" class="px-3 py-1 rounded-full bg-rojo-gotrip text-blanco font-bold cursor-pointer">
                                    Simular desvío (+900 m)
                                </button>
                            </div>
                        </div>

                        <div id="driver-arrival-alert" class="hidden p-3.5 rounded-2xl bg-aqua-tint border-2 border-success flex items-center gap-3 text-xs text-aqua-deep font-semibold">
                            <span class="material-symbols-outlined text-[22px] text-success shrink-0">flag</span>
                            <span id="driver-arrival-alert-text">¡Llegaste al destino! Culminando la carrerita, notificando a Central Admin y enviando calificación al pasajero...</span>
                        </div>

                        <form id="driver-complete-trip-form" method="POST" action="{{ route('driver.trips.complete', ['id' => $activeTrip['id']]) }}">
                            @csrf
                            <button type="submit" class="w-full py-3.5 rounded-full bg-success hover:bg-aqua-deep text-blanco font-semibold text-[15px] shadow-sm cursor-pointer">
                                ¡Llegamos! Completar viaje
                            </button>
                        </form>
                    @endif
                </article>
            @else
                <div class="flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-title font-bold text-base text-azul-caribe">Carreritas disponibles</h2>
                        <button type="button" onclick="window.location.reload()" class="text-xs font-semibold text-aqua-deep hover:underline cursor-pointer">Actualizar</button>
                    </div>

                    @if (!$isApproved)
                        <div class="p-4 rounded-2xl bg-amarillo-soft border border-amarillo-sol text-xs text-on-warning font-semibold">
                            Tu perfil de chofer está pendiente de aprobación por Central Admin.
                        </div>
                    @elseif (empty($availableTrips))
                        <article class="bg-light-surface border border-light-outline-variant rounded-3xl p-6 text-center space-y-2">
                            <span class="material-symbols-outlined text-aqua-splash text-[36px]">radar</span>
                            <p class="font-title font-bold text-sm text-azul-caribe">Esperando solicitudes cercanas...</p>
                            <p class="text-xs text-light-on-surface-variant">En cuanto un pana pida una carrerita, aparecerá aquí al instante por WSS.</p>
                        </article>
                    @else
                        @foreach ($availableTrips as $req)
                            <article class="w-full bg-light-surface border-2 border-aqua-splash rounded-3xl p-5 shadow-sm flex flex-col gap-4">
                                <header class="flex items-center justify-between gap-2">
                                    <div>
                                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-amarillo-sol text-on-warning text-[11px] font-bold mb-1">¡Salió carrerita!</span>
                                        <h3 class="font-title font-bold text-base text-azul-caribe tabular-nums">
                                            {{ $req['estimated_distance_km'] }} km • {{ $req['passenger_name'] ?? 'Pasajero' }}
                                        </h3>
                                    </div>
                                    <span class="font-headline text-2xl font-extrabold text-azul-caribe tabular-nums">
                                        ${{ number_format((float) $req['estimated_fare_usd'], 2) }}
                                    </span>
                                </header>

                                <div class="flex flex-col gap-2 text-sm p-3 rounded-2xl bg-light-surface-ivory border border-light-outline-variant">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full bg-aqua-splash shrink-0"></span>
                                        <p class="text-light-on-surface">Buscas en: {{ $req['origin_address'] }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full bg-rojo-gotrip shrink-0"></span>
                                        <p class="text-light-on-surface-variant">Dejas en: {{ $req['destination_address'] }}</p>
                                    </div>
                                </div>

                                <footer class="grid grid-cols-2 gap-2.5">
                                    <form method="POST" action="{{ route('driver.trips.reject', ['id' => $req['id']]) }}">
                                        @csrf
                                        <button type="submit" class="w-full py-3 rounded-full border border-light-outline-variant text-azul-caribe font-semibold text-sm hover:bg-aqua-tint cursor-pointer">Paso</button>
                                    </form>
                                    <form method="POST" action="{{ route('driver.trips.accept', ['id' => $req['id']]) }}">
                                        @csrf
                                        <button type="submit" class="w-full py-3 rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco font-semibold text-sm shadow-sm cursor-pointer">¡Agarrar viaje!</button>
                                    </form>
                                </footer>
                            </article>
                        @endforeach
                    @endif
                </div>
            @endif
        </section>

        <!-- Barra de preferencias Figma -->
        <div class="flex items-center justify-between px-4 py-3 rounded-2xl bg-light-surface border border-light-outline-variant text-xs">
            <span class="inline-flex items-center gap-2 text-light-on-surface-variant font-medium">
                <span class="material-symbols-outlined text-[20px] text-aqua-deep">payments</span>
                Aceptando Pago Móvil y Verdes
            </span>
            <span class="font-bold text-aqua-deep">Alta demanda</span>
        </div>

        <!-- Mi Nave / Vehículo (CU-09) -->
        <section id="vehiculo" class="scroll-mt-24 bg-light-surface border border-light-outline-variant rounded-3xl p-5 shadow-xs space-y-3">
            <h2 class="font-title font-bold text-base text-azul-caribe">Mi Nave / Vehículo (CU-09)</h2>
            <form method="POST" action="{{ route('driver.vehicle.save') }}" class="grid grid-cols-2 gap-2.5 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="font-semibold text-azul-caribe">Placa</label>
                    <input type="text" name="plate" required value="{{ old('plate', $vehicle['plate'] ?? '') }}" placeholder="AB482CD"
                           class="w-full mt-0.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant px-2.5 py-2 uppercase">
                </div>
                <div>
                    <label class="font-semibold text-azul-caribe">Categoría</label>
                    <select name="category" class="w-full mt-0.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant px-2.5 py-2">
                        @foreach (['standard' => 'TripeaGo Auto', 'comfort' => 'Full Equipo', 'xl' => 'Camionetón', 'moto' => 'Moto Al Tiro'] as $k => $lbl)
                            <option value="{{ $k }}" {{ ($vehicle['category'] ?? 'standard') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-2 px-3 py-2 rounded-xl bg-amarillo-soft/70 border border-amarillo-sol/60 text-[11px] text-on-warning font-medium">
                    Cualquier cambio en los datos del vehículo (categoría, placa, marca, modelo, año, color o puestos) suspenderá tu ruedo automáticamente hasta presentar los documentos del cambio ante Administración y recibir aprobación.
                </div>
                <div>
                    <label class="font-semibold text-azul-caribe">Marca</label>
                    <input type="text" name="brand" required value="{{ old('brand', $vehicle['brand'] ?? '') }}" placeholder="Toyota"
                           class="w-full mt-0.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant px-2.5 py-2">
                </div>
                <div>
                    <label class="font-semibold text-azul-caribe">Modelo</label>
                    <input type="text" name="model" required value="{{ old('model', $vehicle['model'] ?? '') }}" placeholder="Corolla"
                           class="w-full mt-0.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant px-2.5 py-2">
                </div>
                <div>
                    <label class="font-semibold text-azul-caribe">Año</label>
                    <input type="number" name="year" required min="1980" max="2035" value="{{ old('year', $vehicle['year'] ?? 2022) }}"
                           class="w-full mt-0.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant px-2.5 py-2">
                </div>
                <div>
                    <label class="font-semibold text-azul-caribe">Color</label>
                    <input type="text" name="color" required value="{{ old('color', $vehicle['color'] ?? '') }}" placeholder="Blanco Perla"
                           class="w-full mt-0.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant px-2.5 py-2">
                </div>
                <input type="hidden" name="seats" value="{{ $vehicle['seats'] ?? 4 }}">
                <div class="col-span-2 pt-1">
                    <button type="submit" class="w-full py-2.5 rounded-full bg-azul-caribe hover:bg-aqua-deep text-blanco font-semibold cursor-pointer">
                        Guardar datos de mi nave
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- Columna derecha: Mapa de zona activa (Leaflet) + Historial -->
    <div class="lg:col-span-7 flex flex-col gap-5">
        <section class="relative bg-aqua-tint rounded-3xl border border-light-outline-variant shadow-sm overflow-hidden min-h-[420px] lg:min-h-[540px]">
            <div id="driver-map" class="w-full h-[420px] lg:h-[540px]"></div>
            <div class="absolute top-4 left-14 z-[400] inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant shadow-sm pointer-events-none">
                <span class="w-2.5 h-2.5 rounded-full {{ $isOnline ? 'bg-success' : 'bg-amarillo-sol' }}"></span>
                <span class="text-xs font-semibold text-azul-caribe">Alta Vista, Puerto Ordaz • Emisión GPS WSS solo en in_progress</span>
            </div>
        </section>

        <section id="historial" class="scroll-mt-24 bg-light-surface border border-light-outline-variant rounded-3xl p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-title font-bold text-base text-azul-caribe">Historial de tus carreritas</h2>
                <span class="px-3 py-0.5 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold">{{ count($history) }} viajes</span>
            </div>
            @forelse ($history as $h)
                <div class="p-3.5 rounded-2xl bg-light-surface-ivory border border-light-outline-variant flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-bold text-azul-caribe truncate">{{ $h['origin_address'] }} → {{ $h['destination_address'] }}</p>
                        <p class="text-light-on-surface-variant">{{ strtoupper($h['status']) }} • {{ $h['passenger_name'] ?? 'Pasajero' }} @if (!empty($h['rating_score'])) • {{ $h['rating_score'] }} ★ @endif</p>
                    </div>
                    <span class="font-headline font-bold text-base text-azul-caribe tabular-nums shrink-0">
                        ${{ number_format((float) ($h['final_fare_usd'] ?? $h['estimated_fare_usd']), 2) }}
                    </span>
                </div>
            @empty
                <p class="text-xs text-light-on-surface-variant">Aún no tienes viajes completados.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
const activeTrip = @json($activeTrip);
const driverIsOnline = @json((bool) ($driverProfile['is_online'] ?? false));
const plannedPolylineInitial = @json($plannedPolyline ?? []);
const routePoints = @json($routePoints ?? []);
const socketToken = @json($socketToken);
const wsUrl = @json($wsUrl);
const routeUtils = window.tripeagoRouteUtils;

const initLat = activeTrip ? activeTrip.origin_lat : 8.2974;
const initLng = activeTrip ? activeTrip.origin_lng : -62.7421;
const map = L.map('driver-map').setView([initLat, initLng], 15);
window.tripeagoAttachMapLayers(map);

let driverMarker = L.circleMarker([initLat, initLng], {
    radius: 11, color: '#FFFFFF', weight: 3, fillColor: '#FFC247', fillOpacity: 1
}).addTo(map).bindPopup('Tu posición');

let streetPath = activeTrip
    ? (Array.isArray(plannedPolylineInitial) && plannedPolylineInitial.length >= 2
        ? plannedPolylineInitial
        : [[activeTrip.origin_lat, activeTrip.origin_lng], [activeTrip.destination_lat, activeTrip.destination_lng]])
    : [];
let streetReady = streetPath.length >= 3;
let simDistanceMeters = 0;
let simPaused = false;
let simCompleting = false;
let gpsIntervalId = null;
let gpsMode = 'sim';
let plannedLine = null;
let traveledLine = null;
let socket = null;
let lastProj = null;

function updateSimProgressLabel() {
    const el = document.getElementById('driver-sim-progress');
    if (!el || !routeUtils || streetPath.length < 2) return;
    const totalLen = Math.max(1, routeUtils.totalLengthMeters(streetPath));
    const pct = Math.max(0, Math.min(100, Math.round((simDistanceMeters / totalLen) * 100)));
    el.textContent = `${pct}% • ${(simDistanceMeters / 1000).toFixed(1)} / ${(totalLen / 1000).toFixed(1)} km`;
}

function syncFromRouteHistory() {
    if (!activeTrip || !routeUtils || streetPath.length < 2) return;
    const totalLen = routeUtils.totalLengthMeters(streetPath);
    if (routePoints && routePoints.length > 0) {
        const lastPt = routePoints[routePoints.length - 1];
        const p = routeUtils.projectOntoPolyline(lastPt.lat, lastPt.lng, streetPath);
        if (p.distanceMeters <= 150) {
            lastProj = p;
            simDistanceMeters = p.progressRatio * totalLen;
            driverMarker.setLatLng(p.point);
            traveledLine?.setLatLngs(routeUtils.slicePolylineBetweenDistances(streetPath, 0, simDistanceMeters));
            updateSimProgressLabel();
            return;
        }
    }
    simDistanceMeters = 0;
    lastProj = routeUtils.pointAtDistance(streetPath, 0);
    driverMarker.setLatLng(streetPath[0]);
    traveledLine?.setLatLngs([streetPath[0]]);
    updateSimProgressLabel();
}

if (activeTrip) {
    L.circleMarker([activeTrip.origin_lat, activeTrip.origin_lng], { radius: 8, color: '#fff', weight: 2.5, fillColor: '#176078', fillOpacity: 1 }).addTo(map).bindPopup('Origen');
    L.circleMarker([activeTrip.destination_lat, activeTrip.destination_lng], { radius: 9, color: '#fff', weight: 2.5, fillColor: '#E34245', fillOpacity: 1 }).addTo(map).bindPopup('Destino');

    plannedLine = L.polyline(streetPath, { color: '#176078', weight: 5, opacity: 0.7, dashArray: '8 6' }).addTo(map);
    traveledLine = L.polyline([streetPath[0]], { color: '#00E5FF', weight: 6, opacity: 0.95 }).addTo(map);

    if (streetReady) {
        syncFromRouteHistory();
    }
    map.fitBounds(plannedLine.getBounds(), { padding: [50, 50] });

    if (routeUtils) {
        routeUtils.ensureStreetPolyline(
            plannedPolylineInitial,
            activeTrip.origin_lat,
            activeTrip.origin_lng,
            activeTrip.destination_lat,
            activeTrip.destination_lng
        ).then((resolved) => {
            if (Array.isArray(resolved) && resolved.length >= 2) {
                streetPath = resolved;
                streetReady = true;
                plannedLine.setLatLngs(streetPath);
                map.fitBounds(plannedLine.getBounds(), { padding: [50, 50] });
                syncFromRouteHistory();
                if (socket && socket.connected && activeTrip.status === 'in_progress' && gpsMode === 'sim' && !simPaused) {
                    setTimeout(() => emitStreetStep(), 400);
                }
            }
        });
    }
}

function setGpsMode(mode) {
    gpsMode = mode === 'real' ? 'real' : 'sim';
    document.querySelectorAll('.gps-mode-btn').forEach(btn => {
        const active = btn.getAttribute('data-gps-mode') === gpsMode;
        btn.className = active
            ? 'gps-mode-btn px-3 py-1 rounded-full text-[11px] font-bold bg-azul-caribe text-blanco cursor-pointer transition'
            : 'gps-mode-btn px-3 py-1 rounded-full text-[11px] font-bold text-azul-caribe hover:bg-aqua-tint cursor-pointer transition';
    });
    const toggleBtn = document.getElementById('driver-sim-toggle');
    if (toggleBtn) toggleBtn.classList.toggle('hidden', gpsMode === 'real');
    const logEl = document.getElementById('driver-gps-log');
    if (logEl) {
        logEl.textContent = gpsMode === 'real'
            ? 'Modo GPS Real activo: usando ubicación física del dispositivo...'
            : 'Modo Simulador en calles activo: siguiendo ruta real OSRM...';
    }
}

function toggleSimulation() {
    simPaused = !simPaused;
    const btn = document.getElementById('driver-sim-toggle');
    if (btn) btn.textContent = simPaused ? '▶ Reanudar' : '⏸ Pausar';
}

function emitGpsPayload(lat, lng, speedKmh = 42.0, heading = 210.0, tag = 'GPS en vía') {
    if (!socket || !activeTrip || activeTrip.status !== 'in_progress') return;
    map.panTo([lat, lng], { animate: true });

    const payload = {
        trip_id: activeTrip.id,
        lat: Number(lat.toFixed(6)),
        lng: Number(lng.toFixed(6)),
        speed_kmh: speedKmh,
        heading,
        recorded_at: new Date().toISOString()
    };
    socket.emit('trip:location', payload, (ack) => {
        const logEl = document.getElementById('driver-gps-log');
        if (logEl) {
            logEl.textContent = ack?.ok
                ? `${tag} (${payload.lat}, ${payload.lng}) @ ${speedKmh.toFixed(0)} km/h • Rumbo ${Math.round(heading)}° — ${new Date().toLocaleTimeString()}`
                : `Error GPS: ${ack?.error || 'sin respuesta'}`;
        }
    });
}

function sendGpsPoint(lat, lng, speedKmh = 42.0, heading = 210.0) {
    if (!socket || !activeTrip || activeTrip.status !== 'in_progress') return;

    if (routeUtils && streetPath.length >= 2 && traveledLine) {
        const proj = routeUtils.projectOntoPolyline(lat, lng, streetPath);
        if (proj.distanceMeters <= 150) {
            const segment = lastProj ? routeUtils.slicePolylineBetween(streetPath, lastProj, proj) : [proj.point];
            routeUtils.animateMarker(driverMarker, segment, 2300);
            traveledLine.setLatLngs(routeUtils.slicePolylineUpTo(streetPath, proj));
            lastProj = proj;
        } else {
            driverMarker.setLatLng([lat, lng]);
            traveledLine.addLatLng([lat, lng]);
        }
    } else {
        driverMarker.setLatLng([lat, lng]);
        traveledLine?.addLatLng([lat, lng]);
    }
    emitGpsPayload(lat, lng, speedKmh, heading, 'GPS real');
}

function simulateSpeeding() {
    if (!activeTrip || !routeUtils || streetPath.length < 2) return;
    const totalLen = routeUtils.totalLengthMeters(streetPath);
    const cur = routeUtils.pointAtDistance(streetPath, Math.min(totalLen, Math.max(80, simDistanceMeters)));
    driverMarker.setLatLng(cur.point);
    emitGpsPayload(cur.point[0], cur.point[1], 122.5, cur.heading, 'ALERTA velocidad');
}

function simulateDeviation() {
    if (!activeTrip || !routeUtils || streetPath.length < 2) return;
    const totalLen = routeUtils.totalLengthMeters(streetPath);
    const cur = routeUtils.pointAtDistance(streetPath, Math.min(totalLen, Math.max(80, simDistanceMeters)));
    const devLat = cur.point[0] + 0.0075;
    const devLng = cur.point[1] + 0.0075;
    driverMarker.setLatLng([devLat, devLng]);
    traveledLine?.addLatLng([devLat, devLng]);
    emitGpsPayload(devLat, devLng, 48.0, 90, 'ALERTA desvío');
}

function emitIdleDriverLocation() {
    if (!socket || !socket.connected || activeTrip || !driverIsOnline) return;
    const sendIdle = (lat, lng) => {
        driverMarker?.setLatLng([lat, lng]);
        socket.emit('driver:location', {
            lat: Number(lat),
            lng: Number(lng),
            speed_kmh: 0,
            heading: 0,
            recorded_at: new Date().toISOString()
        });
    };
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const { latitude, longitude } = pos.coords;
                if (latitude >= 0.6 && latitude <= 12.2 && longitude >= -73.4 && longitude <= -59.8) {
                    sendIdle(latitude, longitude);
                } else {
                    sendIdle(8.2974, -62.7421);
                }
            },
            () => sendIdle(8.2974, -62.7421),
            { enableHighAccuracy: true, timeout: 2200 }
        );
    } else {
        sendIdle(8.2974, -62.7421);
    }
}

if (socketToken && typeof io !== 'undefined') {
    socket = io(wsUrl, { auth: { token: socketToken }, transports: ['websocket', 'polling'] });
    if (window.tripeagoBindSessionSocketEvents) window.tripeagoBindSessionSocketEvents(socket);
    socket.on('connect', () => {
        const stEl = document.getElementById('driver-wss-status');
        if (stEl) stEl.textContent = '● WSS Activo';
        if (activeTrip) {
            socket.emit('trip:join', { trip_id: activeTrip.id });
            if (activeTrip.status === 'in_progress' && gpsMode === 'sim' && !simPaused && streetReady) {
                setTimeout(() => emitStreetStep(), 600);
            }
        } else if (driverIsOnline) {
            emitIdleDriverLocation();
        }
    });
    if (!activeTrip && driverIsOnline) {
        setInterval(emitIdleDriverLocation, 15000);
    }
    socket.on('trip:requested', () => {
        if (!activeTrip) window.location.reload();
    });
    socket.on('trip:status', (updated) => {
        if (activeTrip && updated.id === activeTrip.id && (updated.status !== activeTrip.status || updated.destination_address !== activeTrip.destination_address)) {
            if (!simCompleting) window.location.reload();
        }
    });
    socket.on('trip:arrived', (al) => {
        if (activeTrip && al.trip_id === activeTrip.id) {
            const box = document.getElementById('driver-arrival-alert');
            const txt = document.getElementById('driver-arrival-alert-text');
            if (txt && al.message) txt.textContent = al.message;
            if (box) box.classList.remove('hidden');
        }
    });
    socket.on('trip:payment_method', (evt) => {
        if (activeTrip && evt && evt.trip_id === activeTrip.id) {
            const badge = document.getElementById('driver-payment-method-badge');
            const txt = document.getElementById('driver-payment-method-text');
            const isCash = evt.payment_method === 'cash';
            if (badge) {
                badge.className = 'px-3.5 py-2.5 rounded-xl border text-xs font-semibold flex items-center gap-2 ' +
                    (isCash ? 'bg-amarillo-soft border-amarillo-sol text-on-warning' : 'bg-aqua-tint border-aqua-splash text-aqua-deep');
            }
            if (txt) {
                txt.textContent = isCash
                    ? '💵 El pasajero canceló el Pago Móvil y pagará en EFECTIVO.'
                    : '📱 Tus datos de Pago Móvil fueron enviados al pasajero.';
            }
        }
    });

    if (activeTrip && activeTrip.status === 'in_progress') {
        gpsIntervalId = setInterval(() => {
            if (simCompleting) return;
            if (gpsMode === 'real') {
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            const { latitude, longitude, speed, heading } = pos.coords;
                            if (latitude >= 0.6 && latitude <= 12.2 && longitude >= -73.4 && longitude <= -59.8) {
                                sendGpsPoint(latitude, longitude, speed ? speed * 3.6 : 38.0, heading || 180);
                            } else {
                                const logEl = document.getElementById('driver-gps-log');
                                if (logEl) logEl.textContent = 'GPS del dispositivo fuera de Venezuela; usa Simulador en calles.';
                            }
                        },
                        () => {
                            const logEl = document.getElementById('driver-gps-log');
                            if (logEl) logEl.textContent = 'Sin señal GPS del dispositivo; cambia a Simulador en calles.';
                        },
                        { enableHighAccuracy: true, timeout: 2200 }
                    );
                }
            } else if (!simPaused && streetReady) {
                emitStreetStep();
            }
        }, 2500);
    }
}

function showDriverArrivalBanner(msg) {
    const box = document.getElementById('driver-arrival-alert');
    const txt = document.getElementById('driver-arrival-alert-text');
    if (txt && msg) txt.textContent = msg;
    if (box) box.classList.remove('hidden');
}

function emitStreetStep() {
    if (simCompleting || !activeTrip || activeTrip.status !== 'in_progress' || !routeUtils || streetPath.length < 2) return;
    const totalLen = Math.max(1, routeUtils.totalLengthMeters(streetPath));
    const stepMeters = Math.max(45, Math.min(110, totalLen / 32));

    const prevDist = simDistanceMeters;
    const nextDist = Math.min(totalLen, prevDist + stepMeters);
    const cur = routeUtils.pointAtDistance(streetPath, nextDist);
    const segment = routeUtils.slicePolylineBetweenDistances(streetPath, prevDist, cur.distanceMeters);

    simDistanceMeters = cur.distanceMeters;
    lastProj = cur;

    routeUtils.animateMarker(driverMarker, segment, 2100);
    traveledLine?.setLatLngs(routeUtils.slicePolylineBetweenDistances(streetPath, 0, cur.distanceMeters));
    updateSimProgressLabel();

    const arrived = nextDist >= totalLen - 1;
    const speed = arrived ? 0 : (34 + (Math.round(cur.distanceMeters / 40) % 14));
    emitGpsPayload(cur.point[0], cur.point[1], speed, cur.heading, arrived ? '¡Llegada al destino!' : 'Simulador en calles');

    if (arrived) {
        simCompleting = true;
        simPaused = true;
        if (gpsIntervalId) {
            clearInterval(gpsIntervalId);
            gpsIntervalId = null;
        }
        const prog = document.getElementById('driver-sim-progress');
        if (prog) prog.textContent = `100% • ${(totalLen / 1000).toFixed(1)} km (Destino alcanzado)`;
        showDriverArrivalBanner('¡Llegaste al destino! Culminando la carrerita, notificando a Central Admin y enviando calificación al pasajero...');
        setTimeout(() => {
            document.getElementById('driver-complete-trip-form')?.submit();
        }, 1200);
    }
}
</script>
@endpush
