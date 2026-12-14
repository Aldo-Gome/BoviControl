<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · BoviControl</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('acceso.css') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="@yield('clase_body')">
@unless(View::hasSection('ocultar_header'))
<div class="top-strip">
    <span>BoviControl · Gestión ganadera y facturación</span>
    <span>{{ now('America/Tegucigalpa')->format('d/m/Y · H:i') }} (Finca)</span>
</div>
<header class="herbit-nav">
    <a class="marca" href="{{ auth()->check() ? route('inicio') : route('login') }}">
        <svg width="32" height="32" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 15Q3 15 3 4Q8 10 16 9H24Q32 10 37 4Q37 15 28 15L26 31Q20 37 14 31Z"/>
            <path d="M13 26Q20 22 27 26M15 17v3m10-3v3"/>
        </svg>
        BoviControl
    </a>
    @auth
        <nav class="nav-top" aria-label="Módulos">
            <a class="nav-inicio" href="{{ route('inicio') }}" @if(request()->routeIs('inicio')) aria-current="page" @endif>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Inicio
            </a>
            @can('registrar', App\Models\Animal::class)
                <a href="{{ route('hato') }}" @if(request()->routeIs('hato*')) aria-current="page" @endif>Hato</a>
            @endcan
            @can('operar', App\Models\Lote::class)
                <a href="{{ route('lotes.index') }}" @if(request()->routeIs('lotes.*', 'ubicaciones.*')) aria-current="page" @endif>Potreros y corrales</a>
                <a href="{{ route('lotes-ganado.index') }}" @if(request()->routeIs('lotes-ganado.*')) aria-current="page" @endif>Lotes de ganado</a>
            @endcan
            @can('consultar', App\Models\Insumo::class)
                <a href="{{ route('insumos.index') }}" @if(request()->routeIs('insumos*', 'bodega*')) aria-current="page" @endif>Bodega</a>
            @endcan
            @can('operar', App\Models\Bitacora::class)
                <a href="{{ route('bitacoras.index', App\Enums\TipoBitacora::Alimentacion) }}" @if(request()->routeIs('bitacoras*') && request()->route('tipo') === App\Enums\TipoBitacora::Alimentacion) aria-current="page" @endif>Alimentación</a>
                <a href="{{ route('bitacoras.index', App\Enums\TipoBitacora::Sanidad) }}" @if(request()->routeIs('bitacoras*', 'eventos-sanitarios*') && request()->route('tipo') !== App\Enums\TipoBitacora::Alimentacion) aria-current="page" @endif>Sanidad</a>
            @endcan
            @can('operar', App\Models\EntregaLeche::class)
                <a href="{{ route('leche.index') }}" @if(request()->routeIs('leche*')) aria-current="page" @endif>Leche</a>
            @endcan
            @can('operar', App\Models\Factura::class)
                <a href="{{ route('facturacion.index') }}" @if(request()->routeIs('facturacion*')) aria-current="page" @endif>Facturación</a>
            @endcan
        </nav>
        <div class="header-actions">
            <span class="user-chip">{{ auth()->user()->username }} · {{ auth()->user()->rol->nombre }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="salir">Cerrar sesión</button></form>
        </div>
    @endauth
</header>
@endunless
<main class="@yield('clase_main')">
    @unless(View::hasSection('ocultar_header'))
        <div class="toast-stack" aria-live="polite">
            @if ($errors->any())
                <div class="toast toast-error" role="alert" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 4000)" x-show="visible" x-transition>
                    <span>{{ $errors->first() }}</span>
                    <button type="button" class="salir" style="padding:2px 8px;border:0" @click="visible = false" aria-label="Cerrar alerta">×</button>
                    <span class="toast-bar" style="background:var(--color-destructive)"></span>
                </div>
            @endif
            @if (session('mensaje') || session('success'))
                <div class="toast" role="status" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 3600)" x-show="visible" x-transition>
                    <span>{{ session('mensaje') ?? session('success') }}</span>
                    <button type="button" class="salir" style="padding:2px 8px;border:0" @click="visible = false" aria-label="Cerrar aviso">×</button>
                    <span class="toast-bar"></span>
                </div>
            @endif
            @if (session('warning'))
                <div class="toast toast-warn" role="status" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 3800)" x-show="visible" x-transition>
                    <span>{{ session('warning') }}</span>
                    <button type="button" class="salir" style="padding:2px 8px;border:0" @click="visible = false" aria-label="Cerrar aviso">×</button>
                    <span class="toast-bar"></span>
                </div>
            @endif
        </div>
    @endunless
    @yield('contenido')
</main>
@unless(View::hasSection('ocultar_header'))
<footer class="app-footer">
    <span>BoviControl · Gestión ganadera y facturación</span>
    <span>Atajo: pulsa <strong>/</strong> para buscar en tablas</span>
</footer>
<script>
document.addEventListener('keydown', (e) => {
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
        const search = document.querySelector('main input[type="search"]');
        if (search) { e.preventDefault(); search.focus(); search.select(); }
    } else if (e.key === 'Escape' && document.activeElement?.type === 'search') {
        document.activeElement.blur();
    }
});
</script>
@endunless
</body>
</html>
