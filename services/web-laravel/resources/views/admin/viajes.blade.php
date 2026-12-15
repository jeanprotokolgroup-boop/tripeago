@extends('layouts.app')
@section('title', 'TripeaGo Admin — Historial y Monitoreo de Viajes')

@php
    $allTrips = collect($trips);
    $completedCount = $allTrips->where('status', 'completed')->count();
    $activeCount = $allTrips->whereIn('status', ['requested', 'accepted', 'in_progress'])->count();
    $totalUsd = $allTrips->where('status', 'completed')->sum(fn ($t) => (float) ($t['final_fare_usd'] ?? $t['estimated_fare_usd'] ?? 0));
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
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-azul-caribe leading-tight">Historial y Monitoreo de Viajes</h1>
            <p class="text-xs sm:text-sm text-light-on-surface-variant mt-0.5">Trazabilidad de carreritas, rutas, tarifas USD/Bs y estados</p>
        </div>
        <div class="relative flex items-center w-full sm:w-auto">
            <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-[18px]">search</span>
            <input type="search" oninput="filterTrips(this.value)" placeholder="Buscar #TG, chofer o pana..."
                   class="w-full sm:w-64 pl-9 pr-4 py-2 rounded-full bg-light-surface border border-light-outline-variant text-sm focus:border-azul-caribe focus:outline-none">
        </div>
    </div>

    <!-- KPIs (Figma 10d) -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Viajes registrados</span>
                <span class="material-symbols-outlined text-rojo-gotrip text-[22px] shrink-0">route</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $allTrips->count() }}</span>
                <span class="text-xs font-semibold text-success tabular-nums">{{ $completedCount }} completados</span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">En curso ahora</span>
                <span class="material-symbols-outlined text-azul-caribe text-[22px] shrink-0">navigation</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $activeCount }}</span>
                <span class="text-xs text-light-on-surface-variant">Activos en tiempo real</span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Facturado total</span>
                <span class="material-symbols-outlined text-success text-[22px] shrink-0">payments</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-azul-caribe tabular-nums">${{ number_format($totalUsd, 2) }}</span>
                <span class="text-xs text-light-on-surface-variant">USD equiv.</span>
            </div>
        </article>
    </section>

    <!-- Tabla Carreritas recientes (Figma 10d) -->
    <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col gap-4">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
            <h2 class="font-title font-bold text-base text-azul-caribe">Carreritas recientes</h2>
            <span class="px-3 py-1 rounded-full bg-azul-caribe text-blanco text-xs font-semibold shrink-0">Todos ({{ $allTrips->count() }})</span>
        </header>

        <!-- Vista móvil en tarjetas -->
        <div class="md:hidden flex flex-col gap-3">
            @forelse ($allTrips as $t)
                @php
                    $badge = match ($t['status']) {
                        'in_progress' => 'bg-aqua-soft text-aqua-deep',
                        'completed'   => 'bg-light-primary-container text-light-on-primary-container',
                        'cancelled'   => 'bg-amarillo-soft text-error',
                        default       => 'bg-amarillo-sol text-on-warning',
                    };
                    $label = match ($t['status']) {
                        'in_progress' => 'Rodando',
                        'completed'   => 'Completado',
                        'cancelled'   => 'Cancelado',
                        'accepted'    => 'Aceptado',
                        default       => 'Solicitado',
                    };
                @endphp
                <article class="trip-row p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5"
                         data-search="{{ strtolower($t['id'].' '.($t['driver_name'] ?? '').' '.($t['passenger_name'] ?? '').' '.$t['origin_address'].' '.$t['destination_address']) }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sm text-azul-caribe tabular-nums">#TG-{{ strtoupper(substr($t['id'], 0, 4)) }}</span>
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold shrink-0 {{ $badge }}">{{ $label }}</span>
                    </div>
                    <p class="text-xs text-light-on-surface leading-snug break-words">{{ $t['origin_address'] }} → {{ $t['destination_address'] }}</p>
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-light-outline-variant text-xs">
                        <div class="min-w-0">
                            <p class="text-[11px] text-light-on-surface-variant">Conductor / Pasajero</p>
                            <p class="font-semibold text-azul-caribe break-words">{{ $t['driver_name'] ?? 'Sin asignar' }}</p>
                            <p class="text-light-on-surface-variant break-words">{{ $t['passenger_name'] ?? 'Pana' }}</p>
                        </div>
                        <div class="text-right tabular-nums">
                            <p class="text-[11px] text-light-on-surface-variant">Tarifa</p>
                            <p class="font-bold text-azul-caribe">${{ number_format((float) ($t['final_fare_usd'] ?? $t['estimated_fare_usd']), 2) }}</p>
                            <p class="text-[11px] text-light-on-surface-variant">Bs. {{ number_format((float) ($t['final_fare_ves'] ?? $t['estimated_fare_ves']), 2) }}</p>
                        </div>
                    </div>
                </article>
            @empty
                <p class="py-8 text-center text-sm text-light-on-surface-variant">Sin viajes registrados aún.</p>
            @endforelse
        </div>

        <!-- Vista escritorio/tablet en tabla -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full min-w-[720px] text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-light-outline-variant text-light-on-surface-variant text-xs uppercase">
                        <th class="py-3 pr-3 font-semibold">Viaje</th>
                        <th class="py-3 px-3 font-semibold">Ruta</th>
                        <th class="py-3 px-3 font-semibold">Conductor</th>
                        <th class="py-3 px-3 font-semibold">Pasajero</th>
                        <th class="py-3 px-3 font-semibold">Tarifa USD / Bs</th>
                        <th class="py-3 pl-3 text-right font-semibold">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant">
                    @forelse ($allTrips as $t)
                        @php
                            $badge = match ($t['status']) {
                                'in_progress' => 'bg-aqua-soft text-aqua-deep',
                                'completed'   => 'bg-light-primary-container text-light-on-primary-container',
                                'cancelled'   => 'bg-amarillo-soft text-error',
                                default       => 'bg-amarillo-sol text-on-warning',
                            };
                            $label = match ($t['status']) {
                                'in_progress' => 'Rodando',
                                'completed'   => 'Completado',
                                'cancelled'   => 'Cancelado',
                                'accepted'    => 'Aceptado',
                                default       => 'Solicitado',
                            };
                        @endphp
                        <tr class="trip-row" data-search="{{ strtolower($t['id'].' '.($t['driver_name'] ?? '').' '.($t['passenger_name'] ?? '').' '.$t['origin_address'].' '.$t['destination_address']) }}">
                            <td class="py-3.5 pr-3 font-bold text-azul-caribe tabular-nums whitespace-nowrap">#TG-{{ strtoupper(substr($t['id'], 0, 4)) }}</td>
                            <td class="py-3.5 px-3 min-w-[200px] text-light-on-surface text-xs leading-snug">{{ $t['origin_address'] }} → {{ $t['destination_address'] }}</td>
                            <td class="py-3.5 px-3 text-light-on-surface whitespace-nowrap">{{ $t['driver_name'] ?? 'Sin asignar' }}</td>
                            <td class="py-3.5 px-3 text-light-on-surface-variant whitespace-nowrap">{{ $t['passenger_name'] ?? 'Pana' }}</td>
                            <td class="py-3.5 px-3 font-bold text-azul-caribe tabular-nums whitespace-nowrap">
                                ${{ number_format((float) ($t['final_fare_usd'] ?? $t['estimated_fare_usd']), 2) }}
                                <span class="block text-[11px] font-normal text-light-on-surface-variant">Bs. {{ number_format((float) ($t['final_fare_ves'] ?? $t['estimated_fare_ves']), 2) }}</span>
                            </td>
                            <td class="py-3.5 pl-3 text-right">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">{{ $label }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-light-on-surface-variant">Sin viajes registrados aún.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function filterTrips(q) {
    const term = q.trim().toLowerCase();
    document.querySelectorAll('.trip-row').forEach(tr => {
        tr.classList.toggle('hidden', term !== '' && !tr.dataset.search.includes(term));
    });
}
</script>
@endpush
