<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Reserva;
use Illuminate\View\View;

class PedidoController extends Controller
{
    public function pendientes(): View
    {
        $pedidos = Pedido::query()
            ->with(['detalles.plato', 'cliente'])
            ->where('estado', 'pendiente')
            ->orderByDesc('fecha')
            ->get();

        $reservasPorCliente = Reserva::query()
            ->with('mesa')
            ->where('estado', 'activa')
            ->whereNotNull('id_cliente')
            ->get()
            ->keyBy('id_cliente');

        return view('pedidos.pendientes', compact('pedidos', 'reservasPorCliente'));
    }
}
