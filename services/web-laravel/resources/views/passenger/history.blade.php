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

        <!-- Ayuda y soporte -->
        <section class="bg-light-surface border border-light-outline-variant rounded-2xl shadow-xs overflow-hidden">
            <a href="{{ route('passenger.dashboard') }}" class="px-5 py-3.5 flex items-center justify-between text-azul-caribe hover:bg-aqua-tint transition">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[22px]">help</span>
                    <span class="text-[13px] font-semibold">¿Necesitas ayuda? Soporte 24/7</span>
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

<!-- ====================================================================== -->
<!-- MODAL: Estudio de Foto de Perfil y Avatar según Características Físicas -->
<!-- ====================================================================== -->
<div id="avatar-studio-modal" class="hidden fixed inset-0 z-50 bg-azul-caribe/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="avatar-modal-title">
    <div class="bg-light-surface border border-light-outline-variant rounded-3xl shadow-2xl w-full max-w-2xl max-h-[92vh] overflow-y-auto">
        <!-- Encabezado del modal -->
        <div class="sticky top-0 z-10 bg-light-surface/95 backdrop-blur-xs px-5 py-4 border-b border-light-outline-variant flex items-center justify-between gap-3">
            <div>
                <h2 id="avatar-modal-title" class="font-headline text-lg font-extrabold text-azul-caribe">Tu foto de perfil en TripeaGo</h2>
                <p class="text-xs text-light-on-surface-variant">Sube una imagen desde tu dispositivo o arma tu avatar según tus características físicas</p>
            </div>
            <button type="button" id="close-avatar-studio-btn" aria-label="Cerrar"
                    class="w-9 h-9 rounded-full bg-light-surface-ivory hover:bg-aqua-tint text-azul-caribe flex items-center justify-center cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div class="p-5 space-y-5">
            <!-- Selector de modo (2 pestañas) -->
            <div class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-light-surface-ivory border border-light-outline-variant">
                <button type="button" data-avatar-tab="upload"
                        class="avatar-tab-btn py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 cursor-pointer transition bg-rojo-cta text-blanco shadow-xs">
                    <span class="material-symbols-outlined text-[18px]">upload_file</span>
                    <span>Subir de mi dispositivo</span>
                </button>
                <button type="button" data-avatar-tab="builder"
                        class="avatar-tab-btn py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 cursor-pointer transition text-azul-caribe hover:bg-aqua-tint">
                    <span class="material-symbols-outlined text-[18px]">face_retouching_natural</span>
                    <span>Avatar por rasgos físicos</span>
                </button>
            </div>

            <!-- Vista previa compartida -->
            <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-2xl bg-gradient-to-r from-aqua-tint via-light-surface-ivory to-amarillo-soft/50 border border-aqua-splash/60">
                <div class="w-24 h-24 rounded-full border-4 border-blanco shadow-md bg-aqua-soft overflow-hidden flex items-center justify-center shrink-0">
                    <img id="avatar-live-preview"
                         src="{{ !empty($user['avatar_url']) ? $user['avatar_url'] : '' }}"
                         alt="Vista previa de avatar"
                         class="w-full h-full object-cover {{ empty($user['avatar_url']) ? 'hidden' : '' }}">
                    <span id="avatar-live-initials" class="font-headline text-3xl font-extrabold text-azul-caribe {{ !empty($user['avatar_url']) ? 'hidden' : '' }}">{{ $userInitials }}</span>
                </div>
                <div class="text-center sm:text-left flex-1 min-w-0">
                    <p class="font-title font-bold text-sm text-azul-caribe">Vista previa en vivo</p>
                    <p id="avatar-preview-caption" class="text-xs text-light-on-surface-variant mt-0.5">
                        {{ !empty($user['avatar_url']) ? 'Imagen actual de tu perfil.' : 'Sube una foto o selecciona tus rasgos físicos abajo.' }}
                    </p>
                </div>
                <button type="button" id="avatar-randomize-btn"
                        class="hidden inline-flex items-center gap-1 px-3.5 py-2 rounded-full bg-light-surface border border-aqua-splash text-azul-caribe text-xs font-bold hover:bg-aqua-tint cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-[16px]">casino</span>
                    <span>Sorpréndeme</span>
                </button>
            </div>

            <!-- PANEL 1: Carga de imagen desde el dispositivo -->
            <div id="avatar-panel-upload" class="space-y-3">
                <label for="avatar-file-input" id="avatar-dropzone"
                       class="flex flex-col items-center justify-center gap-2 p-6 rounded-2xl border-2 border-dashed border-aqua-splash bg-aqua-tint/50 hover:bg-aqua-tint cursor-pointer transition text-center">
                    <span class="w-12 h-12 rounded-full bg-light-surface border border-aqua-splash flex items-center justify-center text-rojo-cta">
                        <span class="material-symbols-outlined text-[26px]">add_a_photo</span>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-azul-caribe">Toca aquí para elegir una foto o tómala con tu cámara</p>
                        <p class="text-xs text-light-on-surface-variant mt-0.5">JPG, PNG o WebP • Recorte cuadrado y compresión rápida automática (256×256)</p>
                    </div>
                    <input type="file" id="avatar-file-input" accept="image/png,image/jpeg,image/webp" class="sr-only">
                </label>
                <p id="avatar-upload-error" class="hidden text-xs font-semibold text-error text-center"></p>
            </div>

            <!-- PANEL 2: Selector de avatar del sistema según características físicas -->
            <div id="avatar-panel-builder" class="hidden space-y-4">
                <!-- Sugerencias rápidas del sistema -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold text-azul-caribe uppercase tracking-wide">Sugerencias rápidas del sistema</p>
                        <span class="text-[11px] text-light-on-surface-variant">Elige uno o personalízalo abajo</span>
                    </div>
                    <div id="avatar-presets-grid" class="grid grid-cols-3 sm:grid-cols-6 gap-2.5"></div>
                </div>

                <!-- Rasgos físicos personalizables -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-2 border-t border-light-outline-variant">
                    <!-- 1. Tono de piel -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Tono de piel</label>
                        <div class="flex flex-wrap gap-2" id="trait-skin"></div>
                    </div>

                    <!-- 2. Color de cabello -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Color de cabello</label>
                        <div class="flex flex-wrap gap-2" id="trait-hair-color"></div>
                    </div>

                    <!-- 3. Estilo de cabello -->
                    <div class="space-y-1.5 sm:col-span-2">
                        <label class="block text-xs font-bold text-azul-caribe">Estilo de cabello</label>
                        <div class="flex flex-wrap gap-1.5" id="trait-hair-style"></div>
                    </div>

                    <!-- 4. Expresión / Rasgos faciales -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Expresión facial</label>
                        <div class="flex flex-wrap gap-1.5" id="trait-expression"></div>
                    </div>

                    <!-- 5. Vello facial -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Barba / Bigote</label>
                        <div class="flex flex-wrap gap-1.5" id="trait-facial-hair"></div>
                    </div>

                    <!-- 6. Accesorios -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Accesorios</label>
                        <div class="flex flex-wrap gap-1.5" id="trait-accessory"></div>
                    </div>

                    <!-- 7. Color de fondo / Franela -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Estilo y fondo TripeaGo</label>
                        <div class="flex flex-wrap gap-2" id="trait-bg"></div>
                    </div>
                </div>
            </div>

            <!-- Formulario real hacia PATCH /profile -->
            <form id="avatar-save-form" method="POST" action="{{ route('profile.update') }}" class="pt-3 border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-2.5">
                @csrf
                @method('PATCH')
                <input type="hidden" name="avatar_url" id="avatar-url-input" value="{{ $user['avatar_url'] ?? '' }}">

                <button type="button" id="avatar-reset-btn"
                        class="px-4 py-2.5 rounded-full bg-light-surface-ivory border border-light-outline-variant text-light-on-surface-variant hover:text-error hover:border-rojo-gotrip text-xs font-semibold cursor-pointer">
                    Usar solo iniciales
                </button>

                <div class="flex items-center gap-2">
                    <button type="button" id="cancel-avatar-studio-btn"
                            class="px-4 py-2.5 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-xs font-semibold hover:bg-aqua-tint cursor-pointer">
                        Cancelar
                    </button>
                    <button type="submit" id="avatar-submit-btn"
                            class="px-6 py-2.5 rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco text-sm font-bold shadow-xs cursor-pointer inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        <span>Guardar foto de perfil</span>
                    </button>
                </div>
            </form>
        </div>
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

    // =========================================================================
    // ESTUDIO DE FOTO DE PERFIL & AVATAR POR CARACTERÍSTICAS FÍSICAS
    // =========================================================================
    const modal = document.getElementById('avatar-studio-modal');
    const openBtn = document.getElementById('open-avatar-studio-btn');
    const closeBtn = document.getElementById('close-avatar-studio-btn');
    const cancelBtn = document.getElementById('cancel-avatar-studio-btn');
    const panelUpload = document.getElementById('avatar-panel-upload');
    const panelBuilder = document.getElementById('avatar-panel-builder');
    const randomizeBtn = document.getElementById('avatar-randomize-btn');
    const previewImg = document.getElementById('avatar-live-preview');
    const previewInitials = document.getElementById('avatar-live-initials');
    const previewCaption = document.getElementById('avatar-preview-caption');
    const avatarUrlInput = document.getElementById('avatar-url-input');
    const fileInput = document.getElementById('avatar-file-input');
    const dropzone = document.getElementById('avatar-dropzone');
    const uploadErr = document.getElementById('avatar-upload-error');
    const resetBtn = document.getElementById('avatar-reset-btn');
    const saveForm = document.getElementById('avatar-save-form');

    const SKIN_TONES = [
        { id: 'light', label: 'Claro', hex: '#FCD7BD', shade: '#E8B898' },
        { id: 'warm', label: 'Trigueño claro', hex: '#E8B48A', shade: '#CE956A' },
        { id: 'tan', label: 'Trigueño', hex: '#C68642', shade: '#A96D2E' },
        { id: 'deep', label: 'Moreno', hex: '#8D5524', shade: '#714017' },
        { id: 'ebony', label: 'Ébano', hex: '#5A3218', shade: '#42220E' },
    ];

    const HAIR_COLORS = [
        { id: 'black', label: 'Negro', hex: '#1B1D24' },
        { id: 'darkbrown', label: 'Castaño oscuro', hex: '#4A2C1D' },
        { id: 'brown', label: 'Castaño claro', hex: '#8B5A2B' },
        { id: 'blonde', label: 'Rubio', hex: '#D9A441' },
        { id: 'auburn', label: 'Cobrizo', hex: '#B34728' },
        { id: 'gray', label: 'Canoso', hex: '#9AA3AB' },
    ];

    const HAIR_STYLES = [
        { id: 'short', label: 'Corto' },
        { id: 'long', label: 'Largo liso' },
        { id: 'wavy', label: 'Ondulado' },
        { id: 'afro', label: 'Rizado / Afro' },
        { id: 'bun', label: 'Moño alto' },
        { id: 'bald', label: 'Rapado' },
    ];

    const EXPRESSIONS = [
        { id: 'smile', label: 'Sonrisa pana' },
        { id: 'happy', label: 'Alegre' },
        { id: 'cool', label: 'Relajado' },
    ];

    const FACIAL_HAIRS = [
        { id: 'none', label: 'Sin barba' },
        { id: 'stubble', label: 'Barba corta' },
        { id: 'beard', label: 'Barba llena' },
        { id: 'mustache', label: 'Bigote' },
    ];

    const ACCESSORIES = [
        { id: 'none', label: 'Ninguno' },
        { id: 'glasses', label: 'Lentes' },
        { id: 'sunglasses', label: 'Lentes de sol' },
        { id: 'earrings', label: 'Zarcillos' },
        { id: 'both', label: 'Lentes + Zarcillos' },
    ];

    const BG_PALETTES = [
        { id: 'aqua', label: 'Aqua Caribe', bg: '#CBF3F0', shirt: '#005F73' },
        { id: 'red', label: 'Rojo TripeaGo', bg: '#FFE3DC', shirt: '#E63946' },
        { id: 'sun', label: 'Amarillo Sol', bg: '#FFF1BF', shirt: '#0A9396' },
        { id: 'blue', label: 'Azul Guayana', bg: '#D7EEF7', shirt: '#1D3557' },
        { id: 'coral', label: 'Atardecer', bg: '#FDE2D2', shirt: '#D95D39' },
        { id: 'mint', label: 'Verde Orinoco', bg: '#D8F3DC', shirt: '#2D6A4F' },
    ];

    const SYSTEM_PRESETS = [
        { name: 'Chama PZO', skin: 'warm', hairColor: 'darkbrown', hairStyle: 'long', expression: 'happy', facialHair: 'none', accessory: 'earrings', bg: 'red' },
        { name: 'Pana Clásico', skin: 'tan', hairColor: 'black', hairStyle: 'short', expression: 'smile', facialHair: 'stubble', accessory: 'none', bg: 'aqua' },
        { name: 'Rizos Caribe', skin: 'deep', hairColor: 'black', hairStyle: 'afro', expression: 'happy', facialHair: 'none', accessory: 'earrings', bg: 'sun' },
        { name: 'Full Cool', skin: 'light', hairColor: 'brown', hairStyle: 'wavy', expression: 'cool', facialHair: 'beard', accessory: 'sunglasses', bg: 'blue' },
        { name: 'Ejecutiva', skin: 'warm', hairColor: 'black', hairStyle: 'bun', expression: 'smile', facialHair: 'none', accessory: 'both', bg: 'mint' },
        { name: 'Veterano', skin: 'ebony', hairColor: 'gray', hairStyle: 'bald', expression: 'smile', facialHair: 'mustache', accessory: 'glasses', bg: 'coral' },
    ];

    let state = { ...SYSTEM_PRESETS[0] };

    function renderAvatarSvg(cfg) {
        const skin = SKIN_TONES.find(s => s.id === cfg.skin) || SKIN_TONES[1];
        const hair = HAIR_COLORS.find(h => h.id === cfg.hairColor) || HAIR_COLORS[0];
        const pal = BG_PALETTES.find(b => b.id === cfg.bg) || BG_PALETTES[0];

        let hairBack = '';
        if (cfg.hairStyle === 'long') {
            hairBack = `<path d="M44 96 C40 132 42 174 54 192 L146 192 C158 174 160 132 156 96 C152 52 132 34 100 34 C68 34 48 52 44 96 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'wavy') {
            hairBack = `<path d="M42 98 C35 126 46 154 44 178 C54 186 68 184 74 176 L126 176 C132 184 146 186 156 178 C154 154 165 126 158 98 C153 50 132 34 100 34 C68 34 47 50 42 98 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'afro') {
            hairBack = `<circle cx="100" cy="84" r="56" fill="${hair.hex}"/><circle cx="56" cy="76" r="24" fill="${hair.hex}"/><circle cx="144" cy="76" r="24" fill="${hair.hex}"/><circle cx="72" cy="46" r="22" fill="${hair.hex}"/><circle cx="128" cy="46" r="22" fill="${hair.hex}"/><circle cx="100" cy="38" r="24" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'bun') {
            hairBack = `<circle cx="100" cy="30" r="20" fill="${hair.hex}"/><ellipse cx="100" cy="72" rx="46" ry="38" fill="${hair.hex}"/>`;
        }

        let hairFront = '';
        if (cfg.hairStyle === 'short') {
            hairFront = `<path d="M56 88 C56 54 74 40 100 40 C126 40 144 54 144 88 C138 68 124 62 100 62 C76 62 62 68 56 88 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'long' || cfg.hairStyle === 'wavy') {
            hairFront = `<path d="M54 92 C54 52 74 38 100 38 C126 38 146 52 146 92 C136 66 118 58 98 62 C78 66 64 74 54 92 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'bun') {
            hairFront = `<path d="M56 88 C58 54 76 42 100 42 C124 42 142 54 144 88 C134 66 120 60 100 60 C80 60 66 66 56 88 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'afro') {
            hairFront = `<path d="M58 84 C64 60 80 54 100 54 C120 54 136 60 142 84 C132 68 118 64 100 64 C82 64 68 68 58 84 Z" fill="${hair.hex}"/>`;
        }

        let facialHair = '';
        if (cfg.facialHair === 'stubble') {
            facialHair = `<path d="M62 114 C64 144 80 156 100 156 C120 156 136 144 138 114 C132 132 120 142 100 142 C80 142 68 132 62 114 Z" fill="${hair.hex}" opacity="0.32"/>`;
        } else if (cfg.facialHair === 'beard') {
            facialHair = `<path d="M60 110 C60 148 78 162 100 162 C122 162 140 148 140 110 C132 126 120 132 100 132 C80 132 68 126 60 110 Z" fill="${hair.hex}"/><path d="M84 126 Q100 120 116 126 Q100 133 84 126 Z" fill="${hair.hex}"/>`;
        } else if (cfg.facialHair === 'mustache') {
            facialHair = `<path d="M80 126 Q90 118 100 123 Q110 118 120 126 Q110 130 100 127 Q90 130 80 126 Z" fill="${hair.hex}"/>`;
        }

        let mouth = `<path d="M86 132 Q100 143 114 132" stroke="#6E2C2C" stroke-width="3.5" stroke-linecap="round" fill="none"/>`;
        if (cfg.expression === 'happy') {
            mouth = `<path d="M84 130 Q100 147 116 130 Z" fill="#FFFFFF" stroke="#6E2C2C" stroke-width="2.5" stroke-linejoin="round"/>`;
        } else if (cfg.expression === 'cool') {
            mouth = `<path d="M89 133 Q102 137 113 130" stroke="#6E2C2C" stroke-width="3.2" stroke-linecap="round" fill="none"/>`;
        }

        let accessories = '';
        if (cfg.accessory === 'glasses' || cfg.accessory === 'both') {
            accessories += `<g stroke="#1D3557" stroke-width="3" fill="rgba(255,255,255,0.28)"><rect x="67" y="95" width="26" height="17" rx="6"/><rect x="107" y="95" width="26" height="17" rx="6"/><line x1="93" y1="103" x2="107" y2="103"/></g>`;
        } else if (cfg.accessory === 'sunglasses') {
            accessories += `<g stroke="#111827" stroke-width="3" fill="#1F2937"><rect x="66" y="94" width="28" height="18" rx="6"/><rect x="106" y="94" width="28" height="18" rx="6"/><line x1="94" y1="102" x2="106" y2="102"/><line x1="71" y1="99" x2="80" y2="99" stroke="rgba(255,255,255,0.35)" stroke-width="2"/><line x1="111" y1="99" x2="120" y2="99" stroke="rgba(255,255,255,0.35)" stroke-width="2"/></g>`;
        }
        if (cfg.accessory === 'earrings' || cfg.accessory === 'both') {
            accessories += `<circle cx="53" cy="122" r="4.2" fill="#F4C430" stroke="#B8860B" stroke-width="1.2"/><circle cx="147" cy="122" r="4.2" fill="#F4C430" stroke="#B8860B" stroke-width="1.2"/>`;
        }

        return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="256" height="256">
            <rect width="200" height="200" rx="100" fill="${pal.bg}"/>
            <circle cx="162" cy="44" r="24" fill="#FFFFFF" opacity="0.35"/>
            <circle cx="36" cy="158" r="18" fill="#FFFFFF" opacity="0.25"/>
            ${hairBack}
            <path d="M36 202 C40 166 64 154 100 154 C136 154 160 166 164 202 Z" fill="${pal.shirt}"/>
            <path d="M84 155 Q100 172 116 155" fill="${skin.shade}"/>
            <rect x="86" y="138" width="28" height="24" rx="10" fill="${skin.shade}"/>
            <circle cx="55" cy="108" r="9" fill="${skin.shade}"/>
            <circle cx="145" cy="108" r="9" fill="${skin.shade}"/>
            <rect x="58" y="54" width="84" height="98" rx="42" fill="${skin.hex}"/>
            <ellipse cx="75" cy="117" rx="7" ry="4" fill="#E63946" opacity="0.16"/>
            <ellipse cx="125" cy="117" rx="7" ry="4" fill="#E63946" opacity="0.16"/>
            <path d="M72 93 Q80 88 88 92" stroke="${hair.hex}" stroke-width="3.2" stroke-linecap="round" fill="none"/>
            <path d="M112 92 Q120 88 128 93" stroke="${hair.hex}" stroke-width="3.2" stroke-linecap="round" fill="none"/>
            <circle cx="80" cy="103" r="4.5" fill="#1F2937"/>
            <circle cx="120" cy="103" r="4.5" fill="#1F2937"/>
            <circle cx="81.6" cy="101.5" r="1.5" fill="#FFFFFF"/>
            <circle cx="121.6" cy="101.5" r="1.5" fill="#FFFFFF"/>
            <path d="M100 103 L97 116 Q100 119 104 116" stroke="${skin.shade}" stroke-width="2.6" stroke-linecap="round" fill="none"/>
            ${facialHair}
            ${mouth}
            ${hairFront}
            ${accessories}
        </svg>`;
    }

    function svgToDataUri(svgStr) {
        return 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgStr)));
    }

    function setPreview(dataUri, caption) {
        avatarUrlInput.value = dataUri || '';
        if (dataUri) {
            previewImg.src = dataUri;
            previewImg.classList.remove('hidden');
            previewInitials.classList.add('hidden');
        } else {
            previewImg.src = '';
            previewImg.classList.add('hidden');
            previewInitials.classList.remove('hidden');
        }
        if (caption) previewCaption.textContent = caption;
    }

    function updateBuilderPreview() {
        const uri = svgToDataUri(renderAvatarSvg(state));
        setPreview(uri, 'Avatar generado según tus características físicas • Listo para guardar');
    }

    function renderSwatches(containerId, items, stateKey, colorKey) {
        const el = document.getElementById(containerId);
        if (!el) return;
        el.innerHTML = items.map(item => {
            const active = state[stateKey] === item.id;
            return `<button type="button" data-val="${item.id}" title="${item.label}"
                class="w-8 h-8 rounded-full border-2 cursor-pointer transition ${active ? 'border-rojo-cta ring-2 ring-rojo-cta/30 scale-110' : 'border-light-outline-variant hover:scale-105'}"
                style="background-color: ${item[colorKey]};"></button>`;
        }).join('');
        el.onclick = (e) => {
            const btn = e.target.closest('button[data-val]');
            if (!btn) return;
            state[stateKey] = btn.getAttribute('data-val');
            renderAllTraitControls();
            updateBuilderPreview();
        };
    }

    function renderPills(containerId, items, stateKey) {
        const el = document.getElementById(containerId);
        if (!el) return;
        el.innerHTML = items.map(item => {
            const active = state[stateKey] === item.id;
            return `<button type="button" data-val="${item.id}"
                class="px-2.5 py-1.5 rounded-full text-[11px] font-bold cursor-pointer transition ${active ? 'bg-azul-caribe text-blanco shadow-xs' : 'bg-light-surface-ivory border border-light-outline-variant text-azul-caribe hover:bg-aqua-tint'}">
                ${item.label}
            </button>`;
        }).join('');
        el.onclick = (e) => {
            const btn = e.target.closest('button[data-val]');
            if (!btn) return;
            state[stateKey] = btn.getAttribute('data-val');
            renderAllTraitControls();
            updateBuilderPreview();
        };
    }

    function renderPresets() {
        const grid = document.getElementById('avatar-presets-grid');
        if (!grid) return;
        grid.innerHTML = SYSTEM_PRESETS.map((preset, idx) => {
            const uri = svgToDataUri(renderAvatarSvg(preset));
            return `<button type="button" data-preset="${idx}"
                class="p-2 rounded-2xl bg-light-surface-ivory border border-light-outline-variant hover:border-aqua-splash hover:bg-aqua-tint flex flex-col items-center gap-1 cursor-pointer transition">
                <img src="${uri}" alt="${preset.name}" class="w-12 h-12 rounded-full border border-blanco shadow-xs">
                <span class="text-[10px] font-bold text-azul-caribe truncate max-w-full">${preset.name}</span>
            </button>`;
        }).join('');
        grid.onclick = (e) => {
            const btn = e.target.closest('button[data-preset]');
            if (!btn) return;
            const p = SYSTEM_PRESETS[Number(btn.getAttribute('data-preset'))];
            if (!p) return;
            state = { ...p };
            renderAllTraitControls();
            updateBuilderPreview();
        };
    }

    function renderAllTraitControls() {
        renderSwatches('trait-skin', SKIN_TONES, 'skin', 'hex');
        renderSwatches('trait-hair-color', HAIR_COLORS, 'hairColor', 'hex');
        renderPills('trait-hair-style', HAIR_STYLES, 'hairStyle');
        renderPills('trait-expression', EXPRESSIONS, 'expression');
        renderPills('trait-facial-hair', FACIAL_HAIRS, 'facialHair');
        renderPills('trait-accessory', ACCESSORIES, 'accessory');
        renderSwatches('trait-bg', BG_PALETTES, 'bg', 'bg');
    }

    function switchTab(tab) {
        const isBuilder = tab === 'builder';
        panelUpload.classList.toggle('hidden', isBuilder);
        panelBuilder.classList.toggle('hidden', !isBuilder);
        randomizeBtn.classList.toggle('hidden', !isBuilder);
        document.querySelectorAll('.avatar-tab-btn').forEach(btn => {
            const active = btn.getAttribute('data-avatar-tab') === tab;
            btn.className = active
                ? 'avatar-tab-btn py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 cursor-pointer transition bg-rojo-cta text-blanco shadow-xs'
                : 'avatar-tab-btn py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 cursor-pointer transition text-azul-caribe hover:bg-aqua-tint';
        });
        if (isBuilder) {
            renderPresets();
            renderAllTraitControls();
            updateBuilderPreview();
        }
    }

    function processImageFile(file) {
        uploadErr.classList.add('hidden');
        if (!file || !file.type.startsWith('image/')) {
            uploadErr.textContent = 'Selecciona un archivo de imagen válido (JPG, PNG o WebP).';
            uploadErr.classList.remove('hidden');
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            const img = new Image();
            img.onload = () => {
                const size = 256;
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                // Recorte cuadrado centrado
                const minSide = Math.min(img.width, img.height);
                const sx = (img.width - minSide) / 2;
                const sy = (img.height - minSide) / 2;
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, size, size);
                ctx.drawImage(img, sx, sy, minSide, minSide, 0, 0, size, size);

                let quality = 0.84;
                let dataUri = canvas.toDataURL('image/jpeg', quality);
                while (dataUri.length > 180000 && quality > 0.45) {
                    quality -= 0.1;
                    dataUri = canvas.toDataURL('image/jpeg', quality);
                }
                const kb = Math.round((dataUri.length * 0.75) / 1024);
                setPreview(dataUri, `Foto recortada a 256×256 (${kb} KB) • Lista para guardar`);
            };
            img.onerror = () => {
                uploadErr.textContent = 'No se pudo leer la imagen seleccionada.';
                uploadErr.classList.remove('hidden');
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    }

    if (openBtn && modal) {
        const closeModal = () => modal.classList.add('hidden');
        openBtn.addEventListener('click', () => {
            modal.classList.remove('hidden');
            switchTab('upload');
        });
        closeBtn?.addEventListener('click', closeModal);
        cancelBtn?.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        document.querySelectorAll('.avatar-tab-btn').forEach(btn => {
            btn.addEventListener('click', () => switchTab(btn.getAttribute('data-avatar-tab')));
        });
        fileInput?.addEventListener('change', () => {
            if (fileInput.files && fileInput.files[0]) processImageFile(fileInput.files[0]);
        });
        dropzone?.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('bg-aqua-soft');
        });
        dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('bg-aqua-soft'));
        dropzone?.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('bg-aqua-soft');
            if (e.dataTransfer?.files?.[0]) processImageFile(e.dataTransfer.files[0]);
        });
        randomizeBtn?.addEventListener('click', () => {
            const pick = (arr) => arr[Math.floor(Math.random() * arr.length)].id;
            state = {
                skin: pick(SKIN_TONES),
                hairColor: pick(HAIR_COLORS),
                hairStyle: pick(HAIR_STYLES),
                expression: pick(EXPRESSIONS),
                facialHair: pick(FACIAL_HAIRS),
                accessory: pick(ACCESSORIES),
                bg: pick(BG_PALETTES),
            };
            renderAllTraitControls();
            updateBuilderPreview();
        });
        resetBtn?.addEventListener('click', () => {
            setPreview('', 'Se mostrarán tus iniciales al guardar.');
            saveForm?.submit();
        });
    }
})();
</script>
@endpush
