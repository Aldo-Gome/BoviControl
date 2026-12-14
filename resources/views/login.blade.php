@extends('base')
@section('titulo', 'Acceso')
@section('ocultar_header', '1')
@section('clase_body', 'login-body')
@section('clase_main', 'login-main')
@section('contenido')
    <div class="login-split" x-data="{ listo: false, verClave: false }" x-init="requestAnimationFrame(() => listo = true)">
        <aside class="login-visual" :class="{ 'is-ready': listo }" aria-hidden="true">
            <div class="login-brand">
                <span class="login-brand-icon">
                    <svg width="30" height="30" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round">
                        <path d="M12 15Q3 15 3 4Q8 10 16 9H24Q32 10 37 4Q37 15 28 15L26 31Q20 37 14 31Z"/>
                        <path d="M13 26Q20 22 27 26M15 17v3m10-3v3"/>
                    </svg>
                </span>
                <div>
                    <span class="login-brand-name">BoviControl</span>
                    <span class="login-brand-tag">Gestión ganadera y facturación</span>
                </div>
            </div>

            <div class="login-hero">
                <span class="login-pill">Finca integrada</span>
                <h2>Del potrero a la facturación con precisión</h2>
                <p>Administra hato, lotes, bodega, alimentación, sanidad, ordeños y comprobantes en HNL con trazabilidad completa.</p>
            </div>

            <div class="login-foot-note">
                Control operativo · Auditoría por canal y usuario
            </div>
        </aside>

        <section class="login-panel" :class="{ 'is-ready': listo }">
            <div class="login-card">
                <div class="login-card-header">
                    <small>Acceso al sistema</small>
                    <h1>Iniciar sesión</h1>
                    <p>Ingresa tus credenciales para continuar.</p>
                </div>

                @if ($errors->any())
                    <div role="alert">
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif
                @if (session('mensaje'))
                    <div role="status">
                        <span>{{ session('mensaje') }}</span>
                    </div>
                @endif

                <form method="post" action="{{ route('entrar') }}" class="login-form">
                    @csrf
                    <div class="campo-flotante">
                        <input
                            id="login-username"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            placeholder=" "
                            autocomplete="username"
                            required
                            maxlength="50"
                            autofocus
                        >
                        <label for="login-username">Usuario</label>
                    </div>

                    <div class="campo-flotante campo-clave">
                        <input
                            id="login-password"
                            name="password"
                            :type="verClave ? 'text' : 'password'"
                            placeholder=" "
                            autocomplete="current-password"
                            required
                        >
                        <label for="login-password">Contraseña</label>
                        <button
                            type="button"
                            class="toggle-clave"
                            @click="verClave = !verClave"
                            :aria-label="verClave ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                        >
                            <svg x-show="!verClave" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="verClave" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>

                    <button type="submit" class="login-submit">
                        <span>Entrar</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                </form>
            </div>
        </section>
    </div>
@endsection
