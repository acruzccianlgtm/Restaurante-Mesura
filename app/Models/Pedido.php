<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_pedido
 * @property int|null $id_cliente
 * @property string $fecha
 * @property string $estado
 * @property string $modalidad
 * @property string $tipo_servicio
 * @property string $subtotal
 * @property string $impuesto
 * @property string $costo_envio
 * @property string $propina
 * @property string $total_pagar
 */
class Pedido extends Model
{
    protected $table = 'pedido';

    protected $primaryKey = 'id_pedido';

    public $timestamps = false;

    protected $fillable = [
        'id_cliente',
        'fecha',
        'estado',
        'modalidad',
        'tipo_servicio',
        'subtotal',
        'impuesto',
        'costo_envio',
        'propina',
        'total_pagar',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'costo_envio' => 'decimal:2',
            'propina' => 'decimal:2',
            'total_pagar' => 'decimal:2',
            'fecha' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_cliente');
    }

    /** @return HasMany<DetallePedido, $this> */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'id_pedido', 'id_pedido');
    }
}
