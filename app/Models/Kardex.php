<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kardex extends Model
{
    protected $table = 'kardex';

    protected $fillable = [
        'producto_id',
        'fecha',
        'tipo_movimiento',
        'cantidad_movimiento',
        'costo_movimiento',
        'compra_id',
        'venta_id',
    ];

    protected $casts = [
        'fecha' => 'datetime',
        'cantidad_movimiento' => 'integer',
        'costo_movimiento' => 'decimal:4',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }
}
