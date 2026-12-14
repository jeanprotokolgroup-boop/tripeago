@extends('layouts.app')
@section('title', 'TripeaGo — Aviso Legal')

@section('content')
@php
    $backUrl = session('jwt') ? route('dashboard') : route('login');
@endphp

@if (!session('user'))
<header class="bg-rojo-cta text-blanco px-4 lg:px-6 py-3 shadow-sm">
    <div class="max-w-[1280px] mx-auto flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-4">
            <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-light-surface text-azul-caribe hover:bg-aqua-tint text-[13px] font-semibold transition">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Volver</span>
            </a>
            <img src="/images/logo-tripeago.png" alt="TripeaGo" class="h-9 w-auto object-contain shrink-0">
        </div>

        <nav aria-label="Documentación legal" class="flex flex-wrap items-center gap-1.5 text-[13px] font-semibold">
            <a href="{{ route('legal.terminos') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-blanco hover:bg-error transition">
                <span class="material-symbols-outlined text-[18px]">gavel</span>
                <span>Términos y Condiciones</span>
            </a>
            <a href="{{ route('legal.privacidad') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-blanco hover:bg-error transition">
                <span class="material-symbols-outlined text-[18px]">shield_lock</span>
                <span>Política de Privacidad</span>
            </a>
            <a href="{{ route('legal.aviso') }}" aria-current="page" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-rojo-cta">
                <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;">balance</span>
                <span>Aviso Legal</span>
            </a>
        </nav>
    </div>
</header>
@else
<div class="bg-light-surface border-b border-light-outline-variant px-4 lg:px-6 py-3">
    <div class="max-w-[1280px] mx-auto flex flex-wrap items-center justify-between gap-3">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-light-surface-ivory border border-light-outline-variant text-azul-caribe hover:bg-aqua-tint text-xs font-semibold">
            <span class="material-symbols-outlined text-[17px]">arrow_back</span>
            <span>Volver al panel</span>
        </a>
        <nav aria-label="Documentación legal" class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
            <a href="{{ route('legal.terminos') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface-ivory text-azul-caribe hover:bg-aqua-tint">
                <span class="material-symbols-outlined text-[16px]">gavel</span>
                <span>Términos y Condiciones</span>
            </a>
            <a href="{{ route('legal.privacidad') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface-ivory text-azul-caribe hover:bg-aqua-tint">
                <span class="material-symbols-outlined text-[16px]">shield_lock</span>
                <span>Política de Privacidad</span>
            </a>
            <a href="{{ route('legal.aviso') }}" aria-current="page" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-rojo-cta text-blanco">
                <span class="material-symbols-outlined text-[16px]">balance</span>
                <span>Aviso Legal</span>
            </a>
        </nav>
    </div>
</div>
@endif

