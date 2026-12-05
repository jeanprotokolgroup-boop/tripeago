@extends('layouts.app')
@section('title', 'TripeaGo — Registro')

@section('content')
<div class="min-h-screen w-full grid grid-cols-1 lg:grid-cols-12">
    <!-- Panel izquierdo web (Figma 0b._registro_tripeago) -->
    <aside class="hidden lg:flex lg:col-span-6 relative bg-gradient-to-br from-aqua-soft/75 via-aqua-tint to-light-surface-ivory p-8 flex-col justify-between overflow-hidden">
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

        <div class="relative z-10">
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant shadow-sm">
                <span class="w-2.5 h-2.5 rounded-full bg-success"></span>
                <span class="text-[13px] font-semibold text-azul-caribe">Operando en Caracas y toda Venezuela</span>
            </div>
        </div>

        <div class="relative z-10 max-w-xl w-full mx-auto flex flex-col items-center text-center gap-5">
            <img src="/images/logo-tripeago.png" alt="TripeaGo" class="w-[460px] max-w-full h-auto object-contain mx-auto drop-shadow-sm">
            <p class="text-base text-light-on-surface max-w-prose">
                Pide tu nave en segundos, cuadra tu ruta con tarifa fija y sigue al chofer en tiempo real sin rollos ni esperas.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-rojo-cta">payments</span> Pago Móvil y Verdes
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-success">verified_user</span> Panas verificados
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-on-warning">bolt</span> Tarifa clara
                </span>
            </div>
        </div>

        <div class="relative z-10 text-[11px] font-semibold text-aqua-deep">
            TripeaGo Venezuela • Movilidad urbana caribeña
        </div>
    </aside>

    <!-- Panel derecho: Formulario de registro Figma -->
    <section class="lg:col-span-6 bg-light-surface-ivory px-4 py-6 flex flex-col items-center justify-center gap-4">
        <header class="lg:hidden flex flex-col items-center text-center">
            <img src="/images/logo-tripeago.png" alt="TripeaGo" class="w-60 h-auto object-contain">
        </header>

        <div class="w-full max-w-[460px] flex flex-col gap-4">
            <article class="w-full bg-light-surface border border-light-outline-variant rounded-2xl p-6 shadow-sm flex flex-col gap-4">
                <div class="flex flex-col gap-1">
                    <h2 class="font-headline text-2xl font-bold text-azul-caribe">Crea tu cuenta, pana</h2>
                    <p class="text-sm text-light-on-surface-variant">Regístrate en un toque para pedir carreritas o rodar con nosotros.</p>
                </div>

                <!-- Tabs Entra aquí / Súmate -->
                <div role="tablist" class="grid grid-cols-2 p-1 rounded-xl bg-light-surface-container-low border border-light-outline-variant">
                    <a href="{{ route('login') }}" role="tab" aria-selected="false"
                       class="py-2.5 px-2 text-center rounded-lg text-light-on-surface-variant text-[13px] font-semibold hover:text-azul-caribe">
                        Entra aquí
                    </a>
                    <a href="{{ route('register') }}" role="tab" aria-selected="true"
                       class="py-2.5 px-2 text-center rounded-lg bg-light-surface text-azul-caribe text-[13px] font-semibold shadow-xs">
                        Súmate
                    </a>
                </div>

                <form method="POST" action="{{ route('register.submit') }}" class="flex flex-col gap-3.5">
                    @csrf
                    <input type="hidden" name="tenant_slug" value="{{ old('tenant_slug', config('services.tenant.default_slug', 'tripeago-ve')) }}">

                    <label class="w-full flex flex-col gap-1">
                        <span class="text-[13px] font-semibold text-azul-caribe">Nombre completo</span>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">person</span>
                            <input type="text" name="full_name" required value="{{ old('full_name') }}" placeholder="Ej. Andrea Rodríguez"
                                   class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                        </div>
                    </label>

                    <label class="w-full flex flex-col gap-1">
                        <span class="text-[13px] font-semibold text-azul-caribe">Teléfono</span>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">call</span>
                            <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="+58 412-000-0000"
                                   class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                        </div>
                    </label>

                    <label class="w-full flex flex-col gap-1">
                        <span class="text-[13px] font-semibold text-azul-caribe">Tu correo</span>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">mail</span>
                            <input type="email" name="email" required value="{{ old('email') }}" placeholder="tu@correo.ve"
                                   class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                        </div>
                    </label>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex flex-col gap-1">
                            <span class="text-[13px] font-semibold text-azul-caribe">Crea tu clave</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-[18px]">lock</span>
                                <input type="password" name="password" required minlength="6" placeholder="Mín. 6 caracteres"
                                       class="w-full pl-10 pr-3 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                            </div>
                        </label>
                        <label class="flex flex-col gap-1">
                            <span class="text-[13px] font-semibold text-azul-caribe">Confirmar clave</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-[18px]">lock</span>
                                <input type="password" name="password_confirmation" required minlength="6" placeholder="Repite tu clave"
                                       class="w-full pl-10 pr-3 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                            </div>
                        </label>
                    </div>

                    <!-- ¿Cómo te sumas? -->
                    <div class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">¿Cómo te sumas?</span>
                        <div class="grid grid-cols-2 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="passenger" class="peer hidden" {{ old('role', 'passenger') === 'passenger' ? 'checked' : '' }} onchange="toggleLicense()">
                                <div class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl bg-light-surface border border-light-outline-variant peer-checked:bg-aqua-tint peer-checked:border-2 peer-checked:border-aqua-splash text-azul-caribe text-[13px] font-semibold">
                                    <span class="material-symbols-outlined text-[18px] text-rojo-cta">person</span>
                                    <span>Pasajero</span>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="driver" class="peer hidden" {{ old('role') === 'driver' ? 'checked' : '' }} onchange="toggleLicense()">
                                <div class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl bg-light-surface border border-light-outline-variant peer-checked:bg-aqua-tint peer-checked:border-2 peer-checked:border-aqua-splash text-azul-caribe text-[13px] font-semibold">
                                    <span class="material-symbols-outlined text-[18px] text-azul-caribe">directions_car</span>
                                    <span>Conductor</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div id="license-wrapper" class="{{ old('role') === 'driver' ? '' : 'hidden' }}">
                        <label class="w-full flex flex-col gap-1">
                            <span class="text-[13px] font-semibold text-azul-caribe">Licencia de conducir (obligatorio choferes)</span>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">badge</span>
                                <input type="text" name="license_number" value="{{ old('license_number') }}" placeholder="VE-LIC-24910382"
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                            </div>
                        </label>
                    </div>

                    <label class="flex items-start gap-2.5 pt-0.5 cursor-pointer">
                        <input type="checkbox" required checked class="mt-0.5 h-4 w-4 rounded border-light-outline accent-rojo-cta">
                        <span class="text-[11px] text-light-on-surface-variant leading-snug">
                            Acepto los términos de uso y verificación de identidad de TripeaGo.
                        </span>
                    </label>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 min-h-[52px] rounded-full bg-rojo-cta text-blanco font-semibold text-[15px] shadow-sm hover:bg-rojo-gotrip transition cursor-pointer">
                        Crear cuenta
                    </button>
                </form>

                <div class="pt-3 border-t border-light-outline-variant flex items-center justify-between gap-2 text-sm">
                    <span class="text-light-on-surface-variant">¿Ya tienes cuenta?</span>
                    <a href="{{ route('login') }}" class="font-semibold text-rojo-cta hover:underline">Inicia sesión</a>
                </div>
            </article>

            <footer class="flex items-center justify-center gap-1.5 text-light-on-surface-variant text-[11px] font-semibold">
                <span class="material-symbols-outlined text-[18px] text-azul-caribe">verified_user</span>
                <span>Registro verificado • Hora de Caracas, papá</span>
            </footer>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function toggleLicense() {
    const isDriver = document.querySelector('input[name="role"]:checked')?.value === 'driver';
    document.getElementById('license-wrapper').classList.toggle('hidden', !isDriver);
}
</script>
@endpush
