<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoteGanadoRequest;
use App\Models\Animal;
use App\Models\LoteGanado;
use App\Services\LotesGanado;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoteGanadoController extends Controller
{
    public function index(): View
    {
        return view('lotes-ganado.index', ['lista' => LoteGanado::withCount('animales')->orderBy('nombre')->paginate(15)]);
    }

    public function show(LoteGanado $grupo): View
    {
        return $this->formulario($grupo);
    }

    public function formulario(?LoteGanado $grupo = null): View
    {
        return view('lotes-ganado.formulario', [
            'grupo' => $grupo,
            'animales' => Animal::where('estado', 'ACTIVO')->orderBy('arete')->get(['id', 'arete', 'alias']),
            'miembros' => $grupo?->animales()->orderBy('arete')->get(['animales.id', 'arete', 'alias', 'estado']) ?? collect(),
        ]);
    }

    public function store(LoteGanadoRequest $request, LotesGanado $servicio): RedirectResponse
    {
        $grupo = $servicio->guardar($request->user(), $request->validated());

        return redirect()->route('lotes-ganado.show', $grupo)->with('mensaje', 'Lote de ganado registrado.');
    }

    public function update(LoteGanadoRequest $request, LoteGanado $grupo, LotesGanado $servicio): RedirectResponse
    {
        $servicio->guardar($request->user(), $request->validated(), $grupo);

        return redirect()->route('lotes-ganado.show', $grupo)->with('mensaje', 'Lote de ganado actualizado.');
    }
}
