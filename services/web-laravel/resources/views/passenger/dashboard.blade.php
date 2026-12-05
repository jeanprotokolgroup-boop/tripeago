@extends('layouts.app')
@section('title', 'TripeaGo — ¿Pa\' dónde vamos, mi pana?')

@section('header-extra')
    <span class="hidden sm:inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-aqua-soft text-aqua-deep text-[11px] font-bold tabular-nums">
        <span class="material-symbols-outlined text-[15px]">bolt</span>
        <span>BCV: Bs. {{ number_format($bcvRate, 2) }}</span>
    </span>
@endsection

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-5 pb-24 lg:pb-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
    <!-- Columna izquierda (Figma 1._inicio_pedir_carrerita + 2._selecci_n_de_nave) -->
    <section class="lg:col-span-5 bg-light-surface rounded-3xl border border-light-outline-variant shadow-sm p-5 lg:p-6 flex flex-col justify-between gap-5">
        <div class="flex flex-col gap-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h1 class="font-headline text-2xl font-bold text-azul-caribe">¿Pa' dónde vamos, mi pana?</h1>
                    <p class="text-sm text-light-on-surface-variant">Tu carrerita ahí mismito, sin rollos ni espera.</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-amarillo-sol text-on-warning text-[11px] font-bold whitespace-nowrap">Tarifa fija</span>
            </div>

            <form id="trip-form" method="POST" action="{{ route('passenger.trips.store') }}" class="flex flex-col gap-4">
                @csrf

                <!-- Punto de recogida actual (Figma aqua-tint box) -->
                <div class="flex flex-col gap-2 px-3.5 py-3 rounded-xl bg-aqua-tint border border-aqua-splash">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-azul-caribe text-[20px]">radio_button_checked</span>
                        <div class="flex-1 min-w-0">
                            <p class="text-[11px] font-semibold text-aqua-deep">¿Dónde te buscamos?</p>
                            <input id="origin_address" name="origin_address" type="text" required
                                   value="{{ old('origin_address', 'C.C. Orinokia Mall, Alta Vista, Puerto Ordaz') }}"
                                   class="w-full bg-transparent text-sm font-medium text-light-on-surface focus:outline-none">
                        </div>
                        <button type="button" onclick="setPickMode('origin')"
                                class="text-[13px] font-semibold text-azul-caribe px-2.5 py-1 rounded-lg hover:bg-aqua-soft shrink-0 cursor-pointer">
                            Cambiar
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input id="origin_lat" name="origin_lat" type="number" step="0.000001" required value="{{ old('origin_lat', 8.2974) }}"
                               class="rounded-lg bg-white/80 border border-aqua-splash/60 px-2.5 py-1 text-[11px] tabular-nums">
                        <input id="origin_lng" name="origin_lng" type="number" step="0.000001" required value="{{ old('origin_lng', -62.7421) }}"
                               class="rounded-lg bg-white/80 border border-aqua-splash/60 px-2.5 py-1 text-[11px] tabular-nums">
                    </div>
                </div>

                <!-- Campo ¿Pa' dónde agarrás? -->
                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[13px] font-semibold text-azul-caribe">Pa' donde vamos</span>
                        <button type="button" onclick="setPickMode('destination')" class="text-[11px] font-semibold text-rojo-cta hover:underline cursor-pointer">
                            Marcar destino en mapa
                        </button>
                    </div>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-rojo-gotrip text-[22px]">location_on</span>
                        <input id="destination_address" name="destination_address" type="text" required
                               placeholder="¿Pa' dónde agarrás?" value="{{ old('destination_address', 'Aeropuerto Manuel Carlos Piar, Puerto Ordaz') }}"
                               class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-base text-light-on-surface focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input id="destination_lat" name="destination_lat" type="number" step="0.000001" required value="{{ old('destination_lat', 8.2885) }}"
                               class="rounded-lg bg-light-surface-ivory border border-light-outline-variant px-2.5 py-1 text-[11px] tabular-nums">
                        <input id="destination_lng" name="destination_lng" type="number" step="0.000001" required value="{{ old('destination_lng', -62.7604) }}"
                               class="rounded-lg bg-light-surface-ivory border border-light-outline-variant px-2.5 py-1 text-[11px] tabular-nums">
                    </div>
                </div>

                <!-- Destinos frecuentes (Alta Vista, Puerto Ordaz, Edo. Bolívar) -->
                <div class="flex flex-col gap-1.5">
                    <span class="text-[11px] font-semibold text-light-on-surface-variant">Destinos frecuentes en Ciudad Guayana</span>
                    <div class="flex items-center gap-2 overflow-x-auto lg:flex-wrap pb-1 lg:pb-0">
                        <button type="button" onclick="applyPreset('C.C. Orinokia Mall, Alta Vista', 8.2974, -62.7421, 'Los Olivos / Villa Colombia, Puerto Ordaz', 8.2869, -62.7495)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface-ivory border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shrink-0 hover:bg-aqua-tint cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">home</span>
                            <span>Pa' la casa</span>
                        </button>
                        <button type="button" onclick="applyPreset('C.C. Orinokia Mall, Alta Vista', 8.2974, -62.7421, 'Unare II, Paseo Caroní, Puerto Ordaz', 8.2795, -62.7712)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface-ivory border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shrink-0 hover:bg-aqua-tint cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">work</span>
                            <span>Unare II</span>
                        </button>
                        <button type="button" onclick="applyPreset('C.C. Orinokia Mall, Alta Vista', 8.2974, -62.7421, 'Aeropuerto Manuel Carlos Piar, Puerto Ordaz', 8.2885, -62.7604)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface-ivory border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shrink-0 hover:bg-aqua-tint cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">flight</span>
                            <span>Aeropuerto</span>
                        </button>
                        <button type="button" onclick="applyPreset('C.C. Orinokia Mall, Alta Vista', 8.2974, -62.7421, 'San Félix, Ciudad Guayana, Edo. Bolívar', 8.3746, -62.6486)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface-ivory border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shrink-0 hover:bg-aqua-tint cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">location_city</span>
                            <span>San Félix</span>
                        </button>
                    </div>
                </div>

                <!-- Selección de nave (Figma 2._selecci_n_de_nave) -->
                <div class="flex flex-col gap-2.5 pt-2 border-t border-light-outline-variant">
                    <div class="flex items-center justify-between">
                        <h2 class="font-headline text-lg font-bold text-azul-caribe">Elige tu nave</h2>
                        <div class="flex items-center gap-2">
                            <span id="quote-cache" class="px-2.5 py-0.5 rounded-full bg-aqua-soft text-aqua-deep text-[11px] font-bold">Cotizando...</span>
                            <button type="button" onclick="requestQuote()" class="text-xs font-semibold text-azul-caribe hover:underline cursor-pointer">Recotizar</button>
                        </div>
                    </div>

                    <div id="category-list" class="flex flex-col gap-2" role="radiogroup" aria-label="Opciones de nave"></div>
                </div>

                <input type="hidden" id="vehicle_category" name="vehicle_category" value="standard">

                <!-- Pago y Botón principal Figma -->
                <div class="flex flex-col gap-3 pt-3 border-t border-light-outline-variant">
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-1.5 text-light-on-surface font-semibold">
                            <span class="material-symbols-outlined text-azul-caribe text-[20px]">payments</span>
                            <span>Pago Móvil / Verdes / USDT</span>
                        </div>
                        <span id="quote-meta" class="font-semibold text-azul-caribe tabular-nums">-- km • -- min</span>
                    </div>

                    <button type="submit" id="submit-trip-btn"
                            class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 min-h-[52px] rounded-full bg-rojo-cta text-blanco font-semibold text-[15px] shadow-sm hover:bg-rojo-gotrip active:scale-[0.99] transition cursor-pointer">
                        <span class="material-symbols-outlined text-[22px]">local_taxi</span>
                        <span id="submit-trip-label">Pedir carrerita</span>
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- Columna derecha: Mapa Leaflet interactivo en marco Figma -->
    <section aria-label="Mapa interactivo de cobertura" class="lg:col-span-7 relative bg-aqua-tint rounded-3xl border border-light-outline-variant shadow-sm overflow-hidden min-h-[420px] lg:min-h-[680px]">
        <div id="passenger-map" class="w-full h-full min-h-[420px] lg:min-h-[680px]"></div>

        <!-- Badges flotantes fieles a Figma -->
        <div class="absolute top-4 left-14 z-[400] inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant shadow-sm pointer-events-none">
            <span class="w-2.5 h-2.5 rounded-full bg-success"></span>
            <span id="map-route-badge" class="text-xs font-semibold text-azul-caribe">Alta Vista, Puerto Ordaz • Edo. Bolívar</span>
        </div>

        <div class="absolute bottom-4 left-4 z-[400] inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant shadow-sm pointer-events-none">
            <span class="material-symbols-outlined text-[18px] text-rojo-cta">schedule</span>
            <span id="map-eta-badge" class="text-xs font-semibold text-azul-caribe tabular-nums">Calculando llegada...</span>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
