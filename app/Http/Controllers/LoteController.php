<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListarLotesRequest;
use App\Http\Requests\LoteRequest;
use App\Http\Requests\MovimientoLoteRequest;
use App\Models\Animal;
use App\Models\Lote;
use App\Services\Lotes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoteController extends Controller
{
    public function index(ListarLotesRequest $request, Lotes $lotes): View
    {
        return view('lotes.index', ['lista' => $lotes->listar($request->validated()), 'filtros' => $request->validated()]);
    }

    public function show(Lote $lote): View
    {
        return view('lotes.detalle', ['lote' => $lote, 'lista' => $lote->ocupantes()->with('animal')->orderBy('id')->paginate(15)]);
    }

    public function store(LoteRequest $request, Lotes $lotes): RedirectResponse
    {
        return redirect()->route('lotes.show', $lotes->guardar($request->user(), $request->validated()))
            ->with('mensaje', 'Lote registrado.');
    }

    public function update(LoteRequest $request, Lote $lote, Lotes $lotes): RedirectResponse
    {
        $lotes->guardar($request->user(), $request->validated(), $lote);

        return back()->with('mensaje', 'Lote actualizado.');
    }

    public function destroy(Request $request, Lote $lote, Lotes $lotes): RedirectResponse
    {
        $lotes->guardar($request->user(), [], $lote, baja: true);

        return redirect()->route('lotes.index')->with('mensaje', 'Baja de lote registrada.');
    }

    public function historial(Animal $animal, Lotes $lotes): View
    {
        $origen = $animal->ubicaciones()->whereNull('fecha_salida')->with('lote')->first();

        return view('lotes.historial', [
            'animal' => $animal, 'lista' => $lotes->historial($animal), 'origen' => $origen,
            'destinos' => Lote::where('estado', 1)->when($origen, fn ($q) => $q->whereKeyNot($origen->lote_id))
                ->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function mover(MovimientoLoteRequest $request, Animal $animal, Lotes $lotes): RedirectResponse
    {
        $lotes->mover($request->user(), $animal, $request->validated('lote_id'),
            $request->validated('origen_id'), $request->validated('motivo'));

        return redirect()->route('ubicaciones.index', $animal)->with('mensaje', 'Ubicación registrada.');
    }
}
