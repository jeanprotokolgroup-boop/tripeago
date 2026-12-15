<?php

namespace App\Http\Controllers;

use App\Services\ServiceClients;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DemoController
{
    public function __construct(private readonly ServiceClients $clients) {}

    /**
     * Centro interactivo de Demo y Pruebas Web (/demo)
     */
    public function index(): View
    {
        $responses = $this->clients->parallel([
            'auth_api' => ['service' => 'auth', 'path' => '/health', 'auth' => false, 'timeout' => 3.5],
            'node' => ['service' => 'node', 'path' => '/health', 'auth' => false, 'timeout' => 3.5],
            'python' => ['service' => 'python', 'path' => '/health', 'auth' => false, 'internal' => false, 'timeout' => 3.5],
        ]);

        $authHealth = $responses['auth_api']?->json()
            ?? ['status' => 'unreachable', 'postgres' => 'unknown'];
        $nodeHealth = $responses['node']?->json()
            ?? ['status' => 'unreachable', 'postgres' => 'unknown', 'redis' => 'unknown'];
        $pythonHealth = $responses['python']?->json()
            ?? ['status' => 'unreachable', 'postgres' => 'unknown', 'redis' => 'unknown'];

        $demoAccounts = [
            [
                'role' => 'passenger',
                'title' => 'Pasajero',
                'subtitle' => 'María Alejandra Rojas • Pedir carrerita en Alta Vista, cotizar USD/Bs, seguimiento WSS y Mis viajes',
                'email' => 'pasajero@tripeago.ve',
                'icon' => 'hail',
                'accent' => 'bg-aqua-tint border-aqua-splash text-azul-caribe',
                'btn' => 'bg-rojo-cta hover:bg-rojo-gotrip text-blanco',
            ],
            [
                'role' => 'driver',
                'title' => 'Chofer Carro (En el ruedo)',
                'subtitle' => 'Carlos Mendoza • Toyota Corolla AB482CD • Aceptar viajes, emitir GPS cada 4s, Datos y Billetera',
                'email' => 'conductor@tripeago.ve',
                'icon' => 'local_taxi',
                'accent' => 'bg-amarillo-soft border-amarillo-sol text-on-warning',
                'btn' => 'bg-azul-caribe hover:bg-aqua-deep text-blanco',
            ],
            [
                'role' => 'driver',
                'title' => 'Chofer Moto Express',
                'subtitle' => 'Luis Herrera • Bera SBR 150 AA731K • Segundo conductor aprobado para probar múltiples choferes',
                'email' => 'luis.herrera@tripeago.ve',
                'icon' => 'two_wheeler',
                'accent' => 'bg-light-surface-ivory border-light-outline-variant text-azul-caribe',
                'btn' => 'bg-azul-caribe hover:bg-aqua-deep text-blanco',
            ],
            [
                'role' => 'admin',
                'title' => 'Central TripeaGo Admin',
                'subtitle' => 'Anaicelys Brito • Mapa flota en vivo, Panas, Aprobar Conductores, Viajes, Reportes y Administradores',
                'email' => 'admin@tripeago.ve',
                'icon' => 'shield_person',
                'accent' => 'bg-light-surface border-rojo-gotrip/50 text-rojo-cta',
                'btn' => 'bg-success hover:bg-aqua-deep text-blanco',
            ],
        ];

        return view('demo.index', [
            'authHealth' => $authHealth,
            'nodeHealth' => $nodeHealth,
            'pythonHealth' => $pythonHealth,
            'demoAccounts' => $demoAccounts,
            'phpVersion' => PHP_VERSION,
        ]);
    }

    /**
     * Inicio de sesión en 1 clic solo para cuentas demo precargadas (entorno local/demo)
     */
    public function quickLogin(Request $request): RedirectResponse
    {
        $allowedEmails = [
            'pasajero@tripeago.ve',
            'sofia@tripeago.ve',
            'conductor@tripeago.ve',
            'luis.herrera@tripeago.ve',
            'admin@tripeago.ve',
            'wladimir@tripeago.ve',
        ];

        $email = (string) $request->input('email', '');
        if (!in_array($email, $allowedEmails, true)) {
            return redirect()->route('demo.index')->with('error', 'Cuenta demo no permitida.');
        }

        $forceSession = $request->boolean('force_session');

        // Si en este navegador había otra cuenta demo logueada, cerrarla primero limpiamente
        $currentEmail = (string) session('user.email', '');
        if (session('jwt') && $currentEmail !== '' && mb_strtolower($currentEmail) !== mb_strtolower($email)) {
            try {
                $this->clients->authApi()->post('/api/auth/logout');
            } catch (\Throwable) {
                // continuar
            }
            $request->session()->forget(['jwt', 'user', 'driver_profile', 'vehicle']);
        }

        try {
            $resp = $this->clients->authApi()->post('/api/auth/login', [
                'email' => $email,
                'password' => 'TripeaGo2026!',
                'force_session' => $forceSession,
            ]);
        } catch (\Throwable) {
            return redirect()->route('demo.index')->with('error', 'El servicio API Laravel Auth (:8100) no respondió a tiempo.');
        }

        if ($resp->status() === 409 && $resp->json('code') === 'ACTIVE_SESSION_EXISTS') {
            $alert = $resp->json('alert');
            if (!is_array($alert)) {
                $alert = [
                    'title' => 'Sesión activa detectada',
                    'message' => ServiceClients::extractError($resp, 'Ya existe una sesión activa abierta para este usuario.'),
                    'email' => $email,
                    'role' => '',
                    'role_label' => 'Demo',
                    'can_force_replace' => true,
                ];
            }
            return redirect()->route('demo.index')
                ->with('active_session_alert', $alert)
                ->with('demo_force_email', $email);
        }

        if (!$resp->successful()) {
            return redirect()->route('demo.index')->with('error', ServiceClients::extractError($resp, 'No se pudo iniciar sesión demo.'));
        }

        $data = $resp->json();
        $request->session()->regenerate();
        session([
            'jwt' => $data['token'],
            'user' => $data['user'],
            'driver_profile' => $data['driver_profile'] ?? null,
            'vehicle' => $data['vehicle'] ?? null,
        ]);

        $msg = !empty($data['replaced_previous_session'])
            ? "Sesión anterior cerrada. Sesión demo activa como {$data['user']['full_name']} ({$data['user']['role']})."
            : "Sesión demo iniciada como {$data['user']['full_name']} ({$data['user']['role']}).";

        return redirect()->route('dashboard')->with('success', $msg);
    }
}
