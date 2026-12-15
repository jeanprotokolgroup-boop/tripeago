@extends('layouts.app')
@section('title', 'TripeaGo Admin — Gestión de Conductores')

@php
    $allDrivers = collect($drivers);
    $pendingDrivers = $allDrivers->where('approval_status', 'pending')->values();
    $approvedDrivers = $allDrivers->where('approval_status', 'approved')->values();
    $rejectedDrivers = $allDrivers->where('approval_status', 'rejected')->values();
@endphp

@section('header-extra')
    <span class="hidden sm:inline-block px-3 py-1.5 rounded-full bg-light-surface text-rojo-cta text-[11px] font-bold tabular-nums whitespace-nowrap">
        BCV: Bs. {{ number_format((float) $bcvRate, 2) }} / USD
    </span>
@endsection

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-3 sm:px-4 lg:px-6 py-4 sm:py-6 flex flex-col gap-4 sm:gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-azul-caribe leading-tight">Gestión de Conductores</h1>
            <p class="text-xs sm:text-sm text-light-on-surface-variant mt-0.5">Validación de documentos, registro de nuevos choferes y aprobación de flota (CU-15)</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
            <div class="relative flex items-center flex-1 sm:flex-initial">
                <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-[18px]">search</span>
                <input type="search" oninput="filterDrivers(this.value)" placeholder="Buscar chofer o placa..."
                       class="w-full sm:w-56 pl-9 pr-4 py-2 rounded-full bg-light-surface border border-light-outline-variant text-sm focus:border-azul-caribe focus:outline-none">
            </div>
            <button type="button" onclick="toggleAddDriverBox()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco text-xs font-bold shadow-xs cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[18px]">person_add</span>
                <span>Agregar Conductor</span>
            </button>
        </div>
    </div>

    @if ($pendingDrivers->count() > 0)
        <div class="p-4 rounded-2xl bg-amarillo-soft border-2 border-amarillo-sol shadow-xs flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <span class="w-10 h-10 rounded-full bg-amarillo-sol text-on-warning flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">assignment_late</span>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-on-warning">Alerta de Solicitud Pendiente por Aprobar (Documentación / Vehículo)</p>
                    <p class="text-xs text-light-on-surface">
                        Hay <strong>{{ $pendingDrivers->count() }}</strong> conductor(es) con ruedo suspendido por registro nuevo o modificación en los datos de su vehículo, esperando revisión de documentos y aprobación.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- Formulario Registrar Nuevo Conductor (Admin) -->
    <section id="add-driver-panel" class="{{ old('role') === 'driver' ? '' : 'hidden' }} bg-light-surface border-2 border-aqua-splash rounded-2xl p-5 lg:p-6 shadow-sm flex flex-col gap-5">
        <header class="flex items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[22px] text-rojo-cta">local_taxi</span>
                <div>
                    <h2 class="font-headline font-bold text-base text-azul-caribe uppercase tracking-wide">Registrar Nuevo Conductor</h2>
                    <p class="text-xs text-light-on-surface-variant">Crea la cuenta del chofer, su licencia, foto o avatar desde tu dispositivo y su vehículo opcional</p>
                </div>
            </div>
            <button type="button" onclick="toggleAddDriverBox()" aria-label="Cerrar formulario"
                    class="w-8 h-8 rounded-full bg-light-surface-ivory hover:bg-aqua-tint text-azul-caribe flex items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </header>

        <form method="POST" action="{{ route('admin.users.store') }}" class="flex flex-col gap-5">
            @csrf
            <input type="hidden" name="role" value="driver">
            <input type="hidden" name="avatar_url" id="new-driver-avatar-input" value="{{ old('avatar_url', '') }}">

            <!-- Selector de Foto desde dispositivo o Avatar por rasgos físicos -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-2xl bg-aqua-tint/60 border border-aqua-splash">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-16 h-16 rounded-full border-2 border-blanco bg-light-surface shadow-xs overflow-hidden flex items-center justify-center shrink-0">
                        <img id="new-driver-avatar-img" src="{{ old('avatar_url', '') }}" alt="Avatar conductor"
                             class="w-full h-full object-cover {{ old('avatar_url') ? '' : 'hidden' }}">
                        <span id="new-driver-avatar-fallback" class="material-symbols-outlined text-[28px] text-azul-caribe {{ old('avatar_url') ? 'hidden' : '' }}">person</span>
                    </div>
                    <div class="min-w-0">
                        <p class="font-title font-bold text-sm text-azul-caribe">Foto o avatar del conductor</p>
                        <p id="new-driver-avatar-caption" class="text-xs text-light-on-surface-variant truncate">
                            {{ old('avatar_url') ? 'Imagen lista para guardar.' : 'Opcional: sube una foto desde tu dispositivo o arma un avatar físico.' }}
                        </p>
                    </div>
                </div>
                <button type="button" onclick="pickDriverAvatar()"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-azul-caribe hover:bg-aqua-deep text-blanco text-xs font-bold cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-[17px]">add_a_photo</span>
                    <span>Subir foto / Elegir avatar</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Nombre completo *</span>
                    <input type="text" name="full_name" required value="{{ old('full_name') }}" placeholder="Ej. Rafael Bolívar"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Correo electrónico *</span>
                    <input type="email" name="email" required value="{{ old('email') }}" placeholder="chofer@tripeago.ve"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Teléfono</span>
                    <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="+58 414-5550909"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Clave de acceso *</span>
                    <input type="password" name="password" required minlength="6" placeholder="Mínimo 6 caracteres"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Número de licencia *</span>
                    <input type="text" name="license_number" required value="{{ old('license_number') }}" placeholder="VE-LIC-18904321"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm uppercase focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Estado inicial</span>
                    <select name="approval_status" class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                        <option value="approved" {{ old('approval_status', 'approved') === 'approved' ? 'selected' : '' }}>Aprobado de una vez (listo para rodar)</option>
                        <option value="pending" {{ old('approval_status') === 'pending' ? 'selected' : '' }}>Pendiente de revisión documental</option>
                    </select>
                </label>
            </div>

            <!-- Datos opcionales del vehículo -->
            <div class="pt-3 border-t border-light-outline-variant space-y-3">
                <p class="text-xs font-bold text-azul-caribe uppercase tracking-wide">Vehículo asignado (opcional — llenar si ya tiene placa)</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <label class="flex flex-col gap-1">
                        <span class="text-xs font-semibold text-azul-caribe">Placa</span>
                        <input type="text" name="plate" value="{{ old('plate') }}" placeholder="AG901XY"
                               class="w-full px-3 py-2 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm uppercase">
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="text-xs font-semibold text-azul-caribe">Marca</span>
                        <input type="text" name="brand" value="{{ old('brand') }}" placeholder="Toyota"
                               class="w-full px-3 py-2 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm">
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="text-xs font-semibold text-azul-caribe">Modelo</span>
                        <input type="text" name="model" value="{{ old('model') }}" placeholder="Yaris"
                               class="w-full px-3 py-2 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm">
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="text-xs font-semibold text-azul-caribe">Color</span>
                        <input type="text" name="color" value="{{ old('color') }}" placeholder="Plata"
                               class="w-full px-3 py-2 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm">
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="text-xs font-semibold text-azul-caribe">Año</span>
                        <input type="number" name="year" min="1980" max="2035" value="{{ old('year', 2022) }}"
                               class="w-full px-3 py-2 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm tabular-nums">
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="text-xs font-semibold text-azul-caribe">Categoría</span>
                        <select name="category" class="w-full px-3 py-2 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm">
                            <option value="standard">Ahí mismito</option>
                            <option value="comfort">Full Equipo</option>
                            <option value="xl">Camionetón</option>
                            <option value="moto">Moto</option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="toggleAddDriverBox()"
                        class="px-5 py-2.5 rounded-full border border-light-outline-variant text-azul-caribe text-xs font-semibold hover:bg-aqua-tint cursor-pointer">
                    Cancelar
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco text-sm font-bold shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">person_add</span>
                    <span>Registrar Conductor</span>
                </button>
            </div>
        </form>
    </section>

    <!-- KPIs (Figma 10c) -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Conductores activos</span>
                <span class="material-symbols-outlined text-success text-[22px] shrink-0">verified</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $approvedDrivers->count() }}</span>
                <span class="text-xs text-light-on-surface-variant">{{ $approvedDrivers->where('is_online', true)->count() }} en línea ahora</span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Solicitudes por aprobar</span>
                <span class="material-symbols-outlined text-on-warning text-[22px] shrink-0">pending_actions</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $pendingDrivers->count() }}</span>
                <span class="text-xs font-semibold text-azul-caribe">Revisión documental</span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Rechazados / Pausados</span>
                <span class="material-symbols-outlined text-error text-[22px] shrink-0">event_busy</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-error tabular-nums">{{ $rejectedDrivers->count() }}</span>
                <span class="text-xs font-semibold text-error">Inhabilitados</span>
            </div>
        </article>
    </section>

    <!-- Solicitudes pendientes de aprobación (Figma 10c) -->
    <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col gap-4">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
            <h2 class="font-title font-bold text-base text-azul-caribe">Solicitudes pendientes de aprobación</h2>
            <span class="px-3 py-0.5 rounded-full bg-amarillo-soft text-on-warning text-xs font-bold tabular-nums shrink-0">{{ $pendingDrivers->count() }} pendientes</span>
        </header>

        @if ($pendingDrivers->isEmpty())
            <p class="text-sm text-light-on-surface-variant py-4 text-center">No hay conductores pendientes de revisión en este momento.</p>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach ($pendingDrivers as $d)
                    <article class="p-4 rounded-2xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-3 min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-full bg-aqua-tint border border-aqua-splash flex items-center justify-center text-xs font-bold text-azul-caribe shrink-0 overflow-hidden">
                                    @if (!empty($d['avatar_url']))
                                        <img src="{{ $d['avatar_url'] }}" alt="{{ $d['full_name'] }}" class="w-full h-full object-cover">
                                    @else
                                        <span>{{ collect(explode(' ', trim($d['full_name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-base text-azul-caribe break-words">{{ $d['full_name'] }}</p>
                                    <p class="text-xs text-light-on-surface-variant tabular-nums break-words">Lic. {{ $d['license_number'] }} • {{ $d['plate'] ? "Placa {$d['plate']}" : 'Sin vehículo registrado' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <form method="POST" action="{{ route('admin.drivers.approval', ['id' => $d['user_id']]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="approval_status" value="approved">
                                    <button type="submit" class="px-4 py-2 rounded-full bg-success hover:bg-aqua-deep text-on-success text-xs font-bold cursor-pointer">¡Aprobar!</button>
                                </form>
                                <form method="POST" action="{{ route('admin.drivers.approval', ['id' => $d['user_id']]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="approval_status" value="rejected">
                                    <button type="submit" class="px-4 py-2 rounded-full border border-error bg-light-surface text-error hover:bg-error hover:text-blanco text-xs font-bold cursor-pointer">Rechazar</button>
                                </form>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-aqua-tint border border-aqua-splash text-[11px] font-semibold text-azul-caribe">
                                <span class="material-symbols-outlined text-[14px] text-success">check_circle</span>
                                Licencia registrada
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-aqua-tint border border-aqua-splash text-[11px] font-semibold text-azul-caribe break-all">
                                <span class="material-symbols-outlined text-[14px] text-success shrink-0">mail</span>
                                {{ $d['email'] }}
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Conductores habilitados y flota completa -->
    <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col gap-4">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
            <h2 class="font-title font-bold text-base text-azul-caribe">Flota registrada</h2>
            <span class="text-xs font-semibold text-light-on-surface-variant shrink-0">{{ $allDrivers->count() }} conductores</span>
        </header>

        <!-- Vista móvil en tarjetas -->
        <div class="md:hidden flex flex-col gap-3">
            @forelse ($allDrivers as $d)
                @php
                    $ini = collect(explode(' ', trim($d['full_name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                @endphp
                <article class="drv-row p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5"
                         data-search="{{ strtolower($d['full_name'].' '.$d['license_number'].' '.($d['plate'] ?? '')) }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-full bg-aqua-tint border border-aqua-splash flex items-center justify-center text-xs font-bold text-azul-caribe shrink-0 overflow-hidden">
                                @if (!empty($d['avatar_url']))
                                    <img src="{{ $d['avatar_url'] }}" alt="{{ $d['full_name'] }}" class="w-full h-full object-cover">
                                @else
                                    <span>{{ $ini }}</span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-azul-caribe text-sm break-words">{{ $d['full_name'] }}</p>
                                <p class="text-xs text-light-on-surface-variant tabular-nums break-words">{{ $d['license_number'] }}</p>
                            </div>
                        </div>
                        <div class="shrink-0">
                            @if ($d['approval_status'] === 'approved')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $d['is_online'] ? 'bg-aqua-soft text-aqua-deep' : 'bg-light-surface-container text-azul-caribe' }}">
                                    {{ $d['is_online'] ? 'En línea' : 'Aprobado' }}
                                </span>
                            @elseif ($d['approval_status'] === 'pending')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amarillo-sol text-on-warning">Pendiente</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amarillo-soft text-error">Rechazado</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-light-on-surface pt-2 border-t border-light-outline-variant">
                        <span class="break-words">{{ $d['plate'] ? "{$d['brand']} {$d['model']} • {$d['plate']}" : 'Sin vehículo' }}</span>
                        <span class="font-semibold text-azul-caribe tabular-nums shrink-0">{{ number_format((float) $d['rating_avg'], 2) }} ★ ({{ $d['rating_count'] }})</span>
                    </div>
                    <div class="flex justify-end">
                        @if ($d['approval_status'] !== 'approved')
                            <form method="POST" action="{{ route('admin.drivers.approval', ['id' => $d['user_id']]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="approval_status" value="approved">
                                <button type="submit" class="px-4 py-1.5 rounded-full bg-success text-on-success text-xs font-bold cursor-pointer">¡Aprobar!</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.drivers.approval', ['id' => $d['user_id']]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="approval_status" value="rejected">
                                <button type="submit" class="px-4 py-1.5 rounded-full border border-error text-error text-xs font-semibold hover:bg-error hover:text-blanco cursor-pointer">Suspender</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="py-6 text-center text-sm text-light-on-surface-variant">Sin conductores registrados.</p>
            @endforelse
        </div>

        <!-- Vista escritorio/tablet en tabla -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full min-w-[680px] text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-light-outline-variant text-light-on-surface-variant text-xs uppercase">
                        <th class="py-3 pr-3 font-semibold">Conductor</th>
                        <th class="py-3 px-3 font-semibold">Vehículo</th>
                        <th class="py-3 px-3 font-semibold">Puntuación</th>
                        <th class="py-3 px-3 font-semibold">Estado</th>
                        <th class="py-3 pl-3 text-right font-semibold">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant">
                    @foreach ($allDrivers as $d)
                        @php
                            $ini = collect(explode(' ', trim($d['full_name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                        @endphp
                        <tr class="drv-row" data-search="{{ strtolower($d['full_name'].' '.$d['license_number'].' '.($d['plate'] ?? '')) }}">
                            <td class="py-3.5 pr-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-full bg-aqua-tint border border-aqua-splash flex items-center justify-center text-xs font-bold text-azul-caribe shrink-0 overflow-hidden">
                                        @if (!empty($d['avatar_url']))
                                            <img src="{{ $d['avatar_url'] }}" alt="{{ $d['full_name'] }}" class="w-full h-full object-cover">
                                        @else
                                            <span>{{ $ini }}</span>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="font-semibold text-azul-caribe text-[13px]">{{ $d['full_name'] }}</p>
                                        <p class="text-xs text-light-on-surface-variant tabular-nums">{{ $d['license_number'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 text-light-on-surface whitespace-nowrap">
                                {{ $d['plate'] ? "{$d['brand']} {$d['model']} • {$d['plate']}" : 'Sin vehículo' }}
                            </td>
                            <td class="py-3.5 px-3 font-semibold text-azul-caribe tabular-nums whitespace-nowrap">
                                {{ number_format((float) $d['rating_avg'], 2) }} ★ ({{ $d['rating_count'] }})
                            </td>
                            <td class="py-3.5 px-3">
                                @if ($d['approval_status'] === 'approved')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $d['is_online'] ? 'bg-aqua-soft text-aqua-deep' : 'bg-light-surface-container text-azul-caribe' }}">
                                        {{ $d['is_online'] ? 'En línea' : 'Aprobado' }}
                                    </span>
                                @elseif ($d['approval_status'] === 'pending')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amarillo-sol text-on-warning">Pendiente</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amarillo-soft text-error">Rechazado</span>
                                @endif
                            </td>
                            <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                                @if ($d['approval_status'] !== 'approved')
                                    <form method="POST" action="{{ route('admin.drivers.approval', ['id' => $d['user_id']]) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="approval_status" value="approved">
                                        <button type="submit" class="px-3.5 py-1 rounded-full bg-success text-on-success text-xs font-bold cursor-pointer">¡Aprobar!</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.drivers.approval', ['id' => $d['user_id']]) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="approval_status" value="rejected">
                                        <button type="submit" class="px-3.5 py-1 rounded-full border border-error text-error text-xs font-semibold hover:bg-error hover:text-blanco cursor-pointer">Suspender</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function toggleAddDriverBox() {
    document.getElementById('add-driver-panel')?.classList.toggle('hidden');
}

function pickDriverAvatar() {
    const input = document.getElementById('new-driver-avatar-input');
    const img = document.getElementById('new-driver-avatar-img');
    const fallback = document.getElementById('new-driver-avatar-fallback');
    const caption = document.getElementById('new-driver-avatar-caption');
    window.tripeagoOpenAvatarStudio?.({
        mode: 'picker',
        title: 'Foto o avatar del nuevo conductor',
        currentUrl: input?.value || '',
        initials: 'CH',
        onSelect(dataUri, text) {
            if (input) input.value = dataUri || '';
            if (dataUri) {
                img.src = dataUri;
                img.classList.remove('hidden');
                fallback.classList.add('hidden');
                if (caption) caption.textContent = text || 'Foto lista para guardar con el conductor.';
            } else {
                img.src = '';
                img.classList.add('hidden');
                fallback.classList.remove('hidden');
                if (caption) caption.textContent = 'Se usarán sus iniciales (puedes elegir otra cuando quieras).';
            }
        }
    });
}

function filterDrivers(q) {
    const term = q.trim().toLowerCase();
    document.querySelectorAll('.drv-row').forEach(tr => {
        tr.classList.toggle('hidden', term !== '' && !tr.dataset.search.includes(term));
    });
}
</script>
@endpush
