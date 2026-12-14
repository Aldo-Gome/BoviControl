@extends('base')
@section('titulo', 'Inicio')
@section('contenido')
    @php
        $horaLocal = (int) now('America/Tegucigalpa')->format('H');
        $saludo = $horaLocal < 12 ? 'Buenos días' : ($horaLocal < 18 ? 'Buenas tardes' : 'Buenas noches');
    @endphp
    <div class="hero-herbit">
        <div class="hero-herbit-inner">
            <div>
                <span class="hero-rol">{{ auth()->user()->rol->nombre }}</span>
                <h1>{{ $saludo }}, {{ auth()->user()->name }}</h1>
                <p>Sesión iniciada como <strong>{{ auth()->user()->username }}</strong> · Panel operativo de finca</p>
            </div>
        </div>
    </div>

    <div class="modulos-grid-overlap">
        @php($idx = 0)
        @can('registrar', App\Models\Animal::class)
            <a class="herbit-card {{ $idx === 0 ? 'destacada' : '' }}" style="--card-idx: {{ $idx++ }}" href="{{ route('hato') }}">
                <div class="card-top">
                    <span class="icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 21c-4.5 0-8-3-8-7.5C4 9 7.5 6 12 6s8 3 8 7.5c0 4.5-3.5 7.5-8 7.5Z"/><path d="M5 7 3 3m16 4 2-4"/></svg>
                    </span>
                    <span class="card-pill">Aretes</span>
                </div>
                <strong>Hato y animales</strong>
                <span class="desc">Fichas individuales, aretes, genealogía y catálogos productivos.</span>
                <span class="modulo-cta">Entrar →</span>
            </a>
        @endcan
        @can('operar', App\Models\Lote::class)
            <a class="herbit-card {{ $idx === 0 ? 'destacada' : '' }}" style="--card-idx: {{ $idx++ }}" href="{{ route('lotes.index') }}">
                <div class="card-top">
                    <span class="icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/></svg>
                    </span>
                    <span class="card-pill">Cupos</span>
                </div>
                <strong>Potreros y corrales</strong>
                <span class="desc">Cupos, ocupación actual, traslados e historial de ubicación.</span>
                <span class="modulo-cta">Entrar →</span>
            </a>
        @endcan
        @can('operar', App\Models\Lote::class)
            <a class="herbit-card" style="--card-idx: {{ $idx++ }}" href="{{ route('lotes-ganado.index') }}">
                <strong>Lotes de ganado</strong>
                <span>Clasificación de animales para el ordeño</span>
            </a>
        @endcan
        @can('consultar', App\Models\Insumo::class)
            <a class="herbit-card {{ $idx === 0 ? 'destacada' : '' }}" style="--card-idx: {{ $idx++ }}" href="{{ route('insumos.index') }}">
                <div class="card-top">
                    <span class="icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                    </span>
                    <span class="card-pill">Stock</span>
                </div>
                <strong>Bodega e insumos</strong>
                <span class="desc">Existencias, mínimos, movimientos de libro y reversos.</span>
                <span class="modulo-cta">Entrar →</span>
            </a>
        @endcan
        @can('operar', App\Models\Bitacora::class)
            <a class="herbit-card {{ $idx === 0 ? 'destacada' : '' }}" style="--card-idx: {{ $idx++ }}" href="{{ route('bitacoras.index', App\Enums\TipoBitacora::Alimentacion) }}">
                <div class="card-top">
                    <span class="icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 2v20M5 10c0 4 3 7 7 7s7-3 7-7"/></svg>
                    </span>
                    <span class="card-pill">Raciones</span>
                </div>
                <strong>Alimentación</strong>
                <span class="desc">Raciones por lote, conversiones de unidad y consumo en bodega.</span>
                <span class="modulo-cta">Entrar →</span>
            </a>
            <a class="herbit-card {{ $idx === 0 ? 'destacada' : '' }}" style="--card-idx: {{ $idx++ }}" href="{{ route('bitacoras.index', App\Enums\TipoBitacora::Sanidad) }}">
                <div class="card-top">
                    <span class="icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                    </span>
                    <span class="card-pill">Clínica</span>
                </div>
                <strong>Sanidad</strong>
                <span class="desc">Atenciones clínicas, vacunas, dosis y seguimientos.</span>
                <span class="modulo-cta">Entrar →</span>
            </a>
        @endcan
        @can('operar', App\Models\EntregaLeche::class)
            <a class="herbit-card {{ $idx === 0 ? 'destacada' : '' }}" style="--card-idx: {{ $idx++ }}" href="{{ route('leche.index') }}">
                <div class="card-top">
                    <span class="icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M8 2h8l1 4v14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2V6l1-4Z"/><path d="M7 10h10"/></svg>
                    </span>
                    <span class="card-pill">AM / PM</span>
                </div>
                <strong>Producción lechera</strong>
                <span class="desc">Ordeños AM/PM por lote, disponibilidad y trazabilidad.</span>
                <span class="modulo-cta">Entrar →</span>
            </a>
        @endcan
        @can('operar', App\Models\Factura::class)
            <a class="herbit-card {{ $idx === 0 ? 'destacada' : '' }}" style="--card-idx: {{ $idx++ }}" href="{{ route('facturacion.index') }}">
                <div class="card-top">
                    <span class="icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 3 2V2H4Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
                    </span>
                    <span class="card-pill">HNL</span>
                </div>
                <strong>Facturación</strong>
                <span class="desc">Comprobantes HNL de leche y ganado, cobros y cartera.</span>
                <span class="modulo-cta">Entrar →</span>
            </a>
        @endcan
        @can('administrar', App\Models\User::class)
            <a class="herbit-card {{ $idx === 0 ? 'destacada' : '' }}" style="--card-idx: {{ $idx++ }}" href="{{ route('usuarios') }}">
                <div class="card-top">
                    <span class="icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <span class="card-pill">Roles</span>
                </div>
                <strong>Usuarios y auditoría</strong>
                <span class="desc">Cuentas, roles de acceso y bitácora de eventos del sistema.</span>
                <span class="modulo-cta">Entrar →</span>
            </a>
        @endcan
    </div>

    <section style="margin-top: 24px;">
        <details @if($errors->any()) open @endif>
            <summary>Cambiar mi contraseña</summary>
            <p>Al guardar se cerrarán todas tus sesiones y se revocarán tus tokens de API.</p>
            <form class="rejilla" method="post" action="{{ route('cuenta.clave') }}">
                @csrf
                @method('PATCH')
                <label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label>Nueva contraseña (mín. 12 caracteres)<input type="password" name="password" minlength="12" autocomplete="new-password" required></label>
                <label>Repite la nueva contraseña<input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></label>
                <button>Actualizar contraseña</button>
            </form>
        </details>
    </section>
@endsection
