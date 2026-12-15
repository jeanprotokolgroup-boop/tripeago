<?php

namespace App\Http\Controllers;

use App\Services\ServiceClients;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController
{
    public function __construct(private readonly ServiceClients $clients) {}

    /** Panel del Chofer: disponibilidad (CU-10), vehículo (CU-09), solicitudes (CU-11), viaje activo y GPS WSS (CU-12/13) */
    public function dashboard(): View
    {
        $profile = ['user' => session('user'), 'driver_profile' => session('driver_profile'), 'vehicle' => session('vehicle')];

        $responses = $this->clients->parallel([
            'me' => ['service' => 'auth', 'path' => '/api/auth/me'],
            'active' => ['service' => 'node', 'path' => '/api/trips/active/current'],
            'available' => ['service' => 'node', 'path' => '/api/trips/available'],
            'history' => ['service' => 'node', 'path' => '/api/trips/history?limit=15'],
            'socket' => ['service' => 'auth', 'method' => 'post', 'path' => '/api/auth/socket-token'],
        ]);

        if ($responses['me']) {
            $profile = $responses['me']->json();
            session([
                'user' => $profile['user'],
                'driver_profile' => $profile['driver_profile'] ?? null,
                'vehicle' => $profile['vehicle'] ?? null,
            ]);
        }

        $activeTrip = $responses['active']?->json('trip');
        $availableTrips = (!$activeTrip && ($profile['driver_profile']['approval_status'] ?? '') === 'approved')
            ? ($responses['available']?->json('trips', []) ?? [])
            : [];
        $history = $responses['history']?->json('trips', []) ?? [];

        $plannedPolyline = [];
        $routePoints = [];
        if ($activeTrip && !empty($activeTrip['id'])) {
            try {
                $routeResp = $this->clients->python()->get("/analytics/trips/{$activeTrip['id']}/route");
                if ($routeResp->successful()) {
                    $plannedPolyline = $routeResp->json('planned_polyline', []) ?? [];
                    $routePoints = $routeResp->json('points', []) ?? [];
                }
            } catch (\Throwable) {
                // fallback cliente OSRM
            }
        }

        return view('driver.dashboard', [
            'user' => $profile['user'],
            'driverProfile' => $profile['driver_profile'] ?? null,
            'vehicle' => $profile['vehicle'] ?? null,
            'activeTrip' => $activeTrip,
            'availableTrips' => $availableTrips,
            'history' => $history,
            'plannedPolyline' => $plannedPolyline,
            'routePoints' => $routePoints,
            'socketToken' => $responses['socket']?->json('socket_token'),
            'wsUrl' => config('services.node.public_ws_url'),
        ]);
    }

    /** Pantalla 9b Figma: Datos del Conductor & Ficha del Vehículo (CU-09) */
    public function data(): View
    {
        $profile = ['user' => session('user'), 'driver_profile' => session('driver_profile'), 'vehicle' => session('vehicle')];
        try {
            $meResp = $this->clients->authApi()->get('/api/auth/me');
            if ($meResp->successful()) {
                $profile = $meResp->json();
                session([
                    'user' => $profile['user'],
                    'driver_profile' => $profile['driver_profile'] ?? null,
                    'vehicle' => $profile['vehicle'] ?? null,
                ]);
            }
        } catch (\Throwable) {
            // usar datos de sesión
        }

        return view('driver.data', [
            'user' => $profile['user'],
            'driverProfile' => $profile['driver_profile'] ?? null,
            'vehicle' => $profile['vehicle'] ?? null,
        ]);
    }

    /** Pantalla 9c Figma: Billetera y Pago Móvil / USDT */
    public function wallet(): View
    {
        $history = [];
        $wallet = session('driver_wallet', [
            'banco' => 'Banco Banesco (0134)',
            'telefono' => session('user.phone') ?: '0414-7788990',
            'cedula' => 'V-18.442.119',
            'usdt_email' => session('user.email') ?: '',
            'binance_id' => '482910443',
        ]);

        $responses = $this->clients->parallel([
            'history' => ['service' => 'node', 'path' => '/api/trips/history?limit=50'],
            'wallet' => ['service' => 'node', 'path' => '/api/driver/wallet'],
        ]);

        if ($responses['history']) {
            $history = $responses['history']->json('trips', []) ?? [];
        }
        if ($responses['wallet'] && is_array($responses['wallet']->json('wallet'))) {
            $wallet = array_merge($wallet, $responses['wallet']->json('wallet'));
            session(['driver_wallet' => $wallet]);
        }

        return view('driver.wallet', [
            'user' => session('user'),
            'driverProfile' => session('driver_profile'),
            'history' => $history,
            'wallet' => $wallet,
        ]);
    }

    public function saveWallet(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'banco' => ['required', 'string', 'max:80'],
            'telefono' => ['required', 'string', 'max:40'],
            'cedula' => ['required', 'string', 'max:30'],
            'usdt_email' => ['nullable', 'email', 'max:180'],
            'binance_id' => ['nullable', 'string', 'max:60'],
        ]);

        try {
            $resp = $this->clients->node()->put('/api/driver/wallet', $validated);
            if (!$resp->successful()) {
                return back()->with('error', ServiceClients::extractError($resp, 'No se pudieron guardar los datos de cobro.'));
            }
            if (is_array($resp->json('wallet'))) {
                session(['driver_wallet' => $resp->json('wallet')]);
            } else {
                session(['driver_wallet' => $validated]);
            }
        } catch (\Throwable) {
            return back()->with('error', 'Timeout guardando los datos de Pago Móvil.');
        }

        return back()->with('success', 'Datos de Pago Móvil y USDT guardados. Se enviarán automáticamente al pasajero cuando aceptes una carrerita.');
    }

    /** CU-09: Registrar o actualizar vehículo */
    public function saveVehicle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plate' => ['required', 'string', 'max:20'],
            'brand' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:60'],
            'year' => ['required', 'integer', 'min:1980', 'max:2035'],
            'color' => ['required', 'string', 'max:40'],
            'category' => ['required', 'in:standard,comfort,xl,moto'],
            'seats' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        try {
            $resp = $this->clients->node()->put('/api/driver/vehicle', $validated);
        } catch (\Throwable) {
            return back()->with('error', 'Timeout guardando los datos del vehículo.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo guardar el vehículo.'));
        }

        session(['vehicle' => $resp->json('vehicle')]);
        if ($resp->json('driver_profile')) {
            session(['driver_profile' => $resp->json('driver_profile')]);
        }

        if ($resp->json('suspended_for_approval')) {
            $changedFields = $resp->json('changed_fields', []);
            $fieldsLabel = is_array($changedFields) && $changedFields !== []
                ? ' (' . implode(', ', $changedFields) . ')'
                : '';

            return back()->with(
                'warning_suspension',
                "Realizaste cambios en los datos de tu vehículo{$fieldsLabel}. Tu ruedo ha sido suspendido automáticamente hasta presentar los documentos del cambio ante la Administración y recibir aprobación. Se activó una alerta de solicitud pendiente para el Administrador."
            );
        }

        return back()->with('success', '¡Datos de tu nave actualizados!');
    }

    /** CU-10: Cambiar disponibilidad En el ruedo / Desconectado */
    public function toggleAvailability(Request $request): RedirectResponse
    {
        $isOnline = filter_var($request->input('is_online'), FILTER_VALIDATE_BOOLEAN);

        try {
            $resp = $this->clients->node()->patch('/api/driver/availability', ['is_online' => $isOnline]);
        } catch (\Throwable) {
            return back()->with('error', 'Timeout cambiando disponibilidad.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo cambiar la disponibilidad.'));
        }

        session(['driver_profile' => $resp->json('driver_profile')]);
        return back()->with('success', $isOnline ? '¡Estás activo en el ruedo!' : 'Te desconectaste del ruedo.');
    }

    /** CU-11: Aceptar solicitud */
    public function acceptTrip(string $id): RedirectResponse
    {
        try {
            $resp = $this->clients->node()->post("/api/trips/{$id}/accept");
        } catch (\Throwable) {
            return back()->with('error', 'Timeout aceptando la carrerita.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo aceptar la solicitud.'));
        }

        return redirect()->route('driver.dashboard')->with('success', '¡Agarraste el viaje! Dirígete a buscar al pana.');
    }

    /** CU-11: Rechazar solicitud (sigue disponible para otros choferes) */
    public function rejectTrip(string $id): RedirectResponse
    {
        try {
            $this->clients->node()->post("/api/trips/{$id}/reject");
        } catch (\Throwable) {
            // ignorar timeout en descarte
        }
        return redirect()->route('driver.dashboard')->with('success', 'Solicitud omitida.');
    }

    /** CU-12: Iniciar viaje (accepted -> in_progress) */
    public function startTrip(string $id): RedirectResponse
    {
        try {
            $resp = $this->clients->node()->post("/api/trips/{$id}/start");
        } catch (\Throwable) {
            return back()->with('error', 'Timeout iniciando el viaje.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo iniciar el viaje.'));
        }

        return redirect()->route('driver.dashboard')
            ->with('success', '¡Viaje en curso! Transmisión GPS por WSS activada cada 4 segundos.');
    }

    /** CU-12: Completar viaje (in_progress -> completed, calcula tarifa real en Python) */
    public function completeTrip(string $id): RedirectResponse
    {
        try {
            $resp = $this->clients->node()->post("/api/trips/{$id}/complete");
        } catch (\Throwable) {
            return back()->with('error', 'Timeout completando el viaje.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo finalizar el viaje.'));
        }

        $finalUsd = number_format((float) $resp->json('trip.final_fare_usd'), 2);
        $finalVes = number_format((float) $resp->json('trip.final_fare_ves'), 2);
        $destAddr = (string) ($resp->json('trip.destination_address') ?? 'Destino');
        $tripId = (string) ($resp->json('trip.id') ?? $id);

        return redirect()->route('driver.dashboard')
            ->with('arrival_alert', [
                'trip_id' => $tripId,
                'destination' => $destAddr,
                'final_usd' => $finalUsd,
                'final_ves' => $finalVes,
            ])
            ->with('success', "¡Llegada al destino confirmada! Viaje completado — Tarifa final: \${$finalUsd} (Bs. {$finalVes}). Pasajero notificado para calificar y alerta enviada a Central Admin.");
    }
}
