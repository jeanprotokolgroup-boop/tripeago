@extends('layouts.app')
@section('title', 'TripeaGo — Alerta en Ruta')

@php
    $curLat = (float) ($lastPosition['lat'] ?? $trip['origin_lat'] ?? 8.2974);
    $curLng = (float) ($lastPosition['lng'] ?? $trip['origin_lng'] ?? -62.7421);
    $reqMotivo = request('motivo');
    $defaultMotivo = old('motivo_alerta', in_array($reqMotivo, ['cambio_ruta', 'cancelacion_carrera', 'otros'], true) ? $reqMotivo : 'cambio_ruta');
@endphp

@section('header-extra')
    <a href="{{ route('passenger.trips.show', ['id' => $trip['id']]) }}"
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-azul-caribe text-xs font-semibold hover:bg-aqua-tint transition">
        <span class="material-symbols-outlined text-[17px]">arrow_back</span>
        <span>Volver al viaje</span>
    </a>
    <button type="button" onclick="shareTripRoute()"
            class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-azul-caribe text-xs font-semibold hover:bg-aqua-tint transition cursor-pointer">
        <span class="material-symbols-outlined text-[17px]">share_location</span>
        <span id="share-route-label">Compartir ruta</span>
    </button>
@endsection

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-5 pb-24 lg:pb-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
    <!-- Columna izquierda: Formulario de alerta (Figma 6b._alerta_en_ruta) -->
    <section class="lg:col-span-5 bg-light-surface rounded-3xl border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-5">
        <form id="alerta-form" method="POST" action="{{ route('passenger.trips.alert.submit', ['id' => $trip['id']]) }}" class="flex flex-col gap-4">
            @csrf
            <input type="hidden" name="lat" value="{{ $curLat }}">
            <input type="hidden" name="lng" value="{{ $curLng }}">

            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="font-headline text-2xl font-bold text-azul-caribe">Reportar alerta</h1>
                    <p class="text-sm text-light-on-surface-variant">Selecciona el motivo y deja una observación para atenderte al tiro.</p>
                </div>
                <div class="w-11 h-11 rounded-full bg-amarillo-soft flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-error text-[24px]">notification_important</span>
                </div>
            </div>

            <!-- Grupo de motivos -->
            <fieldset class="flex flex-col gap-2">
                <legend class="text-[13px] font-semibold text-azul-caribe pb-1">Motivo de la alerta</legend>

                <label class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant cursor-pointer hover:bg-aqua-tint transition">
                    <input type="radio" name="motivo_alerta" value="cambio_ruta" {{ $defaultMotivo === 'cambio_ruta' ? 'checked' : '' }}
                           onchange="syncAlertMode()" class="w-4 h-4 accent-rojo-cta border-light-outline">
                    <span class="material-symbols-outlined text-[20px] text-azul-caribe">alt_route</span>
                    <span class="text-[15px] font-semibold text-azul-caribe">Cambio de ruta</span>
                </label>

                <label class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant cursor-pointer hover:bg-aqua-tint transition">
                    <input type="radio" name="motivo_alerta" value="cancelacion_carrera" {{ $defaultMotivo === 'cancelacion_carrera' ? 'checked' : '' }}
                           onchange="syncAlertMode()" class="w-4 h-4 accent-rojo-cta border-light-outline">
                    <span class="material-symbols-outlined text-[20px] text-error">cancel</span>
                    <span class="text-[15px] font-semibold text-azul-caribe">Cancelación de carrera</span>
                </label>

                <label class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant cursor-pointer hover:bg-aqua-tint transition">
                    <input type="radio" name="motivo_alerta" value="otros" {{ $defaultMotivo === 'otros' ? 'checked' : '' }}
                           onchange="syncAlertMode()" class="w-4 h-4 accent-rojo-cta border-light-outline">
                    <span class="material-symbols-outlined text-[20px] text-azul-caribe">edit_note</span>
                    <span class="text-[15px] font-semibold text-azul-caribe">Otros</span>
                </label>
            </fieldset>

            <!-- Bloque dinámico para Cambio de ruta -->
            <div id="cambio-ruta-fields" class="{{ $defaultMotivo === 'cambio_ruta' ? '' : 'hidden' }} relative flex flex-col gap-2.5 p-3.5 rounded-2xl bg-aqua-tint border border-aqua-splash">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-azul-caribe">Nuevo destino / ruta</span>
                    <button type="button" id="alert-pick-map-btn" onclick="toggleAlertMapPick()"
                            class="inline-flex items-center gap-1 text-[11px] font-bold text-rojo-cta bg-white px-2.5 py-1 rounded-full border border-aqua-splash hover:bg-aqua-soft cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">pin_drop</span>
                        <span>Elegir en mapa</span>
                    </button>
                </div>

                <div class="relative">
                    <input id="alert_dest_address" name="destination_address" type="text" autocomplete="off"
                           value="{{ old('destination_address', $trip['destination_address']) }}"
                           placeholder="Escribe calle, sector o lugar en Puerto Ordaz..."
                           class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-aqua-splash text-sm text-light-on-surface focus:border-azul-caribe focus:outline-none">
                    <div id="alert-dest-suggestions" class="hidden absolute left-0 right-0 top-[44px] z-50 rounded-xl bg-light-surface border border-aqua-splash shadow-xl max-h-48 overflow-y-auto divide-y divide-light-outline-variant"></div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <input id="alert_dest_lat" name="destination_lat" type="number" step="0.000001"
                           value="{{ old('destination_lat', $trip['destination_lat']) }}"
                           class="rounded-lg bg-white/90 border border-aqua-splash/70 px-2.5 py-1 text-[11px] tabular-nums">
                    <input id="alert_dest_lng" name="destination_lng" type="number" step="0.000001"
                           value="{{ old('destination_lng', $trip['destination_lng']) }}"
                           class="rounded-lg bg-white/90 border border-aqua-splash/70 px-2.5 py-1 text-[11px] tabular-nums">
                </div>
                <p id="alert-map-pick-hint" class="hidden text-[11px] font-semibold text-aqua-deep">
                    Haz clic en cualquier calle del mapa a la derecha para fijar el nuevo destino.
                </p>
            </div>

            <!-- Aviso dinámico para Cancelación de carrera -->
            <div id="cancelacion-hint" class="{{ $defaultMotivo === 'cancelacion_carrera' ? '' : 'hidden' }} p-3.5 rounded-2xl bg-amarillo-soft border border-rojo-gotrip/40 text-xs text-error font-semibold">
                Al pulsar <strong>Dale play</strong>, tu carrerita se cancelará de inmediato y se notificará al chofer y a Central Admin.
            </div>

            <!-- Recuadro de observación -->
            <label class="flex flex-col gap-1.5">
                <span class="text-[13px] font-semibold text-azul-caribe">Observación</span>
                <textarea id="alerta-observacion" name="observacion" rows="3"
                          placeholder="Cuéntanos qué pasó en la vía o el detalle de tu solicitud..."
                          class="w-full px-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none resize-y">{{ old('observacion') }}</textarea>
            </label>

            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 min-h-[50px] rounded-full bg-rojo-cta text-blanco font-semibold text-[15px] shadow-sm hover:bg-rojo-gotrip active:scale-[0.98] transition cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">play_arrow</span>
                <span>Dale play</span>
            </button>
        </form>

        <div class="pt-3 border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-2 text-xs">
            <a href="{{ route('passenger.trips.show', ['id' => $trip['id']]) }}" class="inline-flex items-center gap-1 font-semibold text-azul-caribe hover:underline">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Volver al seguimiento del viaje</span>
            </a>
            <button type="button" onclick="shareTripRoute()" class="inline-flex items-center gap-1 font-semibold text-aqua-deep hover:underline cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">share_location</span>
                <span>Compartir ruta</span>
            </button>
        </div>
    </section>

    <!-- Columna derecha: Mapa en tiempo real con Leaflet + OpenStreetMap -->
    <section aria-label="Mapa de ubicación actual" class="lg:col-span-7 relative bg-aqua-tint rounded-3xl border border-light-outline-variant shadow-sm overflow-hidden min-h-[420px] lg:min-h-[600px]">
        <div id="alert-map" class="w-full h-full min-h-[420px] lg:min-h-[600px]"></div>

        <div class="absolute top-4 left-14 z-[400] inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant shadow-sm pointer-events-none">
            <span class="w-2.5 h-2.5 rounded-full bg-rojo-gotrip"></span>
            <span class="text-xs font-semibold text-azul-caribe">Ubicación actual • {{ $trip['origin_address'] }} → {{ $trip['destination_address'] }}</span>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
