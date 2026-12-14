<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TipoBitacora;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnularBitacoraRequest;
use App\Http\Requests\BitacoraRequest;
use App\Http\Requests\ConfirmarBitacoraRequest;
use App\Http\Requests\EventoSanitarioRequest;
use App\Http\Requests\ListarBitacorasRequest;
use App\Http\Resources\BitacoraResource;
use App\Http\Resources\TipoEventoSanitarioResource;
use App\Models\Bitacora;
use App\Models\TipoEventoSanitario;
use App\Services\Bitacoras;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BitacoraController extends Controller
{
    public function __construct(private Bitacoras $bitacoras) {}

    public function index(ListarBitacorasRequest $request, TipoBitacora $tipo): AnonymousResourceCollection
    {
        return BitacoraResource::collection($this->bitacoras->listar($tipo, $request->validated()));
    }

    public function show(TipoBitacora $tipo, int $id): BitacoraResource
    {
        return $this->recurso($tipo, $tipo->consulta()->findOrFail($id));
    }

    public function store(BitacoraRequest $request, TipoBitacora $tipo): JsonResponse
    {
        $bitacora = $this->bitacoras->guardar($request->user(), $tipo, $request->validated());

        return $this->recurso($tipo, $bitacora)->response()->setStatusCode(201)
            ->header('Location', route('api.v1.bitacoras.show', [$tipo, $bitacora->id]));
    }

    public function update(BitacoraRequest $request, TipoBitacora $tipo, int $id): BitacoraResource
    {
        return $this->recurso($tipo, $this->bitacoras->guardar($request->user(), $tipo, $request->validated(), $id));
    }

    public function confirmar(ConfirmarBitacoraRequest $request, TipoBitacora $tipo, int $id): BitacoraResource
    {
        return $this->recurso($tipo, $this->bitacoras->confirmar($request->user(), $tipo, $id, $request->validated('clave_confirmacion')));
    }

    public function anular(AnularBitacoraRequest $request, TipoBitacora $tipo, int $id): BitacoraResource
    {
        return $this->recurso($tipo, $this->bitacoras->anular($request->user(), $tipo, $id, $request->validated('motivo')));
    }

    public function eventos(): AnonymousResourceCollection
    {
        return TipoEventoSanitarioResource::collection(TipoEventoSanitario::orderBy('nombre')->paginate(15));
    }

    public function evento(TipoEventoSanitario $evento): TipoEventoSanitarioResource
    {
        return new TipoEventoSanitarioResource($evento);
    }

    public function crearEvento(EventoSanitarioRequest $request): JsonResponse
    {
        $evento = $this->bitacoras->guardarEvento($request->user(), $request->validated());

        return (new TipoEventoSanitarioResource($evento))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.eventos-sanitarios.show', $evento));
    }

    public function actualizarEvento(EventoSanitarioRequest $request, TipoEventoSanitario $evento): TipoEventoSanitarioResource
    {
        return new TipoEventoSanitarioResource($this->bitacoras->guardarEvento($request->user(), $request->validated(), $evento));
    }

    private function recurso(TipoBitacora $tipo, Bitacora $bitacora): BitacoraResource
    {
        return new BitacoraResource($bitacora->setRelation('detalle', $this->bitacoras->detalle($tipo, $bitacora)));
    }
}
