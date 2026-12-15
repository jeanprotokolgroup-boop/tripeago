<?php

namespace App\Http\Controllers;

use App\Services\ServiceClients;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripController
{
    public function __construct(private readonly ServiceClients $clients) {}

    /** CU-04: Proxy HTTP a Python POST /fares/quote (sin exponer JWT al navegador) */
    public function quote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'origin_lat' => ['nullable', 'numeric'],
            'origin_lng' => ['nullable', 'numeric'],
            'destination_lat' => ['nullable', 'numeric'],
            'destination_lng' => ['nullable', 'numeric'],
            'origin_address' => ['nullable', 'string', 'max:255'],
            'destination_address' => ['nullable', 'string', 'max:255'],
            'vehicle_category' => ['nullable', 'in:standard,comfort,xl,moto'],
        ]);

        try {
            $resp = $this->clients->python()->post('/fares/quote', $validated);
            return response()->json($resp->json(), $resp->status());
        } catch (\Throwable) {
            return response()->json([
                'error' => 'El servicio de cotización no respondió dentro de 2 s.',
            ], 504);
        }
    }

    /** Autocompletado de calles, sectores y localidades vía Python */
    public function searchPlaces(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $limit = max(1, min(10, (int) $request->query('limit', 6)));
        if (mb_strlen($q) < 2) {
            return response()->json(['query' => $q, 'results' => []]);
        }

        try {
            $resp = $this->clients->python()->get('/fares/autocomplete', [
                'q' => $q,
                'limit' => $limit,
            ]);
            if ($resp->successful()) {
                return response()->json($resp->json(), 200);
            }
        } catch (\Throwable) {
            // degradación silenciosa para usar catálogo local en cliente
        }

        return response()->json(['query' => $q, 'results' => []]);
    }

    /** Geocodificación inversa de coordenadas GPS -> nombre de calle y localidad */
    public function reversePlace(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
        ]);

        try {
            $resp = $this->clients->python()->get('/fares/reverse', [
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
            ]);
            return response()->json($resp->json(), $resp->status());
        } catch (\Throwable) {
            return response()->json(['error' => 'No se pudo resolver la localidad'], 504);
        }
    }

    /** CU-03: Crear solicitud de viaje vía Node */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'origin_address' => ['required', 'string', 'max:255'],
            'origin_lat' => ['required', 'numeric'],
            'origin_lng' => ['required', 'numeric'],
            'destination_address' => ['required', 'string', 'max:255'],
            'destination_lat' => ['required', 'numeric'],
            'destination_lng' => ['required', 'numeric'],
            'vehicle_category' => ['required', 'in:standard,comfort,xl,moto'],
        ]);

        try {
            $resp = $this->clients->node()->post('/api/trips', $validated);
        } catch (\Throwable) {
            return back()->withInput()->with('error', 'No se pudo solicitar el viaje (timeout 2s).');
        }

        if (!$resp->successful()) {
            return back()->withInput()->with('error', ServiceClients::extractError($resp, 'Error al crear la carrerita.'));
        }

        $tripId = $resp->json('trip.id');
        return redirect()->route('passenger.trips.show', ['id' => $tripId])
            ->with('success', '¡Carrerita solicitada! Buscando un pana cerca de ti...');
    }

    /** CU-05 / CU-06 / CU-07: Seguimiento en vivo por WSS (socket_token 5 min) + Cancelación + Calificación */
    public function show(string $id): View|RedirectResponse
    {
        $responses = $this->clients->parallel([
            'trip' => ['service' => 'node', 'path' => "/api/trips/{$id}"],
            'route' => ['service' => 'python', 'path' => "/analytics/trips/{$id}/route"],
            'socket' => ['service' => 'auth', 'method' => 'post', 'path' => '/api/auth/socket-token'],
        ]);

        if (!$responses['trip']) {
            return redirect()->route('passenger.dashboard')->with('error', 'No se pudo consultar el viaje.');
        }

        return view('passenger.trip', [
            'user' => session('user'),
            'trip' => $responses['trip']->json('trip'),
            'lastPosition' => $responses['trip']->json('last_position'),
            'routePoints' => $responses['route']?->json('points', []) ?? [],
            'plannedPolyline' => $responses['route']?->json('planned_polyline', []) ?? [],
            'socketToken' => $responses['socket']?->json('socket_token'),
            'wsUrl' => config('services.node.public_ws_url'),
        ]);
    }

    /** CU-06: Cancelar viaje activo (requested, accepted o in_progress) */
    public function cancel(Request $request, string $id): RedirectResponse
    {
        try {
            $resp = $this->clients->node()->post("/api/trips/{$id}/cancel", [
                'reason' => $request->input('reason', 'Cancelado por el pasajero'),
            ]);
        } catch (\Throwable) {
            return back()->with('error', 'Timeout intentando cancelar el viaje.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo cancelar el viaje.'));
        }

        return redirect()->route('passenger.trips.show', ['id' => $id])
            ->with('success', 'Carrerita cancelada correctamente.');
    }

    /** Cambiar ruta / destino de un viaje activo con recotización automática */
    public function updateRoute(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'destination_address' => ['required', 'string', 'max:255'],
            'destination_lat' => ['required', 'numeric'],
            'destination_lng' => ['required', 'numeric'],
            'observacion' => ['nullable', 'string', 'max:240'],
        ]);

        try {
            $resp = $this->clients->node()->patch("/api/trips/{$id}/route", [
                'destination_address' => $validated['destination_address'],
                'destination_lat' => (float) $validated['destination_lat'],
                'destination_lng' => (float) $validated['destination_lng'],
            ]);
        } catch (\Throwable) {
            return back()->withInput()->with('error', 'Timeout intentando cambiar la ruta del viaje.');
        }

        if (!$resp->successful()) {
            return back()->withInput()->with('error', ServiceClients::extractError($resp, 'No se pudo cambiar la ruta.'));
        }

        try {
            $obs = trim((string) ($validated['observacion'] ?? ''));
            $this->clients->python()->post('/telemetry/alerts/manual', [
                'trip_id' => $id,
                'motivo_alerta' => 'cambio_ruta',
                'observacion' => $obs !== '' ? $obs : ('Nuevo destino: ' . $validated['destination_address']),
                'lat' => (float) $validated['destination_lat'],
                'lng' => (float) $validated['destination_lng'],
                'reporter_id' => session('user.id'),
            ]);
        } catch (\Throwable) {
            // No bloquear cambio de ruta si Python tarda en registrar la alerta informativa
        }

        return redirect()->route('passenger.trips.show', ['id' => $id])
            ->with('success', '¡Ruta actualizada! Nuevo destino: ' . $validated['destination_address']);
    }

    /** Cambiar método de pago del viaje (cancelar mensaje de Pago Móvil indicando pago en efectivo) */
    public function updatePaymentMethod(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,pago_movil'],
        ]);

        try {
            $resp = $this->clients->node()->patch("/api/trips/{$id}/payment-method", [
                'payment_method' => $validated['payment_method'],
            ]);
        } catch (\Throwable) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Timeout actualizando el método de pago.'], 504);
            }
            return back()->with('error', 'Timeout actualizando el método de pago.');
        }

        if (!$resp->successful()) {
            $err = ServiceClients::extractError($resp, 'No se pudo actualizar el método de pago.');
            if ($request->expectsJson()) {
                return response()->json(['error' => $err], $resp->status());
            }
            return back()->with('error', $err);
        }

        $paymentMethod = $validated['payment_method'];
        $msg = $paymentMethod === 'cash'
            ? 'Mensaje de Pago Móvil cancelado. Le avisamos a tu chofer que pagarás en efectivo.'
            : 'Mostrando nuevamente los datos de Pago Móvil del chofer.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'payment_method' => $paymentMethod,
                'message' => $msg,
            ]);
        }

        return redirect()->route('passenger.trips.show', ['id' => $id])->with('success', $msg);
    }

    /** CU-07: Calificar conductor (1–5) */
    public function rate(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $resp = $this->clients->node()->post("/api/trips/{$id}/rating", $validated);
        } catch (\Throwable) {
            return back()->with('error', 'Timeout al enviar calificación.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo registrar la calificación.'));
        }

        return redirect()->route('passenger.trips.show', ['id' => $id])
            ->with('success', '¡Gracias por calificar a tu pana!');
    }

    /** CU-08 & CU-02: Historial de viajes y edición de perfil */
    public function history(): View
    {
        $responses = $this->clients->parallel([
            'history' => ['service' => 'node', 'path' => '/api/trips/history'],
            'me' => ['service' => 'auth', 'path' => '/api/auth/me'],
        ]);

        $trips = $responses['history']?->json('trips', []) ?? [];
        $profile = ['user' => session('user')];
        if ($responses['me']) {
            $profile = $responses['me']->json();
            session(['user' => $profile['user']]);
        }

        return view('passenger.history', [
            'user' => $profile['user'] ?? session('user'),
            'trips' => $trips,
        ]);
    }

    /** Pantalla 6b Figma: Alerta en Ruta durante viaje activo */
    public function showAlert(string $id): View|RedirectResponse
    {
        $responses = $this->clients->parallel([
            'trip' => ['service' => 'node', 'path' => "/api/trips/{$id}"],
            'route' => ['service' => 'python', 'path' => "/analytics/trips/{$id}/route"],
        ]);

        if (!$responses['trip']) {
            return redirect()->route('passenger.dashboard')->with('error', 'No se pudo cargar la alerta para este viaje.');
        }

        return view('passenger.alert', [
            'user' => session('user'),
            'trip' => $responses['trip']->json('trip'),
            'lastPosition' => $responses['trip']->json('last_position'),
            'plannedPolyline' => $responses['route']?->json('planned_polyline', []) ?? [],
        ]);
    }

    /** Registra alerta manual y ejecuta acción real (cancelación o cambio de ruta) */
    public function submitAlert(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'motivo_alerta' => ['required', 'in:cambio_ruta,cancelacion_carrera,otros'],
            'observacion' => ['nullable', 'string', 'max:240'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'destination_address' => ['nullable', 'string', 'max:255'],
            'destination_lat' => ['nullable', 'numeric'],
            'destination_lng' => ['nullable', 'numeric'],
        ]);

        $motivo = $validated['motivo_alerta'];
        $obs = trim((string) ($validated['observacion'] ?? ''));

        if ($motivo === 'cancelacion_carrera') {
            try {
                $this->clients->python()->post('/telemetry/alerts/manual', [
                    'trip_id' => $id,
                    'motivo_alerta' => 'cancelacion_carrera',
                    'observacion' => $obs !== '' ? $obs : 'Cancelación solicitada por el pasajero',
                    'lat' => isset($validated['lat']) ? (float) $validated['lat'] : null,
                    'lng' => isset($validated['lng']) ? (float) $validated['lng'] : null,
                    'reporter_id' => session('user.id'),
                ]);
            } catch (\Throwable) {
            }

            try {
                $cancelResp = $this->clients->node()->post("/api/trips/{$id}/cancel", [
                    'reason' => $obs !== '' ? $obs : 'Cancelación solicitada desde Alerta en Ruta',
                ]);
            } catch (\Throwable) {
                return back()->withInput()->with('error', 'Timeout intentando cancelar la carrerita.');
            }

            if (!$cancelResp->successful()) {
                return back()->withInput()->with('error', ServiceClients::extractError($cancelResp, 'No se pudo cancelar la carrerita.'));
            }

            return redirect()->route('passenger.trips.show', ['id' => $id])
                ->with('success', 'Carrerita cancelada y alerta registrada en Central Admin.');
        }

        if (
            $motivo === 'cambio_ruta'
            && !empty($validated['destination_address'])
            && isset($validated['destination_lat'], $validated['destination_lng'])
        ) {
            try {
                $routeResp = $this->clients->node()->patch("/api/trips/{$id}/route", [
                    'destination_address' => $validated['destination_address'],
                    'destination_lat' => (float) $validated['destination_lat'],
                    'destination_lng' => (float) $validated['destination_lng'],
                ]);
            } catch (\Throwable) {
                return back()->withInput()->with('error', 'Timeout intentando actualizar la ruta.');
            }

            if (!$routeResp->successful()) {
                return back()->withInput()->with('error', ServiceClients::extractError($routeResp, 'No se pudo cambiar la ruta.'));
            }

            try {
                $this->clients->python()->post('/telemetry/alerts/manual', [
                    'trip_id' => $id,
                    'motivo_alerta' => 'cambio_ruta',
                    'observacion' => $obs !== '' ? $obs : ('Nuevo destino: ' . $validated['destination_address']),
                    'lat' => (float) $validated['destination_lat'],
                    'lng' => (float) $validated['destination_lng'],
                    'reporter_id' => session('user.id'),
                ]);
            } catch (\Throwable) {
            }

            return redirect()->route('passenger.trips.show', ['id' => $id])
                ->with('success', '¡Ruta cambiada correctamente! Se notificó al chofer y a Central Admin.');
        }

        try {
            $resp = $this->clients->python()->post('/telemetry/alerts/manual', [
                'trip_id' => $id,
                'motivo_alerta' => $motivo,
                'observacion' => $obs,
                'lat' => isset($validated['lat']) ? (float) $validated['lat'] : null,
                'lng' => isset($validated['lng']) ? (float) $validated['lng'] : null,
                'reporter_id' => session('user.id'),
            ]);
        } catch (\Throwable) {
            return back()->withInput()->with('error', 'No se pudo enviar la alerta en este momento (timeout).');
        }

        if (!$resp->successful()) {
            return back()->withInput()->with('error', ServiceClients::extractError($resp, 'No se pudo registrar la alerta.'));
        }

        $labels = [
            'cambio_ruta' => 'Cambio de ruta',
            'cancelacion_carrera' => 'Cancelación de carrera',
            'otros' => 'Otros',
        ];
        $label = $labels[$motivo] ?? 'Alerta';

        return back()->with('success', "Alerta registrada ({$label}). Monitoreo en vivo activado en Central Admin.");
    }
}
