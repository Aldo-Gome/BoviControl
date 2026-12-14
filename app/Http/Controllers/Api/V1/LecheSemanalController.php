<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\EntregaSemanalLecheRequest;
use App\Http\Requests\FacturaSemanalLecheRequest;
use App\Http\Resources\EntregaSemanalLecheResource;
use App\Http\Resources\FacturaResource;
use App\Models\EntregaSemanalLeche;
use App\Services\LecheSemanal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LecheSemanalController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return EntregaSemanalLecheResource::collection(EntregaSemanalLeche::orderByDesc('fecha_cierre')->paginate(15));
    }

    public function show(EntregaSemanalLeche $semanal): EntregaSemanalLecheResource
    {
        return new EntregaSemanalLecheResource($semanal->load(['ordenos', 'facturas']));
    }

    public function store(EntregaSemanalLecheRequest $request, LecheSemanal $servicio): JsonResponse
    {
        $semanal = $servicio->registrar($request->user(), $request->validated());

        return $this->show($semanal)->response()->setStatusCode(201)
            ->header('Location', route('api.v1.facturacion.leche.show', $semanal));
    }

    public function facturar(FacturaSemanalLecheRequest $request, EntregaSemanalLeche $semanal, LecheSemanal $servicio): JsonResponse
    {
        $factura = $servicio->facturar($request->user(), $semanal, $request->validated());

        return (new FacturaResource($factura))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.facturacion.facturas.show', $factura));
    }
}
