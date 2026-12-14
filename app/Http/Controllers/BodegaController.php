<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoriaInsumoRequest;
use App\Http\Requests\InsumoRequest;
use App\Http\Requests\ListarInsumosRequest;
use App\Http\Requests\MovimientoInventarioRequest;
use App\Http\Requests\ReversoInventarioRequest;
use App\Models\CategoriaInsumo;
use App\Models\Insumo;
use App\Models\UnidadMedida;
use App\Services\Bodega;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BodegaController extends Controller
{
    public function index(ListarInsumosRequest $request, Bodega $bodega): View
    {
        return view('bodega.index', ['lista' => $bodega->listar($request->validated()), 'filtros' => $request->validated(),
            'categorias' => CategoriaInsumo::orderBy('nombre')->get()]);
    }

    public function show(Insumo $insumo, Bodega $bodega): View
    {
        return view('bodega.detalle', ['insumo' => $insumo->load(['categoria', 'unidad']), 'lista' => $bodega->libro($insumo),
            'unidades' => UnidadMedida::where('estado', 1)->where('dimension', $insumo->unidad->dimension)->orderBy('codigo')->get()]);
    }

    public function formulario(Bodega $bodega, ?Insumo $insumo = null): View
    {
        return view('bodega.formulario', [
            'insumo' => $insumo,
            'categorias' => CategoriaInsumo::where(fn ($q) => $q->where('estado', 1)->when($insumo, fn ($q) => $q->orWhereKey($insumo->categoria_insumo_id)))
                ->orderBy('nombre')->get(),
            'unidades' => UnidadMedida::where(fn ($q) => $q->where('estado', 1)->when($insumo, fn ($q) => $q->orWhereKey($insumo->unidad_medida_id)))
                ->orderBy('codigo')->get(),
            'unidadFija' => $insumo && $bodega->unidadEnUso($insumo),
        ]);
    }

    public function store(InsumoRequest $request, Bodega $bodega): RedirectResponse
    {
        $insumo = $bodega->guardarInsumo($request->user(), $request->validated());

        return redirect()->route('insumos.show', $insumo)->with('mensaje', 'Insumo registrado.');
    }

    public function update(InsumoRequest $request, Insumo $insumo, Bodega $bodega): RedirectResponse
    {
        $bodega->guardarInsumo($request->user(), $request->validated(), $insumo);

        return redirect()->route('insumos.show', $insumo)->with('mensaje', 'Insumo actualizado.');
    }

    public function destroy(Request $request, Insumo $insumo, Bodega $bodega): RedirectResponse
    {
        $bodega->guardarInsumo($request->user(), [], $insumo, baja: true);

        return redirect()->route('insumos.show', $insumo)->with('mensaje', 'Baja de insumo registrada.');
    }

    public function registrar(MovimientoInventarioRequest $request, Insumo $insumo, Bodega $bodega): RedirectResponse
    {
        $bodega->registrar($request->user(), $insumo, $request->validated());

        return redirect()->route('insumos.show', $insumo)->with('mensaje', 'Movimiento registrado.');
    }

    public function catalogos(): View
    {
        return view('bodega.catalogos', ['lista' => CategoriaInsumo::orderBy('nombre')->paginate(15),
            'unidades' => UnidadMedida::orderBy('codigo')->get()]);
    }

    public function revertir(ReversoInventarioRequest $request, Insumo $insumo, int $movimiento, Bodega $bodega): RedirectResponse
    {
        $bodega->revertir($request->user(), $insumo, $movimiento, $request->validated());

        return redirect()->route('insumos.show', $insumo)->with('mensaje', 'Reverso registrado.');
    }

    public function crearCategoria(CategoriaInsumoRequest $request, Bodega $bodega): RedirectResponse
    {
        $bodega->guardarCategoria($request->user(), $request->validated());

        return back()->with('mensaje', 'Categoría registrada.');
    }

    public function editarCategoria(CategoriaInsumoRequest $request, CategoriaInsumo $categoria, Bodega $bodega): RedirectResponse
    {
        $bodega->guardarCategoria($request->user(), $request->validated(), $categoria);

        return back()->with('mensaje', 'Categoría actualizada.');
    }
}
