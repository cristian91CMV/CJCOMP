<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCompra extends Model
{
    protected $table = 'detalle_compra';

    protected $fillable = ['compra_id', 'producto_id', 'descripcion', 'cantidad_compra', 'costo_compra'];

    protected $casts = ['cantidad_compra' => 'integer', 'costo_compra' => 'decimal:4'];

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
