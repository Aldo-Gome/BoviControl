<?php

namespace App\Http\Middleware;

use App\Services\Acceso;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccesoVigente
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user->habilitado() || $request->session()->get('firma_acceso') !== $user->firmaAcceso()) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            app(Acceso::class)->registrar('SESION_REVOCADA', $user, $user);

            return redirect()->route('login')->withErrors(['username' => 'Tu acceso cambió. Inicia sesión nuevamente.']);
        }

        return $next($request);
    }
}
