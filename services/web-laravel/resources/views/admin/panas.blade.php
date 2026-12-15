@extends('layouts.app')
@section('title', 'TripeaGo Admin — Gestión de Panas')

@php
    $passengers = collect($users)->where('role', 'passenger')->values();
    $activeCount = $passengers->where('is_active', true)->count();
    $suspendedCount = $passengers->where('is_active', false)->count();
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
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-azul-caribe leading-tight">Gestión de Panas (Pasajeros)</h1>
            <p class="text-xs sm:text-sm text-light-on-surface-variant mt-0.5">Control de cuentas, actividad reciente y estado de verificación</p>
        </div>

        <div class="relative flex items-center w-full sm:w-auto">
            <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-[18px]">search</span>
            <input id="search-panas" type="search" oninput="filterPanas(this.value)" placeholder="Buscar pana o teléfono..."
                   class="w-full sm:w-64 pl-9 pr-4 py-2 rounded-full bg-light-surface border border-light-outline-variant text-sm focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
        </div>
    </div>

    <!-- Tarjetas KPI (Figma 10b) -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Panas registrados</span>
                <span class="material-symbols-outlined text-azul-caribe text-[22px] shrink-0">group</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $passengers->count() }}</span>
                <span class="text-xs font-semibold text-success">Plataforma activa</span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Verificados y activos</span>
                <span class="material-symbols-outlined text-success text-[22px] shrink-0">directions_walk</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-azul-caribe tabular-nums">{{ $activeCount }}</span>
                <span class="text-xs text-light-on-surface-variant">Pidiendo carreritas</span>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-light-on-surface-variant">Cuentas suspendidas</span>
                <span class="material-symbols-outlined text-error text-[22px] shrink-0">block</span>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span class="font-display text-3xl sm:text-4xl font-extrabold text-error tabular-nums">{{ $suspendedCount }}</span>
                <span class="text-xs font-semibold text-error">En revisión</span>
            </div>
        </article>
    </section>

    <!-- Directorio de Panas (CU-14) -->
    <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col gap-4">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
            <h2 class="font-title font-bold text-base text-azul-caribe">Directorio de Panas</h2>
            <span class="px-3 py-1 rounded-full bg-azul-caribe text-blanco text-xs font-semibold shrink-0">Todos ({{ $passengers->count() }})</span>
        </header>

        <!-- Vista móvil en tarjetas -->
        <div class="md:hidden flex flex-col gap-3">
            @forelse ($passengers as $p)
                @php
                    $ini = collect(explode(' ', trim($p['full_name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                @endphp
                <article class="pana-row p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5"
                         data-search="{{ strtolower($p['full_name'].' '.$p['email'].' '.($p['phone'] ?? '')) }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-full {{ $p['is_active'] ? 'bg-aqua-tint border-aqua-splash text-azul-caribe' : 'bg-amarillo-soft border-light-outline-variant text-error' }} border flex items-center justify-center text-xs font-bold shrink-0 overflow-hidden">
                                @if (!empty($p['avatar_url']))
                                    <img src="{{ $p['avatar_url'] }}" alt="{{ $p['full_name'] }}" class="w-full h-full object-cover">
                                @else
                                    <span>{{ $ini }}</span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-azul-caribe text-sm break-words">{{ $p['full_name'] }}</p>
                                <p class="text-xs text-light-on-surface-variant break-all">{{ $p['email'] }}</p>
                            </div>
                        </div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold shrink-0 {{ $p['is_active'] ? 'bg-aqua-soft text-aqua-deep' : 'bg-amarillo-soft text-error' }}">
                            {{ $p['is_active'] ? 'Verificado' : 'Suspendido' }}
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-light-on-surface-variant pt-2 border-t border-light-outline-variant">
                        <span class="tabular-nums">Tel: <strong class="text-light-on-surface">{{ $p['phone'] ?? 'S/T' }}</strong></span>
                        <span class="tabular-nums">Registro: {{ \Carbon\Carbon::parse($p['created_at'])->format('d/m/Y') }}</span>
                    </div>
                    <div class="flex justify-end">
                        <form method="POST" action="{{ route('admin.users.status', ['id' => $p['id']]) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $p['is_active'] ? '0' : '1' }}">
                            <button type="submit" class="px-4 py-1.5 rounded-full text-xs font-semibold cursor-pointer transition {{ $p['is_active'] ? 'border border-error text-error bg-light-surface hover:bg-error hover:text-blanco' : 'bg-success text-on-success hover:bg-aqua-deep' }}">
                                {{ $p['is_active'] ? 'Suspender' : 'Reactivar' }}
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="py-8 text-center text-sm text-light-on-surface-variant">Sin pasajeros registrados aún.</p>
            @endforelse
        </div>

        <!-- Vista escritorio/tablet en tabla -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full min-w-[640px] text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-light-outline-variant text-light-on-surface-variant text-xs uppercase">
                        <th class="py-3 pr-3 font-semibold">Pana</th>
                        <th class="py-3 px-3 font-semibold">Teléfono</th>
                        <th class="py-3 px-3 font-semibold">Registro</th>
                        <th class="py-3 px-3 font-semibold">Estado</th>
                        <th class="py-3 pl-3 text-right font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody id="panas-tbody" class="divide-y divide-light-outline-variant">
                    @forelse ($passengers as $p)
                        @php
                            $ini = collect(explode(' ', trim($p['full_name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                        @endphp
                        <tr class="pana-row" data-search="{{ strtolower($p['full_name'].' '.$p['email'].' '.($p['phone'] ?? '')) }}">
                            <td class="py-3.5 pr-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-full {{ $p['is_active'] ? 'bg-aqua-tint border-aqua-splash text-azul-caribe' : 'bg-amarillo-soft border-light-outline-variant text-error' }} border flex items-center justify-center text-xs font-bold shrink-0 overflow-hidden">
                                        @if (!empty($p['avatar_url']))
                                            <img src="{{ $p['avatar_url'] }}" alt="{{ $p['full_name'] }}" class="w-full h-full object-cover">
                                        @else
                                            <span>{{ $ini }}</span>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="font-semibold text-azul-caribe text-[13px]">{{ $p['full_name'] }}</p>
                                        <p class="text-xs text-light-on-surface-variant">{{ $p['email'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 text-light-on-surface tabular-nums whitespace-nowrap">{{ $p['phone'] ?? 'S/T' }}</td>
                            <td class="py-3.5 px-3 text-xs text-light-on-surface-variant tabular-nums whitespace-nowrap">{{ \Carbon\Carbon::parse($p['created_at'])->format('d/m/Y') }}</td>
                            <td class="py-3.5 px-3">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $p['is_active'] ? 'bg-aqua-soft text-aqua-deep' : 'bg-amarillo-soft text-error' }}">
                                    {{ $p['is_active'] ? 'Verificado' : 'Suspendido' }}
                                </span>
                            </td>
                            <td class="py-3.5 pl-3 text-right">
                                <form method="POST" action="{{ route('admin.users.status', ['id' => $p['id']]) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $p['is_active'] ? '0' : '1' }}">
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-semibold cursor-pointer transition {{ $p['is_active'] ? 'border border-error text-error bg-light-surface hover:bg-error hover:text-blanco' : 'bg-success text-on-success hover:bg-aqua-deep' }}">
                                        {{ $p['is_active'] ? 'Suspender' : 'Reactivar' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-light-on-surface-variant">Sin pasajeros registrados aún.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function filterPanas(q) {
    const term = q.trim().toLowerCase();
    document.querySelectorAll('.pana-row').forEach(tr => {
        tr.classList.toggle('hidden', term !== '' && !tr.dataset.search.includes(term));
    });
}
</script>
@endpush
