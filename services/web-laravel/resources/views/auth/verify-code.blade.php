@extends('layouts.app')
@section('title', 'TripeaGo — Código de Verificación')

@section('content')
<div class="min-h-screen w-full grid grid-cols-1 lg:grid-cols-12">
    <!-- Panel izquierdo web -->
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
                <span class="w-2.5 h-2.5 rounded-full bg-success" aria-hidden="true"></span>
                <span class="text-[13px] font-semibold text-azul-caribe">Operando en Ciudad Guayana y toda Venezuela</span>
            </div>
        </div>

        <div class="relative z-10 max-w-xl w-full mx-auto flex flex-col items-center text-center gap-5">
            <img src="/images/logo-tripeago.png" alt="TripeaGo — ¡Resuelve en un toque!"
                 class="w-[460px] max-w-full h-auto object-contain mx-auto drop-shadow-sm">

            <p class="text-base text-light-on-surface max-w-prose leading-relaxed">
                Confirma el código que enviamos a tu correo para proteger tu cuenta y pasar directo al cambio de contraseña.
            </p>

            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-rojo-cta">pin</span>
                    Código de 6 dígitos
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-success">verified_user</span>
                    Verificación segura
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-[13px] font-semibold shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-on-warning">timer</span>
                    Válido por 10 min
                </span>
            </div>
        </div>

        <div class="relative z-10 text-[11px] font-semibold text-aqua-deep">
            TripeaGo Venezuela • Movilidad urbana caribeña
        </div>
    </aside>

    <!-- Panel derecho: OTP de 6 dígitos -->
    <section class="lg:col-span-6 bg-light-surface-ivory px-4 py-8 flex flex-col items-center justify-center gap-5">
        <header class="lg:hidden flex flex-col items-center text-center">
            <img src="/images/logo-tripeago.png" alt="TripeaGo" class="w-64 h-auto object-contain">
        </header>

        <div class="w-full max-w-[440px] flex flex-col gap-4">
            <article class="w-full bg-light-surface border border-light-outline-variant rounded-2xl p-6 shadow-sm flex flex-col gap-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-col gap-1">
                        <h1 class="font-headline text-2xl font-bold text-azul-caribe">Inserta tu código</h1>
                        <p class="text-sm text-light-on-surface-variant">
                            Revisa tu bandeja de entrada y escribe los 6 dígitos que enviamos a
                            <strong class="font-semibold text-azul-caribe">{{ $email }}</strong>.
                        </p>
                    </div>
                    <span class="w-10 h-10 rounded-full bg-aqua-tint border border-aqua-splash flex items-center justify-center shrink-0 text-azul-caribe">
                        <span class="material-symbols-outlined text-[20px]">mark_email_read</span>
                    </span>
                </div>

                @if (!empty($demoCode))
                    <div class="p-3 rounded-xl bg-aqua-tint border border-aqua-splash flex items-center justify-between gap-2 text-xs text-aqua-deep">
                        <span class="font-medium">Código generado para entorno local/demo:</span>
                        <strong class="font-headline text-base tracking-widest text-azul-caribe tabular-nums">{{ $demoCode }}</strong>
                    </div>
                @endif

                <form id="verify-otp-form" method="POST" action="{{ route('password.verify.submit') }}" class="flex flex-col gap-4">
                    @csrf
                    <input type="hidden" name="email" value="{{ $email }}">
                    <input type="hidden" id="otp-combined-code" name="code" value="{{ $demoCode ?? '' }}">

                    <div class="flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-azul-caribe">Código de verificación</span>
                            <span id="otp-countdown" class="text-[11px] font-semibold text-success tabular-nums">Expira en 10:00</span>
                        </div>

                        <div class="grid grid-cols-6 gap-2" role="group" aria-label="Código de 6 dígitos">
                            @php $digits = str_split(str_pad((string) ($demoCode ?? ''), 6, ' ')); @endphp
                            @for ($i = 0; $i < 6; $i++)
                                <input type="text" inputmode="numeric" maxlength="1" aria-label="Dígito {{ $i + 1 }}"
                                       value="{{ trim($digits[$i] ?? '') }}"
                                       class="otp-input w-full h-14 text-center rounded-xl bg-light-surface-ivory border border-light-outline-variant font-headline text-xl font-bold text-azul-caribe tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                            @endfor
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 min-h-[52px] rounded-full bg-rojo-cta text-blanco font-semibold text-[15px] shadow-sm hover:bg-rojo-gotrip active:scale-[0.98] transition cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]">verified</span>
                        <span>Verificar código</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('password.verify.resend') }}" class="flex items-center justify-center">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 py-1.5 text-[13px] font-semibold text-azul-caribe hover:underline cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">refresh</span>
                        <span>Reenviar código al correo</span>
                    </button>
                </form>

                <div class="pt-3 border-t border-light-outline-variant flex items-center justify-between gap-2 text-sm">
                    <span class="text-light-on-surface-variant">¿Correo equivocado?</span>
                    <a href="{{ route('password.forgot') }}" class="font-semibold text-rojo-cta hover:underline">Cambiar correo</a>
                </div>
            </article>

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

@push('scripts')
<script>
(function () {
    const otpInputs = Array.from(document.querySelectorAll('.otp-input'));
    const hiddenInput = document.getElementById('otp-combined-code');
    const countdownEl = document.getElementById('otp-countdown');

    function syncCombined() {
        hiddenInput.value = otpInputs.map(el => el.value.trim()).join('');
    }

    otpInputs.forEach((input, idx) => {
        input.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 1);
            syncCombined();
            if (this.value && idx < otpInputs.length - 1) {
                otpInputs[idx + 1].focus();
            }
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !this.value && idx > 0) {
                otpInputs[idx - 1].focus();
            }
        });

        input.addEventListener('paste', function (e) {
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!pasted) return;
            e.preventDefault();
            pasted.split('').forEach((ch, pos) => {
                if (otpInputs[pos]) otpInputs[pos].value = ch;
            });
            syncCombined();
            const nextIdx = Math.min(pasted.length, otpInputs.length - 1);
            otpInputs[nextIdx].focus();
        });
    });

    document.getElementById('verify-otp-form').addEventListener('submit', syncCombined);

    let remaining = 600;
    const timer = setInterval(() => {
        remaining = Math.max(0, remaining - 1);
        const mm = String(Math.floor(remaining / 60)).padStart(2, '0');
        const ss = String(remaining % 60).padStart(2, '0');
        if (countdownEl) countdownEl.textContent = `Expira en ${mm}:${ss}`;
        if (remaining <= 0) clearInterval(timer);
    }, 1000);
})();
</script>
@endpush
