<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CatalogoHato;
use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogoHatoRequest;
use App\Http\Requests\ListarCatalogosRequest;
use App\Http\Resources\CatalogoHatoResource;
use App\Services\CatalogosHato;
use App\Services\ConsultaHato;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CatalogoHatoController extends Controller
{
    public function index(ListarCatalogosRequest $request, CatalogoHato $tipo, ConsultaHato $consulta): AnonymousResourceCollection
    {
        return CatalogoHatoResource::collection($consulta->catalogo($tipo, $request->user(), $request->validated()));
    }

    public function show(Request $request, CatalogoHato $tipo, int $id, ConsultaHato $consulta): CatalogoHatoResource
    {
        return new CatalogoHatoResource($consulta->opciones($tipo, $request->user())->findOrFail($id));
    }

    public function store(CatalogoHatoRequest $request, CatalogoHato $tipo, CatalogosHato $servicio): JsonResponse
    {
        $item = $servicio->guardar($request->user(), $tipo, $request->validated());

        return (new CatalogoHatoResource($item))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.catalogos.show', [$tipo, $item->id]));
    }

    public function update(CatalogoHatoRequest $request, CatalogoHato $tipo, int $id, CatalogosHato $servicio): CatalogoHatoResource
    {
        return new CatalogoHatoResource($servicio->guardar($request->user(), $tipo, $request->validated(), $id));
    }

    public function destroy(Request $request, CatalogoHato $tipo, int $id, CatalogosHato $servicio): Response
    {
        $servicio->guardar($request->user(), $tipo, ['estado' => 0], $id);

        return response()->noContent();
    }
}
