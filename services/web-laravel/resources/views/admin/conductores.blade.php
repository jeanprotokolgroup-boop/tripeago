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
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-6 flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-headline text-2xl font-bold text-azul-caribe">Gestión de Conductores</h1>
            <p class="text-sm text-light-on-surface-variant">Validación de documentos, vehículos y aprobación de flota (CU-15)</p>
        </div>
        <div class="relative flex items-center">
            <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-[18px]">search</span>
            <input type="search" oninput="filterDrivers(this.value)" placeholder="Buscar chofer o placa..."
                   class="pl-9 pr-4 py-2 rounded-full bg-light-surface border border-light-outline-variant text-sm focus:border-azul-caribe focus:outline-none">
        </div>
    </div>

    <!-- KPIs (Figma 10c) -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Conductores activos</span>
                <span class="material-symbols-outlined text-success text-[22px]">verified</span>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="font-display text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $approvedDrivers->count() }}</span>
                <span class="text-xs text-light-on-surface-variant">{{ $approvedDrivers->where('is_online', true)->count() }} en línea ahora</span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Solicitudes por aprobar</span>
                <span class="material-symbols-outlined text-on-warning text-[22px]">pending_actions</span>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="font-display text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $pendingDrivers->count() }}</span>
                <span class="text-xs font-semibold text-azul-caribe">Revisión documental</span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Rechazados / Pausados</span>
                <span class="material-symbols-outlined text-error text-[22px]">event_busy</span>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="font-display text-4xl font-extrabold text-error tabular-nums">{{ $rejectedDrivers->count() }}</span>
                <span class="text-xs font-semibold text-error">Inhabilitados</span>
            </div>
        </article>
    </section>

    <!-- Solicitudes pendientes de aprobación (Figma 10c) -->
    <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
        <header class="flex items-center justify-between border-b border-light-outline-variant pb-3">
            <h2 class="font-title font-bold text-base text-azul-caribe">Solicitudes pendientes de aprobación</h2>
            <span class="px-3 py-0.5 rounded-full bg-amarillo-soft text-on-warning text-xs font-bold tabular-nums">{{ $pendingDrivers->count() }} pendientes</span>
        </header>

        @if ($pendingDrivers->isEmpty())
            <p class="text-sm text-light-on-surface-variant py-4 text-center">No hay conductores pendientes de revisión en este momento.</p>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach ($pendingDrivers as $d)
                    <article class="p-4 rounded-2xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-base text-azul-caribe">{{ $d['full_name'] }}</p>
                                <p class="text-xs text-light-on-surface-variant tabular-nums">Lic. {{ $d['license_number'] }} • {{ $d['plate'] ? "Placa {$d['plate']}" : 'Sin vehículo registrado' }}</p>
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
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-aqua-tint border border-aqua-splash text-[11px] font-semibold text-azul-caribe">
                                <span class="material-symbols-outlined text-[14px] text-success">mail</span>
                                {{ $d['email'] }}
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Conductores habilitados y flota completa -->
    <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
        <header class="flex items-center justify-between border-b border-light-outline-variant pb-3">
            <h2 class="font-title font-bold text-base text-azul-caribe">Flota registrada</h2>
            <span class="text-xs font-semibold text-light-on-surface-variant">{{ $allDrivers->count() }} conductores</span>
        </header>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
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
                                    <div class="w-9 h-9 rounded-full bg-aqua-tint border border-aqua-splash flex items-center justify-center text-xs font-bold text-azul-caribe shrink-0">{{ $ini }}</div>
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
function filterDrivers(q) {
    const term = q.trim().toLowerCase();
    document.querySelectorAll('.drv-row').forEach(tr => {
        tr.classList.toggle('hidden', term !== '' && !tr.dataset.search.includes(term));
    });
}
</script>
@endpush
