<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\EncargadoPlato;
use App\Models\Plato;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function panel(): View|\Illuminate\Http\RedirectResponse
    {
        $usuario = auth()->user();

        if ($usuario && $usuario->esCliente() && session('modalidad_cliente_'.$usuario->id) === 'llevar') {
            return redirect()->route('platos.index');
        }

        return view('panel.index', [
            'totalPlatos' => Plato::query()->count(),
            'totalCategorias' => Categoria::query()->count(),
            'totalEncargados' => EncargadoPlato::query()->count(),
        ]);
    }
}
