@extends('base')
@section('titulo', 'Entregas semanales de leche')
@section('contenido')
    <a href="{{ route('facturacion.index') }}">← Facturación</a>
    <h1>Entregas semanales de leche</h1>
    <section>
        <h2>Registrar entrega</h2>
        @if($hoy->isSaturday())
            <p>Período del {{ $hoy->subDays(7)->format('d/m/Y') }} al {{ $hoy->subDay()->format('d/m/Y') }}. Cierre hoy, {{ $hoy->format('d/m/Y') }}.</p>
            <form class="rejilla" method="post" action="{{ route('facturacion.leche.store') }}">
                @csrf
                <input type="hidden" name="fecha_cierre" value="{{ $hoy->toDateString() }}">
                <label>Litros realmente entregados<input name="litros_entregados" inputmode="decimal" value="{{ old('litros_entregados') }}" required></label>
                <label>Observación<input name="observacion" maxlength="500" value="{{ old('observacion') }}"></label>
                <button>Registrar entrega semanal</button>
            </form>
        @else
            <p>El registro se habilita el sábado de cierre. Incluye los ordeños del sábado anterior al viernes.</p>
        @endif
    </section>
    <section>
        <h2>Entregas registradas</h2>
        @forelse($lista as $entrega)
            <p><a href="{{ route('facturacion.leche.show', $entrega) }}">Cierre del {{ $entrega->fecha_cierre }}</a>
                · {{ $entrega->litros_entregados }} L</p>
        @empty
            <p>No hay entregas semanales registradas.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