const ORIGIN = [{{ (float) $trip['origin_lat'] }}, {{ (float) $trip['origin_lng'] }}];
const DEST = [{{ (float) $trip['destination_lat'] }}, {{ (float) $trip['destination_lng'] }}];
const CUR = [{{ $curLat }}, {{ $curLng }}];
const PLANNED_POLYLINE = @json($plannedPolyline ?? []);

const map = L.map('alert-map').setView(CUR, 15);
window.tripeagoAttachMapLayers(map);

L.circleMarker(ORIGIN, { radius: 8, color: '#FFFFFF', weight: 3, fillColor: '#176078', fillOpacity: 1 }).addTo(map).bindPopup('Origen');
const alertDestMarker = L.circleMarker(DEST, { radius: 9, color: '#FFFFFF', weight: 3, fillColor: '#14696C', fillOpacity: 1 }).addTo(map).bindPopup('Destino');
L.circleMarker(CUR, { radius: 13, color: '#FFFFFF', weight: 3.5, fillColor: '#E34245', fillOpacity: 1 }).addTo(map).bindPopup('Punto de alerta reportado');

let alertRouteLine = null;
(async function () {
    const poly = await window.tripeagoRouteUtils.ensureStreetPolyline(PLANNED_POLYLINE, ORIGIN[0], ORIGIN[1], DEST[0], DEST[1]);
    alertRouteLine = L.polyline(poly, { color: '#176078', weight: 5, opacity: 0.85 }).addTo(map);
    map.fitBounds(alertRouteLine.getBounds(), { padding: [40, 40] });
})();

