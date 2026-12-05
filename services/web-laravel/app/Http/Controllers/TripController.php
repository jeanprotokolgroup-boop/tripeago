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
        try {
            $resp = $this->clients->node()->get("/api/trips/{$id}");
        } catch (\Throwable) {
            return redirect()->route('passenger.dashboard')->with('error', 'No se pudo consultar el viaje.');
        }

        if (!$resp->successful()) {
            return redirect()->route('passenger.dashboard')->with('error', ServiceClients::extractError($resp, 'Viaje no encontrado.'));
        }

        $routePoints = [];
        try {
            $routeResp = $this->clients->python()->get("/analytics/trips/{$id}/route");
            if ($routeResp->successful()) {
                $routePoints = $routeResp->json('points', []);
            }
        } catch (\Throwable) {
            // opcional si Python no responde
        }

        return view('passenger.trip', [
            'user' => session('user'),
            'trip' => $resp->json('trip'),
            'lastPosition' => $resp->json('last_position'),
            'routePoints' => $routePoints,
            'socketToken' => $this->clients->fetchSocketToken(),
            'wsUrl' => config('services.node.public_ws_url'),
        ]);
    }

    /** CU-06: Cancelar viaje (Node bloquea 409 si está in_progress) */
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
        $trips = [];
        $profile = ['user' => session('user')];

        try {
            $histResp = $this->clients->node()->get('/api/trips/history');
            if ($histResp->successful()) {
                $trips = $histResp->json('trips', []);
            }
            $meResp = $this->clients->node()->get('/api/auth/me');
            if ($meResp->successful()) {
                $profile = $meResp->json();
                session(['user' => $profile['user']]);
            }
        } catch (\Throwable) {
            // renderizar vista con los datos disponibles
        }

        return view('passenger.history', [
            'user' => $profile['user'] ?? session('user'),
            'trips' => $trips,
        ]);
    }
}
