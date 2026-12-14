@extends('layouts.app')
@section('title', 'TripeaGo — Términos y Condiciones')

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
            <a href="{{ route('legal.terminos') }}" aria-current="page" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface text-rojo-cta">
                <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;">gavel</span>
                <span>Términos y Condiciones</span>
            </a>
            <a href="{{ route('legal.privacidad') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-blanco hover:bg-error transition">
                <span class="material-symbols-outlined text-[18px]">shield_lock</span>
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
            <a href="{{ route('legal.terminos') }}" aria-current="page" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-rojo-cta text-blanco">
                <span class="material-symbols-outlined text-[16px]">gavel</span>
                <span>Términos y Condiciones</span>
            </a>
            <a href="{{ route('legal.privacidad') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-light-surface-ivory text-azul-caribe hover:bg-aqua-tint">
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
                    <span class="material-symbols-outlined text-[20px]">gavel</span>
                </span>
                <div>
                    <p class="text-[11px] font-semibold text-aqua-deep uppercase">Marco Legal Venezuela</p>
                    <h2 class="font-title text-base font-bold text-azul-caribe">Índice de Cláusulas</h2>
                </div>
            </div>

            <nav aria-label="Cláusulas de Términos y Condiciones" class="flex flex-col gap-1 text-[13px] font-semibold">
                <a href="#clausula-1" class="px-3 py-2 rounded-lg bg-aqua-tint text-azul-caribe hover:bg-aqua-soft transition">1. Naturaleza Tecnológica del Servicio</a>
                <a href="#clausula-2" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">2. Capacidad Legal y Registro</a>
                <a href="#clausula-3" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">3. Habilitación de Conductores</a>
                <a href="#clausula-4" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">4. Traslado y Pagos Directos (P2P)</a>
                <a href="#clausula-5" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">5. Obligaciones y Prohibiciones</a>
                <a href="#clausula-6" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">6. Limitación de Responsabilidad</a>
                <a href="#clausula-7" class="px-3 py-2 rounded-lg text-light-on-surface-variant hover:bg-light-surface-ivory hover:text-azul-caribe transition">7. Modificaciones y Jurisdicción</a>
            </nav>

            <div class="p-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-1 text-[11px]">
                <span class="font-semibold text-azul-caribe">Titular de la plataforma</span>
                <span class="text-light-on-surface-variant">TripeaGo C.A. • RIF J-********</span>
                <span class="text-light-on-surface-variant">Ciudad Guayana, Estado Bolívar, Venezuela</span>
            </div>
        </section>
    </aside>

    <!-- Documento principal -->
    <article class="lg:col-span-8 bg-light-surface border border-light-outline-variant rounded-2xl p-6 lg:p-8 shadow-sm flex flex-col gap-6">
        <header class="border-b border-light-outline-variant pb-4 flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-aqua-soft text-aqua-deep">
                    <span class="material-symbols-outlined text-[15px]">verified_user</span>
                    República Bolivariana de Venezuela
                </span>
                <span class="px-3 py-1 rounded-full bg-light-surface-ivory border border-light-outline-variant text-light-on-surface-variant tabular-nums">
                    Última actualización: 09/12/2026
                </span>
            </div>
            <h1 class="font-headline text-2xl font-bold text-azul-caribe">1. Términos y Condiciones de Uso</h1>
            <p class="text-sm text-light-on-surface-variant leading-relaxed">
                Los presentes Términos y Condiciones regulan el acceso y uso de la aplicación móvil y plataforma tecnológica TripeaGo, operada por TripeaGo C.A., domiciliada en Ciudad Guayana, Bolívar, Venezuela e identificada con el RIF J-********. Al registrarse como Pasajero o Conductor y marcar la casilla de aceptación, el usuario manifiesta su consentimiento expreso e inequívoco conforme a la Ley sobre Mensajes de Datos y Firmas Electrónicas de la República Bolivariana de Venezuela.
            </p>
        </header>

        <section id="clausula-1" class="flex flex-col gap-2 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Cláusula Primera: Naturaleza Tecnológica del Servicio</h2>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">1.1. Intermediación tecnológica:</strong> TripeaGo es exclusivamente una herramienta tecnológica de intermediación que facilita el contacto entre usuarios que requieren traslados individuales ("Pasajeros") y propietarios o tenedores legítimos de vehículos particulares que ofrecen realizar dichos traslados ("Conductores").</p>
                <p><strong class="text-azul-caribe">1.2. Ausencia de prestación de transporte:</strong> El Titular de la Plataforma no es una empresa de transporte terrestre, no presta servicios de transporte público ni privado, no es propietario de los vehículos registrados ni ejerce control operativo sobre las rutas o ejecución física del traslado.</p>
                <p><strong class="text-azul-caribe">1.3. Independencia jurídica:</strong> No existe relación laboral, de dependencia, agencia, mandato, sociedad ni representación entre TripeaGo y los Conductores. Cada Conductor actúa por cuenta propia y bajo su exclusiva responsabilidad, asumiendo sus obligaciones fiscales, civiles, administrativas y de tránsito.</p>
            </div>
        </section>

        <section id="clausula-2" class="flex flex-col gap-2 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Cláusula Segunda: Capacidad Legal y Registro</h2>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">2.1. Mayoría de edad y capacidad:</strong> El uso de la Plataforma está reservado exclusivamente a personas naturales mayores de dieciocho (18) años con plena capacidad civil conforme al Código Civil Venezolano.</p>
                <p><strong class="text-azul-caribe">2.2. Veracidad de la información:</strong> El usuario garantiza que los datos suministrados durante el registro son veraces, exactos y actuales, comprometiéndose a mantener la confidencialidad y seguridad de sus credenciales de acceso.</p>
            </div>
        </section>

        <section id="clausula-3" class="flex flex-col gap-2 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Cláusula Tercera: Habilitación de Conductores y Evaluación Exclusiva del Vehículo</h2>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">3.1. Criterio único de validación:</strong> La aprobación de una cuenta de Conductor dentro de la Plataforma se realiza única y exclusivamente mediante la verificación documental de los requisitos exigidos respecto al vehículo (certificado de registro o título de propiedad, autorización del propietario si aplica, póliza de Responsabilidad Civil de Vehículos vigente, fotografías de la unidad y demás recaudos solicitados en el formulario).</p>
                <p><strong class="text-azul-caribe">3.2. Alcance de la revisión:</strong> La Plataforma no realiza evaluaciones médicas, psicológicas, pruebas prácticas de manejo ni investigación de antecedentes penales o personales del Conductor, limitándose a registrar su identificación básica de cuenta y la documentación del vehículo.</p>
                <p><strong class="text-azul-caribe">3.3. Declaración jurada del Conductor:</strong> Al solicitar su habilitación, el Conductor declara bajo fe de juramento que posee licencia de conducir vigente del grado correspondiente, certificado médico vial vigente, y que cumple cabalmente con la Ley de Transporte Terrestre y demás normativas nacionales, estatales y municipales aplicables.</p>
                <p><strong class="text-azul-caribe">3.4. Vigencia documental:</strong> La Administración podrá suspender de forma automática o manual cualquier vehículo cuya documentación expire o presente inconsistencias hasta su debida actualización.</p>
            </div>
        </section>

        <section id="clausula-4" class="flex flex-col gap-2 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Cláusula Cuarta: Funcionamiento del Traslado y Pagos Directos (P2P)</h2>
            <div class="p-4 rounded-xl bg-aqua-tint border border-aqua-splash flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">4.1. Acuerdo de traslado:</strong> El Pasajero solicita un traslado indicando origen y destino, visualizando el monto de referencia o tarifa acordada antes de confirmar el servicio.</p>
                <p><strong class="text-azul-caribe">4.2. Modalidad de pago directo:</strong> La Plataforma no es una institución financiera, pasarela de pagos, agregador ni entidad captadora de fondos, ni recibe o custodia dinero de los usuarios. El pago del traslado se efectúa de manera directa entre el Pasajero y el Conductor mediante los instrumentos acordados entre ellos (bolívares mediante Pago Móvil o transferencia interbancaria, efectivo u otros medios lícitos permitidos en la República Bolivariana de Venezuela).</p>
                <p><strong class="text-azul-caribe">4.3. Carga y validación de comprobante:</strong> Como registro operativo dentro de la Plataforma: (a) el Pasajero deberá adjuntar dentro del viaje la fotografía o captura de pantalla legible del comprobante de pago realizado al Conductor; y (b) el Conductor deberá verificar en sus propios medios la recepción efectiva de los fondos y confirmar el pago en la aplicación.</p>
                <p><strong class="text-azul-caribe">4.4. Prohibición de fraude:</strong> Queda terminantemente prohibido adjuntar comprobantes falsificados, editados, duplicados o correspondientes a otras operaciones. Tal conducta acarreará la suspensión definitiva e inmediata de la cuenta, sin perjuicio de la responsabilidad civil o penal conforme a la legislación venezolana (incluyendo la Ley Especial contra los Delitos Informáticos).</p>
                <p><strong class="text-azul-caribe">4.5. Disputas sobre pagos:</strong> En caso de controversia entre Pasajero y Conductor sobre la recepción o autenticidad de un pago, la Administración podrá consultar la imagen adjunta en el historial del viaje únicamente como elemento informativo de soporte, sin asumir obligación de cobro, reembolso ni indemnización.</p>
            </div>
        </section>

        <section id="clausula-5" class="flex flex-col gap-2 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Cláusula Quinta: Obligaciones y Prohibiciones de los Usuarios</h2>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">5.1. Conducta y legalidad:</strong> Ambos usuarios se obligan a mantener un trato respetuoso, abstenerse de transportar sustancias ilícitas, armas o mercancía prohibida por la ley venezolana, y cumplir las normas de seguridad vial.</p>
                <p><strong class="text-azul-caribe">5.2. Facultad de suspensión:</strong> La Plataforma se reserva el derecho de suspender temporal o definitivamente cuentas ante reportes graves de seguridad, impagos reiterados, vencimiento de requisitos del vehículo o uso fraudulento de la aplicación.</p>
            </div>
        </section>

        <section id="clausula-6" class="flex flex-col gap-2 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Cláusula Sexta: Exención y Limitación de Responsabilidad</h2>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">6.1. Exclusión de daños en traslados:</strong> En la máxima extensión permitida por el ordenamiento jurídico venezolano, TripeaGo no responde por daños personales, materiales, lucro cesante, accidentes de tránsito, robos, hurtos, infracciones de tránsito, retrasos ni incumplimientos ocurridos antes, durante o después del traslado.</p>
                <p><strong class="text-azul-caribe">6.2. Alcance administrativo de la revisión:</strong> La verificación documental del vehículo efectuada por la Administración es estrictamente administrativa y no constituye garantía técnica sobre el estado mecánico actual de la unidad ni sobre la idoneidad o conducta individual del Conductor.</p>
                <p><strong class="text-azul-caribe">6.3. Disponibilidad del servicio:</strong> El Titular no garantiza la disponibilidad continua e ininterrumpida de la Plataforma frente a fallas eléctricas, interrupciones de telecomunicaciones, servicios de terceros o eventos de caso fortuito y fuerza mayor.</p>
            </div>
        </section>

        <section id="clausula-7" class="flex flex-col gap-2 scroll-mt-24">
            <h2 class="font-title text-[17px] font-bold text-azul-caribe">Cláusula Séptima: Modificaciones, Legislación y Jurisdicción</h2>
            <div class="p-4 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5 text-sm leading-relaxed">
                <p><strong class="text-azul-caribe">7.1. Actualizaciones:</strong> TripeaGo podrá modificar estos Términos y Condiciones notificando a los usuarios a través de la aplicación. El uso posterior constituye aceptación de las nuevas condiciones.</p>
                <p><strong class="text-azul-caribe">7.2. Ley aplicable y tribunales:</strong> Estos Términos se rigen íntegramente por las leyes de la República Bolivariana de Venezuela. Para cualquier controversia derivada de su interpretación o ejecución, las partes se someten a la jurisdicción de los tribunales competentes de la ciudad de Ciudad Guayana, Bolívar, Venezuela.</p>
            </div>
        </section>

        <footer class="pt-4 border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-3 text-xs">
            <span class="text-light-on-surface-variant font-semibold">TripeaGo C.A. • Documentación Legal Venezuela</span>
            <div class="flex items-center gap-4 font-semibold">
                <a href="{{ route('legal.privacidad') }}" class="text-azul-caribe hover:underline">Ver Política de Privacidad →</a>
                <a href="{{ route('legal.aviso') }}" class="text-azul-caribe hover:underline">Ver Aviso Legal →</a>
            </div>
        </footer>
    </article>
</div>
@endsection
