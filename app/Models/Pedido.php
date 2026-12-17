<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $fillable = [
        'id_usuario',
        'total',
        'id_estado',
        'metodo_pago',
        'referencia_pago',
        'banco',
        'ultimos_digitos',
        'cuotas',
        'detalles_pago',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'cuotas' => 'integer',
        ];
    }

    /** Nombre amigable del método de pago. */
    public function getNombreMetodoPagoAttribute(): string
    {
        return match ($this->metodo_pago) {
            'tarjeta' => 'Tarjeta de Crédito / Débito'.($this->ultimos_digitos ? " (**** {$this->ultimos_digitos})" : ''),
            'pse' => 'PSE - '.($this->banco ?? 'Transferencia Bancaria'),
            'nequi' => 'Nequi / Daviplata',
            'contraentrega' => 'Pago Contraentrega',
            default => ucfirst($this->metodo_pago ?? 'No especificado'),
        };
    }

    /** Usuario que realizó el pedido. */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario');
    }

    /** Estado actual del pedido. */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoPedido::class, 'id_estado');
    }

    /** Líneas de detalle del pedido. */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'id_pedido');
    }
}
