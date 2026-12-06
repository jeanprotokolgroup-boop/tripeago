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
        return $this->clients->getCachedBcvRate();
    }

    /** Pantalla 10 Figma: Central TripeaGo Admin — Mapa en vivo, Vueltas en monitoreo, Alertas y Panas por aprobar */
    public function dashboard(): View
    {
        $responses = $this->clients->parallel([
            'trips' => ['service' => 'node', 'path' => '/api/admin/trips/active'],
            'drivers' => ['service' => 'node', 'path' => '/api/admin/drivers'],
            'metrics' => ['service' => 'python', 'path' => '/analytics/metrics'],
            'alerts' => ['service' => 'python', 'path' => '/analytics/alerts?limit=30'],
            'socket' => ['service' => 'node', 'method' => 'post', 'path' => '/api/auth/socket-token'],
        ]);

        return view('admin.dashboard', [
            'user' => session('user'),
            'activeTrips' => $responses['trips']?->json('trips', []) ?? [],
            'drivers' => $responses['drivers']?->json('drivers', []) ?? [],
            'metrics' => $responses['metrics']?->json(),
            'alerts' => $responses['alerts']?->json('alerts', []) ?? [],
            'socketToken' => $responses['socket']?->json('socket_token'),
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
        $responses = $this->clients->parallel([
            'metrics' => ['service' => 'python', 'path' => '/analytics/metrics'],
            'ranking' => ['service' => 'python', 'path' => '/analytics/drivers/ranking?limit=15'],
        ]);

        return view('admin.reportes', [
            'user' => session('user'),
            'metrics' => $responses['metrics']?->json(),
            'ranking' => $responses['ranking']?->json('ranking', []) ?? [],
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

    /** CU-14 / CU-15: Crear nuevo administrador, conductor (con licencia/vehículo/avatar) o pasajero */
    public function createUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,passenger,driver'],
            'license_number' => ['nullable', 'string', 'max:60'],
            'approval_status' => ['nullable', 'in:approved,pending'],
            'avatar_url' => ['nullable', 'string', 'max:220000'],
            'plate' => ['nullable', 'string', 'max:20'],
            'brand' => ['nullable', 'string', 'max:60'],
            'model' => ['nullable', 'string', 'max:60'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:2035'],
            'color' => ['nullable', 'string', 'max:40'],
            'category' => ['nullable', 'in:standard,comfort,xl,moto'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:12'],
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
