<?php

namespace App\Http\Middleware;

use App\Models\Mesa;
use App\Models\Reserva;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AsegurarReservaRestaurante
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario instanceof User || ! $usuario->esCliente()) {
            return $next($request);
        }

        if (session('modalidad_cliente_'.$usuario->id) !== 'restaurante') {
            return $next($request);
        }

        $tieneReserva = Reserva::query()
            ->where('id_cliente', $usuario->id)
            ->where('estado', 'activa')
            ->exists();

        if ($tieneReserva) {
            return $next($request);
        }

        $hayDisponibles = Mesa::query()
            ->where('estado', 'disponible')
            ->whereDoesntHave('reservasActivas')
            ->exists();

        if ($hayDisponibles) {
            return redirect()
                ->route('mesas.index')
                ->with('error', 'Debes reservar una mesa disponible antes de pedir platos para comer en el restaurante.');
        }

        return redirect()
            ->route('mesas.index')
            ->with('error', 'No hay mesas disponibles para reservar. Puedes usar la opción Pedir para llevar mientras tanto.');
    }
}
