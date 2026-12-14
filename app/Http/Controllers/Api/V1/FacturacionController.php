<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnularFacturaRequest;
use App\Http\Requests\ClienteRequest;
use App\Http\Requests\CobrarFacturaRequest;
use App\Http\Requests\EmitirFacturaRequest;
use App\Http\Requests\FacturaBorradorRequest;
use App\Http\Requests\ListarFacturasRequest;
use App\Http\Requests\MetodoPagoRequest;
use App\Http\Requests\ProductoRequest;
use App\Http\Requests\RevertirPagoRequest;
use App\Http\Requests\SerieFacturacionRequest;
use App\Http\Resources\ClienteResource;
use App\Http\Resources\FacturaResource;
use App\Http\Resources\MetodoPagoResource;
use App\Http\Resources\PagoFacturaResource;
use App\Http\Resources\ProductoResource;
use App\Http\Resources\SerieFacturacionResource;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\MetodoPago;
use App\Models\PagoFactura;
use App\Models\Producto;
use App\Models\SerieFacturacion;
use App\Services\Facturacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FacturacionController extends Controller
{
    public function __construct(private Facturacion $facturacion) {}

    public function index(ListarFacturasRequest $request): AnonymousResourceCollection
    {
        return FacturaResource::collection($this->facturacion->listarFacturas($request->validated()));
    }

    public function show(Factura $factura): FacturaResource
    {
        return $this->recursoFactura($factura);
    }

    public function ganado(ListarFacturasRequest $request): AnonymousResourceCollection
    {
        return FacturaResource::collection($this->facturacion->listarFacturas(['canal' => 'ganado'] + $request->validated()));
    }

    public function store(FacturaBorradorRequest $request): JsonResponse
    {
        $factura = $this->facturacion->guardarBorrador($request->user(), $request->validated());

        return $this->recursoFactura($factura)->response()->setStatusCode(201)
            ->header('Location', route('api.v1.facturacion.facturas.show', $factura));
    }

    public function update(FacturaBorradorRequest $request, Factura $factura): FacturaResource
    {
        return $this->recursoFactura($this->facturacion->guardarBorrador($request->user(), $request->validated(), $factura->id));
    }

    public function emitir(EmitirFacturaRequest $request, Factura $factura): FacturaResource
    {
        return $this->recursoFactura($this->facturacion->emitir($request->user(), $factura->id, $request->validated('clave_emision')));
    }

    public function anular(AnularFacturaRequest $request, Factura $factura): FacturaResource
    {
        return $this->recursoFactura($this->facturacion->anular(
            $request->user(),
            $factura->id,
            $request->validated('motivo'),
            $request->validated('lote_retorno_id')
        ));
    }

    public function pagos(Factura $factura): AnonymousResourceCollection
    {
        return PagoFacturaResource::collection($this->facturacion->pagosFactura($factura));
    }

    public function pago(Factura $factura, PagoFactura $pago): PagoFacturaResource
    {
        abort_if((int) $pago->factura_id !== (int) $factura->id, 404);

        return new PagoFacturaResource($pago->load('metodo'));
    }

    public function cobrar(CobrarFacturaRequest $request, Factura $factura): JsonResponse
    {
        $pago = $this->facturacion->cobrar($request->user(), $factura->id, $request->validated());

        return (new PagoFacturaResource($pago))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.facturacion.pagos.show', [$factura, $pago]));
    }

    public function revertirPago(RevertirPagoRequest $request, Factura $factura, PagoFactura $pago): JsonResponse
    {
        $reverso = $this->facturacion->revertirPago($request->user(), $factura->id, $pago->id, $request->validated());

        return (new PagoFacturaResource($reverso))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.facturacion.pagos.show', [$factura, $reverso]));
    }

    public function clientes(Request $request): AnonymousResourceCollection
    {
        return ClienteResource::collection($this->facturacion->listarClientes($request->only(['buscar', 'estado'])));
    }

    public function cliente(Cliente $cliente): ClienteResource
    {
        return new ClienteResource($cliente);
    }

    public function crearCliente(ClienteRequest $request): JsonResponse
    {
        $cliente = $this->facturacion->guardarCliente($request->user(), $request->validated());

        return (new ClienteResource($cliente))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.facturacion.clientes.show', $cliente));
    }

    public function actualizarCliente(ClienteRequest $request, Cliente $cliente): ClienteResource
    {
        return new ClienteResource($this->facturacion->guardarCliente($request->user(), $request->validated(), $cliente));
    }

    public function productos(Request $request): AnonymousResourceCollection
    {
        return ProductoResource::collection($this->facturacion->listarProductos($request->only(['buscar', 'tipo', 'estado'])));
    }

    public function producto(Producto $producto): ProductoResource
    {
        return new ProductoResource($producto->load('unidad'));
    }

    public function crearProducto(ProductoRequest $request): JsonResponse
    {
        $producto = $this->facturacion->guardarProducto($request->user(), $request->validated());

        return (new ProductoResource($producto))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.facturacion.productos.show', $producto));
    }

    public function actualizarProducto(ProductoRequest $request, Producto $producto): ProductoResource
    {
        return new ProductoResource($this->facturacion->guardarProducto($request->user(), $request->validated(), $producto));
    }

    public function metodos(): AnonymousResourceCollection
    {
        return MetodoPagoResource::collection(MetodoPago::orderBy('nombre')->paginate(15));
    }

    public function metodo(MetodoPago $metodo): MetodoPagoResource
    {
        return new MetodoPagoResource($metodo);
    }

    public function crearMetodo(MetodoPagoRequest $request): JsonResponse
    {
        $metodo = $this->facturacion->guardarMetodoPago($request->user(), $request->validated());

        return (new MetodoPagoResource($metodo))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.facturacion.metodos.show', $metodo));
    }

    public function actualizarMetodo(MetodoPagoRequest $request, MetodoPago $metodo): MetodoPagoResource
    {
        return new MetodoPagoResource($this->facturacion->guardarMetodoPago($request->user(), $request->validated(), $metodo));
    }

    public function series(): AnonymousResourceCollection
    {
        return SerieFacturacionResource::collection(SerieFacturacion::orderBy('prefijo')->paginate(15));
    }

    public function serie(SerieFacturacion $serie): SerieFacturacionResource
    {
        return new SerieFacturacionResource($serie);
    }

    public function crearSerie(SerieFacturacionRequest $request): JsonResponse
    {
        $serie = $this->facturacion->guardarSerie($request->user(), $request->validated());

        return (new SerieFacturacionResource($serie))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.facturacion.series.show', $serie));
    }

    public function actualizarSerie(SerieFacturacionRequest $request, SerieFacturacion $serie): SerieFacturacionResource
    {
        return new SerieFacturacionResource($this->facturacion->guardarSerie($request->user(), $request->validated(), $serie));
    }

    private function recursoFactura(Factura $factura): FacturaResource
    {
        $factura->loadMissing(['cliente', 'serie']);
        $factura->setRelation('detalle', $this->facturacion->detalleFactura($factura));
        $factura->setRelation('pagos', $this->facturacion->pagosFactura($factura));

        return new FacturaResource($factura);
    }
}
