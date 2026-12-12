<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios', [
            'usuarios' => User::with('rol')->orderBy('username')->get(),
            'roles' => Rol::where('estado', 1)->get(),
            'eventos' => DB::table('auditorias as a')
                ->leftJoin('users as actor', 'a.user_id', '=', 'actor.id')
                ->leftJoin('users as destino', 'a.registro_id', '=', 'destino.id')
                ->where('a.modulo', 'ACCESO')->orderByDesc('a.id')->limit(20)
                ->get(['a.accion', 'a.created_at', 'actor.username as actor', 'destino.username as destino']),
        ]);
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
