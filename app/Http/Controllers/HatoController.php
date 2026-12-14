<?php

namespace App\Http\Controllers;

use App\Enums\CatalogoHato;
use App\Http\Requests\AnimalRequest;
use App\Http\Requests\BajaAnimalRequest;
use App\Http\Requests\CatalogoHatoRequest;
use App\Http\Requests\ListarAnimalesRequest;
use App\Http\Requests\ListarCatalogosRequest;
use App\Models\Animal;
use App\Services\CatalogosHato;
use App\Services\ConsultaHato;
use App\Services\Hato;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HatoController extends Controller
{
    public function __construct(private ConsultaHato $consulta) {}

    public function index(ListarAnimalesRequest $request): View
    {
        return view('hato.index', [
            'animales' => $this->consulta->animales($request->validated()),
            'filtros' => $request->validated(),
            'opciones' => $this->consulta->selectores(incluirInactivas: true),
        ]);
    }

    public function show(Animal $animal): View
    {
        return view('hato.detalle', ['animal' => $animal->load(ConsultaHato::RELACIONES)]);
    }

    public function editar(Animal $animal): View
    {
        abort_unless($animal->estado === 'ACTIVO', 409);

        return $this->formulario($animal);
    }

    public function formulario(?Animal $ficha = null): View
    {
        return view('hato.alta', [
            'ficha' => $ficha,
            'opciones' => $this->consulta->selectores($ficha),
            'padres' => $this->consulta->progenitores($ficha),
            'hoy' => now('America/Tegucigalpa')->toDateString(),
        ]);
    }

    public function registrar(AnimalRequest $request, Hato $hato): RedirectResponse
    {
        $animal = $hato->registrar($request->user(), $request->validated());

        return redirect()->route('hato')->with('mensaje', 'Animal registrado con el arete '.$animal->arete.'.');
    }

    public function actualizar(AnimalRequest $request, Animal $animal, Hato $hato): RedirectResponse
    {
        $actual = $hato->actualizar($request->user(), $animal, $request->validated());

        return redirect()->route('hato.show', $actual)->with('mensaje', 'Ficha actualizada.');
    }

    public function baja(BajaAnimalRequest $request, Animal $animal, Hato $hato): RedirectResponse
    {
        $hato->baja($request->user(), $animal, $request->validated('motivo'));

        return redirect()->route('hato')->with('mensaje', 'Baja registrada para el arete '.$animal->arete.'.');
    }

    public function catalogos(ListarCatalogosRequest $request): View
    {
        $opciones = [];
        foreach (CatalogoHato::cases() as $tipo) {
            $opciones[$tipo->value] = $this->consulta->catalogo($tipo, $request->user(), $request->validated(), 'pagina_'.$tipo->value);
        }

        return view('hato.catalogos', ['opciones' => $opciones, 'filtros' => $request->validated()]);
    }

    public function crear(CatalogoHatoRequest $request, CatalogoHato $tipo, CatalogosHato $servicio): RedirectResponse
    {
        $servicio->guardar($request->user(), $tipo, $request->validated());

        return back()->with('mensaje', 'Opción agregada al catálogo.');
    }

    public function actualizarCatalogo(CatalogoHatoRequest $request, CatalogoHato $tipo, int $id, CatalogosHato $servicio): RedirectResponse
    {
        $servicio->guardar($request->user(), $tipo, $request->validated(), $id);

        return back()->with('mensaje', 'Catálogo actualizado.');
    }
}
