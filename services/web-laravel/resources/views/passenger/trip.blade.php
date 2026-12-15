@extends('layouts.app')
@section('title', 'TripeaGo — Tu Carrerita en Vivo')

@php
    $status = $trip['status'];
    $driverInitials = !empty($trip['driver_name'])
        ? collect(explode(' ', trim($trip['driver_name'])))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('')
        : 'TG';
    $shortCode = strtoupper(substr($trip['id'], 0, 6));
@endphp

@section('header-extra')
    @if ($status === 'requested')
        <span class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-amarillo-sol text-on-warning text-xs font-bold">
            Buscando pana...
        </span>
    @elseif ($status === 'accepted')
        <span class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-amarillo-sol text-on-warning text-xs font-bold">
            <span class="material-symbols-outlined text-[16px]">schedule</span>
            ¡Chofer en camino!
        </span>
    @elseif ($status === 'in_progress')
        <span class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-azul-caribe text-xs font-bold tabular-nums">
            <span class="w-2 h-2 rounded-full bg-success"></span>
            En la vía • {{ number_format((float) $trip['estimated_distance_km'], 1) }} km
        </span>
    @elseif ($status === 'completed')
        <span class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-azul-caribe text-xs font-bold">
            <span class="w-2 h-2 rounded-full bg-success"></span>
            Viaje completado
        </span>
    @endif

    @if (in_array($status, ['requested', 'accepted', 'in_progress'], true))
        @if ($status === 'in_progress')
            <button type="button" onclick="shareActiveTripRoute()"
                    class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-azul-caribe text-xs font-semibold hover:bg-aqua-tint transition cursor-pointer">
                <span class="material-symbols-outlined text-[17px]">share_location</span>
                <span id="trip-share-label">Compartir Ruta</span>
            </button>
        @endif
        <a href="{{ route('passenger.trips.alert', ['id' => $trip['id']]) }}" aria-label="Enviar alerta"
           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-error border border-rojo-gotrip/40 text-xs font-bold hover:bg-amarillo-soft transition">
            <span class="material-symbols-outlined text-[17px]">warning</span>
            <span>Alerta</span>
        </a>
    @endif
@endsection

