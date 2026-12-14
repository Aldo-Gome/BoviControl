<?php

namespace App\Http\Controllers;

use App\Enums\TipoBitacora;
use App\Http\Requests\AnularBitacoraRequest;
use App\Http\Requests\BitacoraRequest;
use App\Http\Requests\ConfirmarBitacoraRequest;
use App\Http\Requests\EventoSanitarioRequest;
use App\Http\Requests\ListarBitacorasRequest;
use App\Models\Animal;
use App\Models\Insumo;
use App\Models\Lote;
use App\Models\TipoEventoSanitario;
use App\Models\UnidadMedida;
use App\Services\Bitacoras;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BitacoraController extends Controller
{
    public function __construct(private Bitacoras $bitacoras) {}

    public function index(ListarBitacorasRequest $request, TipoBitacora $tipo): View
    {
        return view('bitacoras.index', ['tipo' => $tipo, 'lista' => $this->bitacoras->listar($tipo, $request->validated()),
            'filtros' => $request->validated()]);
    }

    public function show(TipoBitacora $tipo, int $id): View
    {
        $bitacora = $tipo->consulta()->findOrFail($id);
        $referencia = $tipo === TipoBitacora::Alimentacion
            ? Lote::withTrashed()->findOrFail($bitacora->lote_id)
            : TipoEventoSanitario::findOrFail($bitacora->tipo_evento_sanitario_id);

        return view('bitacoras.detalle', [
            'tipo' => $tipo, 'bitacora' => $bitacora, 'referencia' => $referencia, 'detalles' => $this->bitacoras->detalle($tipo, $bitacora),
            'fecha' => CarbonImmutable::parse($bitacora->fecha, 'UTC')->setTimezone(Bitacoras::ZONA),
        ]);
    }

    public function formulario(TipoBitacora $tipo, ?int $id = null): View
    {
        $bitacora = $id ? $tipo->consulta()->findOrFail($id) : null;
        abort_if($bitacora && $bitacora->estado !== 'BORRADOR', 409);
        $fecha = $bitacora ? CarbonImmutable::parse($bitacora->fecha, 'UTC')->setTimezone(Bitacoras::ZONA) : now(Bitacoras::ZONA);
        $detalles = $bitacora ? $this->bitacoras->detalle($tipo, $bitacora)->map(fn ($detalle) => [
            'animal_id' => $detalle->animal_id, 'insumo_id' => $detalle->insumo_id, 'cantidad' => $detalle->cantidad_stock,
            'unidad_medida_id' => $detalle->unidad_medida_id, 'proxima_aplicacion' => $detalle->proxima_aplicacion ?? null,
            'observacion' => $detalle->observacion ?? null,
        ])->all() : [];
        $alimentacion = $tipo === TipoBitacora::Alimentacion;

        return view('bitacoras.formulario', [
            'tipo' => $tipo, 'bitacora' => $bitacora, 'detalles' => $detalles, 'fecha' => $fecha->format('Y-m-d\TH:i:s'),
            'campo' => $alimentacion ? 'lote_id' : 'tipo_evento_sanitario_id',
            'referencias' => ($alimentacion ? Lote::query() : TipoEventoSanitario::query())->where('estado', 1)->orderBy('nombre')->get(),
            'animales' => Animal::where('estado', 'ACTIVO')->orderBy('arete')->get(['id', 'arete', 'alias']),
            'insumos' => Insumo::with('unidad')->where('estado', 1)->orderBy('nombre')->get(),
            'unidades' => UnidadMedida::where('estado', 1)->orderBy('codigo')->get(),
        ]);
    }

    public function store(BitacoraRequest $request, TipoBitacora $tipo): RedirectResponse
    {
        $bitacora = $this->bitacoras->guardar($request->user(), $tipo, $request->validated());

        return redirect()->route('bitacoras.show', [$tipo, $bitacora->id])->with('mensaje', 'Borrador registrado.');
    }

    public function update(BitacoraRequest $request, TipoBitacora $tipo, int $id): RedirectResponse
    {
        $this->bitacoras->guardar($request->user(), $tipo, $request->validated(), $id);

        return redirect()->route('bitacoras.show', [$tipo, $id])->with('mensaje', 'Borrador actualizado.');
    }

    public function confirmar(ConfirmarBitacoraRequest $request, TipoBitacora $tipo, int $id): RedirectResponse
    {
        $this->bitacoras->confirmar($request->user(), $tipo, $id, $request->validated('clave_confirmacion'));

        return redirect()->route('bitacoras.show', [$tipo, $id])->with('mensaje', 'Bitácora confirmada.');
    }

    public function anular(AnularBitacoraRequest $request, TipoBitacora $tipo, int $id): RedirectResponse
    {
        $this->bitacoras->anular($request->user(), $tipo, $id, $request->validated('motivo'));

        return redirect()->route('bitacoras.show', [$tipo, $id])->with('mensaje', 'Bitácora anulada.');
    }

    public function eventos(): View
    {
        return view('bitacoras.eventos', ['lista' => TipoEventoSanitario::orderBy('nombre')->paginate(15)]);
    }

    public function crearEvento(EventoSanitarioRequest $request): RedirectResponse
    {
        $this->bitacoras->guardarEvento($request->user(), $request->validated());

        return back()->with('mensaje', 'Tipo de evento registrado.');
    }

    public function actualizarEvento(EventoSanitarioRequest $request, TipoEventoSanitario $evento): RedirectResponse
    {
        $this->bitacoras->guardarEvento($request->user(), $request->validated(), $evento);

        return back()->with('mensaje', 'Tipo de evento actualizado.');
    }
}
