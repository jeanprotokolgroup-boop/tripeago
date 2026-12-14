@extends('layouts.app')
@section('title', 'TripeaGo — Política de Privacidad')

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
            <a href="{{ route('legal.privacidad') }}" aria-current="page" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-rojo-cta">
                <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;">shield_lock</span>
                <span>Política de Privacidad</span>
            </a>
            <a href="{{ route('legal.aviso') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-blanco hover:bg-error transition">
                <span class="material-symbols-outlined text-[18px]">balance</span>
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
            <a href="{{ route('legal.privacidad') }}" aria-current="page" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-rojo-cta text-blanco">
                <span class="material-symbols-outlined text-[16px]">shield_lock</span>
                <span>Política de Privacidad</span>
            </a>
            <a href="{{ route('legal.aviso') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface-ivory text-azul-caribe hover:bg-aqua-tint">
                <span class="material-symbols-outlined text-[16px]">balance</span>
                <span>Aviso Legal</span>
            </a>
        </nav>
    </div>
</div>
@endif

<div class="w-full max-w-[1280px] mx-auto px-4 lg:p-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Índice lateral -->
    <aside class="lg:col-span-4 lg:sticky lg:top-20 flex flex-col gap-4">
        <section class="bg-light-surface border border-light-outline-variant rounded-2xl p-6 shadow-sm flex flex-col gap-4">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-lg bg-aqua-tint border border-aqua-splash flex items-center justify-center text-azul-caribe shrink-0">
                    <span class="material-symbols-outlined text-[20px]">shield_lock</span>
                </span>
                <div>
                    <p class="text-[11px] font-semibold text-aqua-deep uppercase">Art. 60 CRBV</p>
                    <h2 class="font-title text-base font-bold text-azul-caribe">Protección de Datos</h2>
                </div>
            </div>

            <nav aria-label="Secciones de Privacidad" class="flex flex-col gap-1 text-[13px] font-semibold">
                <a href="#privacidad-1" class="px-3 py-2 rounded-lg bg-aqua-tint text-azul-caribe hover:bg-aqua-soft transition">1. Responsable del Tratamiento</a>
                <a href="#privacidad-2" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">2. Datos Personales Recopilados</a>
                <a href="#privacidad-3" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">3. Finalidad del Tratamiento</a>
                <a href="#privacidad-4" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">4. Transferencia y Acceso</a>
                <a href="#privacidad-5" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">5. Seguridad y Derechos ARCO</a>
            </nav>

            <div class="p-3 rounded-xl bg-aqua-tint border border-aqua-splash flex flex-col gap-1">
                <span class="text-[11px] font-semibold text-aqua-deep">Contacto de Privacidad</span>
                <span class="text-[13px] font-semibold text-azul-caribe">contacto@tripeago.com</span>
                <span class="text-[11px] text-light-on-surface-variant">Acceso, rectificación o eliminación de cuenta</span>
            </div>
        </section>
    </aside>

    <!-- Documento principal -->
    <article class="lg:col-span-8 bg-light-surface border border-light-outline-variant rounded-2xl p-6 lg:p-8 shadow-sm flex flex-col gap-6">
        <header class="border-b border-light-outline-variant pb-4 flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-aqua-soft text-aqua-deep">
                    <span class="material-symbols-outlined text-[15px]">lock</span>
                    Constitución RBV • Artículo 60
                </span>
                <span class="px-3 py-1 rounded-full bg-light-surface-ivory border border-light-outline-variant text-light-on-surface-variant tabular-nums">
                    Última actualización: 09/12/2026
                </span>
            </div>
            <h1 class="font-headline text-2xl font-bold text-azul-caribe">2. Política de Privacidad y Protección de Datos</h1>
            <p class="text-sm text-light-on-surface-variant leading-relaxed">
                En cumplimiento de los derechos constitucionales al honor, vida privada, intimidad, propia imagen, confidencialidad e información consagrados en el artículo 60 de la Constitución de la República Bolivariana de Venezuela, TripeaGo C.A. informa a los usuarios de TripeaGo sobre el tratamiento, resguardo y finalidad de sus datos personales.
            </p>
        </header>

        <section id="privacidad-1" class="flex flex-col gap-2.5 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">1. Responsable del Tratamiento</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-0.5">
                    <span class="text-[11px] font-semibold text-light-on-surface-variant uppercase">Titular</span>
                    <span class="text-[13px] font-semibold text-azul-caribe">TripeaGo C.A.</span>
                </div>
                <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-0.5">
                    <span class="text-[11px] font-semibold text-light-on-surface-variant uppercase">RIF</span>
                    <span class="text-[13px] font-semibold text-azul-caribe tabular-nums">J-*********</span>
                </div>
                <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-0.5">
                    <span class="text-[11px] font-semibold text-light-on-surface-variant uppercase">Domicilio</span>
                    <span class="text-[13px] font-semibold text-azul-caribe">Ciudad Guayana, Bolívar, Venezuela</span>
                </div>
                <div class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-0.5">
                    <span class="text-[11px] font-semibold text-light-on-surface-variant uppercase">Correo de privacidad</span>
                    <span class="text-[13px] font-semibold text-azul-caribe">contacto@tripeago.com</span>
                </div>
            </div>
        </section>

        <section id="privacidad-2" class="flex flex-col gap-2.5 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">2. Datos Personales Recopilados</h2>
            <p class="text-sm text-light-on-surface-variant">La Plataforma recopila únicamente los datos estrictamente necesarios para la prestación del servicio tecnológico:</p>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">Datos de identificación y contacto:</strong> Nombres y apellidos, cédula de identidad (cuando sea requerida para validación básica), número telefónico, correo electrónico y credenciales cifradas.</p>
                <p><strong class="text-azul-caribe">Datos de geolocalización:</strong> Ubicación en tiempo real mediante GPS durante el uso activo de la aplicación (para calcular rutas, ubicar vehículos cercanos y monitorear traslados en curso).</p>
                <p><strong class="text-azul-caribe">Documentación del vehículo (Conductores):</strong> Placa, seriales visibles en documentos, marca, modelo, año, color, documento de propiedad o autorización, póliza de responsabilidad civil y fotografías de la unidad.</p>
                <p><strong class="text-azul-caribe">Soportes de pago:</strong> Imágenes o capturas de comprobantes de pago adjuntadas por el Pasajero dentro de cada traslado.</p>
                <p><strong class="text-azul-caribe">Registros operativos:</strong> Historial de viajes, calificaciones, incidencias y comunicaciones con soporte técnico.</p>
            </div>
        </section>

        <section id="privacidad-3" class="flex flex-col gap-2.5 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">3. Finalidad del Tratamiento</h2>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">3.1. Operación del traslado:</strong> Permitir la conexión operativa entre Pasajeros y Conductores disponibles.</p>
                <p><strong class="text-azul-caribe">3.2. Validación vehicular:</strong> Evaluar y aprobar los requisitos del vehículo por parte de la Administración.</p>
                <p><strong class="text-azul-caribe">3.3. Registro de pago P2P:</strong> Registrar y mostrar al Conductor el comprobante de pago adjuntado por el Pasajero para su verificación directa.</p>
                <p><strong class="text-azul-caribe">3.4. Seguridad y prevención de fraude:</strong> Atender reclamos, auditar disputas operativas y prevenir fraudes o suplantación de identidad.</p>
                <p><strong class="text-azul-caribe">3.5. Comunicaciones operativas:</strong> Enviar notificaciones técnicas o administrativas relacionadas con el estado del viaje o el vencimiento de documentos del vehículo.</p>
            </div>
        </section>

        <section id="privacidad-4" class="flex flex-col gap-2.5 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">4. Transferencia y Acceso a los Datos</h2>
            <div class="p-4 rounded-xl bg-aqua-tint border border-aqua-splash flex flex-col gap-2.5 text-sm leading-relaxed">
                <p class="font-semibold text-aqua-deep">TripeaGo no comercializa, vende ni cede bases de datos a terceros. Los datos solo son accesibles para:</p>
                <p><strong class="text-azul-caribe">La contraparte del traslado:</strong> Durante un viaje activo, el Pasajero accede al nombre del Conductor, ubicación y datos/placa del vehículo; el Conductor accede al nombre del Pasajero, ubicación de origen/destino y a la imagen del comprobante de pago adjuntado.</p>
                <p><strong class="text-azul-caribe">Personal administrador autorizado:</strong> Únicamente para aprobar vehículos, brindar soporte técnico y revisar incidencias.</p>
                <p><strong class="text-azul-caribe">Proveedores de infraestructura tecnológica:</strong> Servicios de alojamiento en la nube, mapas y notificaciones necesarios para el funcionamiento técnico de la aplicación, bajo acuerdos de confidencialidad.</p>
                <p><strong class="text-azul-caribe">Autoridades competentes:</strong> Previo requerimiento judicial o administrativo emitido conforme a la ley venezolana.</p>
            </div>
        </section>

        <section id="privacidad-5" class="flex flex-col gap-2.5 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">5. Seguridad, Conservación y Derechos del Usuario</h2>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">Medidas de seguridad:</strong> Aplicamos protocolos de seguridad técnica (cifrado de comunicaciones, control de acceso por roles y resguardo seguro de archivos) para proteger los datos contra pérdida, alteración o acceso no autorizado.</p>
                <p><strong class="text-azul-caribe">Plazo de conservación:</strong> Los registros operativos y comprobantes se conservan durante el tiempo necesario para atender soporte, auditorías internas y plazos de prescripción legal.</p>
                <p><strong class="text-azul-caribe">Ejercicio de derechos:</strong> El usuario podrá ejercer sus derechos de acceso, rectificación, actualización o solicitud de eliminación de cuenta enviando una comunicación a <strong class="text-azul-caribe">contacto@tripeago.com</strong>, siempre que no existan incidencias abiertas o deberes legales de conservación.</p>
            </div>
        </section>

        <footer class="pt-4 border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-3 text-[13px] font-semibold">
            <a href="{{ route('legal.terminos') }}" class="text-azul-caribe hover:underline">← Términos y Condiciones</a>
            <a href="{{ route('legal.aviso') }}" class="text-azul-caribe hover:underline">Ver Aviso Legal →</a>
        </footer>
    </article>
</div>
@endsection