const SEARCH_URL = "{{ route('passenger.places.search') }}";
const REVERSE_URL = "{{ route('passenger.places.reverse') }}";
const QUICK_PLACES = [
    { label: "C.C. Orinokia Mall, Alta Vista, Puerto Ordaz", lat: 8.2974, lng: -62.7421 },
    { label: "C.C. Alta Vista I y II, Puerto Ordaz", lat: 8.2953, lng: -62.7418 },
    { label: "Paseo Caroní, Unare II, Puerto Ordaz", lat: 8.2795, lng: -62.7712 },
    { label: "Aeropuerto Manuel Carlos Piar, Puerto Ordaz", lat: 8.2885, lng: -62.7604 },
    { label: "Los Olivos / Av. Atlántico, Puerto Ordaz", lat: 8.2852, lng: -62.7524 },
    { label: "Villa Colombia, Puerto Ordaz", lat: 8.2896, lng: -62.7495 },
    { label: "Castillito, Av. Principal, Puerto Ordaz", lat: 8.3135, lng: -62.7128 },
    { label: "San Félix Centro / Plaza Bolívar, Ciudad Guayana", lat: 8.3746, lng: -62.6486 }
];

let alertMapPick = false;
function syncAlertMode() {
    const selected = document.querySelector('input[name="motivo_alerta"]:checked')?.value || 'cambio_ruta';
    const routeBox = document.getElementById('cambio-ruta-fields');
    const cancelBox = document.getElementById('cancelacion-hint');
    if (routeBox) routeBox.classList.toggle('hidden', selected !== 'cambio_ruta');
    if (cancelBox) cancelBox.classList.toggle('hidden', selected !== 'cancelacion_carrera');
}

function toggleAlertMapPick() {
    alertMapPick = !alertMapPick;
    const hint = document.getElementById('alert-map-pick-hint');
    const btn = document.getElementById('alert-pick-map-btn');
    if (hint) hint.classList.toggle('hidden', !alertMapPick);
    if (btn) btn.classList.toggle('bg-amarillo-soft', alertMapPick);
    map.getContainer().style.cursor = alertMapPick ? 'crosshair' : '';
}

