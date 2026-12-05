<?php

namespace App\Http\Controllers;

use App\Services\ServiceClients;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController
{
    public function __construct(private readonly ServiceClients $clients) {}

    private function fetchBcvRate(): float
    {
        try {
            $r = $this->clients->python()->get('/fares/rate');
            if ($r->successful()) {
                return (float) ($r->json('rate') ?? 47.00);
            }
        } catch (\Throwable) {
            // fallback
        }
        return 47.00;
    }

    /** Pantalla 10 Figma: Central TripeaGo Admin — Mapa en vivo, Vueltas en monitoreo, Alertas y Panas por aprobar */
    public function dashboard(): View
    {
        $activeTrips = [];
        $drivers = [];
        $metrics = null;
        $alerts = [];

        try {
            $rTrips = $this->clients->node()->get('/api/admin/trips/active');
            if ($rTrips->successful()) {
                $activeTrips = $rTrips->json('trips', []);
            }
            $rDrivers = $this->clients->node()->get('/api/admin/drivers');
            if ($rDrivers->successful()) {
                $drivers = $rDrivers->json('drivers', []);
            }
        } catch (\Throwable) {
            // parcial
        }

        try {
            $rMetrics = $this->clients->python()->get('/analytics/metrics');
            if ($rMetrics->successful()) {
                $metrics = $rMetrics->json();
            }
            $rAlerts = $this->clients->python()->get('/analytics/alerts?limit=30');
            if ($rAlerts->successful()) {
                $alerts = $rAlerts->json('alerts', []);
            }
        } catch (\Throwable) {
            // tolerante a caída temporal de Python
        }

        return view('admin.dashboard', [
            'user' => session('user'),
            'activeTrips' => $activeTrips,
            'drivers' => $drivers,
            'metrics' => $metrics,
            'alerts' => $alerts,
            'socketToken' => $this->clients->fetchSocketToken(),
            'wsUrl' => config('services.node.public_ws_url'),
        ]);
    }

    /** Pantalla 10b Figma: Gestión de Panas (Pasajeros) — CU-14 */
    public function panas(): View
    {
        $users = [];
        try {
            $r = $this->clients->node()->get('/api/admin/users');
            if ($r->successful()) {
                $users = $r->json('users', []);
            }
        } catch (\Throwable) {
        }

        return view('admin.panas', [
            'user' => session('user'),
            'users' => $users,
            'bcvRate' => $this->fetchBcvRate(),
        ]);
    }

    /** Pantalla 10c Figma: Gestión de Conductores — CU-15 */
    public function conductores(): View
    {
        $drivers = [];
        try {
            $r = $this->clients->node()->get('/api/admin/drivers');
            if ($r->successful()) {
                $drivers = $r->json('drivers', []);
            }
        } catch (\Throwable) {
        }

        return view('admin.conductores', [
            'user' => session('user'),
            'drivers' => $drivers,
            'bcvRate' => $this->fetchBcvRate(),
        ]);
    }

    /** Pantalla 10d Figma: Historial y Monitoreo de Viajes — CU-16 / CU-08 */
    public function viajes(): View
    {
        $trips = [];
        try {
            $r = $this->clients->node()->get('/api/trips/history?limit=100');
            if ($r->successful()) {
                $trips = $r->json('trips', []);
            }
        } catch (\Throwable) {
        }

        return view('admin.viajes', [
            'user' => session('user'),
            'trips' => $trips,
            'bcvRate' => $this->fetchBcvRate(),
        ]);
    }

    /** Pantalla 10e Figma: Reportes Financieros y Operativos — CU-18 */
    public function reportes(): View
    {
        $metrics = null;
        $ranking = [];
        try {
            $rM = $this->clients->python()->get('/analytics/metrics');
            if ($rM->successful()) {
                $metrics = $rM->json();
            }
            $rR = $this->clients->python()->get('/analytics/drivers/ranking?limit=15');
            if ($rR->successful()) {
                $ranking = $rR->json('ranking', []);
            }
        } catch (\Throwable) {
        }

        return view('admin.reportes', [
            'user' => session('user'),
            'metrics' => $metrics,
            'ranking' => $ranking,
        ]);
    }

    /** Pantalla 10f Figma: Gestión de Administradores — CU-14 */
    public function administradores(): View
    {
        $users = [];
        try {
            $r = $this->clients->node()->get('/api/admin/users?role=admin');
            if ($r->successful()) {
                $users = $r->json('users', []);
            }
        } catch (\Throwable) {
        }

        return view('admin.administradores', [
            'user' => session('user'),
            'users' => $users,
            'bcvRate' => $this->fetchBcvRate(),
        ]);
    }

    /** CU-14: Crear nuevo administrador o usuario del tenant */
    public function createUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,passenger,driver'],
            'license_number' => ['nullable', 'string', 'max:60'],
        ]);

        try {
            $resp = $this->clients->node()->post('/api/admin/users', $validated);
        } catch (\Throwable) {
            return back()->withInput()->with('error', 'Timeout creando el usuario.');
        }

        if (!$resp->successful()) {
            return back()->withInput()->with('error', ServiceClients::extractError($resp, 'No se pudo crear el usuario.'));
        }

        $roleName = match ($validated['role']) {
            'admin' => 'Administrador',
            'driver' => 'Conductor',
            default => 'Pasajero',
        };

        return back()->with('success', "{$roleName} '{$validated['full_name']}' creado correctamente.");
    }

    /** CU-14: Activar/desactivar usuario */
    public function updateUserStatus(Request $request, string $id): RedirectResponse
    {
        $isActive = filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN);

        try {
            $resp = $this->clients->node()->patch("/api/admin/users/{$id}/status", ['is_active' => $isActive]);
        } catch (\Throwable) {
            return back()->with('error', 'Timeout actualizando usuario.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo actualizar el usuario.'));
        }

        return back()->with('success', 'Estado de la cuenta actualizado.');
    }

    /** CU-15: Aprobar o rechazar conductor */
    public function updateDriverApproval(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'approval_status' => ['required', 'in:approved,rejected,pending'],
        ]);

        try {
            $resp = $this->clients->node()->patch("/api/admin/drivers/{$id}/approval", $validated);
        } catch (\Throwable) {
            return back()->with('error', 'Timeout actualizando aprobación del conductor.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo actualizar el conductor.'));
        }

        return back()->with('success', 'Estado de aprobación del conductor actualizado.');
    }
}
