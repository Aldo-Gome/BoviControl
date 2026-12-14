<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoriaInsumoRequest;
use App\Http\Requests\InsumoRequest;
use App\Http\Requests\ListarInsumosRequest;
use App\Http\Requests\MovimientoInventarioRequest;
use App\Http\Requests\ReversoInventarioRequest;
use App\Http\Resources\CategoriaInsumoResource;
use App\Http\Resources\InsumoResource;
use App\Http\Resources\MovimientoInventarioResource;
use App\Http\Resources\UnidadMedidaResource;
use App\Models\CategoriaInsumo;
use App\Models\Insumo;
use App\Models\UnidadMedida;
use App\Services\Bodega;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BodegaController extends Controller
{
    public function index(ListarInsumosRequest $request, Bodega $bodega): AnonymousResourceCollection
    {
        return InsumoResource::collection($bodega->listar($request->validated()));
    }

    public function show(Insumo $insumo): InsumoResource
    {
        return new InsumoResource($insumo->load(['categoria', 'unidad']));
    }

    public function store(InsumoRequest $request, Bodega $bodega): JsonResponse
    {
        $insumo = $bodega->guardarInsumo($request->user(), $request->validated());

        return (new InsumoResource($insumo))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.insumos.show', $insumo));
    }

    public function update(InsumoRequest $request, Insumo $insumo, Bodega $bodega): InsumoResource
    {
        return new InsumoResource($bodega->guardarInsumo($request->user(), $request->validated(), $insumo));
    }

    public function destroy(Request $request, Insumo $insumo, Bodega $bodega): Response
    {
        $bodega->guardarInsumo($request->user(), [], $insumo, baja: true);

        return response()->noContent();
    }

    public function libro(Insumo $insumo, Bodega $bodega): AnonymousResourceCollection
    {
        return MovimientoInventarioResource::collection($bodega->libro($insumo));
    }

    public function movimiento(Insumo $insumo, int $movimiento): MovimientoInventarioResource
    {
        return new MovimientoInventarioResource($insumo->movimientos()->findOrFail($movimiento));
    }

    public function registrar(MovimientoInventarioRequest $request, Insumo $insumo, Bodega $bodega): JsonResponse
    {
        $asiento = $bodega->registrar($request->user(), $insumo, $request->validated());

        return (new MovimientoInventarioResource($asiento))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.insumos.movimiento', [$insumo, $asiento]));
    }

    public function categorias(): AnonymousResourceCollection
    {
        return CategoriaInsumoResource::collection(CategoriaInsumo::orderBy('nombre')->paginate(15));
    }

    public function revertir(ReversoInventarioRequest $request, Insumo $insumo, int $movimiento, Bodega $bodega): JsonResponse
    {
        $reverso = $bodega->revertir($request->user(), $insumo, $movimiento, $request->validated());

        return (new MovimientoInventarioResource($reverso))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.insumos.movimiento', [$insumo, $reverso]));
    }

    public function categoria(CategoriaInsumo $categoria): CategoriaInsumoResource
    {
        return new CategoriaInsumoResource($categoria);
    }

    public function crearCategoria(CategoriaInsumoRequest $request, Bodega $bodega): JsonResponse
    {
        $categoria = $bodega->guardarCategoria($request->user(), $request->validated());

        return (new CategoriaInsumoResource($categoria))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.bodega.categoria', $categoria));
    }

    public function editarCategoria(CategoriaInsumoRequest $request, CategoriaInsumo $categoria, Bodega $bodega): CategoriaInsumoResource
    {
        return new CategoriaInsumoResource($bodega->guardarCategoria($request->user(), $request->validated(), $categoria));
    }

    public function unidades(): AnonymousResourceCollection
    {
        return UnidadMedidaResource::collection(UnidadMedida::orderBy('codigo')->get());
    }
}
