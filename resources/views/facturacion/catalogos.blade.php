@extends('base')
@section('titulo', 'Facturación · Catálogos')
@section('contenido')
    <a href="{{ route('facturacion.index') }}">← Facturación</a>
    <h1>Productos, series y métodos de pago</h1>
    @can('administrar', App\Models\Factura::class)
        <section>
            <h2>Nuevo producto</h2>
            <form method="post" class="rejilla" action="{{ route('facturacion.productos.store') }}">
                @csrf
                <label>Código<input name="codigo" required maxlength="30"></label>
                <label>Nombre<input name="nombre" required maxlength="120"></label>
                <label>Tipo<select name="tipo" required>
                    <option value="LECHE">Leche</option>
                    <option value="GANADO">Ganado</option>
                </select></label>
                <label>Unidad<select name="unidad_medida_id" required>
                    @foreach($unidades as $unidad)
                        <option value="{{ $unidad->id }}">{{ $unidad->codigo }} · {{ $unidad->nombre }}</option>
                    @endforeach
                </select></label>
                <label>Precio (HNL)<input name="precio" inputmode="decimal" required></label>
                <button>Registrar producto</button>
            </form>
        </section>
        <section>
            <h2>Nueva serie y método de pago</h2>
            <form method="post" class="rejilla" action="{{ route('facturacion.series.store') }}">
                @csrf
                <label>Prefijo de serie<input name="prefijo" required maxlength="16"></label>
                <button>Registrar serie</button>
            </form>
            <form method="post" class="rejilla" action="{{ route('facturacion.metodos.store') }}">
                @csrf
                <label>Código método<input name="codigo" required maxlength="25"></label>
                <label>Nombre método<input name="nombre" required maxlength="60"></label>
                <button>Registrar método</button>
            </form>
        </section>
    @endcan
    <section>
        <h2>Productos ({{ $productos->count() }})</h2>
        @foreach($productos as $producto)
            <p><strong>{{ $producto->codigo }}</strong> · {{ $producto->nombre }} · {{ $producto->tipo }} · {{ $producto->unidad->codigo }} · HNL {{ \Brick\Math\BigDecimal::of((string) $producto->precio)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }}</p>
        @endforeach
        <h2>Series ({{ $series->count() }})</h2>
        @foreach($series as $serie)
            <p><strong>{{ $serie->prefijo }}</strong> · Correlativo actual: {{ $serie->correlativo_actual }}</p>
        @endforeach
        <h2>Métodos de pago ({{ $metodos->count() }})</h2>
        @foreach($metodos as $metodo)
            <p><strong>{{ $metodo->codigo }}</strong> · {{ $metodo->nombre }}</p>
        @endforeach
    </section>
@endsection