<div class="w-full max-w-[1280px] mx-auto px-4 lg:p-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Columna lateral -->
    <aside class="lg:col-span-4 lg:sticky lg:top-20 flex flex-col gap-4">
        <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-6 shadow-sm flex flex-col gap-4">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-lg bg-aqua-tint border border-aqua-splash flex items-center justify-center text-azul-caribe shrink-0">
                    <span class="material-symbols-outlined text-[20px]">balance</span>
                </span>
                <div>
                    <p class="text-[11px] font-semibold text-aqua-deep uppercase">Identificación Mercantil</p>
                    <h2 class="font-title text-base font-bold text-azul-caribe">Resumen del Aviso</h2>
                </div>
            </div>

            <nav aria-label="Secciones de Aviso Legal" class="flex flex-col gap-1 text-[13px] font-semibold">
                <a href="#datos-titular" class="px-3 py-2 rounded-lg bg-aqua-tint text-azul-caribe hover:bg-aqua-soft transition">Datos Identificativos del Titular</a>
                <a href="#propiedad-intelectual" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">Propiedad Intelectual</a>
                <a href="#alcance-operativo" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">Alcance Informativo y Operativo</a>
                <a href="#anexo-declaraciones" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">Declaraciones Operativas</a>
            </nav>

            <div class="p-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-1">
                <span class="text-[11px] font-semibold text-azul-caribe">Atención directa</span>
                <span class="text-[13px] font-semibold text-azul-caribe tabular-nums">+58 426 79 1122</span>
                <span class="text-[11px] text-light-on-surface-variant">contacto@tripeago.com</span>
            </div>
        </section>
    </aside>

    <!-- Documento principal -->
    <article class="lg:col-span-8 bg-light-surface border border-light-outline-variant rounded-2xl p-6 lg:p-8 shadow-sm flex flex-col gap-6">
        <header class="border-b border-light-outline-variant pb-4 flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-aqua-soft text-aqua-deep">
                    <span class="material-symbols-outlined text-[15px]">corporate_fare</span>
                    Comercio Electrónico Venezuela
                </span>
                <span class="px-3 py-1 rounded-full bg-light-surface-ivory border border-light-outline-variant text-light-on-surface-variant tabular-nums">
                    Última actualización: 09/12/2026
                </span>
            </div>
            <h1 class="font-headline text-2xl font-bold text-azul-caribe">3. Aviso Legal</h1>
            <p class="text-sm text-light-on-surface-variant leading-relaxed">
                De conformidad con las disposiciones aplicables al comercio electrónico y servicios digitales en la República Bolivariana de Venezuela, se ponen a disposición de los usuarios los siguientes datos identificativos del titular de TripeaGo.
            </p>
        </header>

        <section id="datos-titular" class="flex flex-col gap-2.5 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Datos Identificativos del Titular</h2>
            <div class="rounded-xl border border-light-outline-variant divide-y divide-light-outline-variant overflow-hidden text-sm">
                <div class="p-3.5 bg-light-surface-ivory grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-4">
                    <span class="sm:col-span-5 font-semibold text-azul-caribe">Denominación / Razón Social</span>
                    <span class="sm:col-span-7 text-light-on-surface">TripeaGo C.A.</span>
                </div>
                <div class="p-3.5 bg-light-surface grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-4">
                    <span class="sm:col-span-5 font-semibold text-azul-caribe">Registro de Información Fiscal (RIF)</span>
                    <span class="sm:col-span-7 text-light-on-surface tabular-nums">J-*********</span>
                </div>
                <div class="p-3.5 bg-light-surface-ivory grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-4">
                    <span class="sm:col-span-5 font-semibold text-azul-caribe">Datos de Registro Mercantil</span>
                    <span class="sm:col-span-7 text-light-on-surface">Inscrita ante el Registro Mercantil de la Circunscripción Judicial del Estado Bolívar, Venezuela</span>
                </div>
                <div class="p-3.5 bg-light-surface grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-4">
                    <span class="sm:col-span-5 font-semibold text-azul-caribe">Domicilio Fiscal</span>
                    <span class="sm:col-span-7 text-light-on-surface">Ciudad Guayana, Estado Bolívar, Venezuela</span>
                </div>
                <div class="p-3.5 bg-light-surface-ivory grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-4">
                    <span class="sm:col-span-5 font-semibold text-azul-caribe">Correo Electrónico de Contacto</span>
                    <span class="sm:col-span-7 text-light-on-surface">contacto@tripeago.com</span>
                </div>
                <div class="p-3.5 bg-light-surface grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-4">
                    <span class="sm:col-span-5 font-semibold text-azul-caribe">Teléfono de Atención</span>
                    <span class="sm:col-span-7 text-light-on-surface tabular-nums">+58 426 79 1122</span>
                </div>
            </div>
        </section>

        <section id="propiedad-intelectual" class="flex flex-col gap-2.5 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Propiedad Intelectual</h2>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm leading-relaxed">
                <p>El código fuente, diseño gráfico, interfaces, logotipos, marcas, bases de datos y contenidos de TripeaGo son propiedad exclusiva de TripeaGo o cuentan con las licencias correspondientes, encontrándose protegidos por la Ley sobre el Derecho de Autor y demás normativa de propiedad intelectual vigente en la República Bolivariana de Venezuela. Queda prohibida su reproducción, ingeniería inversa, distribución o modificación sin autorización previa y por escrito.</p>
            </div>
        </section>

        <section id="alcance-operativo" class="flex flex-col gap-2.5 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Alcance Informativo y Operativo</h2>
            <div class="p-4 rounded-xl bg-aqua-tint border border-aqua-splash text-sm leading-relaxed">
                <p>TripeaGo actúa únicamente como intermediario tecnológico entre usuarios particulares. Las tarifas mostradas tienen carácter referencial u operativo para facilitar el acuerdo directo entre Pasajero y Conductor, siendo estos últimos los únicos responsables de las obligaciones fiscales, tributarias y legales derivadas de cada traslado.</p>
            </div>
        </section>

        <section id="anexo-declaraciones" class="flex flex-col gap-2.5 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Declaraciones Operativas de la Plataforma</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm leading-relaxed">
                <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-1">
                    <span class="text-[11px] font-semibold text-aqua-deep uppercase">Consentimiento electrónico</span>
                    <p>Cada aceptación queda registrada con fecha, hora e identificador de usuario conforme a la Ley sobre Mensajes de Datos y Firmas Electrónicas.</p>
                </div>
                <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-1">
                    <span class="text-[11px] font-semibold text-aqua-deep uppercase">Póliza RCV obligatoria</span>
                    <p>Todo vehículo habilitado mantiene póliza de Responsabilidad Civil de Vehículos (RCV) vigente conforme a la Ley de Transporte Terrestre.</p>
                </div>
            </div>
        </section>

        <footer class="pt-4 border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-3 text-[13px] font-semibold">
            <a href="{{ route('legal.privacidad') }}" class="text-azul-caribe hover:underline">← Política de Privacidad</a>
            <a href="{{ route('register') }}" class="text-rojo-cta hover:underline">Ir al Registro TripeaGo →</a>
        </footer>
    </article>
</div>
@endsection
