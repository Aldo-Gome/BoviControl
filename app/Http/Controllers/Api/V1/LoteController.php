<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListarLotesRequest;
use App\Http\Requests\LoteRequest;
use App\Http\Requests\MovimientoLoteRequest;
use App\Http\Resources\LoteResource;
use App\Http\Resources\UbicacionAnimalResource;
use App\Models\Animal;
use App\Models\Lote;
use App\Services\Lotes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class LoteController extends Controller
{
    public function index(ListarLotesRequest $request, Lotes $lotes): AnonymousResourceCollection
    {
        return LoteResource::collection($lotes->listar($request->validated()));
    }

    public function show(Lote $lote): LoteResource
    {
        return new LoteResource($lote->loadCount('ocupantes as ocupacion'));
    }

    public function store(LoteRequest $request, Lotes $lotes): JsonResponse
    {
        $lote = $lotes->guardar($request->user(), $request->validated());

        return (new LoteResource($lote))->response()->setStatusCode(201)->header('Location', route('api.v1.lotes.show', $lote));
    }

    public function update(LoteRequest $request, Lote $lote, Lotes $lotes): LoteResource
    {
        return new LoteResource($lotes->guardar($request->user(), $request->validated(), $lote));
    }

    public function destroy(Request $request, Lote $lote, Lotes $lotes): Response
    {
        $lotes->guardar($request->user(), [], $lote, baja: true);

        return response()->noContent();
    }

    public function historial(Animal $animal, Lotes $lotes): AnonymousResourceCollection
    {
        return UbicacionAnimalResource::collection($lotes->historial($animal));
    }

    public function mover(MovimientoLoteRequest $request, Animal $animal, Lotes $lotes): JsonResponse
    {
        $intervalo = $lotes->mover($request->user(), $animal, $request->validated('lote_id'),
            $request->validated('origen_id'), $request->validated('motivo'));

        return (new UbicacionAnimalResource($intervalo))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.ubicaciones.show', [$animal, $intervalo]));
    }

    public function intervalo(Animal $animal, int $intervalo): UbicacionAnimalResource
    {
        return new UbicacionAnimalResource($animal->ubicaciones()->with('lote')->findOrFail($intervalo));
    }
}
