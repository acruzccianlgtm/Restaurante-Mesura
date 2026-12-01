<?php

namespace App\Http\Controllers;

use App\Models\Mesa;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservaController extends Controller
{
    public function create(): View
    {
        return view('reservas.create', [
            'mesas' => Mesa::orderBy('id_mesa')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        if (! $this->capacidadValida($datos)) {
            return back()->withInput()->with('error', 'La cantidad de personas no puede superar la capacidad de la mesa.');
        }

        Reserva::create($datos + ['estado' => 'activa', 'origen' => 'manual']);

        return redirect()
            ->route('mesas.index')
            ->with('exito', 'La reserva se creó correctamente.');
    }

    public function reservarParaCliente(Request $request, Mesa $mesa): RedirectResponse
    {
        $usuario = $request->user();

        if (! $usuario instanceof User || ! $usuario->esCliente()) {
            return redirect()->route('mesas.index')->with('error', 'Solo los clientes pueden reservar desde esta opción.');
        }

        if (session('modalidad_cliente_'.$usuario->id) !== 'restaurante') {
            return redirect()->route('cliente.modalidad')->with('error', 'La reserva de mesas solo está disponible para comer en el restaurante.');
        }

        if ($mesa->estado !== 'disponible' || $mesa->reservasActivas()->exists()) {
            return redirect()->route('mesas.index')->with('error', 'La mesa seleccionada no está disponible.');
        }

        $reservaActiva = Reserva::query()
            ->where('id_cliente', $usuario->id)
            ->where('estado', 'activa')
            ->exists();

        if ($reservaActiva) {
            return redirect()->route('mesas.index')->with('error', 'Ya tienes una reserva activa. Cancélala antes de reservar otra mesa.');
        }

        Reserva::create([
            'id_mesa' => $mesa->id_mesa,
            'id_cliente' => $usuario->id,
            'nombre_cliente' => $usuario->nombre_completo,
            'telefono' => $usuario->telefono,
            'fecha_reserva' => now()->toDateString(),
            'hora_reserva' => now()->format('H:i'),
            'cantidad_personas' => min(2, $mesa->capacidad),
            'estado' => 'activa',
            'origen' => 'cliente',
        ]);

        $mesa->update(['estado' => 'reservada']);

        return redirect()
            ->route('mesas.index')
            ->with('exito', 'Reservaste la mesa '.$mesa->id_mesa.' correctamente.');
    }

    public function edit(Reserva $reserva): View|RedirectResponse
    {
        $redireccion = $this->verificarActiva($reserva);

        if ($redireccion !== null) {
            return $redireccion;
        }

        return view('reservas.edit', [
            'reserva' => $reserva,
            'mesas' => Mesa::orderBy('id_mesa')->get(),
        ]);
    }

    public function update(Request $request, Reserva $reserva): RedirectResponse
    {
        $redireccion = $this->verificarActiva($reserva);

        if ($redireccion !== null) {
            return $redireccion;
        }

        $datos = $this->validar($request);

        if (! $this->capacidadValida($datos)) {
            return back()->withInput()->with('error', 'La cantidad de personas no puede superar la capacidad de la mesa.');
        }

        $reserva->update($datos);

        return redirect()
            ->route('mesas.index')
            ->with('exito', 'La reserva se actualizó correctamente.');
    }

    public function cancelar(Reserva $reserva): RedirectResponse
    {
        $redireccion = $this->verificarActiva($reserva);

        if ($redireccion !== null) {
            return $redireccion;
        }

        $usuario = request()->user();

        if ($usuario instanceof User && $usuario->esCliente() && $reserva->id_cliente !== $usuario->id) {
            return redirect()
                ->route('mesas.index')
                ->with('error', 'Solo puedes cancelar tu propia reserva.');
        }

        $reserva->update(['estado' => 'cancelada']);

        $mesa = $reserva->mesa;
        if ($mesa && ! $mesa->reservasActivas()->exists() && $mesa->estado === 'reservada') {
            $mesa->update(['estado' => 'disponible']);
        }

        return redirect()
            ->route('mesas.index')
            ->with('exito', 'La reserva se canceló correctamente.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'id_mesa' => ['required', 'integer', 'exists:mesa,id_mesa'],
            'nombre_cliente' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'fecha_reserva' => ['required', 'date'],
            'hora_reserva' => ['required', 'date_format:H:i'],
            'cantidad_personas' => ['required', 'integer', 'min:1'],
        ], [
            'id_mesa.required' => 'Selecciona una mesa.',
            'id_mesa.exists' => 'La mesa seleccionada no existe.',
            'nombre_cliente.required' => 'El nombre del cliente es obligatorio.',
            'telefono.max' => 'El teléfono no puede tener más de 20 caracteres.',
            'fecha_reserva.required' => 'La fecha es obligatoria.',
            'fecha_reserva.date' => 'La fecha no es válida.',
            'hora_reserva.required' => 'La hora es obligatoria.',
            'hora_reserva.date_format' => 'La hora debe tener el formato HH:MM.',
            'cantidad_personas.required' => 'La cantidad de personas es obligatoria.',
            'cantidad_personas.integer' => 'La cantidad de personas debe ser un número entero.',
            'cantidad_personas.min' => 'La cantidad mínima es 1 persona.',
        ]);
    }

    /** @param array<string, mixed> $datos */
    private function capacidadValida(array $datos): bool
    {
        $mesa = Mesa::query()->where('id_mesa', $datos['id_mesa'])->first();

        return $mesa !== null && (int) $datos['cantidad_personas'] <= $mesa->capacidad;
    }

    private function verificarActiva(Reserva $reserva): ?RedirectResponse
    {
        if ($reserva->estaActiva()) {
            return null;
        }

        return redirect()
            ->route('mesas.index')
            ->with('error', 'La reserva está cancelada y no se puede editar.');
    }
}
