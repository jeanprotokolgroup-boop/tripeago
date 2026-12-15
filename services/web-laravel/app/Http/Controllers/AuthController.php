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

    /** CU-01: Login vía API Laravel Auth (bcrypt + rate limit + JWT + sesión única activa) */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'max:180'],
            'password' => ['required', 'string'],
        ]);

        $forceSession = $request->boolean('force_session');

        try {
            $resp = $this->clients->authApi()->post('/api/auth/login', [
                'email' => $validated['email'],
                'password' => $validated['password'],
                'force_session' => $forceSession,
            ]);
        } catch (\Throwable) {
            return back()->withInput()->with('error', 'El servicio de autenticación no respondió a tiempo (timeout 2s).');
        }

        if ($resp->status() === 409 && $resp->json('code') === 'ACTIVE_SESSION_EXISTS') {
            session([
                'pending_force_login' => [
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'expires_at' => time() + 120,
                ],
            ]);

            $alert = $resp->json('alert');
            if (!is_array($alert)) {
                $alert = [
                    'title' => 'Sesión activa detectada',
                    'message' => ServiceClients::extractError($resp, 'Ya existe una sesión activa abierta para este correo y rol.'),
                    'email' => $validated['email'],
                    'role' => '',
                    'role_label' => 'Usuario',
                    'can_force_replace' => true,
                ];
            }

            return back()
                ->withInput($request->only('email'))
                ->with('active_session_alert', $alert);
        }

        if (!$resp->successful()) {
            return back()->withInput()->with('error', ServiceClients::extractError($resp, 'Credenciales inválidas.'));
        }

        $data = $resp->json();
        session()->forget('pending_force_login');
        $request->session()->regenerate();
        session([
            'jwt' => $data['token'],
            'user' => $data['user'],
            'driver_profile' => $data['driver_profile'] ?? null,
            'vehicle' => $data['vehicle'] ?? null,
        ]);

        $msg = !empty($data['replaced_previous_session'])
            ? '¡Sesión anterior cerrada! Ahora esta es tu única sesión activa en TripeaGo.'
            : '¡Bienvenido a TripeaGo, mi pana!';

        return redirect()->route('dashboard')->with('success', $msg);
    }

    /** CU-01: Cerrar la sesión previa activa y entrar en este dispositivo */
    public function forceLogin(Request $request): RedirectResponse
    {
        $pending = session('pending_force_login');
        if (
            !is_array($pending)
            || empty($pending['email'])
            || empty($pending['password'])
            || (int) ($pending['expires_at'] ?? 0) < time()
        ) {
            session()->forget('pending_force_login');
            return redirect()->route('login')->with('error', 'La confirmación expiró. Ingresa tus credenciales nuevamente.');
        }

        try {
            $resp = $this->clients->authApi()->post('/api/auth/login', [
                'email' => $pending['email'],
                'password' => $pending['password'],
                'force_session' => true,
            ]);
        } catch (\Throwable) {
            return redirect()->route('login')->with('error', 'El servicio de autenticación no respondió a tiempo (timeout 2s).');
        }

        session()->forget('pending_force_login');

        if (!$resp->successful()) {
            return redirect()->route('login')->with('error', ServiceClients::extractError($resp, 'No se pudo cerrar la sesión anterior.'));
        }

        $data = $resp->json();
        $request->session()->regenerate();
        session([
            'jwt' => $data['token'],
            'user' => $data['user'],
            'driver_profile' => $data['driver_profile'] ?? null,
            'vehicle' => $data['vehicle'] ?? null,
        ]);

        return redirect()->route('dashboard')->with('success', '¡Sesión anterior cerrada! Ahora esta es tu única sesión activa en TripeaGo.');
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
            'accept_terms' => ['accepted'],
        ]);

        try {
            $resp = $this->clients->authApi()->post('/api/auth/register', [
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'role' => $validated['role'],
                'license_number' => $validated['license_number'] ?? null,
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

    /** Pantalla 0c Figma: Recuperar Clave */
    public function showForgotPassword(): View|RedirectResponse
    {
        if (session('jwt')) {
            return redirect()->route('dashboard');
        }
        return view('auth.forgot-password');
    }

    public function sendResetCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:180'],
        ]);

        try {
            $resp = $this->clients->authApi()->post('/api/auth/forgot-password', [
                'email' => $validated['email'],
            ]);
        } catch (\Throwable) {
            return back()->withInput()->with('error', 'El servicio de autenticación no respondió a tiempo.');
        }

        if (!$resp->successful()) {
            return back()->withInput()->with('error', ServiceClients::extractError($resp, 'No se pudo generar el código de verificación.'));
        }

        session([
            'pwd_reset_email' => $resp->json('email', $validated['email']),
            'pwd_reset_demo_code' => $resp->json('demo_code'),
            'pwd_reset_token' => null,
        ]);

        return redirect()->route('password.verify')
            ->with('success', 'Código de 6 dígitos generado. Revisa los detalles en pantalla.');
    }

    /** Pantalla 0d Figma: Código de Verificación */
    public function showVerifyCode(): View|RedirectResponse
    {
        if (session('jwt')) {
            return redirect()->route('dashboard');
        }
        $email = session('pwd_reset_email');
        if (!$email) {
            return redirect()->route('password.forgot')->with('error', 'Ingresa primero tu correo para solicitar un código.');
        }

        return view('auth.verify-code', [
            'email' => $email,
            'demoCode' => session('pwd_reset_demo_code'),
        ]);
    }

    public function verifyResetCode(Request $request): RedirectResponse
    {
        $email = (string) ($request->input('email') ?: session('pwd_reset_email', ''));
        $code = preg_replace('/\D+/', '', (string) $request->input('code', ''));

        if ($email === '' || strlen($code) !== 6) {
            return back()->with('error', 'Ingresa los 6 dígitos del código de verificación.');
        }

        try {
            $resp = $this->clients->authApi()->post('/api/auth/verify-reset-code', [
                'email' => $email,
                'code' => $code,
            ]);
        } catch (\Throwable) {
            return back()->with('error', 'Timeout verificando el código.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'Código inválido o expirado.'));
        }

        session([
            'pwd_reset_email' => $resp->json('email', $email),
            'pwd_reset_token' => $resp->json('reset_token'),
            'pwd_reset_demo_code' => null,
        ]);

        return redirect()->route('password.reset')
            ->with('success', '¡Código verificado! Ya puedes definir tu nueva clave.');
    }

    public function resendResetCode(): RedirectResponse
    {
        $email = session('pwd_reset_email');
        if (!$email) {
            return redirect()->route('password.forgot');
        }

        try {
            $resp = $this->clients->authApi()->post('/api/auth/forgot-password', ['email' => $email]);
        } catch (\Throwable) {
            return back()->with('error', 'No se pudo reenviar el código.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo reenviar el código.'));
        }

        session(['pwd_reset_demo_code' => $resp->json('demo_code')]);
        return back()->with('success', '¡Nuevo código enviado al correo!');
    }

    /** Pantalla 0e Figma: Cambio de Contraseña */
    public function showResetPassword(): View|RedirectResponse
    {
        if (session('jwt')) {
            return redirect()->route('dashboard');
        }
        $email = session('pwd_reset_email');
        $token = session('pwd_reset_token');
        if (!$email || !$token) {
            return redirect()->route('password.forgot')->with('error', 'Valida primero tu código de recuperación.');
        }

        return view('auth.reset-password', [
            'email' => $email,
            'resetToken' => $token,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = (string) session('pwd_reset_email', '');
        $token = (string) session('pwd_reset_token', '');
        if ($email === '' || $token === '') {
            return redirect()->route('password.forgot')->with('error', 'La sesión de recuperación expiró. Solicita un nuevo código.');
        }

        try {
            $resp = $this->clients->authApi()->post('/api/auth/reset-password', [
                'email' => $email,
                'reset_token' => $token,
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
            ]);
        } catch (\Throwable) {
            return back()->with('error', 'Timeout guardando la nueva contraseña.');
        }

        if (!$resp->successful()) {
            return back()->with('error', ServiceClients::extractError($resp, 'No se pudo actualizar la contraseña.'));
        }

        session()->forget(['pwd_reset_email', 'pwd_reset_demo_code', 'pwd_reset_token']);

        return redirect()->route('login')
            ->with('success', '¡Contraseña actualizada al pelo! Ya puedes iniciar sesión con tu nueva clave.');
    }
}
