@extends('layouts.app')
@section('title', 'TripeaGo — Mis Viajes y Perfil')

@php
    $userInitials = collect(explode(' ', trim($user['full_name'] ?? 'TG')))
        ->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

    $tripsCol = collect($trips);
    $totalSpent = $tripsCol->where('status', 'completed')
        ->sum(fn ($t) => (float) ($t['final_fare_usd'] ?? $t['estimated_fare_usd'] ?? 0));

    // Últimos 3 conductores reales de los viajes (con respaldo si tiene menos de 3)
    $recentDrivers = $tripsCol
        ->filter(fn ($t) => !empty($t['driver_name']))
        ->unique('driver_name')
        ->take(3)
        ->map(fn ($t) => [
            'name' => $t['driver_name'],
            'vehicle' => trim(($t['vehicle_brand'] ?? '').' '.($t['vehicle_model'] ?? '').' '.($t['vehicle_color'] ?? '')) . (!empty($t['vehicle_plate']) ? ' • '.$t['vehicle_plate'] : ''),
        ])
        ->values();

    $fallbackDrivers = collect([
        ['name' => 'Carlos Mendoza', 'vehicle' => 'Toyota Corolla Blanco • AB482CD'],
        ['name' => 'Luis Herrera', 'vehicle' => 'Bera SBR • AA731K'],
        ['name' => 'Pedro Navarro', 'vehicle' => 'Chevrolet Spark • AC910PQ'],
    ]);
    foreach ($fallbackDrivers as $fd) {
        if ($recentDrivers->count() >= 3) break;
        if (!$recentDrivers->contains('name', $fd['name'])) {
            $recentDrivers->push($fd);
        }
    }

    // Últimas 3 direcciones reales (con respaldo en Alta Vista, Puerto Ordaz)
    $recentAddresses = $tripsCol
        ->flatMap(fn ($t) => [$t['destination_address'] ?? null, $t['origin_address'] ?? null])
        ->filter()
        ->unique()
        ->take(3)
        ->values();

    $fallbackAddresses = [
        'C.C. Orinokia Mall, Alta Vista, Puerto Ordaz',
        'Aeropuerto Manuel Carlos Piar, Puerto Ordaz',
        'Unare II, Paseo Caroní, Puerto Ordaz',
    ];
    foreach ($fallbackAddresses as $fa) {
        if ($recentAddresses->count() >= 3) break;
        if (!$recentAddresses->contains($fa)) {
            $recentAddresses->push($fa);
        }
    }
    $defaultTags = ['Casa', 'Trabajo', 'Favorito'];
