@extends('layouts.app')
@section('title', 'TripeaGo — Centro de Demo y Pruebas Web')

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-8 flex flex-col gap-6">
    <!-- Hero Demo -->
    <section class="bg-gradient-to-br from-aqua-soft/75 via-aqua-tint to-light-surface rounded-3xl border border-aqua-splash p-6 lg:p-8 shadow-sm flex flex-col lg:flex-row items-center justify-between gap-6">
        <div class="flex flex-col sm:flex-row items-center gap-5 text-center sm:text-left">
            <img src="/images/logo-tripeago.png" alt="TripeaGo" class="h-24 w-auto object-contain drop-shadow-sm shrink-0">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rojo-cta text-blanco text-xs font-bold mb-2">
                    <span class="material-symbols-outlined text-[15px]">rocket_launch</span>
                    Entorno Demo Activo • Alta Vista, Puerto Ordaz
                </span>
                <h1 class="font-headline text-2xl lg:text-3xl font-extrabold text-azul-caribe">Centro de Demostración y Pruebas Web</h1>
                <p class="text-sm text-light-on-surface-variant mt-1 max-w-2xl">
                    Ingresa con <strong>1 clic</strong> en cualquiera de los roles (Pasajero, Chofer o Administrador) para probar los casos de uso <strong>CU-01 a CU-18</strong>, mapas satelitales/OpenStreetMap y telemetría GPS en tiempo real por WSS.
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-2 shrink-0">
            <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-sm font-semibold hover:bg-aqua-tint">
                Ir al Login normal
            </a>
            @php
                $pyPublicDocs = str_contains((string) config('services.python.url'), 'api-python:8001')
                    ? 'http://localhost:8001/docs'
                    : rtrim((string) config('services.python.url'), '/') . '/docs';
            @endphp
            <a href="{{ $pyPublicDocs }}" target="_blank" class="px-5 py-2.5 rounded-full bg-azul-caribe text-blanco text-sm font-semibold hover:bg-aqua-deep">
                Swagger Python
            </a>
        </div>
    </section>

    <!-- Estado en vivo de la infraestructura -->
    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @php
            $pgOk = ($nodeHealth['postgres'] ?? '') === 'connected';
            $rdOk = ($nodeHealth['redis'] ?? '') === 'connected';
            $authOk = ($authHealth['status'] ?? '') === 'ok';
            $nodeOk = ($nodeHealth['status'] ?? '') === 'ok';
            $pyOk = ($pythonHealth['status'] ?? '') === 'ok';
        @endphp
        @foreach ([
            ['name' => 'Web Laravel 13', 'sub' => "v{$phpVersion} (:8000)", 'ok' => true],
            ['name' => 'API Laravel Auth', 'sub' => 'Laravel 12 / JWT (:8100)', 'ok' => $authOk],
            ['name' => 'API Node + WSS', 'sub' => 'Express 5 / Socket.IO (:3001)', 'ok' => $nodeOk],
            ['name' => 'API Python FastAPI', 'sub' => 'Tarifas / Telemetría (:8001)', 'ok' => $pyOk],
            ['name' => 'PostgreSQL 18', 'sub' => 'Relacional · Escritura Única', 'ok' => $pgOk],
            ['name' => 'Redis 8.12.0', 'sub' => 'Caché TTL + Rate Limit', 'ok' => $rdOk],
        ] as $svc)
            <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-4 shadow-xs flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-title font-bold text-xs text-azul-caribe truncate">{{ $svc['name'] }}</p>
                    <p class="text-[11px] text-light-on-surface-variant truncate">{{ $svc['sub'] }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold shrink-0 {{ $svc['ok'] ? 'bg-aqua-soft text-aqua-deep' : 'bg-amarillo-soft text-error' }}">
                    {{ $svc['ok'] ? 'ONLINE' : 'OFFLINE' }}
                </span>
            </article>
        @endforeach
    </section>

    @if (session('active_session_alert'))
        @php
            $alert = session('active_session_alert');
            $forceEmail = session('demo_force_email') ?? ($alert['email'] ?? '');
            $startedText = !empty($alert['session_started_at'])
                ? \Carbon\Carbon::parse($alert['session_started_at'])->setTimezone('America/Caracas')->format('d/m/Y h:i A')
                : null;
        @endphp
        <section role="alert" class="rounded-3xl bg-amarillo-soft border-2 border-rojo-gotrip p-5 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-[28px] text-rojo-cta shrink-0">gpp_maybe</span>
                <div class="space-y-1 text-sm">
                    <h2 class="font-title font-bold text-base text-rojo-cta">Alerta: Ya existe una sesión abierta</h2>
                    <p class="text-xs text-light-on-surface">{{ $alert['message'] ?? 'Este usuario ya tiene una sesión activa en otro navegador o dispositivo.' }}</p>
                    <p class="text-[11px] font-semibold text-azul-caribe">
                        Usuario: {{ $alert['email'] ?? $forceEmail }} • Rol: {{ $alert['role_label'] ?? ($alert['role'] ?? '') }}
                        @if ($startedText)
                            • Abierta: {{ $startedText }}
                        @endif
                    </p>
                </div>
            </div>
            @if ($forceEmail !== '')
                <form method="POST" action="{{ route('demo.quick-login') }}" class="shrink-0 w-full md:w-auto">
                    @csrf
                    <input type="hidden" name="email" value="{{ $forceEmail }}">
                    <input type="hidden" name="force_session" value="1">
                    <button type="submit"
                            class="w-full md:w-auto inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-full bg-azul-caribe hover:bg-aqua-deep text-blanco text-xs font-bold shadow-xs transition cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">logout</span>
                        <span>Cerrar sesión anterior y entrar aquí</span>
                    </button>
                </form>
            @endif
        </section>
    @endif

    <!-- Acceso rápido en 1 clic por rol -->
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-headline text-xl font-bold text-azul-caribe">1. Ingreso rápido por rol (1 clic)</h2>
                <p class="text-xs text-light-on-surface-variant">Tip: Para ver el tiempo real (GPS WSS), abre una ventana normal como <strong>Pasajero</strong> y otra en modo <strong>Incógnito</strong> como <strong>Chofer</strong> o <strong>Admin</strong>.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-light-surface border border-light-outline-variant text-xs font-semibold text-azul-caribe">
                Clave manual de todas las cuentas: <code>TripeaGo2026!</code>
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($demoAccounts as $acc)
                <article class="bg-light-surface border border-light-outline-variant rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-4">
                    <div class="flex flex-col gap-2">
                        <div class="w-11 h-11 rounded-xl border {{ $acc['accent'] }} flex items-center justify-center">
                            <span class="material-symbols-outlined text-[24px]">{{ $acc['icon'] }}</span>
                        </div>
                        <h3 class="font-title font-bold text-base text-azul-caribe">{{ $acc['title'] }}</h3>
                        <p class="text-xs text-light-on-surface-variant leading-relaxed">{{ $acc['subtitle'] }}</p>
                        <p class="text-[11px] font-mono text-aqua-deep bg-aqua-tint px-2.5 py-1 rounded-lg border border-aqua-splash/50 truncate">{{ $acc['email'] }}</p>
                    </div>

                    <form method="POST" action="{{ route('demo.quick-login') }}">
                        @csrf
                        <input type="hidden" name="email" value="{{ $acc['email'] }}">
                        <button type="submit" class="w-full py-2.5 px-4 rounded-full text-xs font-bold shadow-xs transition cursor-pointer {{ $acc['btn'] }}">
                            Entrar ahora →
                        </button>
                    </form>
                </article>
            @endforeach
        </div>
    </section>

    <!-- Guión interactivo de pruebas web CU-01 a CU-18 -->
    <section class="bg-light-surface border border-light-outline-variant rounded-3xl p-6 shadow-xs flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
            <div>
                <h2 class="font-headline text-xl font-bold text-azul-caribe">2. Guión Guiado de Pruebas Web (CU-01 a CU-18)</h2>
                <p class="text-xs text-light-on-surface-variant">Marca cada paso conforme lo pruebas en tu navegador (el progreso se guarda automáticamente).</p>
            </div>
            <div class="flex items-center gap-2">
                <span id="demo-progress-badge" class="px-3 py-1 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold tabular-nums">0 / 8 completados</span>
                <button type="button" onclick="resetDemoChecks()" class="text-xs font-semibold text-rojo-cta hover:underline cursor-pointer">Reiniciar</button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm" id="demo-checklist">
            @foreach ([
                ['id' => 'p1', 'cu' => 'CU-01 / CU-02', 'title' => 'Acceso JWT, Registro y Perfil', 'desc' => 'Entra como Pasajero, abre Mis viajes → ícono de engranaje para editar tu nombre/teléfono y prueba Panitas de confianza + Últimas 3 direcciones.'],
                ['id' => 'p2', 'cu' => 'CU-04', 'title' => 'Cotización USD + Bs BCV y Lupa OpenStreetMap', 'desc' => 'En Inicio del Pasajero busca un lugar de Puerto Ordaz con la lupa OSM, cambia capas (Satélite Real / OpenStreetMap) y observa "Caché Redis" al recotizar.'],
                ['id' => 'p3', 'cu' => 'CU-03 / CU-06', 'title' => 'Solicitar Carrerita y Cancelación', 'desc' => 'Pide una carrerita desde Alta Vista → Aeropuerto PZO. Verifica estado "Buscando tu chofer..." y botón "Echar pa\' atrás".'],
                ['id' => 'p4', 'cu' => 'CU-09 / CU-10 / CU-11', 'title' => 'Chofer: Vehículo, En el ruedo y Aceptar', 'desc' => 'En ventana Incógnito entra como Chofer (Carlos Mendoza), revisa "Tus datos" y "Billetera y Pago", y pulsa "¡Agarrar viaje!" en la solicitud entrante.'],
                ['id' => 'p5', 'cu' => 'CU-12 / CU-13', 'title' => 'Iniciar Viaje y Telemetría GPS en Vivo (WSS)', 'desc' => 'Pulsa "¡Arrancar viaje!". El chofer emite GPS cada 4 s por WSS y el pin se mueve en vivo en el mapa del Pasajero y de Central Admin.'],
                ['id' => 'p6', 'cu' => 'CU-06 (Regla MVP)', 'title' => 'Bloqueo de cancelación en curso (409)', 'desc' => 'Mientras el viaje está "En la vía" (in_progress), verifica que el pasajero ve el aviso de regla MVP sin cancelación.'],
                ['id' => 'p7', 'cu' => 'CU-17', 'title' => 'Alerta en Tiempo Real (Exceso de velocidad / Desvío)', 'desc' => 'En el panel del Chofer pulsa "Simular 122 km/h" o "Simular desvío": la alerta llega al instante a Central Admin por WSS (admin:alert).'],
                ['id' => 'p8', 'cu' => 'CU-12 / CU-07 / CU-14 / CU-15 / CU-18', 'title' => 'Completar, Calificar 5★ y Panel Admin completo', 'desc' => 'Completa el viaje (Python calcula tarifa final), califica 5★ en "¡Llegaste fino!", y en Central Admin prueba Panas, aprobar a Elena Márquez en Conductores, Viajes, Reportes y crear un nuevo Admin.'],
            ] as $step)
                <label class="p-4 rounded-2xl bg-light-surface-ivory border border-light-outline-variant hover:border-aqua-splash flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" data-step="{{ $step['id'] }}" class="demo-chk mt-1 h-4 w-4 accent-success rounded">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-full bg-aqua-soft text-aqua-deep text-[10px] font-bold">{{ $step['cu'] }}</span>
                            <span class="font-title font-bold text-sm text-azul-caribe">{{ $step['title'] }}</span>
                        </div>
                        <p class="text-xs text-light-on-surface-variant leading-relaxed">{{ $step['desc'] }}</p>
                    </div>
                </label>
            @endforeach
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
const KEY = 'tripeago_demo_checks';
function updateDemoProgress() {
    const all = Array.from(document.querySelectorAll('.demo-chk'));
    const done = all.filter(c => c.checked).map(c => c.dataset.step);
    document.getElementById('demo-progress-badge').textContent = `${done.length} / ${all.length} completados`;
    try { localStorage.setItem(KEY, JSON.stringify(done)); } catch {}
}
function resetDemoChecks() {
    document.querySelectorAll('.demo-chk').forEach(c => c.checked = false);
    updateDemoProgress();
}
try {
    const saved = JSON.parse(localStorage.getItem(KEY) || '[]');
    document.querySelectorAll('.demo-chk').forEach(c => {
        if (saved.includes(c.dataset.step)) c.checked = true;
        c.addEventListener('change', updateDemoProgress);
    });
} catch {}
updateDemoProgress();
</script>
@endpush
