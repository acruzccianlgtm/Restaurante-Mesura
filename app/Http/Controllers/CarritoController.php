<?php

namespace App\Http\Controllers;

use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\Plato;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CarritoController extends Controller
{
    private const IMPUESTO = 0.15;

    private const COSTO_DOMICILIO = 40.0;

    public function index(): View
    {
        $resumen = $this->resumen();

        return view('carrito.index', $resumen);
    }

    public function establecerTipoServicio(Request $request): RedirectResponse
    {
        if (! $this->esLlevar()) {
            return redirect()
                ->route('carrito.index')
                ->with('error', 'El tipo de entrega solo aplica para pedidos para llevar.');
        }

        $datos = $request->validate([
            'tipo_servicio' => ['required', 'in:domicilio,recoger'],
        ]);

        session()->put($this->claveTipoServicio(), (string) $datos['tipo_servicio']);

        return redirect()
            ->route('carrito.index')
            ->with('exito', $datos['tipo_servicio'] === 'domicilio'
                ? 'Se aplicó el servicio a domicilio.'
                : 'Recogerás tu pedido en el restaurante.');
    }

    public function establecerPropina(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'propina' => ['required', 'numeric', 'min:0', 'max:99999.99'],
        ]);

        session()->put($this->clavePropina(), round((float) $datos['propina'], 2));

        return redirect()
            ->route('carrito.index')
            ->with('exito', 'La propina se actualizó correctamente.');
    }

    public function confirmar(Request $request): RedirectResponse
    {
        $resumen = $this->resumen();

        if (empty($resumen['items'])) {
            return redirect()
                ->route('carrito.index')
                ->with('error', 'No hay platillos en tu pedido.');
        }

        $usuario = $this->usuario();

        if ($usuario === null) {
            return redirect()->route('home');
        }

        $modalidad = $this->modalidad();
        $tipoServicio = $modalidad === 'llevar' ? $this->tipoServicio() : 'restaurante';

        DB::transaction(function () use ($resumen, $usuario, $modalidad, $tipoServicio): void {
            $pedido = Pedido::create([
                'id_cliente' => $usuario->id,
                'fecha' => now(),
                'estado' => 'pendiente',
                'modalidad' => $modalidad,
                'tipo_servicio' => $tipoServicio,
                'subtotal' => $resumen['subtotal'],
                'impuesto' => $resumen['impuesto'],
                'costo_envio' => $resumen['envio'],
                'propina' => $resumen['propina'],
                'total_pagar' => $resumen['total'],
            ]);

            foreach ($resumen['items'] as $item) {
                DetallePedido::create([
                    'id_pedido' => $pedido->id_pedido,
                    'id_plato' => $item['plato']->id_plato,
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['plato']->precio_final,
                    'observaciones' => null,
                ]);
            }
        });

        session()->forget([$this->clave(), $this->clavePropina()]);

        return redirect()
            ->route('carrito.index')
            ->with('exito', 'Tu pedido se registró correctamente.');
    }

    public function agregar(Request $request, Plato $plato): RedirectResponse
    {
        if (! $plato->estaActivo()) {
            return redirect()
                ->route('platos.index')
                ->with('error', 'Ese platillo no está disponible.');
        }

        $datos = $request->validate([
            'cantidad' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);

        $cantidad = (int) ($datos['cantidad'] ?? 1);
        $idPlato = (int) $plato->getKey();
        $carrito = $this->carrito();
        $carrito[$idPlato] = min(99, ($carrito[$idPlato] ?? 0) + $cantidad);

        $this->guardar($carrito);

        return redirect()
            ->route('platos.index')
            ->with('exito', $plato->nombre.' se agregó a tu pedido.');
    }

    public function actualizar(Request $request, Plato $plato): RedirectResponse
    {
        $datos = $request->validate([
            'cantidad' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $cantidad = (int) $datos['cantidad'];
        $idPlato = (int) $plato->getKey();
        $carrito = $this->carrito();

        if ($cantidad === 0) {
            unset($carrito[$idPlato]);
        } else {
            $carrito[$idPlato] = $cantidad;
        }

        $this->guardar($carrito);

        return redirect()
            ->route('carrito.index')
            ->with('exito', 'La cantidad se actualizó correctamente.');
    }

    public function quitar(Plato $plato): RedirectResponse
    {
        $carrito = $this->carrito();
        unset($carrito[(int) $plato->getKey()]);

        $this->guardar($carrito);

        return redirect()
            ->route('carrito.index')
            ->with('exito', 'El platillo se quitó de tu pedido.');
    }

    public function vaciar(): RedirectResponse
    {
        session()->forget($this->clave());

        return redirect()
            ->route('carrito.index')
            ->with('exito', 'Tu pedido se vació correctamente.');
    }

    /** @return array<int, int> */
    private function carrito(): array
    {
        $carrito = session()->get($this->clave(), []);

        if (! is_array($carrito)) {
            return [];
        }

        $limpio = [];

        foreach ($carrito as $idPlato => $cantidad) {
            if (is_numeric($idPlato) && is_numeric($cantidad) && (int) $cantidad > 0) {
                $limpio[(int) $idPlato] = (int) $cantidad;
            }
        }

        return $limpio;
    }

    /** @param array<int, int> $carrito */
    private function guardar(array $carrito): void
    {
        session()->put($this->clave(), $carrito);
    }

    private function clave(): string
    {
        return 'carrito_'.(string) auth()->id();
    }

    private function claveTipoServicio(): string
    {
        return 'tipo_servicio_'.(string) auth()->id();
    }

    private function tipoServicio(): string
    {
        $tipo = session()->get($this->claveTipoServicio(), 'recoger');

        if (is_string($tipo) && in_array($tipo, ['domicilio', 'recoger'], true)) {
            return $tipo;
        }

        return 'recoger';
    }

    /** @return array<string, mixed> */
    private function resumen(): array
    {
        $carrito = $this->carrito();
        $modalidad = $this->modalidad();
        $tipoServicio = $modalidad === 'llevar' ? $this->tipoServicio() : 'restaurante';
        $envio = $tipoServicio === 'domicilio' ? self::COSTO_DOMICILIO : 0.0;
        $propina = $this->propina();

        $platos = Plato::query()
            ->whereIn('id_plato', array_keys($carrito))
            ->get()
            ->keyBy('id_plato');

        $items = [];
        $subtotal = 0.0;

        foreach ($carrito as $idPlato => $cantidad) {
            $plato = $platos->get($idPlato);

            if ($plato === null) {
                continue;
            }

            $importe = (float) $plato->precio_final * $cantidad;
            $items[] = [
                'plato' => $plato,
                'cantidad' => $cantidad,
                'importe' => $importe,
            ];
            $subtotal += $importe;
        }

        $impuesto = $subtotal * self::IMPUESTO;

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'impuesto' => $impuesto,
            'envio' => $envio,
            'propina' => $propina,
            'tipoServicio' => $tipoServicio,
            'modalidad' => $modalidad,
            'esLlevar' => $modalidad === 'llevar',
            'total' => $subtotal + $impuesto + $envio + $propina,
        ];
    }

    private function modalidad(): string
    {
        $usuario = $this->usuario();

        if ($usuario === null) {
            return 'restaurante';
        }

        $modalidad = session('modalidad_cliente_'.$usuario->id);

        return $modalidad === 'llevar' ? 'llevar' : 'restaurante';
    }

    private function esLlevar(): bool
    {
        return $this->modalidad() === 'llevar';
    }

    private function propina(): float
    {
        $valor = session()->get($this->clavePropina(), 0);

        return is_numeric($valor) && (float) $valor >= 0 ? round((float) $valor, 2) : 0.0;
    }

    private function clavePropina(): string
    {
        return 'propina_'.(string) auth()->id();
    }

    private function usuario(): ?User
    {
        $usuario = auth()->user();

        return $usuario instanceof User ? $usuario : null;
    }
}