@endphp

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-6 pb-24 lg:pb-8 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- ====================================================================== -->
    <!-- COLUMNA IZQUIERDA: Perfil, Métodos de pago, Últimos 3 conductores      -->
    <!-- ====================================================================== -->
    <div id="perfil" class="scroll-mt-24 lg:col-span-5 flex flex-col gap-5">
        <!-- Tarjeta de perfil -->
        <section aria-label="Perfil de pasajero" class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-4 min-w-0">
                    <button type="button" id="open-avatar-studio-btn"
                            onclick="window.tripeagoOpenAvatarStudio({ mode: 'self' })"
                            title="Cambiar foto o elegir avatar"
                            aria-label="Cambiar foto de perfil o avatar"
                            class="group relative w-16 h-16 lg:w-20 lg:h-20 rounded-full border-2 border-aqua-splash bg-aqua-tint flex items-center justify-center font-headline text-2xl font-extrabold text-azul-caribe shrink-0 cursor-pointer overflow-visible">
                        @if (!empty($user['avatar_url']))
                            <img src="{{ $user['avatar_url'] }}" alt="Avatar de {{ $user['full_name'] ?? 'Pasajero' }}"
                                 class="w-full h-full rounded-full object-cover">
                        @else
                            <span>{{ $userInitials }}</span>
                        @endif
                        <span class="absolute -bottom-1 -right-1 w-7 h-7 rounded-full bg-rojo-cta group-hover:bg-rojo-gotrip text-blanco flex items-center justify-center border-2 border-blanco shadow-xs transition">
                            <span class="material-symbols-outlined text-[15px]">photo_camera</span>
                        </span>
                    </button>
                    <div class="min-w-0">
                        <h1 class="font-headline text-xl font-bold text-azul-caribe truncate">{{ $user['full_name'] ?? 'Pasajero' }}</h1>
                        <p class="text-sm text-light-on-surface-variant truncate">{{ $user['phone'] ?? $user['email'] }} • 4.9 ★</p>
                        <button type="button" onclick="document.getElementById('open-avatar-studio-btn').click()"
                                class="mt-1 inline-flex items-center gap-1 text-xs font-bold text-rojo-cta hover:underline cursor-pointer">
                            <span class="material-symbols-outlined text-[14px]">face_retouching_natural</span>
                            <span>Cambiar foto o elegir avatar</span>
                        </button>
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('edit-profile-box').classList.toggle('hidden')"
                        aria-label="Editar datos del perfil" class="p-2 rounded-full text-azul-caribe hover:bg-aqua-tint cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-[22px]">settings</span>
                </button>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-3 border-t border-light-outline-variant">
                <div class="p-3 rounded-xl bg-aqua-tint border border-aqua-splash">
                    <p class="text-[11px] font-semibold text-light-on-surface-variant">Viajes realizados</p>
                    <p class="font-title font-bold text-base text-azul-caribe tabular-nums">{{ $tripsCol->count() }} carreritas</p>
                </div>
                <div class="p-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant">
                    <p class="text-[11px] font-semibold text-light-on-surface-variant">Gasto del mes</p>
                    <p class="font-title font-bold text-base text-azul-caribe tabular-nums">${{ number_format($totalSpent, 2) }}</p>
                </div>
            </div>

            <!-- Formulario colapsable de edición real de perfil (CU-02) -->
            <form id="edit-profile-box" method="POST" action="{{ route('profile.update') }}" class="hidden flex-col gap-3 pt-3 border-t border-light-outline-variant">
                @csrf
                @method('PATCH')
                <h2 class="font-title font-bold text-sm text-azul-caribe">Editar mis datos (CU-02)</h2>
                <div>
                    <label class="block text-xs font-semibold text-azul-caribe mb-1">Nombre completo</label>
                    <input type="text" name="full_name" required value="{{ old('full_name', $user['full_name'] ?? '') }}"
                           class="w-full rounded-xl bg-light-surface-ivory border border-light-outline-variant px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-azul-caribe mb-1">Teléfono</label>
                    <input type="text" name="phone" value="{{ old('phone', $user['phone'] ?? '') }}"
                           class="w-full rounded-xl bg-light-surface-ivory border border-light-outline-variant px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-azul-caribe mb-1">Nueva clave (opcional)</label>
                    <input type="password" name="password" minlength="6" placeholder="Dejar vacío para mantener"
                           class="w-full rounded-xl bg-light-surface-ivory border border-light-outline-variant px-3.5 py-2 text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-full bg-azul-caribe hover:bg-aqua-deep text-blanco font-semibold text-sm cursor-pointer">
                    Guardar cambios
                </button>
            </form>
        </section>

        <!-- Métodos de pago -->
        <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <h2 class="font-title font-bold text-base text-azul-caribe">¿Cómo pagas?</h2>
                <span class="text-xs font-semibold text-azul-caribe">Pago rápido</span>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="p-3.5 rounded-xl bg-aqua-tint border-2 border-aqua-splash flex flex-col gap-1">
                    <span class="material-symbols-outlined text-azul-caribe text-[22px]">smartphone</span>
                    <p class="text-[13px] font-semibold text-azul-caribe">Pago Móvil</p>
                    <p class="text-[11px] font-semibold text-aqua-deep">La fija</p>
                </div>
                <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-1">
                    <span class="material-symbols-outlined text-azul-caribe text-[22px]">payments</span>
                    <p class="text-[13px] font-semibold text-azul-caribe">Efectivo USD</p>
                    <p class="text-[11px] text-light-on-surface-variant">Verdes en mano</p>
                </div>
            </div>
        </section>

        <!-- NUEVO FIGMA: Últimos 3 conductores y Panitas de confianza -->
        <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-title font-bold text-base text-azul-caribe">Últimos 3 conductores</h2>
                <span id="panitas-count" class="px-2.5 py-0.5 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold tabular-nums">1 en confianza</span>
            </div>

            <div class="flex flex-col gap-2.5" id="drivers-list">
                @foreach ($recentDrivers as $idx => $drv)
                    @php
                        $drvIni = collect(explode(' ', trim($drv['name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                        $isFirst = $idx === 0;
                    @endphp
                    <div class="p-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex items-center justify-between gap-2.5" data-driver="{{ $drv['name'] }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full bg-aqua-tint border border-aqua-splash flex items-center justify-center text-xs font-bold text-azul-caribe shrink-0">
                                {{ $drvIni }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-[13px] font-semibold text-azul-caribe truncate">{{ $drv['name'] }}</p>
                                <p class="text-[11px] text-light-on-surface-variant truncate">{{ $drv['vehicle'] ?: 'Flota TripeaGo' }}</p>
                            </div>
                        </div>
                        <button type="button" aria-pressed="{{ $isFirst ? 'true' : 'false' }}"
                                aria-label="Guardar {{ $drv['name'] }} en panitas de confianza"
                                class="driver-star-btn w-10 h-10 rounded-full bg-light-surface border {{ $isFirst ? 'border-aqua-splash' : 'border-light-outline-variant' }} flex items-center justify-center shrink-0 transition cursor-pointer">
                            <span class="material-symbols-outlined text-[22px] {{ $isFirst ? 'text-amarillo-sol' : 'text-light-on-surface-variant' }}"
                                  style="font-variation-settings: 'FILL' {{ $isFirst ? 1 : 0 }};">star</span>
                        </button>
                    </div>
                @endforeach
            </div>

            <div class="rounded-xl bg-aqua-tint border border-aqua-splash p-3.5 flex flex-col gap-2">
                <span class="text-[11px] font-bold text-aqua-deep uppercase">Panitas de confianza</span>
                <div id="panitas-chips" class="flex flex-wrap gap-1.5"></div>
            </div>
        </section>

        <!-- Ayuda, soporte y legal (Figma 8) -->
        <section class="bg-light-surface border border-light-outline-variant rounded-2xl shadow-xs overflow-hidden divide-y divide-light-outline-variant">
            <a href="{{ route('passenger.dashboard') }}" class="px-5 py-3.5 flex items-center justify-between text-azul-caribe hover:bg-aqua-tint transition">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[22px]">help</span>
                    <span class="text-[13px] font-semibold">¿Necesitas ayuda? Soporte 24/7</span>
                </div>
                <span class="material-symbols-outlined text-[20px]">chevron_right</span>
            </a>
            <a href="{{ route('legal.terminos') }}" class="px-5 py-3 flex items-center justify-between text-azul-caribe hover:bg-aqua-tint transition">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[20px]">gavel</span>
                    <span class="text-[13px] font-semibold">Términos y Condiciones</span>
                </div>
                <span class="material-symbols-outlined text-[20px]">chevron_right</span>
            </a>
            <a href="{{ route('legal.privacidad') }}" class="px-5 py-3 flex items-center justify-between text-azul-caribe hover:bg-aqua-tint transition">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[20px]">shield_lock</span>
                    <span class="text-[13px] font-semibold">Política de Privacidad</span>
                </div>
                <span class="material-symbols-outlined text-[20px]">chevron_right</span>
            </a>
            <a href="{{ route('legal.aviso') }}" class="px-5 py-3 flex items-center justify-between text-azul-caribe hover:bg-aqua-tint transition">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[20px]">balance</span>
                    <span class="text-[13px] font-semibold">Aviso Legal</span>
                </div>
                <span class="material-symbols-outlined text-[20px]">chevron_right</span>
            </a>
        </section>
    </div>

    <!-- ====================================================================== -->
    <!-- COLUMNA DERECHA: Tus últimas carreritas + Últimas 3 direcciones        -->
    <!-- ====================================================================== -->
    <div class="lg:col-span-7 flex flex-col gap-5">
        <!-- Historial de viajes (CU-08) -->
        <section id="viajes" aria-label="Historial de viajes" class="scroll-mt-24 bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-title font-bold text-lg text-azul-caribe">Tus últimas carreritas</h2>
                <div class="flex items-center gap-1.5" id="trip-filters">
                    <button type="button" data-filter="all" class="trip-filter-btn px-3 py-1 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold cursor-pointer">Todos</button>
                    <button type="button" data-filter="completed" class="trip-filter-btn px-3 py-1 rounded-full bg-light-surface-ivory border border-light-outline-variant text-light-on-surface-variant text-xs font-semibold hover:bg-aqua-tint cursor-pointer">Completados</button>
                    <button type="button" data-filter="cancelled" class="trip-filter-btn px-3 py-1 rounded-full bg-light-surface-ivory border border-light-outline-variant text-light-on-surface-variant text-xs font-semibold hover:bg-aqua-tint cursor-pointer">Cancelados</button>
                </div>
            </div>

            @if ($tripsCol->isEmpty())
                <div class="py-10 text-center space-y-3">
                    <p class="text-sm text-light-on-surface-variant">Todavía no has rodado con nosotros.</p>
                    <a href="{{ route('passenger.dashboard') }}" class="inline-flex px-5 py-2.5 rounded-full bg-rojo-cta text-blanco text-sm font-semibold">Pedir primera carrerita</a>
                </div>
            @else
                <div class="flex flex-col gap-2.5" id="trips-history-list">
                    @foreach ($tripsCol as $t)
                        <a href="{{ route('passenger.trips.show', ['id' => $t['id']]) }}"
                           data-trip-status="{{ $t['status'] }}"
                           class="trip-history-card bg-light-surface-ivory border border-light-outline-variant hover:border-aqua-splash rounded-xl p-4 flex items-center justify-between gap-3 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl {{ $t['status'] === 'completed' ? 'bg-amarillo-soft text-on-warning' : 'bg-light-surface-container text-azul-caribe' }} flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[22px]">local_taxi</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="font-title font-bold text-sm text-azul-caribe truncate">{{ $t['destination_address'] }}</p>
                                    <p class="text-xs text-light-on-surface-variant truncate">
                                        {{ \Carbon\Carbon::parse($t['created_at'])->format('d/m H:i') }} • {{ strtoupper($t['status']) }}
                                        @if (!empty($t['driver_name'])) • {{ $t['driver_name'] }} @endif
                                        @if (!empty($t['rating_score'])) • {{ $t['rating_score'] }} ★ @endif
                                    </p>
                                </div>
                            </div>
                            <div class="text-right shrink-0 tabular-nums">
                                <span class="block font-headline font-bold text-base text-azul-caribe">
                                    ${{ number_format((float) ($t['final_fare_usd'] ?? $t['estimated_fare_usd']), 2) }}
                                </span>
                                <span class="block text-[11px] font-semibold text-aqua-deep">
                                    Bs. {{ number_format((float) ($t['final_fare_ves'] ?? $t['estimated_fare_ves']), 2) }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- NUEVO FIGMA: Últimas 3 direcciones con selector de ícono -->
        <section aria-label="Últimas 3 direcciones" class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-title font-bold text-lg text-azul-caribe">Últimas 3 direcciones</h2>
                <span class="text-xs font-semibold text-light-on-surface-variant">Asigna un ícono</span>
            </div>

            <div class="flex flex-col gap-2.5" id="addresses-list">
                @foreach ($recentAddresses as $i => $addr)
                    @php $defTag = $defaultTags[$i % 3]; @endphp
                    <div class="addr-row p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-wrap items-center justify-between gap-3" data-addr="{{ $addr }}">
                        <div class="min-w-0 flex-1">
                            <p class="text-[13px] font-semibold text-azul-caribe">{{ $addr }}</p>
                            <p class="addr-tag text-[11px] font-semibold text-aqua-deep">Etiqueta: {{ $defTag }}</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0" role="group" aria-label="Tipo de dirección">
                            @foreach (['Casa' => 'home', 'Trabajo' => 'work', 'Favorito' => 'favorite'] as $kind => $icon)
                                @php $active = $kind === $defTag; @endphp
                                <button type="button" data-kind="{{ $kind }}" aria-pressed="{{ $active ? 'true' : 'false' }}"
                                        class="addr-icon-btn inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full text-[11px] font-semibold cursor-pointer transition {{ $active ? 'bg-aqua-soft border border-aqua-splash text-aqua-deep' : 'bg-light-surface border border-light-outline-variant text-light-on-surface-variant hover:bg-aqua-tint' }}">
                                    <span class="material-symbols-outlined text-[15px]">{{ $icon }}</span>
                                    <span>{{ $kind }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const PANITAS_KEY = 'tripeago_panitas_confianza';
    const ADDR_TAGS_KEY = 'tripeago_addr_tags';

    const driversList = document.getElementById('drivers-list');
    const panitasChips = document.getElementById('panitas-chips');
    const panitasCount = document.getElementById('panitas-count');

    function setStarStyle(btn, active) {
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        const icon = btn.querySelector('.material-symbols-outlined');
        btn.className = active
            ? 'driver-star-btn w-10 h-10 rounded-full bg-light-surface border border-aqua-splash flex items-center justify-center shrink-0 transition cursor-pointer'
            : 'driver-star-btn w-10 h-10 rounded-full bg-light-surface border border-light-outline-variant flex items-center justify-center shrink-0 transition cursor-pointer';
        icon.className = active
            ? 'material-symbols-outlined text-[22px] text-amarillo-sol'
            : 'material-symbols-outlined text-[22px] text-light-on-surface-variant';
        icon.style.fontVariationSettings = active ? "'FILL' 1" : "'FILL' 0";
    }

    function refreshPanitas(persist = true) {
        if (!driversList || !panitasChips || !panitasCount) return;
        const saved = [];
        driversList.querySelectorAll('[data-driver]').forEach(row => {
            const btn = row.querySelector('.driver-star-btn');
            if (btn && btn.getAttribute('aria-pressed') === 'true') {
                saved.push(row.getAttribute('data-driver'));
            }
        });
        if (persist) {
            try { localStorage.setItem(PANITAS_KEY, JSON.stringify(saved)); } catch {}
        }
        panitasCount.textContent = `${saved.length} en confianza`;
        panitasChips.innerHTML = saved.length
            ? saved.map(name => `
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-light-surface border border-aqua-splash text-xs font-semibold text-azul-caribe">
                    <span class="material-symbols-outlined text-[14px] text-amarillo-sol" style="font-variation-settings: 'FILL' 1;">star</span>
                    ${name}
                </span>`).join('')
            : '<span class="text-xs text-light-on-surface-variant">Activa una estrellita para guardar panitas</span>';
    }

    // Restaurar panitas guardados en localStorage
    try {
        const stored = JSON.parse(localStorage.getItem(PANITAS_KEY) || 'null');
        if (Array.isArray(stored) && driversList) {
            driversList.querySelectorAll('[data-driver]').forEach(row => {
                const btn = row.querySelector('.driver-star-btn');
                if (btn) setStarStyle(btn, stored.includes(row.getAttribute('data-driver')));
            });
        }
    } catch {}
    refreshPanitas(false);

    if (driversList) {
        driversList.addEventListener('click', (e) => {
            const btn = e.target.closest('.driver-star-btn');
            if (!btn) return;
            const active = btn.getAttribute('aria-pressed') !== 'true';
            setStarStyle(btn, active);
            refreshPanitas(true);
        });
    }

    // Selector de ícono en Últimas 3 direcciones
    const addressesList = document.getElementById('addresses-list');
    function applyAddrTag(row, kind) {
        row.querySelectorAll('.addr-icon-btn').forEach(b => {
            const active = b.getAttribute('data-kind') === kind;
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
            b.className = active
                ? 'addr-icon-btn inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full text-[11px] font-semibold cursor-pointer transition bg-aqua-soft border border-aqua-splash text-aqua-deep'
                : 'addr-icon-btn inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full text-[11px] font-semibold cursor-pointer transition bg-light-surface border border-light-outline-variant text-light-on-surface-variant hover:bg-aqua-tint';
        });
        const tag = row.querySelector('.addr-tag');
        if (tag) tag.textContent = 'Etiqueta: ' + kind;
    }

    let savedTags = {};
    try { savedTags = JSON.parse(localStorage.getItem(ADDR_TAGS_KEY) || '{}') || {}; } catch {}
    if (addressesList) {
        addressesList.querySelectorAll('.addr-row').forEach(row => {
            const addr = row.getAttribute('data-addr');
            if (savedTags[addr]) applyAddrTag(row, savedTags[addr]);
        });
        addressesList.addEventListener('click', (e) => {
            const btn = e.target.closest('.addr-icon-btn');
            if (!btn) return;
            const row = btn.closest('.addr-row');
            const kind = btn.getAttribute('data-kind');
            applyAddrTag(row, kind);
            savedTags[row.getAttribute('data-addr')] = kind;
            try { localStorage.setItem(ADDR_TAGS_KEY, JSON.stringify(savedTags)); } catch {}
        });
    }

    // Filtros de historial de viajes
    const filters = document.getElementById('trip-filters');
    if (filters) {
        filters.addEventListener('click', (e) => {
            const btn = e.target.closest('.trip-filter-btn');
            if (!btn) return;
            const filter = btn.getAttribute('data-filter');
            filters.querySelectorAll('.trip-filter-btn').forEach(b => {
                const active = b === btn;
                b.className = active
                    ? 'trip-filter-btn px-3 py-1 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold cursor-pointer'
                    : 'trip-filter-btn px-3 py-1 rounded-full bg-light-surface-ivory border border-light-outline-variant text-light-on-surface-variant text-xs font-semibold hover:bg-aqua-tint cursor-pointer';
            });
            document.querySelectorAll('.trip-history-card').forEach(card => {
                const st = card.getAttribute('data-trip-status');
                card.classList.toggle('hidden', filter !== 'all' && st !== filter);
            });
        });
    }
})();
</script>
@endpush