async function applyAlertNewDestination(label, lat, lng) {
    document.getElementById('alert_dest_address').value = label;
    document.getElementById('alert_dest_lat').value = Number(lat).toFixed(6);
    document.getElementById('alert_dest_lng').value = Number(lng).toFixed(6);
    alertDestMarker.setLatLng([lat, lng]).setPopupContent(`Nuevo destino: ${label}`).openPopup();
    if (window.tripeagoRouteUtils && alertRouteLine) {
        const poly = await window.tripeagoRouteUtils.ensureStreetPolyline(null, ORIGIN[0], ORIGIN[1], lat, lng);
        alertRouteLine.setLatLngs(poly);
        map.fitBounds(alertRouteLine.getBounds(), { padding: [40, 40] });
    }
}

map.on('click', async function (e) {
    if (!alertMapPick) return;
    const lat = e.latlng.lat;
    const lng = e.latlng.lng;
    await applyAlertNewDestination(`${lat.toFixed(4)}, ${lng.toFixed(4)}`, lat, lng);
    try {
        const r = await fetch(`${REVERSE_URL}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`, { headers: { 'Accept': 'application/json' } });
        if (r.ok) {
            const d = await r.json();
            if (d.label) await applyAlertNewDestination(d.label, lat, lng);
        }
    } catch {}
    alertMapPick = false;
    map.getContainer().style.cursor = '';
    const hint = document.getElementById('alert-map-pick-hint');
    if (hint) hint.classList.add('hidden');
});

const alertDestInput = document.getElementById('alert_dest_address');
const alertDestSug = document.getElementById('alert-dest-suggestions');
let alertDestTimer = null;

function renderAlertSug(items) {
    if (!alertDestSug) return;
    if (!items || !items.length) {
        alertDestSug.classList.add('hidden');
        alertDestSug.innerHTML = '';
        return;
    }
    alertDestSug.innerHTML = '';
    items.forEach(item => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'w-full text-left px-3 py-2 text-xs hover:bg-aqua-tint text-azul-caribe font-medium cursor-pointer block';
        btn.textContent = item.label;
        btn.onclick = () => {
            applyAlertNewDestination(item.label, item.lat, item.lng);
            alertDestSug.classList.add('hidden');
        };
        alertDestSug.appendChild(btn);
    });
    alertDestSug.classList.remove('hidden');
}

if (alertDestInput && alertDestSug) {
    alertDestInput.addEventListener('input', () => {
        const q = alertDestInput.value.trim();
        if (q.length < 2) { renderAlertSug([]); return; }
        const normQ = q.toLowerCase();
        const localMatches = QUICK_PLACES.filter(p => p.label.toLowerCase().includes(normQ));
        if (localMatches.length) renderAlertSug(localMatches);
        clearTimeout(alertDestTimer);
        alertDestTimer = setTimeout(async () => {
            try {
                const r = await fetch(`${SEARCH_URL}?q=${encodeURIComponent(q)}&limit=5`, { headers: { 'Accept': 'application/json' } });
                if (r.ok) {
                    const d = await r.json();
                    renderAlertSug([...localMatches, ...(d.results || [])].slice(0, 6));
                }
            } catch {}
        }, 250);
    });
    document.addEventListener('click', (ev) => {
        if (!alertDestSug.contains(ev.target) && ev.target !== alertDestInput) {
            alertDestSug.classList.add('hidden');
        }
    });
}
syncAlertMode();

function shareTripRoute() {
    const shareText = `TripeaGo • Viaje activo: {{ addslashes($trip['origin_address']) }} → {{ addslashes($trip['destination_address']) }}. Enlace: ${window.location.href.replace('/alerta', '')}`;
    if (navigator.share) {
        navigator.share({ title: 'Mi ruta en TripeaGo', text: shareText, url: window.location.href.replace('/alerta', '') }).catch(() => {});
        return;
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(shareText).then(() => {
            const lbl = document.getElementById('share-route-label');
            if (lbl) {
                lbl.textContent = '¡Ruta copiada!';
                setTimeout(() => { lbl.textContent = 'Compartir ruta'; }, 2500);
            }
        });
    }
}
</script>
@endpush
