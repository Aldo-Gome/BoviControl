<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnimalRequest;
use App\Http\Requests\BajaAnimalRequest;
use App\Http\Requests\ListarAnimalesRequest;
use App\Http\Resources\AnimalResource;
use App\Models\Animal;
use App\Services\ConsultaHato;
use App\Services\Hato;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AnimalController extends Controller
{
    public function index(ListarAnimalesRequest $request, ConsultaHato $consulta): AnonymousResourceCollection
    {
        return AnimalResource::collection($consulta->animales($request->validated()));
    }

    public function show(Animal $animal): AnimalResource
    {
        return new AnimalResource($animal->load(ConsultaHato::RELACIONES));
    }

    public function store(AnimalRequest $request, Hato $hato): JsonResponse
    {
        $animal = $hato->registrar($request->user(), $request->validated());

        return $this->show($animal)->response()->setStatusCode(201)
            ->header('Location', route('api.v1.animales.show', $animal));
    }

    public function update(AnimalRequest $request, Animal $animal, Hato $hato): AnimalResource
    {
        return $this->show($hato->actualizar($request->user(), $animal, $request->validated()));
    }

    public function destroy(BajaAnimalRequest $request, Animal $animal, Hato $hato): Response
    {
        $hato->baja($request->user(), $animal, $request->validated('motivo'));

        return response()->noContent();
    }
}
