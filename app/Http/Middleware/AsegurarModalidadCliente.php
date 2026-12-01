<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AsegurarModalidadCliente
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario instanceof User && $usuario->esCliente() && ! session()->has('modalidad_cliente_'.$usuario->id)) {
            return redirect()->route('cliente.modalidad');
        }

        return $next($request);
    }
}
