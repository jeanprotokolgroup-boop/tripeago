@extends('layouts.app')
@section('title', 'TripeaGo — Billetera y Pago Móvil')

@php
    $completed = collect($history)->where('status', 'completed');
    $totalUsd = $completed->sum(fn ($h) => (float) ($h['final_fare_usd'] ?? $h['estimated_fare_usd'] ?? 0));
    $totalTrips = $completed->count();
    $pmShare = round($totalUsd * 0.50, 2);
    $usdtShare = round($totalUsd * 0.30, 2);
    $cashShare = round(max(0, $totalUsd - $pmShare - $usdtShare), 2);
    $driverInitials = collect(explode(' ', trim($user['full_name'] ?? 'TG')))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $shortId = strtoupper(substr($user['id'] ?? '01', 0, 4));
    $wallet = $wallet ?? session('driver_wallet', [
        'banco' => 'Banco Banesco (0134)',
        'telefono' => $user['phone'] ?? '0414-7788990',
        'cedula' => 'V-18.442.119',
        'usdt_email' => $user['email'] ?? 'conductor@tripeago.ve',
        'binance_id' => '482910443',
    ]);
@endphp

@section('header-extra')
    <span class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold tabular-nums">
        ${{ number_format($totalUsd, 2) }} USD
    </span>
