<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnularEntregaLecheRequest;
use App\Http\Requests\ConfirmarEntregaLecheRequest;
use App\Http\Requests\EntregaLecheRequest;
use App\Http\Requests\ListarEntregasLecheRequest;
use App\Http\Resources\EntregaLecheResource;
use App\Models\EntregaLeche;
use App\Services\ProduccionLeche;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProduccionLecheController extends Controller
{
    public function __construct(private ProduccionLeche $leche) {}

    public function index(ListarEntregasLecheRequest $request): AnonymousResourceCollection
    {
        return EntregaLecheResource::collection($this->leche->listar($request->validated()));
    }

    public function show(EntregaLeche $entrega): EntregaLecheResource
    {
        return $this->recurso($entrega);
    }

    public function store(EntregaLecheRequest $request): JsonResponse
    {
        $entrega = $this->leche->guardar($request->user(), $request->validated());

        return $this->recurso($entrega)->response()->setStatusCode(201)
            ->header('Location', route('api.v1.leche.show', $entrega));
    }

    public function update(EntregaLecheRequest $request, EntregaLeche $entrega): EntregaLecheResource
    {
        return $this->recurso($this->leche->guardar($request->user(), $request->validated(), $entrega->id));
    }

    public function confirmar(ConfirmarEntregaLecheRequest $request, EntregaLeche $entrega): EntregaLecheResource
    {
        return $this->recurso($this->leche->confirmar($request->user(), $entrega->id, $request->validated('clave_confirmacion')));
    }

    public function anular(AnularEntregaLecheRequest $request, EntregaLeche $entrega): EntregaLecheResource
    {
        return $this->recurso($this->leche->anular($request->user(), $entrega->id, $request->validated('motivo')));
    }

    private function recurso(EntregaLeche $entrega): EntregaLecheResource
    {
        $resumen = $this->leche->resumen($entrega);
        $entrega->loadMissing(['lote', 'loteGanado']);
        $entrega->setAttribute('produccion_total', $resumen['produccion']);
        $entrega->setAttribute('litros_aplicados_total', $resumen['litros_aplicados']);
        $entrega->setRelation('detalle', $this->leche->detalle($entrega));

        return new EntregaLecheResource($entrega);
    }
}