@section('content')
@if ($status === 'completed')
    <!-- ====================================================================== -->
    <!-- PANTALLA 7 FIGMA: ¡Llegaste fino! (Recibo + Calificación 1–5 estrellas) -->
    <!-- ====================================================================== -->
    <div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-6 pb-24 lg:pb-8 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <!-- Columna izquierda: Celebración y recibo -->
        <section class="lg:col-span-5 bg-light-surface border border-light-outline-variant rounded-3xl p-6 shadow-sm flex flex-col justify-between gap-5">
            <div class="flex flex-col gap-5">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-full bg-aqua-soft flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-aqua-deep text-[32px]">check_circle</span>
                    </div>
                    <div>
                        <h1 class="font-headline text-2xl font-bold text-azul-caribe">¡Llegaste fino!</h1>
                        <p class="text-sm text-light-on-surface-variant">Gracias por rodar con TripeaGo. ¡Nos vemos en la próxima!</p>
                    </div>
                </div>

                <!-- Recibo USD + Bs -->
                <article class="w-full bg-aqua-tint border border-aqua-splash rounded-2xl p-4 flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[13px] font-semibold text-light-on-surface-variant">Total final (Pago Móvil / Verdes)</span>
                        <div class="text-right tabular-nums">
                            <span class="font-headline text-3xl font-extrabold text-azul-caribe block">
                                ${{ number_format((float) ($trip['final_fare_usd'] ?? $trip['estimated_fare_usd']), 2) }}
                            </span>
                            <span class="text-xs font-semibold text-aqua-deep">
                                Bs. {{ number_format((float) ($trip['final_fare_ves'] ?? $trip['estimated_fare_ves']), 2) }}
                            </span>
                        </div>
                    </div>
                    <div class="pt-2.5 border-t border-aqua-splash/50 flex items-center justify-between text-xs text-light-on-surface-variant tabular-nums">
                        <span class="truncate pr-2">{{ $trip['origin_address'] }} → {{ $trip['destination_address'] }}</span>
                        <span class="font-semibold shrink-0">{{ number_format((float) ($trip['actual_distance_km'] ?? $trip['estimated_distance_km']), 2) }} km</span>
                    </div>
                </article>

                <div class="flex flex-col gap-2.5 p-4 rounded-2xl bg-light-surface-ivory border border-light-outline-variant text-sm">
                    <div class="flex items-start gap-2.5">
                        <span class="w-2.5 h-2.5 mt-1.5 rounded-full bg-aqua-splash shrink-0"></span>
                        <div>
                            <p class="text-[11px] font-semibold text-light-on-surface-variant">Salida</p>
                            <p class="text-light-on-surface">{{ $trip['origin_address'] }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-2.5 h-2.5 mt-1.5 rounded-full bg-rojo-gotrip shrink-0"></span>
                        <div>
                            <p class="text-[11px] font-semibold text-light-on-surface-variant">Destino</p>
                            <p class="text-light-on-surface">{{ $trip['destination_address'] }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-light-outline-variant text-xs text-light-on-surface-variant">
                <span class="inline-flex items-center gap-1.5 font-semibold">
                    <span class="material-symbols-outlined text-[18px] text-aqua-deep">verified</span>
                    Recibo #TG-{{ $shortCode }}
                </span>
                <a href="{{ route('passenger.dashboard') }}" class="font-bold text-azul-caribe hover:underline">Pedir otra carrerita →</a>
            </div>
        </section>

        <!-- Columna derecha: Calificación del conductor (CU-07) -->
        <section class="lg:col-span-7 bg-light-surface border border-light-outline-variant rounded-3xl p-6 shadow-sm flex flex-col justify-between gap-5">
            @if (!empty($trip['rating_score']))
                <div class="my-auto flex flex-col items-center text-center gap-4 py-8">
                    <div class="w-20 h-20 rounded-full bg-aqua-soft border-2 border-aqua-splash flex items-center justify-center font-headline text-2xl font-extrabold text-aqua-deep">
                        {{ $driverInitials }}
                    </div>
                    <h2 class="font-headline text-xl font-bold text-azul-caribe">¡Gracias por calificar a {{ $trip['driver_name'] ?? 'tu pana' }}!</h2>
                    <div class="flex items-center gap-1 text-amarillo-sol">
                        @for ($i = 1; $i <= 5; $i++)
                            <span class="material-symbols-outlined text-[36px]" style="font-variation-settings: 'FILL' {{ $i <= $trip['rating_score'] ? 1 : 0 }};">star</span>
                        @endfor
                    </div>
                    @if (!empty($trip['rating_comment']))
                        <p class="text-sm text-light-on-surface-variant italic max-w-md">"{{ $trip['rating_comment'] }}"</p>
                    @endif
                    <a href="{{ route('passenger.dashboard') }}" class="mt-2 px-6 py-3 rounded-full bg-rojo-cta text-blanco font-semibold text-sm hover:bg-rojo-gotrip">
                        Pedir otra carrerita
                    </a>
                </div>
            @else
                <form method="POST" action="{{ route('passenger.trips.rate', ['id' => $trip['id']]) }}" class="flex-1 flex flex-col justify-between gap-5">
                    @csrf
                    <input type="hidden" id="rating-score-input" name="score" value="5">

                    <div class="my-auto flex flex-col items-center text-center gap-4">
                        <div class="w-20 h-20 rounded-full bg-aqua-tint border-2 border-aqua-splash flex items-center justify-center font-headline text-2xl font-extrabold text-azul-caribe">
                            {{ $driverInitials }}
                        </div>
                        <div>
                            <h2 class="font-headline text-xl font-bold text-azul-caribe">¿Qué tal rodaste con {{ $trip['driver_name'] ?? 'tu chofer' }}?</h2>
                            <p class="text-sm text-light-on-surface-variant">
                                {{ $trip['vehicle_brand'] ?? '' }} {{ $trip['vehicle_model'] ?? '' }} {{ $trip['vehicle_color'] ?? '' }} • {{ $trip['vehicle_plate'] ?? '' }}
                            </p>
                        </div>

                        <!-- 5 Estrellas interactivas en Amarillo Sol -->
                        <div class="flex items-center gap-2" role="group" aria-label="Calificación de 1 a 5 estrellas">
                            @for ($s = 1; $s <= 5; $s++)
                                <button type="button" data-star="{{ $s }}" onclick="setRating({{ $s }})" class="star-btn p-1 text-amarillo-sol cursor-pointer hover:scale-110 transition">
                                    <span class="material-symbols-outlined text-[40px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                </button>
                            @endfor
                        </div>

                        <!-- Etiquetas rápidas criollas -->
                        <div class="flex flex-wrap items-center justify-center gap-2">
                            @foreach (['Súper pana', 'Nave impecable', 'Buen atajo', 'Aire frío'] as $tag)
                                <button type="button" onclick="appendTag('{{ $tag }}')"
                                        class="px-3.5 py-1.5 rounded-full bg-light-surface-ivory border border-light-outline-variant text-azul-caribe text-[13px] font-semibold hover:bg-aqua-soft hover:text-aqua-deep transition cursor-pointer">
                                    {{ $tag }}
                                </button>
                            @endforeach
                        </div>

                        <div class="w-full max-w-[520px] text-left">
                            <label for="trip-comment" class="block text-xs font-semibold text-light-on-surface-variant mb-1.5">Comentario para tu pana (opcional)</label>
                            <textarea id="trip-comment" name="comment" rows="2" placeholder="Ej. Muy amable y excelente ruta..."
                                      class="w-full rounded-xl bg-light-surface-ivory border border-light-outline-variant px-3.5 py-2.5 text-sm focus:border-aqua-deep focus:outline-none"></textarea>
                        </div>
                    </div>

                    <footer class="flex flex-col sm:flex-row items-center justify-end gap-3 pt-4 border-t border-light-outline-variant">
                        <a href="{{ route('passenger.dashboard') }}" class="px-4 py-2.5 rounded-full text-light-on-surface-variant text-sm font-semibold hover:bg-light-surface-ivory">
                            Saltar por ahora
                        </a>
                        <button type="submit" class="w-full sm:w-auto px-7 py-3.5 min-h-[50px] rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco font-semibold text-[15px] shadow-sm cursor-pointer">
                            Mandar calificación
                        </button>
                    </footer>
                </form>
            @endif
        </section>
    </div>
@else
    <!-- Toast flotante de llegada al destino -->
    <div id="passenger-arrival-toast" class="hidden fixed top-20 right-4 z-[600] max-w-sm bg-light-surface border-2 border-success rounded-2xl p-4 shadow-xl flex items-start gap-3">
        <span class="w-10 h-10 rounded-full bg-success text-blanco flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]">flag</span>
        </span>
        <div>
            <p class="text-xs font-extrabold uppercase text-success">¡Llegaste a tu destino!</p>
            <p class="text-xs text-light-on-surface mt-0.5">Cargando tu recibo final y la calificación de tu pana...</p>
        </div>
    </div>

    <!-- Toast flotante de Pago Móvil enviado al aceptar el chofer -->
    <div id="passenger-pago-movil-toast" class="hidden fixed top-20 right-4 z-[600] max-w-sm bg-light-surface border-2 border-aqua-splash rounded-2xl p-4 shadow-xl flex items-start gap-3">
        <span class="w-10 h-10 rounded-full bg-azul-caribe text-blanco flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]">payments</span>
        </span>
        <div>
            <p class="text-xs font-extrabold uppercase text-azul-caribe">¡Chofer asignado! Pago Móvil recibido</p>
            <p id="passenger-pago-movil-toast-text" class="text-xs text-light-on-surface mt-0.5"></p>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- PANTALLAS 4, 5 y 6 FIGMA: Buscando pana / Chofer en camino / En la vía -->
    <!-- ====================================================================== -->
    <div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-5 pb-24 lg:pb-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <section class="lg:col-span-5 bg-light-surface border border-light-outline-variant rounded-3xl p-6 shadow-sm flex flex-col justify-between gap-5">
            <div class="flex flex-col gap-4">
                @if ($status === 'requested')
                    <!-- PANTALLA 4: Buscando pana -->
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h1 class="font-headline text-xl font-bold text-azul-caribe">Buscando tu chofer...</h1>
                            <p class="text-sm text-light-on-surface-variant">Tripeátelo tranquilo, ya te conectamos con el pana más cercano.</p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-aqua-soft flex items-center justify-center shrink-0 animate-pulse">
                            <span class="material-symbols-outlined text-aqua-deep text-[26px]">radar</span>
                        </div>
                    </div>

                    <div class="w-full h-2 rounded-full bg-light-surface-container overflow-hidden">
                        <div class="w-2/3 h-full rounded-full bg-aqua-splash animate-pulse"></div>
                    </div>

                    <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant">
                        <div>
                            <p class="text-[11px] font-semibold text-light-on-surface-variant">Tu carrerita</p>
                            <p class="font-title font-bold text-base text-azul-caribe tabular-nums">
                                ${{ number_format((float) $trip['estimated_fare_usd'], 2) }}
                                <span class="text-xs font-normal text-light-on-surface-variant">(Bs. {{ number_format((float) $trip['estimated_fare_ves'], 2) }})</span>
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-amarillo-sol text-on-warning text-xs font-bold tabular-nums">{{ $trip['estimated_duration_min'] ?? 5 }} min</span>
                    </div>

                @elseif ($status === 'accepted')
                    <!-- PANTALLA 5: Chofer en camino -->
                    <div class="flex items-center justify-between">
                        <span class="px-3 py-1 rounded-full bg-amarillo-soft text-error text-xs font-bold">¡Ya va en camino!</span>
                        <span class="text-xs font-semibold text-light-on-surface-variant tabular-nums">Clave: {{ $shortCode }}</span>
                    </div>

                    <div class="flex items-center gap-4 p-4 rounded-2xl bg-light-surface-ivory border border-light-outline-variant">
                        <div class="w-14 h-14 rounded-full bg-aqua-soft border-2 border-rojo-gotrip flex items-center justify-center font-headline font-extrabold text-lg text-azul-caribe shrink-0">
                            {{ $driverInitials }}
                        </div>
                        <div class="flex flex-col gap-0.5 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h1 class="font-title font-bold text-base text-azul-caribe">{{ $trip['driver_name'] ?? 'Conductor asignado' }}</h1>
                                <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-amarillo-sol text-on-warning text-[11px] font-bold tabular-nums">
                                    <span class="material-symbols-outlined text-[13px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                    {{ number_format((float) ($trip['driver_rating_avg'] ?? 5.0), 1) }}
                                </span>
                            </div>
                            <p class="text-sm text-light-on-surface">{{ $trip['vehicle_brand'] ?? '' }} {{ $trip['vehicle_model'] ?? '' }} {{ $trip['vehicle_color'] ?? '' }}</p>
                            <p class="text-[13px] font-bold text-rojo-cta tracking-wide">Placa {{ $trip['vehicle_plate'] ?? '---' }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <a href="tel:{{ $trip['driver_phone'] ?? '' }}" class="inline-flex items-center justify-center gap-1.5 px-4 py-3 rounded-full bg-rojo-cta text-blanco text-xs font-semibold hover:bg-rojo-gotrip">
                            <span class="material-symbols-outlined text-[18px]">call</span>
                            Llamar al pana
                        </a>
                        <span id="wss-indicator" class="inline-flex items-center justify-center gap-1.5 px-4 py-3 rounded-full bg-aqua-tint border border-aqua-splash text-aqua-deep text-xs font-semibold">
                            WSS Conectando...
                        </span>
                    </div>

                @elseif ($status === 'in_progress')
                    <!-- PANTALLA 6: En la vía -->
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-semibold text-aqua-deep">Vas pa'</p>
                            <h1 class="font-headline text-xl font-bold text-azul-caribe">{{ $trip['destination_address'] }}</h1>
                        </div>
                        <span id="wss-indicator" class="px-3 py-1 rounded-full bg-aqua-soft text-aqua-deep text-[11px] font-bold whitespace-nowrap">WSS Vivo</span>
                    </div>

                    <div class="w-full h-2 rounded-full bg-light-surface-container overflow-hidden">
                        <div id="trip-progress-bar" class="w-1/5 h-full rounded-full bg-aqua-splash transition-all duration-700"></div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div class="p-3 rounded-xl bg-aqua-tint border border-aqua-splash">
                            <p class="text-[11px] font-semibold text-light-on-surface-variant">Velocidad</p>
                            <p id="live-speed" class="font-title font-bold text-base text-azul-caribe tabular-nums">-- km/h</p>
                        </div>
                        <div class="p-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant">
                            <p class="text-[11px] font-semibold text-light-on-surface-variant">Distancia</p>
                            <p class="font-title font-bold text-base text-azul-caribe tabular-nums">{{ number_format((float) $trip['estimated_distance_km'], 1) }} km</p>
                        </div>
                        <div class="p-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant">
                            <p class="text-[11px] font-semibold text-light-on-surface-variant">Tarifa fija</p>
                            <p class="font-title font-bold text-base text-azul-caribe tabular-nums">${{ number_format((float) $trip['estimated_fare_usd'], 2) }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 p-3 rounded-xl bg-aqua-tint/60 border border-light-outline-variant text-xs text-light-on-surface-variant">
                        <span class="material-symbols-outlined text-[18px] text-aqua-deep shrink-0">verified_user</span>
                        <span>Ruta monitoreada en tiempo real • Puedes cambiar ruta o cancelar cuando necesites</span>
                    </div>

                    <!-- Mini ficha del conductor -->
                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-light-outline-variant">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-full bg-aqua-soft border-2 border-aqua-splash flex items-center justify-center font-headline font-bold text-azul-caribe">
                                {{ $driverInitials }}
                            </div>
                            <div>
                                <p class="font-title font-bold text-sm text-azul-caribe">{{ $trip['driver_name'] ?? 'Conductor' }}</p>
                                <p class="text-xs text-light-on-surface-variant">{{ $trip['vehicle_model'] ?? '' }} • {{ $trip['vehicle_plate'] ?? '' }}</p>
                            </div>
                        </div>
                        <span id="last-gps-time" class="text-[11px] font-semibold text-aqua-deep tabular-nums">GPS activo</span>
                    </div>

                @else
                    <!-- Cancelado -->
                    <div class="p-4 rounded-2xl bg-amarillo-soft border border-rojo-gotrip text-error space-y-1">
                        <h1 class="font-headline text-xl font-bold">Viaje cancelado</h1>
                        <p class="text-xs">{{ $trip['cancel_reason'] ?? 'El viaje fue cancelado.' }}</p>
                    </div>
                @endif

                <!-- Detalle de ruta -->
                <div class="flex flex-col gap-2 px-3.5 py-3 rounded-xl bg-aqua-tint border border-aqua-splash text-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-azul-caribe shrink-0"></span>
                        <span class="text-light-on-surface">{{ $trip['origin_address'] }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-rojo-gotrip shrink-0"></span>
                        <span class="text-light-on-surface">{{ $trip['destination_address'] }}</span>
                    </div>
                </div>

                @if (in_array($status, ['accepted', 'in_progress'], true) && !empty($trip['driver_pago_movil']))
                    @php
                        $pm = $trip['driver_pago_movil'];
                        $isCash = (($trip['payment_method'] ?? 'pago_movil') === 'cash') || !empty($trip['pago_movil_dismissed']);
                    @endphp
                    <div id="passenger-pago-movil-card" class="{{ $isCash ? 'hidden' : '' }} rounded-2xl bg-amarillo-soft/80 border-2 border-amarillo-sol p-4 flex flex-col gap-3 shadow-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-9 h-9 rounded-full bg-azul-caribe text-blanco flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]">payments</span>
                                </span>
                                <div>
                                    <p class="text-[11px] font-extrabold uppercase tracking-wide text-azul-caribe">Mensaje del Chofer — Datos de Pago Móvil</p>
                                    <p class="text-xs text-light-on-surface-variant">{{ $pm['driver_name'] ?? ($trip['driver_name'] ?? 'Conductor') }} te envió sus datos para pagar al finalizar:</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-light-surface border border-amarillo-sol text-[11px] font-bold text-azul-caribe tabular-nums shrink-0">
                                Bs. {{ number_format((float) ($pm['amount_ves'] ?? $trip['estimated_fare_ves']), 2) }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 rounded-xl bg-light-surface border border-light-outline-variant p-3 text-xs">
                            <div>
                                <p class="text-[10px] font-semibold uppercase text-light-on-surface-variant">Banco</p>
                                <p class="font-bold text-azul-caribe">{{ $pm['bank'] }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase text-light-on-surface-variant">Teléfono</p>
                                <p class="font-bold text-azul-caribe tabular-nums">{{ $pm['phone'] }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase text-light-on-surface-variant">Cédula</p>
                                <p class="font-bold text-azul-caribe tabular-nums">{{ $pm['cedula'] }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="copyDriverPagoMovil()"
                                    id="btn-copy-pago-movil"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-azul-caribe hover:bg-aqua-deep text-blanco text-xs font-bold cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">content_copy</span>
                                <span>Copiar datos</span>
                            </button>
                            <form method="POST" action="{{ route('passenger.trips.payment-method', ['id' => $trip['id']]) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="payment_method" value="cash">
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-rojo-gotrip text-error hover:bg-amarillo-soft text-xs font-bold cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">payments</span>
                                    <span>Cancelar mensaje — Pago en efectivo</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div id="passenger-cash-confirmed" class="{{ $isCash ? '' : 'hidden' }} rounded-2xl bg-aqua-tint border border-aqua-splash p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-success">payments</span>
                            <div>
                                <p class="font-bold text-azul-caribe">Pago en efectivo confirmado</p>
                                <p class="text-[11px] text-light-on-surface-variant">Cancelaste el mensaje de Pago Móvil y le avisamos a tu chofer que pagarás en efectivo.</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('passenger.trips.payment-method', ['id' => $trip['id']]) }}">
                            @csrf
                            <input type="hidden" name="payment_method" value="pago_movil">
                            <button type="submit" class="text-[11px] font-bold text-azul-caribe underline cursor-pointer">
                                Ver datos de Pago Móvil
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            <!-- Pie de acciones (Alerta 6b / Compartir / Cancelar solo en requested o accepted) -->
            @if (in_array($status, ['requested', 'accepted', 'in_progress'], true))
                <div class="lg:hidden flex items-center gap-2 pt-2">
                    @if ($status === 'in_progress')
                        <button type="button" onclick="shareActiveTripRoute()"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-full bg-aqua-tint border border-aqua-splash text-azul-caribe text-xs font-semibold cursor-pointer">
                            <span class="material-symbols-outlined text-[17px]">share_location</span>
                            <span>Compartir</span>
                        </button>
                    @endif
                    <a href="{{ route('passenger.trips.alert', ['id' => $trip['id']]) }}"
                       class="flex-1 inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-full bg-amarillo-soft border border-rojo-gotrip text-error text-xs font-bold">
                        <span class="material-symbols-outlined text-[17px]">warning</span>
                        <span>Reportar Alerta</span>
                    </a>
                </div>
            @endif

            @if (in_array($status, ['requested', 'accepted', 'in_progress'], true))
                <div class="flex flex-col gap-3 pt-3 border-t border-light-outline-variant">
                    <button type="button" onclick="toggleRouteChangePanel()"
                            class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-full bg-aqua-tint border border-aqua-splash text-azul-caribe font-semibold text-sm hover:bg-aqua-soft transition cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">alt_route</span>
                        <span>Cambiar destino / ruta</span>
                    </button>

                    <form id="route-change-panel" method="POST" action="{{ route('passenger.trips.route.update', ['id' => $trip['id']]) }}"
                          class="hidden relative flex flex-col gap-2.5 p-3.5 rounded-2xl bg-aqua-tint/70 border border-aqua-splash">
                        @csrf
                        @method('PATCH')
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-azul-caribe">Nuevo destino de la carrerita</span>
                            <button type="button" id="trip-pick-dest-btn" onclick="enableTripMapDestPick()"
                                    class="inline-flex items-center gap-1 text-[11px] font-bold text-rojo-cta bg-white px-2.5 py-1 rounded-full border border-aqua-splash hover:bg-aqua-soft cursor-pointer">
                                <span class="material-symbols-outlined text-[14px]">pin_drop</span>
                                <span>Marcar en mapa</span>
                            </button>
                        </div>

                        <div class="relative">
                            <input id="new_destination_address" name="destination_address" type="text" required autocomplete="off"
                                   value="{{ old('destination_address', $trip['destination_address']) }}"
                                   placeholder="Escribe calle, sector o lugar en Puerto Ordaz..."
                                   class="w-full rounded-xl bg-white border border-aqua-splash px-3 py-2 text-xs font-medium text-light-on-surface focus:border-azul-caribe focus:outline-none">
                            <div id="trip-dest-suggestions" class="hidden absolute left-0 right-0 top-[38px] z-50 rounded-xl bg-light-surface border border-aqua-splash shadow-xl max-h-48 overflow-y-auto divide-y divide-light-outline-variant"></div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <input id="new_destination_lat" name="destination_lat" type="number" step="0.000001" required
                                   value="{{ old('destination_lat', $trip['destination_lat']) }}"
                                   class="rounded-lg bg-white/90 border border-aqua-splash/70 px-2.5 py-1 text-[11px] tabular-nums">
                            <input id="new_destination_lng" name="destination_lng" type="number" step="0.000001" required
                                   value="{{ old('destination_lng', $trip['destination_lng']) }}"
                                   class="rounded-lg bg-white/90 border border-aqua-splash/70 px-2.5 py-1 text-[11px] tabular-nums">
                        </div>

                        <p id="trip-map-pick-hint" class="hidden text-[11px] font-semibold text-aqua-deep">
                            Haz clic en cualquier punto del mapa para fijar el nuevo destino.
                        </p>

                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-full bg-azul-caribe text-blanco font-semibold text-xs hover:bg-aqua-deep transition cursor-pointer">
                            Guardar nueva ruta y recotizar
                        </button>
                    </form>

                    <form method="POST" action="{{ route('passenger.trips.cancel', ['id' => $trip['id']]) }}" class="flex flex-col gap-2">
                        @csrf
                        <input type="text" name="reason" placeholder="Motivo de cancelación (opcional)"
                               class="w-full rounded-xl bg-light-surface-ivory border border-light-outline-variant px-3 py-2 text-xs">
                        <button type="submit" class="w-full py-3 px-5 rounded-full bg-light-surface border border-light-outline-variant text-error font-semibold text-sm hover:bg-amarillo-soft cursor-pointer">
                            Echar pa' atrás (Cancelar viaje)
                        </button>
                    </form>
                </div>
            @elseif ($status === 'cancelled')
                <a href="{{ route('passenger.dashboard') }}" class="w-full text-center py-3.5 rounded-full bg-rojo-cta text-blanco font-semibold text-sm hover:bg-rojo-gotrip">
                    Pedir otra carrerita
                </a>
            @endif
        </section>

        <!-- Mapa en vivo Leaflet + WSS -->
        <section class="lg:col-span-7 relative bg-aqua-tint rounded-3xl border border-light-outline-variant shadow-sm overflow-hidden min-h-[420px] lg:min-h-[600px]">
            <div id="trip-live-map" class="w-full h-full min-h-[420px] lg:min-h-[600px]"></div>
            <div class="absolute top-4 left-14 z-[400] inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant shadow-sm pointer-events-none">
                <span class="w-2.5 h-2.5 rounded-full {{ $status === 'in_progress' ? 'bg-success' : 'bg-aqua-splash' }}"></span>
                <span class="text-xs font-semibold text-azul-caribe">
                    {{ $status === 'requested' ? 'Radar activo en Venezuela' : ($status === 'accepted' ? 'Chofer en camino al origen' : 'Seguimiento GPS en vivo (WSS)') }}
                </span>
            </div>
        </section>
    </div>
@endif
@endsection

@push('scripts')
<script>
function setRating(score) {
    const inp = document.getElementById('rating-score-input');
    if (inp) inp.value = score;
    document.querySelectorAll('.star-btn').forEach(btn => {
        const s = Number(btn.dataset.star);
        const span = btn.querySelector('span');
        if (span) span.style.fontVariationSettings = `'FILL' ${s <= score ? 1 : 0}`;
        btn.classList.toggle('text-amarillo-sol', s <= score);
        btn.classList.toggle('text-light-outline', s > score);
    });
}
function appendTag(tag) {
    const ta = document.getElementById('trip-comment');
    if (!ta) return;
    ta.value = ta.value ? `${ta.value}, ${tag}` : tag;
}

const trip = @json($trip);
const lastPosition = @json($lastPosition);
const routePoints = @json($routePoints ?? []);
const plannedPolylineInitial = @json($plannedPolyline ?? []);
const socketToken = @json($socketToken);
const wsUrl = @json($wsUrl);
const routeUtils = window.tripeagoRouteUtils;

if (document.getElementById('trip-live-map')) {
    const map = L.map('trip-live-map').setView([trip.origin_lat, trip.origin_lng], 15);
    window.tripeagoAttachMapLayers(map);

    L.circleMarker([trip.origin_lat, trip.origin_lng], { radius: 9, color: '#fff', weight: 3, fillColor: '#176078', fillOpacity: 1 }).addTo(map).bindPopup('Origen');
    L.circleMarker([trip.destination_lat, trip.destination_lng], { radius: 10, color: '#fff', weight: 3, fillColor: '#E34245', fillOpacity: 1 }).addTo(map).bindPopup('Destino');

    if (trip.status === 'requested') {
        L.circle([trip.origin_lat, trip.origin_lng], { radius: 450, color: '#85CED1', fillColor: '#85CED1', fillOpacity: 0.18 }).addTo(map);
    }

    let streetPath = (Array.isArray(plannedPolylineInitial) && plannedPolylineInitial.length >= 2)
        ? plannedPolylineInitial
        : [[trip.origin_lat, trip.origin_lng], [trip.destination_lat, trip.destination_lng]];

    const plannedLine = L.polyline(streetPath, {
        color: '#176078', weight: 5, opacity: 0.65, dashArray: '8 6'
    }).addTo(map);

    const trailLine = L.polyline([[trip.origin_lat, trip.origin_lng]], {
        color: '#00E5FF', weight: 6, opacity: 0.95
    }).addTo(map);

    let driverMarker = null;
    let lastProj = null;

    function rebuildTrailFromHistory(lat, lng) {
        if (!routeUtils || streetPath.length < 2) return null;
        const proj = routeUtils.projectOntoPolyline(lat, lng, streetPath);
        if (proj.distanceMeters <= 150) {
            trailLine.setLatLngs(routeUtils.slicePolylineUpTo(streetPath, proj));
            lastProj = proj;
        } else if (Array.isArray(routePoints) && routePoints.length > 0) {
            trailLine.setLatLngs(routePoints.map(p => [p.lat, p.lng]));
        }
        return proj;
    }

    function updateDriverMarker(lat, lng, speed) {
        const isFirst = !driverMarker;
        if (!driverMarker) {
            driverMarker = L.circleMarker([lat, lng], {
                radius: 11, color: '#FFFFFF', weight: 3, fillColor: '#FFC247', fillOpacity: 1
            }).addTo(map).bindPopup('Chofer en vivo');
        }

        if (routeUtils && streetPath.length >= 2) {
            const proj = routeUtils.projectOntoPolyline(lat, lng, streetPath);
            if (proj.distanceMeters <= 150) {
                const animPts = (!isFirst && lastProj)
                    ? routeUtils.slicePolylineBetween(streetPath, lastProj, proj)
                    : [proj.point];
                routeUtils.animateMarker(driverMarker, animPts, isFirst ? 0 : 2300);
                trailLine.setLatLngs(routeUtils.slicePolylineUpTo(streetPath, proj));
                lastProj = proj;

                const bar = document.getElementById('trip-progress-bar');
                if (bar) {
                    const pct = Math.max(12, Math.min(100, Math.round(proj.progressRatio * 100)));
                    bar.style.width = `${pct}%`;
                }
            } else {
                driverMarker.setLatLng([lat, lng]);
                trailLine.addLatLng([lat, lng]);
            }
        } else {
            driverMarker.setLatLng([lat, lng]);
            trailLine.addLatLng([lat, lng]);
        }

        map.panTo([lat, lng], { animate: true });
        const spd = document.getElementById('live-speed');
        if (spd) spd.textContent = `${Number(speed || 0).toFixed(1)} km/h`;
        const ts = document.getElementById('last-gps-time');
        if (ts) ts.textContent = `GPS ${new Date().toLocaleTimeString()}`;
    }

    if (lastPosition && lastPosition.lat && lastPosition.lng) {
        updateDriverMarker(lastPosition.lat, lastPosition.lng, lastPosition.speed_kmh);
    } else {
        map.fitBounds(plannedLine.getBounds(), { padding: [55, 55] });
    }

    if (routeUtils) {
        routeUtils.ensureStreetPolyline(
            plannedPolylineInitial,
            trip.origin_lat,
            trip.origin_lng,
            trip.destination_lat,
            trip.destination_lng
        ).then((resolved) => {
            if (Array.isArray(resolved) && resolved.length >= 2) {
                streetPath = resolved;
                plannedLine.setLatLngs(streetPath);
                if (lastPosition && lastPosition.lat && lastPosition.lng) {
                    const p = rebuildTrailFromHistory(lastPosition.lat, lastPosition.lng);
                    if (p && p.distanceMeters <= 150 && driverMarker) driverMarker.setLatLng(p.point);
                } else {
                    map.fitBounds(plannedLine.getBounds(), { padding: [55, 55] });
                }
            }
        });
    }

    if (socketToken && typeof io !== 'undefined') {
        let arrivalRedirectScheduled = false;
        function handleTripArrivalRedirect() {
            if (arrivalRedirectScheduled) return;
            arrivalRedirectScheduled = true;
            const toast = document.getElementById('passenger-arrival-toast');
            if (toast) toast.classList.remove('hidden');
            setTimeout(() => window.location.reload(), 650);
        }

        const socket = io(wsUrl, { auth: { token: socketToken }, transports: ['websocket', 'polling'] });
        if (window.tripeagoBindSessionSocketEvents) window.tripeagoBindSessionSocketEvents(socket);
        socket.on('connect', () => {
            const ind = document.getElementById('wss-indicator');
            if (ind) ind.textContent = '● WSS Activo';
            socket.emit('trip:join', { trip_id: trip.id }, (ack) => {
                if (ack?.status && ack.status !== trip.status) {
                    if (ack.status === 'completed') {
                        handleTripArrivalRedirect();
                    } else {
                        window.location.reload();
                    }
                }
            });
        });
        socket.on('trip:location', (pt) => {
            if (pt.trip_id === trip.id) updateDriverMarker(pt.lat, pt.lng, pt.speed_kmh);
        });
        socket.on('trip:arrived', (al) => {
            if (al && al.trip_id === trip.id) {
                handleTripArrivalRedirect();
            }
        });
        socket.on('trip:pago_movil', (pmEvt) => {
            if (!pmEvt || pmEvt.trip_id !== trip.id) return;
            const toast = document.getElementById('passenger-pago-movil-toast');
            const txt = document.getElementById('passenger-pago-movil-toast-text');
            if (txt && pmEvt.message) txt.textContent = pmEvt.message;
            if (toast) toast.classList.remove('hidden');
            setTimeout(() => window.location.reload(), 700);
        });
        socket.on('trip:payment_method', (evt) => {
            if (!evt || evt.trip_id !== trip.id) return;
            const pmCard = document.getElementById('passenger-pago-movil-card');
            const cashBox = document.getElementById('passenger-cash-confirmed');
            const isCash = evt.payment_method === 'cash';
            if (pmCard) pmCard.classList.toggle('hidden', isCash);
            if (cashBox) cashBox.classList.toggle('hidden', !isCash);
        });
        socket.on('trip:status', (updated) => {
            if (updated.id === trip.id && updated.status === 'completed') {
                handleTripArrivalRedirect();
            } else if (updated.id === trip.id && (updated.status !== trip.status || updated.destination_address !== trip.destination_address)) {
                window.location.reload();
            }
        });
    }

    window.copyDriverPagoMovil = function () {
        const pm = trip?.driver_pago_movil;
        if (!pm) return;
        const text = `Pago Móvil TripeaGo\nBanco: ${pm.bank}\nTeléfono: ${pm.phone}\nCédula: ${pm.cedula}\nMonto: Bs. ${Number(pm.amount_ves || 0).toFixed(2)} ($${Number(pm.amount_usd || 0).toFixed(2)})`;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                const btn = document.getElementById('btn-copy-pago-movil');
                if (btn) btn.querySelector('span:last-child').textContent = '¡Copiado!';
            }).catch(() => {});
        }
    };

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

    let pickingTripDest = false;
    let previewDestMarker = null;

    window.toggleRouteChangePanel = function () {
        const panel = document.getElementById('route-change-panel');
        if (panel) panel.classList.toggle('hidden');
    };

    window.enableTripMapDestPick = function () {
        pickingTripDest = !pickingTripDest;
        const hint = document.getElementById('trip-map-pick-hint');
        const btn = document.getElementById('trip-pick-dest-btn');
        if (hint) hint.classList.toggle('hidden', !pickingTripDest);
        if (btn) btn.classList.toggle('bg-amarillo-soft', pickingTripDest);
        map.getContainer().style.cursor = pickingTripDest ? 'crosshair' : '';
    };

    function setNewTripDestination(label, lat, lng) {
        const addrEl = document.getElementById('new_destination_address');
        const latEl = document.getElementById('new_destination_lat');
        const lngEl = document.getElementById('new_destination_lng');
        if (addrEl) addrEl.value = label;
        if (latEl) latEl.value = Number(lat).toFixed(6);
        if (lngEl) lngEl.value = Number(lng).toFixed(6);
        if (!previewDestMarker) {
            previewDestMarker = L.circleMarker([lat, lng], { radius: 10, color: '#FFFFFF', weight: 3, fillColor: '#14696C', fillOpacity: 1 }).addTo(map);
        } else {
            previewDestMarker.setLatLng([lat, lng]);
        }
        previewDestMarker.bindPopup(`Nuevo destino: ${label}`).openPopup();
    }

    map.on('click', async function (e) {
        if (!pickingTripDest) return;
        const lat = e.latlng.lat;
        const lng = e.latlng.lng;
        setNewTripDestination(`${lat.toFixed(4)}, ${lng.toFixed(4)}`, lat, lng);
        try {
            const r = await fetch(`${REVERSE_URL}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`, { headers: { 'Accept': 'application/json' } });
            if (r.ok) {
                const d = await r.json();
                if (d.label) setNewTripDestination(d.label, lat, lng);
            }
        } catch {}
        pickingTripDest = false;
        map.getContainer().style.cursor = '';
        const hint = document.getElementById('trip-map-pick-hint');
        if (hint) hint.classList.add('hidden');
    });

    const newDestInput = document.getElementById('new_destination_address');
    const newDestSug = document.getElementById('trip-dest-suggestions');
    let destTimer = null;

    function renderTripSuggestions(items) {
        if (!newDestSug) return;
        if (!items || !items.length) {
            newDestSug.classList.add('hidden');
            newDestSug.innerHTML = '';
            return;
        }
        newDestSug.innerHTML = '';
        items.forEach(item => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'w-full text-left px-3 py-2 text-xs hover:bg-aqua-tint text-azul-caribe font-medium cursor-pointer block';
            btn.textContent = item.label;
            btn.onclick = () => {
                setNewTripDestination(item.label, item.lat, item.lng);
                newDestSug.classList.add('hidden');
            };
            newDestSug.appendChild(btn);
        });
        newDestSug.classList.remove('hidden');
    }

    if (newDestInput && newDestSug) {
        newDestInput.addEventListener('input', () => {
            const q = newDestInput.value.trim();
            if (q.length < 2) { renderTripSuggestions([]); return; }
            const normQ = q.toLowerCase();
            const localMatches = QUICK_PLACES.filter(p => p.label.toLowerCase().includes(normQ));
            if (localMatches.length) renderTripSuggestions(localMatches);
            clearTimeout(destTimer);
            destTimer = setTimeout(async () => {
                try {
                    const r = await fetch(`${SEARCH_URL}?q=${encodeURIComponent(q)}&limit=5`, { headers: { 'Accept': 'application/json' } });
                    if (r.ok) {
                        const d = await r.json();
                        const merged = [...localMatches, ...(d.results || [])].slice(0, 6);
                        renderTripSuggestions(merged);
                    }
                } catch {}
            }, 250);
        });
        document.addEventListener('click', (ev) => {
            if (!newDestSug.contains(ev.target) && ev.target !== newDestInput) {
                newDestSug.classList.add('hidden');
            }
        });
    }
}

function shareActiveTripRoute() {
    const shareText = `TripeaGo • Viaje en curso: {{ addslashes($trip['origin_address']) }} → {{ addslashes($trip['destination_address']) }}. ${window.location.href}`;
    if (navigator.share) {
        navigator.share({ title: 'Mi ruta en TripeaGo', text: shareText, url: window.location.href }).catch(() => {});
        return;
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(shareText).then(() => {
            const lbl = document.getElementById('trip-share-label');
            if (lbl) {
                lbl.textContent = '¡Ruta copiada!';
                setTimeout(() => { lbl.textContent = 'Compartir Ruta'; }, 2500);
            }
        });
    }
}
</script>
@endpush
