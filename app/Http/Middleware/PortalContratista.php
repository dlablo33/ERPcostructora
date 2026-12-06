<?php

namespace App\Http\Middleware;

use App\Services\Contratistas\PortalAcceso;
use Closure;
use Illuminate\Http\Request;

/** Sesión del portal del contratista (independiente del login del ERP). */
class PortalContratista
{
    public function handle(Request $request, Closure $next)
    {
        $acceso = PortalAcceso::actual();
        if (!$acceso) {
            $request->session()->forget(PortalAcceso::SESION);
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Tu acceso venció o fue revocado. Pide un nuevo enlace.'], 401);
            }
            return response()->view('portal-contratista.invalido', [], 401);
        }
        $request->attributes->set('portal_acceso', $acceso);
        $request->attributes->set('portal_contratista_id', (int) $acceso->contratista_id);
        return $next($request);
    }
}
