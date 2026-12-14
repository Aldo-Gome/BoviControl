<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\Acceso;
use App\Services\Autenticacion;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SesionController extends Controller
{
    public function entrar(LoginRequest $request, Autenticacion $autenticacion): RedirectResponse
    {
        try {
            $user = $autenticacion->ingresarWeb($request->validated());
        } catch (AuthenticationException) {
            throw ValidationException::withMessages(['username' => 'No se pudo iniciar sesión. Verifica tus datos o consulta al administrador.']);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('firma_acceso', $user->firmaAcceso());

        return redirect()->route('inicio');
    }

    public function salir(Request $request, Acceso $acceso): RedirectResponse
    {
        $user = $request->user();
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $acceso->registrar('LOGOUT', $user, $user);

        return redirect()->route('login');
    }
}
