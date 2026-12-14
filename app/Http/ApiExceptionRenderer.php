<?php

namespace App\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ApiExceptionRenderer
{
    public function __invoke(Throwable $error, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        if ($error instanceof ValidationException) {
            return response()->json([
                'message' => $error->status === 409 ? 'Conflicto con el estado actual.' : 'Los datos enviados no son válidos.',
                'errors' => $error->errors(),
            ], $error->status);
        }

        $status = match (true) {
            $error instanceof AuthenticationException => 401,
            $error instanceof HttpExceptionInterface => $error->getStatusCode(),
            default => 500,
        };
        $message = match ($status) {
            401 => 'Autenticación requerida.',
            403 => 'Acceso denegado.',
            404 => 'Recurso no encontrado.',
            405 => 'Método no permitido.',
            409 => 'La operación entra en conflicto con el estado actual.',
            429 => 'Demasiadas solicitudes.',
            default => 'No se pudo procesar la solicitud.',
        };
        $headers = $error instanceof HttpExceptionInterface ? $error->getHeaders() : [];
        if ($status === 401) {
            $headers['WWW-Authenticate'] = 'Bearer';
        }

        return response()->json(['message' => $message], $status, $headers);
    }
}
