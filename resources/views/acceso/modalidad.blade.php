@extends('layouts.app')

@section('titulo', 'Selecciona modalidad')

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="text-center mb-4">
                <h1 class="h3 page-title mb-2">¿Cómo deseas realizar tu pedido?</h1>
                <p class="text-muted mb-0">Elige una opción para continuar con la carta.</p>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body p-4 text-center d-flex flex-column">
                            <h2 class="h5 page-title">Comer en restaurante</h2>
                            <p class="text-muted">Consulta la carta con la experiencia completa dentro del restaurante.</p>
                            <form action="{{ route('cliente.modalidad.seleccionar') }}" method="POST" class="mt-auto">
                                @csrf
                                <input type="hidden" name="modalidad" value="restaurante">
                                <button type="submit" class="btn btn-restaurante w-100">Comer en restaurante</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body p-4 text-center d-flex flex-column">
                            <h2 class="h5 page-title">Pedir para llevar</h2>
                            <p class="text-muted">Consulta la carta y arma tu pedido para recogerlo o recibirlo.</p>
                            <form action="{{ route('cliente.modalidad.seleccionar') }}" method="POST" class="mt-auto">
                                @csrf
                                <input type="hidden" name="modalidad" value="llevar">
                                <button type="submit" class="btn btn-outline-restaurante w-100">Pedir para llevar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
