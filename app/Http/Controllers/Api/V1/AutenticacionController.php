<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\Autenticacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AutenticacionController extends Controller
{
    public function login(LoginRequest $request, Autenticacion $auth): JsonResponse
    {
        $token = $auth->emitirToken($request->validated());

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at->toISOString(),
            'user' => new UserResource($token->accessToken->tokenable),
        ]])->header('Cache-Control', 'no-store, private');
    }

    public function me(Request $request): JsonResponse
    {
        return (new UserResource($request->user()))->response()
            ->header('Cache-Control', 'no-store, private');
    }

    public function logout(Request $request, Autenticacion $auth): Response
    {
        $auth->cerrarToken($request->user());

        return response()->noContent();
    }
}
