<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoteGanadoRequest;
use App\Http\Resources\LoteGanadoResource;
use App\Models\LoteGanado;
use App\Services\LotesGanado;
use App\Services\ProduccionLeche;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LoteGanadoController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return LoteGanadoResource::collection(LoteGanado::orderBy('nombre')->paginate(15));
    }

    public function show(LoteGanado $grupo): LoteGanadoResource
    {
        return new LoteGanadoResource($grupo->load('animales'));
    }

    public function vacas(Request $request, LoteGanado $grupo, ProduccionLeche $leche): JsonResponse
    {
        abort_unless($grupo->estado, 404);
        $datos = $request->validate(['fecha' => ['required', 'date_format:Y-m-d']]);

        return response()->json(['data' => $leche->vacasDelLote($grupo, $datos['fecha'])->map->only(['id', 'arete', 'alias'])]);
    }

    public function store(LoteGanadoRequest $request, LotesGanado $servicio): JsonResponse
    {
        $grupo = $servicio->guardar($request->user(), $request->validated());

        return $this->show($grupo)->response()->setStatusCode(201)->header('Location', route('api.v1.lotes-ganado.show', $grupo));
    }

    public function update(LoteGanadoRequest $request, LoteGanado $grupo, LotesGanado $servicio): LoteGanadoResource
    {
        return $this->show($servicio->guardar($request->user(), $request->validated(), $grupo));
    }
}
