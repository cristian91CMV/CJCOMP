<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatosFiscalesVenta extends Model
{
    protected $table = 'datos_fiscales_venta';

    protected $fillable = ['venta_id', 'razon_social', 'nit'];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }
}
