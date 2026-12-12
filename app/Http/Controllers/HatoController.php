<?php

namespace App\Http\Controllers;

use App\Enums\CatalogoHato;
use App\Http\Requests\AnimalRequest;
use App\Http\Requests\CatalogoHatoRequest;
use App\Models\Animal;
use App\Services\Hato;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HatoController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->validate(['buscar' => ['nullable', 'string', 'max:80']])['buscar'] ?? '';
        $animales = Animal::join('razas as r', 'r.id', 'animales.raza_id')
            ->join('categorias_animales as c', 'c.id', 'animales.categoria_animal_id')
            ->join('propositos_productivos as p', 'p.id', 'animales.proposito_productivo_id')
            ->leftJoin('animales as m', 'm.id', 'animales.madre_id')
            ->leftJoin('animales as t', 't.id', 'animales.padre_id')
            ->select('animales.*', 'r.nombre as raza', 'c.nombre as categoria', 'p.nombre as proposito', 'm.arete as madre', 't.arete as padre')
            ->when($busqueda !== '', fn ($query) => $query->where(fn ($q) => $q
                ->whereLike('animales.arete', "%$busqueda%")->orWhereLike('animales.alias', "%$busqueda%")))
            ->orderByDesc('animales.id')->simplePaginate(15)->withQueryString();

        return view('hato.index', compact('animales', 'busqueda'));
    }

    public function formulario(): View
    {
        return view('hato.alta', [
            'opciones' => $this->opciones(true),
            'padres' => Animal::orderBy('arete')->get(['id', 'arete', 'sexo', 'alias'])->groupBy('sexo'),
            'hoy' => now('America/Tegucigalpa')->toDateString(),
        ]);
    }

    public function catalogos(): View
    {
        return view('hato.catalogos', ['opciones' => $this->opciones(false)]);
    }

    private function opciones(bool $activas): array
    {
        $opciones = [];
        foreach (CatalogoHato::cases() as $tipo) {
            $opciones[$tipo->value] = DB::table($tipo->value)
                ->when($activas, fn ($query) => $query->where('estado', 1))->orderBy('nombre')->get();
        }

        return $opciones;
    }

    public function registrar(AnimalRequest $request, Hato $hato): RedirectResponse
    {
        $hato->registrar($request->user(), $request->validated());

        return redirect()->route('hato')->with('mensaje', 'Animal registrado con el arete '.$request->validated('arete').'.');
    }

    public function crear(CatalogoHatoRequest $request, CatalogoHato $tipo, Hato $hato): RedirectResponse
    {
        $hato->crearCatalogo($request->user(), $tipo, $request->validated());

        return back()->with('mensaje', 'Opción agregada al catálogo.');
    }

    public function estado(CatalogoHatoRequest $request, CatalogoHato $tipo, int $id, Hato $hato): RedirectResponse
    {
        $hato->cambiarEstado($request->user(), $tipo, $id, $request->boolean('estado'));

        return back()->with('mensaje', 'Estado actualizado.');
    }
}
