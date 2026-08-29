<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoItem extends Model
{
    protected $table = 'productos_items';

    protected $fillable = [
        'producto_id',
        'numero_serie',
        'estado',
        'nota'
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
