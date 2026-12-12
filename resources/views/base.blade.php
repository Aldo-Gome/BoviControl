<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · BoviControl</title>
    <link rel="stylesheet" href="{{ asset('acceso.css') }}">
</head>
<body>
<header>
    <a class="marca" href="{{ auth()->check() ? route('inicio') : route('login') }}">
        <svg width="38" height="38" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 15Q3 15 3 4Q8 10 16 9H24Q32 10 37 4Q37 15 28 15L26 31Q20 37 14 31Z"/>
            <path d="M13 26Q20 22 27 26M15 17v3m10-3v3"/>
        </svg>
        BoviControl
    </a>
    @auth
        <form method="post" action="{{ route('logout') }}">@csrf<button class="salir">Cerrar sesión</button></form>
    @endauth
</header>
<main>
    @if ($errors->any())
        <div role="alert">{{ $errors->first() }}</div>
    @endif
    @if (session('mensaje'))
        <div role="status">{{ session('mensaje') }}</div>
    @endif
    @yield('contenido')
</main>
</body>
</html>
