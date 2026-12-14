@extends('layouts.app')
@section('title', 'TripeaGo — Recuperar Clave')

@section('content')
<div class="min-h-screen w-full grid grid-cols-1 lg:grid-cols-12">
    <!-- Panel izquierdo web: Marca TripeaGo y mapa caribeño -->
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

        <div class="relative z-10 flex items-center justify-between">
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant shadow-sm">
                <span class="w-2.5 h-2.5 rounded-full bg-success" aria-hidden="true"></span>
                <span class="text-[13px] font-semibold text-azul-caribe">Operando en Ciudad Guayana y toda Venezuela</span>
            </div>
        </div>

        <div class="relative z-10 max-w-xl w-full mx-auto flex flex-col items-center text-center gap-5">
            <img src="/images/logo-tripeago.png" alt="TripeaGo — ¡Resuelve en un toque! Tripeátelo sin prisa."
                 class="w-[460px] max-w-full h-auto object-contain mx-auto drop-shadow-sm">

            <p class="text-base text-light-on-surface max-w-prose leading-relaxed">
                Recupera el acceso a tu cuenta en segundos para seguir pidiendo tu nave o rodando al pelo por toda la ciudad.
            </p>

            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-rojo-cta">mark_email_read</span>
                    Código al correo
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-success">verified_user</span>
                    Cuenta protegida
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-on-warning">bolt</span>
                    Cambio al tiro
                </span>
            </div>
        </div>

        <div class="relative z-10 text-[11px] font-semibold text-aqua-deep">
            TripeaGo Venezuela • Movilidad urbana caribeña
        </div>
    </aside>

    <!-- Panel derecho: Formulario de recuperación de clave -->
    <section class="lg:col-span-6 bg-light-surface-ivory px-4 py-8 flex flex-col items-center justify-center gap-5">
        <header class="lg:hidden flex flex-col items-center text-center">
            <img src="/images/logo-tripeago.png" alt="TripeaGo" class="w-64 h-auto object-contain">
        </header>

        <div class="w-full max-w-[440px] flex flex-col gap-4">
            <article class="w-full bg-light-surface border border-light-outline-variant rounded-2xl p-6 shadow-sm flex flex-col gap-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-col gap-1">
                        <h1 class="font-headline text-2xl font-bold text-azul-caribe">¿Se te olvidó la clave?</h1>
                        <p class="text-sm text-light-on-surface-variant">Ingresa tu correo registrado y te mandamos un código al tiro para restablecerla.</p>
                    </div>
                    <span class="w-10 h-10 rounded-full bg-aqua-tint border border-aqua-splash flex items-center justify-center shrink-0 text-azul-caribe">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">lock_reset</span>
                    </span>
                </div>

                <form method="POST" action="{{ route('password.forgot.submit') }}" class="flex flex-col gap-4">
                    @csrf

                    <label class="w-full flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-azul-caribe">Tu correo registrado</span>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">mail</span>
                            <input id="recovery-email" type="email" name="email" inputmode="email" required
                                   value="{{ old('email', session('pwd_reset_email')) }}" placeholder="tu@correo.ve"
                                   class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm text-light-on-surface placeholder:text-light-outline focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                        </div>
                    </label>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 min-h-[52px] rounded-full bg-rojo-cta text-blanco font-semibold text-[15px] shadow-sm hover:bg-rojo-gotrip active:scale-[0.98] transition cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]">send</span>
                        <span>Enviar código al correo</span>
                    </button>
                </form>

                <div class="pt-3 border-t border-light-outline-variant flex items-center justify-between gap-2 text-sm">
                    <span class="text-light-on-surface-variant">¿Ya te acordaste de tu clave?</span>
                    <a href="{{ route('login') }}" class="font-semibold text-rojo-cta hover:underline">Volver a Acceso</a>
                </div>
            </article>

            <!-- Pie de seguridad y enlaces legales -->
            <footer class="flex flex-col items-center gap-2 text-light-on-surface-variant text-[11px] font-semibold">
                <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1">
                    <a href="{{ route('legal.terminos') }}" class="text-azul-caribe hover:underline">Términos y Condiciones</a>
                    <a href="{{ route('legal.privacidad') }}" class="text-azul-caribe hover:underline">Política de Privacidad</a>
                    <a href="{{ route('legal.aviso') }}" class="text-azul-caribe hover:underline">Aviso Legal</a>
                </div>
                <div class="flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px] text-azul-caribe">verified_user</span>
                    <span>Acceso seguro JWT • Hora de Caracas, papá</span>
                </div>
            </footer>
        </div>
    </section>
</div>
@endsection
