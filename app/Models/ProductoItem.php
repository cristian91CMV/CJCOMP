<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoItem extends Model
{
    protected $table = 'productos_items';

    protected $fillable = [
        'producto_id',
        'venta_id',
        'numero_serie',
        'estado',
        'nota',
        'costo_unitario',
    ];

    protected $casts = ['costo_unitario' => 'decimal:4'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }
}
