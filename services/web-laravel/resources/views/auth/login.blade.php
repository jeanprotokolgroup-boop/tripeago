@extends('layouts.app')
@section('title', 'TripeaGo — Acceso')

@section('content')
<div class="min-h-screen w-full grid grid-cols-1 lg:grid-cols-12">
    <!-- Panel izquierdo web (Figma 0._acceso_gotrip): Marca TripeaGo y mapa caribeño -->
    <aside class="hidden lg:flex lg:col-span-6 relative bg-gradient-to-br from-aqua-soft/75 via-aqua-tint to-light-surface-ivory p-8 flex-col justify-between overflow-hidden">
        <!-- Fondo sutil de mapa urbano Figma -->
        <div class="absolute inset-0 pointer-events-none opacity-75" aria-hidden="true">
            <svg viewBox="0 0 640 900" class="w-full h-full" preserveAspectRatio="xMidYMid slice">
                <rect x="40" y="70" width="160" height="120" rx="16" fill="#E8F2F9" opacity="0.7"></rect>
                <rect x="230" y="70" width="190" height="120" rx="16" fill="#FFF7EC" opacity="0.7"></rect>
                <rect x="450" y="70" width="150" height="120" rx="16" fill="#BBFCFF" opacity="0.45"></rect>
                <rect x="40" y="230" width="190" height="140" rx="16" fill="#E8F2F9" opacity="0.7"></rect>
                <rect x="260" y="230" width="180" height="140" rx="16" fill="#BBFCFF" opacity="0.4"></rect>
                <rect x="470" y="230" width="130" height="140" rx="16" fill="#E8F2F9" opacity="0.7"></rect>
                <rect x="40" y="420" width="240" height="160" rx="16" fill="#FFF7EC" opacity="0.7"></rect>
                <rect x="310" y="420" width="290" height="160" rx="16" fill="#E8F2F9" opacity="0.7"></rect>
                <path d="M0 210 H640 M0 395 H640 M0 610 H640 M215 0 V900 M445 0 V900" stroke="#FFFFFF" stroke-width="16" opacity="0.7"></path>
                <path d="M90 540 C190 540, 215 395, 340 395 L445 310 L540 310" stroke="#85CED1" stroke-width="6" fill="none" stroke-linecap="round"></path>
                <circle cx="90" cy="540" r="10" fill="#176078" stroke="#FFFFFF" stroke-width="3"></circle>
                <circle cx="540" cy="310" r="11" fill="#E34245" stroke="#FFFFFF" stroke-width="3"></circle>
            </svg>
            <div class="absolute inset-y-0 right-0 w-36 bg-gradient-to-r from-transparent to-light-surface-ivory"></div>
        </div>

        <div class="relative z-10 flex items-center justify-between">
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant shadow-sm">
                <span class="w-2.5 h-2.5 rounded-full bg-success" aria-hidden="true"></span>
                <span class="text-[13px] font-semibold text-azul-caribe">Operando en Caracas y toda Venezuela</span>
            </div>
        </div>

        <div class="relative z-10 max-w-xl w-full mx-auto flex flex-col items-center text-center gap-5">
            <img src="/images/logo-tripeago.png" alt="TripeaGo — ¡Resuelve en un toque! Tripeátelo sin prisa."
                 class="w-[460px] max-w-full h-auto object-contain mx-auto drop-shadow-sm">

            <p class="text-base text-light-on-surface max-w-prose leading-relaxed">
                Pide tu nave en segundos, cuadra tu ruta con tarifa fija y sigue al chofer en tiempo real sin rollos ni esperas.
            </p>

            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-rojo-cta">payments</span>
                    Pago Móvil y Verdes
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-success">verified_user</span>
                    Panas verificados
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-on-warning">bolt</span>
                    Tarifa clara
                </span>
            </div>
        </div>

        <div class="relative z-10 text-[11px] font-semibold text-aqua-deep">
            TripeaGo Venezuela • Movilidad urbana caribeña
        </div>
    </aside>

    <!-- Panel derecho: Formulario de acceso moderno (Figma 0._acceso_gotrip) -->
    <section class="lg:col-span-6 bg-light-surface-ivory px-4 py-8 flex flex-col items-center justify-center gap-5">
        <header class="lg:hidden flex flex-col items-center text-center">
            <img src="/images/logo-tripeago.png" alt="TripeaGo" class="w-64 h-auto object-contain">
        </header>

        <div class="w-full max-w-[440px] flex flex-col gap-4">
            <article class="w-full bg-light-surface border border-light-outline-variant rounded-2xl p-6 shadow-sm flex flex-col gap-4">
                <div class="flex flex-col gap-1">
                    <h2 class="font-headline text-2xl font-bold text-azul-caribe">¡Bienvenido de vuelta, pana!</h2>
                    <p class="text-sm text-light-on-surface-variant">Inicia sesión para pedir tu carrerita o conectarte al ruedo.</p>
                </div>

                <!-- Tabs Entra aquí / Súmate -->
                <div role="tablist" aria-label="Modo de acceso" class="grid grid-cols-2 p-1 rounded-xl bg-light-surface-container-low border border-light-outline-variant">
                    <a href="{{ route('login') }}" role="tab" aria-selected="true"
                       class="py-2.5 px-2 text-center rounded-lg bg-light-surface text-azul-caribe text-[13px] font-semibold shadow-xs">
                        Entra aquí
                    </a>
                    <a href="{{ route('register') }}" role="tab" aria-selected="false"
                       class="py-2.5 px-2 text-center rounded-lg text-light-on-surface-variant text-[13px] font-semibold hover:text-azul-caribe">
                        Súmate
                    </a>
                </div>

                @if (session('active_session_alert'))
                    @php
                        $alert = session('active_session_alert');
                        $startedText = !empty($alert['session_started_at'])
                            ? \Carbon\Carbon::parse($alert['session_started_at'])->setTimezone('America/Caracas')->format('d/m/Y h:i A')
                            : null;
                    @endphp
                    <div role="alert" class="rounded-2xl bg-amarillo-soft border-2 border-rojo-gotrip p-4 flex flex-col gap-2.5 text-on-warning shadow-xs">
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[24px] text-rojo-cta shrink-0">gpp_maybe</span>
                            <div class="flex flex-col gap-1 text-xs leading-relaxed">
                                <p class="font-title font-bold text-sm text-rojo-cta">Alerta: Ya existe una sesión abierta</p>
                                <p class="text-light-on-surface">
                                    {{ $alert['message'] ?? 'Este usuario ya tiene una sesión activa en otro navegador o dispositivo.' }}
                                </p>
                                <p class="text-[11px] font-semibold text-azul-caribe">
                                    Usuario: {{ $alert['email'] ?? '' }} • Rol: {{ $alert['role_label'] ?? ($alert['role'] ?? '') }}
                                    @if ($startedText)
                                        • Abierta: {{ $startedText }}
                                    @endif
                                </p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('login.force') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-azul-caribe hover:bg-aqua-deep text-blanco text-xs font-bold shadow-xs transition cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">logout</span>
                                <span>Cerrar sesión anterior y entrar aquí</span>
                            </button>
                        </form>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="flex flex-col gap-4">
                    @csrf

                    <!-- Tu correo -->
                    <label class="w-full flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">Tu correo</span>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">mail</span>
                            <input id="login-email" type="email" name="email" inputmode="email" required value="{{ old('email', 'pasajero@tripeago.ve') }}" placeholder="tu@correo.ve"
                                   class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface placeholder:text-light-outline focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                        </div>
                    </label>

                    <!-- Tu clave -->
                    <div class="w-full flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="login-password" class="text-[13px] font-semibold text-azul-caribe">Tu clave</label>
                            <a href="{{ route('password.forgot') }}" class="text-[11px] font-semibold text-rojo-cta hover:underline">¿Olvidaste tu clave?</a>
                        </div>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">lock</span>
                            <input id="login-password" type="password" name="password" autocomplete="current-password" required value="TripeaGo2026!" placeholder="•••••••••••"
                                   class="w-full pl-11 pr-11 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface placeholder:text-light-outline focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                            <button type="button" onclick="togglePass()" aria-label="Mostrar clave"
                                    class="absolute right-3 text-light-on-surface-variant hover:text-azul-caribe p-1 rounded cursor-pointer">
                                <span id="eye-icon" class="material-symbols-outlined text-[20px]">visibility</span>
                            </button>
                        </div>
                    </div>

                    <!-- Selector rápido de rol demo (¿Cómo vas a rodar hoy?) -->
                    <div class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">¿Cómo vas a rodar hoy? (accesos demo)</span>
                        <div class="grid grid-cols-3 gap-2" role="radiogroup">
                            <button type="button" data-role-btn="passenger" onclick="selectRoleDemo('passenger', 'pasajero@tripeago.ve')"
                                    class="role-demo-btn flex items-center justify-center gap-1 py-2.5 px-2 rounded-xl bg-aqua-tint border-2 border-aqua-splash text-azul-caribe text-xs font-semibold cursor-pointer">
                                <span class="material-symbols-outlined text-[17px] text-rojo-cta">person</span>
                                <span>Pasajero</span>
                            </button>
                            <button type="button" data-role-btn="driver" onclick="selectRoleDemo('driver', 'conductor@tripeago.ve')"
                                    class="role-demo-btn flex items-center justify-center gap-1 py-2.5 px-2 rounded-xl bg-light-surface border border-light-outline-variant text-light-on-surface text-xs font-semibold hover:border-aqua-splash cursor-pointer">
                                <span class="material-symbols-outlined text-[17px] text-azul-caribe">directions_car</span>
                                <span>Conductor</span>
                            </button>
                            <button type="button" data-role-btn="admin" onclick="selectRoleDemo('admin', 'admin@tripeago.ve')"
                                    class="role-demo-btn flex items-center justify-center gap-1 py-2.5 px-2 rounded-xl bg-light-surface border border-light-outline-variant text-light-on-surface text-xs font-semibold hover:border-aqua-splash cursor-pointer">
                                <span class="material-symbols-outlined text-[17px] text-azul-caribe">shield_person</span>
                                <span>Admin</span>
                            </button>
                        </div>
                    </div>

                    <!-- Botón principal -->
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 min-h-[52px] rounded-full bg-rojo-cta text-blanco font-semibold text-[15px] shadow-sm hover:bg-rojo-gotrip active:scale-[0.99] transition cursor-pointer">
                        <span>¡Dale pues!</span>
                    </button>
                </form>

                <!-- Enlace de registro -->
                <div class="pt-3 border-t border-light-outline-variant flex items-center justify-between gap-2 text-sm">
                    <span class="text-light-on-surface-variant">¿Sin cuenta todavía?</span>
                    <a href="{{ route('register') }}" class="font-semibold text-rojo-cta hover:underline">Regístrate de una</a>
                </div>
            </article>

            <!-- Pie de seguridad, enlaces legales y acceso al Centro de Demo -->
            <footer class="flex flex-col items-center justify-center gap-2 text-light-on-surface-variant text-[11px] font-semibold">
                <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1">
                    <a href="{{ route('legal.terminos') }}" class="text-azul-caribe hover:underline">Términos y Condiciones</a>
                    <a href="{{ route('legal.privacidad') }}" class="text-azul-caribe hover:underline">Política de Privacidad</a>
                    <a href="{{ route('legal.aviso') }}" class="text-azul-caribe hover:underline">Aviso Legal</a>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px] text-azul-caribe">verified_user</span>
                    <span>Acceso seguro JWT • Hora de Caracas, papá</span>
                </div>
                <a href="{{ route('demo.index') }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-aqua-soft text-aqua-deep hover:bg-aqua-splash/50 font-bold text-xs transition">
                    <span class="material-symbols-outlined text-[16px]">rocket_launch</span>
                    <span>Abrir Centro de Demo y Pruebas (1 clic)</span>
                </a>
            </footer>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function togglePass() {
    const inp = document.getElementById('login-password');
    const icon = document.getElementById('eye-icon');
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    icon.textContent = show ? 'visibility_off' : 'visibility';
}

function selectRoleDemo(role, email) {
    document.getElementById('login-email').value = email;
    document.getElementById('login-password').value = 'TripeaGo2026!';
    document.querySelectorAll('.role-demo-btn').forEach(btn => {
        const active = btn.dataset.roleBtn === role;
        btn.classList.toggle('bg-aqua-tint', active);
        btn.classList.toggle('border-2', active);
        btn.classList.toggle('border-aqua-splash', active);
        btn.classList.toggle('text-azul-caribe', active);
        btn.classList.toggle('bg-light-surface', !active);
        btn.classList.toggle('border', !active);
        btn.classList.toggle('border-light-outline-variant', !active);
    });
}
</script>
@endpush
