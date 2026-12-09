<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Rol restringido (lector_unidad): solo puede ver el reporte de su propia unidad. */
class SoloAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->esAdmin()) {
            if ($request->isMethod('GET') && $user->unidad_id) {
                return redirect()->route('unidades.reporte', $user->unidad_id);
            }
            abort(403, 'Tu usuario solo tiene acceso de lectura a su unidad.');
        }

        return $next($request);
    }
}
