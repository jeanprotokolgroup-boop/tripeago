@extends('layouts.app')
@section('title', 'TripeaGo Admin — Gestión de Administradores')

@php
    $admins = collect($users)->where('role', 'admin')->values();
@endphp

@section('header-extra')
    <span class="hidden sm:inline-block px-3 py-1.5 rounded-full bg-light-surface text-rojo-cta text-[11px] font-bold tabular-nums whitespace-nowrap">
        BCV: Bs. {{ number_format((float) $bcvRate, 2) }} / USD
    </span>
@endsection

@section('content')
<div class="w-full max-w-[1280px] mx-auto px-3 sm:px-4 lg:px-6 py-4 sm:py-6 flex flex-col gap-4 sm:gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-azul-caribe leading-tight">Gestión de Administradores</h1>
            <p class="text-xs sm:text-sm text-light-on-surface-variant mt-0.5">Agrega nuevos operadores y administra accesos a Central TripeaGo</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.tripeagoOpenAvatarStudio({ mode: 'self' })"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-light-surface border border-aqua-splash text-azul-caribe text-xs font-bold hover:bg-aqua-tint cursor-pointer">
                <span class="material-symbols-outlined text-[17px] text-rojo-cta">photo_camera</span>
                <span>Cambiar mi foto / avatar</span>
            </button>
            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold tabular-nums">
                <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
                <span>{{ $admins->where('is_active', true)->count() }} administradores activos</span>
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Columna izquierda (Figma 10f): Formulario Agregar Administrador real -->
        <section class="lg:col-span-5 bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <header class="flex items-center gap-2 border-b border-light-outline-variant pb-3">
                <span class="material-symbols-outlined text-[22px] text-azul-caribe">person_add</span>
                <h2 class="font-headline font-bold text-base text-azul-caribe uppercase tracking-wide">Agregar Administrador</h2>
            </header>

            <form method="POST" action="{{ route('admin.users.store') }}" class="flex flex-col gap-4">
                @csrf
                <input type="hidden" name="role" value="admin">
                <input type="hidden" name="avatar_url" id="new-admin-avatar-input" value="{{ old('avatar_url', '') }}">

                <!-- Selector de Foto desde dispositivo o Avatar físico para el nuevo administrador -->
                <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-2xl bg-aqua-tint/60 border border-aqua-splash">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-12 h-12 rounded-full border-2 border-blanco bg-light-surface shadow-xs overflow-hidden flex items-center justify-center shrink-0">
                            <img id="new-admin-avatar-img" src="{{ old('avatar_url', '') }}" alt="Avatar admin"
                                 class="w-full h-full object-cover {{ old('avatar_url') ? '' : 'hidden' }}">
                            <span id="new-admin-avatar-fallback" class="material-symbols-outlined text-[22px] text-azul-caribe {{ old('avatar_url') ? 'hidden' : '' }}">admin_panel_settings</span>
                        </div>
                        <div class="min-w-0">
                            <p class="font-title font-bold text-xs text-azul-caribe">Foto o avatar del operador</p>
                            <p id="new-admin-avatar-caption" class="text-[11px] text-light-on-surface-variant truncate">Opcional: dispositivo o rasgos físicos</p>
                        </div>
                    </div>
                    <button type="button" onclick="pickAdminAvatar()"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-full bg-azul-caribe hover:bg-aqua-deep text-blanco text-[11px] font-bold cursor-pointer shrink-0">
                        <span class="material-symbols-outlined text-[15px]">add_a_photo</span>
                        <span>Elegir foto</span>
                    </button>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Nombre completo</span>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">person</span>
                        <input type="text" name="full_name" required value="{{ old('full_name') }}" placeholder="Ej. Mariana Delgado"
                               class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                    </div>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Correo electrónico</span>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">mail</span>
                        <input type="email" name="email" required value="{{ old('email') }}" placeholder="operador@tripeago.ve"
                               class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:ring-2 focus:ring-aqua-splash/40 focus:outline-none">
                    </div>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Teléfono</span>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">call</span>
                        <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="+58 412-5550000"
                               class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm tabular-nums focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                    </div>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-semibold text-azul-caribe">Clave temporal de acceso</span>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-[20px]">lock</span>
                        <input type="password" name="password" required minlength="6" placeholder="Mínimo 6 caracteres"
                               class="w-full pl-11 pr-4 py-3 rounded-xl bg-light-surface-ivory border border-light-outline-variant text-sm focus:bg-light-surface focus:border-azul-caribe focus:outline-none">
                    </div>
                </label>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 min-h-[48px] rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco font-semibold text-sm shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">add_moderator</span>
                    <span>Agregar Administrador</span>
                </button>
            </form>
        </section>

        <!-- Columna derecha (Figma 10f): Equipo Administrador -->
        <section class="lg:col-span-7 bg-light-surface border border-light-outline-variant rounded-2xl p-4 sm:p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-light-outline-variant pb-3">
                <h2 class="font-headline font-bold text-base text-azul-caribe uppercase tracking-wide">Equipo Administrador</h2>
                <span class="text-xs font-semibold text-light-on-surface-variant shrink-0">Acceso Central TripeaGo</span>
            </header>

            <!-- Vista móvil en tarjetas -->
            <div class="md:hidden flex flex-col gap-3">
                @foreach ($admins as $adm)
                    @php
                        $admIni = collect(explode(' ', trim($adm['full_name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    @endphp
                    <article class="p-3.5 rounded-xl bg-light-surface-ivory border border-light-outline-variant flex flex-col gap-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-10 h-10 rounded-full bg-aqua-tint border border-aqua-splash flex items-center justify-center text-xs font-bold text-azul-caribe shrink-0 overflow-hidden">
                                    @if (!empty($adm['avatar_url']))
                                        <img src="{{ $adm['avatar_url'] }}" alt="{{ $adm['full_name'] }}" class="w-full h-full object-cover">
                                    @else
                                        <span>{{ $admIni }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-azul-caribe text-sm break-words">{{ $adm['full_name'] }}</p>
                                    <p class="text-xs text-light-on-surface-variant break-all">{{ $adm['email'] }}</p>
                                </div>
                            </div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold shrink-0 {{ $adm['is_active'] ? 'bg-aqua-soft text-aqua-deep' : 'bg-amarillo-soft text-error' }}">
                                {{ $adm['is_active'] ? 'Activo' : 'Inactivo' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-light-outline-variant text-xs">
                            <span class="text-light-on-surface-variant tabular-nums">Tel: <strong class="text-light-on-surface">{{ $adm['phone'] ?? 'S/T' }}</strong></span>
                            @if ($adm['id'] === ($user['id'] ?? ''))
                                <span class="font-semibold text-light-on-surface-variant">Sesión actual</span>
                            @else
                                <form method="POST" action="{{ route('admin.users.status', ['id' => $adm['id']]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $adm['is_active'] ? '0' : '1' }}">
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-semibold cursor-pointer {{ $adm['is_active'] ? 'border border-error text-error bg-light-surface hover:bg-error hover:text-blanco' : 'bg-success text-on-success hover:bg-aqua-deep' }}">
                                        {{ $adm['is_active'] ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <!-- Vista escritorio/tablet en tabla -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full min-w-[540px] text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-light-outline-variant text-light-on-surface-variant text-xs uppercase">
                            <th class="py-3 pr-3 font-semibold">Administrador</th>
                            <th class="py-3 px-3 font-semibold">Teléfono</th>
                            <th class="py-3 px-3 font-semibold">Estado</th>
                            <th class="py-3 pl-3 text-right font-semibold">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-light-outline-variant">
                        @foreach ($admins as $adm)
                            @php
                                $admIni = collect(explode(' ', trim($adm['full_name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                            @endphp
                            <tr>
                                <td class="py-3.5 pr-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-9 h-9 rounded-full bg-aqua-tint border border-aqua-splash flex items-center justify-center text-xs font-bold text-azul-caribe shrink-0 overflow-hidden">
                                            @if (!empty($adm['avatar_url']))
                                                <img src="{{ $adm['avatar_url'] }}" alt="{{ $adm['full_name'] }}" class="w-full h-full object-cover">
                                            @else
                                                <span>{{ $admIni }}</span>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="font-semibold text-azul-caribe text-[13px]">{{ $adm['full_name'] }}</p>
                                            <p class="text-xs text-light-on-surface-variant">{{ $adm['email'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 text-light-on-surface tabular-nums whitespace-nowrap">{{ $adm['phone'] ?? 'S/T' }}</td>
                                <td class="py-3.5 px-3">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $adm['is_active'] ? 'bg-aqua-soft text-aqua-deep' : 'bg-amarillo-soft text-error' }}">
                                        {{ $adm['is_active'] ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 text-right">
                                    @if ($adm['id'] === ($user['id'] ?? ''))
                                        <span class="text-xs font-semibold text-light-on-surface-variant">Sesión actual</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.status', ['id' => $adm['id']]) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $adm['is_active'] ? '0' : '1' }}">
                                            <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-semibold cursor-pointer {{ $adm['is_active'] ? 'border border-error text-error bg-light-surface hover:bg-error hover:text-blanco' : 'bg-success text-on-success hover:bg-aqua-deep' }}">
                                                {{ $adm['is_active'] ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
function pickAdminAvatar() {
    const input = document.getElementById('new-admin-avatar-input');
    const img = document.getElementById('new-admin-avatar-img');
    const fallback = document.getElementById('new-admin-avatar-fallback');
    const caption = document.getElementById('new-admin-avatar-caption');
    window.tripeagoOpenAvatarStudio?.({
        mode: 'picker',
        title: 'Foto o avatar del nuevo administrador',
        currentUrl: input?.value || '',
        initials: 'AD',
        onSelect(dataUri, text) {
            if (input) input.value = dataUri || '';
            if (dataUri) {
                img.src = dataUri;
                img.classList.remove('hidden');
                fallback.classList.add('hidden');
                if (caption) caption.textContent = text || 'Foto lista para guardar.';
            } else {
                img.src = '';
                img.classList.add('hidden');
                fallback.classList.remove('hidden');
                if (caption) caption.textContent = 'Se usarán sus iniciales.';
            }
        }
    });
}
</script>
@endpush
