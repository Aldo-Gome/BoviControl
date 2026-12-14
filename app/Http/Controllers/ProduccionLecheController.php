<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnularEntregaLecheRequest;
use App\Http\Requests\ConfirmarEntregaLecheRequest;
use App\Http\Requests\EntregaLecheRequest;
use App\Http\Requests\ListarEntregasLecheRequest;
use App\Models\Animal;
use App\Models\EntregaLeche;
use App\Models\Lote;
use App\Models\LoteGanado;
use App\Services\ProduccionLeche;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProduccionLecheController extends Controller
{
    public function __construct(private ProduccionLeche $leche) {}

    public function index(ListarEntregasLecheRequest $request): View
    {
        return view('leche.index', [
            'lista' => $this->leche->listar($request->validated()),
            'filtros' => $request->validated(),
            'grupos' => LoteGanado::orderBy('nombre')->get(['id', 'nombre']),
            'lotes' => Lote::withTrashed()->orderBy('nombre')->get(['id', 'nombre', 'estado']),
        ]);
    }

    public function show(EntregaLeche $entrega): View
    {
        $entrega->load(['lote', 'loteGanado']);

        return view('leche.detalle', [
            'entrega' => $entrega,
            'detalles' => $this->leche->detalle($entrega),
            'resumen' => $this->leche->resumen($entrega),
            'corteLocal' => $this->leche->horaCorte($entrega->turno),
        ]);
    }

    public function formulario(?EntregaLeche $entrega = null): View
    {
        abort_if($entrega && $entrega->estado !== 'BORRADOR', 409);

        $detalles = $entrega ? $this->leche->detalle($entrega)->map(fn ($d) => [
            'animal_id' => $d->animal_id,
            'litros_producidos' => $d->litros_producidos,
        ])->all() : [];

        return view('leche.formulario', [
            'entrega' => $entrega,
            'detalles' => $detalles,
            'fecha' => $entrega ? $entrega->fecha : now($this->leche->zona())->toDateString(),
            'lotes' => Lote::where('estado', 1)->orderBy('nombre')->get(['id', 'nombre']),
            'grupos' => LoteGanado::where('estado', 1)->orderBy('nombre')->get(['id', 'nombre']),
            'vacas' => Animal::where('estado', 'ACTIVO')->where('sexo', 'H')->orderBy('arete')->get(['id', 'arete', 'alias']),
            'cortes' => config('bovicontrol.leche.cortes'),
        ]);
    }

    public function vacas(Request $request, LoteGanado $grupo): JsonResponse
    {
        abort_unless($grupo->estado, 404);
        $datos = $request->validate(['fecha' => ['required', 'date_format:Y-m-d']]);

        return response()->json(['data' => $this->leche->vacasDelLote($grupo, $datos['fecha'])->modelKeys()]);
    }

    public function store(EntregaLecheRequest $request): RedirectResponse
    {
        $entrega = $this->leche->guardar($request->user(), $request->validated());

        return redirect()->route('leche.show', $entrega)->with('mensaje', 'Borrador de ordeño registrado.');
    }

    public function update(EntregaLecheRequest $request, EntregaLeche $entrega): RedirectResponse
    {
        $this->leche->guardar($request->user(), $request->validated(), $entrega->id);

        return redirect()->route('leche.show', $entrega)->with('mensaje', 'Borrador de ordeño actualizado.');
    }

    public function confirmar(ConfirmarEntregaLecheRequest $request, EntregaLeche $entrega): RedirectResponse
    {
        $this->leche->confirmar($request->user(), $entrega->id, $request->validated('clave_confirmacion'));

        return redirect()->route('leche.show', $entrega)->with('mensaje', 'Entrega de leche confirmada.');
    }

    public function anular(AnularEntregaLecheRequest $request, EntregaLeche $entrega): RedirectResponse
    {
        $this->leche->anular($request->user(), $entrega->id, $request->validated('motivo'));

        return redirect()->route('leche.show', $entrega)->with('mensaje', 'Entrega de leche anulada.');
    }
}
