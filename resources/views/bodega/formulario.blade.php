@extends('base')
@section('titulo', $insumo ? 'Editar insumo' : 'Registrar insumo')
@section('contenido')
    <a href="{{ $insumo ? route('insumos.show', $insumo) : route('insumos.index') }}">← Bodega</a>
    <h1>{{ $insumo ? 'Editar '.$insumo->nombre : 'Registrar insumo' }}</h1>
    <section>
        @if($categorias->isEmpty())
            <p>Agrega una categoría activa para registrar el insumo.</p>
            <a class="boton" href="{{ route('bodega.catalogos') }}">Gestionar categorías</a>
        @else
            <form class="rejilla" method="post" action="{{ $insumo ? route('insumos.update', $insumo) : route('insumos.store') }}">
                @csrf
                @if($insumo) @method('PATCH') @endif
                <label>Código<input name="codigo" required maxlength="30" value="{{ old('codigo', $insumo?->codigo) }}"></label>
                <label>Nombre<input name="nombre" required maxlength="120" value="{{ old('nombre', $insumo?->nombre) }}"></label>
                <label>Categoría<select name="categoria_insumo_id" required>
                    @foreach($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected(old('categoria_insumo_id', $insumo?->categoria_insumo_id) == $categoria->id)>{{ $categoria->nombre }}</option>
                    @endforeach
                </select></label>
                @if($unidadFija)
                    <p>Unidad de stock: {{ $insumo->unidad->codigo }}. Ya se usa en un movimiento o detalle de bitácora.</p>
                @else
                    <label>Unidad de stock<select name="unidad_medida_id" required>
                        @foreach($unidades as $unidad)
                            <option value="{{ $unidad->id }}" @selected(old('unidad_medida_id', $insumo?->unidad_medida_id) == $unidad->id)>{{ $unidad->nombre }}</option>
                        @endforeach
                    </select></label>
                @endif
                <label>Stock mínimo<input name="stock_minimo" required inputmode="decimal" value="{{ old('stock_minimo', $insumo?->stock_minimo ?? '0') }}"></label>
                <label>Costo de referencia (HNL por unidad de stock)<input name="costo_unitario" required inputmode="decimal" value="{{ old('costo_unitario', $insumo?->costo_unitario ?? '0') }}"></label>
                @if($insumo)
                    <label>Estado<select name="estado">
                        <option value="1" @selected(old('estado', (int) $insumo->estado) == 1)>Activo</option>
                        <option value="0" @selected(old('estado', (int) $insumo->estado) == 0)>Inactivo</option>
                    </select></label>
                @endif
                <button>Guardar insumo</button>
            </form>
        @endif
    </section>
@endsection
