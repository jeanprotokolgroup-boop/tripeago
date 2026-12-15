@extends('layouts.app')
@section('title', 'TripeaGo — Datos del Conductor')

@php
    $isApproved = ($driverProfile['approval_status'] ?? 'pending') === 'approved';
    $isOnline = (bool) ($driverProfile['is_online'] ?? false);
    $driverInitials = collect(explode(' ', trim($user['full_name'] ?? 'TG')))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $shortId = strtoupper(substr($user['id'] ?? '01', 0, 4));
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
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-6 flex flex-col gap-6">
    @if (session('warning_suspension') || !$isApproved)
        <div class="p-4 rounded-2xl bg-amarillo-soft border-2 border-amarillo-sol shadow-xs flex items-start gap-3">
            <span class="w-10 h-10 rounded-full bg-amarillo-sol text-on-warning flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">assignment_late</span>
            </span>
            <div class="min-w-0 flex-1 space-y-0.5">
                <p class="text-xs font-extrabold uppercase tracking-wide text-on-warning">Ruedo Suspendido — Presenta tus documentos ante Administración</p>
                <p class="text-xs text-light-on-surface leading-snug">
                    {{ session('warning_suspension') ?? 'Tu cuenta permanece suspendida hasta presentar los documentos del cambio ante la Administración y recibir aprobación.' }}
                </p>
            </div>
        </div>
    @endif

    <!-- Cabecera de perfil del conductor (Figma 9b._datos_del_conductor) -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs">
        <div class="flex items-center gap-4">
            <button type="button"
                    onclick="window.tripeagoOpenAvatarStudio({ mode: 'self' })"
                    title="Cambiar foto o elegir avatar"
                    aria-label="Cambiar foto de perfil o avatar"
                    class="group relative shrink-0 cursor-pointer">
                <div class="w-16 h-16 lg:w-20 lg:h-20 rounded-full bg-aqua-tint border-2 border-aqua-splash flex items-center justify-center font-headline text-2xl font-extrabold text-azul-caribe overflow-hidden">
                    @if (!empty($user['avatar_url']))
                        <img src="{{ $user['avatar_url'] }}" alt="{{ $user['full_name'] ?? 'Conductor' }}" class="w-full h-full object-cover">
                    @else
                        <span>{{ $driverInitials }}</span>
                    @endif
                </div>
                <span class="absolute -bottom-1 -right-1 w-7 h-7 rounded-full bg-rojo-cta group-hover:bg-rojo-gotrip text-blanco flex items-center justify-center border-2 border-light-surface shadow-xs transition">
                    <span class="material-symbols-outlined text-[15px]">photo_camera</span>
                </span>
            </button>
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-headline text-2xl font-bold text-azul-caribe">{{ $user['full_name'] ?? 'Conductor' }}</h1>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-light-surface-ivory border border-light-outline-variant text-[11px] font-semibold text-azul-caribe">
                        <span class="w-2 h-2 rounded-full {{ $isOnline ? 'bg-success' : 'bg-amarillo-sol' }}"></span>
                        {{ $isOnline ? 'En el ruedo' : 'Desconectado' }}
                    </span>
                </div>
                <p class="text-sm text-light-on-surface-variant">Conductor Profesional TripeaGo • Flota Registrada ({{ $user['email'] ?? '' }})</p>
                <div class="flex flex-wrap items-center gap-2.5 pt-0.5">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full {{ $isApproved ? 'bg-aqua-tint border border-aqua-splash text-success' : 'bg-amarillo-soft text-on-warning' }} text-xs font-semibold">
                        <span class="material-symbols-outlined text-[15px]">{{ $isApproved ? 'verified' : 'pending' }}</span>
                        <span>{{ $isApproved ? 'Conductor Verificado' : 'Pendiente de aprobación' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 text-xs font-bold text-on-warning tabular-nums">
                        <span class="material-symbols-outlined text-[16px] text-amarillo-sol" style="font-variation-settings: 'FILL' 1;">star</span>
                        <span>{{ number_format((float) ($driverProfile['rating_avg'] ?? 5.0), 2) }} ({{ $driverProfile['rating_count'] ?? 0 }} calificaciones)</span>
                    </span>
                    <button type="button" onclick="window.tripeagoOpenAvatarStudio({ mode: 'self' })"
                            class="inline-flex items-center gap-1 text-xs font-bold text-rojo-cta hover:underline cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">face_retouching_natural</span>
                        <span>Cambiar foto o elegir avatar</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-center">
            <span class="px-3.5 py-1.5 rounded-full bg-light-surface-container-low border border-light-outline-variant text-xs font-bold text-azul-caribe tabular-nums">
                ID CONDUCTOR #{{ $shortId }}
            </span>
        </div>
    </section>

    <!-- Ficha del Vehículo y Documentación (CU-09 real + UI Figma 9b) -->
    <section class="w-full bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-5">
        <header class="flex items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[22px] text-azul-caribe">directions_car</span>
                <h2 class="font-headline font-bold text-base text-azul-caribe uppercase tracking-wide">Ficha del Vehículo &amp; Documentación</h2>
            </div>
            <span class="text-xs font-bold text-aqua-deep tabular-nums">Licencia: {{ $driverProfile['license_number'] ?? 'N/A' }}</span>
        </header>

        <form method="POST" action="{{ route('driver.vehicle.save') }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Categoría / Tipo de Vehículo</span>
                    <select name="category" class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                        <option value="standard" {{ ($vehicle['category'] ?? 'standard') === 'standard' ? 'selected' : '' }}>Automóvil (TripeaGo Auto)</option>
                        <option value="comfort" {{ ($vehicle['category'] ?? '') === 'comfort' ? 'selected' : '' }}>Sedán Confort (Full Equipo)</option>
                        <option value="xl" {{ ($vehicle['category'] ?? '') === 'xl' ? 'selected' : '' }}>SUV / Camioneta (Camionetón)</option>
                        <option value="moto" {{ ($vehicle['category'] ?? '') === 'moto' ? 'selected' : '' }}>Motocicleta (Moto Al Tiro)</option>
                    </select>
                    <span class="text-[11px] font-medium text-on-warning">Cualquier cambio en los datos del vehículo (categoría, placa, marca, modelo, año, color o puestos) suspenderá tu ruedo automáticamente hasta presentar los documentos del cambio ante Administración y recibir aprobación.</span>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Placa Oficial</span>
                    <input type="text" name="plate" required value="{{ old('plate', $vehicle['plate'] ?? '') }}" placeholder="AB482CD"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm uppercase focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Marca</span>
                    <input type="text" name="brand" required value="{{ old('brand', $vehicle['brand'] ?? '') }}" placeholder="Toyota"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Modelo</span>
                    <input type="text" name="model" required value="{{ old('model', $vehicle['model'] ?? '') }}" placeholder="Corolla"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Color de la Unidad</span>
                    <input type="text" name="color" required value="{{ old('color', $vehicle['color'] ?? '') }}" placeholder="Blanco Perla"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                </label>

                <div class="grid grid-cols-2 gap-3">
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">Año</span>
                        <input type="number" name="year" required min="1980" max="2035" value="{{ old('year', $vehicle['year'] ?? 2022) }}"
                               class="w-full px-3 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm tabular-nums">
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">Puestos</span>
                        <input type="number" name="seats" required min="1" max="12" value="{{ old('seats', $vehicle['seats'] ?? 4) }}"
                               class="w-full px-3 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm tabular-nums">
                    </label>
                </div>
            </div>

            <!-- Documentos solicitados (Figma 9b) -->
            <div class="flex flex-col gap-3 pt-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-headline font-bold text-base text-azul-caribe">Documentación del Conductor</h3>
                    <span class="text-xs text-light-on-surface-variant">PDF, JPG o PNG • Control de vencimientos</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ([
                        ['icon' => 'badge', 'title' => 'Licencia de Conducir', 'file' => 'licencia_vigente.pdf', 'exp' => '2028-05-14'],
                        ['icon' => 'medical_information', 'title' => 'Certificado Médico Vial', 'file' => 'certificado_medico.pdf', 'exp' => '2027-11-20'],
                        ['icon' => 'verified_user', 'title' => 'Póliza RCV Vigente', 'file' => 'poliza_rcv.pdf', 'exp' => '2027-03-10'],
                        ['icon' => 'car_repair', 'title' => 'Inspección Técnica', 'file' => 'inspeccion_unidad.pdf', 'exp' => '2027-08-30'],
                    ] as $idx => $doc)
                        <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-9 h-9 rounded-lg bg-light-surface border border-light-outline-variant flex items-center justify-center text-azul-caribe shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">{{ $doc['icon'] }}</span>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-semibold text-azul-caribe truncate">{{ $doc['title'] }}</p>
                                        <p id="doc-name-{{ $idx }}" class="text-[11px] font-semibold text-success truncate">{{ $doc['file'] }}</p>
                                    </div>
                                </div>
                                <label class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-light-surface border border-light-outline-variant hover:border-azul-caribe text-[11px] font-semibold text-azul-caribe cursor-pointer shrink-0">
                                    <span class="material-symbols-outlined text-[15px]">upload_file</span>
                                    <span>Adjuntar</span>
                                    <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only" onchange="if(this.files[0]) document.getElementById('doc-name-{{ $idx }}').textContent = this.files[0].name">
                                </label>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-light-outline-variant text-xs">
                                <span class="text-light-on-surface-variant font-medium">Fecha de vencimiento</span>
                                <input type="date" value="{{ $doc['exp'] }}" class="px-2.5 py-1 rounded-lg bg-light-surface border border-light-outline-variant text-xs tabular-nums">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Declaración jurada y términos del conductor (Figma 9b) -->
            <label class="p-3.5 rounded-xl bg-aqua-tint border border-aqua-splash flex items-start gap-2.5 cursor-pointer">
                <input type="checkbox" name="driver_declaration" value="1" required checked
                       class="mt-0.5 h-4 w-4 rounded border-light-outline accent-rojo-cta">
                <span class="text-[11px] text-light-on-surface leading-snug">
                    Entiendo que la habilitación de mi cuenta depende exclusivamente de la aprobación documental de mi vehículo, y declaro bajo fe de juramento que poseo licencia de conducir y certificado médico vial vigentes conforme a la ley y los
                    <a href="{{ route('legal.terminos') }}" class="font-semibold text-azul-caribe underline">Términos y Condiciones</a>.
                </span>
            </label>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-light-outline-variant">
                <a href="{{ route('driver.dashboard') }}" class="px-5 py-2.5 rounded-full border border-light-outline-variant text-azul-caribe text-sm font-semibold hover:bg-aqua-tint">
                    ← Volver al Panel del Chofer
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-7 py-3 min-h-[48px] rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco font-semibold text-sm shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">save</span>
                    <span>Guardar ficha del vehículo</span>
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