let pickMode = 'destination';
const map = L.map('passenger-map').setView([8.2950, -62.7480], 15);
window.tripeagoAttachMapLayers(map, {
    onGeocode: (geo) => {
        const { lat, lng } = geo.center;
        const label = geo.name || `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
        if (pickMode === 'origin') {
            document.getElementById('origin_lat').value = lat.toFixed(6);
            document.getElementById('origin_lng').value = lng.toFixed(6);
            document.getElementById('origin_address').value = label;
            originMarker.setLatLng([lat, lng]).setPopupContent(`Origen: ${label}`);
            pickMode = 'destination';
        } else {
            document.getElementById('destination_lat').value = lat.toFixed(6);
            document.getElementById('destination_lng').value = lng.toFixed(6);
            document.getElementById('destination_address').value = label;
            destMarker.setLatLng([lat, lng]).setPopupContent(`Destino: ${label}`);
        }
        map.setView([lat, lng], 15);
        requestQuote();
    }
});

const originMarker = L.circleMarker([8.2974, -62.7421], { radius: 10, color: '#FFFFFF', weight: 3.5, fillColor: '#176078', fillOpacity: 1 }).addTo(map).bindPopup('Origen: Alta Vista, Puerto Ordaz');
const destMarker = L.circleMarker([8.2885, -62.7604], { radius: 11, color: '#FFFFFF', weight: 3.5, fillColor: '#E34245', fillOpacity: 1 }).addTo(map).bindPopup('Destino: Aeropuerto PZO');
let routeLine = L.polyline([[8.2974, -62.7421], [8.2885, -62.7604]], { color: '#00E5FF', weight: 6, opacity: 0.95 }).addTo(map);

function setPickMode(mode) {
    pickMode = mode;
    document.getElementById('map-route-badge').textContent = mode === 'origin'
        ? 'Haz clic en el mapa para fijar el ORIGEN'
        : 'Haz clic en el mapa para fijar el DESTINO';
}

map.on('click', (e) => {
    const { lat, lng } = e.latlng;
    if (pickMode === 'origin') {
        document.getElementById('origin_lat').value = lat.toFixed(6);
        document.getElementById('origin_lng').value = lng.toFixed(6);
        document.getElementById('origin_address').value = `Recogida (${lat.toFixed(4)}, ${lng.toFixed(4)})`;
        originMarker.setLatLng([lat, lng]);
        pickMode = 'destination';
    } else {
        document.getElementById('destination_lat').value = lat.toFixed(6);
        document.getElementById('destination_lng').value = lng.toFixed(6);
        document.getElementById('destination_address').value = `Destino (${lat.toFixed(4)}, ${lng.toFixed(4)})`;
        destMarker.setLatLng([lat, lng]);
    }
    requestQuote();
});

function applyPreset(oAddr, oLat, oLng, dAddr, dLat, dLng) {
    document.getElementById('origin_address').value = oAddr;
    document.getElementById('origin_lat').value = oLat;
    document.getElementById('origin_lng').value = oLng;
    document.getElementById('destination_address').value = dAddr;
    document.getElementById('destination_lat').value = dLat;
    document.getElementById('destination_lng').value = dLng;
    originMarker.setLatLng([oLat, oLng]);
    destMarker.setLatLng([dLat, dLng]);
    map.fitBounds([[oLat, oLng], [dLat, dLng]], { padding: [50, 50] });
    requestQuote();
}

const ICON_MAP = {
    standard: { icon: 'local_taxi', bg: 'bg-amarillo-soft', color: 'text-on-warning', badge: 'Cerquita' },
    comfort:  { icon: 'directions_car', bg: 'bg-light-surface-ivory', color: 'text-azul-caribe', badge: null },
    xl:       { icon: 'airport_shuttle', bg: 'bg-light-surface-ivory', color: 'text-azul-caribe', badge: null },
    moto:     { icon: 'two_wheeler', bg: 'bg-aqua-soft', color: 'text-aqua-deep', badge: 'Rápido' },
};

function selectCategory(code, usd) {
    document.getElementById('vehicle_category').value = code;
    document.querySelectorAll('.cat-card').forEach(el => {
        const active = el.dataset.code === code;
        el.classList.toggle('bg-aqua-tint', active);
        el.classList.toggle('border-2', active);
        el.classList.toggle('border-aqua-splash', active);
        el.classList.toggle('bg-light-surface', !active);
        el.classList.toggle('border', !active);
        el.classList.toggle('border-light-outline-variant', !active);
    });
    document.getElementById('submit-trip-label').textContent = `Dale play rapidito • $${Number(usd).toFixed(2)}`;
}

async function requestQuote() {
    const oAddr = document.getElementById('origin_address').value;
    const dAddr = document.getElementById('destination_address').value;
    document.getElementById('map-route-badge').textContent = `${oAddr.slice(0, 26)} → ${dAddr.slice(0, 26)}`;

    const payload = {
        origin_lat: parseFloat(document.getElementById('origin_lat').value),
        origin_lng: parseFloat(document.getElementById('origin_lng').value),
        destination_lat: parseFloat(document.getElementById('destination_lat').value),
        destination_lng: parseFloat(document.getElementById('destination_lng').value),
        origin_address: oAddr,
        destination_address: dAddr,
        vehicle_category: document.getElementById('vehicle_category').value,
    };

    const res = await fetch("{{ route('passenger.quote') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (!res.ok) {
        alert(data.detail || data.error || 'Coordenadas fuera de Venezuela (422).');
        return;
    }

    document.getElementById('quote-meta').textContent = `${data.distance_km} km • ${data.duration_min} min`;
    document.getElementById('map-eta-badge').textContent = `Llegada estimada: ${data.duration_min} min • ${data.distance_km} km`;
    const hitLabel = (data.cache_hits?.route || data.cache_hits?.bcv_rate)
        ? 'Caché Redis'
        : (data.redis_available ? 'Cálculo en vivo' : 'Sin Redis (contingencia)');
    document.getElementById('quote-cache').textContent = hitLabel;

    if (Array.isArray(data.polyline) && data.polyline.length > 1) {
        routeLine.setLatLngs(data.polyline);
        map.fitBounds(routeLine.getBounds(), { padding: [45, 45] });
    }

    const list = document.getElementById('category-list');
    list.innerHTML = '';
    (data.categories || []).forEach(cat => {
        const style = ICON_MAP[cat.code] || ICON_MAP.standard;
        const div = document.createElement('div');
        div.dataset.code = cat.code;
        div.setAttribute('role', 'radio');
        div.className = 'cat-card w-full rounded-2xl p-3.5 flex items-center justify-between gap-3 cursor-pointer hover:border-aqua-splash transition';
        div.onclick = () => selectCategory(cat.code, cat.estimated_fare_usd);
        div.innerHTML = `
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-xl ${style.bg} flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined ${style.color} text-[26px]">${style.icon}</span>
                </div>
                <div class="flex flex-col gap-0.5 min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <h3 class="font-title font-bold text-[15px] text-azul-caribe">${cat.label}</h3>
                        ${style.badge ? `<span class="px-2 py-0.5 rounded-full bg-aqua-soft text-aqua-deep text-[10px] font-bold">${style.badge}</span>` : ''}
                    </div>
                    <p class="text-xs text-light-on-surface-variant truncate">${cat.subtitle}</p>
                </div>
            </div>
            <div class="text-right shrink-0 tabular-nums">
                <p class="font-headline font-bold text-lg text-azul-caribe">$${Number(cat.estimated_fare_usd).toFixed(2)}</p>
                <p class="text-[11px] text-light-on-surface-variant">Bs. ${Number(cat.estimated_fare_ves).toFixed(2)}</p>
            </div>
        `;
        list.appendChild(div);
    });
    selectCategory(data.vehicle_category || 'standard', data.estimated_fare_usd);
}

window.addEventListener('DOMContentLoaded', () => requestQuote());
</script>
@endpush
