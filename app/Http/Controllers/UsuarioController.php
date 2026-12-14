<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarClaveRequest;
use App\Http\Requests\ListarUsuariosRequest;
use App\Http\Requests\UsuarioRequest;
use App\Models\User;
use App\Services\Acceso;
use App\Services\ConsultaUsuarios;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(ListarUsuariosRequest $request, ConsultaUsuarios $consulta): View
    {
        $roles = $consulta->roles();

        return view('usuarios', [
            'usuarios' => $consulta->listar($request->validated()),
            'filtros' => $request->validated(),
            'catalogo' => $roles,
            'roles' => $roles->where('estado', 1),
            'eventos' => DB::table('auditorias as a')
                ->leftJoin('users as actor', 'a.user_id', '=', 'actor.id')
                ->leftJoin('users as destino', 'a.registro_id', '=', 'destino.id')
                ->where('a.modulo', 'ACCESO')->orderByDesc('a.id')->limit(20)
                ->get(['a.accion', 'a.origen', 'a.created_at', 'actor.username as actor', 'destino.username as destino']),
        ]);
    }

    public function show(User $usuario): View
    {
        return view('usuario', compact('usuario'));
    }

    public function cambiarClave(CambiarClaveRequest $request, Acceso $acceso): RedirectResponse
    {
        $acceso->cambiarClave($request->user(), $request->validated());
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('mensaje', 'Contraseña actualizada. Inicia sesión de nuevo.');
    }

    public function store(UsuarioRequest $request, Acceso $acceso): RedirectResponse
    {
        $acceso->crear($request->validated(), $request->user());

        return back()->with('mensaje', 'Cuenta creada.');
    }

    public function update(UsuarioRequest $request, User $usuario, Acceso $acceso): RedirectResponse
    {
        $acceso->actualizar($request->user(), $usuario, $request->validated());

        return back()->with('mensaje', 'Acceso guardado.');
    }
}
