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
<div class="w-full max-w-[1280px] mx-auto px-4 lg:px-6 py-6 flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-headline text-2xl font-bold text-azul-caribe">Gestión de Administradores</h1>
            <p class="text-sm text-light-on-surface-variant">Agrega nuevos operadores y administra accesos a Central TripeaGo</p>
        </div>

        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-aqua-soft text-aqua-deep text-xs font-bold tabular-nums">
            <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
            <span>{{ $admins->where('is_active', true)->count() }} administradores activos</span>
        </span>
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
        <section class="lg:col-span-7 bg-light-surface border border-light-outline-variant rounded-2xl p-5 lg:p-6 shadow-xs flex flex-col gap-4">
            <header class="flex items-center justify-between border-b border-light-outline-variant pb-3">
                <h2 class="font-headline font-bold text-base text-azul-caribe uppercase tracking-wide">Equipo Administrador</h2>
                <span class="text-xs font-semibold text-light-on-surface-variant">Acceso Central TripeaGo</span>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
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
                            <tr>
                                <td class="py-3.5 pr-3">
                                    <p class="font-semibold text-azul-caribe text-[13px]">{{ $adm['full_name'] }}</p>
                                    <p class="text-xs text-light-on-surface-variant">{{ $adm['email'] }}</p>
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
