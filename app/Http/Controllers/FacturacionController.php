<?php

namespace App\Http\Controllers;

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
use App\Models\Animal;
use App\Models\Cliente;
use App\Models\EntregaLeche;
use App\Models\Factura;
use App\Models\Lote;
use App\Models\MetodoPago;
use App\Models\PagoFactura;
use App\Models\Producto;
use App\Models\SerieFacturacion;
use App\Models\UnidadMedida;
use App\Services\Facturacion;
use App\Services\LecheSemanal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacturacionController extends Controller
{
    public function __construct(private Facturacion $facturacion) {}

    public function index(ListarFacturasRequest $request): View
    {
        return $this->listado($request->validated());
    }

    public function ganado(ListarFacturasRequest $request): View
    {
        return $this->listado(['canal' => 'ganado'] + $request->validated());
    }

    private function listado(array $filtros): View
    {
        return view('facturacion.index', [
            'lista' => $this->facturacion->listarFacturas($filtros),
            'filtros' => $filtros,
            'clientes' => Cliente::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function show(Factura $factura): View
    {
        $factura->load(['cliente', 'serie', 'entregaSemanal']);
        $pagos = $this->facturacion->pagosFactura($factura);

        return view('facturacion.detalle', [
            'factura' => $factura,
            'detalles' => $this->facturacion->detalleFactura($factura),
            'pagos' => $pagos,
            'revertidos' => $pagos->pluck('reversa_de_id')->filter()->flip(),
            'puedeOperarSemana' => ! $factura->entregaSemanal || LecheSemanal::hoy()->toDateString() === $factura->entregaSemanal->fecha_cierre,
            'cartera' => $this->facturacion->cartera($factura),
            'metodos' => MetodoPago::where('estado', 1)->orderBy('nombre')->get(),
            'lotes' => Lote::where('estado', 1)->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function formulario(?Factura $factura = null): View
    {
        abort_if($factura && $factura->estado !== 'BORRADOR', 409);

        $historica = app()->environment('testing') && config('bovicontrol.facturacion.leche_directa');
        abort_if($factura && ($factura->entrega_semanal_leche_id || (! $historica && $factura->detalles()->where('tipo', 'LECHE')->exists())), 409);
        $detalles = $factura ? $this->facturacion->detalleFactura($factura)->map(fn ($d) => [
            'producto_id' => $d->producto_id,
            'animal_id' => $d->animal_id,
            'entrega_leche_id' => $d->entrega_leche_id,
            'descripcion' => $d->descripcion,
            'cantidad' => $d->cantidad,
            'precio_unitario' => $d->precio_unitario,
            'descuento' => $d->descuento,
            'tasa_impuesto' => $d->tasa_impuesto,
        ])->all() : [];

        return view('facturacion.formulario', [
            'factura' => $factura,
            'detalles' => $detalles,
            'series' => SerieFacturacion::where('estado', 1)->orderBy('prefijo')->get(),
            'clientes' => Cliente::where('estado', 1)->orderBy('nombre')->get(),
            'productos' => Producto::with('unidad')->where('estado', 1)->when(! $historica, fn ($q) => $q->where('tipo', 'GANADO'))->orderBy('nombre')->get(),
            'animales' => Animal::where('estado', 'ACTIVO')->orderBy('arete')->get(['id', 'arete', 'alias']),
            'flujoAnterior' => $historica,
            'entregas' => $historica ? EntregaLeche::with(['lote', 'loteGanado'])->where('estado', 'CONFIRMADA')->orderByDesc('fecha')->orderByDesc('id')->get() : collect(),
        ]);
    }

    public function store(FacturaBorradorRequest $request): RedirectResponse
    {
        $factura = $this->facturacion->guardarBorrador($request->user(), $request->validated());

        return redirect()->route('facturacion.show', $factura)->with('mensaje', 'Borrador de factura registrado.');
    }

    public function update(FacturaBorradorRequest $request, Factura $factura): RedirectResponse
    {
        $this->facturacion->guardarBorrador($request->user(), $request->validated(), $factura->id);

        return redirect()->route('facturacion.show', $factura)->with('mensaje', 'Borrador de factura actualizado.');
    }

    public function emitir(EmitirFacturaRequest $request, Factura $factura): RedirectResponse
    {
        $emitida = $this->facturacion->emitir($request->user(), $factura->id, $request->validated('clave_emision'));

        return redirect()->route('facturacion.show', $emitida)->with('mensaje', "Factura {$emitida->numero_factura} emitida.");
    }

    public function cobrar(CobrarFacturaRequest $request, Factura $factura): RedirectResponse
    {
        $this->facturacion->cobrar($request->user(), $factura->id, $request->validated());

        return redirect()->route('facturacion.show', $factura)->with('mensaje', 'Cobro registrado.');
    }

    public function revertirPago(RevertirPagoRequest $request, Factura $factura, PagoFactura $pago): RedirectResponse
    {
        $this->facturacion->revertirPago($request->user(), $factura->id, $pago->id, $request->validated());

        return redirect()->route('facturacion.show', $factura)->with('mensaje', 'Reverso de cobro registrado.');
    }

    public function anular(AnularFacturaRequest $request, Factura $factura): RedirectResponse
    {
        $this->facturacion->anular(
            $request->user(),
            $factura->id,
            $request->validated('motivo'),
            $request->validated('lote_retorno_id')
        );

        return redirect()->route('facturacion.show', $factura)->with('mensaje', 'Factura anulada.');
    }

    public function clientes(Request $request): View
    {
        $filtros = $request->only(['buscar', 'estado']);

        return view('facturacion.clientes', [
            'lista' => $this->facturacion->listarClientes($filtros),
            'filtros' => $filtros,
        ]);
    }

    public function crearCliente(ClienteRequest $request): RedirectResponse
    {
        $this->facturacion->guardarCliente($request->user(), $request->validated());

        return redirect()->route('facturacion.clientes')->with('mensaje', 'Cliente registrado.');
    }

    public function actualizarCliente(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $this->facturacion->guardarCliente($request->user(), $request->validated(), $cliente);

        return redirect()->route('facturacion.clientes')->with('mensaje', 'Cliente actualizado.');
    }

    public function catalogos(): View
    {
        return view('facturacion.catalogos', [
            'productos' => Producto::with('unidad')->orderBy('nombre')->get(),
            'metodos' => MetodoPago::orderBy('nombre')->get(),
            'series' => SerieFacturacion::orderBy('prefijo')->get(),
            'unidades' => UnidadMedida::whereIn('codigo', ['L', 'UND', 'KG'])->where('estado', 1)->orderBy('codigo')->get(),
        ]);
    }

    public function crearProducto(ProductoRequest $request): RedirectResponse
    {
        $this->facturacion->guardarProducto($request->user(), $request->validated());

        return redirect()->route('facturacion.catalogos')->with('mensaje', 'Producto registrado.');
    }

    public function actualizarProducto(ProductoRequest $request, Producto $producto): RedirectResponse
    {
        $this->facturacion->guardarProducto($request->user(), $request->validated(), $producto);

        return redirect()->route('facturacion.catalogos')->with('mensaje', 'Producto actualizado.');
    }

    public function crearMetodo(MetodoPagoRequest $request): RedirectResponse
    {
        $this->facturacion->guardarMetodoPago($request->user(), $request->validated());

        return redirect()->route('facturacion.catalogos')->with('mensaje', 'Método de pago registrado.');
    }

    public function actualizarMetodo(MetodoPagoRequest $request, MetodoPago $metodo): RedirectResponse
    {
        $this->facturacion->guardarMetodoPago($request->user(), $request->validated(), $metodo);

        return redirect()->route('facturacion.catalogos')->with('mensaje', 'Método de pago actualizado.');
    }

    public function crearSerie(SerieFacturacionRequest $request): RedirectResponse
    {
        $this->facturacion->guardarSerie($request->user(), $request->validated());

        return redirect()->route('facturacion.catalogos')->with('mensaje', 'Serie registrada.');
    }

    public function actualizarSerie(SerieFacturacionRequest $request, SerieFacturacion $serie): RedirectResponse
    {
        $this->facturacion->guardarSerie($request->user(), $request->validated(), $serie);

        return redirect()->route('facturacion.catalogos')->with('mensaje', 'Serie actualizada.');
    }
}