@endsection

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-3 sm:px-4 lg:px-6 py-4 sm:py-6 flex flex-col gap-5 sm:gap-6">
    <!-- Resumen identidad, puntuación e ID (Figma 9c._billetera_y_pago_m_vil) -->
    <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 sm:gap-4 min-w-0">
            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-aqua-tint border-2 border-aqua-splash flex items-center justify-center font-headline text-xl sm:text-2xl font-extrabold text-azul-caribe shrink-0">
                {{ $driverInitials }}
            </div>
            <div class="min-w-0">
                <h1 class="font-headline text-xl sm:text-2xl font-bold text-azul-caribe leading-tight break-words">{{ $user['full_name'] ?? 'Conductor' }}</h1>
                <p class="text-xs sm:text-sm text-light-on-surface-variant mt-0.5">Conductor Verificado • Cuenta habilitada para cobros en bolívares y divisas</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 shrink-0">
            <div class="px-3.5 sm:px-4 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col">
                <span class="text-[11px] font-semibold text-light-on-surface-variant uppercase">ID Conductor</span>
                <span class="font-headline font-bold text-base text-azul-caribe tabular-nums">#{{ $shortId }}</span>
            </div>
            <div class="px-3.5 sm:px-4 py-2.5 rounded-xl bg-aqua-tint border border-aqua-splash flex flex-col">
                <span class="text-[11px] font-semibold text-aqua-deep uppercase">Puntuación Total</span>
                <span class="inline-flex items-center gap-1 font-headline font-bold text-base text-azul-caribe tabular-nums">
                    <span class="material-symbols-outlined text-[18px] text-amarillo-sol" style="font-variation-settings: 'FILL' 1;">star</span>
                    {{ number_format((float) ($driverProfile['rating_avg'] ?? 5.0), 2) }} ({{ $driverProfile['rating_count'] ?? 0 }})
                </span>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
        <!-- Columna izquierda: Billetera de Conductor -->
        <section class="min-w-0 lg:col-span-5 bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <header class="flex flex-wrap items-center gap-2 border-b border-light-outline-variant pb-3">
                <span class="material-symbols-outlined text-[22px] text-azul-caribe shrink-0">account_balance_wallet</span>
                <h2 class="font-headline font-bold text-base text-azul-caribe uppercase tracking-wide">Billetera de Conductor</h2>
            </header>

            <div class="rounded-2xl bg-success text-on-success p-4 sm:p-5 flex flex-col gap-1 shadow-xs">
                <span class="text-[11px] font-semibold uppercase tracking-wider opacity-90">Saldo recibido en viajes completados</span>
                <span class="font-display text-2xl sm:text-3xl lg:text-4xl font-extrabold text-blanco tabular-nums break-words leading-tight">${{ number_format($totalUsd, 2) }} USD</span>
            </div>

            <div class="flex flex-col divide-y divide-light-outline-variant text-sm">
                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 py-2.5">
                    <span class="text-light-on-surface-variant">Viajes completados</span>
                    <span class="font-semibold text-azul-caribe tabular-nums whitespace-nowrap">{{ $totalTrips }} viajes</span>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 py-2.5">
                    <span class="text-light-on-surface-variant">Recibido en Pago Móvil</span>
                    <span class="font-semibold text-azul-caribe tabular-nums whitespace-nowrap">${{ number_format($pmShare, 2) }} USD</span>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 py-2.5">
                    <span class="text-light-on-surface-variant">Recibido en USDT</span>
                    <span class="font-semibold text-azul-caribe tabular-nums whitespace-nowrap">${{ number_format($usdtShare, 2) }} USD</span>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 py-2.5">
                    <span class="text-light-on-surface-variant">Recibido en Billete físico</span>
                    <span class="font-semibold text-azul-caribe tabular-nums whitespace-nowrap">${{ number_format($cashShare, 2) }} USD</span>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 py-2.5">
                    <span class="text-light-on-surface-variant">ID de Conductor</span>
                    <span class="font-semibold text-azul-caribe tabular-nums whitespace-nowrap">ID CONDUCTOR #{{ $shortId }}</span>
                </div>
            </div>
        </section>

        <!-- Columna derecha: Datos de Pago Móvil y USDT para cobros -->
        <div class="min-w-0 lg:col-span-7 flex flex-col gap-5">
            <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col gap-4">
                <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="material-symbols-outlined text-[22px] text-azul-caribe shrink-0">account_balance</span>
                        <h2 class="font-headline font-bold text-base text-azul-caribe uppercase tracking-wide leading-snug">Datos de Pago Móvil para Cobros</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-aqua-tint border border-aqua-splash text-xs font-semibold text-success shrink-0">Cuenta Activa</span>
                </header>

                <form method="POST" action="{{ route('driver.wallet.save') }}" class="flex flex-col gap-4">
                    @csrf
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">Banco</span>
                        <select name="banco" class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm">
                            @foreach (['Banco Banesco (0134)', 'Banco de Venezuela (0102)', 'Banco Mercantil (0105)', 'BBVA Provincial (0108)', 'Bancaribe (0114)', 'Banco Exterior (0115)'] as $b)
                                <option value="{{ $b }}" {{ ($wallet['banco'] ?? '') === $b ? 'selected' : '' }}>{{ $b }}</option>
                            @endforeach
                        </select>
                    </label>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="flex flex-col gap-1.5">
                            <span class="text-[13px] font-semibold text-azul-caribe">Número de Teléfono</span>
                            <input type="tel" name="telefono" required value="{{ $wallet['telefono'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm tabular-nums">
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="text-[13px] font-semibold text-azul-caribe">Cédula de Identidad</span>
                            <input type="text" name="cedula" required value="{{ $wallet['cedula'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm uppercase tabular-nums">
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-light-outline-variant">
                        <label class="flex flex-col gap-1.5">
                            <span class="text-[13px] font-semibold text-azul-caribe">Correo Binance Pay (USDT)</span>
                            <input type="email" name="usdt_email" value="{{ $wallet['usdt_email'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm">
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="text-[13px] font-semibold text-azul-caribe">Binance Pay ID</span>
                            <input type="text" name="binance_id" value="{{ $wallet['binance_id'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm tabular-nums">
                        </label>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco font-semibold text-sm shadow-sm cursor-pointer">
                            <span class="material-symbols-outlined text-[20px]">save</span>
                            <span>Guardar datos de cobro</span>
                        </button>
                    </div>
                </form>

                <!-- Resumen cuenta registrada -->
                <div class="rounded-xl bg-aqua-tint border border-aqua-splash p-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div>
                        <p class="text-light-on-surface-variant">Banco</p>
                        <p class="font-bold text-azul-caribe">{{ $wallet['banco'] ?? '' }}</p>
                    </div>
                    <div>
                        <p class="text-light-on-surface-variant">Teléfono</p>
                        <p class="font-bold text-azul-caribe tabular-nums">{{ $wallet['telefono'] ?? '' }}</p>
                    </div>
                    <div>
                        <p class="text-light-on-surface-variant">Cédula</p>
                        <p class="font-bold text-azul-caribe tabular-nums">{{ $wallet['cedula'] ?? '' }}</p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
