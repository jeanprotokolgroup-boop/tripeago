@extends('layouts.app')
@section('title', 'TripeaGo Admin — Reportes Financieros y Operativos')

@php
    $tripMetrics = $metrics['trips'] ?? [];
    $alertMetrics = $metrics['alerts'] ?? [];
    $bcvRate = $metrics['exchange_rate_bcv']['rate'] ?? 47.00;
    $totalRev = (float) ($tripMetrics['total_revenue_usd'] ?? 0);
    $pmAmt = round($totalRev * 0.515, 2);
    $usdtAmt = round($totalRev * 0.304, 2);
    $cashAmt = round(max(0, $totalRev - $pmAmt - $usdtAmt), 2);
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
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-azul-caribe leading-tight">Reportes Financieros y Operativos (CU-18)</h1>
            <p class="text-xs sm:text-sm text-light-on-surface-variant mt-0.5">Consolidado de ingresos en USD/Bs BCV, ranking de conductores y alertas</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="sm:hidden inline-flex items-center px-3 py-1.5 rounded-full bg-light-surface border border-light-outline-variant text-rojo-cta text-xs font-bold tabular-nums whitespace-nowrap">
                BCV: Bs. {{ number_format((float) $bcvRate, 2) }} / USD
            </span>
            <span class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold whitespace-nowrap">
                <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                {{ now()->translatedFormat('F Y') }}
            </span>
        </div>
    </div>

    <!-- KPIs Financieros (Figma 10e) -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 items-stretch">
        <article class="min-w-0 bg-success text-on-success rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider opacity-90">Total recibido</span>
            <span class="font-display text-2xl sm:text-3xl lg:text-4xl font-extrabold text-blanco tabular-nums break-words leading-tight">${{ number_format($totalRev, 2) }}</span>
            <span class="text-xs opacity-90 tabular-nums leading-snug break-words">{{ $tripMetrics['completed_trips'] ?? 0 }} viajes concluidos • Bs. {{ number_format((float) ($tripMetrics['total_revenue_ves'] ?? 0), 2) }}</span>
        </article>

        <article class="min-w-0 bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <span class="text-[13px] font-semibold text-light-on-surface-variant">Pago Móvil (est.)</span>
            <span class="font-display text-2xl sm:text-3xl lg:text-4xl font-extrabold text-azul-caribe tabular-nums break-words leading-tight">${{ number_format($pmAmt, 2) }}</span>
            <span class="text-xs font-semibold text-success leading-snug break-words">51.5% del volumen</span>
        </article>

        <article class="min-w-0 bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <span class="text-[13px] font-semibold text-light-on-surface-variant">USDT (Binance Pay)</span>
            <span class="font-display text-2xl sm:text-3xl lg:text-4xl font-extrabold text-azul-caribe tabular-nums break-words leading-tight">${{ number_format($usdtAmt, 2) }}</span>
            <span class="text-xs font-semibold text-azul-caribe leading-snug break-words">30.4% del volumen</span>
        </article>

        <article class="min-w-0 bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-2">
            <span class="text-[13px] font-semibold text-light-on-surface-variant">Billete físico (USD)</span>
            <span class="font-display text-2xl sm:text-3xl lg:text-4xl font-extrabold text-azul-caribe tabular-nums break-words leading-tight">${{ number_format($cashAmt, 2) }}</span>
            <span class="text-xs text-light-on-surface-variant leading-snug break-words">18.1% del volumen</span>
        </article>
    </section>

    <!-- Desglose 2 columnas (Figma 10e + Ranking real Python) -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">
        <article class="min-w-0 lg:col-span-6 bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
                <h2 class="font-title font-bold text-base text-azul-caribe leading-snug">Distribución por Método de Pago</h2>
                <span class="text-xs font-semibold text-light-on-surface-variant tabular-nums whitespace-nowrap">Tasa BCV Bs. {{ number_format((float) $bcvRate, 2) }}</span>
            </header>

            <div class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-semibold text-azul-caribe">
                        <span>Pago Móvil (Bs.)</span>
                        <span class="tabular-nums whitespace-nowrap">${{ number_format($pmAmt, 2) }} • 51.5%</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-light-surface-ivory overflow-hidden border border-light-outline-variant">
                        <div class="h-full bg-rojo-cta rounded-full" style="width: 51.5%;"></div>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-semibold text-azul-caribe">
                        <span>USDT</span>
                        <span class="tabular-nums whitespace-nowrap">${{ number_format($usdtAmt, 2) }} • 30.4%</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-light-surface-ivory overflow-hidden border border-light-outline-variant">
                        <div class="h-full bg-success rounded-full" style="width: 30.4%;"></div>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-semibold text-azul-caribe">
                        <span>Billete físico (USD)</span>
                        <span class="tabular-nums whitespace-nowrap">${{ number_format($cashAmt, 2) }} • 18.1%</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-light-surface-ivory overflow-hidden border border-light-outline-variant">
                        <div class="h-full bg-amarillo-sol rounded-full" style="width: 18.1%;"></div>
                    </div>
                </div>
            </div>

            <div class="mt-auto pt-3 border-t border-light-outline-variant grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                <div class="min-w-0 p-3 sm:p-2.5 rounded-xl bg-light-surface-ivory flex sm:flex-col items-center justify-between sm:justify-center gap-1 text-left sm:text-center">
                    <p class="text-light-on-surface-variant">Dist. prom.</p>
                    <p class="font-bold text-azul-caribe tabular-nums">{{ number_format((float) ($tripMetrics['avg_distance_km'] ?? 0), 2) }} km</p>
                </div>
                <div class="min-w-0 p-3 sm:p-2.5 rounded-xl bg-light-surface-ivory flex sm:flex-col items-center justify-between sm:justify-center gap-1 text-left sm:text-center">
                    <p class="text-light-on-surface-variant">Tarifa prom.</p>
                    <p class="font-bold text-azul-caribe tabular-nums">${{ number_format((float) ($tripMetrics['avg_fare_usd'] ?? 0), 2) }}</p>
                </div>
                <div class="min-w-0 p-3 sm:p-2.5 rounded-xl bg-amarillo-soft flex sm:flex-col items-center justify-between sm:justify-center gap-1 text-left sm:text-center">
                    <p class="text-error">Alertas GPS</p>
                    <p class="font-bold text-error tabular-nums">{{ $alertMetrics['total_alerts'] ?? 0 }}</p>
                </div>
            </div>
        </article>

        <article class="min-w-0 lg:col-span-6 bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
                <h2 class="font-title font-bold text-base text-azul-caribe leading-snug">Ranking de Conductores (Python Analytics)</h2>
                <span class="text-xs text-light-on-surface-variant shrink-0">Top {{ count($ranking) }}</span>
            </header>

            <!-- Vista móvil en tarjetas (evita que las columnas se monten en teléfonos) -->
            <div class="md:hidden flex flex-col gap-2.5">
                @forelse ($ranking as $idx => $rk)
                    <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-semibold text-sm text-azul-caribe break-words min-w-0">#{{ $idx + 1 }} {{ $rk['full_name'] }}</span>
                            <span class="font-bold text-sm text-azul-caribe tabular-nums shrink-0">${{ number_format((float) $rk['total_earnings_usd'], 2) }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs pt-1.5 border-t border-light-outline-variant/70">
                            <span class="text-light-on-surface-variant tabular-nums">Viajes: <strong class="text-azul-caribe">{{ $rk['completed_trips'] }}</strong></span>
                            <span class="text-on-warning font-semibold tabular-nums">Rating: {{ number_format((float) $rk['rating_avg'], 2) }} ★</span>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-light-on-surface-variant">Sin datos de ranking aún.</p>
                @endforelse
            </div>

            <!-- Vista escritorio/tablet en tabla -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full min-w-[460px] text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-light-outline-variant text-light-on-surface-variant text-xs uppercase">
                            <th class="py-2 pr-2 font-semibold">Conductor</th>
                            <th class="py-2 px-2 font-semibold">Viajes</th>
                            <th class="py-2 px-2 font-semibold">Rating</th>
                            <th class="py-2 pl-2 text-right font-semibold">Ingresos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-light-outline-variant">
                        @forelse ($ranking as $idx => $rk)
                            <tr>
                                <td class="py-3 pr-2 font-semibold text-azul-caribe">#{{ $idx + 1 }} {{ $rk['full_name'] }}</td>
                                <td class="py-3 px-2 tabular-nums whitespace-nowrap">{{ $rk['completed_trips'] }}</td>
                                <td class="py-3 px-2 tabular-nums text-on-warning font-semibold whitespace-nowrap">{{ number_format((float) $rk['rating_avg'], 2) }} ★</td>
                                <td class="py-3 pl-2 text-right font-bold text-azul-caribe tabular-nums whitespace-nowrap">${{ number_format((float) $rk['total_earnings_usd'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-light-on-surface-variant">Sin datos de ranking aún.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
</div>
@endsection
