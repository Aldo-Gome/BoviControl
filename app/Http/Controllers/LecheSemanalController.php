<?php

namespace App\Http\Controllers;

use App\Http\Requests\EntregaSemanalLecheRequest;
use App\Http\Requests\FacturaSemanalLecheRequest;
use App\Models\Cliente;
use App\Models\EntregaSemanalLeche;
use App\Models\Producto;
use App\Models\SerieFacturacion;
use App\Services\LecheSemanal;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LecheSemanalController extends Controller
{
    public function index(): View
    {
        return view('facturacion.leche.index', [
            'lista' => EntregaSemanalLeche::orderByDesc('fecha_cierre')->paginate(15),
            'hoy' => LecheSemanal::hoy(),
        ]);
    }

    public function show(EntregaSemanalLeche $semanal): View
    {
        return view('facturacion.leche.detalle', [
            'semanal' => $semanal->load(['ordenos', 'facturas']),
            'clientes' => Cliente::where('estado', 1)->orderBy('nombre')->get(),
            'series' => SerieFacturacion::where('estado', 1)->orderBy('prefijo')->get(),
            'productos' => Producto::where('estado', 1)->where('tipo', 'LECHE')->orderBy('nombre')->get(),
            'puedeFacturar' => LecheSemanal::hoy()->toDateString() === $semanal->fecha_cierre,
        ]);
    }

    public function store(EntregaSemanalLecheRequest $request, LecheSemanal $servicio): RedirectResponse
    {
        $semanal = $servicio->registrar($request->user(), $request->validated());

        return redirect()->route('facturacion.leche.show', $semanal)->with('mensaje', 'Entrega semanal registrada.');
    }

    public function facturar(FacturaSemanalLecheRequest $request, EntregaSemanalLeche $semanal, LecheSemanal $servicio): RedirectResponse
    {
        $factura = $servicio->facturar($request->user(), $semanal, $request->validated());

        return redirect()->route('facturacion.show', $factura)->with('mensaje', 'Borrador de leche creado.');
    }
}
