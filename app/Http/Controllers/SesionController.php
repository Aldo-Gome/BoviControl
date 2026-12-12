<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\Acceso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SesionController extends Controller
{
    public function entrar(LoginRequest $request, Acceso $acceso): RedirectResponse
    {
        if (! Auth::attemptWhen($request->validated(), fn (User $user) => $user->habilitado())) {
            $acceso->registrar('LOGIN_FALLIDO', null);
            throw ValidationException::withMessages(['username' => 'No se pudo iniciar sesión. Verifica tus datos o consulta al administrador.']);
        }

        $user = $request->user();
        try {
            DB::transaction(function () use ($user, $acceso) {
                $user->ultimo_acceso_at = now();
                $user->save();
                $acceso->registrar('LOGIN', $user, $user);
            });
        } catch (\Throwable $error) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            throw $error;
        }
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
