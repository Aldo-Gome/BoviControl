@extends('base')
@section('titulo', 'Ficha de insumo')
@section('contenido')
    <a href="{{ route('insumos.index') }}">← Bodega</a>
    <h1>{{ $insumo->codigo }} · {{ $insumo->nombre }}</h1>
    <section>
        <p>{{ $insumo->categoria->nombre }} · {{ $insumo->trashed() ? 'Baja' : ($insumo->estado ? 'Activo' : 'Inactivo') }}</p>
        <dl class="ficha">
            <div><dt>Existencias</dt><dd>{{ \Brick\Math\BigDecimal::of((string) $insumo->stock_actual)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} {{ $insumo->unidad->codigo }}</dd></div>
            <div><dt>Mínimo</dt><dd>{{ \Brick\Math\BigDecimal::of((string) $insumo->stock_minimo)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} {{ $insumo->unidad->codigo }}</dd></div>
            <div><dt>Costo de referencia por {{ $insumo->unidad->codigo }}</dt><dd>HNL {{ $insumo->costo_unitario }}</dd></div>
        </dl>
        @can('administrar', App\Models\Insumo::class)
            @unless($insumo->trashed())
                <a class="boton" href="{{ route('insumos.editar', $insumo) }}">Editar ficha</a>
                @if($insumo->stock_actual == 0)
                    <form method="post" action="{{ route('insumos.destroy', $insumo) }}">
                        @csrf
                        @method('DELETE')
                        <button>Dar de baja {{ $insumo->codigo }}</button>
                    </form>
                @endif
            @endunless
        @endcan
    </section>
    @can('administrar', App\Models\Insumo::class)
        @if($insumo->estado)
            <section>
                <h2>Registrar movimiento</h2>
                <form class="rejilla" method="post" action="{{ route('insumos.registrar', $insumo) }}">
                    @csrf
                    <input type="hidden" name="clave_operacion" value="{{ old('_reverso') ? (string) Illuminate\Support\Str::uuid() : old('clave_operacion', (string) Illuminate\Support\Str::uuid()) }}">
                    <label>Origen<select name="origen">
                        @if(!$lista->total())<option value="APERTURA" @selected(old('origen') === 'APERTURA')>Apertura</option>@endif
                        <option value="COMPRA" @selected(old('origen') === 'COMPRA')>Compra</option>
                        <option value="AJUSTE" @selected(old('origen') === 'AJUSTE')>Ajuste</option>
                    </select></label>
                    <label>Sentido para ajustes<select name="sentido">
                        <option value="">No aplica a apertura o compra</option>
                        <option value="ENTRADA" @selected(old('sentido') === 'ENTRADA')>Entrada</option>
                        <option value="SALIDA" @selected(old('sentido') === 'SALIDA')>Salida</option>
                    </select></label>
                    <label>Cantidad<input required name="cantidad" inputmode="decimal" value="{{ old('cantidad') }}"></label>
                    <label>Unidad de la cantidad<select name="unidad_medida_id">
                        @foreach($unidades as $unidad)
                            <option value="{{ $unidad->id }}" @selected(old('unidad_medida_id', $insumo->unidad_medida_id) == $unidad->id)>{{ $unidad->nombre }}</option>
                        @endforeach
                    </select></label>
                    <label>Observación (obligatoria para ajustes)<input name="observacion" maxlength="500" value="{{ old('observacion') }}"></label>
                    <button>Registrar movimiento</button>
                </form>
            </section>
        @endif
    @endcan
    <section>
        <h2>Libro de movimientos</h2>
        @forelse($lista as $movimiento)
            <p><strong>#{{ $movimiento->id }} · {{ $movimiento->origen }} · {{ $movimiento->sentido }}</strong>
                · {{ \Brick\Math\BigDecimal::of((string) $movimiento->cantidad)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} {{ $insumo->unidad->codigo }}
                · HNL {{ $movimiento->costo_unitario }} por unidad · {{ $movimiento->fecha }} UTC
                @if($movimiento->reversa_de_id) · Contrapartida de #{{ $movimiento->reversa_de_id }} @endif
                @if($movimiento->reverso) · Revertido por #{{ $movimiento->reverso->id }} @endif
                @if($movimiento->observacion) · {{ $movimiento->observacion }} @endif</p>
            @can('administrar', App\Models\Insumo::class)
                @if($insumo->estado && $movimiento->admiteReversoManual() && !$movimiento->reverso)
                    @php($reintento = old('_reverso') == $movimiento->id)
                    <details @if($reintento) open @endif>
                        <summary>Revertir asiento #{{ $movimiento->id }}</summary>
                        <form method="post" class="acciones" action="{{ route('insumos.revertir', [$insumo, $movimiento]) }}">
                            @csrf
                            <input type="hidden" name="_reverso" value="{{ $movimiento->id }}">
                            <input type="hidden" name="clave_operacion" value="{{ ($reintento ? old('clave_operacion') : null) ?? Illuminate\Support\Str::uuid() }}">
                            <label>Motivo del reverso<input name="motivo" required maxlength="500" value="{{ $reintento ? old('motivo') : '' }}"></label>
                            <button>Registrar contrapartida</button>
                        </form>
                    </details>
                @endif
            @endcan
        @empty
            <p>Sin movimientos registrados.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
