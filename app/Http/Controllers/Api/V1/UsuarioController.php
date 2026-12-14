<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarClaveRequest;
use App\Http\Requests\ListarUsuariosRequest;
use App\Http\Requests\UsuarioRequest;
use App\Http\Resources\RolResource;
use App\Http\Resources\UsuarioAdministradoResource;
use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso;
use App\Services\ConsultaUsuarios;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class UsuarioController extends Controller
{
    public function index(ListarUsuariosRequest $request, ConsultaUsuarios $consulta): AnonymousResourceCollection
    {
        return UsuarioAdministradoResource::collection($consulta->listar($request->validated()));
    }

    public function show(User $usuario): UsuarioAdministradoResource
    {
        return new UsuarioAdministradoResource($usuario);
    }

    public function store(UsuarioRequest $request, Acceso $acceso): JsonResponse
    {
        $usuario = $acceso->crear($request->validated(), $request->user());

        return (new UsuarioAdministradoResource($usuario))->response()->setStatusCode(201)
            ->header('Location', route('api.v1.usuarios.show', $usuario));
    }

    public function update(UsuarioRequest $request, User $usuario, Acceso $acceso): UsuarioAdministradoResource
    {
        return new UsuarioAdministradoResource($acceso->actualizar($request->user(), $usuario, $request->validated()));
    }

    public function roles(ConsultaUsuarios $consulta): AnonymousResourceCollection
    {
        return RolResource::collection($consulta->roles());
    }

    public function rol(Rol $rol): RolResource
    {
        return new RolResource($rol);
    }

    public function cambiarClave(CambiarClaveRequest $request, Acceso $acceso): Response
    {
        $acceso->cambiarClave($request->user(), $request->validated());

        return response()->noContent();
    }
}
