@extends('layouts.app')
@section('title', 'TripeaGo — Alerta en Ruta')

@php
    $curLat = (float) ($lastPosition['lat'] ?? $trip['origin_lat'] ?? 8.2974);
    $curLng = (float) ($lastPosition['lng'] ?? $trip['origin_lng'] ?? -62.7421);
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
                    <input type="radio" name="motivo_alerta" value="cambio_ruta" {{ old('motivo_alerta', 'cambio_ruta') === 'cambio_ruta' ? 'checked' : '' }}
                           class="w-4 h-4 accent-rojo-cta border-light-outline">
                    <span class="material-symbols-outlined text-[20px] text-azul-caribe">alt_route</span>
                    <span class="text-[15px] font-semibold text-azul-caribe">Cambio de ruta</span>
                </label>

                <label class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant cursor-pointer hover:bg-aqua-tint transition">
                    <input type="radio" name="motivo_alerta" value="cancelacion_carrera" {{ old('motivo_alerta') === 'cancelacion_carrera' ? 'checked' : '' }}
                           class="w-4 h-4 accent-rojo-cta border-light-outline">
                    <span class="material-symbols-outlined text-[20px] text-error">cancel</span>
                    <span class="text-[15px] font-semibold text-azul-caribe">Cancelación de carrera</span>
                </label>

                <label class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant cursor-pointer hover:bg-aqua-tint transition">
                    <input type="radio" name="motivo_alerta" value="otros" {{ old('motivo_alerta') === 'otros' ? 'checked' : '' }}
                           class="w-4 h-4 accent-rojo-cta border-light-outline">
                    <span class="material-symbols-outlined text-[20px] text-azul-caribe">edit_note</span>
                    <span class="text-[15px] font-semibold text-azul-caribe">Otros</span>
                </label>
            </fieldset>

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
L.circleMarker(DEST, { radius: 9, color: '#FFFFFF', weight: 3, fillColor: '#14696C', fillOpacity: 1 }).addTo(map).bindPopup('Destino');
L.circleMarker(CUR, { radius: 13, color: '#FFFFFF', weight: 3.5, fillColor: '#E34245', fillOpacity: 1 }).addTo(map).bindPopup('Punto de alerta reportado');

(async function () {
    const poly = await window.tripeagoRouteUtils.ensureStreetPolyline(PLANNED_POLYLINE, ORIGIN[0], ORIGIN[1], DEST[0], DEST[1]);
    const line = L.polyline(poly, { color: '#176078', weight: 5, opacity: 0.85 }).addTo(map);
    map.fitBounds(line.getBounds(), { padding: [40, 40] });
})();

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
