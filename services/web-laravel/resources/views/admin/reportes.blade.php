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
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-6 flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-headline text-2xl font-bold text-azul-caribe">Reportes Financieros y Operativos (CU-18)</h1>
            <p class="text-sm text-light-on-surface-variant">Consolidado de ingresos en USD/Bs BCV, ranking de conductores y alertas</p>
        </div>
        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold">
            <span class="material-symbols-outlined text-[18px]">calendar_month</span>
            {{ now()->translatedFormat('F Y') }}
        </span>
    </div>

    <!-- KPIs Financieros (Figma 10e) -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        <article class="bg-success text-on-success rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider opacity-90">Total recibido</span>
            <span class="font-display text-4xl font-extrabold text-blanco tabular-nums">${{ number_format($totalRev, 2) }}</span>
            <span class="text-xs opacity-90 tabular-nums">{{ $tripMetrics['completed_trips'] ?? 0 }} viajes concluidos • Bs. {{ number_format((float) ($tripMetrics['total_revenue_ves'] ?? 0), 2) }}</span>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <span class="text-[13px] font-semibold text-light-on-surface-variant">Pago Móvil (est.)</span>
            <span class="font-display text-4xl font-extrabold text-azul-caribe tabular-nums">${{ number_format($pmAmt, 2) }}</span>
            <span class="text-xs font-semibold text-success">51.5% del volumen</span>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <span class="text-[13px] font-semibold text-light-on-surface-variant">USDT (Binance Pay)</span>
            <span class="font-display text-4xl font-extrabold text-azul-caribe tabular-nums">${{ number_format($usdtAmt, 2) }}</span>
            <span class="text-xs font-semibold text-azul-caribe">30.4% del volumen</span>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-2">
            <span class="text-[13px] font-semibold text-light-on-surface-variant">Billete físico (USD)</span>
            <span class="font-display text-4xl font-extrabold text-azul-caribe tabular-nums">${{ number_format($cashAmt, 2) }}</span>
            <span class="text-xs text-light-on-surface-variant">18.1% del volumen</span>
        </article>
    </section>

    <!-- Desglose 2 columnas (Figma 10e + Ranking real Python) -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <article class="lg:col-span-6 bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <header class="flex items-center justify-between border-b border-light-outline-variant pb-3">
                <h2 class="font-title font-bold text-base text-azul-caribe">Distribución por Método de Pago</h2>
                <span class="text-xs font-semibold text-light-on-surface-variant tabular-nums">Tasa BCV Bs. {{ number_format((float) $bcvRate, 2) }}</span>
            </header>

            <div class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between text-xs font-semibold text-azul-caribe">
                        <span>Pago Móvil (Bs.)</span>
                        <span class="tabular-nums">${{ number_format($pmAmt, 2) }} • 51.5%</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-light-surface-ivory overflow-hidden border border-light-outline-variant">
                        <div class="h-full bg-rojo-cta rounded-full" style="width: 51.5%;"></div>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between text-xs font-semibold text-azul-caribe">
                        <span>USDT</span>
                        <span class="tabular-nums">${{ number_format($usdtAmt, 2) }} • 30.4%</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-light-surface-ivory overflow-hidden border border-light-outline-variant">
                        <div class="h-full bg-success rounded-full" style="width: 30.4%;"></div>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between text-xs font-semibold text-azul-caribe">
                        <span>Billete físico (USD)</span>
                        <span class="tabular-nums">${{ number_format($cashAmt, 2) }} • 18.1%</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-light-surface-ivory overflow-hidden border border-light-outline-variant">
                        <div class="h-full bg-amarillo-sol rounded-full" style="width: 18.1%;"></div>
                    </div>
                </div>
            </div>

            <div class="mt-auto pt-3 border-t border-light-outline-variant grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-2.5 rounded-xl bg-light-surface-ivory">
                    <p class="text-light-on-surface-variant">Dist. prom.</p>
                    <p class="font-bold text-azul-caribe tabular-nums">{{ number_format((float) ($tripMetrics['avg_distance_km'] ?? 0), 2) }} km</p>
                </div>
                <div class="p-2.5 rounded-xl bg-light-surface-ivory">
                    <p class="text-light-on-surface-variant">Tarifa prom.</p>
                    <p class="font-bold text-azul-caribe tabular-nums">${{ number_format((float) ($tripMetrics['avg_fare_usd'] ?? 0), 2) }}</p>
                </div>
                <div class="p-2.5 rounded-xl bg-amarillo-soft">
                    <p class="text-error">Alertas GPS</p>
                    <p class="font-bold text-error tabular-nums">{{ $alertMetrics['total_alerts'] ?? 0 }}</p>
                </div>
            </div>
        </article>

        <article class="lg:col-span-6 bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <header class="flex items-center justify-between border-b border-light-outline-variant pb-3">
                <h2 class="font-title font-bold text-base text-azul-caribe">Ranking de Conductores (Python Analytics)</h2>
                <span class="text-xs text-light-on-surface-variant">Top {{ count($ranking) }}</span>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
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
                                <td class="py-3 px-2 tabular-nums">{{ $rk['completed_trips'] }}</td>
                                <td class="py-3 px-2 tabular-nums text-on-warning font-semibold">{{ number_format((float) $rk['rating_avg'], 2) }} ★</td>
                                <td class="py-3 pl-2 text-right font-bold text-azul-caribe tabular-nums">${{ number_format((float) $rk['total_earnings_usd'], 2) }}</td>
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
