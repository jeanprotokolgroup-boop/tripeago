@extends('layouts.app')
@section('title', 'TripeaGo Admin — Tasa de Cálculo y Tarifas')

@section('header-extra')
    <span id="header-bcv" class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-full bg-light-surface text-rojo-cta text-xs font-bold tabular-nums">
        BCV: Bs. {{ number_format((float) ($bcvRate ?? 47.0), 2, ',', '.') }}
    </span>
@endsection

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-3 sm:px-4 lg:px-6 py-4 sm:py-6 flex flex-col gap-4 sm:gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-azul-caribe leading-tight">Tasa de Cálculo y Tarifas</h1>
            <p class="text-xs sm:text-sm text-light-on-surface-variant mt-0.5">Configura la tarifa mínima base y el cobro por kilómetros y metros recorridos</p>
        </div>

        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-aqua-soft text-aqua-deep text-[13px] font-semibold">
            <span class="material-symbols-outlined text-[18px]">calculate</span>
            <span id="active-cat-badge">TripeaGo Auto activa</span>
        </span>
    </div>

    <!-- KPIs de tasa vigente (Figma 10g._admin_tarifas) -->
    <section aria-label="Resumen de tarifa vigente" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-sm flex flex-col gap-1">
            <span class="text-[11px] font-semibold text-light-on-surface-variant uppercase">Tarifa mínima base</span>
            <span id="kpi-minima" class="font-headline text-2xl font-bold text-azul-caribe tabular-nums">$2.00</span>
            <span id="kpi-minima-dist" class="text-[11px] text-light-on-surface-variant tabular-nums">Incluye primeros 1,000 m (1.0 km)</span>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-sm flex flex-col gap-1">
            <span class="text-[11px] font-semibold text-light-on-surface-variant uppercase">Precio por kilómetro</span>
            <span id="kpi-km" class="font-headline text-2xl font-bold text-azul-caribe tabular-nums">$0.85 / km</span>
            <span class="text-[11px] text-light-on-surface-variant">Aplicado tras distancia base</span>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-sm flex flex-col gap-1">
            <span class="text-[11px] font-semibold text-light-on-surface-variant uppercase">Precio por metro</span>
            <span id="kpi-metro" class="font-headline text-2xl font-bold text-aqua-deep tabular-nums">$0.00085 / m</span>
            <span id="kpi-100m" class="text-[11px] text-light-on-surface-variant tabular-nums">Equivale a $0.085 cada 100 m</span>
        </article>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Columna izquierda: Parámetros de cálculo + Creación de Nave -->
        <div class="lg:col-span-6 flex flex-col gap-6">
            <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-sm flex flex-col gap-4">
                <header class="flex items-center gap-2 border-b border-light-outline-variant pb-2">
                    <span class="material-symbols-outlined text-[22px] text-azul-caribe">tune</span>
                    <h2 class="font-headline text-base font-bold text-azul-caribe uppercase tracking-wide">Parámetros de Cálculo</h2>
                </header>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Categoría de nave</span>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px] pointer-events-none">directions_car</span>
                        <select id="cat-select"
                                class="w-full pl-11 pr-10 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-[13px] font-semibold text-azul-caribe focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                        </select>
                    </div>
                </label>

                <form id="tarifa-form" class="flex flex-col gap-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="flex flex-col gap-1.5">
                            <span class="text-[13px] font-semibold text-azul-caribe">Tarifa mínima (USD)</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">attach_money</span>
                                <input id="inp-minima" type="number" step="0.05" min="0.50" value="2.00"
                                       class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                            </div>
                        </label>

                        <label class="flex flex-col gap-1.5">
                            <span class="text-[13px] font-semibold text-azul-caribe">Distancia base incluida (metros)</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">straighten</span>
                                <input id="inp-base-m" type="number" step="100" min="0" value="1000"
                                       class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                            </div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="flex flex-col gap-1.5">
                            <span class="text-[13px] font-semibold text-azul-caribe">Precio por kilómetro (USD / km)</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">route</span>
                                <input id="inp-km" type="number" step="0.05" min="0.10" value="0.85"
                                       class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                            </div>
                        </label>

                        <label class="flex flex-col gap-1.5">
                            <span class="text-[13px] font-semibold text-azul-caribe">Precio por metro (USD / m)</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">square_foot</span>
                                <input id="inp-metro" type="number" step="0.00005" min="0.00005" value="0.00085"
                                       class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                            </div>
                        </label>
                    </div>

                    <!-- Recargos por horario y días -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <label class="flex flex-col gap-1.5">
                            <span class="text-[11px] font-semibold text-azul-caribe">% después de 8:00 p.m.</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-[18px]">percent</span>
                                <input id="inp-recargo-8pm" type="number" step="1" min="0" max="200" value="15"
                                       class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                            </div>
                        </label>

                        <label class="flex flex-col gap-1.5">
                            <span class="text-[11px] font-semibold text-azul-caribe">% de 11:00 p.m. a 5:00 a.m.</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-[18px]">percent</span>
                                <input id="inp-recargo-11pm" type="number" step="1" min="0" max="200" value="25"
                                       class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                            </div>
                        </label>

                        <label class="flex flex-col gap-1.5">
                            <span class="text-[11px] font-semibold text-azul-caribe">% feriados y fines de semana</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-[18px]">percent</span>
                                <input id="inp-recargo-feriado" type="number" step="1" min="0" max="200" value="20"
                                       class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                            </div>
                        </label>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <button id="btn-guardar-tarifa" type="submit"
                                class="inline-flex items-center justify-center gap-2 px-6 py-3 min-h-[48px] rounded-full bg-rojo-cta text-blanco font-semibold text-[15px] shadow-sm hover:bg-rojo-gotrip active:scale-[0.98] transition cursor-pointer">
                            <span class="material-symbols-outlined text-[20px]">save</span>
                            <span>Guardar Tasa y Tarifas</span>
                        </button>
                        <span id="tarifa-feedback" class="text-[13px] font-semibold text-success hidden">Tarifas guardadas correctamente</span>
                    </div>
                </form>
            </section>

            <!-- Bloque Creación de Nave -->
            <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-sm flex flex-col gap-4">
                <header class="flex items-center gap-2 border-b border-light-outline-variant pb-2">
                    <span class="material-symbols-outlined text-[22px] text-rojo-cta">add_circle</span>
                    <h2 class="font-headline text-base font-bold text-azul-caribe uppercase tracking-wide">Creación de Nave</h2>
                </header>

                <form id="nueva-nave-form" class="flex flex-col gap-4">
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">Nombre de la nueva nave</span>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">directions_car</span>
                            <input id="new-nave-name" type="text" required placeholder="Ej. TripeaGo Camioneta"
                                   class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                        </div>
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">Descripción de la nave</span>
                        <textarea id="new-nave-desc" rows="3"
                                  placeholder="Ej. Camioneta espaciosa con aire acondicionado para hasta 4 pasajeros y equipaje."
                                  class="w-full px-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none resize-y"></textarea>
                    </label>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <button id="btn-crear-nave" type="submit"
                                class="inline-flex items-center justify-center gap-2 px-6 py-3 min-h-[48px] rounded-full bg-azul-caribe text-blanco font-semibold text-[15px] shadow-sm hover:bg-aqua-deep active:scale-[0.98] transition cursor-pointer">
                            <span class="material-symbols-outlined text-[20px]">add</span>
                            <span>Crear Nave Nueva</span>
                        </button>
                        <span id="nueva-nave-feedback" class="text-[13px] font-semibold text-success hidden">Nave agregada a la lista</span>
                    </div>
                </form>
            </section>
        </div>

        <!-- Columna derecha: Simulador en vivo + Tabla de categorías -->
        <div class="lg:col-span-6 flex flex-col gap-6">
            <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-sm flex flex-col gap-4">
                <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="material-symbols-outlined text-[22px] text-rojo-cta shrink-0">speed</span>
                        <h2 class="font-headline text-base font-bold text-azul-caribe uppercase tracking-wide">Simulador por Km y Metros</h2>
                    </div>
                    <span id="sim-total-m" class="px-3 py-1 rounded-full bg-aqua-soft text-aqua-deep text-[11px] font-bold tabular-nums shrink-0">4,800 m totales</span>
                </header>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">Kilómetros recorridos</span>
                        <input id="sim-km" type="number" min="0" step="1" value="4"
                               class="w-full px-4 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">Metros adicionales</span>
                        <input id="sim-m" type="number" min="0" max="999" step="50" value="800"
                               class="w-full px-4 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                    </label>
                </div>

                <div class="p-4 rounded-xl bg-aqua-tint border border-aqua-splash flex flex-col gap-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <span class="text-light-on-surface">Tarifa mínima base</span>
                        <span id="sim-desglose-base" class="font-semibold text-azul-caribe tabular-nums whitespace-nowrap">$2.00</span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <span id="sim-extra-label" class="text-light-on-surface break-words">Excedente (3,800 m × $0.00085/m)</span>
                        <span id="sim-desglose-extra" class="font-semibold text-azul-caribe tabular-nums whitespace-nowrap">$3.23</span>
                    </div>
                    <div class="pt-2 border-t border-aqua-splash flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold text-aqua-deep">Total estimado a cobrar</p>
                            <p id="sim-total-bs" class="text-[11px] text-light-on-surface-variant tabular-nums">Equivalente: Bs. 245,81</p>
                        </div>
                        <span id="sim-total-usd" class="font-headline text-2xl font-bold text-rojo-cta tabular-nums whitespace-nowrap">$5.23</span>
                    </div>
                </div>
            </section>

            <!-- Tabla resumen por categoría -->
            <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-sm flex flex-col gap-4">
                <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-2">
                    <h2 class="font-headline text-base font-bold text-azul-caribe uppercase tracking-wide">Tarifas Activas por Categoría</h2>
                </header>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[380px] text-left border-collapse">
                        <thead>
                            <tr class="border-b border-light-outline-variant text-[11px] font-semibold text-light-on-surface-variant uppercase">
                                <th class="py-2 pr-3 whitespace-nowrap">Categoría</th>
                                <th class="py-2 px-3 whitespace-nowrap">Mínima</th>
                                <th class="hidden sm:table-cell py-2 px-3 whitespace-nowrap">Base (m)</th>
                                <th class="py-2 px-3 whitespace-nowrap">$/km</th>
                                <th class="py-2 pl-3 whitespace-nowrap">$/metro</th>
                            </tr>
                        </thead>
                        <tbody id="tarifas-table-body" class="divide-y divide-light-outline-variant text-sm"></tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const SAVE_URL = "{{ route('admin.tarifas.save') }}";
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
    const BCV_RATE = Number(@json((float) ($bcvRate ?? 47.0)));
    const INITIAL_CATEGORIES = @json($categories ?? []);

    const DEFAULT_PRESETS = {
        moto: { name: 'Moto Al Tiro', desc: 'Moto ágil para traslados rápidos en ciudad.', minima: 1.20, base_m: 1000, km: 0.55, metro: 0.00055, recargo_8pm: 15, recargo_11pm: 25, recargo_feriado: 20 },
        standard: { name: 'TripeaGo Auto', desc: 'Vehículo compacto con aire acondicionado para uso diario.', minima: 2.00, base_m: 1000, km: 0.85, metro: 0.00085, recargo_8pm: 15, recargo_11pm: 25, recargo_feriado: 20 },
        comfort: { name: 'Full Equipo', desc: 'Vehículo amplio y confortable para viajes ejecutivos o con equipaje.', minima: 3.00, base_m: 1200, km: 1.15, metro: 0.00115, recargo_8pm: 15, recargo_11pm: 25, recargo_feriado: 20 },
    };

    const presets = (INITIAL_CATEGORIES && Object.keys(INITIAL_CATEGORIES).length)
        ? INITIAL_CATEGORIES
        : DEFAULT_PRESETS;

    let activeCat = presets.standard ? 'standard' : Object.keys(presets)[0];

    const catSelect = document.getElementById('cat-select');
    const inpMinima = document.getElementById('inp-minima');
    const inpBaseM = document.getElementById('inp-base-m');
    const inpKm = document.getElementById('inp-km');
    const inpMetro = document.getElementById('inp-metro');
    const inpRecargo8pm = document.getElementById('inp-recargo-8pm');
    const inpRecargo11pm = document.getElementById('inp-recargo-11pm');
    const inpRecargoFeriado = document.getElementById('inp-recargo-feriado');
    const simKm = document.getElementById('sim-km');
    const simM = document.getElementById('sim-m');

    function populateSelect() {
        catSelect.innerHTML = Object.keys(presets).map(k => {
            const sel = k === activeCat ? ' selected' : '';
            return `<option value="${k}"${sel}>${presets[k].name}</option>`;
        }).join('');
    }

    function updateCalculations() {
        const minima = parseFloat(inpMinima.value) || 0;
        const baseM = parseFloat(inpBaseM.value) || 0;
        const kmRate = parseFloat(inpKm.value) || 0;
        const metroRate = parseFloat(inpMetro.value) || 0;

        document.getElementById('kpi-minima').textContent = '$' + minima.toFixed(2);
        document.getElementById('kpi-minima-dist').textContent = 'Incluye primeros ' + Math.round(baseM).toLocaleString('en-US') + ' m (' + (baseM / 1000).toFixed(1) + ' km)';
        document.getElementById('kpi-km').textContent = '$' + kmRate.toFixed(2) + ' / km';
        document.getElementById('kpi-metro').textContent = '$' + metroRate.toFixed(5) + ' / m';
        document.getElementById('kpi-100m').textContent = 'Equivale a $' + (metroRate * 100).toFixed(3) + ' cada 100 m';

        const distM = ((parseFloat(simKm.value) || 0) * 1000) + (parseFloat(simM.value) || 0);
        const extraM = Math.max(0, distM - baseM);
        const extraCost = extraM * metroRate;
        const totalUsd = minima + extraCost;
        const totalBs = totalUsd * BCV_RATE;

        document.getElementById('sim-total-m').textContent = Math.round(distM).toLocaleString('en-US') + ' m totales';
        document.getElementById('sim-desglose-base').textContent = '$' + minima.toFixed(2);
        document.getElementById('sim-extra-label').textContent = 'Excedente (' + Math.round(extraM).toLocaleString('en-US') + ' m × $' + metroRate.toFixed(5) + '/m)';
        document.getElementById('sim-desglose-extra').textContent = '$' + extraCost.toFixed(2);
        document.getElementById('sim-total-usd').textContent = '$' + totalUsd.toFixed(2);
        document.getElementById('sim-total-bs').textContent = 'Equivalente: Bs. ' + totalBs.toFixed(2).replace('.', ',');
    }

    function renderTable() {
        const tbody = document.getElementById('tarifas-table-body');
        tbody.innerHTML = Object.keys(presets).map(k => {
            const item = presets[k];
            const rowClass = k === activeCat ? 'bg-aqua-tint' : '';
            const baseVal = Number(item.base_m ?? item.baseM ?? 1000);
            return `<tr class="${rowClass} cursor-pointer hover:bg-aqua-tint/60" onclick="window.__selectTariffCat('${k}')">
                <td class="py-3 pr-3 font-semibold text-azul-caribe whitespace-nowrap">${item.name}</td>
                <td class="py-3 px-3 text-light-on-surface tabular-nums whitespace-nowrap">$${Number(item.minima).toFixed(2)}</td>
                <td class="hidden sm:table-cell py-3 px-3 text-light-on-surface tabular-nums whitespace-nowrap">${Math.round(baseVal).toLocaleString('en-US')} m</td>
                <td class="py-3 px-3 text-light-on-surface tabular-nums whitespace-nowrap">$${Number(item.km).toFixed(2)}</td>
                <td class="py-3 pl-3 text-light-on-surface tabular-nums whitespace-nowrap">$${Number(item.metro).toFixed(5)}</td>
            </tr>`;
        }).join('');
    }

    function selectCategory(key) {
        activeCat = key;
        const p = presets[activeCat];
        if (!p) return;
        catSelect.value = key;
        inpMinima.value = Number(p.minima).toFixed(2);
        inpBaseM.value = Number(p.base_m ?? p.baseM ?? 1000);
        inpKm.value = Number(p.km).toFixed(2);
        inpMetro.value = Number(p.metro).toFixed(5);
        inpRecargo8pm.value = Number(p.recargo_8pm ?? 15);
        inpRecargo11pm.value = Number(p.recargo_11pm ?? 25);
        inpRecargoFeriado.value = Number(p.recargo_feriado ?? 20);
        document.getElementById('active-cat-badge').textContent = p.name + ' activa';
        renderTable();
        updateCalculations();
    }
    window.__selectTariffCat = selectCategory;

    async function persistTariff(payload, feedbackEl, successText) {
        try {
            const resp = await fetch(SAVE_URL, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify(payload),
            });
            const data = await resp.json();
            if (!resp.ok) {
                feedbackEl.textContent = data.error || data.detail || 'Error guardando tarifas';
                feedbackEl.classList.remove('hidden', 'text-success');
                feedbackEl.classList.add('text-error');
                return false;
            }
            if (data.categories) {
                Object.assign(presets, data.categories);
            }
            feedbackEl.textContent = successText;
            feedbackEl.classList.remove('hidden', 'text-error');
            feedbackEl.classList.add('text-success');
            return true;
        } catch {
            feedbackEl.textContent = 'No se pudo conectar al motor de tarifas';
            feedbackEl.classList.remove('hidden', 'text-success');
            feedbackEl.classList.add('text-error');
            return false;
        }
    }

    inpKm.addEventListener('input', function () {
        const val = parseFloat(inpKm.value) || 0;
        inpMetro.value = (val / 1000).toFixed(5);
        updateCalculations();
    });

    inpMetro.addEventListener('input', function () {
        const val = parseFloat(inpMetro.value) || 0;
        inpKm.value = (val * 1000).toFixed(2);
        updateCalculations();
    });

    [inpMinima, inpBaseM, simKm, simM].forEach(el => {
        if (el) el.addEventListener('input', updateCalculations);
    });

    catSelect.addEventListener('change', () => selectCategory(catSelect.value));

    document.getElementById('tarifa-form').addEventListener('submit', async function (e) {
        e.preventDefault();
        const cur = presets[activeCat];
        const payload = {
            code: activeCat,
            name: cur.name,
            desc: cur.desc || '',
            minima: parseFloat(inpMinima.value) || 2.0,
            base_m: parseInt(inpBaseM.value, 10) || 1000,
            km: parseFloat(inpKm.value) || 0.85,
            metro: parseFloat(inpMetro.value) || 0.00085,
            recargo_8pm: parseFloat(inpRecargo8pm.value) || 0,
            recargo_11pm: parseFloat(inpRecargo11pm.value) || 0,
            recargo_feriado: parseFloat(inpRecargoFeriado.value) || 0,
        };
        const fb = document.getElementById('tarifa-feedback');
        const ok = await persistTariff(payload, fb, `Tarifas guardadas para ${cur.name}`);
        if (ok) {
            renderTable();
            updateCalculations();
        }
    });

    document.getElementById('nueva-nave-form').addEventListener('submit', async function (e) {
        e.preventDefault();
        const nameInput = document.getElementById('new-nave-name');
        const descInput = document.getElementById('new-nave-desc');
        const name = (nameInput.value || '').trim();
        const desc = (descInput.value || '').trim();
        if (!name) { nameInput.focus(); return; }

        const slug = 'nave_' + name.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '').slice(0, 24);
        const payload = {
            code: slug || ('nave_' + Date.now()),
            name,
            desc,
            minima: 2.50,
            base_m: 1000,
            km: 1.00,
            metro: 0.00100,
            recargo_8pm: 15,
            recargo_11pm: 25,
            recargo_feriado: 20,
        };
        const fb = document.getElementById('nueva-nave-feedback');
        const ok = await persistTariff(payload, fb, `Nave "${name}" agregada y guardada`);
        if (ok) {
            nameInput.value = '';
            descInput.value = '';
            activeCat = payload.code;
            populateSelect();
            selectCategory(activeCat);
        }
    });

    populateSelect();
    selectCategory(activeCat);
})();
</script>
@endpush
