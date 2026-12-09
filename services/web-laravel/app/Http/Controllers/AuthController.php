<?php

namespace App\Http\Controllers;

use App\Services\ServiceClients;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController
{
    public function __construct(private readonly ServiceClients $clients) {}

    public function showLogin(): View|RedirectResponse
    {
        if (session('jwt')) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (session('jwt')) {
            return redirect()->route('dashboard');
        }
        return view('auth.register');
    }

    /** CU-01: Login vía Node (bcrypt + rate limit en Redis + JWT en sesión servidor) */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'tenant_slug' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $resp = $this->clients->authApi()->post('/api/auth/login', [
                'email' => $validated['email'],
                'password' => $validated['password'],
                'tenant_slug' => $validated['tenant_slug'] ?: config('services.tenant.default_slug'),
            ]);
        } catch (\Throwable) {
            return back()->withInput()->with('error', 'El servicio de autenticación no respondió a tiempo (timeout 2s).');
        }

        if (!$resp->successful()) {
            return back()->withInput()->with('error', ServiceClients::extractError($resp, 'Credenciales inválidas.'));
        }

        $data = $resp->json();
        $request->session()->regenerate();
        session([
            'jwt' => $data['token'],
            'user' => $data['user'],
            'driver_profile' => $data['driver_profile'] ?? null,
            'vehicle' => $data['vehicle'] ?? null,
        ]);

        return redirect()->route('dashboard')->with('success', '¡Bienvenido a TripeaGo, mi pana!');
    }

    /** CU-01: Registro de pasajero o conductor vía Node */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role' => ['required', 'in:passenger,driver'],
            'license_number' => ['required_if:role,driver', 'nullable', 'string', 'max:60'],
            'tenant_slug' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $resp = $this->clients->authApi()->post('/api/auth/register', [
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'role' => $validated['role'],
                'license_number' => $validated['license_number'] ?? null,
                'tenant_slug' => $validated['tenant_slug'] ?: config('services.tenant.default_slug'),
            ]);
        } catch (\Throwable) {
            return back()->withInput()->with('error', 'No se pudo conectar con el servicio de registro (timeout 2s).');
        }

        if (!$resp->successful()) {
            return back()->withInput()->with('error', ServiceClients::extractError($resp, 'No se pudo completar el registro.'));
        }

        $data = $resp->json();
        $request->session()->regenerate();
        session([
            'jwt' => $data['token'],
            'user' => $data['user'],
            'driver_profile' => $data['driver_profile'] ?? null,
            'vehicle' => null,
        ]);

        $msg = $validated['role'] === 'driver'
            ? 'Cuenta de conductor creada. Registra tu nave mientras administración aprueba tu perfil.'
            : '¡Listo el registro! Ya puedes pedir tu primera carrerita.';

        return redirect()->route('dashboard')->with('success', $msg);
    }

    /** CU-02: Actualizar perfil (datos personales y/o foto/avatar) vía Node */
    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['sometimes', 'required', 'string', 'min:3', 'max:150'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'password' => ['sometimes', 'nullable', 'string', 'min:6'],
            'avatar_url' => ['sometimes', 'nullable', 'string', 'max:220000'],
        ]);

        $payload = [];
        if (array_key_exists('full_name', $validated)) {
            $payload['full_name'] = $validated['full_name'];
        }
        if (array_key_exists('phone', $validated)) {
            $payload['phone'] = $validated['phone'] ?? '';
        }
        if (!empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }
        if (array_key_exists('avatar_url', $validated)) {
            $payload['avatar_url'] = $validated['avatar_url'] ?? '';
        }

        if ($payload === []) {
            return back()->with('error', 'No se enviaron cambios para guardar.');
        }

        try {
            $resp = $this->clients->authApi()->patch('/api/auth/me', $payload);
        } catch (\Throwable) {
            return back()->with('error', 'Timeout actualizando el perfil.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo actualizar el perfil.'));
        }

        session(['user' => $resp->json('user')]);
        $msg = (array_key_exists('avatar_url', $payload) && count($payload) === 1)
            ? ($payload['avatar_url'] !== '' ? '¡Tu foto de perfil quedó guardada!' : 'Foto de perfil restablecida a tus iniciales.')
            : 'Perfil actualizado con éxito.';

        return back()->with('success', $msg);
    }

    public function logout(Request $request): RedirectResponse
    {
        try {
            if (session('jwt')) {
                $this->clients->authApi()->post('/api/auth/logout');
            }
        } catch (\Throwable) {
            // Cierre stateless en sesión aunque Auth API no responda
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Sesión cerrada. ¡Nos vemos en la vía!');
    }
}
