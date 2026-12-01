@extends('layouts.app')

@section('titulo', 'Pedidos pendientes')

@section('contenido')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h3 page-title mb-1">Pedidos pendientes</h1>
            <p class="text-muted mb-0">Pedidos confirmados por clientes para restaurante y para llevar.</p>
        </div>
        <span class="badge text-bg-light border">Total: {{ $pedidos->count() }}</span>
    </div>

    @if ($pedidos->isEmpty())
        <div class="card">
            <div class="card-body py-5 text-center text-muted">No hay pedidos pendientes.</div>
        </div>
    @else
        <div class="row g-3">
            @foreach ($pedidos as $pedido)
                @php($reserva = $pedido->id_cliente ? $reservasPorCliente->get($pedido->id_cliente) : null)
                @php($esLlevar = $pedido->modalidad === 'llevar')
                <div class="col-12">
                    <div class="card">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <h2 class="h5 mb-0">Pedido #{{ $pedido->id_pedido }}</h2>
                                        <span class="badge {{ $esLlevar ? 'text-bg-info' : 'text-bg-warning' }}">
                                            {{ $esLlevar ? 'Para llevar' : 'Restaurante' }}
                                        </span>
                                        <span class="badge text-bg-secondary">{{ ucfirst($pedido->estado) }}</span>
                                    </div>
                                    <div class="text-muted small">
                                        {{ $pedido->fecha?->format('d/m/Y H:i') }} · {{ $pedido->cliente?->nombre_completo ?? 'Cliente' }}
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-semibold">
                                        @if ($esLlevar)
                                            Pedido para llevar
                                        @elseif ($reserva && $reserva->mesa)
                                            Mesa {{ $reserva->mesa->id_mesa }}
                                        @else
                                            Sin mesa asignada
                                        @endif
                                    </div>
                                    <div class="small text-muted">
                                        @if ($esLlevar)
                                            {{ $pedido->tipo_servicio === 'domicilio' ? 'A domicilio' : 'Recoger en restaurante' }}
                                        @else
                                            Servicio en mesa
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Platillo</th>
                                            <th class="text-center">Cantidad</th>
                                            <th class="text-end">Precio unitario</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pedido->detalles as $detalle)
                                            <tr>
                                                <td>{{ $detalle->plato?->nombre ?? 'Platillo eliminado' }}</td>
                                                <td class="text-center fw-semibold">{{ $detalle->cantidad }}</td>
                                                <td class="text-end">L {{ number_format((float) $detalle->precio_unitario, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex flex-wrap justify-content-end gap-3 mt-3 small text-muted">
                                <span>Subtotal: <strong class="text-dark">L {{ number_format((float) $pedido->subtotal, 2) }}</strong></span>
                                <span>Impuesto: <strong class="text-dark">L {{ number_format((float) $pedido->impuesto, 2) }}</strong></span>
                                @if ((float) $pedido->costo_envio > 0)
                                    <span>Envío: <strong class="text-dark">L {{ number_format((float) $pedido->costo_envio, 2) }}</strong></span>
                                @endif
                                @if ((float) $pedido->propina > 0)
                                    <span>Propina: <strong class="text-dark">L {{ number_format((float) $pedido->propina, 2) }}</strong></span>
                                @endif
                                <span>Total: <strong style="color: var(--restaurante);">L {{ number_format((float) $pedido->total_pagar, 2) }}</strong></span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
